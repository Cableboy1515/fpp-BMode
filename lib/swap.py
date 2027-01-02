#!/usr/bin/env python3
"""fpp-BMode controller.

Model: *sources* (a rule that tripped, a manual or Home Assistant request)
each take one or more *elements* out of the show. The required set of out
elements decides which playlist of the running show plays (A-Mode, or the
B-Mode playlist that leaves them all out). reconcile() makes reality match:
element off/on presets plus, when the playlist must change, a switch at the
end of the current song (FPP's Insert Playlist After Current runs a helper
playlist exactly at the boundary) or immediately with optional fades.

Never runs inside fppd: callbacks, command scripts and the page start it
detached. Python standard library only.

  swap.py request enter|return|toggle [timing] [Manual|Auto] [elements]
  swap.py cancel | answer <id> yes|no | event | startup | endwatch
  swap.py monitor | ensure-monitor | stop-monitor | check <rule-id>
  swap.py preview | test-notify | cleanup | save-config [song|now] < json | impact < json
"""

import json
import secrets
import logging
import math
import os
import sys
import time

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import swapcore as core  # noqa: E402
import common as C  # noqa: E402
from common import log, note, NETERR  # noqa: E402
import notify  # noqa: E402


# --------------------------------------------------------------------------
# Sources and elements
# --------------------------------------------------------------------------
def all_element_ids(cfg):
    return [e["id"] for e in cfg["elements"]]


def element_names(cfg, ids):
    """Names in the order the elements are listed on the page."""
    ids = set(ids)
    return [e["name"] for e in cfg["elements"] if e["id"] in ids] + sorted(
        i for i in ids if i not in {e["id"] for e in cfg["elements"]})


def parse_elements(cfg, arg):
    """'All' / '' -> every element; else comma list of ids or names."""
    ids = all_element_ids(cfg)
    if not arg or str(arg).strip().lower() in ("all", "default", "*"):
        return ids
    want = [x.strip().lower() for x in str(arg).split(",") if x.strip()]
    out = []
    for e in cfg["elements"]:
        if e["id"] in want or e["name"].lower() in want:
            out.append(e["id"])
    return out


def find_bmode(cfg, playlist, show=None):
    """Element ids a named B-Mode playlist leaves out (None if unknown).
    Looks in `show` first, then every show."""
    want = str(playlist or "").strip().lower()
    shows = ([show] if show else []) + list(cfg["shows"])
    ids = set(all_element_ids(cfg))
    for sh in shows:
        for b in sh.get("bModes") or []:
            if b.get("playlist", "").lower() == want:
                return [e for e in b.get("omits") or [] if e in ids]
    return None


def forget_removed(cfg, s, actions=None):
    """Drop elements that are no longer configured from the state, releasing
    any blackout B-Mode put on their models. Returns the removed ids. With
    `actions` (a list), the release commands are collected, not run."""
    known = set(all_element_ids(cfg))
    gone = set()
    for k in list(s["sources"]):
        src = s["sources"][k]
        gone |= set(e for e in src["elements"] if e not in known)
        src["elements"] = [e for e in src["elements"] if e in known]
        if not src["elements"]:
            del s["sources"][k]
    gone |= set(e for e in s.get("applied") or [] if e not in known)
    s["applied"] = [e for e in s.get("applied") or [] if e in known]
    blacked = s.get("blacked") or {}
    for eid in [e for e in blacked if e not in known]:
        models = blacked.pop(eid)
        gone.add(eid)
        if models:
            act = ("Overlay Model State", [",".join(models), "Disabled"])
            if actions is None:
                run_actions([act])
            else:
                actions.append(act)
    if s.get("pending") and s["pending"].get("required"):
        s["pending"]["required"] = [e for e in s["pending"]["required"] if e in known]
    return sorted(gone)


def drop_orphans(cfg, s):
    """Forget removed elements and disabled/removed triggers. True if the set
    of out elements may have changed."""
    changed = bool(forget_removed(cfg, s))
    live = {r["id"] for r in core.all_rules(cfg) if r["enabled"]}
    for k in list(s["sources"]):
        if k.startswith("rule:") and k[5:] not in live:
            s["sources"].pop(k)
            changed = True
    for rid in list(s["rules"]):
        if rid not in live:
            s["rules"].pop(rid)
    for qid, q in list(s["questions"].items()):
        if q["rule"] not in live:
            s["questions"].pop(qid)
    return changed


def required(s):
    out = set()
    for src in s["sources"].values():
        out.update(src.get("elements") or [])
    return out


def blackout_only(s):
    """Elements out only through "black out only" requests (they don't count
    towards choosing a playlist, and are blacked out whatever their setting)."""
    normal, bo = set(), set()
    for src in s["sources"].values():
        (bo if src.get("blackoutOnly") else normal).update(src.get("elements") or [])
    return bo - normal


def out_cover(cfg, s):
    """(elements out, elements the playlist must cover)."""
    req, cover = core.expand_out(cfg, required(s))
    bo = blackout_only(s)
    if bo:
        normal = required(s) - bo
        cover = core.expand_out(cfg, normal)[1]
    return req, cover


def add_source(s, sid, elements, label, auto):
    src = s["sources"].get(sid)
    if src:
        src["elements"] = sorted(set(src["elements"]) | set(elements))
    else:
        s["sources"][sid] = {"elements": sorted(set(elements)), "label": label,
                             "since": int(C.NOW()), "auto": auto}


def ack_rule(s, rid):
    rs = s["rules"].setdefault(rid, {})
    rs["ack"] = True


# --------------------------------------------------------------------------
# Fades (immediate changes only)
# --------------------------------------------------------------------------
def has_command(name, cache={}):
    if "names" not in cache:
        try:
            cmds = C.get_json("/api/commands") or []
            cache["names"] = {c.get("name") for c in cmds if isinstance(c, dict)}
        except NETERR:
            cache["names"] = set()
    return name in cache["names"]


def fade_out(cfg, s, info):
    saved = {"volume": info["volume"], "brightness": None}
    lights = cfg["fadeLights"] and has_command("Brightness Fade")
    if lights:
        try:
            saved["brightness"] = int(float(C.http("GET", "/api/plugin-apis/Brightness").strip()))
        except NETERR:
            saved["brightness"] = 100
    audio = cfg["fadeAudio"] and isinstance(saved["volume"], (int, float)) and saved["volume"] > 0
    if not (audio or lights):
        return None
    s["fade"] = saved                       # crash safety: startup restores these
    C.save_state(s)
    secs = cfg["fadeOutSeconds"]
    if lights:
        C.command("Brightness Fade", 0, max(1, int(math.ceil(secs))))
    if audio:
        steps = max(5, secs * 10)
        v = int(saved["volume"])
        for i in range(1, steps + 1):
            C.command("Volume Set", int(round(v * (1 - i / steps))))
            C.SLEEP(secs / steps)
    else:
        C.SLEEP(secs)
    return saved


def fade_restore(cfg, s, saved):
    if not saved:
        return
    v, b = saved.get("volume"), saved.get("brightness")
    if cfg["fadeIn"]:
        secs = cfg["fadeInSeconds"]
        if b is not None:
            C.command("Brightness Fade", b, max(1, secs))
        if isinstance(v, (int, float)) and v > 0 and cfg["fadeAudio"]:
            steps = max(5, secs * 10)
            for i in range(1, steps + 1):
                C.command("Volume Set", int(round(v * i / steps)))
                C.SLEEP(secs / steps)
    else:
        if b is not None:
            C.command("Brightness", b)
        if isinstance(v, (int, float)) and cfg["fadeAudio"]:
            C.command("Volume Set", int(v))
    s["fade"] = None


def restore_saved_fade(s):
    f = s.get("fade")
    if not f:
        return
    try:
        if f.get("brightness") is not None:
            C.command("Brightness", f["brightness"])
        if isinstance(f.get("volume"), (int, float)):
            C.command("Volume Set", int(f["volume"]))
        note(s, "Restored volume/brightness left over from an interrupted fade")
    finally:
        s["fade"] = None


# --------------------------------------------------------------------------
# Reconcile
# --------------------------------------------------------------------------
def run_actions(actions):
    for cmd, args in actions:
        try:
            C.command(cmd, *args)
        except NETERR as e:
            log.warning("%s %s failed: %s", cmd, args, e)


def fpp_layout():
    """Live view of FPP: (overlay model names or None, {controller address: [models]},
    models list, outputs list, errors)."""
    errors = []
    try:
        models = C.get_json("/api/models") or []
        if not isinstance(models, list):
            models = []
        names = set(m.get("Name") for m in models if m.get("Name"))
    except NETERR as e:
        models, names = [], None
        errors.append("models: %s" % e)
    outputs = []
    try:
        co = C.get_json("/api/channel/output/universeOutputs") or {}
        for block in co.get("channelOutputs") or []:
            if not block.get("enabled", 1):
                continue
            for u in block.get("universes") or []:
                addr = str(u.get("address") or "").strip()
                if not addr or not u.get("active", 1):
                    continue
                t = int(u.get("type") or 0)
                count = int(u.get("channelCount") or u.get("size") or 0)
                if t <= 3 or t in (6, 7, 9):
                    count *= max(1, int(u.get("universeCount") or 1))
                outputs.append({"address": addr, "start": int(u.get("startChannel") or 0), "count": count,
                                "description": str(u.get("description") or ""), "type": t})
    except NETERR as e:
        errors.append("outputs: %s" % e)
    mapping = core.map_models_to_controllers(models, outputs)
    by_ctl = {}
    for m in models:
        host = mapping.get(m.get("Name"))
        if host:
            by_ctl.setdefault(host.lower(), []).append(m["Name"])
    return {"names": names, "byController": by_ctl, "mapping": mapping,
            "models": models, "outputs": outputs, "errors": errors}


def element_models(e, layout):
    """The models to black out for an element, checked against FPP's live list.

    A controller with "all models" on gets every model FPP maps to it right
    now, plus any listed by hand. Names FPP no longer has are dropped (FPP's
    overlay commands reject the whole list if one name is unknown)."""
    want = list(e["models"])
    if (e["kind"] == "controller" and e["onOut"].get("allModels", True)
            and e["host"]["type"] == "fpp_output" and layout is not None):
        want += layout["byController"].get((e["host"].get("address") or "").lower(), [])
    seen, res, missing = set(), [], []
    for m in want:
        if m in seen:
            continue
        seen.add(m)
        if layout is not None and layout["names"] is not None and m not in layout["names"]:
            missing.append(m)
        else:
            res.append(m)
    if missing:
        log.warning("%s: FPP has no model named %s; skipped", e["name"], ", ".join(missing))
    return res


def action_delta(cfg, applied, out, all_now=False, s=None, force=None):
    """FPP commands for elements going out / coming back.

    Returns (at_switch, now): blackouts flagged "blackout immediately" go in
    `now`; everything else runs with the playlist change (at the song
    boundary for end-of-song switches). With `s`, the models blacked out are
    remembered so exactly those are released when the element comes back."""
    by = {e["id"]: e for e in cfg["elements"]}
    going = [e["id"] for e in cfg["elements"] if e["id"] in out - applied]
    coming = [e["id"] for e in cfg["elements"] if e["id"] in applied - out]
    blacked = (s.setdefault("blacked", {}) if s is not None else {})
    force = set(force or ())
    layout = None
    if any(by[i]["onOut"]["blackout"] or i in force for i in going + coming):
        layout = fpp_layout()
    at, now = [], []
    for eid in going:
        oo = by[eid]["onOut"]
        if oo["blackout"] or eid in force:
            models = element_models(by[eid], layout)
            if models:
                (now if oo["blackoutNow"] or all_now else at).append(
                    ("Overlay Model Fill", [",".join(models), "Enabled", "#000000"]))
                blacked[eid] = models
        at.extend(("Trigger Command Preset", [p]) for p in oo["offPresets"])
    for eid in coming:
        oo = by[eid]["onOut"]
        models = blacked.pop(eid, None)
        if models is None and oo["blackout"]:
            models = element_models(by[eid], layout)
        if models and s is not None:
            models = [m for m in models if m not in dark_models(s)]   # blacked out by hand: stays dark
        if models:
            if layout is not None and layout["names"] is not None:
                models = [m for m in models if m in layout["names"]]
            if models:
                at.append(("Overlay Model State", [",".join(models), "Disabled"]))
        at.extend(("Trigger Command Preset", [p]) for p in oo["onPresets"])
    return (at, now) if not all_now else ([], now + at)


def capture_schedule_end(cfg, s, info):
    if cfg["enforceScheduleEnd"] and info["scheduled"] and info["endTime"] and not s.get("schedEnd"):
        s["schedEnd"] = {"time": int(info["endTime"]), "stopType": int(info["stopType"] or 0)}
        log.info("Will enforce the schedule's end at %s", time.strftime("%H:%M", time.localtime(s["schedEnd"]["time"])))
        C.spawn("endwatch")


def disarm(s, why=None):
    """Neutralise an armed handoff: FPP still runs the inserted helper, but
    it is now a zero-length pause and the current playlist carries on."""
    if s.get("pending"):
        try:
            C.save_playlist(core.noop_playlist(C.HANDOFF))
        except NETERR as e:
            log.warning("Could not disarm handoff: %s", e)
    s["pending"] = None
    if why:
        note(s, why)


def mode_label(cfg, req):
    return "A-Mode" if not req else "B-Mode (%s out)" % ", ".join(element_names(cfg, sorted(req)))


def settle(s, playlist, req):
    s["applied"] = sorted(req)
    s["settled"] = {"sources": json.loads(json.dumps(s["sources"])), "playlist": playlist}


QUIET = False          # set by the monitor for quiet (time-of-day) changes


def tell(cfg, msg):
    """Mode-change notification, unless the change came from a quiet trigger."""
    if not QUIET:
        notify.send(cfg, "B-Mode", msg)


def reconcile(cfg, s, info, timing=None, reason="", fresh_ok=False):
    """Make the show match the required set of out elements."""
    timing = timing or cfg["defaultTiming"]
    req, cover = out_cover(cfg, s)
    force = blackout_only(s)
    applied = set(s.get("applied") or [])
    show, cur = core.find_show(cfg["shows"], info["playlist"]) if info["playing"] else (None, None)

    if not show:
        if req != applied:
            at, now = action_delta(cfg, applied, req, s=s, force=force)
            run_actions(now + at)
            note(s, "%s%s (no show playing; presets applied)" % (mode_label(cfg, req), reason), "mode")
        if s.get("pending"):
            s["pending"] = None
        settle(s, info["playlist"], req)
        return

    target = core.choose_variant(show, cover)
    if target["playlist"] == cur["playlist"]:
        p = s.get("pending")
        if req != applied:
            at, now = action_delta(cfg, applied, req, s=s, force=force)
            if p and p.get("same") and p.get("required") == sorted(req) and timing == "song":
                return                          # already armed for exactly this
            if p:
                disarm(s)
            # Blackouts (and presets) at the end of the song: hand off into the
            # same playlist at the next song, running the commands in between.
            if timing == "song" and at:
                t = plan(cfg, info, cur["playlist"], cur["playlist"])
                if t["row"] is not None or t["random"]:
                    run_actions(now)
                    capture_schedule_end(cfg, s, info)
                    C.save_playlist(core.handoff_playlist(C.HANDOFF, at, cur["playlist"], t["row"],
                                                          info["repeat"], t["random"]))
                    C.command("Insert Playlist After Current", C.HANDOFF, -1, -1)
                    s["pending"] = {"target": cur["playlist"], "required": sorted(req), "waiting": False,
                                    "armedAt": int(C.NOW()), "label": t["name"] if not t["random"] else "a random item",
                                    "row": t["row"], "how": t["how"], "from": cur["playlist"], "same": True,
                                    "fromIndex": info["index"], "immediate": [x for x in now]}
                    extra = (" Masked by presets: %s." % ", ".join(element_names(cfg, target["masked"]))
                             if target["masked"] else "")
                    msg = "%s%s: when this song ends.%s" % (mode_label(cfg, req), reason, extra)
                    note(s, msg, "mode")
                    tell(cfg, msg)
                    return
            run_actions(now + at)
            extra = (" Masked by presets: %s." % ", ".join(element_names(cfg, target["masked"]))
                     if target["masked"] else "")
            note(s, "%s%s.%s" % (mode_label(cfg, req), reason, extra), "mode")
            tell(cfg, "%s%s.%s" % (mode_label(cfg, req), reason, extra))
        elif p:
            disarm(s)
        settle(s, cur["playlist"], req)
        return

    p = s.get("pending")
    if p and p.get("target") == target["playlist"] and p.get("required") == sorted(req) and timing == "song":
        return                                  # already armed for exactly this
    presets, now_actions = action_delta(cfg, applied, req, s=s, force=force)
    # A show that has only just started (first item, not seen before) is
    # swapped from the top instead of matched mid-song.
    fresh = fresh_ok and info["index"] <= 1 and s.get("seen") != info["playlist"]
    t = plan(cfg, info, cur["playlist"], target["playlist"])
    if t["row"] is None and not t["random"]:
        if t["how"] == "none":
            s["pending"] = {"target": target["playlist"], "required": sorted(req), "waiting": True,
                            "armedAt": int(C.NOW()), "label": ""}
            note(s, "No matching song in %s yet; will try again at the next song" % target["playlist"])
            return
        note(s, "Cannot switch: playlist %s is empty" % target["playlist"], "error", logging.WARNING)
        return
    capture_schedule_end(cfg, s, info)
    label = t["name"] if not t["random"] else "a random item"
    masked = (" Masked by presets: %s." % ", ".join(element_names(cfg, target["masked"]))
              if target["masked"] else "")
    run_actions(now_actions)               # "blackout immediately" elements
    if fresh:
        run_actions(presets)
        C.command("Start Playlist At Item", target["playlist"], 1, "true" if info["repeat"] else "false",
                  "false", "false")
        settle(s, target["playlist"], req)
        s["pending"] = None
        msg = "Show started in %s: playing %s.%s" % (mode_label(cfg, req), target["playlist"], masked)
        note(s, msg, "mode")
        tell(cfg, msg)
        return
    if timing == "song":
        C.save_playlist(core.handoff_playlist(C.HANDOFF, presets, target["playlist"], t["row"],
                                              info["repeat"], t["random"]))
        C.command("Insert Playlist After Current", C.HANDOFF, -1, -1)
        s["pending"] = {"target": target["playlist"], "required": sorted(req), "waiting": False,
                        "armedAt": int(C.NOW()), "label": label, "row": t["row"], "how": t["how"],
                        "from": cur["playlist"],
                        "immediate": [cmd_args for cmd_args in now_actions]}
        msg = "%s%s: switching to %s at '%s' when this song ends.%s" % (
            mode_label(cfg, req), reason, target["playlist"], label, masked)
        note(s, msg, "mode")
        tell(cfg, msg)
        return
    saved = fade_out(cfg, s, info)
    try:
        run_actions(presets)
        if t["random"]:
            C.command("Start Playlist At Random Item", target["playlist"], "true" if info["repeat"] else "false")
        else:
            C.command("Start Playlist At Item", target["playlist"], t["row"],
                      "true" if info["repeat"] else "false", "false", "false")
        C.SLEEP(0.3)
    finally:
        fade_restore(cfg, s, saved)
    s["pending"] = None
    settle(s, target["playlist"], req)
    msg = "%s%s: now playing %s at '%s'.%s" % (mode_label(cfg, req), reason, target["playlist"], label, masked)
    note(s, msg, "mode")
    tell(cfg, msg)


def plan(cfg, info, src, dst):
    a_raw = C.get_playlist(src)
    a_merged = C.get_playlist(src, merge=True)
    b_raw = C.get_playlist(dst)
    t = core.resolve_target(a_merged, a_raw, info["index"], b_raw, cfg["matchMode"],
                            info["repeat"], cfg["noMatch"])
    t["random"] = t["how"] == "random"
    return t


TOKEN_MASK = "********"


def sync_power(cfg, s, info):
    """Keep each element's smart plug / projector in step with it. Only acts on
    a change of what it should be, so a plug you switch yourself stays put.

      - out (applied)                       -> off
      - out, but a return is armed          -> on now (warm-up during the rest of the song)
      - in, while a show plays              -> on
      - in, show about to start (monitor)   -> on, warm-up seconds early
      - otherwise (no show)                 -> leave it alone"""
    els = [e for e in cfg["elements"] if core.power_configured(e)]
    pw = s.setdefault("power", {})
    for k in [k for k in pw if k not in {e["id"] for e in els}]:
        pw.pop(k)
    jobs = []
    if not els:
        return jobs
    applied = set(s.get("applied") or [])
    pend = s.get("pending") or None
    pend_req = set(pend.get("required") or []) if pend else None
    will_out = set(core.expand_out(cfg, required(s))[0])
    win = s.get("window")
    for e in els:
        eid = e["id"]
        if eid in applied:
            want = "on" if pend_req is not None and eid not in pend_req else "off"
        elif info["playing"]:
            want = "on"
        elif win and eid not in will_out and win[0] - C.NOW() <= e["power"]["warmupSec"] + 30 and C.NOW() < win[1]:
            want = "on"
        else:
            continue
        st = pw.get(eid)
        if st is None and want == "on":
            pw[eid] = {"want": "on", "status": "on", "token": None}    # first look: assume it's on
            continue
        if st is None or st.get("want") != want:
            token = secrets.token_hex(4)
            pw[eid] = {"want": want, "token": token, "status": "turning " + want, "since": int(C.NOW())}
            jobs.append((eid, want, token))
            if want == "on":                # give it time to boot before its check counts
                s.setdefault("graceEl", {})[eid] = int(C.NOW()) + e["power"]["warmupSec"] + 60
            log.info("Power: %s -> %s", e["name"], want)
    return jobs


def finish(cfg, s, info):
    """Common tail: remember what we saw, publish state to Home Assistant."""
    s["seen"] = info["playlist"] if info["playing"] else ""
    jobs = sync_power(cfg, s, info)
    C.save_state(s)
    for eid, want, token in jobs:          # after saving: the job checks its token
        C.spawn("powerjob", eid, want, token)
    notify.publish_state(cfg, s, info)


# --------------------------------------------------------------------------
# Commands
# --------------------------------------------------------------------------
def start_grace(cfg, s, why):
    """Offline checks hold off while things boot (FPP starting, the show starting)."""
    mins = cfg.get("startupGraceMin", 3)
    if not mins:
        return
    until = int(C.NOW()) + mins * 60
    g = s.get("grace") or {}
    if g.get("until", 0) >= until:
        return
    s["grace"] = {"until": until, "why": why, "seen": []}
    log.info("Startup grace until %s (%s)", time.strftime("%H:%M:%S", time.localtime(until)), why)


def do_skip(rid, on="on"):
    """Skip tonight (or undo it) for a time-of-day trigger."""
    import datetime
    with C.Lock():
        cfg = C.load_config()
        r = next((x for x in cfg["rules"] if x["id"] == rid and x["type"] == "time_window"), None)
        if not r:
            print(json.dumps({"error": "No such time trigger"}))
            return
        night = core.show_night(datetime.datetime.fromtimestamp(C.NOW())).isoformat()
        r["params"]["skip"] = night if on == "on" else ""
        cfg = core.normalize_config(cfg)
        C.write_json(C.CONFIG_FILE, cfg)
        s = C.load_state()
        msg = ("Skipping '%s' tonight" if on == "on" else "'%s' is back on for tonight") % r["name"]
        C.history("manual", msg)
        note(s, msg + ".", "mode")
        C.save_state(s)
    print(json.dumps({"ok": True, "skip": r["params"]["skip"]}))


def close_questions(s, why):
    """Drop unanswered questions (their triggers count as handled)."""
    qs = s.get("questions") or {}
    if not qs:
        return
    n = len(qs)
    for qid, q in list(qs.items()):
        qs.pop(qid)
        s.setdefault("rules", {}).setdefault(q["rule"], {})["ack"] = True
    note(s, "%s: closed the unanswered question%s." % (why, "s" if n != 1 else ""), "question")


def dark_models(s):
    """Models blacked out by hand: {name: {since, by, waiting?, from?}}."""
    return s.setdefault("dark", {})


def element_blacked(s):
    """Models an element blackout is holding dark right now."""
    res = set()
    for ms in (s.get("blacked") or {}).values():
        res.update(ms or [])
    return res


def _split_models(arg):
    return [m.strip() for m in str(arg or "").split(",") if m.strip()]


def apply_dark(s, names, layout=None):
    """Black out these hand-picked models now (only names FPP knows)."""
    if layout is None:
        layout = fpp_layout()
    known = layout["names"]
    ok = [m for m in names if known is None or m in known]
    if ok:
        run_actions([("Overlay Model Fill", [",".join(ok), "Enabled", "#000000"])])
    for m in ok:
        d = dark_models(s).get(m)
        if d:
            d.pop("waiting", None)
            d.pop("from", None)
    return ok


def due_dark(s, info):
    """Hand blackouts waiting for the end of the song whose song has ended."""
    due = []
    for m, d in dark_models(s).items():
        if not d.get("waiting"):
            continue
        frm = d.get("from") or [None, None]
        if not info["playing"] or [info["playlist"], info["index"]] != frm:
            due.append(m)
    return due


def do_dark(action, models_arg="", timing="Now", origin="Manual"):
    """Black out (or restore) any FPP model by hand, outside elements and
    triggers. It stays dark until restored, through playlist changes and
    fppd restarts."""
    cfg, info = C.load_config(), C.status_info(C.get_status())
    auto = str(origin).lower().startswith("auto")
    who = "Home Assistant / automation" if auto else "Manual"
    with C.Lock():
        s = C.load_state()
        dark = dark_models(s)
        if action == "black":
            names = _split_models(models_arg)
            layout = fpp_layout()
            known = layout["names"]
            missing = [m for m in names if known is not None and m not in known]
            names = [m for m in names if m not in missing]
            if missing:
                note(s, "Black out: FPP has no model named %s" % ", ".join(missing), "error", logging.WARNING)
            if names:
                wait = str(timing).lower() in ("end of song", "song") and info["playing"]
                for m in names:
                    prev = dark.get(m)
                    dark[m] = {"since": prev["since"] if prev and not prev.get("waiting") else int(C.NOW()), "by": who}
                    if wait and not (prev and not prev.get("waiting")):
                        dark[m].update(waiting=True, **{"from": [info["playlist"], info["index"]]})
                now = [m for m in names if not dark[m].get("waiting")]
                if now:
                    apply_dark(s, now, layout)
                msg = "Blacked out %s by hand%s" % (", ".join(names), "" if now else " at the end of this song")
                C.history("manual", msg + " (%s)" % who.lower())
                note(s, msg + ".", "mode")
                notify.send(cfg, "B-Mode", msg + ". It stays dark until you restore it.")
        elif action == "restore":
            arg = str(models_arg or "").strip()
            names = list(dark) if arg.lower() in ("", "all", "*") else [m for m in _split_models(arg) if m in dark]
            if not names:
                note(s, "Restore: nothing blacked out by hand%s" % ("" if arg.lower() in ("", "all", "*") else " matches " + arg))
            else:
                held = element_blacked(s)
                release = [m for m in names if m not in held and not dark[m].get("waiting")]
                for m in names:
                    dark.pop(m, None)
                if release:
                    layout = fpp_layout()
                    if layout["names"] is not None:
                        release = [m for m in release if m in layout["names"]]
                    if release:
                        run_actions([("Overlay Model State", [",".join(release), "Disabled"])])
                kept = [m for m in names if m in held]
                msg = "Restored %s" % ", ".join(names)
                if kept:
                    msg += " (%s still out through B-Mode)" % ", ".join(kept)
                C.history("manual", msg + " (%s)" % who.lower())
                note(s, msg + ".", "mode")
                notify.send(cfg, "B-Mode", msg + ".")
        finish(cfg, s, info)


def do_request(action, timing, origin, elements_arg="", playlist_arg="", how_arg=""):
    cfg, info = C.load_config(), C.status_info(C.get_status())
    timing = {"end of song": "song", "song": "song", "now": "now"}.get(str(timing).lower(), cfg["defaultTiming"])
    auto = str(origin).lower().startswith("auto")
    sid = "external" if auto else "manual"
    with C.Lock():
        s = C.load_state()
        if action == "toggle":
            action = "return" if required(s) or (s.get("pending") and s["pending"].get("required")) else "enter"
        els = parse_elements(cfg, elements_arg)
        if action == "enter" and "black" in str(how_arg or "").lower():
            # Black out only: the show keeps its playlist; these just go dark.
            if not els:
                note(s, "Black out ignored: no elements given", "error")
            else:
                bsid = sid + "-blackout"
                add_source(s, bsid, els, ("Home Assistant / automation" if auto else "Manual") + ": black out only", auto)
                s["sources"][bsid]["blackoutOnly"] = True
                C.history("manual", "Black out %s requested by %s" % (", ".join(element_names(cfg, els)), sid))
                reconcile(cfg, s, info, timing)
        elif action == "enter" and str(playlist_arg or "").strip():
            # A chosen B-Mode playlist: the manual selection becomes exactly
            # what it leaves out (conditions still add theirs on top).
            show, _ = core.find_show(cfg["shows"], info["playlist"]) if info["playing"] else (None, None)
            omits = find_bmode(cfg, playlist_arg, show)
            if not omits:
                note(s, "Enter B-Mode ignored: %s is not a B-Mode playlist with elements ticked" % playlist_arg, "error")
            else:
                s["sources"][sid] = {"elements": sorted(omits), "label": ("Home Assistant / automation" if auto else "Manual")
                                     + ": " + str(playlist_arg).strip(), "since": int(C.NOW()), "auto": auto}
                C.history("manual", "Enter B-Mode %s (%s) requested by %s" % (
                    str(playlist_arg).strip(), ", ".join(element_names(cfg, omits)), sid))
                reconcile(cfg, s, info, timing)
        elif action == "enter":
            if not els:
                note(s, "Enter B-Mode ignored: no elements are set up (add them on the plugin page)", "error")
            else:
                add_source(s, sid, els, "Home Assistant / automation" if auto else "Manual", auto)
                C.history("manual", "Enter B-Mode (%s) requested by %s" % (", ".join(element_names(cfg, els)), sid))
                reconcile(cfg, s, info, timing)
        elif action == "return":
            target = set(els) if elements_arg and str(elements_arg).lower() not in ("all", "default", "*") else None
            for k in list(s["sources"]):
                src = s["sources"][k]
                if target is None:
                    del s["sources"][k]
                else:
                    src["elements"] = [e for e in src["elements"] if e not in target]
                    if not src["elements"]:
                        del s["sources"][k]
                if k.startswith("rule:") and k not in s["sources"]:
                    ack_rule(s, k[5:])          # manual override wins until the rule clears
            # Rules still tripped but not yet acted on are also acknowledged.
            for rid, rs in s["rules"].items():
                if rs.get("tripped") and target is None:
                    rs["ack"] = True
            C.history("manual", "Return to A-Mode%s requested by %s" % (
                "" if target is None else " (%s)" % ", ".join(element_names(cfg, sorted(target))), sid))
            reconcile(cfg, s, info, timing, " (returned by %s)" % ("automation" if auto else "hand"))
        finish(cfg, s, info)


def after_save(cfg, timing=None):
    """Settings were saved: forget removed elements and triggers, then bring
    the show in line with the new settings (nothing happens if nothing
    changed)."""
    try:
        info = C.status_info(C.get_status())
    except NETERR as e:
        log.warning("After save: no fppd status (%s)", e)
        info = None
    with C.Lock():
        s = C.load_state()
        gone = forget_removed(cfg, s)
        if gone:
            note(s, "Removed element(s) %s: no longer out; any blackout released" % ", ".join(gone))
        drop_orphans(cfg, s)
        if info:
            reconcile(cfg, s, info, timing, " (settings changed)")
            finish(cfg, s, info)
        else:
            C.save_state(s)


def impact(new_raw):
    """What saving `new_raw` would do right now. Changes nothing.

    Returns {"live", "playing", "impacts": [text], "trips": [text]}."""
    import copy
    old = C.load_config()
    new = core.normalize_config(new_raw)
    s_old = C.load_state()
    s_new = copy.deepcopy(s_old)
    release = []
    forget_removed(new, s_new, release)
    live_rules = {r["id"] for r in core.all_rules(new) if r["enabled"]}
    for k in list(s_new["sources"]):
        if k.startswith("rule:") and k[5:] not in live_rules:
            s_new["sources"].pop(k)
    try:
        info = C.status_info(C.get_status())
    except NETERR:
        info = {"playing": False, "playlist": "", "warnings": []}
    live = bool(info["playing"]) or bool(s_old.get("pending"))
    out = {"live": live, "playing": info.get("playlist") if info["playing"] else "", "impacts": [], "trips": []}
    names = lambda cfg, ids: ", ".join(element_names(cfg, sorted(ids)))  # noqa: E731
    req_old, cov_old = out_cover(old, s_old)
    req_new, cov_new = out_cover(new, s_new)
    imp = out["impacts"]
    for e in sorted(req_new - req_old):
        imp.append("take out " + names(new, [e]))
    for e in sorted(req_old - req_new):
        imp.append("bring back " + names(old, [e]) if e in {x["id"] for x in old["elements"]} else "bring back a removed element")
    # Playlist the show would play
    if info["playing"]:
        sh_new, cur = core.find_show(new["shows"], info["playlist"])
        sh_old, _ = core.find_show(old["shows"], info["playlist"])
        t_new = core.choose_variant(sh_new, cov_new)["playlist"] if sh_new else None
        t_old = core.choose_variant(sh_old, cov_old)["playlist"] if sh_old else None
        if t_new and t_new != t_old and t_new != info["playlist"]:
            imp.append("switch to " + t_new)
        elif sh_old and not sh_new and req_old:
            imp.append("stop managing " + info["playlist"])
    # Blackouts and presets
    lay = None
    def blacked(cfg, req):
        nonlocal lay
        res = set()
        for e in cfg["elements"]:
            if e["id"] in req and e["onOut"]["blackout"]:
                if lay is None:
                    lay = fpp_layout()
                res |= set(element_models(e, lay))
        return res
    b_old, b_new = blacked(old, req_old), blacked(new, req_new)
    for _cmd, args in release:
        b_old |= set(args[0].split(","))
    if b_new - b_old:
        imp.append("black out " + ", ".join(sorted(b_new - b_old)))
    if b_old - b_new:
        imp.append("release the blackout on " + ", ".join(sorted(b_old - b_new)))
    by_new = {e["id"]: e for e in new["elements"]}
    pre = [p for e in sorted(req_new - req_old) for p in by_new[e]["onOut"]["offPresets"]]
    pre += [p for e in sorted(req_old - req_new) if e in by_new for p in by_new[e]["onOut"]["onPresets"]]
    if pre:
        imp.append("run " + ", ".join(pre))
    # Triggers that would fire straight away on their latest reading
    old_rules = {r["id"]: r for r in core.all_rules(old)}
    for r in core.all_rules(new):
        if not r["enabled"] or r["id"].startswith("health-"):
            continue
        rs = s_old["rules"].get(r["id"]) or {}
        if rs.get("tripped"):
            continue
        v = rs.get("value")
        fires = False
        if r["type"] in core.NUMERIC_RULES and isinstance(v, (int, float)):
            fires = v >= r["params"]["enter"]
            o = old_rules.get(r["id"])
            if o and o["enabled"] and o["type"] == r["type"] and v >= o["params"]["enter"]:
                fires = False          # would already have fired with the old settings
        elif r["type"] == "warning_text" and r["params"].get("text"):
            fires = any(r["params"]["text"].lower() in w.lower() for w in info.get("warnings") or [])
            o = old_rules.get(r["id"])
            if o and o["enabled"] and o["params"].get("text", "").lower() == r["params"]["text"].lower():
                fires = False
        if fires and info["playing"] and not new["dryRun"]:
            u = {"wind_gust": " mph", "wind_speed": " mph", "rain_chance": "%", "snowfall": " in"}.get(r["type"], "")
            out["trips"].append("%s would trigger now%s" % (r["name"], " (%s%s)" % (v, u) if v is not None else ""))
    if old["dryRun"] and not new["dryRun"] and info["playing"]:
        active = [r["name"] for r in core.all_rules(new) if (s_old["rules"].get(r["id"]) or {}).get("tripped")]
        if active:
            imp.append("turn off dry run while %s is active" % ", ".join(active))
    if not info["playing"]:
        out["impacts"], out["trips"] = [], []
    return out


def do_cancel():
    cfg, info = C.load_config(), C.status_info(C.get_status())
    with C.Lock():
        s = C.load_state()
        if not s.get("pending"):
            note(s, "Nothing pending to cancel")
        else:
            settled = (s.get("settled") or {}).get("sources", {})
            for k in s["sources"]:
                if k.startswith("rule:") and k not in settled:
                    ack_rule(s, k[5:])
            for cmd, args in s["pending"].get("immediate") or []:
                if cmd == "Overlay Model Fill":       # undo an immediate blackout
                    run_actions([("Overlay Model State", [args[0], "Disabled"])])
            s["sources"] = json.loads(json.dumps(settled))
            disarm(s, "Pending mode change cancelled")
        finish(cfg, s, info)


def do_answer(qid, answer):
    cfg, info = C.load_config(), C.status_info(C.get_status())
    yes = str(answer).strip().lower() in ("yes", "y", "true", "1", "enable", "return")
    with C.Lock():
        s = C.load_state()
        q = s["questions"].pop(qid, None)
        if not q:
            note(s, "Answer for unknown or expired question %s ignored" % qid)
        else:
            rid = q["rule"]
            rs = s["rules"].setdefault(rid, {})
            if q["kind"] == "enter":
                if yes:
                    add_source(s, "rule:" + rid, q["elements"], q["label"], True)
                    C.history("answer", "Yes: enter B-Mode for '%s'" % q["label"])
                    reconcile(cfg, s, info, None, " because of %s" % q["label"])
                else:
                    rs["ack"] = True
                    note(s, "No: staying in the current mode despite '%s'" % q["label"], "answer")
            else:  # return
                if yes:
                    s["sources"].pop("rule:" + rid, None)
                    C.history("answer", "Yes: '%s' cleared, returning" % q["label"])
                    reconcile(cfg, s, info, None, " now that '%s' has cleared" % q["label"])
                else:
                    rs["stayAcked"] = True
                    note(s, "No: staying in B-Mode although '%s' cleared" % q["label"], "answer")
        finish(cfg, s, info)


def do_event():
    cfg, info = C.load_config(), C.status_info(C.get_status())
    with C.Lock():
        s = C.load_state()
        p = s.get("pending")
        name = info["playlist"]
        if p and not p.get("waiting"):
            if name == p["target"] and not (p.get("same") and info["index"] == p.get("fromIndex")):
                s["pending"] = None
                settle(s, name, set(p["required"]))
                note(s, "%s: now playing %s at '%s'" % (mode_label(cfg, set(p["required"])), name, p.get("label", "")), "mode")
            elif p.get("same") and name == p["target"]:
                pass                            # still the same song: wait for the handoff
            elif info["playing"] and name not in (p.get("from"), C.HANDOFF):
                disarm(s, "Pending mode change dropped: %s was started instead" % name)
            elif not info["playing"] and C.NOW() - p.get("armedAt", 0) > 5:
                s["pending"] = None
                note(s, "Pending mode change dropped: the show stopped")
        elif p and p.get("waiting"):
            s["pending"] = None
            reconcile(cfg, s, info)
        elif info["playing"]:
            show, cur = core.find_show(cfg["shows"], name)
            if show and core.choose_variant(show, out_cover(cfg, s)[1])["playlist"] != cur["playlist"]:
                reconcile(cfg, s, info, fresh_ok=True)  # e.g. the scheduler started the A-Mode playlist
        due = due_dark(s, info)
        if due:
            apply_dark(s, due)
            note(s, "Blacked out %s (end of song)." % ", ".join(due), "mode")
        if not info["playing"] and s.get("seen"):
            close_questions(s, "The show ended")
            s["showStopAt"] = int(C.NOW())
        if info["playing"] and not s.get("seen"):
            # A real start, not a brief stop while B-Mode switches playlists.
            stop = s.get("showStopAt")
            if not stop or C.NOW() - stop > 120:
                start_grace(cfg, s, "The show started")
        if not info["playing"] and s.get("seen") and not cfg["carryOver"]:
            for k in ("manual", "external"):
                s["sources"].pop(k, None)
        if s.get("schedEnd") and info["scheduled"]:
            if not core.find_show(cfg["shows"], name)[0]:
                s["schedEnd"] = None
        finish(cfg, s, info)
    ensure_monitor()


def do_startup():
    cfg = C.load_config()
    for _ in range(30):                    # fppd's API may not be up yet
        try:
            C.get_status()
            break
        except NETERR:
            C.SLEEP(2)
    info = C.status_info(C.get_status())
    with C.Lock():
        s = C.load_state()
        restore_saved_fade(s)
        if s.get("pending"):
            s["pending"] = None
            note(s, "fppd restarted; the pending mode change was dropped")
        req, _ = core.expand_out(cfg, required(s))
        if req:                             # overlays reset on restart: re-apply
            run_actions(action_delta(cfg, set(), req, all_now=True, s=s, force=blackout_only(s))[1])
            note(s, "fppd restarted in %s; re-applied element presets" % mode_label(cfg, req))
        s["applied"] = sorted(req)
        start_grace(cfg, s, "FPP started")
        if dark_models(s):                  # hand blackouts survive restarts
            ok = apply_dark(s, list(dark_models(s)))
            if ok:
                note(s, "fppd restarted; blacked out %s again (blacked out by hand)" % ", ".join(ok))
        if s.get("schedEnd"):
            if s["schedEnd"]["time"] > C.NOW():
                C.spawn("endwatch")
            else:
                s["schedEnd"] = None
        finish(cfg, s, info)
    ensure_monitor(force=True)


def do_endwatch():
    fd = C.try_singleton("endwatch")
    if fd is None:
        return
    try:
        while True:
            s = C.load_state()
            se = s.get("schedEnd")
            if not se:
                return
            left = se["time"] - C.NOW()
            if left <= 0:
                break
            C.SLEEP(min(30, left))
        cfg, info = C.load_config(), C.status_info(C.get_status())
        with C.Lock():
            s = C.load_state()
            se = s.get("schedEnd")
            if not se or se["time"] > C.NOW():
                return
            show, _ = core.find_show(cfg["shows"], info["playlist"])
            if info["playing"] and not info["scheduled"] and (show or info["playlist"] == C.HANDOFF):
                if s.get("pending"):
                    disarm(s)
                st = int(se.get("stopType") or 0)
                if st == 1:
                    C.command("Stop Now")
                else:
                    C.command("Stop Gracefully", "true" if st == 2 else "false")
                note(s, "Schedule end reached: stopped %s" % info["playlist"], "schedule")
            s["schedEnd"] = None
            finish(cfg, s, info)
    finally:
        os.close(fd)


# --------------------------------------------------------------------------
# Monitor process management
# --------------------------------------------------------------------------
def monitor_running():
    try:
        with open(C.PID_FILE) as fh:
            pid = int(fh.read().strip())
        os.kill(pid, 0)
        with open("/proc/%d/cmdline" % pid, "rb") as fh:
            return b"monitor" in fh.read()
    except (OSError, ValueError):
        return False


def ensure_monitor(force=False):
    cfg = C.load_config()
    if not core.all_rules(cfg) or monitor_running():
        return
    C.spawn("monitor")


def stop_monitor():
    try:
        with open(C.PID_FILE) as fh:
            pid = int(fh.read().strip())
        with open("/proc/%d/cmdline" % pid, "rb") as fh:
            if b"monitor" in fh.read():
                os.kill(pid, 15)
    except (OSError, ValueError):
        pass


# --------------------------------------------------------------------------
# Preview, tests, cleanup
# --------------------------------------------------------------------------
def do_preview():
    cfg, info = C.load_config(), C.status_info(C.get_status())
    s = C.load_state()
    req = required(s)
    out = {"playing": info["playlist"], "index": info["index"], "mode": mode_label(cfg, req),
           "out": element_names(cfg, sorted(req)), "action": None, "monitor": monitor_running()}
    show, cur = core.find_show(cfg["shows"], info["playlist"])
    # One entry per B-Mode playlist: what choosing it would actually play.
    others = set()
    for k, src in s["sources"].items():
        if k != "manual":
            others |= set(src["elements"])
    choices, seen = [], set()
    for sh in ([show] if info["playing"] and show else cfg["shows"]):
        for b in sh.get("bModes") or []:
            if not b.get("playlist") or b["playlist"] in seen:
                continue
            seen.add(b["playlist"])
            omits = find_bmode(cfg, b["playlist"], sh) or []
            ch = {"playlist": b["playlist"], "aMode": sh.get("aMode"), "omits": element_names(cfg, omits),
                  "current": bool(info["playing"] and cur and cur["playlist"] == b["playlist"])}
            if omits and info["playing"] and show:
                tv = core.choose_variant(show, core.expand_out(cfg, others | set(omits))[1])
                ch.update(result=tv["playlist"], masked=element_names(cfg, tv["masked"]))
            choices.append(ch)
    out["choices"] = choices
    if info["playing"] and show:
        # What "Enter B-Mode (all)" would do from here, or the pending target.
        want = req or set(all_element_ids(cfg))
        tv = core.choose_variant(show, core.expand_out(cfg, want)[1])
        if tv["playlist"] != cur["playlist"]:
            try:
                t = plan(cfg, info, cur["playlist"], tv["playlist"])
                out.update(action="enter" if not req else "current", to=tv["playlist"], row=t["row"],
                           target=t["name"], how=t["how"], masked=element_names(cfg, tv["masked"]))
            except NETERR as e:
                out["error"] = str(e)
    print(json.dumps(out))


def discover():
    """What FPP knows: models, output controllers, MultiSync devices."""
    lay = fpp_layout()
    out = {"models": [], "controllers": [], "remotes": [], "errors": list(lay["errors"])}
    models, outputs, mapping = lay["models"], lay["outputs"], lay["mapping"]
    ctl = {}
    for o in outputs:
        c = ctl.setdefault(o["address"], {"address": o["address"], "description": o["description"],
                                          "channels": 0, "models": []})
        c["channels"] += o["count"]
        if o["description"] and not c["description"]:
            c["description"] = o["description"]
    for m in models:
        name = m.get("Name")
        if not name:
            continue
        host = mapping.get(name)
        out["models"].append({"name": name, "start": m.get("StartChannel"), "count": m.get("ChannelCount"),
                              "controller": host})
        if host in ctl:
            ctl[host]["models"].append(name)
    out["controllers"] = sorted(ctl.values(), key=lambda c: c["address"])
    try:
        ms = C.get_json("/api/fppd/multiSyncSystems") or {}
        for sy in ms.get("systems") or []:
            if sy.get("local"):
                continue
            out["remotes"].append({"address": sy.get("address"), "hostname": sy.get("hostname"),
                                   "type": sy.get("type"), "mode": sy.get("fppModeString")})
    except NETERR as e:
        out["errors"].append("multisync: %s" % e)
    return out


def do_cleanup():
    stop_monitor()
    try:                                    # don't leave hand blackouts behind
        dark = list((C.load_state().get("dark") or {}))
        if dark:
            run_actions([("Overlay Model State", [",".join(dark), "Disabled"])])
    except (OSError, ValueError) + NETERR:
        pass
    try:
        C.http("DELETE", "/api/playlist/%s" % C.HANDOFF)
    except NETERR:
        pass
    try:
        notify.remove_discovery(C.load_config())
    except NETERR:
        pass


def main(argv):
    C.setup_logging()
    a = argv[1] if len(argv) > 1 else ""
    arg = lambda i, d="": argv[i] if len(argv) > i else d  # noqa: E731
    try:
        if a == "request":
            do_request(arg(2, "toggle"), arg(3, "Default"), arg(4, "Manual"), arg(5, "All"), arg(6, ""), arg(7, ""))
        elif a == "dark":
            do_dark(arg(2, "black"), arg(3, ""), arg(4, "Now"), arg(5, "Manual"))
        elif a == "cancel":
            do_cancel()
        elif a == "answer":
            do_answer(arg(2), arg(3, "no"))
        elif a == "event":
            do_event()
        elif a == "startup":
            do_startup()
        elif a == "endwatch":
            do_endwatch()
        elif a == "skip":
            do_skip(arg(2), arg(3, "on"))
        elif a == "powerjob":
            import power
            power.run_job(arg(2), arg(3), arg(4))
        elif a == "powertest":
            import power
            print(json.dumps(power.test(arg(2), arg(3))))
        elif a == "fppsensors":
            import sensors
            print(json.dumps(sensors.fpp_sensor_list(arg(2, ""))))
        elif a == "monitor":
            import monitor
            monitor.run()
        elif a == "check":
            import monitor
            print(json.dumps(monitor.check_once(arg(2))))
        elif a == "ensure-monitor":
            ensure_monitor()
        elif a == "stop-monitor":
            stop_monitor()
        elif a == "preview":
            do_preview()
        elif a == "test-notify":
            cfg = C.load_config()
            print(json.dumps(notify.send(cfg, "B-Mode test", "This is a test notification from B-Mode.", test=True)))
        elif a == "cleanup":
            do_cleanup()
        elif a == "discover":
            print(json.dumps(discover()))
        elif a == "save-config":
            # The page's settings, as JSON on stdin; normalised here so the
            # rules live in one place (swapcore.normalize_config).
            raw = json.loads(sys.stdin.read() or "{}")
            if isinstance(raw, dict) and raw.get("haToken") == TOKEN_MASK:
                raw["haToken"] = C.load_config()["haToken"]    # the page never sees the real token
            cfg = core.normalize_config(raw)
            C.write_json(C.CONFIG_FILE, cfg)
            print(json.dumps(dict(cfg, haToken=TOKEN_MASK if cfg["haToken"] else "")))
            sys.stdout.flush()
            after_save(cfg, {"song": "song", "now": "now"}.get(arg(2, "")))
            ensure_monitor()
        elif a == "impact":
            print(json.dumps(impact(json.loads(sys.stdin.read() or "{}"))))
        else:
            print(__doc__)
            return 2
        return 0
    except (NETERR + (TimeoutError,)) as e:
        log.warning("%s failed: %s", a, e)
        try:
            with C.Lock(wait=5):
                s = C.load_state()
                note(s, "%s failed: %s" % (a, e), "error", logging.WARNING)
                C.save_state(s)
        except (OSError, TimeoutError):
            pass
        return 1


if __name__ == "__main__":
    sys.exit(main(sys.argv))

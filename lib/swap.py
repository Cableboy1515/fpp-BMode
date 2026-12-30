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
  swap.py preview | test-notify | cleanup | save-config < json
"""

import json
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


def required(s):
    out = set()
    for src in s["sources"].values():
        out.update(src.get("elements") or [])
    return out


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
def run_presets(presets):
    for p in presets:
        try:
            C.command("Trigger Command Preset", p)
        except NETERR as e:
            log.warning("Preset '%s' failed: %s", p, e)


def preset_delta(cfg, applied, req):
    by = {e["id"]: e for e in cfg["elements"]}
    off = [p for eid in sorted(req - applied) if eid in by for p in by[eid]["offPresets"]]
    on = [p for eid in sorted(applied - req) if eid in by for p in by[eid]["onPresets"]]
    return off + on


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


def reconcile(cfg, s, info, timing=None, reason="", fresh_ok=False):
    """Make the show match the required set of out elements."""
    timing = timing or cfg["defaultTiming"]
    req = required(s)
    applied = set(s.get("applied") or [])
    show, cur = core.find_show(cfg["shows"], info["playlist"]) if info["playing"] else (None, None)

    if not show:
        if req != applied:
            run_presets(preset_delta(cfg, applied, req))
            note(s, "%s%s (no show playing; presets applied)" % (mode_label(cfg, req), reason), "mode")
        if s.get("pending"):
            s["pending"] = None
        settle(s, info["playlist"], req)
        return

    target = core.choose_variant(show, req)
    if target["playlist"] == cur["playlist"]:
        if s.get("pending"):
            disarm(s)
        if req != applied:
            run_presets(preset_delta(cfg, applied, req))
            extra = (" Masked by presets: %s." % ", ".join(element_names(cfg, target["masked"]))
                     if target["masked"] else "")
            note(s, "%s%s.%s" % (mode_label(cfg, req), reason, extra), "mode")
            notify.send(cfg, "B-Mode", "%s%s.%s" % (mode_label(cfg, req), reason, extra))
        settle(s, cur["playlist"], req)
        return

    p = s.get("pending")
    if p and p.get("target") == target["playlist"] and p.get("required") == sorted(req) and timing == "song":
        return                                  # already armed for exactly this
    presets = preset_delta(cfg, applied, req)
    # A show that has only just started (first item, not seen before) is
    # swapped from the top instead of matched mid-song.
    fresh = fresh_ok and info["index"] <= 1 and s.get("seen") != info["playlist"]
    t = plan(cfg, info, cur["playlist"], target["playlist"])
    if t["row"] is None and not t["random"]:
        if t["how"] == "none":
            s["pending"] = {"target": target["playlist"], "required": sorted(req), "waiting": True,
                            "armedAt": int(C.NOW()), "label": "", "presets": presets}
            note(s, "No matching song in %s yet; will try again at the next song" % target["playlist"])
            return
        note(s, "Cannot switch: playlist %s is empty" % target["playlist"], "error", logging.WARNING)
        return
    capture_schedule_end(cfg, s, info)
    label = t["name"] if not t["random"] else "a random item"
    masked = (" Masked by presets: %s." % ", ".join(element_names(cfg, target["masked"]))
              if target["masked"] else "")
    if fresh:
        run_presets(presets)
        C.command("Start Playlist At Item", target["playlist"], 1, "true" if info["repeat"] else "false",
                  "false", "false")
        settle(s, target["playlist"], req)
        s["pending"] = None
        msg = "Show started in %s: playing %s.%s" % (mode_label(cfg, req), target["playlist"], masked)
        note(s, msg, "mode")
        notify.send(cfg, "B-Mode", msg)
        return
    if timing == "song":
        C.save_playlist(core.handoff_playlist(C.HANDOFF, presets, target["playlist"], t["row"],
                                              info["repeat"], t["random"]))
        C.command("Insert Playlist After Current", C.HANDOFF, -1, -1)
        s["pending"] = {"target": target["playlist"], "required": sorted(req), "waiting": False,
                        "armedAt": int(C.NOW()), "label": label, "row": t["row"], "how": t["how"],
                        "from": cur["playlist"]}
        msg = "%s%s: switching to %s at '%s' when this song ends.%s" % (
            mode_label(cfg, req), reason, target["playlist"], label, masked)
        note(s, msg, "mode")
        notify.send(cfg, "B-Mode", msg)
        return
    saved = fade_out(cfg, s, info)
    try:
        run_presets(presets)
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
    notify.send(cfg, "B-Mode", msg)


def plan(cfg, info, src, dst):
    a_raw = C.get_playlist(src)
    a_merged = C.get_playlist(src, merge=True)
    b_raw = C.get_playlist(dst)
    t = core.resolve_target(a_merged, a_raw, info["index"], b_raw, cfg["matchMode"],
                            info["repeat"], cfg["noMatch"])
    t["random"] = t["how"] == "random"
    return t


def finish(cfg, s, info):
    """Common tail: remember what we saw, publish state to Home Assistant."""
    s["seen"] = info["playlist"] if info["playing"] else ""
    C.save_state(s)
    notify.publish_state(cfg, s, info)


# --------------------------------------------------------------------------
# Commands
# --------------------------------------------------------------------------
def do_request(action, timing, origin, elements_arg=""):
    cfg, info = C.load_config(), C.status_info(C.get_status())
    timing = {"end of song": "song", "song": "song", "now": "now"}.get(str(timing).lower(), cfg["defaultTiming"])
    auto = str(origin).lower().startswith("auto")
    sid = "external" if auto else "manual"
    with C.Lock():
        s = C.load_state()
        if action == "toggle":
            action = "return" if required(s) or (s.get("pending") and s["pending"].get("required")) else "enter"
        els = parse_elements(cfg, elements_arg)
        if action == "enter":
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
            if name == p["target"]:
                s["pending"] = None
                settle(s, name, set(p["required"]))
                note(s, "%s: now playing %s at '%s'" % (mode_label(cfg, set(p["required"])), name, p.get("label", "")), "mode")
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
            if show and core.choose_variant(show, required(s))["playlist"] != cur["playlist"]:
                reconcile(cfg, s, info, fresh_ok=True)  # e.g. the scheduler started the A-Mode playlist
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
        req = required(s)
        if req:                             # overlays reset on restart: re-apply
            run_presets(preset_delta(cfg, set(), req))
            note(s, "fppd restarted in %s; re-applied element presets" % mode_label(cfg, req))
        s["applied"] = sorted(req)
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
    if not cfg["rules"] or monitor_running():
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
    if info["playing"] and show:
        # What "Enter B-Mode (all)" would do from here, or the pending target.
        want = req or set(all_element_ids(cfg))
        tv = core.choose_variant(show, want)
        if tv["playlist"] != cur["playlist"]:
            try:
                t = plan(cfg, info, cur["playlist"], tv["playlist"])
                out.update(action="enter" if not req else "current", to=tv["playlist"], row=t["row"],
                           target=t["name"], how=t["how"], masked=element_names(cfg, tv["masked"]))
            except NETERR as e:
                out["error"] = str(e)
    print(json.dumps(out))


def do_cleanup():
    stop_monitor()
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
            do_request(arg(2, "toggle"), arg(3, "Default"), arg(4, "Manual"), arg(5, "All"))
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
        elif a == "save-config":
            # The page's settings, as JSON on stdin; normalised here so the
            # rules live in one place (swapcore.normalize_config).
            cfg = core.normalize_config(json.loads(sys.stdin.read() or "{}"))
            C.write_json(C.CONFIG_FILE, cfg)
            print(json.dumps(cfg))
            ensure_monitor()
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

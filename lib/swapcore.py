"""fpp-BMode: pure logic (no I/O), so it can be unit-tested.

Terminology
  row      1-based row of a playlist *file* across leadIn + mainPlaylist +
           leadOut. This is what FPP's "Start Playlist At Item" takes.
  loaded   1-based position in the playlist as fppd loaded it, with
           sub-playlists expanded. This is what /api/fppd/status reports
           as current_playlist.index.
"""

import json
import os
import re

SECTIONS = ("leadIn", "mainPlaylist", "leadOut")
PLAYABLE = ("both", "media", "sequence")
MEDIA_EXT = re.compile(r"\.(mp3|m4a|aac|ogg|oga|flac|wav|mp4|mkv|mov|avi|webm|fseq|eseq)$", re.I)

MATCH_MODES = ("song", "position", "song_position")


def pretty(name):
    if not name:
        return ""
    return MEDIA_EXT.sub("", os.path.basename(str(name)))


def song_key(e):
    """Identity of an entry's song: its audio file, else its sequence file.

    Matching on the audio file is what lets a projector .fseq in one
    playlist pair up with a flood-light .fseq in the other: the music is
    the same file."""
    if not isinstance(e, dict) or e.get("type") not in PLAYABLE:
        return ""
    if e.get("type") in ("both", "media") and e.get("mediaName"):
        return pretty(e["mediaName"]).casefold()
    return pretty(e.get("sequenceName")).casefold()


def display_name(e):
    if not isinstance(e, dict):
        return ""
    if e.get("type") in ("both", "media"):
        return pretty(e.get("mediaName") or e.get("sequenceName"))
    if e.get("type") == "sequence":
        return pretty(e.get("sequenceName"))
    return e.get("type", "")


def is_enabled(e):
    try:
        return int(e.get("enabled", 1) or 0) != 0
    except (TypeError, ValueError):
        return True


def rows(pl):
    """[(row, section, entry)] for a playlist file (no sub-playlist merge)."""
    out = []
    n = 0
    for s in SECTIONS:
        for e in (pl or {}).get(s) or []:
            if isinstance(e, dict):
                n += 1
                out.append((n, s, e))
    return out


def main_bounds(rws):
    m = [r for r, s, _ in rws if s == "mainPlaylist"]
    return (m[0], m[-1]) if m else (None, None)


def first_main_row(rws):
    first, _ = main_bounds(rws)
    return first if first else (rws[0][0] if rws else None)


def next_row(rws, row, repeat):
    """Row that plays after `row`, following FPP's section order."""
    if not rws:
        return None
    first, last = main_bounds(rws)
    if repeat and first and row == last:
        return first
    return row + 1 if row < len(rws) else None


def playable_rows_after(rws, row, repeat, limit=None):
    """Rows that will play after `row`, in order, at most one loop."""
    out = []
    seen = set()
    r = row
    for _ in range(limit or (len(rws) + 1)):
        r = next_row(rws, r, repeat)
        if r is None or r in seen:
            break
        seen.add(r)
        e = rws[r - 1][2]
        if e.get("type") in PLAYABLE and is_enabled(e):
            out.append(r)
    return out


def find_song(rws, key, near_fraction):
    """Row of an enabled entry for `key`; the occurrence nearest the same
    relative spot in the playlist wins (handles a song used twice)."""
    hits = [r for r, _, e in rws if is_enabled(e) and song_key(e) == key and key]
    if not hits:
        return None
    target = near_fraction * len(rws)
    return min(hits, key=lambda r: (abs(r - target), r))


def current_entry(a_merged_rows, a_raw_rows, loaded_index):
    """(entry, row_in_merged_list, list_used) for what is playing in A."""
    lst = a_merged_rows if a_merged_rows else a_raw_rows
    if not lst or loaded_index < 1 or loaded_index > len(lst):
        return None, None, lst
    return lst[loaded_index - 1][2], loaded_index, lst


def resolve_target(a_merged, a_raw, loaded_index, b_raw, mode="song", repeat=True,
                   no_match="top"):
    """Work out where Playlist B should start when the current item of A ends.

    Returns dict: {row, name, how} or {row: None, how: reason}.
      how: 'random'         B is a shuffled playlist
           'after-current'  current song found in B; start at what follows it
           'next-song'      a later song of A found in B
           'position'       row-for-row
           'top'            nothing matched; top of B's main section
           'none'           nothing matched and no_match == 'skip'
    """
    b_rows = rows(b_raw)
    if not b_rows:
        return {"row": None, "how": "empty", "name": ""}
    if b_raw.get("random") not in (None, 0, "0", False, ""):
        return {"row": None, "how": "random", "name": "(shuffle)"}
    a_m = rows(a_merged)
    a_r = rows(a_raw)
    cur, cur_pos, a_list = current_entry(a_m, a_r, loaded_index)

    def out(row, how):
        # Name the first song that will actually play from `row` (the row
        # itself may be a pause between songs).
        e = b_rows[row - 1][2]
        if not (e.get("type") in PLAYABLE and is_enabled(e)):
            later = playable_rows_after(b_rows, row, repeat)
            e = b_rows[later[0] - 1][2] if later else e
        return {"row": row, "how": how, "name": display_name(e)}

    if mode in ("song", "song_position") and cur is not None:
        frac = (cur_pos - 0.5) / max(1, len(a_list))
        key = song_key(cur)
        if key:
            hit = find_song(b_rows, key, frac)
            if hit:
                for nxt in [next_row(b_rows, hit, repeat)]:
                    if nxt:
                        return out(nxt, "after-current")
        for r in playable_rows_after(a_list, cur_pos, repeat):
            k = song_key(a_list[r - 1][2])
            hit = find_song(b_rows, k, (r - 0.5) / max(1, len(a_list)))
            if hit:
                return out(hit, "next-song")

    if mode in ("position", "song_position") and cur_pos:
        # Position counts file rows; with sub-playlists in A this is the
        # loaded position, which can differ - the page warns about that.
        if cur_pos <= len(b_rows):
            nxt = next_row(b_rows, cur_pos, repeat)
        else:
            nxt = first_main_row(b_rows) if repeat else None
        if nxt:
            return out(nxt, "position")

    if no_match == "skip":
        return {"row": None, "how": "none", "name": ""}
    top = first_main_row(b_rows)
    return out(top, "top") if top else {"row": None, "how": "empty", "name": ""}


def find_show(shows, playlist_name):
    """(show, variant) where variant is {"playlist", "omits"}; A-Mode has
    omits == []. (None, None) if the playlist is not part of a show."""
    if not playlist_name:
        return None, None
    for sh in shows or []:
        if playlist_name == sh.get("aMode"):
            return sh, {"playlist": sh["aMode"], "omits": []}
        for b in sh.get("bModes") or []:
            if playlist_name == b.get("playlist"):
                return sh, b
    return None, None


def choose_variant(show, required):
    """Pick the playlist of `show` for the set of elements that must be out.

    Prefer a playlist that leaves out every required element and the fewest
    extra ones (so as much of the show as possible keeps running). If none
    covers them all, take the one covering the most; the remainder is
    returned as `masked` (their off-presets keep them dark)."""
    required = set(required or [])
    cands = [{"playlist": show["aMode"], "omits": []}] + list(show.get("bModes") or [])
    full = [(len(c["omits"]), i, c) for i, c in enumerate(cands) if required <= set(c["omits"])]
    if full:
        c = min(full)[2]
        return {"playlist": c["playlist"], "omits": list(c["omits"]), "masked": []}
    best = max(cands, key=lambda c: (len(required & set(c["omits"])),
                                     -len(set(c["omits"]) - required), -cands.index(c)))
    return {"playlist": best["playlist"], "omits": list(best["omits"]),
            "masked": sorted(required - set(best["omits"]))}


def numeric_trip(value, enter, exit_, tripped, low=False):
    """Hysteresis: trips at value >= enter, clears only below exit_.
    With low: trips at value <= enter, clears only above exit_."""
    if value is None:
        return tripped
    if low:
        return value <= exit_ if tripped else value <= enter
    if tripped:
        return value >= exit_
    return value >= enter


def to_unit(v, src, dst):
    """Convert a temperature between 'F' and 'C'."""
    if v is None or src == dst:
        return v
    return round((v - 32) * 5 / 9, 1) if dst == "C" else round(v * 9 / 5 + 32, 1)


def window_values(times, values, start, end):
    """Values of hourly series whose hour overlaps [start, end] (epochs)."""
    out = []
    for t, v in zip(times or [], values or []):
        if v is None:
            continue
        if t + 3600 > start and t <= end:
            out.append(v)
    return out


RULE_TYPES = {
    # type: (kind, label)
    "wind_gust": ("weather", "Forecast wind gusts (mph)"),
    "wind_speed": ("weather", "Forecast sustained wind (mph)"),
    "rain_chance": ("weather", "Forecast chance of rain (%)"),
    "snowfall": ("weather", "Forecast snowfall during the show (in)"),
    "nws_alert": ("weather", "NWS alert in effect (US)"),
    "temp_low": ("weather", "Temperature too cold"),
    "temp_high": ("weather", "Temperature too hot"),
    "warning_text": ("device", "FPP warning contains text"),
    "time_window": ("time", "Time of day"),
    # Element health checks (built from each element's hardware link):
    "output_down": ("device", "FPP output controller unreachable"),
    "ping": ("device", "Device does not answer ping"),
    "tcp": ("device", "Device port closed"),
    "http": ("device", "Web check fails"),
    "fpp_remote": ("device", "Remote FPP player offline"),
    "wled": ("device", "WLED device offline"),
}
CONDITION_TYPES = ("wind_gust", "wind_speed", "rain_chance", "snowfall", "nws_alert", "temp_low", "temp_high",
                   "warning_text", "time_window")
HOST_TYPES = ("none", "fpp_output", "fpp_remote", "wled", "ping", "tcp", "http")
ELEMENT_KINDS = ("controller", "item", "custom")
CONFIG_VERSION = 2
NUMERIC_RULES = ("wind_gust", "wind_speed", "rain_chance", "snowfall", "temp_low", "temp_high")
NUMERIC_DEFAULTS = {"wind_gust": (30, 22), "wind_speed": (20, 15), "rain_chance": (70, 40),
                    "snowfall": (2, 0.5), "temp_low": (40, 45), "temp_high": (95, 90)}
TEMP_RULES = ("temp_low", "temp_high")
LOW_RULES = ("temp_low",)          # trip when the value falls to or below the threshold
SENSOR_TYPES = ("mqtt", "http", "ha", "fpp")
POWER_TYPES = ("none", "shelly1", "shelly2", "tasmota", "esphome", "mqtt", "ha", "url")


def slug(text):
    s = re.sub(r"[^a-z0-9]+", "-", str(text).lower()).strip("-")
    return s[:40] or "x"


def _names(v, limit=10):
    return [str(x).strip()[:128] for x in (v if isinstance(v, list) else []) if str(x).strip()][:limit]


def _int(v, lo, hi, default):
    try:
        return max(lo, min(hi, int(float(v))))
    except (TypeError, ValueError):
        return default


def _num(v, lo, hi, default):
    try:
        return max(lo, min(hi, round(float(v), 2)))
    except (TypeError, ValueError):
        return default


DEFAULT_CONFIG = {
    "version": CONFIG_VERSION,
    "elements": [],
    "shows": [],
    "rules": [],
    "matchMode": "song",
    "noMatch": "top",
    "defaultTiming": "song",
    "fadeAudio": True,
    "fadeLights": False,
    "fadeOutSeconds": 2,
    "fadeIn": False,
    "fadeInSeconds": 2,
    "carryOver": True,
    "enforceScheduleEnd": True,
    "leadHours": 3,
    "checkSeconds": 15,
    "startupGraceMin": 3,    # offline checks wait this long after FPP or the show starts
    "weatherMinutes": 20,
    "dryRun": False,
    "weatherEnabled": False,
    "notifyMqtt": False,     # Home Assistant: off until you set it up
    "notifyEmail": True,     # email (through FPP's Email settings) is the main channel
    "emailTo": "",
    "setupDone": False,      # first-run wizard finished or skipped
    "tempUnit": "F",
    "haUrl": "",             # Home Assistant, for HA sensors and switches (not notifications)
    "haToken": "",
}


HOST_RE = re.compile(r"^[A-Za-z0-9.\-:\[\]]{1,253}$")


def normalize_host(h):
    h = h if isinstance(h, dict) else {}
    t = h.get("type") if h.get("type") in HOST_TYPES else "none"
    out = {"type": t}
    if t == "none":
        return out
    if t == "http":
        url = str(h.get("url") or "").strip()
        if not re.match(r"^https?://[^\s]+$", url) or len(url) > 300:
            return {"type": "none"}
        out.update(url=url, expectStatus=_int(h.get("expectStatus"), 100, 599, 200),
                   expectText=str(h.get("expectText") or "")[:128])
        return out
    addr = str(h.get("address") or "").strip()
    if not HOST_RE.match(addr):
        return {"type": "none"}
    out["address"] = addr
    if t == "tcp":
        out["port"] = _int(h.get("port"), 1, 65535, 80)
    if t == "fpp_remote" and h.get("mode") in ("remote", "player"):
        out["mode"] = h["mode"]          # as FPP's MultiSync list reported it (display only)
    return out


def normalize_element(e, ids):
    if not isinstance(e, dict) or not str(e.get("name") or "").strip():
        return None
    eid = slug(e.get("id") or e["name"])
    while eid in ids:
        eid += "-2"
    ids.add(eid)
    hl = e.get("health") if isinstance(e.get("health"), dict) else {}
    oo = e.get("onOut") if isinstance(e.get("onOut"), dict) else {}
    host = normalize_host(e.get("host"))
    kind = e.get("kind") if e.get("kind") in ELEMENT_KINDS else "custom"
    # A remote player drives its own lights: an overlay here can't reach them.
    blackout = bool(oo.get("blackout", True)) and host["type"] != "fpp_remote"
    return {
        "id": eid,
        "name": str(e["name"]).strip()[:48],
        "kind": kind,
        "models": _names(e.get("models"), 1000),
        "host": host,
        "health": {
            # A model has no hardware of its own: it's covered by its controller's check.
            "enabled": bool(hl.get("enabled", True)) and kind != "item",
            # Until you choose (actionChosen false) it behaves as "ask".
            "action": hl.get("action") if hl.get("action") in ("notify", "ask", "auto") else "ask",
            "actionChosen": bool(hl.get("actionChosen", True)),
            "askTimeoutMin": _int(hl.get("askTimeoutMin"), 1, 240, 15),
            "askAutoSwitch": bool(hl.get("askAutoSwitch", False)),
            "clearMinutes": _int(hl.get("clearMinutes"), 0, 240, 5),
            "onClear": hl.get("onClear") if hl.get("onClear") in ("auto", "ask", "stay") else "auto",
        },
        "onOut": {
            "switch": bool(oo.get("switch", True)),
            "blackout": blackout,
            "blackoutNow": bool(oo.get("blackoutNow", False)),
            # Controllers: also black out every model FPP maps to it, looked up live.
            "allModels": bool(oo.get("allModels", True)),
            "offPresets": _names(oo.get("offPresets")),
            "onPresets": _names(oo.get("onPresets")),
        },
        "power": normalize_power(e.get("power")),
    }


def _url(v):
    v = str(v or "").strip()
    return v if re.match(r"^https?://[^\s]+$", v) and len(v) <= 300 else ""


def normalize_power(p):
    """A smart plug (and optionally a PJLink projector) that follows the element:
    off while it's out, on when it's back."""
    p = p if isinstance(p, dict) else {}
    t = p.get("type") if p.get("type") in POWER_TYPES else "none"
    out = {"type": t}
    if t in ("shelly1", "shelly2", "tasmota", "esphome"):
        host = str(p.get("host") or "").strip()
        if not HOST_RE.match(host):
            out = {"type": "none"}
        else:
            out["host"] = host
            if t == "esphome":
                sid = re.sub(r"[^a-z0-9_]", "", str(p.get("switchId") or "").lower())[:64]
                out["switchId"] = sid or "relay"
            elif t == "tasmota":
                out["channel"] = _int(p.get("channel"), 1, 8, 1)
            else:
                out["channel"] = _int(p.get("channel"), 0, 8, 0)
    elif t == "mqtt":
        topic = str(p.get("topic") or "").strip()[:200]
        if not topic or any(c in topic for c in "#+"):
            out = {"type": "none"}
        else:
            out.update(topic=topic, onPayload=str(p.get("onPayload") if p.get("onPayload") is not None else "ON")[:100],
                       offPayload=str(p.get("offPayload") if p.get("offPayload") is not None else "OFF")[:100])
    elif t == "ha":
        ent = str(p.get("entity") or "").strip().lower()
        if not re.fullmatch(r"[a-z_]+\.[a-z0-9_]+", ent):
            out = {"type": "none"}
        else:
            out["entity"] = ent
    elif t == "url":
        on, off = _url(p.get("onUrl")), _url(p.get("offUrl"))
        if not on or not off:
            out = {"type": "none"}
        else:
            out.update(onUrl=on, offUrl=off, method="POST" if p.get("method") == "POST" else "GET")
    pj = p.get("pjlink") if isinstance(p.get("pjlink"), dict) else {}
    pjh = str(pj.get("host") or "").strip()
    ok = bool(HOST_RE.match(pjh))
    out["pjlink"] = {
        "enabled": bool(pj.get("enabled")) and ok,
        "host": pjh if ok else "",
        "password": str(pj.get("password") or "")[:32],
        # Lamp projectors run their fan after switching off: wait before cutting power.
        "cooldownSec": _int(pj.get("cooldownSec"), 0, 900, 90),
    }
    out["warmupSec"] = _int(p.get("warmupSec"), 0, 900, 60)
    return out


def power_configured(e):
    p = e.get("power") or {}
    return p.get("type", "none") != "none" or bool((p.get("pjlink") or {}).get("enabled"))


HOST_TO_RULE = {"fpp_output": "output_down", "fpp_remote": "fpp_remote", "wled": "wled",
                "ping": "ping", "tcp": "tcp", "http": "http"}


def health_rules(cfg):
    """Each element with a hardware link gets a built-in 'offline' rule."""
    out = []
    for e in cfg["elements"]:
        h = e["host"]
        if h["type"] == "none":
            continue
        t = HOST_TO_RULE[h["type"]]
        if t == "output_down":
            params = {"text": h["address"]}
        elif t == "http":
            params = {k: h[k] for k in ("url", "expectStatus", "expectText")}
        else:
            params = {"host": h["address"]}
            if t == "tcp":
                params["port"] = h["port"]
        hl = e["health"]
        out.append({"id": "health-" + e["id"], "name": "%s offline" % e["name"], "enabled": hl["enabled"],
                    "type": t, "params": params, "elements": [e["id"]], "action": hl["action"],
                    "askTimeoutMin": hl["askTimeoutMin"], "askAutoSwitch": hl["askAutoSwitch"],
                    "clearMinutes": hl["clearMinutes"], "onClear": hl["onClear"], "health": True})
    return out


def all_rules(cfg):
    return cfg["rules"] + health_rules(cfg)


def host_key(h):
    return (h.get("type"), (h.get("address") or h.get("url") or "").lower())


def hosted_items(cfg, controller):
    """Item elements that live on a controller element (same hardware link)."""
    k = host_key(controller["host"])
    if controller["host"]["type"] == "none":
        return []
    return [e for e in cfg["elements"] if e["id"] != controller["id"] and e["kind"] != "controller"
            and host_key(e["host"]) == k]


def expand_out(cfg, out_ids):
    """Out elements -> (cover, models).

    A controller that is out takes every item on it out too. For choosing a
    playlist, a controller with items is represented by those items (a "No
    Tree" playlist covers a dead controller that only runs the tree); a
    controller without items stands for itself. Only elements set to switch
    playlists count for cover; blackout uses every out element's models."""
    by = {e["id"]: e for e in cfg["elements"]}
    out = set(i for i in out_ids if i in by)
    for i in list(out):
        if by[i]["kind"] == "controller":
            out.update(x["id"] for x in hosted_items(cfg, by[i]))
    cover = set()
    for i in out:
        e = by[i]
        if not e["onOut"]["switch"]:
            continue
        if e["kind"] == "controller" and hosted_items(cfg, e):
            continue
        cover.add(i)
    return out, cover


def map_models_to_controllers(models, outputs):
    """Pure: which controller address carries most of each model's channels.

    models  = [{"Name", "StartChannel", "ChannelCount"}] (1-based, FPP config)
    outputs = [{"address", "start", "count", "description"}] (1-based)"""
    res = {}
    for m in models:
        try:
            ms, mc = int(m.get("StartChannel") or 0), int(m.get("ChannelCount") or 0)
        except (TypeError, ValueError):
            continue
        if ms <= 0 or mc <= 0:
            continue
        me = ms + mc - 1
        best, best_n = None, 0
        for o in outputs:
            os_, oe = o["start"], o["start"] + o["count"] - 1
            n = min(me, oe) - max(ms, os_) + 1
            if n > best_n:
                best, best_n = o["address"], n
        if best:
            res[m.get("Name")] = best
    return res


def normalize_sensor(x):
    """Where a temperature reading comes from."""
    x = x if isinstance(x, dict) else {}
    t = x.get("type") if x.get("type") in SENSOR_TYPES else "mqtt"
    host = str(x.get("host") or "").strip()
    unit = x.get("unit") if x.get("unit") in ("F", "C") else ("C" if t == "fpp" else "F")
    return {
        "type": t,
        "topic": str(x.get("topic") or "").strip()[:200],            # mqtt
        "url": _url(x.get("url")),                                   # http
        "path": str(x.get("path") or "").strip()[:100],              # JSON field, e.g. temperature or ext.0.tC
        "entity": str(x.get("entity") or "").strip().lower()[:100],  # ha
        "host": host if HOST_RE.match(host) else "",                 # fpp: "" = this player
        "label": str(x.get("label") or "").strip()[:64],             # fpp sensor label
        "unit": "C" if t == "fpp" else unit,                         # FPP reports Celsius
    }


def _hhmm(v, default):
    m = re.fullmatch(r"([01]?\d|2[0-3]):([0-5]\d)", str(v or "").strip())
    return "%02d:%02d" % (int(m.group(1)), int(m.group(2))) if m else default


def _mins(hhmm):
    h, m = hhmm.split(":")
    return int(h) * 60 + int(m)


def time_state(params, now):
    """Is a time-of-day trigger in effect at `now` (a datetime)?

    Returns (active, night, why). `night` is the date of the evening the
    show belongs to: after midnight still counts as the night before. Days,
    excluded dates and Skip tonight are judged by that night."""
    import datetime as _dt
    m = now.hour * 60 + now.minute
    start = _mins(params["start"])
    end = _mins(params["end"]) if params.get("end") else None
    today, yesterday = now.date(), now.date() - _dt.timedelta(days=1)
    if end is not None and end > start:                 # e.g. 18:00-22:00
        inside, night = start <= m < end, today
    else:                                               # crosses midnight, or until the show ends
        cut = end if end is not None else (12 * 60 if start >= 12 * 60 else 0)
        if m >= start:
            inside, night = True, today
        elif m < cut:
            inside, night = True, yesterday
        else:
            inside, night = False, today
    if not inside:
        return False, night, "outside the hours"
    if night.weekday() not in params["days"]:
        return False, night, "not on %s" % night.strftime("%A")
    if night.strftime("%m-%d") in params["exclude"]:
        return False, night, "%s is excluded" % night.strftime("%b %-d")
    if params.get("skip") == night.isoformat():
        return False, night, "skipped tonight"
    return True, night, "in effect"


def show_night(now):
    """The evening a moment belongs to (before noon = the night before)."""
    import datetime as _dt
    return now.date() - _dt.timedelta(days=1) if now.hour < 12 else now.date()


def normalize_rule(r, element_ids, used_ids):
    if not isinstance(r, dict) or r.get("type") not in CONDITION_TYPES:
        return None
    t = r["type"]
    p = r.get("params") if isinstance(r.get("params"), dict) else {}
    params = {}
    if t in TEMP_RULES:
        d_enter, d_exit = NUMERIC_DEFAULTS[t]
        params["enter"] = _num(p.get("enter"), -60, 160, d_enter)
        ex = _num(p.get("exit"), -60, 160, d_exit)
        params["exit"] = max(params["enter"], ex) if t in LOW_RULES else min(params["enter"], ex)
        params["source"] = "sensor" if p.get("source") == "sensor" else "forecast"
        params["sensor"] = normalize_sensor(p.get("sensor"))
        params["fallback"] = bool(p.get("fallback", True))
        params["staleMin"] = _int(p.get("staleMin"), 2, 240, 15)
    elif t in NUMERIC_RULES:
        d_enter, d_exit = NUMERIC_DEFAULTS[t]
        hi = 100 if t == "rain_chance" else 200
        params["enter"] = _num(p.get("enter"), 0, hi, d_enter)
        params["exit"] = min(params["enter"], _num(p.get("exit"), 0, hi, d_exit))
    elif t == "time_window":
        params["start"] = _hhmm(p.get("start"), "22:00")
        params["end"] = _hhmm(p.get("end"), "") if p.get("end") else ""      # "" = until the show ends
        days = p.get("days") if isinstance(p.get("days"), list) else list(range(7))
        params["days"] = sorted({int(d) for d in days if str(d).lstrip("-").isdigit() and 0 <= int(d) <= 6})
        ex = p.get("exclude") if isinstance(p.get("exclude"), list) else []
        params["exclude"] = sorted({str(d) for d in ex if re.fullmatch(r"(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])", str(d))})[:60]
        skip = str(p.get("skip") or "")
        params["skip"] = skip if re.fullmatch(r"\d{4}-\d{2}-\d{2}", skip) else ""
    elif t == "nws_alert":
        params["events"] = _names(p.get("events"), 20) or ["High Wind Warning", "Wind Advisory"]
    elif t in ("output_down", "warning_text"):
        params["text"] = str(p.get("text") or "").strip()[:128]
        if not params["text"]:
            return None
    elif t in ("ping", "fpp_remote", "wled", "tcp"):
        host = str(p.get("host") or "").strip()
        if not re.fullmatch(r"[A-Za-z0-9.\-:\[\]]{1,253}", host):
            return None
        params["host"] = host
        if t == "tcp":
            params["port"] = _int(p.get("port"), 1, 65535, 80)
    elif t == "http":
        url = str(p.get("url") or "").strip()
        if not re.match(r"^https?://[^\s]+$", url) or len(url) > 300:
            return None
        params["url"] = url
        params["expectStatus"] = _int(p.get("expectStatus"), 100, 599, 200)
        params["expectText"] = str(p.get("expectText") or "")[:128]
    rid = slug(r.get("id") or r.get("name") or t)
    while rid in used_ids:
        rid += "-2"
    used_ids.add(rid)
    if t == "time_window":
        # Expected every night: it just happens, quietly unless you ask to be told.
        return {
            "id": rid,
            "name": (str(r.get("name") or "Quiet hours").strip() or "Quiet hours")[:64],
            "enabled": bool(r.get("enabled", True)),
            "type": t, "params": params,
            "elements": [e for e in _names(r.get("elements"), 20) if e in element_ids],
            "action": "auto", "actionChosen": True, "askTimeoutMin": 15, "askAutoSwitch": False,
            "clearMinutes": 0, "onClear": "auto",
            "quiet": bool(r.get("quiet", True)),
        }
    return {
        "id": rid,
        "name": (str(r.get("name") or RULE_TYPES[t][1]).strip() or RULE_TYPES[t][1])[:64],
        "enabled": bool(r.get("enabled", True)),
        "type": t,
        "params": params,
        "elements": [e for e in _names(r.get("elements"), 20) if e in element_ids],
        "action": r.get("action") if r.get("action") in ("notify", "ask", "auto") else "ask",
        "actionChosen": bool(r.get("actionChosen", True)),
        "askTimeoutMin": _int(r.get("askTimeoutMin"), 1, 240, 15),
        "askAutoSwitch": bool(r.get("askAutoSwitch", False)),
        "clearMinutes": _int(r.get("clearMinutes"), 0, 240, 10),
        "onClear": r.get("onClear") if r.get("onClear") in ("auto", "ask", "stay") else "auto",
    }


def normalize_config(cfg):
    """Fill defaults, drop junk and clamp values; never raises."""
    c = json.loads(json.dumps(DEFAULT_CONFIG))
    if isinstance(cfg, dict):
        c.update({k: v for k, v in cfg.items() if k in DEFAULT_CONFIG})
    c["version"] = CONFIG_VERSION
    for k, allowed in (("matchMode", MATCH_MODES), ("noMatch", ("top", "skip")),
                       ("defaultTiming", ("song", "now"))):
        if c[k] not in allowed:
            c[k] = DEFAULT_CONFIG[k]
    for k, lo, hi in (("fadeOutSeconds", 1, 10), ("fadeInSeconds", 1, 10), ("leadHours", 0, 12),
                      ("checkSeconds", 10, 300), ("weatherMinutes", 10, 120),
                      ("startupGraceMin", 0, 30)):
        c[k] = _int(c[k], lo, hi, DEFAULT_CONFIG[k])
    for k in ("fadeAudio", "fadeLights", "fadeIn", "carryOver", "enforceScheduleEnd", "dryRun",
              "weatherEnabled", "notifyMqtt", "notifyEmail", "setupDone"):
        c[k] = bool(c[k])
    c["tempUnit"] = "C" if c["tempUnit"] == "C" else "F"
    c["haUrl"] = _url(c["haUrl"]).rstrip("/")
    c["haToken"] = str(c["haToken"] or "").strip()[:400]
    c["emailTo"] = str(c["emailTo"] or "").strip()[:200]
    if c["emailTo"] and not re.fullmatch(r"[^\s,@]+@[^\s,@]+(\s*,\s*[^\s,@]+@[^\s,@]+)*", c["emailTo"]):
        c["emailTo"] = ""

    elements, ids = [], set()
    for e in c["elements"] if isinstance(c["elements"], list) else []:
        ne = normalize_element(e, ids)
        if ne:
            elements.append(ne)
    c["elements"] = elements[:40]
    shows, used = [], set()
    for sh in c["shows"] if isinstance(c["shows"], list) else []:
        if not isinstance(sh, dict):
            continue
        a = str(sh.get("aMode") or "").strip()[:128]
        if not a or a in used:
            continue
        used.add(a)
        bm = []
        for b in sh.get("bModes") or []:
            if not isinstance(b, dict):
                continue
            pl = str(b.get("playlist") or "").strip()[:128]
            if not pl or pl in used:
                continue
            used.add(pl)
            bm.append({"playlist": pl, "omits": [x for x in _names(b.get("omits"), 20) if x in ids]})
        shows.append({"aMode": a, "bModes": bm[:10]})
    c["shows"] = shows[:20]

    rules, rids = [], set()
    for r in c["rules"] if isinstance(c["rules"], list) else []:
        nr = normalize_rule(r, ids, rids)
        if nr:
            rules.append(nr)
    c["rules"] = rules[:30]
    return c


def handoff_playlist(name, actions, target_playlist, row, repeat, random_start=False):
    """Helper playlist that FPP runs at the song boundary: presets, then the
    start of the target playlist (FPP defers a playlist start issued from a
    command entry until the transition completes, then unwinds every
    level)."""
    main = [{"type": "command", "enabled": 1, "playOnce": 0,
             "command": cmd, "args": [str(a) for a in args]} for cmd, args in actions]
    if random_start:
        main.append({"type": "command", "enabled": 1, "playOnce": 0,
                     "command": "Start Playlist At Random Item",
                     "args": [target_playlist, "true" if repeat else "false"]})
    else:
        main.append({"type": "command", "enabled": 1, "playOnce": 0,
                     "command": "Start Playlist At Item",
                     "args": [target_playlist, str(row), "true" if repeat else "false", "false", "false"]})
    return {"name": name, "desc": "Created by fpp-BMode. Do not edit or schedule.",
            "repeat": 0, "loopCount": 0, "empty": False,
            "leadIn": [], "mainPlaylist": main, "leadOut": [],
            "playlistInfo": {"total_duration": 0, "total_items": len(main)}}


def noop_playlist(name):
    """Cancelled handoff: a zero-length pause, after which FPP resumes the
    interrupted playlist at its next item, still under the scheduler."""
    return {"name": name, "desc": "Created by fpp-BMode. Do not edit or schedule.",
            "repeat": 0, "loopCount": 0, "empty": False,
            "leadIn": [], "mainPlaylist": [{"type": "pause", "enabled": 1, "playOnce": 0, "duration": 0}],
            "leadOut": [], "playlistInfo": {"total_duration": 0, "total_items": 1}}

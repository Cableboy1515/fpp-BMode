"""fpp-BMode condition monitor.

A small background process, started when fppd starts (and re-started by
callbacks or the page if needed). It does real work only inside the show
window - from `leadHours` before a scheduled show until it ends - and
otherwise sleeps. Each pass:

  1. runs the checks (outside the lock; they may take a few seconds),
  2. under the lock, advances each rule's state machine (trip / clear with
     hysteresis and a clear delay), asks, notifies or acts, times out
     unanswered questions, and reconciles the show.

Weather comes from Open-Meteo (no key) and optionally NWS alerts (US); the
location is FPP's own Latitude/Longitude settings. Nothing is fetched while
weather is turned off.
"""

import json
import os
import secrets
import signal
import socket
import subprocess
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

import common as C
import swapcore as core
from common import log, note, NETERR
import notify
import sensors
import swap

UA = "(fpp-BMode plugin, https://github.com/Cableboy1515/fpp-BMode)"
OPEN_METEO = os.environ.get("BMODE_OPEN_METEO", "https://api.open-meteo.com/v1/forecast")
NWS = os.environ.get("BMODE_NWS", "https://api.weather.gov")
DEVICE_FAILS_TO_TRIP = 3
_weather = {"t": 0, "data": None, "alerts": None, "err": None}
_stop = False


# --------------------------------------------------------------------------
# Show window
# --------------------------------------------------------------------------
def show_playlists(cfg):
    out = set()
    for sh in cfg["shows"]:
        out.add(sh["aMode"])
        out.update(b["playlist"] for b in sh["bModes"])
    return out


def compute_window(cfg, info, s):
    """(start, end) of the current or next show window, or None."""
    now = C.NOW()
    lead = cfg["leadHours"] * 3600
    if info["playing"] and core.find_show(cfg["shows"], info["playlist"])[0]:
        end = info["endTime"] if info["scheduled"] and info["endTime"] else \
            ((s.get("schedEnd") or {}).get("time") or now + 3 * 3600)
        return (now, max(end, now + 600))
    try:
        sched = (C.get_json("/api/fppd/schedule") or {}).get("schedule", {})
    except NETERR:
        return None
    names = show_playlists(cfg)
    best = None
    for it in sched.get("items") or []:
        args = it.get("args") or []
        if it.get("command") not in ("Start Playlist", None) or not args or args[0] not in names:
            continue
        st, en = int(it.get("startTime") or 0), int(it.get("endTime") or 0)
        if st - lead <= now < en and (best is None or st < best[0]):
            best = (st, en)
    if best:
        return (max(now, best[0]), best[1])
    return None


# --------------------------------------------------------------------------
# Checks: each returns (condition_true or None if unknown, value, error)
# --------------------------------------------------------------------------
def _get(url, timeout=5, headers=None):
    req = urllib.request.Request(url, headers=headers or {})
    with urllib.request.urlopen(req, timeout=timeout) as r:
        return r.status, r.read().decode("utf-8", "replace")


def check_device(rule, info):
    t, p = rule["type"], rule["params"]
    try:
        if t == "output_down":
            hits = [w for w in info["warnings"] if w.lower().startswith("cannot ping")
                    and p["text"].lower() in w.lower()]
            return bool(hits), (hits[0] if hits else "reachable"), None
        if t == "warning_text":
            hits = [w for w in info["warnings"] if p["text"].lower() in w.lower()]
            return bool(hits), (hits[0] if hits else "no matching warning"), None
        if t == "ping":
            r = subprocess.run(["ping", "-c", "1", "-W", "2", p["host"]], stdout=subprocess.DEVNULL,
                               stderr=subprocess.DEVNULL, timeout=5)
            return r.returncode != 0, ("no reply" if r.returncode else "replied"), None
        if t == "tcp":
            try:
                socket.create_connection((p["host"], p["port"]), timeout=3).close()
                return False, "port open", None
            except OSError as e:
                return True, "port closed (%s)" % e.__class__.__name__, None
        if t == "http":
            try:
                code, body = _get(p["url"])
            except urllib.error.HTTPError as e:
                code, body = e.code, ""
            except (urllib.error.URLError, OSError) as e:
                return True, "no response (%s)" % getattr(e, "reason", e), None
            ok = code == p["expectStatus"] and (not p["expectText"] or p["expectText"] in body)
            return not ok, "HTTP %d%s" % (code, "" if ok or not p["expectText"] else ", text missing"), None
        if t == "fpp_remote":
            try:
                _, body = _get("http://%s/api/fppd/status" % p["host"])
                st = json.loads(body)
                ok = isinstance(st, dict) and "status_name" in st and st.get("fppd", "running") != "Not Running"
                # Its mode (remote / player) rides along so the page can show the right tag.
                mode = str(st.get("mode_name") or "").lower() if ok else ""
                detail = st.get("status_name") if ok else "fppd not running"
                return not ok, (detail + " \u00b7 " + mode if mode else detail), None
            except (urllib.error.URLError, OSError, ValueError):
                return True, "unreachable", None
        if t == "wled":
            try:
                _, body = _get("http://%s/json/info" % p["host"])
                ok = "ver" in json.loads(body)
                return not ok, ("online" if ok else "not WLED"), None
            except (urllib.error.URLError, OSError, ValueError):
                return True, "unreachable", None
    except (OSError, subprocess.SubprocessError) as e:
        return None, None, str(e)
    return None, None, "unknown rule type"


def location():
    lat, lon = C.get_setting("Latitude", ""), C.get_setting("Longitude", "")
    try:
        return round(float(lat), 3), round(float(lon), 3)
    except ValueError:
        return None


def fetch_weather(cfg, force=False):
    if not force and _weather["data"] is not None and C.NOW() - _weather["t"] < cfg["weatherMinutes"] * 60:
        return
    loc = location()
    if not loc:
        _weather.update(t=C.NOW(), data=None, alerts=None,
                        err="Set this player's latitude/longitude in FPP's settings")
        return
    q = urllib.parse.urlencode({
        "latitude": loc[0], "longitude": loc[1],
        "hourly": "wind_speed_10m,wind_gusts_10m,precipitation_probability,snowfall,temperature_2m",
        "wind_speed_unit": "mph", "precipitation_unit": "inch", "temperature_unit": "fahrenheit",
        "timeformat": "unixtime",
        "forecast_days": 2})
    try:
        _, body = _get(OPEN_METEO + "?" + q, timeout=10, headers={"User-Agent": UA})
        _weather["data"] = json.loads(body).get("hourly") or {}
        _weather["err"] = None
    except (urllib.error.URLError, OSError, ValueError) as e:
        _weather["err"] = "Open-Meteo: %s" % getattr(e, "reason", e)
    if any(r["type"] == "nws_alert" and r["enabled"] for r in cfg["rules"]):
        try:
            _, body = _get("%s/alerts/active?point=%s,%s" % (NWS, loc[0], loc[1]), timeout=10,
                           headers={"User-Agent": UA, "Accept": "application/geo+json"})
            _weather["alerts"] = [f.get("properties", {}).get("event", "")
                                  for f in json.loads(body).get("features") or []]
        except (urllib.error.URLError, OSError, ValueError) as e:
            _weather["err"] = "NWS: %s" % getattr(e, "reason", e)
    _weather["t"] = C.NOW()


def forecast_temp(cfg, rule, window):
    """Coldest (or hottest) forecast temperature during the show, in the plugin's unit."""
    h = _weather["data"]
    if not h:
        return None, _weather["err"] or "no forecast data"
    vals = core.window_values(h.get("time"), h.get("temperature_2m"), window[0], window[1])
    if not vals:
        return None, "forecast does not cover the show window"
    v = min(vals) if rule["type"] in core.LOW_RULES else max(vals)
    return round(core.to_unit(v, "F", cfg["tempUnit"]), 1), None


def check_temp(cfg, rule, window):
    p = rule["params"]
    if p["source"] == "sensor":
        v, err = sensors.read(cfg, p["sensor"], p["staleMin"])
        if v is not None:
            return v, v, None
        if p["fallback"] and cfg["weatherEnabled"]:
            fv, ferr = forecast_temp(cfg, rule, window)
            if fv is not None:
                return fv, fv, "sensor: %s; using the forecast" % err
            return None, None, "sensor: %s; forecast: %s" % (err, ferr)
        return None, None, "sensor: %s" % err
    v, err = forecast_temp(cfg, rule, window)
    return v, v, err


def needs_weather(cfg, rule):
    """Does this rule use the forecast (directly or as a fallback)?"""
    if rule["type"] in core.TEMP_RULES and rule["params"]["source"] == "sensor":
        return rule["params"]["fallback"] and cfg["weatherEnabled"]
    return core.RULE_TYPES[rule["type"]][0] == "weather"


def check_weather(rule, window, cfg=None):
    t, p = rule["type"], rule["params"]
    if t in core.TEMP_RULES:
        return check_temp(cfg or C.load_config(), rule, window)
    if t == "nws_alert":
        if _weather["alerts"] is None:
            return None, None, _weather["err"] or "no alert data"
        want = [e.lower() for e in p["events"]]
        hits = [a for a in _weather["alerts"] if a.lower() in want]
        return bool(hits), (", ".join(hits) if hits else "none"), None
    h = _weather["data"]
    if not h:
        return None, None, _weather["err"] or "no forecast data"
    series = {"wind_gust": "wind_gusts_10m", "wind_speed": "wind_speed_10m",
              "rain_chance": "precipitation_probability", "snowfall": "snowfall"}[t]
    vals = core.window_values(h.get("time"), h.get(series), window[0], window[1])
    if not vals:
        return None, None, "forecast does not cover the show window"
    v = round(sum(vals), 2) if t == "snowfall" else max(vals)
    return v, v, None       # numeric: the caller applies hysteresis


def check_time(rule):
    import datetime
    active, night, why = core.time_state(rule["params"], datetime.datetime.fromtimestamp(C.NOW()))
    p = rule["params"]
    when = "from %s" % _clock(p["start"]) + (" to %s" % _clock(p["end"]) if p["end"] else " until the show ends")
    return active, ("in effect (%s)" % when) if active else "%s (%s)" % (why, when), None


def _clock(hhmm):
    h, m = [int(x) for x in hhmm.split(":")]
    return "%d:%02d %s" % ((h % 12) or 12, m, "AM" if h < 12 else "PM")


def run_check(rule, info, window, cfg=None):
    kind = core.RULE_TYPES[rule["type"]][0]
    if kind == "time":
        return check_time(rule)
    if kind == "weather":
        return check_weather(rule, window, cfg)
    return check_device(rule, info)


# --------------------------------------------------------------------------
# Rule state machine
# --------------------------------------------------------------------------
QUIET = set()          # change reasons from triggers set not to notify


UNITS = {"wind_gust": " mph gusts", "wind_speed": " mph wind", "rain_chance": "% rain chance",
         "snowfall": " in of snow", "temp_low": "\u00b0", "temp_high": "\u00b0"}


def rule_elements(cfg, rule):
    return rule["elements"] or swap.all_element_ids(cfg)


def describe(cfg, rule, value):
    u = UNITS.get(rule["type"], "")
    if rule["type"] in core.TEMP_RULES:
        u += cfg["tempUnit"]
    v = ("%s%s" % (value, u)) if value is not None else ""
    return "%s%s" % (rule["name"], " (%s)" % v if v else "")


def ask(cfg, s, rule, kind, text, info):
    qid = secrets.token_hex(3)
    s["questions"][qid] = {"rule": rule["id"], "kind": kind, "elements": rule_elements(cfg, rule),
                           "label": rule["name"], "text": text, "asked": int(C.NOW()),
                           # A timer only when "take them out anyway" is ticked; otherwise the
                           # question stays open until answered, the trigger clears or the show ends.
                           "timeout": int(C.NOW()) + rule["askTimeoutMin"] * 60
                           if kind == "enter" and rule["askAutoSwitch"] else None}
    yes = "Enter B-Mode" if kind == "enter" else "Return to A-Mode"
    notify.send(cfg, "B-Mode: " + rule["name"], text,
                {"id": qid, "kind": kind, "yes": yes, "no": "Ignore" if kind == "enter" else "Stay"}, info=info)
    C.history("question", text, question=qid)
    return qid


def in_grace(s, rule):
    """Is this element's offline check still waiting for it to boot?"""
    if not rule.get("health"):
        return False
    eid = rule["elements"][0]
    now = C.NOW()
    if (s.get("graceEl") or {}).get(eid, 0) > now:
        return True
    g = s.get("grace")
    return bool(g and g["until"] > now and eid not in g.get("seen", []))


def end_grace_for(s, rule):
    """First contact: it's up, so normal checking starts now."""
    eid = rule["elements"][0]
    (s.get("graceEl") or {}).pop(eid, None)
    g = s.get("grace")
    if g and eid not in g.setdefault("seen", []):
        g["seen"].append(eid)


def step_rule(cfg, s, rule, cond, value, err, info, changes):
    rs = s["rules"].setdefault(rule["id"], {})
    rs.update(lastCheck=int(C.NOW()), value=value, error=err)
    if in_grace(s, rule) and not rs.get("tripped"):
        if cond:
            # Still booting: don't count it yet. If it never answers, the first
            # failed check after the grace trips it straight away.
            rs["starting"] = True
            rs["fails"] = DEVICE_FAILS_TO_TRIP - 1
            return
        end_grace_for(s, rule)
    rs.pop("starting", None)
    if cond is None and rule["type"] not in core.NUMERIC_RULES:
        return
    tripped = bool(rs.get("tripped"))
    if rule["type"] in core.NUMERIC_RULES:
        cond = core.numeric_trip(value, rule["params"]["enter"], rule["params"]["exit"], tripped,
                                 low=rule["type"] in core.LOW_RULES)
    elif core.RULE_TYPES[rule["type"]][0] == "device" and rule["type"] not in ("output_down", "warning_text"):
        # Our own device checks must fail a few times in a row. FPP's
        # "Cannot Ping" warning is already raised only after 3 failed pings.
        if cond:
            rs["fails"] = rs.get("fails", 0) + 1
            cond = tripped or rs["fails"] >= DEVICE_FAILS_TO_TRIP
        else:
            rs["fails"] = 0
    sid = "rule:" + rule["id"]
    els = rule_elements(cfg, rule)
    names = ", ".join(swap.element_names(cfg, els))
    quiet = rule.get("quiet")
    if cond and not tripped:
        rs.update(tripped=True, since=int(C.NOW()), clearSince=None, ack=False, stayAcked=False)
        what = describe(cfg, rule, value) if rule["type"] != "time_window" else rule["name"]
        if cfg["dryRun"]:
            msg = "%s. Would take out: %s (dry run, nothing changed)." % (what, names)
            note(s, msg, "dryrun")
            if not quiet:
                notify.send(cfg, "B-Mode: " + rule["name"], msg, info=info)
            rs["ack"] = True
        elif rule["action"] == "notify":
            msg = "%s. Affects: %s. B-Mode was not changed." % (what, names)
            note(s, msg, "condition")
            notify.send(cfg, "B-Mode: " + rule["name"], msg, info=info)
            rs["ack"] = True
        elif rule["action"] == "ask":
            ask(cfg, s, rule, "enter", "%s. Enter B-Mode (%s out)?" % (what, names), info)
            note(s, "Asked: enter B-Mode for '%s'?" % rule["name"], "condition")
        else:
            add_source = swap.add_source
            add_source(s, sid, els, rule["name"], True)
            C.history("condition", "%s: entering B-Mode automatically" % what)
            changes.append(" because of %s" % what)
            if quiet:
                QUIET.add(changes[-1])
    elif tripped and cond:
        rs["clearSince"] = None
    elif tripped and not cond:
        if not rs.get("clearSince"):
            rs["clearSince"] = int(C.NOW())
        if C.NOW() - rs["clearSince"] >= rule["clearMinutes"] * 60:
            rs.update(tripped=False, ack=False, clearSince=None, fails=0)
            for qid in [k for k, q in s["questions"].items() if q["rule"] == rule["id"] and q["kind"] == "enter"]:
                s["questions"].pop(qid)
            if sid in s["sources"]:
                if rule["onClear"] == "auto":
                    s["sources"].pop(sid)
                    C.history("condition", "'%s' %s: returning automatically" % (rule["name"], "ended" if rule["type"] == "time_window" else "cleared"))
                    changes.append(" now that '%s' has %s" % (rule["name"], "ended" if rule["type"] == "time_window" else "cleared"))
                    if quiet:
                        QUIET.add(changes[-1])
                elif rule["onClear"] == "ask":
                    ask(cfg, s, rule, "return", "'%s' has cleared. Return to A-Mode?" % rule["name"], info)
                else:
                    msg = "'%s' has cleared. Staying in B-Mode until you return it." % rule["name"]
                    note(s, msg, "condition")
                    notify.send(cfg, "B-Mode: " + rule["name"], msg, info=info)
            elif rule["action"] == "notify" or cfg["dryRun"]:
                msg = "'%s' has cleared." % rule["name"]
                note(s, msg, "condition")
                if not quiet:
                    notify.send(cfg, "B-Mode: " + rule["name"], msg, info=info)


def expire_questions(cfg, s, info, changes):
    rules = {r["id"]: r for r in core.all_rules(cfg)}
    for qid, q in list(s["questions"].items()):
        if q.get("timeout") is None or C.NOW() < q["timeout"]:
            continue
        s["questions"].pop(qid)
        r = rules.get(q["rule"])
        if q["kind"] == "enter" and r and r["askAutoSwitch"]:
            swap.add_source(s, "rule:" + q["rule"], q["elements"], q["label"], True)
            C.history("question", "No answer about '%s': entering B-Mode as set" % q["label"])
            changes.append(" (no answer about '%s')" % q["label"])
        else:
            s["rules"].setdefault(q["rule"], {})["ack"] = True
            note(s, "No answer about '%s': left as is" % q["label"], "question")


def drop_orphans(cfg, s, changes):
    if swap.drop_orphans(cfg, s):
        changes.append(" (element or trigger removed)")


def tick(cfg, info, window):
    results = {}
    active = [r for r in core.all_rules(cfg) if r["enabled"]]
    topics = [r["params"]["sensor"]["topic"] for r in active
              if r["type"] in core.TEMP_RULES and r["params"]["source"] == "sensor"
              and r["params"]["sensor"]["type"] == "mqtt" and r["params"]["sensor"]["topic"]]
    try:
        sensors.ensure_listener(topics)
    except NETERR as e:
        log.warning("MQTT sensor listener: %s", e)
    if window:
        if cfg["weatherEnabled"] and any(needs_weather(cfg, r) for r in active):
            fetch_weather(cfg)
        for r in active:
            sensor_rule = r["type"] in core.TEMP_RULES and r["params"]["source"] == "sensor"
            if core.RULE_TYPES[r["type"]][0] == "weather" and not cfg["weatherEnabled"] and not sensor_rule:
                results[r["id"]] = (None, None, "weather is turned off")
                continue
            results[r["id"]] = run_check(r, info, window, cfg)
    with C.Lock():
        s = C.load_state()
        changes = []
        drop_orphans(cfg, s, changes)
        for r in active:
            if r["id"] in results:
                step_rule(cfg, s, r, *results[r["id"]], info, changes)
        expire_questions(cfg, s, info, changes)
        if s.get("grace") and s["grace"]["until"] <= C.NOW():
            s["grace"] = None
        for k, t in list((s.get("graceEl") or {}).items()):
            if t <= C.NOW():
                s["graceEl"].pop(k)
        if not window and not info["playing"]:
            swap.close_questions(s, "No show is running")
        s["window"] = list(window) if window else None
        s["monitorBeat"] = int(C.NOW())
        if changes:
            # Only quiet (time-of-day) changes: switch without a notification.
            swap.QUIET = all(c in QUIET for c in changes)
            try:
                swap.reconcile(cfg, s, info, None, changes[0])
            finally:
                swap.QUIET = False
        QUIET.clear()
        swap.finish(cfg, s, info)


def run():
    global _stop
    fd = C.try_singleton("monitor")
    if fd is None:
        return
    with open(C.PID_FILE, "w") as fh:
        fh.write(str(os.getpid()))
    C.own(C.PID_FILE)

    def stop(*_):
        global _stop
        _stop = True
    signal.signal(signal.SIGTERM, stop)
    signal.signal(signal.SIGINT, stop)
    log.info("Condition monitor started")
    try:
        while not _stop:
            cfg = C.load_config()
            if not core.all_rules(cfg):
                log.info("No conditions or element checks configured; monitor exiting")
                break
            try:
                info = C.status_info(C.get_status())
                s = C.load_state()
                window = compute_window(cfg, info, s)
                tick(cfg, info, window)
                wait = cfg["checkSeconds"] if window else 60
            except (NETERR + (TimeoutError,)) as e:
                log.warning("Monitor pass failed: %s", e)
                wait = 30
            if os.environ.get("BMODE_MONITOR_ONCE"):
                break
            end = time.monotonic() + wait
            while not _stop and time.monotonic() < end:
                C.SLEEP(min(1, end - time.monotonic()))
    finally:
        log.info("Condition monitor stopped")
        try:
            os.unlink(C.PID_FILE)
        except OSError:
            pass
        os.close(fd)


def check_once(rule_id):
    """For the page's Test button: run one rule's check now, change nothing."""
    cfg = C.load_config()
    rule = next((r for r in core.all_rules(cfg) if r["id"] == rule_id), None)
    if not rule:
        return {"error": "No such rule (save first?)"}
    info = C.status_info(C.get_status())
    window = compute_window(cfg, info, C.load_state())
    guessed = False
    sensor_rule = rule["type"] in core.TEMP_RULES and rule["params"]["source"] == "sensor"
    if core.RULE_TYPES[rule["type"]][0] == "weather":
        if not cfg["weatherEnabled"] and not sensor_rule:
            return {"error": "Weather is turned off"}
        if not window:
            window = (C.NOW(), C.NOW() + 4 * 3600)
            guessed = True
        if needs_weather(cfg, rule):
            fetch_weather(cfg, force=True)
    if sensor_rule:                         # the Test button reads the sensor directly
        p = rule["params"]
        v, serr = sensors.read(cfg, p["sensor"], p["staleMin"], once=True)
        if v is not None:
            cond, value, err = v, v, None
        else:
            cond, value, err = check_temp(dict(cfg), dict(rule, params=dict(p, source="forecast")), window) \
                if p["fallback"] and cfg["weatherEnabled"] else (None, None, None)
            err = "sensor: %s%s" % (serr, "; using the forecast" if value is not None else "")
    else:
        cond, value, err = run_check(rule, info, window, cfg)
    if rule["type"] in core.NUMERIC_RULES and value is not None:
        cond = value <= rule["params"]["enter"] if rule["type"] in core.LOW_RULES else value >= rule["params"]["enter"]
    return {"rule": rule["name"], "triggered": cond, "value": value, "error": err,
            "enter": rule["params"].get("enter") if rule["type"] in core.NUMERIC_RULES else None,
            "unit": cfg["tempUnit"] if rule["type"] in core.TEMP_RULES else None,
            "source": ("sensor" if sensor_rule and err is None else "forecast") if rule["type"] in core.TEMP_RULES else None,
            "window": [int(window[0]), int(window[1])] if window else None, "windowGuessed": guessed}

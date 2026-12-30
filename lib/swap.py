#!/usr/bin/env python3
"""fpp-BMode controller.

Never runs inside fppd: callbacks.sh and the command scripts start it
detached and return at once. All FPP access goes through the HTTP API and
FPP Commands. Python standard library only.

  swap.py request switch|return|toggle [Default|End of song|Now] [Manual|Auto]
  swap.py cancel
  swap.py event            playlist callback: completes armed switches,
                           keeps the B-Mode playlist in place for a new show
  swap.py startup          fppd started: restore fades, re-apply presets
  swap.py holdwait         sleeps out the minimum hold, then auto-returns
  swap.py endwatch         enforces the original schedule's end time
  swap.py preview          prints what a switch would do right now (JSON)
  swap.py cleanup          uninstall: remove the helper playlist
"""

import fcntl
import json
import logging
import logging.handlers
import math
import os
import subprocess
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import swapcore as core  # noqa: E402

REPO = "fpp-BMode"
HANDOFF = "_BMode_Handoff"
API = os.environ.get("FPP_API_BASE", "http://127.0.0.1").rstrip("/")
MEDIADIR = os.environ.get("MEDIADIR", "/home/fpp/media")
LOGDIR = os.environ.get("LOGDIR") or os.path.join(MEDIADIR, "logs")
CONFIG_FILE = os.path.join(MEDIADIR, "config", "plugin.%s.json" % REPO)
DATA_DIR = os.path.join(MEDIADIR, "plugindata", REPO)
STATE_FILE = os.path.join(DATA_DIR, "state.json")
SELF = os.path.abspath(__file__)
TIMEOUT = 6
SLEEP = time.sleep          # tests replace these
NOW = time.time

log = logging.getLogger(REPO)


# --------------------------------------------------------------------------
# Setup, config, state
# --------------------------------------------------------------------------
def setup_logging():
    if log.handlers:
        return
    try:
        h = logging.handlers.WatchedFileHandler(os.path.join(LOGDIR, "plugin-%s.log" % REPO))
    except OSError:
        h = logging.StreamHandler(sys.stderr)
    h.setFormatter(logging.Formatter("%(asctime)s %(levelname)s %(message)s"))
    log.addHandler(h)
    log.setLevel(logging.INFO)


def load_config():
    try:
        with open(CONFIG_FILE) as fh:
            return core.normalize_config(json.load(fh))
    except (OSError, ValueError):
        return core.normalize_config({})


EMPTY_STATE = {"mode": "normal", "pair": None, "pending": None, "switchedAt": None,
               "holdUntil": None, "returnRequested": False, "schedEnd": None,
               "fade": None, "message": "", "messageTime": None}


def load_state():
    s = dict(EMPTY_STATE)
    try:
        with open(STATE_FILE) as fh:
            d = json.load(fh)
            if isinstance(d, dict):
                s.update(d)
    except (OSError, ValueError):
        pass
    return s


def own(path):
    """Keep files written by root (fppd) writable by the web user."""
    if os.geteuid() == 0:
        try:
            st = os.stat(DATA_DIR)
            os.chown(path, st.st_uid, st.st_gid)
        except OSError:
            pass


def save_state(s):
    os.makedirs(DATA_DIR, exist_ok=True)
    tmp = STATE_FILE + ".tmp"
    with open(tmp, "w") as fh:
        json.dump(s, fh, indent=1)
    own(tmp)
    os.replace(tmp, STATE_FILE)


def note(s, msg, level=logging.INFO):
    log.log(level, msg)
    s["message"] = msg
    s["messageTime"] = int(NOW())


class Lock:
    """Serialises every state-changing action (blocking, bounded)."""

    def __init__(self, name="state", wait=60):
        os.makedirs(DATA_DIR, exist_ok=True)
        self.path = os.path.join(DATA_DIR, name + ".lock")
        self.wait = wait
        self.fd = None

    def __enter__(self):
        self.fd = os.open(self.path, os.O_CREAT | os.O_RDWR, 0o664)
        own(self.path)
        deadline = time.monotonic() + self.wait
        while True:
            try:
                fcntl.flock(self.fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
                return self
            except OSError:
                if time.monotonic() > deadline:
                    os.close(self.fd)
                    raise TimeoutError("another B-Mode action is still running")
                time.sleep(0.1)

    def __exit__(self, *exc):
        fcntl.flock(self.fd, fcntl.LOCK_UN)
        os.close(self.fd)


def try_singleton(name):
    """Non-blocking lock for the sleeper processes; returns fd or None."""
    os.makedirs(DATA_DIR, exist_ok=True)
    fd = os.open(os.path.join(DATA_DIR, name + ".lock"), os.O_CREAT | os.O_RDWR, 0o664)
    own(os.path.join(DATA_DIR, name + ".lock"))
    try:
        fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
        return fd
    except OSError:
        os.close(fd)
        return None


def spawn(*args):
    """Start another detached worker (used for the sleepers)."""
    if os.environ.get("BMODE_NO_SPAWN"):
        return
    subprocess.Popen([sys.executable, SELF] + list(args), stdin=subprocess.DEVNULL,
                     stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                     start_new_session=True, close_fds=True)


# --------------------------------------------------------------------------
# FPP API
# --------------------------------------------------------------------------
def http(method, path, body=None, ctype="application/json"):
    data = None
    if body is not None:
        data = body if isinstance(body, bytes) else json.dumps(body).encode()
    req = urllib.request.Request(API + path, data=data, method=method,
                                 headers={"Content-Type": ctype} if data is not None else {})
    with urllib.request.urlopen(req, timeout=TIMEOUT) as r:
        return r.read().decode("utf-8", "replace")


def get_json(path):
    return json.loads(http("GET", path) or "null")


def command(name, *args):
    log.info("FPP command: %s %s", name, list(args))
    http("POST", "/api/command", {"command": name, "args": [str(a) for a in args]})


def get_playlist(name, merge=False):
    return get_json("/api/playlist/%s%s" % (urllib.parse.quote(name, safe=""),
                                            "?mergeSubs=1" if merge else ""))


def save_playlist(pl):
    http("POST", "/api/playlist/%s" % urllib.parse.quote(pl["name"], safe=""), pl)


def has_command(name, cache={}):
    if "names" not in cache:
        try:
            cmds = get_json("/api/commands") or []
            cache["names"] = {c.get("name") for c in cmds if isinstance(c, dict)}
        except (urllib.error.URLError, ValueError, OSError):
            cache["names"] = set()
    return name in cache["names"]


def status_info(status):
    cp = status.get("current_playlist") or {}
    sched = status.get("scheduler") or {}
    try:
        idx = int(cp.get("index") or 0)
    except ValueError:
        idx = 0
    return {
        "playlist": cp.get("playlist") or "",
        "index": idx,
        "playing": str(status.get("status_name", "idle")) not in ("idle", "unknown", "testing"),
        "repeat": str(status.get("repeat_mode", "0")) not in ("0", "", "false", "False"),
        "scheduled": sched.get("status") == "playing",
        "endTime": (sched.get("currentPlaylist") or {}).get("actualEndTime"),
        "stopType": (sched.get("currentPlaylist") or {}).get("stopType", 0),
        "volume": status.get("volume"),
    }


# --------------------------------------------------------------------------
# Fades (only for "Now" switches)
# --------------------------------------------------------------------------
def fade_out(cfg, s, info):
    saved = {"volume": info["volume"], "brightness": None}
    lights = cfg["fadeLights"] and has_command("Brightness Fade")
    if cfg["fadeLights"] and not lights:
        log.info("Light fade skipped: the fpp-brightness plugin is not installed")
    if lights:
        try:
            saved["brightness"] = int(float(http("GET", "/api/plugin-apis/Brightness").strip()))
        except (urllib.error.URLError, ValueError, OSError):
            saved["brightness"] = 100
    audio = cfg["fadeAudio"] and isinstance(saved["volume"], (int, float)) and saved["volume"] > 0
    if not (audio or lights):
        return None
    s["fade"] = saved                       # crash safety: startup restores these
    save_state(s)
    secs = cfg["fadeOutSeconds"]
    if lights:
        command("Brightness Fade", 0, max(1, int(math.ceil(secs))))
    if audio:
        steps = max(5, secs * 10)
        v = int(saved["volume"])
        for i in range(1, steps + 1):
            command("Volume Set", int(round(v * (1 - i / steps))))
            SLEEP(secs / steps)
    else:
        SLEEP(secs)
    return saved


def fade_restore(cfg, s, saved):
    if not saved:
        return
    v, b = saved.get("volume"), saved.get("brightness")
    if cfg["fadeIn"]:
        secs = cfg["fadeInSeconds"]
        if b is not None:
            command("Brightness Fade", b, max(1, secs))
        if isinstance(v, (int, float)) and v > 0 and cfg["fadeAudio"]:
            steps = max(5, secs * 10)
            for i in range(1, steps + 1):
                command("Volume Set", int(round(v * i / steps)))
                SLEEP(secs / steps)
    else:
        if b is not None:
            command("Brightness", b)
        if isinstance(v, (int, float)) and cfg["fadeAudio"]:
            command("Volume Set", int(v))
    s["fade"] = None


def restore_saved_fade(s):
    f = s.get("fade")
    if not f:
        return
    try:
        if f.get("brightness") is not None:
            command("Brightness", f["brightness"])
        if isinstance(f.get("volume"), (int, float)):
            command("Volume Set", int(f["volume"]))
        note(s, "Restored volume/brightness left over from an interrupted fade")
    finally:
        s["fade"] = None


# --------------------------------------------------------------------------
# Core actions
# --------------------------------------------------------------------------
def run_presets(presets):
    for p in presets:
        try:
            command("Trigger Command Preset", p)
        except (urllib.error.URLError, OSError) as e:
            log.warning("Preset '%s' failed: %s", p, e)


def capture_schedule_end(cfg, s, info):
    if cfg["enforceScheduleEnd"] and info["scheduled"] and info["endTime"] and not s.get("schedEnd"):
        s["schedEnd"] = {"time": int(info["endTime"]), "stopType": int(info["stopType"] or 0)}
        log.info("Will enforce the schedule's end at %s (stop type %s)",
                 time.strftime("%H:%M", time.localtime(s["schedEnd"]["time"])), s["schedEnd"]["stopType"])
        spawn("endwatch")


def plan(cfg, info, src, dst):
    a_raw = get_playlist(src)
    a_merged = get_playlist(src, merge=True)
    b_raw = get_playlist(dst)
    t = core.resolve_target(a_merged, a_raw, info["index"], b_raw, cfg["matchMode"],
                            info["repeat"], cfg["noMatch"])
    t["random"] = t["how"] == "random"
    return t


def complete(cfg, s, kind, pair):
    s["pending"] = None
    s["pair"] = pair["normal"]
    if kind == "switch":
        s["mode"] = "alternate"
        s["switchedAt"] = int(NOW())
        s["holdUntil"] = int(NOW()) + cfg["holdMinutes"] * 60
        s["returnRequested"] = False
    else:
        s["mode"] = "normal"
        s["holdUntil"] = None
        s["returnRequested"] = False


def perform(cfg, s, info, pair, kind, timing):
    src, dst = (pair["normal"], pair["alternate"]) if kind == "switch" else (pair["alternate"], pair["normal"])
    presets = pair["switchPresets"] if kind == "switch" else pair["returnPresets"]
    t = plan(cfg, info, src, dst)
    if t["row"] is None and not t["random"]:
        if t["how"] == "none":
            s["pending"] = {"kind": kind, "src": src, "dst": dst, "timing": timing, "waiting": True,
                            "armedAt": int(NOW()), "target": ""}
            note(s, "No matching song in %s yet; will try again at the next song" % dst)
            return
        note(s, "Cannot switch: playlist %s is empty" % dst, logging.WARNING)
        return
    capture_schedule_end(cfg, s, info)
    label = t["name"] if not t["random"] else "a random item"
    if timing == "song":
        save_playlist(core.handoff_playlist(HANDOFF, presets, dst, t["row"], info["repeat"], t["random"]))
        command("Insert Playlist After Current", HANDOFF, -1, -1)
        s["pending"] = {"kind": kind, "src": src, "dst": dst, "timing": timing, "waiting": False,
                        "armedAt": int(NOW()), "target": label, "row": t["row"], "how": t["how"]}
        note(s, "Pending: %s (%s) at '%s' when this song ends" % ("B-Mode" if kind == "switch" else "back to A-Mode", dst, label))
        return
    saved = fade_out(cfg, s, info)
    try:
        run_presets(presets)
        if t["random"]:
            command("Start Playlist At Random Item", dst, "true" if info["repeat"] else "false")
        else:
            command("Start Playlist At Item", dst, t["row"], "true" if info["repeat"] else "false",
                    "false", "false")
        SLEEP(0.3)
    finally:
        fade_restore(cfg, s, saved)
    complete(cfg, s, kind, pair)
    note(s, "B-Mode: now playing %s at '%s'" % (dst, label) if kind == "switch"
         else "A-Mode: now playing %s at '%s'" % (dst, label))


def disarm(s, why):
    """Neutralise an armed handoff: FPP still runs the inserted helper, but
    it is now a zero-length pause and the original playlist carries on."""
    p = s.get("pending")
    if p and not p.get("waiting"):
        try:
            save_playlist(core.noop_playlist(HANDOFF))
        except (urllib.error.URLError, OSError) as e:
            log.warning("Could not disarm handoff: %s", e)
    s["pending"] = None
    note(s, why)


def single_pair(cfg, s):
    for p in cfg["pairs"]:
        if p["normal"] == s.get("pair"):
            return p
    return cfg["pairs"][0] if len(cfg["pairs"]) == 1 else None


def do_request(action, timing, origin):
    cfg, info = load_config(), status_info(get_json("/api/fppd/status") or {})
    timing = {"end of song": "song", "song": "song", "now": "now"}.get(timing.lower(), cfg["defaultTiming"])
    auto = origin.lower().startswith("auto")
    with Lock():
        s = load_state()
        pend = s.get("pending")
        if action == "toggle":
            action = "return" if (s["mode"] == "alternate" or (pend and pend["kind"] == "switch")) else "switch"

        if action == "switch":
            if auto:
                s["returnRequested"] = False          # conditions turned bad again
            if pend and pend["kind"] == "return":
                disarm(s, "Return to A-Mode cancelled; staying in B-Mode")
            elif s["mode"] == "alternate" or (pend and pend["kind"] == "switch"):
                note(s, "Already in B-Mode (or about to be); nothing to do")
            else:
                pair, role = core.find_pair(cfg["pairs"], info["playlist"])
                if info["playing"] and role == "normal":
                    perform(cfg, s, info, pair, "switch", timing)
                else:
                    p = single_pair(cfg, s)
                    s["mode"] = "alternate"
                    s["switchedAt"] = int(NOW())
                    s["holdUntil"] = int(NOW()) + cfg["holdMinutes"] * 60
                    if p:
                        s["pair"] = p["normal"]
                        run_presets(p["switchPresets"])
                    note(s, "B-Mode on. %s" % (
                        "The B-Mode playlist will be used when the show starts." if cfg["stayAlternate"]
                        else "Nothing to switch right now."))
        elif action == "return":
            if cfg["returnMode"] == "manual" and auto:
                note(s, "Automatic return ignored: return mode is Manual only")
            elif cfg["returnMode"] == "auto" and not auto:
                note(s, "Manual return ignored: return mode is Automatic only")
            elif pend and pend["kind"] == "switch":
                disarm(s, "B-Mode cancelled before it started")
            elif s["mode"] != "alternate":
                note(s, "Already in A-Mode; nothing to return from")
            elif auto and origin != "auto-hold" and (s.get("holdUntil") or 0) > NOW():
                s["returnRequested"] = True
                note(s, "Return to A-Mode requested; waiting out the minimum hold until %s" %
                     time.strftime("%H:%M", time.localtime(s["holdUntil"])))
                spawn("holdwait")
            else:
                pair, role = core.find_pair(cfg["pairs"], info["playlist"])
                if info["playing"] and role == "alternate":
                    perform(cfg, s, info, pair, "return", timing)
                else:
                    p = single_pair(cfg, s)
                    if p:
                        run_presets(p["returnPresets"])
                    s.update(mode="normal", holdUntil=None, returnRequested=False, pending=None)
                    note(s, "Back in A-Mode")
        save_state(s)


def do_cancel():
    with Lock():
        s = load_state()
        s["returnRequested"] = False
        if s.get("pending"):
            disarm(s, "Cancelled")
        else:
            note(s, "Nothing pending to cancel")
        save_state(s)


def do_event():
    cfg, info = load_config(), status_info(get_json("/api/fppd/status") or {})
    with Lock():
        s = load_state()
        p = s.get("pending")
        name = info["playlist"]
        if p and not p.get("waiting"):
            pair, _ = core.find_pair(cfg["pairs"], p["src"])
            if name == p["dst"] and pair:
                complete(cfg, s, p["kind"], pair)
                note(s, ("B-Mode: now playing %s at '%s'" if p["kind"] == "switch" else "A-Mode: now playing %s at '%s'")
                     % (p["dst"], p.get("target", "")))
            elif info["playing"] and name not in (p["src"], HANDOFF):
                disarm(s, "Pending mode change dropped: %s was started instead" % name)
            elif not info["playing"] and NOW() - p.get("armedAt", 0) > 5:
                s["pending"] = None
                note(s, "Pending mode change dropped: the show stopped")
        elif p and p.get("waiting") and name == p["src"]:
            pair, _ = core.find_pair(cfg["pairs"], p["src"])
            s["pending"] = None
            if pair:
                perform(cfg, s, info, pair, p["kind"], "song")

        # A Normal playlist started (e.g. by the scheduler) while alternate
        # mode is on: put the alternate in its place from the top.
        if (cfg["stayAlternate"] and s["mode"] == "alternate" and not s.get("pending")
                and info["playing"]):
            pair, role = core.find_pair(cfg["pairs"], name)
            if role == "normal":
                capture_schedule_end(cfg, s, info)
                run_presets(pair["switchPresets"])
                command("Start Playlist At Item", pair["alternate"], 1,
                        "true" if info["repeat"] else "false", "false", "false")
                s["pair"] = pair["normal"]
                note(s, "Show started in B-Mode: playing %s" % pair["alternate"])

        # A different scheduled playlist took over: the end we were enforcing is moot.
        if s.get("schedEnd") and info["scheduled"]:
            pair, _ = core.find_pair(cfg["pairs"], name)
            if not pair:
                s["schedEnd"] = None
        save_state(s)


def do_startup():
    cfg = load_config()
    for _ in range(30):                    # fppd's API may not be up yet
        try:
            get_json("/api/fppd/status")
            break
        except (urllib.error.URLError, OSError, ValueError):
            SLEEP(2)
    with Lock():
        s = load_state()
        restore_saved_fade(s)
        if s.get("pending"):
            s["pending"] = None             # fppd restarted: the inserted helper is gone
            note(s, "fppd restarted; the pending mode change was dropped")
        if s["mode"] == "alternate":
            p = single_pair(cfg, s)
            if p:
                run_presets(p["switchPresets"])
                note(s, "fppd restarted in B-Mode; re-applied the B-Mode presets")
        if s.get("returnRequested"):
            spawn("holdwait")
        if s.get("schedEnd"):
            if s["schedEnd"]["time"] > NOW():
                spawn("endwatch")
            else:
                s["schedEnd"] = None
        save_state(s)


def sleep_until(key, field):
    """Sleep in short chunks until state[key][field] (or state[key]) passes."""
    while True:
        s = load_state()
        v = s.get(key)
        t = v.get(field) if isinstance(v, dict) and field else v
        if not t:
            return None
        left = t - NOW()
        if left <= 0:
            return s
        SLEEP(min(30, left))


def do_holdwait():
    fd = try_singleton("holdwait")
    if fd is None:
        return
    try:
        while True:
            s = sleep_until("holdUntil", None)
            if not s or not s.get("returnRequested") or s["mode"] != "alternate":
                return
            cfg = load_config()
            do_request("return", cfg["defaultTiming"], "auto-hold")
            return
    finally:
        os.close(fd)


def do_endwatch():
    fd = try_singleton("endwatch")
    if fd is None:
        return
    try:
        s = sleep_until("schedEnd", "time")
        if not s:
            return
        cfg, info = load_config(), status_info(get_json("/api/fppd/status") or {})
        with Lock():
            s = load_state()
            se = s.get("schedEnd")
            if not se or se["time"] > NOW():
                return
            pair, _ = core.find_pair(cfg["pairs"], info["playlist"])
            if info["playing"] and not info["scheduled"] and (pair or info["playlist"] == HANDOFF):
                if s.get("pending"):
                    disarm(s, "Pending mode change dropped at the schedule's end")
                st = int(se.get("stopType") or 0)
                if st == 1:
                    command("Stop Now")
                else:
                    command("Stop Gracefully", "true" if st == 2 else "false")
                note(s, "Schedule end reached: stopped %s (%s)" % (
                    info["playlist"], {0: "graceful", 1: "hard", 2: "graceful after loop"}.get(st, "graceful")))
            s["schedEnd"] = None
            save_state(s)
    finally:
        os.close(fd)


def do_preview():
    cfg, info = load_config(), status_info(get_json("/api/fppd/status") or {})
    s = load_state()
    out = {"playing": info["playlist"], "index": info["index"], "mode": s["mode"], "action": None}
    pair, role = core.find_pair(cfg["pairs"], info["playlist"])
    if info["playing"] and pair:
        kind = "switch" if role == "normal" else "return"
        src, dst = (pair["normal"], pair["alternate"]) if role == "normal" else (pair["alternate"], pair["normal"])
        try:
            t = plan(cfg, info, src, dst)
            out.update(action=kind, to=dst, row=t["row"], target=t["name"], how=t["how"])
        except (urllib.error.URLError, OSError, ValueError) as e:
            out["error"] = str(e)
    print(json.dumps(out))


def do_cleanup():
    try:
        http("DELETE", "/api/playlist/%s" % urllib.parse.quote(HANDOFF, safe=""))
    except (urllib.error.URLError, OSError):
        pass


def main(argv):
    setup_logging()
    action = argv[1] if len(argv) > 1 else ""
    try:
        if action == "request":
            do_request(argv[2] if len(argv) > 2 else "toggle",
                       argv[3] if len(argv) > 3 else "Default",
                       argv[4] if len(argv) > 4 else "Manual")
        elif action == "cancel":
            do_cancel()
        elif action == "event":
            do_event()
        elif action == "startup":
            do_startup()
        elif action == "holdwait":
            do_holdwait()
        elif action == "endwatch":
            do_endwatch()
        elif action == "preview":
            do_preview()
        elif action == "cleanup":
            do_cleanup()
        else:
            print(__doc__)
            return 2
        return 0
    except (urllib.error.URLError, OSError, ValueError, TimeoutError) as e:
        log.warning("%s failed: %s", action, e)
        try:
            with Lock(wait=5):
                s = load_state()
                note(s, "%s failed: %s" % (action, e), logging.WARNING)
                save_state(s)
        except (OSError, TimeoutError):
            pass
        return 1


if __name__ == "__main__":
    sys.exit(main(sys.argv))

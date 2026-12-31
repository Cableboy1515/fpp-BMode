"""fpp-BMode shared plumbing: paths, logging, FPP API, config, state, locks.

Everything that touches FPP goes through its HTTP API and FPP Commands.
Python standard library only.
"""

import fcntl
import json
import logging
import logging.handlers
import os
import subprocess
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

import swapcore as core

REPO = "fpp-BMode"
HANDOFF = "_BMode_Handoff"
API = os.environ.get("FPP_API_BASE", "http://127.0.0.1").rstrip("/")
MEDIADIR = os.environ.get("MEDIADIR", "/home/fpp/media")
LOGDIR = os.environ.get("LOGDIR") or os.path.join(MEDIADIR, "logs")
CONFIG_FILE = os.path.join(MEDIADIR, "config", "plugin.%s.json" % REPO)
DATA_DIR = os.path.join(MEDIADIR, "plugindata", REPO)
STATE_FILE = os.path.join(DATA_DIR, "state.json")
HISTORY_FILE = os.path.join(DATA_DIR, "history.jsonl")
PID_FILE = os.path.join(DATA_DIR, "monitor.pid")
LIB = os.path.dirname(os.path.abspath(__file__))
TIMEOUT = 6
HISTORY_MAX = 300
HISTORY_DAYS = 90

NETERR = (urllib.error.URLError, OSError, ValueError)

# Tests replace these.
SLEEP = time.sleep
NOW = time.time

log = logging.getLogger(REPO)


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


# --------------------------------------------------------------------------
# Files
# --------------------------------------------------------------------------
def own(path):
    """Files written by root (fppd) must stay writable by the web user."""
    if os.geteuid() == 0:
        try:
            st = os.stat(DATA_DIR)
            os.chown(path, st.st_uid, st.st_gid)
        except OSError:
            pass


def write_json(path, obj):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    tmp = path + ".tmp"
    with open(tmp, "w") as fh:
        json.dump(obj, fh, indent=1)
    own(tmp)
    os.replace(tmp, path)


def load_config():
    try:
        with open(CONFIG_FILE) as fh:
            return core.normalize_config(json.load(fh))
    except (OSError, ValueError):
        return core.normalize_config({})


EMPTY_STATE = {
    "sources": {},          # id -> {elements, label, since, auto}
    "applied": [],          # elements whose off-presets are in effect
    "pending": None,        # armed end-of-song handoff
    "questions": {},        # id -> question
    "rules": {},            # rule id -> runtime state
    "schedEnd": None,
    "dark": {},             # model -> {since, by, waiting?, from?}: blacked out by hand
    "fade": None,
    "message": "",
    "messageTime": None,
}


def load_state():
    s = json.loads(json.dumps(EMPTY_STATE))
    try:
        with open(STATE_FILE) as fh:
            d = json.load(fh)
            if isinstance(d, dict):
                s.update(d)
    except (OSError, ValueError):
        pass
    return s


def save_state(s):
    write_json(STATE_FILE, s)


def history(kind, text, **extra):
    """Append to the event history shown on the page (bounded)."""
    rec = {"t": int(NOW()), "kind": kind, "text": text}
    rec.update(extra)
    try:
        os.makedirs(DATA_DIR, exist_ok=True)
        lines = []
        if os.path.exists(HISTORY_FILE):
            cutoff = NOW() - HISTORY_DAYS * 86400
            with open(HISTORY_FILE) as fh:
                for line in fh.readlines()[-(HISTORY_MAX - 1):]:
                    try:
                        if json.loads(line).get("t", 0) >= cutoff:
                            lines.append(line)
                    except ValueError:
                        pass
        lines.append(json.dumps(rec) + "\n")
        tmp = HISTORY_FILE + ".tmp"
        with open(tmp, "w") as fh:
            fh.writelines(lines)
        own(tmp)
        os.replace(tmp, HISTORY_FILE)
    except OSError as e:
        log.warning("history write failed: %s", e)


def note(s, msg, kind="info", level=logging.INFO, **extra):
    log.log(level, msg)
    s["message"] = msg
    s["messageTime"] = int(NOW())
    history(kind, msg, **extra)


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
    os.makedirs(DATA_DIR, exist_ok=True)
    p = os.path.join(DATA_DIR, name + ".lock")
    fd = os.open(p, os.O_CREAT | os.O_RDWR, 0o664)
    own(p)
    try:
        fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
        return fd
    except OSError:
        os.close(fd)
        return None


def spawn(*args):
    """Start a detached worker (swap.py <args>)."""
    if os.environ.get("BMODE_NO_SPAWN"):
        return
    subprocess.Popen([sys.executable, os.path.join(LIB, "swap.py")] + list(args),
                     stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL,
                     stderr=subprocess.DEVNULL, start_new_session=True, close_fds=True)


# --------------------------------------------------------------------------
# HTTP / FPP API
# --------------------------------------------------------------------------
def http(method, url, body=None, headers=None, timeout=TIMEOUT):
    if not url.startswith("http"):
        url = API + url
    data = None
    h = dict(headers or {})
    if body is not None:
        data = body if isinstance(body, bytes) else json.dumps(body).encode()
        h.setdefault("Content-Type", "application/json")
    req = urllib.request.Request(url, data=data, method=method, headers=h)
    with urllib.request.urlopen(req, timeout=timeout) as r:
        return r.read().decode("utf-8", "replace")


def get_json(path, **kw):
    return json.loads(http("GET", path, **kw) or "null")


def command(name, *args):
    log.info("FPP command: %s %s", name, list(args))
    http("POST", "/api/command", {"command": name, "args": [str(a) for a in args]})


def get_setting(name, default=""):
    try:
        v = get_json("/api/settings/" + urllib.parse.quote(name))
        if isinstance(v, dict):
            v = v.get("value", default)
        return default if v is None else str(v)
    except NETERR:
        return default


def get_playlist(name, merge=False):
    return get_json("/api/playlist/%s%s" % (urllib.parse.quote(name, safe=""),
                                            "?mergeSubs=1" if merge else ""))


def save_playlist(pl):
    http("POST", "/api/playlist/%s" % urllib.parse.quote(pl["name"], safe=""), pl)


def get_status():
    return get_json("/api/fppd/status") or {}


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
        "warnings": [str(w) for w in (status.get("warnings") or [])],
        "mqtt": status.get("MQTT") or {},
    }


def base_topic():
    prefix = get_setting("MQTTPrefix", "").strip().strip("/")
    host = get_setting("HostName", "") or "FPP"
    return (prefix + "/" if prefix else "") + "falcon/player/" + host, host

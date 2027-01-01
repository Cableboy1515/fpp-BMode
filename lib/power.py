"""fpp-BMode element power: a smart plug (and optionally a PJLink projector)
that follows an element - off while it's out, on when it's back.

Plugs are driven over their own local web API (Shelly, Tasmota, ESPHome),
through FPP's MQTT connection, through Home Assistant, or by custom web
addresses. With PJLink the projector is told to switch off first and B-Mode
waits for its cool-down before cutting the plug, so a lamp projector's fan can
finish. Turning on, the plug comes on first and the projector is then told to
power on (retrying while it boots).
"""

import hashlib
import json
import os
import socket
import time
import urllib.error
import urllib.parse
import urllib.request

import common as C
from common import log

PJLINK_PORT = int(os.environ.get("BMODE_PJLINK_PORT", "4352"))
BOOT_WAIT = float(os.environ.get("BMODE_PJLINK_BOOT", "15"))     # seconds between power-on attempts
PJ_ERRORS = {"ERR1": "command not supported", "ERR2": "bad parameter", "ERR3": "projector busy (warming up or cooling down)",
             "ERR4": "projector failure", "ERRA": "wrong PJLink password"}


# --------------------------------------------------------------------------
# PJLink (class 1): TCP 4352, optional MD5 challenge
# --------------------------------------------------------------------------
def pjlink(host, password, cmd, timeout=6):
    """Send one PJLink command ('POWR 0', 'POWR 1', 'POWR ?'); returns the reply value."""
    with socket.create_connection((host, PJLINK_PORT), timeout=timeout) as s:
        s.settimeout(timeout)
        buf = [b""]

        def line():
            # PJLink ends lines with CR only.
            while b"\r" not in buf[0]:
                chunk = s.recv(256)
                if not chunk:
                    raise OSError("projector closed the connection")
                buf[0] += chunk
            out, buf[0] = buf[0].split(b"\r", 1)
            return out.decode("latin-1").strip()
        hello = line()
        prefix = ""
        if hello.startswith("PJLINK 1"):
            if not password:
                raise OSError("this projector needs its PJLink password")
            prefix = hashlib.md5((hello.split(" ", 2)[2] + password).encode("latin-1")).hexdigest()
        elif hello.startswith("PJLINK ERRA"):
            raise OSError(PJ_ERRORS["ERRA"])
        elif not hello.startswith("PJLINK 0"):
            raise OSError("not a PJLink projector (said %r)" % hello[:30])
        s.sendall(("%s%%1%s\r" % (prefix, cmd)).encode("latin-1"))
        reply = line()
    if reply.startswith("PJLINK ERRA"):
        raise OSError(PJ_ERRORS["ERRA"])
    val = reply.split("=", 1)[1] if "=" in reply else reply
    if val in PJ_ERRORS:
        raise OSError(PJ_ERRORS[val])
    return val


POWR_STATES = {"0": "off", "1": "on", "2": "cooling down", "3": "warming up"}


def pjlink_state(pj):
    return POWR_STATES.get(pjlink(pj["host"], pj["password"], "POWR ?"), "unknown")


# --------------------------------------------------------------------------
# Plugs
# --------------------------------------------------------------------------
def _http(method, url, body=None, headers=None, timeout=6):
    data = body.encode() if isinstance(body, str) else body
    req = urllib.request.Request(url, data=data, method=method, headers=dict({"User-Agent": "fpp-BMode"}, **(headers or {})))
    with urllib.request.urlopen(req, timeout=timeout) as r:
        return r.read().decode("utf-8", "replace")


def plug(cfg, p, on):
    """Switch a plug; raises on failure. Returns a short description."""
    t = p["type"]
    word = "on" if on else "off"
    if t == "shelly1":
        _http("GET", "http://%s/relay/%d?turn=%s" % (p["host"], p["channel"], word))
    elif t == "shelly2":
        _http("GET", "http://%s/rpc/Switch.Set?id=%d&on=%s" % (p["host"], p["channel"], "true" if on else "false"))
    elif t == "tasmota":
        _http("GET", "http://%s/cm?cmnd=%s" % (p["host"], urllib.parse.quote("Power%d %s" % (p["channel"], "On" if on else "Off"))))
    elif t == "esphome":
        _http("POST", "http://%s/switch/%s/turn_%s" % (p["host"], p["switchId"], word), b"")
    elif t == "mqtt":
        C.command("MQTT", p["topic"], p["onPayload"] if on else p["offPayload"], "false")
    elif t == "ha":
        if not cfg["haUrl"] or not cfg["haToken"]:
            raise OSError("set up Home Assistant in B-Mode's Settings first")
        _http("POST", "%s/api/services/homeassistant/turn_%s" % (cfg["haUrl"], word), json.dumps({"entity_id": p["entity"]}),
              {"Authorization": "Bearer " + cfg["haToken"], "Content-Type": "application/json"})
    elif t == "url":
        _http(p["method"], p["onUrl"] if on else p["offUrl"], b"" if p["method"] == "POST" else None)
    else:
        return None
    return "plug " + word


# --------------------------------------------------------------------------
# Jobs: the sequence for one element, cancelled if a newer job replaces it
# --------------------------------------------------------------------------
def _current(eid, token):
    st = (C.load_state().get("power") or {}).get(eid) or {}
    return st.get("token") == token


def _wait(eid, token, seconds):
    end = time.monotonic() + seconds
    while time.monotonic() < end:
        if not _current(eid, token):
            return False
        C.SLEEP(min(2, max(0, end - time.monotonic())))
    return _current(eid, token)


def _record(eid, token, **kw):
    with C.Lock():
        s = C.load_state()
        st = s.setdefault("power", {}).setdefault(eid, {})
        if st.get("token") == token:
            st.update(kw)
            C.save_state(s)


def run_job(eid, want, token):
    """Carry out one power change; B-Mode starts this in the background."""
    cfg = C.load_config()
    e = next((x for x in cfg["elements"] if x["id"] == eid), None)
    if not e:
        return
    p, pj = e["power"], e["power"]["pjlink"]
    steps = []
    try:
        if want == "off":
            if pj["enabled"]:
                try:
                    pjlink(pj["host"], pj["password"], "POWR 0")
                    steps.append("projector told to switch off")
                except OSError as ex:
                    steps.append("projector: %s" % ex)
                if p["type"] != "none":
                    _record(eid, token, status="cooling down", until=int(C.NOW()) + pj["cooldownSec"])
                    if not _wait(eid, token, pj["cooldownSec"]):
                        return                               # changed our mind: leave it
            if p["type"] != "none":
                plug(cfg, p, False)
                steps.append("plug off")
        else:
            if p["type"] != "none":
                plug(cfg, p, True)
                steps.append("plug on")
            if pj["enabled"]:
                # Give it time to boot its network, then ask it to power on (retry while it's busy).
                ok = False
                last = "no answer"
                for delay in ([BOOT_WAIT] * 4 if p["type"] != "none" else [0, BOOT_WAIT, BOOT_WAIT]):
                    if not _wait(eid, token, delay):
                        return
                    try:
                        pjlink(pj["host"], pj["password"], "POWR 1")
                        ok = True
                        break
                    except OSError as ex:
                        last = str(ex)
                steps.append("projector switched on" if ok else "projector: %s" % last)
        _record(eid, token, status=want, error=None, done=int(C.NOW()), detail=", ".join(steps))
        C.history("power", "%s: %s" % (e["name"], ", ".join(steps) or want))
    except (urllib.error.URLError, OSError, ValueError) + C.NETERR as ex:
        msg = "%s power %s failed: %s" % (e["name"], want, getattr(ex, "reason", None) or ex)
        log.warning(msg)
        _record(eid, token, status="error", error=msg, done=int(C.NOW()))
        C.history("error", msg)
        try:
            import notify
            notify.send(cfg, "B-Mode", msg + ".")
        except Exception:  # noqa: BLE001 - a failed notice mustn't hide the real error
            pass


def test(eid, action):
    """For the page: 'on', 'off' (plug only, right away) or 'check' (PJLink state)."""
    cfg = C.load_config()
    e = next((x for x in cfg["elements"] if x["id"] == eid), None)
    if not e:
        return {"error": "Save the element first"}
    p, pj = e["power"], e["power"]["pjlink"]
    out = {}
    try:
        if action == "check":
            if not pj["enabled"]:
                return {"error": "PJLink isn't set up for this element"}
            out["projector"] = pjlink_state(pj)
        else:
            on = action == "on"
            if pj["enabled"] and not on:
                pjlink(pj["host"], pj["password"], "POWR 0")
                out["projector"] = "told to switch off (the plug stays on during a test)"
            elif p["type"] != "none":
                plug(cfg, p, on)
                out["plug"] = action
                if pj["enabled"] and on:
                    try:
                        pjlink(pj["host"], pj["password"], "POWR 1")
                        out["projector"] = "told to switch on"
                    except OSError as ex:
                        out["projector"] = str(ex)
            elif pj["enabled"]:
                pjlink(pj["host"], pj["password"], "POWR 1")
                out["projector"] = "told to switch on"
    except (urllib.error.URLError, OSError, ValueError) + C.NETERR as ex:
        out["error"] = str(getattr(ex, "reason", None) or ex)
    return out

"""fpp-BMode temperature readings for the temperature triggers.

Sources: an MQTT topic, a web address that returns a number or JSON, a Home
Assistant sensor, or one of FPP's own sensors (this player or another FPP on
the network). Every reading is returned in the plugin's temperature unit.
"""

import json
import time
import urllib.error
import urllib.parse
import urllib.request

import common as C
import swapcore as core
import mqttlite

COMMON_KEYS = ("temperature", "temp", "tC", "tF", "temperature_c", "temperature_f", "value", "state", "Temperature")
_listener = {"obj": None, "key": None}


def mqtt_settings():
    host = C.get_setting("MQTTHost", "").strip()
    if not host:
        return None
    try:
        port = int(C.get_setting("MQTTPort", "1883") or 1883)
    except ValueError:
        port = 1883
    return {"host": host, "port": port, "username": C.get_setting("MQTTUsername", ""),
            "password": C.get_setting("MQTTPassword", ""), "cafile": C.get_setting("MQTTCaFile", "")}


def walk(obj, path):
    """JSON field by dot path: 'temperature', 'StatusSNS.DS18B20.Temperature', 'ext.0.tC'."""
    for part in [p for p in path.split(".") if p != ""]:
        if isinstance(obj, list):
            obj = obj[int(part)]
        elif isinstance(obj, dict):
            if part in obj:
                obj = obj[part]
            else:                                   # case-insensitive match
                hit = [k for k in obj if k.lower() == part.lower()]
                if not hit:
                    raise KeyError(part)
                obj = obj[hit[0]]
        else:
            raise KeyError(part)
    return obj


def parse_value(text, path=""):
    """A number from a payload: plain text, or JSON (by path, or a common key)."""
    text = (text or "").strip()
    if not path:
        try:
            return float(text)
        except ValueError:
            pass
    try:
        data = json.loads(text)
    except ValueError:
        raise ValueError("not a number or JSON: %r" % text[:40])
    if path:
        v = walk(data, path)
    elif isinstance(data, (int, float)):
        v = data
    elif isinstance(data, dict):
        keys = [k for k in COMMON_KEYS if k in data]
        if not keys:
            raise ValueError("no temperature field found; enter the field name")
        v = data[keys[0]]
    else:
        raise ValueError("enter the field name")
    if isinstance(v, dict) and "value" in v:
        v = v["value"]
    return float(v)


def ensure_listener(topics):
    """Start (or restart, when the topics change) the background MQTT listener."""
    st = mqtt_settings()
    key = (json.dumps(st, sort_keys=True), tuple(sorted(set(topics))))
    if not topics or not st:
        stop_listener()
        return None
    if _listener["obj"] is not None and _listener["key"] == key and _listener["obj"].is_alive():
        return _listener["obj"]
    stop_listener()
    L = mqttlite.Listener(st, topics, log=C.log)
    L.start()
    _listener.update(obj=L, key=key)
    time.sleep(1.5)                                  # let retained values arrive
    return L


def stop_listener():
    if _listener["obj"] is not None:
        _listener["obj"].stop()
    _listener.update(obj=None, key=None)


def _get(url, headers=None, timeout=6):
    req = urllib.request.Request(url, headers=dict({"User-Agent": "fpp-BMode"}, **(headers or {})))
    with urllib.request.urlopen(req, timeout=timeout) as r:
        return r.read().decode("utf-8", "replace")


def read_raw(cfg, sensor, stale_min=15, once=False):
    """(value in the sensor's own unit, unit, error)."""
    t, unit = sensor["type"], sensor["unit"]
    try:
        if t == "mqtt":
            if not sensor["topic"]:
                return None, unit, "no MQTT topic set"
            st = mqtt_settings()
            if not st:
                return None, unit, "FPP's MQTT broker isn't set up (FPP Settings \u2192 MQTT)"
            L = _listener["obj"]
            if not once and L is not None and sensor["topic"] in L.topics:
                got = L.values.get(sensor["topic"])
                if not got:
                    return None, unit, L.error or "no reading on %s yet" % sensor["topic"]
                age = time.time() - got[1]
                if age > stale_min * 60:
                    return None, unit, "last reading was %d min ago" % (age // 60)
                return parse_value(got[0], sensor["path"]), unit, None
            payload = mqttlite.read_once(st, sensor["topic"])
            if payload is None:
                return None, unit, "nothing on %s within a few seconds (is the reading retained?)" % sensor["topic"]
            return parse_value(payload, sensor["path"]), unit, None
        if t == "http":
            if not sensor["url"]:
                return None, unit, "no web address set"
            return parse_value(_get(sensor["url"]), sensor["path"]), unit, None
        if t == "ha":
            if not cfg["haUrl"] or not cfg["haToken"]:
                return None, unit, "set up Home Assistant in Settings first"
            if not sensor["entity"]:
                return None, unit, "no Home Assistant sensor set"
            d = json.loads(_get("%s/api/states/%s" % (cfg["haUrl"], urllib.parse.quote(sensor["entity"])),
                                {"Authorization": "Bearer " + cfg["haToken"]}))
            u = str((d.get("attributes") or {}).get("unit_of_measurement") or "")
            unit = "C" if "C" in u else ("F" if "F" in u else unit)
            if d.get("state") in ("unavailable", "unknown", None):
                return None, unit, "%s is %s in Home Assistant" % (sensor["entity"], d.get("state"))
            return float(d["state"]), unit, None
        if t == "fpp":
            url = "http://%s/api/fppd/status" % sensor["host"] if sensor["host"] else None
            st = json.loads(_get(url)) if url else C.get_json("/api/fppd/status")
            temps = [x for x in (st.get("sensors") or []) if str(x.get("valueType", "")).lower() == "temperature"]
            if sensor["label"]:
                temps = [x for x in temps if sensor["label"].lower() in str(x.get("label", "")).lower()]
            if not temps:
                return None, "C", "no matching temperature sensor on %s" % (sensor["host"] or "this player")
            return float(temps[0]["value"]), "C", None
    except (urllib.error.URLError, OSError, ValueError, KeyError, IndexError, TypeError) as e:
        return None, unit, "%s" % (getattr(e, "reason", None) or e)
    return None, unit, "unknown sensor type"


def read(cfg, sensor, stale_min=15, once=False):
    v, unit, err = read_raw(cfg, sensor, stale_min, once)
    if v is None:
        return None, err
    return round(core.to_unit(v, unit, cfg["tempUnit"]), 1), None


def fpp_sensor_list(host=""):
    """Temperature sensors an FPP reports, for the page's picker."""
    try:
        st = json.loads(_get("http://%s/api/fppd/status" % host)) if host else C.get_json("/api/fppd/status")
    except (urllib.error.URLError, OSError, ValueError) + C.NETERR as e:
        return {"error": str(getattr(e, "reason", None) or e), "sensors": []}
    out = [{"label": str(x.get("label", "")).strip().rstrip(":"), "value": x.get("value"),
            "formatted": x.get("formatted")}
           for x in (st.get("sensors") or []) if str(x.get("valueType", "")).lower() == "temperature"]
    return {"sensors": out}

"""fpp-BMode notifications: Home Assistant (through FPP's MQTT connection)
and email (through the outbound mail FPP's own Email settings configure).

Neither path sees a password: MQTT goes through FPP's "MQTT" command and
email through the system `mail` command that FPP sets up.
"""

import json
import re
import subprocess

import common as C
from common import log, NETERR

EMAIL_RE = re.compile(r"^[^\s,@<>\"'`$;|&]+@[^\s,@<>\"'`$;|&]+\.[^\s,@<>\"'`$;|&]+$")
SENSORS = [
    ("active", "binary_sensor", "B-Mode active", "mdi:alpha-b-box",
     {"value_template": "{{ 'ON' if value_json.active else 'OFF' }}"}),
    ("out", "sensor", "B-Mode elements out", "mdi:lightbulb-off-outline",
     {"value_template": "{{ value_json.out_text }}",
      "json_attributes_topic": True, "json_attributes_template":
      "{{ {'reasons': value_json.reasons, 'playlist': value_json.playlist, 'pending': value_json.pending,"
      " 'question': value_json.question, 'blacked_out': value_json.dark} | tojson }}"}),
    ("status", "sensor", "B-Mode last event", "mdi:message-text-outline",
     {"value_template": "{{ value_json.message[:250] }}"}),
]


def _mqtt_ok(cfg, info=None):
    if not cfg["notifyMqtt"]:
        return False
    try:
        info = info or C.status_info(C.get_status())
    except NETERR:
        return False
    return bool(info["mqtt"].get("configured"))


def _publish(topic, payload, retain):
    C.http("POST", "/api/command", {"command": "MQTT", "args": [topic, payload, "true" if retain else "false"]})


def email_recipients(cfg):
    raw = cfg.get("emailTo") or C.get_setting("emailtoemail", "")
    return [a.strip() for a in raw.split(",") if EMAIL_RE.match(a.strip())]


def page_url(host, qid=None):
    return "http://%s.local/plugin.php?plugin=%s&page=content.php%s" % (host, C.REPO, "&q=" + qid if qid else "")


def send(cfg, title, message, question=None, test=False, info=None):
    """Notify on every enabled channel. `question` = {id, kind, yes, no}.
    Returns {'mqtt': ok|None, 'email': ok|None, 'detail': ...}."""
    res = {"mqtt": None, "email": None, "detail": []}
    if cfg["dryRun"] and not test:
        title = "[Dry run] " + title
    try:
        base, host = C.base_topic()
    except NETERR:
        base, host = None, "fpp"
    if base and _mqtt_ok(cfg, info):
        payload = {"title": title, "message": message, "host": host,
                   "command_topic": base + "/set/command", "question": question}
        try:
            _publish(base + "/plugin/%s/notify" % C.REPO, json.dumps(payload), False)
            res["mqtt"] = True
        except NETERR as e:
            res["mqtt"] = False
            res["detail"].append("MQTT: %s" % e)
    elif cfg["notifyMqtt"]:
        res["detail"].append("MQTT: FPP's MQTT connection is not configured")
    if cfg["notifyEmail"]:
        to = email_recipients(cfg)
        if not to:
            res["email"] = False
            res["detail"].append("Email: no valid recipient (set one here or in FPP's Email settings)")
        else:
            body = message + "\n\n"
            if question:
                body += ("Open B-Mode to answer (works on your home network):\n%s\n\n"
                         "From Home Assistant, the notification has Yes/No buttons.\n" % page_url(host, question["id"]))
            else:
                body += "B-Mode: %s\n" % page_url(host)
            try:
                p = subprocess.Popen(["mail", "-s", title, "--"] + to, stdin=subprocess.PIPE,
                                     stdout=subprocess.DEVNULL, stderr=subprocess.PIPE, start_new_session=True)
                if test:
                    _, err = p.communicate(body.encode(), timeout=45)
                    res["email"] = p.returncode == 0
                    if p.returncode:
                        res["detail"].append("Email: mail exited %d: %s" % (p.returncode, err.decode()[:200]))
                else:
                    p.stdin.write(body.encode())
                    p.stdin.close()      # sends in the background; fppd never waits
                    res["email"] = True
            except (OSError, subprocess.SubprocessError) as e:
                res["email"] = False
                res["detail"].append("Email: %s" % e)
    for d in res["detail"]:
        log.warning("Notification: %s", d)
    return res


def state_payload(cfg, s, info):
    import swap
    req = sorted(swap.required(s))
    qs = sorted(s.get("questions", {}).items(), key=lambda kv: kv[1].get("asked", 0))
    q = None
    if qs:
        qid, qq = qs[-1]
        q = {"id": qid, "kind": qq["kind"], "text": qq["text"]}
    p = s.get("pending")
    return {
        "active": bool(req),
        "mode": "B-Mode" if req else "A-Mode",
        "out": req,
        "out_text": ", ".join(swap.element_names(cfg, req)) or "none",
        "reasons": [v.get("label", k) for k, v in s.get("sources", {}).items()],
        "playlist": info["playlist"],
        "pending": {"target": p.get("target"), "at": p.get("label")} if p else None,
        "question": q,
        "dark": sorted(s.get("dark") or {}),
        "message": s.get("message") or "",
    }


def publish_state(cfg, s, info):
    if not _mqtt_ok(cfg, info):
        return
    try:
        base, host = C.base_topic()
        if s.get("discovery") != base + "#2":       # bump when SENSORS change
            publish_discovery(cfg, base, host)
            s["discovery"] = base + "#2"
            C.save_state(s)
        _publish(base + "/plugin/%s/state" % C.REPO, json.dumps(state_payload(cfg, s, info)), True)
    except NETERR as e:
        log.warning("Home Assistant state publish failed: %s", e)


def _disc_topics(host):
    nid = re.sub(r"[^A-Za-z0-9_]", "_", host).lower() or "fpp"
    return nid, [(k, comp, "homeassistant/%s/fpp_%s_bmode/%s/config" % (comp, nid, k)) for k, comp, *_ in SENSORS]


def publish_discovery(cfg, base, host):
    nid, topics = _disc_topics(host)
    state_topic = base + "/plugin/%s/state" % C.REPO
    device = {"identifiers": ["fpp_bmode_" + nid], "name": "%s B-Mode" % host,
              "manufacturer": "Falcon Player", "model": "B-Mode plugin",
              "configuration_url": "http://%s.local/plugin.php?plugin=%s&page=content.php" % (host, C.REPO)}
    for (key, comp, name, icon, extra), (_, _, topic) in zip(SENSORS, topics):
        c = {"name": name, "unique_id": "fpp_%s_bmode_%s" % (nid, key), "object_id": "fpp_bmode_%s" % key,
             "state_topic": state_topic, "icon": icon, "availability_topic": base + "/ready",
             "payload_available": "1", "payload_not_available": "0", "device": device,
             "origin": {"name": C.REPO}}
        for k, v in extra.items():
            c[k] = state_topic if v is True else v
        _publish(topic, json.dumps(c, separators=(",", ":")), True)
    log.info("Published Home Assistant discovery for B-Mode")


def remove_discovery(cfg):
    if not C.get_setting("MQTTHost", ""):
        return
    base, host = C.base_topic()
    for _, _, topic in _disc_topics(host)[1]:
        _publish(topic, "", True)
    _publish(base + "/plugin/%s/state" % C.REPO, "", True)

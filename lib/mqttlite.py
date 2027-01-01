"""A minimal MQTT 3.1.1 subscriber (standard library only).

B-Mode publishes through FPP's own MQTT command, but FPP can't hand a plugin
the messages on a topic, so temperature sensors are read with this small
client. It uses the broker, user name and password from FPP's MQTT settings.
QoS 0 only; TLS when FPP's CA file is set or the port is 8883.
"""

import socket
import ssl
import struct
import threading
import time


def _enc_str(s):
    b = s.encode("utf-8")
    return struct.pack("!H", len(b)) + b


def _enc_len(n):
    out = bytearray()
    while True:
        d, n = n % 128, n // 128
        out.append(d | (0x80 if n else 0))
        if not n:
            return bytes(out)


class Client:
    def __init__(self, host, port=1883, username="", password="", cafile="", client_id=None, keepalive=30):
        self.host, self.port = host, int(port or 1883)
        self.username, self.password, self.cafile = username or "", password or "", cafile or ""
        self.client_id = client_id or "fpp-bmode-%d" % (int(time.time() * 1000) % 10 ** 9)
        self.keepalive = keepalive
        self.sock = None
        self.buf = b""

    # -- connection --------------------------------------------------------
    def connect(self, timeout=8):
        s = socket.create_connection((self.host, self.port), timeout=timeout)
        if self.cafile or self.port == 8883:
            ctx = ssl.create_default_context(cafile=self.cafile or None)
            s = ctx.wrap_socket(s, server_hostname=self.host)
        self.sock = s
        flags = 0x02                                     # clean session
        payload = _enc_str(self.client_id)
        if self.username:
            flags |= 0x80
            payload += _enc_str(self.username)
            if self.password:
                flags |= 0x40
                payload += _enc_str(self.password)
        var = _enc_str("MQTT") + bytes([4, flags]) + struct.pack("!H", self.keepalive)
        self._send(0x10, var + payload)
        t, body = self._read_packet(timeout)
        if t != 0x20 or len(body) < 2:
            raise OSError("no CONNACK from broker")
        if body[1] != 0:
            raise OSError({1: "bad protocol", 2: "client id rejected", 3: "broker unavailable",
                           4: "bad user name or password", 5: "not authorised"}.get(body[1], "refused (%d)" % body[1]))

    def subscribe(self, topics, pid=1):
        body = struct.pack("!H", pid) + b"".join(_enc_str(t) + b"\x00" for t in topics)
        self._send(0x82, body)

    def ping(self):
        self._send(0xC0, b"")

    def close(self):
        try:
            if self.sock:
                self._send(0xE0, b"")
                self.sock.close()
        except OSError:
            pass
        self.sock = None

    # -- packets -----------------------------------------------------------
    def _send(self, first, body):
        self.sock.sendall(bytes([first]) + _enc_len(len(body)) + body)

    def _fill(self, n, deadline):
        while len(self.buf) < n:
            left = deadline - time.monotonic()
            if left <= 0:
                raise socket.timeout()
            self.sock.settimeout(left)
            chunk = self.sock.recv(4096)
            if not chunk:
                raise OSError("broker closed the connection")
            self.buf += chunk

    def _read_packet(self, timeout):
        deadline = time.monotonic() + timeout
        self._fill(2, deadline)
        mult, length, i = 1, 0, 1
        while True:
            self._fill(i + 1, deadline)
            b = self.buf[i]
            length += (b & 0x7F) * mult
            mult *= 128
            i += 1
            if not b & 0x80:
                break
        self._fill(i + length, deadline)
        first, body = self.buf[0], self.buf[i:i + length]
        self.buf = self.buf[i + length:]
        return first & 0xF0, body if first & 0xF0 != 0x30 else (first, body)

    def read_message(self, timeout):
        """Next PUBLISH as (topic, payload str), or None on timeout."""
        deadline = time.monotonic() + timeout
        while True:
            left = deadline - time.monotonic()
            if left <= 0:
                return None
            try:
                t, body = self._read_packet(left)
            except socket.timeout:
                return None
            if t != 0x30:
                continue
            first, data = body
            n = struct.unpack("!H", data[:2])[0]
            topic = data[2:2 + n].decode("utf-8", "replace")
            rest = data[2 + n:]
            if (first >> 1) & 0x03:                      # QoS > 0: skip packet id
                rest = rest[2:]
            return topic, rest.decode("utf-8", "replace")


def read_once(settings, topic, timeout=6):
    """Connect, subscribe and wait for one message (retained ones arrive at once)."""
    c = Client(**settings)
    try:
        c.connect()
        c.subscribe([topic])
        end = time.monotonic() + timeout
        while time.monotonic() < end:
            m = c.read_message(end - time.monotonic())
            if m and m[0] == topic:
                return m[1]
        return None
    finally:
        c.close()


class Listener(threading.Thread):
    """Keeps a subscription open in the background and remembers the last
    message (and when it came) on each topic."""

    def __init__(self, settings, topics, log=None):
        super().__init__(daemon=True)
        self.settings, self.topics, self.log = settings, sorted(set(topics)), log
        self.values = {}           # topic -> (payload, time)
        self.error = None
        self._stop = threading.Event()

    def stop(self):
        self._stop.set()

    def run(self):
        backoff = 5
        while not self._stop.is_set():
            c = Client(**self.settings)
            try:
                c.connect()
                c.subscribe(self.topics)
                self.error = None
                backoff = 5
                last_ping = time.monotonic()
                while not self._stop.is_set():
                    m = c.read_message(2)
                    if m:
                        self.values[m[0]] = (m[1], time.time())
                    if time.monotonic() - last_ping > c.keepalive * 0.6:
                        c.ping()
                        last_ping = time.monotonic()
            except (OSError, ssl.SSLError, ValueError) as e:
                self.error = str(e) or e.__class__.__name__
                if self.log:
                    self.log.warning("MQTT sensor listener: %s", self.error)
            finally:
                c.close()
            self._stop.wait(backoff)
            backoff = min(backoff * 2, 120)

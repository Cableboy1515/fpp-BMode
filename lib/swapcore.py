"""fpp-PlaylistSwap: pure logic (no I/O), so it can be unit-tested.

Terminology
  row      1-based row of a playlist *file* across leadIn + mainPlaylist +
           leadOut. This is what FPP's "Start Playlist At Item" takes.
  loaded   1-based position in the playlist as fppd loaded it, with
           sub-playlists expanded. This is what /api/fppd/status reports
           as current_playlist.index.
"""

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


def find_pair(pairs, playlist_name):
    """(pair, role) where role is 'normal' or 'alternate', or (None, None)."""
    for p in pairs or []:
        if playlist_name and playlist_name == p.get("normal"):
            return p, "normal"
    for p in pairs or []:
        if playlist_name and playlist_name == p.get("alternate"):
            return p, "alternate"
    return None, None


DEFAULT_CONFIG = {
    "pairs": [],
    "matchMode": "song",
    "noMatch": "top",
    "defaultTiming": "song",
    "returnMode": "either",
    "holdMinutes": 15,
    "fadeAudio": True,
    "fadeLights": False,
    "fadeOutSeconds": 2,
    "fadeIn": False,
    "fadeInSeconds": 2,
    "stayAlternate": True,
    "enforceScheduleEnd": True,
}


def normalize_config(cfg):
    """Fill defaults and clamp values; never raises."""
    c = dict(DEFAULT_CONFIG)
    if isinstance(cfg, dict):
        c.update({k: v for k, v in cfg.items() if k in DEFAULT_CONFIG})
    if c["matchMode"] not in MATCH_MODES:
        c["matchMode"] = "song"
    if c["noMatch"] not in ("top", "skip"):
        c["noMatch"] = "top"
    if c["defaultTiming"] not in ("song", "now"):
        c["defaultTiming"] = "song"
    if c["returnMode"] not in ("either", "manual", "auto"):
        c["returnMode"] = "either"
    for k, lo, hi in (("holdMinutes", 0, 240), ("fadeOutSeconds", 1, 10), ("fadeInSeconds", 1, 10)):
        try:
            c[k] = max(lo, min(hi, int(c[k])))
        except (TypeError, ValueError):
            c[k] = DEFAULT_CONFIG[k]
    for k in ("fadeAudio", "fadeLights", "fadeIn", "stayAlternate", "enforceScheduleEnd"):
        c[k] = bool(c[k])
    pairs = []
    for p in c["pairs"] if isinstance(c["pairs"], list) else []:
        if not isinstance(p, dict):
            continue
        n, a = str(p.get("normal") or "").strip(), str(p.get("alternate") or "").strip()
        if not n or not a or n == a:
            continue
        pairs.append({
            "normal": n, "alternate": a,
            "switchPresets": [str(x) for x in (p.get("switchPresets") or []) if str(x).strip()][:10],
            "returnPresets": [str(x) for x in (p.get("returnPresets") or []) if str(x).strip()][:10],
        })
    c["pairs"] = pairs[:20]
    return c


def handoff_playlist(name, presets, target_playlist, row, repeat, random_start=False):
    """Helper playlist that FPP runs at the song boundary: presets, then the
    start of the target playlist (FPP defers a playlist start issued from a
    command entry until the transition completes, then unwinds every
    level)."""
    main = [{"type": "command", "enabled": 1, "playOnce": 0,
             "command": "Trigger Command Preset", "args": [p]} for p in presets]
    if random_start:
        main.append({"type": "command", "enabled": 1, "playOnce": 0,
                     "command": "Start Playlist At Random Item",
                     "args": [target_playlist, "true" if repeat else "false"]})
    else:
        main.append({"type": "command", "enabled": 1, "playOnce": 0,
                     "command": "Start Playlist At Item",
                     "args": [target_playlist, str(row), "true" if repeat else "false", "false", "false"]})
    return {"name": name, "desc": "Created by fpp-PlaylistSwap. Do not edit or schedule.",
            "repeat": 0, "loopCount": 0, "empty": False,
            "leadIn": [], "mainPlaylist": main, "leadOut": [],
            "playlistInfo": {"total_duration": 0, "total_items": len(main)}}


def noop_playlist(name):
    """Cancelled handoff: a zero-length pause, after which FPP resumes the
    interrupted playlist at its next item, still under the scheduler."""
    return {"name": name, "desc": "Created by fpp-PlaylistSwap. Do not edit or schedule.",
            "repeat": 0, "loopCount": 0, "empty": False,
            "leadIn": [], "mainPlaylist": [{"type": "pause", "enabled": 1, "playOnce": 0, "duration": 0}],
            "leadOut": [], "playlistInfo": {"total_duration": 0, "total_items": 1}}

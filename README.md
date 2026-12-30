# fpp-BMode: B-Mode for Falcon Player

Theme parks give their big attractions a **B-Mode**: an alternate show that runs
when a major element fails or the weather turns, so the show goes on. This
plugin does the same for your light show. Each **A-Mode** playlist (your normal
show) gets a paired **B-Mode** playlist, such as a version that uses flood
lights instead of the projector. On demand, the show switches over at the
matching song, turns elements off and back on, and returns to A-Mode by hand or
automatically.

## Features

* **Switches at the end of the current song** (default), or **immediately**,
  with an optional audio fade-out and fade to black.
* **Match modes:**
  * *by song*: matches on the audio file, so the projector `.fseq` and the
    flood `.fseq` pair up because they play the same MP3
  * *by position*
  * *by song, then position*

  If the current song isn't in the other playlist, the plugin uses the next
  song that is. It skips pauses and disabled entries, picks the nearest copy
  when a song appears twice, and wraps when the playlist repeats. Shuffled
  playlists start at a random item.
* **Entering B-Mode / returning to A-Mode actions:** any FPP Command Presets, run in order. Use
  them for overlay masks, GPIO relays, smart plugs (MQTT or URL), port power and
  so on. See the page's Help section for which one fits your wiring.
* **Switching back:** manual, automatic or either, with a minimum hold time so
  gusty conditions don't flip back and forth. An automatic *Enter B-Mode* request
  during the hold cancels a queued automatic return.
* **Stays in B-Mode for the next show** (optional). If the scheduler starts an
  A-Mode playlist while you're in B-Mode, its B-Mode playlist plays instead.
* **Enforces the schedule's end time.** A playlist started this way is "manual",
  so FPP's scheduler would no longer stop it. The plugin records the original
  end time and stop type (graceful, hard or after loop) and stops the show
  itself.
* **Survives restarts.** If fppd restarts mid-fade, the volume and brightness
  are restored. If it restarts in B-Mode, the *entering B-Mode* presets run
  again, because FPP resets overlay states on restart.

## Triggers

The plugin adds four FPP Commands, which work anywhere FPP runs commands (GPIO
inputs, the scheduler, playlists, the API, MQTT):

| Command | Args |
|---|---|
| `B-Mode - Enter B-Mode` | timing `Default` / `End of song` / `Now`, origin `Manual` / `Auto` |
| `B-Mode - Return to A-Mode` | same |
| `B-Mode - Toggle` | timing (good for a single button) |
| `B-Mode - Cancel` | none |

From Home Assistant, publish to `falcon/player/<hostname>/set/command`:

```json
{"command": "B-Mode - Enter B-Mode", "args": ["End of song", "Auto"]}
```

## How the end-of-song switch works

```
request ─▶ swap.py works out the target row in the B-Mode playlist
          ─▶ writes helper playlist "_BMode_Handoff":
                [Trigger Command Preset …] + [Start Playlist At Item B,row]
          ─▶ FPP command: Insert Playlist After Current (_BMode_Handoff)

current song ends ─▶ fppd runs the helper: presets, then starts B at the row
                     (fppd defers a start issued from a command entry until the
                      transition completes, then unwinds every playlist level)
```

FPP makes the switch itself, exactly at the boundary. The plugin doesn't poll or
time anything, so no audio is clipped. Cancelling rewrites the helper to a
zero-length pause, and the original playlist carries on, still under the
scheduler.

An immediate switch with fades works like this: lower `Volume Set` in steps
while sending `Brightness Fade` (fpp-brightness), run the presets, call
`Start Playlist At Item`, then restore the volume and brightness, or fade them
back in.

## Requirements

* FPP 10.x (`master` branch). FPP 9.x uses the `fpp9` branch and needs an
  fppd restart after install before its commands appear.
* **Optional:** the fpp-brightness plugin, for fading the lights.
* Python 3 standard library only. Nothing else to install.

## Notes

* Leave `_BMode_Handoff` alone. It's rewritten on every switch and
  removed on uninstall.
* *Start Playlist At Item* can only target top-level rows. Songs inside a
  sub-playlist of the *target* playlist count as not present for matching.
  The playlist you switch *from* can use sub-playlists freely.
* Log: `logs/plugin-fpp-BMode.log`. Settings:
  `config/plugin.fpp-BMode.json`. State:
  `plugindata/fpp-BMode/state.json`.

## License

GPLv2. See [LICENSE](LICENSE).

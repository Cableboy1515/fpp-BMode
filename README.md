# B-Mode: Condition-Based Playlist Switching (fpp-BMode)

Theme parks give their big attractions a **B-Mode**: a backup version of the
show that runs when a key effect fails or the weather turns, so the show goes
on. This Falcon Player plugin does the same for your light show.

- **Elements** are the parts of your display that may need to sit out, such as
  *Projector* or *Mega Tree*.
- **Conditions** take elements out. Examples: gusts of 30 mph or more in the
  forecast, more than 2 in of snow, the projector's Raspberry Pi going offline,
  an FPP output controller that stops answering, a button press, or Home
  Assistant.
- **Shows** pair your normal **A-Mode** playlist with any number of **B-Mode**
  playlists, each marked with the elements it leaves out. B-Mode plays the
  playlist that leaves out everything currently out, dropping as little else
  as possible. It switches at the **matching song**, so song B in the A-Mode
  playlist hands over to song B in the B-Mode playlist. Anything no playlist
  covers is masked by the element's off presets.

| Example | Leaves out |
|---|---|
| Christmas (A-Mode) | nothing |
| Christmas – No Projector | Projector |
| Christmas – No Tree | Mega Tree |
| Christmas – Safe | Projector, Mega Tree |

With snow in the forecast, B-Mode plays *No Projector*. Add high wind and it
plays *Safe*. When the snow clears it moves to *No Tree*. When everything has
cleared, it returns to A-Mode, always at a song boundary.

## Features

- **Matching songs:** by song (the audio file, so a projector `.fseq` and a
  flood `.fseq` pair up through the same MP3), by position, or by song then
  position. Pauses, disabled entries, repeats and shuffle are all handled.
- **Timing:** at the end of the current song (default), or immediately with
  optional audio and light fades. Light fades need the fpp-brightness plugin.
- **Condition types:**
  - Forecast wind gusts, sustained wind, chance of rain or snowfall during the
    show window (Open-Meteo)
  - NWS alerts (US)
  - FPP's own "Cannot Ping … Channel Data Target" warnings for E1.31, DDP and
    Art-Net controllers
  - Ping, TCP port and web checks for any device, such as a projector Pi
  - Remote FPP player and WLED checks
  - Any FPP warning text
- **Per condition:**
  - Which elements it takes out
  - *Ask me*, *Switch automatically, then notify*, or *Notify only*
  - What happens with no answer: nothing by default, or switch anyway if you
    tick that option
  - Entry and exit thresholds, so a reading hovering around the limit doesn't
    keep flipping the mode
  - How long it must stay clear before returning
  - When it clears: return automatically, ask first, or stay in B-Mode
- **Show window:** conditions are checked only from a set lead time (3 hours by
  default) before a scheduled show until it ends. The forecast covers the
  whole window, so a stormy night can start in B-Mode with no switch mid-show.
- **Notifications:**
  - **Home Assistant**, through FPP's MQTT connection. B-Mode sensors appear
    automatically, and a blueprint (`ha/bmode_notifications.yaml`) sends phone
    notifications with Enter B-Mode / Ignore buttons.
  - **Email**, through FPP's own Email settings.
- **Manual control always wins.** A manual return holds until the condition
  clears and trips again. You can also take out or bring back single elements
  from the page, a GPIO button or Home Assistant.
- **Dry run:** watch what would happen for a few nights before letting it act.
- **History, test buttons, schedule-end enforcement, and recovery after an
  fppd restart** (overlay states are re-applied).

## FPP Commands

| Command | Args |
|---|---|
| `B-Mode - Enter B-Mode` | timing (`Default` / `End of song` / `Now`), origin (`Manual` / `Auto`), elements (`All` or comma list) |
| `B-Mode - Return to A-Mode` | same |
| `B-Mode - Toggle` | timing |
| `B-Mode - Cancel` | none |
| `B-Mode - Answer` | question id, `Yes` / `No` (used by the HA blueprint) |

From Home Assistant, publish to `falcon/player/<hostname>/set/command`:

```json
{"command": "B-Mode - Enter B-Mode", "args": ["End of song", "Auto", "Mega Tree"]}
```

## How the end-of-song switch works

An end-of-song change writes a helper playlist, `_BMode_Handoff`, containing
the element presets followed by *Start Playlist At Item* for the target. It
hands this to FPP's *Insert Playlist After Current*, so FPP itself changes
playlists exactly at the song boundary. FPP defers a playlist start issued from
a command entry until the transition completes, then unwinds every playlist
level. Cancelling rewrites the helper as a zero-length pause.

A playlist started this way is no longer under the scheduler, so B-Mode records
the schedule's end time and stop type and enforces them itself.

## Requirements and privacy

- FPP 10.x (`master`) or FPP 9.x (`fpp9` branch; restart fppd after install).
- Python 3 standard library only.
- Weather is off until you turn it on. It then sends this player's approximate
  location (FPP's Latitude/Longitude settings) to `api.open-meteo.com`, and to
  `api.weather.gov` for NWS alerts. Notifications go only to your own MQTT
  broker and email server. The history is kept on the player for 90 days and
  can be cleared from the page.

Files:

| What | Where |
|---|---|
| Settings | `config/plugin.fpp-BMode.json` |
| State and history | `plugindata/fpp-BMode/` |
| Log | `logs/plugin-fpp-BMode.log` |

## License

GPLv2. See [LICENSE](LICENSE).

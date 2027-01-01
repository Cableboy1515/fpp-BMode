# B-Mode: Condition-Based Playlist Switching (fpp-BMode)

Theme parks give their big attractions a **B-Mode**: a backup version of the
show that runs when a key effect fails or the weather turns, so the show goes
on. This Falcon Player plugin does the same for your light show.

- **Elements** are the parts of your show that may need to sit out. Add them
  from what FPP already knows:
  - **Controllers** from FPP's E1.31, DDP and Art-Net outputs
  - **Models**: one or more FPP models. B-Mode works out which controller they
    sit on from channel ranges.
  - **Devices** found through MultiSync, such as WLED or remote FPP players
  - **Custom** elements for anything else, like a projector Pi or a smart-plug
    inflatable

  For each element you choose **what happens when it's out**:
  - **Black it out (keep the show playing).** The playlist carries on and only
    its models go dark. FPP's overlay keeps sending data along the string, so
    pixels further down still light up: take down the mega tree and the arches
    after it keep running. This is the default for models.
  - **Switch to a B-Mode playlist** and black out anything it doesn't cover.
    This is the default for controllers.
  - **Switch playlists only.** This is the default for remote players and for
    anything without models.

  Blackouts start at the end of the current song by default, or right away if
  you tick that option. Elements can also run extra Command Presets.

  Hardware elements have a built-in offline check (switched on and set up under
  Triggers). After FPP or the show starts, offline checks wait a *startup
  grace* (3 minutes by default, under When to check) so slow devices can boot
  without false alarms. A device counts as up as soon as it answers; one that
  never answers is flagged when the grace runs out. When B-Mode switches a
  smart plug on, that element gets its warm-up time too. A model has no hardware of its own, so it's watched through its
  controller. Watching that controller is your choice: the model's card and the
  Triggers tab offer *Watch that controller*, and the guide asks, unticked by
  default. FPP output controllers use FPP's own ping warnings;
  other hardware gets a ping, port, web or FPP/WLED check. When the check fails,
  B-Mode asks you by default before taking the element out. If a controller
  goes offline, every item on it is out too, and every model FPP maps to that
  controller is blacked out (looked up from FPP's channel outputs at the time,
  so models added later are included).
- **Triggers** take elements out: each element's offline check, plus wind
  gusts, rain or snow in the forecast during the show window, NWS alerts, or an
  FPP warning. Buttons and Home Assistant can take elements out too.
- **Quick blackout.** Black out any FPP model by hand, whether or not it's an
  element: search for it at the top of the Status tab and tap *Black out now* (or
  *At end of song*). The show keeps playing, and the model stays dark through
  playlist changes and fppd restarts until you restore it. FPP's overlay state
  lives in fppd's memory, so plain FPP would light it again after a restart. A
  *Dark right now* list shows everything blacked out by hand or by B-Mode, with
  *Restore* buttons. A model that is also out through an element stays dark until
  both let go. Elements with models also get a *Black out* button on Status.
- The page has four tabs: **Status** (with a setup checklist until you're done,
  and a picker to enter any B-Mode or *Black out* one element and keep the show going),
  **Setup** (elements and shows, with a *What plays when* table worked out from
  them), **Triggers** (offline checks, weather and FPP warnings, each with its own Add
  and an on/off switch per trigger) and **Settings**.
- **Notifications:** email (through FPP's Email settings) is the main channel and
  is on by default. Home Assistant is off until you tick it; the page then lists
  the steps (connect FPP to HA's MQTT broker, import the blueprint, pick your
  phone's notify service).
- **Setup guide.** A fresh install opens a six-step guide (what might sit out,
  the playlists that replace it, what happens when something goes offline,
  weather, notifications), with dry run on while you set up. *Skip setup* is on
  every step, and Settings has *Run the setup guide again*. Status shows a
  banner while dry run is on.
- **Changes save themselves.** Switches and lists save at once, text after a
  short pause, numbers when you leave the field, and deletes after a 10-second
  Undo. While a playlist is playing, a change that would affect the show (switch
  playlists, take something out, change a blackout, or fire a trigger right
  away) waits at the top of the page with what it will do, until you choose
  *Apply at end of song*, *Apply now* or *Discard*. Changes with no effect on
  the show still save straight away.
- **Shows** pair your normal **A-Mode** playlist with any number of **B-Mode**
  playlists, each marked with the elements it leaves out. B-Mode plays the
  playlist that leaves out everything currently out, dropping as little else
  as possible. It switches at the **matching song**, and models that no
  playlist covers are blacked out.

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
- **Triggers:**
  - Forecast wind gusts, sustained wind, chance of rain or snowfall during the
    show window (Open-Meteo)
  - NWS alerts (US)
  - **Temperature too cold or too hot**, in °F or °C, from the forecast
    (coldest or hottest hour of the show) or a sensor:
    - an MQTT topic (Zigbee2MQTT, ESPHome, Tasmota, Shelly), read through the
      broker in FPP's MQTT settings
    - a local web address that returns a number or JSON (Shelly, Tasmota, ESPHome)
    - a Home Assistant sensor
    - one of FPP's own sensors, on this player or another FPP (for example the
      Pi in a projector box)

    If the sensor stops reporting, it can fall back to the forecast and tell you.
  - Any FPP warning text
  - Each element's offline check (see above)
- **Per trigger:**
  - Which elements it takes out
  - *Notify me and ask before taking it out*, *Take it out automatically, then
    notify me*, or *Just notify me (leave it in)*. New checks and triggers start
    on *Choose what to do…*; until you choose, they notify you and ask.
  - What happens with no answer: by default nothing, and the question stays
    open until you answer, the trigger clears or the show ends. Tick *take them
    out anyway* to set how many minutes to wait before they're taken out.
  - Entry and exit thresholds, so a reading hovering around the limit doesn't
    keep flipping the mode
  - How long it must stay clear before returning
  - When it clears: return automatically, ask first, or stay in B-Mode
- **Show window:** triggers are checked only from a set lead time (3 hours by
  default) before a scheduled show until it ends. The forecast covers the
  whole window, so a stormy night can start in B-Mode with no switch mid-show.
- **Notifications:**
  - **Home Assistant**, through FPP's MQTT connection. B-Mode sensors appear
    automatically, and a blueprint (`ha/bmode_notifications.yaml`) sends phone
    notifications with Enter B-Mode / Ignore buttons.
  - **Email**, through FPP's own Email settings.
- **Manual control always wins.** A manual return holds until the trigger
  clears and trips again. You can also take out or bring back single elements
  from the page, a GPIO button or Home Assistant.
- **Power: smart plugs and projectors.** An element can switch a smart plug off
  while it's out and on again when it comes back, without Home Assistant:
  Shelly (Gen 1 and Gen 2+), Tasmota, ESPHome, an MQTT message through FPP
  (Zigbee2MQTT and others), a Home Assistant switch, or custom web addresses.
  For projectors, B-Mode can send a **PJLink** power-off first and wait for the
  lamp's cool-down before cutting the plug. Coming back, it switches on during
  the last song, so the projector has warmed up by the time it's needed, and
  before a scheduled show by a warm-up time you set. Outside show times it
  leaves plugs alone, and a plug you switch yourself stays as you left it.
  Kasa, Tuya, Govee and Wyze plugs work through Home Assistant.
- **Dry run:** watch what would happen for a few nights before letting it act.
- **History, test buttons, schedule-end enforcement, and recovery after an
  fppd restart** (overlay states are re-applied).

## FPP Commands

| Command | Args |
|---|---|
| `B-Mode - Enter B-Mode` | timing (`Default` / `End of song` / `Now`), origin (`Manual` / `Auto`), elements (`All` or comma list), optional B-Mode playlist (takes out exactly what it leaves out; elements is then ignored), how (`Switch` or `Black out only`: keep the playlist and just black out those elements' models) |
| `B-Mode - Black out model` | models (comma list of FPP model names), timing (`Now` / `End of song`), origin. Stays dark until restored |
| `B-Mode - Restore model` | models (`All` or comma list), origin. Models B-Mode itself has out stay dark until their element comes back |
| `B-Mode - Return to A-Mode` | same |
| `B-Mode - Toggle` | timing |
| `B-Mode - Cancel` | none |
| `B-Mode - Answer` | question id, `Yes` / `No` (used by the HA blueprint) |

From Home Assistant, publish to `falcon/player/<hostname>/set/command`:

```json
{"command": "B-Mode - Enter B-Mode", "args": ["End of song", "Auto", "Mega Tree"]}
{"command": "B-Mode - Enter B-Mode", "args": ["End of song", "Auto", "All", "Christmas - No Tree"]}
{"command": "B-Mode - Enter B-Mode", "args": ["End of song", "Manual", "Mega Tree", "", "Black out only"]}
{"command": "B-Mode - Black out model", "args": ["MegaTree", "Now", "Auto"]}
{"command": "B-Mode - Restore model", "args": ["All"]}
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
  broker and email server. Sensors, plugs and projectors are reached on your
  local network. The Home Assistant token is stored on the player and is never
  sent back to the browser. The history is kept on the player for 90 days and
  can be cleared from the page.

Files:

| What | Where |
|---|---|
| Settings | `config/plugin.fpp-BMode.json` |
| State and history | `plugindata/fpp-BMode/` |
| Log | `logs/plugin-fpp-BMode.log` |

## License

GPLv2. See [LICENSE](LICENSE).

<?php
// fpp-BMode page (Content Setup menu). Bootstrap classes only, so it follows
// FPP's light/dark theme and works at phone width. All rendering of saved
// names goes through textContent (never innerHTML).
?>
<div id="fppBM" class="container-fluid px-0">
  <p class="text-body-secondary mb-3">
    <strong>B-Mode</strong> is what theme parks call the backup version of an attraction that runs when a key effect fails
    or the weather turns, so the show goes on. Here, <em>conditions</em> (a forecast, an offline controller, a button)
    take <em>elements</em> out of your show, and B-Mode plays the playlist that leaves them out, switching at the matching song.
  </p>

  <!-- ===== Status ===== -->
  <div class="card mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h2 class="h5 mb-0">Status</h2>
      <span id="fppBM_badge" class="badge text-bg-secondary fs-6">&hellip;</span>
    </div>
    <div class="card-body">
      <div id="fppBM_questions"></div>
      <dl class="row mb-2">
        <dt class="col-sm-3">Playing</dt><dd class="col-sm-9 text-break" id="fppBM_playing">&hellip;</dd>
        <dt class="col-sm-3">Elements</dt><dd class="col-sm-9" id="fppBM_elementsNow">&hellip;</dd>
        <dt class="col-sm-3">Enter B-Mode now would</dt><dd class="col-sm-9 text-break" id="fppBM_preview">&hellip;</dd>
        <dt class="col-sm-3">Monitoring</dt><dd class="col-sm-9 text-break" id="fppBM_monitor">&hellip;</dd>
        <dt class="col-sm-3">Last event</dt><dd class="col-sm-9 text-break" id="fppBM_message">&hellip;</dd>
      </dl>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-primary" data-cmd="B-Mode - Enter B-Mode" data-timing="End of song">
          <i class="fas fa-cloud-rain"></i> Enter B-Mode at end of song</button>
        <button type="button" class="btn btn-outline-primary" data-cmd="B-Mode - Enter B-Mode" data-timing="Now">
          <i class="fas fa-bolt"></i> Enter B-Mode now</button>
        <button type="button" class="btn btn-success" data-cmd="B-Mode - Return to A-Mode" data-timing="End of song">
          <i class="fas fa-sun"></i> Back to A-Mode at end of song</button>
        <button type="button" class="btn btn-outline-success" data-cmd="B-Mode - Return to A-Mode" data-timing="Now">
          <i class="fas fa-bolt"></i> Back to A-Mode now</button>
        <button type="button" class="btn btn-outline-secondary" data-cmd="B-Mode - Cancel">
          <i class="fas fa-times"></i> Cancel pending change</button>
      </div>
    </div>
  </div>

  <!-- ===== Elements ===== -->
  <div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h2 class="h5 mb-0">1. Elements</h2>
      <button type="button" class="btn btn-sm btn-outline-primary" id="fppBM_addElement"><i class="fas fa-plus"></i> Add element</button>
    </div>
    <div class="card-body">
      <p class="small text-body-secondary">The parts of your display that may need to sit out, such as <em>Projector</em> or <em>Mega Tree</em>.
        Optional <a href="commandPresets.php">Command Presets</a> run when an element goes out (e.g. overlay mask, relay off) and when it comes back.</p>
      <div id="fppBM_elements"></div>
    </div>
  </div>

  <!-- ===== Shows ===== -->
  <div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h2 class="h5 mb-0">2. Shows</h2>
      <button type="button" class="btn btn-sm btn-outline-primary" id="fppBM_addShow"><i class="fas fa-plus"></i> Add show</button>
    </div>
    <div class="card-body">
      <p class="small text-body-secondary">Each show is your normal A-Mode playlist plus any B-Mode playlists, each ticked with the elements it leaves out.
        B-Mode plays the one that leaves out everything currently out, dropping as little else as possible. You only need the combinations you care about;
        anything left over is covered by the element's off-presets.</p>
      <div id="fppBM_shows"></div>
    </div>
  </div>

  <!-- ===== Rules ===== -->
  <div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h2 class="h5 mb-0">3. Conditions</h2>
      <button type="button" class="btn btn-sm btn-outline-primary" id="fppBM_addRule"><i class="fas fa-plus"></i> Add condition</button>
    </div>
    <div class="card-body">
      <p class="small text-body-secondary">Checked only during the show window (from the lead time before a scheduled show until it ends).
        Forecast conditions look at the whole show window. Device checks must fail 3 times in a row before they count.</p>
      <div id="fppBM_rules"></div>
    </div>
  </div>

  <!-- ===== Monitoring + notifications ===== -->
  <div class="row g-3 mb-3">
    <div class="col-12 col-xl-6">
      <div class="card h-100">
        <div class="card-header"><h2 class="h5 mb-0">Monitoring</h2></div>
        <div class="card-body">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="fppBM_dryRun" data-key="dryRun">
            <label class="form-check-label" for="fppBM_dryRun"><strong>Dry run</strong>: notify and log what would happen, but change nothing</label>
          </div>
          <div class="row g-2 mb-2">
            <label class="col-sm-6 col-form-label" for="fppBM_leadHours">Start checking before a show</label>
            <div class="col-sm-6"><div class="input-group"><input type="number" class="form-control" id="fppBM_leadHours" data-key="leadHours" min="0" max="12"><span class="input-group-text">hours</span></div></div>
          </div>
          <div class="row g-2 mb-2">
            <label class="col-sm-6 col-form-label" for="fppBM_checkSeconds">Device checks every</label>
            <div class="col-sm-6"><div class="input-group"><input type="number" class="form-control" id="fppBM_checkSeconds" data-key="checkSeconds" min="10" max="300"><span class="input-group-text">s</span></div></div>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="fppBM_weatherEnabled" data-key="weatherEnabled">
            <label class="form-check-label" for="fppBM_weatherEnabled">Use weather forecasts (Open-Meteo; NWS alerts in the US)</label>
          </div>
          <div class="form-text mb-2" id="fppBM_weatherNote"></div>
          <div class="row g-2">
            <label class="col-sm-6 col-form-label" for="fppBM_weatherMinutes">Refresh the forecast every</label>
            <div class="col-sm-6"><div class="input-group"><input type="number" class="form-control" id="fppBM_weatherMinutes" data-key="weatherMinutes" min="10" max="120"><span class="input-group-text">min</span></div></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-12 col-xl-6">
      <div class="card h-100">
        <div class="card-header"><h2 class="h5 mb-0">Notifications</h2></div>
        <div class="card-body">
          <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" id="fppBM_notifyMqtt" data-key="notifyMqtt">
            <label class="form-check-label" for="fppBM_notifyMqtt">Home Assistant (through FPP's MQTT connection)</label>
          </div>
          <div class="form-text mb-2" id="fppBM_mqttNote"></div>
          <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" id="fppBM_notifyEmail" data-key="notifyEmail">
            <label class="form-check-label" for="fppBM_notifyEmail">Email (through FPP's <a href="settings.php#settings-email">Email settings</a>)</label>
          </div>
          <div class="row g-2 mb-2">
            <label class="col-sm-4 col-form-label" for="fppBM_emailTo">Send to</label>
            <div class="col-sm-8"><input type="text" class="form-control" id="fppBM_emailTo" data-key="emailTo" maxlength="200"></div>
          </div>
          <div class="form-text mb-3" id="fppBM_emailNote"></div>
          <button type="button" class="btn btn-outline-primary" id="fppBM_testNotify"><i class="fas fa-paper-plane"></i> Send test notification</button>
          <p class="small text-body-secondary mt-3 mb-0">History is kept for 90 days. For phone notifications with <em>Enter B-Mode</em> / <em>Ignore</em> buttons, import the
            <a href="plugin.php?plugin=fpp-BMode&amp;file=ha/bmode_notifications.yaml&amp;nopage=1">Home Assistant blueprint</a>
            (Settings &rarr; Automations &amp; scenes &rarr; Blueprints &rarr; Import, or copy it into <code>blueprints/automation/</code>).</p>
        </div>
      </div>
    </div>
  </div>

  <!-- ===== Switching ===== -->
  <div class="row g-3 mb-3">
    <div class="col-12 col-xl-6">
      <div class="card h-100">
        <div class="card-header"><h2 class="h5 mb-0">Switching</h2></div>
        <div class="card-body">
          <div class="row g-2 mb-2">
            <label class="col-sm-5 col-form-label" for="fppBM_matchMode">Match songs</label>
            <div class="col-sm-7"><select class="form-select" id="fppBM_matchMode" data-key="matchMode">
              <option value="song">By song (audio file)</option><option value="position">By position</option>
              <option value="song_position">By song, then position</option></select></div>
          </div>
          <div class="row g-2 mb-2">
            <label class="col-sm-5 col-form-label" for="fppBM_noMatch">When nothing matches</label>
            <div class="col-sm-7"><select class="form-select" id="fppBM_noMatch" data-key="noMatch">
              <option value="top">Start the other playlist from the top</option>
              <option value="skip">Wait and try again after the next song</option></select></div>
          </div>
          <div class="row g-2 mb-3">
            <label class="col-sm-5 col-form-label" for="fppBM_defaultTiming">Default timing</label>
            <div class="col-sm-7"><select class="form-select" id="fppBM_defaultTiming" data-key="defaultTiming">
              <option value="song">At the end of the current song</option><option value="now">Immediately</option></select></div>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="fppBM_carryOver" data-key="carryOver">
            <label class="form-check-label" for="fppBM_carryOver">Keep a manual B-Mode for the next show (conditions are always re-checked)</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="fppBM_enforceScheduleEnd" data-key="enforceScheduleEnd">
            <label class="form-check-label" for="fppBM_enforceScheduleEnd">Stop at the schedule's end time (recommended: a playlist started by a mode change is no longer under the scheduler)</label>
          </div>
        </div>
      </div>
    </div>
    <div class="col-12 col-xl-6">
      <div class="card h-100">
        <div class="card-header"><h2 class="h5 mb-0">Fades for immediate changes</h2></div>
        <div class="card-body">
          <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="fppBM_fadeAudio" data-key="fadeAudio">
            <label class="form-check-label" for="fppBM_fadeAudio">Fade out the show audio</label></div>
          <div class="form-check mb-1"><input class="form-check-input" type="checkbox" id="fppBM_fadeLights" data-key="fadeLights">
            <label class="form-check-label" for="fppBM_fadeLights">Fade the lights to black</label></div>
          <div class="form-text mb-3" id="fppBM_brightnessNote"></div>
          <div class="row g-2 mb-3">
            <label class="col-sm-5 col-form-label" for="fppBM_fadeOutSeconds">Fade-out time</label>
            <div class="col-sm-7"><div class="input-group"><input type="number" class="form-control" id="fppBM_fadeOutSeconds" data-key="fadeOutSeconds" min="1" max="10"><span class="input-group-text">s</span></div></div>
          </div>
          <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="fppBM_fadeIn" data-key="fadeIn">
            <label class="form-check-label" for="fppBM_fadeIn">Fade the next song in</label></div>
          <div class="row g-2">
            <label class="col-sm-5 col-form-label" for="fppBM_fadeInSeconds">Fade-in time</label>
            <div class="col-sm-7"><div class="input-group"><input type="number" class="form-control" id="fppBM_fadeInSeconds" data-key="fadeInSeconds" min="1" max="10"><span class="input-group-text">s</span></div></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="mb-3 position-sticky bottom-0 py-2 bg-body">
    <button type="button" class="btn btn-success" id="fppBM_save"><i class="fas fa-save"></i> Save settings</button>
    <span class="ms-2 small text-body-secondary" id="fppBM_dirty"></span>
  </div>

  <!-- ===== History ===== -->
  <div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center"><h2 class="h5 mb-0">History</h2>
      <button type="button" class="btn btn-sm btn-outline-danger" id="fppBM_clearHistory"><i class="fas fa-trash"></i> Clear</button></div>
    <div class="card-body">
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th scope="col" class="text-nowrap">When</th><th scope="col">What happened</th></tr></thead>
        <tbody id="fppBM_history"></tbody></table></div>
    </div>
  </div>

  <!-- ===== Help ===== -->
  <div class="card">
    <div class="card-header"><h2 class="h5 mb-0">Help</h2></div>
    <div class="card-body small">
      <p><strong>FPP Commands</strong> (GPIO inputs, the scheduler, playlists, Home Assistant): <em>B-Mode - Enter B-Mode</em> and
        <em>Return to A-Mode</em> (timing, origin, and <code>All</code> or a list of element names), <em>Toggle</em>, <em>Cancel</em>, <em>Answer</em>.
        From Home Assistant, publish to <code>falcon/player/&lt;hostname&gt;/set/command</code>, e.g.
        <code>{"command": "B-Mode - Enter B-Mode", "args": ["End of song", "Auto", "Mega Tree"]}</code>.</p>
      <p><strong>Element presets.</strong> Sequence-controlled element (e.g. on an AC relay box): <em>Overlay Model Fill</em> black then
        <em>Overlay Model State</em> = Enabled to hold it off, Disabled to bring it back. Relay on a GPIO pin: <em>GPIO</em>. Smart plug in
        Home Assistant: <em>MQTT</em> or <em>URL</em>. Pixel port with switchable power: <em>Set Port Status</em>.</p>
      <p><strong>Condition checks.</strong> <em>FPP output controller unreachable</em> watches FPP's own "Cannot Ping … Channel Data Target"
        warnings (E1.31, DDP, Art-Net outputs with monitoring on); enter the controller's IP or output description. For anything else, such as
        a Raspberry Pi, use a ping, port or web check (a status page that only answers when the Pi's software is running is best).</p>
      <p class="mb-0"><strong>How the switch works.</strong> An end-of-song change writes a helper playlist named <code>_BMode_Handoff</code>
        (element presets, then <em>Start Playlist At Item</em>) and gives it to FPP's <em>Insert Playlist After Current</em>, so FPP changes
        playlists exactly at the song boundary. Leave that playlist alone. Log: <code>logs/plugin-fpp-BMode.log</code>.</p>
    </div>
  </div>
</div>

<script>
(function () {
    var API = '/api/plugin/fpp-BMode/';
    var cfg = null, playlists = [], presets = [], dirty = false, last = null, ticks = 0;
    var RULE_TYPES = {
        wind_gust: 'Forecast wind gusts', wind_speed: 'Forecast sustained wind', rain_chance: 'Forecast chance of rain',
        snowfall: 'Forecast snowfall', nws_alert: 'NWS alert (US)', output_down: 'FPP output controller unreachable',
        ping: 'Device ping', tcp: 'Device port', http: 'Web check', fpp_remote: 'Remote FPP player', wled: 'WLED device',
        warning_text: 'FPP warning text'
    };
    var UNITS = { wind_gust: 'mph', wind_speed: 'mph', rain_chance: '%', snowfall: 'in' };
    var DEFAULTS = { wind_gust: [30, 22], wind_speed: [20, 15], rain_chance: [70, 40], snowfall: [2, 0.5] };

    // ---------- tiny DOM helpers ----------
    function el(tag, attrs, kids) {
        var e = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) {
            if (k === 'text') { e.textContent = attrs[k]; } else if (k === 'class') { e.className = attrs[k]; }
            else if (k === 'on') { Object.keys(attrs.on).forEach(function (ev) { e.addEventListener(ev, attrs.on[ev]); }); }
            else { e.setAttribute(k, attrs[k]); }
        });
        (kids || []).forEach(function (c) { if (c) { e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); } });
        return e;
    }
    function opt(v, label, sel) { var o = el('option', { value: v, text: label || v }); if (sel) { o.selected = true; } return o; }
    function markDirty() { dirty = true; $('#fppBM_dirty').text('Unsaved changes'); }
    function fmtTime(t) { return new Date(t * 1000).toLocaleString([], { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }); }
    function hhmm(t) { return new Date(t * 1000).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }); }
    function field(label, control, help) {
        return el('div', { class: 'col-12 col-md-6 col-xl-4' }, [el('label', { class: 'form-label small mb-0', text: label }), control,
            help ? el('div', { class: 'form-text', text: help }) : null]);
    }
    function input(obj, key, type, extra) {
        var i = el('input', Object.assign({ class: 'form-control form-control-sm', type: type || 'text' }, extra || {}));
        i.value = obj[key] === undefined || obj[key] === null ? '' : obj[key];
        i.addEventListener('input', function () { obj[key] = type === 'number' ? parseFloat(i.value) : i.value; markDirty(); });
        return i;
    }
    function select(obj, key, options) {
        var s = el('select', { class: 'form-select form-select-sm' });
        options.forEach(function (o) { s.appendChild(opt(o[0], o[1], obj[key] === o[0])); });
        s.addEventListener('change', function () { obj[key] = s.value; markDirty(); });
        return s;
    }
    function check(obj, key, label) {
        var id = 'fppBM_c' + Math.random().toString(36).slice(2);
        var i = el('input', { class: 'form-check-input', type: 'checkbox', id: id });
        i.checked = !!obj[key];
        i.addEventListener('change', function () { obj[key] = i.checked; markDirty(); });
        return el('div', { class: 'form-check' }, [i, el('label', { class: 'form-check-label', for: id, text: label })]);
    }
    function chips(list, onChange) {
        var box = el('div', { class: 'd-flex flex-wrap gap-1 mb-1' });
        function render() {
            box.textContent = '';
            list.forEach(function (name, i) {
                box.appendChild(el('span', { class: 'badge rounded-pill bg-body-tertiary text-body border d-inline-flex align-items-center gap-1' }, [
                    el('span', { text: name }),
                    el('button', { type: 'button', class: 'btn-close', 'aria-label': 'Remove ' + name, style: 'font-size:.55rem',
                        on: { click: function () { list.splice(i, 1); render(); onChange(); } } })]));
            });
            if (!list.length) { box.appendChild(el('span', { class: 'small text-body-secondary', text: 'none' })); }
        }
        render();
        var add = el('select', { class: 'form-select form-select-sm' });
        add.appendChild(opt('', presets.length ? '+ add preset\u2026' : 'No Command Presets yet'));
        presets.forEach(function (n) { add.appendChild(opt(n)); });
        add.addEventListener('change', function () { if (add.value) { list.push(add.value); render(); onChange(); } add.value = ''; });
        return el('div', {}, [box, add]);
    }
    function playlistSelect(obj, key) {
        var s = el('select', { class: 'form-select form-select-sm' });
        s.appendChild(opt('', '\u2014 choose \u2014'));
        var names = playlists.slice();
        if (obj[key] && names.indexOf(obj[key]) < 0) { names.unshift(obj[key]); }
        names.forEach(function (n) { s.appendChild(opt(n, n, n === obj[key])); });
        s.addEventListener('change', function () { obj[key] = s.value; markDirty(); });
        return s;
    }
    function elementChecks(list, emptyLabel) {
        var wrap = el('div', { class: 'd-flex flex-wrap gap-3' });
        cfg.elements.forEach(function (e) {
            var id = 'fppBM_e' + Math.random().toString(36).slice(2);
            var i = el('input', { class: 'form-check-input', type: 'checkbox', id: id });
            i.checked = list.indexOf(e.id) >= 0;
            i.addEventListener('change', function () {
                var at = list.indexOf(e.id);
                if (i.checked && at < 0) { list.push(e.id); } else if (!i.checked && at >= 0) { list.splice(at, 1); }
                markDirty();
            });
            wrap.appendChild(el('div', { class: 'form-check' }, [i, el('label', { class: 'form-check-label', for: id, text: e.name })]));
        });
        if (!cfg.elements.length) { wrap.appendChild(el('span', { class: 'small text-body-secondary', text: 'Add elements first.' })); }
        if (emptyLabel) { wrap.appendChild(el('span', { class: 'form-text', text: emptyLabel })); }
        return wrap;
    }

    // ---------- editors ----------
    function renderElements() {
        var box = document.getElementById('fppBM_elements');
        box.textContent = '';
        cfg.elements.forEach(function (e, idx) {
            box.appendChild(el('div', { class: 'border rounded p-2 mb-2' }, [el('div', { class: 'row g-2 align-items-end' }, [
                field('Name', input(e, 'name', 'text', { maxlength: 48 })),
                field('When it goes out, run', chips(e.offPresets, markDirty)),
                field('When it comes back, run', chips(e.onPresets, markDirty)),
                el('div', { class: 'col-12 text-end' }, [el('button', { type: 'button', class: 'btn btn-sm btn-outline-danger',
                    on: { click: function () { cfg.elements.splice(idx, 1); renderAll(); markDirty(); } } }, [el('i', { class: 'fas fa-trash' }), ' Remove'])])
            ])]));
        });
        if (!cfg.elements.length) { box.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'No elements yet.' })); }
    }

    function renderShows() {
        var box = document.getElementById('fppBM_shows');
        box.textContent = '';
        cfg.shows.forEach(function (sh, idx) {
            var bm = el('div', {});
            sh.bModes.forEach(function (b, bi) {
                bm.appendChild(el('div', { class: 'row g-2 align-items-center border-top pt-2 mt-1' }, [
                    el('div', { class: 'col-12 col-md-5' }, [el('label', { class: 'form-label small mb-0', text: 'B-Mode playlist' }), playlistSelect(b, 'playlist')]),
                    el('div', { class: 'col-12 col-md-6' }, [el('div', { class: 'small mb-1', text: 'Leaves out' }), elementChecks(b.omits)]),
                    el('div', { class: 'col-12 col-md-1 text-end' }, [el('button', { type: 'button', class: 'btn btn-sm btn-outline-danger', 'aria-label': 'Remove B-Mode playlist',
                        on: { click: function () { sh.bModes.splice(bi, 1); renderShows(); markDirty(); } } }, [el('i', { class: 'fas fa-times' })])])
                ]));
            });
            box.appendChild(el('div', { class: 'border rounded p-2 mb-2' }, [
                el('div', { class: 'row g-2' }, [el('div', { class: 'col-12 col-md-6' }, [el('label', { class: 'form-label small mb-0', text: 'A-Mode playlist (your normal show)' }), playlistSelect(sh, 'aMode')])]),
                bm,
                el('div', { class: 'd-flex justify-content-between mt-2' }, [
                    el('button', { type: 'button', class: 'btn btn-sm btn-outline-primary', on: { click: function () { sh.bModes.push({ playlist: '', omits: [] }); renderShows(); markDirty(); } } },
                        [el('i', { class: 'fas fa-plus' }), ' Add B-Mode playlist']),
                    el('button', { type: 'button', class: 'btn btn-sm btn-outline-danger', on: { click: function () { cfg.shows.splice(idx, 1); renderShows(); markDirty(); } } },
                        [el('i', { class: 'fas fa-trash' }), ' Remove show'])])
            ]));
        });
        if (!cfg.shows.length) { box.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'No shows yet.' })); }
    }

    function ruleParams(r) {
        var p = r.params, out = [];
        if (DEFAULTS[r.type]) {
            if (p.enter === undefined) { p.enter = DEFAULTS[r.type][0]; p.exit = DEFAULTS[r.type][1]; }
            out.push(field('Triggers at or above (' + UNITS[r.type] + ')', input(p, 'enter', 'number', { step: 'any', min: 0 })));
            out.push(field('Clears below (' + UNITS[r.type] + ')', input(p, 'exit', 'number', { step: 'any', min: 0 }),
                r.type === 'snowfall' ? 'Total during the show window.' : 'Highest hour during the show window.'));
        } else if (r.type === 'nws_alert') {
            if (!p.events) { p.events = ['High Wind Warning', 'Wind Advisory']; }
            var t = el('input', { class: 'form-control form-control-sm', type: 'text' });
            t.value = p.events.join(', ');
            t.addEventListener('input', function () { p.events = t.value.split(',').map(function (x) { return x.trim(); }).filter(Boolean); markDirty(); });
            out.push(field('Alert types (comma-separated)', t, 'e.g. High Wind Warning, Wind Advisory, Winter Storm Warning'));
        } else if (r.type === 'output_down' || r.type === 'warning_text') {
            out.push(field(r.type === 'output_down' ? 'Controller IP or output description' : 'Warning contains', input(p, 'text', 'text', { maxlength: 128 })));
        } else if (r.type === 'http') {
            out.push(field('URL', input(p, 'url', 'url', { placeholder: 'http://192.168.1.20:8000/health' })));
            if (p.expectStatus === undefined) { p.expectStatus = 200; }
            out.push(field('Expected status', input(p, 'expectStatus', 'number', { min: 100, max: 599 })));
            out.push(field('Expected text (optional)', input(p, 'expectText', 'text', { maxlength: 128 })));
        } else {
            out.push(field(r.type === 'fpp_remote' ? 'FPP player address' : r.type === 'wled' ? 'WLED address' : 'Host or IP', input(p, 'host', 'text', { maxlength: 253 })));
            if (r.type === 'tcp') { if (p.port === undefined) { p.port = 80; } out.push(field('Port', input(p, 'port', 'number', { min: 1, max: 65535 }))); }
        }
        return out;
    }

    function ruleStatus(r) {
        var s = (last && last.state && last.state.rules && last.state.rules[r.id]) || null;
        if (!s) { return 'Not checked yet'; }
        var v = s.error ? 'Error: ' + s.error : (s.value === null || s.value === undefined ? '\u2014' : String(s.value));
        return (s.tripped ? 'TRIGGERED' + (s.ack ? ' (handled)' : '') + ' \u00b7 ' : 'OK \u00b7 ') + v + (s.lastCheck ? ' \u00b7 ' + hhmm(s.lastCheck) : '');
    }

    function renderRules() {
        var box = document.getElementById('fppBM_rules');
        box.textContent = '';
        cfg.rules.forEach(function (r, idx) {
            var typeSel = select(r, 'type', Object.keys(RULE_TYPES).map(function (k) { return [k, RULE_TYPES[k]]; }));
            typeSel.addEventListener('change', function () { r.params = {}; renderRules(); });
            var actionSel = select(r, 'action', [['ask', 'Ask me'], ['auto', 'Switch automatically, then notify'], ['notify', 'Notify only']]);
            actionSel.addEventListener('change', renderRules);
            var test = el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary' }, [el('i', { class: 'fas fa-vial' }), ' Test now']);
            var result = el('span', { class: 'small ms-2' });
            test.addEventListener('click', function () {
                if (dirty) { $.jGrowl('Save first so the test uses these settings.', { themeState: 'danger' }); return; }
                result.textContent = 'Checking\u2026';
                $.ajax({ url: API + 'check/' + encodeURIComponent(r.id), method: 'POST', dataType: 'json', timeout: 45000 })
                    .done(function (x) {
                        result.textContent = x.error && x.triggered === undefined ? x.error
                            : (x.triggered ? 'Would trigger' : (x.triggered === false ? 'Would not trigger' : 'Unknown')) +
                              (x.value !== null && x.value !== undefined ? ' (' + x.value + ')' : '') + (x.error ? ' \u2014 ' + x.error : '');
                    }).fail(function (x) { result.textContent = 'Test failed (HTTP ' + x.status + ')'; });
            });
            var rows = [
                field('Name', input(r, 'name', 'text', { maxlength: 64 })),
                field('Condition', typeSel)
            ].concat(ruleParams(r)).concat([
                el('div', { class: 'col-12' }, [el('div', { class: 'small mb-1', text: 'Takes out' }), elementChecks(r.elements, 'None ticked = all elements')]),
                field('When it happens', actionSel)
            ]);
            if (r.action === 'ask') {
                rows.push(field('Wait for an answer (min)', input(r, 'askTimeoutMin', 'number', { min: 1, max: 240 })));
                rows.push(el('div', { class: 'col-12 col-md-6 col-xl-4 d-flex align-items-end' }, [check(r, 'askAutoSwitch', 'If there is no answer, switch anyway')]));
            }
            rows.push(field('Must stay clear for (min)', input(r, 'clearMinutes', 'number', { min: 0, max: 240 })));
            if (r.action !== 'notify') {
                rows.push(field('When it clears', select(r, 'onClear', [['auto', 'Return automatically'], ['ask', 'Ask me before returning'], ['stay', 'Stay in B-Mode until I return it']])));
            }
            box.appendChild(el('div', { class: 'border rounded p-2 mb-2' }, [
                el('div', { class: 'd-flex flex-wrap justify-content-between align-items-center gap-2 mb-1' }, [
                    check(r, 'enabled', 'Enabled'),
                    el('span', { class: 'small text-body-secondary text-break', 'data-rulestatus': r.id || '', text: r.id ? ruleStatus(r) : 'New' })]),
                el('div', { class: 'row g-2' }, rows),
                el('div', { class: 'd-flex flex-wrap justify-content-between align-items-center mt-2 gap-2' }, [
                    el('div', {}, [test, result]),
                    el('button', { type: 'button', class: 'btn btn-sm btn-outline-danger', on: { click: function () { cfg.rules.splice(idx, 1); renderRules(); markDirty(); } } },
                        [el('i', { class: 'fas fa-trash' }), ' Remove'])])
            ]));
        });
        if (!cfg.rules.length) { box.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'No conditions yet. Without any, B-Mode is manual only (buttons, commands, Home Assistant).' })); }
    }

    function renderSettings(r) {
        $('#fppBM [data-key]').each(function () {
            var k = this.getAttribute('data-key');
            if (this.type === 'checkbox') { this.checked = !!cfg[k]; } else { this.value = cfg[k]; }
        });
        document.getElementById('fppBM_fadeLights').disabled = !r.brightnessPlugin;
        $('#fppBM_brightnessNote').text(r.brightnessPlugin ? 'Uses the fpp-brightness plugin.'
            : 'Needs the fpp-brightness plugin; without it an immediate change cuts straight over.');
        $('#fppBM_weatherNote').text(r.location ? 'Uses this player\u2019s location from FPP\u2019s settings. Your approximate location is sent to the weather services.'
            : 'Set this player\u2019s latitude and longitude in FPP\u2019s settings first.');
        $('#fppBM_mqttNote').text(r.mqttConfigured ? 'Also creates B-Mode sensors in Home Assistant.' : 'FPP\u2019s MQTT connection is not set up yet.');
        $('#fppBM_emailTo').attr('placeholder', r.emailDefaultTo ? 'FPP default: ' + r.emailDefaultTo : 'name@example.com');
        $('#fppBM_emailNote').text(r.emailConfigured ? 'Blank = FPP\u2019s default To address.' : 'Set up FPP\u2019s Email settings first.');
    }

    function renderAll() { renderElements(); renderShows(); renderRules(); }

    function collect() {
        $('#fppBM [data-key]').each(function () {
            var k = this.getAttribute('data-key');
            cfg[k] = this.type === 'checkbox' ? this.checked : (this.type === 'number' ? parseFloat(this.value) : this.value);
        });
        return cfg;
    }

    // ---------- status ----------
    function sendCommand(command, args, label) {
        return $.ajax({ url: '/api/command', method: 'POST', contentType: 'application/json', data: JSON.stringify({ command: command, args: args }) })
            .done(function () { $.jGrowl(label || 'Sent', { themeState: 'success' }); })
            .fail(function (x) { $.jGrowl('Command failed (HTTP ' + x.status + '). After installing, fppd may need a restart.', { themeState: 'danger' }); })
            .always(function () { setTimeout(function () { refresh(false, true); }, 1500); });
    }

    function renderStatus(r) {
        var s = r.state || {}, names = {};
        (r.config.elements || []).forEach(function (e) { names[e.id] = e.name; });
        var out = {};
        Object.keys(s.sources || {}).forEach(function (k) {
            (s.sources[k].elements || []).forEach(function (e) { (out[e] = out[e] || []).push(s.sources[k].label || k); });
        });
        var badge = document.getElementById('fppBM_badge');
        if (s.pending) { badge.className = 'badge text-bg-warning fs-6'; badge.textContent = 'Change pending'; }
        else if (Object.keys(out).length) { badge.className = 'badge text-bg-primary fs-6'; badge.textContent = 'B-Mode'; }
        else { badge.className = 'badge text-bg-success fs-6'; badge.textContent = 'A-Mode'; }
        if (r.config.dryRun) { badge.textContent += ' \u00b7 dry run'; }

        var en = document.getElementById('fppBM_elementsNow');
        en.textContent = '';
        (r.config.elements || []).forEach(function (e) {
            var isOut = !!out[e.id];
            en.appendChild(el('div', { class: 'd-flex flex-wrap align-items-center gap-2 mb-1' }, [
                el('span', { class: 'badge ' + (isOut ? 'text-bg-danger' : 'text-bg-success'), text: isOut ? 'OUT' : 'IN' }),
                el('span', { text: e.name + (isOut ? ' \u2014 ' + out[e.id].join(', ') : '') }),
                el('button', { type: 'button', class: 'btn btn-sm btn-link p-0', text: isOut ? 'Bring back' : 'Take out',
                    on: { click: function () { sendCommand(isOut ? 'B-Mode - Return to A-Mode' : 'B-Mode - Enter B-Mode', ['Default', 'Manual', e.name], (isOut ? 'Bringing back ' : 'Taking out ') + e.name); } } })]));
        });
        if (!(r.config.elements || []).length) { en.textContent = 'No elements set up yet.'; }

        var qbox = document.getElementById('fppBM_questions');
        qbox.textContent = '';
        var want = new URLSearchParams(location.search).get('q');
        Object.keys(s.questions || {}).forEach(function (qid) {
            var q = s.questions[qid];
            qbox.appendChild(el('div', { class: 'alert alert-warning d-flex flex-wrap align-items-center gap-2' + (qid === want ? ' border border-3' : '') }, [
                el('span', { class: 'me-auto', text: q.text + ' (asked ' + hhmm(q.asked) + ', waits until ' + hhmm(q.timeout) + ')' }),
                el('button', { type: 'button', class: 'btn btn-sm btn-primary', text: q.kind === 'enter' ? 'Enter B-Mode' : 'Return to A-Mode',
                    on: { click: function () { sendCommand('B-Mode - Answer', [qid, 'Yes'], 'Answered'); } } }),
                el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', text: q.kind === 'enter' ? 'Ignore' : 'Stay',
                    on: { click: function () { sendCommand('B-Mode - Answer', [qid, 'No'], 'Answered'); } } })]));
        });

        var mon = !r.config.rules.length ? 'Off (no conditions set up)' : (!r.monitor ? 'Not running (starts with fppd; saving settings starts it)'
            : (s.window ? 'Checking now \u2014 show window until ' + hhmm(s.window[1]) : 'Waiting for the next show window'));
        $('#fppBM_monitor').text(mon);
        $('#fppBM_message').text(s.message ? s.message + (s.messageTime ? ' (' + hhmm(s.messageTime) + ')' : '') : '\u2014');

        var hb = document.getElementById('fppBM_history');
        hb.textContent = '';
        (r.history || []).forEach(function (h) {
            hb.appendChild(el('tr', {}, [el('td', { class: 'small text-nowrap', text: fmtTime(h.t) }), el('td', { class: 'small text-break', text: h.text })]));
        });
        if (!(r.history || []).length) { hb.appendChild(el('tr', {}, [el('td', { colspan: 2, class: 'small text-body-secondary', text: 'Nothing yet.' })])); }
    }

    function renderPreview(v) {
        $('#fppBM_playing').text(v.playing ? v.playing + (v.index ? ' (item ' + v.index + ')' : '') : 'Nothing');
        if (v.error) { $('#fppBM_preview').text('Could not work it out: ' + v.error); return; }
        if (!v.to) { $('#fppBM_preview').text(v.playing ? (v.mode !== 'A-Mode' ? 'Already in the right playlist.' : 'This playlist is not part of a show.') : 'Nothing is playing.'); return; }
        var how = { 'after-current': 'matched the current song', 'next-song': 'matched an upcoming song', position: 'by position',
                    top: 'no match, from the top', random: 'shuffled playlist' }[v.how] || v.how;
        $('#fppBM_preview').text('Play ' + v.to + ' from \u201c' + (v.target || '?') + '\u201d' + (v.row ? ' (item ' + v.row + ', ' + how + ')' : '') +
            (v.masked && v.masked.length ? '; masked by presets: ' + v.masked.join(', ') : ''));
    }

    function refresh(full, preview) {
        $.ajax({ url: API + 'status', dataType: 'json' }).done(function (r) {
            last = r;
            if (full || !cfg) { cfg = r.config; renderAll(); renderSettings(r); }
            else { (cfg.rules || []).forEach(function (rr) { var sp = rr.id && document.querySelector('[data-rulestatus="' + rr.id + '"]'); if (sp) { sp.textContent = ruleStatus(rr); } }); }
            renderStatus(r);
        });
        if (full || preview || ticks++ % 3 === 0) {
            $.ajax({ url: API + 'preview', dataType: 'json' }).done(renderPreview);
        }
    }

    function loadLists() {
        return $.when(
            $.ajax({ url: '/api/playlists', dataType: 'json' }).then(function (l) {
                playlists = (l || []).filter(function (n) { return n !== '_BMode_Handoff'; });
            }, function () { playlists = []; }),
            $.ajax({ url: '/api/commandPresets?names=true', dataType: 'json' }).then(function (l) {
                presets = Array.isArray(l) ? l : [];
            }, function () { presets = []; }));
    }

    // ---------- wiring ----------
    $('#fppBM [data-cmd]').on('click', function () {
        var b = this, t = b.getAttribute('data-timing');
        sendCommand(b.getAttribute('data-cmd'), t ? [t, 'Manual', 'All'] : [], b.textContent.trim());
    });
    $('#fppBM_addElement').on('click', function () { cfg.elements.push({ id: 'e' + Date.now().toString(36), name: 'New element', offPresets: [], onPresets: [] }); renderAll(); markDirty(); });
    $('#fppBM_addShow').on('click', function () { cfg.shows.push({ aMode: '', bModes: [{ playlist: '', omits: [] }] }); renderShows(); markDirty(); });
    $('#fppBM_addRule').on('click', function () {
        cfg.rules.push({ name: 'High wind', enabled: true, type: 'wind_gust', params: {}, elements: [], action: 'ask',
                         askTimeoutMin: 15, askAutoSwitch: false, clearMinutes: 10, onClear: 'auto' });
        renderRules(); markDirty();
    });
    $('#fppBM').on('change input', '[data-key]', markDirty);
    $('#fppBM_testNotify').on('click', function () {
        if (dirty) { $.jGrowl('Save first so the test uses these settings.', { themeState: 'danger' }); return; }
        var b = $(this).prop('disabled', true);
        $.ajax({ url: API + 'testnotify', method: 'POST', dataType: 'json', timeout: 70000 }).done(function (x) {
            var parts = [];
            if (x.mqtt !== null && x.mqtt !== undefined) { parts.push('Home Assistant: ' + (x.mqtt ? 'sent' : 'failed')); }
            if (x.email !== null && x.email !== undefined) { parts.push('Email: ' + (x.email ? 'sent' : 'failed')); }
            (x.detail || []).forEach(function (d) { parts.push(d); });
            $.jGrowl(parts.join(' \u00b7 ') || x.error || 'No channels are turned on.', { themeState: (x.mqtt === false || x.email === false || x.error) ? 'danger' : 'success' });
        }).fail(function (x) { $.jGrowl('Test failed (HTTP ' + x.status + ')', { themeState: 'danger' }); })
          .always(function () { b.prop('disabled', false); });
    });
    $('#fppBM_save').on('click', function () {
        var c = collect();
        var bad = c.shows.some(function (sh) { return !sh.aMode || sh.bModes.some(function (b) { return !b.playlist || b.playlist === sh.aMode; }); });
        if (bad) { $.jGrowl('Every show needs an A-Mode playlist, and each B-Mode playlist must be a different playlist.', { themeState: 'danger' }); return; }
        $.ajax({ url: API + 'config', method: 'POST', contentType: 'application/json', data: JSON.stringify(c), dataType: 'json' })
            .done(function (r) {
                if (r.ok) { cfg = r.config; dirty = false; $('#fppBM_dirty').text(''); renderAll(); }
                $.jGrowl(r.message, { themeState: r.ok ? 'success' : 'danger' });
                refresh(false, true);
            }).fail(function (x) { $.jGrowl('Save failed (HTTP ' + x.status + ')', { themeState: 'danger' }); });
    });

    $('#fppBM_clearHistory').on('click', function () {
        if (!window.confirm('Delete the B-Mode history on this player?')) { return; }
        $.ajax({ url: API + 'clearhistory', method: 'POST', dataType: 'json' })
            .done(function (r) { $.jGrowl(r.message, { themeState: r.ok ? 'success' : 'danger' }); refresh(false); });
    });

    loadLists().always(function () { refresh(true); });
    setInterval(function () { if (!document.hidden) { refresh(false); } }, 5000);
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>

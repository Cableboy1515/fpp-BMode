<?php
// fpp-BMode page (Content Setup menu). Bootstrap classes and CSS
// variables only, so it follows FPP's light/dark theme and phone widths.
?>
<div id="fppBM" class="container-fluid px-0">
  <div class="row g-3">

    <!-- Status and controls -->
    <div class="col-12">
      <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h2 class="h5 mb-0">B-Mode</h2>
          <span id="fppBM_mode" class="badge text-bg-secondary fs-6">&hellip;</span>
        </div>
        <div class="card-body">
          <dl class="row mb-2">
            <dt class="col-sm-3">Playing</dt><dd class="col-sm-9 text-break" id="fppBM_playing">&hellip;</dd>
            <dt class="col-sm-3">If you change mode now</dt><dd class="col-sm-9 text-break" id="fppBM_preview">&hellip;</dd>
            <dt class="col-sm-3">Last event</dt><dd class="col-sm-9 text-break" id="fppBM_message">&hellip;</dd>
            <dt class="col-sm-3 d-none" id="fppBM_extraLabel">Notes</dt><dd class="col-sm-9 d-none text-break" id="fppBM_extra"></dd>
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
    </div>

    <!-- Pairs -->
    <div class="col-12">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h2 class="h5 mb-0">Playlist pairs</h2>
          <button type="button" class="btn btn-sm btn-outline-primary" id="fppBM_addPair"><i class="fas fa-plus"></i> Add pair</button>
        </div>
        <div class="card-body">
          <p class="text-body-secondary small">Each pair is an A-Mode playlist (your normal show) and its B-Mode playlist (for example a version with flood lights instead of the projector).
            Presets are FPP <a href="commandPresets.php">Command Presets</a>; they run, in order, when the mode changes.</p>
          <div id="fppBM_pairs"></div>
          <p class="text-body-secondary small mb-0 d-none" id="fppBM_noPairs">No pairs yet. Add one to get started.</p>
        </div>
      </div>
    </div>

    <!-- Behaviour -->
    <div class="col-12 col-xl-6">
      <div class="card h-100">
        <div class="card-header"><h2 class="h5 mb-0">Behaviour</h2></div>
        <div class="card-body">
          <div class="row g-2 mb-2">
            <label class="col-sm-5 col-form-label" for="fppBM_matchMode">Match songs</label>
            <div class="col-sm-7"><select class="form-select" id="fppBM_matchMode" data-key="matchMode">
              <option value="song">By song (audio file)</option>
              <option value="position">By position</option>
              <option value="song_position">By song, then position</option>
            </select></div>
          </div>
          <div class="row g-2 mb-2">
            <label class="col-sm-5 col-form-label" for="fppBM_noMatch">When nothing matches</label>
            <div class="col-sm-7"><select class="form-select" id="fppBM_noMatch" data-key="noMatch">
              <option value="top">Start the other playlist from the top</option>
              <option value="skip">Wait and try again after the next song</option>
            </select></div>
          </div>
          <div class="row g-2 mb-2">
            <label class="col-sm-5 col-form-label" for="fppBM_defaultTiming">Default timing</label>
            <div class="col-sm-7"><select class="form-select" id="fppBM_defaultTiming" data-key="defaultTiming">
              <option value="song">At the end of the current song</option>
              <option value="now">Immediately</option>
            </select></div>
          </div>
          <div class="row g-2 mb-2">
            <label class="col-sm-5 col-form-label" for="fppBM_returnMode">Switching back</label>
            <div class="col-sm-7"><select class="form-select" id="fppBM_returnMode" data-key="returnMode">
              <option value="either">Manual or automatic</option>
              <option value="manual">Manual only</option>
              <option value="auto">Automatic only</option>
            </select></div>
          </div>
          <div class="row g-2 mb-3">
            <label class="col-sm-5 col-form-label" for="fppBM_holdMinutes">Minimum time before an automatic return</label>
            <div class="col-sm-7"><div class="input-group">
              <input type="number" class="form-control" id="fppBM_holdMinutes" data-key="holdMinutes" min="0" max="240">
              <span class="input-group-text">min</span></div></div>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="fppBM_stayAlternate" data-key="stayAlternate">
            <label class="form-check-label" for="fppBM_stayAlternate">Stay in B-Mode for the next show (if an A-Mode playlist starts while in B-Mode, play its B-Mode playlist instead)</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="fppBM_enforceScheduleEnd" data-key="enforceScheduleEnd">
            <label class="form-check-label" for="fppBM_enforceScheduleEnd">Stop at the schedule's end time (recommended: a playlist started by a mode change is no longer under the scheduler)</label>
          </div>
        </div>
      </div>
    </div>

    <!-- Fades -->
    <div class="col-12 col-xl-6">
      <div class="card h-100">
        <div class="card-header"><h2 class="h5 mb-0">Fades for immediate mode changes</h2></div>
        <div class="card-body">
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="fppBM_fadeAudio" data-key="fadeAudio">
            <label class="form-check-label" for="fppBM_fadeAudio">Fade out the show audio</label>
          </div>
          <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" id="fppBM_fadeLights" data-key="fadeLights">
            <label class="form-check-label" for="fppBM_fadeLights">Fade the lights to black</label>
          </div>
          <div class="form-text mb-3" id="fppBM_brightnessNote"></div>
          <div class="row g-2 mb-3">
            <label class="col-sm-5 col-form-label" for="fppBM_fadeOutSeconds">Fade-out time</label>
            <div class="col-sm-7"><div class="input-group">
              <input type="number" class="form-control" id="fppBM_fadeOutSeconds" data-key="fadeOutSeconds" min="1" max="10">
              <span class="input-group-text">s</span></div></div>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="fppBM_fadeIn" data-key="fadeIn">
            <label class="form-check-label" for="fppBM_fadeIn">Fade the next song in</label>
          </div>
          <div class="row g-2">
            <label class="col-sm-5 col-form-label" for="fppBM_fadeInSeconds">Fade-in time</label>
            <div class="col-sm-7"><div class="input-group">
              <input type="number" class="form-control" id="fppBM_fadeInSeconds" data-key="fadeInSeconds" min="1" max="10">
              <span class="input-group-text">s</span></div></div>
          </div>
          <p class="small text-body-secondary mt-3 mb-0">End-of-song changes need no fade: the song finishes on its own and the other playlist takes over at the boundary.</p>
        </div>
      </div>
    </div>

    <div class="col-12">
      <button type="button" class="btn btn-success" id="fppBM_save"><i class="fas fa-save"></i> Save settings</button>
      <span class="ms-2 small text-body-secondary" id="fppBM_dirty"></span>
    </div>

    <!-- Help -->
    <div class="col-12">
      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Help</h2></div>
        <div class="card-body">
          <h3 class="h6">Triggering B-Mode</h3>
          <p>The plugin adds four FPP Commands: <em>B-Mode - Enter B-Mode</em>, <em>Return to A-Mode</em>,
            <em>Toggle</em> and <em>Cancel</em>. Use them anywhere FPP runs commands:</p>
          <ul>
            <li><strong>A button</strong>: Input/Output Setup &rarr; GPIO Inputs, run <em>B-Mode - Toggle</em>.</li>
            <li><strong>The scheduler or a playlist</strong>: add a Command entry.</li>
            <li><strong>Home Assistant</strong> (FPP's MQTT must be set up): publish to <code>falcon/player/&lt;hostname&gt;/set/command</code>.
              Set <em>origin</em> to <code>Auto</code> so the minimum hold time applies.</li>
          </ul>
<pre class="border rounded p-2 bg-body-tertiary text-body small"><code># Home Assistant automation actions
action: mqtt.publish
data:
  topic: falcon/player/fpp/set/command
  payload: >-
    {"command": "B-Mode - Enter B-Mode", "args": ["End of song", "Auto"]}
# ...and when conditions clear:
#   {"command": "B-Mode - Return to A-Mode", "args": ["End of song", "Auto"]}</code></pre>

          <h3 class="h6 mt-3">Turning elements off in B-Mode</h3>
          <p class="mb-2">Make a Command Preset for each change and add it to the pair's <em>Entering B-Mode</em> list, with its opposite under <em>Returning to A-Mode</em>:</p>
          <div class="table-responsive">
            <table class="table table-sm">
              <thead><tr><th scope="col">The element is powered by</th><th scope="col">Entering B-Mode preset</th><th scope="col">Returning to A-Mode preset</th></tr></thead>
              <tbody>
                <tr><td>A channel the sequences control (e.g. an AC relay box)</td>
                  <td><em>Overlay Model Fill</em> (black), then <em>Overlay Model State</em> = Enabled. This holds it off even while a background sequence turns it on.</td>
                  <td><em>Overlay Model State</em> = Disabled</td></tr>
                <tr><td>A relay on an FPP GPIO pin</td><td><em>GPIO</em> &rarr; off</td><td><em>GPIO</em> &rarr; on</td></tr>
                <tr><td>A smart plug in Home Assistant</td><td><em>MQTT</em> publish (or <em>URL</em> to a webhook) for an automation to act on</td><td>The opposite message</td></tr>
                <tr><td>A pixel port with switchable power</td><td><em>Set Port Status</em> &rarr; off</td><td><em>Set Port Status</em> &rarr; on</td></tr>
              </tbody>
            </table>
          </div>
          <p class="small text-body-secondary mb-0">
            How it works: an end-of-song switch writes a helper playlist named <code>_BMode_Handoff</code> (your presets, then
            <em>Start Playlist At Item</em>) and gives it to FPP's <em>Insert Playlist After Current</em>, so FPP itself changes playlists
            exactly at the song boundary. Leave that playlist alone; it is rewritten every time. After fppd restarts in B-Mode the
            <em>Entering B-Mode</em> presets run again, because FPP resets overlay states on restart. Log: <code>logs/plugin-fpp-BMode.log</code>.
          </p>
        </div>
      </div>
    </div>
  </div>
</div>

<template id="fppBM_pairTpl">
  <div class="border rounded p-2 mb-2 fppBM-pair">
    <div class="row g-2">
      <div class="col-12 col-md-6"><label class="form-label small mb-0">A-Mode playlist (normal show)</label><select class="form-select" data-f="normal"></select></div>
      <div class="col-12 col-md-6"><label class="form-label small mb-0">B-Mode playlist</label><select class="form-select" data-f="alternate"></select></div>
      <div class="col-12 col-md-6"><label class="form-label small mb-0">Entering B-Mode, run presets</label>
        <div class="d-flex flex-wrap gap-1 mb-1" data-chips="switchPresets"></div>
        <select class="form-select form-select-sm" data-add="switchPresets"></select></div>
      <div class="col-12 col-md-6"><label class="form-label small mb-0">Returning to A-Mode, run presets</label>
        <div class="d-flex flex-wrap gap-1 mb-1" data-chips="returnPresets"></div>
        <select class="form-select form-select-sm" data-add="returnPresets"></select></div>
      <div class="col-12 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-remove><i class="fas fa-trash"></i> Remove pair</button></div>
    </div>
  </div>
</template>

<script>
(function () {
    var API = '/api/plugin/fpp-BMode/';
    var cfg = null, playlists = [], presets = [], dirty = false;

    function el(tag, text, cls) {
        var e = document.createElement(tag);
        if (text !== undefined && text !== null) { e.textContent = text; }
        if (cls) { e.className = cls; }
        return e;
    }
    function opt(value, label) { var o = el('option', label || value); o.value = value; return o; }
    function markDirty() { dirty = true; $('#fppBM_dirty').text('Unsaved changes'); }
    function hhmm(ts) { return new Date(ts * 1000).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }); }

    // ---- pairs editor --------------------------------------------------
    function fillPlaylistSelect(sel, value) {
        sel.textContent = '';
        sel.appendChild(opt('', '— choose —'));
        var names = playlists.slice();
        if (value && names.indexOf(value) < 0) { names.unshift(value); }
        names.forEach(function (n) { sel.appendChild(opt(n)); });
        sel.value = value || '';
    }

    function renderChips(box, list) {
        box.textContent = '';
        list.forEach(function (name, i) {
            var b = el('span', null, 'badge rounded-pill bg-body-tertiary text-body border d-inline-flex align-items-center gap-1');
            b.appendChild(el('span', name));
            var x = el('button', null, 'btn-close btn-close-sm');
            x.type = 'button';
            x.setAttribute('aria-label', 'Remove ' + name);
            x.style.fontSize = '.6rem';
            x.addEventListener('click', function () { list.splice(i, 1); renderChips(box, list); markDirty(); });
            b.appendChild(x);
            box.appendChild(b);
        });
        if (!list.length) { box.appendChild(el('span', 'none', 'small text-body-secondary')); }
    }

    function renderPairs() {
        var box = document.getElementById('fppBM_pairs');
        box.textContent = '';
        cfg.pairs.forEach(function (p, idx) {
            var node = document.getElementById('fppBM_pairTpl').content.firstElementChild.cloneNode(true);
            ['normal', 'alternate'].forEach(function (f) {
                var sel = node.querySelector('[data-f="' + f + '"]');
                fillPlaylistSelect(sel, p[f]);
                sel.addEventListener('change', function () { p[f] = sel.value; markDirty(); });
            });
            ['switchPresets', 'returnPresets'].forEach(function (f) {
                var chips = node.querySelector('[data-chips="' + f + '"]');
                var add = node.querySelector('[data-add="' + f + '"]');
                renderChips(chips, p[f]);
                add.appendChild(opt('', presets.length ? '+ add preset…' : 'No Command Presets defined yet'));
                presets.forEach(function (n) { add.appendChild(opt(n)); });
                add.addEventListener('change', function () {
                    if (add.value) { p[f].push(add.value); renderChips(chips, p[f]); markDirty(); }
                    add.value = '';
                });
            });
            node.querySelector('[data-remove]').addEventListener('click', function () {
                cfg.pairs.splice(idx, 1); renderPairs(); markDirty();
            });
            box.appendChild(node);
        });
        $('#fppBM_noPairs').toggleClass('d-none', cfg.pairs.length > 0);
    }

    // ---- settings ------------------------------------------------------
    function renderSettings(brightnessPlugin) {
        $('#fppBM [data-key]').each(function () {
            var k = this.getAttribute('data-key');
            if (this.type === 'checkbox') { this.checked = !!cfg[k]; } else { this.value = cfg[k]; }
        });
        var lights = document.getElementById('fppBM_fadeLights');
        lights.disabled = !brightnessPlugin;
        $('#fppBM_brightnessNote').text(brightnessPlugin
            ? 'Uses the fpp-brightness plugin; MultiSync remotes with that plugin fade too.'
            : 'Needs the fpp-brightness plugin (Plugin Manager). Without it an immediate change cuts straight over.');
    }

    function collect() {
        $('#fppBM [data-key]').each(function () {
            var k = this.getAttribute('data-key');
            cfg[k] = this.type === 'checkbox' ? this.checked : (this.type === 'number' ? parseInt(this.value, 10) : this.value);
        });
        return cfg;
    }

    // ---- status --------------------------------------------------------
    function renderStatus(r) {
        var s = r.state || {}, p = s.pending;
        var badge = document.getElementById('fppBM_mode');
        if (p) {
            badge.className = 'badge text-bg-warning fs-6';
            badge.textContent = p.waiting ? 'Waiting for a match' : (p.kind === 'switch' ? 'B-Mode pending' : 'A-Mode pending');
        } else if (s.mode === 'alternate') {
            badge.className = 'badge text-bg-primary fs-6';
            badge.textContent = 'B-Mode';
        } else {
            badge.className = 'badge text-bg-success fs-6';
            badge.textContent = 'A-Mode';
        }
        $('#fppBM_message').text(s.message ? s.message + (s.messageTime ? ' (' + hhmm(s.messageTime) + ')' : '') : '—');
        var notes = [];
        if (s.returnRequested && s.holdUntil) { notes.push('Automatic return queued for ' + hhmm(s.holdUntil) + ' (minimum hold).'); }
        if (s.schedEnd && s.schedEnd.time) { notes.push('Will stop the show at ' + hhmm(s.schedEnd.time) + ' (the schedule’s end).'); }
        $('#fppBM_extra, #fppBM_extraLabel').toggleClass('d-none', notes.length === 0);
        $('#fppBM_extra').text(notes.join(' '));
    }

    function renderPreview(v) {
        $('#fppBM_playing').text(v.playing ? v.playing + (v.index ? ' (item ' + v.index + ')' : '') : 'Nothing');
        if (v.error) { $('#fppBM_preview').text('Could not work it out: ' + v.error); return; }
        if (!v.action) {
            $('#fppBM_preview').text(v.playing ? 'This playlist is not part of a pair.' : 'Nothing is playing.');
            return;
        }
        var how = { 'after-current': 'matched the current song', 'next-song': 'matched an upcoming song',
                    position: 'by position', top: 'no match, from the top', random: 'shuffled playlist' }[v.how] || v.how;
        $('#fppBM_preview').text((v.action === 'switch' ? 'Enter B-Mode: ' : 'Back to A-Mode: ') + v.to + ' at “' + (v.target || '?') +
            '”' + (v.row ? ' (item ' + v.row + ', ' + how + ')' : ' (' + how + ')'));
    }

    var ticks = 0;
    function refresh(full, preview) {
        $.ajax({ url: API + 'status', dataType: 'json' }).done(function (r) {
            if (full || !cfg) {
                cfg = r.config;
                renderPairs();
                renderSettings(r.brightnessPlugin);
            }
            renderStatus(r);
        });
        // The preview runs a small Python process: keep it infrequent.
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
            }, function () { presets = []; })
        );
    }

    // ---- actions -------------------------------------------------------
    $('#fppBM [data-cmd]').on('click', function () {
        var b = this, args = [];
        if (b.getAttribute('data-timing')) { args = [b.getAttribute('data-timing'), 'Manual']; }
        $(b).prop('disabled', true);
        $.ajax({ url: '/api/command', method: 'POST', contentType: 'application/json',
                 data: JSON.stringify({ command: b.getAttribute('data-cmd'), args: args }) })
            .done(function () { $.jGrowl('Sent: ' + b.textContent.trim(), { themeState: 'success' }); })
            .fail(function (x) { $.jGrowl('Command failed (HTTP ' + x.status + '). Is the plugin loaded? A restart of fppd may be needed after install.', { themeState: 'danger' }); })
            .always(function () { $(b).prop('disabled', false); setTimeout(function () { refresh(false, true); }, 1500); });
    });

    $('#fppBM_addPair').on('click', function () {
        cfg.pairs.push({ normal: '', alternate: '', switchPresets: [], returnPresets: [] });
        renderPairs(); markDirty();
    });
    $('#fppBM').on('change input', '[data-key]', markDirty);

    $('#fppBM_save').on('click', function () {
        var c = collect();
        var bad = c.pairs.filter(function (p) { return !p.normal || !p.alternate || p.normal === p.alternate; });
        if (bad.length) { $.jGrowl('Each pair needs two different playlists.', { themeState: 'danger' }); return; }
        $.ajax({ url: API + 'config', method: 'POST', contentType: 'application/json', data: JSON.stringify(c), dataType: 'json' })
            .done(function (r) {
                if (r.ok) { cfg = r.config; dirty = false; $('#fppBM_dirty').text(''); renderPairs(); }
                $.jGrowl(r.message, { themeState: r.ok ? 'success' : 'danger' });
            })
            .fail(function (x) { $.jGrowl('Save failed (HTTP ' + x.status + ')', { themeState: 'danger' }); });
    });

    loadLists().always(function () { refresh(true); });
    setInterval(function () { if (!document.hidden) { refresh(false); } }, 5000);
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>

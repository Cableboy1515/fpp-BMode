<?php
// fpp-BMode page (Content Setup menu). Bootstrap classes only, so it follows
// FPP's light/dark theme and works at phone width. All rendering of saved
// names goes through textContent (never innerHTML).
?>
<style>
  #fppBM details > summary { list-style: none; cursor: pointer; }
  #fppBM details > summary::-webkit-details-marker { display: none; }
  #fppBM .fppBM-chev { transition: transform .15s ease; width: 1em; text-align: center; }
  #fppBM details[open] > summary .fppBM-chev { transform: rotate(90deg); }
  /* More options on an element card: full-width rows you can't miss. */
  #fppBM .fppBM-opt > summary { list-style: none; cursor: pointer; padding: .6rem .75rem; min-height: 44px; }
  #fppBM .fppBM-opt > summary::-webkit-details-marker { display: none; }
  #fppBM .fppBM-opt > summary:hover { background: var(--bs-tertiary-bg); }
  #fppBM .fppBM-opt[open] > summary { border-bottom: 1px solid var(--bs-border-color); }
  #fppBM .fppBM-opt .fppBM-optIcon { width: 1.75rem; height: 1.75rem; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
    background: var(--bs-secondary-bg); color: var(--bs-emphasis-color); flex: 0 0 auto; }
  #fppBM .fppBM-opt.fppBM-on .fppBM-optIcon { background: var(--bs-primary); color: #fff; }
  #fppBM details.fppBM-item > summary { padding: .5rem; }
  #fppBM details.fppBM-item[open] > summary { border-bottom: var(--bs-border-width) solid var(--bs-border-color); }
  /* FPP styles every checkbox (1.75em green box). Put Bootstrap's check / switch
     geometry back on this page so boxes line up with their labels and switches
     show on and off. */
  #fppBM .form-check { padding-left: 1.85em; min-height: 1.5em; }
  #fppBM .form-check .form-check-input { float: left; width: 1.25em; height: 1.25em; margin: .125em 0 0 -1.85em;
    box-shadow: none; border-radius: .25em; vertical-align: top; }
  #fppBM .form-check .form-check-input:checked[type=checkbox] { background-size: .85em; }
  #fppBM .form-check .form-check-input[type=radio] { border-radius: 50%; }
  #fppBM .form-switch { padding-left: 2.9em; }
  #fppBM .form-switch .form-check-input { width: 2.4em; height: 1.35em; margin: .075em 0 0 -2.9em; border-radius: 2em;
    border: 1px solid var(--bs-border-color); background-color: var(--bs-secondary-bg);
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23adb5bd'/%3e%3c/svg%3e");
    background-repeat: no-repeat; background-position: left center; background-size: contain; transition: background-position .15s ease-in-out; }
  #fppBM .form-switch .form-check-input:checked { border-color: #56b760; background-color: #56b760; background-position: right center;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23fff'/%3e%3c/svg%3e"); }
  #fppBM .form-check-label { cursor: pointer; }
  #fppBM summary .form-switch { padding-left: 0; min-height: 0; display: flex; align-items: center; }
  #fppBM summary .form-switch .form-check-input { float: none; margin: 0; }
  /* FPP turns hovered active tabs' text white (meant for its red pills). */
  #fppBM #fppBM_subtabs { margin-left: 0; margin-right: 0; gap: .5rem; flex-wrap: nowrap; }
  #fppBM > [data-pane] > .row { margin-left: 0; margin-right: 0; }
  #fppBM #fppBM_subtabs li { margin: 0; }
  /* FPP styles every <button> as a grey box; keep list items looking like a list. */
  #fppBM button.list-group-item { display: block; width: 100%; text-align: left; margin: 0; padding: .5rem .75rem; box-shadow: none; text-shadow: none;
    background: var(--bs-list-group-bg, var(--bs-body-bg)); color: var(--bs-list-group-color, var(--bs-body-color)); border: var(--bs-list-group-border-width, 1px) solid var(--bs-list-group-border-color, var(--bs-border-color)); border-radius: 0; font-weight: normal; }
  #fppBM button.list-group-item + button.list-group-item { border-top-width: 0; }
  #fppBM button.list-group-item:first-child { border-top-left-radius: var(--bs-border-radius); border-top-right-radius: var(--bs-border-radius); }
  #fppBM button.list-group-item:last-child { border-bottom-left-radius: var(--bs-border-radius); border-bottom-right-radius: var(--bs-border-radius); }
  #fppBM button.list-group-item:hover, #fppBM button.list-group-item:focus { background: var(--bs-tertiary-bg); }
  /* Sub-tabs use the page's button blue rather than FPP's red pills. */
  #fppBM #fppBM_subtabs { --bs-nav-pills-link-active-bg: var(--bs-primary, #0d6efd); --bs-nav-pills-link-active-color: #fff; }
  #fppBM #fppBM_subtabs .nav-link.active, #fppBM #fppBM_subtabs .nav-link.active:hover { color: #fff; background-color: var(--bs-primary, #0d6efd); }
  #fppBM .nav-tabs .nav-link.active, #fppBM .nav-tabs .nav-link.active:hover { color: var(--bs-emphasis-color); background-color: var(--bs-body-bg); }
</style>
<div id="fppBM" class="container-fluid px-0">
  <div id="fppBM_held" class="alert alert-warning d-none position-sticky top-0" style="z-index:5" role="status" aria-live="polite"></div>
  <div id="fppBM_wizard" class="card card-body mb-3 d-none" aria-live="polite"></div>
  <ul class="nav nav-tabs nav-fill mb-3" role="tablist" id="fppBM_tabs">
    <li class="nav-item" role="presentation"><button type="button" class="nav-link text-nowrap px-2" role="tab" data-tab="status"><i class="fas fa-tachometer-alt d-none d-sm-inline"></i> Status</button></li>
    <li class="nav-item" role="presentation"><button type="button" class="nav-link text-nowrap px-2" role="tab" data-tab="setup"><i class="fas fa-layer-group d-none d-sm-inline"></i> Setup</button></li>
    <li class="nav-item" role="presentation"><button type="button" class="nav-link text-nowrap px-2" role="tab" data-tab="triggers"><i class="fas fa-bolt d-none d-sm-inline"></i> Triggers</button></li>
    <li class="nav-item" role="presentation"><button type="button" class="nav-link text-nowrap px-2" role="tab" data-tab="settings"><i class="fas fa-cog d-none d-sm-inline"></i> Settings</button></li>
  </ul>
  <div role="tabpanel" data-pane="status" class="d-none">
  <div id="fppBM_dryBanner" class="alert alert-info d-none" role="status"></div>
  <div id="fppBM_checklist" class="card mb-3 d-none"></div>
  <p class="small text-body-secondary mb-3">
    <strong>B-Mode</strong> is what theme parks call the backup version of an attraction that runs when a key effect fails
    or the weather turns, so the show goes on. Here, <em>triggers</em> (an offline controller, a forecast, a button)
    take <em>elements</em> out of your show, and B-Mode plays the playlist that leaves them out, switching at the matching song.
  </p>
  <!-- ===== Quick blackout ===== -->
  <div class="card mb-3" id="fppBM_quick">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h2 class="h5 mb-0"><i class="fas fa-moon"></i> Quick blackout</h2>
      <span id="fppBM_darkCount" class="badge text-bg-dark fs-6 d-none"></span>
    </div>
    <div class="card-body">
      <p class="small text-body-secondary mb-2">Prop acting up? Black out any model right away while the show keeps playing.
        It stays dark until you restore it, even through playlist changes and fppd restarts.</p>
      <input type="search" class="form-control" id="fppBM_qSearch" placeholder="Find a model&hellip;" aria-label="Find a model to black out" autocomplete="off">
      <div id="fppBM_qResults" class="list-group mt-1"></div>
      <div id="fppBM_qPick" class="border rounded p-2 mt-2 d-none"></div>
      <div id="fppBM_dark" class="mt-3 d-none"></div>
    </div>
  </div>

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
        <dt class="col-sm-3" id="fppBM_previewLabel">Enter B-Mode now would</dt><dd class="col-sm-9 text-break" id="fppBM_preview">&hellip;</dd>
        <dt class="col-sm-3">Monitoring</dt><dd class="col-sm-9 text-break" id="fppBM_monitor">&hellip;</dd>
        <dt class="col-sm-3">Last event</dt><dd class="col-sm-9 text-break" id="fppBM_message">&hellip;</dd>
      </dl>
      <div id="fppBM_pick" class="border rounded p-2 mb-2 d-none">
        <label class="form-label small mb-1" for="fppBM_pickSel">Choose a B-Mode</label>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <select class="form-select w-auto flex-grow-1" style="min-width:14rem" id="fppBM_pickSel"></select>
          <button type="button" class="btn btn-primary" data-pick="End of song"><i class="fas fa-cloud-rain"></i> Enter at end of song</button>
          <button type="button" class="btn btn-outline-primary" data-pick="Now"><i class="fas fa-bolt"></i> Enter now</button>
        </div>
        <div class="form-text" id="fppBM_pickNote"></div>
      </div>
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

  <!-- ===== History ===== -->
  <details class="card mb-3" data-sec="history" open>
    <summary class="card-header d-flex justify-content-between align-items-center"><h2 class="h5 mb-0"><i class="fas fa-chevron-right fppBM-chev"></i> History</h2>
      <button type="button" class="btn btn-sm btn-outline-danger" id="fppBM_clearHistory"><i class="fas fa-trash"></i> Clear</button></summary>
    <div class="card-body">
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th scope="col" class="text-nowrap">When</th><th scope="col">What happened</th></tr></thead>
        <tbody id="fppBM_history"></tbody></table></div>
    </div>
  </details>

  </div>
  <div role="tabpanel" data-pane="setup" class="d-none">
  <ul class="nav nav-pills nav-fill mb-2" role="tablist" id="fppBM_subtabs">
    <li class="nav-item" role="presentation"><button type="button" class="nav-link py-1" role="tab" data-subtab="elements">Elements <span class="badge rounded-pill text-bg-secondary ms-1" id="fppBM_subCountElements"></span></button></li>
    <li class="nav-item" role="presentation"><button type="button" class="nav-link py-1" role="tab" data-subtab="shows">Shows <span class="badge rounded-pill text-bg-secondary ms-1" id="fppBM_subCountShows"></span></button></li>
  </ul>
  <div data-sub="elements">
  <!-- ===== Elements ===== -->
  <details class="card mb-3" data-sec="elements" open>
    <summary class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h2 class="h5 mb-0"><i class="fas fa-chevron-right fppBM-chev"></i> Elements <span class="badge text-bg-secondary ms-1" id="fppBM_countElements"></span></h2>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-link" data-expand="fppBM_elements">Expand all</button>
        <button type="button" class="btn btn-sm btn-link" data-collapse="fppBM_elements">Collapse all</button>
        <button type="button" class="btn btn-sm btn-primary" id="fppBM_fromFpp"><i class="fas fa-search"></i> Add from FPP</button>
        <button type="button" class="btn btn-sm btn-outline-primary" id="fppBM_addElement"><i class="fas fa-plus"></i> Add custom</button>
      </div>
    </summary>
    <div class="card-body">
      <p class="small text-body-secondary">The parts of your show that may need to sit out. Add <strong>controllers</strong> and
        <strong>models</strong> straight from FPP, or a <strong>custom</strong> element for things FPP doesn't know about (a projector
        Pi, an inflatable on a smart plug). Linked models can be blacked out automatically, and linked hardware is checked so B-Mode
        notices when it goes offline.</p>
      <div id="fppBM_nextBanner" class="alert alert-info d-none" role="status"></div>
      <div id="fppBM_discover" class="border rounded p-2 mb-3 d-none"></div>
      <div id="fppBM_elements"></div>
      <div class="text-end mt-2"><button type="button" class="btn btn-sm btn-link" data-goto="setup" data-sub-go="shows">Next: Shows <i class="fas fa-arrow-right"></i></button></div>
    </div>
  </details>

  </div>
  <div data-sub="shows" class="d-none">
  <!-- ===== Shows ===== -->
  <details class="card mb-3" data-sec="shows" open>
    <summary class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h2 class="h5 mb-0"><i class="fas fa-chevron-right fppBM-chev"></i> Shows <span class="badge text-bg-secondary ms-1" id="fppBM_countShows"></span></h2>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-link" data-expand="fppBM_shows">Expand all</button>
        <button type="button" class="btn btn-sm btn-link" data-collapse="fppBM_shows">Collapse all</button>
        <button type="button" class="btn btn-sm btn-outline-primary" id="fppBM_addShow"><i class="fas fa-plus"></i> Add show</button>
      </div>
    </summary>
    <div class="card-body">
      <p class="small text-body-secondary">Each show is your normal A-Mode playlist plus any B-Mode playlists, each ticked with the elements it leaves out.
        B-Mode plays the one that leaves out everything currently out, dropping as little else as possible. You only need the combinations you care about;
        anything left over is covered by the element's off-presets.</p>
      <div id="fppBM_shows"></div>
      <div class="fw-semibold mt-3 mb-1">What plays when</div>
      <p class="small text-body-secondary mb-2">Worked out from your elements and shows (including unsaved changes). Rows in yellow have no playlist of their own.</p>
      <div id="fppBM_coverage"></div>
      <div class="text-end mt-2"><button type="button" class="btn btn-sm btn-link" data-goto="triggers">Next: Triggers <i class="fas fa-arrow-right"></i></button></div>
    </div>
  </details>
  </div>

  </div>
  <div role="tabpanel" data-pane="triggers" class="d-none">
  <p class="small text-body-secondary mb-3">What takes elements out: their own offline checks, the weather, FPP warnings, and you.</p>
  <details class="card mb-3" data-sec="offline" open>
    <summary class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h2 class="h5 mb-0"><i class="fas fa-chevron-right fppBM-chev"></i> Offline checks <span class="badge text-bg-secondary ms-1" id="fppBM_countOffline"></span></h2>
      <button type="button" class="btn btn-sm btn-outline-primary" id="fppBM_addOffline"><i class="fas fa-plus"></i> Add</button>
    </summary>
    <div class="card-body">
      <p class="small text-body-secondary">Watch an element's hardware and take it out when it stops answering. The hardware itself (address, type) is set on the element under Setup.</p>
      <div id="fppBM_offlineChooser" class="border rounded p-2 mb-3 d-none"></div>
      <div id="fppBM_offline"></div>
    </div>
  </details>
  <!-- ===== Weather ===== -->
  <details class="card mb-3" data-sec="weather" open>
    <summary class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h2 class="h5 mb-0"><i class="fas fa-chevron-right fppBM-chev"></i> Weather <span class="badge text-bg-secondary ms-1" id="fppBM_countRules"></span></h2>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-link" data-expand="fppBM_rules">Expand all</button>
        <button type="button" class="btn btn-sm btn-link" data-collapse="fppBM_rules">Collapse all</button>
        <button type="button" class="btn btn-sm btn-outline-primary" id="fppBM_addRule"><i class="fas fa-plus"></i> Add</button>
      </div>
    </summary>
    <div class="card-body">
      <p class="small text-body-secondary">Wind, rain, snow, temperature and weather alerts in the forecast for your show.
        Temperature can also come from a sensor, such as one in a projector box.</p>
      <div id="fppBM_ruleChooser" class="border rounded p-2 mb-3 d-none"></div>
      <div id="fppBM_rules"></div>
      <div class="fw-semibold mt-3 mb-1">Forecasts</div>
      <div style="max-width:36rem">
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="fppBM_weatherEnabled" data-key="weatherEnabled">
            <label class="form-check-label" for="fppBM_weatherEnabled">Use weather forecasts (Open-Meteo; NWS alerts in the US)</label>
          </div>
          <div class="form-text mb-2" id="fppBM_weatherNote"></div>
          <div class="row g-2 mb-2">
            <label class="col-sm-6 col-form-label" for="fppBM_weatherMinutes">Refresh the forecast every</label>
            <div class="col-sm-6"><div class="input-group"><input type="number" class="form-control" id="fppBM_weatherMinutes" data-key="weatherMinutes" min="10" max="120"><span class="input-group-text">min</span></div></div>
          </div>
          <div class="row g-2 mb-2">
            <label class="col-sm-6 col-form-label" for="fppBM_tempUnit">Temperatures in</label>
            <div class="col-sm-6"><select class="form-select" id="fppBM_tempUnit" data-key="tempUnit">
              <option value="F">&deg;F (Fahrenheit)</option><option value="C">&deg;C (Celsius)</option></select></div>
          </div>
      </div>
    </div>
  </details>
  <!-- ===== FPP warnings ===== -->
  <details class="card mb-3" data-sec="warnings" open>
    <summary class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h2 class="h5 mb-0"><i class="fas fa-chevron-right fppBM-chev"></i> FPP warnings <span class="badge text-bg-secondary ms-1" id="fppBM_countWarnings"></span></h2>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-link" data-expand="fppBM_warnRules">Expand all</button>
        <button type="button" class="btn btn-sm btn-link" data-collapse="fppBM_warnRules">Collapse all</button>
        <button type="button" class="btn btn-sm btn-outline-primary" id="fppBM_addWarning"><i class="fas fa-plus"></i> Add</button>
      </div>
    </summary>
    <div class="card-body">
      <p class="small text-body-secondary">A warning FPP shows (an eFuse trip, a controller it can't reach) that matches text you choose. Local, so no internet needed.</p>
      <div id="fppBM_warnRules"></div>
    </div>
  </details>
  <!-- ===== Time of day ===== -->
  <details class="card mb-3" data-sec="time" open>
    <summary class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h2 class="h5 mb-0"><i class="fas fa-chevron-right fppBM-chev"></i> Time of day <span class="badge text-bg-secondary ms-1" id="fppBM_countTime"></span></h2>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-link" data-expand="fppBM_timeRules">Expand all</button>
        <button type="button" class="btn btn-sm btn-link" data-collapse="fppBM_timeRules">Collapse all</button>
        <button type="button" class="btn btn-sm btn-outline-primary" id="fppBM_addTime"><i class="fas fa-plus"></i> Add</button>
      </div>
    </summary>
    <div class="card-body">
      <p class="small text-body-secondary">Take elements out at set hours while the show keeps running, such as floods off after 10 PM for the neighbors.
        It happens at the end of a song, doesn&rsquo;t notify you unless you ask, and comes back on its own.</p>
      <div id="fppBM_timeRules"></div>
    </div>
  </details>

  <details class="card mb-3" data-sec="when" open>
    <summary class="card-header"><h2 class="h5 mb-0"><i class="fas fa-chevron-right fppBM-chev"></i> When to check</h2></summary>
    <div class="card-body">
      <p class="small text-body-secondary">All triggers run only in the show window: from this long before a scheduled show until it ends.</p>
      <div style="max-width:36rem">
          <div class="row g-2 mb-2">
            <label class="col-sm-6 col-form-label" for="fppBM_leadHours">Start checking before a show</label>
            <div class="col-sm-6"><div class="input-group"><input type="number" class="form-control" id="fppBM_leadHours" data-key="leadHours" min="0" max="12"><span class="input-group-text">hours</span></div></div>
          </div>
          <div class="row g-2">
            <label class="col-sm-6 col-form-label" for="fppBM_checkSeconds">Device checks every</label>
            <div class="col-sm-6"><div class="input-group"><input type="number" class="form-control" id="fppBM_checkSeconds" data-key="checkSeconds" min="10" max="300"><span class="input-group-text">s</span></div></div>
          </div>
          <div class="row g-2 mt-0">
            <label class="col-sm-6 col-form-label" for="fppBM_startupGraceMin">Startup grace</label>
            <div class="col-sm-6"><div class="input-group"><input type="number" class="form-control" id="fppBM_startupGraceMin" data-key="startupGraceMin" min="0" max="30"><span class="input-group-text">min</span></div></div>
            <div class="col-12 form-text mt-0">After FPP or the show starts, offline checks wait this long so slow devices can boot. A device counts as up as soon as it answers;
              one that never answers is flagged when the time runs out. 0 turns this off.</div>
          </div>
      </div>
    </div>
  </details>
  <details class="card mb-3" data-sec="manual">
    <summary class="card-header"><h2 class="h5 mb-0"><i class="fas fa-chevron-right fppBM-chev"></i> Manual</h2></summary>
    <div class="card-body small">
      <p class="mb-2">You can always take elements out yourself:</p>
      <ul class="mb-0">
        <li>The buttons and the B-Mode picker on the <a href="#status" data-goto="status">Status</a> tab.</li>
        <li>FPP Commands (<em>B-Mode - Enter B-Mode</em>, <em>Return to A-Mode</em>, <em>Toggle</em>) from a GPIO button, the scheduler or a playlist.</li>
        <li>Home Assistant through FPP's MQTT connection (see Help on the Settings tab).</li>
      </ul>
    </div>
  </details>
  </div>
  <div role="tabpanel" data-pane="settings" class="d-none">
  <div class="card mb-3"><div class="card-body">
<div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="fppBM_dryRun" data-key="dryRun">
            <label class="form-check-label" for="fppBM_dryRun"><strong>Dry run</strong>: notify and log what would happen, but change nothing</label>
          </div>
    <div class="form-text">Turn this on while you try things out.</div>
  </div></div>
  <div class="mb-3"><button type="button" class="btn btn-sm btn-outline-secondary" id="fppBM_runSetup"><i class="fas fa-magic me-1"></i> Run the setup guide again</button></div>
  <div class="row g-3 mb-3">
    <div class="col-12">
      <div class="card h-100">
        <div class="card-header"><h2 class="h5 mb-0">Notifications</h2></div>
        <div class="card-body">
          <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" id="fppBM_notifyEmail" data-key="notifyEmail">
            <label class="form-check-label" for="fppBM_notifyEmail"><strong>Email</strong> (through FPP's <a href="settings.php#settings-email">Email settings</a>)</label>
          </div>
          <div class="form-text mb-2" id="fppBM_emailNote"></div>
          <div class="row g-2 mb-3">
            <label class="col-sm-4 col-form-label" for="fppBM_emailTo">Send to</label>
            <div class="col-sm-8"><input type="text" class="form-control" id="fppBM_emailTo" data-key="emailTo" maxlength="200"></div>
          </div>
          <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" id="fppBM_notifyMqtt" data-key="notifyMqtt">
            <label class="form-check-label" for="fppBM_notifyMqtt">Home Assistant (phone notifications with Yes/No buttons)</label>
          </div>
          <div class="mb-3" id="fppBM_mqttNote"></div>
          <button type="button" class="btn btn-outline-primary" id="fppBM_testNotify"><i class="fas fa-paper-plane"></i> Send test notification</button>
          <p class="small text-body-secondary mt-3 mb-0">History is kept for 90 days.</p>
        </div>
      </div>
    </div>
    <div class="col-12">
      <div class="card h-100">
        <div class="card-header"><h2 class="h5 mb-0">Home Assistant connection</h2></div>
        <div class="card-body">
          <p class="small text-body-secondary">Only needed to read a Home Assistant temperature sensor or switch a Home Assistant plug.
            Notifications don&rsquo;t use this (they go through MQTT).</p>
          <div class="row g-2 mb-2">
            <label class="col-sm-4 col-form-label" for="fppBM_haUrl">Address</label>
            <div class="col-sm-8"><input type="url" class="form-control" id="fppBM_haUrl" data-key="haUrl" maxlength="300" placeholder="http://homeassistant.local:8123"></div>
          </div>
          <div class="row g-2">
            <label class="col-sm-4 col-form-label" for="fppBM_haToken">Access token</label>
            <div class="col-sm-8"><input type="password" class="form-control" id="fppBM_haToken" data-key="haToken" maxlength="400" autocomplete="off">
              <div class="form-text">In Home Assistant: your profile &rarr; Security &rarr; Long-lived access tokens &rarr; Create token.
                It&rsquo;s kept on this player and never shown here again.</div></div>
          </div>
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
            <label class="form-check-label" for="fppBM_carryOver">Keep a manual B-Mode for the next show (triggers are always re-checked)</label>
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

  <!-- ===== Help ===== -->
  <details class="card" data-sec="help">
    <summary class="card-header"><h2 class="h5 mb-0"><i class="fas fa-chevron-right fppBM-chev"></i> Help</h2></summary>
    <div class="card-body small">
      <p><strong>FPP Commands</strong> (GPIO inputs, the scheduler, playlists, Home Assistant): <em>B-Mode - Enter B-Mode</em> and
        <em>Return to A-Mode</em> (timing, origin, and <code>All</code> or a list of element names; Enter also takes an optional B-Mode playlist name), <em>Toggle</em>, <em>Cancel</em>, <em>Answer</em>.
        From Home Assistant, publish to <code>falcon/player/&lt;hostname&gt;/set/command</code>, e.g.
        <code>{"command": "B-Mode - Enter B-Mode", "args": ["End of song", "Auto", "Mega Tree"]}</code>.</p>
      <p><strong>Elements.</strong> A <em>controller</em> element is a whole controller from FPP's outputs; when it goes offline, every
        <em>item</em> element on the same controller is out too, and a B-Mode playlist that leaves those items out covers it. An <em>item</em>
        is one or more FPP models. A <em>custom</em> element is anything else (a projector Pi, a smart plug). <em>Black out its models</em> holds
        the models dark with FPP's overlay (it only affects channels this player sends; a MultiSync remote playing its own copy is not masked).
        Use <em>Extra actions</em> for power: a GPIO relay, a smart plug through <em>MQTT</em> or <em>URL</em>, or <em>Set Port Status</em>.</p>
      <p><strong>Offline checks.</strong> <em>FPP output controller</em> uses FPP's own "Cannot Ping … Channel Data Target" warnings, raised after
        3 failed pings (outputs with monitoring on). Ping, port and web checks must fail 3 times in a row. For a Raspberry Pi, a web page that only
        answers when its software is running is the best check.</p>
      <p><strong>Saving.</strong> Changes save by themselves: switches and lists at once, text after a short pause, numbers when you
        leave the field, and deletes after a 10-second Undo. While a playlist is playing, a change that would affect the show waits at
        the top of the page, with what it will do, until you apply or discard it. Changes with no effect on the show save straight away.</p>
      <p class="mb-0"><strong>How the switch works.</strong> An end-of-song change writes a helper playlist named <code>_BMode_Handoff</code>
        (element presets, then <em>Start Playlist At Item</em>) and gives it to FPP's <em>Insert Playlist After Current</em>, so FPP changes
        playlists exactly at the song boundary. Leave that playlist alone. Log: <code>logs/plugin-fpp-BMode.log</code>.</p>
    </div>
  </details>
  </div>
  <div class="mb-3 position-sticky bottom-0 py-2 bg-body small" id="fppBM_saveBar">
    <div id="fppBM_undo" class="alert alert-secondary py-1 px-2 mb-1 d-none" role="status"></div>
    <div id="fppBM_dirty" aria-live="polite"></div>
  </div>

</div>

<script>
(function () {
    var API = '/api/plugin/fpp-BMode/';
    var cfg = null, playlists = [], presets = [], last = null, ticks = 0;
    var RULE_TYPES = {
        wind_gust: 'Forecast wind gusts', wind_speed: 'Forecast sustained wind', rain_chance: 'Forecast chance of rain',
        snowfall: 'Forecast snowfall', nws_alert: 'NWS alert (US)', temp_low: 'Temperature too cold', temp_high: 'Temperature too hot',
        warning_text: 'FPP warning contains text', time_window: 'Time of day'
    };
    function ruleSec(t) { return t === 'warning_text' ? 'warn' : (t === 'time_window' ? 'time' : 'wx'); }
    var DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    function clock(hhmm) {
        if (!hhmm) { return ''; }
        var h = +hhmm.split(':')[0], m = hhmm.split(':')[1];
        return ((h % 12) || 12) + ':' + m + ' ' + (h < 12 ? 'AM' : 'PM');
    }
    function md(s) { var p = s.split('-'); return MONTHS[+p[0] - 1] + ' ' + (+p[1]); }
    function pad2(n) { return (n < 10 ? '0' : '') + n; }
    function isoDate(d) { return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()); }
    // Mirrors swapcore.time_state: the evening a moment belongs to, and whether the trigger applies.
    function showNight(now) { var d = new Date(now); if (d.getHours() < 12) { d.setDate(d.getDate() - 1); } return d; }
    function timeTonight(r, now) {
        var p = r.params, night = showNight(now), wd = (night.getDay() + 6) % 7;
        var key = pad2(night.getMonth() + 1) + '-' + pad2(night.getDate());
        var res = { night: night, skipped: p.skip === isoDate(night), applies: true, why: '' };
        if ((p.days || []).indexOf(wd) < 0) { res.applies = false; res.why = 'not on ' + DAYS[wd]; }
        else if ((p.exclude || []).indexOf(key) >= 0) { res.applies = false; res.why = md(key) + ' is excluded'; }
        var d = new Date(now), m = d.getHours() * 60 + d.getMinutes(), st = toMin(p.start), en = p.end ? toMin(p.end) : null;
        res.active = res.applies && !res.skipped && (en !== null && en > st ? (m >= st && m < en)
            : (m >= st || m < (en !== null ? en : (st >= 720 ? 720 : 0))));
        return res;
    }
    function toMin(hhmm) { var x = (hhmm || '0:0').split(':'); return (+x[0]) * 60 + (+x[1]); }
    function skipTonight(r, on, after) {
        $.ajax({ url: API + 'skip/' + encodeURIComponent(r.id) + '/' + (on ? 'on' : 'off'), method: 'POST', dataType: 'json', timeout: 20000 })
            .done(function (x) {
                if (x.error) { $.jGrowl(x.error, { themeState: 'danger' }); return; }
                r.params.skip = x.skip;           // keep the page in step so autosave doesn't undo it
                $.jGrowl(on ? 'Skipping \u201c' + r.name + '\u201d tonight.' : '\u201c' + r.name + '\u201d is back on for tonight.');
                if (after) { after(); }
                refresh();
            }).fail(function (x) { $.jGrowl('Couldn\u2019t change it (HTTP ' + x.status + ')', { themeState: 'danger' }); });
    }
    function timeParams(r) {
        var p = r.params, out = [], rer = function () { openState[itemKey('rule:', r)] = true; renderRules(); };
        if (!p.start) { p.start = '22:00'; }
        if (p.end === undefined) { p.end = ''; }
        if (!p.days) { p.days = [0, 1, 2, 3, 4, 5, 6]; }
        if (!p.exclude) { p.exclude = []; }
        out.push(field('From', input(p, 'start', 'time', {})));
        var u = { mode: p.end ? 'time' : 'show' };
        var us = select(u, 'mode', [['show', 'Until the show ends'], ['time', 'Until a set time']]);
        us.addEventListener('change', function () { p.end = u.mode === 'time' ? (p.end || '23:00') : ''; markDirty(true); rer(); });
        out.push(field('Until', us));
        if (p.end) { out.push(field('Until this time', input(p, 'end', 'time', {}), 'Past midnight is fine, such as 1:00 AM.')); }
        var days = el('div', { class: 'd-flex flex-wrap gap-1', role: 'group', 'aria-label': 'Days' });
        DAYS.forEach(function (d, i) {
            var on = p.days.indexOf(i) >= 0;
            days.appendChild(el('button', { type: 'button', class: 'btn btn-sm ' + (on ? 'btn-primary' : 'btn-outline-secondary'), 'aria-pressed': on ? 'true' : 'false', text: d,
                on: { click: function () {
                    if (on) { p.days = p.days.filter(function (x) { return x !== i; }); } else { p.days = p.days.concat([i]).sort(); }
                    markDirty(true); rer();
                } } }));
        });
        out.push(el('div', { class: 'col-12' }, [el('div', { class: 'small mb-1', text: 'On these nights' }), days,
            el('div', { class: 'form-text', text: 'After midnight counts as the night before, so Friday covers early Saturday morning too.' })]));
        var chipsBox = el('div', { class: 'd-flex flex-wrap gap-1 align-items-center' });
        p.exclude.slice().sort().forEach(function (x) {
            chipsBox.appendChild(el('span', { class: 'badge text-bg-light border d-inline-flex align-items-center gap-1', style: 'text-transform:none;font-size:.85rem' }, [md(x),
                el('button', { type: 'button', class: 'btn-close', style: 'font-size:.55rem', 'aria-label': 'Remove ' + md(x), on: { click: function () {
                    p.exclude = p.exclude.filter(function (y) { return y !== x; }); markDirty(true); rer(); } } })]));
        });
        var dIn = el('input', { type: 'date', class: 'form-control form-control-sm', style: 'width:auto', 'aria-label': 'Add an excluded date' });
        dIn.addEventListener('change', function () {
            if (!dIn.value) { return; }
            var k = dIn.value.slice(5);
            if (p.exclude.indexOf(k) < 0) { p.exclude = p.exclude.concat([k]); markDirty(true); }
            rer();
        });
        chipsBox.appendChild(el('span', { class: 'small text-body-secondary ms-1', text: 'Add:' }));
        chipsBox.appendChild(dIn);
        out.push(el('div', { class: 'col-12' }, [el('div', { class: 'small mb-1', text: 'Except on these dates' }), chipsBox,
            el('div', { class: 'form-text', text: 'Every year, such as Dec 24 or Dec 31. Use Skip tonight for a one-off.' })]));
        return out;
    }
    var TEMP = { temp_low: true, temp_high: true };
    function tempU() { return '\u00b0' + ((cfg && cfg.tempUnit) || 'F'); }
    function tempDefaults(t) {
        var c = cfg && cfg.tempUnit === 'C';
        return t === 'temp_low' ? (c ? [4, 7] : [40, 45]) : (c ? [35, 32] : [95, 90]);
    }
    var SENSOR_TYPES = [['mqtt', 'MQTT topic (Zigbee2MQTT, ESPHome, Tasmota, Shelly\u2026)'], ['http', 'Web address that returns the reading'],
        ['ha', 'Home Assistant sensor'], ['fpp', 'FPP sensor (this player or another FPP)']];
    var HOST_TYPES = [['none', 'No check'], ['fpp_output', 'FPP output controller (FPP pings it)'], ['fpp_remote', 'Another FPP (remote or player)'],
        ['wled', 'WLED device'], ['ping', 'Ping an address'], ['tcp', 'Port is open'], ['http', 'Web page answers']];
    HOST_TYPES[0][1] = 'None (can\u2019t be checked)';
    var disc = null;   // what FPP knows (Add from FPP)
    var openState = {};
    try { openState = JSON.parse(localStorage.getItem('fppBM.open') || '{}') || {}; } catch (e) { openState = {}; }
    function saveOpen() { try { localStorage.setItem('fppBM.open', JSON.stringify(openState)); } catch (e) { /* storage unavailable */ } }
    var seq = 0;
    function itemKey(prefix, obj) {
        if (!obj._k) { Object.defineProperty(obj, '_k', { value: prefix + (obj.id || ('new' + (++seq))), enumerable: false }); }
        return obj._k;
    }
    // A collapsible item card: summary row (always visible) + editor body.
    function collapsible(key, summaryKids, bodyKids, defaultOpen) {
        var d = el('details', { class: 'border rounded mb-2 fppBM-item', 'data-key': key });
        d.open = key in openState ? !!openState[key] : !!defaultOpen;
        d.appendChild(el('summary', { class: 'd-flex flex-wrap align-items-center gap-2' },
            [el('i', { class: 'fas fa-chevron-right fppBM-chev' })].concat(summaryKids)));
        d.appendChild(el('div', { class: 'p-2' }, bodyKids));
        d.addEventListener('toggle', function () { openState[key] = d.open; saveOpen(); });
        return d;
    }
    function removeBtn(label, onClick) {
        return el('button', { type: 'button', class: 'btn btn-sm btn-outline-danger ms-auto', 'aria-label': label,
            on: { click: function (ev) { ev.preventDefault(); onClick(); } } }, [el('i', { class: 'fas fa-trash' })]);
    }
    var UNITS = { wind_gust: 'mph', wind_speed: 'mph', rain_chance: '%', snowfall: 'in' };
    var DEFAULTS = { wind_gust: [30, 22], wind_speed: [20, 15], rain_chance: [70, 40], snowfall: [2, 0.5] };

    // ---------- tiny DOM helpers ----------
    function el(tag, attrs, kids) {
        var e = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) {
            if (k === 'text') { e.textContent = attrs[k]; } else if (k === 'class') { e.className = attrs[k]; }
            else if (k === 'on') { Object.keys(attrs.on).forEach(function (ev) { e.addEventListener(ev, attrs.on[ev]); }); }
            else if (attrs[k] !== null && attrs[k] !== undefined) { e.setAttribute(k, attrs[k]); }
        });
        (kids || []).forEach(function (c) { if (c) { e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); } });
        return e;
    }
    function opt(v, label, sel) { var o = el('option', { value: v, text: label || v }); if (sel) { o.selected = true; } return o; }
    // ---------- autosave ----------
    // Changes save by themselves. While a playlist is playing, a change that
    // would affect the show is held until you apply it (the server works out
    // the effect with the same logic it uses to switch).
    var saveTimer = null, saving = false, again = false, held = null, lastSaveLive = 0, saveError = '';
    var editedTabs = {}, pendingDeletes = [];
    function unsaved() { return !!(held || saving || saveTimer || pendingDeletes.length); }
    function markDirty(fast) {
        // A switch, checkbox, list or a number field you've just left saves
        // straight away; typing in a text box waits for a pause.
        var ev = window.event, t = ev && ev.target;
        if (ev && ev.type === 'change' && t && (t.tagName === 'SELECT' || /^(checkbox|radio|number)$/.test(t.type || ''))) { fast = true; }
        editedTabs[currentTab()] = true;
        if (currentTab() === 'setup') { editedTabs['sub:' + currentSub()] = true; }
        if (cfg) { renderCoverage(); }
        var wc = document.getElementById('fppBM_wizCov');
        if (cfg && wc && wc.offsetParent) { renderCoverage(wc); }
        scheduleSave(fast === true ? 200 : 1500);
    }
    function scheduleSave(ms) {
        if (saveTimer) { clearTimeout(saveTimer); }
        saveTimer = setTimeout(function () { saveTimer = null; flush(); }, ms);
        setSaveStatus();
    }
    function buildPayload() {
        var c = JSON.parse(JSON.stringify(collect()));
        // Deletes are only sent once their Undo has expired.
        pendingDeletes.slice().reverse().forEach(function (d) { c[d.key].splice(Math.min(d.idx, c[d.key].length), 0, JSON.parse(JSON.stringify(d.item))); });
        return c;
    }
    function incompleteShows(c) {
        return (c.shows || []).some(function (sh) { return !sh.aMode || (sh.bModes || []).some(function (b) { return !b.playlist || b.playlist === sh.aMode; }); });
    }
    function flush() {
        if (!cfg) { return; }
        if (saving) { again = true; return; }
        var payload = buildPayload();
        saving = true; saveError = '';
        setSaveStatus();
        $.ajax({ url: API + 'impact', method: 'POST', contentType: 'application/json', data: JSON.stringify(payload), dataType: 'json', timeout: 45000 })
            .done(function (im) {
                var effects = im && !im.error ? (im.impacts || []).concat(im.trips || []) : [];
                if (held && im && !im.error && !im.live) {
                    // The show ended while changes were waiting: keep waiting for you.
                    held.payload = payload; held.ended = true; held.effects = held.effects.length ? held.effects : effects;
                    finishFlush(); renderHeld(); return;
                }
                if (im && !im.error && im.live && effects.length) {
                    held = { payload: payload, effects: effects, playing: im.playing, ended: false };
                    finishFlush(); renderHeld(); return;
                }
                doSave(payload, null, im && im.live);
            })
            .fail(function () { doSave(payload, null, false); });
    }
    function finishFlush() {
        saving = false;
        setSaveStatus();
        if (again) { again = false; flush(); }
    }
    function doSave(payload, timing, live) {
        saving = true;
        setSaveStatus();
        $.ajax({ url: API + 'config' + (timing ? '?timing=' + timing : ''), method: 'POST', contentType: 'application/json',
                 data: JSON.stringify(payload), dataType: 'json', timeout: 60000 })
            .done(function (r) {
                if (!r.ok) { saveError = r.message || 'Could not save'; return; }
                mergeSaved(r.config);
                held = null; editedTabs = {}; lastSaveLive = live ? Date.now() : 0;
                renderHeld();
                refresh(false, true);
            })
            .fail(function (x) { saveError = 'Couldn\u2019t save (HTTP ' + x.status + ')'; })
            .always(function () { finishFlush(); });
    }
    // Take the ids the server gave new elements and triggers, without
    // redrawing anything you might be typing in.
    function mergeSaved(sc) {
        function merge(local, saved, keep) {
            var j = 0;
            local.forEach(function (o) {
                if (!keep(o)) { return; }
                var s = saved[j++];
                if (s && !o.id && s.id) { o.id = s.id; }
                Object.defineProperty(o, '_saved', { value: true, enumerable: false, configurable: true });
            });
        }
        merge(cfg.elements, sc.elements || [], function (e) { return String(e.name || '').trim() !== ''; });
        merge(cfg.rules, sc.rules || [], function () { return true; });
    }
    function whenSaved(fn) {
        if (!saving && !saveTimer) { fn(); return; }
        if (saveTimer) { clearTimeout(saveTimer); saveTimer = null; flush(); }
        var t = setInterval(function () { if (!saving && !saveTimer) { clearInterval(t); fn(); } }, 200);
    }
    function setSaveStatus() {
        var box = document.getElementById('fppBM_dirty');
        if (!box) { return; }
        box.textContent = '';
        var c = cfg ? buildPayload() : null;
        var t, cls = 'text-body-secondary';
        if (saving) { t = 'Saving\u2026'; }
        else if (saveTimer) { t = 'Changes not saved yet\u2026'; }
        else if (saveError) { t = saveError; cls = 'text-danger'; }
        else if (held) { t = held.ended ? 'Show ended \u00b7 changes waiting for you (top of the page)' : 'Show is running \u00b7 changes waiting for you (top of the page)'; cls = 'text-warning-emphasis'; }
        else { t = 'All changes saved' + (lastSaveLive && Date.now() - lastSaveLive < 15000 ? ' \u00b7 no effect on the running show' : ''); }
        box.appendChild(el('span', { class: cls }, [el('i', { class: 'fas ' + (saving || saveTimer ? 'fa-sync' : saveError ? 'fa-exclamation-circle' : held ? 'fa-pause-circle' : 'fa-check') + ' me-1' }), t]));
        if (saveError) { box.appendChild(el('button', { type: 'button', class: 'btn btn-sm btn-link py-0', text: 'Retry', on: { click: function () { flush(); } } })); }
        if (c && incompleteShows(c)) { box.appendChild(el('div', { class: 'small text-warning-emphasis', text: 'A show row without its playlists (or using the A-Mode playlist twice) isn\u2019t saved until it\u2019s filled in.' })); }
        saveBarVis();
    }
    function renderHeld() {
        var bar = document.getElementById('fppBM_held');
        bar.textContent = '';
        bar.classList.toggle('d-none', !held);
        document.querySelectorAll('#fppBM_tabs .nav-link').forEach(function (b) {
            var dot = b.querySelector('.fppBM-dot');
            var want = !!(held && editedTabs[b.getAttribute('data-tab')]);
            if (want && !dot) { b.appendChild(el('span', { class: 'fppBM-dot badge rounded-pill text-bg-warning ms-1', text: '\u2022', title: 'Changes waiting' })); }
            if (!want && dot) { dot.remove(); }
        });
        document.querySelectorAll('#fppBM_subtabs .nav-link').forEach(function (b) {
            var dot = b.querySelector('.fppBM-dot');
            var want = !!(held && editedTabs['sub:' + b.getAttribute('data-subtab')]);
            if (want && !dot) { b.appendChild(el('span', { class: 'fppBM-dot badge rounded-pill text-bg-warning ms-1', text: '\u2022', title: 'Changes waiting' })); }
            if (!want && dot) { dot.remove(); }
        });
        setSaveStatus();
        if (last) { renderStatus(last); }
        if (!held) { return; }
        bar.appendChild(el('div', { class: 'fw-semibold', text: held.ended ? 'Show ended \u00b7 your changes are waiting' : 'Show is running \u00b7 your changes aren\u2019t applied yet' }));
        bar.appendChild(el('div', { class: 'small mb-2', text: (held.ended ? 'When you apply them, B-Mode will: ' : 'Applying them now will: ') + held.effects.join('; ') + '.' }));
        var btns = el('div', { class: 'd-flex flex-wrap gap-2' });
        if (held.ended) {
            btns.appendChild(el('button', { type: 'button', class: 'btn btn-sm btn-primary', text: 'Apply changes', on: { click: function () { applyHeld(null); } } }));
        } else {
            btns.appendChild(el('button', { type: 'button', class: 'btn btn-sm btn-primary', on: { click: function () { applyHeld('song'); } } }, [el('i', { class: 'fas fa-music me-1' }), 'Apply at end of song']));
            btns.appendChild(el('button', { type: 'button', class: 'btn btn-sm btn-outline-primary', on: { click: function () { applyHeld('now'); } } }, [el('i', { class: 'fas fa-bolt me-1' }), 'Apply now']));
        }
        btns.appendChild(el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', text: 'Discard changes', on: { click: discardHeld } }));
        bar.appendChild(btns);
    }
    function applyHeld(timing) {
        if (saveTimer) { clearTimeout(saveTimer); saveTimer = null; }
        commitDeletes();
        doSave(buildPayload(), timing, !held.ended);
    }
    function discardHeld() {
        if (saveTimer) { clearTimeout(saveTimer); saveTimer = null; }
        held = null; editedTabs = {}; pendingDeletes = []; lastSaveLive = 0; hideUndo();
        renderHeld();
        refresh(true);
    }
    // Undo for deletes
    var undoTimer = null;
    function removeItem(key, idx, name, rerender) {
        commitDeletes();
        var item = cfg[key].splice(idx, 1)[0];
        pendingDeletes.push({ key: key, idx: idx, item: item });
        rerender();
        editedTabs[currentTab()] = true;
        if (cfg) { renderCoverage(); }
        var box = document.getElementById('fppBM_undo');
        box.textContent = '';
        box.appendChild(el('span', { text: 'Removed ' + name + '. ' }));
        box.appendChild(el('button', { type: 'button', class: 'btn btn-sm btn-link p-0 align-baseline', text: 'Undo', on: { click: function () {
            var d = pendingDeletes.pop();
            if (d) { cfg[d.key].splice(Math.min(d.idx, cfg[d.key].length), 0, d.item); }
            hideUndo(); renderAll(); setSaveStatus();
        } } }));
        box.classList.remove('d-none');
        undoTimer = setTimeout(function () { commitDeletes(); }, 10000);
        setSaveStatus();
    }
    function hideUndo() {
        if (undoTimer) { clearTimeout(undoTimer); undoTimer = null; }
        document.getElementById('fppBM_undo').classList.add('d-none');
    }
    function commitDeletes() {
        if (!pendingDeletes.length) { return; }
        pendingDeletes = [];
        hideUndo();
        scheduleSave(100);
    }

    function fmtTime(t) { return new Date(t * 1000).toLocaleString([], { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }); }
    function hhmm(t) { return new Date(t * 1000).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }); }
    function field(label, control, help) {
        return el('div', { class: 'col-12 col-md-6 col-xl-4' }, [el('label', { class: 'form-label small mb-0', text: label }), control,
            help ? el('div', { class: 'form-text', text: help }) : null]);
    }
    function input(obj, key, type, extra) {
        var i = el('input', Object.assign({ class: 'form-control form-control-sm', type: type || 'text' }, extra || {}));
        i.value = obj[key] === undefined || obj[key] === null ? '' : obj[key];
        if (type === 'number') {
            i.addEventListener('input', function () { obj[key] = parseFloat(i.value); if (cfg) { renderCoverage(); } });
            i.addEventListener('change', function () { obj[key] = parseFloat(i.value); markDirty(); scheduleSave(150); });
        } else {
            i.addEventListener('input', function () { obj[key] = i.value; markDirty(); });
        }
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
    function modelHost(name) {
        if (!disc) { return null; }
        var m = disc.models.filter(function (x) { return x.name === name; })[0];
        return m ? m.controller : null;
    }
    function controllerLabel(addr) {
        var c = disc && disc.controllers.filter(function (x) { return x.address === addr; })[0];
        return c ? (c.description ? c.description + ' (' + addr + ')' : addr) : addr;
    }
    function defaultPower() {
        return { type: 'none', host: '', channel: 0, switchId: '', topic: '', onPayload: 'ON', offPayload: 'OFF', entity: '', onUrl: '', offUrl: '', method: 'GET',
            pjlink: { enabled: false, host: '', password: '', cooldownSec: 90 }, warmupSec: 60 };
    }
    var POWER_TYPES = [['none', 'No smart plug'], ['shelly2', 'Shelly (Plus, Pro, Gen 2 and newer)'], ['shelly1', 'Shelly (Gen 1)'], ['tasmota', 'Tasmota'],
        ['esphome', 'ESPHome'], ['mqtt', 'MQTT message (Zigbee2MQTT, Tasmota\u2026)'], ['ha', 'Home Assistant switch'], ['url', 'Custom web addresses']];
    function powerOn(e) { return e.power && (e.power.type !== 'none' || (e.power.pjlink && e.power.pjlink.enabled)); }
    function powerEditor(e, rerender) {
        e.power = Object.assign(defaultPower(), e.power || {});
        e.power.pjlink = Object.assign(defaultPower().pjlink, e.power.pjlink || {});
        var p = e.power, pj = p.pjlink, rows = [];
        var ty = select(p, 'type', POWER_TYPES);
        ty.addEventListener('change', function () {
            if (p.type === 'tasmota' && !p.channel) { p.channel = 1; }
            if ((p.type === 'shelly1' || p.type === 'shelly2') && p.channel > 7) { p.channel = 0; }
            if (p.type === 'esphome' && !p.switchId) { p.switchId = 'relay'; }
            rerender();
        });
        rows.push(field('Smart plug', ty));
        if (p.type === 'shelly1' || p.type === 'shelly2' || p.type === 'tasmota' || p.type === 'esphome') {
            rows.push(field('Plug address', input(p, 'host', 'text', { maxlength: 253, placeholder: '192.168.1.50' })));
            if (p.type === 'esphome') {
                rows.push(field('Switch ID', input(p, 'switchId', 'text', { maxlength: 64, placeholder: 'relay' }), 'The switch\u2019s id in its ESPHome config (web server needed).'));
            } else {
                rows.push(field(p.type === 'tasmota' ? 'Relay (1 = first)' : 'Channel (0 = first)', input(p, 'channel', 'number', { min: p.type === 'tasmota' ? 1 : 0, max: 8 })));
            }
        } else if (p.type === 'mqtt') {
            rows.push(field('Topic', input(p, 'topic', 'text', { maxlength: 200, placeholder: 'zigbee2mqtt/Projector plug/set' }), 'Sent through FPP\u2019s MQTT connection.'));
            rows.push(field('Message for on', input(p, 'onPayload', 'text', { maxlength: 100 })));
            rows.push(field('Message for off', input(p, 'offPayload', 'text', { maxlength: 100 }), 'Zigbee2MQTT: {"state":"OFF"}; Tasmota (cmnd/\u2026/POWER): OFF'));
        } else if (p.type === 'ha') {
            rows.push(field('Switch entity', input(p, 'entity', 'text', { maxlength: 100, placeholder: 'switch.projector_plug' })));
            if (!cfg.haUrl || !cfg.haToken) {
                rows.push(el('div', { class: 'col-12 small text-warning-emphasis' }, [el('i', { class: 'fas fa-exclamation-triangle me-1' }),
                    'Add your Home Assistant address and token under ',
                    el('a', { href: '#settings', text: 'Settings \u2192 Home Assistant connection', on: { click: function (ev) { ev.preventDefault(); showTab('settings'); } } }), ' first.']));
            }
        } else if (p.type === 'url') {
            rows.push(field('Address to turn on', input(p, 'onUrl', 'url', { maxlength: 300 })));
            rows.push(field('Address to turn off', input(p, 'offUrl', 'url', { maxlength: 300 })));
            rows.push(field('Send as', select(p, 'method', [['GET', 'GET'], ['POST', 'POST']])));
        }
        var pjc = check(pj, 'enabled', 'It\u2019s a projector: switch it off over the network first (PJLink)');
        pjc.querySelector('input').addEventListener('change', rerender);
        rows.push(el('div', { class: 'col-12' }, [pjc, el('div', { class: 'form-text', text: 'Recommended for lamp projectors: the fan keeps cooling the lamp after it switches off, so B-Mode waits before cutting the power. Most networked projectors support PJLink; turn it on in the projector\u2019s network settings.' })]));
        if (pj.enabled) {
            rows.push(field('Projector address', input(pj, 'host', 'text', { maxlength: 253, placeholder: '192.168.1.51' })));
            rows.push(field('PJLink password', input(pj, 'password', 'password', { maxlength: 32, autocomplete: 'off' }), 'Blank if it has none.'));
            if (p.type !== 'none') { rows.push(field('Cool-down before cutting power (s)', input(pj, 'cooldownSec', 'number', { min: 0, max: 900 }), 'Check the manual; 60 to 120 seconds is typical.')); }
        }
        if (powerOn(e)) {
            rows.push(field('Warm-up before a show (s)', input(p, 'warmupSec', 'number', { min: 0, max: 900 }), 'Turns it on this long before a scheduled show starts.'));
            var res = el('div', { class: 'small mt-1', 'aria-live': 'polite' });
            var go = function (a) {
                res.textContent = 'Working\u2026';
                whenSaved(function () {
                    $.ajax({ url: API + 'power/' + encodeURIComponent(e.id) + '/' + a, method: 'POST', dataType: 'json', timeout: 35000 })
                        .done(function (x) {
                            res.textContent = x.error ? 'Didn\u2019t work: ' + x.error
                                : [x.plug ? 'Plug ' + x.plug + '.' : '', x.projector ? 'Projector ' + x.projector + '.' : ''].join(' ').trim() || 'Done.';
                        }).fail(function (x) { res.textContent = 'Failed (HTTP ' + x.status + ')'; });
                });
            };
            rows.push(el('div', { class: 'col-12' }, [el('div', { class: 'd-flex flex-wrap gap-2' }, [
                el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', on: { click: function () { go('off'); } } }, ['Turn off']),
                el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', on: { click: function () { go('on'); } } }, ['Turn on']),
                pj.enabled ? el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', on: { click: function () { go('check'); } } }, ['Check projector']) : null]),
                el('div', { class: 'form-text', text: 'Works right away, even during a show. Turn off with PJLink only tells the projector to switch off; the plug stays on during a test.' }), res]));
        }
        return rows;
    }
    // A full-width row on an element card: icon, title, what's set up, and the editor when opened.
    function optionRow(key, icon, title, status, on, body) {
        var d = el('details', { class: 'fppBM-opt border rounded mt-2' + (on ? ' fppBM-on' : ''), 'data-key': key });
        d.open = !!openState[key];
        d.appendChild(el('summary', { class: 'd-flex align-items-center gap-2' }, [
            el('span', { class: 'fppBM-optIcon' }, [el('i', { class: 'fas ' + icon })]),
            el('span', { class: 'me-auto', style: 'min-width:0' }, [el('span', { class: 'fw-semibold d-block', text: title }),
                el('span', { class: 'small text-body-secondary d-block text-break', text: status })]),
            el('i', { class: 'fas fa-chevron-right fppBM-chev text-body-secondary' })]));
        d.appendChild(el('div', { class: 'p-2' }, body));
        d.addEventListener('toggle', function () { openState[key] = d.open; saveOpen(); });
        return d;
    }
    function powerStatus(e) {
        if (!powerOn(e)) { return 'Not set up \u2014 switch a smart plug off while it\u2019s out, and on when it\u2019s back'; }
        var p = e.power, lab = (POWER_TYPES.filter(function (t) { return t[0] === p.type; })[0] || ['', ''])[1], bits = [];
        if (p.type !== 'none') {
            var where = p.host || p.entity || p.topic || (p.type === 'url' ? 'custom addresses' : '');
            bits.push(lab.replace(/ \(.*\)$/, '') + (where ? ' ' + where : ''));
        }
        if (p.pjlink && p.pjlink.enabled) { bits.push('PJLink projector' + (p.type !== 'none' ? ', ' + p.pjlink.cooldownSec + ' s cool-down' : '')); }
        return bits.join(' \u00b7 ');
    }
    function newElement(o) {
        var e = Object.assign({ id: 'e' + Date.now().toString(36) + Math.random().toString(36).slice(2, 5), name: 'New element', kind: 'custom',
            models: [], host: { type: 'none' },
            health: { enabled: true, action: 'ask', actionChosen: false, askTimeoutMin: 15, askAutoSwitch: false, clearMinutes: 5, onClear: 'auto' },
            onOut: { switch: true, blackout: true, blackoutNow: false, allModels: true, offPresets: [], onPresets: [] },
            power: defaultPower() }, o || {});
        setOutMode(e, defaultOutMode(e));
        if (e.kind === 'item') { e.health.enabled = false; }
        return e;
    }
    // The tag shown on an element: what it is, worked out from how B-Mode knows it.
    function fppMode(e) {
        var rs = last && last.state && last.state.rules && last.state.rules['health-' + e.id];
        var m = rs && rs.value && String(rs.value).match(/\b(remote|player|master|bridge)\b/i);
        if (m) { return /remote/i.test(m[1]) ? 'remote' : /bridge/i.test(m[1]) ? 'bridge' : 'player'; }
        return e.host.mode || 'remote';
    }
    function tagOf(e) {
        var n = (e.models || []).length;
        if (e.kind === 'controller') { return { label: 'Controller', cls: 'text-bg-info', tip: 'Controller: FPP sends it light data (from FPP\u2019s channel outputs).' }; }
        if (e.host && e.host.type === 'fpp_remote') {
            var md = fppMode(e);
            if (md === 'bridge') { return { label: 'Bridge', cls: 'text-bg-secondary', tip: 'Bridge: an FPP in bridge mode that gets its light data from this one. To black out its lights, add it as a controller too.' }; }
            return md === 'player'
                ? { label: 'Player', cls: 'bg-primary-subtle text-primary-emphasis border border-primary-subtle', tip: 'Player: another FPP running its own show (found through MultiSync).' }
                : { label: 'Remote', cls: 'text-bg-primary', tip: 'Remote: an FPP in remote mode, playing its own copy of the show in sync with this one.' };
        }
        if (e.host && e.host.type === 'wled') { return { label: 'WLED', cls: 'bg-info-subtle text-info-emphasis border border-info-subtle', tip: 'WLED: a WLED device FPP has found.' }; }
        if (e.kind === 'item' || (e.kind === 'custom' && (!e.host || e.host.type === 'none') && n)) {
            return { label: n > 1 ? 'Models' : 'Model', cls: 'text-bg-secondary', tip: (n > 1 ? 'Models: FPP models picked together.' : 'Model: an FPP model.') + (n ? '' : ' (No models linked yet.)') };
        }
        return { label: 'Custom', cls: 'text-bg-light border', tip: 'Custom: something FPP doesn\u2019t know about, checked its own way.' };
    }
    function elementHealth(id) {
        var rs = last && last.state && last.state.rules && last.state.rules['health-' + id];
        if (!rs) { return null; }
        if (rs.starting) { return 'starting up (waiting for it to boot)'; }
        if (rs.error) { return 'check error: ' + rs.error; }
        return (rs.tripped ? 'OFFLINE' : 'online') + (rs.value ? ' \u00b7 ' + rs.value : '') + (rs.lastCheck ? ' \u00b7 ' + hhmm(rs.lastCheck) : '');
    }

    function modelPicker(e, rerender) {
        var box = el('div', {});
        var list = el('div', { class: 'd-flex flex-wrap gap-1 mb-1' });
        e.models.forEach(function (m, i) {
            var missing = disc && !disc.models.some(function (x) { return x.name === m; });
            list.appendChild(el('span', { class: 'badge rounded-pill border d-inline-flex align-items-center gap-1 ' + (missing ? 'text-bg-warning' : 'bg-body-tertiary text-body'),
                title: missing ? 'Not found in FPP\u2019s models' : '' }, [el('span', { text: m + (missing ? ' (missing)' : '') }),
                el('button', { type: 'button', class: 'btn-close', 'aria-label': 'Remove ' + m, style: 'font-size:.55rem',
                    on: { click: function () { e.models.splice(i, 1); markDirty(); rerender(); } } })]));
        });
        if (!e.models.length) { list.appendChild(el('span', { class: 'small text-body-secondary', text: 'none' })); }
        var add = el('select', { class: 'form-select form-select-sm' });
        add.appendChild(opt('', disc ? '+ add an FPP model\u2026' : 'Loading models\u2026'));
        (disc ? disc.models : []).forEach(function (m) { if (e.models.indexOf(m.name) < 0) { add.appendChild(opt(m.name)); } });
        add.addEventListener('change', function () { if (add.value) { e.models.push(add.value); markDirty(); rerender(); } });
        box.appendChild(list);
        box.appendChild(add);
        return box;
    }

    function hostEditor(e, rerender) {
        var h = e.host, rows = [];
        var t = select(h, 'type', HOST_TYPES);
        t.addEventListener('change', rerender);
        rows.push(field('Hardware (how to reach it)', t));
        if (h.type === 'http') {
            rows.push(field('URL', input(h, 'url', 'url', { placeholder: 'http://192.168.1.20:8000/health' }), 'A page that only answers when the software is running is best.'));
            if (h.expectStatus === undefined) { h.expectStatus = 200; }
            rows.push(field('Expected status', input(h, 'expectStatus', 'number', { min: 100, max: 599 })));
        } else if (h.type !== 'none') {
            var addr = el('input', { class: 'form-control form-control-sm', type: 'text', maxlength: 253 });
            addr.value = h.address || '';
            addr.addEventListener('input', function () { h.address = addr.value.trim(); markDirty(); });
            if (h.type === 'fpp_output' && disc) {
                var dl = 'fppBM_ctl_' + e.id;
                addr.setAttribute('list', dl);
                var d = el('datalist', { id: dl });
                disc.controllers.forEach(function (c) { d.appendChild(opt(c.address, c.description || c.address)); });
                rows.push(field('Controller address', el('div', {}, [addr, d]), h.address ? controllerLabel(h.address) : 'From FPP\u2019s output setup'));
            } else {
                rows.push(field(h.type === 'fpp_remote' ? 'FPP player address' : h.type === 'wled' ? 'WLED address' : 'Address', addr));
            }
            if (h.type === 'tcp') { if (h.port === undefined) { h.port = 80; } rows.push(field('Port', input(h, 'port', 'number', { min: 1, max: 65535 }))); }
            if (h.type === 'fpp_output' && disc && h.address && !disc.controllers.some(function (c) { return c.address === h.address; })) {
                rows.push(el('div', { class: 'col-12 small text-warning-emphasis', text: 'This address is not one of FPP\u2019s output controllers, so FPP isn\u2019t pinging it. Use \u201cPing an address\u201d instead.' }));
            }
        }
        // Suggest the controller an item's models live on.
        if (e.kind !== 'controller' && e.models.length && h.type === 'none') {
            var hosts = e.models.map(modelHost).filter(Boolean);
            if (hosts.length) {
                var a = hosts[0];
                rows.push(el('div', { class: 'col-12 small' }, ['Its models are on ' + controllerLabel(a) + '. ',
                    el('button', { type: 'button', class: 'btn btn-sm btn-link p-0', text: 'Check that controller',
                        on: { click: function () { e.host = { type: 'fpp_output', address: a }; markDirty(); rerender(); } } })]));
            }
        }
        return rows;
    }

    // Offline check settings (edited on the Triggers tab).
    // "What happens" choice, shared by offline checks and triggers.
    var ACT_OPTS = [['ask', 'Notify me and ask before taking it out'], ['auto', 'Take it out automatically, then notify me'], ['notify', 'Just notify me (leave it in)']];
    var ACT = { ask: 'Notify & ask', auto: 'Automatic', notify: 'Notify only' };
    function notifyChannels() {
        var ch = [];
        if (cfg.notifyMqtt && last && last.mqttConfigured) { ch.push('Home Assistant'); }
        if (cfg.notifyEmail && last && last.emailConfigured && (cfg.emailTo || last.emailDefaultTo)) { ch.push('email'); }
        return ch;
    }
    function actionHelp(o, what) {
        var ch = notifyChannels(), via = ch.join(' and ');
        var t;
        if (o.actionChosen === false) {
            t = 'Until you choose, B-Mode notifies you and asks before taking ' + what + ' out.';
        } else if (o.action === 'ask') {
            var viaAsk = ch.map(function (x) { return x === 'Home Assistant' ? 'Home Assistant (with Yes/No buttons)' : x; }).join(' and ');
            t = (ch.length ? 'B-Mode sends a notification to ' + viaAsk + ', and the question also appears on the Status tab.'
                           : 'No notifications are set up, so the question only appears on the Status tab.') +
                (o.askAutoSwitch ? ' If nobody answers within ' + o.askTimeoutMin + ' minutes, ' + what + (what === 'those elements' ? ' are' : ' is') + ' taken out anyway.'
                    : ' If nobody answers, nothing changes; you can still answer until the trigger clears or the show ends.');
        } else if (o.action === 'auto') {
            t = 'B-Mode takes ' + what + ' out straight away' + (ch.length ? ' and tells you by ' + via + '.' : '. No notifications are set up, so you\u2019ll only see it on the Status tab and in History.');
        } else {
            t = ch.length ? 'B-Mode tells you by ' + via + ' and leaves ' + what + ' in. You can take it out yourself from the Status tab.'
                          : 'No notifications are set up, so this only shows on the Status tab and in History.';
        }
        return el('div', { class: 'col-12' }, [el('div', { class: 'form-text mt-0', text: t }),
            !ch.length && o.actionChosen !== false ? el('button', { type: 'button', class: 'btn btn-sm btn-link p-0', 'data-goto': 'settings', text: 'Set up notifications' }) : null]);
    }
    function actionSelect(o, label, rerender) {
        var chosen = o.actionChosen !== false;
        var opts = (chosen ? [] : [['', 'Choose what to do\u2026']]).concat(ACT_OPTS);
        var sel = el('select', { class: 'form-select form-select-sm' + (chosen ? '' : ' border-warning') });
        opts.forEach(function (x) { sel.appendChild(opt(x[0], x[1], chosen ? o.action === x[0] : x[0] === '')); });
        sel.addEventListener('change', function () {
            if (!sel.value) { return; }
            o.action = sel.value; o.actionChosen = true;
            markDirty(true); rerender();
        });
        return field(label, sel);
    }
    function needsChoice() {
        return cfg.elements.filter(function (e) { return hasCheck(e) && e.health.actionChosen === false; }).length +
               cfg.rules.filter(function (r) { return r.enabled !== false && r.actionChosen === false; }).length;
    }

    // Offline check settings (edited on the Triggers tab).
    // "When it's out": black it out / switch playlists / switch only (stored as onOut.switch + onOut.blackout).
    var OUT_MODES = [
        ['black', 'Keep the playlist, black it out', 'The show keeps playing; only its pixels go dark. Pixels further down the same string keep their data.'],
        ['switch', 'Switch playlists, and black it out if needed', 'Plays a B-Mode playlist that leaves it out. If none does, its pixels are blacked out instead.'],
        ['switchOnly', 'Switch playlists, never black it out', 'Plays a B-Mode playlist that leaves it out. If none does, it keeps playing as normal.']];
    function outMode(e) { return !e.onOut.switch ? 'black' : (e.onOut.blackout ? 'switch' : 'switchOnly'); }
    function setOutMode(e, m) { e.onOut.switch = m !== 'black'; e.onOut.blackout = m !== 'switchOnly'; }
    function defaultOutMode(e) {
        if (e.host && e.host.type === 'fpp_remote') { return 'switchOnly'; }
        if (e.kind === 'controller') { return 'switch'; }
        if ((e.models || []).length) { return 'black'; }
        return 'switchOnly';
    }
    function outModeChoice(e, canBlack, isRemote, rerender) {
        var cur = outMode(e);
        if (!canBlack && cur !== 'switchOnly') { cur = 'switchOnly'; }
        var name = 'fppBM_om_' + (e.id || Math.random().toString(36).slice(2));
        var box = el('div', {});
        OUT_MODES.forEach(function (m) {
            var off = !canBlack && m[0] !== 'switchOnly';
            var id = name + '_' + m[0];
            var r = el('input', { class: 'form-check-input', type: 'radio', name: name, id: id, value: m[0] });
            r.checked = cur === m[0]; r.disabled = off;
            r.addEventListener('change', function () { setOutMode(e, m[0]); markDirty(true); rerender(); });
            box.appendChild(el('div', { class: 'form-check mb-1' }, [r, el('label', { class: 'form-check-label' + (off ? ' text-body-secondary' : ''), for: id }, [m[1],
                el('div', { class: 'small text-body-secondary', text: m[2] })])]));
        });
        if (isRemote) { box.appendChild(el('div', { class: 'small text-body-secondary', text: 'Its lights go dark with it. To darken it while it\u2019s still running (snow on a projector lens, say), add an extra action below, such as a smart plug or a command.' })); }
        else if (!canBlack) { box.appendChild(el('div', { class: 'small text-body-secondary', text: 'To black it out instead, link its FPP models.' })); }
        return box;
    }
    // A model is covered by its controller's check.
    function modelController(e) {
        if (e.kind !== 'item' || !e.host || e.host.type !== 'fpp_output' || !e.host.address) { return null; }
        return { address: e.host.address, element: controllerOf(e) };
    }
    function watchController(address, after) {
        var known = disc && disc.controllers.filter(function (c) { return c.address === address; })[0];
        var ne = makeController(known || { address: address, description: '', models: [] });
        cfg.elements.push(ne);
        markDirty(true);
        renderAll();
        if (after) { after(ne); }
        return ne;
    }
    function modelLine(e) {
        var mc = modelController(e);
        if (!mc) { return null; }
        var ce = mc.element;
        return el('div', { class: 'd-flex flex-wrap align-items-center gap-2 bg-body-tertiary rounded px-2 py-1 mt-2 small' }, [
            el('span', { class: 'flex-grow-1', style: 'min-width:12rem' }, [el('i', { class: 'fas fa-plug me-1' }), 'On controller ' + (ce ? ce.name : controllerLabel(mc.address)) + ' (from FPP) \u00b7 ' + (ce && ce.health.enabled ? 'watched by its check' : (ce ? 'its check is off' : 'not watched'))]),
            !ce ? el('button', { type: 'button', class: 'btn btn-sm btn-link p-0 ms-auto', text: 'Watch that controller', on: { click: function () { watchController(mc.address, function (ne) { editCheck(ne); }); } } })
                : el('button', { type: 'button', class: 'btn btn-sm btn-link p-0 ms-auto', text: 'Triggers', on: { click: function () { editCheck(ce); } } })]);
    }

    function healthEditor(e, rerender) {
        var hl = e.health, rows = [];
        rows.push(actionSelect(hl, 'When it goes offline', rerender));
        rows.push(actionHelp(hl, 'it'));
        if (hl.actionChosen === false) { return rows; }
        if (hl.action === 'ask') {
            var aa = check(hl, 'askAutoSwitch', 'If there is no answer, take it out anyway');
            aa.querySelector('input').addEventListener('change', rerender);
            rows.push(el('div', { class: 'col-12 col-md-6 col-xl-4 d-flex align-items-end' }, [aa]));
            if (hl.askAutoSwitch) {
                var wt = input(hl, 'askTimeoutMin', 'number', { min: 1, max: 240 });
                wt.addEventListener('change', rerender);
                rows.push(field('Take it out after waiting (min)', wt));
            }
        }
        if (hl.action !== 'notify') {
            rows.push(field('Must be back online for (min)', input(hl, 'clearMinutes', 'number', { min: 0, max: 240 })));
            rows.push(field('When it\u2019s back', select(hl, 'onClear', [['auto', 'Bring it back automatically'], ['ask', 'Ask me first'], ['stay', 'Keep it out until I bring it back']])));
        }
        return rows;
    }
    function checkLine(e) {
        if (!e.host || e.host.type === 'none') { return null; }
        var hv = elementHealth(e.id);
        var c = controllerOf(e);
        var txt = e.health.enabled ? 'Offline check: on \u00b7 ' + (e.health.actionChosen === false ? 'choose what happens' : (ACT[e.health.action] || e.health.action))
            : (c && c.health.enabled ? 'Offline check: uses ' + c.name + '\u2019s check' : 'Offline check: off');
        return el('div', { class: 'd-flex flex-wrap align-items-center gap-2 bg-body-tertiary rounded px-2 py-1 mt-2 small' }, [
            el('i', { class: 'fas fa-plug' }),
            el('span', { text: txt }),
            e.health.enabled ? el('span', { class: hv && hv.indexOf('OFFLINE') === 0 ? 'text-danger' : 'text-body-secondary', 'data-health': e.id, text: hv || 'not checked yet' }) : null,
            el('button', { type: 'button', class: 'btn btn-sm btn-link p-0 ms-auto', on: { click: function () { editCheck(e); } } }, ['Triggers ', el('i', { class: 'fas fa-arrow-right' })])]);
    }

    function renderElements() {
        var box = document.getElementById('fppBM_elements');
        box.textContent = '';
        // Items sit inside their controller's card; folding the controller folds them.
        var cardOf = {};
        cfg.elements.forEach(function (e, idx) {
            var card = null;
            cardOf[e.id || ('#' + idx)] = function () { return card; };
            function rerender() { var fresh = build(true); card.replaceWith(fresh); card = fresh; }
            function build(keepOpen) {
                var c = el('div', {});
                var k = tagOf(e);
                var key = itemKey('el:', e);
                var hs = elementHealth(e.id);
                var hosted = e.kind === 'controller' ? cfg.elements.filter(function (x) { return controllerOf(x) === e; }) : [];
                var oo = e.onOut;
                if (oo.allModels === undefined) { oo.allModels = true; }
                var nameText = el('strong', { text: e.name || 'New element' });
                var nameIn = input(e, 'name', 'text', { maxlength: 48 });
                nameIn.addEventListener('input', function () { nameText.textContent = e.name || 'New element'; });
                var isCtl = e.kind === 'controller' && e.host.type === 'fpp_output';
                var live = isCtl && disc ? (disc.controllers.filter(function (x) { return x.address === e.host.address; })[0] || { models: [] }).models : null;
                var facts = [];
                if (hosted.length) { facts.push(hosted.length + ' item' + (hosted.length > 1 ? 's' : '')); }
                if (isCtl && oo.allModels) { facts.push(live ? 'all ' + live.length + ' models' : 'all its models'); }
                else if (e.models.length && e.host.type !== 'fpp_remote') { facts.push(e.models.length + ' model' + (e.models.length > 1 ? 's' : '')); }
                else if (e.kind === 'item') { facts.push('no models'); }
                if (e.kind === 'item') { var mc0 = modelController(e); if (mc0) { facts.push(mc0.element && mc0.element.health.enabled ? 'watched via controller' : 'not watched'); } }
                else if (e.host.type !== 'none') { facts.push(e.health.enabled ? 'checked' : 'check off'); }
                if (powerOn(e)) { facts.push(e.power.type !== 'none' ? 'smart plug' : 'PJLink'); }
                var by = takenOutBy(e);
                c.appendChild(el('div', { class: 'small text-body-secondary mb-2' }, [el('span', { class: 'badge me-1 ' + k.cls, text: k.label }), k.tip]));
                c.appendChild(el('div', { class: 'row g-2 mb-2' }, [field('Name', nameIn)]));
                var isRemote = e.host.type === 'fpp_remote';
                if (isRemote) { oo.blackout = false; }
                var canBlack = isCtl || (!isRemote && e.models.length > 0);
                c.appendChild(el('div', { class: 'row g-2' }, [
                    isRemote ? el('div', { class: 'col-12 col-lg-6 small text-body-secondary' }, [el('div', { class: 'form-label small mb-0 text-body', text: 'Lights' }),
                        'A remote player drives its own lights, so you don\u2019t need to link models here.'])
                    : el('div', { class: 'col-12 col-lg-6' }, [el('label', { class: 'form-label small mb-0', text: isCtl ? 'Extra models (beyond the ones on this controller)' : 'Lights (FPP models)' }), modelPicker(e, rerender),
                        isCtl && oo.allModels ? el('div', { class: 'form-text', text: live ? ('On this controller now: ' + (live.length ? live.join(', ') : 'none found')) :
                            'Looked up from FPP\u2019s channel outputs each time it goes out.' }) : null]),
                    el('div', { class: 'col-12 col-lg-6' }, [el('div', { class: 'small mb-1', text: 'When it\u2019s out' }),
                        outModeChoice(e, canBlack, isRemote, rerender),
                        isCtl && oo.blackout ? check(oo, 'allModels', 'Include every model on this controller (from FPP, kept up to date)') : null,
                        canBlack && oo.blackout ? check(oo, 'blackoutNow', 'Black out right away, instead of at the end of the song') : null])
                ]));
                var ml = modelLine(e);
                if (ml) { c.appendChild(ml); }
                else {
                    c.appendChild(el('div', { class: 'row g-2 mt-1' }, hostEditor(e, rerender)));
                    var cl = checkLine(e);
                    if (cl) { c.appendChild(cl); }
                }
                c.appendChild(el('div', { class: 'small fw-semibold mt-3', text: 'More options' }));
                c.appendChild(optionRow('opt:' + e.id + ':power', 'fa-plug', 'Power: smart plug or projector', powerStatus(e), powerOn(e), [
                    el('p', { class: 'small text-body-secondary mb-2', text: 'Off while this element is out and on again when it comes back, switching on during the last song so it\u2019s warmed up. Outside show times B-Mode leaves it alone.' }),
                    el('div', { class: 'row g-2' }, powerEditor(e, rerender))]));
                var nPre = oo.offPresets.length + oo.onPresets.length;
                var preRow = optionRow('opt:' + e.id + ':presets', 'fa-bolt', 'Extra actions (Command Presets)',
                    nPre ? [oo.offPresets.length ? oo.offPresets.length + ' when it goes out' : '', oo.onPresets.length ? oo.onPresets.length + ' when it comes back' : ''].filter(Boolean).join(' \u00b7 ')
                        : 'None \u2014 run FPP Command Presets when it goes out or comes back', nPre > 0, [
                    el('div', { class: 'row g-2' }, [
                        field('When it goes out, also run', chips(oo.offPresets, function () { markDirty(); rerender(); }), 'e.g. a relay or port power'),
                        field('When it comes back, run', chips(oo.onPresets, function () { markDirty(); rerender(); }))])]);
                c.appendChild(preRow);
                var d = collapsible(key, [
                    el('span', { class: 'badge ' + k.cls, text: k.label, title: k.tip }), nameText,
                    el('span', { class: 'small text-body-secondary', text: facts.join(' \u00b7 ') }),
                    hs ? el('span', { class: 'small ' + (hs.indexOf('OFFLINE') === 0 ? 'text-danger' : 'text-body-secondary'), 'data-health': e.id, text: hs }) : null,
                    removeBtn('Remove ' + (e.name || 'element'), function () { removeItem('elements', idx, e.name || 'element', renderAll); }),
                    by.length ? el('span', { class: 'small text-body-secondary w-100', style: 'padding-left:1.5rem', text: 'Taken out by: ' + by.join(', ') }) : null
                ], [c], !e._saved);
                if (keepOpen) { d.open = true; }
                if (hosted.length) {
                    var grp = el('div', { class: 'mt-3 ms-1 ps-2 border-start border-2', 'data-group': e.id }, [
                        el('div', { class: 'small text-body-secondary mb-1', text: 'On this controller (they go out with it):' })]);
                    hosted.forEach(function (x) { var get = cardOf[x.id]; var cc = get && get(); if (cc) { grp.appendChild(cc); } });
                    d.lastChild.appendChild(grp);
                }
                return d;
            }
            card = build(false);
        });
        cfg.elements.forEach(function (e, idx) {
            var card = cardOf[e.id || ('#' + idx)]();
            var parent = controllerOf(e);
            if (parent && parent.id) {
                var grp = box.querySelector('[data-group="' + parent.id + '"]');
                var pcard = cardOf[parent.id] && cardOf[parent.id]();
                if (!grp && pcard) { grp = pcard.querySelector('[data-group="' + parent.id + '"]'); }
                if (grp) { grp.appendChild(card); return; }
            }
            box.appendChild(card);
        });
        if (!cfg.elements.length) { box.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'No elements yet. Start with \u201cAdd from FPP\u201d.' })); }
        $('#fppBM_countElements').text(cfg.elements.length || '');
        $('#fppBM_subCountElements').text(cfg.elements.length || '0');
    }

    function renderDiscover() {
        var box = document.getElementById('fppBM_discover');
        box.textContent = '';
        if (!disc) { box.appendChild(el('p', { class: 'small mb-0', text: 'Asking FPP\u2026' })); return; }
        var have = function (pred) { return cfg.elements.some(pred); };
        function addBtn(added, make) {
            return el('button', { type: 'button', class: 'btn btn-sm ' + (added ? 'btn-outline-secondary' : 'btn-outline-primary'), text: added ? 'Added' : 'Add',
                on: { click: function () { if (!added) { var ne = make(); cfg.elements.push(ne); noteAdded(ne.name); markDirty(); renderAll(); renderDiscover(); } } } });
        }
        function section(title, help, rows) {
            box.appendChild(el('h3', { class: 'h6 mt-2 mb-1', text: title }));
            if (help) { box.appendChild(el('div', { class: 'small text-body-secondary mb-1', text: help })); }
            var t = el('div', { class: 'table-responsive' }, [el('table', { class: 'table table-sm mb-2' }, [el('tbody', {}, rows)])]);
            box.appendChild(t);
            if (!rows.length) { box.appendChild(el('div', { class: 'small text-body-secondary mb-2', text: 'None found.' })); }
        }
        box.appendChild(el('div', { class: 'd-flex justify-content-between align-items-center' }, [
            el('strong', { text: 'Add from FPP' }),
            el('button', { type: 'button', class: 'btn-close', 'aria-label': 'Close', on: { click: function () { box.classList.add('d-none'); } } })]));
        section('Controllers', 'From FPP\u2019s E1.31 / DDP / Art-Net outputs. FPP already pings these.', disc.controllers.map(function (c) {
            var added = have(function (e) { return e.kind === 'controller' && e.host.address === c.address; });
            return el('tr', {}, [el('td', { text: (c.description || c.address) }), el('td', { class: 'small text-body-secondary', text: c.address + ' \u00b7 ' + c.models.length + ' model(s)' }),
                el('td', { class: 'text-end' }, [addBtn(added, function () { return makeController(c); })])]);
        }));
        var filter = el('input', { class: 'form-control form-control-sm mb-1', type: 'search', placeholder: 'Filter models\u2026', 'aria-label': 'Filter models' });
        box.appendChild(el('h3', { class: 'h6 mt-2 mb-1', text: 'Models' }));
        box.appendChild(el('div', { class: 'small text-body-secondary mb-1', text: 'Add the props that may need to sit out, not every model.' }));
        box.appendChild(filter);
        var mt = el('tbody', {});
        box.appendChild(el('div', { class: 'table-responsive', style: 'max-height:16rem;overflow:auto' }, [el('table', { class: 'table table-sm mb-2' }, [mt])]));
        function renderModels() {
            mt.textContent = '';
            var q = filter.value.toLowerCase();
            disc.models.filter(function (m) { return !q || m.name.toLowerCase().indexOf(q) >= 0; }).forEach(function (m) {
                var added = have(function (e) { return e.kind === 'item' && e.models.length === 1 && e.models[0] === m.name; });
                mt.appendChild(el('tr', {}, [el('td', { text: m.name }), el('td', { class: 'small text-body-secondary', text: m.controller ? 'on ' + controllerLabel(m.controller) : 'controller unknown' }),
                    el('td', { class: 'text-end' }, [addBtn(added, function () { return makeModel(m); })])]));
            });
        }
        filter.addEventListener('input', renderModels);
        renderModels();
        section('Other devices on the network', 'Found by FPP\u2019s MultiSync discovery.', disc.remotes.map(function (r) {
            var added = have(function (e) { return e.host.address === r.address; });
            return el('tr', {}, [el('td', { text: r.hostname || r.address }), el('td', { class: 'small text-body-secondary', text: (r.type || '') + ' \u00b7 ' + r.address }),
                el('td', { class: 'text-end' }, [addBtn(added, function () { return makeRemote(r); })])]);
        }));
        (disc.errors || []).forEach(function (er) { box.appendChild(el('div', { class: 'small text-warning-emphasis', text: 'Could not read ' + er })); });
    }

    function loadDiscovery(show) {
        return $.ajax({ url: API + 'discover', dataType: 'json', timeout: 35000 }).done(function (d) {
            disc = d && !d.error ? d : { models: [], controllers: [], remotes: [], errors: [d && d.error || 'unknown error'] };
            if (cfg) { renderElements(); }
            if (show) { renderDiscover(); }
        });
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
            var title = el('strong', { text: sh.aMode || 'New show' });
            var aSel = playlistSelect(sh, 'aMode');
            aSel.addEventListener('change', function () { title.textContent = sh.aMode || 'New show'; });
            var n = sh.bModes.length;
            box.appendChild(collapsible(itemKey('show:', sh), [
                title,
                el('span', { class: 'small text-body-secondary', text: n + ' B-Mode playlist' + (n === 1 ? '' : 's') }),
                removeBtn('Remove show ' + (sh.aMode || ''), function () { removeItem('shows', idx, sh.aMode || 'show', renderShows); })
            ], [
                el('div', { class: 'row g-2' }, [el('div', { class: 'col-12 col-md-6' }, [el('label', { class: 'form-label small mb-0', text: 'A-Mode playlist (your normal show)' }), aSel])]),
                bm,
                el('div', { class: 'mt-2' }, [
                    el('button', { type: 'button', class: 'btn btn-sm btn-outline-primary', on: { click: function () { sh.bModes.push({ playlist: '', omits: [] }); openState[itemKey('show:', sh)] = true; renderShows(); markDirty(); } } },
                        [el('i', { class: 'fas fa-plus' }), ' Add B-Mode playlist'])])
            ], !sh._saved));
        });
        if (!cfg.shows.length) { box.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'No shows yet.' })); }
        $('#fppBM_countShows').text(cfg.shows.length || '');
        $('#fppBM_subCountShows').text(cfg.shows.length || '0');
    }

    function tempParams(r) {
        var p = r.params, out = [], low = r.type === 'temp_low', u = tempU();
        var rer = function () { openState[itemKey('rule:', r)] = true; renderRules(); };
        if (p.enter === undefined) { var d = tempDefaults(r.type); p.enter = d[0]; p.exit = d[1]; }
        if (!p.source) { p.source = 'forecast'; }
        if (!p.sensor) { p.sensor = { type: 'mqtt', unit: (cfg && cfg.tempUnit) || 'F', topic: '', url: '', path: '', entity: '', host: '', label: '' }; }
        if (p.fallback === undefined) { p.fallback = true; }
        if (!p.staleMin) { p.staleMin = 15; }
        out.push(field((low ? 'Triggers at or below (' : 'Triggers at or above (') + u + ')', input(p, 'enter', 'number', { step: 'any' })));
        out.push(field((low ? 'Clears above (' : 'Clears below (') + u + ')', input(p, 'exit', 'number', { step: 'any' }),
            'A few degrees of margin so it doesn\u2019t flip back and forth.'));
        var src = select(p, 'source', [['forecast', 'The forecast'], ['sensor', 'A sensor (for example in the projector box)']]);
        src.addEventListener('change', rer);
        out.push(field('Temperature from', src, p.source === 'forecast'
            ? (low ? 'Coldest' : 'Hottest') + ' hour in the forecast during the show window.' : 'The current reading, checked while the show runs.'));
        if (p.source !== 'sensor') { return out; }
        var sn = p.sensor;
        var st = select(sn, 'type', SENSOR_TYPES);
        st.addEventListener('change', function () { if (sn.type === 'fpp') { sn.unit = 'C'; } rer(); });
        out.push(field('Sensor', st));
        var unitSel = function () { return field('Sensor reports in', select(sn, 'unit', [['F', '\u00b0F'], ['C', '\u00b0C']])); };
        if (sn.type === 'mqtt') {
            var mq = !!(last && last.mqttConfigured);
            out.push(field('Topic', input(sn, 'topic', 'text', { maxlength: 200, placeholder: 'zigbee2mqtt/Projector box' }),
                mq ? 'Uses the MQTT broker in FPP\u2019s settings.' : null));
            if (!mq) {
                out.push(el('div', { class: 'col-12 small text-warning-emphasis' }, [el('i', { class: 'fas fa-exclamation-triangle me-1' }),
                    'FPP isn\u2019t connected to an MQTT broker yet. Set it up under ', el('a', { href: 'settings.php#settings-mqtt', text: 'FPP Settings \u2192 MQTT' }), '.']));
            }
            out.push(field('JSON field (optional)', input(sn, 'path', 'text', { maxlength: 100, placeholder: 'temperature' }),
                'Leave blank if the message is just the number, or for common names like temperature.'));
            out.push(unitSel());
            out.push(field('Reading is too old after (min)', input(p, 'staleMin', 'number', { min: 2, max: 240 })));
        } else if (sn.type === 'http') {
            out.push(field('Web address', input(sn, 'url', 'url', { maxlength: 300, placeholder: 'http://192.168.1.80/status' }),
                'Any local address that returns a number or JSON, such as a Shelly, Tasmota or ESPHome device.'));
            out.push(field('JSON field (optional)', input(sn, 'path', 'text', { maxlength: 100, placeholder: 'ext_temperature.0.tC' }),
                'Dots for nesting, numbers for lists. Leave blank for common names like temperature.'));
            out.push(unitSel());
        } else if (sn.type === 'ha') {
            out.push(field('Sensor entity', input(sn, 'entity', 'text', { maxlength: 100, placeholder: 'sensor.projector_box_temperature' }),
                'The unit comes from Home Assistant.'));
            if (!cfg.haUrl || !cfg.haToken) {
                out.push(el('div', { class: 'col-12 small text-warning-emphasis' }, [el('i', { class: 'fas fa-exclamation-triangle me-1' }),
                    'Add your Home Assistant address and token under ',
                    el('a', { href: '#settings', text: 'Settings \u2192 Home Assistant connection', on: { click: function (ev) { ev.preventDefault(); showTab('settings'); } } }), ' first.']));
            }
        } else if (sn.type === 'fpp') {
            var lab = input(sn, 'label', 'text', { maxlength: 64, placeholder: 'CPU', list: 'fppBM_sl_' + itemKey('rule:', r).replace(/\W/g, '') });
            var dl = el('datalist', { id: 'fppBM_sl_' + itemKey('rule:', r).replace(/\W/g, '') });
            var found = el('div', { class: 'form-text' });
            var find = el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary mt-1', text: 'Find sensors', on: { click: function () {
                found.textContent = 'Looking\u2026';
                $.getJSON(API + 'fppSensors', { host: sn.host || '' }).done(function (x) {
                    dl.textContent = '';
                    (x.sensors || []).forEach(function (o) { dl.appendChild(el('option', { value: o.label })); });
                    found.textContent = x.error ? 'Couldn\u2019t reach it: ' + x.error : ((x.sensors || []).length
                        ? 'Found: ' + x.sensors.map(function (o) { return o.label + ' (' + o.formatted + ')'; }).join(', ') + '. Pick one in the box above.'
                        : 'No temperature sensors reported. FPP lists the Pi\u2019s own temperature, and sensors such as a BME280 or DHT11 once set up.');
                }).fail(function () { found.textContent = 'Couldn\u2019t ask FPP.'; });
            } } });
            out.push(field('FPP address (blank = this player)', input(sn, 'host', 'text', { maxlength: 253, placeholder: 'e.g. 192.168.1.70' }),
                'Another FPP on the network, such as the Pi in the projector box.'));
            out.push(el('div', { class: 'col-12 col-md-6 col-xl-4' }, [el('label', { class: 'form-label small mb-0', text: 'Sensor name' }), lab, dl, find, found]));
        }
        var fb = check(p, 'fallback', 'If the sensor stops reporting, use the forecast');
        out.push(el('div', { class: 'col-12' }, [fb, el('div', { class: 'form-text', text: cfg.weatherEnabled ? 'You\u2019ll be notified when this happens.'
            : 'Forecasts are off (below), so without a reading this trigger just waits.' })]));
        return out;
    }
    function ruleParams(r) {
        var p = r.params, out = [];
        if (TEMP[r.type]) { return tempParams(r); }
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
        } else if (r.type === 'warning_text') {
            out.push(field('Warning contains', input(p, 'text', 'text', { maxlength: 128 }), 'e.g. eFuse, or a controller name'));
        }
        return out;
    }

    function ruleStatus(r) {
        var s = (last && last.state && last.state.rules && last.state.rules[r.id]) || null;
        if (!s) { return 'Not checked yet'; }
        var v = s.error && (s.value === null || s.value === undefined) ? 'Error: ' + s.error
            : (s.value === null || s.value === undefined ? '\u2014' : String(s.value) + (TEMP[r.type] ? tempU() : '')) + (s.error ? ' (' + s.error + ')' : '');
        return (s.tripped ? 'TRIGGERED' + (s.ack ? ' (handled)' : '') + ' \u00b7 ' : 'OK \u00b7 ') + v + (s.lastCheck ? ' \u00b7 ' + hhmm(s.lastCheck) : '');
    }

    var WHAT = { wind_gust: 'highest gust', wind_speed: 'highest sustained wind', rain_chance: 'highest chance of rain', snowfall: 'total snowfall',
        temp_low: 'coldest temperature', temp_high: 'hottest temperature' };
    function testText(r, x) {
        var u = TEMP[r.type] ? '\u00b0' + (x.unit || 'F') : (UNITS[r.type] ? (UNITS[r.type] === '%' ? '%' : ' ' + UNITS[r.type]) : ''), when = '';
        if (TEMP[r.type] && x.source === 'sensor' && x.value !== null && x.value !== undefined) {
            return (x.triggered ? 'Would trigger: ' : 'Would not trigger: ') + 'the sensor reads ' + x.value + u + '; this trigger fires at ' + x.enter + u +
                (r.type === 'temp_low' ? ' or colder.' : ' or hotter.');
        }
        if (x.window) { when = x.windowGuessed ? ' in the next 4 hours (no show scheduled soon)' : ' between ' + hhmm(x.window[0]) + ' and ' + hhmm(x.window[1]); }
        var t;
        if (x.triggered === null || x.triggered === undefined) { t = 'Could not tell'; }
        else if (x.enter !== null && x.enter !== undefined && x.value !== null && x.value !== undefined) {
            t = (x.triggered ? 'Would trigger: ' : 'Would not trigger: ') + 'forecast ' + (WHAT[r.type] || 'value') + ' is ' + x.value + u + when +
                '; this trigger fires at ' + x.enter + u + '.';
        } else {
            t = (x.triggered ? 'Would trigger' : 'Would not trigger') + (x.value !== null && x.value !== undefined && x.value !== '' ? ' (' + x.value + ')' : '') + '.';
        }
        return t + (x.error ? ' ' + x.error : '');
    }
    function renderRules() {
        var wxBox = document.getElementById('fppBM_rules'), warnBox = document.getElementById('fppBM_warnRules'), timeBox = document.getElementById('fppBM_timeRules');
        wxBox.textContent = ''; warnBox.textContent = ''; timeBox.textContent = '';
        var nWx = 0, nWarn = 0, nTime = 0;
        cfg.rules.forEach(function (r, idx) {
            var sec = ruleSec(r.type);
            var box = sec === 'warn' ? warnBox : (sec === 'time' ? timeBox : wxBox);
            if (sec === 'warn') { nWarn++; } else if (sec === 'time') { nTime++; } else { nWx++; }
            if (sec === 'time') { renderTimeRule(r, idx, box); return; }
            // The kind can change within its section (weather kinds, or FPP warning).
            var kinds = Object.keys(RULE_TYPES).filter(function (k) { return ruleSec(k) === sec; });
            var typeSel = select(r, 'type', kinds.map(function (k) { return [k, RULE_TYPES[k]]; }));
            var rkey = itemKey('rule:', r);
            typeSel.addEventListener('change', function () { r.params = {}; openState[rkey] = true; renderRules(); });
            var reRule = function () { openState[rkey] = true; renderRules(); };
            var isWx = r.type !== 'warning_text';
            var test = el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary' },
                [el('i', { class: 'fas ' + (TEMP[r.type] ? 'fa-thermometer-half' : (isWx ? 'fa-cloud-sun-rain' : 'fa-search')) }),
                    TEMP[r.type] && r.params.source === 'sensor' ? ' Check the temperature now' : (isWx ? ' Check the forecast now' : ' Check FPP\u2019s warnings now')]);
            var testHelp = el('div', { class: 'form-text mt-1', text: TEMP[r.type] && r.params.source === 'sensor'
                ? 'Reads the sensor now and tells you whether this trigger would fire. It doesn\u2019t switch anything or send a notification.'
                : isWx
                ? 'Looks up the forecast for tonight\u2019s show window and tells you whether this trigger would fire. It doesn\u2019t switch anything or send a notification (use \u201cSend test notification\u201d in Notifications for that).'
                : 'Looks at FPP\u2019s current warnings and tells you whether this trigger would fire. It doesn\u2019t switch anything or send a notification.' });
            var result = el('div', { class: 'small mt-1', 'aria-live': 'polite' });
            test.addEventListener('click', function () {
                if (held) { $.jGrowl('Your waiting changes aren\u2019t applied yet, so this checks the saved settings.', { themeState: 'warning' }); }
                result.textContent = isWx ? 'Getting the forecast\u2026' : 'Checking\u2026';
                whenSaved(function () { $.ajax({ url: API + 'check/' + encodeURIComponent(r.id), method: 'POST', dataType: 'json', timeout: 45000 })
                    .done(function (x) {
                        result.textContent = x.error && x.triggered === undefined ? x.error : testText(r, x);
                    }).fail(function (x) { result.textContent = 'Check failed (HTTP ' + x.status + ')'; }); });
            });
            var rTitle = el('strong', { text: r.name || 'New trigger' });
            var rName = input(r, 'name', 'text', { maxlength: 64 });
            rName.addEventListener('input', function () { rTitle.textContent = r.name || 'New trigger'; });
            var rows = [
                field('Name', rName),
                field('Trigger', typeSel)
            ].concat(ruleParams(r)).concat([
                el('div', { class: 'col-12' }, [el('div', { class: 'small mb-1', text: 'Takes out' }), elementChecks(r.elements, 'None ticked = all elements')]),
                actionSelect(r, 'When it happens', reRule),
                actionHelp(r, (r.elements || []).length === 1 ? 'that element' : 'those elements')
            ]);
            if (r.actionChosen !== false && r.action === 'ask') {
                var raa = check(r, 'askAutoSwitch', 'If there is no answer, take them out anyway');
                raa.querySelector('input').addEventListener('change', reRule);
                rows.push(el('div', { class: 'col-12 col-md-6 col-xl-4 d-flex align-items-end' }, [raa]));
                if (r.askAutoSwitch) {
                    var rwt = input(r, 'askTimeoutMin', 'number', { min: 1, max: 240 });
                    rwt.addEventListener('change', reRule);
                    rows.push(field('Take them out after waiting (min)', rwt));
                }
            }
            if (r.actionChosen !== false && r.action !== 'notify') {
                rows.push(field('Must stay clear for (min)', input(r, 'clearMinutes', 'number', { min: 0, max: 240 })));
                rows.push(field('When it clears', select(r, 'onClear', [['auto', 'Return automatically'], ['ask', 'Ask me before returning'], ['stay', 'Stay in B-Mode until I return it']])));
            }
            var actLabel = r.actionChosen === false ? 'choose what to do' : (ACT[r.action] || r.action);
            var sw = el('input', { class: 'form-check-input', type: 'checkbox', role: 'switch', 'aria-label': 'Use ' + (r.name || 'this trigger') });
            sw.checked = r.enabled !== false;
            sw.addEventListener('click', function (ev) { ev.stopPropagation(); });
            sw.addEventListener('change', function () { r.enabled = sw.checked; markDirty(true); renderRules(); });
            if (r.enabled === false) { rTitle.classList.add('text-body-secondary'); }
            box.appendChild(collapsible(rkey, [
                el('div', { class: 'form-check form-switch mb-0' }, [sw]),
                rTitle,
                r.actionChosen === false && r.enabled !== false ? el('span', { class: 'badge text-bg-warning', text: 'Choose what happens' }) : null,
                el('span', { class: 'small text-body-secondary', text: (RULE_TYPES[r.type] || r.type) + ' \u00b7 ' + actLabel + ' \u00b7 takes out ' +
                    ((r.elements || []).length ? r.elements.map(function (i) { var e = cfg.elements.filter(function (x) { return x.id === i; })[0]; return e ? e.name : i; }).join(', ') : 'everything') }),
                el('span', { class: 'small text-body-secondary text-break', 'data-rulestatus': r.id || '', text: r.id ? ruleStatus(r) : 'New' }),
                removeBtn('Remove ' + (r.name || 'trigger'), function () { removeItem('rules', idx, r.name || 'trigger', renderAll); })
            ], [
                r.enabled === false ? el('div', { class: 'small text-body-secondary mb-2', text: 'Off: B-Mode ignores this trigger until you switch it back on.' }) : null,
                el('div', { class: 'row g-2' }, rows),
                el('div', { class: 'mt-2' }, [test, testHelp, result])
            ], !r._saved));
        });
        if (!nWx) { wxBox.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'No weather triggers yet. Use Add to watch for wind, rain, snow or a weather alert.' })); }
        if (!nWarn) { warnBox.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'No FPP warning triggers yet.' })); }
        if (!nTime) { timeBox.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'No time triggers yet.' })); }
        $('#fppBM_countRules').text(nWx || '');
        $('#fppBM_countWarnings').text(nWarn || '');
        $('#fppBM_countTime').text(nTime || '');
    }
    function renderTimeRule(r, idx, box) {
        var rkey = itemKey('rule:', r);
        var rTitle = el('strong', { text: r.name || 'Quiet hours' });
        var rName = input(r, 'name', 'text', { maxlength: 64 });
        rName.addEventListener('input', function () { rTitle.textContent = r.name || 'Quiet hours'; });
        var nt = { on: r.quiet === false };
        var ntc = check(nt, 'on', 'Notify me when it starts and ends');
        ntc.querySelector('input').addEventListener('change', function () { r.quiet = !nt.on; markDirty(true); });
        var rows = [field('Name', rName)].concat(timeParams(r)).concat([
            el('div', { class: 'col-12' }, [el('div', { class: 'small mb-1', text: 'Takes out' }), elementChecks(r.elements, 'None ticked = all elements')]),
            el('div', { class: 'col-12' }, [ntc, el('div', { class: 'form-text', text: 'Each element does what it\u2019s set to when it\u2019s out (black it out or switch playlists), at the end of a song.' })])]);
        var tn = r.params && r.params.start ? timeTonight(r, Date.now()) : null;
        var skipRow = null;
        if (r.id && tn && tn.applies) {
            skipRow = el('div', { class: 'd-flex flex-wrap align-items-center gap-2 mt-2 pt-2 border-top' }, [
                el('span', { class: 'small text-body-secondary me-auto', text: tn.skipped ? 'Skipped tonight.' : (tn.active ? 'In effect now.' : 'Tonight: from ' + clock(r.params.start) + '.') }),
                el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', on: { click: function () { skipTonight(r, !tn.skipped, renderRules); } } },
                    [el('i', { class: 'fas ' + (tn.skipped ? 'fa-undo' : 'fa-moon') }), tn.skipped ? ' Undo skip' : ' Skip tonight'])]);
        } else if (r.id && tn) {
            skipRow = el('div', { class: 'small text-body-secondary mt-2 pt-2 border-top', text: 'Not tonight (' + tn.why + ').' });
        }
        var sw = el('input', { class: 'form-check-input', type: 'checkbox', role: 'switch', 'aria-label': 'Use ' + (r.name || 'this trigger') });
        sw.checked = r.enabled !== false;
        sw.addEventListener('click', function (ev) { ev.stopPropagation(); });
        sw.addEventListener('change', function () { r.enabled = sw.checked; markDirty(true); renderRules(); });
        if (r.enabled === false) { rTitle.classList.add('text-body-secondary'); }
        var when = 'from ' + clock(r.params.start || '22:00') + (r.params.end ? ' to ' + clock(r.params.end) : ' until the show ends');
        box.appendChild(collapsible(rkey, [
            el('div', { class: 'form-check form-switch mb-0' }, [sw]),
            rTitle,
            tn && tn.skipped ? el('span', { class: 'badge text-bg-secondary', text: 'Skipped tonight' }) : null,
            el('span', { class: 'small text-body-secondary', text: when + ' \u00b7 takes out ' +
                ((r.elements || []).length ? r.elements.map(function (i) { var e = cfg.elements.filter(function (x) { return x.id === i; })[0]; return e ? e.name : i; }).join(', ') : 'everything') }),
            removeBtn('Remove ' + (r.name || 'trigger'), function () { removeItem('rules', idx, r.name || 'trigger', renderAll); })
        ], [
            r.enabled === false ? el('div', { class: 'small text-body-secondary mb-2', text: 'Off: B-Mode ignores this trigger until you switch it back on.' }) : null,
            el('div', { class: 'row g-2' }, rows),
            skipRow
        ], !r._saved));
    }

    // Notification help, shared by Settings and the setup guide.
    var BLUEPRINT_URL = 'https://github.com/Cableboy1515/fpp-BMode/blob/master/ha/bmode_notifications.yaml';
    function emailInfo() {
        var ok = !!(last && last.emailConfigured);
        if (!ok) {
            return el('div', { class: 'small text-warning-emphasis' }, [el('i', { class: 'fas fa-exclamation-triangle me-1' }),
                'No email is set up in FPP yet, so B-Mode can\u2019t send email. Set it up under ',
                el('a', { href: 'settings.php#settings-email', text: 'FPP Settings \u2192 Email' }), ', then send a test from here.']);
        }
        var to = cfg.emailTo || (last && last.emailDefaultTo) || '';
        return el('div', { class: 'small text-body-secondary', text: to ? 'Sends to ' + to + (cfg.emailTo ? '.' : ' (FPP\u2019s default address). Add other addresses below.') : 'Enter an address below.' });
    }
    function haSteps() {
        var mq = !!(last && last.mqttConfigured);
        var copy = el('button', { type: 'button', class: 'btn btn-sm btn-link p-0 ms-1 align-baseline', text: 'Copy', on: { click: function () {
            try { navigator.clipboard.writeText(BLUEPRINT_URL); copy.textContent = 'Copied'; } catch (e) { copy.textContent = 'Select and copy it'; }
        } } });
        return el('div', { class: 'small border rounded p-2 mt-1' }, [
            el('div', { class: 'fw-semibold mb-1', text: 'To get B-Mode notifications in Home Assistant:' }),
            el('ol', { class: 'mb-0 ps-3' }, [
                el('li', { class: 'mb-1' }, [mq ? el('span', { class: 'text-success' }, [el('i', { class: 'fas fa-check me-1' }), 'FPP is connected to MQTT. ']) : null,
                    mq ? 'Make sure it uses the same MQTT broker as Home Assistant.' : el('span', {}, ['Connect FPP to Home Assistant\u2019s MQTT broker (for example the Mosquitto add-on) under ',
                        el('a', { href: 'settings.php#settings-mqtt', text: 'FPP Settings \u2192 MQTT' }), ': the broker\u2019s address, user name and password.'])]),
                el('li', { class: 'mb-1' }, ['In Home Assistant, go to Settings \u2192 Automations & scenes \u2192 Blueprints \u2192 Import blueprint and paste this address: ',
                    el('code', { class: 'text-break', text: BLUEPRINT_URL }), copy]),
                el('li', { class: 'mb-1', text: 'Create an automation from the \u201cB-Mode notifications\u201d blueprint and enter your phone\u2019s notify service without \u201cnotify.\u201d, for example mobile_app_your_phone.' }),
                el('li', { text: 'Send a test notification. B-Mode\u2019s status sensors also appear in Home Assistant by themselves.' })])]);
    }
    function renderNotifyNotes() {
        var en = document.getElementById('fppBM_emailNote'), mn = document.getElementById('fppBM_mqttNote');
        if (!en || !cfg) { return; }
        en.textContent = ''; en.appendChild(emailInfo());
        $('#fppBM_emailTo').attr('placeholder', last && last.emailDefaultTo ? 'FPP default: ' + last.emailDefaultTo : 'name@example.com');
        mn.textContent = '';
        if (cfg.notifyMqtt) { mn.appendChild(haSteps()); }
    }

    function renderSettings(r) {
        shownUnit = cfg.tempUnit || 'F';
        $('#fppBM [data-key]').each(function () {
            var k = this.getAttribute('data-key');
            if (this.type === 'checkbox') { this.checked = !!cfg[k]; } else { this.value = cfg[k]; }
        });
        document.getElementById('fppBM_fadeLights').disabled = !r.brightnessPlugin;
        $('#fppBM_brightnessNote').text(r.brightnessPlugin ? 'Uses the fpp-brightness plugin.'
            : 'Needs the fpp-brightness plugin; without it an immediate change cuts straight over.');
        $('#fppBM_weatherNote').text(r.location ? 'Uses this player\u2019s location from FPP\u2019s settings. Your approximate location is sent to the weather services.'
            : 'Set this player\u2019s latitude and longitude in FPP\u2019s settings first.');
        renderNotifyNotes();
        $('#fppBM_emailTo').attr('placeholder', r.emailDefaultTo ? 'FPP default: ' + r.emailDefaultTo : 'name@example.com');

    }

    // ---------- links between setup and triggers ----------
    function hasCheck(e) { return e.host && e.host.type !== 'none' && e.health && e.health.enabled; }
    function hostKey(h) { return (h.type || '') + '|' + String(h.address || h.url || '').toLowerCase(); }
    function hostedItems(ctl) {
        if (!ctl.host || ctl.host.type === 'none') { return []; }
        return cfg.elements.filter(function (x) { return x !== ctl && x.kind !== 'controller' && hostKey(x.host) === hostKey(ctl.host); });
    }
    function controllerOf(e) {
        if (e.kind === 'controller' || !e.host || e.host.type === 'none') { return null; }
        return cfg.elements.filter(function (c) { return c.kind === 'controller' && hostKey(c.host) === hostKey(e.host); })[0] || null;
    }
    function takenOutBy(e) {
        var by = [];
        if (hasCheck(e)) { by.push('offline check'); }
        var c = controllerOf(e);
        if (c) { by.push((c.name || 'its controller') + ' going out'); }
        (cfg.rules || []).forEach(function (r) {
            if (r.enabled !== false && (r.elements || []).indexOf(e.id) >= 0) { by.push(r.name || RULE_TYPES[r.type] || 'a trigger'); }
        });
        return by;
    }
    function renderOffline() {
        var box = document.getElementById('fppBM_offline');
        if (!box) { return; }
        box.textContent = '';
        var htype = {};
        HOST_TYPES.forEach(function (h) { htype[h[0]] = h[1]; });
        var withHw = cfg.elements.filter(function (e) { return e.host && e.host.type !== 'none' && e.kind !== 'item'; });
        var noHw = cfg.elements.filter(function (e) { return (!e.host || e.host.type === 'none') && e.kind !== 'item'; });
        var unwatched = {};
        cfg.elements.forEach(function (e) { var mc = modelController(e); if (mc && !mc.element) { (unwatched[mc.address] = unwatched[mc.address] || []).push(e.name); } });
        $('#fppBM_countOffline').text(cfg.elements.filter(hasCheck).length || '');
        if (!cfg.elements.length) {
            box.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'Add elements under Setup first.' }));
            return;
        }
        withHw.forEach(function (e) {
            var key = 'off:' + e.id;
            var row = null;
            function rerender() { var fresh = build(); row.replaceWith(fresh); row = fresh; }
            function build() {
                var hv = elementHealth(e.id);
                var ctl = controllerOf(e);
                var sw = el('input', { class: 'form-check-input', type: 'checkbox', role: 'switch', 'aria-label': 'Check ' + (e.name || 'element') + ' for offline' });
                sw.checked = !!e.health.enabled;
                sw.addEventListener('click', function (ev) { ev.stopPropagation(); });
                sw.addEventListener('change', function () {
                    e.health.enabled = sw.checked;
                    openState[key] = sw.checked;
                    markDirty(); rerender();
                });
                var takes = [e.name];
                if (e.kind === 'controller') { hostedItems(e).forEach(function (x) { takes.push(x.name); }); }
                var sub = e.health.enabled ? (htype[e.host.type] || e.host.type) + ' \u00b7 ' + (e.health.actionChosen === false ? 'choose what to do' : (ACT[e.health.action] || e.health.action))
                    : (ctl && ctl.health.enabled ? 'uses ' + ctl.name + '\u2019s check' : 'off');
                var d = el('details', { class: 'border rounded mb-2 fppBM-item', 'data-key': key });
                d.open = e.health.enabled && !!openState[key];
                d.appendChild(el('summary', { class: 'd-flex flex-wrap align-items-center gap-2' }, [
                    el('i', { class: 'fas fa-chevron-right fppBM-chev' }),
                    el('div', { class: 'form-check form-switch mb-0' }, [sw]),
                    el('strong', { text: e.name }),
                    e.health.enabled && e.health.actionChosen === false ? el('span', { class: 'badge text-bg-warning', text: 'Choose what happens' }) : null,
                    el('span', { class: 'small text-body-secondary', text: sub }),
                    e.health.enabled ? el('span', { class: 'small ' + (hv && hv.indexOf('OFFLINE') === 0 ? 'text-danger' : 'text-body-secondary'), 'data-health': e.id, text: hv || 'not checked yet' }) : null]));
                var body = el('div', { class: 'p-2' });
                if (e.health.enabled) {
                    body.appendChild(el('div', { class: 'row g-2' }, healthEditor(e, rerender)));
                } else {
                    body.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'Turn the switch on to watch this element.' }));
                }
                body.appendChild(el('div', { class: 'small text-body-secondary mt-2' }, [
                    'Takes out ' + takes.join(', ') + ' \u00b7 ' + (htype[e.host.type] || e.host.type) + ' ' + (e.host.address || e.host.url || '') + ' \u00b7 ',
                    el('button', { type: 'button', class: 'btn btn-sm btn-link p-0 align-baseline', text: 'Edit element', on: { click: function () { editElement(e); } } })]));
                d.appendChild(body);
                d.addEventListener('toggle', function () { openState[key] = d.open; saveOpen(); });
                return d;
            }
            row = build();
            box.appendChild(row);
        });
        Object.keys(unwatched).forEach(function (addr) {
            var names = unwatched[addr];
            box.appendChild(el('div', { class: 'border rounded mb-2 p-2 small', style: 'border-style:dashed !important' }, [
                el('strong', { text: names.join(', ') }), (names.length > 1 ? ' are' : ' is') + ' on controller ' + controllerLabel(addr) + ', which isn\u2019t being watched. ',
                el('button', { type: 'button', class: 'btn btn-sm btn-link p-0 align-baseline', text: 'Watch that controller',
                    on: { click: function () { watchController(addr, function (ne) { renderOffline(); editCheck(ne); }); } } })]));
        });
        noHw.forEach(function (e) {
            box.appendChild(el('div', { class: 'border border-dashed rounded mb-2 p-2 small text-body-secondary', style: 'border-style:dashed !important' }, [
                el('strong', { class: 'text-body', text: e.name }), ': no hardware to check \u00b7 ',
                el('button', { type: 'button', class: 'btn btn-sm btn-link p-0 align-baseline', text: 'Add how to reach it', on: { click: function () { editElement(e); } } })]));
        });
    }
    function editCheck(e) {
        showTab('triggers');
        openSec('offline');
        var d = document.querySelector('#fppBM_offline details[data-key="off:' + e.id + '"]');
        if (d) { if (e.health.enabled) { d.open = true; } d.scrollIntoView({ block: 'start' }); }
    }
    function editElement(e) {
        showTab('setup');
        openSec('elements');
        var d = document.querySelector('#fppBM_elements details[data-key="' + itemKey('el:', e) + '"]');
        if (d) {
            for (var p = d; p; p = p.parentElement ? p.parentElement.closest('details') : null) { p.open = true; }
            d.scrollIntoView({ block: 'start' });
        }
    }
    // Same rules as the controller (swapcore.expand_out / choose_variant).
    function expandOut(ids) {
        var by = {};
        cfg.elements.forEach(function (e) { by[e.id] = e; });
        var out = {};
        ids.forEach(function (i) { if (by[i]) { out[i] = true; } });
        Object.keys(out).forEach(function (i) {
            if (by[i].kind === 'controller') { hostedItems(by[i]).forEach(function (x) { out[x.id] = true; }); }
        });
        var cover = [];
        Object.keys(out).forEach(function (i) {
            var e = by[i];
            if (!e.onOut.switch) { return; }
            if (e.kind === 'controller' && hostedItems(e).length) { return; }
            cover.push(i);
        });
        return { out: Object.keys(out), cover: cover };
    }
    function chooseVariant(show, req) {
        var cands = [{ playlist: show.aMode, omits: [] }].concat(show.bModes || []);
        function has(c, x) { return (c.omits || []).indexOf(x) >= 0; }
        var full = cands.map(function (c, i) { return { c: c, i: i }; })
            .filter(function (o) { return req.every(function (x) { return has(o.c, x); }); });
        if (full.length) {
            full.sort(function (a, b) { return ((a.c.omits || []).length - (b.c.omits || []).length) || (a.i - b.i); });
            return { playlist: full[0].c.playlist, masked: [] };
        }
        var best = null, bk = null;
        cands.forEach(function (c, i) {
            var k = [req.filter(function (x) { return has(c, x); }).length,
                -(c.omits || []).filter(function (x) { return req.indexOf(x) < 0; }).length, -i];
            if (!bk || k[0] > bk[0] || (k[0] === bk[0] && (k[1] > bk[1] || (k[1] === bk[1] && k[2] > bk[2])))) { best = c; bk = k; }
        });
        return { playlist: best.playlist, masked: req.filter(function (x) { return !has(best, x); }) };
    }
    function renderCoverage(into) {
        var box = into || document.getElementById('fppBM_coverage');
        if (!box) { return; }
        box.textContent = '';
        var names = {}, by = {};
        cfg.elements.forEach(function (e) { names[e.id] = e.name || e.id; by[e.id] = e; });
        var shows = cfg.shows.filter(function (sh) { return sh.aMode; });
        if (!cfg.elements.length || !shows.length) {
            box.appendChild(el('p', { class: 'small text-body-secondary mb-0', text: 'Add elements and a show to see this.' }));
            return;
        }
        shows.forEach(function (sh) {
            var cases = [], seen = {};
            function add(label, ids) {
                var k = ids.slice().sort().join(',');
                if (!ids.length || seen[k]) { return; }
                seen[k] = 1; cases.push([label, ids]);
            }
            cfg.elements.forEach(function (e) { add(e.name || e.id, [e.id]); });
            (sh.bModes || []).forEach(function (b) {
                var ids = (b.omits || []).filter(function (x) { return names[x]; });
                if (ids.length > 1) { add(ids.map(function (x) { return names[x]; }).join(' + '), ids); }
            });
            if (cfg.elements.length > 1) { add('Everything', cfg.elements.map(function (e) { return e.id; })); }
            var rows = cases.map(function (c) {
                var x = expandOut(c[1]), v = chooseVariant(sh, x.cover);
                var dark = x.out.filter(function (i) { return by[i].onOut.blackout && (!by[i].onOut.switch || v.masked.indexOf(i) >= 0); });
                var notes = [];
                if (v.masked.length) { notes.push('not in any playlist: ' + v.masked.map(function (i) { return names[i]; }).join(', ')); }
                if (dark.length) { notes.push('blacked out: ' + dark.map(function (i) { return names[i]; }).join(', ')); }
                return el('tr', { class: v.masked.length ? 'table-warning' : '' }, [
                    el('td', { text: c[0] + ' out' }),
                    el('td', {}, [el('span', { text: v.playlist === sh.aMode ? (dark.length && !v.masked.length ? 'Keeps playing ' + v.playlist : v.playlist + ' (A-Mode)') : v.playlist }),
                        notes.length ? el('div', { class: 'small' + (v.masked.length ? '' : ' text-body-secondary'), text: notes.join('; ') }) : null])]);
            });
            if (shows.length > 1) { box.appendChild(el('div', { class: 'small fw-semibold mt-2', text: sh.aMode })); }
            box.appendChild(el('div', { class: 'table-responsive' }, [el('table', { class: 'table table-sm mb-2' }, [
                el('thead', {}, [el('tr', {}, [el('th', { scope: 'col', text: 'If this is out' }), el('th', { scope: 'col', text: 'B-Mode plays' })])]),
                el('tbody', {}, rows)])]));
        });
    }

    // ---------- first-run wizard ----------
    // Writes straight into the real settings (autosave), so leaving midway keeps
    // what was done and the tabs show it at once.
    var WIZ = ['Welcome', 'What might sit out', 'What plays instead', 'When something goes offline', 'Weather', 'Notifications'];
    var wizStep = -1;
    var wizMade = [];      // triggers this run of the guide created (switching one off removes it)
    function wizStoredStep() { try { return parseInt(localStorage.getItem('fppBM.wiz') || '', 10); } catch (e) { return NaN; } }
    function wizStore(n) { try { if (n === null) { localStorage.removeItem('fppBM.wiz'); } else { localStorage.setItem('fppBM.wiz', String(n)); } } catch (e) { /* storage unavailable */ } }
    function freshInstall(c) { return !c.setupDone && !(c.elements || []).length && !(c.shows || []).length && !(c.rules || []).length; }
    function startWizard(step) {
        wizStep = Math.max(0, Math.min(WIZ.length - 1, step || 0));
        wizStore(wizStep);
        if (!disc) { loadDiscovery(false); }
        renderWizard();
    }
    function endWizard(done) {
        wizStep = -1; wizStore(null);
        if (done) { cfg.setupDone = true; markDirty(true); }
        document.getElementById('fppBM_wizard').classList.add('d-none');
        document.querySelectorAll('#fppBM > [data-pane], #fppBM_tabs').forEach(function (x) { x.style.display = ''; });
        renderAll(); showTab('status');
        window.scrollTo(0, document.getElementById('fppBM').offsetTop);
    }
    function wizGo(n) { wizStep = n; wizStore(n); renderWizard(); window.scrollTo(0, document.getElementById('fppBM').offsetTop); }
    // Shared with "Add from FPP"
    function makeController(c) { return newElement({ name: c.description || c.address, kind: 'controller', models: [], host: { type: 'fpp_output', address: c.address } }); }
    function makeModel(m) { return newElement({ name: m.name, kind: 'item', models: [m.name], host: m.controller ? { type: 'fpp_output', address: m.controller } : { type: 'none' } }); }
    function remoteType(r) { return /wled/i.test(r.type || '') ? 'wled' : (r.mode && /bridge/i.test(r.mode) ? 'ping' : (r.mode && /player|remote|master/i.test(r.mode) ? 'fpp_remote' : 'ping')); }
    function makeRemote(r) {
        var h = { type: remoteType(r), address: r.address };
        if (h.type === 'fpp_remote') { h.mode = /remote/i.test(r.mode || '') ? 'remote' : 'player'; }
        return newElement({ name: r.hostname || r.address, kind: 'custom', host: h });
    }
    function wizToggle(find, make) {
        return function (on) {
            var i = cfg.elements.findIndex(find);
            if (on && i < 0) { cfg.elements.push(make()); }
            if (!on && i >= 0) { cfg.elements.splice(i, 1); }
            markDirty(true);
        };
    }
    function wizCheck(label, sub, checked, onChange) {
        var id = 'fppBM_w' + Math.random().toString(36).slice(2);
        var i = el('input', { class: 'form-check-input', type: 'checkbox', id: id });
        i.checked = checked;
        i.addEventListener('change', function () { onChange(i.checked); });
        return el('div', { class: 'form-check' }, [i, el('label', { class: 'form-check-label', for: id }, [label, sub ? el('span', { class: 'small text-body-secondary ms-2', text: sub }) : null])]);
    }
    function renderWizard() {
        var box = document.getElementById('fppBM_wizard');
        document.querySelectorAll('#fppBM > [data-pane], #fppBM_tabs').forEach(function (x) { x.style.display = 'none'; });
        box.classList.remove('d-none');
        box.textContent = '';
        var n = wizStep;
        box.appendChild(el('div', { class: 'd-flex justify-content-between align-items-center mb-1' }, [
            el('div', { class: 'small text-body-secondary', text: 'Set up B-Mode \u00b7 step ' + (n + 1) + ' of ' + WIZ.length }),
            el('button', { type: 'button', class: 'btn btn-sm btn-link', text: 'Skip setup', on: { click: function () { endWizard(true); } } })]));
        box.appendChild(el('div', { class: 'progress mb-3', role: 'progressbar', 'aria-valuenow': n + 1, 'aria-valuemin': 1, 'aria-valuemax': WIZ.length, style: 'height:.4rem' },
            [el('div', { class: 'progress-bar', style: 'width:' + Math.round((n + 1) / WIZ.length * 100) + '%' })]));
        box.appendChild(el('h2', { class: 'h4 mb-2', text: WIZ[n] }));
        var body = el('div', { class: 'mb-3' });
        box.appendChild(body);
        [wizWelcome, wizElements, wizShows, wizOffline, wizWeather, wizFinish][n](body);
        var nav = el('div', { class: 'd-flex justify-content-between align-items-center border-top pt-3' }, [
            n > 0 ? el('button', { type: 'button', class: 'btn btn-outline-secondary', on: { click: function () { wizGo(n - 1); } } }, [el('i', { class: 'fas fa-arrow-left me-1' }), 'Back']) : el('span'),
            n < WIZ.length - 1 ? el('button', { type: 'button', class: 'btn btn-primary', on: { click: function () { wizGo(n + 1); } } }, ['Next', el('i', { class: 'fas fa-arrow-right ms-1' })])
                : el('button', { type: 'button', class: 'btn btn-primary', on: { click: function () { endWizard(true); } } }, [el('i', { class: 'fas fa-check me-1' }), 'Finish'])]);
        box.appendChild(nav);
    }
    function wizWelcome(b) {
        b.appendChild(el('p', { text: 'B-Mode keeps your show running when something can\u2019t take part. Your normal playlist is the A-Mode. When an element has to sit out (a controller goes offline, high wind for the mega tree, snow on the projector lens), B-Mode switches to a B-Mode playlist that leaves it out, at the matching song.' }));
        b.appendChild(el('p', { text: 'This takes a few minutes: pick what might sit out, the playlists that replace them, and what should trigger a switch. Everything can be changed later on the tabs.' }));
        b.appendChild(wizCheck(el('strong', { text: 'Dry run while I set up' }), 'B-Mode notifies and logs what it would do, but changes nothing', !!cfg.dryRun, function (v) { setKey('dryRun', v); markDirty(true); }));
    }
    // A boxed group in the guide: header with a count, an optional filter, and a
    // fixed-height list that scrolls (with a hint when there's more below).
    function wizGroup(b, o) {
        var count = el('span', { class: 'badge rounded-pill text-bg-secondary ms-1' });
        var head = [el('i', { class: 'fas fa-chevron-right fppBM-chev me-1', 'aria-hidden': 'true' }), el('span', { class: 'fw-semibold', text: o.title }), count];
        var wrap, body = el('div', { class: 'px-2 pb-2' });
        if (o.collapsible) {
            wrap = el('details', { class: 'border rounded mb-3 fppBM-wgroup' }, [el('summary', { class: 'd-flex align-items-center p-2' }, head), body]);
            wrap.open = !!o.open;
        } else {
            head.shift();
            wrap = el('div', { class: 'border rounded mb-3 fppBM-wgroup' }, [el('div', { class: 'd-flex align-items-center p-2' }, head), body]);
        }
        if (o.help) { body.appendChild(el('div', { class: 'small text-body-secondary mb-2', text: o.help })); }
        var filter = null;
        if (o.items.length > 8) {
            filter = el('input', { class: 'form-control form-control-sm mb-2', type: 'search', placeholder: 'Filter\u2026', 'aria-label': 'Filter ' + o.title });
            body.appendChild(filter);
        }
        var list = el('div', { class: 'border rounded px-2 py-1 bg-body', style: o.items.length > 6 ? 'max-height:14rem;overflow-y:auto' : '' });
        var hint = el('div', { class: 'small text-body-secondary text-center mt-1 d-none' }, [el('i', { class: 'fas fa-angle-double-down me-1' }), 'Scroll for more']);
        body.appendChild(list);
        body.appendChild(hint);
        function draw() {
            list.textContent = '';
            var q = filter ? filter.value.toLowerCase() : '';
            var shown = o.items.filter(function (it) { return !q || it.label.toLowerCase().indexOf(q) >= 0 || (it.sub || '').toLowerCase().indexOf(q) >= 0; });
            shown.forEach(function (it) { list.appendChild(wizCheck(it.label, it.sub, it.checked(), function (v) { it.toggle(v); upd(); })); });
            if (!shown.length) { list.appendChild(el('div', { class: 'small text-body-secondary py-1', text: o.items.length ? 'Nothing matches.' : o.empty })); }
            upd();
            setTimeout(moreHint, 0);
        }
        function upd() {
            var n = o.items.filter(function (it) { return it.checked(); }).length;
            count.textContent = n ? n + '/' + o.items.length : String(o.items.length);
        }
        function moreHint() { hint.classList.toggle('d-none', !(list.scrollHeight > list.clientHeight + 4 && list.scrollTop + list.clientHeight < list.scrollHeight - 4)); }
        list.addEventListener('scroll', moreHint);
        if (filter) { filter.addEventListener('input', draw); }
        if (o.collapsible) { wrap.addEventListener('toggle', function () { setTimeout(moreHint, 0); }); }
        draw();
        b.appendChild(wrap);
    }
    function wizElements(b) {
        b.appendChild(el('p', { text: 'Tick the parts of your show that might need to sit out. Each one is watched, so B-Mode notices when it goes offline.' }));
        if (!disc) { b.appendChild(el('p', { class: 'text-body-secondary', text: 'Asking FPP what it knows\u2026' })); setTimeout(function () { if (wizStep === 1) { renderWizard(); } }, 1200); return; }
        function item(label, sub, find, make) {
            return { label: label, sub: sub, checked: function () { return cfg.elements.some(find); }, toggle: wizToggle(find, make) };
        }
        wizGroup(b, { title: 'Controllers', help: 'From FPP\u2019s outputs. A controller takes all of its models with it when it goes out.', empty: 'None found in FPP\u2019s outputs.',
            items: disc.controllers.map(function (c) {
                return item(c.description || c.address, c.address + ' \u00b7 ' + c.models.length + ' model(s)',
                    function (e) { return e.kind === 'controller' && e.host.address === c.address; }, function () { return makeController(c); });
            }) });
        wizGroup(b, { title: 'Individual models', help: 'Props that sit out on their own (a mega tree, an inflatable). By default they\u2019re blacked out while the show keeps playing. A model can\u2019t be checked itself: tick its controller above if you want B-Mode to watch it.', empty: 'No models found.',
            collapsible: true, open: cfg.elements.some(function (e) { return e.kind === 'item'; }),
            items: disc.models.map(function (m) {
                return item(m.name, m.controller ? 'on ' + controllerLabel(m.controller) + ' \u00b7 watched through its controller' : '',
                    function (e) { return e.kind === 'item' && e.models.length === 1 && e.models[0] === m.name; }, function () { return makeModel(m); });
            }) });
        if (disc.remotes.length) {
            wizGroup(b, { title: 'Other FPPs and devices', help: 'Found by FPP\u2019s MultiSync.', empty: 'None found.',
                items: disc.remotes.map(function (r) {
                    return item(r.hostname || r.address, (r.type || '') + (r.mode ? ' \u00b7 ' + r.mode : '') + ' \u00b7 ' + r.address,
                        function (e) { return e.host.address === r.address; }, function () { return makeRemote(r); });
                }) });
        }
        b.appendChild(el('div', { class: 'small text-body-secondary', text: 'Something FPP doesn\u2019t know about (a projector checked by a web page, a smart plug)? Add it later under Setup \u2192 Elements \u2192 Add custom.' }));
    }
    function wizShows(b) {
        if (!cfg.shows.length) { cfg.shows.push({ aMode: '', bModes: [] }); }
        var sh = cfg.shows[0];
        b.appendChild(el('p', { text: 'Pick your normal playlist, then the B-Mode playlists you\u2019ve made and what each one leaves out.' }));
        b.appendChild(el('div', { class: 'row g-2 mb-2' }, [el('div', { class: 'col-12 col-md-6' }, [el('label', { class: 'form-label small mb-0', text: 'Your normal playlist (A-Mode)' }), playlistSelect(sh, 'aMode')])]));
        var blackoutOnly = cfg.elements.length > 0 && cfg.elements.every(function (e) { return !e.onOut.switch; });
        if (!blackoutOnly) {
            (sh.bModes || []).forEach(function (bm, i) {
                var sel = playlistSelect(bm, 'playlist');
                b.appendChild(el('div', { class: 'border rounded p-2 mb-2' }, [
                    el('div', { class: 'd-flex gap-2 align-items-end' }, [el('div', { class: 'flex-grow-1' }, [el('label', { class: 'form-label small mb-0', text: 'B-Mode playlist' }), sel]),
                        el('button', { type: 'button', class: 'btn btn-sm btn-outline-danger', 'aria-label': 'Remove', on: { click: function () { sh.bModes.splice(i, 1); markDirty(true); renderWizard(); } } }, [el('i', { class: 'fas fa-trash' })])]),
                    el('div', { class: 'small mt-2 mb-1', text: 'Leaves out' }),
                    elementChecks(bm.omits, cfg.elements.length ? '' : 'Pick elements in the previous step first.')]));
            });
            b.appendChild(el('button', { type: 'button', class: 'btn btn-sm btn-outline-primary mb-3', on: { click: function () { sh.bModes.push({ playlist: '', omits: [] }); markDirty(true); renderWizard(); } } },
                [el('i', { class: 'fas fa-plus me-1' }), 'Add a B-Mode playlist']));
        }
        b.appendChild(wizCheck('I don\u2019t have B-Mode playlists yet: black out what\u2019s out instead', 'Keeps the normal playlist playing and blacks out those elements\u2019 models',
            blackoutOnly, function (v) { cfg.elements.forEach(function (e) { setOutMode(e, v ? (e.host.type === 'fpp_remote' ? 'switchOnly' : 'black') : defaultOutMode(e) === 'black' ? 'switch' : defaultOutMode(e)); }); markDirty(true); renderWizard(); }));
        var cov = el('div', { class: 'mt-3', id: 'fppBM_wizCov' });
        b.appendChild(el('div', { class: 'fw-semibold mt-3', text: 'What plays when' }));
        b.appendChild(cov);
        renderCoverage(cov);
    }
    function wizOffline(b) {
        var watched = cfg.elements.filter(hasCheck);
        var noHw = cfg.elements.filter(function (e) { return !e.host || e.host.type === 'none'; });
        if (!cfg.elements.length) { b.appendChild(el('p', { text: 'You haven\u2019t picked any elements, so there\u2019s nothing to watch yet. Go back, or carry on.' })); return; }
        b.appendChild(el('p', { text: 'B-Mode checks ' + (watched.length ? watched.map(function (e) { return e.name; }).join(', ') : 'your elements') + ' during the show. When one stops answering:' }));
        var probe = { action: watched.length && watched[0].health.actionChosen !== false ? watched[0].health.action : '', actionChosen: true, askTimeoutMin: 15, askAutoSwitch: false };
        var help = el('div', {});
        ACT_OPTS.forEach(function (o) {
            var id = 'fppBM_wa_' + o[0];
            var r = el('input', { class: 'form-check-input', type: 'radio', name: 'fppBM_wact', id: id, value: o[0] });
            r.checked = probe.action === o[0];
            r.addEventListener('change', function () {
                probe.action = o[0];
                cfg.elements.filter(hasCheck).forEach(function (e) { e.health.action = o[0]; e.health.actionChosen = true; });
                markDirty(true);
                help.textContent = ''; help.appendChild(actionHelp(probe, 'it'));
            });
            b.appendChild(el('div', { class: 'form-check' }, [r, el('label', { class: 'form-check-label', for: id, text: o[1] })]));
        });
        if (probe.action) { help.appendChild(actionHelp(probe, 'it')); }
        b.appendChild(help);
        var unw = {};
        cfg.elements.forEach(function (e) { var mc = modelController(e); if (mc && !mc.element) { (unw[mc.address] = unw[mc.address] || []).push(e.name); } });
        if (Object.keys(unw).length) {
            b.appendChild(el('div', { class: 'fw-semibold mt-3', text: 'Watch the controllers your models are on?' }));
            b.appendChild(el('div', { class: 'small text-body-secondary mb-1', text: 'A model is only watched through its controller. Ticking one means B-Mode reacts (as chosen above) when that controller goes offline.' }));
            Object.keys(unw).forEach(function (addr) {
                var f = function (e) { return e.kind === 'controller' && e.host.address === addr; };
                b.appendChild(wizCheck(controllerLabel(addr), 'has ' + unw[addr].join(', '), cfg.elements.some(f), function (v) {
                    var i = cfg.elements.findIndex(f);
                    if (v && i < 0) {
                        var known = disc && disc.controllers.filter(function (c) { return c.address === addr; })[0];
                        var ne = makeController(known || { address: addr, description: '', models: [] });
                        if (probe.action) { ne.health.action = probe.action; ne.health.actionChosen = true; }
                        cfg.elements.push(ne);
                    }
                    if (!v && i >= 0) { cfg.elements.splice(i, 1); }
                    markDirty(true);
                }));
            });
        }
        noHw = noHw.filter(function (e) { return e.kind !== 'item'; });
        if (noHw.length) { b.appendChild(el('div', { class: 'small text-body-secondary mt-2', text: 'Not checked (no hardware to reach): ' + noHw.map(function (e) { return e.name; }).join(', ') + '.' })); }
        b.appendChild(el('div', { class: 'small text-body-secondary mt-2', text: 'Each element can have its own setting later under Triggers \u2192 Offline checks.' }));
    }
    function wizWeather(b) {
        b.appendChild(el('p', { text: 'Optional: switch on the weather that matters for your display, and pick what it takes out.' }));
        var loc = last && last.location;
        b.appendChild(loc ? el('div', { class: 'small mb-2 text-body-secondary', text: 'Forecasts use this player\u2019s location from FPP\u2019s settings.' })
            : el('div', { class: 'small mb-2 text-warning-emphasis' }, ['FPP doesn\u2019t have this player\u2019s location yet, and forecasts need it. Set it under ',
                el('a', { href: 'settings.php#settings-localization', text: 'FPP Settings \u2192 Localization' }), '.']));
        var presets = [['wind_gust', 'High wind gusts', 'High wind'], ['snowfall', 'Snow', 'Snow'], ['rain_chance', 'Rain', 'Rain']];
        var prev = cfg.rules.filter(function (x) { return DEFAULTS[x.type] && x.actionChosen !== false; })[0];
        presets.forEach(function (pr) {
            var r = cfg.rules.filter(function (x) { return x.type === pr[0]; })[0];
            var card = el('div', { class: 'border rounded p-2 mb-2' });
            var sw = el('input', { class: 'form-check-input', type: 'checkbox', role: 'switch', id: 'fppBM_wx_' + pr[0] });
            sw.checked = !!(r && r.enabled !== false);
            sw.addEventListener('change', function () {
                if (!sw.checked && r && wizMade.indexOf(r) >= 0) {
                    cfg.rules.splice(cfg.rules.indexOf(r), 1);
                    wizMade.splice(wizMade.indexOf(r), 1);
                    markDirty(true); renderWizard(); return;
                }
                if (sw.checked && !r) {
                    cfg.rules.push({ name: pr[2], enabled: true, type: pr[0], params: { enter: DEFAULTS[pr[0]][0], exit: DEFAULTS[pr[0]][1] }, elements: [],
                                     action: prev ? prev.action : 'ask', actionChosen: !!prev, askTimeoutMin: 15, askAutoSwitch: false, clearMinutes: 10, onClear: 'auto' });
                    wizMade.push(cfg.rules[cfg.rules.length - 1]);
                } else if (r) { r.enabled = sw.checked; }
                if (sw.checked) { setKey('weatherEnabled', true); }
                markDirty(true); renderWizard();
            });
            card.appendChild(el('div', { class: 'form-check form-switch' }, [sw, el('label', { class: 'form-check-label fw-semibold', for: sw.id, text: pr[1] })]));
            if (r && r.enabled !== false) {
                card.appendChild(el('div', { class: 'row g-2' }, [field('Triggers at or above (' + UNITS[pr[0]] + ')', input(r.params, 'enter', 'number', { step: 'any', min: 0 }),
                    pr[0] === 'snowfall' ? 'Total during the show window.' : 'Highest hour during the show window.')]));
                card.appendChild(el('div', { class: 'small mt-2 mb-1', text: 'Takes out' }));
                card.appendChild(elementChecks(r.elements, 'None ticked = all elements'));
            }
            b.appendChild(card);
        });
        var on = cfg.rules.filter(function (x) { return DEFAULTS[x.type] && x.enabled !== false; });
        if (on.length) {
            var sel = el('select', { class: 'form-select form-select-sm' });
            var cur = on[0].actionChosen !== false ? on[0].action : '';
            (cur ? [] : [['', 'Choose what to do\u2026']]).concat(ACT_OPTS).forEach(function (o) { sel.appendChild(opt(o[0], o[1], o[0] === cur)); });
            sel.addEventListener('change', function () {
                if (!sel.value) { return; }
                on.forEach(function (x) { x.action = sel.value; x.actionChosen = true; });
                markDirty(true); renderWizard();
            });
            b.appendChild(el('div', { class: 'row g-2 mt-1' }, [field('When the weather trips', sel)]));
            if (cur) { b.appendChild(actionHelp(on[0], 'those elements')); }
        }
    }
    function wizFinish(b) {
        b.appendChild(el('p', { text: 'Where should B-Mode tell you (and ask you) things?' }));
        var emBox = el('div', { class: 'ms-4 mb-3' }), haBox = el('div', { class: 'ms-4 mb-3' });
        function drawEm() {
            emBox.textContent = '';
            if (!cfg.notifyEmail) { return; }
            emBox.appendChild(emailInfo());
            if (last && last.emailConfigured) {
                var to = input(cfg, 'emailTo', 'text', { maxlength: 200, placeholder: last.emailDefaultTo ? 'FPP default: ' + last.emailDefaultTo : 'name@example.com' });
                to.addEventListener('input', function () { setKey('emailTo', to.value); });
                to.addEventListener('change', drawEm);
                emBox.appendChild(el('div', { class: 'row g-2 mt-1' }, [field('Send to (optional)', to)]));
            }
        }
        function drawHa() { haBox.textContent = ''; if (cfg.notifyMqtt) { haBox.appendChild(haSteps()); } }
        b.appendChild(wizCheck(el('strong', { text: 'Email' }), 'the main way B-Mode tells and asks you', !!cfg.notifyEmail, function (v) { setKey('notifyEmail', v); markDirty(true); drawEm(); }));
        b.appendChild(emBox);
        b.appendChild(wizCheck('Home Assistant', 'phone notifications with Yes/No buttons (needs a few steps in Home Assistant)', !!cfg.notifyMqtt, function (v) { setKey('notifyMqtt', v); markDirty(true); drawHa(); }));
        b.appendChild(haBox);
        drawEm(); drawHa();
        var res = el('span', { class: 'small ms-2' });
        b.appendChild(el('div', { class: 'mt-2' }, [el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', on: { click: function () {
            res.textContent = 'Sending\u2026';
            whenSaved(function () { $.ajax({ url: API + 'testnotify', method: 'POST', dataType: 'json', timeout: 70000 }).done(function (x) {
                var parts = [];
                if (x.mqtt !== null && x.mqtt !== undefined) { parts.push('Home Assistant: ' + (x.mqtt ? 'sent' : 'failed')); }
                if (x.email !== null && x.email !== undefined) { parts.push('Email: ' + (x.email ? 'sent' : 'failed')); }
                res.textContent = parts.join(' \u00b7 ') || x.error || 'No channels are turned on.';
            }).fail(function () { res.textContent = 'Couldn\u2019t send.'; }); });
        } } }, [el('i', { class: 'fas fa-paper-plane me-1' }), 'Send test notification']), res]));
        var wx = cfg.rules.filter(function (x) { return x.enabled !== false; }).map(function (x) { return x.name; });
        var sh = cfg.shows[0];
        b.appendChild(el('div', { class: 'fw-semibold mt-4', text: 'You\u2019re set up' }));
        b.appendChild(el('ul', { class: 'small mb-2' }, [
            el('li', { text: cfg.elements.length + ' element' + (cfg.elements.length === 1 ? '' : 's') + (cfg.elements.length ? ': ' + cfg.elements.map(function (e) { return e.name; }).join(', ') : '') }),
            el('li', { text: sh && sh.aMode ? 'Show: ' + sh.aMode + ' with ' + (sh.bModes || []).filter(function (x) { return x.playlist; }).length + ' B-Mode playlist(s)' : 'No show yet' }),
            el('li', { text: 'Offline checks: ' + cfg.elements.filter(hasCheck).length + (wx.length ? ' \u00b7 Weather: ' + wx.join(', ') : '') })]));
        b.appendChild(wizCheck(el('strong', { text: 'Keep dry run on for now' }), 'Recommended for a night or two: see what B-Mode would do before it does it', !!cfg.dryRun, function (v) { setKey('dryRun', v); markDirty(true); }));
        b.appendChild(el('div', { class: 'small text-body-secondary mt-2', text: 'FPP warning triggers, custom devices and extra actions (smart plugs, relays) are on the Setup and Triggers tabs.' }));
    }

    // ---------- Setup sub-tabs (Elements / Shows) ----------
    var SUBS = ['elements', 'shows'];
    function currentSub() {
        var a = document.querySelector('#fppBM_subtabs .nav-link.active');
        return a ? a.getAttribute('data-subtab') : 'elements';
    }
    function showSub(name) {
        if (SUBS.indexOf(name) < 0) { name = 'elements'; }
        document.querySelectorAll('#fppBM_subtabs .nav-link').forEach(function (b) {
            var on = b.getAttribute('data-subtab') === name;
            b.classList.toggle('active', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        document.querySelectorAll('#fppBM [data-sub]').forEach(function (p) { p.classList.toggle('d-none', p.getAttribute('data-sub') !== name); });
        try { localStorage.setItem('fppBM.sub', name); } catch (e) { /* storage unavailable */ }
        if (currentTab() === 'setup' && history.replaceState) { history.replaceState(null, '', location.pathname + location.search + '#setup/' + name); }
    }
    $(document).on('click', '#fppBM_subtabs .nav-link', function () { showSub(this.getAttribute('data-subtab')); window.scrollTo(0, document.getElementById('fppBM').offsetTop); });

    // ---------- tabs ----------
    var TABS = ['status', 'setup', 'triggers', 'settings'];
    function currentTab() {
        var a = document.querySelector('#fppBM_tabs .nav-link.active');
        return a ? a.getAttribute('data-tab') : 'status';
    }
    function saveBarVis() {
        var bar = document.getElementById('fppBM_saveBar');
        if (bar) { bar.classList.toggle('d-none', currentTab() === 'status' && !unsaved() && !saveError); }
    }
    function showTab(name) {
        if (TABS.indexOf(name) < 0) { name = 'status'; }
        document.querySelectorAll('#fppBM_tabs .nav-link').forEach(function (b) {
            var on = b.getAttribute('data-tab') === name;
            b.classList.toggle('active', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        document.querySelectorAll('#fppBM [data-pane]').forEach(function (p) { p.classList.toggle('d-none', p.getAttribute('data-pane') !== name); });
        try { localStorage.setItem('fppBM.tab', name); } catch (e) { /* storage unavailable */ }
        if (history.replaceState) { history.replaceState(null, '', location.pathname + location.search + '#' + name + (name === 'setup' ? '/' + currentSub() : '')); }
        saveBarVis();
        if (cfg) {
            if (name === 'setup') { renderElements(); }
            if (name === 'triggers') { renderOffline(); }
        }
    }
    $(document).on('click', '#fppBM_tabs .nav-link', function () { showTab(this.getAttribute('data-tab')); });
    $(document).on('click', '#fppBM [data-goto]', function (ev) {
        ev.preventDefault();
        showTab(this.getAttribute('data-goto'));
        var subgo = this.getAttribute('data-sub-go');
        if (subgo) { showSub(subgo); showTab('setup'); window.scrollTo(0, document.getElementById('fppBM').offsetTop); return; }
        var sec = this.getAttribute('data-sec-go');
        if (sec) { openSec(sec); var d = document.querySelector('#fppBM details[data-sec="' + sec + '"]'); if (d) { d.scrollIntoView({ block: 'start' }); } }
        else { window.scrollTo(0, document.getElementById('fppBM').offsetTop); }
    });
    (function () {
        var want = (location.hash || '').replace('#', '');
        var sub = want.split('/')[1];
        want = want.split('/')[0];
        if (SUBS.indexOf(sub) < 0) { try { sub = localStorage.getItem('fppBM.sub') || 'elements'; } catch (e) { sub = 'elements'; } }
        showSub(sub);
        if (new URLSearchParams(location.search).get('q')) { want = 'status'; }
        if (TABS.indexOf(want) < 0) {
            try { want = localStorage.getItem('fppBM.tab') || 'status'; } catch (e) { want = 'status'; }
        }
        showTab(want);
    })();

    function markSaved() {
        ['elements', 'shows', 'rules'].forEach(function (k) {
            (cfg[k] || []).forEach(function (o) { Object.defineProperty(o, '_saved', { value: true, enumerable: false, configurable: true }); });
        });
    }
    function renderAll() { renderElements(); renderShows(); renderRules(); renderOffline(); renderCoverage(); }

    // Settings shown as fields on the Settings tab are read back from those
    // fields when saving, so anything else that changes one must update its field.
    function setKey(k, v) {
        cfg[k] = v;
        var f = document.querySelector('#fppBM [data-key="' + k + '"]');
        if (f) { if (f.type === 'checkbox') { f.checked = !!v; } else { f.value = v; } }
        if (/^(notifyMqtt|notifyEmail|emailTo)$/.test(k)) { renderNotifyNotes(); }
    }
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

    // ---------- Quick blackout: any FPP model, by hand ----------
    var qPicked = null;
    function allModels() {
        var seen = {}, res = [];
        function add(n, ctl) { if (n && !seen[n]) { seen[n] = true; res.push({ name: n, controller: ctl || '' }); } }
        ((disc && disc.models) || []).forEach(function (m) { add(m.name, m.controller); });
        ((cfg && cfg.elements) || []).forEach(function (e) { (e.models || []).forEach(function (n) { add(n, e.host && e.host.address); }); });
        return res.sort(function (a, b) { return a.name.localeCompare(b.name); });
    }
    function darkMap() { return (last && last.state && last.state.dark) || {}; }
    function renderQuick() {
        var q = document.getElementById('fppBM_qSearch').value.trim().toLowerCase();
        var box = document.getElementById('fppBM_qResults');
        box.textContent = '';
        if (!q) { return; }
        var dk = darkMap();
        var hits = allModels().filter(function (m) { return m.name.toLowerCase().indexOf(q) >= 0; });
        if (!hits.length) {
            box.appendChild(el('div', { class: 'small text-body-secondary px-1', text: disc ? 'No model matches \u201c' + q + '\u201d.' : 'Loading models from FPP\u2026' }));
            if (!disc) { loadDiscovery(false).always(renderQuick); }
            return;
        }
        hits.slice(0, 8).forEach(function (m) {
            var isDark = !!dk[m.name];
            box.appendChild(el('button', { type: 'button', class: 'list-group-item list-group-item-action', disabled: isDark ? 'disabled' : null,
                on: { click: function () { qPicked = m.name; renderPick2(); } } },
                [el('strong', { text: m.name }), el('span', { class: 'small text-body-secondary ms-2',
                    text: isDark ? 'already dark' : (m.controller ? 'on ' + controllerLabel(m.controller) : '') })]));
        });
        if (hits.length > 8) { box.appendChild(el('div', { class: 'small text-body-secondary px-1 mt-1', text: (hits.length - 8) + ' more \u2014 keep typing to narrow it down.' })); }
    }
    function renderPick2() {
        var box = document.getElementById('fppBM_qPick');
        box.textContent = '';
        box.classList.toggle('d-none', !qPicked);
        if (!qPicked) { return; }
        var name = qPicked;
        function go(timing) {
            sendCommand('B-Mode - Black out model', [name, timing, 'Manual'], timing === 'Now' ? 'Blacking out ' + name : name + ' goes dark at the end of this song');
            qPicked = null; document.getElementById('fppBM_qSearch').value = ''; renderQuick(); renderPick2();
        }
        box.appendChild(el('div', { class: 'mb-2' }, ['Black out ', el('strong', { text: name }), '?']));
        box.appendChild(el('div', { class: 'd-flex flex-wrap gap-2' }, [
            el('button', { type: 'button', class: 'btn btn-dark', on: { click: function () { go('Now'); } } }, [el('i', { class: 'fas fa-moon' }), ' Black out now']),
            el('button', { type: 'button', class: 'btn btn-outline-secondary', on: { click: function () { go('End of song'); } } }, ['At end of song']),
            el('button', { type: 'button', class: 'btn btn-link', on: { click: function () { qPicked = null; renderPick2(); } } }, ['Cancel'])]));
    }
    $(document).on('input', '#fppBM_qSearch', function () { qPicked = null; renderPick2(); renderQuick(); });
    function renderDark(r) {
        var s = r.state || {}, dk = s.dark || {}, box = document.getElementById('fppBM_dark');
        var byEl = {};
        (r.config.elements || []).forEach(function (e) { byEl[e.id] = e.name; });
        var rows = [];
        Object.keys(dk).sort().forEach(function (m) {
            var d = dk[m];
            rows.push(el('div', { class: 'd-flex align-items-center gap-2 py-1 border-top' }, [
                el('span', { class: 'badge ' + (d.waiting ? 'text-bg-warning' : 'text-bg-dark'), text: d.waiting ? 'SOON' : 'DARK' }),
                el('span', { class: 'me-auto', style: 'min-width:0' }, [el('strong', { text: m }), el('span', { class: 'small text-body-secondary ms-2',
                    text: d.waiting ? 'goes dark when this song ends' : 'by hand' + (d.by && d.by !== 'Manual' ? ' (' + d.by + ')' : '') + (d.since ? ' \u00b7 since ' + hhmm(d.since) : '') })]),
                el('button', { type: 'button', class: 'btn btn-sm btn-outline-success', text: d.waiting ? 'Cancel' : 'Restore',
                    on: { click: function () { sendCommand('B-Mode - Restore model', [m, 'Manual'], 'Restoring ' + m); } } })]));
        });
        var hand = rows.length;
        Object.keys(s.blacked || {}).forEach(function (eid) {
            (s.blacked[eid] || []).forEach(function (m) {
                if (dk[m]) { return; }
                rows.push(el('div', { class: 'd-flex align-items-center gap-2 py-1 border-top' }, [
                    el('span', { class: 'badge text-bg-secondary', text: 'B-MODE' }),
                    el('span', { class: 'me-auto', style: 'min-width:0' }, [el('strong', { text: m }), el('span', { class: 'small text-body-secondary ms-2',
                        text: 'out with ' + (byEl[eid] || 'an element') + ' \u2014 comes back with it' })])]));
            });
        });
        box.textContent = '';
        box.classList.toggle('d-none', !rows.length);
        if (rows.length) {
            box.appendChild(el('div', { class: 'd-flex align-items-center mb-1' }, [el('strong', { class: 'me-auto', text: 'Dark right now' }),
                hand > 1 ? el('button', { type: 'button', class: 'btn btn-sm btn-success', text: 'Restore all by hand',
                    on: { click: function () { sendCommand('B-Mode - Restore model', ['All', 'Manual'], 'Restoring everything blacked out by hand'); } } }) : null]));
            rows.forEach(function (x) { box.appendChild(x); });
        }
        var cnt = document.getElementById('fppBM_darkCount');
        cnt.classList.toggle('d-none', !hand);
        cnt.textContent = hand + ' dark';
        renderQuick();
    }

    function renderChecklist(c) {
        var box = document.getElementById('fppBM_checklist');
        var hasEl = (c.elements || []).length > 0;
        var hasShow = (c.shows || []).some(function (sh) { return sh.aMode && (sh.bModes || []).some(function (b) { return b.playlist && (b.omits || []).length; }); });
        var hasTrig = (c.rules || []).length > 0 || (c.elements || []).some(hasCheck);
        var nChoose = (c.elements || []).filter(function (e) { return hasCheck(e) && e.health.actionChosen === false; }).length +
                      (c.rules || []).filter(function (r) { return r.enabled !== false && r.actionChosen === false; }).length;
        box.textContent = '';
        var done = hasEl && hasShow && hasTrig && !nChoose;
        box.classList.toggle('d-none', done);
        if (done) { return; }
        function item(done, text, tab, sec) {
            return el('li', { class: 'd-flex align-items-center gap-2 mb-1' }, [
                el('i', { class: done ? 'far fa-check-circle text-success' : 'far fa-circle text-body-secondary' }),
                el('span', { class: done ? 'text-body-secondary' : '', text: text }),
                done ? null : el('button', { type: 'button', class: 'btn btn-sm btn-link p-0', 'data-goto': tab, 'data-sec-go': sec || null, text: 'Go' })]);
        }
        box.appendChild(el('div', { class: 'card-body' }, [
            el('div', { class: 'd-flex flex-wrap justify-content-between align-items-center gap-2' }, [
                el('h2', { class: 'h6 mb-0', text: 'Finish setting up B-Mode' }),
                el('button', { type: 'button', class: 'btn btn-sm btn-outline-primary', on: { click: function () { var at = wizStoredStep(); startWizard(isNaN(at) ? 0 : at); } } },
                    [el('i', { class: 'fas fa-magic me-1' }), isNaN(wizStoredStep()) ? 'Open the setup guide' : 'Continue setup'])]),
            el('ul', { class: 'list-unstyled mb-0' }, [
                item(hasEl, 'Add the elements that might need to sit out', 'setup', 'elements'),
                item(hasShow, 'Add a show with a B-Mode playlist that leaves something out', 'setup', 'shows'),
                item(hasTrig, 'Add a trigger (an offline check, weather or an FPP warning)', 'triggers'),
                nChoose ? item(false, 'Choose what happens for ' + nChoose + (nChoose === 1 ? ' check or trigger' : ' checks and triggers') + ' (until then B-Mode notifies you and asks)', 'triggers') : null])]));
    }

    function renderStatus(r) {
        renderChecklist(r.config);
        var db = document.getElementById('fppBM_dryBanner');
        db.textContent = '';
        db.classList.toggle('d-none', !r.config.dryRun);
        if (r.config.dryRun) {
            db.appendChild(el('div', { class: 'd-flex flex-wrap align-items-center gap-2' }, [
                el('i', { class: 'fas fa-flask' }),
                el('span', { class: 'me-auto' }, [el('strong', { text: 'Dry run is on. ' }), 'Triggers only notify you and log what they would do; nothing switches or blacks out on its own. Buttons you press still work.']),
                el('button', { type: 'button', class: 'btn btn-sm btn-light border text-dark', text: 'Turn off dry run', on: { click: function () {
                    setKey('dryRun', false); markDirty(true);
                } } })]));
        }
        var s = r.state || {}, names = {};
        (r.config.elements || []).forEach(function (e) { names[e.id] = e.name; });
        var out = {};
        Object.keys(s.sources || {}).forEach(function (k) {
            (s.sources[k].elements || []).forEach(function (e) { (out[e] = out[e] || []).push(s.sources[k].label || k); });
        });
        (s.applied || []).forEach(function (e) { if (!out[e]) { out[e] = ['its controller is out']; } });
        var badge = document.getElementById('fppBM_badge');
        if (s.pending) { badge.className = 'badge text-bg-warning fs-6'; badge.textContent = 'Change pending'; }
        else if (Object.keys(out).length) { badge.className = 'badge text-bg-primary fs-6'; badge.textContent = 'B-Mode'; }
        else { badge.className = 'badge text-bg-success fs-6'; badge.textContent = 'A-Mode'; }
        if (r.config.dryRun) { badge.textContent += ' \u00b7 dry run'; }
        renderDark(r);

        var en = document.getElementById('fppBM_elementsNow');
        en.textContent = '';
        (r.config.rules || []).filter(function (x) { return x.type === 'time_window' && x.enabled !== false; }).forEach(function (x) {
            var tn = timeTonight(x, Date.now());
            if (!tn.applies) { return; }
            var names = (x.elements || []).length ? x.elements.map(function (i) { var e = r.config.elements.filter(function (y) { return y.id === i; })[0]; return e ? e.name : i; }).join(', ') : 'everything';
            var ed = cfg && cfg.rules.filter(function (y) { return y.id === x.id; })[0];
            en.appendChild(el('div', { class: 'small mb-1 d-flex flex-wrap align-items-center gap-2' }, [
                el('span', {}, [el('i', { class: 'fas fa-clock me-1' }), x.name + ': ' + (tn.skipped ? 'skipped tonight' : (tn.active ? 'in effect now' : 'tonight from ' + clock(x.params.start))) + ' (' + names + ')']),
                ed ? el('button', { type: 'button', class: 'btn btn-sm btn-link p-0', text: tn.skipped ? 'Undo skip' : 'Skip tonight',
                    on: { click: function () { skipTonight(ed, !tn.skipped, renderRules); } } }) : null]));
        });
        var booting = (r.config.elements || []).filter(function (e) { var x = (s.rules || {})['health-' + e.id]; return x && x.starting && !x.tripped; });
        if (booting.length) {
            var gu = Math.max((s.grace && s.grace.until) || 0, Math.max.apply(null, booting.map(function (e) { return (s.graceEl || {})[e.id] || 0; })));
            en.appendChild(el('div', { class: 'small mb-1 text-info-emphasis' }, [el('i', { class: 'fas fa-hourglass-half me-1' }),
                'Starting up: waiting for ' + booting.map(function (e) { return e.name; }).join(', ') + (gu ? ' (checks count from ' + hhmm(gu) + ')' : '')]));
        }
        (r.config.elements || []).forEach(function (e) {
            var isOut = !!out[e.id];
            // Out only through "black out only" (or set to black out): the show keeps playing.
            var srcs = Object.keys(s.sources || {}).filter(function (k) { return (s.sources[k].elements || []).indexOf(e.id) >= 0; });
            var dark = isOut && (srcs.length && srcs.every(function (k) { return s.sources[k].blackoutOnly; }) || !e.onOut.switch);
            en.appendChild(el('div', { class: 'd-flex flex-wrap align-items-center gap-2 mb-1' }, [
                el('span', { class: 'badge ' + (isOut ? (dark ? 'text-bg-dark' : 'text-bg-danger') : 'text-bg-success'), text: isOut ? (dark ? 'DARK' : 'OUT') : 'IN' }),
                el('span', { text: e.name + (isOut ? ' \u2014 ' + out[e.id].join(', ') : '') }),
                (s.power || {})[e.id] ? el('span', { class: 'small ' + ((s.power[e.id].status === 'error') ? 'text-danger' : 'text-body-secondary'),
                    title: s.power[e.id].error || s.power[e.id].detail || '',
                    text: 'power: ' + (s.power[e.id].status === 'cooling down' && s.power[e.id].until
                        ? 'cooling down (plug off at ' + hhmm(s.power[e.id].until) + ')' : (s.power[e.id].status || s.power[e.id].want)) }) : null,
                el('button', { type: 'button', class: 'btn btn-sm btn-link p-0', text: isOut ? 'Bring back' : 'Take out',
                    on: { click: function () { sendCommand(isOut ? 'B-Mode - Return to A-Mode' : 'B-Mode - Enter B-Mode', ['Default', 'Manual', e.name], (isOut ? 'Bringing back ' : 'Taking out ') + e.name); } } }),
                !isOut && e.host.type !== 'fpp_remote' && (e.kind === 'controller' || (e.models || []).length) ?
                    el('button', { type: 'button', class: 'btn btn-sm btn-link p-0', text: 'Black out',
                        on: { click: function () { sendCommand('B-Mode - Enter B-Mode', ['Now', 'Manual', e.name, '', 'Black out only'], 'Blacking out ' + e.name); } } }) : null]));
        });
        if (!(r.config.elements || []).length) { en.textContent = 'No elements set up yet.'; }
        if (held) {
            en.insertBefore(el('div', { class: 'small text-warning-emphasis mb-1' }, [el('i', { class: 'fas fa-pause-circle me-1' }),
                'Some changes are waiting to be applied (see the top of the page). This shows the settings in use now.']), en.firstChild);
        }

        var qbox = document.getElementById('fppBM_questions');
        qbox.textContent = '';
        var want = new URLSearchParams(location.search).get('q');
        Object.keys(s.questions || {}).forEach(function (qid) {
            var q = s.questions[qid];
            qbox.appendChild(el('div', { class: 'alert alert-warning d-flex flex-wrap align-items-center gap-2' + (qid === want ? ' border border-3' : '') }, [
                el('span', { class: 'me-auto', text: q.text + ' (asked ' + hhmm(q.asked) + (q.timeout ? ', taken out at ' + hhmm(q.timeout) + ' if there\u2019s no answer)' : ', open until the show ends)') }),
                el('button', { type: 'button', class: 'btn btn-sm btn-primary', text: q.kind === 'enter' ? 'Enter B-Mode' : 'Return to A-Mode',
                    on: { click: function () { sendCommand('B-Mode - Answer', [qid, 'Yes'], 'Answered'); } } }),
                el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', text: q.kind === 'enter' ? 'Ignore' : 'Stay',
                    on: { click: function () { sendCommand('B-Mode - Answer', [qid, 'No'], 'Answered'); } } })]));
        });

        var mon = !(r.config.rules.length || (r.config.elements || []).some(hasCheck)) ? 'Off (no triggers set up)' : (!r.monitor ? 'Not running (starts with fppd; saving settings starts it)'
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

    var pickWas = null;
    function renderPick(v) {
        var ch = v.choices || [], box = document.getElementById('fppBM_pick'), sel = document.getElementById('fppBM_pickSel');
        var cfgNow = last && last.config ? last.config : cfg;
        var dark = cfgNow ? (cfgNow.elements || []).filter(function (e) { return e.host.type !== 'fpp_remote' && (e.kind === 'controller' || (e.models || []).length); }) : [];
        var many = ch.length > 1 || dark.length > 0;
        box.classList.toggle('d-none', !many);
        $('#fppBM [data-cmd="B-Mode - Enter B-Mode"]').toggleClass('d-none', many);
        $('#fppBM_previewLabel').text(!many ? 'Enter B-Mode now would' : (v.mode && v.mode !== 'A-Mode' ? 'Right now' : 'Everything out would'));
        if (!many) { return; }
        if (sel.value) { pickWas = sel.value; }
        sel.textContent = '';
        var grpB = ch.length ? el('optgroup', { label: 'Switch to a B-Mode playlist' }) : null;
        if (grpB) { sel.appendChild(grpB); }
        ch.forEach(function (c) {
            var o = opt(c.playlist, c.playlist + (c.omits.length ? ' \u2014 leaves out ' + c.omits.join(', ') : ' (no elements ticked)') + (c.current ? ' \u2022 playing' : ''));
            o.disabled = !c.omits.length;
            o.dataset.note = !c.omits.length ? 'Tick the elements this playlist leaves out under Shows.' :
                (c.result && c.result !== c.playlist ? 'Other things are out right now too, so B-Mode would play ' + c.result + ' instead.' :
                 c.result ? 'Plays ' + c.playlist + (c.masked && c.masked.length ? '; masked by presets: ' + c.masked.join(', ') : '') + '.' :
                 'Takes out ' + c.omits.join(', ') + '.');
            grpB.appendChild(o);
        });
        if (dark.length) {
            var grpD = el('optgroup', { label: 'Black out only (keep the show playing)' });
            dark.forEach(function (e) {
                var o = opt('bo:' + e.name, 'Black out ' + e.name);
                o.dataset.note = 'Blacks out ' + e.name + '\u2019s pixels; the playlist keeps playing and pixels further down the string keep their data.';
                grpD.appendChild(o);
            });
            sel.appendChild(grpD);
        }
        sel.appendChild(opt('*', 'Everything out (all elements)'));
        sel.lastChild.dataset.note = 'Takes every element out and plays the playlist that covers the most.';
        var first = ch.filter(function (c) { return c.omits.length && !c.current; })[0];
        sel.value = pickWas && sel.querySelector('option[value="' + CSS.escape(pickWas) + '"]:not([disabled])') ? pickWas : (first ? first.playlist : '*');
        $('#fppBM_pickNote').text(sel.selectedOptions[0] ? sel.selectedOptions[0].dataset.note : '');
    }
    $(document).on('change', '#fppBM_pickSel', function () { pickWas = this.value; $('#fppBM_pickNote').text(this.selectedOptions[0].dataset.note || ''); });
    $(document).on('click', '#fppBM [data-pick]', function () {
        var v = document.getElementById('fppBM_pickSel').value, t = this.getAttribute('data-pick');
        if (v === '*') { sendCommand('B-Mode - Enter B-Mode', [t, 'Manual', 'All'], 'Entering B-Mode (everything out)'); }
        else if (v.indexOf('bo:') === 0) { sendCommand('B-Mode - Enter B-Mode', [t, 'Manual', v.slice(3), '', 'Black out only'], 'Blacking out ' + v.slice(3)); }
        else { sendCommand('B-Mode - Enter B-Mode', [t, 'Manual', 'All', v], 'Entering ' + v); }
    });

    function renderPreview(v) {
        renderPick(v);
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
            if (full || !cfg) {
                var first = !cfg;
                cfg = JSON.parse(JSON.stringify(r.config)); markSaved(); renderAll(); renderSettings(r); setSaveStatus();
                if (first && !r.config.setupDone && (freshInstall(r.config) || !isNaN(wizStoredStep()))) {
                    var at = wizStoredStep();
                    if (isNaN(at)) {
                        setKey('dryRun', true); setKey('notifyEmail', true); setKey('notifyMqtt', false);
                        markDirty(true); at = 0;
                    }
                    startWizard(at);
                }
            }
            else { (cfg.elements || []).forEach(function (ee) { var hv = elementHealth(ee.id); if (hv) { document.querySelectorAll('[data-health="' + ee.id + '"]').forEach(function (hsp) { hsp.textContent = hv; hsp.classList.toggle('text-danger', hv.indexOf('OFFLINE') === 0); }); } });
                (cfg.rules || []).forEach(function (rr) { var sp = rr.id && document.querySelector('[data-rulestatus="' + rr.id + '"]'); if (sp) { sp.textContent = ruleStatus(rr); } }); }
            renderStatus(r);
        });
        if (full || preview || ticks++ % 3 === 0) {
            $.ajax({ url: API + 'preview', dataType: 'json' }).done(renderPreview);
            // Waiting changes: re-check their effect (and notice when the show ends).
            if (held && !saving && !saveTimer && !full) { flush(); }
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
    function openSec(name) {
        var d = document.querySelector('#fppBM details[data-sec="' + name + '"]');
        if (d) {
            d.open = true;
            var sub = d.closest('[data-sub]');
            if (sub) { showSub(sub.getAttribute('data-sub')); }
            var pane = d.closest('[data-pane]');
            if (pane) { showTab(pane.getAttribute('data-pane')); }
        }
    }
    $('#fppBM_addElement').on('click', function () { cfg.elements.push(newElement()); openSec('elements'); renderAll(); markDirty(); });
    $('#fppBM_fromFpp').on('click', function () {
        var box = document.getElementById('fppBM_discover');
        openSec('elements');
        box.classList.remove('d-none');
        renderDiscover();
        loadDiscovery(true);
    });
    $('#fppBM_addShow').on('click', function () { cfg.shows.push({ aMode: '', bModes: [{ playlist: '', omits: [] }] }); openSec('shows'); renderShows(); markDirty(); });
    // Add trigger: pick what kind first, then name it and set it up.
    var TRIGGER_CHOICES = [
        ['wind_gust', 'fa-wind', 'Wind gusts', 'Gusts in the forecast during the show. Good for a mega tree or inflatables.', 'High wind'],
        ['wind_speed', 'fa-wind', 'Steady wind', 'Sustained wind speed in the forecast.', 'Steady wind'],
        ['rain_chance', 'fa-cloud-rain', 'Rain', 'Chance of rain during the show.', 'Rain'],
        ['snowfall', 'fa-snowflake', 'Snow', 'Snow expected during the show, such as snow on a projector lens.', 'Snow'],
        ['nws_alert', 'fa-exclamation-triangle', 'Weather alert (US)', 'A National Weather Service warning or advisory for your location.', 'Weather alert'],
        ['temp_low', 'fa-temperature-low', 'Too cold', 'From the forecast or a sensor, such as a projector that shouldn\u2019t run below a certain temperature.', 'Too cold'],
        ['temp_high', 'fa-temperature-high', 'Too hot', 'From the forecast or a sensor, such as an enclosure that gets too warm.', 'Too hot']
    ];
    var WARNING_CHOICE = ['warning_text', 'fa-exclamation-circle', 'FPP warning', '', 'FPP warning'];
    function renderChooser() {
        var box = document.getElementById('fppBM_ruleChooser');
        box.textContent = '';
        var wxOff = !$('#fppBM_weatherEnabled').prop('checked');
        box.appendChild(el('div', { class: 'd-flex justify-content-between align-items-center mb-2' }, [
            el('strong', { text: 'What kind of weather?' }),
            el('button', { type: 'button', class: 'btn-close', 'aria-label': 'Close', on: { click: function () { box.classList.add('d-none'); } } })]));
        var row = el('div', { class: 'row g-2' });
        TRIGGER_CHOICES.forEach(function (c) {
            var wx = true;
            row.appendChild(el('div', { class: 'col-12 col-sm-6 col-xl-4' }, [
                el('button', { type: 'button', class: 'list-group-item list-group-item-action border rounded w-100 h-100 text-start p-2', on: { click: function () { addTrigger(c); } } }, [
                    el('div', { class: 'fw-semibold' }, [el('i', { class: 'fas ' + c[1] + ' me-2' }), c[2]]),
                    el('div', { class: 'small text-body-secondary', text: c[3] + (wx && wxOff ? (TEMP[c[0]] ? ' (Forecasts are off below; a sensor still works.)' : ' (Forecasts are off below.)') : '') })])]));
        });
        box.appendChild(row);
    }
    function addTrigger(c) {
        var r = { name: c[4], enabled: true, type: c[0], params: {}, elements: [], action: 'ask', actionChosen: false,
                  askTimeoutMin: 15, askAutoSwitch: false, clearMinutes: 10, onClear: 'auto' };
        cfg.rules.push(r);
        openState[itemKey('rule:', r)] = true;
        document.getElementById('fppBM_ruleChooser').classList.add('d-none');
        openSec(c[0] === 'warning_text' ? 'warnings' : 'weather'); renderRules(); markDirty();
        var d = document.querySelector('#fppBM details[data-key="' + itemKey('rule:', r) + '"]');
        if (d) {
            d.open = true;
            d.scrollIntoView({ block: 'start' });
            var nameIn = d.querySelector('input[type=text]');
            if (nameIn) { nameIn.focus(); nameIn.select(); }
        }
    }
    // "Element goes offline": pick the element, then its check is switched on.
    function chooseOffline() {
        var box = document.getElementById('fppBM_offlineChooser');
        box.textContent = '';
        box.appendChild(el('div', { class: 'd-flex justify-content-between align-items-center mb-2' }, [
            el('strong', { text: 'Which element should B-Mode watch?' }),
            el('button', { type: 'button', class: 'btn-close', 'aria-label': 'Close', on: { click: function () { box.classList.add('d-none'); } } })]));
        var cands = cfg.elements.filter(function (e) { return e.host && e.host.type !== 'none' && e.kind !== 'item' && !e.health.enabled; });
        var none = cfg.elements.filter(function (e) { return (!e.host || e.host.type === 'none') && e.kind !== 'item'; });
        // Hardware FPP knows about that isn't an element yet. Controllers your models are on come first.
        var isEl = function (addr) { return cfg.elements.some(function (e) { return e.kind !== 'item' && e.host && e.host.address === addr; }); };
        var fresh = [], seen = {};
        function addFresh(addr, label, sub, make, why) {
            if (!addr || seen[addr] || isEl(addr)) { return; }
            seen[addr] = true; fresh.push({ label: label, sub: sub, make: make, why: why });
        }
        cfg.elements.forEach(function (e) {
            var mc = modelController(e);
            if (mc && !mc.element) {
                var c = disc && disc.controllers.filter(function (x) { return x.address === mc.address; })[0] || { address: mc.address, description: '', models: [] };
                var on = cfg.elements.filter(function (m) { var k = modelController(m); return k && k.address === mc.address; }).map(function (m) { return m.name; });
                addFresh(c.address, c.description || c.address, c.address + ' \u00b7 has ' + on.join(', '), function () { return makeController(c); }, true);
            }
        });
        if (disc) {
            disc.controllers.forEach(function (c) { addFresh(c.address, c.description || c.address, c.address + ' \u00b7 controller', function () { return makeController(c); }); });
            disc.remotes.forEach(function (r) { addFresh(r.address, r.hostname || r.address, (r.type || 'device') + ' \u00b7 ' + r.address, function () { return makeRemote(r); }); });
        }
        function pick(e) {
            e.health.enabled = true;
            openState['off:' + e.id] = true;
            box.classList.add('d-none');
            markDirty(true); renderAll(); editCheck(e);
        }
        if (cands.length) {
            var list = el('div', { class: 'list-group mb-2' });
            cands.forEach(function (e) {
                list.appendChild(el('button', { type: 'button', class: 'list-group-item list-group-item-action', on: { click: function () { pick(e); } } },
                    [el('strong', { text: e.name }), el('span', { class: 'small text-body-secondary ms-2', text: e.host.address || e.host.url || '' })]));
            });
            box.appendChild(el('div', { class: 'small fw-semibold mb-1', text: 'Your elements' }));
            box.appendChild(list);
        }
        if (fresh.length) {
            var fl = el('div', { class: 'list-group mb-1', style: fresh.length > 6 ? 'max-height:16rem;overflow:auto' : null });
            fresh.forEach(function (f) {
                fl.appendChild(el('button', { type: 'button', class: 'list-group-item list-group-item-action', on: { click: function () {
                    var ne = f.make(); cfg.elements.push(ne); pick(ne);
                } } }, [el('strong', { text: f.label }),
                    el('div', { class: 'small text-body-secondary', text: f.sub })]));
            });
            box.appendChild(el('div', { class: 'small fw-semibold mb-1', text: 'From FPP (not added yet)' }));
            box.appendChild(fl);
            box.appendChild(el('div', { class: 'small text-body-secondary mb-2', text: 'Picking one also adds it as an element under Setup, so you can choose what happens when it\u2019s out.' }));
        }
        if (!cands.length && !fresh.length) {
            box.appendChild(el('p', { class: 'small mb-2', text: !disc ? 'Looking for hardware in FPP\u2026' : 'Everything B-Mode can check is already being watched.' }));
            if (!disc) { loadDiscovery(false).always(function () { if (!box.classList.contains('d-none')) { chooseOffline(); } }); }
        }
        if (none.length) {
            box.appendChild(el('div', { class: 'small text-body-secondary' }, [
                'Can\u2019t be checked yet (no hardware set): ' + none.map(function (e) { return e.name; }).join(', ') + '. ',
                el('button', { type: 'button', class: 'btn btn-sm btn-link p-0 align-baseline', text: 'Set it on the element', on: { click: function () { editElement(none[0]); } } })]));
        }
    }
    // Banner after adding from FPP.
    var addedNow = [];
    function noteAdded(name) {
        addedNow.push(name);
        var b = document.getElementById('fppBM_nextBanner');
        b.textContent = '';
        b.appendChild(el('div', {}, [el('strong', { text: 'Added ' + addedNow.join(', ') + '.' }),
            ' Next: add the B-Mode playlists that leave them out, then choose what happens when they go offline (under Triggers). Until you do, B-Mode notifies you and asks before taking them out.']));
        b.appendChild(el('div', { class: 'd-flex flex-wrap gap-3 mt-1' }, [
            el('button', { type: 'button', class: 'btn btn-sm btn-link p-0', 'data-goto': 'setup', 'data-sub-go': 'shows' }, ['Go to Shows ', el('i', { class: 'fas fa-arrow-right' })]),
            el('button', { type: 'button', class: 'btn btn-sm btn-link p-0', 'data-goto': 'triggers' }, ['Triggers ', el('i', { class: 'fas fa-arrow-right' })]),
            el('button', { type: 'button', class: 'btn btn-sm btn-link p-0 ms-auto text-body-secondary', text: 'Dismiss',
                on: { click: function () { addedNow = []; b.classList.add('d-none'); } } })]));
        b.classList.remove('d-none');
    }
    $('#fppBM_addRule').on('click', function () {
        var box = document.getElementById('fppBM_ruleChooser');
        openSec('weather');
        renderChooser();
        box.classList.remove('d-none');
        box.scrollIntoView({ block: 'nearest' });
    });
    $('#fppBM_addOffline').on('click', function () {
        var box = document.getElementById('fppBM_offlineChooser');
        openSec('offline');
        chooseOffline();
        box.classList.remove('d-none');
        box.scrollIntoView({ block: 'nearest' });
    });
    $('#fppBM_addWarning').on('click', function () { addTrigger(WARNING_CHOICE); });
    $('#fppBM_addTime').on('click', function () {
        var r = { name: 'Quiet hours', enabled: true, type: 'time_window', params: { start: '22:00', end: '', days: [0, 1, 2, 3, 4, 5, 6], exclude: [], skip: '' },
                  elements: [], action: 'auto', actionChosen: true, askTimeoutMin: 15, askAutoSwitch: false, clearMinutes: 0, onClear: 'auto', quiet: true };
        cfg.rules.push(r);
        openState[itemKey('rule:', r)] = true;
        openSec('time'); renderRules(); markDirty();
        var d = document.querySelector('#fppBM details[data-key="' + itemKey('rule:', r) + '"]');
        if (d) { d.open = true; d.scrollIntoView({ block: 'start' }); var n = d.querySelector('input[type=text]'); if (n) { n.focus(); n.select(); } }
    });
    $('#fppBM_runSetup').on('click', function () { startWizard(0); });
    $('#fppBM').on('change input', '#fppBM_notifyMqtt, #fppBM_notifyEmail, #fppBM_emailTo', function () { setTimeout(renderNotifyNotes, 0); });
    $('#fppBM').on('input', '[data-key]:not([type=number])', function () { markDirty(); });
    // Switching °F/°C converts the temperature triggers' numbers so they mean the same thing.
    var shownUnit = null;     // the unit the triggers' numbers are in (set when settings load)
    $('#fppBM').on('change', '#fppBM_tempUnit', function () {
        var to = this.value, from = shownUnit || 'F';
        shownUnit = to;
        if (to === from) { return; }
        var conv = function (v) { return Math.round((to === 'C' ? (v - 32) * 5 / 9 : v * 9 / 5 + 32) * 10) / 10; };
        (cfg.rules || []).forEach(function (r) {
            if (TEMP[r.type] && r.params && r.params.enter !== undefined) { r.params.enter = conv(r.params.enter); r.params.exit = conv(r.params.exit); }
        });
        cfg.tempUnit = to;
        renderRules();
    });
    $('#fppBM').on('change', '[data-key]', function () { markDirty(true); });
    $('#fppBM_testNotify').on('click', function () {
        var b = $(this).prop('disabled', true);
        whenSaved(function () { $.ajax({ url: API + 'testnotify', method: 'POST', dataType: 'json', timeout: 70000 }).done(function (x) {
            var parts = [];
            if (x.mqtt !== null && x.mqtt !== undefined) { parts.push('Home Assistant: ' + (x.mqtt ? 'sent' : 'failed')); }
            if (x.email !== null && x.email !== undefined) { parts.push('Email: ' + (x.email ? 'sent' : 'failed')); }
            (x.detail || []).forEach(function (d) { parts.push(d); });
            $.jGrowl(parts.join(' \u00b7 ') || x.error || 'No channels are turned on.', { themeState: (x.mqtt === false || x.email === false || x.error) ? 'danger' : 'success' });
        }).fail(function (x) { $.jGrowl('Test failed (HTTP ' + x.status + ')', { themeState: 'danger' }); })
          .always(function () { b.prop('disabled', false); }); });
    });

    // Section cards remember open/closed too.
    document.querySelectorAll('#fppBM details[data-sec]').forEach(function (d) {
        var key = 'sec:' + d.getAttribute('data-sec');
        if (key in openState) { d.open = !!openState[key]; }
        d.addEventListener('toggle', function () { openState[key] = d.open; saveOpen(); });
    });
    // Buttons inside a summary must not toggle it.
    document.getElementById('fppBM').addEventListener('click', function (ev) {
        var b = ev.target.closest('button');
        if (b && b.closest('summary')) { ev.preventDefault(); }
    });
    $('#fppBM [data-expand], #fppBM [data-collapse]').on('click', function () {
        var open = this.hasAttribute('data-expand');
        var list = document.getElementById(this.getAttribute(open ? 'data-expand' : 'data-collapse'));
        list.closest('details').open = true;
        list.querySelectorAll('details.fppBM-item').forEach(function (d) { d.open = open; });
    });
    $('#fppBM_clearHistory').on('click', function () {
        if (!window.confirm('Delete the B-Mode history on this player?')) { return; }
        $.ajax({ url: API + 'clearhistory', method: 'POST', dataType: 'json' })
            .done(function (r) { $.jGrowl(r.message, { themeState: r.ok ? 'success' : 'danger' }); refresh(false); });
    });

    loadLists().always(function () { refresh(true); loadDiscovery(false); });
    setInterval(function () { if (!document.hidden) { refresh(false); } }, 5000);
    window.addEventListener('beforeunload', function (e) { if (unsaved()) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>

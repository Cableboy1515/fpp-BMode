<?php
/*
 * fpp-BMode API routes, answered at /api/plugin/fpp-BMode/...
 * FPP loads this on every /api request: function definitions only, all
 * prefixed with the plugin name. Mode changes are not here: the page runs
 * the plugin's FPP Commands through /api/command, the same path a GPIO
 * button, the scheduler or Home Assistant use.
 */

function getEndpointsfppBMode()
{
    return array(
        array('method' => 'GET',  'endpoint' => 'status',     'callback' => 'fppBMode_status'),
        array('method' => 'GET',  'endpoint' => 'preview',    'callback' => 'fppBMode_preview'),
        array('method' => 'POST', 'endpoint' => 'config',     'callback' => 'fppBMode_saveConfig'),
        array('method' => 'POST', 'endpoint' => 'impact',     'callback' => 'fppBMode_impact'),
        array('method' => 'POST', 'endpoint' => 'check/:rule', 'callback' => 'fppBMode_check'),
        array('method' => 'POST', 'endpoint' => 'testnotify', 'callback' => 'fppBMode_testNotify'),
        array('method' => 'POST', 'endpoint' => 'clearhistory', 'callback' => 'fppBMode_clearHistory'),
        array('method' => 'GET',  'endpoint' => 'discover',   'callback' => 'fppBMode_discover'),
        array('method' => 'GET',  'endpoint' => 'elementNames', 'callback' => 'fppBMode_elementNames'),
        array('method' => 'GET',  'endpoint' => 'bModeNames', 'callback' => 'fppBMode_bModeNames'),
        array('method' => 'GET',  'endpoint' => 'darkNames', 'callback' => 'fppBMode_darkNames'),
        array('method' => 'POST', 'endpoint' => 'power/:element/:action', 'callback' => 'fppBMode_powerTest'),
        array('method' => 'GET',  'endpoint' => 'fppSensors', 'callback' => 'fppBMode_fppSensors'),
        array('method' => 'POST', 'endpoint' => 'skip/:rule/:on', 'callback' => 'fppBMode_skip'),
    );
}

function fppBMode_paths()
{
    global $settings;
    $media = !empty($settings['mediaDirectory']) ? $settings['mediaDirectory'] : '/home/fpp/media';
    return array(
        'media' => $media,
        'config' => $media . '/config/plugin.fpp-BMode.json',
        'data' => $media . '/plugindata/fpp-BMode',
        'plugins' => !empty($settings['pluginDirectory']) ? $settings['pluginDirectory'] : $media . '/plugins',
        'logs' => !empty($settings['logDirectory']) ? $settings['logDirectory'] : $media . '/logs',
    );
}

// Runs lib/swap.py with fixed action words; request data only ever reaches
// it on stdin (config JSON) or as a validated rule id.
function fppBMode_python($args, $stdin = null, $timeout = 30)
{
    $p = fppBMode_paths();
    $cmd = 'MEDIADIR=' . escapeshellarg($p['media']) . ' LOGDIR=' . escapeshellarg($p['logs'])
        . ' timeout ' . intval($timeout) . ' python3 ' . escapeshellarg(__DIR__ . '/lib/swap.py');
    foreach ($args as $a) {
        $cmd .= ' ' . escapeshellarg($a);
    }
    $proc = proc_open($cmd, array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
    if (!is_resource($proc)) {
        return array(1, '');
    }
    if ($stdin !== null) {
        fwrite($pipes[0], $stdin);
    }
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $rc = proc_close($proc);
    return array($rc, $out);
}

function fppBMode_readJson($f)
{
    $j = is_readable($f) ? json_decode(@file_get_contents($f), true) : null;
    return is_array($j) ? $j : null;
}

function fppBMode_monitorRunning($dataDir)
{
    $pid = intval(@file_get_contents($dataDir . '/monitor.pid'));
    if ($pid <= 0) {
        return false;
    }
    $cmdline = @file_get_contents('/proc/' . $pid . '/cmdline');
    return $cmdline !== false && strpos($cmdline, 'monitor') !== false;
}

// GET /api/plugin/fpp-BMode/status
function fppBMode_status()
{
    global $settings;
    $p = fppBMode_paths();
    $config = fppBMode_readJson($p['config']);
    if ($config === null) {
        list($rc, $out) = fppBMode_python(array('save-config'), '{}');
        $config = json_decode($out, true);
    }
    $history = array();
    $hf = $p['data'] . '/history.jsonl';
    if (is_readable($hf)) {
        foreach (array_slice(file($hf, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), -60) as $line) {
            $h = json_decode($line, true);
            if (is_array($h)) {
                $history[] = $h;
            }
        }
    }
    if (is_array($config) && !empty($config['haToken'])) {
        $config['haToken'] = '********';      // never sent to the browser
    }
    return json(array(
        'config' => $config,
        'state' => fppBMode_readJson($p['data'] . '/state.json'),
        'history' => array_reverse($history),
        'monitor' => fppBMode_monitorRunning($p['data']),
        'brightnessPlugin' => is_dir($p['plugins'] . '/fpp-brightness'),
        'location' => (!empty($settings['Latitude']) && !empty($settings['Longitude'])),
        'mqttConfigured' => !empty($settings['MQTTHost']),
        'emailConfigured' => !empty($settings['emailserver']),
        'emailDefaultTo' => isset($settings['emailtoemail']) ? $settings['emailtoemail'] : '',
        'hostName' => isset($settings['HostName']) ? $settings['HostName'] : 'FPP',
        'now' => time(),
    ));
}

// POST /api/plugin/fpp-BMode/config   (JSON body; normalised by swapcore)
function fppBMode_saveConfig()
{
    $body = file_get_contents('php://input');
    if (!is_array(json_decode($body, true))) {
        return json(array('ok' => false, 'message' => 'Expected a JSON object'));
    }
    $args = array('save-config');
    if (isset($_GET['timing']) && in_array($_GET['timing'], array('song', 'now'), true)) {
        $args[] = $_GET['timing'];
    }
    list($rc, $out) = fppBMode_python($args, $body);
    $cfg = json_decode($out, true);
    if ($rc !== 0 || !is_array($cfg)) {
        return json(array('ok' => false, 'message' => 'Could not save settings (see the plugin log)'));
    }
    return json(array('ok' => true, 'message' => 'Saved', 'config' => $cfg));
}

// POST /api/plugin/fpp-BMode/impact  - what saving this config would do now (saves nothing)
function fppBMode_impact()
{
    $body = file_get_contents('php://input');
    if (!is_array(json_decode($body, true))) {
        return json(array('error' => 'Expected a JSON object'));
    }
    list($rc, $out) = fppBMode_python(array('impact'), $body);
    $r = json_decode($out, true);
    if ($rc !== 0 || !is_array($r)) {
        return json(array('error' => 'Could not work out the effect (see the plugin log)'));
    }
    return json($r);
}

// GET /api/plugin/fpp-BMode/preview  - read-only dry run of a mode change
function fppBMode_preview()
{
    list($rc, $out) = fppBMode_python(array('preview'), null, 15);
    $j = json_decode($out, true);
    return json(is_array($j) ? $j : array('error' => 'Preview unavailable'));
}

// POST /api/plugin/fpp-BMode/check/:rule  - run one rule's check now
function fppBMode_check()
{
    $rule = params('rule');
    if (!preg_match('/^[a-z0-9-]{1,48}$/', $rule)) {
        return json(array('error' => 'Bad rule id'));
    }
    list($rc, $out) = fppBMode_python(array('check', $rule), null, 40);
    $j = json_decode($out, true);
    return json(is_array($j) ? $j : array('error' => 'Check failed (see the plugin log)'));
}

// POST /api/plugin/fpp-BMode/power/:element/:action  - test an element's plug / projector (on, off, check)
function fppBMode_powerTest()
{
    $el = params('element');
    $action = params('action');
    if (!preg_match('/^[a-z0-9-]{1,48}$/', $el) || !in_array($action, array('on', 'off', 'check'), true)) {
        return json(array('error' => 'Bad request'));
    }
    list($rc, $out) = fppBMode_python(array('powertest', $el, $action), null, 30);
    $j = json_decode($out, true);
    return json(is_array($j) ? $j : array('error' => 'Test failed (see the plugin log)'));
}

// POST /api/plugin/fpp-BMode/skip/:rule/on|off  - Skip tonight for a time-of-day trigger (or undo)
function fppBMode_skip()
{
    $rule = params('rule');
    $on = params('on');
    if (!preg_match('/^[a-z0-9-]{1,64}$/', $rule) || !in_array($on, array('on', 'off'), true)) {
        return json(array('error' => 'Bad request'));
    }
    list($rc, $out) = fppBMode_python(array('skip', $rule, $on), null, 15);
    $j = json_decode($out, true);
    return json(is_array($j) ? $j : array('error' => 'Could not change it (see the plugin log)'));
}

// GET /api/plugin/fpp-BMode/fppSensors?host=  - temperature sensors on this FPP or another one
function fppBMode_fppSensors()
{
    $host = isset($_GET['host']) ? trim($_GET['host']) : '';
    if ($host !== '' && !preg_match('/^[A-Za-z0-9.\-:\[\]]{1,253}$/', $host)) {
        return json(array('error' => 'Bad address', 'sensors' => array()));
    }
    list($rc, $out) = fppBMode_python(array('fppsensors', $host), null, 15);
    $j = json_decode($out, true);
    return json(is_array($j) ? $j : array('error' => 'Could not read sensors', 'sensors' => array()));
}

// POST /api/plugin/fpp-BMode/testnotify
function fppBMode_testNotify()
{
    list($rc, $out) = fppBMode_python(array('test-notify'), null, 60);
    $j = json_decode($out, true);
    return json(is_array($j) ? $j : array('error' => 'Test failed (see the plugin log)'));
}

// GET /api/plugin/fpp-BMode/discover  - models, controllers and devices FPP knows
function fppBMode_discover()
{
    list($rc, $out) = fppBMode_python(array('discover'), null, 30);
    $j = json_decode($out, true);
    return json(is_array($j) ? $j : array('error' => 'Discovery failed (see the plugin log)'));
}

// GET /api/plugin/fpp-BMode/elementNames  - for the FPP command editor's list
function fppBMode_elementNames()
{
    $p = fppBMode_paths();
    $cfg = fppBMode_readJson($p['config']);
    $names = array('All');
    if ($cfg && isset($cfg['elements']) && is_array($cfg['elements'])) {
        foreach ($cfg['elements'] as $e) {
            if (isset($e['name'])) {
                $names[] = $e['name'];
            }
        }
    }
    return json($names);
}

// GET /api/plugin/fpp-BMode/bModeNames  - B-Mode playlists, for the command editor
function fppBMode_bModeNames()
{
    $p = fppBMode_paths();
    $cfg = fppBMode_readJson($p['config']);
    $names = array('');
    if ($cfg && isset($cfg['shows']) && is_array($cfg['shows'])) {
        foreach ($cfg['shows'] as $sh) {
            foreach ((isset($sh['bModes']) && is_array($sh['bModes'])) ? $sh['bModes'] : array() as $b) {
                if (!empty($b['playlist']) && !in_array($b['playlist'], $names, true)) {
                    $names[] = $b['playlist'];
                }
            }
        }
    }
    return json($names);
}

// GET /api/plugin/fpp-BMode/darkNames  - models blacked out by hand, for the command editor
function fppBMode_darkNames()
{
    $p = fppBMode_paths();
    $st = fppBMode_readJson($p['data'] . '/state.json');
    $names = array('All');
    if ($st && isset($st['dark']) && is_array($st['dark'])) {
        foreach (array_keys($st['dark']) as $m) {
            $names[] = $m;
        }
    }
    return json($names);
}

// POST /api/plugin/fpp-BMode/clearhistory
function fppBMode_clearHistory()
{
    $p = fppBMode_paths();
    $f = $p['data'] . '/history.jsonl';
    $ok = !file_exists($f) || @file_put_contents($f, '', LOCK_EX) !== false;
    return json(array('ok' => $ok, 'message' => $ok ? 'History cleared' : 'Could not clear the history'));
}
?>

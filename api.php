<?php
/*
 * fpp-BMode API routes, answered at /api/plugin/fpp-BMode/...
 * FPP loads this on every /api request: function definitions only, all
 * prefixed with the plugin name. Actions (switch/return/cancel) are not
 * here: the page runs the plugin's FPP Commands through /api/command, the
 * same path a GPIO button, the scheduler or Home Assistant use.
 */

function getEndpointsfppBMode()
{
    return array(
        array('method' => 'GET',  'endpoint' => 'status',  'callback' => 'fppBMode_status'),
        array('method' => 'GET',  'endpoint' => 'preview', 'callback' => 'fppBMode_preview'),
        array('method' => 'POST', 'endpoint' => 'config',  'callback' => 'fppBMode_saveConfig'),
    );
}

function fppBMode_paths()
{
    global $settings;
    $media = !empty($settings['mediaDirectory']) ? $settings['mediaDirectory'] : '/home/fpp/media';
    return array(
        'media' => $media,
        'config' => $media . '/config/plugin.fpp-BMode.json',
        'state' => $media . '/plugindata/fpp-BMode/state.json',
        'plugins' => !empty($settings['pluginDirectory']) ? $settings['pluginDirectory'] : $media . '/plugins',
        'logs' => !empty($settings['logDirectory']) ? $settings['logDirectory'] : $media . '/logs',
    );
}

function fppBMode_defaults()
{
    return array(
        'pairs' => array(), 'matchMode' => 'song', 'noMatch' => 'top', 'defaultTiming' => 'song',
        'returnMode' => 'either', 'holdMinutes' => 15, 'fadeAudio' => true, 'fadeLights' => false,
        'fadeOutSeconds' => 2, 'fadeIn' => false, 'fadeInSeconds' => 2, 'stayAlternate' => true,
        'enforceScheduleEnd' => true,
    );
}

// Same rules as swapcore.normalize_config(): unknown keys dropped, values clamped.
function fppBMode_normalize($in)
{
    $c = fppBMode_defaults();
    if (!is_array($in)) {
        return $c;
    }
    $enums = array(
        'matchMode' => array('song', 'position', 'song_position'),
        'noMatch' => array('top', 'skip'),
        'defaultTiming' => array('song', 'now'),
        'returnMode' => array('either', 'manual', 'auto'),
    );
    foreach ($enums as $k => $allowed) {
        if (isset($in[$k]) && in_array($in[$k], $allowed, true)) {
            $c[$k] = $in[$k];
        }
    }
    $ranges = array('holdMinutes' => array(0, 240), 'fadeOutSeconds' => array(1, 10), 'fadeInSeconds' => array(1, 10));
    foreach ($ranges as $k => $r) {
        if (isset($in[$k]) && is_numeric($in[$k])) {
            $c[$k] = max($r[0], min($r[1], intval($in[$k])));
        }
    }
    foreach (array('fadeAudio', 'fadeLights', 'fadeIn', 'stayAlternate', 'enforceScheduleEnd') as $k) {
        if (isset($in[$k])) {
            $c[$k] = (bool) $in[$k];
        }
    }
    $clean = function ($s) {
        // Playlist/preset names: printable text only, bounded.
        $s = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', (string) $s));
        return mb_substr($s, 0, 128);
    };
    $pairs = array();
    if (isset($in['pairs']) && is_array($in['pairs'])) {
        foreach (array_slice($in['pairs'], 0, 20) as $p) {
            if (!is_array($p)) {
                continue;
            }
            $n = $clean(isset($p['normal']) ? $p['normal'] : '');
            $a = $clean(isset($p['alternate']) ? $p['alternate'] : '');
            if ($n === '' || $a === '' || $n === $a) {
                continue;
            }
            $lists = array();
            foreach (array('switchPresets', 'returnPresets') as $k) {
                $lists[$k] = array();
                if (isset($p[$k]) && is_array($p[$k])) {
                    foreach (array_slice($p[$k], 0, 10) as $x) {
                        $x = $clean($x);
                        if ($x !== '') {
                            $lists[$k][] = $x;
                        }
                    }
                }
            }
            $pairs[] = array('normal' => $n, 'alternate' => $a,
                'switchPresets' => $lists['switchPresets'], 'returnPresets' => $lists['returnPresets']);
        }
    }
    $c['pairs'] = $pairs;
    return $c;
}

function fppBMode_readJson($f)
{
    $j = is_readable($f) ? json_decode(@file_get_contents($f), true) : null;
    return is_array($j) ? $j : null;
}

// GET /api/plugin/fpp-BMode/status
function fppBMode_status()
{
    $p = fppBMode_paths();
    return json(array(
        'config' => fppBMode_normalize(fppBMode_readJson($p['config'])),
        'state' => fppBMode_readJson($p['state']),
        'brightnessPlugin' => is_dir($p['plugins'] . '/fpp-brightness'),
        'now' => time(),
    ));
}

// POST /api/plugin/fpp-BMode/config   (JSON body)
function fppBMode_saveConfig()
{
    $p = fppBMode_paths();
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) {
        return json(array('ok' => false, 'message' => 'Expected a JSON object'));
    }
    $c = fppBMode_normalize($in);
    $tmp = $p['config'] . '.tmp';
    if (@file_put_contents($tmp, json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX) === false
        || !@rename($tmp, $p['config'])) {
        return json(array('ok' => false, 'message' => 'Could not write ' . basename($p['config'])));
    }
    @file_put_contents($p['logs'] . '/plugin-fpp-BMode.log',
        date('Y-m-d H:i:s') . ' INFO Settings saved (' . count($c['pairs']) . " pair(s))\n", FILE_APPEND | LOCK_EX);
    return json(array('ok' => true, 'message' => 'Saved', 'config' => $c));
}

// GET /api/plugin/fpp-BMode/preview  - read-only dry run
function fppBMode_preview()
{
    $p = fppBMode_paths();
    $cmd = 'MEDIADIR=' . escapeshellarg($p['media']) . ' LOGDIR=' . escapeshellarg($p['logs'])
        . ' timeout 15 python3 ' . escapeshellarg(__DIR__ . '/lib/swap.py') . ' preview 2>/dev/null';
    $out = array();
    exec($cmd, $out);
    $j = json_decode(implode("\n", $out), true);
    return json(is_array($j) ? $j : array('error' => 'Preview unavailable'));
}
?>

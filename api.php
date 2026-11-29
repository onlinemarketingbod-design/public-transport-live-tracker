<?php
declare(strict_types=1);

/**
 * Abfahrten-Dashboard Lennigstraße 8, Mainz – Daten-Schnittstelle.
 * Sammelt Abfahrten (Transitous oder RMV-Echtzeit), Wetter (Open-Meteo), DWD-Warnungen (Bright Sky)
 * und optional den Müllkalender (iCal) und gibt alles als ein JSON aus. Alles mit kurzem Datei-Cache,
 * damit die Anbieter nicht bei jedem Seitenaufruf belastet werden.
 */

define('ABFAHRTEN_APP', true);
$cfg = require __DIR__ . '/config.inc.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow');

date_default_timezone_set('Europe/Berlin');
$now = time();
$errors = [];

// ── Hilfsfunktionen ─────────────────────────────────────────────────────────

function http_get(string $url, int $timeout = 8): ?string
{
    $ua = 'abfahrten-dashboard/1.0';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT => $ua,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($body !== false && $code >= 200 && $code < 300) ? (string)$body : null;
    }
    $ctx = stream_context_create(['http' => [
        'timeout' => $timeout,
        'header' => "User-Agent: $ua\r\n",
        'ignore_errors' => true,
    ]]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        return null;
    }
    $status = $http_response_header[0] ?? '';
    return preg_match('#\s2\d\d\s#', $status) ? $body : null;
}

/** Mehrere Adressen gleichzeitig laden (statt nacheinander). Ergebnis: gleiche Schlüssel, Inhalt oder null. */
function http_get_multi(array $urls, int $timeout = 10): array
{
    $out = [];
    if (!function_exists('curl_multi_init')) {
        foreach ($urls as $k => $u) {
            $out[$k] = http_get($u, $timeout);
        }
        return $out;
    }
    $mh = curl_multi_init();
    $hs = [];
    foreach ($urls as $k => $u) {
        $ch = curl_init($u);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT => 'abfahrten-dashboard/1.0',
        ]);
        curl_multi_add_handle($mh, $ch);
        $hs[$k] = $ch;
    }
    do {
        $st = curl_multi_exec($mh, $running);
        if ($running) {
            curl_multi_select($mh, 1.0);
        }
    } while ($running && $st === CURLM_OK);
    foreach ($hs as $k => $ch) {
        $body = curl_multi_getcontent($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $out[$k] = ($body !== null && $body !== '' && $code >= 200 && $code < 300) ? (string)$body : null;
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    return $out;
}

function cache_file(string $key): string
{
    $dir = __DIR__ . '/cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir . '/' . preg_replace('/[^a-z0-9_-]/i', '_', $key) . '.json';
}

/** Gespeicherten Wert lesen, wenn er jünger als $ttl Sekunden ist (sonst null). */
function cache_peek(string $key, int $ttl)
{
    $f = cache_file($key);
    if (!is_file($f)) {
        return null;
    }
    $old = json_decode((string)file_get_contents($f), true);
    return (is_array($old) && ($old['t'] ?? 0) > time() - $ttl) ? ($old['v'] ?? null) : null;
}

function cache_put(string $key, $value): void
{
    @file_put_contents(cache_file($key), json_encode(['t' => time(), 'v' => $value], JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/** Holt $fn() höchstens alle $ttl Sekunden neu; bei Fehler gilt der letzte gespeicherte Stand weiter. */
function cached(string $key, int $ttl, callable $fn)
{
    $dir = __DIR__ . '/cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $file = $dir . '/' . preg_replace('/[^a-z0-9_-]/i', '_', $key) . '.json';
    $old = null;
    if (is_file($file)) {
        $old = json_decode((string)file_get_contents($file), true);
        if (is_array($old) && ($old['t'] ?? 0) > time() - $ttl) {
            return $old['v'];
        }
    }
    $fresh = $fn();
    if ($fresh !== null) {
        @file_put_contents($file, json_encode(['t' => time(), 'v' => $fresh], JSON_UNESCAPED_UNICODE), LOCK_EX);
        return $fresh;
    }
    return is_array($old) ? $old['v'] : null;
}

function get_json(string $url, int $timeout = 8): ?array
{
    $raw = http_get($url, $timeout);
    if ($raw === null) {
        return null;
    }
    $d = json_decode($raw, true);
    return is_array($d) ? $d : null;
}

function hhmm(int $ts): string
{
    return date('H:i', $ts);
}

function pick_group(string $headsign, array $cfg): string
{
    foreach ($cfg['north_keywords'] as $k) {
        if (stripos($headsign, $k) !== false) {
            return 'north';
        }
    }
    return 'south';
}

function line_colors(string $bg, string $fg): array
{
    $bg = ltrim($bg, '#');
    $fg = ltrim($fg, '#');
    return [
        'color' => preg_match('/^[0-9a-f]{6}$/i', $bg) ? '#' . strtolower($bg) : '#555555',
        'textColor' => preg_match('/^[0-9a-f]{6}$/i', $fg) ? '#' . strtolower($fg) : '#ffffff',
    ];
}

// ── Abfahrten: Transitous (Fahrplan) ────────────────────────────────────────

function departures_transitous(array $cfg, int $now): ?array
{
    $groups = [];
    $any = false;
    foreach ($cfg['transitous_stops'] as $gid => $stopId) {
        $url = 'https://api.transitous.org/api/v1/stoptimes?n=20&radius=0&stopId=' . rawurlencode($stopId);
        $d = get_json($url);
        if ($d === null) {
            continue;
        }
        $any = true;
        foreach (($d['stopTimes'] ?? []) as $s) {
            $dep = strtotime($s['place']['departure'] ?? '') ?: 0;
            $sch = strtotime($s['place']['scheduledDeparture'] ?? '') ?: $dep;
            if (!$dep) {
                continue;
            }
            $tripId = (string)($s['tripId'] ?? '');
            $groups[$gid][] = [
                'k' => substr(md5($tripId . $dep), 0, 12),
                'src' => 't',
                'ref' => $tripId,
                'line' => (string)($s['routeShortName'] ?? '?'),
                'mode' => strtolower((string)($s['mode'] ?? 'bus')),
                'headsign' => (string)($s['headsign'] ?? ''),
                'ts' => $dep,
                'time' => hhmm($dep),
                'planTime' => hhmm($sch),
                'delay' => (int)round(($dep - $sch) / 60),
                'realtime' => (bool)($s['realTime'] ?? false),
                'cancelled' => (bool)($s['cancelled'] ?? false) || (bool)($s['tripCancelled'] ?? false),
                'operator' => (string)($s['agencyName'] ?? ''),
                'vehicle' => '',
                'platform' => '',
                'warn' => false,
            ] + line_colors((string)($s['routeColor'] ?? ''), (string)($s['routeTextColor'] ?? ''));
        }
    }
    return $any ? ['source' => 'Transitous', 'groups' => $groups] : null;
}

// ── Abfahrten: RMV-Echtzeit (nur mit accessId) ──────────────────────────────

function departures_rmv(array $cfg, int $now): ?array
{
    $key = $cfg['rmv_access_id'];
    $d = get_json('https://www.rmv.de/hapi/departureBoard?format=json&maxJourneys=50&duration=300&accessId=' . rawurlencode($key)
        . '&id=' . rawurlencode((string)$cfg['rmv_stop_id']), 10);
    if ($d === null || !isset($d['Departure'])) {
        return null;
    }
    $groups = [];
    foreach ($d['Departure'] as $x) {
        $sched = strtotime(($x['date'] ?? '') . ' ' . ($x['time'] ?? ''));
        if (!$sched) {
            continue;
        }
        $hasRt = !empty($x['rtTime']);
        $dep = $hasRt ? (strtotime(($x['rtDate'] ?? $x['date']) . ' ' . $x['rtTime']) ?: $sched) : $sched;
        $p = $x['ProductAtStop'] ?? ($x['Product'][0] ?? []);
        $line = (string)($p['displayNumber'] ?? $p['line'] ?? preg_replace('/^(Bus|Tram)\s*/u', '', (string)($x['name'] ?? '?')));
        $vehicle = (string)($p['catOutL'] ?? '');
        $head = (string)($x['direction'] ?? '');
        $track = (string)($x['rtTrack'] ?? $x['track'] ?? '');
        if ($track !== '') {
            $gid = ($track === $cfg['rmv_north_track']) ? 'north' : 'south';
        } else {
            $gid = pick_group($head, $cfg);
        }
        $ref = (string)($x['JourneyDetailRef']['ref'] ?? '');
        $groups[$gid][] = [
            'k' => substr(md5($ref . $sched), 0, 12),
            'src' => 'r',
            'ref' => $ref,
            'line' => $line,
            'mode' => (stripos($vehicle, 'bahn') !== false || stripos((string)($p['name'] ?? ''), 'Tram') === 0) ? 'tram' : 'bus',
            'headsign' => $head,
            'ts' => $dep,
            'time' => hhmm($dep),
            'planTime' => hhmm($sched),
            'delay' => (int)round(($dep - $sched) / 60),
            'realtime' => $hasRt,
            'cancelled' => !empty($x['cancelled']),
            'operator' => (string)($p['operatorInfo']['name'] ?? $p['operator'] ?? ''),
            'vehicle' => $vehicle,
            'platform' => $track,
            'warn' => !empty($x['Messages']['Message']),
        ] + line_colors((string)($p['icon']['backgroundColor']['hex'] ?? ''), (string)($p['icon']['foregroundColor']['hex'] ?? ''));
    }
    return ['source' => 'RMV', 'groups' => $groups];
}

// ── Detailansicht einer Fahrt (beim Antippen): weitere Halte, Hinweise ──────

function clean_text(string $s, int $max = 500): string
{
    $s = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], ' ', $s)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    return mb_strlen($s) > $max ? mb_substr($s, 0, $max - 1) . '…' : $s;
}

function short_stop(string $name): string
{
    return preg_replace('/^Mainz[ ,]\s*/u', '', $name);
}

function detail_rmv(array $cfg, string $ref): ?array
{
    $d = get_json('https://www.rmv.de/hapi/journeyDetail?format=json&accessId=' . rawurlencode($cfg['rmv_access_id'])
        . '&id=' . rawurlencode($ref), 10);
    if ($d === null || empty($d['Stops']['Stop'])) {
        return null;
    }
    $all = $d['Stops']['Stop'];
    $cur = -1;
    foreach ($all as $i => $s) {
        if ((string)($s['extId'] ?? '') === (string)$cfg['rmv_stop_id']) {
            $cur = $i;
            break;
        }
    }
    $stops = [];
    foreach (array_slice($all, $cur + 1) as $s) {
        $plan = (string)($s['arrTime'] ?? $s['depTime'] ?? '');
        $rt = (string)($s['rtArrTime'] ?? $s['rtDepTime'] ?? '');
        $delay = 0;
        if ($plan !== '' && $rt !== '') {
            $delay = (int)round((strtotime("2000-01-01 $rt") - strtotime("2000-01-01 $plan")) / 60);
        }
        $stops[] = [
            'name' => short_stop((string)($s['name'] ?? '')),
            'time' => substr($rt !== '' ? $rt : $plan, 0, 5),
            'delay' => $delay,
            'lat' => isset($s['lat']) ? round((float)$s['lat'], 6) : null,
            'lon' => isset($s['lon']) ? round((float)$s['lon'], 6) : null,
        ];
    }
    $route = [];
    foreach ($all as $s) {
        if (isset($s['lat'], $s['lon'])) {
            $route[] = [round((float)$s['lat'], 6), round((float)$s['lon'], 6)];
        }
    }
    $msgs = [];
    foreach (($d['Messages']['Message'] ?? []) as $m) {
        if (isset($m['act']) && $m['act'] === 'False') {
            continue;
        }
        $head = clean_text((string)($m['head'] ?? ''), 160);
        $text = clean_text((string)($m['text'] ?? $m['lead'] ?? ''), 500);
        if ($head !== '' || $text !== '') {
            $msgs[] = ['head' => $head, 'text' => $text];
        }
    }
    return ['stops' => array_slice($stops, 0, 60), 'messages' => array_slice($msgs, 0, 3), 'route' => array_slice($route, 0, 80)];
}

function detail_transitous(array $cfg, string $tripId): ?array
{
    $d = get_json('https://api.transitous.org/api/v1/trip?tripId=' . rawurlencode($tripId), 10);
    $leg = $d['legs'][0] ?? null;
    if (!$leg) {
        return null;
    }
    $all = array_merge($leg['intermediateStops'] ?? [], [$leg['to']]);
    $cur = -1;
    foreach ($all as $i => $s) {
        if (stripos((string)($s['name'] ?? ''), $cfg['stop_name']) !== false) {
            $cur = $i;
            break;
        }
    }
    $stops = [];
    foreach (array_slice($all, $cur + 1) as $s) {
        $t = strtotime($s['arrival'] ?? $s['departure'] ?? '') ?: 0;
        $p = strtotime($s['scheduledArrival'] ?? $s['scheduledDeparture'] ?? '') ?: $t;
        $stops[] = [
            'name' => short_stop((string)$s['name']),
            'time' => $t ? hhmm($t) : '',
            'delay' => (int)round(($t - $p) / 60),
            'lat' => isset($s['lat']) ? round((float)$s['lat'], 6) : null,
            'lon' => isset($s['lon']) ? round((float)$s['lon'], 6) : null,
        ];
    }
    $route = [];
    foreach (array_merge([$leg['from']], $all) as $s) {
        if (isset($s['lat'], $s['lon'])) {
            $route[] = [round((float)$s['lat'], 6), round((float)$s['lon'], 6)];
        }
    }
    return ['stops' => array_slice($stops, 0, 60), 'messages' => [], 'route' => array_slice($route, 0, 80)];
}

if (isset($_GET['detail'])) {
    $ref = (string)$_GET['detail'];
    $src = (string)($_GET['src'] ?? '');
    if ($ref === '' || strlen($ref) > 700 || preg_match('/[\x00-\x1f]/', $ref) || !in_array($src, ['r', 't'], true)) {
        http_response_code(400);
        echo json_encode(['error' => 'bad request']);
        exit;
    }
    // alte Detail-Zwischenspeicher aufräumen
    foreach (glob(__DIR__ . '/cache/detail_*.json') ?: [] as $f) {
        if (@filemtime($f) < $now - 3600) {
            @unlink($f);
        }
    }
    $det = cached('detail_' . $src . md5($ref), 30, fn() => $src === 'r' && $cfg['rmv_access_id'] !== ''
        ? detail_rmv($cfg, $ref) : ($src === 't' ? detail_transitous($cfg, $ref) : null));
    echo json_encode($det ?? ['error' => 'nicht verfügbar'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// ── Wetter (Open-Meteo, kostenlos für nicht-kommerzielle Nutzung) ───────────

function weather(array $cfg): ?array
{
    $lat = $cfg['lat'];
    $lon = $cfg['lon'];
    $w = get_json("https://api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon"
        . '&current=temperature_2m,apparent_temperature,relative_humidity_2m,wind_speed_10m,precipitation,weather_code,is_day'
        . '&hourly=temperature_2m,precipitation_probability'
        . '&daily=temperature_2m_max,temperature_2m_min,sunrise,sunset'
        . '&forecast_days=4&timezone=Europe%2FBerlin');
    if (!$w || empty($w['current'])) {
        return null;
    }
    $c = $w['current'];
    $out = [
        'temp' => $c['temperature_2m'],
        'feels' => $c['apparent_temperature'],
        'humidity' => $c['relative_humidity_2m'],
        'wind' => $c['wind_speed_10m'],
        'rain' => $c['precipitation'],
        'code' => $c['weather_code'],
        'sunrise' => substr($w['daily']['sunrise'][0] ?? '', 11, 5),
        'sunset' => substr($w['daily']['sunset'][0] ?? '', 11, 5),
        'days' => [],
        'hours' => [],
    ];
    foreach (($w['daily']['time'] ?? []) as $i => $day) {
        $out['days'][] = [
            'date' => $day,
            'max' => $w['daily']['temperature_2m_max'][$i],
            'min' => $w['daily']['temperature_2m_min'][$i],
        ];
    }
    $curHour = substr($c['time'], 0, 13); // YYYY-MM-DDTHH
    foreach (($w['hourly']['time'] ?? []) as $i => $t) {
        if (substr($t, 0, 13) >= $curHour && count($out['hours']) < 8) {
            $out['hours'][] = [
                'h' => substr($t, 11, 5),
                'temp' => $w['hourly']['temperature_2m'][$i],
                'pop' => $w['hourly']['precipitation_probability'][$i],
            ];
        }
    }
    $aq = get_json("https://air-quality-api.open-meteo.com/v1/air-quality?latitude=$lat&longitude=$lon&current=pm2_5");
    $out['pm25'] = $aq['current']['pm2_5'] ?? null;
    return $out;
}

// ── Amtliche Warnungen (DWD über Bright Sky) ────────────────────────────────

function warning(array $cfg, int $now): ?array
{
    $d = get_json('https://api.brightsky.dev/alerts?lat=' . $cfg['lat'] . '&lon=' . $cfg['lon']);
    if ($d === null) {
        return null;
    }
    $rank = ['minor' => 1, 'moderate' => 2, 'severe' => 3, 'extreme' => 4];
    $best = null;
    foreach (($d['alerts'] ?? []) as $a) {
        $onset = strtotime($a['onset'] ?? $a['effective'] ?? '') ?: 0;
        $exp = strtotime($a['expires'] ?? '') ?: PHP_INT_MAX;
        if ($exp < $now || $onset > $now + 12 * 3600) {
            continue;
        }
        $r = $rank[$a['severity'] ?? 'minor'] ?? 1;
        if ($best === null || $r > $best['r']) {
            $best = [
                'r' => $r,
                'headline' => (string)($a['headline_de'] ?? $a['event_de'] ?? 'Amtliche Warnung'),
                'text' => (string)($a['description_de'] ?? ''),
                'severity' => (string)($a['severity'] ?? ''),
            ];
        }
    }
    return ['alert' => $best]; // alert = null → keine Warnung (und das ist ein gültiges Ergebnis)
}

// ── Müllkalender ────────────────────────────────────────────────────────────
// Zwischengespeichert wird: ['Restabfall' => [ts1, ts2, …], …]. Die Tage bis zur Leerung werden erst beim Ausgeben berechnet.

function parse_ics(string $raw, int $now): array
{
    if (!mb_check_encoding($raw, 'UTF-8')) {
        $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
    }
    $raw = preg_replace("/\r?\n[ \t]/", '', $raw); // iCal-Zeilenfaltung auflösen
    $today = strtotime('today', $now);
    $dates = [];
    foreach (preg_split('/BEGIN:VEVENT/', $raw) as $ev) {
        if (!preg_match('/DTSTART[^:\r\n]*:(\d{4})(\d{2})(\d{2})/', $ev, $m) || !preg_match('/SUMMARY[^:\r\n]*:([^\r\n]+)/', $ev, $s)) {
            continue;
        }
        $ts = strtotime("$m[1]-$m[2]-$m[3] 00:00:00");
        $name = trim(str_replace(['\\,', '\\;', '\\n'], [',', ';', ' '], $s[1]));
        if ($ts >= $today) {
            $dates[$name][] = $ts;
        }
    }
    foreach ($dates as $name => $list) {
        sort($list);
        $dates[$name] = array_slice(array_values(array_unique($list)), 0, 200);
    }
    return $dates;
}

/** "KAW Restabfall-Tonne" → "Restabfall" */
function waste_label(string $name): string
{
    $label = trim(preg_replace(['/^KAW\s+/u', '/[-\s]?Tonne$/u'], '', $name));
    return $label !== '' ? $label : $name;
}

/** Kürzel für Adresszeile/Auswahl: "Gelber Sack" → "gelber-sack" */
function waste_slug(string $label): string
{
    $s = strtr(mb_strtolower($label), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}

/** Farbe und Symbol je Abfallart (nur für die Anzeige). */
function waste_style(string $slug): array
{
    $map = [
        'restabfall' => ['#1b1c1f', '🗑️'],
        'restmuell' => ['#1b1c1f', '🗑️'],
        'gelber-sack' => ['#e0b400', '♻️'],
        'papier' => ['#6a896b', '📄'],
        'glas' => ['#d32f2f', '🍾', '#1b1c1f'], // dritter Wert: zweite Farbe (Rot-Schwarz)
        'bio' => ['#7a4a21', '🍃'],
        'bioabfall' => ['#7a4a21', '🍃'],
    ];
    return ($map[$slug] ?? ['#777777', '🗑️']) + [2 => null];
}

/** iCal-Text maskieren und auf 75 Byte lange Zeilen umbrechen. */
function ics_line(string $line): string
{
    $out = '';
    while (strlen($line) > 74) {
        $cut = 74;
        while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) { // nicht mitten in einem UTF-8-Zeichen trennen
            $cut--;
        }
        $out .= substr($line, 0, $cut) . "\r\n ";
        $line = substr($line, $cut);
    }
    return $out . $line . "\r\n";
}

/** Optional: fertiger iCal-Link statt Müllmax. */
function waste_ics(array $cfg, int $now): ?array
{
    $raw = http_get($cfg['waste_ics_url'], 15);
    return $raw === null ? null : parse_ics($raw, $now);
}

/** Wert eines <input>-Feldes anhand seines Namens (Attributreihenfolge egal). */
function html_input(string $html, string $name): ?string
{
    if (preg_match_all('/<input\b[^>]*>/i', $html, $tags)) {
        foreach ($tags[0] as $tag) {
            if (preg_match('/\bname="' . preg_quote($name, '/') . '"/i', $tag)) {
                return preg_match('/\bvalue="([^"]*)"/i', $tag, $v) ? html_entity_decode($v[1]) : '';
            }
        }
    }
    return null;
}

/** Müllmax (Entsorgungsbetrieb Mainz): Adresse durchklicken und die iCal-Datei erzeugen lassen. */
function waste_muellmax(array $cfg, int $now, ?string &$why = null): ?array
{
    if (!function_exists('curl_init')) {
        $why = 'PHP-curl fehlt';
        return null;
    }
    $mm = $cfg['waste_muellmax'];
    $svc = $mm['service'];
    $url = 'https://www.muellmax.de/abfallkalender/' . strtolower($svc) . '/res/' . $svc . 'Start.php';
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_COOKIEFILE => '',
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
    ]);
    $call = function (?array $post) use ($ch, $url, &$why): ?string {
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, $post !== null);
        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $body = curl_exec($ch);
        if ($body === false || (int)curl_getinfo($ch, CURLINFO_HTTP_CODE) >= 400) {
            $why = 'Müllmax nicht erreichbar';
            return null;
        }
        if (strpos((string)$body, 'Abfragelimit') !== false) {
            $why = 'ratelimit';
            return null;
        }
        return (string)$body;
    };

    $html = $call(null);
    $ses = $html === null ? null : html_input($html, 'mm_ses');
    if ($ses === null) {
        $why = $why ?: 'Müllmax-Startseite unerwartet';
        return null;
    }

    // 1. "Abfuhrtermine" wählen
    $html = $call(['mm_ses' => $ses, 'mm_aus_ort.x' => 0, 'mm_aus_ort.y' => 0]);
    if ($html === null) {
        return null;
    }
    $ses = html_input($html, 'mm_ses') ?? $ses;

    // 2. Straße suchen
    $html = $call(['mm_ses' => $ses, 'xxx' => 1, 'mm_frm_str_name' => $mm['street'], 'mm_aus_str_txt_submit' => 'suchen']);
    if ($html === null) {
        return null;
    }
    $ses = html_input($html, 'mm_ses') ?? $ses;

    // 3. Straße auswählen (nur falls mehrere Treffer)
    if (strpos($html, 'name="mm_frm_str_sel"') !== false) {
        $html = $call(['mm_ses' => $ses, 'xxx' => 1, 'mm_frm_str_sel' => $mm['street'], 'mm_aus_str_sel_submit' => 'weiter']);
        if ($html === null) {
            return null;
        }
        $ses = html_input($html, 'mm_ses') ?? $ses;
    }

    // 4. Hausnummer auswählen
    if (strpos($html, 'mm_frm_hnr_sel') !== false) {
        $value = null;
        if (preg_match_all('/<option\b[^>]*value="([^"]+)"/i', $html, $opts)) {
            foreach ($opts[1] as $o) {
                $parts = explode(';', $o);
                if (($parts[2] ?? $parts[0]) === (string)$mm['house']) {
                    $value = $o;
                    break;
                }
            }
        }
        if ($value === null) {
            $why = 'Hausnummer nicht gefunden';
            return null;
        }
        $html = $call(['mm_ses' => $ses, 'xxx' => 1, 'mm_frm_hnr_sel' => $value, 'mm_aus_hnr_sel_submit' => 'weiter']);
        if ($html === null) {
            return null;
        }
        $ses = html_input($html, 'mm_ses') ?? $ses;
    }

    // 5. iCalendar wählen
    $html = $call(['mm_ses' => $ses, 'xxx' => 1, 'mm_ica_auswahl' => 'iCalendar-Datei']);
    if ($html === null) {
        return null;
    }
    $ses = html_input($html, 'mm_ses') ?? $ses;

    // 6. alle Abfallarten ankreuzen und die Datei erzeugen
    $post = ['mm_ses' => $ses, 'xxx' => 1, 'mm_frm_type' => 'termine'];
    if (preg_match_all('/<input\b[^>]*>/i', $html, $tags)) {
        foreach ($tags[0] as $tag) {
            if (preg_match('/\bname="(mm_frm_fra[^"]*)"/i', $tag, $n) && preg_match('/\bvalue="([^"]*)"/i', $tag, $v)) {
                $post[$n[1]] = $v[1];
            }
        }
    }
    if (count($post) <= 3) {
        $why = 'Keine Abfallarten für die Adresse';
        return null;
    }
    $post['mm_ica_gen'] = 'iCalendar-Datei laden';
    $ics = $call($post);
    if ($ics === null) {
        return null;
    }
    $dates = parse_ics($ics, $now);
    if (!$dates) {
        $why = 'Keine Termine im Kalender';
    }
    return $dates ?: null;
}

/**
 * Müllmax sperrt bei zu vielen Abfragen für 24 Stunden – deshalb: Erfolg 12 h merken (4 h, wenn der bekannte
 * Kalender in weniger als 60 Tagen endet – damit neue Termine, z. B. für das nächste Jahr, schnell übernommen werden),
 * nach einem Fehler 3 h (nach einer Sperre 24 h) gar nicht erneut fragen.
 */
function waste_cached(array $cfg, int $now): ?array
{
    $dir = __DIR__ . '/cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $file = $dir . '/waste.json';
    $old = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
    $old = is_array($old) ? $old : [];
    $last = 0;
    foreach (($old['v'] ?? []) as $list) {
        foreach ($list as $ts) {
            $last = max($last, (int)$ts);
        }
    }
    $ttl = ($last > 0 && $last < $now + 60 * 86400) ? 4 * 3600 : 12 * 3600;
    if (!empty($old['v']) && $last >= strtotime('today', $now) && ($old['t'] ?? 0) > $now - $ttl) {
        return $old['v'];
    }
    if (($old['retry'] ?? 0) > $now) {
        return $old['v'] ?? null;
    }
    $why = null;
    $v = !empty($cfg['waste_muellmax']) ? waste_muellmax($cfg, $now, $why) : waste_ics($cfg, $now);
    if ($v !== null) {
        @file_put_contents($file, json_encode(['t' => $now, 'v' => $v, 'retry' => 0]), LOCK_EX);
        return $v;
    }
    $old['retry'] = $now + ($why === 'ratelimit' ? 24 : 3) * 3600;
    $old['why'] = $why;
    @file_put_contents($file, json_encode($old), LOCK_EX);
    return $old['v'] ?? null;
}

// ── Livekarte: Fahrzeuge mit Streckenverlauf und Positionen ─────────────────
// ?live=1  → Fahrzeuge der nächsten Abfahrten (Fahrzeiten je Halt + zuletzt gemeldete Position)
// ?geo=KEY → Streckenverlauf (ändert sich nie, wird vom Browser einmal geladen)

/** Google-Polyline (Breite/Länge, 5 Nachkommastellen) → [[lat, lon], …] */
function polyline_decode(string $str): array
{
    $i = 0;
    $n = strlen($str);
    $lat = 0;
    $lon = 0;
    $pts = [];
    while ($i < $n) {
        foreach ([0, 1] as $axis) {
            $shift = 0;
            $res = 0;
            do {
                $b = ord($str[$i++]) - 63;
                $res |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20 && $i < $n);
            $d = ($res & 1) ? ~($res >> 1) : ($res >> 1);
            if ($axis === 0) {
                $lat += $d;
            } else {
                $lon += $d;
            }
        }
        $pts[] = [round($lat / 1e5, 5), round($lon / 1e5, 5)];
    }
    return $pts;
}

/** Zu jedem Halt den nächstgelegenen Punkt auf der Strecke finden (nie rückwärts). */
function stop_indices(array $pts, array $stops): array
{
    $idx = [];
    $from = 0;
    foreach ($stops as $s) {
        $best = $from;
        $bd = INF;
        for ($j = $from, $c = count($pts); $j < $c; $j++) {
            $dy = $pts[$j][0] - $s['lat'];
            $dx = ($pts[$j][1] - $s['lon']) * 0.64; // grob: Längengrad ist hier ~0,64 so "lang" wie Breitengrad
            $d = $dy * $dy + $dx * $dx;
            if ($d < $bd) {
                $bd = $d;
                $best = $j;
            }
        }
        $idx[] = $best;
        $from = $best;
    }
    return $idx;
}

function stop_ts(array $s, string $kind): ?int
{
    // $kind = 'arr' | 'dep' – bevorzugt Echtzeit
    $t = $s['rt' . ucfirst($kind) . 'Time'] ?? $s[$kind . 'Time'] ?? null;
    $d = $s['rt' . ucfirst($kind) . 'Date'] ?? $s[$kind . 'Date'] ?? null;
    if ($t === null || $d === null) {
        return null;
    }
    return strtotime("$d $t") ?: null;
}

/** Eine Fahrt vom RMV laden und auf das Nötige reduzieren. */
function live_url(array $cfg, string $ref): string
{
    return 'https://www.rmv.de/hapi/journeyDetail?format=json&poly=1&polyEnc=GPA&accessId=' . rawurlencode($cfg['rmv_access_id'])
        . '&id=' . rawurlencode($ref);
}

function live_vehicle(array $cfg, string $ref): ?array
{
    return live_vehicle_from($cfg, get_json(live_url($cfg, $ref), 10));
}

function live_vehicle_from(array $cfg, ?array $d): ?array
{
    if ($d === null || empty($d['Stops']['Stop'])) {
        return null;
    }
    $all = $d['Stops']['Stop'];
    $ids = [];
    $stops = [];
    $me = -1;
    foreach ($all as $i => $s) {
        $ids[] = (string)($s['extId'] ?? '');
        if ((string)($s['extId'] ?? '') === (string)$cfg['rmv_stop_id']) {
            $me = $i;
        }
        $arr = stop_ts($s, 'arr');
        $dep = stop_ts($s, 'dep');
        $stops[] = [$arr ?? $dep, $dep ?? $arr, short_stop((string)($s['name'] ?? ''))];
    }
    $key = md5(implode(',', $ids));
    // Streckenverlauf nur speichern, wenn wir ihn noch nicht haben
    cached('geo_' . $key, 6 * 3600, function () use ($d, $all) {
        $enc = $d['PolylineGroup']['polylineDesc'][0]['crdEncYX'] ?? null;
        if (!is_string($enc) || $enc === '') {
            return null;
        }
        $pts = polyline_decode($enc);
        if (count($pts) < 2) {
            return null;
        }
        $st = array_map(fn($s) => ['lat' => (float)$s['lat'], 'lon' => (float)$s['lon']], $all);
        return ['pts' => $pts, 'idx' => stop_indices($pts, $st)];
    });
    $pos = isset($d['lastPos']['lat']) ? ['lat' => (float)$d['lastPos']['lat'], 'lon' => (float)$d['lastPos']['lon']] : null;
    return ['g' => $key, 'me' => $me, 'stops' => $stops, 'pos' => $pos];
}

function cache_gc(string $pattern, int $maxAge, int $now): void
{
    foreach (glob(__DIR__ . '/cache/' . $pattern) ?: [] as $f) {
        if (@filemtime($f) < $now - $maxAge) {
            @unlink($f);
        }
    }
}

if (isset($_GET['geo'])) {
    $key = (string)$_GET['geo'];
    $geo = preg_match('/^[a-f0-9]{32}$/', $key) ? cached('geo_' . $key, 6 * 3600, fn() => null) : null;
    if (!$geo) {
        http_response_code(404);
        echo json_encode(['error' => 'unbekannt']);
        exit;
    }
    header('Cache-Control: public, max-age=21600');
    echo json_encode($geo);
    exit;
}

if (isset($_GET['live'])) {
    $out = ['now' => $now, 'stop' => ['lat' => $cfg['stop_lat'], 'lon' => $cfg['stop_lon'], 'name' => $cfg['stop_name']], 'vehicles' => []];
    if ($cfg['rmv_access_id'] === '') {
        echo json_encode($out);
        exit;
    }
    if (mt_rand(1, 20) === 1) {
        cache_gc('jd_*.json', 600, $now);
        cache_gc('geo_*.json', 7 * 86400, $now);
    }
    $dep = cached('dep_rmv', 30, fn() => departures_rmv($cfg, $now));
    $winMin = min(90, max(5, (int)($_GET['win'] ?? 22))); // Fahrzeuge der nächsten N Minuten (Standard 22)
    $cands = [];
    foreach (($dep['groups'] ?? []) as $gid => $items) {
        foreach ($items as $it) {
            if (($it['src'] ?? '') === 'r' && $it['ref'] !== '' && $it['ts'] >= $now - 20 && $it['ts'] <= $now + $winMin * 60) {
                $cands[] = $it + ['group' => $gid];
            }
        }
    }
    usort($cands, fn($a, $b) => $a['ts'] <=> $b['ts']);
    $slice = array_slice($cands, 0, 7);
    $found = [];
    $todo = [];
    foreach ($slice as $i => $it) {
        $v = cache_peek('jd_' . md5($it['ref']), 10);
        if ($v !== null) {
            $found[$i] = $v;
        } else {
            $todo[$i] = live_url($cfg, $it['ref']);
        }
    }
    if ($todo) {   // alles, was nicht frisch gespeichert ist, gleichzeitig beim RMV abfragen
        $bodies = http_get_multi($todo, 10);
        foreach ($todo as $i => $u) {
            $d = isset($bodies[$i]) ? json_decode($bodies[$i], true) : null;
            $v = is_array($d) ? live_vehicle_from($cfg, $d) : null;
            if ($v !== null) {
                cache_put('jd_' . md5($slice[$i]['ref']), $v);
            } else {
                $v = cache_peek('jd_' . md5($slice[$i]['ref']), 600); // sonst der letzte Stand
            }
            if ($v !== null) {
                $found[$i] = $v;
            }
        }
    }
    foreach ($slice as $i => $it) {
        $v = $found[$i] ?? null;
        if (!$v) {
            continue;
        }
        $out['vehicles'][] = [
            'k' => $it['k'],
            'line' => $it['line'],
            'mode' => $it['mode'],
            'color' => $it['color'],
            'textColor' => $it['textColor'],
            'headsign' => $it['headsign'],
            'group' => $it['group'],
            'eta' => $it['ts'],
            'delay' => $it['delay'],
            'realtime' => $it['realtime'],
            'g' => $v['g'],
            'me' => $v['me'],
            'pos' => $v['pos'],
            'stops' => $v['stops'],
        ];
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// ── Zusammenbau ─────────────────────────────────────────────────────────────

// ── Kalender-Abo / .ics-Datei der Müllabholungen (?ical=1&arten=restabfall,papier) ──
// Liest nur den Zwischenspeicher (siehe waste_cached) – belastet das Müllmax-Portal also nicht zusätzlich.
if (isset($_GET['ical'])) {
    $dates = (!empty($cfg['waste_muellmax']) || $cfg['waste_ics_url'] !== '') ? waste_cached($cfg, $now) : null;
    if (!$dates) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Müllkalender gerade nicht verfügbar.';
        exit;
    }
    $want = array_filter(array_map('trim', explode(',', (string)($_GET['arten'] ?? ''))));
    $today = strtotime('today', $now);
    $stamp = gmdate('Ymd\THis\Z', (int)(@filemtime(__DIR__ . '/cache/waste.json') ?: $now));

    header_remove('Cache-Control');
    // Nie aus dem Browser-Zwischenspeicher liefern, sonst erscheinen nach einer Änderung noch stundenlang die alten Titel.
    // ?view=1 zeigt die Datei als Text im Browser (zum Nachschauen).
    header('Content-Type: ' . (isset($_GET['view']) ? 'text/plain' : 'text/calendar') . '; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
    if (isset($_GET['dl'])) {
        header('Content-Disposition: attachment; filename="muellabholung.ics"');
    }
    $o = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Studis-Mainz//Muellabholung//DE\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n";
    $o .= ics_line('X-WR-CALNAME:Müllabholung');
    $o .= "X-WR-TIMEZONE:Europe/Berlin\r\nREFRESH-INTERVAL;VALUE=DURATION:PT12H\r\nX-PUBLISHED-TTL:PT12H\r\n";
    foreach ($dates as $name => $list) {
        $label = waste_label($name);
        $slug = waste_slug($label);
        if ($want && !in_array($slug, $want, true)) {
            continue;
        }
        [, $icon] = waste_style($slug);
        foreach ($list as $ts) {
            if ($ts < $today) {
                continue;
            }
            $o .= "BEGIN:VEVENT\r\n";
            $o .= ics_line('UID:' . $slug . '-' . date('Ymd', $ts) . '@studis-mainz.de');
            // SEQUENCE/LAST-MODIFIED: Kalender-Apps übernehmen eine Änderung (z. B. neuer Titel) bei bereits importierten Terminen
            // nur, wenn die Nummer höher ist. Bei jeder Änderung an Titel/Beschreibung bitte SEQUENCE um 1 erhöhen.
            $o .= "DTSTAMP:$stamp\r\nSEQUENCE:2\r\nLAST-MODIFIED:20261120T014500Z\r\n";
            $o .= 'DTSTART;VALUE=DATE:' . date('Ymd', $ts) . "\r\n";
            $o .= 'DTEND;VALUE=DATE:' . date('Ymd', strtotime('+1 day', $ts)) . "\r\n";
            $title = str_replace(' ', '-', $label) . '-Müllabfuhr'; // z. B. "Glas-Müllabfuhr", "Gelber-Sack-Müllabfuhr"
            $o .= ics_line('SUMMARY:' . $icon . ' ' . $title);
            $o .= ics_line('DESCRIPTION:' . $title . ' – laut Entsorgungsbetrieb Mainz. Bitte am Vorabend rausstellen.');
            $o .= "TRANSP:TRANSPARENT\r\n";
            // Erinnerung am Vorabend um 18:00 Uhr
            $o .= "BEGIN:VALARM\r\nACTION:DISPLAY\r\nDESCRIPTION:Morgen: " . $title . "\r\nTRIGGER:-PT6H\r\nEND:VALARM\r\n";
            $o .= "END:VEVENT\r\n";
        }
    }
    echo $o . "END:VCALENDAR\r\n";
    exit;
}


$dep = null;
if ($cfg['rmv_access_id'] !== '') {
    $dep = cached('dep_rmv', 30, fn() => departures_rmv($cfg, $now));
    if ($dep === null) {
        $errors[] = 'RMV-Echtzeit nicht erreichbar – Fahrplandaten werden angezeigt.';
    }
}
if ($dep === null) {
    $dep = cached('dep_transitous', 20, fn() => departures_transitous($cfg, $now));
}

$groupsOut = [];
$realtime = false;
foreach (['south', 'north'] as $gid) {
    $items = array_values(array_filter($dep['groups'][$gid] ?? [], fn($x) => $x['ts'] >= $now - 30));
    usort($items, fn($a, $b) => $a['ts'] <=> $b['ts']);
    $items = array_slice($items, 0, (int)$cfg['departures_per_group']);
    foreach ($items as $x) {
        $realtime = $realtime || $x['realtime'];
    }
    $groupsOut[] = ['id' => $gid, 'title' => $cfg['group_titles'][$gid], 'items' => $items];
}
if ($dep === null) {
    $errors[] = 'Abfahrten derzeit nicht abrufbar.';
}

$wx = cached('weather', 600, fn() => weather($cfg));
$warn = cached('warning', 300, fn() => warning($cfg, $now));
$wasteOut = null;
$wasteTypes = [];
$wasteNote = null;
if (!empty($cfg['waste_muellmax']) || $cfg['waste_ics_url'] !== '') {
    $dates = waste_cached($cfg, $now);
    $today = strtotime('today', $now);
    $tmp = [];
    foreach (($dates ?? []) as $name => $list) {
        $label = waste_label($name);
        $slug = waste_slug($label);
        [$color, $icon, $color2] = waste_style($slug);
        $wasteTypes[] = ['slug' => $slug, 'name' => $label, 'color' => $color, 'color2' => $color2, 'icon' => $icon];
        foreach ($list as $ts) {
            if ($ts >= $today) {
                $tmp[] = ['name' => $label, 'slug' => $slug, 'color' => $color, 'color2' => $color2, 'ts' => $ts, 'days' => (int)round(($ts - $today) / 86400)];
                break;
            }
        }
    }
    usort($tmp, fn($a, $b) => $a['ts'] <=> $b['ts']);
    $wasteOut = array_slice($tmp, 0, 4) ?: null;
    if (!$wasteOut && $dates) {
        $wasteNote = 'Die nächsten Termine hat der Entsorgungsbetrieb noch nicht veröffentlicht. Sie erscheinen hier automatisch, sobald sie da sind.';
    }
}

echo json_encode([
    'now' => $now,
    'place' => $cfg['place_label'],
    'stop' => $cfg['stop_name'],
    'stopPos' => ['lat' => $cfg['stop_lat'], 'lon' => $cfg['stop_lon']],
    'departures' => [
        'source' => $dep['source'] ?? null,
        'live' => $realtime || ($dep['source'] ?? '') === 'RMV',
        'rmvConfigured' => $cfg['rmv_access_id'] !== '',
        'groups' => $groupsOut,
    ],
    'weather' => $wx,
    'warning' => $warn['alert'] ?? null,
    'waste' => $wasteOut,
    'wasteTypes' => $wasteTypes,
    'wasteNote' => $wasteNote,
    'errors' => $errors,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

<?php
declare(strict_types=1);
// Abfahrten-Dashboard Lennigstraße 8, Mainz – Seite. Die Daten kommen von api.php (alle 30 s neu).
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Robots-Tag: noindex, nofollow');

// Vollständige Adresse dieses Ordners (für die Link-Vorschau in WhatsApp & Co. müssen Bild und Seite absolute Adressen haben)
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$host = preg_replace('/[^a-zA-Z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'studis-mainz.de'));
$dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/abfahrten/index.php'))), '/');
$base = ($https ? 'https' : 'http') . '://' . $host . $dir . '/';
$pageTitle = 'Straßenbahn- und Buslinien & Müllabfuhrzeiten Lennigstraße Mainz';
$pageDesc = 'Live-Abfahrten von Bus und Bahn, Müllabfuhr-Termine, Wetter und Livekarte für die Lennigstraße in Mainz-Neustadt.';
?><!DOCTYPE html>
<html lang="de" class="clean">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
<meta name="description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
<meta name="robots" content="noindex, nofollow">
<!-- Link-Vorschau (WhatsApp, Telegram, iMessage, Facebook …): breites Bild 1200 x 630 -->
<meta property="og:type" content="website">
<meta property="og:locale" content="de_DE">
<meta property="og:site_name" content="studis-mainz.de">
<meta property="og:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:url" content="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:image" content="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>share.png?v=7">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Emblem aus Straßenbahn und Mülltonne mit dem Text Bus, Bahn und Müllabfuhr">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
<meta name="twitter:image" content="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>share.png?v=7">
<link rel="icon" type="image/png" sizes="64x64" href="favicon.png?v=4">
<link rel="manifest" href="manifest.webmanifest?v=2">
<link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=4">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="theme-color" content="#ffffff">
<style>
/* Alle Größen in rem; 1 rem folgt der Bildschirmgröße, ein Wandtablet wird so ohne Scrollen gefüllt.
   Am Handy: ein Bereich nach dem anderen, per Tabs (Radio-Buttons, ohne Skript). */
:root {
  --bg: #ececec; --panel: #fff; --line: #d2d2d2; --text: #000; --dim: #5c5c5c; --accent: #1e1e1e; --on-accent: #fff;
  --late: #c62828; --early: #2e7d32; --south: #1a56c4; --north: #8e3fb0; --alert: #c62828; --gap: .6rem;
}
@media (prefers-color-scheme: dark) {
  :root {
    --bg: #000; --panel: #111; --line: #333; --text: #fff; --dim: #aaa; --accent: #f0f0f0; --on-accent: #000;
    --late: #ff7066; --early: #5cd678; --south: #6eaaff; --north: #ce8ceb; --alert: #ff7066;
  }
}
* { box-sizing: border-box; margin: 0; padding: 0; }
html { height: 100%; font-size: 1.1vw; font-size: min(1.1vw, 1.76vh); }
body {
  height: 100%; overflow: hidden; background: var(--bg); color: var(--text); line-height: 1.25;
  font-family: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
}
ul, ol { list-style: none; }
em { font-style: normal; }
body > input, .tabs { display: none; }
main {
  height: 100vh; padding: var(--gap); display: grid; gap: var(--gap);
  grid-template-columns: 1fr 1fr; grid-template-rows: auto auto minmax(0, 1.35fr) minmax(0, 1fr);
  grid-template-areas: "top top" "transit waste" "transit map" "transit weather";
}
main.no-waste { grid-template-rows: auto minmax(0, 1.35fr) minmax(0, 1fr); grid-template-areas: "top top" "transit map" "transit weather"; }
.top { grid-area: top; } .transit { grid-area: transit; } .waste { grid-area: waste; } .weather { grid-area: weather; } .map { grid-area: map; }
.panel {
  position: relative; min-width: 0; min-height: 0; overflow: hidden; padding: .7rem 1.1rem .8rem;
  background: var(--panel); border: 1px solid var(--line); border-radius: .5rem;
}
h2 { display: flex; align-items: baseline; font-size: 1.15rem; margin-bottom: .5rem; white-space: nowrap; }
h2 small { margin-left: 1rem; font-size: .85rem; font-weight: normal; color: var(--dim); overflow: hidden; text-overflow: ellipsis; }
.stat { white-space: nowrap; }
.stat b { margin-right: .3em; font-size: .85em; font-weight: normal; color: var(--dim); text-transform: uppercase; letter-spacing: .08em; }

.top { display: flex; flex-wrap: wrap; align-items: center; padding-top: .5rem; padding-bottom: .5rem; }
.top > * + * { margin-left: 2rem; }
.clock { font-size: 4.2rem; font-weight: bold; line-height: 1; }
.date strong, .date span, .now span, .sun .stat { display: block; }
.date { min-width: 0; white-space: nowrap; }
.date strong { font-size: 1.5rem; }
.date span, .now span { color: var(--dim); }
.warning {
  order: 9; flex: none; width: 100%; margin: .5rem 0 0 !important; padding: .45rem 1rem; display: grid;
  grid-template-columns: fit-content(50%) 1fr; column-gap: 1.5rem; align-items: center;
  border: 1px solid var(--alert); border-left: .4rem solid var(--alert);
}
.warning[hidden] { display: none; }
.warning b {
  justify-self: start; padding: .1rem .5rem; font-size: .8rem; text-transform: uppercase; letter-spacing: .08em;
  white-space: nowrap; background: var(--alert); color: var(--on-accent);
}
.warning b::before { content: "⚠ "; }
.warning strong { grid-column: 1; margin-top: .25rem; font-size: 1.35rem; color: var(--alert); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.warning span {
  grid-column: 2; grid-row: 1 / 3; font-size: 1.05rem; overflow: hidden;
  display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; line-clamp: 2;
}
.now { margin-left: auto !important; text-align: right; }
.now strong { font-size: 3rem; line-height: 1; }
.now small, .current small { font-size: .45em; }

.transit, #directions, .direction, .direction ol { display: flex; flex-direction: column; }
#directions { flex: 1; min-height: 0; }
.direction, .direction ol { flex: 1; min-height: 0; }
.direction + .direction { margin-top: .5rem; }
.direction.south { --dir: var(--south); } .direction.north { --dir: var(--north); }
h3 { padding: .25rem .7rem; font-size: .95rem; color: var(--dir); border-left: .25rem solid var(--dir); }
.direction ol { overflow-y: auto; }
.direction li { flex: 1 1 0; min-height: 3.7rem; display: flex; flex-wrap: wrap; align-items: center; cursor: pointer; }
.direction li.none { cursor: default; }
.direction li:hover { background: rgba(128, 128, 128, .07); }
.direction li:focus-visible { outline: 2px solid var(--dir); outline-offset: -2px; }
.direction li.open { flex: 0 0 auto; padding-bottom: .6rem; background: rgba(128, 128, 128, .07); }
.direction li.open .trip strong { white-space: normal; }
.moreWrap { flex: 0 0 100%; display: grid; grid-template-rows: 0fr; transition: grid-template-rows .24s ease; }
.moreWrap.show { grid-template-rows: 1fr; }
.moreWrap > .more { min-height: 0; overflow: hidden; font-size: .95rem; cursor: default; }
.moreBody { margin-top: .5rem; padding: .6rem .8rem .2rem 5.8rem; }
@media (prefers-reduced-motion: reduce) { .moreWrap { transition: none; } }
.more .meta { display: flex; flex-wrap: wrap; gap: .2rem 1.6rem; color: var(--dim); }
.more .hint2 { margin-top: .5rem; color: var(--dim); }
.more .note { margin-top: .6rem; padding: .4rem .7rem; border-left: .3rem solid var(--alert); background: rgba(128, 128, 128, .08); }
.more .note strong { display: block; color: var(--alert); white-space: normal; font-size: 1rem; }
.more .note p { margin-top: .2rem; }
.more h4 { margin: .7rem 0 .2rem; font-size: .8rem; font-weight: normal; text-transform: uppercase; letter-spacing: .08em; color: var(--dim); }
.more .stops { display: block; flex: none; max-height: 11rem; overflow-y: auto; padding-right: .4rem; }
.more .stops li { min-height: 0; display: block; flex: none; padding: .12rem 0; border: 0; cursor: default; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.more .stops li + li { border: 0; }
.more .stops b { display: inline-block; min-width: 3.6rem; font-weight: bold; font-variant-numeric: tabular-nums; }
.more .stops em { margin-left: .5rem; }
.gmicon { display: inline-block; width: 1.6rem; height: 1.6rem; margin-right: .55rem; vertical-align: -.45rem; background: url(data:image/png;base64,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) center / contain no-repeat; }
.mapbtn { display: inline-block; margin: .6rem 0 .1rem; padding: .45rem .9rem; font-weight: bold; font-size: .95rem; color: var(--text); text-decoration: none; border: 1px solid var(--accent); border-radius: .4rem; cursor: pointer; }
.mapbtn:hover { background: rgba(128, 128, 128, .15); }
.more .stoplink { display: block; color: inherit; text-decoration: none; cursor: pointer; border-radius: .2rem; }
.more a.stoplink:hover span { text-decoration: underline; }
.more a.stoplink:active { background: rgba(128, 128, 128, .2); }
.more .stops li.last span { font-weight: bold; }
.direction li + li { border-top: 1px solid var(--line); }
.direction li.none { color: var(--dim); padding-left: .7rem; }
.line.long { font-size: 1.15rem; letter-spacing: -.02em; }
.line {
  flex: none; width: 4.8rem; height: 3.1rem; margin-right: 1rem; display: flex; align-items: center;
  justify-content: center; font-size: 2.1rem; font-weight: bold; background: #555; color: #fff;
}
.trip { flex: 1; min-width: 0; }
.trip strong { display: block; font-size: 1.25rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.details { font-size: .95rem; color: var(--dim); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.details span + span::before { content: "  •  "; white-space: pre; color: var(--dim); }
.late { color: var(--late); } .early { color: var(--early); }
.cancelled .trip strong { text-decoration: line-through; }
.countdown { flex: none; margin-left: 1rem; color: var(--dim); }
.chev { flex: none; width: 1.5rem; height: 1.5rem; margin-left: .6rem; color: #bdbdbd; transition: transform .22s ease; }
.chev svg { display: block; width: 100%; height: 100%; }
.chev + .countdown { margin-left: .3rem; }
.direction li.open .chev { transform: rotate(180deg); }
@media (prefers-reduced-motion: reduce) { .chev { transition: none; } }
.countdown b { font-size: 2.1rem; color: var(--text); }

.tiles { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: var(--gap); }
.tiles li { min-width: 0; padding: .5rem .6rem; border: 1px solid var(--line); }
.tiles strong { display: block; font-size: 1.1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.waste li span, .days span { display: block; color: var(--dim); white-space: nowrap; }
.waste em { display: block; margin-top: .5rem; padding: .3rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-align: center; font-weight: bold; background: rgba(128, 128, 128, .2); }
.waste .today { background: var(--accent); color: var(--on-accent); }
.waste .today span { color: inherit; }
.waste .tomorrow { border-color: var(--accent); }
.waste .tiles li.tap { position: relative; cursor: pointer; transition: box-shadow .15s, transform .1s; }
.waste .tiles li.tap::after { content: ""; position: absolute; top: .45rem; right: .5rem; width: 1.25rem; height: 1.25rem; background: var(--calimg) center / contain no-repeat; }
.waste .tiles li.tap:hover { box-shadow: 0 0 0 2px var(--accent) inset; }
.waste .tiles li.tap:active { transform: scale(.98); }
.waste .tiles li.tap:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
#tile-hint { margin-top: .5rem; }
#tile-hint.active, .cal-note.flash { color: var(--text); font-weight: bold; }
.calbtn, .btn {
  display: inline-block; margin-top: .6rem; padding: .5rem 1rem; font: inherit; font-size: .95rem; font-weight: bold; text-align: center;
  color: var(--text); background: transparent; border: 1px solid var(--line); border-radius: .4rem; cursor: pointer; text-decoration: none;
}
.calbtn:hover, .btn:hover { border-color: var(--accent); }
.calbtn:focus-visible, .btn:focus-visible, .chk input:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.calbox[hidden], .calbtn[hidden] { display: none; }
:root { --calimg: url(data:image/png;base64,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); }
.calicon { display: inline-block; width: 1.5rem; height: 1.5rem; margin-right: .55rem; vertical-align: -.4rem; background: var(--calimg) center / contain no-repeat; }
.cal-q { margin-top: .7rem; font-size: .95rem; color: var(--dim); }
.chips { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin: .5rem 0 .2rem; }
.chk { display: flex; align-items: center; gap: .6rem; padding: .5rem .7rem; font-size: 1rem; cursor: pointer; border: 1px solid var(--line); border-radius: .3rem; user-select: none; }
.chk:has(input:checked) { border-color: var(--accent); background: rgba(128, 128, 128, .12); font-weight: bold; }
.chk input {
  -webkit-appearance: none; appearance: none; flex: none; display: grid; place-content: center; width: 1.7rem; height: 1.7rem; margin: 0;
  border: 2px solid var(--dim); border-radius: .2rem; background: var(--panel); cursor: pointer;
}
.chk input:checked { background: var(--accent); border-color: var(--accent); }
.chk input:checked::after { content: "✓"; color: var(--on-accent); font-size: 1.25rem; font-weight: bold; line-height: 1; }
.chk i { flex: none; width: 1rem; height: 1rem; border-radius: 50%; }
.cal-actions { display: grid; grid-template-columns: max-content; justify-content: start; gap: .5rem; }   /* beide Buttons gleich breit */
.cal-actions .btn { margin-top: 0; }
.cal-alt { margin-top: .5rem; font-size: .85rem; color: var(--dim); }
.cal-alt a { display: inline-block; padding: .25rem .1rem; color: var(--text); text-decoration: underline; cursor: pointer; }
.btn { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
.btn.alt { background: transparent; color: var(--text); border-color: var(--line); }
.btn.off { opacity: .4; cursor: not-allowed; }
.cal-note { margin-top: .6rem; font-size: .85rem; color: var(--dim); line-height: 1.35; }

/* ── Livekarte ── */
.map { display: flex; flex-direction: column; padding-bottom: .7rem; }
.mapwrap { position: relative; flex: 1; min-height: 0; border: 1px solid var(--line); border-radius: .4rem; overflow: hidden; background: var(--bg); }
#map { position: absolute; inset: 0; z-index: 1; background: var(--bg); }
.mapgate { position: absolute; inset: 0; z-index: 5; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .6rem; padding: 1rem; text-align: center; background: var(--panel); }
.mapgate[hidden], .mapinfo[hidden] { display: none; }
.mapgate p { max-width: 30rem; font-size: .95rem; color: var(--dim); }
.mapgate .btn { margin-top: 0; }
.mapinfo { flex: none; display: flex; flex-wrap: wrap; align-items: center; gap: .3rem 1rem; margin-top: .5rem; font-size: .9rem; line-height: 1.3; }
.mapinfo .row { flex: 1 1 18rem; min-width: 0; display: flex; align-items: center; gap: .6rem; }
.mapinfo .lchip { flex: none; min-width: 2.4rem; padding: .1rem .5rem; text-align: center; font-weight: bold; font-size: 1.1rem; color: #fff; border-radius: .25rem; }
.mapinfo strong, .mapinfo .sub { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.mapinfo .sub { color: var(--dim); }
.mapinfo .sub.free { white-space: normal; }
.mapinfo .others { flex: none; display: flex; flex-wrap: wrap; gap: .35rem; }
.mapinfo .others button {
  font: inherit; font-size: .8rem; padding: .15rem .55rem; color: var(--text); background: transparent; border: 1px solid var(--line);
  border-radius: 2rem; cursor: pointer;
}
.mapinfo .others button.on { border-color: var(--accent); background: rgba(128, 128, 128, .2); font-weight: bold; }
@media (prefers-color-scheme: dark) {
  .leaflet-tile-pane { filter: invert(1) hue-rotate(180deg) brightness(.95) contrast(.9); }
}

/* Haltestelle auf der Karte */
.stopmark { overflow: visible; }
.stopmark .dot { position: absolute; left: -.45rem; top: -.45rem; width: .9rem; height: .9rem; border-radius: 50%; background: #fff; border: .22rem solid #111; box-shadow: 0 0 0 .15rem rgba(255, 255, 255, .7); }
.stopmark .ring { position: absolute; left: -1.2rem; top: -1.2rem; width: 2.4rem; height: 2.4rem; border-radius: 50%; border: 2px solid #111; opacity: 0; animation: ping 2.4s ease-out infinite; }
.stopmark span { position: absolute; left: .8rem; top: -.55rem; white-space: nowrap; font: bold .8rem/1 -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #111; text-shadow: 0 0 3px #fff, 0 0 3px #fff, 0 0 5px #fff; }
@keyframes ping { 0% { transform: scale(.4); opacity: .8; } 100% { transform: scale(1.3); opacity: 0; } }

/* Fahrzeuge in 3D (CSS-Quader, dreht sich mit der Fahrtrichtung) */
.vmark { overflow: visible; }
.veh { position: absolute; left: 0; top: 0; width: 0; height: 0; perspective: 480px; --L: 34px; --W: 15px; --H: 13px; cursor: pointer; }
.veh.tram { --L: 62px; --W: 15px; --H: 14px; }
.veh .body { position: absolute; left: 0; top: 0; width: 0; height: 0; transform-style: preserve-3d; transform: rotateX(52deg) rotateZ(calc(var(--hd, 0deg) - 90deg)); }
.veh .rig { position: absolute; left: 0; top: 0; width: 0; height: 0; transform-style: preserve-3d; }
.veh.moving .rig { animation: bob .62s ease-in-out infinite; }
@keyframes bob { 0%, 100% { transform: translateZ(0); } 50% { transform: translateZ(1.6px); } }
.veh .f { position: absolute; display: block; backface-visibility: visible; }
.veh .sh { width: var(--L); height: var(--W); left: calc(var(--L) / -2); top: calc(var(--W) / -2); background: rgba(0, 0, 0, .4); filter: blur(2.5px); transform: translate3d(2px, 3px, 0) scale(1.08); }
.veh .top { width: var(--L); height: var(--W); left: calc(var(--L) / -2); top: calc(var(--W) / -2); transform: translateZ(var(--H));
  background: linear-gradient(90deg, var(--c) 0 78%, rgba(255, 255, 255, .55) 78% 84%, var(--c) 84%); filter: brightness(1.12); border-radius: 2px; }
.veh.tram .top { background: linear-gradient(90deg, var(--c) 0 46%, #2b2b2b 46% 48%, var(--c) 48% 100%); }
.veh .sl, .veh .sr { width: var(--L); height: var(--H); left: calc(var(--L) / -2); top: calc(var(--H) / -2);
  background:
    linear-gradient(90deg, transparent 0 4%, rgba(255, 255, 255, .0) 4%),
    linear-gradient(to bottom, #151515 0 14%, var(--c) 14% 30%, #22303f 30% 74%, var(--c) 74%); }
.veh .sl { transform: translate3d(0, calc(var(--W) / 2), calc(var(--H) / 2)) rotateX(90deg); filter: brightness(.85); }
.veh .sr { transform: translate3d(0, calc(var(--W) / -2), calc(var(--H) / 2)) rotateX(90deg); filter: brightness(.7); }
.veh .fr, .veh .rr { width: var(--H); height: var(--W); left: calc(var(--H) / -2); top: calc(var(--W) / -2); }
.veh .fr { transform: translate3d(calc(var(--L) / 2), 0, calc(var(--H) / 2)) rotateY(90deg); filter: brightness(.95);
  background: linear-gradient(to left, #151515 0 14%, var(--c) 14% 28%, #1b2836 28% 76%, var(--c) 76%); }
.veh .rr { transform: translate3d(calc(var(--L) / -2), 0, calc(var(--H) / 2)) rotateY(90deg); filter: brightness(.65);
  background: linear-gradient(to left, #151515 0 14%, var(--c) 14%); }
.veh .badge {
  position: absolute; left: 0; top: 0; transform: translate(-50%, -3rem); padding: .05rem .45rem; font: bold .85rem/1.25 -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
  border-radius: .3rem; border: 2px solid #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .55); white-space: nowrap;
}
.veh.sel .badge { transform: translate(-50%, -3rem) scale(1.25); z-index: 2; }
.veh.sel .sh { background: rgba(0, 0, 0, .55); }
.veh.sel::after { content: ""; position: absolute; left: -2.1rem; top: -2.1rem; width: 4.2rem; height: 4.2rem; border-radius: 50%; border: 2px dashed var(--c); opacity: .75; animation: spin 7s linear infinite; pointer-events: none; }
@keyframes spin { to { transform: rotate(360deg); } }
.days em { font-weight: bold; }

.weather { display: grid; grid-template-columns: auto 1fr; grid-template-rows: auto auto auto 1fr auto; column-gap: 1.5rem; }
.weather h2, .stats, .hours, .hint { grid-column: 1 / 3; }
.current { display: contents; }
.current strong { grid-row: 2; grid-column: 1; align-self: center; font-size: 3.4rem; line-height: 1.1; }
.days { grid-row: 2; grid-column: 2; }
.stats { grid-row: 3; margin: .6rem 0; white-space: nowrap; overflow: hidden; }
.stats .stat { display: inline-block; margin-right: 1.2rem; }
.hours { grid-row: 4; min-height: 0; display: grid; grid-template-columns: repeat(8, 1fr); gap: var(--gap); }
.hours li { min-height: 0; display: flex; flex-direction: column; }
.hours em { font-size: 1.1rem; }
.hours li > span:last-child { font-size: .9rem; color: var(--dim); }
.bar { position: relative; flex: 1; min-height: 1.2rem; margin: .3rem 0; border: 1px solid var(--line); }
.bar i { position: absolute; left: 0; right: 0; bottom: 0; background: var(--accent); }
.hint { margin-top: .5rem; font-weight: bold; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.notice { color: var(--dim); font-size: .85rem; margin-top: .4rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* ── Am Computer: vier Unterseiten wie am Handy (Abfahrten, Karte, Wetter, Müll); das Handy bleibt unverändert ── */
@media (min-width: 761px) {
  body { display: flex; flex-direction: column; }
  main, main.no-waste {
    flex: 1; height: auto; min-height: 0; grid-template-columns: minmax(0, 1fr); grid-template-rows: auto minmax(0, 1fr);
    grid-template-areas: "top" "content";
  }
  .transit, .map, .weather, .waste { grid-area: content; }
  /* nur die gewählte Unterseite anzeigen */
  #tab-transit:not(:checked) ~ main > .transit, #tab-weather:not(:checked) ~ main > .weather, #tab-waste:not(:checked) ~ main > .waste { display: none; }
  /* Karte: nicht gewählt = unsichtbar, aber mit echter Größe im Hintergrund (lädt Kacheln und Fahrzeuge schon vor) */
  #tab-map:not(:checked) ~ main > .map { position: absolute; left: -300vw; top: 0; width: calc(100vw - 2 * var(--gap)); height: 70vh; visibility: hidden; pointer-events: none; }
  /* Reiterleiste oben */
  .tabs { display: flex; order: -1; gap: .5rem; padding: var(--gap) var(--gap) 0; }
  .tabs label {
    padding: .5rem 1.7rem; font-size: 1.1rem; font-weight: bold; color: var(--dim); background: var(--panel);
    border: 1px solid var(--line); border-radius: .5rem; cursor: pointer; user-select: none;
  }
  .tabs label:hover { color: var(--text); border-color: var(--accent); }
  .tabs label[hidden] { display: none; }
  #tab-transit:checked ~ .tabs label[for="tab-transit"], #tab-map:checked ~ .tabs label[for="tab-map"],
  #tab-weather:checked ~ .tabs label[for="tab-weather"], #tab-waste:checked ~ .tabs label[for="tab-waste"] {
    background: var(--accent); color: var(--on-accent); border-color: var(--accent);
  }
  /* Abfahrten: beide Richtungen nebeneinander */
  #directions { flex-direction: row; gap: calc(var(--gap) * 2); }
  .direction { flex: 1 1 0; min-width: 0; }
  .direction + .direction { margin-top: 0; }
  /* Müll: nicht unnötig breit */
  .waste { justify-self: center; width: 100%; max-width: 80rem; align-self: start; }
}

@media (max-width: 760px) {
  html { font-size: 16px; }
  body { height: auto; overflow: auto; }
  main, main.no-waste { display: block; height: auto; min-height: 100vh; padding-bottom: 4.5rem; }
  main > .panel { margin-bottom: var(--gap); }
  main > section.panel { display: none; }
  #tab-transit:checked ~ main > .transit, #tab-weather:checked ~ main > .weather, #tab-waste:checked ~ main > .waste,
  #tab-map:checked ~ main > .map { display: block; }
  .map .mapwrap { height: calc(100vh - 25rem); min-height: 18rem; }
  /* Reiter „Karte“ nicht ausgewählt: Karte bleibt unsichtbar, aber mit echter Größe im Hintergrund stehen (lädt Kacheln und Fahrzeuge vor) */
  main > section.map { display: block; position: absolute; left: -300vw; top: 0; width: calc(100vw - 2 * var(--gap)); visibility: hidden; pointer-events: none; }
  #tab-map:checked ~ main > section.map { position: relative; left: auto; width: auto; visibility: visible; pointer-events: auto; }
  #tab-map:checked ~ .tabs label[for="tab-map"] { color: var(--accent); box-shadow: inset 0 .2rem 0 var(--accent); }
  .tabs { display: flex; position: fixed; left: 0; right: 0; bottom: 0; background: var(--panel); border-top: 1px solid var(--line); }
  .tabs label { flex: 1; padding: 1.1rem .2rem; text-align: center; color: var(--dim); font-size: .85rem; }
  #tab-transit:checked ~ .tabs label[for="tab-transit"], #tab-weather:checked ~ .tabs label[for="tab-weather"],
  #tab-waste:checked ~ .tabs label[for="tab-waste"] { color: var(--accent); box-shadow: inset 0 .2rem 0 var(--accent); }
  h2 { display: block; white-space: normal; }
  h2 small { display: block; margin: .2rem 0 0; white-space: normal; }
  .top > * + * { margin-left: 1rem; }
  .clock { font-size: 3rem; }
  .date strong { font-size: 1rem; }
  .date span, .sun { display: none; }
  .now strong { font-size: 2rem; }
  .warning { display: block; }
  .warning b { display: inline-block; }
  .warning strong, .warning span { display: block; white-space: normal; }
  .warning span { margin-top: .3rem; }
  #directions, .direction, .direction ol { display: block; }
  .direction li { padding: .7rem 0; }
  .line { width: 3.6rem; height: 2.6rem; margin-right: .7rem; font-size: 1.6rem; }
  .line.long { font-size: .95rem; }
  .moreBody { padding: .5rem .2rem .2rem .2rem; }
  .more .stops { max-height: 14rem; }
  .direction ol { overflow: visible; }
  .trip strong, .details { white-space: normal; }
  .trip strong { overflow: visible; text-overflow: clip; overflow-wrap: break-word; font-size: 1.1rem; }
  .countdown b { font-size: 1.6rem; }
  .tiles { grid-auto-flow: row; grid-template-columns: 1fr 1fr; }
  .stats .stat { display: block; margin: .25rem 0; }
  .current { display: block; }
  .days { margin: .6rem 0; }
  .stats { white-space: normal; }
  .hours { grid-template-columns: repeat(4, 1fr); }
  .hours li { height: 9rem; margin-bottom: .5rem; }
  .hint { white-space: normal; }
}
</style>
</head>
<body>
<input type="radio" name="tab" id="tab-transit" checked><input type="radio" name="tab" id="tab-map"><input type="radio" name="tab" id="tab-weather"><input type="radio" name="tab" id="tab-waste">
<main id="c">
<header class="panel top">
  <div class="clock" id="clock">--:--</div>
  <div class="date"><strong id="date">&nbsp;</strong><span id="place">&nbsp;</span></div>
  <div class="warning" id="warning" hidden><b>Amtliche Warnung (DWD)</b><strong id="warn-head"></strong><span id="warn-text"></span></div>
  <div class="now"><strong id="now-temp">–<small>°C</small></strong><span id="now-desc">&nbsp;</span></div>
  <div class="sun"><span class="stat"><b>Sonne auf</b> <i id="sunrise" style="font-style:normal">–</i></span><span class="stat"><b>Sonne unter</b> <i id="sunset" style="font-style:normal">–</i></span></div>
</header>
<section class="panel transit">
  <h2>ÖPNV // Abfahrten <small id="transit-sub">Lade …</small></h2>
  <div id="directions"></div>
  <p class="notice" id="notice"></p>
</section>
<section class="panel weather" id="weather-panel">
  <h2>Wetter // Mainz <small id="wx-sub"></small></h2>
  <div class="current"><strong id="wx-temp">–<small>°C</small></strong>
    <div class="stats" id="wx-stats"></div></div>
  <ul class="tiles days" id="wx-days"></ul>
  <ul class="hours" id="wx-hours"></ul>
  <p class="hint" id="wx-hint"></p>
</section>
<section class="panel map" id="map-panel">
  <h2>Livekarte // Fahrzeuge <small id="map-sub">Position von Bus und Bahn auf dem Weg zur Haltestelle</small></h2>
  <div class="mapwrap">
    <div id="map" aria-label="Karte mit den nächsten Bussen und Bahnen"></div>
    <div class="mapgate" id="map-gate" hidden>
      <p>Die Karte konnte nicht geladen werden.</p>
      <button type="button" class="btn" id="map-load">Erneut versuchen</button>
    </div>
  </div>
  <div class="mapinfo" id="map-info" hidden></div>
</section>
<section class="panel waste" id="waste-panel" hidden>
  <h2>Müllkalender</h2>
  <ul class="tiles" id="waste-tiles"></ul>
  <p class="cal-note" id="tile-hint"></p>
  <p class="cal-note" id="waste-note" hidden></p>
  <button type="button" class="calbtn" id="cal-toggle" aria-expanded="false" aria-controls="calbox"><i class="calicon"></i>Zum Kalender hinzufügen</button>
  <div class="calbox" id="calbox" hidden>
    <p class="cal-q">Gewünschte Abholungen ankreuzen:</p>
    <div class="chips" id="cal-chips"></div>
    <div class="cal-actions">
      <a class="btn" id="cal-main">Zum Kalender hinzufügen</a>
      <a class="btn" id="cal-google" target="_blank" rel="noopener">Zu Google Kalender hinzufügen</a>
    </div>
    <p class="cal-alt" id="cal-alt"></p>
    <p class="cal-note" id="cal-note"></p>
    <p class="cal-note" id="cal-note2"></p>
  </div>
</section>
</main>
<nav class="tabs"><label for="tab-transit">Abfahrten</label><label for="tab-map">Karte</label><label for="tab-weather">Wetter</label><label for="tab-waste" id="tab-waste-label" hidden>Müll</label></nav>
<script>
(function () {
  'use strict';
  var TZ = 'Europe/Berlin';
  var data = null, offset = 0;

  function $(id) { return document.getElementById(id); }
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    return e;
  }
  function clear(node) { while (node.firstChild) node.removeChild(node.firstChild); }
  function now() { return Date.now() + offset; }
  function num(v, digits) { return v == null ? '–' : Number(v).toFixed(digits == null ? 1 : digits); }
  function deg(v) { return v == null ? '–' : Math.round(v) + '°'; }

  var WMO = {
    0: 'Klar', 1: 'Überwiegend klar', 2: 'Teils bewölkt', 3: 'Bedeckt', 45: 'Nebel', 48: 'Reifnebel',
    51: 'Leichter Nieselregen', 53: 'Nieselregen', 55: 'Starker Nieselregen', 56: 'Gefrierender Nieselregen', 57: 'Gefrierender Nieselregen',
    61: 'Leichter Regen', 63: 'Regen', 65: 'Starker Regen', 66: 'Gefrierender Regen', 67: 'Gefrierender Regen',
    71: 'Leichter Schneefall', 73: 'Schneefall', 75: 'Starker Schneefall', 77: 'Schneegriesel',
    80: 'Leichte Regenschauer', 81: 'Regenschauer', 82: 'Starke Regenschauer', 85: 'Schneeschauer', 86: 'Starke Schneeschauer',
    95: 'Gewitter', 96: 'Gewitter mit Hagel', 99: 'Gewitter mit starkem Hagel'
  };
  var DAYS = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];

  // Helle Linienfarben bekommen schwarze Schrift
  function lum(hex) {
    var m = /^#([0-9a-f]{6})$/i.exec(hex || ''); if (!m) return 0;
    var n = parseInt(m[1], 16);
    return (0.299 * (n >> 16) + 0.587 * ((n >> 8) & 255) + 0.114 * (n & 255)) / 255;
  }

  function isoWeek(d) {
    var t = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
    t.setUTCDate(t.getUTCDate() + 4 - (t.getUTCDay() || 7));
    return Math.ceil(((t - Date.UTC(t.getUTCFullYear(), 0, 1)) / 86400000 + 1) / 7);
  }

  function tickClock() {
    var d = new Date(now());
    $('clock').textContent = d.toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit', timeZone: TZ });
    var berlin = new Date(d.toLocaleString('en-US', { timeZone: TZ }));
    $('date').textContent = d.toLocaleDateString('de-DE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: TZ });
    $('place').textContent = 'Kalenderwoche ' + isoWeek(berlin) + ' // ' + (data ? data.place : 'Mainz');
  }

  // ── Detailfeld unter einer Abfahrt (Antippen klappt es auf/zu) ──
  // Schnell, weil: (1) das Feld sofort aufgeht und weich einblendet, (2) nur das Feld selbst befüllt wird (keine ganze Liste neu),
  // (3) die Halte schon beim Draufzeigen/Antippen der Liste im Voraus geladen werden.
  var open = {};      // Schlüssel der aufgeklappten Fahrten
  var details = {};   // Schlüssel → { t: Zeitpunkt, data: {...} | error: true, loading: true }
  var bodies = {};    // Schlüssel → Inhaltsbereich des offenen Felds

  function fetchDetail(x) {
    var cur = details[x.k] || (details[x.k] = {});
    if (cur.loading || !x.ref) return;
    if (cur.t && Date.now() - cur.t < 25000) return;   // noch frisch genug
    cur.loading = true;
    var r = new XMLHttpRequest();
    function done(ok, d) {
      details[x.k] = ok ? { t: Date.now(), data: d } : { t: Date.now(), error: true, data: cur.data };
      fillMore(x);
    }
    r.onload = function () {
      var d = null;
      try { d = JSON.parse(r.responseText); } catch (e) {}
      done(r.status === 200 && d && !d.error, d);
    };
    r.onerror = function () { done(false, null); };
    r.open('GET', 'api.php?src=' + x.src + '&detail=' + encodeURIComponent(x.ref));
    r.send();
  }

  var lastTop = 0;
  function prefetchTop() {   // beim ersten Antippen der Liste: die obersten Fahrten je Richtung vorladen
    if (!data || Date.now() - lastTop < 20000) return;
    lastTop = Date.now();
    var delay = 0;
    data.departures.groups.forEach(function (g) {
      g.items.slice(0, 4).forEach(function (x) { setTimeout(function () { fetchDetail(x); }, delay); delay += 250; });
    });
  }

  // Google Maps: Auf Android wird direkt die Maps-App geöffnet (Ersatz: Webseite), sonst die Webseite von Google Maps.
  function mapsLink(a, href) {
    if (/Android/i.test(navigator.userAgent)) {
      a.href = 'intent://' + href.replace(/^https:\/\//, '') + '#Intent;scheme=https;package=com.google.android.apps.maps;S.browser_fallback_url=' + encodeURIComponent(href) + ';end';
    } else {
      a.href = href; a.target = '_blank'; a.rel = 'noopener';
    }
    return a;
  }
  function ll(p) { return p[0].toFixed(6) + ',' + p[1].toFixed(6); }
  function routeUrl(route) {   // die ganze Fahrt: Start, höchstens 8 Zwischenpunkte, Ziel
    var n = route.length, pts = [], k, max = 10;
    if (n <= max) pts = route.slice(); else for (k = 0; k < max; k++) pts.push(route[Math.round(k * (n - 1) / (max - 1))]);
    var mid = pts.slice(1, -1).map(ll).join('|');
    return 'https://www.google.com/maps/dir/?api=1&travelmode=driving&origin=' + ll(pts[0]) + '&destination=' + ll(pts[pts.length - 1]) +
      (mid ? '&waypoints=' + encodeURIComponent(mid) : '');
  }

  function fillMore(x) {
    var body = bodies[x.k];
    if (!body || !body.isConnected) return;
    var st = body.querySelector('.stops'), scroll = st ? st.scrollTop : 0;
    clear(body);
    var meta = el('div', 'meta');
    var parts = [];
    if (x.platform) parts.push('Steig ' + x.platform);
    if (x.vehicle) parts.push(x.vehicle);
    if (x.operator) parts.push(x.operator);
    if (x.cancelled) parts.push('Fahrt fällt aus');
    else if (x.realtime) parts.push(x.planTime !== x.time ? 'planmäßig ' + x.planTime + ' Uhr, aktuell ' + x.time + ' Uhr' : 'Echtzeit: pünktlich um ' + x.time + ' Uhr');
    else parts.push('Fahrplanzeit ' + x.planTime + ' Uhr (noch keine Echtzeitmeldung)');
    parts.forEach(function (p) { meta.appendChild(el('span', null, p)); });
    body.appendChild(meta);

    var d = details[x.k];
    if (d && d.data && (d.data.route || []).length > 1) {
      var mb = mapsLink(el('a', 'mapbtn'), routeUrl(d.data.route));
      mb.appendChild(el('i', 'gmicon'));
      mb.appendChild(document.createTextNode('Komplette Route in Google Maps'));
      body.appendChild(mb);
    }
    if (!d || (d.loading && !d.data)) { body.appendChild(el('p', 'hint2', 'Lade weitere Halte …')); return; }
    if (!d.data) { body.appendChild(el('p', 'hint2', 'Weitere Halte sind gerade nicht verfügbar.')); return; }
    (d.data.messages || []).forEach(function (n) {
      var note = el('div', 'note');
      if (n.head) note.appendChild(el('strong', null, n.head));
      if (n.text && n.text !== n.head) note.appendChild(el('p', null, n.text));
      body.appendChild(note);
    });
    if ((d.data.stops || []).length) {
      body.appendChild(el('h4', null, 'Nächste Halte (antippen = Lage in Google Maps)'));
      var ol = el('ol', 'stops');
      d.data.stops.forEach(function (s, i, arr) {
        var li = el('li', i === arr.length - 1 ? 'last' : '');
        var row = (s.lat != null && s.lon != null)
          ? mapsLink(el('a', 'stoplink'), 'https://www.google.com/maps/search/?api=1&query=' + s.lat + ',' + s.lon)
          : el('span', 'stoplink');
        row.appendChild(el('b', null, s.time));
        row.appendChild(el('span', null, s.name));
        if (s.delay > 0) row.appendChild(el('em', 'late', '+' + s.delay));
        li.appendChild(row);
        ol.appendChild(li);
      });
      body.appendChild(ol);
      ol.scrollTop = scroll;
    }
  }

  function openMore(x, li, animate) {
    var wrap = el('div', 'moreWrap'), more = el('div', 'more'), body = el('div', 'moreBody');
    more.addEventListener('click', function (e) { e.stopPropagation(); });
    more.appendChild(body); wrap.appendChild(more); li.appendChild(wrap);
    bodies[x.k] = body;
    fillMore(x);
    if (animate) requestAnimationFrame(function () { requestAnimationFrame(function () { wrap.classList.add('show'); }); });
    else wrap.classList.add('show');
  }

  function closeMore(x, li) {
    var wrap = li.querySelector('.moreWrap');
    delete bodies[x.k];
    if (!wrap) { li.classList.remove('open'); return; }
    wrap.classList.remove('show');
    var gone = false;
    function rm() {
      if (gone) return; gone = true;
      if (wrap.parentNode) wrap.parentNode.removeChild(wrap);
      if (!open[x.k]) li.classList.remove('open');
    }
    wrap.addEventListener('transitionend', rm);
    setTimeout(rm, 320);
  }

  function toggle(x, li) {
    if (open[x.k]) {
      delete open[x.k];
      li.setAttribute('aria-expanded', 'false');
      closeMore(x, li);
    } else {
      open[x.k] = true;
      li.classList.add('open');
      li.setAttribute('aria-expanded', 'true');
      openMore(x, li, true);
      fetchDetail(x);
    }
  }

  function renderDepartures() {
    var box = $('directions');
    var keepScroll = {};
    Array.prototype.forEach.call(box.querySelectorAll('li.open'), function (li) {
      var st = li.querySelector('.stops'); if (st) keepScroll[li.getAttribute('data-k')] = st.scrollTop;
    });
    clear(box);
    if (!data || !data.departures) return;
    var dep = data.departures;
    $('transit-sub').textContent = data.stop + ' // ' + (dep.live ? 'Live' : 'Fahrplan, keine Echtzeitdaten');
    var t = now();
    dep.groups.forEach(function (g) {
      var wrap = el('div', 'direction ' + g.id);
      wrap.appendChild(el('h3', null, g.title));
      var ol = el('ol');
      var shown = 0;
      g.items.forEach(function (x) {
        var mins = Math.floor((x.ts * 1000 - t) / 60000);
        if (mins < -1) return;
        shown++;
        var isOpen = !!open[x.k];
        var li = el('li', (x.cancelled ? 'cancelled ' : '') + (isOpen ? 'open' : ''));
        li.setAttribute('data-ts', x.ts); li.setAttribute('data-k', x.k);
        li.setAttribute('role', 'button'); li.tabIndex = 0; li.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        li.addEventListener('click', function () { toggle(x, li); });
        li.addEventListener('keydown', function (e) {
          if ((e.key === 'Enter' || e.key === ' ') && e.target === li) { e.preventDefault(); toggle(x, li); }
        });
        li.addEventListener('pointerdown', function () { fetchDetail(x); }, { passive: true });
        li.addEventListener('mouseenter', function () { fetchDetail(x); }, { passive: true });
        var line = el('span', x.line.length > 3 ? 'line long' : 'line', x.line);
        line.style.background = x.color; line.style.color = lum(x.color) > 0.7 ? '#000' : x.textColor;
        li.appendChild(line);
        var trip = el('div', 'trip');
        trip.appendChild(el('strong', null, x.headsign.replace(/\//g, '/​'))); // Umbruch nach "/" erlauben
        var det = el('div', 'details');
        det.appendChild(el('span', null, x.time + ' Uhr'));
        if (x.cancelled) det.appendChild(el('span', 'late', 'Fällt aus'));
        else if (x.realtime && x.delay > 0) det.appendChild(el('span', 'late', '+' + x.delay + ' Min Verspätung'));
        else if (x.realtime && x.delay < 0) det.appendChild(el('span', 'early', x.delay + ' Min früher'));
        else if (x.realtime) det.appendChild(el('span', 'early', 'pünktlich'));
        trip.appendChild(det);
        li.appendChild(trip);
        if (x.warn && !x.cancelled) det.appendChild(el('span', 'late', '⚠ Hinweis'));
        var cd = el('span', 'countdown');
        fillCountdown(cd, mins);
        var chev = el('span', 'chev');
        chev.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 9l7 7 7-7" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        li.appendChild(chev);
        li.appendChild(cd);
        if (isOpen) openMore(x, li, false);
        ol.appendChild(li);
      });
      if (!shown) ol.appendChild(el('li', 'none', 'Keine Abfahrten in Kürze'));
      wrap.appendChild(ol);
      box.appendChild(wrap);
    });
    Array.prototype.forEach.call(box.querySelectorAll('li.open'), function (li) {
      var st = li.querySelector('.stops'), v = keepScroll[li.getAttribute('data-k')];
      if (st && v) st.scrollTop = v;
    });
    $('notice').textContent = (data.errors || []).join(' ');
  }

  $('directions').addEventListener('pointerdown', prefetchTop, { passive: true });

  function fillCountdown(cd, mins) {
    clear(cd);
    if (mins <= 0) cd.appendChild(el('b', null, 'jetzt'));
    else { cd.appendChild(el('b', null, String(mins))); cd.appendChild(document.createTextNode(' min')); }
  }

  // Minuten-Countdown weiterzählen, ohne die Liste (und aufgeklappte Felder) neu aufzubauen
  function tickCountdowns() {
    var t = now(), expired = false;
    Array.prototype.forEach.call(document.querySelectorAll('#directions li[data-ts]'), function (li) {
      var mins = Math.floor((li.getAttribute('data-ts') * 1000 - t) / 60000);
      if (mins < -1) { expired = true; return; }
      var cd = li.querySelector('.countdown');
      if (cd) fillCountdown(cd, mins);
    });
    if (expired) renderDepartures();
  }

  function renderWeather() {
    var w = data && data.weather; if (!w) return;
    var desc = WMO[w.code] || '';
    $('now-temp').innerHTML = ''; $('now-temp').appendChild(document.createTextNode(num(w.temp))); $('now-temp').appendChild(el('small', null, '°C'));
    $('now-desc').textContent = desc + ' // ' + Math.round(w.humidity) + ' % Feuchte';
    $('sunrise').textContent = w.sunrise || '–'; $('sunset').textContent = w.sunset || '–';
    $('wx-sub').textContent = desc;
    var wt = $('wx-temp'); wt.innerHTML = ''; wt.appendChild(document.createTextNode(num(w.temp))); wt.appendChild(el('small', null, '°C'));

    var st = $('wx-stats'); clear(st);
    [['Gefühlt', num(w.feels) + ' °C'], ['Feuchte', Math.round(w.humidity) + ' %'], ['Wind', num(w.wind) + ' km/h'],
     ['Regen', num(w.rain) + ' mm']].concat(w.pm25 != null ? [['PM2.5', Math.round(w.pm25) + ' µg/m³']] : []).forEach(function (p) {
      var s = el('span', 'stat'); s.appendChild(el('b', null, p[0])); s.appendChild(document.createTextNode(p[1])); st.appendChild(s);
    });

    var days = $('wx-days'); clear(days);
    w.days.forEach(function (d, i) {
      var dt = new Date(d.date + 'T12:00:00');
      var li = el('li');
      li.appendChild(el('strong', null, i === 0 ? 'Heute' : i === 1 ? 'Morgen' : DAYS[dt.getDay()]));
      li.appendChild(el('span', null, ('0' + dt.getDate()).slice(-2) + '.' + ('0' + (dt.getMonth() + 1)).slice(-2) + '.'));
      li.appendChild(el('em', null, deg(d.max) + ' / ' + deg(d.min)));
      days.appendChild(li);
    });

    var hrs = $('wx-hours'); clear(hrs);
    w.hours.forEach(function (h) {
      var li = el('li');
      li.appendChild(el('strong', null, h.h));
      li.appendChild(el('em', null, num(h.temp) + '°'));
      var bar = el('span', 'bar'); var i = el('i'); i.style.height = (h.pop || 0) + '%'; bar.appendChild(i); li.appendChild(bar);
      li.appendChild(el('span', null, (h.pop == null ? '–' : h.pop) + ' %'));
      hrs.appendChild(li);
    });

    var rainingNow = (w.rain > 0) || (w.code >= 51 && w.code <= 99 && w.code !== 85 && w.code !== 86);
    var hint = '';
    if (rainingNow) {
      var dry = w.hours.filter(function (h) { return (h.pop || 0) < 30; })[0];
      hint = dry ? 'Es regnet gerade – trockener ab ' + dry.h + ' Uhr' : 'Es regnet gerade – in den nächsten Stunden bleibt es nass';
    } else {
      var wet = w.hours.filter(function (h) { return (h.pop || 0) >= 50; })[0];
      hint = wet ? 'Aktuell trocken – Regen wahrscheinlich ab ' + wet.h + ' Uhr' : 'Die nächsten Stunden bleibt es trocken';
    }
    $('wx-hint').textContent = hint;
  }

  function renderWarning() {
    var w = data && data.warning, box = $('warning');
    if (!w) { box.hidden = true; return; }
    box.hidden = false;
    $('warn-head').textContent = w.headline;
    $('warn-text').textContent = w.text;
  }

  function renderWaste() {
    var main = $('c'), panel = $('waste-panel'), tab = $('tab-waste-label');
    var items = data && data.waste;
    var on = !!(items && items.length);
    var note = data && data.wasteNote;
    var show = on || !!note;
    panel.hidden = !show; tab.hidden = !show; main.className = show ? '' : 'no-waste';
    $('waste-note').hidden = on || !note; $('waste-note').textContent = note || '';
    $('cal-toggle').hidden = !on; if (!on) $('calbox').hidden = true;
    $('tile-hint').hidden = !on;
    if (!on) { clear($('waste-tiles')); return; }
    var ul = $('waste-tiles'); clear(ul);
    items.forEach(function (x) {
      var d = new Date(x.ts * 1000);
      var li = el('li', 'tap ' + (x.days === 0 ? 'today' : x.days === 1 ? 'tomorrow' : ''));
      if (x.color2) {   // zweifarbiger Rand (oben Farbe 1, unten Farbe 2)
        li.style.borderLeft = '.35rem solid transparent';
        li.style.backgroundImage = 'linear-gradient(to bottom, ' + x.color + ' 50%, ' + x.color2 + ' 50%)';
        li.style.backgroundSize = '.35rem 100%'; li.style.backgroundRepeat = 'no-repeat';
        li.style.backgroundPosition = 'left top'; li.style.backgroundOrigin = 'border-box';
      } else if (x.color) li.style.borderLeft = '.35rem solid ' + x.color;
      li.appendChild(el('strong', null, x.name));
      li.appendChild(el('span', null, DAYS[d.getDay()] + ', ' + ('0' + d.getDate()).slice(-2) + '.' + ('0' + (d.getMonth() + 1)).slice(-2) + '.'));
      li.appendChild(el('em', null, x.days === 0 ? 'Heute Leerung' : x.days === 1 ? 'Morgen Leerung' : 'in ' + x.days + ' Tagen'));
      li.setAttribute('role', 'button'); li.tabIndex = 0;
      li.setAttribute('aria-label', x.name + ' mit allen Terminen in den Kalender eintragen');
      li.title = x.name + ' mit allen Terminen in den Kalender eintragen';
      li.addEventListener('click', function () { addTypeToCalendar(x); });
      li.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); addTypeToCalendar(x); } });
      ul.appendChild(li);
    });
    if (!$('tile-hint').classList.contains('active')) $('tile-hint').textContent = HINT;
    $('tile-hint').hidden = false;
    buildCalendar();
  }

  // ── Müllabholung in den Kalender übernehmen: Abholungen ankreuzen, dann in die Kalender-App ──
  // Kürzel → true/false. Beim Öffnen der Seite und beim Aufklappen der Auswahl ist immer nur Glas angekreuzt (nichts wird gemerkt).
  var calSel = { glas: true };

  var CALS = { apple: 'Apple Kalender', google: 'Google Kalender (im Browser)', file: 'Kalender-App (Datei)' };

  // Eine Webseite kann nicht sehen, welche Apps installiert sind. Deshalb der übliche Weg je System:
  //  · iPhone/iPad/Mac: Abo-Link (webcal) – öffnet direkt die Apple-Kalender-App
  //  · Android/Windows/Linux: Kalender-Datei (.ics) – wird mit der Kalender-App des Geräts geöffnet
  // (Google Kalender im Browser bleibt als Alternative.)
  function detectCal() {
    var ua = navigator.userAgent || '', plat = navigator.platform || '';
    if (/iPhone|iPad|iPod|Macintosh/i.test(ua) || /^Mac/i.test(plat)) return 'apple';
    return 'file';
  }
  function calPref() { return detectCal(); }

  function setLink(a, href) {
    if (href) { a.href = href; a.removeAttribute('aria-disabled'); a.classList.remove('off'); }
    else { a.removeAttribute('href'); a.setAttribute('aria-disabled', 'true'); a.classList.add('off'); }
  }

  var CAL_LABEL = { apple: 'Zu Apple Kalender hinzufügen', file: 'In Kalender-App eintragen', google: 'Zu Google Kalender hinzufügen' };
  var CAL_NOTE = {
    apple: 'Öffnet die Kalender-App und legt ein Abo an: Neue Termine und Verschiebungen (z. B. an Feiertagen) kommen automatisch, jeweils mit Erinnerung am Vorabend.',
    file: 'Lädt eine Kalender-Datei. Danach die Datei öffnen und in der Kalender-App das Importieren bestätigen. Die Termine werden einmalig eingetragen, mit Erinnerung am Vorabend.',
    share: 'Es öffnet sich die Auswahl „Teilen mit“: dort Ihre Kalender-App antippen und das Importieren bestätigen. Die Termine werden einmalig eingetragen, mit Erinnerung am Vorabend.',
    googleFile: 'Google Kalender: Die Kalender-Datei wird geladen. Danach „Öffnen“ antippen und in Google Kalender das Importieren bestätigen. Die Termine werden einmalig eingetragen, mit Erinnerung am Vorabend.',
    googleShare: 'Google Kalender: Es öffnet sich die Auswahl „Teilen mit“. Dort Google Kalender antippen und das Importieren bestätigen. Die Termine werden einmalig eingetragen, mit Erinnerung am Vorabend.',
    google: 'Google Kalender: Google erlaubt das Hinzufügen eines Kalenders nur über seine Webseite, sie öffnet sich und legt das Abo in Ihrem Google-Konto an. Danach erscheint „Müllabholung“ automatisch in der Google-Kalender-App; neue Termine und Verschiebungen kommen von allein.'
  };

  function calHrefs(slugs) {   // Kalender-Adressen für eine Auswahl von Müllarten (Kürzel)
    var feed = new URL('api.php', location.href);
    feed.search = 'ical=1&arten=' + slugs.join(',');
    var webcal = feed.href.replace(/^https?:/, 'webcal:');
    return {
      apple: webcal,
      google: 'https://calendar.google.com/calendar/r?cid=' + encodeURIComponent(webcal),
      file: feed.href + '&dl=1'
    };
  }

  // Kachel angetippt: genau diese Müllart mit allen Terminen direkt in die Kalender-App (gleicher Weg wie beim Hauptbutton)
  var HINT = 'Kachel antippen = diese Müllart mit allen Terminen direkt in den Kalender eintragen.';
  var toastT = 0;
  function toast(msg) {
    var n = $('tile-hint');
    n.textContent = msg; n.classList.add('active');
    clearTimeout(toastT);
    toastT = setTimeout(function () { n.textContent = HINT; n.classList.remove('active'); }, 6000);
  }
  function addTypeToCalendar(x) {
    var pref = calPref(), href = calHrefs([x.slug])[pref];
    if (pref === 'file' && canShareFile()) {
      toast(x.name + ': Auswahl „Teilen mit“ öffnet sich – dort Ihre Kalender-App antippen.');
      shareIcs(href).then(function (ok) { if (!ok) { toast(x.name + ': Kalender-Datei wird geladen …'); location.href = href; } });
    } else if (pref === 'google') {
      toast(x.name + ': Google Kalender wird geöffnet …');
      window.open(href, '_blank', 'noopener');
    } else {
      toast(x.name + (pref === 'apple' ? ': Kalender-App wird geöffnet …' : ': Kalender-Datei wird geladen …'));
      location.href = href;
    }
  }

  function calOn() {   // angekreuzte Müllarten (Kürzel)
    return ((data && data.wasteTypes) || []).filter(function (t) { return calSel[t.slug] === true; }).map(function (t) { return t.slug; });
  }

  function calLinks() {
    var on = calOn();
    var main = $('cal-main'), gb = $('cal-google'), alt = $('cal-alt');
    var apple = detectCal() === 'apple';
    main.textContent = CAL_LABEL.apple;
    gb.textContent = CAL_LABEL.google;
    clear(alt);
    if (!on.length) {
      setLink(main, ''); setLink(gb, '');
      $('cal-note').textContent = 'Bitte zuerst die gewünschten Abholungen ankreuzen.';
      $('cal-note2').textContent = '';
      return;
    }
    var href = calHrefs(on);
    setLink(main, href.apple);
    setLink(gb, href.google);
    main.removeAttribute('target'); main.removeAttribute('rel');
    // weitere Möglichkeit: Kalender-Datei (für jede andere Kalender-App, z. B. Samsung oder Outlook)
    alt.appendChild(document.createTextNode('Andere Kalender-App: '));
    var a = el('a', null, 'Kalender-Datei (.ics)');
    a.href = href.file;
    a.addEventListener('click', function (e) {
      if (canShareFile()) { e.preventDefault(); shareIcs(a.href).then(function (ok) { if (!ok) location.href = a.href; }); }
    });
    alt.appendChild(a);
    $('cal-note').textContent = apple ? CAL_NOTE.apple : 'Apple Kalender gibt es nur auf iPhone, iPad und Mac.';
    $('cal-note2').textContent = canShareFile() ? CAL_NOTE.googleShare : (isAndroid() ? CAL_NOTE.googleFile : CAL_NOTE.google);
  }

  // Kreis: Farbe 1 (Rot) von 7 bis 1 Uhr, Farbe 2 (Schwarz) von 1 bis 7 Uhr (Uhrzeiger-Stellung, im Uhrzeigersinn ab 12 Uhr)
  function splitColor(c1, c2) {
    return c2 ? 'conic-gradient(from 0deg, ' + c1 + ' 0deg 30deg, ' + c2 + ' 30deg 210deg, ' + c1 + ' 210deg 360deg)' : c1;
  }

  var calSig = '';
  function buildCalendar() {
    var types = (data && data.wasteTypes) || [];
    // nur neu aufbauen, wenn sich Arten oder Farben ändern (sonst würde die 30-Sekunden-Aktualisierung einen Tipp "wegfressen")
    var sig = types.map(function (t) { return t.slug + t.color + (t.color2 || ''); }).join(',');   // bei neuen Farben neu aufbauen
    if (sig === calSig && $('cal-chips').firstChild) { calLinks(); return; }
    calSig = sig;
    var box = $('cal-chips'); clear(box);
    types.forEach(function (t) {
      var lab = el('label', 'chk');
      var inp = document.createElement('input');
      inp.type = 'checkbox'; inp.checked = calSel[t.slug] === true;
      inp.addEventListener('change', function () { calSel[t.slug] = inp.checked; calLinks(); });
      lab.appendChild(inp);
      var dot = el('i'); dot.style.background = splitColor(t.color, t.color2); lab.appendChild(dot);
      lab.appendChild(el('span', null, t.name));
      box.appendChild(lab);
    });
    calLinks();
  }

  $('cal-toggle').addEventListener('click', function () {
    var box = $('calbox'), open2 = box.hidden;
    if (open2) {   // beim Öffnen immer nur Glas vorausgewählt
      calSel = { glas: true };
      Array.prototype.forEach.call(document.querySelectorAll('#cal-chips .chk'), function (l, i) {
        var t = ((data && data.wasteTypes) || [])[i];
        if (t) l.querySelector('input').checked = calSel[t.slug] === true;
      });
      calLinks();
    }
    box.hidden = !open2;
    this.setAttribute('aria-expanded', open2 ? 'true' : 'false');
  });
  // Android: Die Kalender-Datei wird über das Teilen-Menü direkt an die Kalender-App übergeben (kein Browser-Download-Dialog).
  // Geht das nicht (Browser unterstützt es nicht), wird die Datei ganz normal heruntergeladen.
  function canShareFile() {
    return /Android/i.test(navigator.userAgent) && typeof navigator.share === 'function' && typeof navigator.canShare === 'function';
  }
  function shareIcs(href) {
    return fetch(href, { cache: 'no-store' }).then(function (r) { return r.blob(); }).then(function (blob) {
      var file = new File([blob], 'muellabholung.ics', { type: 'text/calendar' });
      if (!navigator.canShare({ files: [file] })) return false;
      return navigator.share({ files: [file], title: 'Müllabholung' }).then(function () { return true; }, function (err) {
        return err && err.name === 'AbortError';   // abgebrochen = kein Fehler
      });
    }).catch(function () { return false; });
  }
  var flashT = 0;
  function flashNote(id) {   // Hinweis kurz hervorheben
    var n = $(id); n.classList.add('flash'); clearTimeout(flashT);
    flashT = setTimeout(function () { n.classList.remove('flash'); }, 5000);
  }
  // Apple: Abo-Link (webcal). Funktioniert nur auf iPhone, iPad und Mac; sonst Hinweis statt einer Fehlerseite.
  $('cal-main').addEventListener('click', function (e) {
    if (this.classList.contains('off')) { e.preventDefault(); return; }
    if (detectCal() !== 'apple') { e.preventDefault(); flashNote('cal-note'); }
  });
  // Google: auf Android immer die Kalender-Datei (Teilen-Menü, sonst Download) – so landen die Termine direkt in der Kalender-App.
  // Nur auf anderen Geräten (iPhone, Computer) geht es über Googles Webseite als Abo.
  function isAndroid() { return /Android/i.test(navigator.userAgent); }
  $('cal-google').addEventListener('click', function (e) {
    if (this.classList.contains('off')) { e.preventDefault(); return; }
    if (isAndroid()) {
      e.preventDefault();
      var fileHref = calHrefs(calOn()).file;
      if (canShareFile()) shareIcs(fileHref).then(function (ok) { if (!ok) location.href = fileHref; });
      else location.href = fileHref;   // Browser ohne Teilen-Menü: Datei laden, danach „Öffnen“ antippen
    }
  });

  function renderAll() { renderDepartures(); renderWeather(); renderWarning(); renderWaste(); tickClock(); }

  function load() {
    var x = new XMLHttpRequest();
    x.onload = function () {
      if (x.status !== 200) return;
      try { data = JSON.parse(x.responseText); } catch (e) { return; }
      offset = data.now * 1000 - Date.now();
      renderAll();
      autoStartMap();
      // aufgeklappte Fahrten: Details alle 30 s auffrischen
      data.departures.groups.forEach(function (g) {
        g.items.forEach(function (it) {
          var d = details[it.k];
          if (open[it.k] && (!d || (!d.loading && Date.now() - d.t > 25000))) fetchDetail(it);
        });
      });
    };
    x.open('GET', 'api.php?t=' + Date.now());
    x.send();
  }

  // ── Livekarte: Fahrzeuge fahren animiert auf der Strecke ──
  // Position = Fahrzeiten je Halt (Echtzeit) entlang des Streckenverlaufs, zusätzlich mit der zuletzt gemeldeten
  // Fahrzeugposition des RMV abgeglichen (begrenzt auf ±90 s Korrektur).
  var MAP = { started: false, last: null, map: null, vehicles: {}, geo: {}, selected: null, route: null, dots: null, poll: 0, raf: 0, lastFrame: 0, lastInfo: 0, sig: '' };

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function mapVisible() { return $('tab-map').checked; }   // Karte nur aktiv, wenn der Reiter „Karte“ offen ist (Handy und Computer)

  function loadLeaflet(cb) {
    if (window.L && window.L.map) return cb();
    var css = document.createElement('link'); css.rel = 'stylesheet'; css.href = 'vendor/leaflet/leaflet.css'; document.head.appendChild(css);
    var s = document.createElement('script'); s.src = 'vendor/leaflet/leaflet.js'; s.onload = cb;
    s.onerror = function () { $('map-gate').hidden = false; MAP.started = false; };
    document.head.appendChild(s);
  }

  function startMap() {
    $('map-gate').hidden = true;
    MAP.started = true;
    pollLive();   // Fahrzeugdaten sofort holen – parallel zum Laden der Kartenbibliothek
    loadLeaflet(function () { initMap(); if (MAP.last) applyLive(MAP.last); updatePositions(); });
  }

  function initMap() {
    if (MAP.map) return;
    var sp = (data && data.stopPos) || { lat: 50.006, lon: 8.2553 };
    MAP.map = L.map('map', { zoomControl: true, zoomSnap: 0.5, center: [sp.lat, sp.lon], zoom: 15, minZoom: 12, maxZoom: 18 });
    L.tileLayer('https://tile.openstreetmap.de/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>-Mitwirkende'
    }).addTo(MAP.map);
    L.marker([sp.lat, sp.lon], {
      icon: L.divIcon({ className: 'stopmark', html: '<div class="ring"></div><div class="dot"></div><span>' + esc((data && data.stop) || 'Haltestelle') + '</span>', iconSize: [0, 0] }),
      interactive: false, keyboard: false
    }).addTo(MAP.map);
    MAP.dots = L.layerGroup().addTo(MAP.map);
    if (!MAP.raf) MAP.raf = requestAnimationFrame(frame);
  }

  function pollLive() {
    clearTimeout(MAP.poll);
    if (!MAP.started) return;
    // Solange die Karte nicht sichtbar ist, wird nach dem ersten Abruf pausiert (schont den RMV); beim Öffnen gibt es sofort frische Daten.
    if (mapVisible() && !document.hidden || !MAP.last) {
      var x = new XMLHttpRequest();
      x.onload = function () {
        if (x.status === 200) {
          try { MAP.last = JSON.parse(x.responseText); if (MAP.map) applyLive(MAP.last); } catch (e) {}
        }
        MAP.poll = setTimeout(pollLive, 15000);
      };
      x.onerror = function () { MAP.poll = setTimeout(pollLive, 30000); };
      x.open('GET', 'api.php?live=1');
      x.send();
    } else {
      MAP.poll = setTimeout(pollLive, 4000);
    }
  }

  function fillTimes(a) {              // fehlende Zeiten durch Nachbarn auffüllen
    var n = a.length, i, j;
    for (i = 0; i < n; i++) {
      if (a[i] != null) continue;
      var p = i - 1; while (p >= 0 && a[p] == null) p--;
      var q = i + 1; while (q < n && a[q] == null) q++;
      if (p >= 0 && q < n) a[i] = a[p] + (a[q] - a[p]) * (i - p) / (q - p);
      else if (p >= 0) a[i] = a[p]; else if (q < n) a[i] = a[q]; else a[i] = 0;
    }
    return a;
  }

  function applyLive(d) {
    var seen = {};
    d.vehicles.forEach(function (sv) {
      seen[sv.k] = true;
      var v = MAP.vehicles[sv.k] || (MAP.vehicles[sv.k] = { k: sv.k, shift: 0, calib: false, hd: null });
      v.line = sv.line; v.mode = sv.mode; v.color = sv.color; v.textColor = sv.textColor; v.headsign = sv.headsign;
      v.eta = sv.eta; v.delay = sv.delay; v.realtime = sv.realtime; v.me = sv.me; v.g = sv.g; v.pos = sv.pos; v.srvNow = d.now;
      v.names = sv.stops.map(function (s) { return s[2]; });
      v.A = fillTimes(sv.stops.map(function (s) { return s[0]; }));
      v.D = fillTimes(sv.stops.map(function (s) { return s[1]; }));
      withGeo(v, function (geo) { v.geo = geo; calibrate(v); ensureMarker(v); if (!MAP.selected) select(v.k, true); });
    });
    Object.keys(MAP.vehicles).forEach(function (k) {   // nicht mehr gelieferte Fahrzeuge noch kurz weiterfahren lassen
      if (!seen[k] && now() / 1000 > MAP.vehicles[k].eta + 90) removeVehicle(k);
    });
    if (MAP.selected && !MAP.vehicles[MAP.selected]) MAP.selected = null;
    if (!MAP.selected) selectDefault();
    updateInfo(true);
  }

  function withGeo(v, cb) {
    var g = MAP.geo[v.g];
    if (g && g.ready) return cb(g);
    if (g && g.wait) { g.wait.push(function () { cb(MAP.geo[v.g]); }); return; }
    g = MAP.geo[v.g] = { wait: [function () { cb(MAP.geo[v.g]); }] };
    var x = new XMLHttpRequest();
    x.onload = function () {
      var d = null; try { d = JSON.parse(x.responseText); } catch (e) {}
      var w = g.wait;
      if (x.status !== 200 || !d || !d.pts) { delete MAP.geo[v.g]; return; }
      var cum = [0], i;
      var cosl = Math.cos(d.pts[0][0] * Math.PI / 180);
      for (i = 1; i < d.pts.length; i++) {
        var dy = (d.pts[i][0] - d.pts[i - 1][0]) * 111320, dx = (d.pts[i][1] - d.pts[i - 1][1]) * 111320 * cosl;
        cum.push(cum[i - 1] + Math.sqrt(dx * dx + dy * dy));
      }
      var geo = MAP.geo[v.g] = { ready: true, pts: d.pts, cum: cum, cosl: cosl, S: d.idx.map(function (j) { return cum[j]; }), idx: d.idx };
      w.forEach(function (f) { f(); });
    };
    x.open('GET', 'api.php?geo=' + encodeURIComponent(v.g));
    x.send();
  }

  // Strecke → Koordinate / Fahrtrichtung bei Streckenmeter s
  function pointAt(geo, s) {
    var cum = geo.cum, lo = 0, hi = cum.length - 1;
    if (s <= 0) s = 0; if (s >= cum[hi]) s = cum[hi];
    while (hi - lo > 1) { var mid = (lo + hi) >> 1; if (cum[mid] <= s) lo = mid; else hi = mid; }
    var seg = cum[hi] - cum[lo] || 1, f = (s - cum[lo]) / seg;
    return [geo.pts[lo][0] + (geo.pts[hi][0] - geo.pts[lo][0]) * f, geo.pts[lo][1] + (geo.pts[hi][1] - geo.pts[lo][1]) * f];
  }
  function bearingAt(geo, s) {
    var a = pointAt(geo, s - 14), b = pointAt(geo, s + 14);
    var dx = (b[1] - a[1]) * geo.cosl, dy = b[0] - a[0];
    if (!dx && !dy) return null;
    return (Math.atan2(dx, dy) * 180 / Math.PI + 360) % 360;
  }

  // Fahrplan-Zeitachse: wo ist das Fahrzeug zur Zeit t (Sekunden)?
  function timeline(v, t) {
    var A = v.A, D = v.D, S = v.geo.S, n = A.length, k;
    t = t - v.shift;
    if (t < D[0]) return { s: S[0], state: 'wait', k: 0, wait: D[0] - t };
    for (k = 0; k < n - 1; k++) {
      if (t < A[k + 1]) {
        if (t <= D[k]) return { s: S[k], state: 'dwell', k: k };
        var f = (t - D[k]) / Math.max(1, A[k + 1] - D[k]);
        var e = 0.65 * f + 0.35 * f * f * (3 - 2 * f);   // leichtes Anfahren/Abbremsen
        return { s: S[k] + (S[k + 1] - S[k]) * e, state: 'move', k: k };
      }
    }
    return { s: S[n - 1], state: 'end', k: n - 1 };
  }

  // gemeldete Fahrzeugposition auf die Strecke legen und die Zeitachse leicht korrigieren
  function calibrate(v) {
    var geo = v.geo;
    if (!v.pos || !geo) { v.calib = false; return; }
    var best = Infinity, sObs = 0, i;
    for (i = 0; i < geo.pts.length - 1; i++) {
      var ax = geo.pts[i][1] * geo.cosl * 111320, ay = geo.pts[i][0] * 111320;
      var bx = geo.pts[i + 1][1] * geo.cosl * 111320, by = geo.pts[i + 1][0] * 111320;
      var px = v.pos.lon * geo.cosl * 111320, py = v.pos.lat * 111320;
      var vx = bx - ax, vy = by - ay, l2 = vx * vx + vy * vy || 1;
      var u = Math.max(0, Math.min(1, ((px - ax) * vx + (py - ay) * vy) / l2));
      var dx = ax + vx * u - px, dy = ay + vy * u - py, dist = Math.sqrt(dx * dx + dy * dy);
      if (dist < best) { best = dist; sObs = geo.cum[i] + (geo.cum[i + 1] - geo.cum[i]) * u; }
    }
    if (best > 80) { v.calib = false; return; }   // Position passt nicht zur Strecke
    var S = geo.S, k, tStar = null;
    for (k = 0; k < S.length - 1; k++) {
      if (sObs >= S[k] && sObs <= S[k + 1]) {
        var f = (sObs - S[k]) / Math.max(1, S[k + 1] - S[k]);
        tStar = v.D[k] + f * (v.A[k + 1] - v.D[k]);
        break;
      }
    }
    if (tStar === null) { v.calib = false; return; }
    var target = v.srvNow - tStar;
    if (Math.abs(target) > 90) { v.calib = false; return; }
    v.shift = v.calib ? v.shift * 0.4 + target * 0.6 : target;
    v.calib = true;
  }

  function vehHtml(v) {
    var tram = v.mode === 'tram';
    return '<div class="veh ' + (tram ? 'tram' : 'bus') + '" style="--c:' + v.color + '"><div class="body"><div class="rig">' +
      '<i class="f sh"></i><i class="f top"></i><i class="f sl"></i><i class="f sr"></i><i class="f fr"></i><i class="f rr"></i></div></div>' +
      '<div class="badge" style="background:' + v.color + ';color:' + v.textColor + '">' + esc(v.line) + '</div></div>';
  }

  function ensureMarker(v) {
    if (v.marker || !MAP.map) return;
    v.marker = L.marker([0, 0], { icon: L.divIcon({ className: 'vmark', html: vehHtml(v), iconSize: [0, 0] }), keyboard: false, riseOnHover: true });
    v.marker.on('click', function () { select(v.k, false); });
    v.marker.addTo(MAP.map);
    v.el = v.marker.getElement();
    v.veh = v.el && v.el.querySelector('.veh');
    v.shown = true;
  }

  function removeVehicle(k) {
    var v = MAP.vehicles[k];
    if (v && v.marker && MAP.map) MAP.map.removeLayer(v.marker);
    delete MAP.vehicles[k];
  }

  function selectDefault() {
    var best = null;
    Object.keys(MAP.vehicles).forEach(function (k) {
      var v = MAP.vehicles[k];
      if (v.geo && (!best || v.eta < best.eta)) best = v;
    });
    if (best) select(best.k, true);
  }

  function select(k, auto) {
    var v = MAP.vehicles[k];
    if (!v || !v.geo || !MAP.map) { MAP.selected = k; return; }
    MAP.selected = k;
    if (MAP.route) { MAP.map.removeLayer(MAP.route); MAP.route = null; }
    MAP.dots.clearLayers();
    MAP.route = L.polyline(v.geo.pts, { color: v.color, weight: 6, opacity: 0.4, lineCap: 'round', lineJoin: 'round', interactive: false }).addTo(MAP.map);
    v.geo.idx.forEach(function (j, i) {
      var m = L.circleMarker(v.geo.pts[j], { radius: 3.5, color: v.color, weight: 2, fillColor: '#fff', fillOpacity: 1 });
      m.bindTooltip(esc(v.names[i] || ''), { direction: 'top', offset: [0, -4] });
      MAP.dots.addLayer(m);
    });
    Object.keys(MAP.vehicles).forEach(function (kk) {
      var o = MAP.vehicles[kk];
      if (o.veh) o.veh.classList.toggle('sel', kk === k);
      if (o.marker) o.marker.setZIndexOffset(kk === k ? 1000 : 0);
    });
    var sp = data && data.stopPos;
    if (sp) {
      var p = pointAt(v.geo, timeline(v, now() / 1000).s);
      MAP.map.fitBounds(L.latLngBounds([[sp.lat, sp.lon], p]).pad(0.5), { maxZoom: 16, animate: !auto });
    }
    updateInfo(true);
  }

  function frame(ts) {
    MAP.raf = requestAnimationFrame(frame);
    if (ts - MAP.lastFrame < 33) return;
    MAP.lastFrame = ts;
    if (!MAP.map || !mapVisible() || document.hidden) return;
    updatePositions();
    if (ts - MAP.lastInfo > 1000) { MAP.lastInfo = ts; updateInfo(false); }
  }

  // Fahrzeuge auf ihre aktuelle Position setzen (auch einmalig sofort beim Öffnen des Reiters)
  function updatePositions() {
    if (!MAP.map) return;
    var t = now() / 1000;
    Object.keys(MAP.vehicles).forEach(function (k) {
      var v = MAP.vehicles[k];
      if (!v.geo || !v.marker) return;
      var st = timeline(v, t);
      v.state = st;
      var show = !(st.state === 'end' || (st.state === 'wait' && st.wait > 150));
      if (v.el) v.el.style.display = show ? '' : 'none';
      if (!show) return;
      v.marker.setLatLng(pointAt(v.geo, st.s));
      var target = bearingAt(v.geo, st.s);
      if (target !== null) {
        if (v.hd === null) v.hd = target;
        else { var diff = ((target - v.hd + 540) % 360) - 180; v.hd = (v.hd + diff * 0.25 + 360) % 360; }
      }
      if (v.veh) {
        v.veh.style.setProperty('--hd', (v.hd || 0).toFixed(1) + 'deg');
        v.veh.classList.toggle('moving', st.state === 'move');
      }
    });
  }

  function updateInfo(force) {
    var box = $('map-info');
    var ks = Object.keys(MAP.vehicles).filter(function (k) { return MAP.vehicles[k].geo; })
      .sort(function (a, b) { return MAP.vehicles[a].eta - MAP.vehicles[b].eta; });
    if (!MAP.map) return;
    if (!ks.length) {
      box.hidden = false; clear(box);
      box.appendChild(el('span', 'sub free', 'Gerade ist kein Fahrzeug in den nächsten Minuten zur Haltestelle unterwegs.'));
      MAP.sig = '';
      return;
    }
    var v = MAP.vehicles[MAP.selected] || MAP.vehicles[ks[0]];
    var t = now() / 1000;
    var st = v.state || timeline(v, t);
    var arr = v.A[v.me] != null && v.me >= 0 ? v.A[v.me] + v.shift : v.eta;
    var mins = Math.ceil((arr - t) / 60);
    var when = mins <= 0 ? 'Fahrzeug ist jetzt an der Haltestelle' : (mins === 1 ? 'in 1 Minute' : 'in ' + mins + ' Minuten') + ' an der ' + ((data && data.stop) || 'Haltestelle');
    if (v.me >= 0 && st.k > v.me) when = 'hat die Haltestelle bereits verlassen';
    var next = st.state === 'dwell' ? 'hält an ' + (v.names[st.k] || '') : st.state === 'wait' ? 'steht noch an der Starthaltestelle'
      : 'nächster Halt: ' + (v.names[Math.min(st.k + 1, v.names.length - 1)] || '');
    var sig = [v.k, mins, next, ks.map(function (k) { return k + ':' + Math.max(0, Math.ceil((MAP.vehicles[k].eta - t) / 60)); }).join(',')].join('|');
    if (!force && sig === MAP.sig) return;
    MAP.sig = sig;
    box.hidden = false; clear(box);
    var row = el('div', 'row');
    var chip = el('span', 'lchip', v.line); chip.style.background = v.color; chip.style.color = v.textColor;
    row.appendChild(chip);
    var tx = el('div');
    tx.appendChild(el('strong', null, v.headsign));
    tx.appendChild(el('span', 'sub', when + ' · ' + next));
    tx.appendChild(el('span', 'sub', v.calib ? 'Position mit Live-Meldung des Fahrzeugs abgeglichen' : (v.realtime ? 'Position aus Echtzeit-Fahrzeiten berechnet' : 'Position nach Fahrplan berechnet (noch keine Echtzeitdaten)')));
    row.appendChild(tx);
    box.appendChild(row);
    var others = el('div', 'others');
    ks.forEach(function (k) {
      var o = MAP.vehicles[k];
      var m = Math.max(0, Math.ceil((o.eta - t) / 60));
      var b = el('button', k === v.k ? 'on' : '', o.line + ' · ' + (m === 0 ? 'jetzt' : m + ' min'));
      b.type = 'button';
      b.addEventListener('click', function () { select(k, false); });
      others.appendChild(b);
    });
    box.appendChild(others);
  }

  $('map-load').addEventListener('click', startMap);
  Array.prototype.forEach.call(document.querySelectorAll('input[name="tab"]'), function (r) {
    r.addEventListener('change', function () {
      if (!$('tab-map').checked) return;
      if (!MAP.started) startMap();
      else {
        if (MAP.map) { MAP.map.invalidateSize(); updatePositions(); updateInfo(true); }   // sofort sichtbar: Fahrzeuge sind schon geladen
        pollLive();                                                                         // und nebenbei frisch aktualisieren
      }
    });
  });
  document.addEventListener('visibilitychange', function () { if (!document.hidden && MAP.started) pollLive(); });
  function autoStartMap() {
    if (!MAP.started) startMap();   // gleich beim Laden der Seite vorbereiten, auch wenn der Reiter „Karte“ noch nicht offen ist
  }

  load();
  setInterval(load, 30000);                                   // neue Daten
  setInterval(tickCountdowns, 10000);                         // Minuten-Countdown weiterzählen
  setInterval(tickClock, 1000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) load(); });
  setInterval(function () { location.reload(); }, 6 * 3600 * 1000); // Seitenupdates alle 6 h übernehmen
})();
</script>
</body>
</html>

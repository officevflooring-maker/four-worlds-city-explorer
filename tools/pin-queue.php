<?php
// Daily Pinterest pins, posted with no OK each time (owner, Nov 29, 2026: "i want to schedule daily pins to be
// automatically posted without my go ahead for Atlas of Cities ... generate and keep generating content").
// No AI here. The weekly task atlas-weekly-pinterest-pins runs it, uploads the file in Pinterest's bulk create, then
// marks it uploaded. See pinterest/README.md "Automatic daily pins".
//
//   php tools/pin-queue.php --status                    how many pins wait, how many days that covers
//   php tools/pin-queue.php --next 2026-12-01           write pinterest/upload-next.csv: the next 7 days, PER_DAY a day
//   php tools/pin-queue.php --uploaded                  after a good upload: record upload-next.csv's pins as scheduled
//
// Pins: pinterest/pins.json (from the site's data, build/build.php) and then pinterest/pins-extra.json (new pins the
// task writes when fewer than 14 days wait: fresh titles, descriptions and pictures for pages that already had a pin).
// A pin with an 'on' day shows something from the shops (tools/shop-pins.php): it waits for that day, and at most one of them goes out a day.
// Ledger: pinterest/posted.json, file => publish date. A pin is never queued twice.
chdir(__DIR__ . '/../build');
require 'config.php';
const DIR = __DIR__ . '/../pinterest';
const PER_DAY = 5;
const TIMES = ['08:00:00', '11:00:00', '14:00:00', '17:00:00', '20:00:00'];   // spread over the day
const DAYS = 7;

function load($name, $default = []) {
  $p = DIR . "/$name";
  return is_file($p) ? json_decode(file_get_contents($p), true) : $default;
}
$ledger = load('posted.json');
$all = array_merge(load('pins.json'), load('pins-extra.json'));
$waiting = array_values(array_filter($all, fn($p) => !isset($ledger[$p['file']])
  && is_file(__DIR__ . "/../public/assets/pins/{$p['file']}.jpg")));
$arg = $argv[1] ?? '--status';
$shop = array_values(array_filter($waiting, fn($p) => isset($p['on'])));
usort($shop, fn($a, $b) => strcmp($a['on'], $b['on']));
$waiting = array_values(array_filter($waiting, fn($p) => !isset($p['on'])));

if ($arg === '--status') {
  $days = intdiv(count($waiting), PER_DAY);
  echo count($waiting) . " pins waiting = $days days; " . count($ledger) . " already scheduled or posted\n";
  if ($shop) echo count($shop) . " pins about the shops wait for their day (the next: {$shop[0]['file']}, from {$shop[0]['on']})\n";
  echo $days < 14 ? "LOW: write new pins into pinterest/pins-extra.json, then php tools/make-pins.php and push\n" : "ok\n";
  exit;
}
if ($arg === '--next') {
  $start = strtotime($argv[2] ?? 'tomorrow');
  $last = $ledger ? strtotime(substr(max($ledger), 0, 10)) + 86400 : 0;   // never two batches on the same days
  if ($last > $start) $start = $last;
  $rows = [];
  for ($i = 0; $i < PER_DAY * DAYS; $i++) {
    $day = date('Y-m-d', $start + intdiv($i, PER_DAY) * 86400);
    $p = $i % PER_DAY === 3 && $shop && $shop[0]['on'] <= $day ? array_shift($shop) : array_shift($waiting);   // the shop's place is 5 PM
    if (!$p) continue;
    $rows[] = [substr($p['title'], 0, 100), SITE_URL . "/assets/pins/{$p['file']}.jpg", $p['board'], '',
      substr($p['desc'], 0, 500), $p['link'], $day . 'T' . TIMES[$i % PER_DAY], '', $p['file']];
  }
  if (!$rows) { echo "nothing waiting\n"; exit(1); }
  $f = fopen(DIR . '/upload-next.csv', 'w');
  fputcsv($f, ['Title', 'Media URL', 'Pinterest board', 'Thumbnail', 'Description', 'Link', 'Publish date', 'Keywords'], ',', '"', '');
  foreach ($rows as $r) fputcsv($f, array_slice($r, 0, 8), ',', '"', '');
  fclose($f);
  file_put_contents(DIR . '/upload-next.json', json_encode(array_map(fn($r) => [$r[8], $r[6]], $rows)));
  echo count($rows) . " pins, {$rows[0][6]} to " . end($rows)[6] . "\n";
  exit;
}
if ($arg === '--uploaded') {
  $next = load('upload-next.json');
  if (!$next) { echo "no upload-next.json\n"; exit(1); }
  foreach ($next as [$file, $when]) $ledger[$file] = $when;
  file_put_contents(DIR . '/posted.json', json_encode($ledger, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
  unlink(DIR . '/upload-next.json');
  echo count($next) . " recorded\n";
}

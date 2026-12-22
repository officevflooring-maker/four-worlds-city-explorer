<?php
// The covered wagon's page: one wagon with its cover folded back, with the names of its parts, and three covered wagons
// through time, all drawn here to one scale. Sizes: a Conestoga wagon had a bed of about 4.9 m and stood about 3.7 m high,
// a wagon of the Oregon Trail had a bed of 3 to 3.7 m and stood about 2.7 m high. Nobody measured the medieval one: its
// size is a guess from old pictures (the Luttrell and Douce Psalters, England, about 1320 to 1340), and the page says so.
// The horse and the ox were drawn with a local picture model, corrected and traced to shapes (build/wagon-*.svg).

const WAG = 56;                      // one meter in the pictures
const WAG_DEEP = [25, -10];          // from the near side of a wagon to its far side
$wagonN = fn($x) => rtrim(rtrim(number_format($x, 1, '.', ''), '0'), '.');
const WAG_INK = '#3a2413';

// ---------- Pieces ----------
function wagon_wheel($r, $spokes, $wood, $rim, $nails = false, $dim = false) {
  global $wagonN;
  $n = $wagonN;
  $s = '<circle r="' . $n($r - 2) . '" fill="none" stroke="#25282d" stroke-width="4.500"/><circle r="' . $n($r - 7) . '" fill="none" stroke="' . WAG_INK . '" stroke-width="8.500"/><circle r="' . $n($r - 7) . '" fill="none" stroke="' . $rim . '" stroke-width="6"/>';
  $a = $b = '';
  for ($i = 0; $i < $spokes; $i++) {
    $t = 2 * M_PI * ($i + .3) / $spokes;
    $a .= 'M' . $n(6 * cos($t)) . ' ' . $n(6 * sin($t)) . 'L' . $n(($r - 9) * cos($t)) . ' ' . $n(($r - 9) * sin($t));
    if ($nails) foreach ([.25, .75] as $k) { $u = 2 * M_PI * ($i + $k) / $spokes; $b .= '<circle cx="' . $n(($r - 1.5) * cos($u)) . '" cy="' . $n(($r - 1.5) * sin($u)) . '" r="2"/>'; }
  }
  $s .= '<path d="' . $a . '" stroke="' . WAG_INK . '" stroke-width="5" fill="none"/><path d="' . $a . '" stroke="' . $wood . '" stroke-width="2.800" fill="none"/>';
  if ($b) $s .= '<g fill="#6b7078" stroke="#25282d" stroke-width=".8">' . $b . '</g>';
  $s .= '<circle r="8.500" fill="' . $wood . '" stroke="' . WAG_INK . '" stroke-width="2"/><circle r="4.600" fill="#3b4048" stroke="#1f2329" stroke-width="1"/>';
  return $dim ? $s . '<circle r="' . $n($r) . '" fill="#2a1a10" opacity=".28"/>' : $s;
}
// A hoop: [near half, far half, its top]. It stands on the near edge at x, y and comes down on the far edge.
function wagon_hoop($x, $y, $h, $lean) {
  global $wagonN;
  $n = $wagonN;
  [$dx, $dy] = WAG_DEEP;
  $ax = $x + $lean + $dx / 2; $ay = $y - $h + $dy / 2;
  $near = [$x + $lean * .4 - 1.5, $y - $h * .6, $x + $lean - $dx * .16, $y - $h - $dy * .1, $ax, $ay];
  $far = [$ax + $dx * .62, $ay + $dy * .4, $x + $dx + $lean * .4 + 1.5, $y + $dy - $h * .6, $x + $dx, $y + $dy];
  $c = fn($p) => 'C' . $n($p[0]) . ' ' . $n($p[1]) . ' ' . $n($p[2]) . ' ' . $n($p[3]) . ' ' . $n($p[4]) . ' ' . $n($p[5]);
  return ['up' => 'M' . $n($x) . ' ' . $n($y) . $c($near), 'over' => $c($far), 'top' => [$ax, $ay],
    'down' => 'C' . $n($near[2]) . ' ' . $n($near[3]) . ' ' . $n($near[0]) . ' ' . $n($near[1]) . ' ' . $n($x) . ' ' . $n($y)];
}
function wagon_wood($d, $wide, $color) {
  return '<path d="' . $d . '" fill="none" stroke="' . WAG_INK . '" stroke-width="' . ($wide + 3) . '" stroke-linecap="round" stroke-linejoin="round"/><path d="' . $d . '" fill="none" stroke="' . $color . '" stroke-width="' . $wide . '" stroke-linecap="round" stroke-linejoin="round"/>';
}

// ---------- A wagon ----------
// All lengths in meters. bed: the rear and front end of the box. low, high: its bottom and top edge above the ground.
// bow: how much its floor and its rim rise toward both ends. slant: how far its ends lean out.
const WAGONS = [
  'medieval' => ['bed' => [0, 3.6], 'low' => 1, 'high' => 1.62, 'bow' => 0, 'slant' => .06, 'rear' => [.72, .6, 10], 'front' => [2.95, .52, 10], 'nails' => true,
    'hoops' => 5, 'tall' => 1.12, 'lean' => 0, 'more' => 0, 'cloth' => ['#7f9f4c', '#55752f', '#3d5722', '#a9c176'], 'box' => ['#b57a3c', '#8a5a2b'], 'wood' => '#a8703a', 'rim' => '#c4874a', 'stakes' => 6],
  'conestoga' => ['bed' => [.55, 5.45], 'low' => 1.1, 'high' => 1.84, 'bow' => .27, 'slant' => .32, 'rear' => [1.45, .82, 14], 'front' => [4.35, .64, 12], 'nails' => false,
    'hoops' => 8, 'tall' => 1.24, 'lean' => .48, 'more' => .26, 'cloth' => ['#f6efdd', '#d8c9a6', '#a8946a', '#fffaf0'], 'box' => ['#7fa9c9', '#547d9e'], 'wood' => '#c8452f', 'rim' => '#c8452f', 'stakes' => 9],
  'schooner' => ['bed' => [0, 3.4], 'low' => 1.02, 'high' => 1.58, 'bow' => 0, 'slant' => 0, 'rear' => [.72, .64, 14], 'front' => [2.75, .54, 12], 'nails' => false,
    'hoops' => 5, 'tall' => 1.1, 'lean' => .1, 'more' => .02, 'cloth' => ['#f6efdd', '#d8c9a6', '#a8946a', '#fffaf0'], 'box' => ['#a9713b', '#7d4f22'], 'wood' => '#a8703a', 'rim' => '#b57a3c', 'stakes' => 5],
];
// $open: how many hoops from the back still have their cloth (0: all of them). $load: what stands in the open part.
function wagon_draw($kind, $open = 0, $load = '') {
  global $wagonN;
  $n = $wagonN; $W = WAGONS[$kind]; $U = WAG; [$dx, $dy] = WAG_DEEP;
  [$x0, $x1] = [$W['bed'][0] * $U, $W['bed'][1] * $U];
  $low = -$W['low'] * $U; $high = -$W['high'] * $U; $bow = $W['bow'] * $U; $sl = $W['slant'] * $U;
  [$cloth, $shade, $line, $light] = $W['cloth']; [$box, $boxDark] = $W['box'];
  [$rx, $rr, $rs] = $W['rear']; [$fx, $fr, $fs] = $W['front'];
  $rx *= $U; $rr *= $U; $fx *= $U; $fr *= $U;
  $mid = ($x0 + $x1) / 2;
  // A line along the box, t from its bottom (0) to its rim (1): both ends rise with bow and lean out with slant.
  $edge = function ($t, $back = false, $sx = 0, $sy = 0) use ($n, $x0, $x1, $low, $high, $bow, $sl, $mid) {
    $y = $low + ($high - $low) * $t; $a = $x0 - $sl * $t + $sx; $b = $x1 + $sl * $t + $sx;
    $ends = $y - $bow * (.75 + .25 * $t) + $sy;
    $ctl = $n($mid + $sx) . ' ' . $n($y + $bow * .9 + $sy);
    return $back ? $n($b) . ' ' . $n($ends) . 'Q' . $ctl . ' ' . $n($a) . ' ' . $n($ends) : $n($a) . ' ' . $n($ends) . 'Q' . $ctl . ' ' . $n($b) . ' ' . $n($ends);
  };
  // the height of that line at x
  $at = function ($x, $t) use ($x0, $x1, $low, $high, $bow, $sl) {
    $y = $low + ($high - $low) * $t; $a = $x0 - $sl * $t; $b = $x1 + $sl * $t; $u = max(0, min(1, ($x - $a) / ($b - $a)));
    $e = $y - $bow * (.75 + .25 * $t); $c = $y + $bow * .9;
    return $e * (1 - $u) ** 2 + 2 * $c * $u * (1 - $u) + $e * $u ** 2;
  };
  // Hoops.
  $hoops = [];
  for ($i = 0; $i < $W['hoops']; $i++) {
    $u = $i / ($W['hoops'] - 1); $k = 2 * $u - 1;
    $x = ($x0 - $sl + 3) + ($x1 + $sl - 3 - ($x0 - $sl + 3)) * $u;
    $hoops[] = wagon_hoop($x, $at($x, 1) + 5, $W['tall'] * $U * (1 + $W['more'] * $k * $k), $W['lean'] * $U * $k);
  }
  $last = $open ?: $W['hoops'];
  $s = '';
  // the far wheels, the axles, the beam between them
  $s .= '<g transform="translate(' . $n($rx + $dx) . ' ' . $n(-$rr + $dy) . ')">' . wagon_wheel($rr, $rs, $W['wood'], $W['rim'], false, true) . '</g><g transform="translate(' . $n($fx + $dx) . ' ' . $n(-$fr + $dy) . ')">' . wagon_wheel($fr, $fs, $W['wood'], $W['rim'], false, true) . '</g>';
  $s .= wagon_wood('M' . $n($rx + $dx / 2) . ' ' . $n(-$rr + $dy / 2) . 'L' . $n($fx + $dx / 2) . ' ' . $n(-$fr + $dy / 2), 5, '#8a5a2b');
  foreach ([[$rx, $rr], [$fx, $fr]] as [$x, $r]) $s .= wagon_wood('M' . $n($x) . ' ' . $n(-$r) . 'L' . $n($x + $dx) . ' ' . $n(-$r + $dy), 6, '#8a5a2b')
    . '<path d="M' . $n($x - 9) . ' ' . $n($at($x, 0) - 2) . 'H' . $n($x + 9 + $dx * .5) . 'L' . $n($x + 7 + $dx * .5) . ' ' . $n(-$r - 3) . 'H' . $n($x - 7) . 'Z" fill="#8a5a2b" stroke="' . WAG_INK . '" stroke-width="2" stroke-linejoin="round"/>';
  // inside the box: its far side and the front board
  $s .= '<path d="M' . $edge(0) . 'L' . $n($x1 + $sl + $dx) . ' ' . $n($at($x1 + $sl, 1) + $dy) . 'L' . $n($x0 - $sl + $dx) . ' ' . $n($at($x0 - $sl, 1) + $dy) . 'Z" fill="#4d3620"/>';
  $s .= '<path d="M' . $n($x1) . ' ' . $n($at($x1, 0)) . 'L' . $n($x1 + $dx) . ' ' . $n($at($x1, 0) + $dy) . 'L' . $n($x1 + $sl + $dx) . ' ' . $n($at($x1 + $sl, 1) + $dy) . 'L' . $n($x1 + $sl) . ' ' . $n($at($x1 + $sl, 1)) . 'Z" fill="' . $boxDark . '" stroke="' . WAG_INK . '" stroke-width="2" stroke-linejoin="round"/>';
  if ($open) {
    // bare hoops: the far halves, the load, the near halves come later
    foreach (array_slice($hoops, $last) as $h) $s .= wagon_wood('M' . $n($h['top'][0]) . ' ' . $n($h['top'][1]) . $h['over'], 4, '#b98a50');
    $s .= '<path d="M' . $n($hoops[$last - 1]['top'][0]) . ' ' . $n($hoops[$last - 1]['top'][1]) . 'L' . $n(end($hoops)['top'][0] + 5) . ' ' . $n(end($hoops)['top'][1]) . '" stroke="' . WAG_INK . '" stroke-width="6" stroke-linecap="round"/><path d="M' . $n($hoops[$last - 1]['top'][0]) . ' ' . $n($hoops[$last - 1]['top'][1]) . 'L' . $n(end($hoops)['top'][0] + 5) . ' ' . $n(end($hoops)['top'][1]) . '" stroke="#b98a50" stroke-width="3.400" stroke-linecap="round"/>';
    $s .= $load;
  }
  // the opening at the front of the cloth, dark inside
  $front = $hoops[$last - 1];
  $s .= '<path d="' . $front['up'] . $front['over'] . 'Z" fill="' . ($open ? '#5c6b3a' : ($kind === 'medieval' ? '#4b5e2b' : '#9c8a66')) . '"/>';
  // the cloth: up the back hoop, over the tops, down the front hoop
  $top = '';
  for ($i = 1; $i < $last; $i++) {
    [$ax, $ay] = $hoops[$i - 1]['top']; [$bx, $by] = $hoops[$i]['top'];
    $top .= 'Q' . $n(($ax + $bx) / 2) . ' ' . $n(($ay + $by) / 2 + 5) . ' ' . $n($bx) . ' ' . $n($by);
  }
  $hem = '';
  preg_match('/^M([\d.-]+) ([\d.-]+)/', $front['up'], $m);
  $px = (float)$m[1]; $py = (float)$m[2];
  for ($i = $last - 2; $i >= 0; $i--) {
    preg_match('/^M([\d.-]+) ([\d.-]+)/', $hoops[$i]['up'], $m);
    $qx = (float)$m[1]; $qy = (float)$m[2];
    $hem .= 'Q' . $n(($px + $qx) / 2) . ' ' . $n(($py + $qy) / 2 + 7) . ' ' . $n($qx) . ' ' . $n($qy);
    [$px, $py] = [$qx, $qy];
  }
  $body = $hoops[0]['up'] . $top . $front['down'] . $hem . 'Z';
  $s .= '<path d="' . $body . '" fill="url(#wg-' . $kind . ')" stroke="' . WAG_INK . '" stroke-width="2.200" stroke-linejoin="round"/>';
  for ($i = 1; $i < $last - 1; $i++) $s .= '<path d="' . $hoops[$i]['up'] . '" fill="none" stroke="' . $line . '" stroke-width="2.200" opacity=".75"/><g transform="translate(-3 0)"><path d="' . $hoops[$i]['up'] . '" fill="none" stroke="' . $light . '" stroke-width="2.600" opacity=".7"/></g>';
  // folds in the cloth
  for ($i = 0; $i < $last - 1; $i++) {
    preg_match('/^M([\d.-]+) ([\d.-]+)/', $hoops[$i]['up'], $m);
    preg_match('/^M([\d.-]+) ([\d.-]+)/', $hoops[$i + 1]['up'], $m2);
    $gx = $m[1] + ($m2[1] - $m[1]) * .45; $gy = ($m[2] + $m2[2]) / 2; $lx = ($hoops[$i]['top'][0] - $m[1] + $hoops[$i + 1]['top'][0] - $m2[1]) / 2 - $dx / 2;
    $s .= '<path d="M' . $n($gx) . ' ' . $n($gy) . 'C' . $n($gx - 2) . ' ' . $n($gy - 16) . ' ' . $n($gx + 3 + $lx * .3) . ' ' . $n($gy - 26) . ' ' . $n($gx + 1 + $lx * .35) . ' ' . $n($gy - 36) . 'M' . $n($gx + 9) . ' ' . $n($gy) . 'C' . $n($gx + 9) . ' ' . $n($gy - 8) . ' ' . $n($gx + 11) . ' ' . $n($gy - 14) . ' ' . $n($gx + 10) . ' ' . $n($gy - 20) . '" fill="none" stroke="' . $line . '" stroke-width="1.4" opacity=".6"/>';
  }
  // the edge of the cloth at the front
  $s .= '<path d="' . $front['up'] . $front['over'] . '" fill="none" stroke="' . WAG_INK . '" stroke-width="' . ($open ? 11 : 8) . '" stroke-linecap="round"/><path d="' . $front['up'] . $front['over'] . '" fill="none" stroke="' . ($open ? $cloth : $light) . '" stroke-width="' . ($open ? 8 : 5) . '" stroke-linecap="round"/>';
  if ($open) {
    $s .= '<path d="' . $front['up'] . $front['over'] . '" fill="none" stroke="' . $line . '" stroke-width="1.2" opacity=".8"/>';
    foreach (array_slice($hoops, $last) as $h) $s .= wagon_wood($h['up'], 4.4, '#cf9d60');
  }
  // the near side of the box: planks, stakes, a rail
  $s .= '<path d="M' . $edge(0) . 'L' . $edge(1, true) . 'Z" fill="' . $box . '" stroke="' . WAG_INK . '" stroke-width="2.400" stroke-linejoin="round"/>';
  foreach ([.34, .67] as $t) $s .= '<path d="M' . $edge($t) . '" fill="none" stroke="' . $boxDark . '" stroke-width="1.6"/>';
  for ($i = 0; $i < $W['stakes']; $i++) {
    $x = $x0 + 6 + ($x1 - $x0 - 12) * $i / ($W['stakes'] - 1); $k = 2 * $i / ($W['stakes'] - 1) - 1;
    $s .= wagon_wood('M' . $n($x) . ' ' . $n($at($x, 0) - 1) . 'L' . $n($x + $sl * $k) . ' ' . $n($at($x + $sl * $k, 1) + 1), 3.4, $boxDark);
  }
  $s .= wagon_wood('M' . $edge(1), 3.6, $kind === 'conestoga' ? '#c8452f' : $W['rim']);
  return $s;
}
// The near wheels come last, over the box and what hangs on it.
function wagon_wheels($kind) {
  global $wagonN;
  $n = $wagonN; $W = WAGONS[$kind]; $s = '';
  foreach (['rear', 'front'] as $which) {
    [$x, $r, $spokes] = $W[$which];
    $s .= '<g transform="translate(' . $n($x * WAG) . ' ' . $n(-$r * WAG) . ')">' . wagon_wheel($r * WAG, $spokes, $W['wood'], $W['rim'], $W['nails']) . '</g>';
  }
  return $s;
}
function wagon_defs($kind) {
  [$cloth, $shade] = WAGONS[$kind]['cloth'];
  return '<linearGradient id="wg-' . $kind . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $cloth . '"/><stop offset=".55" stop-color="' . $cloth . '"/><stop offset="1" stop-color="' . $shade . '"/></linearGradient>';
}

// ---------- Horses, oxen and people ----------
// The traced animals look to the right; their feet are at 0, 0. A horse is 1.6 m high at the shoulder, an ox 1.5 m.
const WAG_ANIMALS = ['horse' => ['size' => .455, 'feet' => 303, 'left' => 22], 'ox' => ['size' => .5, 'feet' => 269, 'left' => 41]];
const WAG_BESIDE = [17, -10];        // from the near animal of a pair to the far one
function wagon_symbol($kind) {
  return '<symbol id="wg-' . $kind . '" viewBox="0 0 360 360" overflow="visible">' . trim(file_get_contents(__DIR__ . "/wagon-$kind.svg")) . '</symbol>';
}
function wagon_animal($kind, $x, $coat, $gear, $far = false) {
  global $wagonN;
  $A = WAG_ANIMALS[$kind];
  return '<g transform="translate(' . $wagonN($x + ($far ? WAG_BESIDE[0] : 0)) . ' ' . ($far ? WAG_BESIDE[1] : 0) . ') scale(' . $A['size'] . ') translate(' . -$A['left'] . ' ' . -$A['feet'] . ')"><use href="#wg-' . $kind . '" width="360" height="360" color="' . $coat . '"/>' . $gear . '</g>';
}
// Around the foot of a horse's neck: the padded collar with its wooden hames; a wagoner's horses wear bells above it.
const WAG_COLLAR = '<path d="M189 101C196 132 216 158 243 168" fill="none" stroke="#24150c" stroke-width="22" stroke-linecap="round"/><path d="M189 101C196 132 216 158 243 168" fill="none" stroke="#8c5a2b" stroke-width="16" stroke-linecap="round"/><path d="M192 97C201 128 219 151 246 160" fill="none" stroke="#e2b463" stroke-width="4.400" stroke-linecap="round"/>';
const WAG_BELLS = '<path d="M184 100C178 70 186 56 197 56C208 56 213 68 208 92" fill="none" stroke="#24150c" stroke-width="5"/><g fill="#f2c14b" stroke="#24150c" stroke-width="2.400"><circle cx="181" cy="78" r="7"/><circle cx="189" cy="60" r="7"/><circle cx="205" cy="60" r="7"/><circle cx="211" cy="78" r="7"/></g>';
// An ox pulls with a wooden bow under its neck; the yoke lies across the necks of the pair.
const WAG_BOW = '<path d="M228 108C224 132 230 154 245 168" fill="none" stroke="#24150c" stroke-width="9" stroke-linecap="round"/><path d="M228 108C224 132 230 154 245 168" fill="none" stroke="#d3a062" stroke-width="5" stroke-linecap="round"/>';
const WAG_YOKE = '<path d="M219 97C221 90 239 90 241 97L240 107C236 111 224 111 220 107Z" fill="#8a5a2b" stroke="#24150c" stroke-width="3.400" stroke-linejoin="round"/>';
// One pair. $trace: how far back the straps of the horses go. $between: what runs between the two (the pole).
function wagon_pair($kind, $x, $coats, $trace = 0, $between = '', $bells = '') {
  global $wagonN;
  $n = $wagonN;
  $gear = $kind === 'horse' ? $bells . WAG_COLLAR : WAG_BOW;
  $s = wagon_animal($kind, $x, $coats[1], $gear . ($kind === 'ox' ? WAG_YOKE : ''), true) . $between;
  if ($kind === 'ox') {
    [$a, $b] = [$x + (230 - 41) * .5, (98 - 269) * .5];
    $s .= wagon_wood('M' . $n($a) . ' ' . $n($b) . 'L' . $n($a + WAG_BESIDE[0]) . ' ' . $n($b + WAG_BESIDE[1]), 4.4, '#8a5a2b');
    return $s . wagon_animal($kind, $x, $coats[0], $gear . WAG_YOKE);
  }
  $d = 'M' . $n($x + 84) . ' -74L' . $n($x - $trace) . ' -50';
  return $s . wagon_animal($kind, $x, $coats[0], $gear) . '<path d="' . $d . '" stroke="#24150c" stroke-width="3.600"/><path d="' . $d . '" stroke="#8c5a2b" stroke-width="1.800"/>';
}
// The man is the crane's worker (crane.php) in other clothes.
function wagon_man($x, $tunic, $dark, $cap, $hat = '') {
  $brim = $hat ? '<path d="M-9 -56C-9 -65 4 -65 4.500 -56Z" fill="' . $hat . '" stroke="#1f140b" stroke-width="1.4"/><path d="M-14 -55.500H9" stroke="#1f140b" stroke-width="4.600" stroke-linecap="round"/><path d="M-13.500 -55.500H8.500" stroke="' . $hat . '" stroke-width="2.400" stroke-linecap="round"/>' : '';
  return '<g transform="translate(' . $x . ' 0) scale(-1.55 1.55)">' . crane_walker($tunic, $dark, $cap) . $brim . '</g>';
}
function wagon_woman($x, $dress, $dark, $size = 1.5) {
  return '<g transform="translate(' . $x . ' 0) scale(' . $size . ')"><path d="M-7 -2h6M3 -2h6" stroke="#2a1a10" stroke-width="4" stroke-linecap="round"/><path d="M-5 -31C-9 -20 -12 -10 -12.500 -3C-5 -.5 6 -.5 12 -3C11 -12 8 -22 4.500 -31Z" fill="' . $dress . '" stroke="#2a1a10" stroke-width="1.5" stroke-linejoin="round"/><path d="M-4 -24C-6 -16 -7 -10 -7 -4M3 -24C5 -16 6 -10 6.500 -4" fill="none" stroke="' . $dark . '" stroke-width="1.4"/>'
    . '<path d="M-5 -45C-7 -39 -6.500 -34 -5.500 -30H5C6 -35 5.500 -41 3.500 -45Z" fill="' . $dress . '" stroke="#2a1a10" stroke-width="1.5" stroke-linejoin="round"/><path d="M-1 -42L-4 -34L3 -29" fill="none" stroke="#2a1a10" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><path d="M-1 -42L-4 -34L3 -29" fill="none" stroke="' . $dark . '" stroke-width="3.600" stroke-linecap="round" stroke-linejoin="round"/>'
    . '<path d="M7.500 -52L10 -49.500L7.500 -48.500" fill="#e3ad80" stroke="#2a1a10" stroke-width="1.2"/><circle cx="2" cy="-51" r="6.200" fill="#e3ad80" stroke="#2a1a10" stroke-width="1.4"/><circle cx="5.500" cy="-51.500" r=".9" fill="#2a1a10"/><path d="M10 -57.500C5 -62 -6 -61 -6.500 -52C-6.800 -48 -5 -44 -1 -43.500C-1 -49 1 -54 10 -53.500Z" fill="#f6efdd" stroke="#2a1a10" stroke-width="1.4" stroke-linejoin="round"/></g>';
}
function wagon_tree($x, $y, $k) {
  return '<g transform="translate(' . $x . ' ' . $y . ') scale(' . $k . ')"><path d="M-3 0V-22H3V0" fill="#7a5230"/><path d="M0 -76C-20 -76 -27 -58 -22 -48C-34 -40 -26 -18 -10 -20C-4 -14 6 -14 11 -20C27 -18 33 -38 22 -48C27 -60 18 -76 0 -76Z" fill="#6f9a5b" stroke="#3f6136" stroke-width="2"/></g>';
}
function wagon_sky($top) {
  return '<linearGradient id="wg-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $top . '"/><stop offset=".88" stop-color="#f8f1df"/></linearGradient>';
}

// ---------- The pictures ----------
// They are drawn to the right and turned around at the end: so we see the left side, where a driver walked.
// One wagon through time: 880 x 250, all to one scale, the back of the wagon always in the same place.
const WAG_WIDE = 880;
const WAG_HIGH = 250;
function wagon_time($kind) {
  global $wagonN;
  $n = $wagonN;
  $W = WAGONS[$kind];
  $s = '<path d="M0 0H880V250H0Z" fill="url(#wg-sky)"/>';
  if ($kind !== 'conestoga') $s .= '<g fill="#fff" opacity=".85"><path d="M598 50C598 40 613 37 618 45C624 34 643 37 643 49C652 49 652 60 643 60H599C590 60 590 51 598 50Z"/><path d="M360 38C361 30 372 28 376 34C381 25 396 28 396 37C404 38 404 47 396 47H361C353 47 353 39 360 38Z"/></g>';
  if ($kind === 'medieval') {
    $s .= '<path d="M0 186C120 140 240 160 360 170C500 130 660 140 880 168V230H0Z" fill="#a9c391"/><g transform="translate(726 150)" stroke="#5f5a4c" stroke-width="1.6" stroke-linejoin="round"><path d="M-46 14V-22H-28V-34H-4V-22H16V-40H38V14Z" fill="#cfc8b4"/><path d="M-46 -22v-6h5v6zM-36 -22v-6h5v6zM-28 -34v-6h6v6zM-19 -34v-6h6v6zM-10 -34v-6h6v6zM16 -40v-6h5v6zM25 -40v-6h5v6zM34 -40v-6h4v6z" fill="#cfc8b4"/><path d="M-20 14V0C-20 -8 -8 -8 -8 0V14Z" fill="#5b4a36"/><path d="M27 -46V-66L42 -61L27 -56" fill="#a4313f"/></g><path d="M0 206C160 186 300 200 440 202C600 188 760 196 880 200V232H0Z" fill="#8fb077"/>'
      . wagon_tree(604, 199, .8) . wagon_tree(640, 203, .62) . wagon_tree(812, 201, .75) . wagon_tree(850, 206, .95);
  } elseif ($kind === 'conestoga') {
    $s .= '<path d="M0 178C100 138 220 150 330 162C470 122 640 134 880 158V230H0Z" fill="#9db68f"/><path d="M0 188L14 160L26 182L42 150L58 184L74 158L90 186L110 152L126 182L144 160L160 188L182 148L200 184L220 156L238 186L262 152L280 186L300 160L318 188L344 150L364 186L386 158L404 188L430 154L448 186L470 160L490 188L516 152L536 186L558 160L576 188L602 152L622 186L646 158L664 188L690 150L710 186L734 160L752 188L778 152L798 186L820 160L838 188L862 154L880 180V230H0Z" fill="#5f8468"/><path d="M0 204C200 194 520 198 880 200V232H0Z" fill="#91ab72"/>';
  } else {
    $s .= '<path d="M0 182C90 170 170 174 250 178L300 160L352 162L372 178C520 170 600 174 640 176L698 168L712 106L718 102L726 166L770 178C800 176 840 174 880 176V232H0Z" fill="#d8bd8b"/><path d="M712 106L718 102L726 166L718 168Z" fill="#c1a26d"/><path d="M0 194C220 184 560 190 880 190V232H0Z" fill="#d9c779"/><path d="M0 206C260 198 600 202 880 202V232H0Z" fill="#c4b562"/><path d="M690 216l-3 -11M692 216l2 -13M696 216l5 -10M806 214l-3 -11M808 214l2 -13M812 214l5 -10M742 214l-2 -8M745 214l3 -9M24 216l-3 -11M26 216l2 -13M30 216l5 -10" stroke="#8d8138" stroke-width="2" stroke-linecap="round"/>';
  }
  $s .= '<path d="M0 216C240 212 620 213 880 216V250H0Z" fill="' . ($kind === 'schooner' ? '#cdb27a' : '#c9ad7c') . '"/><path d="M0 216C240 212 620 213 880 216" fill="none" stroke="#8d6b40" stroke-width="1.6"/><path d="M30 238h40M210 241h54M420 236h36M560 242h60M790 238h44" stroke="#a98f5c" stroke-width="2" stroke-linecap="round" opacity=".8"/>';
  $s .= '<ellipse cx="' . $n(44 + ($W['bed'][0] + $W['bed'][1]) / 2 * WAG + 8) . '" cy="223" rx="' . $n(($W['bed'][1] - $W['bed'][0]) / 2 * WAG + 22) . '" ry="7" fill="#7d6236" opacity=".4"/>';
  $s .= '<g transform="translate(44 222)">' . wagon_draw($kind);
  $fx = $W['front'][0] * WAG; $fy = -$W['front'][1] * WAG;
  $end = $W['bed'][1] * WAG + $W['slant'] * WAG + WAG_DEEP[0];
  $pole = fn($to, $y) => wagon_wood('M' . $n($fx + 12) . ' ' . $n($fy - 5) . 'L' . $n($to) . ' ' . $y, 4.4, '#8a5a2b');
  if ($kind === 'medieval') {
    $a = $end + 34;
    $s .= wagon_pair('horse', $a, ['#a66539', '#d9d2c4'], $a - $fx - 26, $pole($a + 96, -46)) . wagon_wheels($kind)
      . '<path d="M' . $n($a + 128) . ' -92Q' . $n($a + 150) . ' -58 ' . $n($a + 190) . ' -58" fill="none" stroke="#5b3a1c" stroke-width="2.200"/>' . wagon_man($n($a + 180), '#9b3b2e', '#6f2a20', '#4c5b3a');
  } elseif ($kind === 'conestoga') {
    $a = $end + 14;
    foreach ([0, 148, 296] as $i => $dx) $s .= wagon_pair('horse', $a + $dx, ['#8a4f2c', '#5b3820'], $i ? 64 : $a - $fx - 26, $i ? '' : $pole($a + 96, -46), WAG_BELLS);
    // a tool box on the side, a bucket under the back
    $s .= '<g stroke="' . WAG_INK . '" stroke-width="1.8" stroke-linejoin="round"><path d="M150 -86H196V-64H150Z" fill="#547d9e"/><path d="M147 -90H199L196 -84H150Z" fill="#7fa9c9"/><path d="M160 -90V-64M186 -90V-64" stroke-width="2.400"/><path d="M24 -80L15 -54M24 -80L31 -54" fill="none"/><path d="M14 -54H32L30 -36H16Z" fill="#8a5a2b"/><path d="M14.500 -49H31.500" fill="none"/></g>';
    $s .= wagon_wheels($kind) . wagon_man($n($a - 14), '#3f6a8a', '#2b4a62', '#4a3524', '#2f2419');
  } else {
    $a = $end + 30; $b = $a + 152;
    // a chain from the first yoke to the second
    $chain = '<path d="M' . $n($a + 100) . ' -86Q' . $n($a + 150) . ' -70 ' . $n($b + 100) . ' -86" fill="none" stroke="#2f343b" stroke-width="3.200" stroke-dasharray="4 2.400"/>';
    $s .= wagon_pair('ox', $a, ['#b5613a', '#7d4329'], 0, $pole($a + 100, -84) . $chain) . wagon_pair('ox', $b, ['#e6dccb', '#8f5233'], 0, '');
    // a water barrel on the side
    $s .= '<g stroke="' . WAG_INK . '" stroke-width="1.8" stroke-linejoin="round"><path d="M84 -86C80 -76 80 -66 84 -55H105C109 -66 109 -76 105 -86Z" fill="#a8703a"/><path d="M82 -79H107M82 -62H107" stroke="#3b4048" stroke-width="2.800"/><path d="M91 -85V-56M98 -85V-56" stroke="#7d4f22" stroke-width="1"/></g>';
    $s .= wagon_wheels($kind) . wagon_woman($n($b + 178), '#5b7fa6', '#41607f') . wagon_woman($n($b + 216), '#c9694e', '#9a4a34', 1.02);
  }
  $s .= '</g>';
  $sky = ['medieval' => '#c4dfee', 'conestoga' => '#c9dfe6', 'schooner' => '#cfe3f1'][$kind];
  return '<svg xmlns="http://www.w3.org/2000/svg" width="880" height="250" viewBox="0 0 880 250"><defs>' . wagon_sky($sky) . wagon_defs($kind) . wagon_symbol($kind === 'schooner' ? 'ox' : 'horse') . '</defs><g transform="translate(880 0) scale(-1 1)">' . $s . '</g></svg>';
}

// The big one: a carrier's wagon with half of its cover folded back, so that the hoops and the load show. 900 x 470.
function wagon_load() {
  return '<g stroke="' . WAG_INK . '" stroke-width="1.8" stroke-linejoin="round">'
    . '<g transform="translate(24 0)"><path d="M106 -88C101 -102 101 -118 106 -132H130C135 -118 135 -102 130 -88Z" fill="#a8703a"/><path d="M103.200 -122H132.800M102.300 -98H133.700" stroke="#3b4048" stroke-width="3.400"/><ellipse cx="118" cy="-132" rx="12" ry="3.400" fill="#c4915a"/><path d="M112 -129V-90M118 -128.500V-90M124 -129V-90" stroke="#7d4f22" stroke-width="1"/></g>'
    . '<g transform="translate(6 0)"><path d="M172 -88V-108C172 -118 206 -118 206 -108V-88Z" fill="#8f4a2c"/><path d="M172 -105H206M180 -114V-88M198 -114V-88" fill="none" stroke="#e2b463" stroke-width="2.200"/><rect x="185.500" y="-107" width="7" height="8" rx="1" fill="#e2b463" stroke-width="1"/></g>'
    . '<g transform="translate(17 0)"><path d="M137 -86C130 -96 134 -110 144 -112L141 -119C146 -116 152 -116 157 -119L154 -112C166 -110 170 -96 163 -86Z" fill="#e6d9bb"/><path d="M144 -112H154" stroke-width="3"/><path d="M143 -104C141 -99 141 -94 143 -89M157 -104C159 -99 158 -94 157 -90" fill="none" stroke="#a8946a" stroke-width="1.4"/></g></g>';
}
// Its parts: name, what it does, where the number stands, what it points at.
const WAG_PARTS = [
  ['Cover', 'Thick cloth against rain and dust.', [738, 172]],
  ['Hoops', 'or bows. Bent wood under the cloth.', [478, 78], [440, 124], 'many' => true],
  ['Box', 'or bed. Strong boards around the load.', [612, 273]],
  ['Hub', 'The middle. It turns on the axle.', [866, 330], [760, 351]],
  ['Spokes', 'Rods from the hub to the rim.', [614, 378], [542, 366], 'many' => true],
  ['Tire', 'Iron, nailed around the wheel.', [676, 430], [706, 399]],
  ['Pole', 'or tongue. It joins wagon and horses.', [372, 398], [372, 348]],
  ['Horse collar', 'A padded ring to pull with.', [56, 344], [132, 296]],
];
function wagon_open() {
  global $wagonN;
  $n = $wagonN;
  $W = WAGONS['medieval'];
  $fx = $W['front'][0] * WAG; $fy = -$W['front'][1] * WAG; $a = 266;
  $s = '<path d="M-300 -300H1200V471H-300Z" fill="url(#wg-sky)"/><g fill="#fff" opacity=".85"><path d="M600 64C600 48 624 44 632 56C642 40 672 44 672 62C686 62 686 80 672 80H602C587 80 587 65 600 64Z"/><path d="M96 48C97 37 112 34 117 42C124 31 144 35 144 47C154 48 154 60 145 60H97C87 60 86 49 96 48Z"/></g>'
    . '<path d="M-300 344H0C120 292 260 312 400 326C560 280 720 296 900 332H1200V430H-300Z" fill="#a9c391"/><path d="M-300 378H0C160 350 320 368 460 372C620 350 760 362 900 368H1200V430H-300Z" fill="#8fb077"/>'
    . wagon_tree(34, 372, 1.15) . wagon_tree(560, 366, .7) . wagon_tree(604, 372, .95)
    . '<path d="M-300 400H0C240 394 640 396 900 400H1200V900H-300Z" fill="#c9ad7c"/><path d="M-300 400H0C240 394 640 396 900 400H1200" fill="none" stroke="#8d6b40" stroke-width="2"/><path d="M40 446h56M250 456h80M470 444h48M660 456h84M800 442h52M120 500h70M420 512h90M700 498h64M250 560h80M590 566h70" stroke="#a98f5c" stroke-width="2.600" stroke-linecap="round" opacity=".8"/><ellipse cx="300" cy="418" rx="232" ry="13" fill="#7d6236" opacity=".4"/><ellipse cx="712" cy="418" rx="110" ry="9" fill="#7d6236" opacity=".35"/>'
    . '<g transform="translate(72 416) scale(1.9)">' . wagon_draw('medieval', 3, wagon_load())
    . wagon_pair('horse', $a, ['#a66539', '#d9d2c4'], $a - $fx - 26, wagon_wood('M' . $n($fx + 12) . ' ' . $n($fy - 5) . 'L' . $n($a + 96) . ' -44', 4.4, '#8a5a2b')) . wagon_wheels('medieval') . '</g>';
  $lines = $nums = '';
  foreach (WAG_PARTS as $i => $p) {
    [$x, $y] = $p[2];
    if (isset($p[3])) $lines .= '<path d="M' . $x . ' ' . $y . 'L' . $p[3][0] . ' ' . $p[3][1] . '"/>';
    if (isset($p[3])) $nums .= '<circle class="pq-dot" cx="' . $p[3][0] . '" cy="' . $p[3][1] . '" r="5.500" fill="#f2b52b" stroke="#4a320b" stroke-width="2"/>';
    $nums .= '<g class="pq-num" data-part="' . $i . '" transform="translate(' . $x . ' ' . $y . ')"><g><circle r="19" fill="#f2b52b" stroke="#4a320b" stroke-width="2.200"/><text y="8" fill="#17202b" font-family="system-ui, sans-serif" font-size="23" font-weight="700" text-anchor="middle">' . ($i + 1) . '</text></g></g>';
  }
  return '<svg viewBox="0 0 900 470" role="group" aria-label="A covered wagon with a pair of horses. Its cover is folded back, so its hoops and its load can be seen."><defs>' . wagon_sky('#bcdcee') . wagon_defs('medieval') . wagon_symbol('horse') . '</defs><g transform="translate(900 0) scale(-1 1)">' . $s . '</g><g fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round">' . $lines . '</g><g fill="none" stroke="#4a320b" stroke-width="3" stroke-linecap="round">' . $lines . '</g>' . $nums . '</svg>';
}

// ---------- On the page ----------
foreach (array_keys(WAGONS) as $k) race_write($k, wagon_time($k), 'wagons');
const WAG_TIMES = [
  'medieval' => ['1300s', 'Medieval covered wagon', 'A green covered wagon with nails in its wheels, a pair of horses and a man who leads them, near a castle.',
    ['Pulled by' => 'Horses with padded collars', 'Carried' => 'Goods for the market, sometimes travelers', 'Look for' => 'A round cover, and iron nails in the wheels']],
  'conestoga' => ['1700s and 1800s', 'Conestoga wagon', 'A long blue wagon with red wheels and a high white cover that leans out at both ends. Six horses with bells pull it.',
    ['Pulled by' => 'Four to six horses with bells', 'Carried' => 'Up to 7 tons of goods between farms and cities', 'Look for' => 'A blue box and red wheels, curved like a boat']],
  'schooner' => ['1840s to 1860s', 'Prairie schooner', 'A small straight wagon with a white cover, pulled by four oxen. A mother and her child walk in front, on the prairie.',
    ['Pulled by' => 'Four to six oxen, sometimes mules', 'Carried' => 'A family\'s food and things, up to 1,000 kg', 'Look for' => 'Small and straight, with a white cover like the sail of a ship']],
];
const WAG_FACTS = [
  ['12 pence', 'In 1497 the city of York charged loaded carts with iron on their wheels 12 pence each time. Wheels without nails rolled in free.'],
  ['24 bells', 'A full team of a Conestoga wagon wore this many. The driver walked beside the team or rode the last horse on the left.'],
  ['3,200 km', 'The trail to Oregon was about this long. The trip took four to six months. Babies and sick people rode, and everyone else walked.'],
];
function wagon_part() {
  $list = $rows = $facts = '';
  foreach (WAG_PARTS as $p) $list .= '<li data-find="the ' . strtolower($p[0]) . '"' . (isset($p['many']) ? ' data-many' : '') . '><b>' . h($p[0]) . '</b> <span>' . h($p[1]) . '</span></li>';
  foreach (WAG_TIMES as $k => [$when, $name, $alt, $about]) {
    $dl = '';
    foreach ($about as $what => $text) $dl .= '<div><dt>' . h($what) . '</dt><dd>' . h($text) . '</dd></div>';
    $rows .= '<li><img src="' . h("/assets/wagons/$k.svg?v=" . asset_v("/assets/wagons/$k.svg")) . '" width="' . WAG_WIDE . '" height="' . WAG_HIGH . '" alt="' . h($alt) . '" loading="lazy" decoding="async"><div><p class="wg-when">' . h($when) . '</p><h3>' . h($name) . '</h3><dl>' . $dl . '</dl></div></li>';
  }
  foreach (WAG_FACTS as [$big, $line]) $facts .= '<li><b>' . $big . '</b><p>' . h($line) . '</p></li>';
  $svg = wagon_open();
  return <<<HTML
<section class="wrap cr pq" id="parts" data-quiz aria-labelledby="pq-h">
  <div class="cr-top">
    <div class="cr-scene">{$svg}</div>
    <div class="cr-side">
      <h2 id="pq-h">The parts of a covered wagon</h2>
      <div class="pq-bar" hidden><p class="pq-say" role="status">Tap a number, or try the quiz.</p><button type="button" class="btn">Quiz me</button></div>
      <ol class="cr-parts pq-list">{$list}</ol>
    </div>
  </div>
</section>
<section class="wrap wg" id="types" aria-labelledby="wg-h">
  <h2 id="wg-h">Types of covered wagons</h2>
  <p class="wg-note">All three are drawn at the same scale. The size of the medieval wagon is our best guess from old pictures.</p>
  <ol class="wg-rows">{$rows}</ol>
  <ul class="cr-facts">{$facts}</ul>
</section>
HTML;
}
$PLACE_EXTRAS['medieval/covered-wagon'] = ['top' => wagon_part(), 'css' => ['crane'], 'js' => ['parts'],
  'go' => '<a class="btn btn-sm" href="#parts"><span class="b-long">Find the parts</span><span class="b-short">Parts</span></a> '];

<?php
// A treadwheel crane that works: for the crane pages of the Medieval Kingdom and Ancient Rome ($PLACE_EXTRAS, below).
// Walk in the wheel, and the rope lifts one load after the other onto a bell tower or a temple. Browser side:
// public/js/crane.js, public/css/crane.css.
//
// What it counts with: a walker pulls with 50 kg (the usual guess for somebody who works for hours). The wheel multiplies
// that by its own width over the width of the axle (34 cm, as on the crane of 1667 in Harwich), and a block of pulleys by the
// number of its ropes. Two walkers and five pulleys lift 6,000 kg, the number given for the big Roman cranes.
const CRANE_M = 33.5;               // one meter in the picture
const CRANE_AXLE = [578, 312];
const CRANE_FOOT = [500, 396];      // the arm turns here
const CRANE_REACH = [-9, -374];     // the pulley at its top, seen from the foot of an upright arm
const CRANE_START = 432;            // where a load leaves the ground, and how high it stands there
const CRANE_FLOOR = 397;

// A load: its name, its weight in kg, where it goes, the height it stands on, the top of the wall below it, and how far its
// lower edge hangs below the hook.
const CRANES = [
  'medieval' => [
    'title' => 'Build a bell tower with a treadwheel crane',
    'done' => 'The bell tower is finished!',
    'next' => 'Now try the Roman crane: it has pulleys',
    'by' => 'wheel', 'gain' => [9, 12, 15], 'wide' => [3, 4, 5], 'speed' => 14,
    'loads' => [['Stone blocks', 400, 335, 350, 350, 54], ['Window arch', 550, 335, 310, 310, 70], ['Stone blocks', 700, 335, 246, 246, 58],
      ['Bell', 1100, 335, 216, 170, 70], ['Roof beams', 1400, 335, 160, 160, 50]],
    'heavy' => 'Too heavy! Take a bigger wheel or a second walker.',
    'rest' => 'Let go, and the load stays up. The big wheel rubs too much to run back.',
    'men' => [['#4f7f56', '#2f5136', '#f3ead6'], ['#b4553a', '#77301f', '#8a5a2b']],
  ],
  'roman' => [
    'title' => 'Build a temple with a Roman crane',
    'done' => 'The temple front is finished!',
    'next' => 'Now try the medieval crane: you pick the wheel',
    'by' => 'pulleys', 'gain' => [1, 3, 5], 'wide' => [4], 'speed' => 34,
    'loads' => [['Column base', 500, 352, 384, 384, 40], ['Column drum', 2700, 352, 368, 368, 86], ['Column drum', 1600, 352, 296, 296, 78],
      ['Capital', 1000, 352, 232, 232, 46], ['Stone beam', 5500, 307, 204, 204, 60]],
    'heavy' => 'Too heavy! Use more pulleys or a second walker.',
    'rest' => 'The load hangs still. Walk on to lift it higher.',
    'men' => [['#f1e4c4', '#a98f5e', ''], ['#c98a4b', '#7f4f22', '']],
  ],
];

$craneN = fn($x) => rtrim(rtrim(number_format($x, 1, '.', ''), '0'), '.');
// The arm leans so far that a rope hangs down from it at this place: degrees, and the top of the pulley.
function crane_lean($x) {
  [$fx, $fy] = CRANE_FOOT; [$rx, $ry] = CRANE_REACH;
  $a = asin(($x + 9 - $fx) / hypot($rx, $ry)) - atan2($rx, -$ry);
  return [rad2deg($a), $fx + $rx * cos($a) - $ry * sin($a), $fy + $rx * sin($a) + $ry * cos($a)];
}

// ---------- Stone ----------
// Rows of cut stones, a little different every time. A gap (from, to) leaves room for a door or a window.
function crane_stones($x, $y, $w, $h, $rows, $seed, $gap = null, $tones = ['#d3c6a9', '#c7b997', '#dccfb4', '#bfb08d']) {
  global $craneN;
  $s = '';
  $r = $seed * 7919 + 13;
  $next = function ($a, $b) use (&$r) { $r = ($r * 1103515245 + 12345) % 2147483648; return $a + intdiv($r, 65536) % ($b - $a + 1); };
  $rh = $h / $rows;
  for ($k = 0; $k < $rows; $k++) {
    $row = '';
    $parts = $gap ? [[$x, $gap[0]], [$gap[1], $x + $w]] : [[$x, $x + $w]];
    foreach ($parts as [$from, $to]) {
      $at = $from;
      while ($at < $to - .5) {
        $len = $next(19, 33);
        if ($at === $from && $k % 2) $len = $next(11, 17);
        if ($to - $at - $len < 12) $len = $to - $at;
        $row .= '<path d="M' . $craneN($at) . ' ' . $craneN($y + $h - ($k + 1) * $rh) . 'h' . $craneN($len) . 'v' . $craneN($rh) . 'h-' . $craneN($len) . 'z" fill="' . $tones[$next(0, count($tones) - 1)] . '"/>';
        $at += $len;
      }
    }
    $s .= '<g style="--i:' . $k . '">' . $row . '</g>';
  }
  return $s;
}

// ---------- What is built, layer by layer (0 is there from the start) ----------
function crane_tower() {
  $edge = '<g stroke="#6f6349" stroke-width="1.4" stroke-linejoin="round">';
  $layers = [];
  $layers[0] = $edge . crane_stones(268, 350, 134, 60, 3, 3, [316, 354]) . '</g>'
    . '<path d="M316 410V374C316 362 324 352 335 348C346 352 354 362 354 374V410Z" fill="#7a4b22" stroke="#4a2c14" stroke-width="2.4"/><path d="M325.500 357V410M335 349V410M344.500 357V410" stroke="#4a2c14" stroke-width="1.3" opacity=".6"/><path d="M317 384H353M317 398H353" stroke="#3b3a3a" stroke-width="2.6"/>'
    . '<path d="M310 410V374C310 358 321 346 335 341C349 346 360 358 360 374V410" fill="none" stroke="#e8dec6" stroke-width="6"/><path d="M307 410V374C307 356 319 342 335 337.500C351 342 363 356 363 374V410M313.500 410V374C313.500 360 323 349.500 335 345C347 349.500 356.500 360 356.500 374V410" fill="none" stroke="#6f6349" stroke-width="1.2"/>';
  $layers[1] = $edge . crane_stones(268, 310, 134, 40, 2, 11) . '</g>';
  $layers[2] = $edge . crane_stones(268, 246, 134, 64, 3, 5, [318, 352]) . '</g>'
    . '<g style="--i:3"><path d="M318 310V276C318 264 326 254 335 249C344 254 352 264 352 276V310Z" fill="#33445f" stroke="#6f6349" stroke-width="1.4"/><path d="M335 252V310M320 281H350M320 296H350" stroke="#e8dec6" stroke-width="2.6" fill="none"/><path d="M318 310V276C318 264 326 254 335 249C344 254 352 264 352 276V310" fill="none" stroke="#e8dec6" stroke-width="5"/><path d="M315.300 310V276C315.300 262 324 251 335 246.200C346 251 354.700 262 354.700 276V310" fill="none" stroke="#6f6349" stroke-width="1.2"/></g>';
  $layers[3] = $edge . '<path style="--i:0" d="M262 238H408V246H262Z" fill="#e8dec6"/>' . crane_stones(268, 170, 28, 68, 4, 7) . crane_stones(374, 170, 28, 68, 4, 9) . '</g>';
  $layers[4] = crane_bell(335, 146);
  $layers[5] = '<g stroke="#4a2c14" stroke-width="1.8" stroke-linejoin="round"><path style="--i:0" d="M256 170L262 160H408L414 170Z" fill="#a8703a"/><g style="--i:1"><path d="M262 160L335 72L408 160Z" fill="#b4553a"/><path d="M335 72L408 160H352Z" fill="#8f3d27"/><path d="M276.500 142.500H393.500M291 125H379M305.500 107.500H364.500M320 90H350" stroke-width="1.2" opacity=".6"/></g>'
    . '<path style="--i:2" d="M335 72V46M325.500 55H344.500" stroke="#3a2413" stroke-width="6.400" stroke-linecap="round"/><path style="--i:2" d="M335 72V46M325.500 55H344.500" stroke="#f0b13c" stroke-width="3.400" stroke-linecap="round"/></g>';
  return $layers;
}
// The bell on its beam, hung from a hook at x, y.
function crane_bell($x, $y) {
  return '<g transform="translate(' . $x . ' ' . $y . ')"><path d="M-50 14H50V24H-50Z" fill="#a8703a" stroke="#4a2c14" stroke-width="1.8"/><g class="cr-bell"><path d="M-7 24V30H7V24" fill="none" stroke="#4a3a12" stroke-width="3"/><path d="M0 28C-14 28 -15 42 -16 52C-17 58 -21 60 -23 65H23C21 60 17 58 16 52C15 42 14 28 0 28Z" fill="#d99a2b" stroke="#6b4a10" stroke-width="2" stroke-linejoin="round"/><path d="M-9 34C-11 42 -11 50 -13 58" fill="none" stroke="#f6d27a" stroke-width="3" stroke-linecap="round"/><path d="M-19 58H19" stroke="#6b4a10" stroke-width="1.4"/><circle cy="67" r="4.200" fill="#6b4a10"/></g></g>';
}
const CRANE_MARBLE = ['#f3eddd', '#c9bea4', '#8f8469'];   // light, shade, lines
function crane_shaft($x, $top, $h, $w) {
  [$a, $b, $c] = CRANE_MARBLE;
  $s = '<path d="M' . ($x - $w / 2) . ' ' . $top . 'h' . $w . 'v' . $h . 'h-' . $w . 'z" fill="' . $a . '" stroke="' . $c . '" stroke-width="1.8" stroke-linejoin="round"/><path d="M' . ($x + $w * .2) . ' ' . ($top + 1) . 'h' . ($w * .3 - 1) . 'v' . ($h - 2) . 'h-' . ($w * .3 - 1) . 'z" fill="' . $b . '" opacity=".6"/><path d="';
  foreach ([-.3, -.1, .1, .3] as $f) $s .= 'M' . ($x + $w * $f) . ' ' . ($top + 3) . 'v' . ($h - 6);
  return $s . '" stroke="' . $c . '" stroke-width="1.3" opacity=".7"/>';
}
function crane_base($x, $top) {
  [$a, , $c] = CRANE_MARBLE;
  return '<g fill="' . $a . '" stroke="' . $c . '" stroke-width="1.8" stroke-linejoin="round"><path d="M' . ($x - 28) . ' ' . ($top + 8) . 'h56v8h-56z"/><rect x="' . ($x - 25) . '" y="' . $top . '" width="50" height="8" rx="4"/></g>';
}
function crane_capital($x, $top) {
  [$a, $b, $c] = CRANE_MARBLE;
  return '<g transform="translate(' . $x . ' ' . $top . ')" fill="' . $a . '" stroke="' . $c . '" stroke-width="1.8" stroke-linejoin="round"><path d="M-19 28C-20 18 -25 13 -29 7H29C25 13 20 18 19 28Z"/><path d="M-12 28C-14 19 -10 14 -5 13C-3 18 -4 24 -5 28M12 28C14 19 10 14 5 13C3 18 4 24 5 28M-5 28C-5 19 -2 14 0 11C2 14 5 19 5 28" fill="' . $b . '" stroke-width="1.3"/><path d="M-31 0H31V7H-31Z"/></g>';
}
function crane_temple() {
  [$a, $b, $c] = CRANE_MARBLE;
  $line = 'stroke="' . $c . '" stroke-width="1.8" stroke-linejoin="round"';
  $layers = [];
  $layers[0] = '<g ' . $line . ' fill="' . $a . '"><path d="M218 397H396V410H218Z"/><path d="M226 384H388V397H226Z"/></g><path d="M219 408H395M227 395H387" stroke="' . $b . '" stroke-width="3"/>'
    . crane_shaft(262, 296, 72, 42) . crane_shaft(262, 232, 64, 40) . crane_base(262, 368) . crane_capital(262, 204);
  $layers[1] = crane_base(352, 368);
  $layers[2] = crane_shaft(352, 296, 72, 42);
  $layers[3] = crane_shaft(352, 232, 64, 40);
  $layers[4] = crane_capital(352, 204);
  $layers[5] = '<g ' . $line . '><path style="--i:0" d="M222 172H392V204H222Z" fill="' . $a . '"/><path style="--i:0" d="M223 183H391M223 194H391" stroke-width="1.2" opacity=".7"/>'
    . '<g style="--i:1"><path d="M212 172L307 118L402 172Z" fill="' . $a . '"/><path d="M236 166L307 126L378 166Z" fill="' . $b . '" stroke-width="1.3"/><path d="M206 172L307 114.500L408 172L404 164L307 108L210 164Z" fill="#c8593a" stroke="#7d2f1c"/></g><g style="--i:2" fill="#f0b13c" stroke="#6b4a10" stroke-width="1.5"><circle cx="307" cy="149" r="9.500"/><path d="M307 143.500V154.500M301.500 149H312.500" stroke-width="1.6"/></g></g>';
  return $layers;
}

// ---------- The loads, hung from the hook at 0, 0 ----------
function crane_loads($w) {
  global $craneN;
  $sling = fn($half, $down) => '<path d="M0 0L-' . $half . ' ' . $down . 'M0 0L' . $half . ' ' . $down . '" fill="none" stroke="#5f4522" stroke-width="3.400"/><path d="M0 0L-' . $half . ' ' . $down . 'M0 0L' . $half . ' ' . $down . '" fill="none" stroke="#d8bb84" stroke-width="1.6"/>';
  $band = fn($x, $y, $h) => '<path d="M' . $x . ' ' . $y . 'v' . $h . '" stroke="#5f4522" stroke-width="4"/><path d="M' . $x . ' ' . $y . 'v' . $h . '" stroke="#d8bb84" stroke-width="2"/>';
  $edge = '<g stroke="#6f6349" stroke-width="1.6" stroke-linejoin="round">';
  if ($w === 'medieval') return [
    $sling(20, 20) . $edge . '<path d="M-33 20H1V54H-33Z" fill="#d3c6a9"/><path d="M1 20H33V54H1Z" fill="#c7b997"/></g>' . $band(-20, 20, 34) . $band(20, 20, 34),
    $sling(17, 22) . $edge . '<path d="M-29 70V44C-29 32 -16 22 0 16C16 22 29 32 29 44V70H15V48C15 40 8 33 0 29C-8 33 -15 40 -15 48V70Z" fill="#e8dec6"/><path d="M-29 50H-15M-22 33L-11 40M29 50H15M22 33L11 40M0 16V29" stroke-width="1.2"/></g>',
    $sling(22, 20) . $edge . '<path d="M-34 39H-10V58H-34Z" fill="#c7b997"/><path d="M-10 39H14V58H-10Z" fill="#dccfb4"/><path d="M14 39H34V58H14Z" fill="#d3c6a9"/><path d="M-34 20H0V39H-34Z" fill="#dccfb4"/><path d="M0 20H34V39H0Z" fill="#bfb08d"/></g>' . $band(-22, 20, 38) . $band(22, 20, 38),
    $sling(30, 14) . crane_bell(0, 0),
    $sling(26, 24) . '<g stroke="#4a2c14" stroke-width="1.6" stroke-linejoin="round"><path d="M-50 24H46V32.500H-50Z" fill="#c4874a"/><path d="M-46 32.500H52V41H-46Z" fill="#a8703a"/><path d="M-52 41H48V50H-52Z" fill="#bb7d42"/><path d="M-42 28H20M-30 37H40M-40 45.500H10" stroke-width="1" opacity=".5"/></g>' . $band(-26, 24, 26) . $band(26, 24, 26),
  ];
  $iron = '<path d="M-6 13V7L0 1L6 7V13" fill="none" stroke="#2b2f36" stroke-width="3" stroke-linejoin="round"/>';
  [$a, $b, $c] = CRANE_MARBLE;
  return [
    $sling(20, 24) . crane_base(0, 24) . $band(-20, 24, 16) . $band(20, 24, 16),
    $iron . crane_shaft(0, 14, 72, 42),
    $iron . crane_shaft(0, 14, 64, 40),
    $sling(24, 18) . crane_capital(0, 18),
    $sling(46, 28) . '<path d="M-85 28H85V60H-85Z" fill="' . $a . '" stroke="' . $c . '" stroke-width="1.8" stroke-linejoin="round"/><path d="M-84 39H84M-84 50H84" stroke="' . $c . '" stroke-width="1.2" opacity=".7"/>' . $band(-46, 28, 32) . $band(46, 28, 32),
  ];
}

// ---------- The crane ----------
// A wheel seen from the side, around 0, 0: the rim with its boards, eight spokes and the hub.
function crane_wheel($meters) {
  global $craneN;
  $R = $meters * CRANE_M / 2;
  $r = $R - 5;
  $round = 2 * M_PI * $r;
  $board = $round / round($round / 12);
  $spokes = '';
  for ($k = 0; $k < 4; $k++) $spokes .= 'M' . $craneN($r * cos($k * M_PI / 4)) . ' ' . $craneN($r * sin($k * M_PI / 4)) . 'L' . $craneN(-$r * cos($k * M_PI / 4)) . ' ' . $craneN(-$r * sin($k * M_PI / 4));
  $ring = fn($c, $sw, $more = '') => '<circle r="' . $craneN($r) . '" fill="none" stroke="' . $c . '" stroke-width="' . $sw . '"' . $more . '/>';
  return '<path d="' . $spokes . '" stroke="#3a2413" stroke-width="6.600"/><path d="' . $spokes . '" stroke="#a8703a" stroke-width="3.800"/>'
    . $ring('#3a2413', 12.4) . $ring('#c4874a', 8.6) . $ring('#7d4f22', 8.6, ' stroke-dasharray="1.5 ' . round($board - 1.5, 3) . '"')
    . '<circle r="11" fill="#8a5a2b" stroke="#3a2413" stroke-width="2"/>';
}
// Somebody who walks to the left; the feet stand at 0, 0. The browser moves the legs (crane.js).
function crane_walker($tunic, $dark, $cap) {
  $leg = fn($cls, $color, $d) => '<path class="' . $cls . '" d="' . $d . '" fill="none" stroke="#2a1a10" stroke-width="7" stroke-linejoin="round" stroke-linecap="round"/><path class="' . $cls . '" d="' . $d . '" fill="none" stroke="' . $color . '" stroke-width="4.600" stroke-linejoin="round" stroke-linecap="round"/>';
  $arm = fn($d, $color) => '<path d="' . $d . '" fill="none" stroke="#2a1a10" stroke-width="6.600" stroke-linecap="round" stroke-linejoin="round"/><path d="' . $d . '" fill="none" stroke="' . $color . '" stroke-width="4.200" stroke-linecap="round" stroke-linejoin="round"/>';
  $skin = '#e3ad80';
  return $arm('M2 -41L9 -34L6 -27', $dark)
    . $leg('cr-far', $cap ? '#6b4a2c' : '#c08a5e', 'M0 -24L4 -12L8 -2L4 -1') . $leg('cr-near', $cap ? '#8f6640' : $skin, 'M0 -24L-6 -13L-8 -1L-12 -1')
    . '<path d="M-5.500 -45C-8.500 -38 -8 -28 -9 -18C-3 -16 3 -16 8 -18C7.500 -28 7 -39 3.500 -45Z" fill="' . $tunic . '" stroke="#2a1a10" stroke-width="1.6" stroke-linejoin="round"/><path d="M-8.200 -27.500H7.400" stroke="' . $dark . '" stroke-width="2.400"/>'
    . $arm('M-1 -41L-7 -35L-14 -37', $tunic) . '<circle cx="-14.500" cy="-37.200" r="2.700" fill="' . $skin . '" stroke="#2a1a10" stroke-width="1"/>'
    . '<path d="M-8.500 -52L-11 -49.500L-8.500 -48.500" fill="' . $skin . '" stroke="#2a1a10" stroke-width="1.3" stroke-linejoin="round"/><circle cx="-2.500" cy="-51" r="6.600" fill="' . $skin . '" stroke="#2a1a10" stroke-width="1.5"/><circle cx="-6" cy="-52" r="1" fill="#2a1a10"/>'
    . ($cap ? '<path d="M-9 -53.500C-9 -60 3 -62 5 -52C5.500 -48 3 -45.500 1 -45.500C1.500 -50 -2 -54 -9 -53.500Z" fill="' . $cap . '" stroke="#2a1a10" stroke-width="1.4" stroke-linejoin="round"/>' : '<path d="M-8.500 -54C-8 -60 3 -60.500 4.300 -52C4.700 -49 3.500 -47 2 -46.500C2 -50 0 -53.500 -8.500 -54Z" fill="#3b2415" stroke="#2a1a10" stroke-width="1.2" stroke-linejoin="round"/>');
}

// The whole picture. $built: how many layers stand, $load: which load hangs in the air, and how high its lower edge is.
function crane_svg($w, $built, $load, $y) {
  global $craneN;
  $C = CRANES[$w];
  $n = $craneN;
  [$ax, $ay] = CRANE_AXLE; [$fx, $fy] = CRANE_FOOT;
  [$lean, $tx, $ty] = crane_lean(CRANE_START);
  $medieval = $w === 'medieval';
  // Behind everything: sky, hills, trees or cypresses, the ground.
  $s = '<defs><linearGradient id="cr-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . ($medieval ? '#bcdcee' : '#b7dcf0') . '"/><stop offset="1" stop-color="#f6efdc"/></linearGradient></defs><path d="M0 0H900V470H0Z" fill="url(#cr-sky)"/>'
    . '<g fill="#fff" opacity=".8"><path d="M118 84C118 70 138 66 144 76C152 62 178 66 178 82C190 82 192 98 180 98H120C106 98 106 84 118 84Z"/><path d="M640 62C641 51 656 48 661 56C668 45 688 49 688 61C698 62 698 74 689 74H641C631 74 630 63 640 62Z"/></g>';
  if ($medieval) {
    $s .= '<path d="M0 352C90 300 170 322 250 340C360 300 470 326 560 344C660 300 780 306 900 338V420H0Z" fill="#a9c391"/><path d="M0 384C120 350 230 372 330 378C480 352 640 372 900 366V430H0Z" fill="#8fb077"/>';
    foreach ([[34, 372, 1.1], [92, 380, .8], [166, 376, 1], [224, 384, .7], [716, 378, .85], [782, 372, 1.15], [858, 378, .9]] as [$x, $yy, $k])
      $s .= '<g transform="translate(' . $x . ' ' . $yy . ') scale(' . $k . ')"><path d="M-3 0V-22H3V0" fill="#7a5230"/><path d="M0 -76C-20 -76 -27 -58 -22 -48C-34 -40 -26 -18 -10 -20C-4 -14 6 -14 11 -20C27 -18 33 -38 22 -48C27 -60 18 -76 0 -76Z" fill="#6f9a5b" stroke="#3f6136" stroke-width="2"/></g>';
  } else {
    $s .= '<path d="M0 346C110 316 190 330 280 342C400 312 520 330 620 338C720 312 820 318 900 334V420H0Z" fill="#cfcf9f"/><path d="M0 382C140 356 260 374 370 376C500 356 660 374 900 368V430H0Z" fill="#b7bf83"/>';
    foreach ([[40, 380, 1.1], [74, 384, .85], [150, 382, 1], [186, 386, .8], [718, 382, .9], [752, 378, 1.15], [826, 384, .95], [866, 380, 1.1]] as [$x, $yy, $k])
      $s .= '<g transform="translate(' . $x . ' ' . $yy . ') scale(' . $k . ')"><path d="M-2.500 0V-12H2.500V0" fill="#7a5230"/><path d="M0 -96C-11 -70 -12 -30 -8 -12C-4 -6 4 -6 8 -12C12 -30 11 -70 0 -96Z" fill="#5f8350" stroke="#38522f" stroke-width="2"/></g>';
  }
  $s .= '<path d="M0 408C200 402 600 404 900 408V470H0Z" fill="' . ($medieval ? '#cdb586' : '#e0c690') . '"/><path d="M0 408C200 402 600 404 900 408" fill="none" stroke="#8d6b40" stroke-width="2"/>'
    . '<g fill="none" stroke="#a98f5c" stroke-width="2" stroke-linecap="round" opacity=".7"><path d="M60 432h26M150 448h40M262 440h22M410 446h34M560 436h20M640 452h44M742 434h30M820 450h26"/></g>';
  // Cut stones that wait on both sides.
  $s .= $medieval ? '<g stroke="#6f6349" stroke-width="1.5" stroke-linejoin="round"><path d="M130 396h34v22h-34z" fill="#d3c6a9"/><path d="M164 398h30v20h-30z" fill="#bfb08d"/><path d="M146 376h32v21h-32z" fill="#dccfb4"/><path d="M720 398h32v21h-32z" fill="#c7b997"/><path d="M752 400h28v19h-28z" fill="#dccfb4"/></g>'
    : '<g transform="translate(150 424) rotate(-90)">' . crane_shaft(0, -36, 72, 34) . '</g>' . '<g stroke="' . CRANE_MARBLE[2] . '" stroke-width="1.6" stroke-linejoin="round"><path d="M724 396h44v24h-44z" fill="' . CRANE_MARBLE[0] . '"/><path d="M768 402h30v18h-30z" fill="' . CRANE_MARBLE[1] . '"/></g>';

  // What is being built.
  $s .= '<g class="cr-built">';
  foreach ($medieval ? crane_tower() : crane_temple() as $i => $layer) $s .= '<g class="cr-layer' . ($i <= $built ? ' on' : '') . '"' . ($i ? ' data-layer="' . $i . '"' : '') . '>' . $layer . '</g>';
  $s .= '</g>';

  // The numbers of the parts, for the list below the picture.
  $num = fn($i, $x, $yy) => '<g class="cr-num"><circle cx="' . $n($x) . '" cy="' . $n($yy) . '" r="12" fill="#f2b52b" stroke="#6b4a10" stroke-width="1.6"/><text x="' . $n($x) . '" y="' . $n($yy + 5.4) . '" fill="#17202b" font-family="system-ui, sans-serif" font-size="15" font-weight="700" text-anchor="middle">' . $i . '</text></g>';
  // The crane, back to front: the rope that holds it, the frame, the wheel with its walkers, the arm, the ropes, the load.
  $rope = fn($cls, $d) => '<path class="' . $cls . '" d="' . $d . '" fill="none" stroke="#5f4522" stroke-width="3.600" stroke-linejoin="round"/><path class="' . $cls . ' cr-twist" d="' . $d . '" fill="none" stroke="#e0c48d" stroke-width="1.800" stroke-dasharray="4 3" stroke-linejoin="round"/>';
  $timber = fn($d, $wide, $color = '#a8703a') => '<path d="' . $d . '" stroke="#3a2413" stroke-width="' . ($wide + 3.6) . '" stroke-linejoin="round" fill="none"/><path d="' . $d . '" stroke="' . $color . '" stroke-width="' . $wide . '" stroke-linejoin="round" fill="none"/>';
  $s .= $rope('cr-stay', 'M' . $n($tx) . ' ' . $n($ty) . 'L700 402') . '<path d="M700 412V396" stroke="#3a2413" stroke-width="8" stroke-linecap="round"/><path d="M700 411V397" stroke="#a8703a" stroke-width="4.500" stroke-linecap="round"/>'
    . $timber("M$ax $ay" . 'L518 398M' . "$ax $ay" . 'L638 398M536 372H620', 10, '#8a5a2b')
    . '<path d="M472 394H684V407H472Z" fill="#b57a3c" stroke="#3a2413" stroke-width="2" stroke-linejoin="round"/><path d="M480 400.500H676" stroke="#7d4f22" stroke-width="1.4" opacity=".7"/>';
  foreach ($C['wide'] as $i => $m) $s .= '<g transform="translate(' . "$ax $ay" . ')" class="cr-wheel" data-wheel="' . $i . '" data-r="' . $n($m * CRANE_M / 2) . '"' . ($i ? ' style="display:none"' : '') . '><circle r="' . $n($m * CRANE_M / 2 - 5) . '" fill="#fff6e2" opacity=".45"/><g class="cr-turn">' . crane_wheel($m) . '</g>' . $num(1, ($m * CRANE_M / 2 - 5) * .72, ($m * CRANE_M / 2 - 5) * -.72) . '</g>';
  $R = $C['wide'][0] * CRANE_M / 2 - 10;
  foreach ($C['men'] as $i => [$tunic, $dark, $cap]) {
    $a = deg2rad($i ? -6 : 18);
    $s .= '<g class="cr-man" data-man="' . $i . '" transform="translate(' . $n($ax - $R * sin($a)) . ' ' . $n($ay + $R * cos($a)) . ')"' . ($i ? ' style="display:none"' : '') . '>' . crane_walker($tunic, $dark, $cap) . '</g>';
  }
  $s .= '<circle cx="' . $ax . '" cy="' . $ay . '" r="6.500" fill="#d8bb84" stroke="#3a2413" stroke-width="2"/><path d="M' . ($ax - 4) . ' ' . ($ay - 3) . 'h8M' . ($ax - 5) . ' ' . $ay . 'h10M' . ($ax - 4) . ' ' . ($ay + 3) . 'h8" stroke="#8a6a3a" stroke-width="1.2"/>';
  $arm = '<g class="cr-arm" transform="translate(' . "$fx $fy" . ') rotate(' . $n($lean) . ')">';
  if (!$medieval) $arm .= '<path d="M10 0L-3 -382H4L25 0Z" fill="#8a5a2b" stroke="#3a2413" stroke-width="2" stroke-linejoin="round"/>';
  $arm .= '<path d="M-9 0L-5.500 -384H5.500L9 0Z" fill="#b57a3c" stroke="#3a2413" stroke-width="2.200" stroke-linejoin="round"/><path d="M-2 -14L-1 -366M3.500 -30L2.500 -340" stroke="#7d4f22" stroke-width="1.2" opacity=".6"/><g fill="#3b4048" stroke="#1f2329" stroke-width="1">';
  foreach ([[-60, 9.6], [-170, 8.8], [-280, 7.8], [-352, 7.4]] as [$yy, $half]) $arm .= '<path d="M-' . $half . ' ' . $yy . 'h' . 2 * $half . 'v7h-' . 2 * $half . 'z"/>';
  $s .= $arm . '</g><circle cx="' . CRANE_REACH[0] . '" cy="' . CRANE_REACH[1] . '" r="9.500" fill="#c4874a" stroke="#3a2413" stroke-width="2.200"/><circle cx="' . CRANE_REACH[0] . '" cy="' . CRANE_REACH[1] . '" r="2.800" fill="#3b4048"/></g>'
    . '<circle cx="' . $fx . '" cy="' . $fy . '" r="5" fill="#3b4048" stroke="#1f2329" stroke-width="1.5"/>';
  // The sledge the loads come on.
  $s .= '<path d="M392 397H472V403H392Z" fill="#a8703a" stroke="#3a2413" stroke-width="1.8" stroke-linejoin="round"/><path d="M398 403V410M466 403V410M388 411H476" stroke="#3a2413" stroke-width="3.400" stroke-linecap="round"/>';
  $hook = $y - $C['loads'][$load][5];
  $hx = $tx - 9;
  $s .= $rope('cr-hoist', 'M' . ($ax - 6) . ' ' . $ay . 'L' . $n($tx + 7) . ' ' . $n($ty - 6) . 'A9.500 9.500 0 0 0 ' . $n($hx) . ' ' . $n($ty) . 'V' . $n($hook)) . $rope('cr-more', 'M0 0');
  if (!$medieval) $s .= '<g class="cr-head" style="display:none"><rect x="-12" y="-9" width="24" height="26" rx="5" fill="#a8703a" stroke="#3a2413" stroke-width="2"/><circle cy="4" r="7.500" fill="#d8a565" stroke="#3a2413" stroke-width="1.6"/><circle cy="4" r="2" fill="#3a2413"/></g>';
  $s .= '<g class="cr-hang" transform="translate(' . $n($hx) . ' ' . $n($hook) . ')">';
  if (!$medieval) $s .= '<g class="cr-block" style="display:none"><rect x="-11" y="-30" width="22" height="24" rx="5" fill="#a8703a" stroke="#3a2413" stroke-width="2"/><circle cy="-18" r="6.500" fill="#d8a565" stroke="#3a2413" stroke-width="1.6"/><circle cy="-18" r="1.8" fill="#3a2413"/></g>';
  $s .= '<path d="M0 -8V-2M-4 -1C-4 4 4 4 4 -1" fill="none" stroke="#2b2f36" stroke-width="3" stroke-linecap="round"/>';
  foreach (crane_loads($w) as $i => $pic) $s .= '<g class="cr-load" data-load="' . $i . '"' . ($i === $load ? '' : ' style="display:none"') . '>' . $pic . '</g>';
  $s .= '<g class="cr-six" transform="translate(0 ' . ($C['loads'][$load][5] - 13) . ')">' . $num(6, 0, 0) . '</g></g>';
  foreach ([2 => [603, 323], 3 => [516, 172], 4 => [$tx + 18, $ty - 3], 5 => [$fx + ($tx - $fx) * .5, $fy + ($ty - $fy) * .5]] as $i => [$x, $yy]) $s .= $num($i, $x, $yy);
  return '<svg viewBox="0 0 900 470" preserveAspectRatio="xMidYMax slice" role="img" aria-label="' . h($medieval ? 'A treadwheel crane beside a bell tower. A worker walks inside the wheel, and a rope lifts stone blocks.' : 'A Roman treadwheel crane beside a temple. A worker walks inside the wheel, and a rope lifts a piece of a column.') . '">' . $s . '</svg>';
}

// ---------- The part on the page ----------
const CRANE_PARTS = [
  'medieval' => [['Wheel', 'People walk inside and turn it.'], ['Axle', 'Turns with the wheel and winds up the rope.'], ['Rope', 'Runs from the axle over the top to the load.'],
    ['Pulley', 'A small wheel. It leads the rope down to the load.'], ['Arm', 'Holds the load out over the wall. Also called a jib.'], ['Load', 'Stone, timber or a bell, tied into a sling.']],
  'roman' => [['Wheel', 'People walk inside and turn it.'], ['Axle', 'Turns with the wheel and winds up the rope.'], ['Rope', 'Runs from the axle over the top to the load.'],
    ['Pulleys', 'They share the weight: 5 ropes, 5 times the pull.'], ['Arm', 'Two strong beams. Ropes keep them from falling.'], ['Load', 'A stone, held by ropes or by an iron hook in its top.']],
];
const CRANE_FACTS = [
  'medieval' => [['× 12', 'A wheel 4 meters wide on a thin axle makes your pull count 12 times. The price: 12 meters of walking for each meter up.'],
    ['No brakes', 'Few medieval cranes had any. The heavy wheel rubbed so hard that it did not run away.'],
    ['Still there', 'Canterbury Cathedral in England finished its tower in 1498. The wheel is still up there, and builders used it until the 1970s.']],
  'roman' => [['6,000 kg', 'Two people in a wheel, with pulleys, could lift the weight of a big elephant. Four people at a winch lifted half as much.'],
    ['2,000 years ago', 'The Roman builder Vitruvius wrote: put in a bigger drum, and men can walk inside it. The work goes faster.'],
    ['Cut in stone', 'A tomb near Rome shows a crane like this one, with its workers inside the wheel.']],
];
function crane_part($w) {
  $C = CRANES[$w];
  $loads = array_map(fn($l) => [$l[0], $l[1], $l[2], $l[3], $l[4], $l[5]], $C['loads']);
  $data = h(json_encode(['by' => $C['by'], 'gain' => $C['gain'], 'wheel' => 12, 'speed' => $C['speed'], 'loads' => $loads, 'heavy' => $C['heavy'], 'rest' => $C['rest'], 'done' => $C['done'],
    'm' => CRANE_M, 'axle' => CRANE_AXLE, 'foot' => CRANE_FOOT, 'reach' => CRANE_REACH, 'start' => CRANE_START, 'floor' => CRANE_FLOOR], JSON_UNESCAPED_UNICODE));
  $man = '<svg viewBox="-16 -62 30 64" width="20" height="42" aria-hidden="true">%s</svg>';
  $man1 = sprintf($man, crane_walker(...$C['men'][0]));
  $man2 = sprintf($man, crane_walker(...$C['men'][1]));
  $pick = fn($group, $i, $on, $pic, $text, $say) => '<button type="button" class="cr-pick" data-' . $group . '="' . $i . '" aria-pressed="' . ($on ? 'true' : 'false') . '" aria-label="' . h($say) . '"><span>' . $pic . '</span><b>' . $text . '</b></button>';
  $people = $pick('n', 1, true, $man1, '1', '1 walker') . $pick('n', 2, false, $man1 . $man2, '2', '2 walkers');
  $choice = '';
  foreach ($C['gain'] as $i => $g) {
    if ($C['by'] === 'wheel') {
      $m = $C['wide'][$i];
      $r = 9 + $i * 4;
      $pic = '<svg viewBox="-19 -19 38 38" width="42" height="42" aria-hidden="true"><circle r="' . $r . '" fill="#fff6e2" stroke="#3a2413" stroke-width="3.800"/><circle r="' . $r . '" fill="none" stroke="#c4874a" stroke-width="2.200"/><path d="M-' . ($r - 2) . ' 0H' . ($r - 2) . 'M0 -' . ($r - 2) . 'V' . ($r - 2) . '" stroke="#8a5a2b" stroke-width="1.8"/><circle r="2.400" fill="#3a2413"/></svg>';
      $choice .= $pick('k', $i, !$i, $pic, $m . ' m', 'Wheel ' . $m . ' meters wide');
    } else {
      $lines = '';
      foreach ($g === 1 ? [0] : ($g === 3 ? [-5, 0, 5] : [-8, -4, 0, 4, 8]) as $x) $lines .= 'M' . $x . ' -10V12';
      $pic = '<svg viewBox="-19 -19 38 38" width="42" height="42" aria-hidden="true"><path d="' . $lines . '" stroke="#8a6a3a" stroke-width="2"/><rect x="-11" y="-17" width="22" height="11" rx="4" fill="#a8703a" stroke="#3a2413" stroke-width="1.6"/><rect x="-11" y="7" width="22" height="11" rx="4" fill="#a8703a" stroke="#3a2413" stroke-width="1.6"/></svg>';
      $choice .= $pick('k', $i, !$i, $pic, $g, $g === 1 ? '1 pulley' : $g . ' pulleys');
    }
  }
  $choiceName = $C['by'] === 'wheel' ? 'Wheel' : 'Pulleys';
  $parts = $facts = '';
  foreach (CRANE_PARTS[$w] as [$name, $line]) $parts .= '<li><b>' . $name . '</b> ' . h($line) . '</li>';
  foreach (CRANE_FACTS[$w] as [$big, $line]) $facts .= '<li><b>' . $big . '</b><p>' . h($line) . '</p></li>';
  $svg = $w === 'medieval' ? crane_svg($w, 2, 2, 210) : crane_svg($w, 2, 2, 260);   // as it looks without scripts
  $other = $w === 'medieval' ? 'roman' : 'medieval';
  $title = h($C['title']);
  return <<<HTML
<section class="wrap cr" id="lift" data-crane="{$data}" aria-labelledby="cr-h">
  <div class="cr-top">
    <div class="cr-scene">{$svg}<p class="cr-call" aria-hidden="true"></p></div>
    <div class="cr-side">
      <h2 id="cr-h">{$title}</h2>
      <p class="cr-how">A worker walks inside the wheel. The wheel winds up the rope, and the load goes up.</p>
      <div class="cr-play" hidden>
        <div class="cr-bars">
          <p class="cr-bar cr-bar-load"><span data-name></span><i><u></u></i><b></b></p>
          <p class="cr-bar cr-bar-pull"><span>Your pull</span><i><u></u></i><b></b></p>
        </div>
        <div class="cr-picks">
          <div role="group" aria-label="Walkers"><span>Walkers</span><div>{$people}</div></div>
          <div role="group" aria-label="{$choiceName}"><span>{$choiceName}</span><div>{$choice}</div></div>
        </div>
        <div class="cr-go"><button type="button" class="btn btn-big cr-walk">Hold to walk</button><p class="cr-steps"><b>0</b> steps</p></div>
        <p class="cr-say" role="status"></p>
        <p class="cr-next" hidden><a href="/worlds/{$other}/crane/#lift">{$C['next']}</a></p>
      </div>
    </div>
  </div>
  <ol class="cr-parts">{$parts}</ol>
  <ul class="cr-facts">{$facts}</ul>
</section>
HTML;
}
foreach (['medieval', 'roman'] as $w) $PLACE_EXTRAS["$w/crane"] = ['top' => crane_part($w), 'css' => ['crane'], 'js' => ['crane'],
  'go' => '<a class="btn btn-sm" href="#lift"><span class="b-long">Walk the wheel</span><span class="b-short">Try it</span></a> '];

<?php
// Chariot racing: the drawings. A Roman circus seen from above, and a chariot with four horses for each of the four teams.
// The game is /play/chariot-race/ (racepage.php, public/js/race.js, public/css/race.css); the chariot's page shows the same
// circus with numbers on it ($PLACE_EXTRAS, below).
//
// Everything on the ground is drawn once, along the track: x runs from the white line (0) to the far turn ($L), y across it
// (the side the race starts on is positive). race_place() puts it on a wide picture (gates on the left) or a tall one
// (gates at the bottom). Whatever stands up on the wall in the middle is drawn for each picture by itself.
const RACE_BOARDS = [   // width, height, where the white line is, how long the straights are, how deep the seats are
  'wide' => ['w' => 1180, 'h' => 460, 'x' => 262, 'y' => 230, 'L' => 688, 'ring' => 44],
  'tall' => ['w' => 440, 'h' => 700, 'x' => 220, 'y' => 450, 'L' => 230, 'ring' => 34],
];
const RACE_LANES = [52, 88, 124, 160];   // how far each lane runs from the middle line
const RACE_SAND = 186;                   // where the sand ends and the seats begin
const RACE_GATES = -192;                 // the front of the starting gates
const RACE_FINISH = .62;                 // the finish line, as a part of the straight
// Each team: its name, its color, a darker one, and the coat, mane and legs of its horses.
const RACE_TEAMS = [
  'red' => ['Red', '#c8372d', '#8f1f19', '#8a5130', '#2f1c12'],
  'white' => ['White', '#f7f2e6', '#b9ab90', '#c9c2b6', '#6d655b'],
  'blue' => ['Blue', '#2f6fc0', '#1c4680', '#4d3428', '#1d130e'],
  'green' => ['Green', '#35914c', '#1d5f2f', '#b3703a', '#5b3115'],
];

$raceN = fn($x) => rtrim(rtrim(number_format($x, 1, '.', ''), '0'), '.');
function race_place($b) {
  return $b === 'wide' ? 'translate(' . RACE_BOARDS['wide']['x'] . ' ' . RACE_BOARDS['wide']['y'] . ')'
    : 'matrix(0 -1 1 0 ' . RACE_BOARDS['tall']['x'] . ' ' . RACE_BOARDS['tall']['y'] . ')';
}

// ---------- The circus from above: sand, seats full of people, starting gates ----------
function race_ground($b) {
  global $raceN;
  $n = $raceN;
  ['L' => $L, 'ring' => $ring] = RACE_BOARDS[$b];
  $R = RACE_SAND; $A = RACE_GATES; $O = $R + $ring;
  $oval = fn($r, $a = RACE_GATES) => "M$a -{$r}H{$L}A$r $r 0 0 1 $L {$r}H$a";
  $s = '<path d="' . $oval($O - 1.5, $A - 6) . 'Z" fill="#dcc59b" stroke="#7a5a36" stroke-width="3"/>'
    . '<path d="' . $oval($O - 5, $A - 4) . '" fill="none" stroke="#c3a573" stroke-width="4"/>';
  // The people: a row of dots with round ends. Other colors sit on every third, fifth… dot, so no two parts look the same.
  $step = 8.5;
  $rows = (int)floor(($ring - 11) / 9);
  $crowd = '';
  $sit = fn($r) => ["M$A -{$r}H$L", 'M' . $L . ' -' . $r . 'A' . "$r $r 0 0 1 $L $r", "M$A {$r}H$L"];
  $tints = [['#dcb58a', 3], ['#a9764a', 5], ['#f7f2e6', 4], ['#c8372d', 9], ['#2f6fc0', 10], ['#35914c', 11], ['#6b4a7d', 17], ['#e3a93c', 13]];
  $all = ['', '', ''];
  for ($k = 0; $k < $rows; $k++) foreach ($sit($R + 9.5 + 9 * $k) as $side => $d) $all[$side] .= $d;
  $join = implode('', $all);
  $crowd .= '<path d="' . $join . '" stroke="#80613c" stroke-width="7.4" stroke-dasharray="0 ' . $step . '"/><path d="' . $join . '" stroke="#efdcbb" stroke-width="5.6" stroke-dasharray="0 ' . $step . '"/>';
  foreach ($tints as $i => [$c, $every]) {
    for ($k = 0; $k < $rows; $k++) {
      $crowd .= '<path d="' . implode('', $sit($R + 9.5 + 9 * $k)) . '" stroke="' . $c . '" stroke-width="5.6" stroke-dasharray="0 ' . $n($step * $every) . '" stroke-dashoffset="-' . $n($step * (($i * 3 + $k * 5) % $every)) . '"/>';
    }
  }
  // Fans who sit together, in the color of their team.
  $fans = $b === 'wide' ? [['red', 1, 16, 26], ['green', 1, 52, 62], ['blue', 1, 84, 94], ['blue', -1, 14, 24], ['white', -1, 36, 44], ['red', -1, 66, 76], ['green', -1, 86, 96]]
    : [['red', 1, 6, 15], ['blue', 1, 32, 41], ['green', -1, 6, 15], ['white', -1, 32, 41]];
  foreach ($fans as [$team, $side, $from, $to]) for ($k = 0; $k < $rows; $k++) {
    $y = $side * ($R + 9.5 + 9 * $k);
    $crowd .= '<path d="M' . $n($A + $step * $from) . ' ' . $y . 'H' . $n($A + $step * $to) . '" stroke="' . RACE_TEAMS[$team][1] . '" stroke-width="5.6" stroke-dasharray="0 ' . $step . '"/>';
  }
  $s .= '<g fill="none" stroke-linecap="round">' . $crowd . '</g>';
  // Steps between the blocks of seats.
  $stair = '';
  $long = $ring - 8;
  $one = fn($t) => '<g transform="' . $t . '"><path d="M-4 ' . $R . 'h8v' . $long . 'h-8z" fill="#ead8b5" stroke="#a98653" stroke-width="1"/><path d="M-4 ' . ($R + 8) . 'h8M-4 ' . ($R + 15) . 'h8M-4 ' . ($R + 22) . 'h8M-4 ' . ($R + 29) . 'h8" stroke="#c4a571" stroke-width="1"/></g>';
  $gap = $b === 'wide' ? $step * 10 : $step * 13;
  for ($x = $A + $step * ($b === 'wide' ? 10.5 : 4.5); $x < $L - 20; $x += $gap) $stair .= $one('translate(' . $n($x) . ' 0)') . $one('translate(' . $n($x) . ' 0) scale(1 -1)');
  for ($d = -72; $d <= 72; $d += 24) $stair .= $one('translate(' . $L . ' 0) rotate(' . ($d - 90) . ')');
  $s .= $stair;
  // The sand, with the ruts of many races in it.
  $s .= '<path d="' . $oval($R) . 'Z" fill="#e9cd97"/>';
  $s .= '<g fill="none">';
  foreach ([136, 118, 100, 82] as $wide) $s .= '<path d="M0 106H' . $L . 'A106 106 0 0 0 ' . $L . ' -106H0A106 106 0 0 0 0 106Z" stroke="#dcb676" stroke-width="' . $wide . '" opacity=".17"/>';
  foreach ([46, 60, 81, 95, 117, 131, 153, 167] as $i => $r) $s .= '<path d="M0 ' . $r . 'H' . $L . 'A' . "$r $r 0 0 0 $L -{$r}H0A$r $r 0 0 0 0 {$r}Z" . '" stroke="' . ($i % 3 ? '#cfa768' : '#f3dfb4') . '" stroke-width="1.6" stroke-dasharray="' . (90 + $i * 17) . ' ' . (12 + $i * 9) . ' ' . (40 + $i * 11) . ' ' . (30 - $i * 2) . '" opacity=".6"/>';
  foreach ([38, 72, 104, 140, 174] as $i => $r) $s .= '<path d="M-150 ' . $r . 'H' . $L . 'A' . "$r $r 0 0 0 $L -{$r}H-150" . '" stroke="#b98d50" stroke-width="' . (1.4 + $i % 2 * .5) . '" stroke-linecap="round" stroke-dasharray="0 ' . (23 + $i * 6) . ' 0 ' . (41 - $i * 3) . '" opacity=".55"/>';
  $s .= '<path d="' . $oval($R - 4) . '" stroke="#b58a50" stroke-width="8" opacity=".35"/><path d="' . $oval($R) . '" stroke="#f6e8cb" stroke-width="5"/><path d="' . $oval($R - 2.5) . '" stroke="#8d6b40" stroke-width="1.4"/><path d="' . $oval($R + 2.5) . '" stroke="#a98653" stroke-width="1"/></g>';
  // The white line, where the lanes end, and the finish line.
  $f = $n($L * RACE_FINISH);
  $s .= '<path d="M0 30V182" stroke="#fffdf6" stroke-width="5" stroke-dasharray="15 3"/><path d="M' . $f . ' 24V182" stroke="#fffdf6" stroke-width="13"/><path d="M' . $f . ' 24V182" stroke="#c8372d" stroke-width="3.4"/>';
  // The emperor's box, on the far side, with its purple roof.
  $e = $n($L * .5);
  $s .= '<g transform="translate(' . $e . ' 0)"><path d="M-44 -' . ($O + 1) . 'H44V-' . ($R - 1) . 'H-44Z" fill="#f8f1e2" stroke="#7a5a36" stroke-width="1.6"/><path d="M-37 -' . ($O - 4) . 'H37V-' . ($R + 10) . 'H-37Z" fill="#7b3f98" stroke="#4d2163" stroke-width="1.4"/><path d="M-37 -' . ($R + 10) . 'l6.2 5 6.1 -5 6.2 5 6.2 -5 6.1 5 6.2 -5 6.2 5 6.1 -5 6.2 5 6.2 -5 6.1 5 6.2 -5" fill="#e7b43f" stroke="#8a6010" stroke-width="1"/><path d="M-37 -' . ($O - 10) . 'H37" stroke="#e7b43f" stroke-width="2"/>';
  foreach ([[-24, '#efdcbb', '#7a4a2a'], [-8, '#7b3f98', '#5a3720'], [8, '#f7f2e6', '#3a2417'], [24, '#efdcbb', '#7a4a2a']] as [$x, $c, $h]) $s .= '<circle cx="' . $x . '" cy="-' . ($R + 5.5) . '" r="3.6" fill="' . $c . '" stroke="#5f4526" stroke-width=".9"/><circle cx="' . $x . '" cy="-' . ($R + 5.5) . '" r="1.7" fill="' . $h . '"/>';
  $s .= '</g>';
  // The starting gates: twelve in a row under a tiled roof, with a tower at each end and a box in the middle.
  $g = $A - 56;
  $s .= '<path d="M' . $g . ' -188H' . $A . 'V188H' . $g . 'Z" fill="#efe0c1" stroke="#7a5a36" stroke-width="2.4"/><path d="M' . ($g + 5) . ' -184H' . ($A - 13) . 'V184H' . ($g + 5) . 'Z" fill="#c9693f" stroke="#7d3b1e" stroke-width="1.4"/>';
  $tiles = '';
  for ($y = -178; $y < 184; $y += 8) $tiles .= 'M' . ($g + 5) . ' ' . $y . 'H' . ($A - 13);
  $s .= '<path d="' . $tiles . '" stroke="#9f4c29" stroke-width="1.6"/><path d="M' . ($g + 24) . ' -184V184" stroke="#e08d5f" stroke-width="4"/><path d="M' . ($g + 24) . ' -184V184" stroke="#7d3b1e" stroke-width="1"/>';
  for ($i = 0; $i < 12; $i++) {
    $y = -165 + 30 * $i;
    $s .= '<path d="M' . ($A - 11) . ' ' . ($y - 12) . 'H' . ($A + .5) . 'V' . ($y + 12) . 'H' . ($A - 11) . 'Z" fill="#3b2616"/>';
    if (!in_array($i, [5, 7, 9, 11], true)) $s .= '<path d="M' . ($A - 1.5) . ' ' . ($y - 12) . 'V' . ($y - .8) . 'M' . ($A - 1.5) . ' ' . ($y + .8) . 'V' . ($y + 12) . '" stroke="#a5672f" stroke-width="4.4"/><path d="M' . ($A + .8) . ' ' . ($y - 12) . 'V' . ($y - .8) . 'M' . ($A + .8) . ' ' . ($y + .8) . 'V' . ($y + 12) . '" stroke="#5b3413" stroke-width="1"/>';
  }
  // The man who pays for the races, in his box above the gates. He lets the white cloth fall.
  $s .= '<path d="M' . ($A - 48) . ' -20H' . ($A - 4) . 'V20H' . ($A - 48) . 'Z" fill="#f8f1e2" stroke="#7a5a36" stroke-width="2"/><path d="M' . ($A - 44) . ' -16H' . ($A - 26) . 'V16H' . ($A - 44) . 'Z" fill="#b3261e" stroke="#7d1a14" stroke-width="1"/><path d="M' . ($A - 41) . ' -12H' . ($A - 29) . 'V12H' . ($A - 41) . 'Z" fill="none" stroke="#e7b43f" stroke-width="1.4"/>'
    . '<ellipse cx="' . ($A - 16) . '" rx="5.4" ry="8.6" fill="#fffdf6" stroke="#5f4526" stroke-width="1.3"/><path d="M' . ($A - 19) . ' -7C' . ($A - 15) . ' -2 ' . ($A - 15) . ' 2 ' . ($A - 19) . ' 7" fill="none" stroke="#7b3f98" stroke-width="2"/><circle cx="' . ($A - 15.4) . '" r="3.7" fill="#5a3720" stroke="#2f1c12" stroke-width="1"/><path d="M' . ($A - 13) . ' 6L' . ($A - 5) . ' 7" stroke="#d99e6c" stroke-width="2.6" stroke-linecap="round"/>';
  foreach ([-1, 1] as $d) {
    $y = $d * ($R + $ring / 2 + 1);
    $h = $ring + 4;
    $s .= '<g transform="translate(' . ($A - 26) . ' ' . $y . ')"><path d="M-33 ' . (-$h / 2) . 'H30V' . ($h / 2) . 'H-33Z" fill="#efe0c1" stroke="#7a5a36" stroke-width="2.4"/><path d="M-27 ' . (-$h / 2 + 6) . 'H24V' . ($h / 2 - 6) . 'H-27Z" fill="#d9bf90" stroke="#a98653" stroke-width="1"/><path d="M-27 ' . (-$h / 2 + 6) . 'L24 ' . ($h / 2 - 6) . 'M24 ' . (-$h / 2 + 6) . 'L-27 ' . ($h / 2 - 6) . '" stroke="#b9945c" stroke-width="1.2"/><circle cx="-1.5" r="7" fill="#c9693f" stroke="#7d3b1e" stroke-width="1.4"/></g>';
  }
  return $s;
}

// ---------- What stands on the wall in the middle ----------
// Three cones on a stone foot: the turning post. (x, y) is the middle of the foot.
function race_post($x, $y, $dir) {
  $foot = $dir === 'left' ? 'M14 -24H4A24 24 0 0 0 4 24H14Z' : ($dir === 'right' ? 'M-14 -24H-4A24 24 0 0 1 -4 24H-14Z' : ($dir === 'top' ? 'M-24 14V4A24 24 0 0 1 24 4V14Z' : 'M-24 -14V-4A24 24 0 0 0 24 -4V-14Z'));
  $s = '<g transform="translate(' . $x . ' ' . $y . ')"><path d="' . $foot . '" fill="#b99a69" stroke="#7a5a36" stroke-width="1.6" transform="translate(0 5)"/><path d="' . $foot . '" fill="#f1e4ca" stroke="#7a5a36" stroke-width="1.6"/>';
  foreach ([[-11, 5], [11, 5], [0, 12]] as [$cx, $cy]) $s .= '<g transform="translate(' . $cx . ' ' . $cy . ')"><ellipse cy="1" rx="8.4" ry="3.4" fill="#a87a26"/><path d="M-7.6 0C-6 -12 -3.4 -26 -1.6 -34C-1 -37 1 -37 1.6 -34C3.4 -26 6 -12 7.6 0C5 3.4 -5 3.4 -7.6 0Z" fill="#ecb840" stroke="#7d5410" stroke-width="1.5" stroke-linejoin="round"/><path d="M-4.4 -1C-3.6 -11 -2 -22 -.8 -30" fill="none" stroke="#fbe3a0" stroke-width="2.2" stroke-linecap="round"/><path d="M-5.9 -9C-3 -7.4 3 -7.4 5.9 -9M-3.8 -21C-2 -19.8 2 -19.8 3.8 -21" fill="none" stroke="#7d5410" stroke-width="1.1"/></g>';
  return $s . '</g>';
}
const RACE_EGG = '<ellipse rx="6.6" ry="8.6" fill="#fffaf0" stroke="#7a5a36" stroke-width="1.5"/><path d="M-3.4 -2.6C-3 -5 -1.6 -6.4 .2 -6.8" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"/><path d="M4.4 2.6C3.4 5.4 1.4 6.6 -.8 6.8" fill="none" stroke="#dcc7a0" stroke-width="1.8" stroke-linecap="round"/>';
const RACE_DOLPHIN = '<path d="M-9 5C-8 -3 -2 -8 5 -7C8 -9.6 10 -9 11 -8.4C9.6 -7 9 -6 9.2 -4C10.4 -2.4 10.4 -1 9.6 0C7 -1 5 -1.4 3 -.6C-1 .8 -4 3.4 -5.4 6.6C-3.6 7.6 -3 9 -3.4 10.6C-5.6 9.6 -7 9.4 -8.4 10C-10.4 10.8 -11.6 10.4 -12.4 9.4C-10.6 8.8 -9.4 7.4 -9 5Z" fill="#5aa6a0" stroke="#1f5553" stroke-width="1.4" stroke-linejoin="round"/><path d="M-1 -5C1 -9 3 -10.6 5 -11C5 -9.4 5 -8 5 -7" fill="#5aa6a0" stroke="#1f5553" stroke-width="1.3" stroke-linejoin="round"/><circle cx="6.8" cy="-4.6" r="1" fill="#12302f"/>';
// Seven eggs and seven dolphins count the laps: race.js takes one of each away for every lap (data-egg, data-dolphin).
function race_wall($b) {
  global $raceN;
  $n = $raceN;
  ['x' => $X, 'y' => $Y, 'L' => $L] = RACE_BOARDS[$b];
  $wall = fn($d) => '<path d="' . $d . '" fill="#b99a69" stroke="#7a5a36" stroke-width="1.6" transform="translate(0 6)"/><path d="' . $d . '" fill="#f1e4ca" stroke="#7a5a36" stroke-width="1.6"/>';
  if ($b === 'tall') {
    $top = $Y - $L;
    $s = race_post($X, $top + 2, 'top') . '<g transform="translate(' . $X . ' ' . ($top + $L / 2) . ')">' . $wall('M-22 -86H22V86H-22Z');
    $s .= '<path d="M-10.5 -80V80M11 -80V80" stroke="#d3bb8e" stroke-width="15" stroke-linecap="round"/>';
    for ($i = 0; $i < 7; $i++) {
      $y = -69 + 23 * $i;
      $s .= '<g transform="translate(-10.5 ' . $y . ')"><ellipse cy="7.6" rx="6" ry="2.6" fill="#9c7a48"/><g class="rc-egg" data-egg="' . $i . '">' . RACE_EGG . '</g></g><g transform="translate(11 ' . $y . ')"><g class="rc-dolphin" data-dolphin="' . $i . '">' . RACE_DOLPHIN . '</g></g>';
    }
    return $s . '</g>' . race_post($X, $Y - 2, 'bottom');
  }
  $s = '<g transform="translate(' . $X . ' ' . $Y . ')">' . race_post(0, 0, 'left') . $wall('M34 -20H' . ($L - 34) . 'V20H34Z');
  $pool = fn($x, $w) => '<g transform="translate(' . $x . ' 0)"><path d="M0 -13H' . $w . 'V13H0Z" fill="#3f93b8" stroke="#7a5a36" stroke-width="1.6"/><path d="M4 -13V-9H' . ($w - 4) . 'V-13" fill="#2a6f90"/><path d="M8 -2q4 -3 8 0t8 0t8 0M16 6q4 -3 8 0t8 0" fill="none" stroke="#bfe6f2" stroke-width="1.6" stroke-linecap="round"/></g>';
  $s .= $pool(44, 56);
  // dolphins on a beam
  $row = function ($x, $w) { return '<g transform="translate(' . $x . ' 0)"><path d="M' . (-$w / 2) . ' 5H' . ($w / 2) . 'V11H' . (-$w / 2) . 'Z" fill="#fbf4e4" stroke="#7a5a36" stroke-width="1.4"/><path d="' . implode('', array_map(fn($k) => 'M' . (-$w / 2 + 7 + $k * ($w - 14) / 3) . ' 11V20', range(0, 3))) . '" stroke="#7a5a36" stroke-width="7"/><path d="' . implode('', array_map(fn($k) => 'M' . (-$w / 2 + 7 + $k * ($w - 14) / 3) . ' 11V19.4', range(0, 3))) . '" stroke="#fbf4e4" stroke-width="4.4"/>'; };
  $s .= $row(196, 174);
  for ($i = 0; $i < 7; $i++) $s .= '<g transform="translate(' . (-72 + 24 * $i) . ' -5)"><g class="rc-dolphin" data-dolphin="' . $i . '">' . RACE_DOLPHIN . '</g></g>';
  $s .= '</g>';
  // a statue of Victory, with wings and a wreath
  $s .= '<g transform="translate(306 14)"><path d="M-9 0H9V5H-9ZM-6 -22H6V0H-6Z" fill="#fbf4e4" stroke="#7a5a36" stroke-width="1.4"/><path d="M-3 -40C-12 -52 -17 -50 -19 -57C-20 -44 -14 -34 -4 -32M3 -40C12 -52 17 -50 19 -57C20 -44 14 -34 4 -32" fill="#fff" stroke="#7a5a36" stroke-width="1.4" stroke-linejoin="round"/><path d="M-5 -22C-6 -32 -4 -42 0 -43C4 -42 6 -32 5 -22Z" fill="#fff" stroke="#7a5a36" stroke-width="1.4"/><circle cy="-46" r="3.6" fill="#fff" stroke="#7a5a36" stroke-width="1.3"/><path d="M3 -38L12 -45" stroke="#7a5a36" stroke-width="3.4" stroke-linecap="round"/><path d="M3 -38L12 -45" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/><circle cx="14" cy="-48" r="4" fill="none" stroke="#4f8a3a" stroke-width="2.2"/></g>';
  // the obelisk
  $m = $L / 2;
  $s .= '<g transform="translate(' . $m . ' 15)"><path d="M-15 -6H15V4H-15Z" fill="#fbf4e4" stroke="#7a5a36" stroke-width="1.5"/><path d="M-8 -6L-5.2 -92L0 -106L5.2 -92L8 -6Z" fill="#dd9a83" stroke="#6b2f27" stroke-width="1.7" stroke-linejoin="round"/><path d="M2.4 -6L1.6 -92L0 -106L5.2 -92L8 -6Z" fill="#b56a57"/><path d="M-5.2 -92L0 -106L5.2 -92Z" fill="#f6cf5b" stroke="#6b2f27" stroke-width="1.5" stroke-linejoin="round"/><path d="M-3.4 -80h4M-1.4 -74v6M-3.8 -60h4.4M-3.6 -55h4M-1.6 -48v7M-4.2 -34h5M-1.8 -28v8M-4.6 -14h5" stroke="#6b2f27" stroke-width="1.5"/></g>';
  // a small temple
  $s .= '<g transform="translate(386 15)"><path d="M-20 -1H20V4H-20Z" fill="#fbf4e4" stroke="#7a5a36" stroke-width="1.4"/><path d="M-16 -26H16V-1H-16Z" fill="#8b5d36"/><path d="M-13 -26V-1M-4.4 -26V-1M4.4 -26V-1M13 -26V-1" stroke="#7a5a36" stroke-width="6"/><path d="M-13 -26V-1M-4.4 -26V-1M4.4 -26V-1M13 -26V-1" stroke="#fffaf0" stroke-width="3.6"/><path d="M-20 -26H20V-31H-20Z" fill="#fbf4e4" stroke="#7a5a36" stroke-width="1.4"/><path d="M-22 -31L0 -43L22 -31Z" fill="#c9693f" stroke="#7d3b1e" stroke-width="1.5" stroke-linejoin="round"/><circle cy="-35.5" r="2.6" fill="#ecb840"/></g>';
  // eggs on a beam
  $s .= $row(500, 148);
  for ($i = 0; $i < 7; $i++) $s .= '<g transform="translate(' . (-60 + 20 * $i) . ' -4)"><ellipse cy="7.8" rx="6" ry="2.4" fill="#9c7a48"/><g class="rc-egg" data-egg="' . $i . '">' . RACE_EGG . '</g></g>';
  $s .= '</g>' . $pool(588, 56) . race_post($L, 0, 'right');
  return $s . '</g>';
}

// The doors of the four gates that open, and the white cloth (the game only: race.css moves them).
function race_doors($b) {
  $A = RACE_GATES;
  $s = '<g transform="' . race_place($b) . '"><g class="rc-doors">';
  foreach ([-15, 45, 105, 165] as $y) foreach ([-1, 1] as $d) $s .= '<g transform="translate(' . ($A - 1) . ' ' . ($y + 12.5 * $d) . ')"><g class="' . ($d < 0 ? 'rc-leaf' : 'rc-leaf rc-leaf-2') . '"><path d="M-2.4 0H2.4V' . (-12 * $d) . 'H-2.4Z" fill="#a5672f" stroke="#5b3413" stroke-width="1"/></g></g>';
  return $s . '</g><g class="rc-cloth">' . RACE_CLOTH . '</g></g>';
}
// A laurel wreath, tied with a red ribbon: for the winner.
function race_wreath() {
  global $raceN;
  $s = '';
  foreach ([-1, 1] as $d) for ($i = 0; $i < 8; $i++) {
    $a = $i * .34 + .2;   // from the ribbon at the bottom up to the gap at the top
    foreach ([-34, 34] as $k) $s .= '<path transform="translate(' . $raceN(40 + $d * 27 * sin($a)) . ' ' . $raceN(40 + 27 * cos($a)) . ') rotate(' . $raceN($d * (rad2deg($a) - 90 + $k)) . ')" d="M0 2C-4.6 -2 -4.4 -8 0 -13C4.4 -8 4.6 -2 0 2Z" fill="' . ($k > 0 ? '#5c9b41' : '#3f7a2e') . '" stroke="#234d18" stroke-width="1"/>';
  }
  return '<svg class="rc-wreath" viewBox="0 0 80 84" aria-hidden="true">' . $s . '<path d="M40 66L30 82L37 79L41 70L45 79L52 82Z" fill="#c8372d" stroke="#7d1a14" stroke-width="1.2" stroke-linejoin="round"/><circle cx="40" cy="67" r="4" fill="#c8372d" stroke="#7d1a14" stroke-width="1.2"/></svg>';
}

// ---------- A chariot from above, going to the right: 4 steps of the gallop in a row, one row for each team ----------
const RACE_CELL = [100, 50];
function race_chariot($team, $step) {
  global $raceN;
  $n = $raceN;
  [, $col, $dark, $coat, $mane] = RACE_TEAMS[$team];
  $s = '';
  // behind the horses: the pole, the traces, the wheels
  $s .= '<path d="M-14 0H24M-14 6L18 13.4M-14 -6L18 -13.4" fill="none" stroke="#5b3413" stroke-width="1.8"/>';
  $s .= '<path d="M-26 -13V13" stroke="#5b3413" stroke-width="2.4"/><rect x="-34" y="-14.6" width="16" height="3.8" rx="1.9" fill="#8a5a2c" stroke="#33200f" stroke-width="1.1"/><rect x="-34" y="10.8" width="16" height="3.8" rx="1.9" fill="#8a5a2c" stroke="#33200f" stroke-width="1.1"/>';
  foreach ([-13.4, -4.5, 4.5, 13.4] as $i => $y) {
    $e = (1 + cos(2 * M_PI * ($step / 4 + [0, .22, .08, .3][$i]))) / 2;   // 1: stretched out, 0: legs under the body
    $x = 16 + (abs($y) > 9 ? -1.6 : 0) + ($e - .5) * 1.4;
    $f = $n(7 + 9 * $e); $h = $n(-12 - 9 * $e); $t = $n(-24 - 3 * $e); $w = $n(1.6 * sin(2 * M_PI * ($step / 4 + $i * .3)));
    $s .= '<g transform="translate(' . $n($x) . ' ' . $y . ')">'
      . '<path d="M5 -2.4L' . $f . ' -2.9M5 2.4L' . $n(7 + 7 * $e) . ' 2.9M-11 -2.6L' . $h . ' -3M-11 2.6L' . $n(-12 - 7 * $e) . ' 3" fill="none" stroke="' . $mane . '" stroke-width="2.1" stroke-linecap="round"/>'
      . '<path d="M-16 0C-20 ' . $w . ' -21 ' . $w . ' ' . $t . ' ' . $n(-$w) . '" fill="none" stroke="' . $mane . '" stroke-width="2.6" stroke-linecap="round"/>'
      . '<path d="M-17 0C-17 -3.8 -12.6 -4.4 -8.6 -4.1C-3.6 -3.6 .4 -3.3 3.6 -3.8C7 -4.1 9.4 -3.1 11 -2L14 -1.6C16 -2.3 18.4 -1.8 20.6 -1.1C21.6 -.7 21.6 .7 20.6 1.1C18.4 1.8 16 2.3 14 1.6L11 2C9.4 3.1 7 4.1 3.6 3.8C.4 3.3 -3.6 3.6 -8.6 4.1C-12.6 4.4 -17 3.8 -17 0Z" fill="' . $coat . '" stroke="#24150c" stroke-width="1.05"/>'
      . '<path d="M3.4 0H15" stroke="' . $mane . '" stroke-width="2.1" stroke-linecap="round"/><path d="M14.2 -1.7L15.4 -3.1L16.2 -1.7M14.2 1.7L15.4 3.1L16.2 1.7" fill="' . $coat . '" stroke="#24150c" stroke-width=".8" stroke-linejoin="round"/>'
      . '<path d="M5.6 -3.6C6.8 -1.4 6.8 1.4 5.6 3.6" fill="none" stroke="' . $dark . '" stroke-width="3.2"/><path d="M5.6 -3.4C6.8 -1.4 6.8 1.4 5.6 3.4" fill="none" stroke="' . $col . '" stroke-width="1.9"/></g>';
  }
  $s .= '<path d="M21 -7.4V7.4" stroke="#33200f" stroke-width="3"/><path d="M21 -7V7" stroke="#b9803f" stroke-width="1.5"/>';
  // the car, open at the back, and the driver with a cape
  $s .= '<path d="M-33 -8.6H-23C-15 -8.6 -11.4 -4.6 -11.4 0C-11.4 4.6 -15 8.6 -23 8.6H-33Z" fill="' . $dark . '" stroke="#24150c" stroke-width="1.2"/><path d="M-32 -8.2H-23C-15.4 -8.2 -11.8 -4.4 -11.8 0C-11.8 4.4 -15.4 8.2 -23 8.2H-32" fill="none" stroke="' . $col . '" stroke-width="3"/><path d="M-32 -9.5H-23C-14.4 -9.5 -10.4 -5 -10.4 0C-10.4 5 -14.4 9.5 -23 9.5H-32" fill="none" stroke="#ecb840" stroke-width="1.1"/>';
  $s .= '<path d="M-22 -5C-28 -6.4 -34 -5.6 -38 ' . $n(-6 + ($step % 2) * 1.6) . 'C-37 -2 -39 1 -38 ' . $n(5 - ($step % 2) * 1.6) . 'C-34 5 -28 6.4 -22 5Z" fill="' . $col . '" stroke="#24150c" stroke-width="1.1" stroke-linejoin="round"/><path d="M-26 -2.4C-30 -2.6 -33 -2 -36 -2.4M-26 2.2C-30 2.4 -33 1.6 -36 2" fill="none" stroke="' . $dark . '" stroke-width="1"/>';
  $s .= '<path d="M-20 -5L-13 -2.6M-20 5L-13 2.6" stroke="#24150c" stroke-width="3.6" stroke-linecap="round"/><path d="M-20 -5L-13 -2.6M-20 5L-13 2.6" stroke="#d99e6c" stroke-width="2" stroke-linecap="round"/>';
  $s .= '<path d="M-13 -2.4L33 -13.4M-13 -1.4L35.6 -4.5M-13 1.4L35.6 4.5M-13 2.4L33 13.4" fill="none" stroke="#4a2c14" stroke-width=".8" opacity=".85"/>';
  $s .= '<ellipse cx="-20.5" rx="3.8" ry="6.4" fill="' . $col . '" stroke="#24150c" stroke-width="1.1"/><circle cx="-19.6" r="4.1" fill="#9a6535" stroke="#24150c" stroke-width="1.1"/><path d="M-22.6 0H-16.4M-19.6 -3V3" stroke="#5b3413" stroke-width="1"/><circle cx="-20.6" cy="-1.4" r="1" fill="#e2b98a"/>';
  return $s;
}
function race_sprites() {
  [$w, $h] = RACE_CELL;
  $s = '';
  foreach (array_keys(RACE_TEAMS) as $r => $team) for ($k = 0; $k < 4; $k++) $s .= '<g transform="translate(' . ($k * $w + $w / 2) . ' ' . ($r * $h + $h / 2) . ')">' . race_chariot($team, $k) . '</g>';
  return '<svg xmlns="http://www.w3.org/2000/svg" width="' . 4 * $w . '" height="' . 4 * $h . '" viewBox="0 0 ' . 4 * $w . ' ' . 4 * $h . '">' . $s . '</svg>';
}
// One chariot as a picture, cut out of the sheet above.
function race_team_pic($team, $cls = '') {
  [$w, $h] = RACE_CELL;
  $r = array_search($team, array_keys(RACE_TEAMS));
  return '<svg class="' . trim("rc-pic $cls") . '" viewBox="8 ' . ($r * $h + 4) . ' 84 42" aria-hidden="true"><image href="/assets/race/chariots.svg" width="' . 4 * $w . '" height="' . 4 * $h . '"/></svg>';
}

// ---------- Race day: the same circus as a picture, for the chariot's page ----------
// Four chariots on their way into the far turn: team, how far along the straight (or into the turn), lane, step.
const RACE_MOMENT = [
  'wide' => [['red', 610, 52, 0], ['white', 556, 88, 1], ['green', 648, 160, 3], ['blue', .3, 124, 2]],
  'tall' => [['red', .24, 52, 0], ['white', 186, 88, 1], ['green', 214, 160, 3], ['blue', .36, 124, 2]],
];
const RACE_CLOTH = '<path d="M-9 -8C-4 -11 3 -9 9 -10C11 -4 8 2 10 8C4 11 -3 8 -9 10C-11 4 -8 -2 -9 -8Z" fill="#fffefb" stroke="#8d7b5c" stroke-width="1.4" stroke-linejoin="round"/><path d="M-5 -5C-2 -1 -4 3 -5 6M2 -6C5 -2 3 3 4 6" fill="none" stroke="#d8ccb4" stroke-width="1.5" stroke-linecap="round"/>';
function race_day_svg($b) {
  global $raceN;
  ['w' => $W, 'h' => $H, 'L' => $L] = RACE_BOARDS[$b];
  $s = '<g transform="' . race_place($b) . '">' . race_ground($b) . '<g transform="translate(-164 9) rotate(14) scale(1.3)">' . RACE_CLOTH . '</g>';
  foreach (RACE_MOMENT[$b] as [$team, $q, $r, $step]) {
    [$a, $y, $deg] = $q < 3 ? [$L + $r * sin($q), $r * cos($q), -rad2deg($q)] : [$q, $r, 0];
    $s .= '<g transform="translate(' . $raceN($a) . ' ' . $raceN($y) . ') rotate(' . $raceN($deg) . ')"><ellipse cx="2" cy="4" rx="38" ry="18" fill="#42260a" opacity=".22"/><path d="M-46 -9h.1M-54 5h.1M-49 13h.1" stroke="#fbeccb" stroke-width="11" stroke-linecap="round" opacity=".6"/><path d="M-62 -6h.1M-66 9h.1" stroke="#fbeccb" stroke-width="16" stroke-linecap="round" opacity=".35"/>' . race_chariot($team, $step) . '</g>';
  }
  return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $W . '" height="' . $H . '" viewBox="0 0 ' . $W . ' ' . $H . '">' . $s . '</g>' . race_wall($b) . '</svg>';
}
// A piece of the track as a band, with the four chariots just before the finish line: for the Play page, cards and the circus.
function race_strip() {
  $line = fn($y) => 'M4 ' . $y . 'H1200';
  $s = '<path d="M0 0H1200V240H0Z" fill="#dcc59b"/><path d="M0 44H1200V196H0Z" fill="#e6c88f"/><g fill="none">';
  foreach ([58, 71, 89, 104, 121, 137, 154, 169, 184] as $i => $y) $s .= '<path d="M' . (-20 - $i * 23) . ' ' . $y . 'H1200" stroke="' . ($i % 3 ? '#cfa768' : '#f3dfb4') . '" stroke-width="1.8" stroke-dasharray="' . (90 + $i * 17) . ' ' . (14 + $i * 9) . ' ' . (40 + $i * 11) . ' ' . (30 - $i * 2) . '" opacity=".7"/>';
  $s .= '<path d="M0 49H1200M0 191H1200" stroke="#b58a50" stroke-width="7" opacity=".35"/><path d="M0 44H1200M0 196H1200" stroke="#f6e8cb" stroke-width="5"/><path d="M0 46.5H1200M0 193.5H1200" stroke="#8d6b40" stroke-width="1.4"/><path d="M0 2H1200M0 238H1200" stroke="#7a5a36" stroke-width="4"/><g stroke-linecap="round">';
  $rows = [34, 25, 16, 206, 215, 224];
  $all = implode('', array_map($line, $rows));
  $s .= '<path d="' . $all . '" stroke="#80613c" stroke-width="7.4" stroke-dasharray="0 8.5"/><path d="' . $all . '" stroke="#efdcbb" stroke-width="5.6" stroke-dasharray="0 8.5"/>';
  foreach ([['#dcb58a', 3], ['#a9764a', 5], ['#f7f2e6', 4], ['#c8372d', 7], ['#2f6fc0', 9], ['#35914c', 8], ['#6b4a7d', 17], ['#e3a93c', 13]] as $i => [$c, $every])
    foreach ($rows as $k => $y) $s .= '<path d="' . $line($y) . '" stroke="' . $c . '" stroke-width="5.6" stroke-dasharray="0 ' . 8.5 * $every . '" stroke-dashoffset="-' . 8.5 * (($i * 3 + $k * 5) % $every) . '"/>';
  $s .= '</g><path d="M1084 50V190" stroke="#fffdf6" stroke-width="15"/><path d="M1084 50V190" stroke="#c8372d" stroke-width="4"/></g>';
  foreach ([['white', 806, 66, 1], ['red', 948, 101, 0], ['blue', 852, 137, 2], ['green', 996, 172, 3]] as [$team, $x, $y, $step])
    $s .= '<g transform="translate(' . $x . ' ' . $y . ')"><ellipse cx="3" cy="5" rx="38" ry="18" fill="#42260a" opacity=".22"/><path d="M-46 -9h.1M-54 5h.1M-49 13h.1" stroke="#fbeccb" stroke-width="11" stroke-linecap="round" opacity=".75"/><path d="M-62 -6h.1M-68 9h.1" stroke="#fbeccb" stroke-width="16" stroke-linecap="round" opacity=".5"/><path d="M-80 1h.1M-94 8h.1" stroke="#fbeccb" stroke-width="18" stroke-linecap="round" opacity=".28"/>' . race_chariot($team, $step) . '</g>';
  return '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="240" viewBox="0 0 1200 240">' . $s . '</svg>';
}
function race_strip_img($alt = '', $lazy = true) { return '<img src="/assets/race/strip.svg" width="1200" height="240" alt="' . h($alt) . '"' . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">'; }
// The band itself, a link to the game (its look is in site.css).
function race_band($title, $line, $lazy = true) {
  return '<a class="race-band" href="/play/chariot-race/">' . race_strip_img('', $lazy) . '<span class="race-band-text"><b>' . h($title) . '</b><span>' . h($line) . '</span><span class="btn">Start the race</span></span></a>';
}

// The numbers on the picture: name, one line, and where they stand on the wide and the tall picture.
const RACE_DAY = [
  ['Starting gates', 'Twelve gates. Drivers drew lots for them.', [[40, 318]], [[112, 672]]],
  ['White cloth', 'The man who paid for the races let it fall. Go!', [[136, 238]], [[262, 612]]],
  ['The wall', 'An obelisk, statues and pools stood on it.', [[606, 276]], [[184, 340]]],
  ['Turning posts', 'Three cones at each end. The turns were the most dangerous part.', [[262, 172], [950, 172]], [[220, 162]]],
  ['Eggs and dolphins', 'Seven of each. They showed how many laps were left.', [[457, 178], [762, 178]], [[257, 372]]],
  ['Finish line', 'Seven laps. Then a palm branch, a wreath and prize money for the winner.', [[688, 396]], [[386, 307]]],
  ['Emperor\'s box', 'Augustus sometimes watched from here.', [[676, 22]], [[24, 392]]],
  ['Seats', 'The Circus Maximus had room for 150,000 people or more.', [[430, 437]], [[420, 560]]],
];
// Races won. The numbers of the four: the stone for Diocles in Rome (CIL VI 10048), and Smith's Dictionary, "Circus".
const RACE_STARS = [['Musclosus', 'green', 3559], ['Scorpus', 'green', 2048], ['Epaphroditus', 'blue', 1467], ['Diocles', 'red', 1462]];
const RACE_LATIN = ['red' => 'russata', 'white' => 'albata', 'blue' => 'veneta', 'green' => 'prasina'];
function race_day() {
  $marks = $list = $teams = $stars = '';
  $pct = fn($v, $of) => round($v / $of * 100, 2) . '%';
  foreach (RACE_DAY as $i => [$name, $line, $wide, $tall]) {
    foreach (['wide' => $wide, 'tall' => $tall] as $b => $at) foreach ($at as [$x, $y]) $marks .= '<b class="rd-' . $b . '" style="left:' . $pct($x, RACE_BOARDS[$b]['w']) . ';top:' . $pct($y, RACE_BOARDS[$b]['h']) . '">' . ($i + 1) . '</b>';
    $list .= '<li><b>' . h($name) . '</b> ' . h($line) . '</li>';
  }
  foreach (RACE_TEAMS as $t => [$name]) $teams .= '<li><a class="rc-team t-' . $t . '" href="/play/chariot-race/#' . $t . '">' . race_team_pic($t) . '<span>' . $name . '</span><i lang="la">' . RACE_LATIN[$t] . '</i></a></li>';
  foreach (RACE_STARS as [$name, $t, $won]) $stars .= '<li><span>' . $name . '</span><b class="t-' . $t . '" style="width:' . round($won / RACE_STARS[0][2] * 100, 1) . '%">' . number_format($won) . '</b></li>';
  ['w' => $w, 'h' => $h] = RACE_BOARDS['tall'];
  ['w' => $W, 'h' => $H] = RACE_BOARDS['wide'];
  return <<<HTML
<section class="wrap rd" id="race-day" aria-labelledby="rd-h">
  <div class="rd-head"><h2 id="rd-h">How chariot racing worked in ancient Rome</h2><a class="btn" href="/play/chariot-race/">Drive in this circus</a></div>
  <div class="rd-map"><picture><source media="(max-width: 640px)" srcset="/assets/race/race-day-tall.svg" width="{$w}" height="{$h}"><img src="/assets/race/race-day.svg" width="{$W}" height="{$H}" alt="A Roman circus from above. Four chariots with four horses each race around a long wall. Numbers show the parts of the circus."></picture>{$marks}</div>
  <ol class="rd-list">{$list}</ol>
  <div class="rd-two">
    <div class="rd-teams"><h3>Four teams</h3><p>Pick one and race for it.</p><ul>{$teams}</ul></div>
    <div class="rd-stars"><h3>Star drivers</h3><p>How many races they won, in the color of their team.</p><ol>{$stars}</ol><p class="rd-note">Diocles raced for 24 years. He started 4,257 races.</p></div>
  </div>
</section>
HTML;
}
$PLACE_EXTRAS['roman/chariot'] = ['top' => race_day(), 'css' => ['race'], 'go' => '<a class="btn btn-sm" href="/play/chariot-race/"><span class="b-long">Race a chariot</span><span class="b-short">Race it</span></a> '];
$PLACE_EXTRAS['roman/circus'] = ['top' => '<div class="wrap race-band-wrap">' . race_band('Race around a circus', 'Drive for Red, White, Blue or Green. 1 to 4 players.', false) . '</div>'];

// ---------- The files ----------
function race_write($file, $svg, $dir = 'race') {
  $path = PUB . "/assets/$dir/$file.svg";
  if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true);
  if (!is_file($path) || file_get_contents($path) !== $svg) file_put_contents($path, $svg);
}
foreach (RACE_BOARDS as $b => $B) {
  race_write("track-$b", '<svg xmlns="http://www.w3.org/2000/svg" width="' . $B['w'] . '" height="' . $B['h'] . '" viewBox="0 0 ' . $B['w'] . ' ' . $B['h'] . '"><g transform="' . race_place($b) . '">' . race_ground($b) . '</g></svg>');
}
race_write('chariots', race_sprites());
race_write('race-day', race_day_svg('wide'));
race_write('race-day-tall', race_day_svg('tall'));
race_write('strip', race_strip());

<?php
// ---------- The aqueduct model: cardboard, tape, books and a cup of water, drawn from the side ----------
// Every drawing is an SVG file in /assets/aqueduct/: the finished model, the six steps, what you need, and the engineer's
// level. aqm_*: one thing each. Used by the two aqueduct guides, the game and the printables (aqueduct.php).

function aqm_n($v) { return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.') ?: '0'; }
// A line through points: numbers in pairs, or [x, y].
function aqm_p(...$xy) { $flat = []; array_walk_recursive($xy, function ($v) use (&$flat) { $flat[] = $v; }); $d = ''; foreach (array_chunk($flat, 2) as $i => [$x, $y]) $d .= ($i ? 'L' : 'M') . aqm_n($x) . ' ' . aqm_n($y); return $d; }
function aqm_text($x, $y, $text, $size = 17, $fill = '#3a2413', $anchor = 'middle') {
  return '<text x="' . aqm_n($x) . '" y="' . aqm_n($y) . '" fill="' . $fill . '" font-family="system-ui, sans-serif" font-size="' . $size . '" font-weight="700" text-anchor="' . $anchor . '">' . h($text) . '</text>';
}
// The room: a warm wall and a table whose top is at $y.
function aqm_room($w, $h, $y) {
  $grain = '';
  for ($i = 0; $i < ($h - $y) / 22; $i++) $grain .= 'M' . (-20 + $i * 67 % 90) . ' ' . ($y + 19 + $i * 21) . 'q' . $w * .25 . ' ' . ($i % 2 ? 7 : -7) . ' ' . $w * .55 . ' 0t' . $w * .6 . ' 2';
  return '<radialGradient id="wall" cx=".5" cy=".42" r=".72"><stop offset="0" stop-color="#fffbf2"/><stop offset=".45" stop-color="#fdf5e4"/><stop offset="1" stop-color="#f1e2c4"/></radialGradient><path d="M0 0h' . $w . 'v' . $h . 'H0z" fill="url(#wall)"/>'
    . '<path d="M0 ' . $y . 'h' . $w . 'v' . ($h - $y) . 'H0z" fill="#c18e5b"/><path d="' . $grain . '" fill="none" stroke="#a87442" stroke-width="2.500" opacity=".6"/><path d="M0 ' . $y . 'h' . $w . 'v5H0z" fill="#dcb07d"/>';
}
// A low blue tray that catches spills; $y: the table under it.
function aqm_tray($x, $y, $w) {
  return '<path d="M' . $x . ' ' . ($y - 17) . 'h' . $w . 'l-7 19q-1 4-6 4H' . ($x + 13) . 'q-5 0-6-4z" fill="#4f93bd"/><path d="M' . ($x - 4) . ' ' . ($y - 20) . 'h' . ($w + 8) . 'q3 0 3 3.500t-3 3.500h-' . ($w + 8) . 'q-3 0-3-3.500t3-3.500z" fill="#86c1e2"/>';
}
// Books that lie on each other, from $y up: [width, height, color, how far to the side].
function aqm_books($x, $y, $list) {
  $out = '';
  foreach ($list as [$w, $h, $c, $dx]) {
    $y -= $h;
    $l = $x + $dx;
    $out .= '<path d="M' . $l . ' ' . $y . 'h' . ($w - 5) . 'q5 0 5 5v' . ($h - 10) . 'q0 5-5 5H' . $l . 'q-5 0-5-5V' . ($y + 5) . 'q0-5 5-5z" fill="' . $c . '"/>'
      . '<path d="M' . ($l + 8) . ' ' . $y . 'v' . $h . 'M' . ($l + 14) . ' ' . $y . 'v' . $h . 'M' . ($l + $w - 16) . ' ' . $y . 'v' . $h . '" stroke="#fff" stroke-opacity=".5" stroke-width="2"/>'
      . '<path d="M' . ($l + 26) . ' ' . ($y + $h * .36) . 'h' . ($w - 56) . 'v' . ($h * .28) . 'h-' . ($w - 56) . 'z" fill="#fff" fill-opacity=".72"/><path d="M' . ($l - 4) . ' ' . ($y + $h - 1.5) . 'h' . ($w + 3) . '" stroke="#2b1708" stroke-opacity=".32" stroke-width="3"/>';
  }
  return $out;
}
const AQM_BOOKS = ['#c0533a', '#3f7d8c', '#d79a2b', '#5d7d46', '#7a5a96', '#b8683e'];
// A stack exactly $tall high.
function aqm_stack($x, $y, $w, $tall, $first = 0) {
  $n = max(1, round($tall / 25));
  $list = [];
  for ($i = 0; $i < $n; $i++) $list[] = [$w - [0, 6, 2, 9, 4, 0][$i % 6], $tall / $n, AQM_BOOKS[($i + $first) % 6], [0, 4, -2, 5, 1, 3][$i % 6]];
  return aqm_books($x, $y, $list);
}
// A paper cup that stands on $y.
function aqm_cup($x, $y, $h, $name = '', $c = '#fdf6e6') {
  $a = $h * .4; $b = $h * .29;
  return '<path d="' . aqm_p($x - $a, $y - $h, $x + $a, $y - $h, $x + $b, $y, $x - $b, $y) . 'z" fill="' . $c . '"/><path d="' . aqm_p($x - $a * .93, $y - $h * .74, $x + $a * .93, $y - $h * .74, $x + $a * .85, $y - $h * .42, $x - $a * .85, $y - $h * .42) . 'z" fill="#5aa7cf"/>'
    . '<path d="' . aqm_p($x + $a * .35, $y - $h, $x + $a, $y - $h, $x + $b, $y, $x + $b * .3, $y) . 'z" fill="#7a5433" opacity=".13"/><rect x="' . aqm_n($x - $a - 2) . '" y="' . aqm_n($y - $h - 3) . '" width="' . aqm_n($a * 2 + 4) . '" height="6" rx="3" fill="#fff" stroke="#cdbb97" stroke-width="1.200"/>'
    . ($name ? aqm_text($x, $y - $h * .52, $name, $h * .16, '#fff') : '');
}
// A see-through cup with marks, filled up to $full (0 to 1).
function aqm_glass($x, $y, $h, $full, $tilt = 0) {
  $a = $h * .4; $b = $h * .32; $t = $y - $h * $full * .94 - 2; $w = $b + ($a - $b) * $full * .94;
  $marks = '';
  foreach ([.25, .5, .75] as $m) $marks .= aqm_p($x + $b + ($a - $b) * $m - $h * .2, $y - $h * $m, $x + $b + ($a - $b) * $m - 3, $y - $h * $m);
  return '<g' . ($tilt ? ' transform="rotate(' . $tilt . ' ' . $x . ' ' . ($y - $h / 2) . ')"' : '') . '><path d="' . aqm_p($x - $a, $y - $h, $x + $a, $y - $h, $x + $b, $y, $x - $b, $y) . 'z" fill="#fff" fill-opacity=".62"/>'
    . ($full && !$tilt ? '<path d="' . aqm_p($x - $w, $t, $x + $w, $t, $x + $b, $y - 2, $x - $b, $y - 2) . 'z" fill="#58b2dc"/><path d="' . aqm_p($x - $w, $t, $x + $w, $t) . '" stroke="#c9ebf8" stroke-width="3"/>' : '')
    . '<path d="' . $marks . '" stroke="#2c5a73" stroke-width="2"/><path d="' . aqm_p($x - $a - 2, $y - $h, $x - $b, $y, $x + $b, $y, $x + $a + 2, $y - $h) . '" fill="none" stroke="#7fa6b8" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/></g>';
}
// The channel: folded card, lined with plastic wrap, from its high end to its low end ($y: the upper edge of the side we see).
// $o: water (from, to: 0 to 1), tape (places, 0 to 1).
function aqm_channel($x1, $y1, $x2, $y2, $o = []) {
  $at = fn($t, $dy = 0) => [$x1 + ($x2 - $x1) * $t, $y1 + ($y2 - $y1) * $t + $dy];
  $band = fn($a, $b, $u, $v) => aqm_p($at($a, $u), $at($b, $u), $at($b, $v), $at($a, $v)) . 'z';
  $wave = 'M' . aqm_n($x1) . ' ' . aqm_n($y1 - 1);
  $n = max(4, round(($x2 - $x1) / 16));
  for ($i = 1; $i <= $n; $i++) { [$x, $y] = $at($i / $n, -1); [$cx, $cy] = $at(($i - .5) / $n, $i % 2 ? 7 : 3); $wave .= 'Q' . aqm_n($cx) . ' ' . aqm_n($cy) . ' ' . aqm_n($x) . ' ' . aqm_n($y); }
  $out = '<path d="' . $band(0, 1, -11, 3) . '" fill="#a77643"/><path d="' . $band(0, 1, -9, 3) . '" fill="#d4e6ee"/>';
  if ($o['water'] ?? 0) { [$a, $b] = $o['water']; $out .= '<path d="' . $band($a, $b, -5.5, 3) . '" fill="#4eacd9"/><path d="' . aqm_p($at($a, -5.5), $at($b, -5.5)) . '" stroke="#cdeefb" stroke-width="1.800"/>'; }
  $out .= '<path d="' . $band(0, 1, 0, 16) . '" fill="#d2a26a"/><path d="' . $band(0, 1, 12, 16) . '" fill="#a87643"/><path d="' . $wave . 'L' . aqm_n($x2) . ' ' . aqm_n($y2 - 3) . 'L' . aqm_n($x1) . ' ' . aqm_n($y1 - 3) . 'Z" fill="#eaf5fa" stroke="#a9c9d8" stroke-width="1"/>';
  foreach ($o['tape'] ?? [] as $t) $out .= '<path d="' . $band($t - 9 / ($x2 - $x1), $t + 9 / ($x2 - $x1), -2, 17) . '" fill="#f7ecc6" stroke="#cdb98a" stroke-width="1"/>';
  return $out;
}
// A bridge cut out of cardboard: its upper edge follows the channel, its feet stand on $yb.
function aqm_arches($x1, $y1, $x2, $y2, $yb, $n, $pier = 16) {
  $top = fn($x) => $y1 + ($y2 - $y1) * ($x - $x1) / ($x2 - $x1);
  $d = aqm_p($x1, $y1, $x2, $y2, $x2, $yb, $x1, $yb) . 'z';
  $in = '';
  $bay = ($x2 - $x1 - $pier) / $n;
  for ($i = 0; $i < $n; $i++) {
    $l = $x1 + $pier + $i * $bay; $r = $l + $bay - $pier; $R = ($r - $l) / 2; $s = $top(($l + $r) / 2) + $R + 13;
    $d .= aqm_p($l, $yb, $l, $s) . 'A' . aqm_n($R) . ' ' . aqm_n($R) . ' 0 0 1 ' . aqm_n($r) . ' ' . aqm_n($s) . 'V' . aqm_n($yb) . 'z';
    $in .= aqm_p($l, $yb, $l, $s) . 'A' . aqm_n($R) . ' ' . aqm_n($R) . ' 0 0 1 ' . aqm_n($r) . ' ' . aqm_n($s) . 'l-3 1.500A' . aqm_n($R - 3) . ' ' . aqm_n($R - 3) . ' 0 0 0 ' . aqm_n($l + 6) . ' ' . aqm_n($s) . 'V' . aqm_n($yb) . 'z';
  }
  return '<path d="' . $d . '" fill="#c9975d" fill-rule="evenodd"/><path d="' . $in . '" fill="#8f6233"/><path d="' . aqm_p($x1, $y1 + 3, $x2, $y2 + 3) . '" stroke="#e7c795" stroke-width="5"/><path d="' . aqm_p($x1, $y1 + 3, $x2, $y2 + 3) . '" stroke="#a87643" stroke-width="4" stroke-dasharray="2 4"/>';
}
function aqm_ruler($x, $y, $len, $turn = 0) {
  $ticks = '';
  for ($i = 1; $i < $len / 9; $i++) $ticks .= 'M' . $i * 9 . ' 0v' . ($i % 5 ? 6 : 10);
  return '<g transform="translate(' . $x . ' ' . $y . ')' . ($turn ? " rotate($turn)" : '') . '"><rect width="' . $len . '" height="21" rx="2.500" fill="#f2c84f" stroke="#a87f1d" stroke-width="1.500"/><path d="' . $ticks . '" stroke="#6b4d0c" stroke-width="1.500"/></g>';
}
function aqm_scissors($x, $y, $turn = 0, $z = 1) {
  return '<g transform="translate(' . $x . ' ' . $y . ') rotate(' . $turn . ') scale(' . $z . ')"><path d="M0-3L62-13q3 0 1 3L4 6z" fill="#cfd6db" stroke="#7b858c" stroke-width="1.200"/><path d="M0 3L62 13q3 0 1-3L4-6z" fill="#e6eaed" stroke="#7b858c" stroke-width="1.200"/><circle r="3" fill="#7b858c"/>'
    . '<path d="M-2-2L-20 9M-2 2L-20-9" stroke="#c0392b" stroke-width="7" stroke-linecap="round"/><ellipse cx="-31" cy="14" rx="14" ry="10" fill="none" stroke="#c0392b" stroke-width="6.500" transform="rotate(-24 -31 14)"/><ellipse cx="-31" cy="-14" rx="14" ry="10" fill="none" stroke="#c0392b" stroke-width="6.500" transform="rotate(24 -31 -14)"/></g>';
}
function aqm_tape($x, $y, $r = 22) {
  return '<ellipse cx="' . $x . '" cy="' . ($y + 7) . '" rx="' . $r . '" ry="' . aqm_n($r * .62) . '" fill="#d2bd86"/><path d="M' . ($x - $r) . ' ' . $y . 'v7h' . 2 * $r . 'v-7z" fill="#d2bd86"/><ellipse cx="' . $x . '" cy="' . $y . '" rx="' . $r . '" ry="' . aqm_n($r * .62) . '" fill="#f3e6bd"/><ellipse cx="' . $x . '" cy="' . $y . '" rx="' . aqm_n($r * .56) . '" ry="' . aqm_n($r * .34) . '" fill="#a87643"/><ellipse cx="' . $x . '" cy="' . ($y + 2) . '" rx="' . aqm_n($r * .5) . '" ry="' . aqm_n($r * .27) . '" fill="#7a5433"/>';
}
function aqm_pencil($x, $y, $len, $turn) {
  return '<g transform="translate(' . $x . ' ' . $y . ') rotate(' . $turn . ')"><path d="M0 0L15-6v12z" fill="#f0d3a4"/><path d="M0 0L5-2v4z" fill="#3a2413"/><path d="M15-6H' . $len . 'v12H15z" fill="#e2a63a"/><path d="M15-2H' . $len . 'v4H15z" fill="#f3c366"/><path d="M' . $len . '-6h8v12h-8z" fill="#b9c0c5"/><path d="M' . ($len + 8) . '-6h7q4 0 4 6t-4 6h-7z" fill="#d9756b"/></g>';
}
// A paper with squares, turned a little; $in is drawn on it from its upper left corner.
function aqm_sheet($x, $y, $w, $h, $turn, $in) {
  $g = '';
  for ($i = 14; $i < $w; $i += 14) $g .= "M$i 0v$h";
  for ($i = 14; $i < $h; $i += 14) $g .= "M0 {$i}h$w";
  return '<g transform="translate(' . $x . ' ' . $y . ') rotate(' . $turn . ')"><path d="M4 5h' . $w . 'v' . $h . 'h-' . $w . 'z" fill="#5a3a1c" opacity=".25"/><path d="M0 0h' . $w . 'v' . $h . 'H0z" fill="#fffefa"/><path d="' . $g . '" stroke="#c5dbe8" stroke-width="1"/>' . $in . '</g>';
}
// An arrow with two heads and its length.
function aqm_size($x1, $y1, $x2, $y2, $text, $tx, $ty, $anchor = 'middle') {
  $a = atan2($y2 - $y1, $x2 - $x1);
  $head = fn($x, $y, $a) => aqm_p($x + 9 * cos($a + .5), $y + 9 * sin($a + .5), $x, $y, $x + 9 * cos($a - .5), $y + 9 * sin($a - .5));
  return '<path d="' . aqm_p($x1, $y1, $x2, $y2) . $head($x1, $y1, $a) . $head($x2, $y2, $a + M_PI) . '" fill="none" stroke="#a8321a" stroke-width="2.600" stroke-linecap="round" stroke-linejoin="round"/>' . aqm_text($tx, $ty, $text, 17, '#a8321a', $anchor);
}
const AQM_DROP = 'M0-12C6-4 9 0 9 5A9 9 0 0 1-9 5C-9 0-6-4 0-12z';

// ---------- The finished model ----------
function aqm_model() {
  $yc = fn($x) => 188 + ($x - 150) * 24 / 402;      // the upper edge of the channel
  $out = aqm_room(640, 456, 368) . aqm_tray(44, 372, 552);
  $out .= aqm_stack(78, 357, 100, 357 - $yc(150) - 16);
  $out .= aqm_arches(196, $yc(196) + 16, 476, $yc(476) + 16, 357, 3, 18);
  // the city: a box with a painted front, and the cup that catches the water
  $out .= '<path d="M508 288h100v69H508z" fill="#e3bf8c"/><path d="M508 288h100v7H508z" fill="#c4603a"/><path d="M508 295h100v3H508z" fill="#8f3f1f"/>';
  foreach ([516, 540, 566, 590] as $x) $out .= '<path d="M' . $x . ' 303h11v50h-11z" fill="#fff6e2"/><path d="M' . ($x - 2) . ' 301h15v4h-15zM' . ($x - 2) . ' 352h15v5h-15z" fill="#fff6e2"/>';
  $out .= '<path d="M553 357v-26q5-7 10 0v26z" fill="#7a4a28"/>';
  $out .= aqm_glass(572, 288, 60, .62) . '<path d="M518 288v-34" stroke="#d9b27c" stroke-width="3"/><path d="M519 254l24 8-24 9z" fill="#c0533a"/>';
  // the channel, the cup with a hole at the high end, the water
  $out .= '<path d="M549 206C563 208 566 220 567 252V' . 254 . '" fill="none" stroke="#4eacd9" stroke-width="6" stroke-linecap="round"/><path d="M549 205C564 207 567 220 568 250" fill="none" stroke="#cdeefb" stroke-width="1.600"/>';
  $out .= aqm_channel(150, $yc(150), 552, $yc(552), ['water' => [.02, 1], 'tape' => [.31, .64]]);
  $out .= aqm_cup(112, $yc(150) + 16, 74) . '<circle cx="134" cy="' . aqm_n($yc(150) - 3) . '" r="4" fill="#2f6f92"/><path d="M135 ' . aqm_n($yc(150) - 3) . 'q12-1 21 5" fill="none" stroke="#4eacd9" stroke-width="6" stroke-linecap="round"/><path d="M136 ' . aqm_n($yc(150) - 5) . 'q11-1 18 4" fill="none" stroke="#cdeefb" stroke-width="1.500"/>';
  $out .= aqm_text(112, 112, 'spring', 23) . aqm_text(560, 200, 'city', 23);
  // on the table in front
  return $out . aqm_tape(96, 414, 26) . aqm_scissors(230, 418, 8) . aqm_ruler(372, 402, 178, 4);
}

// ---------- Six steps ----------
function aqm_steps() {
  $W = 360; $H = 232;
  $s = [];
  // 1. Plan
  $plan = '<path d="M10 92q22-46 46-46 26 0 42 44 14 34 34 34 22 0 34-30 10-22 30-22h22" fill="none" stroke="#7d9a45" stroke-width="4" stroke-linecap="round"/><path d="M56 40L196 62" stroke="#3b9ccc" stroke-width="5" stroke-linecap="round"/><path d="M98 48v40M126 52v68M154 56v54" stroke="#a87643" stroke-width="4"/><path d="' . AQM_DROP . '" transform="translate(40 26)" fill="#3b9ccc"/><path d="M196 74v-24l12-9 12 9v24z" fill="#c4603a"/>';
  $s[1] = aqm_room($W, $H, 40) . aqm_sheet(62, 40, 232, 150, -4, $plan) . aqm_ruler(38, 198, 180, -3) . aqm_pencil(262, 126, 84, 38);
  // 2. The channel: we look into its open end
  $v = [176, -62]; $A = [66, 104]; $B = [84, 166]; $C = [134, 166]; $D = [152, 104];
  $to = fn($p, $t = 1) => [$p[0] + $v[0] * $t, $p[1] + $v[1] * $t];
  $lap = aqm_p($D);      // the wrap laps over the edge
  for ($i = 1; $i <= 9; $i++) { [$mx, $my] = $to($D, ($i - .5) / 9); [$qx, $qy] = $to($D, $i / 9); $lap .= 'Q' . aqm_n($mx - 1) . ' ' . aqm_n($my + ($i % 2 ? 17 : 9)) . ' ' . aqm_n($qx) . ' ' . aqm_n($qy); }
  $s[2] = aqm_room($W, $H, 128)
    . '<path d="' . aqm_p($B[0] + 6, $B[1] + 6, $C[0] + 10, $C[1] + 6, $C[0] + $v[0] + 18, $C[1] + $v[1] + 14, $C[0] + $v[0], $C[1] + $v[1]) . 'z" fill="#5a3a1c" opacity=".22"/>'
    . '<path d="' . aqm_p($A, $to($A), $to($D), $D) . 'z" fill="#cfe2ea"/><path d="' . aqm_p($B, $B[0] + $v[0] * .74, $B[1] + $v[1] * .74, $to($D), $D, $C) . 'z" fill="#a9c8d6"/><path d="' . aqm_p($A[0] + 8, $A[1] + 26, $A[0] + 8 + $v[0] * .9, $A[1] + 26 + $v[1] * .9, $B[0] + $v[0] * .74, $B[1] + $v[1] * .74, $B) . 'z" fill="#bfd8e3"/>'
    . '<path d="' . aqm_p($D, $to($D), $C[0] + $v[0], $C[1] + $v[1], $C) . 'z" fill="#c9975d"/><path d="' . aqm_p($D[0] - 4, $D[1] + 14, $D[0] - 4 + $v[0], $D[1] + 14 + $v[1]) . '" stroke="#b07d47" stroke-width="2"/>'
    . '<path d="' . $lap . 'l-2-5L' . aqm_n($D[0] - 2) . ' ' . ($D[1] - 5) . 'z" fill="#eaf5fa" stroke="#a9c9d8"/>'
    . '<path d="' . aqm_p($A, $B, $C, $D) . '" fill="none" stroke="#8f6233" stroke-width="7" stroke-linejoin="round"/><path d="' . aqm_p($A[0] + 5, $A[1] + 1, $B[0] + 4, $B[1] - 5, $C[0] - 4, $C[1] - 5, $D[0] - 5, $D[1] + 1) . '" fill="none" stroke="#eaf5fa" stroke-width="4" stroke-linejoin="round"/>'
    . '<path d="' . aqm_p($A[0] - 2, $A[1], $to($A)) . '" stroke="#8f6233" stroke-width="4"/>'
    . '<path d="' . aqm_p($D[0] + 60, $D[1] - 24, $D[0] + 82, $D[1] - 32, $C[0] + 82, $C[1] - 29, $C[0] + 60, $C[1] - 21) . 'z" fill="#f7ecc6" stroke="#cdb98a"/>'
    . aqm_tape(296, 176, 25) . '<g transform="translate(24 196) rotate(-6)"><rect width="92" height="22" rx="11" fill="#8fb9cc"/><rect x="6" y="3" width="80" height="7" rx="3.500" fill="#dff0f7"/><ellipse cx="90" cy="11" rx="6" ry="11" fill="#c9a06a"/><ellipse cx="90" cy="11" rx="3" ry="5.500" fill="#7a5433"/></g>';
  // 3. Supports: books, and arches cut out of a box
  $s[3] = aqm_room($W, $H, 176) . aqm_stack(30, 184, 92, 112, 1) . aqm_arches(146, 72, 326, 72, 176, 2, 20) . aqm_scissors(250, 194, -168, .95);
  // 4. The slope
  $s[4] = aqm_room($W, $H, 182) . aqm_stack(24, 190, 80, 92, 2) . aqm_stack(250, 190, 80, 70, 0)
    . '<path d="M46 81H338" stroke="#a8321a" stroke-width="2.200" stroke-dasharray="7 6"/>' . aqm_channel(46, 82, 312, 104)
    . aqm_size(48, 52, 312, 52, '1 foot (30 cm)', 180, 42) . aqm_size(332, 80, 332, 105, '', 0, 0) . aqm_text(178, 142, 'down ⅜ inch', 17, '#a8321a') . aqm_text(178, 162, '(1 cm)', 17, '#a8321a');
  // 5. One cup in, how much comes out?
  $s[5] = aqm_room($W, $H, 188) . aqm_tray(20, 194, 322) . aqm_stack(46, 179, 76, 64, 4)
    . aqm_glass(284, 179, 66, .74) . '<path d="M262 107C275 109 279 118 280 136" fill="none" stroke="#4eacd9" stroke-width="6" stroke-linecap="round"/><path d="M263 106C276 108 280 117 281 134" fill="none" stroke="#cdeefb" stroke-width="1.600"/>' . aqm_arches(140, 121, 246, 126, 179, 1, 16) . aqm_channel(62, 99, 264, 110, ['water' => [.05, 1], 'tape' => [.5]])
    . '<path d="M92 47q6 18 3 46" fill="none" stroke="#4eacd9" stroke-width="8" stroke-linecap="round"/><path d="M91 48q6 18 3 44" fill="none" stroke="#cdeefb" stroke-width="2"/>' . '<clipPath id="jug"><path d="' . aqm_p(41, 10, 91, 10, 86, 72, 46, 72) . 'z" transform="rotate(62 66 41)"/></clipPath><path d="M20 38h80v60H20z" fill="#58b2dc" clip-path="url(#jug)"/>' . aqm_glass(66, 72, 62, 0, 62);
  // 6. Change one thing, then measure again
  $bars = aqm_text(16, 26, 'How much arrived?', 15, '#23396b', 'start');
  foreach ([['1', 58, ''], ['2', 96, ''], ['3', 142, '★']] as $i => [$n, $w, $star]) $bars .= aqm_text(22, 57 + $i * 32, $n, 17, '#3a2413') . '<path d="M36 ' . (41 + $i * 32) . 'h' . $w . 'v20h-' . $w . 'z" fill="' . ($star ? '#2f8545' : '#58b2dc') . '"/>' . ($star ? '<text x="' . (52 + $w) . '" y="' . (60 + $i * 32) . '" fill="#f2b52b" stroke="#7a5310" stroke-width="1" font-size="24" text-anchor="middle">★</text>' : '');
  $s[6] = aqm_room($W, $H, 40) . '<g transform="translate(66 34) rotate(3)"><rect x="-12" y="-12" width="236" height="182" rx="9" fill="#9b6a3a"/><rect x="66" y="-24" width="80" height="22" rx="7" fill="#aab3bd"/></g>' . aqm_sheet(66, 36, 212, 148, 3, $bars) . aqm_pencil(268, 158, 80, 24);
  return $s;
}
// What you need: name, what is drawn (150 x 104).
function aqm_needs() {
  $box = fn($in) => '<svg xmlns="http://www.w3.org/2000/svg" width="150" height="104" viewBox="0 0 150 104">' . $in . '</svg>';
  return [
    'card' => $box('<path d="M14 82L30 30h100l-8 52z" fill="#c9975d"/><path d="M22 74L36 22h100l-8 52z" fill="#d9ad74"/><path d="M36 22h100l-1 5H35z" fill="#edcf9d"/><path d="M52 27l-9 46M78 27l-6 46M104 27l-3 46" stroke="#b98a55" stroke-width="2" stroke-dasharray="6 5"/>'),
    'wrap' => $box('<path d="M30 40h88v34q-16 8-30 4t-30 5-28-1z" fill="#d6e9f1"/><path d="M40 46l8 30M62 46l4 34M86 46l-3 32M104 46l2 26" stroke="#a9c9d8" stroke-width="2"/><rect x="22" y="22" width="106" height="28" rx="14" fill="#8fb9cc"/><rect x="30" y="26" width="90" height="8" rx="4" fill="#e6f4fa"/><ellipse cx="126" cy="36" rx="8" ry="14" fill="#c9a06a"/><ellipse cx="126" cy="36" rx="4" ry="7" fill="#7a5433"/>'),
    'tape' => $box(aqm_tape(46, 38, 28) . aqm_scissors(84, 68, -14, .82)),
    'books' => $box(aqm_books(26, 92, [[96, 25, '#c0533a', 0], [88, 23, '#3f7d8c', 5], [92, 26, '#d79a2b', -1]])),
    'cups' => $box(aqm_cup(48, 92, 70) . aqm_glass(108, 92, 58, .66)),
    'tray' => $box('<path d="M14 58h122l-9 24q-2 6-8 6H31q-6 0-8-6z" fill="#4f93bd"/><path d="M10 52h130q5 0 5 5t-5 5H10q-5 0-5-5t5-5z" fill="#86c1e2"/><path d="' . AQM_DROP . '" transform="translate(52 28) scale(1.200)" fill="#4eacd9"/><path d="' . AQM_DROP . '" transform="translate(84 34) scale(.9)" fill="#4eacd9"/>'),
  ];
}

// ---------- The engineer's level (chorobates): a long table, strings with weights, water in a groove on top ----------
function aqm_level($wide = false) {
  $leg = fn($x) => '<path d="M' . ($x - 6) . ' 60h12v96h-12z" fill="#a9713f"/><path d="M' . ($x + 2) . ' 60h4v96h-4z" fill="#7d4f28"/><path d="M' . ($x - 11) . ' 154h22v7h-22z" fill="#7d4f28"/>';
  $string = fn($x) => '<path d="M' . $x . ' 62v66" stroke="#fff" stroke-width="3.400"/><path d="M' . $x . ' 62v66" stroke="#3a2413" stroke-width="1.700"/><path d="M' . ($x - 5) . ' 126h10l-5 15z" fill="#5e6670" stroke="#2d333a" stroke-width="1"/>';
  return '<ellipse cx="130" cy="163" rx="118" ry="7" fill="#5a3a1c" opacity=".2"/>' . $leg(34) . $leg(226)
    . '<path d="M40 128L78 62M220 128L182 62" stroke="#a9713f" stroke-width="8"/><path d="M12 44h236v20H12z" fill="#c78d53"/><path d="M12 58h236v6H12z" fill="#8f5d30"/><path d="M12 44h236v4H12z" fill="#e6b67d"/>'
    . '<path d="M82 36h96v13H82z" fill="#8f5d30"/><path d="M86 39h88v9H86z" fill="#4eacd9"/><path d="M86 39h88" stroke="#d6f1fb" stroke-width="2.400"/>' . $string(58) . $string(202) . '<path d="M50 104h16M194 104h16" stroke="#c8372d" stroke-width="3"/>';
}

$svg = fn($w, $h, $in) => '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">' . $in . '</svg>';
race_write('model', $svg(640, 456, aqm_model()), 'aqueduct');
foreach (aqm_steps() as $n => $in) race_write("step-$n", $svg(360, 232, $in), 'aqueduct');
foreach (aqm_needs() as $name => $in) race_write("need-$name", $in, 'aqueduct');
race_write('level', $svg(260, 180, aqm_level()), 'aqueduct');
unset($svg, $in, $n, $name);

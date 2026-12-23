<?php
// ---------- Roman mosaics: what the mosaic maker (/play/mosaic/, mosaicpage.php) and its printables are made of ----------
// The floors are laid by tools/make-mosaics.py: every tile of every picture and border is in public/data/mosaic/{name}.json,
// and a small picture of each in public/assets/mosaic/. Here are their names, the stones, and the pages to print.

// letter in the files => [name, color, where Romans got it (ASPROM: Romano-British mosaics; Getty: Roman Mosaics)]
const MOSAIC_STONES = [
  'w' => ['White', '#f3eee1', 'White: hard chalk.'],
  'c' => ['Cream', '#dcc797', 'Cream: hard chalk.'],
  'y' => ['Yellow', '#dba63f', 'Yellow: sandstone.'],
  'o' => ['Orange', '#c9743a', 'Orange: glass. No stone nearby had this color.'],
  'r' => ['Red', '#a93c2c', 'Red: broken pots and roof tiles.'],
  'p' => ['Plum', '#7a3b45', 'Plum: old red sandstone.'],
  'n' => ['Brown', '#80593a', 'Brown: limestone.'],
  'g' => ['Gray', '#a29d94', 'Gray: limestone.'],
  'b' => ['Blue', '#31496a', 'Dark blue: Purbeck marble, from the south of England.'],
  'a' => ['Sky', '#5b9ab4', 'Sky blue: glass. It is hard to find in nature.'],
  'e' => ['Green', '#55835a', 'Green: glass. It is hard to find in nature.'],
  'k' => ['Black', '#2c2b2e', 'Black: shale, a dark soft stone.'],
];
const MOSAIC_PICTURES = ['dolphin' => 'Dolphin', 'dog' => 'Guard dog', 'horse' => 'Horse', 'rooster' => 'Rooster', 'elephant' => 'Elephant', 'peacock' => 'Peacock', 'ship' => 'Ship', 'bread' => 'Bread and fish',
  'cup' => 'Cup with two handles', 'flower' => 'Flower', 'star' => 'Star', 'knot' => 'Solomon\'s knot', 'swirl' => 'Swirl', 'cubes' => 'Cubes', 'rows' => 'Empty, in rows', 'rings' => 'Empty, in rings'];
const MOSAIC_BORDERS = ['rope' => 'Rope', 'waves' => 'Waves', 'key' => 'Greek key', 'ivy' => 'Ivy', 'checks' => 'Checks', 'steps' => 'Steps', 'bands' => 'Bands', 'blank' => 'Empty border'];
const MOSAIC_FIRST = 'dolphin-rope';   // what the maker shows first

// All tiles of a layout: [[color, [[x, y], ...]], ...]. The same as in public/js/mosaic.js.
function mosaic_tiles($name, $dx = 0, $dy = 0) {
  $d = json_decode(file_get_contents(PUB . "/data/mosaic/$name.json"), true);
  $s = $d['p']; $at = 0; $out = [];
  $num = fn($i) => ($c = ord($s[$i])) - ($c > 92 ? 36 : 35);
  foreach (str_split($d['c']) as $c) {
    $n = (int) $s[$at]; $x = $num($at + 1) * 91 + $num($at + 2); $y = $num($at + 3) * 91 + $num($at + 4); $at += 5;
    $p = [[$x * .6 + $dx, $y * .6 + $dy]];
    for ($k = 1; $k < $n; $k++) { $x += $num($at) - 45; $y += $num($at + 1) - 45; $at += 2; $p[] = [$x * .6 + $dx, $y * .6 + $dy]; }
    $out[] = [$c, $p];
  }
  return $out;
}

// Tiles as one path for each color.
function mosaic_path($tiles, $keep = null) {
  $paths = []; $r = fn($v) => rtrim(rtrim(sprintf('%.1f', $v), '0'), '.');
  foreach ($tiles as [$c, $p]) {
    if ($keep && !$keep($p)) continue;
    $d = ''; [$x, $y] = [round($p[0][0], 1), round($p[0][1], 1)]; $d .= 'M' . $r($x) . ' ' . $r($y) . 'l';
    foreach (array_slice($p, 1) as [$a, $b]) { $a = round($a, 1); $b = round($b, 1); $d .= $r($a - $x) . ' ' . $r($b - $y) . ' '; $x = $a; $y = $b; }
    $paths[$c] = ($paths[$c] ?? '') . rtrim($d) . 'z';
  }
  $out = ''; foreach ($paths as $c => $d) $out .= '<path fill="' . ($c === '.' ? '#c9bfaa' : MOSAIC_STONES[$c][1]) . '" d="' . str_replace(' -', '-', $d) . '"/>';
  return $out;
}
// A whole floor in lines, to color in: thin ones around every tile, and a darker one where one color ends and the next begins (the same as lines() in public/js/mosaic.js).
function mosaic_lines($m, $b) {
  $tiles = [...mosaic_tiles($b), ...mosaic_tiles($m, 182, 182)]; $cells = []; $rank = array_flip([...array_keys(MOSAIC_STONES), '.']); $thin = $dark = '';
  foreach ($tiles as $i => [, $p]) {
    [$xs, $ys] = [array_column($p, 0), array_column($p, 1)];
    for ($r = intdiv((int) min($ys), 26); $r <= intdiv((int) max($ys), 26); $r++) for ($c = intdiv((int) min($xs), 26); $c <= intdiv((int) max($xs), 26); $c++) $cells[$r * 100 + $c][] = $i;
    [$x, $y] = array_map('intval', array_map('round', $p[0])); $thin .= "M$x {$y}l";
    foreach (array_slice($p, 1) as $q) { [$a, $d] = array_map('intval', array_map('round', $q)); $thin .= ($a - $x) . ' ' . ($d - $y) . ' '; [$x, $y] = [$a, $d]; }
    $thin = rtrim($thin) . 'z';
  }
  $find = function ($x, $y) use ($tiles, $cells) {
    foreach ($cells[intdiv((int) $y, 26) * 100 + intdiv((int) $x, 26)] ?? [] as $i) {
      $p = $tiles[$i][1]; $on = false;
      for ($k = 0, $j = count($p) - 1; $k < count($p); $j = $k++) if (($p[$k][1] > $y) !== ($p[$j][1] > $y) && $x < ($p[$j][0] - $p[$k][0]) * ($y - $p[$k][1]) / ($p[$j][1] - $p[$k][1]) + $p[$k][0]) $on = !$on;
      if ($on) return $i;
    }
    return -1;
  };
  foreach ($tiles as $i => [$c, $p]) {
    $n = count($p); $x = array_sum(array_column($p, 0)) / $n; $y = array_sum(array_column($p, 1)) / $n;
    foreach ($p as $k => [$ax, $ay]) {
      [$bx, $by] = $p[($k + 1) % $n]; $l = hypot($bx - $ax, $by - $ay) ?: 1; $mx = ($ax + $bx) / 2; $my = ($ay + $by) / 2; $nx = ($by - $ay) / $l; $ny = ($ax - $bx) / $l;
      if (($mx - $x) * $nx + ($my - $y) * $ny < 0) { $nx = -$nx; $ny = -$ny; }
      for ($far = 3; $far < 10 && ($next = $find($mx + $nx * $far, $my + $ny * $far)) < 0; $far += 2);
      if ($next >= 0 && $next !== $i && $rank[$tiles[$next][0]] < $rank[$c]) $dark .= 'M' . round($ax) . ' ' . round($ay) . 'L' . round($bx) . ' ' . round($by);
    }
  }
  return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-3 -3 1020 1020"><g fill="none" stroke-linejoin="round" stroke-linecap="round"><path fill="#fff" stroke="#8d8475" stroke-width="1.200" d="' . str_replace(' -', '-', $thin) . '"/>'
    . '<path stroke="#2f2a22" stroke-width="3" d="' . $dark . ($m === 'rows' ? 'M182 182H832V832H182Z' : '') . '"/><path stroke="#2f2a22" stroke-width="5" d="M0 0H1014V1014H0Z"/></g></svg>';
}

// The layers of a floor, cut open: every layer ends a little earlier than the one under it.
function mosaic_cutaway($lines, $nums) {
  mt_srand(11);
  $U = 47; $cx = 396; $cy = 262; $Y = 8; $c = .866 * $U; $s = .5 * $U; $f = fn($v) => rtrim(rtrim(sprintf('%.2f', $v), '0'), '.');
  $rnd = fn($a, $b) => $a + ($b - $a) * mt_rand() / mt_getrandmax();
  // [how far it goes, how thick, top, front, side]
  $layers = [[13.6, .9, '#94744d', '#74593a', '#836543'], [11.3, 1.25, '#9c9284', '#7d7466', '#8c8274'], [9, 1.5, '#d3c6ac', '#b5a789', '#c4b799'], [6.7, .85, '#e2ab8e', '#bf8467', '#d1977a'], [5.3, .22, '#f6f0e2', '#d6ccb6', '#e6dcc8']];
  $svg = ''; $z = 0;
  foreach ($layers as $i => [$X, $h, $top, $front, $side]) {
    $z2 = $z + $h; $next = $layers[$i + 1][0] ?? 4.72;
    $T = 'matrix(' . implode(' ', array_map($f, [$c, $s, -$c, $s, $cx, $cy - $z2 * $U])) . ')';
    $F = 'matrix(' . implode(' ', array_map($f, [$c, $s, 0, -$U, $cx - $Y * $c, $cy + $Y * $s - $z * $U])) . ')';
    $S = 'matrix(' . implode(' ', array_map($f, [-$c, $s, 0, -$U, $cx + $X * $c, $cy + $X * $s - $z * $U])) . ')';
    $t = '<path d="M' . ($next - .3) . ' 0H' . $X . 'V' . $Y . 'H' . ($next - .3) . 'Z" fill="' . $top . '"/>'; $fr = '<path d="M0 0H' . $X . 'V' . $h . 'H0Z" fill="' . $front . '"/>'; $sd = '<path d="M0 0H' . $Y . 'V' . $h . 'H0Z" fill="' . $side . '"/>';
    if ($i === 0) {
      for ($k = 0; $k < 46; $k++) $t .= '<circle cx="' . $f($rnd($next, $X - .1)) . '" cy="' . $f($rnd(.1, $Y - .1)) . '" r="' . $f($rnd(.03, .08)) . '" fill="' . ['#7f6240', '#a98a62'][$k % 2] . '"/>';
    } elseif ($i === 1) {   // stones that fill a hand
      for ($y = 0; $y < 10; $y++) for ($x = 0; $x < 3; $x++) { $px = $next + .42 + $x * .8 + ($y % 2) * .16 - .1; $py = .42 + $y * .795; $w = $rnd(.33, .4); $v = $rnd(.31, .38); $a = (int) $rnd(-25, 25);
        $t .= '<g transform="translate(' . $f($px) . ' ' . $f($py) . ') rotate(' . $a . ')"><ellipse rx="' . $f($w) . '" ry="' . $f($v) . '" fill="#6f675b"/><ellipse cx="-.03" cy="-.03" rx="' . $f($w - .05) . '" ry="' . $f($v - .05) . '" fill="' . ['#b3a999', '#a59b8b', '#bdb4a5', '#aaa294'][($x + $y * 3) % 4] . '"/></g>'; }
      foreach ([[$X, 'fr', ['#978d7e', '#8b8172', '#a0978a']], [$Y, 'sd', ['#a89e8f', '#9b9182', '#b1a899']]] as [$len, $to, $tint]) for ($x = .1, $k = 0; $x < $len - .3; $x += $w + .06, $k++) { $w = min($rnd(.7, .95), $len - $x - .05);
        $$to .= '<ellipse cx="' . $f($x + $w / 2) . '" cy="' . $f($h * .48 + $rnd(-.06, .06)) . '" rx="' . $f($w / 2) . '" ry="' . $f($h * .4) . '" fill="' . $tint[$k % 3] . '" stroke="#5f574c" stroke-width=".05"/>'; }
    } elseif ($i === 2) {   // broken stone in lime
      foreach ([['t', $next, $X, 0, $Y, 90], ['fr', 0, $X, 0, $h, 96], ['sd', 0, $Y, 0, $h, 74]] as [$to, $x0, $x1, $y0, $y1, $n]) for ($k = 0; $k < $n; $k++) { $r = $rnd(.08, .19); $x = $rnd($x0 + $r, $x1 - $r); $y = $rnd($y0 + $r, $y1 - $r); $p = '';
        for ($a = 0; $a < 5; $a++) { $q = $a * 1.2566 + $rnd(-.3, .3); $p .= ($a ? 'L' : 'M') . $f($x + cos($q) * $r) . ' ' . $f($y + sin($q) * $r); }
        $$to .= '<path d="' . $p . 'Z" fill="' . ['#a99d88', '#8f8474', '#e8dfcb', '#b9886c'][$k % 4] . '"/>'; }
    } elseif ($i === 3) {   // crushed tile in lime
      foreach ([['t', $next, $X, 0, $Y, 90], ['fr', 0, $X, 0, $h, 80], ['sd', 0, $Y, 0, $h, 60]] as [$to, $x0, $x1, $y0, $y1, $n]) for ($k = 0; $k < $n; $k++) $$to .= '<circle cx="' . $f($rnd($x0 + .08, $x1 - .08)) . '" cy="' . $f($rnd($y0 + .06, $y1 - .06)) . '" r="' . $f($rnd(.025, .07)) . '" fill="' . ['#b5563a', '#9f4630', '#f4d9c8'][$k % 3] . '"/>';
    }
    $svg .= '<g transform="' . $F . '">' . $fr . '</g><g transform="' . $S . '">' . $sd . '</g><g transform="' . $T . '">' . $t . '</g>';
    $z = $z2;
  }
  // the tiles: a part of a floor with a rope border, .3 thick
  $h = .24; $X = 4.72; $k = $Y / 520; $zt = $z + $h;
  $svg .= '<g transform="matrix(' . implode(' ', array_map($f, [$c, $s, 0, -$U, $cx - $Y * $c, $cy + $Y * $s - $z * $U])) . ')"><path d="M0 0H' . $X . 'V' . $h . 'H0Z" fill="#8c8069"/>'; for ($x = .01; $x < $X - .05; $x += .262) $svg .= '<path d="M' . $f($x) . ' .02h.235v' . $f($h - .03) . 'h-.235z" fill="' . ['#2c2b2e', '#39373b'][(int) round($x * 100) % 2] . '"/>';
  $svg .= '</g><g transform="matrix(' . implode(' ', array_map($f, [-$c, $s, 0, -$U, $cx + $X * $c, $cy + $X * $s - $z * $U])) . ')"><path d="M0 0H' . $Y . 'V' . $h . 'H0Z" fill="#a89b80"/>'; for ($y = .01; $y < $Y - .05; $y += .275) $svg .= '<path d="M' . $f($y) . ' .02h.248v' . $f($h - .03) . 'h-.248z" fill="#dcd4c2"/>';
  $svg .= '</g><g transform="matrix(' . implode(' ', array_map($f, [$c * $k, $s * $k, -$c * $k, $s * $k, $cx, $cy - $zt * $U])) . ')"><path d="M0 0H' . $f($X / $k) . 'V520H0Z" fill="#b9ad97"/><g transform="translate(0 -198)">'
    . mosaic_path(mosaic_tiles('rope'), fn($p) => min(array_column($p, 1)) >= 198 && max(array_column($p, 1)) <= 718 && max(array_column($p, 0)) <= 200)
    . mosaic_path(mosaic_tiles('dog', 182, 182), fn($p) => min(array_column($p, 1)) >= 198 && max(array_column($p, 1)) <= 718 && max(array_column($p, 0)) <= $X / $k) . '</g></g>';
  // the tools, as big as they really are beside a floor half a yard thick
  $at = fn($x, $y, $z) => [$cx + ($x - $y) * $c, $cy + ($x + $y) * $s - $z * $U];
  $poly = function ($pts, $fill) use ($at, $f) { $d = ''; foreach ($pts as $i => $q) { [$a, $b] = $at(...$q); $d .= ($i ? 'L' : 'M') . $f($a) . ' ' . $f($b); } return '<path d="' . $d . 'Z" fill="' . $fill . '"/>'; };
  $box = fn($x, $y, $z, $w, $d, $h, $col) => $poly([[$x, $y, $z + $h], [$x + $w, $y, $z + $h], [$x + $w, $y + $d, $z + $h], [$x, $y + $d, $z + $h]], $col[0]) . $poly([[$x, $y + $d, $z + $h], [$x + $w, $y + $d, $z + $h], [$x + $w, $y + $d, $z], [$x, $y + $d, $z]], $col[1]) . $poly([[$x + $w, $y, $z + $h], [$x + $w, $y + $d, $z + $h], [$x + $w, $y + $d, $z], [$x + $w, $y, $z]], $col[2]);
  $up = fn($x, $z) => 'matrix(' . implode(' ', array_map($f, [-$c, $s, 0, -$U, $cx + $x * $c, $cy + $x * $s - $z * $U])) . ')';     // standing along the edge of the tiles
  $flat = fn($z) => 'matrix(' . implode(' ', array_map($f, [$c, $s, -$c, $s, $cx, $cy - $z * $U])) . ')';
  $zt = $z + $h; $e = $layers[0][1];
  // a level: when the string hangs on the mark, the floor is flat
  $svg .= '<g transform="' . $flat($zt) . '"><path d="M3.9 .5L4.1 3.9" stroke="#3a2c18" stroke-opacity=".25" stroke-width=".3" stroke-linecap="round"/></g><g transform="' . $up(3.7, $zt) . '" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M.5 .1L2.15 2.9L3.8 .1M1.05 1H3.25" stroke="#4d3218" stroke-width=".36"/><path d="M.5 .1L2.15 2.9L3.8 .1M1.05 1H3.25" stroke="#b98546" stroke-width=".23"/><path d="M2.15 .88V1.12" stroke="#4d3218" stroke-width=".06"/><path d="M2.15 2.75V.78" stroke="#f7f1e2" stroke-width=".05"/><path d="M2.15 .8L2.02 .5L2.15 .3L2.28 .5Z" fill="#6d747c" stroke="#33383e" stroke-width=".05"/></g>';
  // a stone to rub the floor smooth
  $svg .= $box(.7, 5.9, $zt, 1.15, .85, .42, ['#cfc7b8', '#978e7e', '#aea595']);
  // rods of stone, cubes cut from them, and the hammer
  foreach ([[11.75, 1.0, '#f1ead8', '#c9c0aa', '#dcd4c0'], [12.2, 1.25, '#b0553f', '#7c2f20', '#95402d'], [12.65, .9, '#4b6788', '#28405c', '#38526f']] as [$x, $y, $a, $b, $g]) $svg .= $box($x, $y, $e, .3, 1.9, .3, [$a, $b, $g]);
  foreach ([[11.8, 3.5, 0], [12.25, 3.75, 1], [12.75, 3.45, 2], [12.0, 4.15, 2], [12.6, 4.2, 0], [13.05, 3.95, 1]] as [$x, $y, $n]) $svg .= $box($x, $y, $e, .28, .28, .28, [['#f1ead8', '#c9c0aa', '#dcd4c0'], ['#b0553f', '#7c2f20', '#95402d'], ['#4b6788', '#28405c', '#38526f']][$n]);
  $svg .= '<g transform="' . $flat($e + .12) . '" stroke-linecap="round" stroke-linejoin="round"><path d="M11.72 6.72L13.2 5.0" stroke="#4d3218" stroke-width=".3"/><path d="M11.72 6.72L13.2 5.0" stroke="#b98546" stroke-width=".18"/><path d="M12.45 4.62Q13.1 4.75 13.35 5.0Q13.55 5.4 13.42 5.98Q13.3 5.4 13.05 5.18Q12.85 4.95 12.45 4.62Z" fill="#7d858d" stroke="#33383e" stroke-width=".07"/></g>';
  return '<svg viewBox="34 -8 948 800" role="group" aria-label="A mosaic floor, cut open: tiles on top, then fine mortar, crushed tile with lime, broken stone with lime, and big stones at the bottom.">' . $svg . $lines . $nums . '</svg>';
}

// ---------- For tiles, cards and buttons on other pages ----------
function mosaic_img($id, $lazy = true) { return '<img src="/assets/mosaic/' . $id . '-160.webp" width="160" height="160" alt="" decoding="async"' . ($lazy ? ' loading="lazy"' : '') . '>'; }
function mosaic_trio($lazy = true) { return mosaic_img('knot', $lazy) . mosaic_img('dolphin', $lazy) . mosaic_img('star', $lazy); }
$mosaicGo = '<a class="btn btn-sm" href="/play/mosaic/"><span class="b-long">Lay a mosaic floor</span><span class="b-short">Mosaic</span></a> ';
foreach (['villa', 'domus', 'public-baths'] as $s) $PLACE_EXTRAS["roman/$s"] = ['go' => $mosaicGo];
$PLACE_EXTRAS['roman/villa']['top'] = '<div class="wrap race-band-wrap"><a class="arms-band mosaic-band" href="/play/mosaic/"><span class="arms-band-text"><b>Make your own Roman mosaic</b><span>A rich family walked on pictures made of small stones. What goes on your floor?</span><span class="btn">Lay my floor</span></span>'
  . '<span class="arms-band-row">' . implode('', array_map('mosaic_img', ['peacock', 'swirl', 'dolphin', 'cubes', 'ship'])) . '</span></a></div>';

// ---------- Three pages to print (classroom.php) ----------
// Small floors of square tiles: # black, + gray, . white. The answer key is made from them, so it is always right.
const MOSAIC_HALVES = [   // [name, how it is mirrored: across, down or both, the part that is laid]
  'cup' => ['A cup with two handles', 'across', ['........', '.#######', '#.#+++++', '#.#+++++', '#.#+++++', '##.#++++', '.###++++', '....#+++', '.....###', '.......#', '.......#', '......##', '....####', '........']],
  'tortoise' => ['A tortoise', 'down', ['................', '..##........##..', '..#+#.####.#+#..', '...#+#++++#+#...', '....#+.++.+#....', '.###+++##+++#...', '#++#+.+##+.+##..']],
  'diamond' => ['A diamond in a square', 'both', ['########', '#......#', '#.++..#+', '#.++.#++', '#...#+++', '#..#++..', '#.#++.##', '##+++.##']],
];
const MOSAIC_LINES = [   // small floors with 1, 4, 0 and 2 lines of symmetry
  ['............', '..##....##..', '.####..####.', '.##########.', '.##########.', '.##########.', '..########..', '...######...', '....####....', '.....##.....', '............', '............'],
  ['############', '#....##....#', '#.+.####.+.#', '#..#++++#..#', '#.#++..++#.#', '###+....+###', '###+....+###', '#.#++..++#.#', '#..#++++#..#', '#.+.####.+.#', '#....##....#', '############'],
  ['............', '..####......', '.##.##......', '######....##', '..####..###.', '..#########.', '.##+++++###.', '.##++++####.', '..#########.', '...######...', '++++++++++++', '............'],
  ['############', '#..........#', '#..........#', '#....##....#', '#..##++##..#', '###++++++###', '###++++++###', '#..##++##..#', '#....##....#', '#..........#', '#..........#', '############'],
];
function mosaic_mirror($rows, $how) {
  if ($how !== 'down') $rows = array_map(fn($r) => $r . strrev($r), $rows);
  return $how === 'across' ? $rows : [...$rows, ...array_reverse($rows)];
}
// How many lines of symmetry a small floor has: upright, level and the two slanted ones.
function mosaic_symmetry($rows) {
  $n = count($rows); $turn = array_map(fn($i) => implode('', array_column(array_map('str_split', $rows), $i)), range(0, $n - 1));
  return ($rows === array_map('strrev', $rows)) + ($rows === array_reverse($rows)) + ($rows === $turn) + ($rows === array_reverse(array_map('strrev', $turn)));
}
// A floor of square tiles as a drawing. $lines: where the mirrors stand, 'across', 'down' or 'both'. $w, $h: how many tiles, when the rows are only a part of them.
function mosaic_grid($rows, $lines = '', $w = 0, $h = 0) {
  $w = $w ?: strlen($rows[0]); $h = $h ?: count($rows); $d = ['#' => '', '+' => ''];
  foreach ($rows as $y => $r) foreach (str_split($r) as $x => $c) if ($c !== '.') $d[$c] .= 'M' . $x * 10 . ' ' . $y * 10 . 'h10v10h-10z';
  $net = ''; for ($x = 0; $x <= $w; $x++) $net .= 'M' . $x * 10 . ' 0V' . $h * 10; for ($y = 0; $y <= $h; $y++) $net .= 'M0 ' . $y * 10 . 'H' . $w * 10;
  $m = ($lines === 'across' || $lines === 'both' ? 'M' . $w * 5 . ' -7V' . ($h * 10 + 7) : '') . ($lines === 'down' || $lines === 'both' ? 'M-7 ' . $h * 5 . 'H' . ($w * 10 + 7) : '');
  return '<svg viewBox="-8 -8 ' . ($w * 10 + 16) . ' ' . ($h * 10 + 16) . '" aria-hidden="true"><path d="' . $d['+'] . '" fill="#b3b3b3"/><path d="' . $d['#'] . '" fill="#2b2b2b"/><path d="' . $net . '" fill="none" stroke="#8d8d8d" stroke-width=".7"/>'
    . ($m ? '<path d="' . $m . '" fill="none" stroke="#fff" stroke-width="3.500"/><path d="' . $m . '" fill="none" stroke="#111" stroke-width="1.800" stroke-dasharray="6 3.500"/>' : '') . '</svg>';
}
// The four borders that are made of square tiles, a piece of each, in grays: to copy onto the empty floor.
function mosaic_strips() {
  $gray = ['w' => '#fff', 'c' => '#fff', 'y' => '#cfcfcf', 'r' => '#8c8c8c', 'k' => '#2b2b2b', 'b' => '#2b2b2b', 'e' => '#8c8c8c']; $out = '';
  foreach (['key', 'checks', 'steps', 'bands'] as $id) {
    $d = '';
    foreach (mosaic_tiles($id, -260, 0) as [$c, $p]) { $x = min(array_column($p, 0)); $y = min(array_column($p, 1)); if ($x > -5 && $x < 15 * 26 && $y < 180) $d .= '<path d="M' . round($x) . ' ' . round($y) . 'h26v26h-26z" fill="' . $gray[$c] . '"/>'; }
    $out .= '<li><svg viewBox="-2 -2 420 186" aria-hidden="true"><g stroke="#8d8d8d" stroke-width="2">' . $d . '</g></svg><b>' . MOSAIC_BORDERS[$id] . '</b></li>';
  }
  return $out;
}
function mosaic_sheets($nameLine) {
  // the lines of two floors: the dolphin to color, and one with nothing on it
  file_put_contents(PUB . '/assets/mosaic/lines-dolphin.svg', mosaic_lines('dolphin', 'waves'));
  file_put_contents(PUB . '/assets/mosaic/lines-empty.svg', mosaic_lines('rows', 'blank'));
  $stones = ''; foreach (['White' => 'chalk', 'Yellow' => 'sandstone', 'Red' => 'broken pots', 'Brown' => 'limestone', 'Blue' => 'marble', 'Green' => 'glass', 'Black' => 'shale'] as $n => $from) $stones .= '<li><i></i><b>' . $n . '</b>' . $from . '</li>';
  $img = fn($id) => '<img class="mos-floor" src="/assets/mosaic/lines-' . $id . '.svg" width="1020" height="1020" alt="">';
  $task = $keys = ''; $n = 0;
  foreach (MOSAIC_HALVES as [$name, $how, $rows]) {
    $all = mosaic_mirror($rows, $how); $n++;
    $task .= '<li>' . mosaic_grid($rows, $how, strlen($all[0]), count($all)) . '<b>' . $n . '. ' . $name . '</b></li>';
    $keys .= '<li>' . mosaic_grid($all, $how) . '<b>' . $n . '. ' . $name . '</b></li>';
  }
  $small = $smallKey = '';
  foreach (MOSAIC_LINES as $k => $rows) {
    if (count(array_filter($rows, fn($r) => strlen($r) !== 12)) || count($rows) !== 12 || mosaic_symmetry($rows) !== [1, 4, 0, 2][$k]) fwrite(STDERR, "mosaic-symmetry: floor $k is not what the answer key says\n");
    $small .= '<li>' . mosaic_grid($rows) . '<span></span></li>'; $smallKey .= '<li>' . mosaic_grid($rows) . '<b>' . mosaic_symmetry($rows) . '</b></li>';
  }
  return [
    ['roman-mosaic-template', 'Roman mosaics', 'Roman mosaic to color', 'Roman mosaic template: a dolphin floor to color, free printable',
      'A free Roman mosaic to print and color: a dolphin inside a border of waves, more than 3,000 tiles in all, with the stones the Romans used for each color. One page.',
      'K-8', '30 minutes',
      $nameLine . '<h2>Color a Roman floor</h2><p class="sheet-do">Every small shape is one stone. The dark lines show where a new color can begin.</p><div class="mos">' . $img('dolphin')
        . '<h3>Where the Romans got their colors</h3><ul class="mos-stones">' . $stones . '</ul></div>', ''],
    ['blank-mosaic-template', 'Roman mosaics', 'Blank mosaic template', 'Blank Roman mosaic template: design your own, free printable',
      'A free blank mosaic grid to print: 39 rows of 39 tiles, with room for a picture in the middle and a border around it, and four Roman border patterns to copy.',
      '2-8', '1 class period',
      $nameLine . '<h2>Design your own Roman mosaic</h2><p class="sheet-do">Color one tile at a time: a border first, then a picture or a pattern in the middle.</p><div class="mos">' . $img('empty')
        . '<h3>Four Roman borders to copy</h3><ul class="mos-strips">' . mosaic_strips() . '</ul></div>', ''],
    ['mosaic-symmetry', 'Roman mosaics', 'Finish the mosaic', 'Symmetry worksheet: finish the Roman mosaic, with answer key',
      'A free symmetry worksheet with Roman mosaics: finish a cup, a tortoise and a diamond with a mirror line, make a floor of your own and count lines of symmetry. With an answer key.',
      '3-5', '25 minutes',
      $nameLine . '<h2>Finish the mosaic</h2><p class="sheet-do">The dashed line is a mirror. Color the empty tiles, so that both sides match.</p><div class="mos"><ul class="mos-tasks">' . $task
        . '<li>' . mosaic_grid(['.'], 'both', 16, 16) . '<b>4. Your own: start with one corner</b></li></ul>'
        . '<h3>5. How many lines of symmetry does each floor have?</h3><ol class="mos-small">' . $small . '</ol></div>',
      '<h2>Answer key: finish the mosaic</h2><div class="mos"><ul class="mos-tasks mos-keys">' . $keys . '</ul><h3>5. Lines of symmetry</h3><ol class="mos-small">' . $smallKey . '</ol></div>'],
  ];
}

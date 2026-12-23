<?php
// The streets of the seven world maps, alive: people and vehicles go along the two streets at the front of the city, where
// no building hides them, and some people turn into the streets behind.
// Everyone has a way of their own that comes back to where it began, and one timetable for all of them, so nobody walks in
// front of a wheel. street_life() works out where everyone is when the page opens (that is the still map) and how they go
// on from there; public/js/streets.js moves them. Included from build.php.
//
// Places are points of the map's grid, 6 x 6 blocks of buildings: whole numbers are the middle of a street, (0, 0) is the
// back corner, (0, 6) the left one, (6, 0) the right one and (6, 6) the front one.

// The pause button of everything that moves, here and on the home page (.life-stop).
const LIFE_ICON = '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="i-pause" d="M8.5 5.5v13M15.5 5.5v13"/><path class="i-play" d="M8 5.2v13.6l11-6.8z"/></svg>';

// The button that turns day into night, on the home page, on the world maps and in the City Builder: a moon by day, a sun at night.
const NIGHT_ICON = '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="i-moon" d="M20 14.2A8.4 8.4 0 0 1 9.8 4a8.4 8.4 0 1 0 10.2 10.2z"/><path class="i-sun" d="M12 7.6a4.4 4.4 0 1 0 0 8.8 4.4 4.4 0 0 0 0-8.8zM12 1.8v2.4M12 19.8v2.4M1.8 12h2.4M19.8 12h2.4M4.8 4.8l1.7 1.7M17.5 17.5l1.7 1.7M4.8 19.2l1.7-1.7M17.5 6.5l1.7-1.7"/></svg>';

const STREET_ROUND = 50;      // seconds for a round

// The way of the first, second, ... person of a world, and how many seconds of it are behind them when the page opens: then
// everyone is in plain sight, in all seven worlds. A walk along the front, there and back, takes two rounds. A walk around
// some blocks, from street u, v to street u, v, takes one: 1 along the front from left to right, -1 from right to left.
const STREET_WALKS = [
  ['front', 77], [[1, 5, 6, 6, 1], 9.75], ['front', 27], [[5, 1, 6, 6, -1], 32.25], ['front', 3.25], [[3, 3, 6, 6, 1], 12.5], ['front', 53.25], [[4, 2, 6, 6, -1], 35.75],
];
// All vehicles drive along the front, there and back, and keep to the right: how many seconds of it are behind each one.
const STREET_DRIVES = [16.25, 3.75, 31.25, 43.75];

// A way through some corners, as a list of [u, v, z, view, how far to the next point, in sight or not].
// z is what stands in front of them: a building has z i + j + 1. View: 0 to the right and down the page, 1 to the left and
// down, 2 to the left and up, 3 to the right and up. $soft is how early they begin to turn. An open way begins and ends at
// the end of the street, where they fade away; the others are closed.
function street_way($corners, $soft, $open) {
  $n = count($corners);
  $toward = fn($a, $b, $far) => [$a[0] + ($b[0] <=> $a[0]) * $far, $a[1] + ($b[1] <=> $a[1]) * $far];
  foreach ($corners as $k => $c) {
    $edge = $open && ($k === 0 || $k === $n - 1);
    $in = $toward($c, $corners[($k + $n - 1) % $n], $edge ? .15 : $soft);
    $out = $toward($c, $corners[($k + 1) % $n], $edge ? .15 : $soft);
    $turn[$k] = [$in, $edge ? $c : [($in[0] + $out[0]) / 4 + $c[0] / 2, ($in[1] + $out[1]) / 4 + $c[1] / 2], $out];
  }
  $go = [];
  foreach (array_slice($corners, 0, $open ? -1 : null) as $k => $c) {      // the leg from the middle of this corner to the middle of the next one
    $next = $corners[($k + 1) % $n];
    $along = $c[0] == $next[0] ? 1 : 0;       // it runs along u or along v
    $line = $c[1 - $along];
    $street = (int) round($line);
    $up = $next[$along] > $c[$along];
    $view = $along ? ($up ? 1 : 3) : ($up ? 0 : 2);
    [, $mid, $out] = $turn[$k];
    [$in, $end] = $turn[($k + 1) % $n];
    $stops = [$out, $in];
    if ($street < 6) for ($m = 1; $m < 7; $m++) {      // behind the front row, every corner of a block changes who is in front
      if ($m > min($out[$along], $in[$along]) && $m < max($out[$along], $in[$along])) $stops[] = $along ? [$line, $m] : [$m, $line];
    }
    usort($stops, fn($a, $b) => $up ? $a[$along] <=> $b[$along] : $b[$along] <=> $a[$along]);
    $points = [$mid, ...$stops, $end];
    $most = count($points) - 1;
    for ($i = 0; $i < $most; $i++) {
      [$p, $q] = [$points[$i], $points[$i + 1]];
      $z = $street < 6 ? (int) floor(($p[$along] + $q[$along]) / 2) + $street : 12 + (int) floor(($line - 5.8) * 10);
      $go[] = [$p[0], $p[1], $z, $view, hypot($q[0] - $p[0], $q[1] - $p[1]), !$open || $k + $i > 0 && $k * $most + $i < ($n - 1) * $most - 1];
    }
    if ($open && $k === $n - 2) $go[] = [$end[0], $end[1], $z, $view, 0, false];
  }
  return $go;
}
// There and back along the front, in one lane or the other: where they turn around at the end of the street ($end), and how
// early they begin to turn at the corner.
function street_front($there, $back, $end, $soft, $soft2) {
  return [...street_way([[-$end, $there], [$there, $there], [$there, -$end]], $soft, true), ...street_way([[$back, -$end], [$back, $back], [-$end, $back]], $soft2, true)];
}

// A way from second $at of its round on: the place to begin with [u, v, z, view], and for streets.js a line for every point
// after it: seconds, then how far from the first place in % of the map's width, z and view where they change, 0 out of sight.
function street_from($way, $at, $round) {
  $n = count($way);
  $speed = array_sum(array_column($way, 4)) / ($round - count(array_filter($way, fn($p) => !$p[4])));      // it takes a second to turn around
  $t = 0;
  foreach ($way as $k => $p) { $time[$k] = $t; $t += $p[4] ? $p[4] / $speed : 1; }
  $at = fmod($at, $round);
  for ($k = $n - 1; $time[$k] > $at; $k--);
  $next = $way[($k + 1) % $n];
  $f = ($at - $time[$k]) / (($time[$k + 1] ?? $round) - $time[$k]);
  $u = round($way[$k][0] + ($next[0] - $way[$k][0]) * $f, 2);
  $v = round($way[$k][1] + ($next[1] - $way[$k][1]) * $f, 2);
  [, , $z, $view] = $first = [$u, $v, $way[$k][2], $way[$k][3]];
  $seen = $way[$k][5];
  $go = [];
  for ($i = 1; $i <= $n; $i++) {
    $p = $way[($k + $i) % $n];
    $line = [round($time[($k + $i) % $n] - $at + ($k + $i >= $n ? $round : 0), 2), round((($p[0] - $u) - ($p[1] - $v)) * 50 / 6, 2), round((($p[0] - $u) + ($p[1] - $v)) * 25 / 6, 2)];
    if ([$p[2], $p[3], $p[5]] !== [$z, $view, $seen]) {
      [, , $z, $view, , $seen] = $p;
      array_push($line, $z, $view, ...($seen ? [] : [0]));
    }
    $go[] = $line;
  }
  return [$first, $go, $round];
}

// Every way, by name: the people's (P0, P1, ...) and the vehicles' (V).
function street_ways() {
  $ways = ['V' => [street_front(6.09, 5.91, .22, .3, .14), STREET_ROUND]];
  foreach (STREET_WALKS as $n => [$where]) {
    if ($where === 'front') { $ways["P$n"] = [street_front(6.2, 6.32, .25, .2, .3), 2 * STREET_ROUND]; continue; }
    [$a, $b, $c, $d, $turn] = $where;
    $side = fn($x) => $x === 6 ? ($turn > 0 ? 6.2 : 6.32) : $x - .1;      // in the streets behind they keep away from the houses in front of them
    [$a, $b, $c, $d] = array_map($side, [$a, $b, $c, $d]);
    $ways["P$n"] = [street_way($turn > 0 ? [[$a, $d], [$c, $d], [$c, $b], [$a, $b]] : [[$a, $b], [$c, $b], [$c, $d], [$a, $d]], .2, false), STREET_ROUND];
  }
  return $ways;
}
// Everyone on the streets of a world: file or page => what street_from() says.
function street_life($w) {
  global $PEOPLE, $VEHICLES;
  static $ways = null;
  $ways ??= street_ways();
  $all = [];
  foreach (array_keys($PEOPLE[$w] ?? []) as $n => $who) $all[$who] = street_from($ways["P$n"][0], STREET_WALKS[$n][1], $ways["P$n"][1]);
  foreach (array_keys($VEHICLES[$w] ?? []) as $n => $who) $all[$who] = street_from($ways['V'][0], STREET_DRIVES[$n], $ways['V'][1]);
  return $all;
}

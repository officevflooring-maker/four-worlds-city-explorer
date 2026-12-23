<?php
// The city at the top of the home page, alive: vehicles drive along its two roads, people walk around its four blocks, and
// boats sail down the river.
// The city itself is one picture (HOME_CITY in cities.php, drawn with empty roads); everyone who moves is on one small sheet
// that loads after the page (tools/make-living-city.py), and public/js/life.js moves them. At night the city and the sheet
// are other pictures of the same size, loaded with the first press of the moon button. Included from home.php.

// Who drives: along the road across the map and along the road down, one behind the other. HOME_CITY has the same vehicles.
const LIFE_ROADS = [
  'across' => ['heaven/golden-chariot', 'medieval/horse-and-rider', 'modern/taxi', 'modern/family-car'],
  'down'   => ['green/flower-cart', 'medieval/hay-cart', 'roman/chariot', 'future/hover-car'],
];
const LIFE_SPEED = .65;         // squares a second, for all of them, so nobody runs into the one ahead
const LIFE_ROUND = 28;          // seconds for a vehicle to go there and come back

// Who walks: around the back, left, right and front block, along the sidewalks.
// Each way: the seconds for one round, then who, one behind the other. Two ways around the back block, which is seen best.
const LIFE_WALKS = [
  'back'   => [20, ['medieval/people-1', 'green/people-1']],
  'back2'  => [20, ['medieval/people-2', 'heaven/people-2']],
  'left'   => [18, ['egypt/people-2', 'roman/people-6']],
  'right'  => [18, ['future/people-1', 'modern/people-6']],
  'front'  => [16, ['modern/people-3', 'roman/people-1']],
];
const WALK_SPEED = .42;

// Who sails: down the river in front of Egypt, by turns.
const LIFE_BOATS = ['egypt/sailing-boat', 'egypt/papyrus-boat'];
const SAIL_SPEED = .24;

// The City Builder draws these for the pictures (tools/make-classroom-pictures.sh): the city without everyone who moves, by
// day and at night, and only what stands in front of each road, with no ground.
function living_drawings() {
  [$head, $squares] = explode(';', strtok(HOME_CITY, '&'));
  $quiet = $across = $down = [];
  foreach (explode('.', $squares) as $n => $square) {
    [$ground, $piece] = explode('+', $square . '+');
    $moves = str_ends_with($ground, '~road') || str_ends_with($piece, '-boat');
    $quiet[] = $moves ? $ground : $square;
    $across[] = !$moves && intdiv($n, 8) > 4 ? $piece : '';
    $down[] = !$moves && $n % 8 > 4 ? $piece : '';
  }
  return array_map(fn($s) => $head . ';' . implode('.', $s), ['seven-worlds-quiet' => $quiet, 'seven-worlds-night' => $quiet, 'front-across' => $across, 'front-down' => $down]);
}

// Everything life.js and the tool need: the pictures on the sheet and every run, a straight way from one place to another.
// Places are in squares of the 8 x 8 map first (0,0 is its back corner), then in % of the picture.
function living_city() {
  $W = 1600; $H = 862;          // the picture of the city; its back corner is 52.9 pixels from the top
  $k = $W / 106;
  $at = fn($x, $y) => [round((53 + ($x - $y) * 6.25) / 1.06, 2), round((52.9 + ($x + $y) * 3.125 * $k) / $H * 100, 2)];
  $cell = 6.4;                  // the width of a cell of the sheet, in units of the map (1% of its width)
  $pics = $runs = [];
  $row = 0;
  $walk = 4.8 * 1.4 * .75;      // as wide as in the City Builder on a map of this size (builder.js)
  // the legs of each way on foot: [from, to, faces left, the road beside it, in front of the vehicles or behind them]
  $in = 4.12; $out = 4.05; $far = 4.92; $e = .2; $z = 8 - $e;
  $ways = [
    'back'  => [[[$in, $e], [$in, $in], 1, 'down', 0], [[$in, $in], [$e, $in], 1, 'across', 0]],
    'back2' => [[[$e, $out], [$out, $out], 0, 'across', 0], [[$out, $out], [$out, $e], 0, 'down', 0]],
    'left'  => [[[$e, $far], [4.08, $far], 0, 'across', 3], [[4.08, $far], [4.08, $z], 1, 'down', 0]],
    'right' => [[[$far, $e], [$far, 4.08], 1, 'down', 3], [[$far, 4.08], [$z, 4.08], 0, 'across', 0]],
    'front' => [[[$far, $z], [$far, $far], 0, 'down', 3], [[$far, $far], [$z, $far], 0, 'across', 3]],
  ];
  foreach (LIFE_WALKS as $way => [$round, $who]) foreach ($who as $n => $p) {
    [$w, $file] = explode('/', $p);
    $pics[] = ['row' => $row, 'col' => 0, 'w' => $walk * (PEOPLE_SCALE[$w] ?? 1), 'world' => $w, 'cells' => array_map(fn($s) => ["/assets/worlds/$w/walk-$file.webp", [192 * $s, 0, 192 * $s + 192, 192], .98], [0, 1, 2, 3])];
    $start = $n * $round / count($who);
    foreach ($ways[$way] as $leg => [$from, $to, $flip, $road, $front]) {
      $go = (abs($to[0] - $from[0]) + abs($to[1] - $from[1])) / WALK_SPEED;
      $runs[] = ['row' => $row, 'col' => 0, 'steps' => 4, 'flip' => $flip, 'from' => $at(...$from), 'to' => $at(...$to), 'start' => round(fmod($start, $round), 2), 'go' => round($go, 2), 'round' => $round, 'z' => $front, 'road' => $road, 'fade' => $leg ? 2 : 1];
      $start += $go;
    }
    $row++;
  }
  // Vehicles keep to the right: there in one lane, back in the other. They reach the crossing by turns: those of the road
  // across at 0, 7, 14 and 21 seconds, always two at a time, and those of the road down halfway between.
  $lane = .165; $e = .35; $z = 8 - $e;
  $go = ($z - $e) / LIFE_SPEED;
  $late = 1 / LIFE_SPEED;      // the way to the crossing is a square shorter on the way back
  $n = 0;
  foreach (LIFE_ROADS as $road => $who) foreach ($who as $i => $p) {
    [$w, $file] = explode('/', $p);
    [$wide, $feet, $feet2] = VEHICLE_FIT[$p];
    $col = $n % 2 * 2;
    $beams = in_array($w, ['modern', 'future']);      // it has headlights
    $pics[] = ['row' => $row, 'col' => $col, 'w' => $wide * 1.3 * .75, 'world' => $w, 'beams' => $beams, 'cells' => [["/assets/worlds/$w/$file-480.webp", null, $feet], ["/assets/worlds/$w/rear-$file-480.webp", null, $feet2]]];
    $start = ($i + ($road === 'down' ? .5 : 0)) * LIFE_ROUND / count($who);
    $a = 4.6 + $lane; $b = 4.6 - $lane;
    $legs = $road === 'across' ? [[[$e, $a], [$z, $a], 0, 2], [[$z, $b], [$e, $b], 0, 1]] : [[[$b, $e], [$b, $z], 1, 1], [[$a, $z], [$a, $e], 1, 2]];
    foreach ($legs as $back => [$from, $to, $flip, $front])
      $runs[] = ['row' => $row, 'col' => $col + $back, 'steps' => 1, 'flip' => $flip, 'from' => $at(...$from), 'to' => $at(...$to), 'start' => round(fmod($start + $back * (LIFE_ROUND / 2 + $late), LIFE_ROUND), 2), 'go' => round($go, 2), 'round' => LIFE_ROUND, 'z' => $front, 'road' => $road, 'fade' => 3,
        'sway' => explode(' ', VEHICLE_GO[$p] . ' ')[2] ?? '', 'look' => $beams ? 'beams' . ($back ? ' rear' : '') . ($w === 'future' ? ' cool' : '') : ''];
    if ($n++ % 2) $row++;
  }
  // Boats sail one way, in front of everything.
  foreach (LIFE_BOATS as $i => $p) {
    [$w, $file] = explode('/', $p);
    $pics[] = ['row' => $row, 'col' => $i, 'w' => 6.1, 'world' => $w, 'cells' => [["/assets/worlds/$w/$file-480.webp", null, .7]], 'wet' => true];
    $runs[] = ['row' => $row, 'col' => $i, 'steps' => 1, 'flip' => 0, 'from' => $at(.5, 7.52), 'to' => $at(3.5, 7.52), 'start' => $i * LIFE_ROUND / count(LIFE_BOATS), 'go' => round(3 / SAIL_SPEED, 2), 'round' => LIFE_ROUND, 'z' => 3, 'road' => 'river', 'fade' => 3, 'sway' => 'float'];
  }
  $row++;
  usort($runs, fn($a, $b) => $a['z'] <=> $b['z']);      // from the back to the front
  return ['size' => [$W, $H], 'below' => 6, 'cell' => round($cell / 1.06, 3), 'foot' => .88, 'rows' => $row, 'pics' => $pics, 'runs' => $runs];
}

// The layer over the picture of the city, for life.js. One line for each run: row and column on the sheet, how many steps,
// mirrored or not, from and to, when it starts, how long it takes, how long a round is, where it fades (1 at its start, 2 at
// its end), how it sways (t: a trot, f: it floats), and its headlights, if it has some.
function living_layer() {
  $L = living_city();
  $runs = array_map(fn($r) => [$r['row'], $r['col'], $r['steps'], $r['flip'], ...$r['from'], ...$r['to'], $r['start'], $r['go'], $r['round'], $r['fade'], substr($r['sway'] ?? '', 0, 1), ...array_filter([$r['look'] ?? ''])], $L['runs']);
  return '<div class="life" aria-hidden="true" style="--c:' . $L['cell'] . '%;--f:' . round($L['cell'] * $L['foot'], 3) . '%" data-sheet="/assets/cities/life.webp" data-night="/assets/cities/life-night.webp" data-mask="/assets/cities/life-mask.webp" data-life="'
    . h(json_encode(['rows' => $L['rows'], 'runs' => $runs])) . '"></div>';
}

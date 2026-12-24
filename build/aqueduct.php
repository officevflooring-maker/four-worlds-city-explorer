<?php
// Roman aqueducts: what the game (aqueductpage.php), the two guides (teachpages.php), the printables (classroom.php) and the
// place pages share. The Roman pictures come from public/js/aqueductart.js (tools/make-aqueduct-pictures.sh), the cardboard
// model and the tools from aqueductmodel.php. Styles: public/css/aqueduct-guide.css.
require __DIR__ . '/aqueductmodel.php';

// A finished picture: /assets/aqueduct/NAME-480.webp and larger.
function aqueduct_img($name, $alt = '', $sizes = '100vw', $attrs = 'loading="lazy"') {
  $files = [];
  foreach (glob(PUB . "/assets/aqueduct/$name-*.webp") as $f) if (preg_match('~/' . $name . '-(\d+)\.webp$~', $f, $m)) $files[(int) $m[1]] = "/assets/aqueduct/$name-$m[1].webp";
  if (!$files) { fwrite(STDERR, "missing aqueduct picture $name: run tools/make-aqueduct-pictures.sh\n"); return ''; }
  ksort($files);
  $wide = array_key_last($files);
  [$w, $h] = getimagesize(PUB . $files[$wide]);
  return '<img src="' . $files[$wide] . '" srcset="' . implode(', ', array_map(fn($s, $f) => "$f {$s}w", array_keys($files), $files)) . '" sizes="' . $sizes . '" width="' . $w . '" height="' . $h . '" alt="' . h($alt) . '" ' . $attrs . ' decoding="async">';
}
// A drawing from aqueductmodel.php.
function aqueduct_svg($name, $w, $h, $alt = '', $attrs = 'loading="lazy"') { return '<img src="/assets/aqueduct/' . $name . '.svg" width="' . $w . '" height="' . $h . '" alt="' . h($alt) . '" ' . $attrs . ' decoding="async">'; }

// The way to the game: a wide band on the pages of the places, a tile on the Play page (.race-band in site.css).
function aqueduct_band($title, $line, $lazy = true) {
  return '<a class="race-band aqueduct-band" href="/play/aqueduct/">' . aqueduct_img('band', '', '(min-width: 1101px) 840px, (min-width: 641px) 60vw, 94vw', $lazy ? 'loading="lazy"' : '') . '<span class="race-band-text"><b>' . h($title) . '</b><span>' . h($line) . '</span><span class="btn" data-mine="aqueduct">Bring the water</span></span></a>';
}
$aqueductGo = '<a class="btn btn-sm" href="/play/aqueduct/"><span class="b-long">Build an aqueduct</span><span class="b-short">Aqueduct</span></a> ';
$PLACE_EXTRAS['roman/aqueduct'] = ['go' => $aqueductGo, 'top' => '<div class="wrap race-band-wrap">' . aqueduct_band('Build your own aqueduct', 'Arches over the valley, a tunnel through the hill. Will the water arrive?') . '</div>'];
$PLACE_EXTRAS['roman/public-fountain'] = ['go' => $aqueductGo];

// ---------- From the spring to the city: numbers on the picture and a quiz (public/js/parts.js) ----------
// Name, what it is, which half of the picture (they stand below each other on phones), where the number is.
const AQ_PARTS = [
  ['Spring', 'High in the hills, higher than the city.', 0, 78, 28],
  ['Channel', 'Stone, with waterproof plaster inside and a cover on top.', 0, 142, 124],
  ['Settling tank', 'The water slows down, and mud sinks to the bottom.', 0, 215, 196],
  ['Shafts', 'For fresh air, and for the crews who dig and clean.', 0, 415, 90],
  ['Tunnel', 'The way through a hill.', 0, 440, 170],
  ['Arches', 'A bridge that carries the channel over a valley.', 1, 118, 148],
  ['Water house', 'Or castellum. It splits the water into pipes.', 1, 269, 160],
  ['Lead pipes', 'They run under the streets.', 1, 396, 276],
  ['Fountain', 'Open to everyone. Most families fetched their water here.', 1, 348, 100],
  ['Baths', 'Warm rooms and cold pools.', 1, 528, 56],
];
const AQ_MANY = ['Shafts', 'Arches', 'Lead pipes', 'Baths'];
// The two halves of the picture, with their numbers.
function aqueduct_halves($attrs = 'loading="lazy"') {
  $nums = ['', ''];
  foreach (AQ_PARTS as $i => [, , $half, $x, $y]) $nums[$half] .= '<g class="pq-num" data-part="' . $i . '" transform="translate(' . $x . ' ' . $y . ')"><g><circle r="15" fill="#f2b52b" stroke="#4a320b" stroke-width="2.500"/><text y="6" fill="#17202b" font-family="system-ui, sans-serif" font-size="17" font-weight="700" text-anchor="middle">' . ($i + 1) . '</text></g></g>';
  $alt = ['The first half of a Roman aqueduct, cut open: a spring, a settling tank and a tunnel with shafts through a hill.', 'The second half: a bridge with rows of arches, a water house, lead pipes, a fountain and the baths.'];
  return array_map(fn($i) => '<div class="aq-half">' . aqueduct_img('way-' . ($i + 1), $alt[$i], '(min-width: 1240px) 590px, (min-width: 761px) 48vw, 94vw', $attrs) . '<svg viewBox="0 0 590 400">' . $nums[$i] . '</svg></div>', [0, 1]);
}
function aqueduct_parts() {
  $list = '';
  foreach (AQ_PARTS as [$name, $what]) $list .= '<li data-find="the ' . strtolower($name) . '"' . (in_array($name, AQ_MANY) ? ' data-many' : '') . '><b>' . h($name) . '</b> <span>' . h($what) . '</span></li>';
  return '<section class="wrap cr pq aq-way" id="parts" data-quiz aria-labelledby="pq-h"><div class="cr-top"><div class="cr-scene">' . implode('', aqueduct_halves('')) . '</div><div class="cr-side"><h2 id="pq-h">From the spring to the city</h2>'
    . '<div class="pq-bar" hidden><p class="pq-say" role="status">Tap a number, or try the quiz.</p><button type="button" class="btn">Quiz me</button></div><ol class="cr-parts pq-list">' . $list . '</ol></div></div></section>';
}

// ---------- The pictures of the two guides ----------
// [picture, title, line]: cards with numbers. Not list items, so the Listen button reads each sentence once.
function aqueduct_cards($cards, $class = '') {
  $out = '';
  foreach ($cards as $i => [$pic, $name, $text]) $out .= '<section class="aq-card">' . $pic . '<div><h3>' . ($class ? '' : '<b>' . ($i + 1) . '</b> ') . h($name) . '</h3><p>' . h($text) . '</p></div></section>';
  return '<div class="aq-cards ' . $class . '">' . $out . '</div>';
}
function aqueduct_how() {
  $p = fn($name, $alt) => aqueduct_img($name, $alt, '(min-width: 1000px) 245px, 46vw');
  return aqueduct_cards([
    [$p('find', 'A spring under rocks in the hills. A man with a jar and a soldier walk beside the brook.'), 'Find a spring', 'It has to lie higher than the city. The builder Vitruvius said: look at the people who drink from it. Are they healthy?'],
    [$p('survey', 'A long table with water on top, and a line from it to a pole that a man holds.'), 'Measure the way', 'Water in a groove shows what is level. Now they can plan how much every stretch goes down.'],
    [$p('ditch', 'People walk over a channel in the ground. Water runs under its stone cover.'), 'Dig the channel', 'Stone walls, waterproof plaster inside, a cover on top. Then earth goes over it.'],
    [$p('tunnel', 'Five shafts go down from a hill to a tunnel with water in it.'), 'Go through hills', 'First shafts, straight down. Then the crews dig a tunnel from one shaft to the next.'],
    [$p('arches', 'A bridge with three rows of arches carries the channel over a valley with a river.'), 'Cross the valleys', 'Water can\'t climb out of a valley. Arches keep the channel up high.'],
    [$p('share', 'The water house, lead pipes under the street, a fountain, homes and baths.'), 'Share the water', 'A water house in the city splits it into lead pipes.'],
  ]);
}
function aqueduct_slope() {
  $p = fn($name, $alt) => aqueduct_img($name, $alt, '(min-width: 1000px) 245px, 92vw');
  return aqueduct_cards([
    [$p('flat', 'A flat channel with mud on its bottom.'), 'Too flat', 'The water hardly moves. Mud sinks down and blocks the channel.'],
    [$p('gentle', 'A channel that goes down gently.'), 'Just right', 'It runs day and night, all by itself.'],
    [$p('steep', 'A steep channel that has broken. Water pours out.'), 'Too steep', 'Fast water wears the stone away and breaks things.'],
  ], 'aq-slope');
}
// Ten miles of an aqueduct near Rome.
function aqueduct_ten() {
  return '<figure class="aq-ten">' . aqueduct_svg('ten', 800, 104, 'A channel ten miles long: nine miles run in the ground, one mile on arches.') . '<figcaption><span><b>9 miles</b> in the ground</span><span><b>1 mile</b> on arches</span></figcaption></figure>';
}
// Rome's own aqueducts: name, when it was finished, kilometers, something about it.
const AQ_ROME = [
  ['Aqua Appia', '312 BC', 16, 'The first. Nearly all of it is in the ground.'], ['Anio Vetus', '269 BC', 64, ''], ['Aqua Marcia', '140 BC', 91, 'The longest.'], ['Aqua Tepula', '125 BC', 18, ''],
  ['Aqua Julia', '33 BC', 23, ''], ['Aqua Virgo', '19 BC', 21, 'Still feeds the Trevi Fountain.'], ['Aqua Alsietina', '2 BC', 33, ''], ['Aqua Claudia', 'AD 52', 69, 'You can still walk beside its arches.'],
  ['Anio Novus', 'AD 52', 87, ''], ['Aqua Traiana', 'AD 109', 58, ''], ['Aqua Alexandrina', 'AD 226', 22, 'The last.'],
];
function aqueduct_rome() {
  $rows = '';
  foreach (AQ_ROME as [$name, $year, $km, $note]) $rows .= '<tr><th scope="row">' . $name . '</th><td>' . $year . '</td><td><i style="width:' . round($km / 91 * 100, 1) . '%"></i><span><b>' . round($km * .62137) . ' miles</b> (' . $km . ' km)' . ($note ? ' <em>' . h($note) . '</em>' : '') . '</span></td></tr>';
  return '<table class="aq-rome"><thead><tr><th scope="col">Aqueduct</th><th scope="col">Finished</th><th scope="col">Length</th></tr></thead><tbody>' . $rows . '</tbody></table>';
}

// The model: the picture and the challenge.
function aqueduct_challenge() {
  $rule = fn($big, $text) => '<li><b>' . $big . '</b> <span>' . $text . '</span></li>';
  return '<section class="wrap aq-model" id="challenge" aria-labelledby="ch-h"><div class="aq-model-in">' . aqueduct_svg('model', 640, 456, 'A model aqueduct on a table: water runs from a paper cup on a stack of books through a cardboard channel, over three cardboard arches, into a cup on a paper city.', 'fetchpriority="high"')
    . '<div><h2 id="ch-h">The challenge</h2><p>Your city lies on the other side of a valley. Bring it water, with no pump and no hose. Only gravity helps you.</p><ul class="aq-rules">' . $rule('1 cup', 'of water goes in at the spring') . $rule('1 foot', '(30 cm) or more between the two sides') . $rule('¾ cup', 'has to arrive in the city') . '</ul></div></div></section>';
}
function aqueduct_needs() {
  $out = '';
  foreach (['card' => 'Cardboard or thin card', 'wrap' => 'Plastic wrap or foil', 'tape' => 'Tape and scissors', 'books' => 'Books or boxes', 'cups' => 'A paper cup and a measuring cup', 'tray' => 'A tray, a ruler and water'] as $pic => $text) $out .= '<li>' . aqueduct_svg("need-$pic", 150, 104) . '<span>' . $text . '</span></li>';
  return '<ul class="aq-needs">' . $out . '</ul>';
}
function aqueduct_steps() {
  $p = fn($n, $alt) => aqueduct_svg("step-$n", 360, 232, $alt);
  return aqueduct_cards([
    [$p(1, 'A plan on squared paper, with a pencil and a ruler.'), 'Plan', 'Draw it from the side: the spring, the city and the supports between them.'],
    [$p(2, 'A folded cardboard channel lined with plastic wrap.'), 'Fold the channel', 'Bend card into a U. Line it with plastic wrap and tape the wrap down.'],
    [$p(3, 'A stack of books and two arches cut out of cardboard.'), 'Build supports', 'Stack books, or cut arches out of a box.'],
    [$p(4, 'A channel on two stacks of books. Over 1 foot (30 cm) it goes down 3/8 inch (1 cm).'), 'Set the slope', 'Every support stands a little lower than the one before.'],
    [$p(5, 'Water is poured into the high end. It runs over an arch into a measuring cup.'), 'Pour one cup', 'Slowly! Then read how much is in the city\'s cup.'],
    [$p(6, 'A clipboard with three bars. The third one is the longest and has a star.'), 'Make it better', 'Change one thing. Test again. Write down every result.'],
  ]);
}

// ---------- Printables ----------
// The rules of the game once more (public/js/aqueductart.js), for the puzzle on paper: weeks of work, and the best way.
function aqueduct_work($d) { return $d > 1 ? intdiv($d * $d, 2) + $d - 1 : ($d < -1 ? 3 - $d : 1); }
function aqueduct_best($g, $end) {
  $last = count($g) - 1;
  $ways = [$g[0] => [0, [$g[0]]]];
  for ($k = 1; $k <= $last; $k++) {
    $next = [];
    foreach ($ways as $v => [$weeks, $path]) foreach ([1, 2] as $d) {
      $w = $weeks + ($k < $last ? aqueduct_work($v - $d - $g[$k]) : 0);
      if (!isset($next[$v - $d]) || $next[$v - $d][0] > $w) $next[$v - $d] = [$w, [...$path, $v - $d]];
    }
    $ways = $next;
  }
  return $ways[$end];
}
// One land on squares. $h: the channel, for the answer key.
function aqueduct_puzzle($g, $end, $h = null) {
  $X = fn($k) => 26 + $k * 60; $Y = fn($v) => 306 - $v * 20;
  $last = count($g) - 1;
  $lines = $posts = '';
  for ($v = 0; $v <= 15; $v++) $lines .= 'M26 ' . $Y($v) . 'H506';
  for ($k = 0; $k <= $last; $k++) $lines .= 'M' . $X($k) . ' 6V306';
  $top = implode('L', array_map(fn($v, $k) => $X($k) . ' ' . $Y($v), $g, array_keys($g)));
  for ($k = 1; $k < $last; $k++) $posts .= '<text x="' . $X($k) . '" y="326" text-anchor="middle">' . $k . '</text>' . ($h ? '<path d="M' . $X($k) . ' ' . $Y($h[$k]) . 'V' . $Y($g[$k]) . '" stroke="#b0672c" stroke-width="5"/>' : '');
  $way = $h ? '<path d="M' . implode('L', array_map(fn($v, $k) => $X($k) . ' ' . $Y($v), $h, array_keys($h))) . '" fill="none" stroke="#2583b5" stroke-width="6" stroke-linejoin="round"/>' : '';
  return '<svg class="aqs-land" viewBox="0 0 570 334" role="img" aria-label="' . ($h ? 'The best channel' : 'A land from the side, on a grid') . '"><path d="M26 306L' . $top . 'V306Z" fill="#ecdcc0"/><path d="' . $lines . '" fill="none" stroke="#b9c4cc" stroke-width="1"/><path d="M' . $top . '" fill="none" stroke="#6f9440" stroke-width="4" stroke-linejoin="round"/>'
    . '<g font-family="system-ui, sans-serif" font-size="17" font-weight="700" fill="#17202b">' . $posts . $way . '<path d="' . AQM_DROP . '" transform="translate(12 ' . ($Y($g[0]) - 2) . ') scale(.9)" fill="#2583b5"/><circle cx="26" cy="' . $Y($g[0]) . '" r="6" fill="#2583b5"/><circle cx="506" cy="' . $Y($end) . '" r="6" fill="#2583b5"/>'
    . '<path d="M514 ' . ($Y($end) + 12) . 'v-24l19-13 19 13v24z" fill="#fff" stroke="#17202b" stroke-width="2"/><text x="533" y="' . ($Y($end) + 32) . '" text-anchor="middle" font-size="15">city</text></g></svg>';
}
const AQ_PUZZLES = [['Land 1: over the valley', [14, 12, 11, 7, 4, 4, 7, 5, 2], 3], ['Land 2: a hill, then a valley', [14, 12, 14, 13, 8, 4, 6, 7, 3], 4]];
function aqueduct_sheets($nameLine) {
  $names = array_column(AQ_PARTS, 0);
  $bank = $names;
  sort($bank);
  $halves = aqueduct_halves();
  $rows = $rowsKey = '';
  foreach ([0, 1] as $half) {
    $blank = $full = '';
    foreach (AQ_PARTS as $i => [$name, , $on]) if ($on === $half) { $blank .= '<li value="' . ($i + 1) . '"><span></span></li>'; $full .= '<li value="' . ($i + 1) . '"><b>' . $name . '</b></li>'; }
    $rows .= '<div class="aqs-row">' . $halves[$half] . '<ol>' . $blank . '</ol></div>';
    $rowsKey .= '<div class="aqs-row">' . $halves[$half] . '<ol>' . $full . '</ol></div>';
  }
  $costs = '<table class="aqs-cost"><thead><tr><th scope="col">Steps above the ground</th><th>0</th><th>1</th><th>2</th><th>3</th><th>4</th><th>5</th><th>6</th></tr></thead><tbody><tr><th scope="row">Bridge: weeks</th>' . implode('', array_map(fn($d) => '<td>' . aqueduct_work($d) . '</td>', range(0, 6))) . '</tr></tbody></table>'
    . '<table class="aqs-cost"><thead><tr><th scope="col">Steps below the ground</th><th>0</th><th>1</th><th>2</th><th>3</th><th>4</th><th>5</th><th>6</th></tr></thead><tbody><tr><th scope="row">Tunnel: weeks</th>' . implode('', array_map(fn($d) => '<td>' . aqueduct_work(-$d) . '</td>', range(0, 6))) . '</tr></tbody></table>';
  $lands = $landsKey = '';
  foreach (AQ_PUZZLES as [$name, $g, $end]) {
    [$weeks, $h] = aqueduct_best($g, $end);
    $post = $postKey = '';
    for ($k = 1; $k < count($g) - 1; $k++) { $post .= '<li><span></span></li>'; $postKey .= '<li><b>' . aqueduct_work($h[$k] - $g[$k]) . '</b></li>'; }
    $lands .= '<h3>' . $name . '</h3><div class="aqs-puzzle">' . aqueduct_puzzle($g, $end) . '<div><p>Weeks at each post</p><ol>' . $post . '</ol><p class="aqs-sum">All: <span></span></p></div></div>';
    $landsKey .= '<h3>' . $name . ': ' . $weeks . ' weeks</h3><div class="aqs-puzzle">' . aqueduct_puzzle($g, $end, $h) . '<div><p>Weeks at each post</p><ol>' . $postKey . '</ol><p class="aqs-sum">All: <b>' . $weeks . '</b></p></div></div>';
  }
  $tests = implode('', array_map(fn($n) => '<tr><th scope="row">' . $n . '</th><td></td><td></td><td></td></tr>', [1, 2, 3, 4]));
  return [
    ['aqueduct-parts', 'Roman aqueducts', 'Label the parts of an aqueduct', 'Roman aqueduct diagram to label: free worksheet with key',
      'A free Roman aqueduct diagram to label: ten parts from the spring to the baths, with a word bank and an answer key. One page, for grades 3 to 8.',
      '3-8', '15 minutes',
      $nameLine . '<h2>Label the parts of a Roman aqueduct</h2><p class="sheet-do">Write the right name next to each number.</p><p class="aqs-bank">' . implode(' · ', array_map(fn($b) => str_replace(' ', '&nbsp;', h($b)), $bank)) . '</p><div class="aqs">' . $rows . '</div><p class="aqs-ask">What makes the water run all the way to the city? <span></span></p>',
      '<h2>Answer key: the parts of a Roman aqueduct</h2><div class="aqs">' . $rowsKey . '</div><p>What makes the water run? <b>Gravity.</b> The channel goes down a little all the way.</p>'],
    ['draw-an-aqueduct', 'Roman aqueducts', 'Draw an aqueduct: a puzzle on a grid', 'Roman aqueduct puzzle: draw the channel, free printable',
      'A free Roman aqueduct puzzle on a grid: draw a channel that goes down all the way, count the weeks for bridges and tunnels, and find the best plan. With an answer key.',
      '3-8', '25 minutes',
      $nameLine . '<h2>Bring the water to the city</h2><p class="sheet-do">Draw the channel from the spring to the city. At every numbered line it has to be 1 or 2 steps lower than before. Then find the plan with the fewest weeks of work.</p><div class="aqs aqs-costs">' . $costs . '</div>' . $lands,
      '<h2>Answer key: the best plans</h2><p>Blue is the channel, brown shows bridges and tunnels.</p>' . $landsKey],
    ['aqueduct-model-test', 'Roman aqueducts', 'Aqueduct model: plan and test sheet', 'Aqueduct model worksheet: plan, slope and test results',
      'A free planning and test sheet for an aqueduct model: draw the plan, work out the slope, write down four tests and choose the best one. One page for each team.',
      '4-8', '2 class periods',
      $nameLine . '<h2>Our aqueduct model</h2><h3>1. The plan, from the side</h3><div class="aqs-plan"><svg width="100%" height="100%" aria-hidden="true"><defs><pattern id="aqs-sq" width="22" height="22" patternUnits="userSpaceOnUse"><path d="M22 0H0V22" fill="none" stroke="#b3bec7"/></pattern></defs><rect width="100%" height="100%" fill="url(#aqs-sq)"/></svg></div><h3>2. The slope</h3><p class="aqs-slope"><span>Length of the channel: <i></i></span><span>It goes down: <i></i></span><span>Down ÷ length: <i></i></span></p><p class="aqs-tip">A good start: 1 cm down for every 30 cm, or ⅜ inch for every foot.</p>'
        . '<h3>3. Our tests</h3><table class="plan-needs aqs-tests"><thead><tr><th scope="col">Test</th><th scope="col">What we changed</th><th scope="col">How much water arrived</th><th scope="col">What we saw</th></tr></thead><tbody>' . $tests . '</tbody></table>'
        . '<h3>4. Which test was the best, and why?</h3><div class="lines"></div>', ''],
  ];
}

// Ten miles, nine of them in the ground.
$ten = 'M0 40H690C704 40 700 92 716 92H770C786 92 784 40 800 40V104H0Z';
$arch = '';
foreach ([708, 731, 754, 777] as $i => $x) $arch .= 'M' . $x . ' ' . ($i % 3 ? 96 : 76) . 'V76a8 8 0 0 1 16 0V' . ($i % 3 ? 96 : 76) . 'z';
$marks = '';
for ($i = 1; $i < 10; $i++) $marks .= 'M' . $i * 80 . ' 30v-10';
race_write('ten', '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="104" viewBox="0 0 800 104"><path d="M0 0h800v104H0z" fill="#cfe6f1"/><path d="M0 34C120 14 190 30 300 24S520 10 640 26 760 20 800 24V60H0Z" fill="#c4c98a"/><path d="M690 52h110v44H690z" fill="#8fa84c"/><path fill-rule="evenodd" d="M688 60h112v38H688z' . $arch . '" fill="#e3c691"/><path d="' . $ten . '" fill="#a27247"/><path d="M0 74C160 60 300 88 460 74S640 66 712 90V104H0Z" fill="#7d5433" opacity=".55"/><path d="M0 40H690C704 40 700 92 716 92H770C786 92 784 40 800 40" fill="none" stroke="#7f9c45" stroke-width="6"/>'
  . '<path d="M0 60H800" stroke="#8a6234" stroke-width="21"/><path d="M0 60H800" stroke="#e8cd9b" stroke-width="18"/><path d="M0 60H800" stroke="#46331f" stroke-width="10"/><path d="M0 62H800" stroke="#4eacd9" stroke-width="6"/><path d="M6 61H800" stroke="#d3effb" stroke-width="1.600" stroke-dasharray="9 15"/><path d="' . $marks . '" stroke="#3a2413" stroke-width="2.500" stroke-linecap="round"/></svg>', 'aqueduct');
unset($ten, $arch, $marks, $i, $x);

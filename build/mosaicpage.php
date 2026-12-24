<?php
// ---------- /play/mosaic/: make your own Roman mosaic ----------
// The stones, the names of the pictures and borders and the drawing of an open floor are in mosaic.php; the floors themselves
// are laid by tools/make-mosaics.py. Browser side: public/js/mosaic.js, public/css/mosaic.css; the layers of a floor are a
// picture with numbers and a quiz, like the covered wagon's (public/js/parts.js, public/css/crane.css).

// ---------- The maker ----------
$moButton = fn($cls, $data, $on, $label, $in) => '<button type="button" class="' . $cls . '" ' . $data . ' aria-pressed="' . ($on ? 'true' : 'false') . '"' . ($label ? ' aria-label="' . h($label) . '" title="' . h($label) . '"' : '') . '>' . $in . '</button>';
$moIcon = fn($in, $box = '0 0 32 32') => '<svg viewBox="' . $box . '" aria-hidden="true">' . $in . '</svg>';
$moTile = fn($x, $y, $s, $fill) => '<path d="M' . $x . ' ' . $y . 'h' . $s . 'v' . $s . 'h-' . $s . 'z" fill="' . $fill . '" stroke="#3a2413" stroke-width="1.500" stroke-linejoin="round"/>';
[$moM, $moB] = explode('-', MOSAIC_FIRST);
$moStones = $moPics = $moEdges = '';
foreach (MOSAIC_STONES as $c => [$name, $hex, $from]) $moStones .= $moButton('mo-stone', 'data-c="' . $c . '" data-name="' . $name . '" data-from="' . h($from) . '" style="--d:' . $hex . '"', $c === 'r', '', '<i></i><b>' . $name . '</b>');
$moThumb = fn($id) => '<img src="/assets/mosaic/' . $id . '-160.webp" width="160" height="160" alt="" decoding="async">';
foreach (MOSAIC_PICTURES as $id => $name) $moPics .= $moButton('mo-pic', 'data-m="' . $id . '"', $id === $moM, $name, $moThumb($id));
foreach (MOSAIC_BORDERS as $id => $name) $moEdges .= $moButton('mo-pic', 'data-b="' . $id . '"', $id === $moB, $name, $moThumb($id));
$moTools = $moButton('mo-tool', 'data-tool="lay"', true, '', $moIcon($moTile(8, 8, 16, '#a93c2c')) . 'Lay')
  . $moButton('mo-tool', 'data-tool="swap"', false, '', $moIcon($moTile(3, 3, 11, '#33475f') . $moTile(18, 18, 11, '#dba63f') . '<path d="M19 7h5a3 3 0 0 1 3 3v3M24 10.500l3 3 3-3M13 25H8a3 3 0 0 1-3-3v-3M8 21.500l-3-3-3 3" fill="none" stroke="#3a2413" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>') . 'Swap color')
  . $moButton('mo-tool', 'data-tool="out"', false, '', $moIcon('<path d="M8 10h16v16H8z" fill="#cdc3af" stroke="#8f8268" stroke-width="1.500" stroke-dasharray="3 2.500"/>' . $moTile(13, 3, 14, '#a93c2c')) . 'Take out');
$moFold = $moButton('mo-n', 'data-fold="0"', true, '', 'Off');
foreach ([2, 4, 8] as $n) $moFold .= $moButton('mo-n', 'data-fold="' . $n . '"', false, $n . ' tiles at once, like in a mirror', (string) $n);
$moLooks = $moButton('mo-look', 'data-look="floor"', true, '', $moIcon($moTile(5, 5, 10, '#a93c2c') . $moTile(17, 5, 10, '#f3eee1') . $moTile(5, 17, 10, '#f3eee1') . $moTile(17, 17, 10, '#31496a')) . 'Floor')
  . $moButton('mo-look', 'data-look="villa"', false, '', $moIcon('<path d="M3 11L16 4l13 7v9l-13 7-13-7z" fill="#a5301f" stroke="#3a2413" stroke-width="1.500" stroke-linejoin="round"/><path d="M3 20l13-7 13 7-13 7z" fill="#f3eee1" stroke="#3a2413" stroke-width="1.500" stroke-linejoin="round"/><path d="M9.500 20l6.500-3.500 6.500 3.500-6.500 3.500z" fill="#33475f"/><path d="M16 4v9" stroke="#3a2413" stroke-width="1.500"/>') . 'In a villa')
  . $moButton('mo-look', 'data-look="lines"', false, '', $moIcon($moTile(4, 6, 10, '#fff') . $moTile(4, 18, 10, '#fff') . $moTile(16, 18, 10, '#fff') . '<path d="M17 15L26 3l4 3-9 12-5 2z" fill="#b8562c" stroke="#3a2413" stroke-width="1.500" stroke-linejoin="round"/>') . 'Color it in');
$moPeople = fn($id) => '/assets/worlds/roman/' . $id . '-512.webp';

// ---------- Patterns: each opens a floor in the maker ----------
$moPatterns = '';
foreach ([
  'rope' => ['Rope', 'flower-rope', 'Strands twisted like a plait. The word for it is guilloche.'],
  'waves' => ['Waves', 'dolphin-waves', 'One wave after the other, good for a floor about the sea.'],
  'key' => ['Greek key', 'horse-key', 'One line that turns again and again. Also called a meander.'],
  'ivy' => ['Ivy', 'peacock-ivy', 'A long stem with leaves like hearts.'],
  'knot' => ['Solomon\'s knot', 'knot-bands', 'Two loops, locked together.'],
  'cubes' => ['Cubes', 'cubes-steps', 'The floor is flat, but it looks like boxes.'],
  'swirl' => ['Swirl', 'swirl-checks', 'Black and white triangles that seem to turn.'],
  'cup' => ['Two-handled cup', 'cup-rope', 'A cantharus. Vines grow out of it, or dolphins swim beside it.'],
] as $id => [$name, $floor, $what]) $moPatterns .= '<li><button type="button" data-floor="' . $floor . '"><img src="/assets/mosaic/pattern-' . $id . '.webp" width="320" height="320" alt="" loading="lazy" decoding="async"><span><b>' . $name . '</b><span>' . h($what) . '</span></span></button></li>';

// ---------- How a floor was made: name, what it is, where its number stands, what it points at ----------
const MO_PARTS = [
  ['Tiles', 'or tesserae. Small cubes of stone, laid in rows.', [330, 232]],
  ['Fine mortar', 'The tiles are set in it.', [668, 88], [578, 174]],
  ['Crushed tile and lime', 'About 4 inches (11 cm).', [500, 268]],
  ['Broken stone and lime', 'Workers beat it hard, again and again. About 9 inches (22 cm).', [598, 344]],
  ['Big stones', 'Each one fills your hand.', [676, 462]],
  ['Level', 'When the string hangs on the mark, the floor is flat.', [572, 44], [486, 66]],
  ['Hammer', 'Cuts rods of stone into cubes.', [806, 672], [724, 642]],
  ['Rubbing stone', 'Makes the finished floor smooth.', [104, 108], [178, 182]],
];
function mosaic_parts() {
  $lines = $nums = $list = '';
  foreach (MO_PARTS as $i => $p) {
    [$x, $y] = $p[2];
    if (isset($p[3])) {
      $lines .= '<path d="M' . $x . ' ' . $y . 'L' . $p[3][0] . ' ' . $p[3][1] . '"/>';
      $nums .= '<circle class="pq-dot" cx="' . $p[3][0] . '" cy="' . $p[3][1] . '" r="8" fill="#f2b52b" stroke="#4a320b" stroke-width="3.500"/>';
    }
    $nums .= '<g class="pq-num" data-part="' . $i . '" transform="translate(' . $x . ' ' . $y . ')"><g><circle r="29" fill="#f2b52b" stroke="#4a320b" stroke-width="4"/><text y="12.500" fill="#17202b" font-family="system-ui, sans-serif" font-size="35" font-weight="700" text-anchor="middle">' . ($i + 1) . '</text></g></g>';
    $list .= '<li data-find="the ' . strtolower($p[0]) . '"><b>' . h($p[0]) . '</b> <span>' . h($p[1]) . '</span></li>';
  }
  $lines = '<g fill="none" stroke="#fff" stroke-width="12" stroke-linecap="round">' . $lines . '</g><g fill="none" stroke="#4a320b" stroke-width="5" stroke-linecap="round">' . $lines . '</g>';
  return '<section class="wrap section cr pq mo-parts" id="layers" data-quiz aria-labelledby="pq-h"><div class="cr-top"><div class="cr-scene">' . mosaic_cutaway($lines, $nums) . '</div><div class="cr-side"><h2 id="pq-h">What is under a Roman mosaic?</h2>'
    . '<div class="pq-bar" hidden><p class="pq-say" role="status">Tap a number, or try the quiz.</p><button type="button" class="btn">Quiz me</button></div><ol class="cr-parts pq-list">' . $list . '</ol></div></div></section>';
}
$moParts = mosaic_parts();

// ---------- Real floors ----------
$moReal = '';
foreach ([['roman', 'villa-2'], ['roman', 'chariot-2'], ['heaven', 'sharing-pavilion-1'], ['roman', 'circus-3']] as [$w, $id]) foreach ($PHOTOS[$w] as $list) foreach ($list as $p) if (($p['img'] ?? '') === $id) { $moReal .= photo_figure($w, $p, '', '(min-width: 900px) 280px, 46vw'); break 2; }

// ---------- Good to know ----------
$moDots = fn($cols) => implode('', array_map(fn($c) => '<i style="--d:' . MOSAIC_STONES[$c][1] . '"></i>', str_split($cols)));
$moFacts = [
  ['<span class="mo-million"><b>1,000,000</b>' . $moDots('wrywbawkwrywbawkwryw') . '</span>', 'How many tiles?', 'More than a million, in the most famous floor of Pompeii: the Alexander Mosaic, about 17 feet (5 m) wide.'],
  ['<span class="mo-sizes"><i style="width:4mm"></i><i style="width:10mm"></i><i style="width:25mm"></i></span>', 'How big is a tile?', 'Fine pictures: 4 mm or less. Patterns: about as wide as a finger. Plain floors: an inch.'],
  ['<span class="mo-people">' . person_img('roman', 'worker-1', '90px') . person_img('roman', 'worker-2', '90px') . '</span>', 'Who made them?', 'Teams. The best of them may have made the picture in a workshop, and others laid the ground around it.'],
  ['<button type="button" class="mo-cave" data-floor="dog-key"><img src="/assets/mosaic/dog-160.webp" width="160" height="160" alt="Open the guard dog in the maker" loading="lazy" decoding="async"></button>', 'What does CAVE CANEM mean?', '"Beware of the dog." A floor with these words lies at the front door of a house in Pompeii.'],
];
$moFactsH = '';
foreach ($moFacts as [$art, $q, $a]) $moFactsH .= '<li><span class="mo-fact-art">' . $art . '</span><div><h3>' . h($q) . '</h3><p>' . h($a) . '</p></div></li>';

// ---------- More from Ancient Rome: four cards ----------
$romePic = fn($s) => '<span class="pa pa-place" aria-hidden="true">' . img('roman', $s, '', '(min-width: 900px) 200px, 40vw', 'loading="lazy"') . '</span>';
$moMore = play_card('/worlds/roman/villa/', 'Country villa', $romePic('villa'), 'Gardens, pools and rooms with picture floors.')
  . play_card('/worlds/roman/domus/', 'Town house', $romePic('domus'), 'A house around an open courtyard, with a mosaic at the door.')
  . play_card('/worlds/roman/public-baths/', 'Public baths', $romePic('public-baths'), 'Warm rooms, cold pools and floors with fish and dolphins.')
  . play_card('/play/chariot-race/', 'Chariot race', '<span class="pa pa-race" aria-hidden="true"><img src="/assets/race/race-day.svg" alt="" loading="lazy" decoding="async"></span>', 'Seven laps around the circus. Pick a color and steer.');

$gc = classroom_btn('/play/mosaic/');
page('/play/mosaic/', [
  'title' => 'Roman mosaic maker: design your own mosaic online, free',
  'desc' => h('Make a Roman mosaic online: lay colored stones, swap colors, pick a dolphin, a knot or a Greek key border, see your floor in a villa, then save it, print it or color it in. No sign-up.'),
  'og' => 'mosaic',
  'ogAlt' => 'A Roman room with red walls and a mosaic floor: a blue dolphin inside a border like a twisted rope.',
  'class' => 'play mosaic-page',
  'css' => ['crane', 'mosaic'],
  'js' => ['mosaic', 'parts'],
  'lightbox' => true,
  'body' => <<<HTML
<div class="world-roman">
<section class="wrap mo" data-mosaic="{$moM}-{$moB}" aria-label="Roman mosaic maker">
  <h1>Make your own Roman mosaic</h1>
  <div class="mo-top"><button type="button" class="btn btn-sm btn-quiet" data-undo disabled>Undo</button><button type="button" class="btn btn-sm btn-quiet" data-again>Start again</button><button type="button" class="btn btn-sm" data-mix>Surprise me</button></div>
  <div class="mo-show">
    <div class="mo-stage" data-on="floor" data-room="/assets/mosaic/villa.svg" data-woman="{$moPeople('people-1')}" data-boy="{$moPeople('people-3')}">
      <img src="/assets/mosaic/floor-600.webp" width="600" height="600" alt="A Roman mosaic: a blue dolphin on white stone, inside a border like a twisted rope." fetchpriority="high">
      <canvas hidden tabindex="0" role="application" aria-label="Your mosaic. The arrow keys go from tile to tile, the space bar lays one." aria-describedby="mo-say"></canvas>
      <svg class="mo-mark" viewBox="0 0 1014 1014" aria-hidden="true"></svg>
    </div>
    <div class="mo-looks" role="group" aria-label="Show it as">{$moLooks}</div>
  </div>
  <div class="mo-make">
    <noscript><style>.mo-top, .mo-looks, .mo-make > :not(noscript), .mo-patterns .sec-row p { display: none !important; }</style><p class="mo-nojs">The maker needs JavaScript. You can <a href="/teachers/worksheets/roman-mosaic-template/">print a mosaic to color</a> instead.</p></noscript>
    <div class="mo-stones" role="group" aria-label="Stones">{$moStones}</div>
    <p class="mo-line"><span class="mo-say" id="mo-say" aria-live="polite">Pick a stone, then tap the floor.</span><span class="mo-count"></span></p>
    <div class="mo-tools"><div class="mo-hands" role="group" aria-label="Tools">{$moTools}</div><div class="mo-fold" role="group" aria-labelledby="mo-t0"><span id="mo-t0">Mirror</span>{$moFold}</div></div>
    <p class="mo-t" id="mo-t1">Picture</p><div class="mo-pics" role="group" aria-labelledby="mo-t1">{$moPics}</div>
    <p class="mo-t" id="mo-t2">Border</p><div class="mo-pics" role="group" aria-labelledby="mo-t2">{$moEdges}</div>
    <div class="mo-go"><button type="button" class="btn" data-save>Save picture</button><button type="button" class="btn btn-quiet" data-print>Print</button><button type="button" class="btn btn-quiet" data-link>Copy link</button></div>
  </div>
</section>

<section class="wrap section mo-patterns" aria-labelledby="patterns-h">
  <div class="sec-row"><div><h2 id="patterns-h">Roman mosaic patterns</h2><p>Tap one to open it in the maker.</p></div></div>
  <ul>{$moPatterns}</ul>
</section>

{$moParts}

<section class="wrap section mo-real" aria-labelledby="real-h">
  <h2 id="real-h">Real Roman mosaics</h2>
  <div class="mo-photos">{$moReal}</div>
</section>

<section class="wrap section mo-facts" aria-labelledby="facts-h">
  <h2 id="facts-h">Good to know</h2>
  <ul>{$moFactsH}</ul>
</section>

<section class="wrap section hub-more" aria-labelledby="more-h">
  <div class="sec-row"><h2 id="more-h">More from Ancient Rome</h2>{$gc}</div>
  <ul class="play-cards hub-cards">{$moMore}</ul>
</section>
</div>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Roman mosaic', '/play/mosaic/']]),
    learning('Make your own Roman mosaic', 'A free maker for Roman mosaics: 14 pictures and 7 borders laid tile by tile, 12 colors of stone, a mirror for patterns, and a view of the finished floor in a villa.', '/play/mosaic/', [['@type' => 'Thing', 'name' => 'Roman mosaic'], ['@type' => 'Thing', 'name' => 'Ancient Rome'], ['@type' => 'Thing', 'name' => 'Symmetry']])],
]);

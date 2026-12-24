<?php
// ---------- /play/clean-water/: clean the water ----------
// Rules, waters and drawings: public/js/waterart.js; the game: public/js/water.js; the look: public/css/water.css. What the guide
// and the printables show of it is in water.php. The pictures come from tools/make-water-pictures.sh.

$waPhoto = function ($id) use ($PHOTOS) {
  foreach ($PHOTOS['modern'] as $list) foreach ($list as $p) if ($p['img'] === $id) {
    [$w, $h] = getimagesize(PUB . "/assets/photos/modern/$id-800.webp");
    return ['img' => "/assets/photos/modern/$id-800.webp", 'w' => $w, 'h' => $h, 'by' => 'Photo: ' . photo_author($p) . ', ' . $p['license']];
  }
};
$waArt = fn($id) => ['img' => "/assets/water/$id-480.webp", 'w' => 480, 'h' => 320];
// What the guide says: when a water is opened, and after every machine (the names come from waterart.js).
$waData = json_encode([
  'names' => ['The river', 'The lake', 'The deep well', 'The glacier river', 'After the storm', 'The sea'],
  'tools' => array_map(fn($t) => $t[0], WATER_TOOLS),
  'the' => array_map(fn($t) => 'the ' . lcfirst($t[0]), WATER_TOOLS),
  'hello' => [
    'Brown river water, with leaves, mud and germs in it. <b>Which machine comes first?</b>',
    'This lake looks nearly clear. Does it need every machine?',
    'This water comes from deep under the ground. <b>Look at the test</b> before you spend your coins.',
    'A glacier ground rock into powder. That\'s why this river looks like milk.',
    'It rained all night. There has never been so much mud in the river!',
    'So much water, and you can\'t drink any of it. Can you change that?',
  ],
  'any' => 'Nobody has seen this water before. Look at the test, then build.',
  'say' => [
    'screen' => 'The screen stops the leaves and sticks. The small bits swim through.',
    'screen0' => 'The screen caught nothing. There was nothing big in this water.',
    'clump' => 'The tiny bits stick together. The mud is still in there, but now it\'s in clumps.',
    'clump0' => 'There was hardly anything in this water that could stick together.',
    'clumpBig' => '<b>Stuck!</b> A branch blocks the paddles. What stops the big things?',
    'clumpMud' => '<b>Too much mud at once!</b> The heavy part of it can sink all by itself. Let it.',
    'rest' => 'A few hours later the clumps are at the bottom. The water on top is much clearer.',
    'restSand' => 'The heavy mud sank. The tiny bits still float: alone they would need months.',
    'restBig' => 'The mud sank, but the leaves and sticks still float.',
    'restFine' => 'Nothing sank. These bits are so tiny that they float for months.',
    'rest0' => 'Nothing sank. There was hardly any mud in this water.',
    'filter' => 'The sand caught what was left. Now you can see right through the water.',
    'filter0' => 'The water was clear already. The sand had nothing to catch.',
    'filterFine' => 'The tiny bits slip between the grains of sand. They have to get bigger first.',
    'filterBig' => '<b>Stuck!</b> Leaves cover the sand. What stops the big things?',
    'filterMud' => '<b>Blocked!</b> There is too much mud for the sand. Get most of it out first.',
    'salt' => 'These holes are so small that only water gets through. The salt stays behind.',
    'salt0' => 'There was no salt in this water. That was a lot of coins!',
    'saltBig' => '<b>Stuck!</b> Leaves cover the tiny holes. What stops the big things?',
    'saltMud' => '<b>Blocked!</b> Mud fills the tiny holes at once. The water has to be clear first.',
    'guard' => 'The germ killer stayed behind too. The pipes need some of it, so it comes last.',
    'germ' => 'The germs are dead. A little germ killer stays in the water and guards the pipes.',
    'germMud' => '<b>That doesn\'t work yet.</b> Germs hide behind the mud. The water has to be clear first.',
    'germSalt' => 'The germs are dead, but the water is still salty.',
    'germCloudy' => 'The germs are dead, but the water is still a bit cloudy.',
  ],
  'full' => 'Eight machines are enough. Take one step back.',
  'undone' => 'The machine is gone, and you have your coins back.',
  'clean' => 'Clean water for the town!',
  'best' => 'Nobody can do it for less.',
  'less' => 'It can be done for {b}.',
  'spare' => 'Did this water need {m}?',
  'other' => 'Try another order.',
  'facts' => [
    $waPhoto('water-system-1') + ['alt' => 'Open concrete basins of a water treatment plant between trees', 'text' => 'In open basins like these, clumps form and sink. The water often stays there for a few hours.'],
    $waPhoto('park-pond-1') + ['alt' => 'The Lake in Central Park, New York, with tall buildings behind the trees', 'text' => 'New York City gets its water from 19 reservoirs and 3 lakes. The farthest is 125 miles away.'],
    $waPhoto('water-system-3') + ['alt' => 'A street map of London with black marks around one water pump', 'text' => 'In 1854 many people in London got sick. Doctor John Snow drew this map and found the cause: one street pump.'],
    $waArt('glacier') + ['alt' => 'A glacier and a milky river', 'text' => 'Ice grinds rock into glacial flour, a powder so fine that it floats all the way down to the lakes.'],
    $waArt('storm') + ['alt' => 'A brown river in heavy rain', 'text' => 'Water works on muddy rivers have one more basin at the start. The heavy mud sinks there first.'],
    $waArt('sea') + ['alt' => 'A sailboat on the sea', 'text' => 'A plant in Carlsbad, California turns sea water into drinking water for up to 400,000 people.'],
    $waPhoto('water-system-2') + ['alt' => 'A water tower on tall steel legs above a town', 'text' => 'Pumps fill a water tower at night. Its height presses the water into every pipe, even when the power is out.'],
  ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

// The buttons in the order of the alphabet, so that they don't give the answer away.
$waTools = '';
$waNames = array_map(fn($t) => $t[0], WATER_TOOLS);
asort($waNames);
foreach ($waNames as $id => $name) $waTools .= '<button type="button" data-tool="' . $id . '">' . water_icon($id, 68) . '<span><b>' . $name . '</b><small>' . WATER_TOOLS[$id][3] . '</small></span><i class="wa-coin">' . WATER_TOOLS[$id][2] . '<span class="sr-only"> ' . (WATER_TOOLS[$id][2] === 1 ? 'coin' : 'coins') . '</span></i></button>';

$waStill = water_img('game', 'A water works cut open and seen from the side: brown river water on the left runs through five machines and gets clearer in each of them. On the right a water tower and houses.', '(min-width: 1240px) 1180px, 96vw', 'class="wa-still"');
$waWays = '';
foreach (WATER_TOOLS as $id => [$name, $word, , , $text]) $waWays .= '<li>' . water_img("m-$id", '', '(min-width: 900px) 370px, (min-width: 560px) 46vw, 92vw') . '<div><h3>' . $name . ' <span>' . $word . '</span></h3><p>' . h($text) . '</p></div></li>';

$waPic = fn($name) => '<span class="pa pa-aqueduct" aria-hidden="true">' . water_img($name, '', '(min-width: 900px) 280px, 46vw') . '</span>';
$waMore = play_card('/teachers/how-do-cities-get-clean-water/', 'From the river to your tap', $waPic('card'), 'The whole way in one picture, with a quiz.')
  . play_card('/worlds/modern/water-system/', 'The water system', $waPic('c-tower'), 'Towers, pipes and what happens after the drain.')
  . play_card('/play/aqueduct/', 'Build an aqueduct', '<span class="pa pa-aqueduct" aria-hidden="true">' . aqueduct_img('card', '', '(min-width: 900px) 280px, 46vw') . '</span>', 'How Rome brought its water, without any pumps.')
  . play_card('/play/city-builder/', 'Build your own city', '<span class="pa pa-place" aria-hidden="true">' . img('modern', 'plaza-fountain', '', '(min-width: 900px) 200px, 40vw', 'loading="lazy"') . '</span>', 'Water is one of the ten things every city needs.');
$waExtras = game_extras('/play/clean-water/', 'Press a machine, and it stands in the row. The water runs through it, and the number under it tells how cloudy the water still is. Clean water needs 0.3 or less, no germs and no salt. Every machine costs coins. The fewer you spend, the more stars. "One step back" gives you the coins of the last machine back.',
  'What each step of a water works does, and why the order matters. Rivers, lakes, wells and the sea need different steps, and clear water can still have germs in it.');
$waCert = certificate('modern', 'cleaned the water of', 'Rivers, Lakes and the Sea', 'Modern Town · Clean water', 'Water engineer');

page('/play/clean-water/', [
  'title' => 'Clean the Water: a free water treatment game for kids',
  'desc' => h('Turn brown river water into clean tap water. Pick the machines, put them in the right order and watch the mud and germs disappear. Six kinds of water, free, no sign-up.'),
  'og' => 'clean-water',
  'ogAlt' => 'A water works cut open: brown river water gets clearer in every tank until it reaches the water tower of a town.',
  'class' => 'play water-page',
  'css' => ['water'],
  'js' => ['waterart', 'water'],
  'body' => <<<HTML
<div class="world-modern">
<section class="wrap wa" data-water data-state="plan" aria-label="Clean water game">
  <div class="wa-head"><h1>Clean the water</h1>
    <div class="wa-name"><button type="button" class="ctrl" data-step="-1" aria-label="Water before">&lsaquo;</button><p><span>Water 1 of 6</span> <b>The river</b></p><button type="button" class="ctrl" data-step="1" aria-label="Next water">&rsaquo;</button><button type="button" class="chip" data-over disabled>Start over</button></div>
  </div>
  <div class="wa-stage" data-k="river">
    <noscript><style>.wa-bar, .wa-name, .wa-waters, .wa-tools, .wa-any { display: none !important; }</style>{$waStill}</noscript>
    <svg class="wa-land" aria-hidden="true"></svg><canvas class="wa-works" aria-hidden="true"></canvas>
    <div class="wa-talk"><img class="wa-face" src="/assets/worlds/modern/guide-256.webp" width="256" height="292" alt=""><div><p class="wa-stars" hidden></p><p class="wa-say" aria-live="polite">Brown river water, with leaves, mud and germs in it. Can you make it clean enough to drink?</p></div></div>
  </div>
  <noscript><p class="wa-nojs">The game needs JavaScript. You can still see <a href="/teachers/how-do-cities-get-clean-water/">how cities clean their water</a>.</p></noscript>
  <div class="wa-bar">
    <ul class="wa-test" aria-label="Test of the water">
      <li data-t="cloud"><span class="wa-glass"></span><p><b>80</b> cloudy<small>goal: 0.3</small></p><i class="sr-only"></i></li>
      <li data-t="germs"><canvas class="wa-lens" aria-hidden="true"></canvas><p><b>many</b> germs<small>goal: none</small></p><i class="sr-only"></i></li>
      <li data-t="salt"><svg viewBox="0 0 44 44" width="44" height="44" aria-hidden="true"><path d="M13 13h18l4 26q0 3-3 3H12q-3 0-3-3z" fill="#f4f8fa" stroke="#5d7a88" stroke-width="2"/><path d="M11.500 26h21l2 13q0 1.500-1.500 1.500H11q-1.500 0-1.500-1.500z" fill="#fff" stroke="#c4d3da"/><path d="M12 13q0-9 10-9t10 9z" fill="#a9b9c2" stroke="#5d7a88" stroke-width="2"/><circle cx="18" cy="9" r="1.300" fill="#33424c"/><circle cx="22" cy="7.500" r="1.300" fill="#33424c"/><circle cx="26" cy="9" r="1.300" fill="#33424c"/></svg><p><b>none</b> salt<small>goal: none</small></p><i class="sr-only"></i></li>
    </ul>
    <p class="wa-sum"><i class="wa-coin" aria-hidden="true"></i><b>0</b> <span>coins</span><span class="wa-goal"><i class="sr-only">Three stars: </i><b>9</b> or less</span></p>
    <button type="button" class="btn btn-quiet" data-back disabled>One step back</button>
  </div>
  <div class="wa-tools" role="group" aria-label="The machines">{$waTools}</div>
  <div class="wa-done" hidden><div class="wa-fact"></div><div class="wa-go"><button type="button" class="btn btn-quiet" data-better>Do it for less</button><button type="button" class="btn btn-big" data-next>Next water</button></div></div>
  <ol class="wa-list sr-only" aria-label="Your water works"></ol>
  <div class="wa-all" hidden><div><h2>All six waters are clean!</h2><p>Print your certificate and write your name on it.</p><button type="button" class="btn js-print-cert" hidden>Print my certificate</button></div>{$waCert}</div>
  <ul class="wa-waters" aria-label="Six waters"></ul>
  <div class="wa-any"><div><h2>Mystery water</h2><p>Every time a new mix of mud, germs and maybe salt.</p></div><button type="button" class="btn btn-quiet" data-any>Bring me some</button></div>
  <script type="application/json" id="water-data">{$waData}</script>
</section>
<section class="wrap section wa-ways" aria-labelledby="ways-h">
  <h2 id="ways-h">What the machines do</h2>
  <ul>{$waWays}</ul>
</section>
<section class="wrap section hub-more" aria-labelledby="more-h">
  <div class="sec-row"><h2 id="more-h">More about water</h2></div>
  <ul class="play-cards hub-cards">{$waMore}</ul>
</section>
</div>
{$waExtras}
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Clean the water', '/play/clean-water/']]),
    learning('Clean the water', 'A free science game: choose the steps of a water treatment plant and put them in the right order to turn river, lake, well or sea water into clean drinking water.', '/play/clean-water/', [['@type' => 'Thing', 'name' => 'Water treatment'], ['@type' => 'Thing', 'name' => 'Drinking water'], ['@type' => 'Thing', 'name' => 'Filtration']])],
]);

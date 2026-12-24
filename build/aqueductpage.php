<?php
// ---------- /play/aqueduct/: build a Roman aqueduct ----------
// Rules, lands and drawings: public/js/aqueductart.js; the game: public/js/aqueduct.js; the look: public/css/aqueduct.css. What the
// guides and the place pages show of it is in aqueduct.php. The pictures come from tools/make-aqueduct-pictures.sh.

$aqPhoto = function ($id) use ($PHOTOS) {
  foreach ($PHOTOS['roman']['aqueduct'] as $p) if ($p['img'] === $id) return ['img' => "/assets/photos/roman/$id-800.webp", 'by' => 'Photo: ' . photo_author($p) . ', ' . $p['license']];
};
$aqPerson = fn($id) => ['img' => "/assets/worlds/roman/$id-256.webp", 'cut' => true, 'w' => 256, 'h' => 256];
// What the young engineer says. {a} and {b} are the ends of the stretch where the water stopped, {n} is a post.
$aqData = json_encode([
  'hello' => [
    'Water runs downhill, all by itself. The channel lies on the ground. <b>Open the gate</b> and watch!',
    'A stream is in the way. <b>Pull a post up</b>, and you build a bridge.',
    'A hill! <b>Push a post down</b>, and your workers dig a tunnel.',
    'Tall bridges are a lot of work. <b>Go down 2 steps at a time before the valley</b>, and the bridge gets lower.',
    'Two valleys, two bridges. Keep both of them low.',
    'Tunnel, bridge, tunnel. Which plan needs the fewest weeks?',
    'Miles of flat land. Come down to it as early as you can.',
    'The last land, and the longest way. Use all you know!',
  ],
  'any' => 'A brand-new land. Everyone who types this number gets the same one. Who needs the fewest weeks?',
  'run' => 'Here it comes!',
  'stopped' => 'The gate is closed again. Pull at the posts, then try once more.',
  'better' => 'Back to your plan. What can you build lower?',
  'up' => 'After {a} the channel goes <b>up</b>. Water can\'t climb, so it spills. Every stretch has to go down 1 or 2 steps.',
  'flat' => 'From {a} to {b} the channel is <b>flat</b>. The water stands still. Every stretch has to go down 1 or 2 steps.',
  'steep' => '<b>Too steep</b> before {b}! The water rushes down and breaks the channel. Every stretch has to go down 1 or 2 steps.',
  'three' => 'The city has water! {w}.',
  'two' => 'The city has water! {w}.',
  'one' => 'The city has water! {w}.',
  'best' => 'No plan needs fewer.',
  'almost' => 'The very best plan needs {b}.',
  'tall' => 'Can you do it in fewer? The bridge at post {n} is tall. Go down faster before it.',
  'deep' => 'Can you do it in fewer? The tunnel at post {n} is deep. Stay higher before it.',
  'facts' => [
    $aqPerson('worker-1') + ['alt' => '', 'text' => 'Most of an aqueduct looked like this: a stone channel in the ground, with a cover on it. You could walk over it.'],
    $aqPhoto('aqueduct-2') + ['alt' => 'Tall double arches of granite', 'w' => 800, 'h' => 534, 'text' => 'The bridge in Segovia, Spain, has 167 arches. No mortar holds the stones together.'],
    $aqPerson('worker-2') + ['alt' => '', 'text' => 'In Algeria two crews dug one tunnel from both ends. They missed each other, and the engineer had to come back.'],
    $aqPhoto('aqueduct-1') + ['alt' => 'The Pont du Gard, a bridge with three rows of arches', 'w' => 800, 'h' => 308, 'text' => 'The Pont du Gard in France. The channel goes down faster before it, so the bridge could be 20 feet (6 m) lower.'],
    ['img' => '/assets/aqueduct/level.svg', 'cut' => true, 'w' => 260, 'h' => 180, 'alt' => 'A long wooden table with plumb lines and water in a groove', 'text' => 'Engineers looked along a table 20 feet (6 m) long. When the water in its groove lay still, it stood level.'],
    $aqPerson('people-4') + ['alt' => '', 'text' => 'Crews climbed down the shafts to scrape off a stony crust and cut away roots. In Rome about 700 people looked after the water.'],
    $aqPhoto('aqueduct-3') + ['alt' => 'A long row of arches in a green field', 'w' => 800, 'h' => 260, 'text' => 'Outside Rome the Aqua Claudia crosses flat fields on arches. You can still walk beside them.'],
    ['img' => '/assets/worlds/roman/public-fountain-240.webp', 'cut' => true, 'w' => 240, 'h' => 240, 'alt' => 'A Roman fountain', 'text' => 'The Aqua Virgo is more than 2,000 years old. Repaired many times, it still feeds the Trevi Fountain in Rome.'],
  ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

$aqStill = aqueduct_img('game', 'A land from the side: a spring in the hills on the left, a Roman city on the right, and between them a channel, two tunnels and a bridge of arches.', '(min-width: 1240px) 1180px, 96vw', 'class="aq-still"');
$aqWays = '';
foreach ([
  ['ditch', 'A ditch', '1 week', 'Nearly all of it ran here: in the ground, under stone covers. That kept the water clean and cool.'],
  ['arches', 'A bridge', '3 weeks or more', 'Only for valleys and low, flat land. Arches need less stone than a wall, and a river can pass.'],
  ['tunnel', 'A tunnel', '5 weeks or more', 'First come the shafts, straight down. From there the crews dig both ways.'],
] as [$pic, $name, $cost, $text]) $aqWays .= '<li>' . aqueduct_img($pic, '', '(min-width: 900px) 370px, 92vw') . '<div><h3>' . $name . ' <span>' . $cost . '</span></h3><p>' . h($text) . '</p></div></li>';

$aqPic = fn($s) => '<span class="pa pa-place" aria-hidden="true">' . img('roman', $s, '', '(min-width: 900px) 200px, 40vw', 'loading="lazy"') . '</span>';
$aqMore = play_card('/teachers/how-did-roman-aqueducts-work/', 'How did aqueducts work?', '<span class="pa pa-aqueduct" aria-hidden="true">' . aqueduct_img('card', '', '(min-width: 900px) 280px, 46vw') . '</span>', 'All the parts from the spring to the city, with a quiz.')
  . play_card('/teachers/build-a-roman-aqueduct/', 'Build a model', '<span class="pa pa-aqueduct" aria-hidden="true">' . aqueduct_svg('model', 640, 456) . '</span>', 'Cardboard, tape and a cup of water. Six steps in pictures.')
  . play_card('/worlds/roman/public-baths/', 'Public baths', $aqPic('public-baths'), 'Warm rooms and cold pools, all filled by aqueducts.')
  . play_card('/worlds/roman/public-fountain/', 'Public fountain', $aqPic('public-fountain'), 'Where most families fetched their water.');
$aqExtras = game_extras('/play/aqueduct/', 'Pull the posts up or down, or draw the channel across the land. Every stretch has to go down one or two steps. Above the ground you build a bridge, below it a tunnel. Then open the gate. The fewer weeks of work, the more stars. With a keyboard, the arrow keys move the posts.',
  'Why water needs a gentle, steady slope, and why most of a Roman aqueduct ran in the ground. You plan like an engineer: every step you go down early makes the next bridge lower.');
$aqCert = certificate('roman', 'brought fresh water to', 'Eight Roman Cities', 'Ancient Rome · Aqueducts', 'Engineer');

page('/play/aqueduct/', [
  'title' => 'Build a Roman aqueduct: free online game for kids',
  'desc' => h('Bring water from the spring to a Roman city. Draw the channel, and see ditches, arches and tunnels grow. Eight lands, and a new one for any number. Free, no sign-up.'),
  'og' => 'aqueduct',
  'ogAlt' => 'A Roman aqueduct from the side: water runs from a spring in the hills through a tunnel and over a bridge of arches to a city.',
  'class' => 'play aqueduct-page',
  'css' => ['aqueduct'],
  'js' => ['aqueductart', 'aqueduct'],
  'body' => <<<HTML
<div class="world-roman">
<section class="wrap aq" data-aqueduct data-state="plan" aria-label="Aqueduct game">
  <div class="aq-head"><h1>Build an aqueduct</h1>
    <div class="aq-name"><button type="button" class="ctrl" data-step="-1" aria-label="Land before">&lsaquo;</button><p><span>Land 1 of 8</span> <b>First water</b></p><button type="button" class="ctrl" data-step="1" aria-label="Next land">&rsaquo;</button><button type="button" class="chip" data-over>Start over</button></div>
  </div>
  <div class="aq-field">
    <div class="aq-stage">
      <noscript><style>.aq-bar, .aq-name, .aq-lands, .aq-class { display: none !important; }</style>{$aqStill}</noscript>
      <svg class="aq-pic" aria-hidden="true"></svg>
      <div class="aq-posts" role="group" aria-label="The posts of the channel. Up and down arrows move a post, left and right arrows go to the next one."></div>
      <div class="aq-talk"><img class="aq-face" src="/assets/worlds/roman/guide-256.webp" width="256" height="334" alt=""><div><p class="aq-stars" hidden></p><p class="aq-say" aria-live="polite">Water runs downhill, all by itself. Bring it from the spring to the city!</p></div></div>
      <noscript><p class="aq-nojs">The game needs JavaScript. You can still see <a href="/teachers/how-did-roman-aqueducts-work/">how an aqueduct worked</a>.</p></noscript>
    </div>
    <div class="aq-bar">
      <p class="aq-work"><b class="aq-weeks">8</b> <span class="aq-weeks-w">weeks of work</span><span class="aq-goal"><i class="sr-only">Three stars: </i><b>7</b> or less</span></p>
      <div class="aq-post"><button type="button" class="ctrl" data-pick="-1" aria-label="Post before">&lsaquo;</button><p class="aq-now"><i class="aq-ditch" aria-hidden="true"></i><b>Post 1</b><span>ditch, 1 week</span></p><button type="button" class="ctrl" data-pick="1" aria-label="Next post">&rsaquo;</button><button type="button" class="ctrl aq-up" data-up aria-label="Post up"></button><button type="button" class="ctrl aq-down" data-down aria-label="Post down"></button></div>
      <button type="button" class="btn btn-quiet" data-better>Change my plan</button>
      <button type="button" class="btn btn-big" data-open>Open the gate</button>
    </div>
    <div class="aq-fact" hidden></div>
  </div>
  <div class="aq-all" hidden><div><h2>All eight cities have water!</h2><p>Print your certificate and write your name on it.</p><button type="button" class="btn js-print-cert" hidden>Print my certificate</button></div>{$aqCert}</div>
  <ul class="aq-lands" aria-label="Eight lands"></ul>
  <div class="aq-class"><div><h2>One land for the whole class</h2><p>The same number always makes the same land. Who needs the fewest weeks?</p></div>
    <form><label>Land number <input name="land" type="number" inputmode="numeric" min="1" max="999999" placeholder="2027" required></label><button class="btn btn-quiet">Open it</button></form>
    <div class="aq-any"><button type="button" class="btn" data-any>A new land</button><button type="button" class="btn btn-quiet" data-copy>Copy the link</button></div></div>
  <script type="application/json" id="aqueduct-data">{$aqData}</script>
</section>
<section class="wrap section aq-ways" aria-labelledby="ways-h">
  <h2 id="ways-h">Ditch, bridge or tunnel?</h2>
  <ul>{$aqWays}</ul>
</section>
<section class="wrap section hub-more" aria-labelledby="more-h">
  <div class="sec-row"><h2 id="more-h">More about water in Rome</h2></div>
  <ul class="play-cards hub-cards">{$aqMore}</ul>
</section>
</div>
{$aqExtras}
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Build an aqueduct', '/play/aqueduct/']]),
    learning('Build an aqueduct', 'A free building game: bring water from a spring to a Roman city through ditches, tunnels and bridges of arches, with a steady downhill slope and as little work as possible.', '/play/aqueduct/', [['@type' => 'Thing', 'name' => 'Roman aqueduct'], ['@type' => 'Thing', 'name' => 'Ancient Rome'], ['@type' => 'Thing', 'name' => 'Slope']])],
]);

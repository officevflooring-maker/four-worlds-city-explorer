<?php
// ---------- /teachers/class-map/: every student's city on one map ----------
// A teacher pastes the links that students copy in the City Builder, and all their cities stand on one map. Nothing is sent
// anywhere: the class stays in that browser, or in a link that holds the cities themselves.
// Browser side: public/js/classmap.js and public/css/classmap.css; public/js/citypaint.js draws the cities. The example class is
// CLASS_CITIES in cities.php, and its pictures come from "bash tools/make-classroom-pictures.sh class".

// Every piece has a number of its own, which the class links hold (public/js/citypack.js), so a number never changes: new
// pieces go at the end of build/piece-ids.json (code and kind), and a piece that is gone keeps its place there.
$idFile = __DIR__ . '/piece-ids.json';
$pieceIds = is_file($idFile) ? json_decode(file_get_contents($idFile), true) : [];
$fresh = array_diff_key($cityPieces, array_column($pieceIds, 1, 0));
foreach ($fresh as $code => $p) $pieceIds[] = [$code, $p['kind']];
if ($fresh) file_put_contents($idFile, "[\n" . implode(",\n", array_map('json_encode', $pieceIds)) . "\n]\n");
// [code, kind, name, picture, needs, fit, go, back view, lights, lights of the back view], without the empty ones at the end
$cmPieces = array_map(function ($id) use ($cityPieces) {
  [$code] = $id;
  if (!isset($cityPieces[$code])) return $id;
  $p = $cityPieces[$code];
  $row = [$code, $p['kind'], $p['name'], $p['src'], $p['needs'], $p['fit'] ?? '', $p['go'] ?? '', $p['rear'] ?? '', $p['lights'] ?? '', $p['lights2'] ?? ''];
  while (end($row) === '') array_pop($row);
  return $row;
}, $pieceIds);
$cmBases = [];
foreach (WORLD_ORDER as $w) $cmBases[$w] = ['tex' => "/assets/worlds/$w/ground-grass-256.webp", 'road' => "/assets/worlds/$w/ground-crossroads-256.webp"];
$cmTrees = [thumb('modern', 'street-tree')[0], thumb('medieval', 'oak-tree')[0]];   // on the land around the cities
// One question for the big screen: about a need that this city doesn't meet yet, or about the city.
$cmAsks = [
  'water' => 'What would happen here after one week without water?',
  'homes' => 'Where does everyone sleep? What homes would you add?',
  'food' => 'Where does the food come from? What would you add?',
  'health' => 'Someone is sick. Where can they go for help?',
  'learn' => 'Where can the children learn here?',
  'lead' => 'Who makes the rules in this city? Where do they meet?',
  'meet' => 'Where can neighbors meet?',
  'work' => 'What work is there for people here?',
  'safety' => 'There is a fire! Who comes to help?',
  'nature' => 'Where would you plant the first trees?',
];
$cmTalk = [
  'What can {city} trade with {next}?',
  'Who lives here? Pick one person and tell their day.',
  'Which building would you visit first? Why?',
  'What will this city look like in 100 years?',
  'Would you like to live in {city}? Why?',
];
$cmData = json_encode(['pieces' => $cmPieces, 'bases' => $cmBases, 'trees' => $cmTrees, 'asks' => $cmAsks, 'talk' => $cmTalk], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

// Where each city of the example stands: the plots lie like the squares of a city, in rows of $k and $k - 1 side by side, and
// a last row that is not full stands in the middle (plan() in classmap.js). x: half plots from the left; y: the row.
$cmPlots = function ($n, $k) {
  $at = [];
  for ($r = 0; $n > 0; $r++) {
    $len = $k - $r % 2;
    for ($c = $n < $len ? intdiv($len - $n, 2) : 0; $c < $len && $n > 0; $c++, $n--) $at[] = [2 * $c + 1 + $r % 2, $r];
  }
  return $at;
};
$cmCities = $cmMini = $cmFour = '';   // the cities; a few of them for the little pictures below
$cmN = count(CLASS_CITIES);
$cmAt = [];
foreach ([2, 3, 5] as $k) $cmAt[$k] = $cmPlots($cmN, $k);
$n = 0;
foreach (CLASS_CITIES as $name => $code) {
  $code = EXAMPLE_CITIES[$code][4] ?? $code;
  $style = '';
  foreach ($cmAt as $k => $at) $style .= "--x$k:{$at[$n][0]};--y$k:{$at[$n][1]};";
  $n++;
  $src = "/assets/classmap/$n";
  $size = is_file(PUB . "$src-520.webp") ? getimagesize(PUB . "$src-520.webp") : [520, 340];
  $cmCities .= '<li class="cm-city" style="' . $style . '" data-code="' . h($code) . '" data-name="' . h($name) . '"><button type="button" class="cm-hit"><span class="sr-only">' . h($name) . '</span></button>'
    . '<img class="cm-pic" src="' . $src . '-260.webp" srcset="' . $src . '-260.webp 260w, ' . $src . '-520.webp 520w" sizes="(max-width: 560px) 44vw, 250px" width="' . $size[0] . '" height="' . $size[1] . '" alt="" decoding="async">'
    . '<span class="cm-sign" aria-hidden="true">' . h($name) . '</span></li>';
  $small = '<img src="' . $src . '-260.webp" width="' . $size[0] . '" height="' . $size[1] . '" alt="" loading="lazy" decoding="async">';
  if ($n <= 7) $cmMini .= $small;
  if ($n <= 4) $cmFour .= '<i>' . $small . '</i>';
}
// The roads between the plots: lines along the two ways of the map, 100 units for half a plot. classmap.js draws its own.
$cmRoads = '';
for ($c = 50; $c <= 2850; $c += 100) $cmRoads .= 'M0 ' . $c . 'L1400 ' . ($c - 700);
for ($c = -650; $c <= 2150; $c += 100) $cmRoads .= 'M0 ' . $c . 'L1400 ' . ($c + 700);

$cmNeeds = $csNeeds = '';
foreach ($NEEDS as $id => [$label]) {
  $cmNeeds .= '<li><button type="button" class="cm-need" data-need="' . $id . '" aria-pressed="false">' . need_icon($id) . '<span>' . h($label) . '</span><b></b></button></li>';
  $csNeeds .= '<li class="cs-need" data-need="' . $id . '">' . need_icon($id) . h($label) . '<span class="sr-only"></span></li>';
}
$cmIcon = fn($d) => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $d . '"/></svg>';
$cmX = $cmIcon('M6 6l12 12M18 6 6 18');
$cmPen = $cmIcon('M4 20l1.2-4.6L16.4 4.2l3.4 3.4L8.6 18.8zM14 6.6l3.4 3.4');
$cmFull = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"/><path d="M9 4v5H4M20 9h-5V4M15 20v-5h5M4 15h5v5"/></svg>';
$cmActs = '';
foreach ([
  ['show', 'Show one by one', 'M3.5 4.5h17v11.5h-17zM12 16v4M8.5 20h7M10.4 7.8v5l4.2-2.5z'],
  ['check', 'Check list', 'M10.5 6.2h10M10.5 12h10M10.5 17.8h10M3.6 6.3l1.5 1.5 2.7-3M3.6 12.1l1.5 1.5 2.7-3M3.6 17.9l1.5 1.5 2.7-3'],
  ['print', 'Print', 'M7 8.5V3.8h10v4.7M7 17H3.8V8.5h16.4V17H17M7 13.8h10v6.4H7z'],
  ['picture', 'Save picture', 'M3.8 5h16.4v14H3.8zM4 16.2l4.8-4.8 4 4 2.4-2.4 4.8 4.8M15.6 9h.1'],
  ['link', 'Copy class link', 'M10 13.8a4 4 0 0 0 5.7.2l3.2-3.2a4 4 0 0 0-5.7-5.7l-1.4 1.4M14 10.2a4 4 0 0 0-5.7-.2l-3.2 3.2a4 4 0 0 0 5.7 5.7l1.4-1.4'],
] as [$act, $label, $d]) $cmActs .= '<li><button type="button" class="cm-act" data-act="' . $act . '" data-many>' . $cmIcon($d) . '<span>' . $label . '</span></button></li>';

// How it works, in three pictures
$cmSteps = '';
foreach ([
  ['Everyone builds a city', 'In the <a href="/play/city-builder/">City Builder</a>, each student presses <b>Copy link</b>.',
    '<span class="ws-city">' . str_replace('<img ', '<img class="ws-pic" ', challenge_img('waterfront')) . '<span class="ws-btn">Copy link</span></span>'],
  ['They share their links', 'In one document, a chat or a form. A name goes in front of each link.',
    '<span class="ws-doc"><b>Our cities</b><i>Emma <u></u></i><i>Liam <u></u></i><i>Sofia <u></u></i><i>Noah <u></u></i></span>'],
  ['You copy the whole page', 'Paste it in the box above. The map finds the links and the names.',
    '<span class="ws-map">' . $cmMini . '</span>'],
] as $k => [$t, $text, $art]) $cmSteps .= '<li><span class="ws-art" aria-hidden="true">' . $art . '</span><h3><span>' . ($k + 1) . '</span> ' . $t . '</h3><p>' . $text . '</p></li>';

$cmNote = str_replace("\n", '&#10;', h("Build your own city:\n1. Open " . url('/play/city-builder/') . "\n2. Build, and give your city a name.\n3. Press Copy link.\n4. Paste the link here, next to your name."));

$cmIdeas = '';
foreach ([
  ['modern', 'people-3', 'Gallery walk', 'Show the cities one by one. The builder says who lives there, and the class asks two questions.'],
  ['egypt', 'camel', 'Trade with a neighbor', 'Press the mix button on the map. Everyone gets new neighbors: what can they sell each other?'],
  ['roman', 'public-fountain', 'What is missing?', 'Press a need under the map. The cities without it turn gray. Who next door could help?'],
  ['modern', 'lighthouse', 'The same map at night', 'Press the moon. Which windows stay lit, and who is still at work?'],
] as [$w, $pic, $t, $text]) $cmIdeas .= '<div class="day">' . img($w, $pic, '', '84px', 'loading="lazy"') . '<div><h3>' . $t . '</h3><p>' . $text . '</p></div></div>';
$cmChal = challenge_cards(['small-village', 'waterfront', 'time-travel']);
$cmChalAll = count(CHALLENGES);

$cmFaq = [
  ['Do students need an account?', 'No. The City Builder and this map are free, with no sign-up.'],
  ['Where is the class map kept?', 'In your browser, on this computer. We never see the cities or the names. To open the map somewhere else, copy the class link.'],
  ['How many cities fit?', 'Up to 60. The map makes room by itself, and on a big screen you see them all at once.'],
];
$cmFaqH = '';
foreach ($cmFaq as [$q, $a]) $cmFaqH .= '<div class="faq-item"><h3>' . h($q) . '</h3><p>' . h($a) . '</p></div>';

// The Class Atlas Kit (classatlas.php), beside the three free things to print. Its page shows the class that is on this map.
$cmAtlas = !shop_open('class-atlas') ? '' : "\n" . '      <li><a href="/class-atlas/" data-buy="free-map-class-atlas"><img class="pr-book" src="/assets/class-atlas/sample/cover.webp" width="620" height="802" alt="" loading="lazy" decoding="async"><strong>A whole atlas <span aria-hidden="true">&rarr;</span></strong><small>A page for every student, awards and more. See it with your cities. ' . ucfirst(shop_terms('class-atlas')) . '</small></a></li>';
$cmAtlasRow = shop_years_row('map') . shop_atlas_row('map');

page('/teachers/class-map/', [
  'title' => 'Class map: see every student\'s city on one map',
  'desc' => h('Free classroom tool for the City Builder: paste your students\' city links and see the whole class on one map. Show cities one by one, check ten needs, print it.'),
  'class' => 'teachers classmap-page',
  'css' => ['classmap'],
  'og' => 'class-map',
  'ogAlt' => 'Your whole class on one map: 14 small cities between roads and fields',
  'js' => ['dusk', 'citypaint', 'citypack', 'classland', 'classbook', 'classmap'],
  'body' => <<<HTML
<div class="wrap cm-wide">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/teachers/">Teachers</a></li><li aria-current="page">Class map</li></ol></nav>
</div>
{$needSprite}
<div class="cmap wrap cm-wide is-eg" data-classmap>
  <div class="cm-head">
    <div class="cm-intro">
      <h1>Your whole class on one map</h1>
      <p class="lead">Paste your students' City Builder links. Every city gets its place on the map.</p>
      <div class="cm-bar" hidden><div class="cm-tabs" role="group" aria-label="Your classes"></div><button type="button" class="ctrl cm-new" data-act="fresh"><b aria-hidden="true">+</b> New class</button></div>
    </div>
    <form class="cm-add">
      <label for="cm-links">Paste the city links here</label>
      <textarea id="cm-links" rows="2" placeholder="One link, a list, or a whole page with names" autocomplete="off" spellcheck="false"></textarea>
      <div class="cm-addgo"><button type="submit" class="btn btn-sm">Add to the map</button><button type="button" class="btn btn-sm btn-quiet" data-act="mine" hidden>Add my cities <b></b></button></div>
    </form>
  </div>
  <div class="cm-board">
    <div class="cm-stage">
      <svg class="cm-land" viewBox="0 0 1400 2800" aria-hidden="true"><g class="cm-lines"><path d="{$cmRoads}"/><path d="{$cmRoads}"/><path d="{$cmRoads}"/></g></svg>
      <ol class="cm-map" aria-label="Cities on the map">{$cmCities}</ol>
      <p class="cm-eg">Example class</p>
      <p class="cm-none" hidden>Paste the first links, and the cities land here.</p>
      <div class="cm-tools">
        <button type="button" class="btn btn-sm cm-go" data-act="show" data-many>{$cmIcon('M8 5.2v13.6l11-6.8z')} Show one by one</button>
        <button type="button" class="ctrl b-ico" data-act="mix" data-many aria-label="Mix the cities: new neighbors" title="Mix the cities: new neighbors">{$cmIcon('M3.5 7H7c5 0 5 10 10 10h3.5M17.6 14.2l2.9 2.8-2.9 2.8M3.5 17H7c1.7 0 2.9-1.2 3.8-2.7M13.2 9.7C14.1 8.2 15.3 7 17 7h3.5M17.6 4.2l2.9 2.8-2.9 2.8')}</button>
        <button type="button" class="ctrl b-ico b-nightbtn" data-act="night" aria-pressed="false" aria-label="Night" title="Night">{$moonIcon}</button>
        <button type="button" class="ctrl b-ico b-fullbtn" data-act="full" aria-label="Full screen" title="Full screen">{$cmFull}</button>
      </div>
    </div>
    <ul class="cm-needs" aria-label="Which cities have it? Press a need.">{$cmNeeds}</ul>
  </div>
  <ul class="cm-acts">{$cmActs}</ul>
  <dialog class="cm-show" aria-labelledby="cs-h">
    <div class="cs-pic"></div>
    <button type="button" class="ctrl cs-go cs-prev" data-act="prev" aria-label="The city before">{$cmIcon('M14.5 5.5 8 12l6.5 6.5')}</button>
    <button type="button" class="ctrl cs-go cs-next" data-act="next" aria-label="Next city">{$cmIcon('M9.5 5.5 16 12l-6.5 6.5')}</button>
    <div class="cs-side">
      <div class="cs-top"><span class="cs-n"></span>
        <button type="button" class="ctrl b-ico" data-act="auto"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="i-pause" d="M8.5 5.5v13M15.5 5.5v13"/><path class="i-play" d="M8 5.2v13.6l11-6.8z"/></svg></button>
        <button type="button" class="ctrl b-ico b-nightbtn" data-act="night" aria-pressed="false" aria-label="Night" title="Night">{$moonIcon}</button>
        <button type="button" class="ctrl b-ico" data-act="close" aria-label="Close" title="Close">{$cmX}</button>
      </div>
      <h2 id="cs-h"><span class="cs-name"></span> <button type="button" class="ctrl b-ico cs-pen" data-act="edit" aria-label="Change the names" title="Change the names">{$cmPen}</button></h2>
      <p class="cs-by" hidden></p>
      <form class="cs-edit" hidden>
        <label>City <input name="city" maxlength="32" autocomplete="off"></label>
        <label>Built by <input name="who" maxlength="32" autocomplete="off"></label>
        <button type="submit" class="btn btn-sm">Done</button><button type="button" class="btn btn-sm btn-quiet cs-del" data-act="remove">Take it off the map</button>
      </form>
      <p class="cs-score"></p>
      <ul class="cs-needs">{$csNeeds}</ul>
      <p class="cs-ask"><b>Talk about it</b><span></span></p>
      <p class="cs-more"><a class="btn btn-sm btn-quiet cs-open" href="/play/city-builder/" target="_blank" rel="noopener">Open in the City Builder</a></p>
    </div>
  </dialog>
  <dialog class="cm-check" aria-labelledby="ck-h">
    <div class="cm-dtop"><h2 id="ck-h">Who has what?</h2><button type="button" class="ctrl" data-print="list">Print</button><button type="button" class="ctrl b-ico" data-act="close" aria-label="Close" title="Close">{$cmX}</button></div>
    <ul class="ck-sum"></ul>
    <div class="ck-box"></div>
  </dialog>
  <dialog class="cm-printer" aria-labelledby="pr-h">
    <div class="cm-dtop"><h2 id="pr-h">What do you want to print?</h2><button type="button" class="ctrl b-ico" data-act="close" aria-label="Close" title="Close">{$cmX}</button></div>
    <ul class="pr-list">
      <li><button type="button" data-print="map"><span class="pr-page pr-wide" aria-hidden="true"><i></i>{$cmMini}</span><strong>One big map</strong><small>1 page, for the door</small></button></li>
      <li><button type="button" data-print="cards"><span class="pr-page pr-four" aria-hidden="true">{$cmFour}</span><strong>City cards</strong><small>4 on a page, to hang up or trade</small></button></li>
      <li><button type="button" data-print="list"><span class="pr-page pr-rows" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span><strong>Check list</strong><small>Every city and its ten needs</small></button></li>{$cmAtlas}
    </ul>
  </dialog>
  <div class="cm-said"><p role="status"></p><button type="button" class="btn btn-sm btn-quiet" data-act="undo" hidden>Undo</button><button type="button" class="ctrl b-ico" data-act="hush" aria-label="Close this note">{$cmX}</button></div>
  <template class="cm-pen-tpl"><button type="button" class="ctrl b-ico cm-pen" data-act="rename" aria-label="Rename or delete this class" title="Rename or delete this class">{$cmPen}</button></template>
  <template class="cm-rename-tpl"><form class="cm-rename"><input type="text" maxlength="32" aria-label="Name of the class" autocomplete="off"><button type="submit" class="btn btn-sm">Done</button><button type="button" class="btn btn-sm btn-quiet cs-del" data-act="drop">Delete class</button></form></template>
  <noscript><p class="setting-note">This map needs JavaScript. The <a href="/teachers/city-builder-challenges/">City Builder challenges</a> work with a printed page, too.</p></noscript>
</div>
<script type="application/json" id="cm-data">{$cmData}</script>
<section class="wrap section" aria-labelledby="cm-how-h">
  <h2 id="cm-how-h">How it works</h2>
  <ol class="ways-3">{$cmSteps}</ol>
  <div class="cm-note"><p><b>A note for your students:</b> Build a city at atlasofcities.org/play/city-builder. Give it a name, press Copy link, and paste the link next to your name.</p><button type="button" class="btn btn-sm" data-copy="{$cmNote}" hidden>Copy this note</button></div>
</section>
<section class="wrap section" aria-labelledby="cm-ideas-h">
  <h2 id="cm-ideas-h">What to do with the map</h2>
  <div class="days">{$cmIdeas}</div>
  {$cmAtlasRow}
</section>
<section class="wrap section" aria-labelledby="cm-chal-h">
  <div class="sec-row row-sub"><h2 id="cm-chal-h">Give the class one challenge</h2><p class="sec-go"><a href="/teachers/city-builder-challenges/">See all {$cmChalAll} <span aria-hidden="true">&rarr;</span></a></p></div>
  {$cmChal}
</section>
<section class="wrap section" aria-labelledby="cm-faq-h">
  <h2 id="cm-faq-h">Good to know</h2>
  <div class="faq">{$cmFaqH}</div>
</section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/'], ['Class map', '/teachers/class-map/']]), 
    ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $cmFaq)],
    learning('Class map', 'Paste the City Builder links of a whole class and see every city on one map, one by one on the big screen, or on paper.', '/teachers/class-map/', 'City planning and what a city needs')],
]);

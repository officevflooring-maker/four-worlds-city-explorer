<?php
// Home page. Included from build.php after the world, teacher, tour and play pages, so it can use their data.

// Numbers for the strip under the top picture: [how many, of what, where they are].
$pageCount = 0;
foreach ($WORLD_DATA as $D) $pageCount += count($D['pages']);
$artCount = count(glob(PUB . '/assets/artwork/*/*-thumb.webp'));
$sheetCount = count($SHEETS);
$stats = [
  [$pageCount, 'buildings and vehicles', '#worlds'], [$gameCount, 'games', '/play/'], [count($TOURS), 'guided tours', '/tours/'],
  [$teachCount, 'teacher guides', '/teachers/'], [$sheetCount, 'printables', '/teachers/worksheets/'], [$artCount, 'free pictures', '/artwork/'],
];
$statsH = '';
foreach ($stats as [$n, $l, $u]) $statsH .= '<li><a href="' . $u . '"><strong>' . $n . '</strong> <span>' . h($l) . '</span></a></li>';

// The top picture is one city with a piece of every world, made in our own City Builder (HOME_CITY in cities.php).
// Each world's name stands next to its part of the picture: left and top in percent. Phones show the short name.
$pins = '';
foreach (['green' => [69, 7], 'heaven' => [15, 20], 'future' => [88, 18], 'medieval' => [50, 32], 'egypt' => [11, 73], 'modern' => [82, 83], 'roman' => [27, 91]] as $w => [$x, $y])
  $pins .= '<li style="--x:' . $x . '%;--y:' . $y . '%"><a class="pin world-' . $w . '" href="/worlds/' . $w . '/"><span>' . preg_replace('/^(Ancient |Robotic )|( Kingdom)$/', '<i>$0</i>', h($WORLDS[$w]['name'])) . '</span></a></li>';
$homeCity = h('/play/city-builder/#city=' . HOME_CITY);

// Three ways in: [link, a picture, words].
$doors = '';
foreach ([['#worlds', 'medieval', 'royal-castle', 'Explore a world'], ['/play/city-builder/', 'modern', 'tower-crane', 'Build a city'], ['/teachers/', 'modern', 'school', 'For teachers']] as [$u, $w, $s, $t])
  $doors .= '<li><a href="' . $u . '">' . thumb_img(thumb($w, $s), '', '') . '<span>' . $t . '</span></a></li>';

// World cards: horizon, signature building, a person, and three places to start.
$starts = [
  'egypt'  => ['pyramid', 'scribe-school', 'village-house'],
  'heaven' => ['tree-of-life', 'welcome-hall', 'garden-of-light'],
  'roman'  => ['aqueduct', 'amphitheater', 'public-baths'],
  'medieval' => ['royal-castle', 'windmill', 'scriptorium'],
  'modern' => ['water-system', 'public-library', 'streets-crosswalks'],
  'green'  => ['great-tree-hall', 'flower-meadow', 'tree-library'],
  'future' => ['water-recycler', 'oxygen-factory', 'pressurized-rover'],
];
$oneLine = [
  'egypt'  => 'The real civilization on the Nile, from the pyramids to the homes of the tomb builders.',
  'heaven' => 'The awaited city of gold and light that tells the story of Jesus, as the Bible tells it.',
  'roman'  => 'The real city, about 2,000 years ago, with photos of what survives.',
  'medieval' => 'A market town of castles, abbeys and guilds, with photos of real medieval places.',
  'modern' => 'A town like yours: why each building is there and who it serves.',
  'green'  => 'A forest city, and the real nature technology behind each idea.',
  'future' => 'How people could live, work and stay alive on the Moon and Mars.',
];
$cards = '';
foreach (WORLD_ORDER as $w) {
  $W = $WORLDS[$w];
  $links = '';
  foreach ($starts[$w] as $s) $links .= '<li><a href="/worlds/' . $w . '/' . $s . '/">' . h($WORLD_DATA[$w]['pages'][$s]['name']) . '</a></li>';
  $count = count($WORLD_DATA[$w]['pages']);
  // the last card is twice as wide on laptops, and as wide as the page on tablets and phones
  $wide = $w === array_key_last(array_flip(WORLD_ORDER));
  $cards .= '<li class="wcard world-' . $w . '" data-world="' . $w . '">'
    . '<a class="wcard-top" href="/worlds/' . $w . '/" tabindex="-1" aria-hidden="true"><span class="wcard-ground"><span class="wcard-floor" style="--tex:url(' . tex($w, $W['ground'] . '-256') . ')"></span></span><span class="wcard-sky">' . img($w, 'horizon', '', $wide ? '(min-width: 1061px) 820px, 320px' : '(min-width: 1061px) 290px, 140px', 'loading="lazy"') . '</span>'
    . '<span class="wcard-art">' . img($w, $W['card'], art_alt($w, $W['card']), '(min-width: 561px) 200px, 80px', 'loading="lazy"') . '</span>'
    . '<span class="wcard-person">' . img($w, $W['face'] ?? 'people-1', art_alt($w, $W['face'] ?? 'people-1'), '64px', 'loading="lazy"') . '</span></a>'
    . '<div class="wcard-text"><p class="tag">' . h($W['type']) . '</p><h3><a href="/worlds/' . $w . '/">' . h($W['name']) . '</a></h3>'
    . '<p class="what">' . h($oneLine[$w]) . '</p><ul class="wcard-links">' . $links . '</ul>'
    . '<p class="wcard-go"><a href="/worlds/' . $w . '/"><span class="go-x">Explore all </span>' . $count . ' pages <span aria-hidden="true">&rarr;</span></a></p></div></li>';
}

// Cities to open in the City Builder, and a row of other games.
$cityPics = '';
foreach (EXAMPLE_CITIES as $slug => [$name, , , $alt, $code])
  $cityPics .= '<li><a href="' . h("/play/city-builder/#city=$code") . '"><img src="/assets/cities/' . $slug . '-480.webp" srcset="/assets/cities/' . $slug . '-480.webp 480w, /assets/cities/' . $slug . '-800.webp 800w" sizes="(min-width: 761px) 230px, 150px" width="480" height="270" alt="' . h($alt) . '" decoding="async" loading="lazy"><span>' . h($name) . '</span></a></li>';
$gameRow = play_cards(['/play/world-sort/', '/play/shadows/', '/play/quiz/', '/play/puzzle/', '/play/map-hunt/', '/play/passport/'], true);

// Teachers: four guides with a picture, and a row of printables.
$needPics = '';
foreach (['roman/public-fountain', 'medieval/windmill', 'modern/apartment-building', 'modern/corner-store', 'modern/health-clinic', 'modern/park-pond'] as $p) $needPics .= thumb_img(thumb(...explode('/', $p)));
$cityPic = fn($slug, $w, $hgt) => '<img src="/assets/cities/' . $slug . '-' . $w . '.webp" width="' . $w . '" height="' . $hgt . '" alt="" decoding="async" loading="lazy">';
$teachPick = '';
foreach ([
  'what-does-a-city-need' => ['What does a city need?', '<span class="gp-needs">' . $needPics . '</span>'],
  'design-a-city-project' => ['Design a city project', $cityPic('riverside', 480, 270)],
  'city-builder-challenges' => ['10 city building challenges', $cityPic('three-cities', 800, 333)],
  'build-a-roman-aqueduct' => ['Build a Roman aqueduct', img('roman', 'aqueduct', '', '270px', 'loading="lazy"')],
] as $s => [$t, $pic])
  $teachPick .= '<li class="gp"><a href="/teachers/' . $s . '/"><span class="gp-art">' . $pic . '</span><span class="tag">' . h($TEACH[$s]['kind']) . ' · Grades ' . h($TEACH[$s]['grades']) . '</span><span class="guide-title">' . h($t) . '</span></a></li>';
$sheetRow = '';
foreach (['plan-a-city', 'city-needs-poster', 'city-project-cards', 'city-builder-challenge-cards', 'compare-four-cities-chart', 'biomimicry-design-sheet', 'egypt-word-search'] as $s)
  $sheetRow .= '<li class="sheet-card"><a href="/teachers/worksheets/' . $s . '/"><span class="sheet-art">' . sheet_pic($s) . '</span><span class="sheet-t">' . h(sheet_label($s)) . '</span></a></li>';

// Tours: the guide, the world and the name of the tour.
$tourRow = '';
foreach ($TOURS as $slug => $t)
  $tourRow .= '<li class="tour-card world-' . $t['world'] . '"><a href="/tours/' . $slug . '/"><span class="tour-guide">' . person_img($t['world'], $t['guide'], '110px') . '</span>'
    . '<span class="tour-text"><span class="tag">' . h($WORLDS[$t['world']]['name']) . '</span><span class="tour-title">' . h($t['h1']) . '</span><span class="tour-by">' . count($t['stops']) . ' stops</span></span></a></li>';

// Vehicles through time.
$parade = [['egypt', 'chariot', 'About 3,500 years ago'], ['roman', 'chariot', 'About 2,000 years ago'], ['medieval', 'horse-and-rider', 'About 700 years ago'], ['modern', 'taxi', 'Today'], ['green', 'flower-cart', 'Inspired by nature'], ['future', 'hover-car', 'Possible future'], ['heaven', 'golden-chariot', 'Promised in the Bible']];
$road = '';
foreach ($parade as [$w, $v, $era]) {
  $road .= '<li class="world-' . $w . '"><a href="/worlds/' . $w . '/' . $v . '/"><span class="era">' . h($era) . '</span>'
    . img($w, $v, art_alt($w, $v), '150px', 'loading="lazy"') . '<span class="veh-name">' . h($WORLD_DATA[$w]['pages'][$v]['name']) . '</span><span class="what">' . h($WORLDS[$w]['name']) . '</span></a></li>';
}

// People: two from each world, standing together.
$crowd = '';
foreach (['egypt' => ['people-2', 'people-6'], 'roman' => ['people-1', 'people-6'], 'medieval' => ['people-2', 'worker-1'], 'modern' => ['people-5', 'worker-1'], 'green' => ['people-3', 'worker-2'], 'future' => ['people-5', 'people-6'], 'heaven' => ['people-2', 'people-3']] as $w => $two) {
  $pair = '';
  foreach ($two as $f) $pair .= img($w, $f, art_alt($w, $f), '90px', 'loading="lazy"');
  $crowd .= '<li class="world-' . $w . '"><a href="/worlds/' . $w . '/people/"><span class="pair">' . $pair . '</span><span class="p-name">' . h($WORLDS[$w]['short']) . ' people</span><span class="what">' . count($PEOPLE[$w]) . ' to meet</span></a></li>';
}

// Compare: water in every world.
$water = '';
foreach (WORLD_ORDER as $w) {
  [$imgName, $name] = $COMPARE[0][3][$w];
  $water .= '<li class="world-' . $w . '"><span class="cmp-mini">' . img($w, $imgName, "$name in the {$WORLDS[$w]['name']} city", '130px', 'loading="lazy"') . '</span><span class="p-name">' . h($name) . '</span><span class="what">' . h($WORLDS[$w]['short']) . '</span></li>';
}

// Artwork mosaic: a few favorites from every world.
$mosaic = '';
foreach ([['egypt', 'town-3'], ['roman', 'fitness-3'], ['green', 'shared-2'], ['heaven', 'growth-3'], ['future', 'growth-1'], ['modern', 'business-3'], ['medieval', 'town-3'], ['roman', 'vehicle-car-2'], ['heaven', 'town-1'], ['medieval', 'nt-workshop'], ['future', 'town-3'], ['modern', 'knowledge-3']] as [$w, $n]) {
  $f = "/assets/artwork/$w/$n-thumb.webp";
  if (!is_file(PUB . $f)) { fwrite(STDERR, "home mosaic missing $f\n"); continue; }
  $mosaic .= '<li class="world-' . $w . '"><img src="' . $f . '" width="480" height="480" alt="" loading="lazy" decoding="async"></li>';
}

// The shop's products, for grown-ups (build/shop.php)
// four to show here; the shop has the rest
$shopCards = shop_cards('', array_slice(array_values(array_filter(['bundle', 'journey', 'activity', 'playset', 'classroom-pack'], 'shop_open')), 0, 4));
$shopCount = count($SHOP_INFO) - count(SHOP_PACKS);

// A section's heading with a line under it, and its button on the right.
$head = fn($id, $h2, $line, $links) => '<div class="sec-row"><div class="sec-head"><h2 id="' . $id . '">' . $h2 . '</h2><p>' . $line . '</p></div><p class="sec-go">' . $links . '</p></div>';
$btn = fn($u, $t, $quiet = false) => '<a class="btn' . ($quiet ? ' btn-quiet' : '') . '" href="' . $u . '">' . $t . '</a>';
$teachHead = $head('teach-h', 'For teachers and homeschool families', 'Free lessons and projects with grade levels, timings and sources.', $btn('/teachers/', "All $teachCount teacher guides") . ' ' . $btn('/teachers/homeschool/', 'Homeschool', true));
$sheetHead = '<div class="sec-row row-sub"><h3>Print it</h3><p class="sec-go"><a href="/teachers/worksheets/">See all ' . $sheetCount . ' printables <span aria-hidden="true">&rarr;</span></a></p></div>';
$gameHead = '<div class="sec-row row-sub"><h3>More games</h3><p class="sec-go"><a href="/play/">See all ' . $gameCount . ' games <span aria-hidden="true">&rarr;</span></a></p></div>';
$tourHead = $head('tours-h', 'Take a guided tour', 'Short walks with a friendly guide and a question at every stop.', $btn('/tours/', 'About the tours'));
$roadHead = $head('road-h', 'Getting around, through time', 'Follow the road from Egyptian chariots to floating cars.', $btn('/compare/#goods', 'Compare how goods move'));
$peopleHead = $head('people-h', 'Meet the people', 'Scribes and senators, dog walkers and Mars engineers. Find out who uses each city, and how.', '');
$cmpHead = $head('cmp-h', 'Where does clean water come from?', 'One question, seven answers. Which one would work where you live?', $btn('/compare/', 'Compare the worlds'));

page('/', [
  'title' => SITE_NAME . ': how cities work, past, present and imagined',
  'desc' => h(SITE_DESC),
  'class' => 'home',
  'body' => <<<HTML
<section class="hero3">
  <div class="wrap hero3-inner">
    <div class="hero3-head">
      <div class="hero-brand">
        <img class="hero-logo" src="/assets/brand/atlas-emblem-400.webp" srcset="/assets/brand/atlas-emblem-200.webp 200w, /assets/brand/atlas-emblem-400.webp 400w, /assets/brand/atlas-emblem-800.webp 800w" sizes="(max-width: 560px) 66px, 110px" width="400" height="382" alt="">
        <p class="hero-title">Past, Present and Imagined</p>
      </div>
      <h1 class="hero-q">How does a city <span>work?</span></h1>
    </div>
    <div class="hero3-map">
      <div class="seven">
        <img src="/assets/cities/seven-worlds-900.webp" srcset="/assets/cities/seven-worlds-640.webp 640w, /assets/cities/seven-worlds-900.webp 900w, /assets/cities/seven-worlds-1200.webp 1200w, /assets/cities/seven-worlds-1600.webp 1600w" sizes="(min-width: 1500px) 890px, (min-width: 1300px) 800px, (min-width: 861px) 60vw, 72vw" width="1600" height="862" alt="One city drawn as a map, with a piece of all seven worlds: a castle and a windmill in the middle, golden palaces and a forest village behind them, a rocket base, a modern town, an amphitheater, and pyramids by a river" fetchpriority="high" decoding="async">
        <ul class="pins" aria-label="The seven worlds">{$pins}</ul>
      </div>
      <p class="seven-note">We built this city in our own City Builder. <a href="{$homeCity}">Open it and change it</a></p>
    </div>
    <div class="hero3-text">
      <p class="hero-for">For curious kids, families and classrooms</p>
      <p class="lead">Explore seven illustrated cities, from ancient Egypt to a settlement on Mars. Open any building to see how it works.</p>
      <ul class="doors">{$doors}</ul>
      <p class="hero-free">Free for everyone. No sign-up, ads or personal tracking.</p>
    </div>
  </div>
</section>

<section class="stats" aria-label="What is on this site">
  <ul class="wrap stats-list">{$statsH}</ul>
</section>

<section class="wrap section" id="worlds" aria-labelledby="worlds-h">
  <div class="sec-head"><h2 id="worlds-h">Choose a world</h2><p>The label on each card shows what is real history, what is a design idea and what the Bible promises.</p></div>
  <ul class="wcards">{$cards}</ul>
</section>

<section class="band band-play" aria-labelledby="play-h">
  <div class="wrap">
    <div class="mk">
      <div class="mk-text">
        <h2 id="play-h">Build your own city</h2>
        <p>Mix buildings from all seven worlds. The builder checks the ten things every city needs, like clean water, food and homes.</p>
        <p class="mk-go"><a class="btn btn-big" href="/play/city-builder/">Start building</a> <a class="btn btn-quiet" href="/teachers/city-builder-challenges/">Try a challenge</a></p>
        <p class="mk-or">Or open one of these cities and change it.</p>
      </div>
      <ul class="mk-cities">{$cityPics}</ul>
    </div>
    {$gameHead}
    <ul class="play-cards play-row">{$gameRow}</ul>
  </div>
</section>

<section class="band band-teach" aria-labelledby="teach-h">
  <div class="wrap">
    {$teachHead}
    <ul class="gps">{$teachPick}</ul>
    {$sheetHead}
    <ul class="sheet-grid sheet-grid-7 sheet-row">{$sheetRow}</ul>
  </div>
</section>

<section class="band band-dark" aria-labelledby="tours-h">
  <div class="wrap">
    {$tourHead}
    <ul class="tour-row">{$tourRow}</ul>
  </div>
</section>

<section class="wrap section" aria-labelledby="road-h">
  {$roadHead}
  <ol class="road">{$road}</ol>
</section>

<section class="band band-people" aria-labelledby="people-h">
  <div class="wrap">
    {$peopleHead}
    <ul class="crowd">{$crowd}</ul>
  </div>
</section>

<section class="wrap section" aria-labelledby="cmp-h">
  {$cmpHead}
  <ul class="water7">{$water}</ul>
</section>

<section class="band" aria-labelledby="art-h">
  <div class="wrap art-home">
    <ul class="mosaic" aria-hidden="true">{$mosaic}</ul>
    <div>
      <h2 id="art-h">Free artwork for everyone</h2>
      <p>Save, print and reuse all {$artCount} illustrations for any purpose (CC BY 4.0). Just credit "Illustration: The Atlas of Cities".</p>
      <p class="sec-go"><a class="btn" href="/artwork/">Browse the artwork</a> <a class="btn btn-quiet" href="/about/">About this project</a></p>
    </div>
  </div>
</section>

<section class="band band-dark shop-home" aria-labelledby="shop-h">
  <div class="wrap">
    <div class="sec-head"><p class="tag">For grown-ups</p><h2 id="shop-h">From the shop</h2><p>Board games, an activity book, a play set, classroom packs and posters, all made from these worlds. Print them at home.</p></div>
    {$shopCards}
    <p class="shop-home-more"><a class="btn" href="/shop/">See all {$shopCount} in the shop</a></p>
  </div>
</section>

<section class="band support-band" aria-labelledby="sup-h">
  <div class="wrap support-inner">
    <div><h2 id="sup-h">Free for everyone, with no ads</h2><p>If the site helps your class or family, you can help it grow.</p></div>
    <p><a class="btn" href="/support/">Support this project</a></p>
  </div>
</section>
HTML,
  'ld' => [[
    '@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => SITE_NAME, 'url' => url('/'),
    'description' => SITE_DESC, 'inLanguage' => 'en',
    'publisher' => ['@type' => 'Organization', 'name' => SITE_NAME, 'url' => url('/'), 'logo' => url('/assets/brand/atlas-logo-512.png')],
  ]],
]);

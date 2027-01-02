<?php
// Play and create: site search (/search/ and /data/search.json), the play hub (/play/), the city
// builder, the picture quiz and the passport. Included from build.php after the world, teacher and
// tour pages, because it uses their data, and before home.php. Everything runs in the browser, and
// anything a visitor makes or collects is kept only in their own browser.

// WORLD_LETTER and NOT_PIECES (the builder's piece codes) are in data.php, because building pages link to the builder too.

// What every city needs, for the city builder checklist and the quiz. Each need lists the cross-link
// groups that meet it (build/crosslinks.php) and single pages that also meet it.
$NEEDS = [
  'water'  => ['Water', ['water'], []],
  'homes'  => ['Homes', ['houses', 'flats', 'homes-tech', 'palaces'], ['green/tree-tower-home', 'green/mushroom-cottage', 'green/leafy-cottage', 'modern/mixed-use-building', 'future/tree-pod-habitat']],
  'food'   => ['Food', ['food'], ['roman/street-food', 'modern/corner-store', 'green/canopy-market', 'green/market-hall', 'egypt/market', 'egypt/granary', 'medieval/bakery', 'medieval/market-hall', 'heaven/banquet-hall', 'heaven/sharing-pavilion', 'heaven/tree-of-life']],
  'health' => ['Health', ['health', 'fitness'], []],
  'learn'  => ['Learning', ['schools', 'books', 'science'], ['modern/cultural-center']],
  'lead'   => ['Leaders', ['government'], ['roman/forum', 'roman/treasury', 'future/mission-control', 'egypt/pharaohs-palace', 'medieval/royal-castle', 'heaven/palace-of-light']],
  'meet'   => ['Places to meet', ['squares', 'shows', 'temples', 'prayer'], ['modern/community-center', 'modern/cultural-center', 'green/great-tree-hall', 'egypt/feast-hall', 'medieval/feast-hall', 'heaven/banquet-hall', 'heaven/welcome-hall', 'heaven/rainbow-pavilion']],
  'work'   => ['Work and shops', ['shops', 'making', 'storage'], ['modern/office-building', 'modern/skyscraper']],
  'safety' => ['Safety', ['safety'], ['medieval/bell-tower']],
  'nature' => ['Nature', ['nature'], ['roman/olive-grove', 'green/flower-meadow', 'modern/community-garden', 'future/greenhouse-dome', 'egypt/palm-grove', 'medieval/herb-garden', 'heaven/tree-of-life', 'heaven/lily-garden']],
];
// Ground squares in the builder: [label, need it meets]. Roads join into bends, crossings and bridges (tools/make-roads.py
// draws the shapes, look() in builder.js picks them). The Heavenly City's is the street of gold (Revelation 21:21).
const GROUND_PIECES = ['road' => ['Road', ''], 'water' => ['Water', 'water'], 'grass' => ['Grass', 'nature'], 'plaza' => ['Paved square', 'meet']];

// What the buildings in a cross-link group have in common, for the quiz's "same job" questions.
// Groups whose members are too different for a fair question are left out.
$GROUP_JOBS = [
  'water' => 'supply clean water', 'flats' => 'house many families close together', 'houses' => 'are homes for one family',
  'shows' => 'hold shows and games for big crowds', 'squares' => 'are open spaces where people meet',
  'government' => 'are where leaders meet and make decisions', 'books' => 'keep books and records',
  'schools' => 'are where children learn', 'fitness' => 'help people stay fit', 'shops' => 'supply things people need',
  'storage' => 'store goods', 'food' => 'grow plants', 'cranes' => 'lift heavy loads on building sites',
  'materials' => 'supply materials for building', 'temples' => 'were temples in the ancient world', 'prayer' => 'are places to pray', 'palaces' => 'are homes for rulers',
  'safety' => 'help keep people safe', 'science' => 'help people study the world', 'health' => 'look after people\'s health',
  'nature' => 'make room for nature',
];

function groups_of($key) {
  global $CROSSLINKS;
  $out = [];
  foreach ($CROSSLINKS as $g => $list) if (in_array($key, $list)) $out[] = $g;
  return $out;
}
function needs_of($key) {
  global $NEEDS;
  $g = groups_of($key);
  $out = [];
  foreach ($NEEDS as $id => [, $groups, $extra]) if (array_intersect($g, $groups) || in_array($key, $extra)) $out[] = $id;
  return $out;
}
// Small preview image (tools/make-thumbs.sh): [url, width, height], or null.
function thumb($w, $name) {
  $f = "/assets/thumbs/$w/$name.webp";
  if (!is_file(PUB . $f)) return null;
  [$tw, $th] = getimagesize(PUB . $f);
  return [$f, $tw, $th];
}
// The smallest web size of a building picture (most have -480; the wide aqueduct starts at -960).
function small_src($w, $name) {
  return is_file(PUB . "/assets/worlds/$w/$name-480.webp") ? "/assets/worlds/$w/$name-480.webp" : "/assets/worlds/$w/$name-960.webp";
}
function thumb_img($t, $alt = '', $attrs = 'loading="lazy"') {
  return $t ? '<img src="' . $t[0] . '" width="' . $t[1] . '" height="' . $t[2] . '" alt="' . h($alt) . '" decoding="async" ' . $attrs . '>' : '';
}
// Normalized words for searching: lower case, no accents or punctuation.
function search_words($s) {
  $s = strtolower(strtr($s, ['ö' => 'o', 'ø' => 'o', 'é' => 'e', 'è' => 'e', 'á' => 'a', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', 'ç' => 'c', 'Ö' => 'o', 'Ø' => 'o', 'É' => 'e', 'å' => 'a']));
  return trim(preg_replace('/[^a-z0-9]+/', ' ', $s));
}

// ---------- Search index: every page a visitor might look for ----------
// Each entry: name, url, type, world ('' if none), thumbnail (or null), short description, extra keywords.
$SEARCH = [];
foreach (WORLD_ORDER as $w) {
  $W = $WORLDS[$w];
  $SEARCH[] = [$W['name'], "/worlds/$w/", 'World', $w, thumb($w, $W['card']), $W['lead'], $W['short'] . ' ' . $W['type'] . ' map'];
  if (!empty($PEOPLE[$w])) $SEARCH[] = [$PEOPLE_INTRO[$w][0], "/worlds/$w/people/", 'People', $w, thumb($w, 'people-1'), 'See what they wore and where they worked, with labels, a game and a poster to print.', 'people jobs who lives clothes clothing wear costume character who am I poster labels'];
  if (!empty($WORLD_DATA[$w]['story'])) { $S = $WORLD_DATA[$w]['story']; $SEARCH[] = [$S['title'], "/worlds/$w/story/", 'Story', $w, thumb($w, array_key_first($WORLD_DATA[$w]['pages'])), $S['lead'], 'gospel bible jesus story parts']; }
  foreach ($WORLD_DATA[$w]['pages'] as $slug => $r) {
    $kw = $WORLD_DATA[$w]['cats'][$r['cat']][0] . ' ' . ($r['latin'] ?? '') . ' ' . implode(' ', array_keys($r['words']));
    $SEARCH[] = [$r['name'], "/worlds/$w/$slug/", empty($r['vehicle']) ? 'Place' : 'Vehicle', $w, thumb($w, $slug), $r['summary'], $kw];
  }
  foreach ($PEOPLE[$w] ?? [] as $file => [$pname, $role, $text, , , $tips]) {
    $worn = implode(' ', array_map(fn($t) => trim("$t[0] $t[1]"), $tips));   // so "scutum" or "amphora" finds them
    $SEARCH[] = [$pname, "/worlds/$w/people/#$file", 'Person', $w, thumb($w, $file), $role, "$text $worn"];
  }
}
foreach ($TOURS as $slug => $t) {
  $SEARCH[] = [$t['h1'] . ' tour', "/tours/$slug/", 'Tour', $t['world'], thumb($t['world'], $t['guide']), $t['theme'], 'guided tour walk ' . $t['desc']];
}
foreach ($STORIES as $w => [$slead]) {
  $SEARCH[] = [$WORLDS[$w]['name'] . ' story', "/stories/$w/", 'Story', $w, thumb($w, $WORLDS[$w]['card']), $slead, 'picture book story read aloud kids ' . story_title($w)];
}
foreach ($TEACH as $slug => $g) {
  [$lw, $ls] = explode('/', $g['links'][0] ?? 'roman/aqueduct');
  $SEARCH[] = [$g['h1'], "/teachers/$slug/", 'Teacher guide', '', thumb($lw, $ls), $g['kind'] . ', grades ' . $g['grades'], $g['subjects'] . ' lesson teacher class homeschool ' . $g['desc']];
}
$SEARCH[] = ['Free homeschool unit studies', '/teachers/homeschool/', 'Teacher guide', '', thumb('egypt', 'pyramid'), 'Seven cities in seven weeks, with a plan for every day',
  'homeschool home school homeschooling free resources unit study unit studies weekly plan curriculum co-op parents bible lessons'];
foreach (UNIT_STUDIES as $id => [$to, $name, , , $try]) $SEARCH[] = [$name, $to, 'Unit study', '', thumb(...explode('/', TEACH_UNITS[$id][3])), "Five days, with $try and pages to print",
  'homeschool home school homeschooling unit studies week plan curriculum experiment printables books certificate ' . TEACH_UNITS[$id][0]];
foreach ($COMPARE as [$key, $label, $question, $cells]) {
  $SEARCH[] = ["Compare: $label", "/compare/#$key", 'Compare', '', thumb('roman', $cells['roman'][0]) ?? thumb('modern', $cells['modern'][3] ?? ''), $question, 'compare seven worlds'];
}
foreach ([
  ['Play and create', '/play/', 'Activity', 'Free games: build a city, sort pictures, match shadows, solve puzzles, quizzes and more.', 'games play fun kids'],
  ['Build your own city', '/play/city-builder/', 'Activity', 'Mix buildings from all seven worlds and give your city everything it needs.', 'city builder game make design roads cars people'],
  ['Class map: every city on one map', '/teachers/class-map/', 'Activity', 'Paste the City Builder links of your students and see the whole class on one map.', 'class map classroom students cities links gallery walk show big screen teacher collect share google classroom my cities'],
  ['Write your name in hieroglyphs', '/play/hieroglyphs/', 'Activity', 'Type a name or a secret message and see it in Egyptian signs. Save it, print it or color it in.', 'hieroglyphics hieroglyph alphabet egyptian writing name translator letters code cartouche secret message numbers scribe'],
  ['Chariot race', '/play/chariot-race/', 'Activity', 'Drive four horses around a Roman circus. For 1 to 4 players on one screen.', 'chariot racing race rome roman circus maximus horses driver team red white blue green two players multiplayer game'],
  ['Coat of arms maker', '/play/coat-of-arms/', 'Activity', 'Design a shield with colors, an animal and a motto. Save it, print it or color it in.', 'coat of arms family crest heraldry shield knight maker generator creator design make your own emblem motto herald medieval blazon lion colors'],
  ['Parts of a coat of arms quiz', '/play/coat-of-arms/#parts', 'Activity', 'Find the crest, the helmet, the field and the motto.', 'parts of a coat of arms quiz crest torse mantling helmet shield field charge motto heraldry'],
  ['Roman mosaic maker', '/play/mosaic/', 'Activity', 'Lay colored stones, pick a picture and a border, and see your floor in a villa. Save it, print it or color it in.', 'roman mosaic mosaics maker generator creator design make your own floor tiles tesserae pattern patterns dolphin border guilloche meander greek key solomons knot symmetry art stones villa pompeii cave canem template color'],
  ['What is under a Roman mosaic?', '/play/mosaic/#layers', 'Activity', 'Stones, lime, crushed tile, mortar, tiles: the layers of a floor, with a quiz.', 'how were roman mosaics made layers floor tesserae mortar statumen rudus nucleus quiz'],
  ['Build an aqueduct', '/play/aqueduct/', 'Activity', 'Bring water from the spring to a Roman city: draw the channel, build arches, dig tunnels.', 'roman aqueduct aqueducts game build engineer water channel arches bridge tunnel slope gravity pont du gard rome stem online construct'],
  ['Clean the water', '/play/clean-water/', 'Activity', 'Turn river, lake, well and sea water into clean tap water: pick the machines and put them in the right order.', 'clean water treatment plant game drinking water purification filter filtration sand screen coagulation flocculation sedimentation settling disinfection chlorine reverse osmosis desalination germs turbidity river lake well sea salt stem science'],
  ['City Mail', '/play/city-mail/', 'Activity', 'Somebody lives in the city you built, and has written you a letter.', 'mail letter write answer envelope pen pal neighbor city builder post stamp postcard read'],
  ['City Detective', '/play/city-detective/', 'Activity', 'Something is missing in the city you built. Follow the map and the clues, and find the basket.', 'detective mystery game map coordinates grid letters numbers clues logic puzzle case city builder directions north south who has it'],
  ['City quiz', '/play/quiz/', 'Activity', 'Ten picture questions about the seven worlds.', 'quiz test game questions'],
  ['World sort', '/play/world-sort/', 'Activity', 'A race against the clock: send each picture home to its world.', 'sort sorting speed race timer game worlds'],
  ['Shadow match', '/play/shadows/', 'Activity', 'Whose shadow is it? Match shadows to buildings, people and vehicles.', 'shadow shadows silhouette shapes match game'],
  ['Zoom detective', '/play/zoom/', 'Activity', 'Name the building from a close-up as it slowly zooms out.', 'zoom close up detective guess picture game'],
  ['Odd one out', '/play/odd-one-out/', 'Activity', 'Four pictures: spot the one that does not belong.', 'odd one out puzzle thinking game'],
  ['Picture puzzle', '/play/puzzle/', 'Activity', 'Swap the mixed-up pieces until the picture is whole again.', 'jigsaw puzzle picture pieces game'],
  ['Memory match', '/play/memory/', 'Activity', 'Turn over cards and match buildings that do the same job.', 'memory cards pairs match game'],
  ['Hero Cards', '/play/hero-cards/', 'Activity', 'Duel the computer with painted cards from seven worlds, and collect them in an album.', 'hero cards trading card duel collect album game'],
  ['Card memory', '/play/card-memory/', 'Activity', 'Turn over painted trading cards and match the seven worlds.', 'memory trading cards pairs match game worlds'],
  ['Word search', '/play/word-search/', 'Activity', 'Find ten hidden city words, then learn what they mean.', 'word search letters vocabulary puzzle game'],
  ['Map hunt', '/play/map-hunt/', 'Activity', 'Read a clue, then find the place on a city map.', 'map hunt clues find game'],
  ['Your city passport', '/play/passport/', 'Activity', 'Collect a stamp for every place you open.', 'passport stamps visited progress'],
  ['Compare the worlds', '/compare/', 'Page', 'One question, seven answers: water, gathering, travel, goods and nature.', 'compare'],
  ['Guided tours', '/tours/', 'Page', 'Short walks with a guide and a question at every stop.', 'tours'],
  ['Picture-book stories', '/stories/', 'Page', 'A painted story in three chapters for every world.', 'stories picture book read aloud bedtime kids'],
  ['Teachers and families', '/teachers/', 'Page', 'Free lessons, projects and explainers for every grade.', 'teachers lessons school class'],
  ['Artwork', '/artwork/', 'Page', 'View, save and print every illustration, free under CC BY 4.0.', 'art pictures images download print free'],
  ['About this project', '/about/', 'Page', 'What each world is, privacy, accessibility and sources.', 'about privacy sources accessibility'],
  ['Support this project', '/support/', 'Page', 'Help keep the site free, with no ads.', 'donate support give shop'],
  ['Shop', '/shop/', 'Page', 'Board games, posters and classroom packs for grown-ups, made from the worlds of this site.', 'shop buy store games posters packs printable'],
  ['Life RPG', '/life-rpg/', 'Shop', 'An app for grown-ups and teens: real-life goals become quests.', 'life rpg game app habits goals quests grown-ups parents teens buy'],
  ['City Founder\'s Kit', '/founders-kit/', 'Shop', 'Print the city you built: a newspaper, play money, a map and a paper model.', 'founders kit print my city builder newspaper money map paper model poster charter postcard gift buy'],
  ['Seven Worlds Treasure Hunt', '/treasure-hunt/', 'Shop', 'A printable treasure hunt with clues made from your own hiding places.', 'treasure hunt birthday party printable clues scavenger hunt kids codes hieroglyphs cipher maze map mirror hiding places envelopes invitation church buy'],
  ['City Detective: cases to print', '/city-detective/', 'Shop', 'Mystery cases in the city your family built, with your own names on the cards.', 'city detective printable mystery game kids family logic puzzle map clue cards whodunit print buy'],
  ['City Mail: six letters to print', '/city-mail/', 'Shop', 'Letters to your child from the people who live in the city they built.', 'city mail letters kids printable pen pal envelope grandparents gift writing reading print buy'],
  ['Family City Pack', '/family-city/', 'Shop', 'The City Founder\'s Kit and City Detective in one payment.', 'family city pack bundle founders kit city detective print buy'],
  ['The Market Without Money', '/egypt-market/', 'Shop', 'An ancient Egypt trading game for a class: no coins, 32 houses and an ox for 120 deben.', 'market without money ancient egypt barter trading game simulation classroom economics deben no coins swap trade lesson teachers homeschool co-op buy'],
  ['The City Unit', '/city-unit/', 'Shop', 'Ten lessons on how cities work, with everything to print and an atlas of the cities your students build.', 'city unit ten lessons plan teachers communities social studies grades 3 to 8 project open house city night bundle classroom set atlas buy'],
  ['Ten Years Later', '/ten-years-later/', 'Shop', 'A class game: ten years go by in the cities your students built.', 'ten years later class game teachers big screen projector simulation city builder students cities flood fire drought river heat school urban planning halftime buy'],
  ['The City Course', '/city-course/', 'Shop', 'The City Unit and Ten Years Later in one payment: fourteen lessons.', 'city course fourteen lessons unit bundle teachers ten years later city unit class atlas buy'],
  ['Class Atlas Kit', '/class-atlas/', 'Shop', 'Print the cities your students built: a class book, a wall map, awards, cards and worksheets.', 'class atlas kit teachers print students cities book wall map awards certificates cards worksheets city builder open house bulletin board buy'],
  ['City Builders card game', '/city-builders/', 'Shop', 'A card game to print at home about what every city needs.', 'card game print play printable family classroom needs buy'],
  ['Classroom Pack', '/classroom-pack/', 'Shop', 'Fact cards, worksheets and discussion cards in one file to print.', 'classroom pack teachers printable fact cards worksheets discussion buy'],
  ['Poster Set', '/posters/', 'Shop', 'Nine posters to print: every world and the ten things every city needs.', 'posters print wall classroom support donate pay what you want buy'],
  ['Journey Through the Worlds', '/journey/', 'Shop', 'A board game to print: race through every world.', 'board game race dice print play family classroom buy'],
  ['City Bingo', '/bingo/', 'Shop', 'Picture bingo with 30 different cards, for a whole class.', 'bingo game classroom party print play pictures buy'],
  ['City Planners', '/planners/', 'Shop', 'A drawing game: plan a city where homes have what they need.', 'flip and write drawing game planning map print play classroom buy'],
  ['Atlas Trivia', '/trivia/', 'Shop', 'A family quiz game: 189 questions at three levels.', 'trivia quiz questions game family party classroom print buy'],
  ['Atlas Word Wall', '/wordwall/', 'Shop', '168 vocabulary cards and a glossary for the classroom.', 'word wall vocabulary words cards glossary classroom teacher print buy'],
  ['2027 Calendar', '/calendar/', 'Shop', 'A wall calendar with a landmark from a different world every month.', 'calendar 2027 wall months year gift print buy'],
  ['Build-a-City Play Set', '/playset/', 'Shop', 'A play mat and 109 stand-up buildings, people and vehicles.', 'play set mat toy stand up paper buildings kids build city print buy'],
  ['Activity Book', '/activity/', 'Shop', 'Crosswords, mazes, word scrambles and puzzles from seven worlds.', 'activity book puzzles crossword maze word scramble kids print buy'],
  ['Storybook', '/storybook/', 'Shop', 'Seven picture-book stories to print, one from every world.', 'storybook picture book stories read aloud bedtime kids print book buy'],
  ['City Memory Match', '/memory/', 'Shop', 'A memory game to print: 84 picture cards from seven worlds.', 'memory game matching pairs cards preschool toddler kids print play buy'],
  ['City Dominoes', '/dominoes/', 'Free', 'Picture dominoes to print, with seven worlds in place of the dots.', 'dominoes tiles matching game preschool toddler kids print play free'],
  ['Story Starters', '/story-starters/', 'Free', '70 writing prompts to print, ten from every world.', 'writing prompts story starters creative writing cards journal classroom teacher print free'],
  ['Family Game Night Pack', '/game-night/', 'Shop', 'Six games to print in one pack, for the whole family.', 'games pack bundle family game night board card quiz bingo memory print play buy'],
  ['Classroom Set', '/classroom-set/', 'Shop', 'Fact cards, worksheets, a word wall, bingo, puzzles and posters in one pack.', 'classroom set pack bundle teacher unit worksheets word wall bingo posters print buy'],
  ['Everything Bundle', '/bundle/', 'Shop', '13 games, books and classroom packs in one purchase.', 'bundle everything pack all games books classroom posters calendar print buy'],
] as [$n, $u, $y, $d, $k]) if (!shop_hidden_url($u)) $SEARCH[] = [$n, $u, $y, '', null, $d, $k];
// Things to do on a place's own page (crane.php, wagon.php).
foreach ([
  ['Work a treadwheel crane', 'medieval', 'crane', '#lift', 'Activity', 'Walk inside the wheel, lift five loads and build a bell tower.', 'medieval crane human hamster wheel lift build tower game simple machine wheel and axle engineering'],
  ['Lift a temple stone', 'roman', 'crane', '#lift', 'Activity', 'A Roman crane with one, three or five pulleys.', 'roman crane pulley pulleys treadwheel lift build temple game simple machine engineering'],
  ['Parts of a covered wagon quiz', 'medieval', 'covered-wagon', '#parts', 'Activity', 'Find the hoops, the hub and the tongue.', 'covered wagon parts quiz bows bed tongue hub spokes tire'],
  ['Types of covered wagons', 'medieval', 'covered-wagon', '#types', 'Page', 'A medieval wagon, a Conestoga wagon and a prairie schooner at the same scale.', 'conestoga wagon prairie schooner oregon trail pioneer pioneers oxen covered wagon types'],
] as [$n, $w, $slug, $at, $y, $d, $k]) $SEARCH[] = [$n, "/worlds/$w/$slug/$at", $y, $w, thumb($w, $slug), $d, $k];

$json = [];
foreach ($SEARCH as [$n, $u, $y, $w, $t, $d, $k]) $json[] = ['n' => $n, 'u' => $u, 'y' => $y, 'w' => $w, 't' => $t[0] ?? '', 'd' => $d, 'k' => search_words($k)];
@mkdir(PUB . '/data', 0777, true);
file_put_contents(PUB . '/data/search.json', version_paths(json_encode(['worlds' => array_map(fn($W) => $W['name'], $WORLDS), 'items' => $json], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)));
echo "wrote /data/search.json (" . count($json) . " entries)\n";

// ---------- Search page: everything A to Z, filtered as you type ----------
$az = [];
foreach ($SEARCH as $e) {
  $letter = strtoupper(search_words($e[0])[0]);
  $az[ctype_alpha($letter) ? $letter : '#'][] = $e;
}
ksort($az);
$azH = '';
$azJump = '';
foreach ($az as $letter => $list) {
  usort($list, fn($a, $b) => strnatcasecmp($a[0], $b[0]));
  $li = '';
  foreach ($list as [$n, $u, $y, $w, $t, $d, $k]) {
    $meta = $y . ($w ? ' · ' . $WORLDS[$w]['name'] : '');
    $art = $t ? thumb_img($t) : '<span class="az-icon" aria-hidden="true">' . h(substr($y, 0, 1)) . '</span>';
    $li .= '<li data-s="' . h(search_words("$n $y " . ($w ? $WORLDS[$w]['name'] : '') . " $k $d")) . '"' . ($w ? ' class="world-' . $w . '"' : '') . '><a href="' . h($u) . '"><span class="az-art">' . $art . '</span><span class="az-text"><span class="az-name">' . h($n) . '</span><span class="az-meta">' . h($meta) . '</span></span></a></li>';
  }
  $azH .= '<section class="az-sec" id="az-' . strtolower($letter) . '" aria-labelledby="azh-' . strtolower($letter) . '"><h2 id="azh-' . strtolower($letter) . '">' . $letter . '</h2><ul class="az">' . $li . '</ul></section>';
}
$azJump = az_jump(array_keys($az), fn($l) => 'az-' . strtolower($l));
$searchCount = count($SEARCH);
page('/search/', [
  'title' => 'Find a page: every building, vehicle, person and tour, A to Z',
  'desc' => h("Search all $searchCount pages of The Atlas of Cities: buildings and vehicles in seven worlds, their people, guided tours, teacher guides and games."),
  'class' => 'search-page',
  'noindex' => true, // a list of links: keep it out of search results, but let Google follow its links
  'body' => <<<HTML
<section class="wrap section page-head">
  <h1>Find a page</h1>
  <p class="lead">Every building, vehicle, person, tour and guide on the site, from A to Z.</p>
  <div class="sp-form" role="search">
    <label for="sp-q" class="sr-only">Search the site</label>
    <input type="search" id="sp-q" placeholder="Try aqueduct, Mars or library" autocomplete="off" spellcheck="false" disabled>
    <button type="button" class="btn btn-quiet" data-surprise hidden>Surprise me</button>
  </div>
  <p class="sp-count" aria-live="polite"></p>
  <nav aria-label="Letters"><ul class="az-jump">{$azJump}</ul></nav>
</section>
<div class="wrap az-all">{$azH}</div>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Find a page', '/search/']])],
]);

// ---------- Cards for the activities (the Play page, the home page, and under every game) ----------
// The Play page shows the City Builder on top, then these in rows of four (two to a row on phones), so no row has an
// empty place. Everything but the passport is a game.
const PLAY_GROUPS = [
  'Look closely' => ['/play/shadows/', '/play/zoom/', '/play/odd-one-out/', '/play/puzzle/'],
  'Show what you know' => ['/play/world-sort/', '/play/quiz/', '/play/map-hunt/', '/play/word-search/'],
  'Cards and stamps' => ['/play/hero-cards/', '/play/card-memory/', '/play/memory/', '/play/passport/'],
];
function play_games() {
  return array_values(array_diff(array_merge(['/play/city-builder/', '/play/coat-of-arms/', '/play/mosaic/', '/play/aqueduct/', '/play/clean-water/', '/play/city-detective/', '/play/city-mail/', '/play/chariot-race/'], ...array_values(PLAY_GROUPS)), ['/play/passport/']));
}
$gameCount = count(play_games());   // also on the home page

// One card: a picture and a title, and on the Play page one short line and a fact. public/js/playhub.js fills .play-mine
// with the visitor's own best result.
function play_card($href, $title, $art, $what = '', $fact = '', $go = 'arrow') {
  $mine = $fact !== '' ? '<span class="play-mine" data-mine="' . basename($href) . '"></span>' : '';
  return '<li class="play-card"><a href="' . $href . '">' . $art . '<span class="play-text"><span class="play-title">' . h($title) . '</span>'
    . ($what !== '' ? '<span class="what">' . h($what) . '</span>' . $mine : '') . '</span>'
    . ($fact !== '' ? '<span class="play-fact">' . h($fact) . '</span>' : '')
    . ($what !== '' ? '<span class="play-dot dot-' . $go . '" aria-hidden="true"></span>' : '') . '</a></li>';
}
// The cards of these pages, in this order. $short: the picture and the title alone.
function play_cards($only, $short = false) {
  global $WORLD_DATA, $WORLDS;   // $WORLDS for each world's face
  $total = 0;
  foreach ($WORLD_DATA as $D) $total += count($D['pages']);
  $b = '';
  foreach ([['modern', 'residential-tower', 0, 0], ['roman', 'pantheon', 1, 0], ['green', 'treetop-village', 0, 1], ['future', 'greenhouse-dome', 1, 1]] as [$w, $s, $i, $j]) {
    $b .= '<span class="pa-tile" style="--i:' . $i . ';--j:' . $j . '">' . thumb_img(thumb($w, $s)) . '</span>';
  }
  $stamps = '';
  foreach (WORLD_ORDER as $w) $stamps .= '<span class="pa-stamp world-' . $w . '">' . thumb_img(thumb($w, $WORLDS[$w]['face'] ?? 'people-1')) . '</span>';
  // A small letter grid with one word found.
  $letters = '';
  foreach (['KDOMEP', 'WATERS', 'LBRIGT', 'ARCHVN', 'NSQUAY'] as $r => $row) {
    foreach (str_split($row) as $c => $ch) $letters .= '<span' . ($r === 1 && $c < 5 ? ' class="on"' : '') . '>' . $ch . '</span>';
  }
  $odd = '';
  foreach ([['roman', 'forum'], ['roman', 'pantheon'], ['future', 'spaceport'], ['roman', 'amphitheater']] as $k => [$w, $s]) $odd .= '<span' . ($w === 'future' ? ' class="odd"' : '') . '>' . thumb_img(thumb($w, $s)) . '</span>';
  $bins = '';
  foreach (WORLD_ORDER as $w) $bins .= '<span class="world-' . $w . '"></span>';
  $pz = '';
  $pzSrc = thumb('green', 'treetop-village')[0] ?? '';
  for ($k = 0; $k < 9; $k++) $pz .= '<span' . ($k === 5 ? ' class="out"' : '') . ' style="background-image:url(' . $pzSrc . ');background-position:' . ($k % 3) * 50 . '% ' . intdiv($k, 3) * 50 . '%"></span>';
  $cards = [   // address => [title, one short line, a fact, the picture]
    '/play/city-builder/' => ['Build your own city', 'Mix buildings from all seven worlds.', '10 needs', '<span class="pa pa-build" aria-hidden="true"><span class="pa-ground"></span>' . $b . '</span>'],
    '/play/chariot-race/' => ['Chariot race', 'Drive for Red, White, Blue or Green in a Roman circus.', '1 to 4 players', '<span class="pa pa-race" aria-hidden="true">' . race_strip_img() . '</span>'],
    '/play/coat-of-arms/' => ['Coat of arms maker', 'Pick a shield, colors, an animal and a motto.', '20 patterns', '<span class="pa pa-arms" aria-hidden="true">' . arms_trio() . '</span>'],
    '/play/mosaic/' => ['Roman mosaic maker', 'Lay colored stones, and pick a picture and a border.', '14 pictures', '<span class="pa pa-mosaic" aria-hidden="true">' . mosaic_trio() . '</span>'],
    '/play/aqueduct/' => ['Build an aqueduct', 'Bring the water down through hills and over valleys.', '8 lands', '<span class="pa pa-aqueduct" aria-hidden="true">' . aqueduct_img('card', '', '(min-width: 900px) 280px, 46vw') . '</span>'],
    '/play/clean-water/' => ['Clean the water', 'Put the machines in the right order and watch the mud disappear.', '6 waters', '<span class="pa pa-aqueduct" aria-hidden="true">' . water_img('card', '', '(min-width: 900px) 280px, 46vw') . '</span>'],
    '/play/city-detective/' => ['City Detective', 'Something is missing in your city. Who has it?', '4 helpers', '<span class="pa pa-aqueduct" aria-hidden="true"><img src="/assets/city-detective/card.webp" width="640" height="480" alt="" loading="lazy" decoding="async"></span>'],
    '/play/city-mail/' => ['City Mail', 'Somebody in the city you built has written to you.', '1 letter', '<span class="pa pa-aqueduct" aria-hidden="true">' . mail_picture('card-play', '') . '</span>'],
    '/play/shadows/' => ['Shadow match', 'Find the building, person or vehicle that fits the shadow.', '10 shadows', '<span class="pa pa-shadow" aria-hidden="true"><span class="pa-sil">' . thumb_img(thumb('green', 'deer-statue')) . '</span><span class="pa-col">' . thumb_img(thumb('green', 'deer-statue')) . '</span></span>'],
    '/play/zoom/' => ['Zoom detective', 'A close-up slowly zooms out. Name it early to score more.', '10 pictures', '<span class="pa pa-zoom" aria-hidden="true"><span class="pa-zf">' . thumb_img(thumb('medieval', 'windmill')) . '</span></span>'],
    '/play/odd-one-out/' => ['Odd one out', 'Four pictures, and one does not belong. Can you spot it?', '10 puzzles', '<span class="pa pa-odd" aria-hidden="true"><span class="pa-oddgrid">' . $odd . '</span></span>'],
    '/play/puzzle/' => ['Picture puzzle', 'Swap the mixed-up pieces until the picture is whole again.', '9 to 25 pieces', '<span class="pa pa-puzzle" aria-hidden="true"><span class="pa-pz">' . $pz . '</span></span>'],
    '/play/world-sort/' => ['World sort', 'Send each picture home to its world before time runs out.', '1 minute', '<span class="pa pa-sort" aria-hidden="true"><span class="pa-sortcard">' . thumb_img(thumb('egypt', 'camel')) . '</span><span class="pa-bins">' . $bins . '</span></span>'],
    '/play/quiz/' => ['City quiz', 'Buildings, worlds, jobs, key words and people.', '5 quizzes', '<span class="pa pa-quiz" aria-hidden="true">' . thumb_img(thumb('roman', 'aqueduct')) . '<span class="pa-q">?</span><span class="pa-opts"><span></span><span></span><span></span></span></span>'],
    '/play/map-hunt/' => ['Map hunt', 'Read a clue, then find the place on a city map.', '8 clues', '<span class="pa pa-hunt" aria-hidden="true"><span class="pa-lens">' . thumb_img(thumb('green', 'treetop-village')) . '</span><span class="pa-handle"></span></span>'],
    '/play/word-search/' => ['Word search', 'Find the hidden city words, then learn what they mean.', '10 words', '<span class="pa pa-words" aria-hidden="true"><span class="pa-letters">' . $letters . '</span></span>'],
    '/play/hero-cards/' => ['Hero Cards', 'Duel the computer, and collect the cards in an album.', '56 cards', '<span class="pa pa-hc" aria-hidden="true">' . hc_card_html(hc_by_id('modern_heli')) . hc_card_html(hc_by_id('medieval_knight')) . hc_card_html(hc_by_id('green_fox')) . '</span>'],
    '/play/card-memory/' => ['Card memory', 'Turn over painted cards and match the seven city worlds.', '7 pairs', '<span class="pa pa-cm" aria-hidden="true">' . cm_mini() . cm_mini('medieval') . cm_mini('heaven') . '</span>'],
    '/play/memory/' => ['Memory match', 'Turn over two cards at a time and find what goes together.', '6 pairs', '<span class="pa pa-mem" aria-hidden="true"><span class="pa-card pa-card-back"><img src="/assets/brand/aoc-icon-64.webp" width="44" height="44" alt=""></span><span class="pa-card">' . thumb_img(thumb('roman', 'aqueduct')) . '</span><span class="pa-card">' . thumb_img(thumb('future', 'water-recycler')) . '</span></span>'],
    '/play/hieroglyphs/' => ['Your name in hieroglyphs', 'Type a name and see it in Egyptian signs.', 'A to Z', '<span class="pa pa-hiero" aria-hidden="true">' . hg_svg(['s', 'a', 'm']) . '</span>'],
    '/play/passport/' => ['Your city passport', 'Collect a stamp for every place you visit, and badges too.', "$total places", '<span class="pa pa-pass" aria-hidden="true">' . $stamps . '</span>'],
  ];
  $out = '';
  foreach ($only as $href) {
    [$title, $what, $fact, $art] = $cards[$href];
    $out .= $short ? play_card($href, $title, $art) : play_card($href, $title, $art, $what, $fact, $href === '/play/passport/' ? 'arrow' : 'play');
  }
  return $out;
}

require __DIR__ . '/cardmemory.php';   // Card memory: its small cards are on the hub

// ---------- The Play page ----------
$gameWord = ['Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen'][$gameCount - 10] ?? (string)$gameCount;
$playGroups = '';
foreach (PLAY_GROUPS as $name => $list) $playGroups .= '<h2 class="play-group">' . h($name) . '</h2><ul class="play-cards hub-cards">' . play_cards($list) . '</ul>';
// The top picture is the city of the home page; it opens in the builder.
$hubCity = h('/play/city-builder/#city=' . HOME_CITY);
$hieroArt = hg_svg(['a', 't', 'l', 'a', 's']);
$hieroScribe = person_img('egypt', 'people-2', '230px');   // only on tablets, where the tile is tall (site.css)
$armsArt = arms_trio(false);
$mosaicArt = mosaic_trio(false);
$raceBand = race_band('Race a chariot', 'Drive for Red, White, Blue or Green. 1 to 4 players.', false);
$aqueductBand = aqueduct_band('Build an aqueduct', 'Bring the water to the city, over valleys and through hills.', false);
function mail_picture($id, $alt, $more = 'loading="lazy"') {
  $f = "/assets/city-mail/$id.webp";
  if (!is_file(PUB . $f)) { fwrite(STDERR, "citymail.php: public$f is missing (uv run -q --with pillow python tools/make-mail-pictures.py)\n"); return ''; }
  [$w, $h] = getimagesize(PUB . $f);
  return '<img src="' . $f . '" width="' . $w . '" height="' . $h . '" alt="' . h($alt) . "\" $more decoding=\"async\">";
}
// The way to the free letter of City Mail (citymail.php), right under City Builder and on the Play page.
function mail_band($title, $line, $from) {
  return '<a class="race-band aqueduct-band mail-band" href="/play/city-mail/" data-buy="free-' . $from . '-mail">' . mail_picture('band', '') . '<span class="race-band-text"><b>' . h($title) . '</b><span>' . h($line) . '</span><span class="btn">Open the mailbox</span></span></a>';
}
$mailBand = mail_band('You\'ve got mail', 'Somebody lives in the city you built, and has written you a letter.', 'hub');
$caseBand = case_band('City Detective', 'Something is missing in your city. Four helpers carried a basket. Which one has it?', 'hub');
$waterBand = water_band('Clean the water', 'The river is brown, and the town is thirsty. Which machine comes first?');
// More to explore: stories, comparing, tours and printables.
$cmpArt = '';
foreach ([['roman', 'aqueduct'], ['egypt', 'lotus-pool'], ['future', 'water-recycler'], ['heaven', 'fountain-of-life']] as [$w, $s]) $cmpArt .= '<span>' . thumb_img(thumb($w, $s)) . '</span>';
$tourArt = '';
foreach (['egypt', 'roman', 'future'] as $w) foreach ($TOURS as $t) if ($t['world'] === $w) { $tourArt .= person_img($w, $t['guide'], '110px'); break; }
$sheetArt = '';
foreach (['city-needs-poster', 'plan-a-city', 'egypt-word-search'] as $s) $sheetArt .= '<img src="/assets/sheets/' . $s . '.webp" width="408" height="528" alt="" loading="lazy" decoding="async">';
$moreCards = play_card('/stories/', 'Picture-book stories', '<span class="pa pa-story" aria-hidden="true">' . story_img('medieval', 1, 3, '', '(min-width: 900px) 280px, 46vw') . '</span>', 'A painted story in three chapters for every world.')
  . play_card('/compare/', 'Compare the worlds', '<span class="pa pa-odd" aria-hidden="true"><span class="pa-oddgrid">' . $cmpArt . '</span></span>', 'How does each city bring water, move goods and more?')
  . play_card('/tours/', 'Guided tours', '<span class="pa pa-tour" aria-hidden="true">' . $tourArt . '</span>', 'Short walks with a guide and a question at every stop.')
  . play_card('/teachers/worksheets/', 'Things to print', '<span class="pa pa-print" aria-hidden="true">' . $sheetArt . '</span>', 'Word searches, a city planning sheet, a poster and more.');
$promo = shop_cards('', ['game-night', 'playset', 'activity', 'dominoes']);
// The games, listed for search engines.
$playList = [];
preg_match_all('~<li class="play-card"><a href="([^"]+)">.*?<span class="play-title">([^<]+)</span>~', play_cards(play_games()), $pm, PREG_SET_ORDER);
foreach ($pm as $k => [, $href, $name]) $playList[] = ['@type' => 'ListItem', 'position' => $k + 1, 'name' => html_entity_decode($name, ENT_QUOTES | ENT_HTML5), 'url' => url($href)];
page('/play/', [
  'title' => "City games for kids: $gameCount free games to play online",
  'desc' => h("$gameWord free city games for kids: build a city, solve a mystery in it, lay a Roman mosaic, clean river water, race a chariot, solve puzzles and quizzes. No sign-up."),
  'class' => 'play',
  'js' => ['playhub'],
  'body' => <<<HTML
<section class="wrap section play-top">
  <h1>City games for kids</h1>
  <p class="lead">{$gameWord} free games. No sign-up, and your scores stay on your device.</p>
  <div class="play-tops">
  <div class="play-big">
    <div class="play-big-text">
      <h2>Build your own city</h2>
      <p>Mix buildings from all seven worlds, lay roads, and watch people walk and cars drive. The builder checks the ten things every city needs.</p>
      <p class="play-big-go"><a class="btn btn-big" href="/play/city-builder/" data-mine="city-builder">Start building</a> <a class="btn btn-quiet" href="/teachers/city-builder-challenges/">Try a challenge</a></p>
    </div>
    <a class="play-big-pic" href="{$hubCity}"><img src="/assets/cities/seven-worlds-900.webp" srcset="/assets/cities/seven-worlds-640.webp 640w, /assets/cities/seven-worlds-900.webp 900w, /assets/cities/seven-worlds-1200.webp 1200w" sizes="(min-width: 1240px) 430px, (min-width: 1001px) 36vw, (min-width: 641px) 56vw, 92vw" width="1600" height="862" alt="A city with a piece of all seven worlds: streets meet in front of a castle in the middle, with golden palaces and a forest village behind it, a rocket base, a modern town, an amphitheater, and a pyramid by a river" fetchpriority="high" decoding="async"><span>Open this city</span></a>
  </div>
  <a class="play-hiero" href="/play/hieroglyphs/"><span class="play-scribe">{$hieroScribe}</span>{$hieroArt}<h2>Write your name in hieroglyphs</h2><span class="btn">Write my name</span></a>
  </div>
  <div class="play-tops play-tops-b">
  <a class="play-hiero play-arms" href="/play/coat-of-arms/"><span class="play-shields">{$armsArt}</span><h2>Make your own coat of arms</h2><span class="btn">Design my shield</span></a>
  <a class="play-hiero play-mosaic" href="/play/mosaic/"><span class="play-floors">{$mosaicArt}</span><h2>Make your own Roman mosaic</h2><span class="btn">Lay my floor</span></a>
  {$aqueductBand}
  {$raceBand}
  </div>
  {$mailBand}
  {$caseBand}
  {$waterBand}
  {$playGroups}
</section>
<section class="wrap section hub-more" aria-labelledby="more-h">
  <div class="sec-row"><h2 id="more-h">More to explore</h2><p class="sec-go"><button type="button" class="btn btn-quiet" data-surprise hidden>Surprise me</button></p></div>
  <ul class="play-cards hub-cards">{$moreCards}</ul>
</section>
<section class="band shop-promo hub-shop" aria-labelledby="promo-h"><div class="wrap"><div class="sec-head"><p class="tag">From the shop</p><h2 id="promo-h">Games to play away from the screen</h2><p>The games here are free. These ones you print at home and play around the table:</p></div>{$promo}<p class="shop-home-more"><a class="btn btn-quiet" href="/shop/">See everything in the shop</a></p></div></section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/']]),
    ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Free city games', 'numberOfItems' => count($playList), 'itemListElement' => $playList]],
]);

// ---------- City builder ----------
// Browser side: public/js/builder.js and public/css/builder.css. A piece is ground (g), a tree (t), a building (b), a person
// (p) or a vehicle (v); its code is the world's letter and the picture's name.
// One simple drawing per need, 24 x 24, for the checklist and the pieces that meet it.
const NEED_ICONS = [
  'water'  => 'M12 2.2c4.3 5.3 6.8 8.7 6.8 12a6.8 6.8 0 0 1-13.6 0c0-3.3 2.5-6.7 6.8-12z',
  'homes'  => 'M12 3 2 11.6h2.8V20.5h5.4v-6h3.6v6h5.4v-8.9H22z',
  'food'   => 'M12.3 7.3c.1-2.4 1.4-4.3 4-4.9.2 2.6-1.3 4.7-4 4.9zM12 8.7c-2.2-1.5-7.4-1.3-7.4 4.5 0 4.7 3.3 8.8 5.3 8.8.9 0 1.3-.5 2.1-.5s1.2.5 2.1.5c2 0 5.3-4.1 5.3-8.8 0-5.8-5.2-6-7.4-4.5z',
  'health' => 'M9 2.8h6V9h6.2v6H15v6.2H9V15H2.8V9H9z',
  'learn'  => 'M11.2 6.3C9 4.9 5.6 4.3 2 4.8v13.7c3.6-.5 7 .1 9.2 1.5zM12.8 6.3c2.2-1.4 5.6-2 9.2-1.5v13.7c-3.6-.5-7 .1-9.2 1.5z',
  'lead'   => 'M12 2.5 2.3 7.7V10h19.4V7.7zM4.3 11.4h2.9V18H4.3zM10.5 11.4h3V18h-3zM16.8 11.4h2.9V18h-2.9zM2.3 19.3h19.4v2.2H2.3z',
  'meet'   => 'M8.5 11.2a3.7 3.7 0 1 0 0-7.4 3.7 3.7 0 0 0 0 7.4zM16.7 11.2a3 3 0 1 0 0-6.1 3 3 0 0 0 0 6.1zM1.8 20c0-4.3 2.7-7.3 6.7-7.3s6.7 3 6.7 7.3zM16.8 20c0-2.8-.8-5-2.3-6.6.7-.4 1.4-.6 2.2-.6 3.4 0 5.5 2.7 5.5 7.2z',
  'work'   => 'M8.5 6V4.6C8.5 3.5 9.4 2.7 10.4 2.7h3.2c1 0 1.9.8 1.9 1.9V6h4.3c1 0 1.9.8 1.9 1.9v4.3H2.3V7.9C2.3 6.8 3.2 6 4.2 6zm2 0h3V4.7h-3zM2.3 13.7H10v1.6h4v-1.6h7.7v4.8c0 1-.9 1.9-1.9 1.9H4.2c-1 0-1.9-.9-1.9-1.9z',
  'safety' => 'M12 2.2 3.9 5.3v6.3c0 5 3.4 8.8 8.1 10.3 4.7-1.5 8.1-5.3 8.1-10.3V5.3z',
  'nature' => 'M12 1.8c-3.9 0-6.9 2.9-6.9 6.5 0 .5.1 1 .2 1.5-1.3.9-2.1 2.3-2.1 3.9 0 2.6 2.1 4.7 4.8 4.7h2.6v3.8h2.8v-3.8H16c2.7 0 4.8-2.1 4.8-4.7 0-1.6-.8-3-2.1-3.9.1-.5.2-1 .2-1.5 0-3.6-3-6.5-6.9-6.5z',
];
function need_icon($id) { return '<svg class="ni" aria-hidden="true"><use href="#n-' . $id . '"/></svg>'; }
$needSprite = '<svg width="0" height="0" style="position:absolute" aria-hidden="true">';
foreach (NEED_ICONS as $id => $d) $needSprite .= '<symbol id="n-' . $id . '" viewBox="0 0 24 24"><path d="' . $d . '"/></symbol>';
$needSprite .= '</svg>';
// The smallest size of a picture: plenty for a square on the map (builder.js asks for a bigger one when zoomed in).
function tiny_src($w, $name) {
  return is_file(PUB . "/assets/worlds/$w/$name-240.webp") ? "/assets/worlds/$w/$name-240.webp" : small_src($w, $name);
}
$tabs = '';
$panels = '';
$grounds = '';
$pieceCount = 0;
$cityPieces = [];
foreach (WORLD_ORDER as $n => $w) {
  $L = WORLD_LETTER[$w];
  $D = $WORLD_DATA[$w];
  $li = '';
  $piece = function ($code, $kind, $name, $src, $pic, $needs = [], $more = '') use (&$pieceCount, &$cityPieces) {
    $pieceCount++;
    preg_match_all('~ data-([a-z0-9]+)="([^"]*)"~', $more, $m);
    $cityPieces[$code] = ['kind' => $kind, 'name' => $name, 'src' => $src, 'needs' => implode(' ', $needs)] + array_combine($m[1], $m[2]);   // for the class map (classmap.php)
    return '<li><button type="button" class="piece" data-code="' . $code . '" data-kind="' . $kind . '" data-src="' . $src . '"' . ($needs ? ' data-needs="' . implode(' ', $needs) . '"' : '') . $more . '>'
      . $pic . '<span>' . h($name) . '</span></button></li>';
  };
  $pic = fn($name) => thumb_img(thumb($w, $name), '', 'loading="lazy" draggable="false"');
  foreach (GROUND_PIECES as $g => [$glabel, $need]) {
    if ("$w/$g" === 'heaven/road') $glabel = 'Street of gold';
    $li .= $piece("$L~$g", 'g', $glabel, "/assets/worlds/$w/ground-$g-256.webp", '<span class="piece-tex" style="background-image:url(/assets/thumbs/' . $w . '/ground-' . $g . '.webp)"></span>', $need ? [$need] : []);
  }
  $tree = $D['tree'];
  $li .= $piece($L . $tree, 't', ucfirst(str_replace('-', ' ', $tree)), tiny_src($w, $tree), $pic($tree), ['nature'], lights_attr('data-lights', $w, $tree));
  $cars = '';
  foreach ($D['pages'] as $slug => $r) {
    if (in_array("$w/$slug", NOT_PIECES)) continue;
    $pname = preg_replace('/ \([^)]*\)$/', '', $r['name']);   // "Snack bar (thermopolium)" is just "Snack bar" here
    if (empty($r['vehicle'])) { $li .= $piece($L . $slug, 'b', $pname, tiny_src($w, $slug), $pic($slug), needs_of("$w/$slug"), lights_attr('data-lights', $w, $slug)); continue; }
    // A vehicle turns four ways: its front and back views, and both mirrored. data-fit: width on the map and where the wheels touch (VEHICLE_FIT).
    $cars .= $piece($L . $slug, 'v', $pname, tiny_src($w, $slug), $pic($slug), [], ' data-rear="' . tiny_src($w, "rear-$slug") . '" data-fit="' . implode(' ', VEHICLE_FIT["$w/$slug"] ?? [6, 1, 1]) . '" data-go="' . (VEHICLE_GO["$w/$slug"] ?? 'road 1') . '"'
      . lights_attr('data-lights', $w, $slug) . lights_attr('data-lights2', $w, "rear-$slug"));
  }
  $folk = '';
  foreach ($PEOPLE[$w] ?? [] as $file => [$pname]) {
    $walk = is_file(PUB . "/assets/worlds/$w/walk-$file.webp") ? ' data-walk="/assets/worlds/' . $w . '/walk-' . $file . '.webp"' : '';   // four steps (tools/make-walks.py)
    $folk .= $piece($L . $file, 'p', $pname, "/assets/worlds/$w/$file-256.webp", $pic($file), [], ' data-fit="' . (4.8 * (PEOPLE_SCALE[$w] ?? 1)) . ' .98"' . $walk);
  }
  $on = $w === 'modern';
  $tabs .= '<button type="button" role="tab" class="pal-tab world-' . $w . '" id="pal-tab-' . $w . '" aria-controls="pal-' . $w . '" aria-selected="' . ($on ? 'true' : 'false') . '"' . ($on ? '' : ' tabindex="-1"') . '>'
    . thumb_img(thumb($w, $WORLDS[$w]['card']), '', 'draggable="false"') . '<span>' . h($WORLDS[$w]['short']) . '</span></button>';
  $panels .= '<div class="pal-panel world-' . $w . '" role="tabpanel" id="pal-' . $w . '" aria-labelledby="pal-tab-' . $w . '" data-world="' . $w . '"' . ($on ? '' : ' hidden') . '><p class="pal-h">' . h($WORLDS[$w]['name']) . '</p><ul class="pal-grid">' . $li . $cars . $folk . '</ul></div>';
  $grounds .= '<button type="button" class="sw world-' . $w . '" data-base="' . $w . '" data-tex="/assets/worlds/' . $w . '/ground-grass-256.webp" data-road="/assets/worlds/' . $w . '/ground-crossroads-256.webp" aria-pressed="' . ($on ? 'true' : 'false') . '" aria-label="' . h($WORLDS[$w]['short']) . ' ground" title="' . h($WORLDS[$w]['short']) . '"><span style="background-image:url(/assets/thumbs/' . $w . '/ground-grass.webp)"></span></button>';
}
$needsH = '';
foreach ($NEEDS as $id => [$label]) $needsH .= '<li class="need" data-need="' . $id . '"><button type="button" class="need-btn" aria-pressed="false">' . need_icon($id) . '<span class="need-name">' . h($label) . '</span><span class="need-by" aria-hidden="true"></span></button></li>';
$needCount = count($NEEDS);
// The challenges (CHALLENGES in cities.php): the tiles under the map, with one to three stars for how hard, and their goals
// for builder.js.
$chalCards = '';
foreach (CHALLENGES as $id => [$ct, $cd, , $level, , $few]) {
  $chalCards .= '<li><button type="button" class="chal" data-chal="' . $id . '" aria-pressed="false" title="' . h($cd) . '">' . challenge_img($id, 'loading="lazy" draggable="false"') . '<strong>' . h($ct) . '</strong><small>' . h($few) . '</small>'
    . '<span class="chal-stars" title="' . $level . '"><span aria-hidden="true">' . str_repeat('★', CHALLENGE_STARS[$level]) . '</span><span class="sr-only">' . $level . '</span></span></button></li>';
}
$chalData = json_encode(array_map(fn($c) => ['t' => $c[0], 'd' => $c[1], 'g' => $c[2]], CHALLENGES), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$chalCount = count(CHALLENGES);
$cityCards = city_cards('');
$pieceRound = floor($pieceCount / 10) * 10;
$moonIcon = NIGHT_ICON;
$modernTex = '/assets/worlds/modern/ground-grass-256.webp';
$modernRoad = '/assets/worlds/modern/ground-crossroads-256.webp';
$cbExtras = game_extras('/play/city-builder/', 'Pick a piece from any world, then tap a square, or drag it there with a mouse. Pick a road or water and drag across the map to paint a street or a river. For a ready-made city, open a world such as Roman and press Random Roman city. People walk around on their own, and cars drive once they are on a road; the pause button on the map stops them all. Press the moon to see your city at night. Tap anything in your city to move it, turn it or remove it. Tap a need in the list to see the pieces that meet it. Give your city a name, then save a picture, print it or copy its link.',
  'What every city needs, from water and homes to safety and nature, and how different places meet those needs.', 'How it works', 'What you learn');
// Questions people ask before they start (shown on the page and as FAQPage data).
$cbFaq = [
  ['Is the city builder free?', 'Yes. It is free to play, with no ads from other companies. The part called "Your city on paper" is our own shop, for grown-ups.'],
  ['Do students need an account?', 'No. There is no sign-up and nothing to install. It runs in the web browser on a computer, tablet or phone.'],
  ['What can I put in my city?', "There are more than $pieceRound pieces from seven worlds: buildings, trees, water, roads, people and vehicles. Road squares join into bends and crossings, and a road across a river becomes a bridge. People walk around your city and cars drive on its roads. Your city can have 36, 64 or 100 squares."],
  ['Can I see my city at night?', 'Yes. Press the moon on the map. The sky turns dark, windows and street lights light up, and the cars turn on their headlights. A picture you save then shows your city at night, too.'],
  ['How do I save my city?', 'Every city you build is kept in this browser, under My cities, so it is still there next time. You can also copy its link to share it or open it on another device, save a picture of it, or print it.'],
  ['What does a city need in the game?', "The checklist has $needCount needs: " . strtolower(implode(', ', array_map(fn($n) => $n[0], $NEEDS))) . '. Tap a need to see every piece that meets it.'],
  ['Can I use it in class?', "Yes. Students can build a city that meets every need, then try the $chalCount challenges, such as a Roman town, a base on Mars or a city without cars. The Share to Google Classroom button below puts the game in your class, and each challenge has a link and a QR code of its own. Print gives each student a page with their city, the needs it meets and three questions to answer. To hand it in online, they can copy the city's link, and the class map shows every student's city on one map. Students who share a computer can each start a new city: the others stay in My cities. The guide What does a city need? goes with it."],
];
$classBand = class_band();
$atlasRow = shop_years_row('builder') . shop_atlas_row('builder');
$cbShop = shop_builder_row();
$cbCase = '<div class="wrap race-band-wrap cb-case">' . mail_band('You\'ve got mail', 'Somebody has moved into your city. They have written you a letter.', 'builder') . case_band('A mystery in your city', 'Something is missing, and one of four helpers has it without knowing. Can you find it?', 'builder') . '</div>';
$cbFaqH = '';
foreach ($cbFaq as [$q, $a]) $cbFaqH .= '<div class="faq-item"><h3>' . h($q) . '</h3><p>' . h($a) . '</p></div>';
$cbFaqLd = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $cbFaq)];
page('/play/city-builder/', [
  'title' => 'Build your own city online: free city builder, no sign-up',
  'desc' => h("Build a city online, free: lay roads, place houses and castles from seven worlds, and watch people walk and cars drive. Can you give it all $needCount things a city needs? No sign-up."),
  'class' => 'play builder-page',
  'og' => 'city-builder', 'ogAlt' => 'Three cities made in the free City Builder: a castle town, a Roman town and a Mars base',
  'css' => $cbShop && shop_open('founders-kit') ? ['builder', 'kit'] : ['builder'],
  'js' => ['dusk', 'citypaint', 'builder'],
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/play/">Play</a></li><li aria-current="page">City builder</li></ol></nav>
</div>
<section class="wrap builder-head">
  <h1>Build your own city</h1>
  <p class="lead">Mix seven worlds and light up your city at night.</p>
</section>
{$needSprite}
<div class="builder" data-builder>
  <div class="b-sheet-top"><span>Name</span><span>Class</span><span>Date</span></div>
  <div class="b-bar">
    <div class="b-set" role="group" aria-label="Tools">
      <button type="button" class="ctrl b-tool" data-tool="look" aria-pressed="true">Look</button>
      <button type="button" class="ctrl b-tool" data-tool="erase" aria-pressed="false">Eraser</button>
      <button type="button" class="ctrl b-ico" data-act="undo" aria-label="Undo" title="Undo" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.5 4 4 8.5 8.5 13M4.5 8.5H14a6 6 0 0 1 0 12H9"/></svg></button>
      <button type="button" class="ctrl b-ico" data-act="redo" aria-label="Redo" title="Redo" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.5 4 20 8.5 15.5 13M19.5 8.5H10a6 6 0 0 0 0 12h5"/></svg></button>
    </div>
    <div class="b-opts" id="b-opts">
      <div class="b-set" role="group" aria-label="Ground for the whole city"><span class="b-label" aria-hidden="true">Ground</span>{$grounds}</div>
      <div class="b-set b-size" role="group" aria-label="City size"><span class="b-label" aria-hidden="true">Size</span>
        <button type="button" class="ctrl" data-size="6" aria-pressed="true" aria-label="6 by 6 squares">6×6</button>
        <button type="button" class="ctrl" data-size="8" aria-pressed="false" aria-label="8 by 8 squares">8×8</button>
        <button type="button" class="ctrl" data-size="10" aria-pressed="false" aria-label="10 by 10 squares">10×10</button>
      </div>
      <div class="b-set">
        <button type="button" class="ctrl b-roads" data-act="roads" aria-pressed="false">Street grid</button>
        <button type="button" class="ctrl" data-act="random"><span>Random <span data-random-world>Modern</span> city</span></button>
        <button type="button" class="ctrl" data-act="fresh">New city</button>
        <button type="button" class="ctrl" data-act="challenges">Challenges</button>
      </div>
    </div>
    <button type="button" class="ctrl b-more" aria-expanded="false" aria-controls="b-opts">More</button>
    <button type="button" class="ctrl b-ico b-fullbtn" data-act="full" aria-label="Full screen" title="Full screen"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"/><path d="M9 4v5H4M20 9h-5V4M15 20v-5h5M4 15h5v5"/></svg></button>
  </div>
  <div class="b-side">
    <section class="b-needs" aria-labelledby="needs-h">
      <h2 id="needs-h">Needs <span class="b-score"><strong>0</strong> of {$needCount}</span></h2>
      <p class="need-bar" aria-hidden="true"><span></span></p>
      <ul class="needs">{$needsH}</ul>
    </section>
    <div class="b-actions" role="group" aria-label="Keep your city">
      <button type="button" class="btn btn-sm" data-act="picture">Save picture</button>
      <button type="button" class="btn btn-sm btn-quiet" data-act="link">Copy link</button>
      <button type="button" class="btn btn-sm btn-quiet" data-act="print">Print</button>
    </div>
  </div>
  <div class="b-main">
    <div class="b-goals" hidden><button type="button" class="chal-what" title="What is this challenge?"><img class="chal-pic" alt="" width="50" height="30"><strong class="chal-title"></strong></button><ul class="chal-goals"></ul><button type="button" class="btn btn-sm chal-more" data-act="challenges">More challenges</button><button type="button" class="chal-stop" aria-label="Stop this challenge" title="Stop this challenge">×</button></div>
    <div class="b-stage">
      <label class="b-name"><span class="sr-only">Name of your city</span><input type="text" id="city-name" maxlength="32" placeholder="Name your city" autocomplete="off" spellcheck="false"></label>
      <button type="button" class="ctrl b-mybtn" data-act="mine" hidden>My cities <span>0</span></button>
      <button type="button" class="ctrl b-ico b-nightbtn" data-act="night" aria-pressed="false" aria-label="Night" title="Night">{$moonIcon}</button>
      <div class="b-view">
        <div class="city builder-city world-modern no-roads" style="--tex:url({$modernTex});--roadtex:url({$modernRoad});--n:6;--y0:12">
          <div class="city-ground"><div class="bcells" role="group" aria-label="City squares. Use the arrow keys to move and Enter to build."></div></div>
          <ul class="city-tiles" aria-hidden="true"></ul>
        </div>
      </div>
      <div class="b-hint" hidden><p><span><b>1</b> Pick a piece</span> <span><b>2</b> Tap a square</span></p><button type="button" class="btn btn-sm" data-act="random"><span>Start with a random <span data-random-world>Modern</span> city</span></button></div>
      <p class="b-done" role="status" hidden></p>
      <div class="b-zoom" role="group" aria-label="Map"><button type="button" class="ctrl b-ico b-life" data-act="life" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path class="i-pause" d="M8.5 5.5v13M15.5 5.5v13"/><path class="i-play" d="M8 5.2v13.6l11-6.8z"/></svg></button><button type="button" class="ctrl b-ico" data-zoom="-1" aria-label="Zoom out" disabled>−</button><button type="button" class="ctrl b-ico" data-zoom="1" aria-label="Zoom in">+</button></div>
    </div>
    <div class="b-info">
      <span class="bi-pic" aria-hidden="true" hidden></span>
      <p class="b-status" aria-live="polite">Pick a piece, then tap a square on the map.</p>
      <div class="bi-acts">
        <button type="button" class="ctrl" data-sel="move" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18M3 12h18M9 6l3-3 3 3M9 18l3 3 3-3M6 9l-3 3 3 3M18 9l3 3-3 3"/></svg><span>Move</span></button>
        <button type="button" class="ctrl" data-sel="turn" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.6-5.9M20 2.8v4.6h-4.6"/></svg><span>Turn</span></button>
        <button type="button" class="ctrl" data-sel="remove" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 7h15M9.5 7V4.2h5V7M6.8 7l1 13.3h8.4l1-13.3M10.3 11v5.5M13.7 11v5.5"/></svg><span>Remove</span></button>
        <button type="button" class="ctrl" data-sel="done" hidden>Done</button>
      </div>
    </div>
  </div>
  <section class="b-palette" aria-label="Pieces">
    <div class="pal-top">
      <label class="sr-only" for="pal-q">Find a piece</label>
      <input type="search" id="pal-q" placeholder="Find: castle, bread, car…" autocomplete="off" spellcheck="false" enterkeyhint="search">
      <div class="pal-kinds" role="group" aria-label="Show">
        <button type="button" class="chip" data-kind="" aria-pressed="true">All</button>
        <button type="button" class="chip" data-kind="b" aria-pressed="false">Buildings</button>
        <button type="button" class="chip" data-kind="p" aria-pressed="false">People</button>
        <button type="button" class="chip" data-kind="v" aria-pressed="false">Vehicles</button>
        <button type="button" class="chip" data-kind="g" aria-pressed="false">Ground</button>
      </div>
    </div>
    <p class="pal-note" hidden><span></span> <button type="button" class="linkish">Show all</button></p>
    <div class="pal-body">
      <div class="pal-tabs" role="tablist" aria-label="World">{$tabs}</div>
      <div class="pal-panels">{$panels}<p class="pal-none" hidden>Nothing found. Try another word.</p></div>
    </div>
  </section>
  <section class="b-chal" aria-labelledby="chal-h">
    <h2 id="chal-h">Challenges <span class="b-score"><strong class="chal-n">0</strong> of {$chalCount} done</span></h2>
    <ul class="chal-list">{$chalCards}</ul>
  </section>
  <dialog class="b-mine" aria-labelledby="mine-h">
    <div class="mine-top"><h2 id="mine-h">My cities</h2><button type="button" class="ctrl b-ico" data-act="closemine" aria-label="Close" title="Close">×</button></div>
    <ul class="mine-list"><li><button type="button" class="mine-new" data-act="fresh"><b aria-hidden="true">+</b>New city</button></li></ul>
    <p class="mine-note">Kept in this browser only. To open a city on another device, copy its link. <a href="/teachers/class-map/#mine">See them all on one map</a></p>
    <template class="mine-tpl"><li class="mine"><button type="button" class="mine-open"><span class="mine-pic"></span><em>On the map</em><strong></strong><small></small></button><button type="button" class="mine-del">Delete</button></li></template>
  </dialog>
  <div class="b-sheet-q">
    <p>1. Which need was the hardest to meet? How did you meet it?</p><i></i><i></i>
    <p>2. Who would like to live in your city? Why?</p><i></i><i></i>
    <p>3. What would you add next?</p><i></i><i></i>
    <small>Made with The Atlas of Cities: atlasofcities.org/play/city-builder</small>
  </div>
</div>
<script type="application/json" id="challenge-data">{$chalData}</script>
<noscript><p class="wrap setting-note">The city builder needs JavaScript. You can still explore every building from the <a href="/">home page</a>.</p></noscript>
{$cbCase}<section class="wrap section b-cities" aria-labelledby="cities-h">
  <h2 id="cities-h">Cities to start from</h2>
  <p>Open one and change anything you like. The city you were building stays in My cities.</p>
  {$cityCards}
</section>
<section class="wrap section b-think" aria-labelledby="think-h">
  <h2 id="think-h">Think about it</h2>
  <ul class="plain-points">
    <li>Who lives in your city? How do they get water, food and help when they are sick?</li>
    <li>Which world's buildings did you use most? Why?</li>
    <li>What would happen if one need was missing for a week?</li>
  </ul>
</section>
<section class="wrap section b-class" aria-labelledby="class-h">
  <h2 id="class-h">For your class</h2>
  {$classBand}{$atlasRow}
  <p><a href="/teachers/city-builder-challenges/">{$chalCount} challenges to share by link or QR code</a> · <a href="/teachers/what-does-a-city-need/">What does a city need?</a> · <a href="/teachers/design-a-city-project/">Design a city project</a></p>
</section>
{$cbShop}
<section class="wrap section" aria-labelledby="cbfaq-h">
  <h2 id="cbfaq-h">Questions about the city builder</h2>
  {$cbFaqH}
</section>
{$cbExtras}
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['City builder', '/play/city-builder/']]), $cbFaqLd,
    learning('Build your own city', 'An online city builder: place buildings, people and vehicles from seven illustrated worlds and check that the city meets every need.', '/play/city-builder/', 'City planning and what a city needs')],
]);

// ---------- Quiz ----------
$quizItems = [];
foreach ($WORLD_DATA as $w => $D) foreach ($D['pages'] as $slug => $r) {
  if (in_array("$w/$slug", NOT_PIECES)) continue;
  $quizItems[] = ['k' => "$w/$slug", 'w' => $w, 'n' => $r['name'], 'u' => "/worlds/$w/$slug/", 'i' => small_src($w, $slug), 't' => thumb($w, $slug)[0] ?? '',
    'c' => $r['cat'], 'd' => $r['summary'], 'g' => groups_of("$w/$slug"), 'nd' => needs_of("$w/$slug")]
    + (empty($r['vehicle']) ? [] : ['v' => 1]);   // the Heavenly City's vehicles are filed under its story's chapters
}
// Key words from every page (a definition that names its own word would give the answer away).
$quizWords = [];
foreach ($WORLD_DATA as $w => $D) foreach ($D['pages'] as $slug => $r) foreach ($r['words'] as $term => $def) {
  if (stripos($def, $term) !== false || strlen($term) > 24) continue;
  $quizWords[] = ['t' => $term, 'd' => $def, 'w' => $w, 'n' => $r['name'], 'u' => "/worlds/$w/$slug/", 'p' => thumb($w, $slug)[0] ?? ''];
}
// People, and the places where you would find them (build/people.php).
$quizPeople = [];
foreach ($PEOPLE as $w => $list) foreach ($list as $file => [$pname, $role, $text, $places]) {
  $quizPeople[] = ['w' => $w, 'n' => $pname, 'r' => $role, 'x' => $text, 'i' => "/assets/worlds/$w/$file-256.webp", 't' => thumb($w, $file)[0] ?? '', 'u' => "/worlds/$w/people/#$file", 'pl' => $places];
}
$worldNames = array_map(fn($W) => [$W['name'], $W['short']], $WORLDS);
$pick = fn($list, $keys) => array_map(fn($it) => array_intersect_key($it, array_flip($keys)), $list);

// A picture game that runs on public/js/quiz.js: ten questions of one kind, picked on its first screen.
// $g: path, title, desc, h1 (also the breadcrumb), lead, modes ([mode, title, text, two pictures]), data (for
// #quiz-data), key (where best scores are kept), done (the badge it earns), need (the score that earns it; every
// answer right if none), learn ([summary, subject] for search engines) and art (an extra class for the pictures).
function quiz_game($g) {
  $modes = game_modes($g['modes'], $g['art'] ?? '');
  $data = json_encode($g['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
  $h1 = h($g['h1']);
  $lead = h($g['lead']);
  $attrs = ' data-key="' . $g['key'] . '" data-done="' . $g['done'] . '"' . (empty($g['need']) ? '' : ' data-need="' . $g['need'] . '"');
  $extras = game_extras($g['path'], $g['howto'][0], $g['howto'][1]);
  $other = $g['path'] === '/play/quiz/' ? 'quiz' : 'game';
  page($g['path'], [
    'title' => $g['title'],
    'desc' => h($g['desc']),
    'class' => 'play quiz-page',
    'js' => ['quiz'],
    'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/play/">Play</a></li><li aria-current="page">{$h1}</li></ol></nav>
</div>
<section class="wrap section game quiz" data-quiz{$attrs} aria-labelledby="quiz-h">
  <h1 id="quiz-h">{$h1}</h1>
  <div class="quiz-start">
    <p class="lead">{$lead}</p>
    {$modes}
  </div>
  <div class="quiz-play" hidden>
    <div class="q-top"><p class="q-count"></p><div class="q-bar" aria-hidden="true"><span></span></div><p class="q-score"></p><button type="button" class="ctrl q-other">Stop</button></div>
    <div class="q-stage">
      <div class="q-pic"></div>
      <div class="q-side">
        <h2 class="q-ask" tabindex="-1"></h2>
        <div class="q-options"></div>
        <div class="q-foot">
          <div class="q-feedback" aria-live="polite"></div>
          <button type="button" class="btn q-next" hidden>Next question</button>
        </div>
      </div>
    </div>
  </div>
  <div class="quiz-end" hidden>
    <h2 class="q-result" tabindex="-1"></h2>
    <p class="q-msg"></p>
    <p><button type="button" class="btn q-again">Play again</button> <button type="button" class="btn btn-quiet q-other">Choose another {$other}</button></p>
    <h3>Read about them</h3>
    <ul class="q-review"></ul>
  </div>
  <noscript><p class="setting-note">{$h1} needs JavaScript. You can still explore every building from the <a href="/">home page</a>.</p></noscript>
</section>
{$extras}
<script type="application/json" id="quiz-data">{$data}</script>
HTML,
    'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], [$g['h1'], $g['path']]]), learning($g['h1'], $g['learn'][0], $g['path'], $g['learn'][1])],
  ]);
}

quiz_game([
  'path' => '/play/quiz/', 'h1' => 'City quiz',
  'title' => 'City quiz: picture questions about seven city worlds',
  'desc' => 'A free picture quiz in five parts: name the building, guess its world, match jobs, learn key words and find where people work, in seven city worlds.',
  'howto' => ['Choose one of the five quizzes. Each has ten questions with pictures: pick an answer to see whether you are right, and why. Your best score is kept on this device.',
    'The names, worlds and jobs of buildings from seven cities, the key words that describe them, and who works where.'],
  'lead' => 'Ten questions each. Choose a quiz:',
  'modes' => [
    ['name', 'Name that building', 'Look at the picture and pick its name.', [['roman', 'pantheon'], ['modern', 'public-library']]],
    ['world', 'Which world?', 'Pick the world each picture comes from.', [['medieval', 'royal-castle'], ['future', 'radio-telescope']]],
    ['job', 'Same job, different world', 'Find the building that does the same job in another world.', [['roman', 'aqueduct'], ['future', 'water-recycler']]],
    ['words', 'Key words', 'Read the meaning and pick the right word.', [['roman', 'library'], ['green', 'tree-library']]],
    ['people', 'Who works here?', 'Meet a person and find the place where they work or live.', [['modern', 'worker-1'], ['future', 'people-2']]],
  ],
  'data' => ['worlds' => $worldNames, 'jobs' => $GROUP_JOBS, 'items' => $quizItems, 'words' => $quizWords, 'people' => $quizPeople],
  'key' => 'atlas.quiz', 'done' => 'quiz',
  'learn' => ['Picture questions about buildings in seven illustrated city worlds.', 'Cities, buildings and what they are for'],
]);

// ---------- Shadow match, Zoom detective and Odd one out (picture games on quiz.js) ----------
quiz_game([
  'path' => '/play/shadows/', 'h1' => 'Shadow match',
  'title' => 'Shadow match: whose shadow is it?',
  'desc' => 'A free picture game for kids: find the building, person or vehicle that casts each black shadow, from ancient Egypt to Mars and a heavenly city.',
  'howto' => ['Look closely at the black shape, then pick the picture it belongs to. When you answer, the shadow lights up in full color. Ten shadows make a game.',
    'Looking carefully at shapes and outlines, a skill that artists, architects and scientists use every day, and the buildings, people and vehicles of seven worlds.'],
  'lead' => 'Every building, person and vehicle has its own shape. Look closely at the shadow, then find whose it is. Ten shadows a game:',
  'modes' => [
    ['shadow', 'Easy shadows', 'Four buildings from four different worlds.', [['egypt', 'sphinx'], ['egypt', 'sphinx']]],
    ['shadow-hard', 'Tricky shadows', 'All four buildings come from the same world.', [['heaven', 'bell-tower'], ['heaven', 'bell-tower']]],
    ['shadow-pv', 'People and vehicles', 'Find the person or vehicle that fits the shadow.', [['medieval', 'horse-and-rider'], ['medieval', 'horse-and-rider']]],
  ],
  'data' => ['worlds' => $worldNames, 'items' => $pick($quizItems, ['k', 'w', 'n', 'u', 'i', 't', 'c', 'd']), 'people' => $pick($quizPeople, ['w', 'n', 'r', 'x', 'i', 't', 'u'])],
  'key' => 'atlas.shadows', 'done' => 'shadows', 'need' => 8,
  'learn' => ['Match black shadows to the buildings, people and vehicles of seven illustrated city worlds.', 'Shapes, observation and city buildings'],
  'art' => ' qmode-shadow',
]);
quiz_game([
  'path' => '/play/zoom/', 'h1' => 'Zoom detective',
  'title' => 'Zoom detective: name the building from a close-up',
  'desc' => 'A free picture game: a close-up slowly zooms out, and the sooner you name the building, the more points you score. Places from seven city worlds.',
  'howto' => ['A close-up picture slowly zooms out. Pick the building\'s name as soon as you know it: early answers score 3 points, later ones 2, and answers at the end 1.',
    'Noticing details, such as roofs, columns, windows and colors, that tell one building from another.'],
  'lead' => 'Each picture starts as a close-up and slowly zooms out. Name it early for 3 points, a little later for 2, or at the end for 1. Choose a game:',
  'modes' => [
    ['zoom', 'Easy zoom', 'The four answers come from four different worlds.', [['roman', 'pantheon'], ['roman', 'pantheon']]],
    ['zoom-hard', 'Tricky zoom', 'All four answers come from the same world.', [['future', 'radio-telescope'], ['future', 'radio-telescope']]],
  ],
  'data' => ['worlds' => $worldNames, 'items' => $pick($quizItems, ['k', 'w', 'n', 'u', 'i', 't', 'c', 'd'])],
  'key' => 'atlas.zoom', 'done' => 'zoom', 'need' => 20,
  'learn' => ['Name buildings from seven illustrated city worlds as close-up pictures zoom out.', 'Observation and city buildings'],
  'art' => ' qmode-zoom',
]);
quiz_game([
  'path' => '/play/odd-one-out/', 'h1' => 'Odd one out',
  'title' => 'Odd one out: which picture does not belong?',
  'desc' => 'A free thinking game for kids: four pictures and one does not belong. Spot the place from another world, or the building with a different job.',
  'howto' => ['Four pictures appear. Three of them belong together and one does not: tap the odd one out, then read why. Ten puzzles make a game.',
    'Comparing and grouping: telling which world a place comes from, and what job a building does for its city.'],
  'lead' => 'Four pictures, and one of them does not belong. Can you spot it? Ten puzzles a game:',
  'modes' => [
    ['odd-world', 'Odd world out', 'Three come from the same world. Which one is from somewhere else?', [['medieval', 'abbey'], ['future', 'spaceport']]],
    ['odd-job', 'Odd job out', 'Three do the same job in different worlds. Which one does something else?', [['roman', 'aqueduct'], ['modern', 'stadium']]],
  ],
  'data' => ['worlds' => $worldNames, 'jobs' => $GROUP_JOBS, 'items' => $pick($quizItems, ['k', 'w', 'n', 'u', 't', 'g', 'nd'])],
  'key' => 'atlas.odd', 'done' => 'odd',
  'learn' => ['Spot the picture that does not belong: a place from another world, or a building with a different job.', 'Comparing cities and what buildings are for'],
]);

// The first screen of a game: a button for each way to play, with two pictures. The game's script reads data-mode.
// They stand in one row on laptops, so there is never an empty place at the end (--n columns).
function game_modes($modes, $art = '') {
  $out = '';
  foreach ($modes as [$m, $title, $text, $pics]) {
    $a = '';
    foreach ($pics as [$w, $s]) $a .= '<span class="world-' . $w . '">' . thumb_img(thumb($w, $s), '', '') . '</span>';
    $out .= '<li><button type="button" class="qmode" data-mode="' . $m . '"><span class="qmode-art' . $art . '" aria-hidden="true">' . $a . '</span><span class="qmode-title">' . h($title) . '</span><span class="what">' . h($text) . '</span><span class="qbest" data-best="' . $m . '"></span></button></li>';
  }
  return '<ul class="qmodes" style="--n:' . count($modes) . '">' . $out . '</ul>';
}

// Below every game: how to play it, what it teaches, and the next six games (different ones on each page).
function game_extras($self, $how, $learn, $howTitle = 'How to play', $learnTitle = 'What you learn') {
  $games = play_games();
  $at = array_search($self, $games);
  $next = [];
  for ($k = 1; $k <= 6; $k++) $next[] = $games[(($at === false ? -1 : $at) + $k) % count($games)];
  return '<section class="wrap section game-about" aria-labelledby="how-h"><div class="game-about-grid">'
    . '<div><h2 id="how-h">' . h($howTitle) . '</h2><p>' . h($how) . '</p></div>'
    . '<div><h2>' . h($learnTitle) . '</h2><p>' . h($learn) . '</p>' . ($self ? classroom_line($self) : '') . '</div></div>'
    . '<div class="sec-row row-sub"><h2>More games</h2><p class="sec-go"><a href="/play/">See all ' . count($games) . ' games <span aria-hidden="true">&rarr;</span></a></p></div>'
    . '<ul class="play-cards play-row">' . play_cards($next, true) . '</ul></section>';
}

// ---------- World sort: send pictures to their worlds before the minute is up (public/js/sort.js) ----------
$sortItems = [];
foreach ($quizItems as $it) if ($it['t']) $sortItems[] = ['w' => $it['w'], 'n' => $it['n'], 't' => $it['t'], 'u' => $it['u']];
foreach ($quizPeople as $p) if ($p['t']) $sortItems[] = ['w' => $p['w'], 'n' => $p['n'], 't' => $p['t'], 'u' => $p['u']];
// Each button shows a picture of its world.
$sortFaces = [];
foreach (WORLD_ORDER as $w) $sortFaces[$w] = thumb($w, $WORLDS[$w]['card'])[0] ?? '';
$sortData = json_encode(['worlds' => $worldNames, 'faces' => $sortFaces, 'items' => $sortItems], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$sortModes = game_modes([
  ['world', 'Which world?', 'Seven worlds, one minute. Send each picture home to its world.', [['egypt', 'pyramid'], ['future', 'hover-car']]],
  ['time', 'Long ago, today or beyond?', 'Is it from long ago, from today, from a possible future, from the Green World or from the Heavenly City?', [['roman', 'chariot'], ['green', 'mushroom-cottage']]],
]);
$sortExtras = game_extras('/play/world-sort/', 'A picture pops up: tap the world it belongs to, or in the second game, whether it is from long ago, today, a possible future, the Green World or the Heavenly City. Sort as many as you can in one minute. On a keyboard, the number keys work too.',
  'Telling history, today, the future, nature and heaven apart, by looking closely at buildings, people and vehicles.');
page('/play/world-sort/', [
  'title' => 'World sort: a speed game about seven city worlds',
  'desc' => h('A free speed game for kids: sort buildings, people and vehicles into the right world, or into long ago, today, the future, nature and heaven, before time runs out.'),
  'class' => 'play sort-page',
  'js' => ['sort'],
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/play/">Play</a></li><li aria-current="page">World sort</li></ol></nav>
</div>
<section class="wrap section game quiz sorter" data-sort aria-labelledby="sort-h">
  <h1 id="sort-h">World sort</h1>
  <div class="sort-start">
    <p class="lead">Pictures pop up one at a time. Tap where each one belongs, as fast as you can, before the minute is up. Choose a game:</p>
    {$sortModes}
  </div>
  <div class="sort-play quiz-play" hidden>
    <div class="q-top"><p class="sort-time"></p><div class="q-bar sort-bar" aria-hidden="true"><span></span></div><p class="sort-score"></p><button type="button" class="ctrl sort-other">Stop</button></div>
    <div class="sort-stage"><figure class="sort-card"></figure><p class="sort-streak" aria-hidden="true"></p></div>
    <p class="sort-say sr-only" aria-live="polite"></p>
    <div class="sort-bins" role="group" aria-label="Where does it belong?"></div>
    <p class="sort-tip">On a keyboard, press the number on a button.</p>
  </div>
  <div class="sort-end quiz-end" hidden>
    <h2 class="q-result" tabindex="-1"></h2>
    <p class="q-msg"></p>
    <p><button type="button" class="btn sort-again">Play again</button> <button type="button" class="btn btn-quiet sort-other">Choose another game</button></p>
    <div class="sort-missed-box"><h3>Take another look</h3><ul class="q-review sort-missed"></ul></div>
  </div>
  <noscript><p class="setting-note">World sort needs JavaScript. You can still explore every building from the <a href="/">home page</a>.</p></noscript>
</section>
{$sortExtras}
<script type="application/json" id="sort-data">{$sortData}</script>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['World sort', '/play/world-sort/']]),
    learning('World sort', 'A speed game: sort buildings, people and vehicles into seven illustrated city worlds, or into long ago, today, a possible future, nature and heaven.', '/play/world-sort/', 'Telling history, today, the future, nature and heaven apart')],
]);

// ---------- Picture puzzle: put a mixed-up picture back together (public/js/puzzle.js) ----------
// Two pictures from every world. The script paints each one over its world's horizon.
const PUZZLE_PICTURES = [['egypt', 'pyramid'], ['egypt', 'pharaohs-palace'], ['roman', 'amphitheater'], ['roman', 'pantheon'],
  ['medieval', 'royal-castle'], ['medieval', 'windmill'],
  ['modern', 'public-library'], ['modern', 'stadium'], ['green', 'treetop-village'], ['green', 'mushroom-cottage'],
  ['future', 'greenhouse-dome'], ['future', 'spaceport'], ['heaven', 'palace-of-light'], ['heaven', 'tree-of-life']];
$puzData = [];
$puzPicks = '';
foreach (PUZZLE_PICTURES as [$w, $s]) {
  $r = $WORLD_DATA[$w]['pages'][$s] ?? null;
  if (!$r) { fwrite(STDERR, "puzzle: unknown page $w/$s\n"); continue; }
  $puzPicks .= '<li><button type="button" class="pz-pick world-' . $w . '" data-pic="' . count($puzData) . '">' . thumb_img(thumb($w, $s)) . '<span class="pz-pick-name">' . h($r['name']) . '</span><span class="what">' . h($WORLDS[$w]['name']) . '</span><span class="qbest" data-best="' . "$w/$s" . '"></span></button></li>';
  $puzData[] = ['k' => "$w/$s", 'w' => $w, 'n' => $r['name'], 'u' => "/worlds/$w/$s/", 'b' => "/assets/worlds/$w/$s-960.webp", 'h' => "/assets/worlds/$w/horizon-1600.webp"];
}
$puzJson = json_encode($puzData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$puzExtras = game_extras('/play/puzzle/', 'Choose 9, 16 or 25 pieces, then a picture. Tap two pieces to swap them, or drag one onto another. A piece in the right place locks, and Peek shows the whole picture for a moment.',
  'Seeing how parts make a whole, planning ahead and patience, with a close look at a landmark from each world.');
page('/play/puzzle/', [
  'title' => 'Picture puzzle: put a city picture back together',
  'desc' => h('A free picture puzzle for kids: swap the pieces of a building from ancient Egypt, Rome, a modern town, a green forest city, Mars or a heavenly city.'),
  'class' => 'play puzzle-page',
  'js' => ['puzzle'],
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/play/">Play</a></li><li aria-current="page">Picture puzzle</li></ol></nav>
</div>
<section class="wrap section game quiz puzzle" data-puzzle aria-labelledby="pz-h">
  <h1 id="pz-h">Picture puzzle</h1>
  <div class="pz-start">
    <p class="lead">Choose how many pieces, then a picture. The pieces get mixed up: tap two pieces to swap them, or drag one onto another, until the picture is whole again.</p>
    <div class="chips pz-sizes" role="group" aria-label="How many pieces"><button type="button" class="chip" data-size="3" aria-pressed="true">Easy: 9 pieces</button><button type="button" class="chip" data-size="4" aria-pressed="false">Medium: 16 pieces</button><button type="button" class="chip" data-size="5" aria-pressed="false">Hard: 25 pieces</button></div>
    <ul class="pz-picks">{$puzPicks}</ul>
  </div>
  <div class="pz-play quiz-play" hidden>
    <div class="q-top"><p class="pz-name"></p><p class="pz-moves"></p></div>
    <div class="pz-stage">
      <div class="pz-board" role="group" aria-label="Puzzle pieces. Use the arrow keys to move between pieces, and Enter to pick one up or swap it."></div>
      <div class="pz-peek" hidden></div>
    </div>
    <div class="pz-side">
      <p class="pz-say" aria-live="polite"></p>
      <div class="pz-won" hidden>
        <p class="pz-won-msg"></p>
        <p><button type="button" class="btn pz-again">Mix it up again</button> <a class="btn btn-quiet pz-read" href="/">Read about it</a></p>
      </div>
      <p class="pz-actions"><button type="button" class="btn btn-quiet pz-peek-btn" aria-pressed="false">Peek at the picture</button> <button type="button" class="btn btn-quiet pz-other">Choose another picture</button></p>
    </div>
  </div>
  <noscript><p class="setting-note">The picture puzzle needs JavaScript. You can still explore every building from the <a href="/">home page</a>.</p></noscript>
</section>
{$puzExtras}
<script type="application/json" id="puzzle-data">{$puzJson}</script>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Picture puzzle', '/play/puzzle/']]),
    learning('Picture puzzle', 'A picture puzzle: swap the pieces to rebuild a building from one of seven illustrated city worlds.', '/play/puzzle/', 'Visual reasoning and city buildings')],
]);

// ---------- Passport ----------
// An open passport: on the left page the pet, the count, and the seven worlds and the badges as rings that fill up; on the right
// page the places of one world. The badges are under it. Without scripts every world is open, and the rings are links to them.
// Browser side: public/js/passport.js and public/css/passport.css.
$pp = '';
$ppVisas = '';
$ppTotal = 0;
foreach (WORLD_ORDER as $i => $w) {
  $li = '';
  foreach ($WORLD_DATA[$w]['pages'] as $slug => $r) {
    $q = $GLOBALS['CHECKS']["$w/$slug"];   // nearly every word quiz has three stars; the others say how many
    $li .= '<li data-pp="' . "$w/$slug" . '"' . ($q === 3 ? '' : ' data-q="' . $q . '"') . '><a href="/worlds/' . $w . '/' . $slug . '/"><span class="pp-art">' . thumb_img(thumb($w, $slug)) . '</span><span class="pp-name">' . h($r['name']) . '</span></a></li>';
  }
  $n = count($WORLD_DATA[$w]['pages']);
  $ppTotal += $n;
  $face = fn($w, $attrs = 'loading="lazy"') => thumb_img(thumb($w, $WORLDS[$w]['card']), '', $attrs);
  $ppVisas .= '<li class="world-' . $w . '"><a href="#pp-' . $w . '" data-pick="' . $w . '"><span class="pv-ring">' . $face($w, '') . '</span><span class="pv-name">' . h($WORLDS[$w]['short']) . '</span> <span class="pv-n"><b>0</b> of ' . $n . '</span></a></li>';
  $turn = WORLD_ORDER[($i + 1) % count(WORLD_ORDER)];
  $pp .= '<section class="pp-world world-' . $w . '" data-world="' . $w . '" aria-labelledby="pp-' . $w . '">'
    . '<div class="pp-head"><div class="pp-tt"><h2 id="pp-' . $w . '">' . h($WORLDS[$w]['name']) . '</h2><p class="pp-line"><span class="pp-count">0</span> of ' . $n . ' stamps</p></div>'
    . '<p class="pp-go"><a class="btn btn-quiet btn-sm" href="/worlds/' . $w . '/">Open the map</a></p></div>'
    . '<ul class="pp-grid">' . $li . '<li class="pp-turn world-' . $turn . '"><a href="#pp-' . $turn . '"><span class="pp-art">' . $face($turn) . '</span><span class="pp-name">Next page <b>' . h($WORLDS[$turn]['name']) . '</b></span></a></li></ul></section>';
}
// The passport pet: the Life RPG game's six pets (tools/copy-pets.sh). One is picked here, and it grows from a baby
// to young to grown as stamps are collected. Hidden until the script shows it.
$ppPets = '';
foreach (PETS as $k => $name) {
  $ppPets .= '<li><button type="button" class="pet-opt" data-pet="' . $k . '"><img src="/assets/pets/' . $k . '-baby-256.webp" width="256" height="'
    . getimagesize(PUB . "/assets/pets/$k-baby-256.webp")[1] . '" alt="" loading="lazy" decoding="async"><span>' . h($name) . '</span></button></li>';
}
$ppStar = '<svg viewBox="0 0 48 48" width="48" height="48" aria-hidden="true"><path d="M15 27 9 45l9-3 5 5 4-14M33 27l6 18-9-3-5 5-4-14" fill="#23396b"/><circle cx="24" cy="19" r="17" fill="#f0b13c" stroke="#b87a10" stroke-width="2"/><path d="m24 8 3.3 7 7.7.9-5.7 5.2 1.5 7.6L24 25l-6.8 3.7 1.5-7.6L13 15.9l7.7-.9z" fill="#fff"/></svg>';
$ppExtras = game_extras('', 'Open any place or vehicle and it gets a stamp. Its word quiz has three stars to win. Badges come from exploring the worlds and from playing the games.',
  'Set a goal, such as ten stamps in Ancient Rome, or one in every world. When they reach it, students can print their passport and hand it in.', 'How it works', 'In class');
page('/play/passport/', [
  'title' => 'Your city passport: collect a stamp for every place',
  'desc' => h("Collect a stamp for each of the $ppTotal places and vehicles in seven city worlds, win stars and badges, and raise a pet. Everything stays on your own device."),
  'class' => 'play passport-page',
  'css' => ['passport'],
  'js' => ['passport'],
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/play/">Play</a></li><li aria-current="page">Passport</li></ol></nav>
  <p class="pp-paper" aria-hidden="true"><span>Name</span><span>Date</span></p>
</div>
<section class="wrap pp-book" aria-labelledby="pp-h">
  <div class="pp-id">
    <h1 id="pp-h">Your city passport</h1>
    <p class="pp-lead">Every place you open gets a stamp.</p>
    <div class="pp-pet" role="group" aria-label="Your passport pet" hidden>
      <div class="pet-pick">
        <p class="pet-ask">Pick a pet. It grows with your stamps.</p>
        <ul class="pet-opts">{$ppPets}</ul>
      </div>
      <div class="pet-home" hidden>
        <button type="button" class="pet-pic" aria-label="Pat your pet"></button>
        <div class="pet-about">
          <p class="pet-name"></p>
          <p class="pet-next"></p>
          <div class="pp-bar" aria-hidden="true"><span></span></div>
          <p><button type="button" class="linkish pet-change">Change pet</button></p>
        </div>
      </div>
    </div>
    <p class="pp-total"><span><strong>0</strong> of {$ppTotal} stamps</span> <span class="pp-stars" hidden><strong>0</strong> of <span></span> stars</span></p>
    <div class="pp-bar" aria-hidden="true"><span></span></div>
    <ul class="pp-visas">{$ppVisas}<li class="pv-badges" hidden><a href="#badges-h"><span class="pv-ring">{$ppStar}</span><span class="pv-name">Badges</span> <span class="pv-n"><b>0</b> of 20</span></a></li></ul>
  </div>
  <div class="pp-all">{$pp}</div>
</section>
<section class="wrap pp-badges" aria-labelledby="badges-h" hidden>
  <div class="pp-head"><div class="pp-tt"><h2 id="badges-h">Badges</h2><p class="pp-line"><span class="pp-count">0</span> of 20</p></div></div>
  <ul class="badges"></ul>
  <div class="badge-info"></div>
</section>
<section class="wrap pp-foot" aria-label="Your saved progress">
  <p>Stamps, stars, badges, scores and your saved cities stay only in this browser, on this device. Nobody else can see them.</p>
  <p><button type="button" class="btn pp-print" hidden>Print my passport</button> <button type="button" class="btn btn-quiet pp-clear" hidden>Clear all my saved progress</button></p>
</section>
<noscript><style>.pp-grid img { filter: none !important; opacity: 1 !important; }</style><p class="wrap setting-note">Passport stamps need JavaScript, but every place is still listed here.</p></noscript>
{$ppExtras}
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Passport', '/play/passport/']])],
]);

// ---------- Word search: puzzles made from the key words on every page ----------
// Words read across, down or diagonally (never backwards), so younger players can find them.
// The same puzzles are used by the game (/play/word-search/) and the printable worksheets.
function ws_make($entries, $seed, $size = 12, $count = 10) {
  mt_srand($seed);
  $dirs = [[0, 1], [1, 0], [1, 1], [-1, 1]];
  $grid = array_fill(0, $size, array_fill(0, $size, ''));
  for ($i = count($entries) - 1; $i > 0; $i--) { $j = mt_rand(0, $i); [$entries[$i], $entries[$j]] = [$entries[$j], $entries[$i]]; }
  $placed = [];
  foreach ($entries as $e) {
    if (count($placed) >= $count) break;
    $word = strtoupper($e['t']);
    $len = strlen($word);
    if (isset($placed[$word])) continue;
    for ($try = 0; $try < 200; $try++) {
      [$dr, $dc] = $dirs[mt_rand(0, 3)];
      $r = mt_rand(0, $size - 1);
      $c = mt_rand(0, $size - 1);
      $er = $r + $dr * ($len - 1);
      if ($er < 0 || $er >= $size || $c + $dc * ($len - 1) >= $size) continue;
      $ok = true;
      for ($i = 0; $i < $len; $i++) { $ch = $grid[$r + $dr * $i][$c + $dc * $i]; if ($ch !== '' && $ch !== $word[$i]) { $ok = false; break; } }
      if (!$ok) continue;
      for ($i = 0; $i < $len; $i++) $grid[$r + $dr * $i][$c + $dc * $i] = $word[$i];
      $placed[$word] = [$word, $r, $c, $dr, $dc, $e['d'], $e['u'], $e['w']];
      break;
    }
  }
  $abc = 'ABCDEFGHIKLMNOPRSTUVWY';
  foreach ($grid as &$row) foreach ($row as &$ch) if ($ch === '') $ch = $abc[mt_rand(0, strlen($abc) - 1)];
  unset($row, $ch);
  return ['g' => array_map('implode', $grid), 'w' => array_values($placed)];
}
// Six puzzles for each world and six with words from all of them: one-word key words of 4 to 10 letters.
$wsWords = ['all' => []];
foreach ($quizWords as $e) {
  if (!preg_match('/^[A-Za-z]{4,10}$/', $e['t'])) continue;
  $wsWords[$e['w']][] = $e;
  $wsWords['all'][] = $e;
}
$WS_PUZZLES = [];
foreach (array_merge(WORLD_ORDER, ['all']) as $key) for ($n = 0; $n < 6; $n++) $WS_PUZZLES[$key][] = ws_make($wsWords[$key], crc32("$key-$n"));
$wsData = json_encode(['worlds' => array_map(fn($W) => $W['name'], $WORLDS), 'p' => $WS_PUZZLES], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$wsChips = '';
foreach (array_merge(WORLD_ORDER, ['all']) as $n => $key) {
  $wsChips .= '<button type="button" class="chip' . ($key === 'all' ? '' : ' world-' . $key) . '" data-set="' . $key . '" aria-pressed="' . ($n ? 'false' : 'true') . '">' . ($key === 'all' ? 'All worlds' : h($WORLDS[$key]['short'])) . '</button>';
}
$wsExtras = game_extras('/play/word-search/', 'Find the ten hidden words. They read across, down or diagonally, never backwards. Tap the first letter of a word, then the last, or drag across it. Each word you find shows what it means.',
  'The key words of city life in seven worlds, with a short meaning for every one.');
page('/play/word-search/', [
  'title' => 'City word search: find hidden words from seven city worlds',
  'desc' => h('Free city word searches: find ten hidden words about the buildings and life of seven city worlds, then learn what each one means. Print them too.'),
  'class' => 'play wsearch-page',
  'js' => ['wordsearch'],
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/play/">Play</a></li><li aria-current="page">Word search</li></ol></nav>
</div>
<section class="wrap section game wsearch" data-wsearch aria-labelledby="ws-h">
  <h1 id="ws-h">Word search</h1>
  <p class="lead">Find ten hidden city words. They read across, down or diagonally. Tap the first letter, then the last.</p>
  <div class="ws-bar">
    <div class="chips" role="group" aria-label="Words from">{$wsChips}</div>
    <p class="ws-actions"><button type="button" class="ctrl" data-ws="new">New puzzle</button> <button type="button" class="ctrl" data-ws="print">Print</button></p>
  </div>
  <div class="ws-play">
    <div class="ws-grid" role="grid" aria-label="Letter grid. Use the arrow keys to move and Enter to pick the first and last letter of a word."></div>
    <div class="ws-side">
      <p class="ws-count" aria-live="polite"></p>
      <ol class="ws-words"></ol>
    </div>
  </div>
  <noscript><p class="setting-note">The word search needs JavaScript. Printable word searches with answer keys are on the <a href="/teachers/worksheets/">worksheets page</a>.</p></noscript>
</section>
<script type="application/json" id="ws-data">{$wsData}</script>
{$wsExtras}
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Word search', '/play/word-search/']]),
    learning('City word search', 'Word searches with key words about buildings and city systems in seven worlds.', '/play/word-search/', 'City vocabulary')],
]);

// ---------- Memory match ----------
$memItems = array_map(fn($it) => ['k' => $it['k'], 'w' => $it['w'], 'n' => $it['n'], 't' => $it['t'], 'g' => $it['g']], $quizItems);
$memData = json_encode(['worlds' => array_map(fn($W) => $W['name'], $WORLDS), 'jobs' => $GROUP_JOBS, 'items' => $memItems], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$memModes = game_modes([
  ['job', 'Same job, two worlds', 'Match buildings that do the same job in different worlds.', [['roman', 'aqueduct'], ['future', 'water-recycler']]],
  ['name', 'Picture and name', 'Match each picture with its name.', [['medieval', 'windmill'], ['modern', 'stadium']]],
]);
$memExtras = game_extras('/play/memory/', 'Turn over two cards at a time. If they make a pair, they stay face up; if not, they turn back. Find all six pairs in as few moves as you can.',
  'Buildings that do the same job in different worlds, and the names of the places in each city.');
page('/play/memory/', [
  'title' => 'Memory match: city buildings from seven worlds',
  'desc' => h('A free memory game: turn over cards to match buildings that do the same job in different worlds, or match each picture with its name.'),
  'class' => 'play memory-page',
  'js' => ['memory'],
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/play/">Play</a></li><li aria-current="page">Memory match</li></ol></nav>
</div>
<section class="wrap section game memory" data-memory aria-labelledby="mem-h">
  <h1 id="mem-h">Memory match</h1>
  <div class="mem-start">
    <p class="lead">Turn over two cards at a time and find all six pairs. Choose a game:</p>
    {$memModes}
  </div>
  <div class="mem-play" hidden>
    <div class="q-top"><p class="mem-pairs"></p><p class="mem-moves"></p></div>
    <ul class="mem-grid"></ul>
    <div class="game-foot">
      <p class="mem-status" aria-live="polite"></p>
      <p class="mem-actions"><button type="button" class="btn mem-again">New game</button> <button type="button" class="btn btn-quiet mem-other">Choose another game</button></p>
    </div>
  </div>
  <noscript><p class="setting-note">Memory match needs JavaScript. You can still explore every building from the <a href="/">home page</a>.</p></noscript>
</section>
<script type="application/json" id="memory-data">{$memData}</script>
{$memExtras}
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Memory match', '/play/memory/']]),
    learning('Memory match', 'A card game: match buildings that do the same job in seven city worlds.', '/play/memory/', 'Comparing cities')],
]);

// ---------- Map hunt (the game runs on each world's map: /worlds/{world}/#hunt) ----------
$huntCards = '';
foreach (WORLD_ORDER as $w) {
  $W = $WORLDS[$w];
  $huntCards .= '<li class="play-card world-' . $w . '"><a href="/worlds/' . $w . '/#hunt"><span class="pa pa-world"><span class="pa-sky">' . img($w, 'horizon', '', '(min-width: 900px) 360px, 90vw', 'loading="lazy"') . '</span>'
    . '<span class="pa-big">' . thumb_img(thumb($w, $W['card'])) . '</span></span>'
    . '<span class="play-text"><span class="play-title">' . h($W['name']) . '</span><span class="what">' . h($W['type']) . '</span><span class="play-go">Start the hunt <span aria-hidden="true">&rarr;</span></span></span></a></li>';
}
$huntExtras = game_extras('/play/map-hunt/', 'Pick a city. Above its map, press Map hunt, then read each clue and tap the place it describes. Eight clues make a round.',
  'Reading a map, and what each building is for.');
page('/play/map-hunt/', [
  'title' => 'Map hunt: find places on seven illustrated city maps',
  'desc' => h('A free map game: read a clue about a building, then find it on an illustrated city map of ancient Egypt, Rome, a modern town and more.'),
  'class' => 'play',
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/play/">Play</a></li><li aria-current="page">Map hunt</li></ol></nav>
</div>
<section class="wrap section page-head game">
  <h1>Map hunt</h1>
  <p class="lead">Read a clue, then find the place on the city map. Eight clues a round. Pick a city:</p>
  <ul class="play-cards hunt-cards">{$huntCards}</ul>
</section>
{$huntExtras}
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Map hunt', '/play/map-hunt/']]),
    learning('Map hunt', 'Read clues about city buildings and find them on illustrated city maps.', '/play/map-hunt/', 'Map reading and city buildings')],
]);

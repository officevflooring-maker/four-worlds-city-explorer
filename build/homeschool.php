<?php
// The homeschool page (/teachers/homeschool/): seven weeks, one for each world, with a plan for five days and a Bible lesson of our
// sister site that uses the same world's pictures; then the lessons by subject, more Bible lessons, the classroom tools and the
// questions parents ask. Included from build.php after teachhub.php, whose tools it shows too. Browser side: public/js/homeschool.js
// (ticks and printing), public/js/teachers.js (the tabs), public/css/homeschool.css and public/css/teachers.css.

// The weeks, in order. The key is a topic of the Teachers page (TEACH_UNITS in teachpages.php), and the week's address (#egypt).
//   see    Monday: three places of the world; the one with a * stands in the middle of the picture
//   learn  Wednesday: a guide, and a second one for a family with more time. A place of the world works too ('learnPic' then
//          names the picture's pieces)
//   print  Thursday: printables
//   bible  the chapter of our sister site that uses this world's pictures: [address, title, picture]
//   seeNote, learnNote: the line under the day, where the usual one does not fit
// Tuesday is the world's tour, Friday its map hunt and its City Builder challenge. tools/challenge-qr.py makes a QR code for each
// week: run it after adding one.
const HOME_WEEKS = [
  'egypt' => ['see' => ['*sphinx', 'family-house', 'papyrus-boat'], 'learn' => ['how-were-the-pyramids-built', 'daily-life-in-ancient-egypt'],
    'print' => ['egypt-vocabulary', 'egypt-word-search', 'hieroglyph-alphabet'], 'play' => ['/play/hieroglyphs/', 'Write your name in hieroglyphs'], 'bible' => ['rescue', 'God rescues His people', 'granary']],
  'rome' => ['see' => ['*circus', 'domus', 'chariot'], 'learn' => ['how-did-roman-aqueducts-work', 'build-a-roman-aqueduct'],
    'print' => ['roman-vocabulary', 'aqueduct-parts', 'roman-mosaic-template'], 'play' => ['/play/chariot-race/', 'Race a chariot'], 'bible' => ['jesus', 'Jesus comes', 'inn']],
  'middle-ages' => ['see' => ['*tournament-field', 'peasant-cottage', 'horse-and-rider'], 'learn' => ['how-did-castles-work', 'medieval-market-day-lesson'],
    'print' => ['medieval-vocabulary', 'medieval-word-search', 'coat-of-arms-template'], 'play' => ['/play/coat-of-arms/', 'Make a coat of arms'], 'bible' => ['kingdom', 'The kingdom Jesus taught about', 'shepherds-cottage']],
  'cities' => ['see' => ['*skyscraper', 'single-family-house', 'taxi'], 'learn' => ['what-does-a-city-need', 'explore-your-town-scavenger-hunt'],
    'print' => ['modern-vocabulary', 'city-needs-matching', 'clean-water-diagram'], 'play' => ['/play/clean-water/', 'Clean river water'], 'bible' => ['your-town', 'Jesus in your town', 'place-of-worship']],
  'nature' => ['see' => ['*treetop-village', 'hillside-home', 'deer-sleigh'], 'learn' => ['biomimicry-examples-for-students', 'sustainable-city-project-ideas'],
    'learnNote' => 'Grades 4-12, 6 projects to try',
    'print' => ['green-vocabulary', 'biomimicry-matching', 'green-word-search'], 'bible' => ['creation', 'God made everything', 'garden-court']],
  'space' => ['see' => ['*launch-pad', 'inflatable-habitat', 'pressurized-rover'], 'learn' => ['how-could-humans-live-on-mars', 'design-a-mars-colony-project'],
    'print' => ['future-vocabulary', 'earth-and-mars-matching', 'future-word-search'], 'bible' => ['ends-of-the-earth', 'To the ends of the earth', 'radio-telescope']],
  // the Heavenly City tells the story of Jesus in 35 parts, one at each place
  'jesus' => ['see' => ['angel-statue', 'bell-tower', '*palace-of-light'], 'seeNote' => 'Jesus is born: three parts',
    'learn' => ['sky-bridge', 'building-materials', 'story-of-jesus-bible-lesson'], 'learnPic' => ['*sky-bridge', 'building-materials'], 'learnNote' => 'Parts 28 and 29 of 35',
    'print' => ['heaven-vocabulary', 'heaven-word-search'], 'bible' => ['new-city', 'Everything new', 'tree-of-life'],
    'next' => ['/worlds/heaven/story/', 'Read all 35 parts of the story']],
];
// The guides by subject. A subject with fewer than three cards shares its row with the next one.
const HOMESCHOOL_SUBJECTS = [
  ['History', ['how-were-the-pyramids-built', 'daily-life-in-ancient-egypt', 'daily-life-in-ancient-rome', 'how-did-roman-aqueducts-work', 'how-did-castles-work', 'daily-life-in-a-medieval-town']],
  ['Bible', ['story-of-jesus-bible-lesson']],
  ['Writing and art', ['fantasy-city-worldbuilding', 'free-images-for-classroom']],
  ['Science and engineering', ['build-a-roman-aqueduct', 'how-do-cities-get-clean-water', 'how-could-humans-live-on-mars', 'biomimicry-examples-for-students']],
  ['Civics and community', ['what-does-a-city-need', 'how-local-government-works', 'explore-your-town-scavenger-hunt', 'design-a-city-project', 'city-builder-challenges']],
];

// ---------- The seven weeks ----------
// A picture that opens a page. The same page has a link in words below it, so the keyboard and screen readers skip the picture.
$picLink = fn($href, $cls, $pic) => '<a' . ($cls ? ' class="' . $cls . '"' : '') . ' href="' . $href . '" tabindex="-1" aria-hidden="true">' . $pic . '</a>';
// One day: its number, what to do, a short line, the links ([address, name]) and the picture above them.
$day = function ($n, $do, $note, $links, $pic) {
  $li = '';
  foreach ($links as [$href, $name]) $li .= '<li><a href="' . $href . '">' . h($name) . '</a></li>';
  return '<li class="wd"><div class="wd-pic">' . $pic . '</div><div class="wd-text"><h3><span class="wd-day">' . ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'][$n] . '</span> ' . $do . '</h3>'
    . '<p class="wd-note">' . h($note) . '</p><ul>' . $li . '</ul></div></li>';
};
$weekTabs = '';
$weekBody = '';
$weekList = [];
$weekIds = array_keys(HOME_WEEKS);
foreach ($weekIds as $k => $id) {
  $plan = HOME_WEEKS[$id];
  [$name, $tab, $w, $tabPic, , $more] = TEACH_UNITS[$id];
  $weekNo = $k + 1;
  $places = $WORLD_DATA[$w]['pages'];
  $place = fn($slug) => ["/worlds/$w/$slug/", $places[$slug]['part'][1] ?? $places[$slug]['name']];   // a place of the Heavenly City has the name of its part of the story
  // Monday: three places
  $names = $pics = [];
  foreach ($plan['see'] as $s) {
    $slug = ltrim($s, '*');
    $names[] = $place($slug);
    $pics[$s[0] === '*' ? 'la-m' : 'la-x'][] = $picLink("/worlds/$w/$slug/", $s[0] === '*' ? 'la-m' : 'la-x', img($w, $slug, '', $s[0] === '*' ? CARD_MAIN : CARD_SIDE, 'loading="lazy"'));
  }
  $days = $day(0, 'Explore', $plan['seeNote'] ?? 'A landmark, a home and a ride', $names, '<span class="la la-three world-' . $w . '">' . $pics['la-x'][0] . $pics['la-m'][0] . $pics['la-x'][1] . '</span>');
  // Tuesday: the world's guided tour
  foreach ($TOURS as $slug => $t) if ($t['world'] === $w) break;
  $days .= $day(1, 'Take the tour', count($t['stops']) . ' stops, ' . $t['time'], [["/tours/$slug/", $t['h1']], ["/tours/$slug/#certificate", 'Print the certificate']], $picLink("/tours/$slug/", '', tour_art($t)));
  // Wednesday: a lesson, and a second one
  $links = [];
  foreach ($plan['learn'] as $s) $links[] = isset($TEACH[$s]) ? ["/teachers/$s/", LESSON_CARDS[$s][0]] : $place($s);
  $first = $plan['learn'][0];
  $art = isset($plan['learnPic']) ? [$w, ...$plan['learnPic']] : array_slice(LESSON_CARDS[$first], 1);
  $days .= $day(2, 'Do a lesson', $plan['learnNote'] ?? implode(', ', lesson_facts($first)), $links, $picLink($links[0][0], '', card_art(...$art)));
  // Thursday: printables
  $links = [];
  $fan = '';
  foreach ($plan['print'] as $s) {
    $links[] = ["/teachers/worksheets/$s/", str_ends_with($s, '-vocabulary') ? 'Vocabulary' : (str_ends_with($s, '-word-search') ? 'Word search' : sheet_label($s))];
    $fan .= $picLink("/teachers/worksheets/$s/", '', sheet_pic($s));
  }
  $days .= $day(3, 'Print', 'With answer keys', $links, '<span class="wd-fan">' . $fan . '</span>');
  // Friday: the map hunt and a building challenge
  $build = substr(current(array_filter($more, fn($m) => str_starts_with($m, 'build:'))), 6);
  $bName = CHALLENGES[$build][0];
  $bHref = "/play/city-builder/#challenge=$build";
  $days .= $day(4, 'Play', 'Find it, then build it', [["/worlds/$w/#hunt", 'Map hunt'], [$bHref, 'Build ' . lcfirst($bName)], ...(isset($plan['play']) ? [$plan['play']] : [])],
    '<span class="wd-play">' . $picLink("/worlds/$w/#hunt", 'tm-pic tm-lens', thumb_img(thumb($w, $WORLDS[$w]['card']))) . $picLink($bHref, 'tm-pic tm-town', challenge_img($build)) . '</span>');
  // Any day
  [$bibleTo, $bibleName, $biblePic] = $plan['bible'];
  $extra = '';
  foreach ([
    ["/stories/$w/", 'wx-story', story_img($w, 1, 3, '', '75px'), 'A picture-book story', 'Three short chapters'],
    [SISTER_URL . "$bibleTo/", 'wx-bible', thumb_img(thumb($w, $biblePic)), $bibleName, 'Bible lesson on our sister site'],
    ['/teachers/worksheets/compare-four-cities-chart/', 'wx-sheet', sheet_pic('compare-four-cities-chart'), 'Compare seven cities', 'Fill in one column a week'],
    ["/play/passport/#pp-$w", 'wx-stamp', thumb_img(thumb($w, $WORLDS[$w]['face'] ?? 'people-1')), 'City passport', 'A stamp for every place'],
  ] as [$href, $cls, $pic, $title, $line]) $extra .= '<li><a href="' . $href . '"><span class="wx-pic ' . $cls . '">' . $pic . '</span><span class="wx-text"><b>' . h($title) . '</b><span>' . h($line) . '</span></span></a></li>';
  $words = implode(', ', array_map('h', $VOCAB_WORDS[$w]));
  $nameH = h($name);
  $unitTo = UNIT_STUDIES[$id][0];
  $band = unit_band($id);
  // the next week opens on this page (teachers.js), the last week has a page to go on with
  [$go, $goTo, $goName] = isset($plan['next']) ? ['wk-go', ...$plan['next']] : ['tt-go', '#' . $weekIds[$weekNo], 'Next: ' . TEACH_UNITS[$weekIds[$weekNo]][0]];
  $next = '<a class="' . $go . '" href="' . $goTo . '">' . h($goName) . ' <span aria-hidden="true">&rarr;</span></a>';
  $weekTabs .= '<li><a href="#' . $id . '" class="tt world-' . $w . '"><span class="tt-pic">' . thumb_img(thumb(...explode('/', $tabPic)), '', '') . '</span><span><small>Week ' . $weekNo . '</small>' . h($tab) . '</span></a></li>';
  $weekBody .= <<<HTML
<section class="tu world-{$w}" id="{$id}" aria-labelledby="{$id}-h">
  <div class="tu-head"><h2 id="{$id}-h"><small>Week {$weekNo}</small> {$nameH}</h2><p><button type="button" class="btn btn-quiet btn-sm wk-print" hidden>Print this week</button> <a class="btn btn-sm" href="{$unitTo}">Open the full week</a></p></div>
  <div class="wk-paper wk-top"><p>Name</p><p>Date</p><span class="wk-scan">Scan to open<br>this week <img src="/assets/qr/week-{$id}.svg" width="96" height="96" alt="" loading="lazy" decoding="async"></span></div>
  <ol class="wk">{$days}</ol>
  {$band}
  <h3 class="tu-sub">Any day this week</h3>
  <ul class="wx">{$extra}</ul>
  <p class="wk-foot"><span class="wk-done" role="status"></span><button type="button" class="linkish wk-print" data-all hidden>Print all seven weeks</button>{$next}</p>
  <div class="wk-paper wk-notes"><p><b>Ten words to learn:</b> {$words}</p><p class="wk-line"><b>My favorite place, and why:</b></p><p class="wk-line"><b>Something I want to know more about:</b></p><p class="wk-from">Free to print and share. The Atlas of Cities, atlasofcities.org/teachers/homeschool/</p></div>
</section>
HTML;
  $weekList[] = ['@type' => 'ListItem', 'position' => $weekNo, 'name' => UNIT_STUDIES[$id][1], 'url' => url($unitTo)];
}
// The top's picture: children of the seven worlds on their way to a family's house. The ones on the right are turned around.
$homeArt = '';
foreach (['egypt/people-3', 'medieval/people-3', 'roman/people-3', '*', 'modern/people-3', 'future/people-1', 'heaven/people-3'] as $p)
  $homeArt .= $p === '*' ? '<span class="la-m">' . img('modern', 'single-family-house', '', '130px', 'loading="lazy"') . '</span>' : '<span class="la-x">' . person_img(...[...explode('/', $p), '60px']) . '</span>';

// ---------- The lessons by subject ----------
$subjectBlocks = '';
foreach (HOMESCHOOL_SUBJECTS as [$label, $slugs]) {
  $cards = [];
  foreach ($slugs as $s) {
    if (!isset($TEACH[$s])) { fwrite(STDERR, "homeschool page: unknown guide $s\n"); continue; }
    $cards[] = lesson_card($s);
    $weekList[] = ['@type' => 'ListItem', 'position' => count($weekList) + 1, 'name' => $TEACH[$s]['h1'], 'url' => url("/teachers/$s/")];
  }
  if ($label === 'Bible') $cards[] = story_card();   // the Heavenly City's story page goes with the Bible lesson
  $subjectBlocks .= '<section class="cat' . (count($cards) < 3 ? ' half' : '') . '" aria-label="' . h($label) . '"><h3>' . h($label) . '</h3><ul class="lcs" style="--n:' . count($cards) . '">' . implode('', $cards) . '</ul></section>';
}
// ---------- More from our sister site, Every Stone Speaks (only pages that are live there) ----------
$sisterCards = '';
foreach ([
  ['timeline/', 'Timeline', 'The Bible in order', 'From the first garden to the new city', card_art('two', 'green/garden-court', 'heaven/pearl-gate')],
  ['bible-heroes/', 'Stories', 'Bible heroes', 'Noah, Joseph, David and more', card_art('egypt', '*granary', 'sailing-boat')],
  ['parables/', 'Stories', 'The parables of Jesus', 'Short stories He told', card_art('medieval', 'people-1', '*farmstead')],
  ['i-am/', 'Lesson', "The seven \"I\u{00A0}am\" sayings", 'Bread, light, the good shepherd', card_art('medieval', '*shepherds-cottage', 'people-3')],
  ['memory-verses/', 'Print', 'Memory verse cards', 'Learn one a week', card_art('frames', 'medieval/gatehouse', 'heaven/lamp-tower', 'green/blossom-tree')],
  ['seasons/', 'Families', 'Advent, Lent and Easter', 'A picture and a reading a day', card_art('heaven', '*lily-garden')],
] as [$to, $kind, $title, $line, $art]) $sisterCards .= pic_card(SISTER_URL . $to, $kind, $title, [$line], $art);
$sisterHome = SISTER_URL;

// ---------- The questions ----------
$hsFaq = [
  ['What is in a unit study?', 'A plan for five days, with three things to open each day. Then an experiment to try at home, five moments in photos, ten words, three books for the library and a certificate.'],
  ['Can I print a whole week at once?', 'Yes. Open the full week, tick the pages you want and press Print. The plan, the experiment, the worksheets and the answer keys come out together.'],
  ['Is it free for homeschool families?', 'Yes. Every week, lesson guide, worksheet, tour and game is free, with no account. The shop sells optional printable games and packs, and everything else stays free.'],
  ['What ages is it for?', 'Most of it suits ages 8 to 14 (grades 3 to 8). Each lesson guide lists its grades: the Bible lesson starts at kindergarten, and a few guides go up to grade 12.'],
  ['How long does a week take?', 'About 30 to 45 minutes a day for five days. Wednesday has a second lesson or project, for families with more time.'],
  ['Do we have to go in order?', 'No. The weeks go from ancient Egypt to the city God promises, but each one stands on its own. Start with the city your child likes best.'],
  ['Does my child need an account or an email?', 'No. Nothing asks for a name or an email. The days you tick, passport stamps, game scores and the city your child builds stay in your own browser.'],
  ['Can we use it in a co-op?', 'Yes. The week plans, lesson guides and worksheets are free to print and share for teaching, for one family or a whole group. Please credit The Atlas of Cities.'],
  ['Is there Bible teaching?', 'Yes. Every week has a Bible lesson on our sister site, Every Stone Speaks, with pictures of the same city. In week 7, the Heavenly City tells the story of Jesus as the Bible tells it, in 35 parts, with verses from the Berean Standard Bible.'],
  ['Does it work on a tablet or a Chromebook?', 'Yes. It runs in any web browser, on phones, tablets, Chromebooks and computers, with nothing to install.'],
];
$faqHtml = implode('', array_map(fn($f) => '<details><summary>' . h($f[0]) . '</summary><p>' . h($f[1]) . '</p></details>', $hsFaq));
$hsFaqLd = array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $hsFaq);

page('/teachers/homeschool/', [
  'title' => 'Free Homeschool Unit Studies: 7 Cities in 7 Weeks',
  'desc' => h('Seven free one-week unit studies with a plan for every day: ancient Egypt, Rome, the Middle Ages, cities, nature, Mars and the story of Jesus. No sign-up.'),
  'class' => 'teachers hs',
  'css' => ['teachers', 'homeschool'],
  'js' => ['homeschool', 'teachers'],   // in this order: the first one tells the second which week to open
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/teachers/">Teachers &amp; Homeschool</a></li><li aria-current="page">Homeschool</li></ol></nav>
</div>
<section class="wrap th-head hs-head">
  <div>
    <h1>Free homeschool unit studies</h1>
    <p class="lead">Seven cities in seven weeks, with a plan for every day.</p>
    <ul class="hs-facts"><li>Ages 8 to 14</li><li>30 to 45 minutes a day</li><li>No sign-up or ads</li><li>Free to print</li></ul>
  </div>
  <p class="hs-art la world-modern" aria-hidden="true">{$homeArt}</p>
</section>
<div class="wrap units weeks">
  <nav aria-label="Weeks"><ul class="tts">{$weekTabs}</ul></nav>
  {$weekBody}
</div>
<section class="wrap hs-part" aria-labelledby="subj-h">
  <h2 id="subj-h">Lessons by subject</h2>
  <div class="subjects">{$subjectBlocks}</div>
</section>
<section class="wrap hs-part" aria-labelledby="hs-sister-h">
  <div class="tu-head"><h2 id="hs-sister-h">More free Bible lessons</h2><p><a href="{$sisterHome}">Every Stone Speaks, our sister site <span aria-hidden="true">&rarr;</span></a></p></div>
  <ul class="lcs sis" style="--n:6">{$sisterCards}</ul>
</section>
<section class="wrap tools hs-part" aria-labelledby="hs-tools-h">
  <h2 id="hs-tools-h">Printables and games</h2>
  {$tools}
</section>
<section class="wrap hs-part" aria-labelledby="hs-faq-h">
  <h2 id="hs-faq-h">Questions homeschool parents ask</h2>
  <div class="hs-faq">{$faqHtml}</div>
  <p class="hs-school">Teaching in a school? <a href="/teachers/">See all {$teachCount} lessons by grade and class time</a>.</p>
</section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/'], ['Homeschool', '/teachers/homeschool/']]),
    ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Free homeschool unit studies', 'url' => url('/teachers/homeschool/'), 'inLanguage' => 'en',
      'isAccessibleForFree' => true, 'about' => 'Homeschooling', 'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => 'parent'],
      'hasPart' => ['@type' => 'ItemList', 'itemListElement' => $weekList]],
    ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $hsFaqLd]],
]);

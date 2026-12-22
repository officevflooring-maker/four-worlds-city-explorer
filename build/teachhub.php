<?php
// The Teachers page (/teachers/): one topic at a time, with everything that goes together (its tour, lessons, printables,
// games and story), then the classroom tools. And the homeschool page (/teachers/homeschool/).
// The lessons come from build/teach.php, the topics and the cards from teachpages.php. Included from build.php after the Play page and
// the printables, whose pictures and counts it uses. Browser side: public/js/teachers.js and public/css/teachers.css.

// ---------- The classroom tools, as picture tiles (also on the homeschool page) ----------
$teachCount = count($TEACH);
$tourCount = count($TOURS);
$theWorld = fn($w) => (in_array($w, ['egypt', 'roman']) ? '' : 'the ') . $WORLDS[$w]['name'];   // "the Medieval Kingdom", "Ancient Rome"
$sheetFan = '';
foreach (['modern-vocabulary', 'city-needs-poster', 'egypt-word-search'] as $s) $sheetFan .= sheet_pic($s);
$glossOf = fn($w, $slug, $word) => '<span class="pa pa-gloss" aria-hidden="true"><span class="pa-word">' . thumb_img(thumb($w, $slug)) . '<b>' . h($word) . '</b><span>' . h($WORLD_DATA[$w]['pages'][$slug]['words'][$word]) . '</span></span></span>';
$askOf = $WORLD_DATA['medieval']['pages']['royal-castle']['questions'][1];
$askArt = '<span class="pa pa-ask" aria-hidden="true"><span class="pa-bubble">' . h($askOf) . '</span>' . person_img('medieval', 'guide', '(max-width: 640px) 60px, 104px') . '</span>';
$passArt = '<span class="pa pa-book" aria-hidden="true"><span class="pa-cover"><img src="/assets/brand/atlas-emblem-200.webp" width="200" height="200" alt="" decoding="async" loading="lazy"><b>Passport</b></span>';
foreach (['egypt', 'medieval', 'future'] as $w) $passArt .= '<span class="pa-stamp world-' . $w . '">' . thumb_img(thumb($w, $WORLDS[$w]['face'] ?? 'people-1')) . '</span>';
$passArt .= '</span>';
preg_match('~<span class="pa pa-build".*?</span></span>~s', play_cards(['/play/city-builder/'], true), $buildArt);
$tools = '<ul class="play-cards tool-tiles">'
  . play_card('/teachers/worksheets/', "$sheetCount printables", '<span class="pa pa-print" aria-hidden="true">' . $sheetFan . '</span>', 'Worksheets, a poster and project cards, with answer keys.')
  . play_card('/teachers/glossary/', "$glossCount city words", $glossOf('roman', 'aqueduct', 'Arcade'), 'A glossary with a simple meaning for each.')
  . play_card('/teachers/question-bank/', "$qbCount questions", $askArt, 'For warm-ups and writing, with a question of the day.')
  . play_card('/play/', "$gameCount games", $buildArt[0], 'City builder, quizzes, map hunts and more.')
  . play_card('/play/passport/', 'City passport', $passArt, 'A stamp for every place they open. Print it and hand it in.')
  . '</ul>';

// ---------- The Teachers page ----------
$unitTabs = '';
$unitBody = '';
foreach (TEACH_UNITS as $id => [$name, $tab, $w, $pic, $slugs, $more]) {
  $cls = $w ? " world-$w" : '';
  $unitTabs .= '<li><a href="#' . $id . '" class="tt' . $cls . '"><span class="tt-pic">' . thumb_img(thumb(...explode('/', $pic)), '', '') . '</span><span>' . h($tab) . '</span></a></li>';
  $cards = unit_cards($id);
  $extra = '';
  foreach ($more as $m) {
    if ($m === 'hunt') $item = ["/worlds/$w/#hunt", 'Play', 'Map hunt in ' . $theWorld($w), '<span class="tm-pic tm-lens">' . thumb_img(thumb($w, $WORLDS[$w]['card'])) . '</span>'];
    elseif ($m === 'story') $item = ["/stories/$w/", 'Read', 'Picture-book story', '<span class="tm-pic tm-story">' . story_img($w, 1, 3, '', '(max-width: 640px) 80px, 104px') . '</span>'];
    elseif (str_starts_with($m, 'build:')) {
      [$bName, , , $bPic] = CHALLENGES[substr($m, 6)];
      $item = ['/play/city-builder/#challenge=' . substr($m, 6), 'Build', $bName, '<span class="tm-pic tm-build">' . thumb_img(thumb(...explode('/', $bPic))) . '</span>'];
    } else $item = ["/teachers/worksheets/$m/", 'Print', sheet_label($m), '<span class="tm-pic tm-sheet">' . sheet_pic($m) . '</span>'];
    $extra .= '<li><a href="' . $item[0] . '">' . $item[3] . '<span class="lc-kind">' . $item[1] . '</span><span class="tm-t">' . h($item[2]) . '</span></a></li>';
  }
  $nameH = h($name);
  $go = $w ? '<a href="/worlds/' . $w . '/">Explore ' . h($theWorld($w)) . ' <span aria-hidden="true">&rarr;</span></a>' : '<a href="/play/">See all games <span aria-hidden="true">&rarr;</span></a>';
  $unitBody .= '<section class="tu' . $cls . '" id="' . $id . '" aria-labelledby="' . $id . '-h"><div class="tu-head"><h2 id="' . $id . '-h">' . $nameH . '</h2><p>' . $go . '</p></div>'
    . '<ul class="lcs" style="--n:' . count($cards) . '">' . implode('', $cards) . '</ul>'
    . '<h3 class="tu-sub">' . (in_array('story', $more) ? 'Print, play and read' : 'Print and play') . '</h3><ul class="tu-more" style="--n:' . count($more) . '">' . $extra . '</ul></section>';
}
// Every lesson in one list, with buttons to pick a grade or a length (teachers.js).
$range = function ($g) {   // "K-8" => [0, 8]
  preg_match('/([K\d]+)-(\d+)$/', $g, $m);
  return [(int)$m[1], (int)$m[2]];
};
$long = fn($t) => preg_match('/minute/', $t) ? 'read' : (preg_match('/^(1|One)\b.*class period/', $t) ? 'class' : 'long');
$rows = '';
$hubList = [];
foreach (array_merge(...array_values(array_map(fn($u) => $u[4], TEACH_UNITS))) as $k => $s) {
  $t = $TEACH[$s];
  [$short, $kind] = LESSON_CARDS[$s];
  $rows .= '<li data-g="' . implode(' ', $range($t['grades'])) . '" data-t="' . $long($t['time']) . '"><a href="/teachers/' . $s . '/">' . card_art($kind, ...array_slice(LESSON_CARDS[$s], 2))
    . '<span class="lr-text"><span class="guide-title">' . h($short) . '</span><span class="lc-facts">' . implode('', array_map(fn($f) => '<span>' . h($f) . '</span>', lesson_facts($s))) . '</span></span></a></li>';
  $hubList[] = ['@type' => 'ListItem', 'position' => $k + 1, 'name' => $t['h1'], 'url' => url("/teachers/$s/")];
}
$chips = function ($what, $label, $list) {
  $out = '';
  foreach ($list as $v => $t) $out .= '<button type="button" class="chip" data-' . $what . '="' . $v . '" aria-pressed="' . ($v === '' ? 'true' : 'false') . '">' . h($t) . '</button>';
  return '<div class="lf" role="group" aria-label="' . $label . '">' . $out . '</div>';
};
$filters = $chips('g', 'Grade', ['' => 'Any grade', '0 2' => 'K-2', '3 5' => '3-5', '6 8' => '6-8', '9 12' => '9-12'])
  . $chips('t', 'Time', ['' => 'Any time', 'read' => '5-20 min', 'class' => 'One class', 'long' => 'Longer']);
$mini = '';
foreach (['egypt/pyramid', 'roman/amphitheater', 'medieval/royal-castle', 'future/launch-pad'] as $p) $mini .= thumb_img(thumb(...explode('/', $p)), '', '');
$unitTabs .= '<li><a href="#all" class="tt tt-all"><span class="tt-pic">' . $mini . '</span><span>All ' . $teachCount . ' lessons</span></a></li>';
$unitBody .= '<section class="tu" id="all" aria-labelledby="all-h"><div class="tu-head"><h2 id="all-h">All ' . $teachCount . ' lessons</h2><p class="lf-n" role="status"></p></div><div class="lfs" hidden>' . $filters . '</div><ul class="lrs">' . $rows . '</ul></section>';

$guides = '';
foreach ($TOURS as $t) $guides .= person_img($t['world'], $t['guide'], '96px');   // lazy, so phones, which hide them, never load them
$three = '';
foreach (['egypt', 'roman', 'future'] as $w) $three .= person_img($w, 'guide', '100px');
$also = '<ul class="also">'
  . '<li><a href="/teachers/homeschool/">' . card_art('modern', 'people-1', '*single-family-house') . '<span class="lc-text"><span class="guide-title">Homeschool</span><span>A week with one city, and lessons by subject.</span></span></a></li>'
  . '<li><a href="/tours/"><span class="la la-guides">' . $three . '</span><span class="lc-text"><span class="guide-title">' . $tourCount . ' guided tours</span><span>A walk through each world, with a question at every stop.</span></span></a></li>'
  . '<li><a href="/stories/"><span class="la la-pic">' . story_img('medieval', 1, 3, '', '200px') . '</span><span class="lc-text"><span class="guide-title">Picture-book stories</span><span>A painted story in three chapters for every world.</span></span></a></li></ul>';
$promo = shop_cards('', ['bundle', 'classroom-pack', 'wordwall', 'bingo']);
page('/teachers/', [
  'title' => 'Free Lessons for Teachers and Homeschool: Rome, Cities, Mars',
  'desc' => h("$teachCount free lessons for public school, private school and homeschool: design a city, the pyramids, Roman aqueducts, castles, the story of Jesus, Mars and more."),
  'class' => 'teachers teach-hub',
  'css' => ['teachers'],
  'js' => ['teachers'],
  'body' => <<<HTML
<section class="wrap th-head">
  <div>
    <h1>Free lessons for school and homeschool</h1>
    <p class="lead">{$teachCount} lessons, {$sheetCount} printables, {$tourCount} tours and {$gameCount} games for grades K to 12. Pick a topic, then teach from the page or print it.</p>
    <p class="th-free">Free, with no sign-up, ads or personal tracking. Every illustration is <a href="/about/#artwork">free to reuse</a>.</p>
  </div>
  <p class="th-guides" aria-hidden="true">{$guides}</p>
</section>
<div class="wrap units">
  <nav aria-label="Topics"><ul class="tts">{$unitTabs}</ul></nav>
  {$unitBody}
</div>
<section class="wrap section tools" aria-labelledby="tools-h">
  <h2 id="tools-h">For any lesson</h2>
  {$tools}
  {$also}
</section>
<section class="band shop-promo" aria-labelledby="promo-h"><div class="wrap"><div class="sec-head"><p class="tag">From the shop</p><h2 id="promo-h">Ready to print for your class</h2><p>Everything on this site stays free. For a whole unit in one file, or a game for Friday afternoon:</p></div>{$promo}<p class="shop-home-more"><a class="btn btn-quiet" href="/shop/">See everything in the shop</a></p></div></section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/']]),
    ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Teachers & Homeschool', 'url' => url('/teachers/'), 'inLanguage' => 'en', 'isAccessibleForFree' => true,
      'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => ['teacher', 'parent']], 'hasPart' => ['@type' => 'ItemList', 'itemListElement' => $hubList]]],
]);

// ---------- Homeschool ----------
// Free homeschool resources (/teachers/homeschool/): a week with one city, the guides by subject, printables and
// games, and the questions homeschool parents ask.
const HOMESCHOOL_SUBJECTS = [
  ['History', ['how-were-the-pyramids-built', 'daily-life-in-ancient-egypt', 'daily-life-in-ancient-rome', 'how-did-roman-aqueducts-work', 'how-did-castles-work', 'daily-life-in-a-medieval-town']],
  ['Bible', ['story-of-jesus-bible-lesson']],
  ['Writing and art', ['fantasy-city-worldbuilding', 'free-images-for-classroom']],
  ['Science and engineering', ['build-a-roman-aqueduct', 'how-do-cities-get-clean-water', 'how-could-humans-live-on-mars', 'biomimicry-examples-for-students']],
  ['Civics and community', ['what-does-a-city-need', 'how-local-government-works', 'explore-your-town-scavenger-hunt', 'design-a-city-project', 'city-builder-challenges']],
];
$cityLinks = implode(', ', array_map(fn($w) => '<a href="/worlds/' . $w . '/">' . h($WORLDS[$w]['name']) . '</a>', WORLD_ORDER));
$weekItems = '';
foreach ([
  ['Monday: explore', "Open one city and read three places your child picks: {$cityLinks}."],
  ['Tuesday: take the tour', 'One of the city\'s people walks you through it, with a question at every stop, and Listen reads it aloud. <a href="/tours/">Guided tours</a>'],
  ['Wednesday: a lesson', 'Pick a guide below for the city\'s big idea, like how the pyramids were built or how a town gets clean water.'],
  ['Thursday: print', 'The city\'s vocabulary sheet and word search, with answer keys. <a href="/teachers/worksheets/">Worksheets</a>'],
  ['Friday: play', 'A quiz, a map hunt or the city builder, then count the week\'s stamps in the <a href="/play/passport/">passport</a>, or print it. <a href="/play/">Games</a>'],
] as [$day, $what]) $weekItems .= '<li><b>' . h($day) . '</b>' . $what . '</li>';
$subjectBlocks = '';
$hsList = [];
foreach (HOMESCHOOL_SUBJECTS as [$label, $slugs]) {
  $cards = [];
  foreach ($slugs as $s) {
    if (!isset($TEACH[$s])) { fwrite(STDERR, "homeschool page: unknown guide $s\n"); continue; }
    $cards[] = lesson_card($s);
    $hsList[] = ['@type' => 'ListItem', 'position' => count($hsList) + 1, 'name' => $TEACH[$s]['h1'], 'url' => url("/teachers/$s/")];
  }
  // the Heavenly City's story page goes with the Bible lesson
  if ($label === 'Bible') $cards[] = story_card();
  $subjectBlocks .= '<section class="cat' . (count($cards) < 3 ? ' half' : '') . '" aria-label="' . h($label) . '"><h3>' . h($label) . '</h3><ul class="lcs" style="--n:' . count($cards) . '">' . implode('', $cards) . '</ul></section>';
}
// More Bible lessons on our sister site, Every Stone Speaks (only pages that are live there).
$sisterCards = '';
foreach ([
  ['lessons/', 'All lessons · Ages 5 to 12', 'Bible lessons in order', 'From creation to the new city: the walk in seven chapters, then where God lives, the "I am" sayings and Advent.'],
  ['leaders/','Lesson plans · Ages 5 to 12', 'Seven Sunday school lessons', '40-minute lesson plans, each with a memory verse, a picture walk, an activity and a prayer. They work at the kitchen table too.'],
  ['jesus/', 'Bible story · All ages', 'The life of Jesus', 'From the manger to the empty tomb, told with pictures of Roman buildings like the ones of His time.'],
  ['i-am/', 'Bible lesson · Ages 5 to 12', 'The seven "I am" sayings of Jesus', 'The bread of life, the light of the world, the good shepherd and more, each with a picture, a verse and a question.'],
  ['stories/', 'Picture stories · All ages', 'Where is Jesus in this story?', 'Seven stories told in three paintings each, with a Bible verse, a question and a prayer.'],
  ['god-with-us/', 'Bible lesson · Ages 5 to 12', 'Where God lives with His people', 'The garden, the tent, the temple, Jesus, the church and the new city, with a guide for the parent or leader.'],
  ['memory-verses/', 'Printable · Free', 'Bible memory verse cards', '12 verses from the Berean Standard Bible, each with a picture. Print, cut apart and learn one a week.'],
  ['advent/', 'Advent · Families', 'Advent calendar for kids', '25 days of God\'s promises, from the first garden to the manger, each with a reading, a question and a prayer.'],
  ['printables/', 'Printables', 'Printable Bible activities', 'Free memory verse cards, plus printable packs with lessons, games, puzzles and stories for home, co-op or Sunday school.'],
] as [$path, $tag, $title, $text]) $sisterCards .= '<li class="guide-card"><a href="' . SISTER_URL . $path . '"><span class="tag">' . h($tag) . '</span><span class="guide-title">' . h($title) . '</span><span class="what">' . h($text) . '</span></a></li>';
$sisterHome = SISTER_URL;
$hsFaq = [
  ['Is it free for homeschool families?', 'Yes. Every page, lesson guide, worksheet, tour and game is free, with no account. The shop sells optional printable games and packs, and everything else stays free.'],
  ['What ages is it for?', 'Most of it suits ages 8 to 14 (grades 3 to 8). Each lesson guide lists its grades: the Bible lesson starts at kindergarten, and a few guides go up to grade 12.'],
  ['Does my child need an account or an email?', 'No. Nothing asks for a name or an email. Passport stamps, game scores and the city your child builds stay in your own browser.'],
  ['Can we use it in a co-op?', 'Yes. The lesson guides and worksheets are free to print and share for teaching, for one family or a whole group. Please credit The Atlas of Cities.'],
  ['Is there Bible teaching?', 'Yes. The Heavenly City tells the story of Jesus as the Bible tells it, in 35 parts from place to place, with verses from the Berean Standard Bible. The Bible lesson guide turns it into a six-week plan. Our sister site, Every Stone Speaks, has more free Bible lessons for kids 5 to 12, built from the same pictures.'],
  ['Does it work on a tablet or a Chromebook?', 'Yes. It runs in any web browser, on phones, tablets, Chromebooks and computers, with nothing to install.'],
];
$faqHtml = implode('', array_map(fn($f) => '<div class="faq-item"><h3>' . h($f[0]) . '</h3><p>' . h($f[1]) . '</p></div>', $hsFaq));
$hsFaqLd = array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $hsFaq);
page('/teachers/homeschool/', [
  'title' => 'Free Homeschool Resources: History, Science and the Bible',
  'desc' => h('Free homeschool resources with no sign-up: seven illustrated cities, lesson guides, printable worksheets, games and the story of Jesus, for ages 5 to 14.'),
  'class' => 'teachers',
  'css' => ['teachers'],
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/teachers/">Teachers &amp; Homeschool</a></li><li aria-current="page">Homeschool</li></ol></nav>
</div>
<section class="wrap section page-head">
  <p class="tag">Homeschool</p>
  <h1>Free homeschool resources</h1>
  <p class="lead">Seven illustrated cities to explore, from ancient Egypt, Rome and a medieval castle town to a modern town and a settlement on Mars, with lesson guides, printables and games. All free for homeschool families and co-ops, with no sign-up, ads or personal tracking.</p>
  <ul class="plain-points">
    <li>Most of it suits ages 8 to 14, and the Bible lesson starts at kindergarten.</li>
    <li>Free to print and share, for one family or a whole co-op.</li>
    <li>The Heavenly City tells the story of Jesus, as the Bible tells it.</li>
  </ul>
</section>
<section class="wrap section" aria-labelledby="week-h">
  <h2 id="week-h">A week with one city</h2>
  <p>Spend a week in one city, about 30 to 45 minutes a day.</p>
  <ol class="week-plan">{$weekItems}</ol>
</section>
<section class="wrap section" aria-labelledby="subj-h">
  <h2 id="subj-h">Lessons by subject</h2>
  <div class="subjects">{$subjectBlocks}</div>
</section>
<section class="wrap section" aria-labelledby="hs-sister-h">
  <h2 id="hs-sister-h">More Bible lessons</h2>
  <p>Our sister site, <a href="{$sisterHome}">Every Stone Speaks</a>, uses pictures from all seven worlds for free Bible lessons for kids 5 to 12, where every building points to Jesus. No sign-up there either.</p>
  <ul class="guide-grid">{$sisterCards}</ul>
</section>
<section class="wrap tools" aria-labelledby="hs-tools-h">
  <h2 id="hs-tools-h">Printables and games</h2>
  {$tools}
</section>
<section class="wrap section" aria-labelledby="hs-faq-h">
  <h2 id="hs-faq-h">Questions homeschool parents ask</h2>
  {$faqHtml}
  <p class="try-it"><span class="badge badge-art">Teachers</span> Teaching in a public or private school? The same guides list grade ranges and class periods: <a href="/teachers/">all teacher guides</a>.</p>
</section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/'], ['Homeschool', '/teachers/homeschool/']]),
    ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Free homeschool resources', 'url' => url('/teachers/homeschool/'), 'inLanguage' => 'en',
      'isAccessibleForFree' => true, 'about' => 'Homeschooling', 'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => 'parent'],
      'hasPart' => ['@type' => 'ItemList', 'itemListElement' => $hsList]],
    ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $hsFaqLd]],
]);

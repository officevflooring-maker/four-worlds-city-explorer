<?php
// The Teachers page (/teachers/): one topic at a time, with everything that goes together (its tour, lessons, printables,
// games and story), then the classroom tools.
// The lessons come from build/teach.php, the topics and the cards from teachpages.php. Included from build.php after the Play page and
// the printables, whose pictures and counts it uses, and before homeschool.php, which uses $tools and $theWorld.
// Browser side: public/js/teachers.js and public/css/teachers.css.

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
    elseif ($m === 'names') $item = ['/play/hieroglyphs/', 'Play', 'Names in hieroglyphs', '<span class="tm-pic tm-names">' . hg_svg(['s', 'a', 'm']) . '</span>'];
    elseif ($m === 'race') $item = ['/play/chariot-race/', 'Play', 'Chariot race', '<span class="tm-pic tm-race">' . race_strip_img() . '</span>'];
    elseif ($m === 'arms') $item = ['/play/coat-of-arms/', 'Play', 'Coat of arms maker', '<span class="tm-pic tm-arms">' . arms_img('maker') . '</span>'];
    elseif ($m === 'mosaic') $item = ['/play/mosaic/', 'Play', 'Roman mosaic maker', '<span class="tm-pic tm-mosaic">' . mosaic_img('star') . '</span>'];
    elseif ($m === 'aqueduct') $item = ['/play/aqueduct/', 'Play', 'Build an aqueduct', '<span class="tm-pic tm-race">' . aqueduct_img('card', '', '(max-width: 640px) 80px, 104px') . '</span>'];
    elseif ($m === 'water') $item = ['/play/clean-water/', 'Play', 'Clean the water', '<span class="tm-pic tm-race">' . water_img('card', '', '(max-width: 640px) 80px, 104px') . '</span>'];
    elseif ($m === 'crane') $item = ['/worlds/medieval/crane/#lift', 'Play', 'Work a treadwheel crane', '<span class="tm-pic tm-build">' . thumb_img(thumb('medieval', 'crane')) . '</span>'];
    elseif ($m === 'wagon') $item = ['/worlds/medieval/covered-wagon/#parts', 'Quiz', 'Parts of a covered wagon', '<span class="tm-pic tm-build">' . thumb_img(thumb('medieval', 'covered-wagon')) . '</span>'];
    elseif ($m === 'story') $item = ["/stories/$w/", 'Read', 'Picture-book story', '<span class="tm-pic tm-story">' . story_img($w, 1, 3, '', '(max-width: 640px) 80px, 104px') . '</span>'];
    elseif (str_starts_with($m, 'build:')) {
      $item = ['/play/city-builder/#challenge=' . substr($m, 6), 'Build', CHALLENGES[substr($m, 6)][0], '<span class="tm-pic tm-town">' . challenge_img(substr($m, 6)) . '</span>'];
    } else $item = ["/teachers/worksheets/$m/", 'Print', sheet_label($m), '<span class="tm-pic tm-sheet">' . sheet_pic($m) . '</span>'];
    $extra .= '<li><a href="' . $item[0] . '">' . $item[3] . '<span class="lc-kind">' . $item[1] . '</span><span class="tm-t">' . h($item[2]) . '</span></a></li>';
  }
  $nameH = h($name);
  $go = $w ? '<a href="/worlds/' . $w . '/">Explore ' . h($theWorld($w)) . ' <span aria-hidden="true">&rarr;</span></a>' : '<a href="/play/">See all games <span aria-hidden="true">&rarr;</span></a>';
  $unitBody .= '<section class="tu' . $cls . '" id="' . $id . '" aria-labelledby="' . $id . '-h"><div class="tu-head"><h2 id="' . $id . '-h">' . $nameH . '</h2><p>' . $go . '</p></div>'
    . '<ul class="lcs" style="--n:' . count($cards) . '">' . implode('', $cards) . '</ul>'
    . '<h3 class="tu-sub">' . (in_array('story', $more) ? 'Print, play and read' : 'Print and play') . '</h3><ul class="tu-more" style="--n:' . count($more) . '">' . $extra . '</ul>' . (isset(UNIT_STUDIES[$id]) ? unit_band($id) : '') . '</section>';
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
  . '<li><a href="/teachers/homeschool/">' . card_art('modern', 'people-1', '*single-family-house') . '<span class="lc-text"><span class="guide-title">Homeschool unit studies</span><span>Seven cities in seven weeks, day by day.</span></span></a></li>'
  . '<li><a href="/tours/"><span class="la la-guides">' . $three . '</span><span class="lc-text"><span class="guide-title">' . $tourCount . ' guided tours</span><span>A walk through each world, with a question at every stop.</span></span></a></li>'
  . '<li><a href="/stories/"><span class="la la-pic">' . story_img('medieval', 1, 3, '', '200px') . '</span><span class="lc-text"><span class="guide-title">Picture-book stories</span><span>A painted story in three chapters for every world.</span></span></a></li></ul>';
$promo = shop_cards('', array_values(array_filter(['class-atlas', 'classroom-set', 'classroom-pack', 'wordwall'], 'shop_open')));
$classBand = class_band();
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
    <p class="th-free">Free, with no sign-up, ads or personal tracking. Every illustration is <a href="/about/#artwork">free to reuse</a>, and every lesson, game and printable has a button that shares it to Google Classroom.</p>
  </div>
  <p class="th-guides" aria-hidden="true">{$guides}</p>
</section>
<div class="wrap units">
  <nav aria-label="Topics"><ul class="tts">{$unitTabs}</ul></nav>
  {$unitBody}
</div>
<section class="wrap section tools" aria-labelledby="tools-h">
  <h2 id="tools-h">For any lesson</h2>
  {$classBand}
  {$tools}
  {$also}
</section>
<section class="band shop-promo" aria-labelledby="promo-h"><div class="wrap"><div class="sec-head"><p class="tag">From the shop</p><h2 id="promo-h">Ready to print for your class</h2><p>Everything on this site stays free. The cities your students built, as a book. Or a whole unit on cities in one file:</p></div>{$promo}<p class="shop-home-more"><a class="btn btn-quiet" href="/shop/">See everything in the shop</a></p></div></section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/']]),
    ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Teachers & Homeschool', 'url' => url('/teachers/'), 'inLanguage' => 'en', 'isAccessibleForFree' => true,
      'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => ['teacher', 'parent']], 'hasPart' => ['@type' => 'ItemList', 'itemListElement' => $hubList]]],
]);

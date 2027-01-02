<?php
// ---------- The City Unit (/city-unit/): ten lessons, the Classroom Set's five packs and the Class Atlas Kit in one purchase ----------
// For a teacher with a class. The plan (20 pages) is private: atlas-products city-unit/. Its site.sh makes this page's pictures, the free page of
// surprise cards (public/assets/free/city-surprise-cards-*.pdf) and cityunit.json (the lessons' names and lines, and which files each one uses).
// The buyer's page is a normal download page with one more line: the kit, which opens at /dl/TOKEN/class-atlas/ (src/worker.js).

$unit = json_decode(file_get_contents(__DIR__ . '/cityunit.json'), true);
if (count($unit['lessons'] ?? []) !== 10) { fwrite(STDERR, "cityunit.php: build/cityunit.json does not have ten lessons (atlas-products: bash city-unit/site.sh)\n"); exit(1); }
$cuSet = SHOP_PACKS['classroom-set'];
$cuAlone = shop_total(['classroom-set', 'class-atlas']);
if ((float) ltrim(SHOP['city-unit']['price'], '$') >= $cuAlone) { fwrite(STDERR, "config.php: the City Unit costs as much as its two parts\n"); exit(1); }

$cuList = function ($from, $to) use ($unit) {
  $out = '';
  for ($n = $from; $n <= $to; $n++) {
    [$title, $line, $uses] = $unit['lessons'][$n - 1];
    // the plan's own sheets that make the lesson, and the lessons on the screen
    $uses = array_merge([5 => ['Planning sheet'], 6 => ['City Builder, on the screen'], 7 => ['City Builder, on the screen', 'Surprise cards']][$n] ?? [], $uses, [10 => ['Badges and questions']][$n] ?? []);
    $out .= "<li><span class=\"cu-n\">$n</span><div><h4>" . h($title) . '</h4><p>' . h($line) . '</p><p class="cu-uses">' . implode('', array_map(fn($u) => '<span>' . h($u) . '</span>', $uses)) . '</p></div></li>';
  }
  return "<ol class=\"cu-list\" start=\"$from\">$out</ol>";
};
$cuPic = function ($file, $alt, $class = '') {
  $f = "/assets/shop/$file.webp";
  if (!is_file(PUB . $f)) { fwrite(STDERR, "cityunit.php: public$f is missing (atlas-products: bash city-unit/site.sh)\n"); exit(1); }
  [$w, $hh] = getimagesize(PUB . $f);
  return '<img' . ($class ? " class=\"$class\"" : '') . " src=\"$f\" width=\"$w\" height=\"$hh\" alt=\"" . h($alt) . '" loading="lazy" decoding="async">';
};
$cuGet = [
  ['city-unit-lessons', 'A page of the plan with two lessons. Each has its steps with their minutes, and what to print.', 'The plan', '20 pages, only in this unit',
    'Two lessons on a page: the steps with their minutes, what to listen for and what to print. With it come a log and a planning sheet for every student, badges, invitations, question cards and a rubric.', ''],
  ['class-atlas-fan', 'A wall map with the cities of a class. In front of it, the class atlas, a page, two cards and an award.', 'Class Atlas Kit', shop_price('class-atlas') . ' on its own',
    'It prints what your students built: an atlas with a page for each of them, a map for the wall, an award for everyone, city cards and worksheets in numbers.', '/class-atlas/'],
  ['classroom-set-fan', 'Pages from the five classroom packs, spread out like a fan.', 'Classroom Set', shop_price('classroom-set') . ' on its own',
    'Five packs, ' . array_sum(array_map(fn($s) => SHOP_PAGES[$s], $cuSet)) . ' pages: the Classroom Pack, the Atlas Word Wall, City Bingo, the Activity Book and the Poster Set.', '/classroom-set/'],
];
$cuGetH = '';
foreach ($cuGet as [$pic, $alt, $name, $meta, $text, $url]) $cuGetH .= '<li><span class="cu-pic">' . $cuPic($pic, $alt) . '</span><div><h3>' . ($url ? "<a href=\"$url\">" . h($name) . '</a>' : h($name)) . '</h3><p class="cu-meta">' . $meta . '</p><p>' . h($text) . '</p></div></li>';
$cuGallery = shop_gallery(array_map(function ($p) { [$w, $hh] = getimagesize(PUB . "/assets/shop/$p[0].webp"); return ["/assets/shop/$p[0].webp", $w, $hh, $p[1], $p[2]]; }, [
  ['city-unit-lessons', 'Lessons 1 and 2 on one page, with minutes in front of every step and a box that lists the pages to print.', 'Two lessons on a page'],
  ['city-unit-paper', 'My city on paper: a map with six by six squares, a line for each of the ten needs, and room for what a partner found hard to reach.', 'The city on paper first'],
  ['city-unit-log', 'My city log: five boxes with a question and lines to write on, and one with room for a drawing.', 'A log for every student'],
  ['city-unit-surprise', 'Twelve surprise cards: the river rises, the bridge is closed, a singer is coming and nine more.', 'Twelve surprises'],
  ['city-unit-invite', 'Two invitations to City Night, with lines for the name of the city, the day and the place.', 'Invitations to City Night'],
  ['city-unit-ask', 'Twelve cards with a question for the mayor, such as: I am hungry. Where do I go?', 'Questions for the visitors'],
]));

shop_page('city-unit', [
  'title' => 'The City Unit: ten lessons on how cities work',
  'desc' => 'A unit for grades 3 to 8: ten lessons, five classroom packs and a kit that prints an atlas of the cities your own students built. Ends with a City Night.',
  'tag' => 'For teachers · Ten lessons, ready to teach',
  'lead' => 'Your class learns what every city needs. Then each student builds one, and you print an atlas with all of them in it. On the last day the families come and question the mayors.',
  'facts' => ['10 lessons of 45 minutes', 'Grades 3 to 8', 'Two weeks, or one'],
  'perfect' => ['a unit on communities', 'open house', 'the last weeks of school'],
  'css' => ['kit', 'cityunit'],
  'pic' => str_replace(' loading="lazy" decoding="async"', ' fetchpriority="high"', $cuPic('city-unit-fan', 'The cover of The City Unit in front of a class atlas, a student’s page, two lessons, fact cards, word cards and a poster.')),
  'again' => shop_open('city-unit') ? 'Start with lesson 1' : 'The City Unit is coming soon',
  'body' => '<section class="wrap section" aria-labelledby="ten-h"><div class="sec-head"><h2 id="ten-h">The ten lessons</h2><p>First the class sees how seven other cities work. Then everyone plans, builds and shows one of their own.</p></div>'
    . '<div class="cu-weeks"><section><h3>Week 1: learn and plan</h3>' . $cuList(1, 5) . '</section><section><h3>Week 2: build and show</h3>' . $cuList(6, 10) . '</section></div>'
    . '<p class="cu-short"><b>Only one week?</b> Lessons 1, 5, 6, 7 and 10 work on their own.</p></section>'
    . '<section class="band" aria-labelledby="night-h"><div class="wrap cu-night"><div>' . $cuPic('city-unit-night', 'An invitation to City Night with two mayor’s badges and two question cards: I am hungry. Where do I go? And: Who might have a hard time in your city, and what would help?') . '</div>'
    . '<div><h2 id="night-h">It ends with City Night</h2><p>Half of the class stands by their cities, each with a mayor\'s badge. The visitors take a question card and walk from city to city. Then the halves change places.</p>'
    . '<p>Every mayor gets an award with a reason that is true of that city, because the kit looks at what the student built.</p><p>No families in the daytime? Invite the class next door.</p></div></div></section>'
    . '<section class="wrap section" aria-labelledby="get-h"><div class="sec-head"><h2 id="get-h">What you get</h2></div><ul class="cu-get">' . $cuGetH . '</ul>'
    . '<div class="kit-buy"><p class="cu-sum">On their own, the set and the kit cost ' . pack_money($cuAlone) . '. The unit has both, and the plan.</p>' . shop_buy('city-unit') . '</div></section>'
    . '<section class="band" aria-labelledby="in-h"><div class="wrap"><div class="sec-head"><h2 id="in-h">Look inside the plan</h2></div>' . $cuGallery
    . '<div class="cu-free"><div><h3>The surprise cards are free</h3><p>Try them with cities your class has already built: everyone draws a card, and changes their city until it can handle the surprise.</p></div>'
    . '<p>' . surprise_buttons() . '</p></div></div></section>'
    . '<section class="wrap section" aria-labelledby="fit-h"><div class="sec-head"><h2 id="fit-h">Is it for you?</h2></div><div class="kit-fit">'
    . '<div><h3>Yes, if</h3><ul><li>you teach grades 3 to 8, and have a week or two for cities</li><li>your students can use a computer or tablet for two of the lessons</li><li>you want something to show the families at the end</li></ul></div>'
    . '<div class="kit-no"><h3>Something else fits better, if</h3><ul><li>your class has no computers. The <a href="/classroom-set/">Classroom Set</a> is all on paper.</li><li>you have your own lessons, and only want to print what your class built. That is the <a href="/class-atlas/">Class Atlas Kit</a>.</li>'
    . '<li>you teach at home. The <a href="/teachers/homeschool/">day-by-day weeks</a> are free, and the <a href="/founders-kit/">City Founder\'s Kit</a> prints one child\'s city.</li></ul></div></div></section>'
    . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['What do I have to prepare?', 'You print the pages and cut the cards. For a class of 24 that is about 260 sheets, and about 130 more with the pages your kit makes. The plan lists each page, how many copies you need, what to cut before which lesson, and three ways to use less paper. After lessons 6 and 7 you paste your students\' links into the kit, and it makes the PDFs.'],
      ['What do students need?', 'A computer or tablet for lessons 6 and 7, one for each student or pair. <a href="/play/city-builder/">City Builder</a> is free and needs no accounts. Everything else is on paper.'],
      ['Is there something free to start with?', 'Yes. City Builder and the <a href="/teachers/class-map/">class map</a> are free, and so are the surprise cards on this page. In the free <a href="/teachers/design-a-city-project/">design a city project</a>, teams plan one city together.'],
      ['I already have some of the packs.', 'Then buy only what is missing. The Class Atlas Kit has a short plan of its own: five lessons on one page.'],
      ['Do we have to do all seven worlds?', 'No. The plan lists the pages of each world, so you choose the worlds you want to teach. Three teams can take three of them.'],
      ['What is the Heavenly City?', 'The city from the last pages of the Bible, Revelation 21 and 22. Its cards quote the Bible and tell about Jesus.'],
      ['What standards does it support?', 'Civics, economics and geography in the C3 Framework, and engineering design in the Next Generation Science Standards (3-5-ETS1 and MS-ETS1). Students say what a city has to do for its people, design one, test it with a surprise and make it better.'],
      ['Can I use it again next year?', 'Yes. You pay once and teach it to every class you have, as often as you like. A colleague buys their own.'],
      ['What can we do when the cities are done?', '<a href="/ten-years-later/">Ten Years Later</a> plays ten years in them on the big screen, in four more lessons. <a href="/city-course/">The City Course</a> has the unit and that game for ' . shop_price('city-course') . '.'],
      ['Is it part of the Everything Bundle or the membership?', 'No. Those are finished PDFs, and the kit in this unit makes new pages for every class. Members already have the five classroom packs. For them the <a href="/class-atlas/">Class Atlas Kit</a> may be enough: it has a plan of its own, five lessons on one page.'],
    ]) . '</section>',
]);

<?php
// ---------- The City Course (/city-course/): The City Unit and Ten Years Later in one payment ----------
// Two things on one download page (atlas-products packs/make.php): everything of the unit, and the game's own page at
// /dl/TOKEN/ten-years/ (src/worker.js). Pictures: python ten-years/pictures.py there.
$ccAlone = shop_total(SHOP_PACKS['city-course']); $ccPrice = (float) ltrim(SHOP['city-course']['price'], '$');
if ($ccPrice >= $ccAlone || $ccPrice <= shop_total(['city-unit'])) { fwrite(STDERR, "config.php: the City Course has to cost more than the unit and less than the unit and the game\n"); exit(1); }
$ccItem = function ($slug, $text, $link) use ($SHOP_INFO) {
  [$name, $url, , , $pic, $w, $hh] = $SHOP_INFO[$slug];
  return '<li><img src="' . $pic . '" width="' . $w . '" height="' . $hh . '" alt="' . h($name . ': ' . lcfirst($SHOP_INFO[$slug][2])) . '" loading="lazy" decoding="async"><div><h3>' . h($name) . '</h3><p>' . $text . '</p><p class="pack-meta">' . shop_price($slug) . ' on its own</p><p><a class="btn btn-quiet" href="' . $url . '">' . $link . ' <span aria-hidden="true">&rarr;</span></a></p></div></li>';
};
[$ccW, $ccH] = getimagesize(PUB . '/assets/shop/city-course-fan.webp');
shop_page('city-course', [
  'title' => 'The City Course: 14 lessons on how cities work',
  'desc' => 'The City Unit and Ten Years Later in one payment: ten lessons with everything to print, an atlas of your students’ cities, and a game that plays ten years in them.',
  'tag' => 'For teachers · Fourteen lessons',
  'lead' => 'Your class learns what a city needs, and every student builds one. Then ten years go by. They see what they planned well, and they repair the rest.',
  'facts' => ['14 lessons of about 45 minutes', 'Grades 3 to 8', 'About three weeks'],
  'perfect' => ['a unit on communities', 'a project month', 'open house'],
  'css' => ['kit', 'detective'],
  'pic' => '<img class="dt-fan" src="/assets/shop/city-course-fan.webp" width="' . $ccW . '" height="' . $ccH . '" alt="The pages of The City Unit, and in front of them a big screen with the cities of a class after the river has risen." fetchpriority="high">',
  'again' => 'From the first lesson to year ten',
  'body' => '<section class="wrap section" aria-labelledby="in-h"><div class="sec-head"><h2 id="in-h">What’s inside</h2><p>One by one they cost ' . pack_money($ccAlone) . '. Together: ' . shop_price('city-course') . '.</p></div><ul class="dt-two">'
    . $ccItem('city-unit', 'Ten lessons with everything to print: the plan, five classroom packs, and the kit that makes an atlas of your students’ cities.', 'See the ten lessons')
    . $ccItem('ten-years', 'Four more lessons on the big screen: ten years in the same cities, halftime repairs, and a newspaper about how it went.', 'Play the free year') . '</ul></section>'
    . '<section class="band" aria-labelledby="how-h"><div class="wrap"><div class="sec-head"><h2 id="how-h">How they fit together</h2></div>'
    . shop_steps([
      ['Lessons 1 to 7: learn, plan, build.', 'The class sees how seven other cities work. Then everyone builds one of their own, and you paste their links once.'],
      ['Four lessons: ten years later.', 'The game finds the same class in your browser. At halftime everyone may change three squares.'],
      ['Lessons 8 to 10: print and show.', 'The atlas now has the repaired cities in it. Put each city’s ten years next to its map on City Night.'],
    ]) . '</div></section>'
    . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['We only want one of them. Which one?', 'If you have no lessons on cities yet, take <a href="/city-unit/">The City Unit</a>. If your class has already built its cities, take <a href="/ten-years-later/">Ten Years Later</a>.'],
      ['I already have The City Unit.', 'Then buy only <a href="/ten-years-later/">Ten Years Later</a>. It finds the class you pasted before, in the same browser.'],
      ['What do students need?', 'A computer or tablet for two lessons of the unit, and a few shared ones at halftime of the game. <a href="/play/city-builder/">City Builder</a> is free and needs no accounts.'],
      ['Can I use it again next year?', 'Yes. You pay once and teach it to every class you have. A colleague buys their own.'],
      ['Is it part of the Everything Bundle or the membership?', 'No. Both parts make new pages from your own class, so they are sold on their own or together here.'],
    ]) . '</section>',
]);

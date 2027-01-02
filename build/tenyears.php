<?php
// ---------- Ten Years Later: a class game with the cities students built ----------
// Sold at /ten-years-later/ to teachers. The class pastes its City Builder links (the same class as on the free class map), and ten
// years go by on the big screen: in each one something happens, and the program checks it on every student's own map. One
// year, "The river rises", is free on the product page. public/js/tenyears.js has the painter and that year; the other nine years,
// halftime and the pages to print are only for buyers (atlas-products ten-years/, FILES store, opened by src/worker.js).
// The pictures: python ten-years/pictures.py there.

$tyYears = ['A dry summer', 'The river rises', 'A fire at night', 'A bad harvest', 'The traders come', 'New families', 'The hottest summer', 'Everyone goes to school', 'A fever goes around', 'The ten-year fair'];
// id in pages.js => [name, line for the product page, how to print it, what its picture shows]
const YEARS_PARTS = [
  'log' => ['My city log', 'A sheet before halftime and one after it, with the student’s own map. They guess what every year will do to their city, and write down why.', 'One sheet for everyone. Print years 6 to 10 after halftime: that sheet has the new maps on it.', 'A sheet with a city on top and five rows below. In each row there is room for what happens, a guess of good, so-so or hard, a reason, and what the map showed.'],
  'slips' => ['Halftime slips', 'Half a page for every city: its first five years, and what could help in the hardest ones.', 'Two on a page. Cut along the dashes.', 'A slip for one city: five years with a check or a cross, the marked maps of the hard ones, and an idea for each.'],
  'city' => ['Ten years of my city', 'A page for every student: how their city grew, what each year did to it, and lines to write on.', 'One for everyone. Good for a folder or the wall.', 'A page for one city: a picture, a line that shows how many people live there, and ten years with a sentence for each.'],
  'news' => ['The newspaper', 'A front page about your own class: the best year, the hardest one, and the repairs that worked.', 'One page. Copy it for everyone to take home.', 'A newspaper front page with a big headline about the people of all the cities, a picture, numbers and three stories.'],
  'poster' => ['The poster', 'Ten things a good city plans for. Hang it up when the ten years are over.', 'One page for the wall.', 'A poster with ten short rules, such as: Put water where people can walk to it.'],
  'guide' => ['The teacher’s guide', 'The lessons step by step, how every year is checked, and a question to write about for each one.', 'Three pages, for you.', 'A page of the guide with the lessons step by step.'],
];
function years_picture($id) {
  $f = "/assets/ten-years/$id.webp";
  if (!is_file(PUB . $f)) { fwrite(STDERR, "tenyears.php: public$f is missing (atlas-products: python ten-years/pictures.py)\n"); return ''; }
  [$w, $h] = getimagesize(PUB . $f);
  return "src=\"$f?v=" . substr(md5_file(PUB . $f), 0, 8) . "\" width=\"$w\" height=\"$h\"";
}
$tyParts = $tyMake = '';
foreach (YEARS_PARTS as $id => [$name, $line, $tip, $alt]) {
  $tyParts .= '<li><img ' . years_picture($id) . ' alt="' . h($alt) . '" loading="lazy" decoding="async"><h3>' . h($name) . '</h3><p>' . h($line) . '</p></li>';
  $tyMake .= "<li data-part=\"$id\" data-name=\"" . h($name) . '"><img ' . years_picture($id) . ' alt="" loading="lazy" decoding="async"><div class="ca-do"><h3>' . h($name) . '</h3><p>' . h($tip) . '</p>'
    . ($id === 'log' ? '<label class="ca-for">Print <select class="ca-only"><option value="0">years 1 to 5</option><option value="1">years 6 to 10, after halftime</option></select></label>' : '')
    . ($id === 'city' ? '<label class="ca-for">Print <select class="ca-only"><option value="">the whole class</option></select></label>' : '')
    . '<div class="ca-go"><button type="button" class="btn ca-make" disabled>Make the PDF</button><a class="btn ca-get" hidden>Save the PDF</a><a class="btn btn-quiet ca-open" hidden target="_blank">Open to print</a></div>'
    . '<progress max="1" value="0" hidden></progress><p class="ca-state" role="status"></p><p class="ca-when"></p></div></li>';
}
$tyAttrs = 'data-src="' . $kitSrc . '" data-more="/assets/class-atlas/class.json?v=' . substr(md5($caData), 0, 8) . '"';
// The example class of the Class Atlas Kit. Three of its cities have nobody living in them, which is no fun in this game: they get a few homes here.
$tySample = $caSample;
foreach (['Maple Town' => [6 => 'mapartment-building', 12 => 'msuburban-house', 18 => 'msingle-family-house'], 'Nile View' => [6 => 'gmud-brick-house', 7 => 'gfamily-house', 11 => 'ggarden-villa'],
  'Mixville' => [0 => 'espire-house', 8 => 'enatural-cottage', 12 => 'mapartment-building']] as $tyName => $tyHomes) {
  foreach ($tySample['cities'] as &$tyCity) {
    if ($tyCity[1] !== $tyName) continue;
    [$tyHead, $tyRest] = explode(';', explode('&', $tyCity[0])[0], 2);
    $tyCity[0] = $tyHead . ';' . implode('.', array_replace(explode('.', $tyRest), $tyHomes));
    $tyName = '';
  }
  unset($tyCity);
  if ($tyName !== '') { fwrite(STDERR, "tenyears.php: no city $tyName in the example class\n"); exit(1); }
}
$tyJson = '<script type="application/json" id="ty-sample">' . json_encode($tySample, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
$tyList = '<ol class="ty-years">' . implode('', array_map(fn($y, $i) => '<li' . ($i === 1 ? ' class="is-free"' : '') . '><b>' . ($i + 1) . '</b> <span>' . h($y) . ($i === 1 ? ' <em>free below</em>' : '') . '</span></li>' . ($i === 4 ? '<li class="is-half"><span>Halftime: change three squares</span></li>' : ''), $tyYears, array_keys($tyYears))) . '</ol>';
$tyOpen = shop_open('ten-years');

shop_page('ten-years', [
  'title' => 'Ten Years Later: a class game with your students’ cities',
  'desc' => 'Your students build cities in our free City Builder. Then ten years go by on the big screen, and the class checks every map. Four lessons, one year free to try.',
  'tag' => 'For teachers · Played with your own class',
  'lead' => 'Your students build cities in our free <a href="/play/city-builder/">City Builder</a>. Then a dry summer comes, the river rises, and a fire breaks out at night. Ten years go by on the big screen, and each one is checked on every student’s own map.',
  'facts' => ['Four lessons of about 45 minutes', 'Grades 3 to 8, a class of up to 60', 'One big screen; computers only to build and at halftime'],
  'perfect' => ['a unit on cities', 'the week after City Builder', 'practicing with maps'],
  'css' => ['kit', 'classatlas', 'tenyears'], 'js' => ['citypaint', 'founderskit', 'classbook', 'tenyears', 'tenyearspage'],
  'pic' => '<img class="ty-hero" src="' . $SHOP_INFO['ten-years'][4] . '" width="' . $SHOP_INFO['ten-years'][5] . '" height="' . $SHOP_INFO['ten-years'][6] . '" alt="A big screen says: Year 2 of 10, the river rises. In front of it stands a city with eight green checks and one red drop, beside a newspaper and a page about the city." fetchpriority="high">',
  'try' => ['#try', 'Play one year now'],
  'again' => $tyOpen ? 'See what ten years do to your cities' : 'Ten Years Later is coming soon',
  'body' => '<section class="wrap section" aria-labelledby="ty-h"><div class="sec-head"><h2 id="ty-h">One lesson ends where the next one starts</h2><p>A finished city is a good moment to ask: what happens to it now? The class sees one year at a time, guesses first, and then looks at the maps.</p></div>' . $tyList . '</section>'
    . '<section class="band ty-try" id="try" data-years="try" ' . $tyAttrs . ' aria-labelledby="try-h"><div class="wrap"><div class="sec-head"><p class="tag">Free</p><h2 id="try-h">Play year 2 now</h2><p data-say aria-live="polite">This is our example class. If your class is on the free class map in this browser, you see your own cities.</p></div>'
    . '<div class="ty-frame"><div class="ty-box"><p class="ty-wait">The cities are on their way…</p></div><div class="ty-bar"><button type="button" class="btn btn-quiet ty-back" disabled><span aria-hidden="true">&larr;</span> Back</button><button type="button" class="btn ty-on" disabled>Look at the maps <span aria-hidden="true">&rarr;</span></button></div></div>'
    . '<form class="ty-own"><label for="ty-link">Try it with one city of your own</label><input id="ty-link" type="text" autocomplete="off" spellcheck="false" placeholder="Paste a link from City Builder"><button class="btn btn-quiet">Check this city</button><p role="status"></p></form>'
    . '<div class="kit-buy">' . shop_buy('ten-years') . '<p>The other nine years, halftime and everything to print come with it.</p></div></div>' . $tyJson . '</section>'
    . '<section class="wrap section" aria-labelledby="print-h"><div class="sec-head"><h2 id="print-h">And six things to print</h2><p>Four of them are about your own cities, so they are different for every class.</p></div><ul class="ty-parts">' . $tyParts . '</ul></section>'
    . '<section class="band" aria-labelledby="how-h"><div class="wrap"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps([
      ['Your students build.', 'City Builder is free and needs no accounts. Everyone presses Copy link and puts the link next to their name in one shared document. You paste the whole page once.'],
      ['Years 1 to 5, in two lessons.', 'You read the news of the year, everyone checks their own map and guesses, and the screen shows every city with the squares that count. At halftime everyone may change three squares.'],
      ['Years 6 to 10, in two more.', 'Now they plan ahead. At the end the screen shows how many people live in all your cities together. There is no winner.'],
    ]) . '</div></section>'
    . '<section class="wrap section" aria-labelledby="fit-h"><div class="sec-head"><h2 id="fit-h">Is it for you?</h2></div><div class="kit-fit">'
    . '<div><h3>Yes, if</h3><ul><li>your students have built in City Builder, or will this week</li><li>you want them to read a map, give reasons and change a plan</li><li>you have a projector or a big screen</li></ul></div>'
    . '<div class="kit-no"><h3>Something else fits better, if</h3><ul><li>you want to print what they built. The <a href="/class-atlas/">Class Atlas Kit</a> makes a book of it, with a page for everyone.</li><li>you want the lessons that come before this. <a href="/city-unit/">The City Unit</a> has ten of them.</li><li>you want all three. <a href="/city-course/">The City Course</a> has the lessons, the atlas kit and this game for ' . shop_price('city-course') . '.</li><li>your class has no computers. The <a href="/teachers/what-does-a-city-need/">free surprise cards</a> work on paper.</li></ul></div>'
    . '</div></section>'
    . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['How does the program know if a city had a good year?', 'It looks at the map. In the year of the river it finds every home beside a water square. The rule is on the screen each time, so students can check it by hand, and they will.'],
      ['Will a student feel bad when their city has a hard year?', 'Most cities have some. Nobody gets hurt in the stories, no list shows who is first or last, and the people are counted for the whole class. At halftime everyone can repair something.'],
      ['Where do my students’ names and cities go?', 'They stay in your browser. Nothing is sent to us, and students need no account.'],
      ['Do students need computers during the game?', 'Only at halftime, to change three squares. A few shared ones are enough, or they do it at home. For the rest they need their log and the big screen.'],
      ['Are the true stories really true?', 'Yes. Each year ends with something that happened in a real place, from Pompeii to Savannah. The guide says where each one comes from.'],
      ['Can I use it again next year?', 'Yes. You pay once and use it for every class you teach. A colleague buys their own.'],
      ['We don’t have four lessons.', 'Skip the log and the talking. A year then takes about five minutes, and the whole game fits into two lessons. The page remembers where you stopped.'],
      ['How much do I print?', 'About 90 sheets for a class of 24: two logs and a city page for everyone, 12 sheets of slips to cut, the newspaper, the poster and the guide. The game also works with nothing printed.'],
      ['What about a city of the Heavenly City?', 'It has no hard years, so it is not in the game. That student can build a second city or read the news aloud.'],
      ['Is it part of the Everything Bundle or the membership?', 'No. Those are finished PDFs. This works with the cities of your own class, so it is sold on its own and in The City Course.'],
    ]) . '</section>',
]);

page('/ten-years-later/maker/', [
  'title' => 'Ten Years Later: your game',
  'desc' => 'The page where buyers of Ten Years Later play the game and make their PDFs.',
  'class' => 'shop shop-ten-years', 'noindex' => true, 'og' => 'ten-years',
  'css' => ['kit', 'classatlas', 'tenyears'], 'js' => ['citypaint', 'citypack', 'founderskit', 'classbook', 'tenyears'],
  'body' => '<div class="kit-maker" data-years="make" ' . $tyAttrs . '><section class="wrap section"><!--kit-note-->'
    . '<h1>Ten Years Later</h1>'
    . '<div class="kit-closed"><p>This page works from your own link: the one that opened after you paid. If you lost it, write to the support address on your payment receipt and we will send it again.</p><p><a class="btn" href="/ten-years-later/">See Ten Years Later</a></p></div>'
    . '<div class="kit-open"><p class="lead">Paste the links of your class, check the names, and start year 1 on the big screen.</p>'
    . '<div class="ca-set"><form class="ca-paste"><h2><label for="ty-links">1. Paste the city links</label></h2><textarea id="ty-links" rows="4" placeholder="Copy the whole page or chat with the links, and paste it here. Names are found, too." autocomplete="off" spellcheck="false"></textarea>'
    . '<p class="ca-row"><button class="btn">Add the cities</button><button type="button" class="btn btn-quiet ca-new">New class</button></p>'
    . '<div class="ca-said" hidden><p role="status"></p><button type="button" class="btn btn-sm btn-quiet ca-undo" hidden>Undo</button></div></form>'
    . '<div class="ca-names ty-go"><h2>2. Play</h2><label class="ca-pick" hidden>Which class? <select class="ca-which"></select></label>'
    . '<div class="kit-names"><label>Name of the class <input name="klass" maxlength="32" autocomplete="off" placeholder="Room 12"></label></div>'
    . '<p data-say aria-live="polite">Loading the kit…</p><p class="ca-row"><button type="button" class="btn btn-big ty-start" disabled>Start year 1</button><button type="button" class="btn btn-quiet ty-over" hidden>Start over</button></p></div></div>'
    . '<details class="ca-list" open hidden><summary><b class="ca-n"></b> in this class. Check the names here.</summary><ol class="ca-rows ty-rows"></ol></details>'
    . '<div class="kit-pick"><h2>3. Print</h2>' . $caRadio('paper', 'Paper', [['Letter', 'US Letter'], ['A4', 'A4']]) . '</div><ol class="ca-makes ty-makes">' . $tyMake . '</ol></div></section>'
    . '<section class="wrap section narrow kit-open" aria-labelledby="tips-h"><h2 id="tips-h">Good to know</h2><ul class="plain-points">'
    . '<li>No cities yet? Your students build them in <a href="/play/city-builder/">City Builder</a> and press Copy link.</li><li>On the big screen the arrow keys go forward and back, and Esc closes the game. It remembers the year.</li>'
    . '<li>Your class is saved in this browser, together with the <a href="/teachers/class-map/">class map</a>. On another computer, paste the links again.</li>'
    . '<li>A changed city: paste the new link with the same name in front, and it takes the place of the old one.</li>'
    . '<li>The kit is for you and your own students. Please don’t share the PDFs online or pass on the address of this page.</li></ul>'
    . '<p>Something not working? Write to the support address on your payment receipt, and we will put it right.</p></section>'
    . '<section class="ty-stage" aria-label="The game" hidden><div class="ty-top"><b class="ty-class"></b><nav class="ty-dots" aria-label="Years"></nav><button type="button" class="btn btn-sm btn-quiet ty-full">Full screen</button><button type="button" class="btn btn-sm btn-quiet ty-shut">Close <span aria-hidden="true">&times;</span></button></div>'
    . '<div class="ty-box" tabindex="-1"></div><div class="ty-bar"><button type="button" class="btn btn-quiet ty-back"><span aria-hidden="true">&larr;</span> Back</button><button type="button" class="btn ty-on"></button></div></section>'
    . $tyJson . '<!--kit-script--></div>',
]);

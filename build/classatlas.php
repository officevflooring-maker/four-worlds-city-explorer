<?php
// ---------- The Class Atlas Kit: a whole class of City Builder cities, made into things to print ----------
// Sold at /class-atlas/ to teachers. They paste the links their students copy in the City Builder (the same box and the same
// saved class as on the free class map, build/classmap.php), and the pages are drawn in their browser: public/js/classatlas.js
// has the pages, classatlaspage.js the two web pages, and the pens are the City Founder's Kit's (founderskit.js, city.json).
// The part that makes the PDFs isn't in this repo: it is in atlas-products (class-atlas/) and in the FILES store, so only
// buyers get it, on their own page (/dl/TOKEN/, src/worker.js).
// This file writes public/assets/class-atlas/class.json: the trees around the cities, and the numbers of the pieces, which the
// link of a whole class needs (citypack.js).

$caData = json_encode(['trees' => $cmTrees, 'ids' => array_map(fn($p) => [$p[0], $p[1]], $pieceIds)], JSON_UNESCAPED_SLASHES);
@mkdir(PUB . '/assets/class-atlas', 0777, true);
file_put_contents(PUB . '/assets/class-atlas/class.json', $caData);

// The six things: id in classatlas.js => [name, line, which page to show, what its picture shows]. The pictures are the
// example class (CLASS_CITIES in cities.php): python tools/make-atlas-pictures.py.
const ATLAS_PARTS = [
  'book' => ['The class atlas', 'A book with a cover, a map and a page for every student: the city, its numbers, what it still needs, and lines to write on.', 'city', 'A page of the atlas: Oakwell, built by Ava, with a big picture of the city, six numbers, ten needs and lines to write on.'],
  'map' => ['The wall map', 'All the cities side by side, with roads between them and every name on a sign. Print it on regular paper and glue the sheets together.', 'whole', 'The Cities of Room 12: fourteen small cities between roads, fields and lakes, each with a sign for its name and its builder.'],
  'awards' => ['An award for everyone', 'A different one for each student, for something that is really in their city.', 'one', 'The Ten Needs Award for Ava, with a picture of her city Oakwell and a line for the teacher to sign.'],
  'cards' => ['City cards', 'Every city on a card with six numbers. City against city: the highest number wins.', 0, 'Nine cards, each with a city of the class, its builder and six numbers such as buildings, trees and neighbors.'],
  'walk' => ['The gallery walk', 'Questions that send students from city to city, notes for the builders, and an answer key.', 0, 'A question sheet: "Which city stands on square D2 of the map?" and eight more questions with lines for the answers.'],
  'numbers' => ['Our cities in numbers', 'A table of the whole class, a graph to draw, and problems with an answer key.', 0, 'A table with a row for every city: buildings, trees, neighbors, road squares, water squares and needs met.'],
];
// The same things on the buyer's page: how to print each one. [flat] and [fold]: words for full pages and for a booklet.
const ATLAS_TIPS = [
  'book' => '<span class="ca-flat">Print on one side, so that everyone can write on a page of their own. Staple the left edge, or put the pages in a folder.</span><span class="ca-fold">Print on both sides and choose “flip on short edge”. Fold the pile, then staple it in the middle.</span>',
  'map' => 'Cut the dashed edges and glue each sheet onto the one before.',
  'awards' => 'Two on a page. Thick paper looks best.',
  'cards' => 'Thick paper. Print the pages once for every four players.',
  'walk' => 'One question sheet for everyone, as many pages of notes as you like, and the key for you.',
  'numbers' => 'One copy for everyone. The last page has the answers.',
];
const ATLAS_STUDENTS = ['Ava', 'Ben', 'Chloe', 'Daniel', 'Emma', 'Felix', 'Grace', 'Henry', 'Isla', 'Jack', 'Kate', 'Leo', 'Mia', 'Noah'];
const ATLAS_CLASS = 'Room 12';
const ATLAS_TEACHER = 'Ms. Rivera';
$caSample = ['name' => ATLAS_CLASS, 'teacher' => ATLAS_TEACHER, 'cities' => []];
foreach (array_keys(CLASS_CITIES) as $n => $name) $caSample['cities'][] = [EXAMPLE_CITIES[CLASS_CITIES[$name]][4] ?? CLASS_CITIES[$name], $name, ATLAS_STUDENTS[$n]];

function atlas_picture($id) {
  $f = "/assets/class-atlas/sample/$id.webp";
  if (!is_file(PUB . $f)) { fwrite(STDERR, "classatlas.php: public$f is missing (python tools/make-atlas-pictures.py)\n"); return ''; }
  [$w, $h] = getimagesize(PUB . $f);
  return "src=\"$f\" width=\"$w\" height=\"$h\"";
}
function atlas_look($id, $page, $name, $img) {
  return "<button type=\"button\" class=\"kit-look\" disabled aria-label=\"" . h("Look closer: $name") . "\"><span class=\"kit-page\" data-page=\"$id:$page\" data-alt=\"" . h($name) . "\">$img</span>"
    . '<span class="kit-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18"><circle cx="10.5" cy="10.5" r="6" fill="none" stroke="currentColor" stroke-width="2.6"/><path d="m15 15 5.5 5.5M10.5 8v5M8 10.5h5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></span></button>';
}
$caParts = $caMake = '';
foreach (ATLAS_PARTS as $id => [$name, $line, $page, $alt]) {
  $caParts .= "<li data-part=\"$id\" data-name=\"" . h($name) . '">' . atlas_look($id, $page, $name, '<img ' . atlas_picture($id) . ' alt="' . h($alt) . '" loading="lazy" decoding="async">') . '<h3>' . h($name) . '</h3><p>' . h($line) . '</p></li>';
}
foreach (ATLAS_PARTS + ['plan' => ['The teacher’s plan', '', 0, '']] as $id => [$name, , $page]) {
  $caMake .= "<li data-part=\"$id\" data-name=\"" . h($name) . '">' . atlas_look($id, $page, $name, '') . '<div class="ca-do"><h3>' . h($name) . ' <small class="ca-count"></small></h3>'
    . '<p>' . (ATLAS_TIPS[$id] ?? 'Five lessons on one page, and how to print each thing.') . '</p>'
    . (in_array($id, ['book', 'awards'], true) ? '<label class="ca-for">Print <select class="ca-only"><option value="">the whole class</option></select></label>' : '')
    . '<div class="ca-go"><button type="button" class="btn ca-make" disabled>Make the PDF</button><a class="btn ca-get" hidden>Save the PDF</a><a class="btn btn-quiet ca-open" hidden target="_blank">Open to print</a></div>'
    . '<progress max="1" value="0" hidden></progress><p class="ca-state" role="status"></p></div></li>';
}
$caAttrs = 'data-src="' . $kitSrc . '" data-more="/assets/class-atlas/class.json?v=' . substr(md5($caData), 0, 8) . '"';
$caJson = '<script type="application/json" id="ca-sample">' . json_encode($caSample, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
$caOpen = shop_open('class-atlas');
$caHero = '';
foreach ([['map', 'map:whole', 'map'], ['page', 'book:city', 'book'], ['book', 'book:0', 'cover'], ['award', 'awards:one', 'awards']] as [$k, $page, $pic]) {
  $caHero .= "<span class=\"ca-h ca-h-$k\" data-page=\"$page\" data-alt=\"\"><img " . atlas_picture($pic) . ' alt=""' . ($k === 'map' || $k === 'book' ? ' fetchpriority="high"' : '') . '></span>';
}

shop_page('class-atlas', [
  'title' => 'Class Atlas Kit: print the cities your students built',
  'desc' => 'Your students build cities in our free City Builder. You print a class atlas with a page for each of them, a wall map, awards, city cards and worksheets.',
  'tag' => 'For teachers · Made from your own class',
  'lead' => 'Every student builds a city in our free City Builder. You print an atlas with all of them in it: a page for each student, a map for the wall, an award for everyone, and worksheets about your own cities.',
  'facts' => ['A class of up to 60', 'About 60 pages for 24 students', 'Color, or black lines to color in'],
  'perfect' => ['open house', 'a unit on cities', 'the last week of school'],
  'css' => ['kit', 'classatlas'], 'js' => ['citypaint', 'founderskit', 'classland', 'classbook', 'classatlas', 'classatlaspage'],
  'pic' => '<div class="ca-hero" role="img" aria-label="A wall map with the cities of a class. In front of it, the class atlas with every city’s name around the cover, one of its pages and an award.">' . $caHero . '</div>',
  'again' => $caOpen ? 'Put your class in a book' : 'The Class Atlas Kit is coming soon',
  'body' => '<section class="band kit" id="kit" data-atlas="try" ' . $caAttrs . ' data-say="This is our example class: 14 cities by 14 students. Put your own class on the free class map and come back, and every page here shows your cities." aria-labelledby="kit-h"><div class="wrap">'
    . '<div class="sec-head"><h2 id="kit-h">Six things to print, all about your class</h2><p class="kit-say" data-say aria-live="polite">This is our example class: 14 cities by 14 students. Put your own class on the free class map and come back, and every page here shows your cities.</p></div>'
    . '<ol class="kit-parts ca-parts">' . $caParts . '</ol>'
    . '<p class="ca-plus">With a plan for the teacher: five lessons on one page, and how to print each thing.</p>'
    . '<div class="kit-buy">' . shop_buy('class-atlas') . '<p><a class="btn btn-quiet" href="/teachers/class-map/">See your class on the free map first <span aria-hidden="true">&rarr;</span></a></p></div></div>' . $caJson . '</section>'
    . '<section class="wrap section" aria-labelledby="how-h"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps([
      ['Your students build.', 'City Builder is free and needs no accounts. Everyone presses Copy link and puts the link next to their name in one shared document.'],
      ['You paste the page once.', 'The kit finds the links and the names. You check them, and type the name of your class.'],
      ['You print what you need.', 'Each thing is a PDF of its own, so the atlas can go to the copier and the awards on thick paper.'],
    ]) . '</section>'
    . '<section class="band" aria-labelledby="fit-h"><div class="wrap"><div class="sec-head"><h2 id="fit-h">Is it for you?</h2></div><div class="kit-fit">'
    . '<div><h3>Yes, if</h3><ul><li>your students build in City Builder, or you have a week to try it</li><li>you want something for the wall, the hallway or open house</li><li>you want every student to find their own page in a book</li></ul></div>'
    . '<div class="kit-no"><h3>Something else fits better, if</h3><ul><li>you have one builder at home. The <a href="/founders-kit/">City Founder\'s Kit</a> turns one city into ten things.</li><li>your class has no computers or tablets. The <a href="/classroom-set/">Classroom Set</a> has fact cards, worksheets and posters ready to copy.</li><li>you only want the map on the big screen. The <a href="/teachers/class-map/">class map</a> is free.</li>'
    . (shop_open('ten-years') ? '<li>you want to play with the cities on the big screen. <a href="/ten-years-later/">Ten Years Later</a> sends a flood, a fire and a fair through them.</li>' : '')
    . (isset(SHOP['city-unit']) && shop_open('city-unit') ? '<li>you want the lessons as well. <a href="/city-unit/">The City Unit</a> has ten of them, with this kit and the Classroom Set in it.</li>' : '') . '</ul></div>'
    . '</div></div></section>'
    . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['Where do my students\' names go?', 'Only on your paper. The cities, the names and the pages stay in your browser, and nothing is sent to us. Students need no account and no email.'],
      ['Can I use it again next year?', 'Yes. You pay once and use it for every class you teach, as often as you like.'],
      ['Can other teachers at my school use it?', 'One purchase is for one teacher and all of that teacher\'s classes. A colleague buys their own.'],
      ['Someone joined late, or changed their city.', 'Paste the new link. You can print the page or the award of one student without printing the rest again.'],
      ['How much paper and ink does it take?', 'A class of 24 makes about 60 pages if you print everything once. As a booklet, the atlas takes only a few sheets of paper. For a black-and-white copier, choose black lines: the cities become pictures to color in.'],
      ['What if a city is still small?', 'One building is enough for a page. A city with nothing on it gets no page yet, and the kit shows you which one it is.'],
      ['We made our class map on another computer.', 'Open it there, press <b>Copy class link</b> and send the link to yourself. You paste it on your kit page.'],
      ['Is it part of the Everything Bundle or the membership?', 'No. Those are finished PDFs. This kit makes new pages for every class, so it is sold on its own.'],
    ]) . '</section>' . kit_dialog(false),
]);

// The buyer's page. The Worker shows it at /dl/TOKEN/ with the buyer's own script (src/worker.js); opened any other way it only
// says where the link is.
$caRadio = fn($name, $legend, $list) => '<fieldset class="kit-paper"><legend>' . $legend . '</legend>' . implode(' ', array_map(fn($v, $k) => '<label><input type="radio" name="' . $name . '" value="' . $v[0] . '"' . ($k ? '' : ' checked') . '> ' . $v[1] . '</label>', $list, array_keys($list))) . '</fieldset>';
page('/class-atlas/maker/', [
  'title' => 'Make your class atlas',
  'desc' => 'The page where buyers of the Class Atlas Kit make their PDFs.',
  'class' => 'shop shop-class-atlas',
  'noindex' => true, 'og' => 'class-atlas',
  'css' => ['kit', 'classatlas'], 'js' => ['citypaint', 'citypack', 'founderskit', 'classland', 'classbook', 'classatlas', 'classatlaspage'],
  'body' => '<div class="kit-maker" data-atlas="make" ' . $caAttrs . '><section class="wrap section"><!--kit-note-->'
    . '<h1>Make your class atlas</h1>'
    . '<div class="kit-closed"><p>This page works from your own link: the one that opened after you paid. If you lost it, write to the support address on your payment receipt and we will send it again.</p><p><a class="btn" href="/class-atlas/">See the Class Atlas Kit</a></p></div>'
    . '<div class="kit-open"><p class="lead">Paste the links, check the names, and make each PDF here in your browser. The names stay on this computer.</p>'
    . '<div class="ca-set"><form class="ca-paste"><h2><label for="ca-links">1. Paste the city links</label></h2><textarea id="ca-links" rows="4" placeholder="Copy the whole page or chat with the links, and paste it here. Names are found, too." autocomplete="off" spellcheck="false"></textarea>'
    . '<p class="ca-row"><button class="btn">Add the cities</button><button type="button" class="btn btn-quiet ca-new">New class</button></p>'
    . '<div class="ca-said" hidden><p role="status"></p><button type="button" class="btn btn-sm btn-quiet ca-undo" hidden>Undo</button></div></form>'
    . '<div class="ca-names"><h2>2. Your class</h2><label class="ca-pick" hidden>Which class? <select class="ca-which"></select></label>'
    . '<div class="kit-names"><label>Name of the class <input name="klass" maxlength="32" autocomplete="off" placeholder="Room 12"></label><label>Teacher <input name="teacher" maxlength="32" autocomplete="off" placeholder="Ms. Rivera"></label></div>'
    . '<div class="ca-opts">' . $caRadio('paper', 'Paper', [['Letter', 'US Letter'], ['A4', 'A4']]) . $caRadio('style', 'City pages', [['color', 'In color'], ['lines', 'Black lines to color in']]) . $caRadio('fold', 'The atlas', [['0', 'Full pages'], ['1', 'Booklet, two pages on a sheet']]) . '</div></div></div>'
    . '<details class="ca-list" open hidden><summary><b class="ca-n"></b> in this class. Check the names here.</summary><ol class="ca-rows"></ol></details>'
    . '<div class="kit-pick"><h2>3. Print</h2><button type="button" class="btn btn-quiet ca-all" disabled>Make all seven</button></div>'
    . '<p class="kit-say" data-say aria-live="polite"></p><ol class="ca-makes">' . $caMake . '</ol></div></section>'
    . '<section class="wrap section narrow kit-open" aria-labelledby="tips-h"><h2 id="tips-h">Good to know</h2><ul class="plain-points">'
    . '<li>In the print window choose <b>Actual size</b> or 100%, so that the sheets of the wall map fit together.</li>'
    . '<li>Your class is saved in this browser, together with the <a href="/teachers/class-map/">class map</a>. On another computer, paste the links or the class link again.</li>'
    . '<li>A changed city: paste the new link with the same name in front, and it takes the place of the old one.</li>'
    . '<li>The kit is for you and your own students. Please don\'t share the PDFs online or pass on the address of this page.</li></ul>'
    . '<p>Something not working? Write to the support address on your payment receipt, and we will put it right.</p></section>'
    . $caJson . kit_dialog(true) . '<!--kit-script--></div>',
]);

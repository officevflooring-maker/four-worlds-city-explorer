<?php
// ---------- City Detective: its three pages and the package with the City Founder's Kit (the stories are in citydetective.php) ----------
// /play/city-detective/ (free, on the screen), /city-detective/ (the product), /city-detective/maker/ (the buyer's page, shown at
// /dl/TOKEN/) and /family-city/ (both kits in one payment). Pictures: tools/make-detective-pictures.py.

// id => name, line, what the sample picture shows
const CD_PARTS = [
  'extra' => ['The newspaper', 'The front page says what is missing. Read it aloud to begin.', 'A newspaper page with a picture of Riverside. The headline says that the giant soap is missing.'],
  'map' => ['The map', 'The real streets of the city, with a letter and a number for every square.', 'A street map of Riverside with letters along the top and numbers down the side.'],
  'cards' => ['The helper cards', 'Where each helper was, hour by hour, in the helper\'s own words.', 'Four cards with the names Ella, Noah, Dad and Grandma, each with three stops.'],
  'notes' => ['The detective\'s map', 'The same squares without pictures, to write everybody\'s stops on.', 'An empty map of Riverside with names of places in small gray letters.'],
  'clues' => ['The neighbors', 'People from the city heard or saw something. Read one clue at a time. Two more notes stay face down until the end.', 'Three clue cards with painted buildings, and two notes about the basket.'],
  'sheet' => ['The detective\'s sheet', 'Write down the squares and cross out everybody who can\'t be the one.', 'Two tables with the helpers on the left and the hours and the clues along the top.'],
  'badges' => ['Certificate and badges', 'For the end: a page to sign, and a badge with the name of every detective.', 'A Case closed certificate and six round badges that say Detective of Riverside.'],
  'answer' => ['The answer', 'Printed upside down, to fold and tape shut. So the grown-up can play too.', 'The answer page, folded shut.'],
];
const CD_PEOPLE = 'Ella, Noah, Dad, Grandma';
// How many stories each world has (a robot has no place in Ancient Rome).
$cdStories = array_map(fn($w) => count(array_filter(CD_CASES, fn($x) => !isset($x[6]) || in_array($w, $x[6], true))), array_diff(array_keys(CD_NAMES), ['heaven']));
function case_picture($id) {
  $f = "/assets/city-detective/sample/$id.webp";
  if (!is_file(PUB . $f)) { fwrite(STDERR, "detectivepages.php: public$f is missing (python tools/make-detective-pictures.py)\n"); return ''; }
  [$w, $h] = getimagesize(PUB . $f);
  return "src=\"$f\" width=\"$w\" height=\"$h\"";
}
function case_form($making) {
  $levels = '';
  foreach (CD_LEVELS as $id => [$name, $what]) $levels .= '<label><input type="radio" name="level" value="' . $id . '"' . ($id === 'easy' ? ' checked' : '') . '> ' . h($name) . '</label> ';
  return '<div class="kit-set" hidden>' . kit_cities()
    . '<div class="kit-names"><label class="dt-people">Who carries the baskets? <input name="people" maxlength="160" autocomplete="off" placeholder="For example: ' . CD_PEOPLE . '"' . ($making ? '' : ' value="' . CD_PEOPLE . '"') . '></label>'
    . '<fieldset class="kit-paper dt-levels"><legend>Level</legend>' . $levels . '</fieldset>'
    . ($making ? '<div class="dt-number"><span id="dt-n">Case number</span><div><button type="button" class="btn btn-quiet" data-by="-1" aria-label="Case before">&lsaquo;</button><input type="number" name="number" min="1" max="999" value="2" inputmode="numeric" aria-labelledby="dt-n"><button type="button" class="btn btn-quiet" data-by="1" aria-label="Next case">&rsaquo;</button></div></div>' : '')
    . '<label>City name <input name="city" maxlength="32" autocomplete="off" placeholder="My City" value="Riverside"></label>'
    . ($making ? '<fieldset class="kit-paper"><legend>Paper</legend><label><input type="radio" name="paper" value="Letter" checked> US Letter</label> <label><input type="radio" name="paper" value="A4"> A4</label></fieldset>' : '') . '</div>'
    . ($making ? '<p class="dt-made" aria-live="polite"></p>' : '')
    . '<form class="kit-link"><details><summary>Is the city on another computer or tablet?</summary><p>Open it there in City Builder, press <b>Copy link</b>, and send the link to yourself. Then paste it here.</p>'
    . '<div class="kit-link-row"><label>City link <input type="text" inputmode="url" autocomplete="off" spellcheck="false" placeholder="https://atlasofcities.org/play/city-builder/#city=..."></label><button class="btn btn-quiet">Use this city</button></div>'
    . '<p class="kit-link-bad" role="alert" hidden>That is not a city link. In City Builder, press Copy link and paste what you get.</p></details></form></div>';
}
function case_parts($making) {
  $zoom = '<span class="kit-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18"><circle cx="10.5" cy="10.5" r="6" fill="none" stroke="currentColor" stroke-width="2.6"/><path d="m15 15 5.500 5.500M10.500 8v5M8 10.500h5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></span>';
  $out = '';
  foreach (CD_PARTS as $id => [$name, $line, $alt]) {
    $img = $making ? '' : '<img ' . case_picture($id) . ' alt="' . h($alt) . '" loading="lazy" decoding="async">';
    $out .= "<li data-part=\"$id\"><button type=\"button\" class=\"kit-look\" disabled aria-label=\"" . h("Look closer: $name") . "\"><span class=\"kit-page\" data-page=\"$id\">$img</span>$zoom</button>"
      . ($making ? '<label class="kit-on"><input type="checkbox" value="' . $id . '" checked> <span>' . h($name) . '</span></label>' : '<h3>' . h($name) . '</h3>')
      . '<p>' . h($making && $id === 'answer' ? 'Hidden here, so you can play too. It is the last page of the PDF, printed upside down.' : $line) . '</p></li>';
  }
  return "<ol class=\"kit-parts dt-parts\">$out</ol>";
}
$cdAttrs = 'data-src="' . $kitSrc . '" data-cases="/assets/city-detective/cases.json?v=' . substr(md5($cdData), 0, 8) . '"';
$cdLevels = '';
foreach (CD_LEVELS as [$name, $what, $line]) $cdLevels .= '<li><h3>' . h($name) . '</h3><b>' . h($what) . '</b><p>' . h($line) . '</p></li>';
[$cdW, $cdH] = getimagesize(PUB . '/assets/shop/city-detective-fan.webp');
$cdGame = function ($size, $lazy = true) { [$w, $h] = getimagesize(PUB . '/assets/city-detective/game.webp'); return '<img class="dt-pic" src="/assets/city-detective/game.webp" width="' . $w . '" height="' . $h . '" alt="A map of Riverside from above, with streets, houses and trees. Four round marks with the first letters of names stand on it." sizes="' . $size . '"' . ($lazy ? ' loading="lazy"' : ' fetchpriority="high"') . ' decoding="async">'; };

shop_page('city-detective', [
  'title' => 'City Detective: mystery cases in the city your child built',
  'desc' => 'Print a mystery set in your own City Builder city. Read the helper cards, follow the map and cross out names until one is left. Three levels.',
  'tag' => 'Print at home · Made from your own city',
  'lead' => 'The giant soap is missing, or the honey, or the baker\'s kitten. It lies in one of the baskets that the helpers carried through your child\'s city this morning. The one who has it doesn\'t know. Your family reads the cards, follows the map and crosses out names until one is left.',
  'facts' => ['Ages 7 and up', 'One child or the whole family', 'Three levels', '8 pages a case', 'Your own names on the cards'],
  'try' => ['#free', 'Play the first case free'],
  'perfect' => ['rainy afternoons', 'proud builders'],
  'css' => ['kit', 'detective'], 'js' => ['citypaint', 'founderskit', 'citydetective', 'detectivepage'],
  'pic' => '<img class="dt-fan" src="/assets/shop/city-detective-fan.webp" width="' . $cdW . '" height="' . $cdH . '" alt="Pages of a case on a table: a street map of the city, a newspaper about something missing, helper cards, a clue card and a round detective badge." fetchpriority="high">',
  'again' => shop_open('city-detective') ? 'Open the first case' : 'City Detective is coming soon',
  'body' => '<section class="band kit" id="kit" data-detective="try" ' . $cdAttrs . ' aria-labelledby="kit-h"><div class="wrap">'
    . '<div class="sec-head"><h2 id="kit-h">See a case in your own city</h2><p class="kit-say" data-say aria-live="polite">This case is set in Riverside, one of our sample cities. Put in your family\'s names, or build a city and come back.</p></div>'
    . case_form(false) . case_parts(false)
    . '<div class="kit-buy">' . shop_buy('city-detective') . '<p><a class="btn btn-quiet" href="/play/city-builder/">Build a city first (free)</a></p></div></div></section>'
    . '<section class="wrap section" id="free" aria-labelledby="free-h"><div class="dt-try">' . $cdGame('(min-width: 760px) 44vw, 92vw')
    . '<div><h2 id="free-h">Play the first case free</h2><p>Every city has a first case on the screen, at Level 1. Try it with your child. If you both want more, the kit prints the next ones.</p><p><a class="btn btn-big" href="/play/city-detective/" data-buy="free-page-city-detective">Play it now <span aria-hidden="true">&rarr;</span></a></p></div></div></section>'
    . '<section class="band" aria-labelledby="lev-h"><div class="wrap"><div class="sec-head"><h2 id="lev-h">Three levels</h2></div><ul class="dt-three">' . $cdLevels . '</ul></div></section>'
    . '<section class="wrap section" aria-labelledby="how-h"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps([
      ['Choose the city and the names.', 'The kit finds the cities saved in your browser. Type who carries the baskets: brothers, sisters, grandparents, the dog.'],
      ['Print one case.', 'Eight pages. Cut the cards apart, and fold and tape the answer without reading it.'],
      ['Solve it at the table.', 'The next case has other routes, other clues and another hiding place. Press "Next case" when you want it.'],
    ]) . '</section>'
    . '<section class="band" aria-labelledby="fit-h"><div class="wrap"><div class="sec-head"><h2 id="fit-h">Is it for you?</h2></div><div class="kit-fit">'
    . '<div><h3>Yes, if</h3><ul><li>your child has built a city in City Builder, or wants to</li><li>your family likes puzzles that you solve by thinking</li><li>you want a quiet half hour around one map</li></ul></div>'
    . '<div class="kit-no"><h3>Something else fits better, if</h3><ul><li>you want children running through the house. The <a href="/treasure-hunt/">Seven Worlds Treasure Hunt</a> hides envelopes in your rooms.</li><li>you want the city itself on paper. The <a href="/founders-kit/">City Founder\'s Kit</a> has posters, play money and a paper model.</li><li>your child can\'t read yet. Try <a href="/memory/">City Memory Match</a>.</li></ul></div>'
    . '</div></div></section>'
    . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['How many cases are there?', 'Every city has up to 999 at each level. The routes, the clues and the hiding place are different each time. There are ' . min($cdStories) . ' to ' . max($cdStories) . ' stories to go with them, depending on the world of your city. After that a story comes back with a new solution.'],
      ['Does every case have one answer?', 'Yes. The kit checks each case before it shows it: exactly one helper fits all the clues, and exactly one stop fits the two notes.'],
      ['Is anything stolen? Is it scary?', 'No. Somebody put a thing into the wrong basket by mistake. The helper who carries it can be anyone, and nobody is in trouble.'],
      ['How long does a case take?', 'About 15 minutes at Level 1 and about 40 minutes at Level 3, depending on who plays. Cutting out the cards takes another 5 to 10 minutes.'],
      ['How many can play?', 'One child can do it alone. At Level 1 up to four share the cards, at Level 3 up to six. Two children can share one map.'],
      ['Can I play, or do I know the answer?', 'You can play. The answer isn\'t shown when you make the case. It is the last page of the PDF, printed upside down and in gray, so you can fold and tape it without reading it.'],
      ['Does it work in black and white?', 'Yes. Every helper has a letter as well as a color. The map uses the most ink. The other pages are mostly white.'],
      ['What kind of city does it need?', 'Any city from <a href="/play/city-builder/">City Builder</a> with at least six different buildings. A bigger one has better hiding places. The Heavenly City has no cases, because nothing gets lost there.'],
      ['Can we play in more than one city?', 'Yes. You pay once, and every city your family builds has its own cases.'],
      ['Where do our names and our city go?', 'Only on your paper. The pages are made in your browser, and nothing you type is sent to us.'],
      ['Can I use it with my class?', 'Yes. One purchase is for one family, or for one teacher and the children they teach. A class can play in a city it built together.'],
      ['Is it part of the Everything Bundle or the membership?', 'No. Those are finished PDFs. This kit makes new pages for every case, so it is sold on its own or together with the <a href="/family-city/">City Founder\'s Kit</a>.'],
    ]) . '</section>' . kit_dialog(false),
]);

// The buyer's page. The Worker shows it at /dl/TOKEN/ with the buyer's own script (src/worker.js); opened any other way it only
// says where the link is.
page('/city-detective/maker/', [
  'title' => 'Make your detective case',
  'desc' => 'The page where buyers of City Detective make their PDFs.',
  'class' => 'shop shop-city-detective',
  'noindex' => true, 'og' => 'city-detective',
  'css' => ['kit', 'detective'], 'js' => ['citypaint', 'founderskit', 'citydetective', 'detectivepage'],
  'body' => '<div class="kit-maker" data-detective="make" ' . $cdAttrs . '><section class="wrap section"><!--kit-note-->'
    . '<h1>Make your detective case</h1>'
    . '<div class="kit-closed"><p>This page works from your own link: the one that opened after you paid. If you lost it, write to the support address on your payment receipt and we will send it again.</p><p><a class="btn" href="/city-detective/">See City Detective</a></p></div>'
    . '<div class="kit-open"><p class="lead">Choose a city, type who carries the baskets and pick a level. The PDF is made here in your browser. Bookmark this page for the next case.</p>'
    . case_form(true)
    . '<div class="kit-pick"><h2>What to print</h2><button type="button" class="btn btn-quiet btn-sm" data-all="1">Check everything</button><button type="button" class="btn btn-quiet btn-sm" data-all="0">Uncheck everything</button></div>'
    . '<p class="kit-say" data-say aria-live="polite"></p>' . case_parts(true) . '</div></section>'
    . '<div class="kit-bar kit-open"><div class="wrap kit-bar-in"><p class="kit-state" aria-live="polite"></p><button type="button" class="btn btn-quiet dt-next" hidden>Next case</button><a class="btn btn-quiet kit-again" hidden target="_blank">Open to print</a><a class="btn btn-big kit-get" hidden>Save the PDF</a><button type="button" class="btn btn-big kit-make" disabled>Make my PDF</button><progress max="1" value="0" hidden></progress></div></div>'
    . '<section class="wrap section narrow kit-open" aria-labelledby="tips-h"><h2 id="tips-h">Before you play</h2><ul class="plain-points">'
    . '<li>Print on one side only. The last page is the answer, upside down and in gray: fold it and tape it shut without reading it.</li>'
    . '<li>Cut the helper cards and the clue cards apart. Plain paper is fine, and thick paper lasts longer.</li>'
    . '<li>You need scissors, tape and pencils. A coin or a button for every helper is nice to have on the color map.</li>'
    . '<li>Case 1 at Level 1 is the free one on the screen, so the kit starts at 2.</li>'
    . '<li>Stuck? Read the last clue again and look only at that hour. The answer page explains every step.</li>'
    . '<li>The kit is for your own family or the children you teach. Please don\'t share the PDFs online or pass on the address of this page.</li></ul>'
    . '<p>Something not working? Write to the support address on your payment receipt, and we will fix it.</p></section>'
    . kit_dialog(true) . '<!--kit-script--></div>',
]);

// ---------- Both kits in one payment ----------
$fcAlone = pack_money(shop_total(SHOP_PACKS['family-city']));
[$fcW, $fcH] = getimagesize(PUB . '/assets/shop/family-city-fan.webp');
$fcItem = fn($slug, $text, $link) => '<li><img src="' . $SHOP_INFO[$slug][4] . '" width="' . $SHOP_INFO[$slug][5] . '" height="' . $SHOP_INFO[$slug][6] . '" alt="' . h($SHOP_INFO[$slug][0] . ': ' . lcfirst($SHOP_INFO[$slug][2])) . '" loading="lazy" decoding="async"><div><h3>' . h($SHOP_INFO[$slug][0]) . '</h3><p>' . $text . '</p><p class="pack-meta">' . shop_price($slug) . ' on its own</p><p><a class="btn btn-quiet" href="' . $SHOP_INFO[$slug][1] . '">' . $link . ' <span aria-hidden="true">&rarr;</span></a></p></div></li>';
shop_page('family-city', [
  'title' => 'Family City Pack: print your city and play in it',
  'desc' => 'The City Founder\'s Kit and City Detective in one payment: a newspaper, play money and a paper model of your own city, and mystery cases set in it.',
  'tag' => 'Print at home · Made from your own city',
  'lead' => 'First your child\'s city comes out of the printer: a newspaper, play money, a street map, a paper model for the table. Then something goes missing in it, and your family finds out who has it.',
  'facts' => ['Two kits, one payment', 'As many cities as you like', 'As many cases as you like'],
  'perfect' => ['proud builders', 'birthdays', 'a long rainy weekend'],
  'css' => ['kit', 'detective'],
  'pic' => '<img class="dt-fan" src="/assets/shop/family-city-fan.webp" width="' . $fcW . '" height="' . $fcH . '" alt="A paper model of a city, a street map, a newspaper, helper cards and a detective badge on one table." fetchpriority="high">',
  'again' => 'One city, two kits',
  'body' => '<section class="wrap section" aria-labelledby="in-h"><div class="sec-head"><h2 id="in-h">What\'s inside</h2><p>One by one they cost ' . $fcAlone . '. Together: ' . shop_price('family-city') . '.</p></div><ul class="dt-two">'
    . $fcItem('founders-kit', 'Ten things to print from every city your family builds: a newspaper with the founder on the front page, play money, posters, postcards and a paper model that stands up.', 'See every page')
    . $fcItem('city-detective', 'Mystery cases in the same city, with your family\'s names on the cards. Three levels, and a new case whenever you want one.', 'See a case') . '</ul></section>'
    . '<section class="band" aria-labelledby="how-h"><div class="wrap"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps([
      ['Build a city.', 'City Builder is free, with no sign-up. Ten buildings or more make good pages and good hiding places.'],
      ['Buy the pack once.', 'Your own page opens right after you pay, with both kits on it. Bookmark it.'],
      ['Print and play.', 'Make the city first. The paper model can stand next to the map while you solve a case.'],
    ]) . '</div></section>'
    . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['We only want one of them. Which one?', 'If your child wants to show the city to grandparents or put it on the wall, take the <a href="/founders-kit/">City Founder\'s Kit</a>. If you want a game for the evening, take <a href="/city-detective/">City Detective</a>.'],
      ['I already have the Founder\'s Kit.', 'Then buy only <a href="/city-detective/">City Detective</a>. It finds the same cities in your browser.'],
      ['Do both work with every city?', 'Yes, with one exception: a Heavenly City has no detective cases, because nothing gets lost there. City Detective needs at least six different buildings.'],
      ['Is it part of the membership?', 'No. The membership has finished PDFs. These two kits make new pages from your own city.'],
      ['Is there a kit for a whole class?', 'Yes. The <a href="/class-atlas/">Class Atlas Kit</a> puts all of your students\' cities in one book.'],
    ]) . '</section>',
]);

// ---------- The free case on the screen ----------
$cdExtras = game_extras('/play/city-detective/', 'Read a helper\'s card and tap the places on the map. Letters go from west to east, numbers from north to south, and north is up. Then a neighbor tells you what they heard or saw at a certain hour. Cross out every helper who wasn\'t in the right spot. When one is left, two notes show where the basket is.',
  'Finding a square by its letter and number, following directions, counting blocks, and ruling things out one by one.');
page('/play/city-detective/', [
  'title' => 'City Detective: a free map mystery in your own city',
  'desc' => h('Something is missing, and one of the helpers has it without knowing. Follow the map, listen to the neighbors and solve the case in a city you built. Free, no sign-up.'),
  'og' => 'play-city-detective', 'ogAlt' => 'A map of a small city from above with four round marks on it, one for each helper.',
  'class' => 'play detective-page',
  'css' => ['kit', 'detective'],
  'js' => ['citypaint', 'founderskit', 'citydetective', 'detectiveplay'],
  'body' => '<section class="wrap dt" data-detective="play" ' . $cdAttrs . ' aria-label="City Detective game">'
    . '<div class="dt-head"><h1>City Detective</h1><button type="button" class="btn btn-quiet btn-sm dt-over" hidden>Choose another city</button></div>'
    . '<div class="dt-first"><div><p class="lead">This morning four helpers carried baskets through the city. Something slipped into the wrong one, and the helper who has it doesn\'t know. Find out who it is, and where the basket is now.</p>'
    . '<div data-js hidden><h2>Which city?</h2>' . kit_cities()
    . '<label class="dt-names">Who carries the baskets? <small>Up to four names, or leave it empty. They stay on this device.</small><input name="people" maxlength="160" autocomplete="off" placeholder="For example: ' . CD_PEOPLE . '"></label>'
    . '<button type="button" class="btn btn-big dt-start">Open the case</button><p class="dt-say" role="alert" hidden></p></div>'
    . '<noscript><p class="setting-note">The game needs JavaScript. You can still explore every building from the <a href="/">home page</a>.</p></noscript></div>' . $cdGame('(min-width: 900px) 50vw, 94vw', false) . '</div>'
    . '<div class="dt-table" hidden><ol class="dt-steps" aria-label="Three steps"><li>Helpers</li><li>Clues</li><li>Basket</li></ol><div class="dt-board">'
    . '<div><div class="dt-map"><div class="dt-cols" aria-hidden="true"></div><div class="dt-rows" aria-hidden="true"></div><div class="dt-grid" role="group"><canvas aria-hidden="true"></canvas><span class="dt-north" aria-hidden="true">N</span><div class="dt-marks" aria-hidden="true"></div><div class="dt-cells"></div></div></div>'
    . '<p class="dt-at" aria-live="polite"></p><details class="dt-places"><summary>Where is everything?</summary><ul></ul></details></div>'
    . '<div class="dt-side"></div></div></div></section>'
    . (shop_open('city-detective') ? '<section class="band shop-promo" aria-labelledby="cd-shop-h"><div class="wrap">' . shop_case_feature('cd-shop-h', 'play') . '</div></section>' : '')
    . $cdExtras,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['City Detective', '/play/city-detective/']]),
    learning('City Detective', 'A free logic game on a city map: find squares by letter and number, follow directions and rule out helpers until one is left.', '/play/city-detective/', [['@type' => 'Thing', 'name' => 'Map reading'], ['@type' => 'Thing', 'name' => 'Logical reasoning']])],
]);

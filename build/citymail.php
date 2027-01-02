<?php
// ---------- City Mail: letters to a child from the people who live in the City Builder city that child built ----------
// /play/city-mail/ (letter 1, free, on the screen and to print), /city-mail/ (the product) and /city-mail/maker/ (the buyer's page,
// shown at /dl/TOKEN/). The people, letter 1 and the pens are public/js/citymail.js; the pages' script is citymailpage.js. Letters
// 2 to 6 are in atlas-products (city-mail/) and in the FILES store, so only buyers get them: no line of them belongs in this repo.
// Pictures: tools/make-mail-pictures.py. Needs founderskit.php (the cities and the pens); its band and its
// pictures are in play.php.

// title, what the page says about it, what else is in the envelope
const ML_LETTERS = [
  ['Somebody moved in', 'A neighbor says hello, tells which house is theirs, and wants to know who built all this.', 'an answer card and a map of the city'],
  ['Something is missing', 'Somebody walked through the whole city and has one request. Your child can build it.', 'a building permit to fill in and sign'],
  ['A hiding place', 'This one comes from a child. Something is hidden in the city, and the letter tells the way.', 'the map with the starting point, and a card'],
  ['Please decide', 'Two neighbors want the same square. They can\'t agree, so they ask the builder.', 'the builder\'s decision, with room for a new law'],
  ['A secret', 'Everybody knows it, and nobody is allowed to say it. But there are letters on the map.', 'the code, the map and a card'],
  ['From all of us', 'The last letter remembers the street, the morning sound and the cake. It ends at your own table.', 'the key to the city, and a page for a small party'],
];
const ML_PARTS = ['letter' => ['The letter', 'It names real places and squares in the city.', 'A letter to Mia from Grace, with a photo of her house and a painted picture of Grace.'],
  'card' => ['The answer card', 'Three questions, a place to draw, and the map.', 'A card with three questions above a map of Riverside with letters and numbers.'],
  'envelope' => ['The envelope', 'One sheet of paper: cut, fold and glue.', 'An envelope to cut out, with a stamp and a postmark of Riverside.']];
// City Mail under its free letter ('play').
function shop_mail_feature($id, $from) {
  [$w, $hh] = getimagesize(PUB . '/assets/shop/city-mail-fan.webp');
  return '<div class="kit-feature"><img src="/assets/shop/city-mail-fan.webp" width="' . $w . '" height="' . $hh . '" alt="Letters, a building permit, an envelope with a stamp and a golden paper key on a table." loading="lazy" decoding="async">'
    . '<div><p class="tag">For grown-ups · From the shop</p><h2 id="' . $id . '">Five more letters are waiting</h2><p>Letter 2 answers what your child wrote, and it asks for something that your child can build. You print each letter when you want it to arrive.</p>'
    . '<p class="kit-feature-go"><a class="btn btn-big" href="/city-mail/" data-buy="free-' . $from . '-city-mail">See all six letters <span aria-hidden="true">&rarr;</span></a></p>'
    . '<p class="small">' . ucfirst(shop_terms('city-mail')) . ', for every child in your family.</p></div></div>';
}
$mlPaper = '<fieldset class="kit-paper"><legend>Paper</legend><label><input type="radio" name="paper" value="Letter" checked> US Letter</label> <label><input type="radio" name="paper" value="A4"> A4</label></fieldset>';
$mlLink = '<form class="kit-link"><details><summary>Is the city on another computer or tablet?</summary><p>Open it there in City Builder, press <b>Copy link</b>, and send the link to yourself. Then paste it here.</p>'
  . '<div class="kit-link-row"><label>City link <input type="text" inputmode="url" autocomplete="off" spellcheck="false" placeholder="https://atlasofcities.org/play/city-builder/#city=..."></label><button class="btn btn-quiet">Use this city</button></div>'
  . '<p class="kit-link-bad" role="alert" hidden>That is not a city link. In City Builder, press Copy link and paste what you get.</p></details></form>';
$mlZoom = '<span class="kit-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18"><circle cx="10.5" cy="10.5" r="6" fill="none" stroke="currentColor" stroke-width="2.6"/><path d="m15 15 5.500 5.500M10.500 8v5M8 10.500h5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></span>';
$mlParts = '';
foreach (ML_PARTS as $id => [$name, $line, $alt]) $mlParts .= "<li data-part=\"$id\"><button type=\"button\" class=\"kit-look\" disabled aria-label=\"" . h("Look closer: $name") . "\"><span class=\"kit-page\" data-page=\"$id\">" . mail_picture($id, $alt) . "</span>$mlZoom</button><h3>" . h($name) . '</h3><p>' . h($line) . '</p></li>';
$mlSix = '';
foreach (ML_LETTERS as $i => [$title, $line, $with]) $mlSix .= '<li><b class="lt-n">' . ($i + 1) . '</b><div><h3>' . h($title) . '</h3><p>' . h($line) . '</p><p class="lt-with">In the envelope: ' . h($with) . '</p></div></li>';
[$mlW, $mlH] = getimagesize(PUB . '/assets/shop/city-mail-fan.webp');
$mlJs = ['citypaint', 'founderskit', 'citymail', 'citymailpage'];

shop_page('city-mail', [
  'title' => 'City Mail: letters from the city your child built',
  'desc' => 'Six letters to print for your child, from the people who live in the city they built. Each letter answers what your child wrote. Letter 1 is free.',
  'tag' => 'Print at home · Made from your own city',
  'lead' => 'One morning there is a letter for your child. It comes from somebody who lives in the city your child built, in the house on square C4. Your child writes back. The next letter knows the answer, and it has noticed what is new in the city.',
  'facts' => ['Six letters, with envelopes', 'For about ages 5 to 11', 'Your child\'s answers come back in the next letter'],
  'try' => ['#see', 'See letter 1 with your child\'s name'],
  'perfect' => ['grandparents far away', 'proud builders', 'children who like real mail'],
  'css' => ['kit', 'detective', 'citymail'], 'js' => $mlJs,
  'pic' => '<img class="dt-fan" src="/assets/shop/city-mail-fan.webp" width="' . $mlW . '" height="' . $mlH . '" alt="Letters with painted people on them, a building permit, an envelope with a stamp and a golden paper key on a table." fetchpriority="high">',
  'again' => shop_open('city-mail') ? 'Six letters from your child\'s own city' : 'City Mail is coming soon',
  'body' => '<section class="band kit" id="see" data-mail="try" data-src="' . $kitSrc . '" aria-labelledby="kit-h"><div class="wrap">'
    . '<div class="sec-head"><h2 id="kit-h">Letter 1 is free</h2><p>Type a name and choose a city. This one is set in Riverside, one of our sample cities, until you choose your own.</p></div>'
    . '<div class="kit-set" hidden>' . kit_cities() . '<div class="kit-names"><label>Your child\'s first name <input name="child" maxlength="24" autocomplete="off" value="Mia"></label>'
    . '<label>City name <input name="city" maxlength="32" autocomplete="off" placeholder="My City" value="Riverside"></label></div>' . $mlLink . '</div>'
    . '<p class="kit-say" data-say aria-live="polite"></p><ol class="kit-parts lt-three">' . $mlParts . '</ol>'
    . '<div class="kit-buy lt-go"><a class="btn btn-big" href="/play/city-mail/" data-buy="free-page-city-mail">Print letter 1 free <span aria-hidden="true">&rarr;</span></a><a class="btn btn-quiet" href="/play/city-builder/">Build a city first (free)</a></div></div></section>'
    . '<section class="wrap section" aria-labelledby="six-h"><div class="sec-head"><h2 id="six-h">The six letters</h2><p>Somebody else writes every time. Who they are depends on the world your child built in.</p></div><ol class="lt-list">' . $mlSix . '</ol>'
    . '<div class="lt-shots">' . mail_picture('permit', 'A building permit for the city of Riverside, with lines to fill in, and a map that shows where there is room.') . mail_picture('decide', 'A page with the title The builder decides, and under it room for a new law for the whole city.') . mail_picture('key', 'A golden key to cut out with the city of Riverside in its ring, given to Mia.') . '</div></section>'
    . '<section class="band" aria-labelledby="how-h"><div class="wrap"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps([
      ['Print a letter.', 'Your own page opens after you pay, and you make the letters there. Put one into its envelope, and leave it on the pillow, in the lunch box or in a real mailbox.'],
      ['Your child writes back.', 'Every letter brings a card, a permit or a map to fill in. Your child can also tell you what to write.'],
      ['Type the answers on your page.', 'Then print the next letter when you like: the next day, or next week. You can add a line of your own.'],
    ]) . '</div></section>'
    . '<section class="wrap section" aria-labelledby="fit-h"><div class="sec-head"><h2 id="fit-h">Is it for you?</h2></div><div class="kit-fit">'
    . '<div><h3>Yes, if</h3><ul><li>your child has built a city in City Builder, or wants to</li><li>you would like a reason for your child to read and write at home</li><li>you live far away and want to send something better than a text message</li></ul></div>'
    . '<div class="kit-no"><h3>Something else fits better, if</h3><ul><li>you want a game for tonight. <a href="/city-detective/">City Detective</a> plays at the table in half an hour.</li><li>you want the city itself on the wall. The <a href="/founders-kit/">City Founder\'s Kit</a> has posters, a newspaper and a paper model.</li><li>nobody at home can print.</li></ul></div>'
    . '</div></section>'
    . '<section class="band" aria-labelledby="faq-h"><div class="wrap narrow"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['How does the next letter know what my child wrote?', 'You type the answers on your City Mail page, two or three short lines. The page puts them into the next letter. It also compares the city with how it looked at the last letter, so a new building gets noticed.'],
      ['My child can\'t read yet. Does it still work?', 'Yes. Read the letter aloud, and write down what your child says. Every card has a question that can be answered with a word, or a place to draw.'],
      ['How long does it take to print one?', 'About five minutes, with the envelope. Each letter is 3 pages. The last one has 4.'],
      ['Do I need to know how to draw or craft?', 'No. The envelope is one sheet: cut along the line, fold, and glue two small flaps. A normal envelope works, too.'],
      ['I am a grandparent. Can I send the letters by mail?', 'Yes. Ask for the link of the city (City Builder has a <b>Copy link</b> button) and paste it on your page. Your grandchild can send you the answers by phone or mail. Put our envelope inside a normal one, because its stamp is only painted.'],
      ['What kind of city does it need?', 'Any city from <a href="/play/city-builder/">City Builder</a> with three buildings or more. A bigger one has more to write about. No letters come from the Heavenly City, because nobody there is missing anything.'],
      ['Can brothers and sisters get their own letters?', 'Yes. You pay once, for every child in your family. Each child has their own six letters, with their own answers in them.'],
      ['Are the people real?', 'They are made up, but how they live is true to their time. A Roman apartment often had no kitchen, and a scribe in Egypt wrote letters for people who couldn\'t.'],
      ['Where do our names and answers go?', 'Only on your paper. They are kept in your own browser, and nothing you type is sent to us. So keep the link of your page, and use the same computer or tablet each time.'],
      ['Is it part of a pack or the membership?', 'No. It is sold on its own. It works in the same cities as the <a href="/family-city/">Family City Pack</a>.'],
    ]) . '</div></section>' . kit_dialog(false),
]);

// The buyer's page.
page('/city-mail/maker/', [
  'title' => 'Write the next letter',
  'desc' => 'The page where buyers of City Mail make their letters.',
  'class' => 'shop shop-city-mail', 'noindex' => true, 'og' => 'city-mail',
  'css' => ['kit', 'detective', 'citymail'], 'js' => $mlJs,
  'body' => '<div class="kit-maker" data-mail="make" data-src="' . $kitSrc . '" data-letters="' . h(json_encode(array_column(ML_LETTERS, 0))) . '"><section class="wrap section"><!--kit-note-->'
    . '<h1>City Mail</h1>'
    . '<div class="kit-closed"><p>This page works from your own link: the one that opened after you paid. If you lost it, write to the support address on your payment receipt and we will send it again.</p><p><a class="btn" href="/city-mail/">See City Mail</a></p></div>'
    . '<div class="kit-open"><p class="lead">Make one letter, give it to your child, and come back with what your child wrote. The page remembers it in this browser, so use the same computer or tablet each time.</p>'
    . '<div class="lt-kids" hidden></div>'
    . '<div class="kit-set" hidden><div class="kit-names"><label>Your child\'s first name <input name="child" maxlength="24" autocomplete="off"></label><label>City name <input name="city" maxlength="32" autocomplete="off" placeholder="My City"></label>' . $mlPaper . '</div>' . kit_cities() . $mlLink . '</div>'
    . '<h2>Which letter?</h2><ol class="lt-six"></ol><p class="lt-hint" hidden></p>'
    . '<div class="lt-ask-box" hidden><h2 class="lt-ask-h"></h2><div class="lt-ask"></div></div>'
    . '<div class="lt-ps"><h2>A line from you <small>if you like</small></h2><div class="kit-names"><label>P.S. <input name="ps" maxlength="110" autocomplete="off" placeholder="For example: I would live next to the bakery!"></label><label>From <input name="from" maxlength="24" autocomplete="off" placeholder="Grandma"></label></div></div>'
    . '<div class="kit-pick"><h2>Your pages</h2></div><p class="kit-say" data-say aria-live="polite"></p><ol class="kit-parts lt-made"></ol><template class="lt-zoom">' . $mlZoom . '</template></div></section>'
    . '<div class="kit-bar kit-open"><div class="wrap kit-bar-in"><p class="kit-state" aria-live="polite"></p><button type="button" class="btn btn-quiet dt-next" hidden>Next letter</button><a class="btn btn-quiet kit-again" hidden target="_blank">Open to print</a><a class="btn btn-big kit-get" hidden>Save the PDF</a><button type="button" class="btn btn-big kit-make" disabled>Make this letter</button><progress max="1" value="0" hidden></progress></div></div>'
    . '<section class="wrap section narrow kit-open" aria-labelledby="tips-h"><h2 id="tips-h">Good to know</h2><ul class="plain-points">'
    . '<li>Print on one side. Fold the letter in half, and then in half again. Then it fits into the envelope.</li>'
    . '<li>Did your child have letter 1 on the free page? Its answers are here already, if it was in this browser. You can start with letter 2.</li>'
    . '<li>After letter 2, let your child build in City Builder before you make letter 3. It looks for what is new.</li>'
    . '<li>Letter 5 asks for a day. Choose it together, because letter 6 is the invitation.</li>'
    . '<li>You can make every letter again, with other answers.</li>'
    . '<li>City Mail is for your own family or the children you teach. Please don\'t share the PDFs online or pass on the address of this page.</li></ul>'
    . '<p>Something not working? Write to the support address on your payment receipt, and we will fix it.</p></section>'
    . kit_dialog(false) . '<!--kit-script--></div>',
]);

// ---------- Letter 1, free ----------
$mlExtras = game_extras('/play/city-mail/', 'Choose a city that you built, and type your first name. Somebody who lives there has written to you. Read the letter, answer the three questions, and a short note comes back. With the map you can find the house that the letter talks about. On the map, letters run from left to right, and numbers from top to bottom.',
  'Reading a letter, writing an answer, and finding a square on a map by its letter and number.', 'How it works');
page('/play/city-mail/', [
  'title' => 'City Mail: a letter from the city you built',
  'desc' => h('Somebody lives in the city you built, and has written you a letter. Open it, answer three questions, and print it with its envelope and map. Free, no sign-up.'),
  'og' => 'play-city-mail', 'ogAlt' => 'An envelope with a stamp and a postmark, addressed to the builder of a city.',
  'class' => 'play mail-page',
  'css' => ['kit', 'detective', 'citymail'], 'js' => $mlJs,
  'body' => '<section class="wrap lt" data-mail="play" data-src="' . $kitSrc . '" aria-label="City Mail">'
    . '<div class="lt-first"><div><h1>You\'ve got mail</h1><p class="lead">Somebody moved into the city you built. They have written you a letter, and they have three questions for you.</p>'
    . '<div data-js hidden><h2>Which city?</h2>' . kit_cities()
    . '<label class="dt-names">What is your first name? <small>It stays on this device.</small><input name="child" maxlength="24" autocomplete="off"></label>'
    . '<button type="button" class="btn btn-big lt-start">Look in the mailbox</button><p class="dt-say lt-say" role="alert" hidden></p></div>'
    . '<noscript><p class="setting-note">The letters need JavaScript. You can still explore every building from the <a href="/">home page</a>.</p></noscript></div>'
    . mail_picture('mailbox', 'An envelope with a stamp, and a letter with a photo of a house in the city.', 'class="lt-pic" fetchpriority="high"') . '</div>'
    . '<div class="lt-desk" tabindex="-1" hidden><div class="lt-stage"></div><div class="lt-after" hidden><p>Do you want the letter on real paper? You can print it with its envelope, the answer card and a map of your city.</p><p class="lt-go"><button type="button" class="btn btn-big lt-print-go">Print my letter</button><a class="btn btn-quiet" href="/play/city-builder/">Build in City Builder</a></p></div></div></section>'
    . (shop_open('city-mail') ? '<section class="band shop-promo" aria-labelledby="lt-shop-h"><div class="wrap">' . shop_mail_feature('lt-shop-h', 'play') . '</div></section>' : '')
    . $mlExtras,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['City Mail', '/play/city-mail/']]),
    learning('City Mail', 'A free letter to a child from somebody who lives in the city the child built, with three questions to answer and a map to read.', '/play/city-mail/', [['@type' => 'Thing', 'name' => 'Letter writing'], ['@type' => 'Thing', 'name' => 'Map reading']])],
]);

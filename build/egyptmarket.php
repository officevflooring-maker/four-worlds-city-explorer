<?php
// ---------- The Market Without Money (/egypt-market/): an ancient Egypt trading game for a class ----------
// The game is private: atlas-products egypt-market/. Its site.sh makes this page's pictures, the free price list
// (public/assets/free/egypt-prices-*.pdf, on /teachers/ancient-egypt-prices/) and egyptmarket.json (the goods, and what the computer saw).

$em = json_decode(file_get_contents(__DIR__ . '/egyptmarket.json'), true);
$emPic = function ($file, $alt, $class = '') {
  $f = "/assets/shop/$file.webp";
  if (!is_file(PUB . $f)) { fwrite(STDERR, "egyptmarket.php: public$f is missing (atlas-products: bash egypt-market/site.sh)\n"); exit(1); }
  [$w, $hh] = getimagesize(PUB . $f);
  return '<img' . ($class ? " class=\"$class\"" : '') . " src=\"$f\" width=\"$w\" height=\"$hh\" alt=\"" . h($alt) . '" loading="lazy" decoding="async">';
};
// ten little houses, the first $n of them with a full list
$emTen = fn($n) => '<span class="em-ten" aria-hidden="true">' . implode('', array_map(fn($i) => '<i' . ($i <= $n ? ' class="on"' : '') . '></i>', range(1, 10))) . '</span>';
$emGallery = shop_gallery(array_map(function ($p) { [$w, $hh] = getimagesize(PUB . "/assets/shop/$p[0].webp"); return ["/assets/shop/$p[0].webp", $w, $hh, $p[1], $p[2]]; }, [
  ['egypt-market-houses', 'House 1, the baker, with six cards of bread, and house 2, the oil maker, with eight small jars of oil. Each house has a list of what the family needs.', 'Two houses on a page'],
  ['egypt-market-prices', 'The price list: bread, onions, fish, a water jar, oil and wood are worth 1 deben, a linen tunic and a pig are worth 5.', 'The price list'],
  ['egypt-market-morning', 'A page of the guide: morning 2 with its minutes, the words to read aloud and two rules.', 'A morning in the guide'],
  ['egypt-market-ox', 'A poster with an ox: one strong ox, 120 deben.', 'The ox for 120 deben'],
  ['egypt-market-receipts', 'Two real receipts, for an ox and for a coffin, with lines to fill in.', 'Two real receipts'],
  ['egypt-market-shards', 'Two pieces of broken pottery to write on: I gave, I got, worth so many deben.', 'A shard for your best swap'],
]));

shop_page('egypt-market', [
  'title' => 'Ancient Egypt Trading Game for the Classroom',
  'desc' => 'A barter game for grades 3 to 7. Every student is a house in an Egyptian village without coins. First the swaps fail, then a price list goes up. 4 to 35 players.',
  'tag' => 'For teachers and homeschool groups · Ancient Egypt',
  'lead' => 'Your class is a village in ancient Egypt, where nobody has coins. On the first morning most families go home without what they need. Then a price list goes up, and the same goods find their way to almost every house.',
  'facts' => ['4 to 35 players', 'Two lessons of 45 minutes', 'Grades 3 to 7'],
  'perfect' => ['a unit on ancient Egypt', 'a first lesson on money', 'a homeschool co-op'],
  'css' => ['kit', 'egyptmarket'],
  'pic' => str_replace(' loading="lazy" decoding="async"', ' fetchpriority="high"', $emPic('egypt-market-fan', 'The guide of The Market Without Money with a house card, the price list, the poster of the ox and cards with bread, goats and sandals.')),
  'again' => shop_open('egypt-market') ? 'Open the market this week' : 'The Market Without Money is coming soon',
  'body' => '<section class="wrap section" aria-labelledby="how-h"><div class="sec-head"><h2 id="how-h">Three mornings at the market</h2><p>Each student is one house. The card says what the house brings, and what the family needs today.</p></div>'
    . '<ol class="em-days"><li><span class="em-n">Morning 1</span><h3>Take only what you need</h3><p>The baker wants a tunic. The weaver has two, but doesn\'t want bread.</p>' . $emTen(2) . '<p class="em-r"><b>On average 2 houses in 10, or fewer,</b> get everything on their list</p></li>'
    . '<li><span class="em-n">Morning 2</span><h3>Now every thing has a value</h3><p>The same goods, and a price list in deben of copper. You may take a sack of grain and swap it again.</p>' . $emTen(9) . '<p class="em-r"><b>9 houses in 10, or all of them,</b> get everything</p></li>'
    . '<li><span class="em-n">Morning 3</span><h3>The village buys an ox</h3><p>It is worth 120 deben. What will each house give? Then the class reads the receipt of an ox that was really sold like this.</p>' . $emPic('egypt-market-ox-small', 'A brown ox', 'em-ox') . '</li></ol>'
    . '<p class="em-note">The numbers come from a computer that played each morning ' . number_format($em['games']) . ' times with these cards, for every size of class. The share of full lists is an average. Your class will have its own.</p></section>'
    . '<section class="band" aria-labelledby="fits-h"><div class="wrap em-fits"><div>' . $emPic('egypt-market-four', 'Four house cards: the baker, the oil maker, the goat keeper and the weaver. Arrows show that what they bring is what the four of them need.') . '</div>'
    . '<div><h2 id="fits-h">The cards fit together</h2><p>In a trading game it is no fun to hold a card that nobody will ever need. So all 32 houses were worked out together.</p>'
    . '<ul class="em-ck"><li>Each four houses bring exactly what the same four need, so you can play with 4, 8, 12 and so on up to 32.</li><li>Every family needs as much as it brings. When both sides of a swap are worth the same, every list can be filled.</li><li>One, two or three students too many? They become the scribe, the crier, or the keeper of the baboon who catches unfair swaps.</li></ul></div></div></section>'
    . '<section class="wrap section" aria-labelledby="in-h"><div class="sec-head"><h2 id="in-h">What you print</h2><p>A guide of ' . $em['guide'] . ' pages with the words to read aloud, 32 houses in color and in gray, and ' . $em['pages'] . ' pages for the market.</p></div>' . $emGallery
    . '<div class="em-free"><div><h3>The price list is free</h3><p>See which prices we know from real notes, and try a swap with four students.</p></div><p><a class="btn btn-quiet" href="/teachers/ancient-egypt-prices/">What things cost in ancient Egypt <span aria-hidden="true">&rarr;</span></a></p></div></section>'
    . '<section class="band" aria-labelledby="real-h"><div class="wrap em-real"><div><h2 id="real-h">How we know the prices</h2><p>More than 3,000 years ago, the workers who made the tombs of the kings lived in a village called Deir el-Medina. They wrote notes on broken pots and flakes of stone: who bought what, and what was given for it.</p>'
    . '<p>Seven of the 13 prices in the game come from those notes. The other six are our guess, and the price list marks which is which.</p></div>'
    . '<div class="em-note2"><p>A coffin</p><ul><li><span>Copper</span><b>13½</b></li><li><span>1 pig</span><b>5</b></li><li><span>1 goat</span><b>3</b></li><li><span>1 smaller goat</span><b>2</b></li><li><span>2 logs of wood</span><b>2</b></li></ul><p class="em-sum"><span>Deben of copper</span><b>25½</b></p></div></div></section>'
    . '<section class="wrap section" aria-labelledby="fit-h"><div class="sec-head"><h2 id="fit-h">Is it for you?</h2></div><div class="kit-fit">'
    . '<div><h3>Yes, if</h3><ul><li>you want a lesson on ancient Egypt that your students will talk about at home</li><li>you teach what money is for, and want them to find it out themselves</li><li>you have at least four players, and room to walk around</li></ul></div>'
    . '<div class="kit-no"><h3>Something else fits better, if</h3><ul><li>you want to read about it first. <a href="/teachers/daily-life-in-ancient-egypt/">Daily life in ancient Egypt</a> is free.</li><li>you want a whole unit on cities. That is <a href="/city-unit/">The City Unit</a>, with ten lessons.</li><li>you have one or two children. Try the free <a href="/play/">games on the screen</a>, or a <a href="/game-night/">game night</a>.</li></ul></div></div></section>'
    . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['What do I have to prepare?', 'Print the pages, and bring scissors, tape and an envelope for each house. Each student cuts out one house, 3 to 9 pieces. For a class of 24 that is 42 sheets, and 24 of them are the two receipts and the shards to write on.'],
      ['How long does it take?', 'We plan two lessons of 45 minutes: two mornings at the market, then the ox, the receipts and the questions. For one lesson of 50 minutes, have the cards cut out before class and give the receipts and the shard as homework. These times are our estimate.'],
      ['Can we play it at home?', 'Yes, with four players, or with fewer when somebody plays two houses. With fewer than 20 players, every four houses buy a donkey on Morning 3 in place of the ox.'],
      ['What do students learn?', 'What barter is and why it is hard, what money does for us, and how we know about daily life so long ago. It supports economics and history in the C3 Framework. There is adding and comparing in every swap, and dividing when the class buys the ox.'],
      ['My printer is black and white.', 'There is a gray version of all 32 houses that uses less ink. The price list also works in black and white.'],
      ['Can I use it again next year?', 'Yes. You pay once and play it with every class you have. Keep the cut cards in envelopes, one for each house. A colleague buys their own.'],
      ['Is it part of a pack or the membership?', 'No, it is sold on its own. It isn\'t in the Classroom Set, The City Unit, the Everything Bundle or the membership.'],
    ]) . '</section>',
]);

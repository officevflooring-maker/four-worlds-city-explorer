<?php
// ---------- The shop: things for grown-ups to buy, made from the worlds of this site ----------
// /shop/ lists them; each has its own page: /life-rpg/ (an app, unlocked with a key), /city-builders/ (a print-and-play
// card game), /classroom-pack/ (a print-ready teaching pack) and /posters/ (posters to print, pay what you want, which
// is also how the Support page takes support). Prices are in config.php (SHOP); SHOP_VIA says whether the Buy
// buttons open Etsy or our own Stripe checkout (/buy/SLUG/, src/store.js), which hands the buyer a download page on
// this site. Either way this site has no accounts or cookies and never sees payment details. A product that can't
// be bought right now says "Coming soon". The pictures come from the products themselves (see the README).

$SHOP_INFO = [
  'life-rpg' => ['Life RPG', '/life-rpg/', 'An app for real-life goals', 'Turn real-life goals into quests, earn XP and grow your own city.', '/assets/life-rpg/phones-card.webp', 960, 540],
  'city-builders' => ['City Builders', '/city-builders/', 'A card game to print at home', 'Collect buildings from every world and build a city that has everything its people need.', '/assets/shop/city-builders-fan.webp', 1100, 513],
  // made on the buyer's own page from the buyer's own city (build/founderskit.php), so it is in no pack and not in the membership
  'founders-kit' => ['City Founder\'s Kit', '/founders-kit/', 'Made from your own city', 'Print the city your child built: a newspaper, play money, a street map, a paper model for the table and six more.', '/assets/shop/founders-kit-fan.webp', 1100, 697],
  // the clues are written from the buyer's own hiding places (build/treasurehunt.php)
  'treasure-hunt' => ['Seven Worlds Treasure Hunt', '/treasure-hunt/', 'Made from your own hiding places', 'A treasure hunt for a birthday. Type where the envelopes will hide, and the kit writes the clues: picture signs, codes, a castle and a map.', '/assets/shop/treasure-hunt-fan.webp', 1100, 697],
  // mystery cases in the buyer's own city (build/citydetective.php), and the pack with both of the family's kits
  'city-detective' => ['City Detective', '/city-detective/', 'Made from your own city', 'Mystery cases set in the city your child built, with your family\'s names on the cards. Three levels.', '/assets/shop/city-detective-fan.webp', 1100, 697],
  'city-mail' => ['City Mail', '/city-mail/', 'Made from your own city', 'Six letters to your child from the people who live in the city they built. Each one answers what your child wrote.', '/assets/shop/city-mail-fan.webp', 1100, 697],
  'family-city' => ['Family City Pack', '/family-city/', 'Two kits for your own city', 'The City Founder\'s Kit and City Detective in one payment: print your city, then solve mysteries in it.', '/assets/shop/family-city-fan.webp', 1100, 697],
  // ten lessons with everything to print for them: the Classroom Set, the kit below and a plan of its own (build/cityunit.php)
  'city-unit' => ['The City Unit', '/city-unit/', 'Ten lessons for your class', 'Ten lessons with everything to print, and the kit that makes an atlas of the cities your students build.', '/assets/shop/city-unit-fan.webp', 1100, 697],
  // a game with the cities of a class (build/tenyears.php), and the unit together with it (build/citycourse.php)
  'ten-years' => ['Ten Years Later', '/ten-years-later/', 'Played with your own class', 'Ten years go by in the cities your students built: a flood, a fire, a fair. The big screen checks every map, and at halftime they repair.', '/assets/shop/ten-years-fan.webp', 1100, 697],
  'city-course' => ['The City Course', '/city-course/', 'Fourteen lessons for your class', 'The City Unit and Ten Years Later in one payment: learn what a city needs, build one, print the atlas, then live through ten years in it.', '/assets/shop/city-course-fan.webp', 1100, 697],
  // a trading game for a class (build/egyptmarket.php)
  'egypt-market' => ['The Market Without Money', '/egypt-market/', 'A trading game for your class', 'Every student is a house in ancient Egypt, where nobody has coins. First the swaps fail. Then a price list goes up.', '/assets/shop/egypt-market-fan.webp', 1100, 697],
  // the same for a teacher's whole class (build/classatlas.php)
  'class-atlas' => ['Class Atlas Kit', '/class-atlas/', 'Made from your own class', 'Print the cities your students built: an atlas with a page for each of them, a wall map, awards, cards and worksheets.', '/assets/shop/class-atlas-fan.webp', 1100, 697],
  'classroom-pack' => ['Classroom Pack', '/classroom-pack/', 'A teaching pack to print', 'Fact cards, worksheets with answer keys and discussion cards, in one file.', '/assets/shop/classroom-pack-pages.webp', 1100, 697],
  'posters' => ['Poster Set', '/posters/', 'Posters to print', 'Every world, its places and the ten things every city needs, for your wall.', '/assets/shop/posters-fan.webp', 1100, 697],
  // the two packs (build/packs.php): several printables in one purchase
  'bundle' => ['Everything Bundle', '/bundle/', 'All 13 printables in one pack', 'Thirteen printables in one purchase: games, books, classroom packs, posters and a calendar.', '/assets/shop/bundle-fan.webp', 1100, 697],
  'game-night' => ['Family Game Night Pack', '/game-night/', 'Six games to print', 'A board game, two card games, a quiz, bingo and a memory game: six evenings around the table.', '/assets/shop/game-night-fan.webp', 1100, 697],
  'classroom-set' => ['Classroom Set', '/classroom-set/', 'Five classroom packs in one', 'Fact cards, worksheets, a word wall, bingo for 30, puzzles and posters for a unit on how cities work.', '/assets/shop/classroom-set-fan.webp', 1100, 697],
  'holiday-pack' => ['Family Holiday Pack', '/holiday-pack/', 'Five games, a storybook and a calendar', 'A gift to print: five family games, the Storybook and the 2027 Calendar in one pack.', '/assets/shop/holiday-pack-fan.webp', 1100, 697],
  // the games (their pages are in build/games.php) and the other printables (build/printables.php)
  'journey' => ['Journey Through the Worlds', '/journey/', 'A board game to print', 'Race through every world, ride shortcuts and answer questions about the places you pass.', '/assets/shop/journey-fan.webp', 1100, 697],
  'bingo' => ['City Bingo', '/bingo/', 'Picture bingo for a class', 'Read a clue, find the place, cover it. 30 different cards, so a whole class can play.', '/assets/shop/bingo-fan.webp', 1100, 697],
  'planners' => ['City Planners', '/planners/', 'A drawing game to print', 'Draw a city where every home is close to what people need.', '/assets/shop/planners-fan.webp', 1100, 697],
  'memory' => ['City Memory Match', '/memory/', 'A memory game to print', 'Turn over two cards and find the pair: 84 picture cards of places from seven worlds.', '/assets/shop/memory-fan.webp', 1100, 697],
  'dominoes' => ['City Dominoes', '/dominoes/', 'Dominoes to print', 'Two sets of picture dominoes in which the seven worlds take the place of the dots.', '/assets/shop/dominoes-fan.webp', 1100, 697],
  'trivia' => ['Atlas Trivia', '/trivia/', 'A family quiz game to print', '189 questions at three levels, so children and grown-ups play together.', '/assets/shop/trivia-fan.webp', 1100, 697],
  'wordwall' => ['Atlas Word Wall', '/wordwall/', 'Classroom vocabulary to print', '168 big word cards, a banner for every world and a glossary of 775 words.', '/assets/shop/wordwall-fan.webp', 1100, 697],
  'calendar' => ['2027 Calendar', '/calendar/', 'A wall calendar to print', 'A landmark from a different world every month, with room to write.', '/assets/shop/calendar-fan.webp', 1100, 697],
  'playset' => ['Build-a-City Play Set', '/playset/', 'A play set to print', 'A big play mat and 109 stand-up buildings, people and vehicles.', '/assets/shop/playset-fan.webp', 1100, 697],
  'activity' => ['Activity Book', '/activity/', 'An activity book to print', 'A crossword, a maze, a word scramble and a puzzle for every world.', '/assets/shop/activity-fan.webp', 1100, 697],
  'storybook' => ['Storybook', '/storybook/', 'A picture book to print', 'Seven stories, one from every world, with 63 full-page paintings to read aloud.', '/assets/shop/storybook-fan.webp', 1100, 697],
  'story-starters' => ['Story Starters', '/story-starters/', 'Writing prompts to print', '70 picture cards that start a story, a poem or a news report, ten from every world.', '/assets/shop/story-starters-fan.webp', 1100, 697],
];

// Packs: what is in each (the order they are listed in on the pack's page).
const SHOP_PACKS = [
  'bundle' => ['city-builders', 'journey', 'trivia', 'bingo', 'planners', 'memory', 'playset', 'activity', 'storybook', 'classroom-pack', 'wordwall', 'posters', 'calendar'],
  'game-night' => ['journey', 'city-builders', 'trivia', 'bingo', 'planners', 'memory'],
  'classroom-set' => ['classroom-pack', 'wordwall', 'bingo', 'activity', 'posters'],
  'holiday-pack' => ['city-builders', 'journey', 'trivia', 'memory', 'dominoes', 'storybook', 'calendar'],
  'city-course' => ['city-unit', 'ten-years'],   // its page is in citycourse.php
  'family-city' => ['founders-kit', 'city-detective'],   // two kits, which have no pages to count: its page is in detectivepages.php
];
// The kits, which print the buyer's own cities ('kit' in config.php), the unit and the pack that have them in it, and the trading game: what one payment covers.
// Not counted with the printables.
const SHOP_KITS = ['founders-kit' => 'Every city your family builds', 'treasure-hunt' => 'As many hunts as you like', 'city-detective' => 'Every city your family builds', 'family-city' => 'Every city your family builds', 'city-mail' => 'Every child in your family', 'class-atlas' => 'Every class you teach', 'city-unit' => 'Every class you teach', 'ten-years' => 'Every class you teach', 'city-course' => 'Every class you teach', 'egypt-market' => 'Every class you teach'];
// The free sampler (/free/, made by atlas-products packs.sh): one page from each of these, and what that page is.
const SHOP_SAMPLER = [
  'posters' => 'The Seven Worlds poster', 'calendar' => 'the January 2027 page', 'activity' => 'a maze', 'city-builders' => 'nine building cards',
  'trivia' => 'nine question cards', 'storybook' => 'a picture-book page', 'wordwall' => 'four word cards', 'classroom-pack' => 'six fact cards',
  'memory' => 'twelve picture cards', 'playset' => 'six stand-up buildings',
];
// What comes next after a free printable: a pack and a product that fit it (shown at the end of its page).
const SHOP_FREE_NEXT = [
  'dominoes' => ['More for the family table', 'If the dominoes were a hit, these are the next ones to print.', ['game-night', 'playset']],
  'story-starters' => ['More for your classroom', 'The places on the cards have fact cards, words for the wall and stories to read aloud.', ['classroom-set', 'storybook']],
];
// "More from the shop" at the end of each product page: four things that go with it, never the whole shop (that is /shop/).
// Packs a product is part of have their own place on its page ("Save with a pack"), so they aren't in its list.
const SHOP_MORE = [
  'bundle' => ['game-night', 'classroom-set', 'dominoes', 'story-starters'],
  'game-night' => ['playset', 'storybook', 'activity', 'classroom-set'],
  'classroom-set' => ['city-unit', 'egypt-market', 'class-atlas', 'storybook'],
  'holiday-pack' => ['playset', 'activity', 'posters', 'game-night'],
  'founders-kit' => ['treasure-hunt', 'playset', 'planners', 'city-builders'],
  'city-detective' => ['city-mail', 'treasure-hunt', 'game-night', 'playset'],
  'city-mail' => ['family-city', 'treasure-hunt', 'storybook', 'activity'],
  'family-city' => ['city-mail', 'treasure-hunt', 'playset', 'storybook'],
  'treasure-hunt' => ['city-detective', 'game-night', 'founders-kit', 'playset'],
  'class-atlas' => ['ten-years', 'city-unit', 'classroom-set', 'founders-kit'],
  'city-unit' => ['egypt-market', 'class-atlas', 'classroom-set', 'storybook'],
  'ten-years' => ['class-atlas', 'city-unit', 'egypt-market', 'classroom-set'],
  'city-course' => ['egypt-market', 'classroom-set', 'storybook', 'playset'],
  'egypt-market' => ['ten-years', 'city-unit', 'classroom-pack', 'posters'],
  'journey' => ['trivia', 'city-builders', 'playset', 'memory'],
  'city-builders' => ['planners', 'trivia', 'journey', 'playset'],
  'trivia' => ['journey', 'bingo', 'city-builders', 'storybook'],
  'bingo' => ['trivia', 'memory', 'activity', 'classroom-pack'],
  'planners' => ['founders-kit', 'city-builders', 'playset', 'journey'],
  'memory' => ['playset', 'journey', 'storybook', 'dominoes'],
  'playset' => ['founders-kit', 'memory', 'activity', 'storybook'],
  'activity' => ['playset', 'storybook', 'memory', 'bingo'],
  'storybook' => ['playset', 'activity', 'posters', 'memory'],
  'classroom-pack' => ['wordwall', 'activity', 'bingo', 'story-starters'],
  'wordwall' => ['classroom-pack', 'posters', 'bingo', 'story-starters'],
  'posters' => ['calendar', 'wordwall', 'playset', 'storybook'],
  'calendar' => ['posters', 'storybook', 'activity', 'playset'],
  'dominoes' => ['memory', 'journey', 'activity', 'storybook'],
  'story-starters' => ['wordwall', 'classroom-pack', 'activity', 'posters'],
];
// The facts line of every product page (players, ages, time), for the packs' pages. shop_page() fills it.
$SHOP_FACTS = [];

// A typo in config.php stops the build rather than a checkout.
if (!in_array(SHOP_VIA, ['etsy', 'stripe'], true)) { fwrite(STDERR, "config.php: SHOP_VIA must be 'etsy' or 'stripe'.\n"); exit(1); }
foreach (SHOP + STORE_ALSO as $slug => $p) {
  if (isset($p['etsy']) && !preg_match('~^\d{6,}$~', $p['etsy'])) {
    fwrite(STDERR, "config.php: the 'etsy' value for $slug isn't a listing number (the digits in the listing's address).\n");
    exit(1);
  }
  if (!preg_match('~^\$\d+(\.\d\d)?$~', $p['price']) || (isset($p['tax']) && !preg_match('~^txcd_\d{8}$~', $p['tax']))) {
    fwrite(STDERR, "config.php: $slug needs a 'price' like \$3.99, and a 'tax' like txcd_10503000 if it has one.\n");
    exit(1);
  }
}

// Where a product is sold right now (SHOP_VIA in config.php): its Etsy listing, or our Stripe checkout.
// An empty link means "Coming soon".
function shop_etsy() { return SHOP_VIA === 'etsy'; }
// A product the owner took off sale for now ('paused' in config.php): no link, no card in the shop, search or sitemap.
function shop_paused($slug) { return !empty(SHOP[$slug]['paused']); }
function shop_hidden_url($url) { global $SHOP_INFO; foreach ($SHOP_INFO as $s => $i) if ($i[1] === $url && shop_paused($s)) return true; return false; }
// A product that is free now ('free' in config.php): its page has download buttons in place of a Buy button.
function shop_free($slug) { return !empty(SHOP[$slug]['free']); }
function shop_free_file($slug, $size) { return "/assets/free/$slug-$size.pdf"; }
function shop_link($slug) {
  global $SHOP_INFO;
  if (shop_paused($slug)) return '';
  if (shop_free($slug)) return $SHOP_INFO[$slug][1];
  if (shop_etsy()) return empty(SHOP[$slug]['etsy']) ? '' : 'https://www.etsy.com/listing/' . SHOP[$slug]['etsy'];
  return "/buy/$slug/";
}
function shop_price($slug) { return h(shop_etsy() ? (SHOP[$slug]['etsy_price'] ?? SHOP[$slug]['price']) : SHOP[$slug]['price']); }
function shop_open($slug) { return shop_link($slug) !== ''; }
// pay what you want works only in our own store: on Etsy the price is fixed
function shop_from($slug) { return !shop_etsy() && !empty(SHOP[$slug]['from']); }
function shop_terms($slug) { return shop_free($slug) ? 'free' : (shop_from($slug) ? 'pay what you want, from ' . shop_price($slug) : shop_price($slug) . ', one time'); }
// The words for where buying happens, used wherever a page talks about paying.
function shop_where() { return shop_etsy() ? 'on Etsy, in our shop ' . ETSY_NAME : "on our secure checkout, run by Stripe"; }

// The buy button, or "Coming soon" until the product has its link. data-buy lets the site count clicks on it
// (public/js/site.js sends the product's name to our own server; nothing about the visitor is kept).
function shop_buy($slug) {
  global $SHOP_INFO;
  if (shop_paused($slug)) return '<p class="shop-soon">Not for sale right now</p>'
    . (empty(SHOP[$slug]['open']) ? '' : '<p class="small shop-note">Already bought it? <a href="' . h(SHOP[$slug]['open']) . '">Open Life RPG</a></p>');
  if (!shop_open($slug)) return '<p class="shop-soon">Coming soon · ' . shop_terms($slug) . '</p>';
  if (shop_free($slug)) {
    $out = '';
    foreach (['letter' => ['btn btn-big', 'US Letter'], 'a4' => ['btn btn-quiet', 'A4']] as $size => [$class, $paper]) {
      $f = shop_free_file($slug, $size);
      if (!is_file(PUB . $f)) { fwrite(STDERR, "shop: $slug is free, but public$f is missing (atlas-products: bash packs.sh)\n"); exit(1); }
      $out .= "<p><a class=\"$class\" href=\"$f\" download data-buy=\"free-$slug-$size\">Download free · $paper (" . number_format(filesize(PUB . $f) / 1048576, 1) . ' MB)</a></p>';
    }
    return $out . '<p class="small shop-note">No sign-up, no email. Yours to print for your home or classroom.</p>';
  }
  $name = ['bundle' => 'the bundle', 'classroom-set' => 'the set', 'city-unit' => 'the unit', 'city-course' => 'the course', 'ten-years' => 'the game', 'egypt-market' => 'the game'][$slug] ?? (isset(SHOP_PACKS[$slug]) ? 'the pack' : h($SHOP_INFO[$slug][0]));   // a pack's own name is too long for a button on a phone
  $price = (shop_from($slug) ? 'from ' : '') . shop_price($slug);
  $more = $slug === 'life-rpg' && !empty(SHOP[$slug]['open']) ? ' Already bought it? <a href="' . h(SHOP[$slug]['open']) . '">Open Life RPG</a>' : '';
  $note = shop_etsy() ? 'Opens our Etsy shop, ' . ETSY_NAME . '.' : 'Opens our secure checkout, run by Stripe.';
  $rel = shop_etsy() ? 'noopener' : 'nofollow';   // /buy/ starts a checkout: search engines shouldn't follow it
  return '<p><a class="btn btn-big shop-buy" href="' . h(shop_link($slug)) . "\" rel=\"$rel\" data-buy=\"$slug\">Buy $name · $price</a></p>"
    . "<p class=\"small shop-note\">$note$more</p>";
}
// A product with a page in the free sampler says so under its Buy button.
function shop_sample($slug) {
  return isset(SHOP_SAMPLER[$slug]) && !shop_free($slug) ? '<p class="small shop-sample"><a href="/free/">Try a page first</a>: the free sampler has ' . h(SHOP_SAMPLER[$slug]) . ' from it.</p>' : '';
}
// What a list of products costs when bought one by one, as a number.
function shop_total($slugs) { return array_sum(array_map(fn($s) => shop_free($s) ? 0 : (float) ltrim(html_entity_decode(shop_price($s)), '$'), $slugs)); }
// The packs a product is part of (only the ones on sale).
function shop_packs_in($slug) { return array_values(array_filter(array_keys(SHOP_PACKS), fn($p) => in_array($slug, SHOP_PACKS[$p], true) && shop_open($p))); }
function shop_packs_for($slug) {
  global $SHOP_INFO;
  $in = shop_packs_in($slug);
  if (!$in) return '';
  return '<section class="wrap section shop-packs" aria-labelledby="packs-h"><div class="sec-head"><h2 id="packs-h">Save with a pack</h2><p>' . h($SHOP_INFO[$slug][0])
    . ' also comes in ' . (count($in) > 1 ? 'these packs' : 'this pack') . ', for less than buying each thing one by one.</p></div>' . shop_cards('', $in) . '</section>';
}
// A small "from the shop" band at the end of the free pages (build.php's page() adds it): one or two things to print
// that fit the page. It shows only products that are on sale, so it never points at "Coming soon".
function shop_promo_for($path) {
  global $SHOP_INFO;
  $pick = null;
  if (preg_match('~^/worlds/[a-z]+/$~', $path)) $pick = ['posters', 'playset', 'city-builders'];
  elseif (preg_match('~^/worlds/[a-z]+/people/$~', $path)) $pick = ['playset', 'storybook', 'memory'];
  elseif (preg_match('~^/worlds/[a-z]+/story/$~', $path)) $pick = ['storybook', 'posters'];
  elseif (preg_match('~^/worlds/[a-z]+/[a-z0-9-]+/$~', $path)) {
    // every place has a fact card, and most have a game card: four pairs take turns, so neighboring pages differ
    $pairs = [['city-builders', 'classroom-pack'], ['memory', 'posters'], ['trivia', 'playset'], ['bingo', 'wordwall']];
    $pick = $pairs[crc32($path) % count($pairs)];
  }
  elseif (preg_match('~^/stories/~', $path)) $pick = ['storybook', 'story-starters'];
  elseif (preg_match('~^/tours/~', $path)) $pick = ['game-night', 'storybook'];
  elseif (str_starts_with($path, '/teachers/homeschool/')) $pick = ['classroom-set', 'bundle', 'classroom-pack'];
  elseif ($path === '/teachers/') $pick = null;   // the Teachers page has its own shop band
  elseif ($path === '/teachers/worksheets/') $pick = ['classroom-set', 'activity'];
  elseif (preg_match('~^/teachers/worksheets/~', $path)) $pick = null;   // a worksheet prints its whole page
  elseif ($path === '/teachers/glossary/') $pick = ['wordwall', 'classroom-set'];
  elseif ($path === '/teachers/question-bank/') $pick = ['classroom-pack', 'story-starters'];
  elseif (preg_match('~^/teachers/([a-z0-9-]+)/$~', $path, $m)) $pick = SHOP_FOR_GUIDE[$m[1]] ?? ['classroom-pack', 'wordwall'];
  elseif ($path === '/compare/') $pick = ['classroom-pack', 'posters'];
  elseif ($path === '/artwork/') $pick = ['posters', 'calendar'];
  if (!$pick) return '';
  $pick = array_slice(array_values(array_filter($pick, fn($s) => isset($SHOP_INFO[$s]) && shop_open($s))), 0, 2);
  if (!$pick) return '';
  return '<section class="band shop-promo" aria-labelledby="shop-promo-h"><div class="wrap"><div class="sec-head"><p class="tag">For grown-ups · From the shop</p>'
    . '<h2 id="shop-promo-h">Print it, play it, teach with it</h2><p>Made from these worlds, to print at home. Buying one helps keep this site free. <a href="/free/">Try the free sampler first</a>.</p></div>'
    . shop_cards('', $pick) . '</div></section>';
}
// The City Founder's Kit on the shop page and under City Builder: a picture, a line and its button. $from counts the clicks.
function shop_kit_feature($id, $from) {
  [$w, $hh] = getimagesize(PUB . '/assets/shop/founders-kit-fan.webp');
  return '<div class="kit-feature"><img src="/assets/shop/founders-kit-fan.webp" width="' . $w . '" height="' . $hh . '" alt="A paper model of a city on a table, with its newspaper, a street map, bank notes and cards around it." loading="lazy" decoding="async">'
    . '<div><p class="tag">Made from your own city</p><h' . ($from === 'builder' ? '3' : '2') . ' id="' . $id . '">City Founder\'s Kit</h' . ($from === 'builder' ? '3' : '2') . '><p>' . ($from === 'builder' ? 'Print the city your child just built.' : 'Build a city on this site for free, then print it.')
    . ' It becomes a newspaper with the founder on the front page, play money, a street map, a paper model for the table and six more things.</p>'
    . '<p class="kit-feature-go"><a class="btn btn-big" href="/founders-kit/" data-buy="free-' . $from . '-founders-kit">' . ($from === 'builder' ? 'See your city in print' : 'See the kit') . ' <span aria-hidden="true">&rarr;</span></a></p>'
    . '<p class="small">' . ucfirst(shop_terms('founders-kit')) . ', for every city your family builds.</p></div></div>';
}
// City Detective under its free game ('play') and under City Builder ('builder'): a picture, a line and its button.
function shop_case_feature($id, $from) {
  [$w, $hh] = getimagesize(PUB . '/assets/shop/city-detective-fan.webp');
  $play = $from === 'play';
  return '<div class="kit-feature"><img src="/assets/shop/city-detective-fan.webp" width="' . $w . '" height="' . $hh . '" alt="A street map, a newspaper about something missing, helper cards, a clue card and a detective badge." loading="lazy" decoding="async">'
    . '<div><p class="tag">For grown-ups · From the shop</p><h2 id="' . $id . '">More cases, on paper</h2><p>City Detective prints new cases for every city your family builds, at three levels. The names of your family are on the cards, and everybody sits around one map.</p>'
    . '<p class="kit-feature-go"><a class="btn btn-big" href="/city-detective/" data-buy="free-' . $from . '-city-detective">See a printed case <span aria-hidden="true">&rarr;</span></a></p>'
    . '<p class="small">' . ucfirst(shop_terms('city-detective')) . ', for as many cases as you like.</p></div></div>';
}
// The Class Atlas Kit in one row, for teachers: under City Builder's "For your class" ('builder'), and on the class map ('map').
function shop_atlas_row($from) {
  if (!shop_open('class-atlas')) return '';
  [$w, $hh] = getimagesize(PUB . '/assets/shop/class-atlas-fan.webp');
  return '<a class="atlas-row" href="/class-atlas/" data-buy="free-' . $from . '-class-atlas"><img src="/assets/shop/class-atlas-fan.webp" width="' . $w . '" height="' . $hh . '" alt="" loading="lazy" decoding="async">'
    . '<span class="ar-text"><strong>Print their cities as a book</strong><span>An atlas with a page for every student, a map for the wall and an award for each of them. Class Atlas Kit, ' . shop_terms('class-atlas') . '.</span></span><span class="btn btn-sm btn-quiet">See the kit <span aria-hidden="true">&rarr;</span></span></a>';
}
// Ten Years Later in the same places: its free year first.
function shop_years_row($from) {
  if (!shop_open('ten-years')) return '';
  [$w, $hh] = getimagesize(PUB . '/assets/shop/ten-years-fan.webp');
  return '<a class="atlas-row" href="/ten-years-later/#try" data-buy="free-' . $from . '-ten-years"><img src="/assets/shop/ten-years-fan.webp" width="' . $w . '" height="' . $hh . '" alt="" loading="lazy" decoding="async">'
    . '<span class="ar-text"><strong>The cities are built. Now the river rises</strong><span>Play one year on the big screen, free: it finds every home that gets wet, on every student’s map. Nine more years are in Ten Years Later, ' . shop_terms('ten-years') . '.</span></span><span class="btn btn-sm btn-quiet">Play the free year <span aria-hidden="true">&rarr;</span></span></a>';
}
// Under the City Builder, after "For your class" (owner, Dec 28, 2026): the City Founder's Kit (Dec 31, 2026), two games on paper, one line
// about the membership, and the free sampler. No email form here: students play on this page. The button to the one on /free/ shows only while EMAIL_LIST is on.
// data-buy counts the clicks as free-builder-... (src/worker.js gives them their name on the numbers page).
function shop_builder_row() {
  $pick = array_values(array_filter(['planners', 'city-builders'], fn($s) => shop_open($s)));
  if (!$pick) return '';
  $cards = preg_replace('~<a href="/([a-z-]+)/"~', '$0 data-buy="free-builder-$1"', shop_cards('', $pick));
  $member = '';
  if (members_open() && !array_diff($pick, members_offer()['slugs'])) {
    $o = members_offer();
    $member = '<p class="cb-member">Or get ' . (count($pick) > 1 ? 'both' : 'it') . ' and ' . ($o['all'] - count($pick)) . ' more packs for ' . $o['now'] . ', paid once, as a member of Every Stone Speaks, our Bible lesson site. '
      . '<a class="btn btn-sm btn-quiet" href="' . MEMBERS_URL . '/" referrerpolicy="unsafe-url" data-buy="free-builder-membership">See everything you get</a></p>';
  }
  return '<section class="band shop-promo cb-shop" aria-labelledby="cb-shop-h"><div class="wrap"><div class="sec-head"><p class="tag">For grown-ups · From the shop</p>'
    . '<h2 id="cb-shop-h">Your city on paper</h2><p>Things to print at home. Buying one helps keep this site free.</p></div>'
    . (shop_open('founders-kit') ? shop_kit_feature('cb-kit-h', 'builder') . '<h3 class="cb-more-h">City games to print</h3>' : '') . $cards . $member
    . '<div class="cb-free"><img src="/assets/shop/free-fan.webp" width="1100" height="697" alt="Three pages of the free sampler: the Seven Worlds poster between a page of game cards and a maze." loading="lazy" decoding="async">'
    . '<div><h3>Free sampler: ' . count(SHOP_SAMPLER) . ' pages to print</h3><p>A poster, a maze, game cards and classroom pages. No sign-up.</p>'
    . '<p class="cb-free-go"><a class="btn" href="/free/" data-buy="free-builder-sampler">Get the free pages</a>'
    . (EMAIL_LIST ? ' <a class="btn btn-quiet" href="/free/#join" data-buy="free-builder-email">New free pages by email</a>' : '') . '</p></div></div>'
    . '</div></section>';
}
// Which printables fit which teacher guide (the rest get the Classroom Pack and the Word Wall).
const SHOP_FOR_GUIDE = [
  'design-a-city-project' => ['city-unit', 'class-atlas'], 'what-does-a-city-need' => ['ten-years', 'city-unit'], 'city-builder-challenges' => ['ten-years', 'class-atlas'],
  'engineers-week-activities' => ['city-unit', 'class-atlas'],
  'urban-planning-for-students' => ['ten-years', 'city-unit'], 'sustainable-city-project-ideas' => ['planners', 'classroom-pack'],
  'fantasy-city-worldbuilding' => ['story-starters', 'planners'], 'discussion-questions-what-makes-a-good-city' => ['classroom-pack', 'story-starters'],
  'free-images-for-classroom' => ['posters', 'wordwall'], 'explore-your-town-scavenger-hunt' => ['bingo', 'activity'],
  'story-of-jesus-bible-lesson' => ['storybook', 'posters'],
  'daily-life-in-ancient-rome' => ['classroom-pack', 'trivia'], 'daily-life-in-ancient-egypt' => ['egypt-market', 'classroom-pack'], 'ancient-egypt-prices' => ['egypt-market', 'classroom-pack'], 'how-were-the-pyramids-built' => ['egypt-market', 'classroom-pack'],
  'daily-life-in-a-medieval-town' => ['classroom-pack', 'trivia'], 'medieval-market-day-lesson' => ['egypt-market', 'classroom-pack'],
  'ancient-rome-vs-modern-cities' => ['classroom-pack', 'posters'],
];
// The refund promise, on every product page (the shop page has the full list, #refunds).
function shop_refund() {
  $how = shop_etsy() ? 'Send us a message on Etsy.' : 'Write to the support address on your payment receipt.';
  return '<p class="small shop-refund">If something doesn\'t work, you get a full refund within 30 days. ' . $how . '</p>';
}

function shop_card($slug) {
  global $SHOP_INFO;
  [$name, $url, $kind, $line, $img, $w, $hh] = $SHOP_INFO[$slug];
  $state = shop_open($slug) ? ucfirst(shop_terms($slug)) : (shop_paused($slug) ? 'Not for sale right now' : 'Coming soon');
  return "<li class=\"shop-card shop-card-$slug\"><a href=\"$url\"><span class=\"shop-card-pic\"><img src=\"$img\" width=\"$w\" height=\"$hh\" alt=\"" . h("$name: " . lcfirst($kind)) . "\" loading=\"lazy\" decoding=\"async\"></span>"
    . '<span class="shop-card-text"><span class="shop-kind">' . h($kind) . '</span><span class="shop-name">' . h($name) . '</span>'
    . '<span class="shop-line">' . h($line) . "</span><span class=\"shop-state\">$state</span></span></a></li>";
}
function shop_cards($except = '', $only = null) {
  global $SHOP_INFO;
  $slugs = $only ?? array_keys($SHOP_INFO);
  $slugs = array_filter($slugs, fn($s) => $s !== $except && !shop_paused($s));
  // a shelf of up to five stands in one row on wide screens (--n columns), so no card is left alone
  $n = count($slugs) <= 5 ? ' style="--n:' . count($slugs) . '"' : '';
  return '<ul class="shop-cards"' . $n . '>' . implode('', array_map('shop_card', $slugs)) . '</ul>';
}

function shop_steps($steps) {
  $out = '';
  foreach ($steps as $i => [$title, $text]) $out .= '<li><span class="shop-step-n" aria-hidden="true">' . ($i + 1) . '</span><b>' . h($title) . '</b> ' . h($text) . '</li>';
  return "<ol class=\"shop-steps\">$out</ol>";
}
function shop_feats($feats) {
  $out = '';
  foreach ($feats as [$icon, $title, $text]) $out .= "<li><span class=\"shop-feat-icon\" aria-hidden=\"true\">$icon</span><b>" . h($title) . '</b><span>' . h($text) . '</span></li>';
  return "<ul class=\"shop-feats\">$out</ul>";
}
function shop_faq($faq) {
  $out = '';
  foreach ($faq as [$q, $a]) $out .= '<details><summary>' . h($q) . '</summary><p>' . $a . '</p></details>';
  return "<div class=\"shop-faq\">$out</div>";
}
// What is on which pages, so buyers know exactly what they get: [pages, what is there]
function shop_pages($rows, $total) {
  $out = '';
  foreach ($rows as [$p, $what]) $out .= '<li><span class="shop-pg">' . h($p) . '</span><span>' . $what . '</span></li>';
  return '<section class="wrap section narrow" aria-labelledby="pages-h"><h2 id="pages-h">Page by page</h2><p class="muted">' . h($total) . '</p><ol class="shop-pagelist">' . $out . '</ol></section>';
}
function shop_trust($slug) {
  $points = $slug === 'life-rpg' ? ['One payment, no subscription', 'Works offline', 'Up to 10 devices']
    : (isset(SHOP_KITS[$slug]) ? ['Ready right away', 'US Letter and A4', SHOP_KITS[$slug], '30-day refund'] : (shop_free($slug) ? ['Free', 'No sign-up', 'US Letter and A4', 'Print as often as you need'] : ['Instant download', 'US Letter and A4', 'Print as often as you need', '30-day refund']));
  return '<ul class="shop-trust">' . implode('', array_map(fn($p) => '<li>' . h($p) . '</li>', $points)) . '</ul>';
}
// Structured data for search engines: the product, with its price once it is on sale.
// Everything is a download, so delivery is free and instant; the refund policy is the shop page's (#refunds).
function shop_ld($slug, $desc) {
  global $SHOP_INFO;
  [$name, $url] = $SHOP_INFO[$slug];
  $ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $name, 'description' => $desc, 'url' => url($url),
    'image' => url('/assets/og/' . $slug . '.jpg'), 'brand' => ['@type' => 'Brand', 'name' => SITE_NAME]];
  if (shop_free($slug)) return $ld + ['offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD', 'availability' => 'https://schema.org/InStock', 'url' => url($url)]];
  $days = fn($n) => ['@type' => 'QuantitativeValue', 'minValue' => $n, 'maxValue' => $n, 'unitCode' => 'DAY'];
  if (shop_open($slug)) $ld['offers'] = ['@type' => 'Offer', 'price' => ltrim(SHOP[$slug]['price'], '$'), 'priceCurrency' => 'USD',
    'availability' => 'https://schema.org/InStock', 'url' => shop_etsy() ? shop_link($slug) : url($url),
    'shippingDetails' => ['@type' => 'OfferShippingDetails',
      'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => 0, 'currency' => 'USD'],
      'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'US'],
      'deliveryTime' => ['@type' => 'ShippingDeliveryTime', 'handlingTime' => $days(0), 'transitTime' => $days(0)]],
    'hasMerchantReturnPolicy' => ['@type' => 'MerchantReturnPolicy', 'applicableCountry' => 'US',
      'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow', 'merchantReturnDays' => 30,
      'returnFees' => 'https://schema.org/FreeReturn', 'refundType' => 'https://schema.org/FullRefund',
      'merchantReturnLink' => url('/shop/#refunds')]];
  return $ld;
}
function shop_gallery($pics) {
  $out = '';
  foreach ($pics as [$src, $w, $hh, $alt, $cap]) $out .= "<li><figure><img src=\"$src\" width=\"$w\" height=\"$hh\" alt=\"" . h($alt) . '" loading="lazy" decoding="async"><figcaption>' . h($cap) . '</figcaption></figure></li>';
  return "<ul class=\"shop-gallery\">$out</ul>";
}

// Every product page: a top band, then its own sections, the buy button again, and the other products.
function shop_page($slug, $o) {
  global $SHOP_INFO, $SHOP_FACTS;
  $SHOP_FACTS[$slug] = $o['facts'];
  [$name, $url] = $SHOP_INFO[$slug];
  $facts = implode('', array_map(fn($f) => '<li>' . h($f) . '</li>', $o['facts']));
  $buy = shop_buy($slug);
  $refund = shop_open($slug) && !shop_free($slug) ? shop_refund() : '';
  $sample = shop_sample($slug);
  $packs = shop_packs_for($slug);
  if (shop_free($slug) && isset(SHOP_FREE_NEXT[$slug])) {
    [$nextH, $nextLine, $next] = SHOP_FREE_NEXT[$slug];
    $packs = '<section class="wrap section shop-packs" aria-labelledby="packs-h"><div class="sec-head"><h2 id="packs-h">' . h($nextH) . '</h2><p>' . h($nextLine) . '</p></div>' . shop_cards('', $next) . '</section>';
  }
  $trust = shop_trust($slug);
  $try = empty($o['try']) ? '' : '<p class="shop-try"><a class="btn btn-quiet" href="' . $o['try'][0] . '">' . h($o['try'][1]) . ' <span aria-hidden="true">&darr;</span></a></p>';   // a part of it that works right on the page
  $perfect = empty($o['perfect']) ? '' : '<p class="shop-perfect">Perfect for ' . h(implode(', ', array_slice($o['perfect'], 0, -1)) . ' and ' . end($o['perfect'])) . '</p>';
  $top = $o['dark'] ?? false ? 'band band-dark shop-top shop-top-dark' : 'band shop-top';
  $more = shop_cards($slug, array_slice(array_values(array_filter(SHOP_MORE[$slug] ?? ['game-night', 'classroom-set', 'playset', 'posters'], 'shop_open')), 0, 4));
  page($url, [
    'title' => $o['title'],
    'desc' => h($o['desc']),
    'class' => "shop shop-$slug",
    'og' => $slug,
    'css' => $o['css'] ?? [], 'js' => $o['js'] ?? [],
    'noindex' => shop_paused($slug),
    'body' => <<<HTML
<section class="{$top}">
  <div class="wrap shop-top-inner">
    <div class="shop-intro">
      <p class="tag">{$o['tag']}</p>
      <h1>{$name}</h1>
      <p class="lead">{$o['lead']}</p>
      {$buy}{$try}
      {$trust}{$sample}
      <ul class="shop-facts">{$facts}</ul>{$perfect}
    </div>
    <div class="shop-top-pic">{$o['pic']}</div>
  </div>
</section>
{$o['body']}
<section class="band shop-again" aria-labelledby="again-h">
  <div class="wrap shop-again-inner">
    <h2 id="again-h">{$o['again']}</h2>
    {$buy}
    {$refund}
  </div>
</section>
{$packs}
<section class="wrap section" aria-labelledby="more-h">
  <div class="sec-head"><h2 id="more-h">More from the shop</h2></div>
  {$more}
  <p class="shop-home-more"><a class="btn btn-quiet" href="/shop/">See the whole shop</a></p>
</section>
HTML,
    'ld' => [crumbs([['Home', '/'], ['Shop', '/shop/'], [$name, $url]]), shop_ld($slug, $o['desc'])],
  ]);
}

// the print-and-play games and the other printables
require __DIR__ . '/games.php';
require __DIR__ . '/printables.php';

/* ---------- Life RPG ---------- */
// Screenshots from the game (its dev/shots.sh), at the shape of most phone screens.
$lrpgShots = shop_gallery(array_map(function ($s) {
  [$w, $hh] = getimagesize(PUB . "/assets/life-rpg/$s[0].webp");
  return ["/assets/life-rpg/$s[0].webp", $w, $hh, $s[1], $s[2]];
}, [
  ['today', 'The Today screen: level 7, an 18-day streak and three quests for the day.', "Today's quests"],
  ['hero', 'The Hero screen: a painted hero in a Roman toga, the next unlock and progress in seven skills.', 'Your hero and skills'],
  ['chests', 'The Chests screen: 42 keys, a common, a gold and an emerald chest to open, and 5 of 22 treasures found.', 'Keys and chests'],
  ['wins', 'The Wins screen: records like quests done and the best streak, quest levels and badges.', 'Records and badges'],
  ['bosses', 'Boss battles: big tasks you have been putting off, each with a large XP reward.', 'Boss battles'],
  ['rewards', 'Rewards bought with XP: a movie night, new headphones and a weekend trip.', 'Your own rewards'],
]));
// The heroes (tools/copy-heroes.sh): all twelve in everyday clothes, then hero 4 dressed for five of the worlds.
$heroPic = function ($file, $alt) {
  [$w, $h] = getimagesize(PUB . "/assets/life-rpg/heroes/$file.webp");
  return '<img src="/assets/life-rpg/heroes/' . $file . '.webp" width="' . $w . '" height="' . $h . '" alt="' . h($alt) . '" loading="lazy" decoding="async">';
};
// Each hero's place is as wide as its picture (--w), so all twelve stand the same height: in equal places a wide
// pose, like the man in the polo shirt, came out shorter. On phones they break into two rows of six.
$lrpgHeroes = '';
foreach (['Boy in a blue hoodie', 'Girl in a yellow T-shirt', 'Boy in a green T-shirt', 'Girl in a red jacket', 'Teen boy in a gray hoodie',
  'Teen girl with a red ponytail', 'Teen boy with round glasses', 'Teen girl with long braids', 'Dad in a flannel shirt',
  'Mom in a coral blouse', 'Man in a navy polo shirt', 'Grandma in a green cardigan'] as $n => $alt) {
  $file = sprintf('h%02d_casual', $n + 1);
  [$hw, $hh] = getimagesize(PUB . "/assets/life-rpg/heroes/$file.webp");
  $lrpgHeroes .= ($n === 6 ? '<li class="break" aria-hidden="true"></li>' : '') . '<li style="--w:' . round(1000 * $hw / $hh) . '">' . $heroPic($file, $alt) . '</li>';
}
$lrpgOutfits = '';
foreach (['modern' => ['casual', 'In everyday clothes'], 'roman' => ['toga', 'In a tunic and toga'], 'egypt' => ['egypt', 'In a linen dress and a wide collar'],
  'future' => ['space', 'In a space suit'], 'heaven' => ['heaven', 'In a white robe']] as $w => [$o, $alt]) {
  $lrpgOutfits .= "<li class=\"world-$w\">" . $heroPic("h04_$o", $alt) . '<span>' . h($WORLDS[$w]['name']) . '</span></li>';
}
// The pets (tools/copy-pets.sh): a puppy growing up, then all six grown.
$petPic = function ($k, $age, $alt) {
  [$w, $h] = getimagesize(PUB . "/assets/pets/$k-$age-256.webp");
  return '<img src="/assets/pets/' . $k . '-' . $age . '-256.webp" width="' . $w . '" height="' . $h . '" alt="' . h($alt) . '" loading="lazy" decoding="async">';
};
$lrpgGrow = '';
foreach (['baby' => 'Baby', 'young' => 'Young', 'grown' => 'Grown'] as $age => $label) {
  $lrpgGrow .= '<li>' . $petPic('dog', $age, "$label puppy") . '<span>' . $label . '</span></li>';
}
$lrpgPets = '';
foreach (PETS as $k => $name) $lrpgPets .= '<li>' . $petPic($k, 'grown', "Grown $name") . '<span>' . h($name) . '</span></li>';
// The ultra rare pets, won from the rare chest (not in PETS, which the passport pet uses too).
$lrpgRare = '';
foreach (['eagle' => 'Golden eagle', 'leopard' => 'Snow leopard', 'peacock' => 'Peacock'] as $k => $name) $lrpgRare .= '<li>' . $petPic($k, 'grown', "Grown $name") . '<span>' . h($name) . '</span></li>';
$lrpgWorlds = '';
foreach (WORLD_ORDER as $w) {
  $lrpgWorlds .= "<li class=\"world-$w\"><img src=\"/assets/life-rpg/city-$w-wide.webp\" width=\"520\" height=\"300\" alt=\"" . h($WORLDS[$w]['name']) . ' in Life RPG" loading="lazy" decoding="async"><span>' . h($WORLDS[$w]['name']) . '</span></li>';
}
$lrpgOpen = shop_open('life-rpg');
// Owner, Dec 5, 2026: one game, Good & Faithful; this old Life RPG page is no longer built (/life-rpg/ goes there, public/_redirects).
if (!shop_paused('life-rpg')) shop_page('life-rpg', [
  'title' => 'Life RPG: turn real-life goals into quests',
  'desc' => 'Life RPG is a game for grown-ups and teens: finish real-life quests to earn XP, level up and grow your own city in one of seven worlds. One payment, no subscription.',
  'tag' => 'For grown-ups and teens',
  'lead' => 'Turn real-life goals into quests. Finish them to earn XP, level up and grow your own city.',
  'facts' => ['No subscription', 'No ads', 'No account', 'Works offline'],
  'perfect' => ['building habits', 'family goals', 'teens with big plans'],
  'dark' => true,
  'pic' => '<img src="/assets/life-rpg/phones.webp" width="' . implode('" height="', array_slice(getimagesize(PUB . '/assets/life-rpg/phones.webp'), 0, 2))
    . '" alt="Life RPG on three phones: a hero with seven skills, today\'s quests and a Roman city, with two of the game\'s heroes.">',
  'again' => $lrpgOpen ? 'Start your first quest today' : (shop_paused('life-rpg') ? 'Life RPG is not for sale right now' : 'Life RPG is coming soon'),
  'body' => '<section class="wrap section" aria-labelledby="how-h"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps([
      ['Pick today\'s quests.', 'A workout, homework, reading, chores or a step toward a bigger goal.'],
      ['Do them, then tap.', 'Each quest you finish earns XP. Levels, skills and badges follow.'],
      ['Watch your city grow.', 'Every quest builds part of your city, and milestones add landmarks.'],
    ]) . '</section>'
    . "<section class=\"wrap section\" aria-label=\"Screenshots\">$lrpgShots</section>"
    . '<section class="band" aria-labelledby="inc-h"><div class="wrap"><div class="sec-head"><h2 id="inc-h">Everything that comes with it</h2></div>'
    . shop_feats([
      ['⚔️', 'Daily quests', 'Pick three to five a day. A daily chest rewards coming back.'],
      ['⭐', 'Levels and XP', 'Quests level up the more you do them, and pay more.'],
      ['🗝️', 'Keys and chests', 'Every quest earns a key. Open chests for bonus XP and treasures to collect.'],
      ['👹', 'Boss battles', 'One hard thing you\'ve been putting off, with a big reward.'],
      ['🌳', 'Seven skill trees', 'Skills, badges and titles, unlocked only by real progress.'],
      ['🧭', 'Plan my day', 'Suggestions for what to do next, from your own 90-day priorities.'],
      ['🎁', 'Your own rewards', 'Set real treats and spend XP on them.'],
      ['👨‍👩‍👧', 'Family scoreboard', 'Several players can share one device, with weekly leaderboards.'],
      ['💾', 'Yours to keep', 'Save a backup file whenever you like, and move it to a new device.'],
    ]) . '</div></section>'
    . '<section class="wrap section" aria-labelledby="heroes-h"><div class="sec-head"><h2 id="heroes-h">Pick your hero</h2><p>Twelve painted heroes, from kids to grandparents. Gear you earn, like a cape or a crown, shows on your hero.</p></div>'
    . "<ul class=\"lrpg-heroes\">$lrpgHeroes</ul><h3 class=\"lrpg-outfits-h\">Dressed for each world</h3><ul class=\"lrpg-outfits\">$lrpgOutfits</ul></section>"
    . '<section class="wrap section" aria-labelledby="pets-h"><div class="sec-head"><h2 id="pets-h">Adopt a pet</h2><p>A puppy, kitten, lamb, pony, robo pup or desert fox. It starts as a baby, grows up as you finish quests and lives in your city. It never gets sick or sad: after two quiet days it just naps until your next quest. With luck, the rare chest brings one of three ultra rare pets: a golden eagle, a snow leopard or a peacock.</p></div>'
    . "<ul class=\"lrpg-grow\">$lrpgGrow</ul><h3 class=\"lrpg-outfits-h\">All six, grown up</h3><ul class=\"lrpg-pets\">$lrpgPets</ul><h3 class=\"lrpg-outfits-h\">Ultra rare, from the rare chest</h3><ul class=\"lrpg-pets lrpg-rare\">$lrpgRare</ul></section>"
    . "<section class=\"wrap section\" aria-labelledby=\"worlds-h\"><div class=\"sec-head\"><h2 id=\"worlds-h\">Build in one of seven worlds</h2><p>All seven worlds on this site. Switch any time without losing progress.</p></div><ul class=\"shop-worlds\">$lrpgWorlds</ul></section>"
    . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['Is it a subscription?', 'No. You pay ' . shop_price('life-rpg') . ' once, and it\'s yours. There are no ads and nothing else to buy.'],
      ['What do I need?', 'A phone, tablet or computer with an up-to-date web browser. You can add Life RPG to your home screen, where it opens like an app.'],
      ['Do I need an account?', 'No. ' . (shop_etsy() ? 'Your receipt email has a key.' : 'Right after paying, your download page shows your key.') . ' Type it in once on each device you play on, up to 10 devices.'],
      ['Where is my progress saved?', 'On your device, not on a server, so it stays private. Save a backup file now and then, and open it on another device to carry on there.'],
      ['Does it work without the internet?', 'Yes, once it has opened. Only unlocking a new device needs a connection.'],
      ['Can I change the quests?', 'Yes. Every quest, reward and stat can be changed. The starter quests cover work, family, health, money, learning and faith; remove any you don\'t want. There is a teen starter pack with school, chores and sports.'],
      ['Can kids play?', 'Yes, with a grown-up. A grown-up buys it, and several players can share one device.'],
    ]) . '</section>',
]);

/* ---------- City Builders ---------- */
shop_page('city-builders', [
  'title' => 'City Builders: a card game about what every city needs',
  'desc' => 'A print-and-play card game for 2 to 4 players, ages 8 and up: collect buildings from ancient Egypt to a city in the clouds, and give your city all it needs.',
  'tag' => 'Print at home · For families and classrooms',
  'lead' => 'Collect buildings from seven worlds, from ancient Egypt to a city in the clouds, and be the first to build a city with water, homes, food and the seven other things people need.',
  'facts' => ['2 to 4 players', 'Ages 8 and up', 'About 20 minutes', 'PDF in Letter and A4'],
  'perfect' => ['family game night', 'classrooms', 'learning what cities need'],
  'pic' => '<img src="/assets/shop/city-builders-fan.webp" width="1100" height="513" alt="Five City Builders cards: an aqueduct, a treetop village, a challenge card, a public library and a greenhouse dome.">',
  'again' => shop_open('city-builders') ? 'Print it tonight, play it tomorrow' : 'City Builders is coming soon',
  'body' => '<section class="wrap section" aria-labelledby="how-h"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps([
      ['Download.', 'You get the PDF right after paying, in US Letter and A4 sizes.'],
      ['Print and cut.', 'Thick paper makes sturdier cards, but any paper works.'],
      ['Play.', 'Take a card, build a card, and race to meet all ten needs.'],
    ]) . '</section>'
    . '<section class="wrap section" aria-label="Pages from the game">'
    . shop_gallery([
      ['/assets/shop/city-builders-p3.webp', 520, 673, 'A page of nine building cards from Ancient Egypt, ready to cut out.', 'Nine cards to a page'],
      ['/assets/shop/city-builders-p1.webp', 520, 673, 'The first page of the rules, with an example card.', 'Two pages of rules'],
    ]) . '</section>'
    . '<section class="band" aria-labelledby="inc-h"><div class="wrap"><div class="sec-head"><h2 id="inc-h">What\'s inside</h2></div>'
    . shop_feats([
      ['🏛️', '187 building cards', 'From all seven worlds. Each shows the needs it meets and what it does.'],
      ['🎯', '9 challenge cards', 'Secret goals for bonus points, like a Roman town or a Mars base.'],
      ['🃏', 'Helper cards and card backs', 'A turn summary, the ten needs, and backs for two-sided printing.'],
      ['👶', 'Ways to play', 'An open-hand game for younger players, a short game, and a class version for teams.'],
      ['💬', 'Talk about it', 'Questions for after the game: which need was hardest to meet, and why?'],
      ['🖨️', 'Print as often as you like', 'For your home or your classroom.'],
    ]) . '</div></section>'
    . shop_pages([
      ['1 and 2', 'Rules: setup, turns, scoring, other ways to play and questions to talk about'],
      ['3 to 23', '187 building cards, nine to a page, world by world, and 2 helper cards'],
      ['24', '9 challenge cards'],
      ['25', 'Card backs, for printing on both sides'],
    ], 'A PDF of 25 pages, in US Letter and A4.') . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['What do I get?', 'A PDF of 25 pages to download right away: rules, 22 pages of cards and a page of card backs, in both US Letter and A4.'],
      ['Do I need special paper?', 'No. Card stock makes sturdier cards, but plain paper works too. Card sleeves from any game shop make them last even longer.'],
      ['Is it educational?', 'Yes. Every card says which need a building meets and what it does, and the game is built around the big idea of this site: every city has to give its people the same ten things.'],
      ['Can I print more copies?', 'Yes, for your own home or classroom. Please don\'t share the file online.'],
      ['Can younger kids play?', 'Yes. With hands face up and no challenge cards, it works from about age 6 with a grown-up.'],
    ]) . '</section>',
]);

/* ---------- Classroom Pack ---------- */
shop_page('classroom-pack', [
  'title' => 'Classroom Pack: how cities work, ready to print',
  'desc' => 'A print-ready teaching pack from The Atlas of Cities: fact cards for 267 places, 18 worksheets with answer keys, the ten needs of a city and 105 discussion cards.',
  'tag' => 'Print at home · For teachers and homeschool',
  'lead' => 'Everything for teaching how cities work, in one file: fact cards for every place, the worksheets with their answer keys, and questions that get a class talking.',
  'facts' => ['95 pages', 'Grades 2 to 9', 'PDF in Letter and A4'],
  'perfect' => ['teachers', 'homeschool', 'substitute plans', 'grades 2 to 9'],
  'pic' => '<img src="/assets/shop/classroom-pack-pages.webp" width="1100" height="697" alt="Three pages of the Classroom Pack: the cover, the ten needs of a city and a page of fact cards.">',
  'again' => shop_open('classroom-pack') ? 'Everything for your next unit, in one file' : 'The Classroom Pack is coming soon',
  'body' => '<section class="wrap section" aria-labelledby="how-h"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps([
      ['Download.', 'You get the PDF right after paying, in US Letter and A4 sizes.'],
      ['Print what you need.', 'Every section starts on its own page, so you can print one part at a time.'],
      ['Teach.', 'Use the fact cards for stations and sorting, the worksheets for practice, and a discussion card to start each day.'],
    ]) . '</section>'
    . '<section class="wrap section" aria-label="Pages from the pack">'
    . shop_gallery([
      ['/assets/shop/classroom-pack-p3.webp', 520, 673, 'The ten needs of a city, with an example from each world.', 'The ten needs'],
      ['/assets/shop/classroom-pack-p5.webp', 520, 673, 'A page of six fact cards, each with a picture, what the place does and a question.', 'Fact cards'],
      ['/assets/shop/classroom-pack-p78.webp', 520, 673, 'A worksheet comparing how the seven cities meet their needs.', 'Worksheets and keys'],
      ['/assets/shop/classroom-pack-p85.webp', 520, 673, 'A page of ten discussion cards.', 'Discussion cards'],
    ]) . '</section>'
    . '<section class="band" aria-labelledby="inc-h"><div class="wrap"><div class="sec-head"><h2 id="inc-h">What\'s inside</h2></div>'
    . shop_feats([
      ['🗂️', '267 fact cards', 'Every place, vehicle and green space: a picture, what it does, the needs it meets and a question.'],
      ['📝', '18 worksheets', 'Vocabulary and a word search for every world, matching, a comparison chart and a city plan, each followed by its answer key.'],
      ['🏙️', 'The ten needs', 'Two pages that compare how each world gives its people water, homes, food and more.'],
      ['💬', '105 discussion cards', 'Questions for warm-ups, exit tickets and journals, 15 from each world.'],
      ['💡', 'Ideas for using it', 'Stations, sorting, a design-a-city project and a question of the day.'],
      ['🖨️', 'Ready to print', 'Each section starts on its own page, with page numbers and a contents page.'],
    ]) . '</div></section>'
    . shop_pages([
      ['1 and 2', 'Cover, contents and ideas for using the pack'],
      ['3 and 4', 'Ten things every city needs, compared across the seven worlds'],
      ['5 to 49', '267 fact cards, six to a page'],
      ['50 to 84', '18 worksheets, each followed by its answer key'],
      ['85 to 95', '105 discussion cards, ten to a page'],
    ], 'A PDF of 95 pages, in US Letter and A4.') . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['Aren\'t the worksheets free on this site?', 'Yes, and they stay free. The pack puts them in one file with the fact cards, the ten needs pages and the discussion cards, so a whole unit is ready to print.'],
      ['What grades is it for?', 'Grades 2 to 9. The fact cards and discussion cards work across those grades; each worksheet notes its grades on <a href="/teachers/worksheets/">the worksheets page</a>.'],
      ['Can I copy it for my students?', 'Yes, as many copies as your class needs. One purchase is for one teacher\'s classroom or one home; please don\'t share the file online.'],
      ['What do I get?', 'A PDF of 95 pages to download right away, in both US Letter and A4.'],
    ]) . '</section>',
]);

/* ---------- Poster Set (pay what you want: also the Support page's button) ---------- */
shop_page('posters', [
  'title' => 'Poster Set: every world for your wall',
  'desc' => 'Nine posters to print from The Atlas of Cities: all seven worlds together, twelve places from each, and the ten things every city needs.' . (shop_from('posters') ? ' Pay what you want, from ' . shop_price('posters') . '.' : ''),
  'tag' => 'Print at home · Supports this site',
  'lead' => shop_from('posters') ? 'Nine posters for a classroom or bedroom wall. You choose the price, and it helps keep The Atlas of Cities free.' : 'Nine posters for a classroom or bedroom wall. Buying them helps keep The Atlas of Cities free.',
  'facts' => ['9 posters', 'PDF in Letter and A4'],
  'perfect' => ['classroom walls', 'bedrooms', 'supporting this site'],
  'pic' => '<img src="/assets/shop/posters-fan.webp" width="1100" height="697" alt="Three posters: Ancient Egypt, the seven worlds and the Heavenly City.">',
  'again' => shop_open('posters') ? 'Put every world on your wall' : 'The Poster Set is coming soon',
  'body' => '<section class="wrap section" aria-labelledby="how-h"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps(array_merge(shop_from('posters') ? [['Choose your price.', 'Pay ' . shop_price('posters') . ' or more. Anything above that helps the site grow.']] : [], [
      ['Download.', 'You get the PDF right after paying, in US Letter and A4 sizes.'],
      ['Print and hang.', 'Any printer works. Matte photo paper or card stock looks best.'],
    ], shop_from('posters') ? [] : [['Enjoy.', 'Nine posters for a wall, a hallway or a unit on cities.']])) . '</section>'
    . '<section class="wrap section" aria-label="Posters in the set">'
    . shop_gallery([
      ['/assets/shop/posters-p2.webp', 520, 673, 'A poster of twelve places in Ancient Egypt, from the pyramid to a Nile sailing boat, above a desert landscape.', 'Twelve places from each world'],
      ['/assets/shop/posters-p9.webp', 520, 673, 'A chart of the ten things every city needs, with an example from each world.', 'Ten things every city needs'],
      ['/assets/shop/posters-p1.webp', 520, 673, 'A poster of the seven worlds, with a landmark from each: a pyramid, an amphitheater, a royal castle, a skyscraper, a great tree hall, a spaceport and a palace of light.', 'The seven worlds'],
    ]) . '</section>'
    . '<section class="band" aria-labelledby="inc-h"><div class="wrap"><div class="sec-head"><h2 id="inc-h">What\'s inside</h2></div>'
    . shop_feats([
      ['🗺️', 'The Seven Worlds', 'One landmark from each world, from long, long ago to maybe one day.'],
      ['🏺', 'Ancient Egypt', 'The pyramid, the Great Sphinx, a Nile sailing boat and nine more.'],
      ['🏛️', 'Ancient Rome', 'The aqueduct, the Pantheon, a chariot and nine more.'],
      ['🏰', 'Medieval Kingdom', 'A royal castle, a windmill, a covered wagon and nine more.'],
      ['🏙️', 'Modern Town', 'A skyscraper, a stadium, a taxi and nine more.'],
      ['🌳', 'Green World', 'A great tree hall, a mushroom cottage and ten more.'],
      ['🚀', 'Robotic Future', 'A spaceport, a launch pad, a hover car and nine more.'],
      ['✨', 'Heavenly City', 'A pearl gate, a tree of life, a swan boat and nine more.'],
      ['💧', 'Ten things every city needs', 'A chart with an example of each need from every world.'],
    ]) . '</div></section>'
    . shop_pages([
      ['1', 'The Seven Worlds: a landmark from each world'],
      ['2 to 8', 'Twelve places from each world: Ancient Egypt, Ancient Rome, Medieval Kingdom, Modern Town, Green World, Robotic Future and the Heavenly City'],
      ['9', 'Ten things every city needs: a chart with an example from every world'],
    ], 'A PDF of 9 posters, in US Letter and A4.') . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['What do I get?', 'A PDF of 9 posters to download right away, in both US Letter and A4.'],
      ['Where does the money go?', 'Into keeping The Atlas of Cities free, with no ads: hosting, new worlds and fact-checking.'],
      ['Can I print them bigger?', 'Yes. Print the A4 file on A3 paper, or choose "Fit to page" to print on 11 x 17.'],
      ['Can I print more copies?', 'Yes, for your own home or classroom. Please don\'t share the file online.'],
    ]) . '</section>',
]);

require __DIR__ . '/packs.php';      // the two packs and the free sampler

/* ---------- the shop page: products on shelves by who they are for ---------- */
// [heading, line, products]; a product not on a shelf is left off the shop page, so add new ones here
$SHOP_SHELVES = [
  ['Made just for you', 'You type the names and the places, and the pages come out different for every family.', ['city-mail', 'city-detective', 'family-city', 'treasure-hunt']],
  ['Packs', 'Several printables in one purchase, for less than buying each one.', ['bundle', 'game-night', 'classroom-set', 'holiday-pack']],
  ['Games to print', 'Board, card and party games for families and classrooms. Print them tonight, play them tomorrow.', ['journey', 'city-builders', 'trivia', 'bingo', 'planners']],
  ['For young builders', 'For ages 3 to 10: build a city on the table, match pictures, read a story or puzzle through seven worlds.', ['playset', 'activity', 'storybook', 'memory']],
  ['For the classroom', 'Lessons, two games for the whole class and everything for a unit on how cities work.', ['city-unit', 'ten-years', 'city-course', 'class-atlas', 'egypt-market', 'classroom-pack', 'wordwall']],
  ['For your wall', 'Posters and a calendar from the seven worlds. The posters are how you can support this site.', ['posters', 'calendar']],
  ['Free, the whole thing', 'Two complete printables, free to download. No sign-up. The <a href="/free/">free sampler</a> has ten more pages.', ['dominoes', 'story-starters']],
  ['For grown-ups and teens', 'An app that turns real-life goals into quests.', ['life-rpg']],
];
$shelves = $jump = '';
foreach ($SHOP_SHELVES as $i => [$head, $line, $slugs]) {
  $slugs = array_values(array_filter($slugs, fn($s) => isset($SHOP_INFO[$s]) && !shop_paused($s)));
  if (!$slugs) continue;
  $id = 'shelf-' . ($i + 1);
  $jump .= '<li><a href="#' . $id . '">' . h($head) . '</a></li>';
  $shelves .= '<section class="wrap section shop-shelf" aria-labelledby="' . $id . '"><div class="sec-head"><h2 id="' . $id . '">' . h($head) . '</h2><p>' . (str_contains($line, '<a ') ? $line : h($line)) . '</p></div>' . shop_cards('', $slugs) . '</section>';
}
// The City Founder's Kit has a place of its own at the top: it is the one thing here made from the visitor's own city.
$kitFeature = !shop_open('founders-kit') ? '' : '<section class="wrap section shop-shelf" aria-labelledby="kit-f">' . shop_kit_feature('kit-f', 'shop') . '</section>';
$nBundle = count(SHOP_PACKS['bundle']);
$nProducts = count(array_filter(array_keys($SHOP_INFO), fn($s) => !isset(SHOP_PACKS[$s]) && !shop_paused($s) && !isset(SHOP_KITS[$s])));   // the packs hold the same things again; the kits are made for each buyer, and the trading game is sold on its own
$nFree = count(array_filter(array_keys($SHOP_INFO), 'shop_free'));
if ($nProducts - $nFree !== $nBundle) { fwrite(STDERR, "shop: the Everything Bundle has $nBundle printables, but " . ($nProducts - $nFree) . " are for sale. Its page says it has all of them (SHOP_PACKS).\n"); exit(1); }
$nFreeWord = [1 => 'One of them is', 2 => 'Two of them are', 3 => 'Three of them are', 4 => 'Four of them are'][$nFree] ?? "$nFree of them are";
$payWhere = shop_etsy() ? 'On Etsy, where our shop is called ' . ETSY_NAME . '.' : 'On our secure checkout, run by Stripe. No account needed.';
$payPolicy = shop_etsy() ? "Payment happens on Etsy, under Etsy's own privacy policy." : "Payment happens on Stripe's checkout page, under Stripe's own privacy policy.";
$payFiles = shop_etsy() ? 'Etsy emails you a download link, and your files stay on your Etsy Purchases page, so you can download again later.' : 'Right after paying you land on your own download page. Bookmark it to download again later. Lost it? Write to the support address on your payment receipt and we will send it again.';
$payRefund = shop_etsy() ? 'Send us a message on Etsy.' : 'Write to the support address on your payment receipt.';
page('/shop/', [
  'title' => 'Shop: board games, activity books, classroom packs and posters',
  'css' => ['kit'],
  'desc' => h('Printable games, a storybook, an activity book, a play set, classroom packs, posters and a calendar from seven worlds' . (shop_paused('life-rpg') ? '' : ', and Life RPG') . '. The rest of the site stays free.'),
  'class' => 'shop shop-home-page',
  'body' => <<<HTML
<section class="wrap section page-head">
  <p class="tag">Shop · For grown-ups</p>
  <h1>Games, activities and classroom packs</h1>
  <p class="lead">{$nProducts} things to print and play, all made from the worlds of this site. {$nFreeWord} free. Buy the others one at a time, or save with a pack: the Everything Bundle has {$nBundle} of them in one purchase. You get your files right after paying, and the rest of The Atlas of Cities stays free.</p>
  <ul class="shop-jump">{$jump}</ul>
</section>
{$kitFeature}
{$shelves}
<section class="band shop-how" aria-labelledby="how-buy-h">
  <div class="wrap">
    <div class="sec-head"><h2 id="how-buy-h">How it works</h2></div>
    <ol class="shop-steps">
      <li><span class="shop-step-n" aria-hidden="true">1</span><b>Choose.</b> Every page shows exactly what is inside, page by page.</li>
      <li><span class="shop-step-n" aria-hidden="true">2</span><b>Pay once.</b> {$payWhere} No subscription.</li>
      <li><span class="shop-step-n" aria-hidden="true">3</span><b>Download and print.</b> PDFs in US Letter and A4, to print at home as often as you need.</li>
    </ol>
  </div>
</section>
<section class="wrap section narrow" aria-labelledby="know-h">
  <h2 id="know-h">Good to know</h2>
  <ul class="plain-points">
    <li>Everything is a single payment. No subscriptions and no ads.</li>
    <li>{$payPolicy} This site never sees payment details.</li>
    <li>{$payFiles}</li>
    <li id="refunds">If something doesn't work, you get a full refund within 30 days. {$payRefund}</li>
    <li>A grown-up buys. Under 18? Ask a parent first.</li>
  </ul>
</section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Shop', '/shop/']])],
]);

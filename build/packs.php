<?php
// ---------- The packs and the free sampler (build/shop.php has the shop itself) ----------
// /game-night/ (six games), /classroom-set/ (five classroom packs) and /bundle/ (every printable for sale), and from November
// /holiday-pack/ (a gift with the new calendar; paused in config.php until then): what is in each is SHOP_PACKS in shop.php, the
// prices are in config.php (SHOP). Our own store opens the buyer's download page right after paying (src/store.js). On Etsy a pack
// is a one-page PDF, "Your downloads", whose link opens a private download page (atlas-products packs.sh makes it).
// /free/ is the free sampler: one page from ten of the printables (SHOP_SAMPLER in shop.php), in public/assets/free/.

// Pages in each printable's PDF (atlas-products README; make.sh prints them too). Keep in step when a product changes.
const SHOP_PAGES = [
  'city-builders' => 25, 'classroom-pack' => 95, 'posters' => 9, 'journey' => 11, 'bingo' => 36, 'planners' => 10, 'trivia' => 10,
  'wordwall' => 57, 'calendar' => 14, 'playset' => 19, 'activity' => 34, 'storybook' => 73, 'memory' => 14, 'dominoes' => 8, 'story-starters' => 10,
];

// What is inside a pack: each printable with its picture, its line, its pages and what it costs alone.
function pack_list($pack) {
  global $SHOP_INFO;
  $out = '';
  foreach (SHOP_PACKS[$pack] as $s) {
    [$name, $url, $kind, $line, $img, $w, $hh] = $SHOP_INFO[$s];
    $out .= "<li><a class=\"pack-pic\" href=\"$url\" tabindex=\"-1\" aria-hidden=\"true\"><img src=\"$img\" width=\"$w\" height=\"$hh\" alt=\"" . h("$name: " . lcfirst($kind)) . "\" loading=\"lazy\" decoding=\"async\"></a>"
      . '<div class="pack-text"><p class="shop-kind">' . h($kind) . "</p><h3><a href=\"$url\">" . h($name) . '</a></h3><p>' . h($line) . '</p>'
      . '<p class="pack-meta">' . SHOP_PAGES[$s] . ' pages · ' . shop_price($s) . ' on its own</p></div></li>';
  }
  return "<ul class=\"pack-list\">$out</ul>";
}
function pack_money($n) { return '$' . number_format($n, 2); }

function pack_page($pack, $o) {
  global $SHOP_INFO;
  $slugs = SHOP_PACKS[$pack];
  $n = count($slugs);
  $pages = array_sum(array_map(fn($s) => SHOP_PAGES[$s], $slugs));
  $alone = pack_money(shop_total($slugs));
  $price = shop_price($pack);
  $name = $SHOP_INFO[$pack][0];
  shop_page($pack, [
    'title' => $o['title'],
    'desc' => $o['desc'],
    'tag' => $o['tag'],
    'lead' => $o['lead'],
    'facts' => ["$n printables", "$pages pages in all", 'PDFs in Letter and A4'],
    'perfect' => $o['perfect'],
    'pic' => '<img src="' . $SHOP_INFO[$pack][4] . '" width="1100" height="697" alt="' . h($o['picAlt']) . '">',
    'again' => shop_open($pack) ? $o['again'] : "The $name is coming soon",
    'body' => ($o['first'] ?? '') . '<section class="wrap section" aria-labelledby="how-h"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
      . shop_steps(shop_etsy() ? [
        ['Buy the pack.', 'Right after paying you get a one-page PDF called "Your downloads".'],
        ['Open its link.', 'It opens your own download page on this site, with every printable in US Letter and A4.'],
        ['Print and play.', 'Download what you need now and come back for the rest. The link keeps working.'],
      ] : [
        ['Buy the pack.', 'You pay once. There is no account to make.'],
        ['Open your download page.', 'It comes up right after paying, with every printable in US Letter and A4. Bookmark it.'],
        ['Print and play.', 'Download what you need now and come back for the rest. Your page keeps working.'],
      ]) . '</section>'
      . '<section class="band" aria-labelledby="inc-h"><div class="wrap"><div class="sec-head"><h2 id="inc-h">What\'s inside</h2>'
      . "<p>$n printables, $pages pages in all. Bought one by one they cost $alone. In this pack: $price.</p></div>"
      . pack_list($pack) . '</div></section>'
      . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
      . shop_faq(array_merge(shop_etsy() ? [
        ['What do I get?', "A one-page PDF with the link to your download page. There you download all $n printables as PDFs, each in US Letter and A4: $pages pages in all."],
        ['Why a link, and not the files themselves?', 'Together the files are too big to attach to one order. Your download page has them all in one place, and you can come back to it whenever you like.'],
      ] : [
        ['What do I get?', "Your own download page with all $n printables as PDFs, each in US Letter and A4: $pages pages in all."],
        ['How do I find my download page again?', 'Bookmark it when it opens. If you lose it, write to the support address on your payment receipt and we will send it again.'],
      ], [
        ['Are these the same printables as the single products?', 'Yes, the very same ones, each as one PDF for US Letter and one for A4. The pack only costs less.'],
        ['Can I print more copies?', 'Yes, for your own home or one classroom. Please don\'t share the files or your download link online.'],
      ], $o['faq'])) . '</section>',
  ]);
}

// Which game tonight? One row for each game, with the facts from the game's own page ($SHOP_FACTS), so they can't drift apart.
$gameRows = '';
foreach (['memory' => 'the youngest is at the table', 'journey' => 'you want a race with dice', 'bingo' => 'the cousins are over', 'trivia' => 'you want to play in teams',
  'planners' => 'everyone likes to draw', 'city-builders' => 'the older kids want a real card game'] as $s => $when) {
  [$players, $ages, $time] = $SHOP_FACTS[$s];
  if (!in_array($s, SHOP_PACKS['game-night'], true) || !str_contains($players, 'player') || !str_starts_with($ages, 'Ages ') || !str_contains($time, 'minutes')) { fwrite(STDERR, "packs: the facts of $s don't fit the game night table\n"); exit(1); }
  $gameRows .= '<tr><th scope="row"><a href="' . $SHOP_INFO[$s][1] . '">' . h($SHOP_INFO[$s][0]) . '</a></th><td>' . h($when) . '</td><td>' . h($ages) . '</td><td>' . h($players) . '</td><td>' . h($time) . '</td></tr>';
}
pack_page('game-night', [
  'title' => 'Family Game Night Pack: six games to print at home',
  'desc' => 'Six printable family games in one pack: a race board game, a card game, a quiz with 189 questions, picture bingo, a drawing game and a memory game.',
  'tag' => 'Print at home · For families',
  'lead' => 'Six evenings around the table, and no screens. There is a game for a three-year-old, one for a room full of cousins and one for the kids who like to win.',
  'perfect' => ['family game nights', 'rainy weekends', 'a trip to the cabin'],
  'picAlt' => 'Pages from six printable games, spread out like a fan: cards, bingo, a board and a quiz.',
  'first' => '<section class="wrap section" aria-labelledby="which-h"><div class="sec-head"><h2 id="which-h">Which game tonight?</h2></div>'
    . '<div class="read-table-wrap"><table class="read-table"><thead><tr><th scope="col">Play</th><th scope="col">When</th><th scope="col">Ages</th><th scope="col">Players</th><th scope="col">Time</th></tr></thead><tbody>' . $gameRows . '</tbody></table></div></section>',
  'again' => 'Print it today, play it tonight',
  'faq' => [
    ['What do I need besides a printer?', 'Scissors and tape. The race game has its own paper pawns and a paper die. For bingo, cover the squares with beans or coins, and give everyone a pencil for City Planners. Card stock makes the cards last longer.'],
    ['We only want one game. Which one?', 'With young children, <a href="/memory/">City Memory Match</a>. With ages 8 and up, <a href="/city-builders/">City Builders</a>. If you want two or three of them, the pack costs less.'],
    ['Is it good for a class?', 'Bingo and City Planners work with up to 30 players. For a whole unit, look at the <a href="/classroom-set/">Classroom Set</a>.'],
  ],
]);
pack_page('classroom-set', [
  'title' => 'Classroom Set: fact cards, word wall, bingo and posters',
  'desc' => 'A ready-to-print unit on how cities work for grades 2 to 8: fact cards, 18 worksheets with answers, a word wall, bingo for 30, puzzles and nine posters.',
  'tag' => 'Print and copy · For teachers and homeschool',
  'lead' => 'A whole unit on how cities work, from ancient Egypt to a base on the Moon. Print it once and your walls, your lessons and your last ten minutes are covered.',
  'perfect' => ['a unit on communities', 'ancient history', 'homeschool co-ops', 'the week before a break'],
  'picAlt' => 'Pages from the five classroom packs, spread out like a fan: fact cards, vocabulary cards, a bingo card, a maze and a poster.',
  'first' => '<section class="wrap section" aria-labelledby="room-h"><div class="sec-head"><h2 id="room-h">What each part does in your room</h2></div>'
    . shop_feats([
      ['🗺️', 'On the wall', 'Nine posters: every world, and the ten things every city needs.'],
      ['🔤', 'Next to the board', '168 picture word cards, with a banner for each world.'],
      ['📋', 'In the lesson', 'Fact cards, 18 worksheets with answer keys and 105 discussion cards.'],
      ['🎯', 'Whole class', 'Picture bingo with 30 different cards, so everyone plays at once.'],
      ['✏️', 'Early finishers', '28 puzzles: crosswords, mazes, word scrambles and more, with the answers.'],
      ['🗓️', 'Your plan', 'The free day-by-day weeks on this site use the same places, words and pictures.'],
    ]) . '</section>',
  'again' => 'One print run for the whole unit',
  'faq' => [
    ['What grades is it for?', 'Most of it fits grades 2 to 8. The Activity Book is for ages 6 to 10.'],
    ['I only need worksheets. Should I buy this?', 'No. The <a href="/classroom-pack/">Classroom Pack</a> on its own has all 18, with the fact cards and discussion cards, for less.'],
    ...(shop_open('class-atlas') ? [['Our class builds in City Builder. Is that in it?', 'No, these pages are ready made. The <a href="/class-atlas/">Class Atlas Kit</a> prints the cities your own students built: a book, a wall map and an award for each of them.']] : []),
    ['Is there a plan to teach from?', 'Yes, and it is free: the <a href="/teachers/homeschool/">day-by-day weeks</a> and the lesson guides on this site use the same places, words and pictures.'],
    ...(shop_open('city-unit') ? [['Our class builds its own cities at the end. Is there a plan for that?', '<a href="/city-unit/">The City Unit</a> has ten lessons for it. These five packs and the Class Atlas Kit are both in it, so look there first.']] : []),
    ['Can I copy it for my students?', 'Yes, as many copies as your class needs. One purchase is for one classroom or one home.'],
  ],
]);
pack_page('bundle', [
  'title' => 'Everything Bundle: all 13 printables in one pack',
  'desc' => '13 printables from The Atlas of Cities in one purchase: six games, a play set, an activity book, a storybook, classroom packs, posters and a calendar.',
  'tag' => 'Print at home · For families, teachers and homeschool',
  'lead' => 'Our 13 printables in one purchase: the games, the Play Set, the Activity Book, the Storybook, the classroom packs, the posters and the 2027 Calendar.',
  'perfect' => ['homeschool families', 'teachers', 'a whole year of rainy days'],
  'picAlt' => 'Pages from the printables in the Everything Bundle, spread out like a fan.',
  'again' => '13 printables, one purchase',
  'faq' => [
    ...(shop_paused('life-rpg') ? [] : [['Is Life RPG in the bundle?', 'No. Life RPG is an app with its own key, so it is sold on its own.']]),
    ['What about printables you add later?', 'The bundle holds the 13 printables listed on this page. Two more are free for everyone: <a href="/dominoes/">City Dominoes</a> and <a href="/story-starters/">Story Starters</a>.'],
    ...(shop_open('founders-kit') ? [['Is the City Founder\'s Kit in it?', 'No. The <a href="/founders-kit/">City Founder\'s Kit</a> prints the city your own child built, so it makes new pages for every city. It is sold on its own' . (shop_open('class-atlas') ? ', and so is the <a href="/class-atlas/">Class Atlas Kit</a> for a whole class.' : '.')]] : []),
    ['Do I need all of it?', 'If you want games, the <a href="/game-night/">Family Game Night Pack</a> has six for less. If you teach, look at the <a href="/classroom-set/">Classroom Set</a>.'],
  ],
]);
if (!shop_paused('holiday-pack')) pack_page('holiday-pack', [
  'title' => 'Family Holiday Pack: five games, a storybook and a calendar',
  'desc' => 'A gift to print at home: City Builders, Journey Through the Worlds, Atlas Trivia, Memory Match and Dominoes, the Storybook and the 2027 Calendar, in one pack.',
  'tag' => 'Print at home · A gift for the whole family',
  'lead' => 'Five games for the table, a picture book to read aloud and a calendar for the new year. Print them tonight, wrap them tomorrow.',
  'perfect' => ['holiday gifts', 'family game nights', 'a last-minute present'],
  'picAlt' => 'Pages from the five games, the Storybook and the 2027 Calendar in the Family Holiday Pack, spread out like a fan.',
  'again' => 'Game nights for the whole holiday',
  'faq' => [
    ['What ages is it for?', 'The games start at ages 3 to 8, depending on the game, and each has an easier way to play. Every game\'s own page gives its ages, players and playing time.'],
    ['Is it a Christmas product?', 'No. The games, the book and the calendar are about the seven worlds of this site, so they work all year. It is a pack that makes a good gift.'],
  ],
]);

/* ---------- the free sampler ---------- */
$sampleList = '';
foreach (SHOP_SAMPLER as $s => $what) {
  [$name, $url] = $SHOP_INFO[$s];
  $sampleList .= '<li><b>' . h(ucfirst(preg_replace('~^the ~', 'The ', $what))) . '</b> from <a href="' . $url . '">' . h($name) . '</a></li>';
}
$sampleN = count(SHOP_SAMPLER);
$freeWhole = shop_cards('', array_values(array_filter(array_keys($SHOP_INFO), 'shop_free')));
$sampleSize = fn($f) => is_file(PUB . $f) ? ' (' . number_format(filesize(PUB . $f) / 1048576, 1) . ' MB)' : '';
$sampleLetter = '/assets/free/atlas-of-cities-free-sampler-letter.pdf';
$sampleA4 = '/assets/free/atlas-of-cities-free-sampler-a4.pdf';
// the email list's box (src/signup.js): optional, for grown-ups, the promise is signup.js PROMISE. Only while EMAIL_LIST is on (config.php)
$joinHint = EMAIL_LIST ? "\n      " . '<p class="join-hint"><a href="#join">New free pages by email?</a> Join the list (optional).</p>' : '';
$joinBox = !EMAIL_LIST ? '' : <<<HTML
<section class="wrap section narrow" id="join" aria-labelledby="join-h">
  <div class="join-box">
    <h2 id="join-h">New free pages by email</h2>
    <p>For parents, teachers and other grown-ups. Join our email list and we'll write a few times a year: new free pages, new packs and shop news. That's all, and you can leave at any time.</p>
    <form class="join-form" method="post" action="/signup/">
      <label for="join-email">Your email address</label>
      <input id="join-email" name="email" type="email" required maxlength="254" autocomplete="email" spellcheck="false" autocapitalize="off">
      <label class="join-tick" for="join-adult"><input id="join-adult" type="checkbox" name="adult" value="yes" required> <span>I'm 18 or older.</span></label>
      <input type="hidden" name="from" value="free">
      <div class="hp" aria-hidden="true"><label for="join-website">Leave this empty</label><input id="join-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
      <button class="btn" type="submit">Join the list</button>
    </form>
    <p class="join-small">We keep only your email address, the day you joined and the page you joined on, and we never share or sell it. <a href="/about/#email-list">Privacy</a> · <a href="/free/remove/">Leave the list</a></p>
  </div>
</section>
HTML;
foreach ([$sampleLetter, $sampleA4] as $f) if (!is_file(PUB . $f)) fwrite(STDERR, "free sampler missing: $f (atlas-products: bash packs.sh)\n");
page('/free/', [
  'title' => 'Free Sampler: ' . $sampleN . ' pages to print from our games and packs',
  'desc' => h('A free PDF to print at home: a poster of seven worlds, a calendar page, a maze, cards from our games and classroom pages. No sign-up.'),
  'class' => 'shop shop-free',
  'og' => 'free',
  'body' => <<<HTML
<section class="band shop-top">
  <div class="wrap shop-top-inner">
    <div class="shop-intro">
      <p class="tag">Free · Print at home</p>
      <h1>Free Sampler</h1>
      <p class="lead">{$sampleN} pages from our printables, free: a poster, a calendar page, a maze, and cards to cut out and play with. No sign-up and no email needed.</p>
      <p><a class="btn btn-big" href="{$sampleLetter}" download data-buy="free-sampler-letter">Download · US Letter{$sampleSize($sampleLetter)}</a></p>
      <p><a class="btn btn-quiet" href="{$sampleA4}" download data-buy="free-sampler-a4">Download · A4{$sampleSize($sampleA4)}</a></p>
      <ul class="shop-trust"><li>Free</li><li>No sign-up</li><li>Print as often as you need</li></ul>{$joinHint}
    </div>
    <div class="shop-top-pic"><img src="/assets/shop/free-fan.webp" width="1100" height="697" alt="Three pages of the free sampler: the Seven Worlds poster between a page of game cards and a maze."></div>
  </div>
</section>
<section class="wrap section narrow" aria-labelledby="in-h">
  <h2 id="in-h">What's inside</h2>
  <p>One whole page from each of these, exactly as it comes in the full product:</p>
  <ul class="plain-points">{$sampleList}</ul>
  </section>
<section class="wrap section" aria-labelledby="whole-h">
  <div class="sec-head"><h2 id="whole-h">Two whole printables, free</h2><p>Every page of them, for nothing.</p></div>
  {$freeWhole}
</section>
<section class="wrap section narrow">
  <p>Print it for your own home or classroom as often as you like. If your family or class enjoys it, the full printables are in <a href="/shop/">the shop</a>, and buying one helps keep this site free.</p>
</section>
{$joinBox}
HTML,
  'ld' => [crumbs([['Home', '/'], ['Shop', '/shop/'], ['Free Sampler', '/free/']])],
]);

/* ---------- the email list (src/signup.js; owner's choices, Nov 18, 2026) ----------
   Optional: the sampler downloads without it. For grown-ups only (the 18+ tick). The list stays in the site's own
   database until an email service is picked; the About page's privacy section names that service when it is.
   The promise in these words is signup.js PROMISE: give that a new name if the promise changes.
   On hold (EMAIL_LIST, config.php): the two pages for joining are not built; the two for leaving stay. */
$sampleButtons = <<<HTML
<p><a class="btn btn-big" href="{$sampleLetter}" download data-buy="free-sampler-letter">Download · US Letter{$sampleSize($sampleLetter)}</a></p>
  <p><a class="btn btn-quiet" href="{$sampleA4}" download data-buy="free-sampler-a4">Download · A4{$sampleSize($sampleA4)}</a></p>
HTML;
if (EMAIL_LIST) page('/free/joined/', [
  'title' => "You're on the email list",
  'desc' => h('Thank you for joining the email list of The Atlas of Cities. Your free sampler of pages to print is here.'),
  'class' => 'shop-free join-page',
  'noindex' => true,
  'body' => <<<HTML
<section class="wrap section page-head narrow">
  <p class="tag">Free sampler · Email list</p>
  <h1>You're on the list</h1>
  <p class="lead">Thank you for joining! We'll write a few times a year with new free pages, new packs and shop news. There is nothing to confirm: the first email comes when we have something new to share.</p>
  <h2>Your free sampler</h2>
  <p>If you haven't downloaded it yet, here it is:</p>
  {$sampleButtons}
  <p>Changed your mind? You can <a href="/free/remove/">leave the list</a> at any time.</p>
  <p><a href="/shop/">See the shop</a> · <a href="/">Explore the seven worlds</a></p>
</section>
HTML,
]);
if (EMAIL_LIST) page('/free/not-added/', [
  'title' => 'Email not added: please check it',
  'desc' => h('Your email address was not added to the list of The Atlas of Cities. Please check it and try again.'),
  'class' => 'join-page',
  'noindex' => true,
  'body' => <<<HTML
<section class="wrap section page-head narrow">
  <p class="tag">Free sampler · Email list</p>
  <h1>We couldn't add that address</h1>
  <p class="lead">Please check that the email address is complete (like name@example.com) and that you ticked "I'm 18 or older". If you tried several times in a row, wait a minute and try again.</p>
  <p><a class="btn" href="/free/#join">Try again</a></p>
  <p>The <a href="/free/">free sampler</a> downloads without joining the list.</p>
</section>
HTML,
]);
page('/free/remove/', [
  'title' => 'Leave the email list',
  'desc' => h('Take your email address off the list of The Atlas of Cities. It is deleted, and we will not write to it again.'),
  'class' => 'join-page',
  'noindex' => true,
  'body' => <<<HTML
<section class="wrap section page-head narrow">
  <p class="tag">Email list</p>
  <h1>Leave the email list</h1>
  <p class="lead">Type the email address you joined with. We delete it from the list, and we won't write to it again.</p>
  <form class="join-form join-box" method="post" action="/signup/remove/">
    <label for="leave-email">Email address</label>
    <input id="leave-email" name="email" type="email" required maxlength="254" autocomplete="email" spellcheck="false" autocapitalize="off">
    <button class="btn" type="submit">Remove my address</button>
  </form>
  <p class="join-small">The list is for grown-ups. If a child joined by mistake, remove the address here too.</p>
</section>
HTML,
]);
page('/free/removed/', [
  'title' => "You've left the email list",
  'desc' => h('Your email address is off the list of The Atlas of Cities. The free sampler and the whole site stay free to use.'),
  'class' => 'join-page',
  'noindex' => true,
  'body' => <<<HTML
<section class="wrap section page-head narrow">
  <p class="tag">Email list</p>
  <h1>You've left the list</h1>
  <p class="lead">If that address was on our list, it is deleted now, and we won't write to it. The <a href="/free/">free sampler</a> and the rest of the site stay free to use.</p>
  <p><a href="/">Explore the seven worlds</a></p>
</section>
HTML,
]);

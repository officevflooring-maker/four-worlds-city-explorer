<?php
// ---------- The Seven Worlds Treasure Hunt: clues made from the buyer's own hiding places ----------
// Sold at /treasure-hunt/ to parents. They type seven hiding places (six for envelopes, one for the treasure), and every clue is written from that, each in the way
// of its world: picture signs, moved letters, a castle, a street map, a lake, lamps, and a picture of the Heavenly City in pieces.
// public/js/treasurehunt.js has the pages, treasurehuntpage.js the two web pages, and the pens are the City Founder's Kit's
// (founderskit.js, city.json). The part that makes the PDF isn't in this repo: it is in atlas-products (treasure-hunt/) and in the
// FILES store, so only buyers get it, on their own page (/dl/TOKEN/, src/worker.js).
// This file writes public/assets/treasure-hunt/hunt.json: the picture signs of the site's own hieroglyph page (hieroglyphs.php) in
// their painted colors, and the clouds under the city.

$thUse = $thColor = $thSigns = [];
foreach (HG_ALPHABET as $letter => [$ids]) if (strlen($letter) === 1) foreach (explode(' ', $ids) as $id) $thUse[$id] = true;
foreach (explode(';', HG_COLORS) as $c) { [$k, $v] = explode(':', $c); $thColor["var(--$k)"] = $v; }
foreach (array_keys($thUse) as $id) {
  [$w, $hh, $d] = $HG_SIGNS[$id];
  $thSigns[$id] = [$w, $hh, '<g fill="none" stroke="' . $thColor['var(--k)'] . '" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round">' . strtr($d, $thColor) . '</g>', in_array((string) $id, HG_STAND, true) ? 1 : 0];
}
$thData = json_encode(['signs' => $thSigns, 'clouds' => '/assets/artwork/heaven/ground-tex-grass.webp'], JSON_UNESCAPED_SLASHES);
@mkdir(PUB . '/assets/treasure-hunt', 0777, true);
file_put_contents(PUB . '/assets/treasure-hunt/hunt.json', $thData);

// The stops: world => [what the clue is, what its picture shows]. The pictures are the example hunt: python tools/make-hunt-pictures.py.
const HUNT_STOPS = [
  'egypt' => ['Picture signs', 'The first clue: a row of Egyptian picture signs with a box under each of them, and the key.'],
  'roman' => ['A secret letter', 'The second clue: a message in moved letters, and a round shield with two rings of letters to read it.'],
  'medieval' => ['A castle with one way through', 'The third clue: a castle seen from above, with many rooms, walls and letters.'],
  'modern' => ['Addresses on a map', 'The fourth clue: a street map with thirty places and a letter on each, and a list of addresses.'],
  'green' => ['A lake to read in a mirror', 'The fifth clue: a lake between mountains and tree houses, with words on the water that are turned around.'],
  'future' => ['A message in lamps', 'The sixth clue: rows of lamps, some on and some off, with a number beside each row.'],
  'heaven' => ['A picture in pieces', 'The last clue: a picture of the Heavenly City, cut in six pieces. In the middle, letters on a golden line go up and down over the cut.'],
];
const HUNT_MORE = [
  'invite' => ['Invitations', 'Two on a page, with the name on them and lines for the day and the time.'],
  'letter' => ['A letter to open the party', 'The Mapmaker tells your child what is going on, by name.'],
  'cards' => ['Explorer cards', 'One for every guest, to cross off the worlds.'],
  'labels' => ['Envelope labels', 'A number and a world for each envelope.'],
  'found' => ['You found it!', 'The page on top of the treasure, for everyone to sign.'],
  'plan' => ['The plan for you', 'What hides where, the answers, and a hint for every clue.'],
];
// Places for the "Pick for me" buttons. Up to 20 letters, A to Z; nothing hot, wet, high up or with a lock.
const HUNT_PLACES = [
  'home' => ['under the couch', 'behind the curtain', 'next to the toaster', 'on the bookshelf', 'inside a rain boot', 'under a pillow', 'in the laundry basket', 'under the table', 'behind the door', 'in the fruit bowl', 'under the bed', 'next to the lamp', 'under the rug', 'on the windowsill', 'in a coat pocket', 'behind the clock', 'in a cooking pot', 'under the blanket', 'in the toy box', 'next to the piano'],
  'yard' => ['under the big tree', 'under the garden chair', 'under the bench', 'behind the bushes', 'under the flower pot', 'next to the gate', 'in the wheelbarrow', 'behind the shed', 'by the woodpile', 'on the picnic table', 'inside a rain boot', 'under the slide', 'by the front steps', 'on the swing', 'behind the garage', 'in the watering can'],
  'church' => ['under the piano', 'behind the curtain', 'by the coat rack', 'under the front row', 'on the bookshelf', 'behind the door', 'under the stairs', 'by the lost and found', 'on the back row', 'under the big table', 'next to the clock', 'behind the poster', 'in the toy box', 'on the windowsill', 'next to the plant'],
];
const HUNT_SAMPLE = ['name' => 'Lucas', 'age' => 8, 'paper' => 'Letter', 'short' => false, 'help' => false, 'guests' => ['Lucas', 'Emma', 'Noah', 'Mia'],
  'places' => ['egypt' => 'under the couch', 'roman' => 'behind the curtain', 'medieval' => 'in the laundry basket', 'modern' => 'next to the toaster', 'green' => 'on the bookshelf', 'future' => 'inside a rain boot', 'heaven' => 'under the big tree']];
foreach (array_merge(...array_values(HUNT_PLACES), ...[array_values(HUNT_SAMPLE['places'])]) as $p) {
  if (!preg_match('/^[a-z ]+$/', $p) || strlen(str_replace(' ', '', $p)) > 20) { fwrite(STDERR, "treasurehunt.php: \"$p\" is too long for a clue (20 letters, a to z)\n"); exit(1); }
}

function hunt_picture($id) {
  $f = "/assets/treasure-hunt/sample/$id.webp";
  if (!is_file(PUB . $f)) { fwrite(STDERR, "treasurehunt.php: public$f is missing (python tools/make-hunt-pictures.py)\n"); return ''; }
  [$w, $h] = getimagesize(PUB . $f);
  return "src=\"$f\" width=\"$w\" height=\"$h\"";
}
function hunt_look($id, $name, $alt) {
  return "<button type=\"button\" class=\"kit-look\" disabled aria-label=\"" . h("Look closer: $name") . "\"><span class=\"kit-page\" data-page=\"$id\" data-alt=\"" . h($name) . '"><img ' . hunt_picture($id) . ' alt="' . h($alt) . '" loading="lazy" decoding="async"></span>'
    . '<span class="kit-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18"><circle cx="10.5" cy="10.5" r="6" fill="none" stroke="currentColor" stroke-width="2.6"/><path d="m15 15 5.5 5.5M10.5 8v5M8 10.5h5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></span></button>';
}
// The names and the choices above the clues, and then the clues, each with the place it leads to.
function hunt_form($making) {
  $radio = fn($name, $legend, $list) => '<fieldset class="kit-paper"><legend>' . $legend . '</legend>' . implode(' ', array_map(fn($v, $k) => '<label><input type="radio" name="' . $name . '" value="' . $v[0] . '"' . ($k ? '' : ' checked') . '> ' . $v[1] . '</label>', $list, array_keys($list))) . '</fieldset>';
  $s = $making ? ['name' => '', 'age' => ''] : HUNT_SAMPLE;
  $o = '<div class="th-set" hidden><div class="kit-names"><label>Who is it for? <input name="name" maxlength="24" autocomplete="off" value="' . $s['name'] . '" placeholder="A name, or leave it empty"></label>'
    . '<label class="th-age">Turning <input name="age" type="number" min="1" max="20" inputmode="numeric" value="' . $s['age'] . '" placeholder="Age"></label>'
    . $radio('short', 'How long?', [['0', 'Seven worlds'], ['1', 'Five worlds']]) . $radio('help', 'The codes', [['0', 'Empty boxes'], ['1', 'Every second letter filled in']])
    . ($making ? $radio('paper', 'Paper', [['Letter', 'US Letter'], ['A4', 'A4']]) . '<label class="th-guests">Guests, for the explorer cards <input name="guests" maxlength="400" autocomplete="off" placeholder="Lucas, Emma, Noah, Mia"></label>' : '') . '</div>'
    . '<div class="th-pick"><b>Hiding places:</b> type your own, or let the kit pick them. <span><button type="button" class="btn btn-sm btn-quiet" data-pick="home">In the house</button> <button type="button" class="btn btn-sm btn-quiet" data-pick="yard">Outside</button> <button type="button" class="btn btn-sm btn-quiet" data-pick="church">At church or school</button></span></div></div>';
  $o .= '<ol class="th-stops">';
  $n = 0;
  foreach (HUNT_STOPS as $w => [$what, $alt]) {
    $n++;
    $last = $w === 'heaven';
    $o .= "<li data-part=\"" . ($last ? 'city' : $w) . "\" data-world=\"$w\" data-name=\"" . h($what) . '">' . hunt_look($last ? 'city' : $w, $what, $alt)
      . '<div class="th-words"><p class="th-world"><b class="th-n">' . $n . '</b> ' . h(world_label($w)) . '</p><h3>' . h($what) . '</h3>'
      . '<label class="th-place" hidden>' . ($last ? 'The treasure is' : 'This clue leads to') . ' <input name="place-' . $w . '" maxlength="40" autocomplete="off" autocapitalize="none" value="' . ($making ? '' : h(HUNT_SAMPLE['places'][$w])) . '" placeholder="e.g. ' . h(HUNT_SAMPLE['places'][$w]) . '"></label><p class="th-bad" role="status"></p>'
      . ($making ? '<label class="kit-on"><input type="checkbox" value="' . ($last ? 'city' : $w) . '" checked> Include</label>' : ($w === 'egypt' ? '<button type="button" class="btn btn-sm th-free" hidden data-buy="free-first-clue">Print this clue free <span aria-hidden="true">&rarr;</span></button>' : '')) . '</div></li>';
  }
  return $o . '</ol>';
}
function hunt_more($making) {
  $o = '';
  foreach (HUNT_MORE as $id => [$name, $line]) $o .= "<li data-part=\"$id\" data-name=\"" . h($name) . '">' . hunt_look($id, $name, "$name. $line") . ($making ? '<label class="kit-on"><input type="checkbox" value="' . $id . '" checked> ' . h($name) . '</label>' : '<h3>' . h($name) . '</h3>') . '<p>' . h($line) . '</p></li>';
  return '<ol class="kit-parts th-more">' . $o . '</ol>';
}
$thAttrs = 'data-src="' . $kitSrc . '" data-more="/assets/treasure-hunt/hunt.json?v=' . substr(md5($thData), 0, 8) . '"';
$thJson = '<script type="application/json" id="th-data">' . json_encode(['sample' => HUNT_SAMPLE, 'places' => HUNT_PLACES], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
[$thW, $thH] = is_file(PUB . '/assets/shop/treasure-hunt-fan.webp') ? getimagesize(PUB . '/assets/shop/treasure-hunt-fan.webp') : [1100, 697];

shop_page('treasure-hunt', [
  'title' => 'Printable treasure hunt made from your own hiding places',
  'desc' => 'Type seven hiding places in your house. The kit turns them into clues for a birthday treasure hunt: picture signs, a secret letter, a castle, a map, a mirror.',
  'tag' => 'Print at home · Made from your own hiding places',
  'lead' => 'You type seven hiding places in your house or yard. The kit turns each one into a clue: picture signs from Egypt, a secret letter from Rome, a castle with one way through, a street map, a lake to read in a mirror, and lamps on Mars. The last stop is the Heavenly City. Your guests put its picture together from the pieces they found, and it tells them where the treasure is.',
  'facts' => ['Ages 7 to 12', 'One child or a small party', 'About 15 pages to print', 'Seven clues, 5 to 10 minutes each', 'Two Bible verses'],
  'try' => ['#kit', 'Try it: the first clue is free'],
  'perfect' => ['birthdays', 'rainy Saturdays', 'church groups'],
  'css' => ['kit', 'treasurehunt'], 'js' => ['citypaint', 'founderskit', 'treasurehunt', 'treasurehuntpage'],
  'pic' => '<img class="th-fan" src="/assets/shop/treasure-hunt-fan.webp" width="' . $thW . '" height="' . $thH . '" alt="Pages of the treasure hunt: Egyptian picture signs, a round Roman shield with letters, a castle full of rooms, an envelope label and pieces of a golden picture." fetchpriority="high">',
  'again' => shop_open('treasure-hunt') ? 'Hide something good' : 'The treasure hunt is coming soon',
  'body' => '<section class="band kit" id="kit" data-treasure="try" ' . $thAttrs . ' aria-labelledby="kit-h"><div class="wrap">'
    . '<div class="sec-head"><h2 id="kit-h">Type a place and watch the clue change</h2><p class="kit-say" data-say aria-live="polite">This is a hunt for Lucas, who is turning eight. Put in your own names and places.</p></div>'
    . hunt_form(false)
    . '<h2 class="th-also">Also in the kit</h2>' . hunt_more(false)
    . '<div class="kit-buy">' . shop_buy('treasure-hunt') . '</div></div>' . $thJson . '</section>'
    . '<section class="wrap section" aria-labelledby="how-h"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps([
      ['Type the places.', 'Seven spots in your house, your yard or your church. Or press a button, and the kit picks them for you.'],
      ['Print and fill the envelopes.', 'All pages come in one PDF. The plan on the first page tells you what goes into which envelope.'],
      ['Hide them and open the first one.', 'Each clue leads to the next envelope. If the children get stuck, the plan has a hint.'],
    ]) . '</section>'
    . '<section class="band" aria-labelledby="fit-h"><div class="wrap"><div class="sec-head"><h2 id="fit-h">Is it for you?</h2></div><div class="kit-fit">'
    . '<div><h3>Yes, if</h3><ul><li>you have a birthday at home and want one big thing to do</li><li>your child likes codes, maps and secrets</li><li>you have an hour the evening before to print, cut and hide</li></ul></div>'
    . '<div class="kit-no"><h3>Something else fits better, if</h3><ul><li>your guests can\'t read yet. They can build with the <a href="/playset/">Build-a-City Play Set</a>.</li><li>you want to stay at the table. <a href="/city-detective/">City Detective</a> has mysteries to solve on a map, and the <a href="/game-night/">Family Game Night Pack</a> has board and card games.</li><li>you have a youth group of teens. <a href="https://everystonespeaks.com/youth/escape-night/">Before the Water Returns</a> is an escape night made for them.</li></ul></div>'
    . '</div></div></section>'
    . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['How old should the children be?', 'They need to read and spell simple words, so about seven and up. For younger readers, choose “Every second letter filled in”. Twelve-year-olds can do it with empty boxes and no hints.'],
      ['How many children can play?', 'One child, or a group of up to about eight. For a bigger party, make a second hunt with other places and send two teams off at the same time.'],
      ['Can I use it again?', 'Yes. You pay once. Next year you type a new name, a new age and new places, and every clue is different.'],
      ['Which places work best?', 'Short ones that everybody knows, such as “under the piano”. A place can have up to 20 letters, A to Z. Don\'t hide anything in an oven, in a dryer or in a place that can lock. Outside, hide the envelopes shortly before the party, in case it rains.'],
      ['What do I need?', 'A printer, seven envelopes, scissors, glue, a few pencils and a small mirror. Color looks best, but every code can be read in black and white, too.'],
      ['What is the treasure?', 'You choose it: a cake, a book, a bag of candy for everyone. The kit has a page to put on top.'],
      ['Is there anything from the Bible in it?', 'Yes. The hunt ends at the Heavenly City, with a verse from Revelation 21 on the last clue. The page on top of the treasure has Matthew 6:21: “For where your treasure is, there your heart will be also.”'],
      ['Where do our names and hiding places go?', 'Only on your paper. The pages are made in your browser, and nothing you type is sent to us.'],
      ['Can I use it with my class or at church?', 'Yes. One purchase is for one family, or for one teacher or leader and the children they look after.'],
      ['Is it part of the Everything Bundle or the membership?', 'No. Those are finished PDFs. This kit makes new pages for every hunt, so it is sold on its own.'],
    ]) . '</section>' . kit_dialog(false),
]);

// The buyer's page. The Worker shows it at /dl/TOKEN/ with the buyer's own script (src/worker.js); opened any other way it only
// says where the link is.
page('/treasure-hunt/maker/', [
  'title' => 'Make your treasure hunt',
  'desc' => 'The page where buyers of the Seven Worlds Treasure Hunt make their PDFs.',
  'class' => 'shop shop-treasure-hunt',
  'noindex' => true, 'og' => 'treasure-hunt',
  'css' => ['kit', 'treasurehunt'], 'js' => ['citypaint', 'founderskit', 'treasurehunt', 'treasurehuntpage'],
  'body' => '<div class="kit-maker" data-treasure="make" ' . $thAttrs . '><section class="wrap section"><!--kit-note-->'
    . '<h1>Make your treasure hunt</h1>'
    . '<div class="kit-closed"><p>This page works from your own link: the one that opened after you paid. If you lost it, write to the support address on your payment receipt and we will send it again.</p><p><a class="btn" href="/treasure-hunt/">See the treasure hunt</a></p></div>'
    . '<div class="kit-open"><p class="lead">Type the name and the places, look at the clues, and save everything as one PDF. Bookmark this page: it makes your next hunt, too.</p>'
    . '<p class="kit-say" data-say aria-live="polite"></p>' . hunt_form(true)
    . '<div class="kit-pick th-also"><h2>Also in the kit</h2><button type="button" class="btn btn-quiet btn-sm" data-all="1">Check everything</button><button type="button" class="btn btn-quiet btn-sm" data-all="0">Uncheck everything</button></div>' . hunt_more(true) . '</div></section>'
    . '<div class="kit-bar kit-open"><div class="wrap kit-bar-in"><p class="kit-state" aria-live="polite"></p><a class="btn btn-quiet kit-again" hidden target="_blank">Open to print</a><a class="btn btn-big kit-get" hidden>Save the PDF</a><button type="button" class="btn btn-big kit-make" disabled>Make my PDF</button><progress max="1" value="0" hidden></progress></div></div>'
    . '<section class="wrap section narrow kit-open" aria-labelledby="tips-h"><h2 id="tips-h">Before the party</h2><ul class="plain-points">'
    . '<li>Print on one side only. The lake can be read through the paper, against a window.</li>'
    . '<li>Use thick paper for the picture in pieces, the explorer cards and the invitations. Plain paper is fine for the rest.</li>'
    . '<li>Changed your mind about a place? Type the new one, uncheck everything, then check that clue and the plan and print those two.</li>'
    . '<li>Two teams? Make the hunt twice, with other places and another color of envelopes.</li>'
    . '<li>The kit is for your own family, or for the children you teach or lead. Please don\'t share the PDFs online or pass on the address of this page.</li></ul>'
    . '<p>Something not working? Write to the support address on your payment receipt, and we will fix it.</p></section>'
    . $thJson . kit_dialog(true) . '<!--kit-script--></div>',
]);

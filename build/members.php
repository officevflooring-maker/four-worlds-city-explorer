<?php
// The lifetime membership of Every Stone Speaks (owner, Dec 24, 2026): the Atlas pages that only its members open.
// The members site, its price and its switch live in the every-stone-speaks project (members/README.md there). This build reads
// the opening day from members/src/locked.json there: empty, and nothing here is locked or advertised. When it is open, the
// whole pages are written to members/site/private/atlas/ there, with their names in members/src/locked-atlas.json, so after
// this build commit both projects. Pages Google already sends people to stay free.
//   MEMBERS_DIR=../every-stone-speaks-members/members php build/build.php     tries it with another copy of that project
define('MEMBERS_DIR', getenv('MEMBERS_DIR') ?: __DIR__ . '/../../every-stone-speaks/members');
const MEMBERS_URL = 'https://members.everystonespeaks.com';   // its links carry referrerpolicy="unsafe-url": they send this page's address, so the members site can count which pages sell
// The guided tours and the City Builder challenges stay free: the free homeschool weeks are built on them.
const MEMBERS_ONLY = [
  '/teachers/question-bank/', '/teachers/discussion-questions-what-makes-a-good-city/', '/teachers/fantasy-city-worldbuilding/', '/teachers/urban-planning-for-students/',
];
// Lines on the site that say everything is free, and what they say while a few pages are for members. members_finish() stops the
// build when one of them is no longer on any page, so a reworded page can't bring an old promise back.
const MEMBERS_SAY = [
  'for warm-ups, discussions and writing prompts. Free to print and share for teaching.' => 'for warm-ups, discussions and writing prompts.',
  ' free discussion questions about how cities work' => ' discussion questions about how cities work',
  ' from seven worlds. The rest of the site stays free.' => ' from seven worlds.',
  'You get your files right after paying, and the rest of The Atlas of Cities stays free.' => 'You get your files right after paying.',
  'Everything on this site stays free. The cities your students built' => 'The cities your students built',
  'Every week, lesson guide, worksheet, tour and game is free, with no account. The shop sells optional printable games and packs, and everything else stays free.'
    => 'Every week plan is free, with its lesson guides, worksheets, tours and games, and no account. The shop sells optional printable games and packs, and a few extra pages, marked with a lock, are for members.',
  'worksheets, glossary and question bank are free to print and share for teaching.' => 'worksheets and glossary are free to print and share for teaching, except the few pages for members.',
  'The Atlas of Cities is free for everyone, with no ads, accounts or personal tracking.' => 'Almost all of The Atlas of Cities is free, with no ads, accounts or personal tracking.',
  'Free, with no sign-up, ads or personal tracking.' => 'Free, except the few with a lock. No sign-up, ads or personal tracking.',
  'Everything on the site stays free either way.' => 'Almost everything on the site is free either way.',
  ', and planning as a career, with free classroom resources.' => ', and planning as a career, with classroom resources.',
  ' free lessons for public school, private school and homeschool' => ' lessons for public school, private school and homeschool',
];
function members_stop($why) { fwrite(STDERR, "members: $why\n"); exit(1); }
// ['open' => day or '', 'packs' => how many shop packs, 'worth' => '$100', 'price' => the price as HTML, in the words of build/members.php there]
function members_offer() {
  static $o = null;
  if ($o !== null) return $o;
  $file = MEMBERS_DIR . '/src/locked.json';
  $open = is_file($file) ? (json_decode(file_get_contents($file), true)['open'] ?? '') : '';
  // never unlock by accident: pages that are locked now stay locked, or the build stops
  if (!$open && str_contains((string)@file_get_contents(PUB . MEMBERS_ONLY[0] . 'index.html'), 'class="mem-box"') && !getenv('MEMBERS_OFF'))
    members_stop("the pages are locked, but $file has no opening day. Get the every-stone-speaks project, or set MEMBERS_OFF=1 to open them to everyone.");
  if (!$open) return $o = ['open' => ''];
  $js = file_get_contents(MEMBERS_DIR . '/src/company.js');
  if (!preg_match('~special: (\d+), later: (\d+), months: (\d+)~', $js, $p) || !preg_match_all('~, price: (\d+) \}~', $js, $sold)) members_stop('no price or packs in members/src/company.js');
  $d = new DateTimeImmutable($open);
  $first = $d->modify('first day of this month')->modify("+$p[3] months");
  $last = $first->modify('+' . (min((int)$d->format('j'), (int)$first->format('t')) - 2) . ' days');
  preg_match_all('~\{ slug: \'([a-z0-9-]+)\'(?![^\n]*free: true)~', $js, $slugs);   // a pack that is free for everyone is no reason to join, so it isn't counted
  $kinds = array_count_values(array_column(json_decode(file_get_contents($file), true)['pages'], 'k'));
  return $o = ['open' => $open, 'slugs' => $slugs[1], 'lessons' => $kinds['lesson'], 'games' => $kinds['game'], 'now' => '$' . (new DateTimeImmutable('today') > $last ? $p[2] : $p[1]) / 100, 'packs' => count($sold[1]), 'all' => count($slugs[1]), 'worth' => '$' . round(array_sum($sold[1]) / 1000) * 10,
    'price' => members_price_html($p[1] / 100, $p[2] / 100, $last)];
}
// The full price crossed out, how much is off, and "$29 NOW" until its last day (owner, Dec 25, 2026). "Full price", not "original":
// nobody has ever paid it. Built in the last 30 days it says "expires soon"; built after the last day it has only the full price.
function members_price_html($now, $later, $last) {
  $today = new DateTimeImmutable('today');
  if ($today > $last) return '<p class="mem-price"><b class="mem-now">$' . $later . '</b></p><p class="mem-until">You pay once.</p>';
  return '<p class="mem-price"><s>Full price $' . $later . '</s> <b class="mem-off">' . (100 - (int)round(100 * $now / $later)) . '% OFF</b> <b class="mem-now">$' . $now . ' NOW</b></p>'
    . '<p class="mem-until">' . ($today > $last->modify('-30 days') ? 'The discount expires soon: it ends ' : 'Huge opening discount until ') . $last->format('F j, Y') . '. You pay once.</p>';
}
function members_open() { return members_offer()['open'] !== ''; }
// Is every printable for sale here in the membership? The words on the pages follow it, so a product sold outside the membership can't make them false.
function members_shop_all() { global $SHOP_INFO; return !array_filter(array_keys($SHOP_INFO), fn($s) => !isset(SHOP_PACKS[$s]) && shop_open($s) && !shop_free($s) && !in_array($s, members_offer()['slugs'], true)); }
// page() hands its page over first: the lines in MEMBERS_SAY, in its words, its description and its data for search engines
$MEMBERS_SAID = [];
function members_say($o) {
  if (!members_open()) return $o;
  $do = function (&$x) {
    global $MEMBERS_SAID;
    if (!is_string($x)) return;
    foreach (MEMBERS_SAY as $was => $now) { $x = str_replace($was, $now, $x, $n); if ($n) $MEMBERS_SAID[$was] = true; }
  };
  foreach (['body', 'desc'] as $k) if (isset($o[$k])) $do($o[$k]);
  if (isset($o['ld'])) array_walk_recursive($o['ld'], $do);
  return $o;
}
function members_locked($path) { return members_open() && in_array($path, MEMBERS_ONLY, true); }

// The whole element that starts at $at, with everything inside it
function members_element($html, $at) {
  preg_match('~\G<(\w+)~', $html, $m, 0, $at);
  $deep = 0; $pos = $at;
  while (preg_match("~<(/?)$m[1]\\b[^>]*>~", $html, $t, PREG_OFFSET_CAPTURE, $pos)) {
    $pos = $t[0][1] + strlen($t[0][0]);
    $deep += $t[1][0] === '/' ? -1 : 1;
    if ($deep === 0) return substr($html, $at, $pos - $at);
  }
  members_stop("a <$m[1]> that never closes");
}
// What everyone else sees: the start of the page, and a box that names the rest. A tour keeps its first two stops.
function members_teaser($path, $body) {
  $tour = str_starts_with($path, '/tours/');
  $re = $tour ? '~<li class="stop" id="([^"]+)">|<section class="read panel" id="(think)"[^>]*>|<section class="cert-box" id="(certificate)"[^>]*>~'
    : ($path === '/teachers/question-bank/' ? '~<section class="qb-world[^>]*>~' : '~<section class="read" aria-labelledby="s\d+">~');
  preg_match_all($re, $body, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
  $cut = [];
  foreach ($m as $i => $x) if (!$tour || $i > 1) $cut[] = members_element($body, $x[0][1]);
  if (count($cut) < 3) members_stop("$path has only " . count($cut) . ' parts to lock');
  $inside = '';
  foreach ($cut as $part) {
    if (!preg_match('~<h2[^>]*>(.*?)</h2>~s', $part, $h)) members_stop("a part of $path has no heading");
    preg_match('~^<\w+[^>]* id="([^"]+)"~', $part, $id) || preg_match('~<h2[^>]* id="([^"]+)"~', $part, $id);
    $inside .= '<li' . ($id ? ' id="' . $id[1] . '"' : '') . '>' . trim(strip_tags($h[1])) . '</li>';
  }
  $o = members_offer();
  $box = '<div class="mem-box"><h2>' . ($tour ? 'The rest of the tour is for members' : 'The whole page is for members') . '</h2><ul class="mem-in">' . $inside . '</ul>' . $o['price']
    . '<p class="mem-go"><a class="btn" href="' . MEMBERS_URL . '/" referrerpolicy="unsafe-url">See everything you get</a> <a class="btn btn-quiet" href="' . MEMBERS_URL . '/atlas' . $path . '">I’m a member: open it</a></p>'
    . '<p class="mem-more">Every Stone Speaks, our Bible lesson site, runs the membership. It also opens ' . $o['all'] . ' printable packs' . (members_shop_all() ? ', all of the Atlas shop’s among them' : '') . '. 90 days money back.</p></div>';
  foreach ($cut as $n => $part) $body = implode($n || $tour ? '' : $box, explode($part, $body, 2));
  if ($tour) $body = preg_replace('~(<ol class="stops">.*?</ol>)~s', '$1' . strtr($box, ['\\' => '\\\\', '$' => '\\$']), $body, 1);
  // no buttons to print, hear or hand out a page that isn't whole
  return preg_replace(['~<p><button [^>]*data-listen.*?</p>~s', '~<p class="gc-p">.*?</p>~s', '~\s*<button [^>]*\bjs-print\b.*?</button>~s', '~<p class="share-note">.*?</p>~s'], '', $body);
}
// The whole page, for the members site: it stands under /atlas/ there, so its pictures, styles and links get new addresses
$MEMBERS_FOUND = [];
function members_whole($path, $html, $o) {
  global $MEMBERS_FOUND;
  $html = preg_replace('~<p class="(?:gc-p|share-note)">.*?</p>~s', '', $html);   // Google Classroom would send the students to the locked page
  $html = preg_replace('~(?<=["\s,(])/(?=(?:assets|css|js|fonts|data)/)~', '/atlas/', $html);
  $html = preg_replace_callback('~(<a\b[^>]* href=")(/(?!atlas/|/)[^"]*)"~', fn($m) => $m[1] . (in_array(preg_replace('~[?#].*~', '', $m[2]), MEMBERS_ONLY, true) ? '/atlas' : SITE_URL) . $m[2] . '"', $html);
  $file = MEMBERS_DIR . '/site/private/atlas' . $path . 'index.html';
  @mkdir(dirname($file), 0777, true);
  file_put_contents($file, $html);
  preg_match('~<main\b.*?</main>~s', $html, $main);
  $plain = fn($x) => trim(preg_replace('~\s+~', ' ', html_entity_decode(strip_tags($x), ENT_QUOTES | ENT_HTML5)));
  if (!preg_match('~<h1[^>]*>(.*?)</h1>~s', $main[0], $t)) members_stop("$path has no title");
  if (!preg_match('~<img [^>]*src="(/atlas/assets/worlds/[a-z]+/(?!guide-)[^"]+)"~', $main[0], $pic)) $pic = [1 => '/atlas/assets/worlds/roman/school-480.webp'];   // the question bank has no pictures
  $d = preg_match('~<p class="lead">(.*?)</p>~s', $main[0], $l) ? $plain($l[1]) : $plain($o['desc']);
  $MEMBERS_FOUND['/atlas' . $path] = ['t' => $plain($t[1]), 'd' => $d, 'k' => 'atlas', 'i' => $pic[1]];
}
function members_finish() {
  global $MEMBERS_FOUND;
  if (!members_open()) return;
  global $MEMBERS_SAID;
  foreach (MEMBERS_SAY as $was => $now) if (!isset($MEMBERS_SAID[$was])) members_stop("no page says any more: $was (MEMBERS_SAY)");
  $pages = [];
  foreach (MEMBERS_ONLY as $p) $pages['/atlas' . $p] = $MEMBERS_FOUND['/atlas' . $p] ?? members_stop("there is no page $p");
  file_put_contents(MEMBERS_DIR . '/src/locked-atlas.json', json_encode(['pages' => $pages], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
  echo count($pages) . " members-only pages written for the members site (commit every-stone-speaks too)\n";
}
// A small lock after links to a members-only page, and the band at the end of the pages for teachers and the shop
function members_marks($path, $body) {
  if (!members_open()) return $body;
  $lock = '<i class="mem-tag" role="img" aria-label="for members"></i>';
  return preg_replace_callback('~(<a\b[^>]* href="(/(?:teachers|tours)/[^"#?]*)(?:#[^"]*)?"[^>]*>)(.*?)</a>~s', function ($m) use ($path, $lock) {
    if (!members_locked($m[2]) || $m[2] === $path || str_contains($m[1], 'aria-hidden')) return $m[0];
    $in = preg_replace('~(<span class="(?:guide|play|tour)-title">[^<]*)</span>~', '$1' . $lock . '</span>', $m[3], 1, $n);
    if (!$n) $in = preg_replace('~</(h2|h3|h4|b|strong)>~', $lock . '</$1>', $m[3], 1, $n);
    return $m[1] . ($n ? $in : $m[3] . $lock) . '</a>';
  }, $body);
}
// On the page of a pack, right under its Buy button: the membership has this one too, and all the others (Dec 25, 2026). These pages are for
// grown-ups who are buying; the guides and games that students open in class don't get it (the site promises no ads there).
// The City Builder has one quiet line about it in its row for grown-ups (owner, Dec 28, 2026; shop_builder_row() in shop.php).
function members_or($path, $body) {
  if (!members_open() || !preg_match('~^/([a-z-]+)/$~', $path, $m)) return $body;
  $o = members_offer();
  $in = in_array($m[1], $o['slugs'], true) ? [$m[1]] : (SHOP_PACKS[$m[1]] ?? []);
  if (!$in || array_diff($in, $o['slugs'])) return $body;   // something the membership doesn't have, like Good & Faithful
  $box = '<div class="mem-or"><p class="mem-or-h">' . (count($in) > 1 ? 'All ' . count($in) . ' of these' : 'This one') . ' and ' . ($o['all'] - count($in)) . ' more packs for ' . $o['now'] . '</p>'
    . '<p>Members of Every Stone Speaks, our Bible lesson site, pay once. They also get ' . $o['lessons'] . ' youth lessons and ' . $o['games'] . ' group games.</p>'
    . '<a class="btn btn-quiet" href="' . MEMBERS_URL . '/" referrerpolicy="unsafe-url">See everything you get</a></div>';
  $seen = preg_replace('~<p class="small shop-note">.*?</p>~s', '$0' . strtr($box, ['\\' => '\\\\', '$' => '\$']), $body, 1, $n);
  if (!$n) members_stop("no Buy button on $path to put the membership under");
  return $seen;
}
function members_band($path) {
  if (!members_open() || members_locked($path) || !preg_match('~^/(?:$|teachers/|tours/|shop/|bundle/|game-night/|classroom-set/|holiday-pack/|free/$|play/$|guided/)~', $path)) return '';
  $o = members_offer();
  // the sum stands next to the price only while the price is far below it (Alex, Dec 31, 2026: "doesn't make sense"); at $100 it isn't
  $words = (int)substr($o['now'], 1) < .8 * (int)substr($o['worth'], 1) ? $o['packs'] . ' printable packs cost about ' . $o['worth'] . ' one by one' : $o['all'] . ' printable packs, one payment';
  return '<aside class="wrap mem-ad" aria-label="Membership"><div><h2>' . $words . '</h2><p>Members of Every Stone Speaks, our Bible lesson site, get all of them' . (members_shop_all() ? ': every pack for sale in this shop' : '') . ', plus '
    . count(MEMBERS_ONLY) . ' classroom pages here and lessons and games for youth groups.</p>' . $o['price'] . '</div><a class="btn" href="' . MEMBERS_URL . '/" referrerpolicy="unsafe-url">See everything you get</a></aside>' . "\n";
}

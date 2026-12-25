<?php
// The lifetime membership of Every Stone Speaks (owner, Dec 24, 2026): the Atlas pages that only its members open.
// The members site, its price and its switch live in the every-stone-speaks project (members/README.md there). This build reads
// the opening day from members/src/locked.json there: empty, and nothing here is locked or advertised. When it is open, the
// whole pages are written to members/site/private/atlas/ there, with their names in members/src/locked-atlas.json, so after
// this build commit both projects. Pages Google already sends people to stay free.
//   MEMBERS_DIR=../every-stone-speaks-members/members php build/build.php     tries it with another copy of that project
define('MEMBERS_DIR', getenv('MEMBERS_DIR') ?: __DIR__ . '/../../every-stone-speaks/members');
const MEMBERS_URL = 'https://members.everystonespeaks.com';
const MEMBERS_ONLY = [
  '/teachers/question-bank/', '/teachers/city-builder-challenges/', '/teachers/discussion-questions-what-makes-a-good-city/',
  '/teachers/fantasy-city-worldbuilding/', '/teachers/urban-planning-for-students/',
  '/tours/life-on-the-nile/', '/tours/medieval-market-town/', '/tours/modern-neighborhoods/', '/tours/robotic-cities/', '/tours/ecological-design/',
];
function members_stop($why) { fwrite(STDERR, "members: $why\n"); exit(1); }
// ['open' => day or '', 'packs' => how many shop packs, 'worth' => '$100', 'price' => '$29 once until ... Then $100.']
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
  return $o = ['open' => $open, 'packs' => count($sold[1]), 'all' => preg_match_all('~\{ slug: \'~', $js), 'worth' => '$' . round(array_sum($sold[1]) / 1000) * 10,
    'price' => '$' . $p[1] / 100 . ' once until ' . $last->format('F j, Y') . '. Then $' . $p[2] / 100 . '.'];
}
function members_open() { return members_offer()['open'] !== ''; }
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
  $box = '<div class="mem-box"><h2>' . ($tour ? 'The rest of the tour is for members' : 'The whole page is for members') . '</h2><ul class="mem-in">' . $inside . '</ul><p class="mem-price">' . h($o['price']) . '</p>'
    . '<p class="mem-go"><a class="btn" href="' . MEMBERS_URL . '/">See the membership</a> <a class="btn btn-quiet" href="' . MEMBERS_URL . '/atlas' . $path . '">I’m a member: open it</a></p>'
    . '<p class="mem-more">Every Stone Speaks, our Bible lesson site, runs the membership. It also opens ' . $o['all'] . ' printable packs, all of the Atlas shop’s among them. 90 days money back.</p></div>';
  foreach ($cut as $n => $part) $body = implode($n || $tour ? '' : $box, explode($part, $body, 2));
  if ($tour) $body = preg_replace('~(<ol class="stops">.*?</ol>)~s', '$1' . strtr($box, ['\\' => '\\\\', '$' => '\\$']), $body, 1);
  // no buttons to print, hear or hand out a page that isn't whole
  return preg_replace(['~<p><button [^>]*data-listen.*?</p>~s', '~<p class="gc-p">.*?</p>~s', '~\s*<button [^>]*\bjs-print\b.*?</button>~s'], '', $body);
}
// The whole page, for the members site: it stands under /atlas/ there, so its pictures, styles and links get new addresses
$MEMBERS_FOUND = [];
function members_whole($path, $html, $o) {
  global $MEMBERS_FOUND;
  $html = preg_replace('~<p class="gc-p">.*?</p>~s', '', $html);   // Google Classroom would send the students to the locked page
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
    $in = preg_replace('~</(h2|h3|h4|b|strong)>~', $lock . '</$1>', $m[3], 1, $n);
    return $m[1] . ($n ? $in : $m[3] . $lock) . '</a>';
  }, $body);
}
function members_band($path) {
  if (!members_open() || members_locked($path) || !preg_match('~^/(?:$|teachers/|tours/|shop/|bundle/|holiday-pack/|free/$|play/$|guided/)~', $path)) return '';
  $o = members_offer();
  return '<aside class="wrap mem-ad" aria-label="Membership"><div><h2>' . $o['packs'] . ' printable packs cost about ' . $o['worth'] . ' one by one</h2><p>Members of Every Stone Speaks, our Bible lesson site, get all of them: every pack in this shop, plus '
    . count(MEMBERS_ONLY) . ' classroom pages here and lessons and games for youth groups.</p><p class="mem-price">' . h($o['price']) . '</p></div><a class="btn" href="' . MEMBERS_URL . '/">See the membership</a></aside>' . "\n";
}

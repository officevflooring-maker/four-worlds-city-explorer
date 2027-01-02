<?php
// Generates the static site into public/. Run: php build/build.php
// Hostinger (or any host) then serves public/ as plain files: no PHP, database or cookies needed.

require __DIR__ . '/config.php';
require __DIR__ . '/data.php';
require __DIR__ . '/artwork.php';
require __DIR__ . '/crosslinks.php';
require __DIR__ . '/seo.php';         // hand-written search titles for some building pages
require __DIR__ . '/teach.php';

const PUB = __DIR__ . '/../public';
// Oldest first; the Heavenly City, the awaited city the Bible promises, comes last.
const WORLD_ORDER = ['egypt', 'roman', 'medieval', 'modern', 'green', 'future', 'heaven'];

// Full worlds (one page per building): content in build/worlds/{world}.php, photo credits in
// build/photos/{world}.json and captions in build/photos/{world}-captions.php.
$WORLD_DATA = [];
$PHOTOS = [];
$PHOTO_CAPTIONS = [];
foreach (WORLD_ORDER as $w) {
  if (is_file(__DIR__ . "/worlds/$w.php")) require __DIR__ . "/worlds/$w.php";
  if (is_file(__DIR__ . "/photos/$w.json")) $PHOTOS[$w] = json_decode(file_get_contents(__DIR__ . "/photos/$w.json"), true);
  if (is_file(__DIR__ . "/photos/$w-captions.php")) require __DIR__ . "/photos/$w-captions.php";
}
require __DIR__ . '/vehicles.php';
require __DIR__ . '/people.php';
require __DIR__ . '/hieroglyphs.php';   // the signs, for the name maker and two places of Ancient Egypt
require __DIR__ . '/race.php';          // a Roman circus and its chariots, for the race and the chariot's page
require __DIR__ . '/crane.php';         // a treadwheel crane that works, for the two crane pages
require __DIR__ . '/wagon.php';         // the parts of a covered wagon, a quiz about them, and three wagons through time
require __DIR__ . '/arms.php';          // coats of arms: shields, symbols, the words of a herald, and three printables
require __DIR__ . '/mosaic.php';        // Roman mosaics: stones, pictures, borders and what lies under a floor
require __DIR__ . '/aqueduct.php';      // Roman aqueducts: the drawings for the two guides, the printables and the game
require __DIR__ . '/eweek.php';         // Engineers Week: five days, three paper bridges and the engineer's log
require __DIR__ . '/water.php';         // clean water: the six machines of a water works, for the game, the guide and the printables

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
function url($path) { return SITE_URL . $path; }

// Builds a responsive <img> from every size of one asset (e.g. aqueduct-960.webp, aqueduct-1600.webp).
function img($world, $name, $alt, $sizes, $attrs = '') {
  // Only {name}-{width}.webp: chariot-arena-480.webp is another picture, not a size of chariot.
  $files = preg_grep('~/' . preg_quote($name, '~') . '-\d+\.webp$~', glob(PUB . "/assets/worlds/$world/$name-*.webp"));
  $set = [];
  foreach ($files as $f) { [$w, $hgt] = getimagesize($f); $set[$w] = [basename($f), $hgt]; }
  if (!$set) { fwrite(STDERR, "missing image $world/$name\n"); return ''; }
  ksort($set);
  $srcset = [];
  foreach ($set as $w => [$file]) $srcset[] = "/assets/worlds/$world/$file {$w}w";
  // The picture a browser falls back to, and the size the page is laid out for, is the first one at least 300 px
  // wide: the 240 px size (tools/make-small.sh) is only one more choice in the list.
  $first = array_key_first($set);
  foreach (array_keys($set) as $wpx) if ($wpx >= 300) { $first = $wpx; break; }
  $last = array_key_last($set);
  $ratioH = round($set[$last][1] * $first / $last);
  return sprintf('<img src="/assets/worlds/%s/%s" srcset="%s" sizes="%s" width="%d" height="%d" alt="%s" decoding="async"%s>',
    $world, $set[$first][0], implode(', ', $srcset), $sizes, $first, $ratioH, h($alt), $attrs ? " $attrs" : '');
}
// At night: an attribute with the picture of a place's lights (tools/make-night.py), if it has one.
function lights_attr($attr, $world, $name) {
  $src = "/assets/worlds/$world/lights-$name.webp";
  return is_file(PUB . $src) ? " $attr=\"$src\"" : '';
}
// A world picture cut down to its drawing, so it fills its frame instead of floating in empty space.
// The bounds come from tools/art-bounds.py (build/art-bounds.json); a picture that already fills its square is left whole.
// $boxPx and $boxVw are how wide the frame is drawn on wide and narrow screens (for the browser's choice of size).
function crop_img($w, $name, $alt, $boxPx, $boxVw, $attrs = '') {
  static $bounds = null;
  if ($bounds === null) $bounds = json_decode((string) @file_get_contents(__DIR__ . '/art-bounds.json'), true) ?: [];
  $b = $bounds["$w/$name"] ?? null;
  if (!$b) return img($w, $name, $alt, "(min-width: 900px) {$boxPx}px, {$boxVw}vw", $attrs);
  [$l, $t, $r, $btm, $shape] = $b;
  $bw = $r - $l; $bh = $btm - $t;
  $sizes = '(min-width: 900px) ' . round($boxPx / $bw) . 'px, ' . round($boxVw / $bw) . 'vw';
  $style = sprintf('--ar:%s;--l:%s%%;--t:%s%%;--s:%s%%', round($bw * $shape / $bh, 4), round(-$l / $bw * 100, 3), round(-$t / $bh * 100, 3), round(100 / $bw, 3));
  return '<span class="crop" style="' . $style . '">' . img($w, $name, $alt, $sizes, $attrs) . '</span>';
}
// What a picture of a place, a vehicle or a person shows, for picture searches and screen readers:
// "Illustration of the aqueduct (Ancient Rome)". Trees, horizons and ground stay empty: they are decoration.
function art_alt($w, $name) {
  global $WORLD_DATA, $WORLDS, $PEOPLE;
  $back = str_starts_with($name, 'rear-') ? ', seen from behind' : '';
  $name = preg_replace('~^rear-~', '', $name);
  $world = $WORLDS[$w]['name'];
  if (isset($WORLD_DATA[$w]['pages'][$name])) return 'Illustration of the ' . strtolower($WORLD_DATA[$w]['pages'][$name]['name']) . $back . " ($world)";
  if (isset($PEOPLE[$w][$name])) return 'Illustration: ' . $PEOPLE[$w][$name][0] . " ($world)";
  return '';
}
function tex($world, $name) { return "/assets/worlds/$world/$name.webp"; }
function asset_v($file) { static $v = []; return $v[$file] ??= substr(md5_file(PUB . $file), 0, 8); }
// Pictures can change under the same name (a new shop picture, a retaken screenshot), and browsers may show their own copy
// of /assets/ for a month (public/_headers). So every picture address in a page carries its file's version, as the CSS and JS do.
// The games' JSON data (<script type="application/json">) and /data/search.json get versions too, since their
// scripts use the addresses as they are; other scripts (JSON-LD, code) stay as they are.
function version_paths($s) {
  return preg_replace_callback('~(?<=["\s,(])/assets/[^"\s,?)]+\.(?:webp|jpe?g|png|svg|gif)(?=[\s",)])~',
    fn($m) => is_file(PUB . $m[0]) ? $m[0] . '?v=' . asset_v($m[0]) : $m[0], $s);
}
function version_assets($html) {
  $parts = preg_split('~(<script\b.*?</script>)~s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
  foreach ($parts as $i => $part) {
    if ($i % 2 && !str_starts_with($part, '<script type="application/json"')) continue;
    $parts[$i] = version_paths($part);
  }
  return implode('', $parts);
}

function world_label($w) { global $WORLDS; return $WORLDS[$w]['name']; }

// Search results show about 155 characters of a description: a longer one ends at its last whole sentence that fits.
function short_desc($d) {
  $plain = html_entity_decode($d, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  if (strlen($plain) <= 160) return $d;
  return preg_match('~^(.{80,159}[.!?])\s~s', $plain, $m) ? h($m[1]) : $d;
}

require_once __DIR__ . '/members.php';   // the pages only members open, and the switch
function page($path, $o) {
  global $WORLDS;
  $o = members_say($o);
  $o['desc'] = short_desc($o['desc']);
  $canonical = url($path);
  $title = h($o['title']);
  // Search results show about 60 characters of a title, so the site's name goes on the end only where it fits.
  $fullTitle = $path === '/' || strlen($o['title'] . ' | ' . SITE_NAME) > 65 ? $title : "$title | " . SITE_NAME;
  // The picture's own version in its address, so a remade picture is fetched fresh, not from a browser's old copy.
  // A page with no share picture of its own takes the one of the first building it shows. Google treats a picture
  // that many pages share as decoration and shows no thumbnail for them in its results, so only the home page uses home.jpg.
  // Pages with no building picture get one that fits their subject; the worksheets get their world's picture.
  static $ogFor = ['/artwork/' => 'egypt/sphinx', '/credits/' => 'egypt/pyramid', '/guided/' => 'roman/forum', '/tours/' => 'roman/aqueduct',
    '/library/' => 'modern/public-library', '/play/card-memory/' => 'egypt/obelisk', '/play/hero-cards/' => 'roman/gladiator-school',
    '/play/word-search/' => 'egypt/scribe-school', '/shop/' => 'roman/shop', '/support/' => 'egypt/market', '/teachers/' => 'modern/school',
    '/teachers/glossary/' => 'egypt/great-library', '/teachers/homeschool/' => 'modern/single-family-house', '/teachers/question-bank/' => 'roman/school',
    '/teachers/worksheets/' => 'roman/records-office', '/teachers/worksheets/plan-a-city/' => 'design-a-city-project', '/teachers/worksheets/city-project-cards/' => 'design-a-city-project', '/teachers/worksheets/city-project-rubric/' => 'design-a-city-project', '/teachers/worksheets/city-needs-poster/' => 'what-does-a-city-need'];
  if (!isset($o['og']) && isset($ogFor[$path]) && is_file(PUB . "/assets/og/$ogFor[$path].jpg")) $o['og'] = $ogFor[$path];
  if (!isset($o['og']) && preg_match('~^/teachers/worksheets/([a-z]+)-(?:vocabulary|word-search)/$~', $path, $wm) && is_file(PUB . "/assets/og/$wm[1].jpg")) $o['og'] = $wm[1];
  if (!isset($o['og']) && $path !== '/' && preg_match_all('~/assets/(?:worlds|thumbs)/([a-z]+)/([a-z0-9-]+?)(?:-(?:240|480|960|1600))?\.webp~', $o['body'] ?? '', $m, PREG_SET_ORDER)) {
    foreach ($m as $hit) if (is_file(PUB . "/assets/og/$hit[1]/$hit[2].jpg")) { $o['og'] = "$hit[1]/$hit[2]"; break; }
  }
  $ogFile = '/assets/og/' . ($o['og'] ?? 'home') . '.jpg';
  $ogImage = url($ogFile) . '?v=' . asset_v($ogFile);
  $ogType = $o['ogType'] ?? 'website';
  $ogAlt = h($o['ogAlt'] ?? $o['title']);
  $robots = !empty($o['noindex']) ? 'noindex, follow' : 'index, follow, max-image-preview:large';
  $bodyClass = $o['class'] ?? '';
  // The home page carries the tags that prove the site is ours to Google Search Console and Pinterest (build/config.php)
  $verify = '';
  if ($path === '/') foreach (['google-site-verification' => GOOGLE_VERIFY, 'p:domain_verify' => PINTEREST_VERIFY] as $name => $code)
    if ($code) $verify .= '<meta name="' . $name . '" content="' . h($code) . '">' . "\n";
  $cssV = asset_v('/css/site.css');
  $jsV = asset_v('/js/site.js');
  // Page-only styles (city builder) and scripts (city builder, quiz), from public/css/{name}.css and public/js/{name}.js.
  $moreJs = $moreCss = '';
  foreach ($o['css'] ?? [] as $name) $moreCss .= "<link rel=\"stylesheet\" href=\"/css/$name.css?v=" . asset_v("/css/$name.css") . "\">\n";
  foreach ($o['js'] ?? [] as $name) $moreJs .= "<script src=\"/js/$name.js?v=" . asset_v("/js/$name.js") . "\" defer></script>\n";
  $ld = '';
  foreach ($o['ld'] ?? [] as $block) {
    // The page's main block names its picture too, which Google may use as the thumbnail in its results.
    if (!isset($block['image']) && in_array($block['@type'] ?? '', ['LearningResource', 'Article', 'WebPage', 'CollectionPage', 'AboutPage', 'ItemPage', 'CreativeWork', 'Game', 'VideoGame', 'SoftwareApplication', 'Book'], true)) $block['image'] = $ogImage;
    $ld .='<script type="application/ld+json">' . json_encode($block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
  }
  // The worlds sit in the middle of the header, the other pages beside Search (site.css).
  $nav = $navMore = '';
  $links = [];
  foreach (WORLD_ORDER as $w) $links["/worlds/$w/"] = $WORLDS[$w]['short'];
  $links['/play/'] = 'Play';
  $links['/teachers/'] = 'Teachers';
  $links['/artwork/'] = 'Artwork';
  $links['/shop/'] = 'Shop';
  // The menu's sections: Compare is part of Play, the guided tours of Teachers, and each product of the Shop.
  $section = $path;
  if (str_starts_with($path, '/compare/')) $section = '/play/';
  elseif (str_starts_with($path, '/tours/') || $path === '/guided/') $section = '/teachers/';
  elseif (in_array($path, array_column($GLOBALS['SHOP_INFO'] ?? [], 1))) $section = '/shop/';
  foreach ($links as $href => $label) {
    $cur = $href === $path ? ' aria-current="page"' : ($href !== '/' && str_starts_with($section, $href) ? ' aria-current="true"' : '');
    $wc = str_starts_with($href, '/worlds/') ? ' class="nav-' . basename($href) . '"' : '';
    // a world link carries its full name for the phone menu (site.css shows one or the other)
    $text = $wc ? '<span class="nl-short">' . h($label) . '</span><span class="nl-full">' . h($GLOBALS['WORLDS'][basename($href)]['name']) . '</span>' : h($label);
    $li = "<li><a href=\"$href\"$cur$wc>$text</a></li>";
    if ($wc) $nav .= $li; else $navMore .= $li;
  }
  $year = date('Y');
  $help = HELP_EMAIL;
  // free pages end with one or two things from the shop that fit them (build/shop.php)
  if (function_exists('shop_promo_for')) $o['body'] .= shop_promo_for($path);
  $sister = SISTER_URL;
  $game = GAME_URL;
  $pinterest = PINTEREST_URL;
  // Shared full-screen viewer for any page with .lb image buttons (Roman pages, Artwork).
  $lightbox = empty($o['lightbox']) ? '' : <<<HTML
<dialog class="lightbox" aria-labelledby="lb-title">
  <div class="lb-bar">
    <p id="lb-title" class="lb-title"></p>
    <div class="lb-actions">
      <button type="button" class="btn btn-quiet lb-full">Full screen</button>
      <a class="btn btn-quiet lb-save" href="#" download>Save</a>
      <button type="button" class="btn btn-quiet lb-print">Print</button>
      <button type="button" class="lb-close" aria-label="Close">&times;</button>
    </div>
  </div>
  <div class="lb-stage">
    <button type="button" class="lb-step lb-prev" aria-label="Previous image">&larr;</button>
    <img class="lb-img" alt="">
    <button type="button" class="lb-step lb-next" aria-label="Next image">&rarr;</button>
  </div>
  <p class="lb-credit"></p>
</dialog>
<div class="print-sheet" aria-hidden="true"><img alt=""><p></p></div>
HTML;
  // A members-only page (build/members.php): everyone sees its start and a box; the whole page goes to the members site below
  $whole = [$o['body'], $ld];
  if (members_locked($path)) {
    $o['body'] = members_teaser($path, $o['body']);
    $ld = preg_replace('~<script type="application/ld\+json">\{"@context":"[^"]*","@type":"(?!BreadcrumbList|FAQPage).*?</script>\n~s', '', $ld);
  }
  $seen = members_or($path, members_marks($path, $o['body']));
  $band = members_band($path);
  if ($band && $path === '/shop/') { $seen = preg_replace('~</section>~', "</section>\n" . strtr($band, ['\\' => '\\\\', '$' => '\$']), $seen, 1); $band = ''; }   // the offer first in the shop
  if ($band || $seen !== $o['body'] || members_locked($path)) $moreCss .= '<link rel="stylesheet" href="/css/members.css?v=' . asset_v('/css/members.css') . "\">\n";
  $gcMark = str_contains($o['body'], 'btn-quiet gc') ? ' Google Classroom is a trademark of Google Inc.' : '';
  $html = <<<HTML
<!doctype html>
<html lang="en" data-pp-totals="{$GLOBALS['ppTotals']}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$fullTitle}</title>
<meta name="description" content="{$o['desc']}">
<meta name="robots" content="{$robots}">
{$verify}<link rel="canonical" href="{$canonical}">
<meta name="theme-color" content="#f7f5f0">
<meta property="og:type" content="{$ogType}">
<meta property="og:site_name" content="{$GLOBALS['siteNameH']}">
<meta property="og:title" content="{$title}">
<meta property="og:description" content="{$o['desc']}">
<meta property="og:url" content="{$canonical}">
<meta property="og:image" content="{$ogImage}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{$ogAlt}">
<meta property="og:locale" content="en_US">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon-32.png" sizes="32x32" type="image/png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="/css/site.css?v={$cssV}">
{$moreCss}<script src="/js/site.js?v={$jsV}" defer></script>
{$moreJs}{$ld}</head>
<body class="{$bodyClass}">
<a class="skip" href="#main">Skip to main content</a>
<header class="site-header">
  <div class="wrap header-inner">
    <a class="brand" href="/"><img src="/assets/brand/aoc-icon-64.webp" width="32" height="32" alt=""> <span>The Atlas of Cities</span></a>
    <nav aria-label="Main" id="main-nav"><ul class="nav-worlds">{$nav}</ul><ul class="nav-more">{$navMore}</ul></nav>
    <div class="hdr-tools">
      <a class="hdr-search" href="/search/"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="m15.5 15.5 5 5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg><span>Search</span></a>
      <button type="button" class="menu-btn" aria-expanded="false" aria-controls="main-nav" hidden><span class="menu-icon" aria-hidden="true"></span><span class="menu-text">Menu</span></button>
    </div>
  </div>
</header>
<main id="main" tabindex="-1">
{$seen}
</main>
{$band}<footer class="site-footer">
  <div class="wrap footer-inner">
    <img class="footer-logo" src="/assets/brand/atlas-emblem-200.webp" srcset="/assets/brand/atlas-emblem-200.webp 200w, /assets/brand/atlas-emblem-400.webp 400w" sizes="110px" width="200" height="192" alt="" loading="lazy" decoding="async">
    <div>
      <p><strong>The Atlas of Cities: Past, Present and Imagined</strong> - a free educational project about how cities work, for classrooms and <a href="/teachers/homeschool/">homeschool families</a>.</p>
      <p>No accounts, no ads, no personal tracking. <a href="/about/">About</a> · <a href="/about/#contact">Contact</a> · <a href="/support/">Support this project</a> · <a href="/about/#privacy">Privacy</a> · <a href="/search/">Find a page</a> · <a href="/about/#sources">Sources</a> · <a href="/credits/">Photo credits</a> · <a href="/shop/">Shop</a> · <a href="/free/">Free sampler</a> · <a href="{$pinterest}" rel="noopener">Pinterest</a></p>
      <div class="footer-sites" role="group" aria-label="Our other sites">
        <a href="{$game}"><img src="/assets/brand/good-and-faithful-320.webp" width="320" height="239" alt="Good &amp; Faithful" loading="lazy" decoding="async"><span><small>A Christian family game: chores, school and Bible verses become quests</small><i>goodandfaithfulgame.com</i></span></a>
        <a href="{$sister}"><img src="/assets/brand/every-stone-speaks-320.webp" width="320" height="273" alt="Every Stone Speaks" loading="lazy" decoding="async"><span><small>Free Bible lessons for kids, in pictures</small><i>everystonespeaks.com</i></span></a>
      </div>
      <p class="small">&copy; {$year} Babko FMC LLC, which owns and runs The Atlas of Cities. The illustrations are free to use under CC BY 4.0 with credit. Photos of real places are by the photographers credited with each one.{$gcMark} Questions: <a href="mailto:{$help}">{$help}</a></p>
    </div>
  </div>
</footer>
{$lightbox}
</body>
</html>

HTML;
  // the page's fingerprint, for its date in the sitemap: its own words, not the header, footer, share button or picture versions
  $GLOBALS['pageMarks'][$path] = md5($o['title'] . $o['desc'] . preg_replace('~\?v=\w+|<p class="gc-p">.*?</p>| <a class="btn btn-quiet gc\b.*?</a>~s', '', $o['body']));
  $file = PUB . ($path === '/' ? '/index.html' : (str_ends_with($path, '.html') ? $path : $path . 'index.html'));
  @mkdir(dirname($file), 0777, true);
  if (members_locked($path)) members_whole($path, version_assets(str_replace(["\n$seen\n</main>", "$ld</head>"], ["\n$whole[0]\n</main>", "$whole[1]</head>"], $html)), $o);
  file_put_contents($file, version_assets($html));
  echo "wrote $path\n";
}

// The letter list on the A to Z pages: # and A to Z always, so the grid has full rows; a letter with nothing is greyed.
function az_jump($have, $id) {
  $o = '';
  foreach (array_merge(['#'], range('A', 'Z')) as $l) {
    $o .= in_array($l, $have, true) ? '<li><a href="#' . $id($l) . '">' . $l . '</a></li>'
      : '<li><span class="az-off" title="Nothing starts with ' . ($l === '#' ? 'a number' : $l) . '">' . $l . '</span></li>';
  }
  return $o;
}

// "Share to Google Classroom": a plain link to Google's own share page with this page's address in it, so nothing goes to Google
// before it is pressed. Google's rules for it (developers.google.com/workspace/classroom/brand): its icon as it is, on the left and
// at least 32 pixels wide, these words, and the line about its trademark (in the footer of every page with the button).
// classroom_line() puts it on a line of its own. Presses are counted like the Buy buttons (site.js).
function classroom_btn($path, $small = false) {
  return ' <a class="btn btn-quiet gc' . ($small ? ' btn-sm' : '') . '" href="https://classroom.google.com/share?url=' . rawurlencode(url($path)) . '" target="_blank" rel="noopener nofollow">'
    . '<img src="/assets/brand/google-classroom.svg" width="32" height="32" alt="">Share to Google Classroom<span class="sr-only"> (opens in a new tab)</span></a>';
}
function classroom_line($path, $small = false) { return '<p class="gc-p">' . ltrim(classroom_btn($path, $small)) . '</p>'; }

function crumbs($items) {
  $list = [];
  foreach ($items as $i => [$name, $path]) $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => url($path)];
  return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

function learning($name, $desc, $path, $about) {
  return [
    '@context' => 'https://schema.org', '@type' => 'LearningResource',
    'name' => $name, 'description' => $desc, 'url' => url($path), 'inLanguage' => 'en',
    'learningResourceType' => 'Interactive resource', 'isAccessibleForFree' => true,
    'educationalUse' => 'Discussion, observation', 'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => 'student, teacher, parent'],
    'about' => $about, 'isPartOf' => ['@type' => 'WebSite', 'name' => SITE_NAME, 'url' => url('/')],
  ];
}

$GLOBALS['siteNameH'] = h(SITE_NAME);
// Places per world, for passport progress on every page (public/js/site.js).
$GLOBALS['ppTotals'] = implode(' ', array_map(fn($w) => "$w:" . count($WORLD_DATA[$w]['pages']), WORLD_ORDER));

require __DIR__ . '/streets.php';       // who walks and drives on the world maps, and the button that stops them
require __DIR__ . '/worldpages.php';
require __DIR__ . '/shop.php';          // before the pages that point to the shop
require __DIR__ . '/tours.php';         // before the teacher guides and the home page, which list the tours
require __DIR__ . '/stories.php';       // picture-book stories (uses world_tour() from worldpages.php)
require __DIR__ . '/teachpages.php';
// The world maps and their pages, after the tours they point to.
foreach (WORLD_ORDER as $w) { full_world($w); if (!empty($PEOPLE[$w])) people_page($w); }
require __DIR__ . '/herocards.php';    // the cards, for the Play page's picture of them
require __DIR__ . '/citydetective.php'; // City Detective: its stories, and its band for the Play page and City Builder
require __DIR__ . '/play.php';
require __DIR__ . '/hieropage.php';     // write your name in hieroglyphs: after the Play page, whose cards it uses
require __DIR__ . '/racepage.php';      // the chariot race: after the Play page too
require __DIR__ . '/armspage.php';      // make your own coat of arms: the same
require __DIR__ . '/mosaicpage.php';    // make your own Roman mosaic: the same
require __DIR__ . '/aqueductpage.php';  // build an aqueduct: the same
require __DIR__ . '/waterpage.php';     // clean the water: the same
hc_page();                             // after play.php, whose game_extras() it uses
require __DIR__ . '/classroom.php';
require __DIR__ . '/teachhub.php';     // after the Play page and the printables, whose pictures it shows
require __DIR__ . '/homeschool.php';
require __DIR__ . '/unitpages.php';      // a page for each of its weeks
require __DIR__ . '/classmap.php';      // every student's city on one map: after the Play page, whose pieces it uses
require __DIR__ . '/founderskit.php';   // the City Founder's Kit: after the class map, whose list of pieces it uses
require __DIR__ . '/classatlas.php';    // the Class Atlas Kit: after both, whose pieces and pens it uses
require __DIR__ . '/detectivepages.php'; // and its pages, after the kit, whose cities and pens it uses
require __DIR__ . '/citymail.php';      // City Mail: letters from the people in a visitor's city, after the kit, too
require __DIR__ . '/treasurehunt.php';   // the treasure hunt: after the hieroglyphs, whose signs it uses, and the kit
require __DIR__ . '/egyptmarket.php';   // The Market Without Money
require __DIR__ . '/cityunit.php';      // The City Unit, which has that kit in it
require __DIR__ . '/tenyears.php';      // Ten Years Later: after the Class Atlas Kit, whose example class it uses
require __DIR__ . '/citycourse.php';    // and the unit together with it
require __DIR__ . '/home.php';

// ---------- Compare ----------
$rows = '';
foreach ($COMPARE as [$key, $label, $question, $cells]) {
  $li = '';
  foreach (WORLD_ORDER as $w) {
    [$imgName, $name, $prompt] = $cells[$w];
    // Link to the building page: the one named in the data, or a page with the same name as the image.
    $page = $cells[$w][3] ?? (isset($WORLD_DATA[$w]['pages'][$imgName]) ? $imgName : null);
    // A card whose picture has its own page: the heading is the link. A card that points to a related page names that
    // page in its link. A card with no page (the street pictures) says so, and looks plainer (site.css).
    $href = $page ? '/worlds/' . $w . '/' . $page . '/' : '';
    $own = $page && $page === $imgName;
    $head = $own ? '<a href="' . $href . '">' . h($name) . '</a>' : h($name);
    $more = $own ? '' : ($page ? '<p class="cmp-more">Read more: <a href="' . $href . '">' . h($WORLD_DATA[$w]['pages'][$page]['name']) . '</a></p>'
      : '<p class="cmp-more cmp-none">A street picture, with no page of its own</p>');
    $art = str_starts_with($imgName, 'ground-')
      ? '<img class="tex-img" src="' . tex($w, $imgName) . '" width="512" height="512" alt="' . h("$name in the {$WORLDS[$w]['name']} city, seen from above") . '" loading="lazy">'
      : img($w, $imgName, "$name in the {$WORLDS[$w]['name']} city", '(min-width: 1000px) 230px, 45vw', 'loading="lazy"');
    $li .= '<li class="cmp-cell world-' . $w . ($page ? ' cmp-linked' : ' cmp-plain') . '"><p class="tag">' . h($WORLDS[$w]['name']) . '</p><div class="cmp-art">' . $art . '</div>'
      . '<h3>' . $head . '</h3><p>' . h($prompt) . '</p>' . $more . '</li>';
  }
  $rows .= '<section class="cmp-row" id="' . $key . '" aria-labelledby="cmp-' . $key . '"><h2 id="cmp-' . $key . '">' . h($label) . '</h2>'
    . '<p class="cmp-q">' . h($question) . '</p><ul class="cmp-grid">' . $li . '</ul></section>';
}
$jump = '';
foreach ($COMPARE as [$key, $label]) $jump .= '<li><a href="#' . $key . '">' . h($label) . '</a></li>';
page('/compare/', [
  'title' => 'Compare the Worlds: water, gathering, travel, goods and nature',
  'desc' => h('One city question, seven worlds: compare how ancient Egypt, Rome, a medieval town, a modern town, a green forest city, Mars and a heavenly city provide water, travel and more.'),
  'class' => 'compare',
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/play/">Play</a></li><li aria-current="page">Compare the worlds</li></ol></nav>
</div>
<section class="wrap section page-head">
  <h1>Compare the worlds</h1>
  <p class="big-q">How could a city provide water, places to gather, safe travel, goods and room for nature?</p>
  <p class="lead">Look at the same need in all seven worlds. Egypt, Rome and the Medieval Kingdom are historical, and the Heavenly City shows what the Bible promises. The other worlds are design ideas, so treat them as ideas to test, not facts.</p>
  <nav aria-label="Themes on this page"><ul class="jump">{$jump}</ul></nav>
</section>
<div class="wrap">{$rows}</div>
<section class="wrap section panel discuss" aria-labelledby="disc-h">
  <h2 id="disc-h">Talk it over</h2>
  <ul>
    <li>Which world's idea would work best where you live? Why?</li>
    <li>What does every world need, no matter the time or technology?</li>
    <li>Which ideas sound good but might leave some people out?</li>
  </ul>
  <p><button type="button" class="btn btn-quiet js-print">Print this page</button></p>
</section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Compare the worlds', '/compare/']]),
    learning('Compare the Worlds', 'Compare how seven city settings provide water, gathering places, safe travel and room for nature.', '/compare/', 'City design and infrastructure')],
]);

// ---------- About ----------
$srcList = '';
$srcTotal = 0;
foreach ($WORLD_DATA as $w => $D) {
  // one folded list per world, so the page stays short (the text is still in the page for search engines)
  $srcTotal += count($D['sources']);
  $srcList .= '<details class="src-world world-' . $w . '"><summary><span>' . h($WORLDS[$w]['name']) . '</span> <span class="src-n">' . count($D['sources']) . ' sources</span></summary><ul class="sources">';
  foreach ($D['sources'] as $s) $srcList .= '<li>' . h($s) . '</li>';
  $srcList .= '</ul></details>';
}
$sister = SISTER_URL;
$help = HELP_EMAIL;
$aboutPay = shop_etsy() ? "on Etsy, under Etsy's own privacy policy. This site never sees payment or personal details."
  : "on Stripe's secure checkout, under Stripe's own privacy policy. This site never sees card details, names or email addresses. To give each buyer their download page, our server keeps a note of the order: what was bought, the price and the date, and nothing about the buyer.";
// The email list's paragraph, only while the list is open (EMAIL_LIST in config.php)
$listPrivacy = !EMAIL_LIST ? '' : <<<HTML
  <p id="email-list">The one form is the email list on the <a href="/free/">free sampler</a> page, for parents, teachers and other grown-ups. Joining is optional: the sampler downloads without it. If you join, we keep your email address, the day you joined and the page you joined on, and nothing else. We use it only to write a few times a year with new free pages, new packs and shop news, and we never share or sell it. When we choose an email service to send these emails, we will name it here. You can <a href="/free/remove/">leave the list</a> at any time, and your address is deleted; that page also removes an address a child entered by mistake. To stop robots filling the list, Cloudflare, our web host, briefly limits how many tries one connection can make. We don't store IP addresses.</p>

HTML;
page('/about/', [
  'title' => 'About, privacy and artwork',
  'desc' => h('About The Atlas of Cities: a free educational website with no accounts, ads or personal tracking. Privacy, accessibility, artwork reuse and sources.'),
  'class' => 'about',
  'body' => <<<HTML
<section class="wrap section page-head narrow">
  <img class="about-logo" src="/assets/brand/atlas-wordmark-360.webp" srcset="/assets/brand/atlas-wordmark-360.webp 360w, /assets/brand/atlas-wordmark-720.webp 720w" sizes="(min-width: 640px) 220px, 180px" width="360" height="364" alt="The Atlas of Cities">
  <h1>About this project</h1>
  <p class="lead">The Atlas of Cities is a free educational and creative website. It uses illustrated cities to help visitors notice how cities work and think about what makes a good place to live.</p>
  <nav aria-label="On this page"><ul class="jump about-jump"><li><a href="#worlds-are">The worlds</a></li><li><a href="#owner">Who we are</a></li><li><a href="#contact">Contact</a></li><li><a href="#privacy">Privacy</a></li><li><a href="#accessibility">Accessibility</a></li><li><a href="#artwork">Artwork and reuse</a></li><li><a href="#sources">Sources</a></li></ul></nav>

  <h2 id="worlds-are">What each world is</h2>
  <p><strong>Ancient Egypt</strong>, <strong>ancient Rome</strong> and the <strong>Medieval Kingdom</strong> are historical settings. Each of their building pages keeps history separate from the artist's interpretation and lists the sources it is based on. The illustrations are not exact reconstructions; photos of real sites show what survives today.</p>
  <p>The <strong>modern town</strong> is imagined, but its pages explain real buildings, vehicles and systems: why towns need them, how they are built and who they serve.</p>
  <p>The <strong>Green World</strong> is drawn from real nature: its buildings are design ideas from forests, water and plants, each paired with real nature-based technology. The <strong>robotic future</strong> is speculative. Neither describes a real culture or a prediction. Each page uses labels so you always know what you are reading:</p>
  <ul>
    <li><span class="badge badge-fact">History</span> and <span class="badge badge-fact">Real world</span> facts about the past and about real places, technology and research, with sources.</li>
    <li><span class="badge badge-art">Nature design</span>, <span class="badge badge-art">Imagined</span> and <span class="badge badge-art">In the painting</span> describe a building or place as the artist drew it.</li>
    <li><span class="badge badge-spec">Possible future</span> ideas being researched or proposed, which may or may not happen.</li>
  </ul>
  <p>The <strong>Heavenly City</strong> is the holy city the Bible promises, the new Jerusalem, that God's people await (Revelation 21:2). Its paintings are an artist's picture of it from the Bible's words. As you explore it, its <span class="badge badge-belief">Gospel</span> sections tell the story of Jesus in 35 parts, as the Bible tells it, with chapter and verse, and its <span class="badge badge-belief">Bible</span> sections share more words from Scripture. A few Green World pages also share Bible verses about God the Creator. Bible quotations are from the Berean Standard Bible, which is in the public domain.</p>
  <p id="sister">Our sister site, <a href="{$sister}">Every Stone Speaks</a>, uses pictures from all seven worlds for free Bible lessons for kids, families and Sunday schools: a walk through seven cities, from the first garden to the city God is preparing, where every building points to Jesus.</p>

  <h2 id="owner">Who owns it</h2>
  <p>The Atlas of Cities is owned and run by Babko FMC LLC, which also owns <a href="{$sister}">Every Stone Speaks</a> and <a href="https://goodandfaithfulgame.com/">Good &amp; Faithful</a>. Babko FMC LLC owns this site and the illustrations, guides, games and printables made for it. Bible quotations are in the public domain, and each photo of a real place belongs to the photographer credited with it.</p>
  <p id="contact">Questions, ideas or a mistake to report: write to <a href="mailto:{$help}">{$help}</a>.</p>

  <h2 id="privacy">Privacy</h2>
  <p>This site has no accounts, comments, chat or ads. It sets no cookies and loads nothing from other websites. We only count page opens and button clicks, as plain numbers with nothing about you (see below). Our web host may keep standard server logs.</p>
  <p>The "Share to Google Classroom" buttons are plain links. Nothing goes to Google until you press one: then Google's own page opens, with the address of our page in it.</p>
{$listPrivacy}  <p id="counting">We do count how often each page is opened, which website a visit came from, and how often a Buy, download or share button is clicked, so we know what is useful. The count is a plain number kept on our own server. It stores no cookie, no IP address and nothing about you or your device, and it is not shared with anyone.</p>
  <p>Passport stamps, quiz scores, the cities you build and the days you tick in a homeschool week are saved only in your own browser and never sent anywhere. You can clear them on the <a href="/play/passport/">passport page</a>.</p>
  <p>Things in <a href="/shop/">the shop</a> are paid for {$aboutPay}</p>

  <h2 id="accessibility">Accessibility</h2>
  <p>Every building is listed in text as well as on the map. The site works with a keyboard and screen readers, respects reduced-motion settings, and has no autoplay or flashing effects.</p>

  <h2 id="artwork">Artwork and reuse</h2>
  <p>The illustrations of the seven worlds were made with the help of AI image tools, then chosen and checked by people. Babko FMC LLC shares all of them free for everyone to use, under the <a href="https://creativecommons.org/licenses/by/4.0/" rel="license">Creative Commons Attribution 4.0 (CC BY 4.0)</a> license. You can copy, print, change, share and use them for any purpose, including in lessons, books, websites and commercial projects. The only condition is to credit them, for example: "Illustration: The Atlas of Cities".</p>
  <p>Save or print any of them from the <a href="/artwork/">Artwork</a> page.</p>
  <p>The <a href="/teachers/">teacher guides</a>, worksheets, glossary and question bank are free to print and share for teaching. Please credit The Atlas of Cities.</p>
  <p>Photos of real places come from Wikimedia Commons and are public domain or shared under Creative Commons licenses. Each photo is credited where it appears, and all licenses are listed on the <a href="/credits/">photo credits</a> page.</p>

  <h2 id="sources">Sources</h2>
  <p>The building pages are based on {$srcTotal} sources. Open a world to see its list. Each building page also lists the sources it uses.</p>
  {$srcList}
  <p class="small"><a href="#main">Back to the top</a></p>
</section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['About', '/about/']])],
]);

// ---------- Support: visitors help by buying from the shop ----------
// (until a product has its store link, the note says the shop is coming soon)
$shopNote = array_filter(array_keys(SHOP), 'shop_open')
  ? 'Printable board games, an activity book, classroom packs, posters' . (shop_paused('life-rpg') ? ' and a calendar.' : ' and the Life RPG game.')
  : 'Coming soon: printable board games, an activity book, classroom packs, posters and the Life RPG game.';
$supportPay = shop_etsy() ? 'Etsy' : 'Stripe, our payment service';
page('/support/', [
  'title' => 'Support this free project',
  'desc' => h('The Atlas of Cities is free for everyone, with no ads, accounts or personal tracking. Buying from the shop helps add new worlds and fact-checking.'),
  'class' => 'support',
  'body' => <<<HTML
<section class="wrap section page-head narrow">
  <p class="tag">Support</p>
  <h1>Help keep it free</h1>
  <p class="lead">The Atlas of Cities is free for everyone, with no ads, accounts or personal tracking. If it helps your class or your family, you can help it grow by buying something from the shop.</p>
  <p><a class="btn btn-big" href="/shop/">Visit the shop</a></p>
  <p class="small">{$shopNote}</p>
  <h2>What support pays for</h2>
  <ul class="plain-points">
    <li>New worlds, buildings, vehicles and guided tours.</li>
    <li>Printable packs and worksheets for classrooms.</li>
    <li>Fact-checking by teachers and historians.</li>
    <li>Hosting, so the site stays fast and free.</li>
  </ul>
  <h2>Before you buy</h2>
  <ul class="plain-points">
    <li>Buying is optional. Everything on the site stays free either way.</li>
    <li>Payments and personal details are handled by {$supportPay}, under its own privacy policy. This site never sees them.</li>
    <li>Under 18? Please ask a parent or guardian first.</li>
  </ul>
  <h2>Free ways to help</h2>
  <ul class="plain-points">
    <li>Share the site with a teacher, school or family.</li>
    <li>Use the illustrations in your lessons and projects, with the credit "Illustration: The Atlas of Cities".</li>
  </ul>
</section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Support', '/support/']])],
]);

// ---------- Coming later ----------
page('/library/', [
  'title' => 'Art collection',
  'desc' => h('The art collection of The Atlas of Cities is now on the Artwork page, where you can view, save and print every illustration.'),
  'noindex' => true,
  'body' => <<<HTML
<section class="wrap section page-head narrow">
  <h1>Art collection</h1>
  <p class="lead">Every illustration is now on the <a href="/artwork/">Artwork</a> page, where you can view, save and print it.</p>
</section>
HTML,
]);

// ---------- Artwork: every supplied illustration, by world ----------
// Which building page each illustration belongs to, so cards can link to "Read about it".
$pageBySrc = [];
foreach ($WORLD_DATA as $w => $D) foreach ($D['pages'] as $slug => $r) $pageBySrc[$w][artwork_name($r['src'])] = $slug;
$artSections = '';
$artJump = '';
$artTotal = 0;
$artLd = [];
foreach (WORLD_ORDER as $w) {
  $groups = array_fill_keys(array_keys($ART_GROUPS), '');
  $count = 0;
  $files = glob(PUB . "/assets/artwork/$w/*-thumb.webp");
  natsort($files);
  foreach ($files as $thumb) {
    $name = basename($thumb, '-thumb.webp');
    $slug = $pageBySrc[$w][$name] ?? null;
    if (!$slug && str_ends_with($name, '-back') && ($front = $pageBySrc[$w][substr($name, 0, -5)] ?? null)) { $slug = $front; $ART_TITLES[$w][$name] = $WORLD_DATA[$w]['pages'][$front]['name'] . ' (back view)'; }
    if (isset($PEOPLE[$w][$name])) $ART_TITLES[$w][$name] = $PEOPLE[$w][$name][0];
    $title = $slug && !isset($ART_TITLES[$w][$name]) ? $WORLD_DATA[$w]['pages'][$slug]['name'] : ($ART_TITLES[$w][preg_replace('/^ground-/', '', $name)] ?? $ART_COMMON[$name] ?? ucfirst(str_replace('-', ' ', $name)));
    $group = str_starts_with($name, 'vehicle-') ? 'vehicles' : (preg_match('/^(people|worker)-/', $name) ? 'people' : null);
    $group ??= str_starts_with($name, 'construction-') ? 'construction'
      : (preg_match('/^ground-tree-|^trees$/', $name) ? 'trees' : (str_starts_with($name, 'ground-') ? 'ground' : 'buildings'));
    $full = "/assets/artwork/$w/$name.webp";
    [$tw, $th] = getimagesize($thumb);
    [$fw, $fh] = getimagesize(PUB . $full);
    $label = "{$WORLDS[$w]['name']}: $title";
    $more = $slug ? ' <a class="art-more" href="/worlds/' . $w . '/' . $slug . '/">Read about it</a>' : ($group === 'people' ? ' <a class="art-more" href="/worlds/' . $w . '/people/#' . $name . '">Meet them</a>' : '');
    $groups[$group] .= '<li class="art-card"><button type="button" class="lb art-thumb" data-full="' . $full . '" data-title="' . h($label) . '" data-credit="Illustration: The Atlas of Cities, free to use under CC BY 4.0 (' . $fw . ' x ' . $fh . ' pixels)" data-download="' . "atlas-of-cities-$w-$name.webp" . '" aria-label="View full size: ' . h($label) . '">'
      . '<img src="/assets/artwork/' . $w . '/' . $name . '-thumb.webp" width="' . $tw . '" height="' . $th . '" alt="' . h($label) . '" loading="lazy" decoding="async"></button>'
      . '<p class="art-title">' . h($title) . $more . '</p>'
      . '<p class="art-actions"><a href="' . $full . '" download="' . "atlas-of-cities-$w-$name.webp" . '">Save</a> <button type="button" class="linkish js-print-art" data-full="' . $full . '" data-title="' . h($label) . '">Print</button></p></li>';
    $count++;
    // License data per image, so search engines can show the artwork as free to reuse.
    $artLd[] = ['@type' => 'ImageObject', 'contentUrl' => url($full), 'name' => $label, 'license' => 'https://creativecommons.org/licenses/by/4.0/',
      'acquireLicensePage' => url('/about/#artwork'), 'creditText' => 'Illustration: The Atlas of Cities',
      'creator' => ['@type' => 'Organization', 'name' => SITE_NAME], 'copyrightNotice' => 'Babko FMC LLC'];
  }
  $artTotal += $count;
  $inner = '';
  foreach ($ART_GROUPS as $g => $glabel) {
    if ($groups[$g] === '') continue;
    $inner .= '<h3>' . h($glabel) . '</h3><ul class="art-grid">' . $groups[$g] . '</ul>';
  }
  $artSections .= '<section class="art-world world-' . $w . '" id="' . $w . '" aria-labelledby="art-' . $w . '"><h2 id="art-' . $w . '">' . h($WORLDS[$w]['name']) . ' <span class="count">' . $count . ' images</span></h2>' . $inner . '</section>';
  $artJump .= '<li><a class="world-link world-' . $w . '" href="#' . $w . '">' . h($WORLDS[$w]['name']) . '</a></li>';
}
page('/artwork/', [
  'title' => 'Artwork: every illustration from the seven city worlds',
  'desc' => h("View, save and print all $artTotal illustrations from The Atlas of Cities: ancient, modern, green, futuristic and heavenly buildings, cranes, trees and landscapes."),
  'class' => 'artwork',
  'lightbox' => true,
  'js' => ['artwork'],
  'body' => <<<HTML
<section class="wrap section page-head">
  <h1>Artwork</h1>
  <p class="lead">All {$artTotal} illustrations from the seven worlds. Pick a world from the menu, which stays at the top as you scroll. Select any picture to see it full size, open it full screen, save it or print it.</p>
  <p class="small">Free for everyone to use for any purpose under CC BY 4.0. Just credit "Illustration: The Atlas of Cities". <a href="/about/#artwork">More about reuse</a>. Files are full-size WebP images, which open in all modern browsers and most photo apps.</p>
</section>
<div class="art-menu"><nav class="wrap" aria-label="Worlds"><ul class="world-links">{$artJump}</ul></nav></div>
<div class="wrap art-worlds">{$artSections}</div>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Artwork', '/artwork/']]),
    ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'The Atlas of Cities artwork', 'url' => url('/artwork/'), 'inLanguage' => 'en',
      'license' => 'https://creativecommons.org/licenses/by/4.0/', 'hasPart' => $artLd]],
]);

// ---------- Photo credits (licenses require a link to each source and license) ----------
$rows = '';
foreach ($WORLD_DATA as $w => $D) {
  $list = '';
  foreach ($D['pages'] as $slug => $r) {
    foreach ($PHOTOS[$w][$slug] ?? [] as $p) {
      $lic = $p['licenseUrl'] ? '<a href="' . h($p['licenseUrl']) . '" rel="license noopener">' . h($p['license']) . '</a>' : h($p['license']);
      $list .= '<li class="credit-row"><img src="/assets/photos/' . $w . '/' . $p['img'] . '-800.webp" width="120" height="80" alt="" loading="lazy">'
        . '<div><p><strong>' . h($PHOTO_CAPTIONS[$w][$p['img']] ?? $p['file']) . '</strong></p>'
        . '<p>Used on: <a href="/worlds/' . $w . '/' . $slug . '/">' . h($r['name']) . '</a> · By ' . h(photo_author($p)) . ' · ' . $lic
        . ' · <a href="' . h($p['page']) . '" rel="noopener">Original file</a></p></div></li>';
    }
  }
  foreach ($PEOPLE_GEAR[$w] ?? [] as $p) {
    $lic = $p['licenseUrl'] ? '<a href="' . h($p['licenseUrl']) . '" rel="license noopener">' . h($p['license']) . '</a>' : h($p['license']);
    $list .= '<li class="credit-row"><img src="/assets/photos/' . $w . '/' . $p['img'] . '-800.webp" width="120" height="80" alt="" loading="lazy">'
      . '<div><p><strong>' . h($PHOTO_CAPTIONS[$w][$p['img']] ?? $p['file']) . '</strong></p>'
      . '<p>Used on: <a href="/worlds/' . $w . '/people/#legionary-gear">' . h($PEOPLE_INTRO[$w][0]) . '</a> · By ' . h(photo_author($p)) . ' · ' . $lic
      . ' · <a href="' . h($p['page']) . '" rel="noopener">Original file</a></p></div></li>';
  }
  if ($list) $rows .= '<h2>' . h($WORLDS[$w]['name']) . '</h2><ul class="credit-list">' . $list . '</ul>';
}
page('/credits/', [
  'title' => 'Photo credits',
  'desc' => h('Credits and licenses for every photo of a real place on The Atlas of Cities: who took it, its license, and a link to the original on Wikimedia Commons.'),
  'noindex' => true,
  'body' => <<<HTML
<section class="wrap section page-head narrow">
  <h1>Photo credits</h1>
  <p class="lead">Photos of real places and technology come from Wikimedia Commons. They are public domain or shared under Creative Commons licenses, and we thank the photographers and organizations who shared them.</p>
  <p>Photos have been resized and converted to WebP for this website. Under their licenses you may reuse them by following the license linked beside each one. The illustrations of the seven worlds are shared separately under CC BY 4.0; see <a href="/about/#artwork">Artwork and reuse</a>.</p>
  {$rows}
</section>
HTML,
]);
$nfWorlds = '';
foreach (WORLD_ORDER as $w) $nfWorlds .= '<li><a class="world-link world-' . $w . '" href="/worlds/' . $w . '/">' . h($WORLDS[$w]['name']) . '</a></li>';
page('/404.html', [
  'title' => 'Page not found',
  'desc' => h('This page could not be found. Explore seven illustrated city worlds, free games and guided tours on The Atlas of Cities instead.'),
  'noindex' => true,
  'body' => <<<HTML
<section class="wrap section page-head narrow">
  <img class="nf-logo" src="/assets/brand/atlas-emblem-400.webp" srcset="/assets/brand/atlas-emblem-200.webp 200w, /assets/brand/atlas-emblem-400.webp 400w" sizes="170px" width="400" height="382" alt="">
  <h1>Page not found</h1>
  <p class="lead">That page doesn't exist. Try one of the worlds instead:</p>
  <ul class="world-links">{$nfWorlds}</ul>
  <p><a class="btn" href="/search/">Find a page</a> <button type="button" class="btn btn-quiet" data-surprise hidden>Surprise me</button></p>
  <p><a href="/">Go to the home page</a></p>
</section>
HTML,
]);

// ---------- The Stripe store's list of products (src/catalog.json, read by src/store.js) ----------
// Names, prices in cents, Stripe tax categories, pictures and pages, from SHOP and STORE_ALSO in config.php.
// Written on every build, so a price changed in config.php reaches the checkout with the next deploy.
$cents = fn($p) => (int) round(100 * (float) ltrim($p, '$'));
$catalog = [];
foreach (SHOP as $slug => $p) {
  [$name, $path, , $line] = $SHOP_INFO[$slug];
  $catalog[$slug] = ['name' => $name, 'line' => $line, 'price' => $cents($p['price']), 'tax' => $p['tax'] ?? STORE_TAX,
    'kind' => $slug === 'life-rpg' ? 'key' : (empty($p['kit']) ? 'pdf' : 'kit'), 'site' => 'atlas', 'page' => url($path), 'image' => url("/assets/og/$slug.jpg")]
    + (empty($p['from']) ? [] : ['from' => true, 'preset' => $cents($p['etsy_price'] ?? $p['price'])])
    + (empty($p['etsy']) ? [] : ['etsy' => $p['etsy']])
    + (empty($p['open']) ? [] : ['open' => $p['open']])
    + (empty($p['paused']) && empty($p['free']) ? [] : ['paused' => true]);   // /buy/ sends people to the page instead of a checkout
  if (!is_file(PUB . "/assets/og/$slug.jpg")) { fwrite(STDERR, "no share picture public/assets/og/$slug.jpg for the checkout\n"); exit(1); }
}
foreach (STORE_ALSO as $slug => $p) {
  $catalog[$slug] = ['name' => $p['name'], 'line' => $p['line'], 'price' => $cents($p['price']), 'tax' => $p['tax'] ?? STORE_TAX,
    'kind' => 'pdf', 'site' => 'esp', 'page' => rtrim(SISTER_URL, '/') . $p['page'], 'image' => rtrim(SISTER_URL, '/') . "/assets/products/$slug.jpg"]
    + (empty($p['etsy']) ? [] : ['etsy' => $p['etsy']]) + (empty($p['free']) && empty($p['paused']) ? [] : ['paused' => true]);
}
file_put_contents(__DIR__ . '/../src/catalog.json', json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
echo 'wrote src/catalog.json (' . count($catalog) . " products)\n";

// ---------- Sitemap, robots ----------
$urls = ['/' => '1.0'];
foreach (WORLD_ORDER as $w) {
  $urls["/worlds/$w/"] = '0.9';
  if (!empty($PEOPLE[$w])) $urls["/worlds/$w/people/"] = '0.7';
  if (!empty($WORLD_DATA[$w]['story'])) $urls["/worlds/$w/story/"] = '0.8';
}
foreach ($WORLD_DATA as $w => $D) foreach (array_keys($D['pages']) as $slug) $urls["/worlds/$w/$slug/"] = '0.8';
$urls['/compare/'] = '0.8';
$urls['/tours/'] = '0.8';
foreach (array_keys($TOURS) as $slug) $urls["/tours/$slug/"] = '0.8';
$urls['/stories/'] = '0.8';
foreach (array_keys($STORIES) as $w) $urls["/stories/$w/"] = '0.7';
$urls['/teachers/'] = '0.9';
$urls['/teachers/homeschool/'] = '0.9';
$urls['/teachers/class-map/'] = '0.8';
foreach (UNIT_STUDIES as [$path]) $urls[$path] = '0.9';
foreach (array_keys($TEACH) as $slug) $urls["/teachers/$slug/"] = '0.8';
$urls['/play/'] = '0.8';
$urls['/play/city-builder/'] = '0.8';
$urls['/play/quiz/'] = '0.8';
$urls['/play/passport/'] = '0.5';
$urls['/play/map-hunt/'] = '0.8';
$urls['/play/memory/'] = '0.8';
$urls['/play/word-search/'] = '0.8';
foreach (['/play/hieroglyphs/', '/play/coat-of-arms/', '/play/mosaic/', '/play/aqueduct/', '/play/clean-water/', '/play/city-detective/', '/play/city-mail/', '/play/chariot-race/', '/play/world-sort/', '/play/shadows/', '/play/zoom/', '/play/odd-one-out/', '/play/puzzle/', '/play/card-memory/', '/play/hero-cards/'] as $u) $urls[$u] = '0.8';
$urls['/teachers/worksheets/'] = '0.9';
foreach ($SHEETS as [$slug]) $urls["/teachers/worksheets/$slug/"] = '0.8';
$urls['/teachers/glossary/'] = '0.8';
$urls['/teachers/question-bank/'] = '0.8';
// /search/ is noindex (a list of links, not a page to land on), so it is left out of the sitemap
$urls['/artwork/'] = '0.7';
$urls['/about/'] = '0.5';
$urls['/support/'] = '0.4';
$urls['/shop/'] = '0.5';
if (!shop_paused('life-rpg')) $urls['/life-rpg/'] = '0.5';   // a paused product's page is noindex
$urls['/city-builders/'] = '0.5';
$urls['/founders-kit/'] = '0.6';
$urls['/class-atlas/'] = '0.6';
$urls['/treasure-hunt/'] = '0.6';
$urls['/city-detective/'] = '0.6';
$urls['/family-city/'] = '0.5';
$urls['/city-mail/'] = '0.6';
$urls['/city-unit/'] = '0.6';
$urls['/ten-years-later/'] = '0.6';
$urls['/city-course/'] = '0.5';
$urls['/egypt-market/'] = '0.6';
$urls['/classroom-pack/'] = '0.5';
$urls['/posters/'] = '0.5';
if (!shop_paused('holiday-pack')) $urls['/holiday-pack/'] = '0.5';
foreach (['/bundle/', '/game-night/', '/classroom-set/', '/free/', '/journey/', '/bingo/', '/planners/', '/trivia/', '/wordwall/', '/calendar/', '/playset/', '/activity/', '/memory/', '/dominoes/', '/storybook/', '/story-starters/'] as $u) $urls[$u] = '0.5';
// Each building page lists its illustration (and a vehicle its back view too), so Google Images can find the
// full-size pictures: they are free to reuse under CC BY 4.0.
$pageImages = [];
foreach ($WORLD_DATA as $w => $D) foreach ($D['pages'] as $slug => $r) {
  $stem = "/assets/artwork/$w/" . artwork_name($r['src']);
  foreach (empty($r['vehicle']) ? [''] : ['', '-back'] as $end) if (is_file(PUB . "$stem$end.webp")) $pageImages["/worlds/$w/$slug/"][] = url("$stem$end.webp");
}
$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
// Each page's date is the day its content last changed: build/lastmod.json remembers a fingerprint of every page
// (page() takes it) and the day it changed, so search engines are told about pages that really are new.
$lastFile = __DIR__ . '/lastmod.json';
$last = is_file($lastFile) ? json_decode(file_get_contents($lastFile), true) : [];
$todayIs = date('Y-m-d');
foreach ($GLOBALS['pageMarks'] as $u => $mark) if (($last[$u][0] ?? '') !== $mark) $last[$u] = [$mark, $todayIs];
$last = array_intersect_key($last, $GLOBALS['pageMarks']);
ksort($last);
file_put_contents($lastFile, json_encode($last, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
foreach ($urls as $u => $pr) {
  $imgs = '';
  foreach ($pageImages[$u] ?? [] as $src) $imgs .= '<image:image><image:loc>' . htmlspecialchars($src, ENT_XML1) . '</image:loc></image:image>';
  $xml .= "  <url><loc>" . url($u) . "</loc><lastmod>" . ($last[$u][1] ?? LASTMOD) . "</lastmod><priority>$pr</priority>$imgs</url>\n";
}
$xml .= "</urlset>\n";
members_finish();
file_put_contents(PUB . '/sitemap.xml', $xml);
// the store's addresses (src/store.js) are for buyers, not search engines
file_put_contents(PUB . '/robots.txt', "User-agent: *\nAllow: /\nDisallow: /buy/\nDisallow: /thanks/\nDisallow: /dl/\nDisallow: /signup/\n\nSitemap: " . url('/sitemap.xml') . "\n");
echo "wrote sitemap.xml, robots.txt\n";
file_put_contents(PUB . '/' . INDEXNOW_KEY . '.txt', INDEXNOW_KEY);

// /llms.txt: a plain map of the site for AI assistants and AI search (llmstxt.org), built from the same data as the
// pages, so it never says anything the pages don't.
$llm = '# ' . SITE_NAME . "\n\n> " . SITE_DESC . "\n\n"
  . "Free for students, teachers and homeschool families, with no sign-up, ads or personal tracking. Every illustration is free to reuse under CC BY 4.0 (credit: " . SITE_NAME . "). Owned and run by Babko FMC LLC, which also owns Every Stone Speaks and Good & Faithful. Questions: " . HELP_EMAIL . "\n\n## The seven worlds\n\n";
foreach (WORLD_ORDER as $w) $llm .= '- [' . $WORLDS[$w]['name'] . '](' . url("/worlds/$w/") . '): ' . $WORLDS[$w]['lead'] . "\n";
$llm .= "\nEach world has one page per building, with an illustration, how it worked, key words, discussion questions and sources. Every building is listed in the sitemap: " . url('/sitemap.xml') . "\n\n## Lessons for teachers and homeschool\n\n";
foreach (TEACH_GROUPS as [$label, $slugs]) foreach ($slugs as $s) $llm .= '- [' . $TEACH[$s]['h1'] . '](' . url("/teachers/$s/") . '): ' . $TEACH[$s]['desc'] . "\n";
$llm .= "\n## Homeschool unit studies\n\n" . '- [Free homeschool unit studies](' . url('/teachers/homeschool/') . "): seven cities in seven weeks, with a plan for every day.\n";
foreach (UNIT_STUDIES as $id => [$to, $name]) $llm .= "- [$name](" . url($to) . '): ' . UNIT_PAGES[$id]['desc'] . "\n";
$llm .= "\n## Guided tours\n\n";
foreach ($TOURS as $slug => $t) $llm .= '- [' . $t['h1'] . '](' . url("/tours/$slug/") . '): ' . $t['desc'] . "\n";
$llm .= "\n## Classroom tools and games\n\n"
  . '- [Printable worksheets](' . url('/teachers/worksheets/') . "): vocabulary, word searches, matching sheets, a compare chart, a city planner, city project cards, a project rubric and a poster of what a city needs, with answer keys.\n"
  . '- [Glossary](' . url('/teachers/glossary/') . "): every key word from the building pages, with a simple meaning.\n"
  . '- [Question bank](' . url('/teachers/question-bank/') . "): questions for warm-ups, discussions and writing.\n"
  . '- [Compare the worlds](' . url('/compare/') . "): how each city meets the same needs.\n"
  . '- [City builder](' . url('/play/city-builder/') . "): build a city from the buildings of all seven worlds.\n"
  . '- [Class map](' . url('/teachers/class-map/') . "): paste the City Builder links of a class and see every student's city on one map.\n"
  . '- [Games](' . url('/play/') . "): quizzes, map hunts, memory match, word search and more.\n"
  . '- [Free illustrations](' . url('/artwork/') . "): every picture, free to reuse under CC BY 4.0.\n";
$llm .= "\n## Printables to buy\n\n- [Shop](" . url('/shop/') . "): games, activity books, classroom packs, posters and a calendar as PDFs in US Letter and A4, one payment each, 30-day refund.\n";
if (shop_open('founders-kit')) $llm .= '- [' . $SHOP_INFO['founders-kit'][0] . '](' . url($SHOP_INFO['founders-kit'][1]) . '): ' . $SHOP_INFO['founders-kit'][3] . ' ' . SHOP['founders-kit']['price'] . ", one payment for every city a family builds.\n";
if (shop_open('treasure-hunt')) $llm .= '- [' . $SHOP_INFO['treasure-hunt'][0] . '](' . url($SHOP_INFO['treasure-hunt'][1]) . '): ' . $SHOP_INFO['treasure-hunt'][3] . ' ' . SHOP['treasure-hunt']['price'] . ", one payment for every hunt a family makes.\n";
if (shop_open('city-detective')) $llm .= '- [' . $SHOP_INFO['city-detective'][0] . '](' . url($SHOP_INFO['city-detective'][1]) . '): ' . $SHOP_INFO['city-detective'][3] . ' ' . SHOP['city-detective']['price'] . ", one payment for every city a family builds. The first case of every city is free on the screen: " . url('/play/city-detective/') . "\n";
if (shop_open('city-mail')) $llm .= '- [' . $SHOP_INFO['city-mail'][0] . '](' . url($SHOP_INFO['city-mail'][1]) . '): ' . $SHOP_INFO['city-mail'][3] . ' ' . SHOP['city-mail']['price'] . ", one payment for every child in a family. The first letter is free: " . url('/play/city-mail/') . "\n";
if (shop_open('city-unit')) $llm .= '- [' . $SHOP_INFO['city-unit'][0] . '](' . url($SHOP_INFO['city-unit'][1]) . '): ' . $SHOP_INFO['city-unit'][3] . ' ' . SHOP['city-unit']['price'] . ", one payment for every class a teacher has.\n";
if (shop_open('ten-years')) $llm .= '- [' . $SHOP_INFO['ten-years'][0] . '](' . url($SHOP_INFO['ten-years'][1]) . '): ' . $SHOP_INFO['ten-years'][3] . ' ' . SHOP['ten-years']['price'] . ", one payment for every class a teacher has. One of the ten years is free on its page.\n";
if (shop_open('egypt-market')) $llm .= '- [' . $SHOP_INFO['egypt-market'][0] . '](' . url($SHOP_INFO['egypt-market'][1]) . '): ' . $SHOP_INFO['egypt-market'][3] . ' ' . SHOP['egypt-market']['price'] . ", one payment for every class a teacher has.\n";
if (shop_open('class-atlas')) $llm .= '- [' . $SHOP_INFO['class-atlas'][0] . '](' . url($SHOP_INFO['class-atlas'][1]) . '): ' . $SHOP_INFO['class-atlas'][3] . ' ' . SHOP['class-atlas']['price'] . ", one payment for every class a teacher has.\n";
foreach (array_keys(SHOP_PACKS) as $s) if (shop_open($s)) $llm .= '- [' . $SHOP_INFO[$s][0] . '](' . url($SHOP_INFO[$s][1]) . '): ' . $SHOP_INFO[$s][3] . ' ' . SHOP[$s]['price'] . ".\n";
foreach (array_keys($SHOP_INFO) as $s) if (shop_free($s)) $llm .= '- [' . $SHOP_INFO[$s][0] . '](' . url($SHOP_INFO[$s][1]) . '): ' . $SHOP_INFO[$s][3] . " Free, no sign-up.\n";
if (members_open()) $llm .= '- [Every Stone Speaks membership](' . MEMBERS_URL . '/): ' . members_offer()['now'] . ' one time for all ' . members_offer()['packs'] . ' packs of both shops, ' . (members_offer()['all'] - members_offer()['packs']) . ' more packs, ' . members_offer()['lessons'] . ' youth lessons and ' . members_offer()['games'] . " youth group games, on our Bible lesson site. 90 days money back.\n";
file_put_contents(PUB . '/llms.txt', $llm);
echo "wrote llms.txt, IndexNow key\n";

// What each Pinterest pin says (tools/make-pins.php draws the pictures and writes the upload files from it):
// lessons first, then the worlds and tours, then every building, taking turns between the worlds.
// Board names exactly as on the Pinterest account (three older boards kept their names, Nov 20, 2026).
const PIN_BOARDS = ['egypt' => 'Ancient Egypt for Kids', 'roman' => 'Ancient Rome for Kids', 'medieval' => 'Medieval Kingdom for Kids',
  'modern' => 'How a Town Works', 'green' => 'Imagined Cities: Nature and Hope', 'future' => 'Space for Kids: Moon and Mars',
  'heaven' => 'Heavenly City for Kids'];
$pinBoard = fn($w) => PIN_BOARDS[$w];
// Owner, Nov 29, 2026: "do not use flat texture pictures for pins", then "roads, crosswalks, flat texture = do not
// use". Flat textures (NOT_PIECES) never go on a pin: the roads page gets no pin at all, the water page a real building.
const PIN_SKIP = ['modern/streets-crosswalks'];
const PIN_FLAT_SWAP = ['modern/water-system' => 'plaza-fountain'];
foreach (NOT_PIECES as $flat) if (!isset(PIN_FLAT_SWAP[$flat]) && !in_array($flat, PIN_SKIP)) exit("build: add $flat to PIN_SKIP or PIN_FLAT_SWAP (no flat textures on pins)\n");
$pins = [];
foreach (TEACH_GROUPS as [, $slugs]) foreach ($slugs as $s) {
  $t = $TEACH[$s];
  // the guide's own choice ('pin'), or its first building, passing over flat textures (NOT_PIECES: the crossing, the water) and the pile of
  // materials. Owner, Nov 29, 2026: "do not use flat texture pictures for pins".
  $first = $t['pin'] ?? array_values(array_filter($t['links'], fn($l) => !in_array($l, NOT_PIECES) && !preg_match('~/building-materials$~', $l)))[0];
  [$pw, $ps] = explode('/', $first);
  $pins[] = ['file' => "lesson-$s", 'big' => $t['h1'], 'small' => 'Free ' . strtolower($t['kind']) . ' · Grades ' . $t['grades'], 'world' => $pw, 'pic' => $ps,
    'title' => $t['title'], 'desc' => $t['desc'] . ' Free to print and share, with no sign-up.', 'link' => url("/teachers/$s/"), 'board' => 'Free Lessons for Teachers and Homeschool'];
}
foreach (WORLD_ORDER as $w) $pins[] = ['file' => "world-$w", 'big' => $WORLDS[$w]['name'], 'small' => 'A free illustrated city to explore', 'world' => $w, 'pic' => $WORLDS[$w]['card'],
  'title' => $WORLDS[$w]['name'] . ': an illustrated city for kids', 'desc' => $WORLDS[$w]['lead'] . ' Free, with no sign-up or ads.', 'link' => url("/worlds/$w/"), 'board' => $pinBoard($w)];
foreach ($TOURS as $slug => $t) $pins[] = ['file' => "tour-$slug", 'big' => $t['h1'], 'small' => 'A free guided tour', 'world' => $t['world'], 'pic' => $WORLDS[$t['world']]['card'],
  'title' => $t['title'], 'desc' => $t['desc'], 'link' => url("/tours/$slug/"), 'board' => $pinBoard($t['world'])];
$byWorld = [];
foreach (WORLD_ORDER as $w) foreach ($WORLD_DATA[$w]['pages'] as $slug => $r) {
  if (in_array("$w/$slug", PIN_SKIP)) continue;
  $D = $WORLD_DATA[$w];
  $title = sprintf($D['pageTitle'], $r['name']);
  if (strlen($title) > 60 && !empty($D['pageTitleShort'])) $title = sprintf($D['pageTitleShort'], $r['name']);
  if (isset(SEO["$w/$slug"])) $title = SEO["$w/$slug"][0];
  $byWorld[$w][] = ['file' => "$w-$slug", 'big' => $r['name'], 'small' => $WORLDS[$w]['name'] . ' · ' . $D['cats'][$r['cat']][0], 'world' => $w, 'pic' => PIN_FLAT_SWAP["$w/$slug"] ?? $slug,
    'title' => $title, 'desc' => $r['summary'] . ' A free illustrated page for kids and teachers, with key words and questions to discuss.', 'link' => url("/worlds/$w/$slug/"), 'board' => $pinBoard($w)];
}
for ($i = 0; $byWorld; $i++) foreach ($byWorld as $w => $list) { if (!isset($list[$i])) { unset($byWorld[$w]); continue; } $pins[] = $list[$i]; }
file_put_contents(__DIR__ . '/../pinterest/pins.json', json_encode($pins, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");

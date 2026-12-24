<?php
// World pages: every world has a content file in build/worlds/{world}.php, a 6 x 6 city map where
// every building links to its own page, and one page per building.
// Included from build.php, which defines page(), img() and the other helpers.

// ---------- Full worlds: city map + one page per building ----------
// The photographer's name as Wikimedia Commons gives it, without that site's doubled words, talk-page stamps and footnote marks.
function photo_author($p) {
  $n = trim(str_replace("\u{A0}", ' ', $p['author']));
  $n = preg_replace([
    '~^(Unknown (?:author|artist))\1.*$~',
    '~^No machine-readable author provided\. (.+?) assumed .*$~',
    '~^The original uploader was (.+?)\.$~',
    '~^Photo(?:graphy|graph| taken by myself)(?: by)? (?=[A-Z])~',
    '~ \((?:talk\b|category\b|see ).*$~',
    '~^(?:en:)?User:~',
    '~\[\d+\]~',
    '~\)\.$~',
  ], ['$1', '$1', '$1', '', '', '', '', ')'], $n);
  return preg_replace_callback('~^(?:unknown|anonymous|ancient)\b~', fn($m) => ucfirst($m[0]), trim($n));   // user names keep their own small letters
}

// Photo credit and caption for one Wikimedia Commons photo.
function photo_figure($w, $p, $cls = '', $sizes = '(min-width: 900px) 760px, 100vw') {
  global $PHOTO_CAPTIONS;
  $cap = $PHOTO_CAPTIONS[$w][$p['img']] ?? '';
  if ($cap === '') fwrite(STDERR, "missing caption $w/{$p['img']}\n");
  $credit = 'Photo: ' . photo_author($p) . ', ' . $p['license'] . ', via Wikimedia Commons';
  $f800 = "/assets/photos/$w/{$p['img']}-800.webp";
  $f1600 = "/assets/photos/$w/{$p['img']}-1600.webp";
  $f480 = "/assets/photos/$w/{$p['img']}-480.webp";   // only for photos that are always shown small (tools/make-small.sh)
  $small = is_file(PUB . $f480) ? "$f480 480w, " : '';
  [$pw, $ph] = getimagesize(PUB . $f800);
  // beside the text of a place's page every photo has the same frame: square and tall ones stand in it whole, wide ones keep their shape
  $cls = trim('photo ' . $cls . ($pw < $ph * 1.2 ? ' photo-tall' : ($pw > $ph * 1.75 ? ' photo-wide' : '')));
  return '<figure class="' . $cls . '"><button type="button" class="lb" data-full="' . $f1600 . '" data-title="' . h($cap) . '" data-credit="' . h($credit) . '" data-download="' . "$w-{$p['img']}.webp" . '" aria-label="View full size: ' . h($cap) . '">'
    . '<img src="' . $f800 . '" srcset="' . $small . $f800 . ' 800w, ' . $f1600 . ' 1600w" sizes="' . $sizes . '" width="' . $pw . '" height="' . $ph . '" alt="' . h($cap) . '" loading="lazy" decoding="async"></button>'
    . '<figcaption>' . h($cap) . ' <span class="credit">' . h($credit) . '</span></figcaption></figure>';
}

function building_card($w, $slug, $sizes = '(min-width: 1100px) 220px, (min-width: 600px) 30vw, 45vw') {
  global $WORLD_DATA;
  $r = $WORLD_DATA[$w]['pages'][$slug];
  return '<li class="place place-link world-' . $w . '" data-pp="' . "$w/$slug" . '"><a href="/worlds/' . $w . '/' . $slug . '/">'
    . '<span class="place-art">' . img($w, $slug, art_alt($w, $slug), $sizes, 'loading="lazy"') . '</span>'
    . '<span class="place-name">' . h($r['name']) . '</span><span class="what">' . h($r['summary']) . '</span></a></li>';
}

// Name of a page's illustration on the Artwork page (public/assets/artwork/{world}/{name}.webp).
function artwork_name($src) {
  [$batch, $file] = explode('/', $src);
  $stem = str_replace('_', '-', basename($file, '.png'));
  return ['art' => '', 'build' => 'construction-', 'ground' => 'ground-', 'vehicle' => 'vehicle-'][$batch] . $stem;
}

// Badges that mark a section as real-world fact, imagined, a nature design, the artist's painting, speculative, or from the Bible. A Gospel section
// tells one part of the story of Jesus (Heavenly City), and its badge shows the part's number instead.
const SECTION_TAGS = [
  'real'        => ['badge-fact', 'Real world'],
  'imagined'    => ['badge-art', 'Imagined'],
  'design'      => ['badge-art', 'Nature design'],
  'painting'    => ['badge-art', 'In the painting'],
  'speculative' => ['badge-spec', 'Possible future'],
  'history'     => ['badge-fact', 'History'],
  'gospel'      => ['badge-belief', 'Gospel'],
  'bible'       => ['badge-belief', 'Bible'],
];

// A world that tells one story across its pages (Heavenly City): each page has 'part' => [number, title].
// Links to the previous and next parts, shown after the page's Gospel section.
function story_pager($w, $slug, $pages) {
  $slugs = array_keys($pages);
  $k = array_search($slug, $slugs);
  $link = function ($s, $rel) use ($w, $pages) {
    if ($s === null) return '<span></span>';
    return '<a href="/worlds/' . $w . '/' . $s . '/" rel="' . $rel . '"><span>Part ' . $pages[$s]['part'][0] . ' · ' . h($pages[$s]['name']) . '</span> ' . h($pages[$s]['part'][1]) . '</a>';
  };
  return '<nav class="pager story-pager" aria-label="' . h($GLOBALS['WORLD_DATA'][$w]['story']['title']) . '">' . $link($slugs[$k - 1] ?? null, 'prev')
    . '<a href="/worlds/' . $w . '/story/" class="pager-all">The whole story</a>' . $link($slugs[$k + 1] ?? null, 'next') . '</nav>';
}

// A box linking to our sister site, Every Stone Speaks (SISTER_URL), from a world's 'sister' entry: [heading, text, link text].
function sister_box($D) {
  if (empty($D['sister'])) return '';
  [$head, $text, $label] = $D['sister'];
  return '<aside class="panel aside-note" aria-labelledby="sister-h"><h3 id="sister-h">' . h($head) . '</h3><p>' . h($text) . ' <a href="' . SISTER_URL . '">' . h($label) . '</a></p></aside>';
}

// The story's contents page, /worlds/{world}/story/: every part in order, chapter by chapter.
function story_page($w, $pages) {
  global $WORLDS, $WORLD_DATA;
  $D = $WORLD_DATA[$w];
  $S = $D['story'];
  $label = $WORLDS[$w]['name'];
  $chapters = '';
  $list = [];
  foreach ($D['cats'] as $cat => [$clabel, $blurb]) {
    $cards = '';
    foreach ($pages as $slug => $r) {
      if ($r['cat'] !== $cat) continue;
      [$n, $title] = $r['part'];
      $list[] = ['@type' => 'ListItem', 'position' => $n, 'name' => "Part $n: $title", 'url' => url("/worlds/$w/$slug/")];
      $cards .= '<li class="place place-link world-' . $w . '" data-pp="' . "$w/$slug" . '"><a href="/worlds/' . $w . '/' . $slug . '/">'
        . '<span class="place-art">' . img($w, $slug, art_alt($w, $slug), '96px', 'loading="lazy"') . '</span>'
        . '<span class="tag">Part ' . $n . ' · ' . h($r['name']) . '</span><span class="place-name">' . h($title) . '</span><span class="what">Read it: ' . h($r['latin']) . '</span></a></li>';
    }
    if ($cards !== '') $chapters .= '<section class="cat" aria-labelledby="ch-' . $cat . '"><h2 id="ch-' . $cat . '">' . h($clabel) . '</h2><p class="what">' . h($blurb) . '</p><ol class="places places-3">' . $cards . '</ol></section>';
  }
  $first = array_key_first($pages);
  $titleH = h($S['title']);
  $introH = h($S['intro']);
  $noteH = h($S['note']);
  $sister = sister_box($D);
  $count = count($pages);
  $gc = classroom_btn("/worlds/$w/story/");
  page("/worlds/$w/story/", [
    'title' => $S['pageTitle'],
    'desc' => h($S['desc']),
    'og' => $w,
    'class' => "world world-$w story-page",
    'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/worlds/{$w}/">{$label}</a></li><li aria-current="page">{$titleH}</li></ol></nav>
</div>
<section class="wrap section page-head">
  <p class="tag">{$label} · {$count} parts</p>
  <h1>{$titleH}</h1>
  <p class="lead">{$introH}</p>
  <p><a class="btn" href="/worlds/{$w}/{$first}/">Start with part 1</a> <a class="btn btn-quiet" href="/worlds/{$w}/">See the city map</a>{$gc}</p>
  {$chapters}
  <p class="setting-note">{$noteH}</p>
  {$sister}
</section>
HTML,
    'ld' => [crumbs([['Home', '/'], [$label, "/worlds/$w/"], [$S['title'], "/worlds/$w/story/"]]),
      ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $S['title'], 'numberOfItems' => $count, 'itemListElement' => $list]],
  ]);
}

// A world's guided tour (build/tours.php): [slug, tour], or [null, null].
function world_tour($w) {
  global $TOURS;
  foreach ($TOURS ?? [] as $slug => $t) if ($t['world'] === $w) return [$slug, $t];
  return [null, null];
}
// Whole sentences from the start of $text, as many as fit in a search result (about 160 characters).
function fit_desc($text, $max = 160) {
  $out = '';
  foreach (preg_split('/(?<=[.?!])\s+/', $text) as $s) {
    if (strlen(trim("$out $s")) > $max) break;
    $out = trim("$out $s");
  }
  return $out !== '' ? $out : $text;
}

// Someone on the streets of a map: where they are when it opens, and their way from there for public/js/streets.js (see
// streets.php). $fit is how big they are drawn (.decor in site.css), $sway how they go: 1 at a trot, 2 floating. $beams: with headlights.
function decor_li($kind, $life, $fit, $sway = 0, $beams = false) {
  [[$u, $v, $z, $view], $way, $round] = $life;
  $car = $kind === 'car';
  $class = "tile decor decor-$kind" . ($car && $view > 1 ? ' rear' : '') . (($car ? $view % 2 : $view === 1 || $view === 2) ? ' flip' : '') . ($beams ? ' beams' : '');
  return '<li class="' . $class . '" style="--u:' . $u . ';--v:' . $v . ';--z:' . $z . $fit . '" data-way="' . json_encode([$round, $sway, $z, $view, ...$way]) . '"';
}

// Three key words from other pages of the same world that could not be the answer, for "Check yourself" on a place's
// page (public/js/check.js). Words that share a word with this one's name or meaning are left out.
const PLAIN_WORDS = ['that', 'with', 'from', 'used', 'they', 'this', 'their', 'which', 'when', 'where', 'made', 'into', 'have', 'like', 'such', 'more', 'other', 'often', 'called', 'people', 'word', 'someone', 'something'];
function other_words($w, $slug, $term, $def) {
  global $WORLD_DATA;
  $stems = fn($s) => array_map(fn($x) => rtrim($x, 's'), array_filter(preg_split('/[^a-z]+/', strtolower($s)), fn($x) => strlen($x) > 3 && !in_array($x, PLAIN_WORDS)));
  $mine = $stems("$term $def");
  $list = [];
  foreach ($WORLD_DATA[$w]['pages'] as $s => $r) if ($s !== $slug) foreach ($r['words'] as $t => $d) {
    if (strlen($t) > 24 || isset($list[strtolower($t)]) || array_intersect($stems("$t $d"), $mine)) continue;
    $list[strtolower($t)] = $t;
  }
  foreach (array_keys($WORLD_DATA[$w]['pages'][$slug]['words']) as $t) unset($list[strtolower($t)]);
  uasort($list, fn($a, $b) => crc32("$slug $term $a") <=> crc32("$slug $term $b"));
  return array_slice(array_values($list), 0, 3);
}

// Buildings in other worlds that share a group with this one (see build/crosslinks.php).
function cross_links($w, $slug) {
  global $CROSSLINKS, $WORLD_DATA;
  $out = [];
  foreach ($CROSSLINKS as $group) {
    if (!in_array("$w/$slug", $group)) continue;
    foreach ($group as $key) {
      [$ow, $os] = explode('/', $key);
      if ($ow === $w || isset($out[$key])) continue;
      if (!isset($WORLD_DATA[$ow]['pages'][$os])) { fwrite(STDERR, "unknown crosslink $key
"); continue; }
      $out[$key] = [$ow, $os];
    }
  }
  return array_slice(array_values($out), 0, 6);
}

// The first screen of a world: small drawings (24 x 24) for the buttons beside its map.
const WM_ICONS = [
  'start'  => 'M7.5 4.6v14.8L19.6 12z',
  'hunt'   => 'M10.4 2.6a7.8 7.8 0 1 0 4.7 14l4.7 4.7 1.7-1.7-4.7-4.7a7.8 7.8 0 0 0-6.4-12.3zm0 2.4a5.4 5.4 0 1 1 0 10.8 5.4 5.4 0 0 1 0-10.8z',
  'tour'   => 'M12 2.2c-4 0-7 3-7 6.9 0 4.9 7 12.7 7 12.7s7-7.8 7-12.7c0-3.9-3-6.9-7-6.9zm0 9.5a2.6 2.6 0 1 1 0-5.2 2.6 2.6 0 0 1 0 5.2z',
  'people' => 'M8.5 11.2a3.7 3.7 0 1 0 0-7.4 3.7 3.7 0 0 0 0 7.4zM16.7 11.2a3 3 0 1 0 0-6.1 3 3 0 0 0 0 6.1zM1.8 20c0-4.3 2.7-7.3 6.7-7.3s6.7 3 6.7 7.3zM16.8 20c0-2.8-.8-5-2.3-6.6.7-.4 1.4-.6 2.2-.6 3.4 0 5.5 2.7 5.5 7.2z',
  'story'  => 'M11.2 6.3C9 4.9 5.6 4.3 2 4.8v13.7c3.6-.5 7 .1 9.2 1.5zM12.8 6.3c2.2-1.4 5.6-2 9.2-1.5v13.7c-3.6-.5-7 .1-9.2 1.5z',
  'race'   => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2.7a7.3 7.3 0 1 1 0 14.6 7.3 7.3 0 0 1 0-14.6zM11.2 4h1.6v16h-1.6zM4 11.2h16v1.6H4zM6.9 5.8l11.3 11.3-1.1 1.1L5.8 6.9zM17.1 5.8l1.1 1.1L6.9 18.2l-1.1-1.1z',
  'arms'   => 'M3.6 2.6h16.8v8.4c0 5.300-3.400 8.700-8.400 11-5-2.300-8.400-5.700-8.400-11zM6 5v6c0 .5 0 .9.100 1.300L12 8.400l5.900 3.900c.1-.4.1-.8.1-1.300V5z',
  'write'  => 'M7.6 5.2h7a6.8 6.8 0 0 1 0 13.6h-7a6.8 6.8 0 0 1 0-13.6zm0 2.3a4.5 4.5 0 0 0 0 9h7a4.5 4.5 0 0 0 0-9zM21.1 4.8h2.2v14.4h-2.2zM7 9.6h1.7v4.8H7zM10.3 9.6H12v4.8h-1.7zM13.6 9.6h1.7v4.8h-1.7z',
  'build'  => 'M12 1.9 3 6.8v10.4l9 4.9 9-4.9V6.8zM12 4.3l5.9 3.2L12 10.7 6.1 7.5zM5.1 9.4l5.8 3.1v6.4l-5.8-3.1zM13.1 18.9v-6.4l5.8-3.1v6.4z',
];
function wm_icon($id) { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="' . WM_ICONS[$id] . '"/></svg>'; }
// Building with a world's pieces: [the words, the City Builder's link after #, its picture: an example city or a place].
const WORLD_BUILD = [
  'egypt'    => ['Build a Nile town', 'challenge=nile-town', 'palm-bend'],
  'roman'    => ['Build a Roman town', 'challenge=roman-town', 'aurelia'],
  'medieval' => ['Build a castle town', 'challenge=castle-town', 'oakwell'],
  'modern'   => ['Build your own town', '', 'riverside'],
  'green'    => ['Build a forest city', 'challenge=forest-city', 'fern-hollow'],
  'future'   => ['Build a Mars base', 'challenge=mars-base', 'red-valley'],
  'heaven'   => ['Build a heavenly city', 'challenge=heaven-city', 'heaven/pearl-gate'],
];
// The place shown beside the map until you point at another one (a world with a story starts with part 1).
const WORLD_STAR = ['egypt' => 'pyramid', 'roman' => 'amphitheater', 'medieval' => 'royal-castle', 'modern' => 'town-hall', 'green' => 'treetop-village', 'future' => 'greenhouse-dome'];
// One place in a world's list: its picture beside its name and what it does (and which part of the world's story it tells).
function dir_card($w, $slug) {
  global $WORLD_DATA;
  $r = $WORLD_DATA[$w]['pages'][$slug];
  return '<li class="place place-link world-' . $w . '" data-pp="' . "$w/$slug" . '"><a href="/worlds/' . $w . '/' . $slug . '/">'
    . '<span class="place-art">' . img($w, $slug, art_alt($w, $slug), '96px', 'loading="lazy"') . '</span>'
    . (isset($r['part']) ? '<span class="tag">Part ' . $r['part'][0] . '</span>' : '') . '<span class="place-name">' . h($r['name']) . '</span><span class="what">' . h($r['summary']) . '</span></a></li>';
}
// A picture card under a world's list: [address, small line, title, picture].
function wm_card($href, $tag, $title, $pic, $cls = '') {
  return '<li' . ($cls ? ' class="' . $cls . '"' : '') . '><a href="' . $href . '"><span class="wm-pic">' . $pic . '</span><span class="tag">' . h($tag) . '</span><span class="wm-t">' . h($title) . '</span></a></li>';
}

// Nights in a world, for the card that comes with the moon button on its map (public/js/night.js): the picture, the title, the
// words, the page and the part of it that say more, and the small line on top. In the Heavenly City it never gets dark; there the button only says why.
const WORLD_NIGHT = [
  'egypt'    => ['egypt/house-of-life', 'Hours by the stars', 'Egyptians split the night into 12 hours. Stars that appeared one after another marked the time.', 'egypt/house-of-life', 'Hours by the stars'],
  'roman'    => ['roman/ox-cart', 'Carts after dark', 'By law, most wagons had to stay out of Rome by day. So they rumbled in at night and kept people awake.', 'roman/ox-cart', 'Carts at night'],
  'medieval' => ['medieval/watchtower', 'Cover the fire!', 'In the evening a bell rang the curfew, from the French for “cover the fire”. Then watchmen walked the streets.', 'medieval/watchtower', 'The night watch'],
  'modern'   => ['modern/skyscraper', 'Where are the stars?', 'City lights hide them. More than a third of all people cannot see the Milky Way from home.', 'green/domed-observatory', 'The lost night sky'],
  'green'    => ['green/firefly-tower', 'Living light', 'Fireflies, many deep-sea creatures and some fungi make their own light. Scientists have made plants that glow, too.', 'green/firefly-tower', 'Nature\'s own light'],
  'future'   => ['future/power-tower', 'Two weeks of night', 'On most of the Moon, one night lasts about two weeks. A city there would need power all the way through it.', 'future/power-tower', 'Why not just solar?'],
  'heaven'   => ['heaven/pearl-gate', 'No night here', '“…the city has no need of sun or moon to shine on it, because the glory of God illuminates the city, and the Lamb is its lamp.”', 'heaven/pearl-gate', 'Everything new', 'Revelation 21:23'],
];
function night_card($w) {
  global $WORLD_DATA;
  [$pic, $title, $text, $page, $part, $tag] = WORLD_NIGHT[$w] + ['', '', '', '', '', 'At night'];
  [$pw, $slug] = explode('/', $pic);
  $lights = "/assets/worlds/$pw/lights-$slug.webp";
  $more = $WORLD_DATA[strtok($page, '/')]['pages'][substr(strrchr($page, '/'), 1)];
  $n = array_search($part, array_column($more['sections'], 0));
  if ($n === false) fwrite(STDERR, "WORLD_NIGHT $w: no part \"$part\" on $page\n");
  return '<template class="night-about"><div class="mi mi-night"><span class="mi-dark">' . img($pw, $slug, '', '(min-width: 900px) and (min-height: 800px) 190px, 96px')
    . (is_file(PUB . $lights) ? '<img class="glow" src="' . $lights . '" alt="">' : '') . '</span><div><p class="mi-cat">' . h($tag) . '</p><p class="mi-name">' . h($title) . '</p><p>' . h($text) . '</p>'
    . '<p class="mi-go"><a href="/worlds/' . $page . '/#s' . ($n + 1) . '">' . h($more['name']) . '</a></p></div></div></template>';
}
function full_world($w) {
  global $WORLDS, $WORLD_DATA, $PHOTOS;
  $W = $WORLDS[$w];
  $D = $WORLD_DATA[$w];
  $pages = $D['pages'];
  // A world that tells a story lists its pages, and pages through them, in story order.
  $story = $D['story'] ?? null;
  if ($story) uasort($pages, fn($a, $b) => $a['part'][0] <=> $b['part'][0]);
  $label = $W['name'];
  $the = in_array($w, ['egypt', 'roman']) ? '' : 'the ';   // "in the Medieval Kingdom", "in Ancient Rome"

  // Map: buildings on a 6 x 6 grid with streets between them, plus people and vehicles on the streets.
  $map = '';
  $tileSizes = '(min-width: 1500px) 160px, (min-width: 900px) 110px, 12vw';   // zoomed in, site.js asks for bigger ones
  $tileData = function ($slug) use ($w, $pages, $D) {
    $r = $pages[$slug];
    return ' data-cat="' . $r['cat'] . '" data-name="' . h($r['name']) . '" data-catname="' . h($D['cats'][$r['cat']][0]) . '" data-sum="' . h($r['summary']) . '"';
  };
  foreach ($D['map'] as $s => $slug) {
    $i = $s % 6; $j = intdiv($s, 6);
    if ($slug === 'tree') {
      $map .= '<li class="tile tile-tree" style="--i:' . $i . ';--j:' . $j . '" aria-hidden="true"' . lights_attr('data-lights', $w, $D['tree']) . '>' . img($w, $D['tree'], '', $tileSizes) . '</li>';
      continue;
    }
    $map .= '<li class="tile" style="--i:' . $i . ';--j:' . $j . '"' . $tileData($slug) . lights_attr('data-lights', $w, $slug) . '><a class="tile-btn" href="/worlds/' . $w . '/' . $slug . '/">'
      . img($w, $slug, art_alt($w, $slug), $tileSizes, 'draggable="false"')
      . '<span class="tile-label">' . h($pages[$slug]['name']) . '</span></a></li>';
  }
  // People and vehicles on the streets. Where one covers the other, the one farther down this list is in front.
  global $VEHICLES, $PEOPLE;
  $life = street_life($w);
  foreach ($PEOPLE[$w] ?? [] as $file => [$pname, $prole]) {
    $map .= decor_li('person', $life[$file], isset(PEOPLE_SCALE[$w]) ? ';--sc:' . PEOPLE_SCALE[$w] : '')
      . ' data-cat="people" data-name="' . h($pname) . '" data-catname="People" data-sum="' . h($prole) . '"><a class="tile-btn" href="/worlds/' . $w . '/people/#' . $file . '">'
      . img($w, $file, art_alt($w, $file), '64px', 'draggable="false" loading="lazy"') . '<span class="tile-label">' . h($pname) . '</span></a></li>';
  }
  foreach (array_keys($VEHICLES[$w] ?? []) as $vslug) {
    [$width, $front, $rear] = VEHICLE_FIT["$w/$vslug"];
    $view = fn($side, $class) => img($w, $side . $vslug, art_alt($w, $side . $vslug), '(min-width: 900px) 90px, 9vw', 'class="' . $class . '" draggable="false" loading="lazy"');
    [$where, , $gait] = explode(' ', VEHICLE_GO["$w/$vslug"]) + ['', '', ''];
    $map .= decor_li('car', $life[$vslug], ";--w:$width;--f:$front;--r:$rear", ['trot' => 1, 'float' => 2][$gait] ?? 0, in_array($w, ['modern', 'future']) && $where !== 'air')
      . $tileData($vslug) . lights_attr('data-lights', $w, $vslug) . lights_attr('data-lights2', $w, "rear-$vslug") . '><a class="tile-btn" href="/worlds/' . $w . '/' . $vslug . '/">' . $view('', 'v-front') . $view('rear-', 'v-rear') . '<span class="tile-label">' . h($pages[$vslug]['name']) . '</span></a></li>';
  }
  // The groups to light up on the map: every building group shown on it, plus people and vehicles.
  $onMap = [];
  foreach ($D['map'] as $slug) if ($slug !== 'tree') $onMap[$pages[$slug]['cat']] = true;
  $groups = '<option value="">Light up a group</option>';
  foreach ($D['cats'] as $cat => [$clabel]) {
    if (isset($onMap[$cat]) || ($cat === 'vehicles' && in_array('vehicles', array_column($pages, 'cat')))) $groups .= '<option value="' . $cat . '">' . h($clabel) . '</option>';
  }
  if (!empty($PEOPLE[$w])) $groups .= '<option value="people">People</option>';
  // The list of places by group. Rows are always full: three to a row, and what is left over in twos (class r1 or r2).
  $dir = '';
  $jump = '';
  foreach ($D['cats'] as $cat => [$clabel, $blurb]) {
    $cards = array_map(fn($slug) => dir_card($w, $slug), array_keys(array_filter($pages, fn($r) => $r['cat'] === $cat)));
    if (!$cards) continue;
    $dir .= '<section class="cat" id="' . $cat . '" aria-labelledby="cat-' . $cat . '"><div class="cat-h"><h3 id="cat-' . $cat . '">' . h($clabel) . '</h3><p class="what">' . h($blurb) . '</p></div>'
      . '<ul class="places places-3 places-dir r' . count($cards) % 3 . '">' . implode('', $cards) . '</ul></section>';
    $jump .= '<li><a href="#' . $cat . '">' . h($clabel) . '</a></li>';
  }
  $horizon = img($w, 'horizon', '', '(min-width: 900px) 70vw, 60vw');
  $count = count($pages);
  $vehicleCount = count(array_filter($pages, fn($r) => !empty($r['vehicle'])));
  // Things to do here, beside the map; the same ones as picture cards under the list.
  global $PEOPLE;
  [$tourSlug, $tour] = world_tour($w);
  [$buildText, $buildLink, $buildPic] = WORLD_BUILD[$w];
  $buildHref = '/play/city-builder/' . ($buildLink ? "#$buildLink" : '');
  $firstHref = "/worlds/$w/" . array_key_first($pages) . '/';
  $btn = fn($href, $icon, $text, $cls = '') => '<li' . ($cls ? ' class="' . $cls . '"' : '') . '><a class="wm-btn" href="' . $href . '">' . wm_icon($icon) . '<span>' . h($text) . '</span></a></li>';
  // three worlds have something of their own to do: names in hieroglyphs, a chariot race and a coat of arms
  $own = ['egypt' => ['/play/hieroglyphs/', 'write', 'Write your name', 'Hieroglyphs', 'Write your name'], 'roman' => ['/play/chariot-race/', 'race', 'Race a chariot', 'Chariot race', 'Race for your team'],
    'medieval' => ['/play/coat-of-arms/', 'arms', 'Design a shield', 'Coat of arms', 'Make your own coat of arms']][$w] ?? null;
  $go = ($story ? $btn($firstHref, 'start', 'Start with part 1', 'wm-main wm-half') : '')
    . ($own ? $btn($own[0], $own[1], $own[2], 'wm-main wm-half') : '')
    . '<li' . ($story || $own ? '' : ' class="wm-main"') . '><button type="button" class="wm-btn hunt-start" hidden>' . wm_icon('hunt') . '<span>Play the map hunt</span></button></li>'
    . $btn("/tours/$tourSlug/", 'tour', 'Guided tour')
    . $btn("/worlds/$w/people/", 'people', 'Meet the people')
    . $btn("/stories/$w/", 'story', 'Picture story')
    . $btn($buildHref, 'build', $buildText);
  $faces = '';
  foreach (array_slice(array_keys($PEOPLE[$w]), 0, 3) as $f) $faces .= person_img($w, $f, '90px');
  $cityPic = str_contains($buildPic, '/') ? img($w, basename($buildPic), '', '190px', 'loading="lazy"')
    : '<img src="/assets/cities/' . $buildPic . '-480.webp" width="480" height="270" alt="" decoding="async" loading="lazy">';
  $four = '';
  foreach ([['roman', 'aqueduct'], ['egypt', 'lotus-pool'], ['future', 'water-recycler'], ['heaven', 'fountain-of-life']] as [$cw, $cs]) $four .= '<span>' . img($cw, $cs, '', '80px', 'loading="lazy"') . '</span>';
  $more = wm_card("/worlds/$w/people/", count($PEOPLE[$w]) . ' to meet', 'Who lives here?', $faces, 'wm-people')
    . wm_card("/tours/$tourSlug/", 'Guided tour', $tour['h1'], img($w, basename($tour['stops'][0][0]), '', '150px', 'loading="lazy"') . person_img($w, $tour['guide'], '90px'), 'wm-tour')
    . wm_card("/stories/$w/", 'Picture story', 'A story in three chapters', story_img($w, 1, 1, '', '200px'), 'wm-fill')
    . wm_card($buildHref, 'City Builder', $buildText, $cityPic, str_contains($buildPic, '/') ? '' : 'wm-fill')
    . ($w === 'roman' ? wm_card('/play/mosaic/', 'Mosaic maker', 'Make your own mosaic', mosaic_trio(), 'wm-mosaic') : wm_card("/teachers/worksheets/$w-word-search/", 'To print', 'Word search', sheet_pic("$w-word-search"), 'wm-sheet'))
    . ($own ? wm_card($own[0], $own[3], $own[4], ...['egypt' => [hg_svg(['a', 't', 'l', 'a', 's']), 'wm-hiero'], 'roman' => [race_strip_img(), 'wm-race'], 'medieval' => [arms_trio(), 'wm-arms']][$w]) : wm_card('/compare/', 'Compare', 'Water in seven worlds', $four, 'wm-four'));
  $others = '';
  foreach (WORLD_ORDER as $o) if ($o !== $w) $others .= wm_card("/worlds/$o/", $WORLDS[$o]['short'], $WORLDS[$o]['name'], img($o, $WORLDS[$o]['card'], '', '150px', 'loading="lazy"'), "world-$o");
  $week = key(array_filter(TEACH_UNITS, fn($u) => $u[2] === $w));
  $unitTo = UNIT_STUDIES[$week][0];   // the world's unit study for homeschool
  $groundTex = tex($w, $W['ground'] . '-256');
  $roadTex = tex($w, 'ground-crossroads-256');
  $leadH = h($W['lead']);
  $star = WORLD_STAR[$w] ?? array_key_first($pages);
  $r = $pages[$star];
  $first = '<div class="mi">' . img($w, $star, '', '96px') . '<div><p class="mi-hint"><span class="on-mouse">Point at anything on the map.</span><span class="on-touch">Tap anything on the map.</span></p><p class="mi-name">' . h($r['name']) . '</p><p>' . h($r['summary']) . '</p><p class="mi-go"><a href="/worlds/' . $w . '/' . $star . '/">Open page</a></p></div></div>';
  $parts = '<p class="dir-go">' . ($story ? '<a class="btn btn-quiet btn-sm" href="/worlds/' . $w . '/story/">Read all ' . $count . ' parts in order</a> ' : '')
    . '<button type="button" class="btn btn-quiet btn-sm js-print">Print this list</button>' . classroom_btn("/worlds/$w/", true) . '</p>';
  $introH = h($D['intro']);
  // Over the list: the words people search for ("36 town buildings and places, plus 4 vehicles"), or the story and its parts.
  $listH = h($story ? $story['title'] . ", in $count parts" : sprintf($D['h2'], $count - $vehicleCount) . ($vehicleCount ? ", plus $vehicleCount vehicles" : ''));
  $noteH = h($D['note']);
  $sister = sister_box($D);
  [$asideH, $asideP] = array_map('h', $D['aside']);
  $stop = LIFE_ICON;
  $moon = NIGHT_ICON;
  $nightCard = night_card($w);
  $moonTitle = $w === 'heaven' ? 'Is there a night here?' : 'The city at night';
  $itemList = [];
  foreach (array_keys($pages) as $k => $slug) $itemList[] = ['@type' => 'ListItem', 'position' => $k + 1, 'name' => $pages[$slug]['name'], 'url' => url("/worlds/$w/$slug/")];
  page("/worlds/$w/", [
    'title' => $D['title'],
    'desc' => h($D['desc']),
    'og' => $w,
    'class' => "world world-$w",
    'css' => ['night'],
    'js' => ['hunt', 'streets', 'dusk', 'night'],
    'body' => <<<HTML
<section class="wm" id="hunt" aria-label="{$label}: city map">
  <div class="wm-in" data-map>
    <div class="wm-side">
      <div class="wm-about">
        <p class="tag">{$W['type']}</p>
        <h1>{$label}</h1>
        <p>{$leadH}</p>
      </div>
      <ul class="wm-go">{$go}</ul>
      <div class="hunt-bar" hidden></div>
      <div class="map-info" aria-live="polite">{$first}</div>
    </div>
    <div class="wm-stage">
      <div class="wm-sky" aria-hidden="true">{$horizon}</div>
      <div class="map-tools" hidden>
        <span class="zoom" role="group" aria-label="Zoom"><button type="button" class="ctrl" data-zoom="-1" aria-label="Zoom out">&minus;</button><button type="button" class="ctrl" data-zoom="0" aria-label="Show the whole city">Fit</button><button type="button" class="ctrl" data-zoom="1" aria-label="Zoom in"><span class="z-word">Zoom </span>+</button></span>
        <button type="button" class="ctrl map-full" hidden>Full screen</button>
        <select class="ctrl map-pick" aria-label="Light up a group on the map">{$groups}</select>
        <label class="ctrl toggle"><input type="checkbox" id="show-labels"> Names</label>
      </div>
      <button type="button" class="life-stop" hidden>{$stop}</button>
      <button type="button" class="life-stop night-btn" title="{$moonTitle}" aria-label="{$moonTitle}" hidden>{$moon}</button>
      {$nightCard}
      <div class="map-view">
        <div class="city city-6" style="--tex:url({$groundTex});--roadtex:url({$roadTex});--n:6;--y0:10">
          <div class="city-ground" aria-hidden="true"></div>
          <ul class="city-tiles" aria-label="Buildings, people and vehicles in the {$label} city">{$map}</ul>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="wrap section dir" aria-labelledby="dir-h">
  <div class="dir-head">
    <div>
      <h2 id="dir-h">{$listH}</h2>
      <p>{$introH}</p>
      {$parts}
      <nav aria-label="Building groups"><ul class="jump">{$jump}</ul></nav>
    </div>
    <aside class="panel" aria-labelledby="aside-h"><h3 id="aside-h">{$asideH}</h3><p>{$asideP}</p><p class="dir-note">{$noteH}</p></aside>
  </div>
  {$dir}
  {$sister}
</section>

<section class="wrap section next wm-next" aria-labelledby="next-h">
  <h2 id="next-h">Keep exploring</h2>
  <ul class="wm-more">{$more}</ul>
  <h2 class="wm-h">Six more worlds</h2>
  <ul class="wm-more wm-worlds">{$others}</ul>
  <p class="play-line">Also: <a href="/artwork/#{$w}">All {$label} artwork</a> · <a href="/teachers/worksheets/{$w}-vocabulary/">Key words to print</a> · <a href="{$unitTo}">Homeschool unit study</a> · <a href="/play/world-sort/">World sort</a> · <a href="/play/shadows/">Shadow match</a> · <a href="/play/puzzle/">Picture puzzle</a></p>
</section>
HTML,
    'ld' => [
      crumbs([['Home', '/'], [$label, "/worlds/$w/"]]),
      learning($D['title'], $D['desc'], "/worlds/$w/", $D['about']),
      ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => "Buildings of the $label city", 'numberOfItems' => $count, 'itemListElement' => $itemList],
    ],
  ]);

  // One page per building
  $slugs = array_keys($pages);
  $photosAll = $PHOTOS[$w];
  foreach ($slugs as $k => $slug) {
    $r = $pages[$slug];
    $photos = $photosAll[$slug] ?? [];
    $catLabel = $D['cats'][$r['cat']][0];
    $facts = '';
    foreach ($r['facts'] as $flabel => $val) $facts .= '<div><dt>' . h($flabel) . '</dt><dd>' . h($val) . '</dd></div>';
    // The page is two columns wide (one on a phone). Each cell is half a row: a part of the text and its photo, parts
    // without a photo two by two, then the drawing with things to look for. A cell left alone fills its row (.wide).
    $half = '(min-width: 1212px) 572px, (min-width: 700px) 47vw, 100vw';
    $cells = [];
    foreach ($r['sections'] as $n => $sec) {
      $id = 's' . ($n + 1);
      // A world can give every section a default label (Rome: History); a section can override it.
      $badge = '';
      $gospel = false;
      if (!empty($D['defaultTag'])) { [$cls, $txt] = SECTION_TAGS[$D['defaultTag']]; $badge = '<span class="badge ' . $cls . '">' . $txt . '</span> '; }
      foreach (array_slice($sec, 1) as $part) {
        if (!isset($part['tag'])) continue;
        [$cls, $txt] = SECTION_TAGS[$part['tag']];
        $gospel = $part['tag'] === 'gospel' && isset($r['part']);
        if ($gospel) $txt = 'Part ' . $r['part'][0] . ' of ' . count($pages);
        $badge = '<span class="badge ' . $cls . '">' . $txt . '</span> ';
      }
      $body = '<section class="read" aria-labelledby="' . $id . '"><h2 id="' . $id . '">' . $badge . h($sec[0]) . '</h2>';
      foreach (array_slice($sec, 1) as $part) {
        if (isset($part['tag'])) continue;
        if (isset($part['list'])) {
          $body .= '<ul class="read-list">';
          foreach ($part['list'] as $li) $body .= '<li>' . h($li) . '</li>';
          $body .= '</ul>';
        } else {
          foreach ($part as $para) $body .= '<p>' . h($para) . '</p>';
        }
      }
      if ($gospel) $body .= story_pager($w, $slug, $pages);
      $cells[] = $body . '</section>';
      if (isset($photos[$n])) $cells[] = photo_figure($w, $photos[$n], '', $half);
    }
    foreach (array_slice($photos, count($r['sections'])) as $p) $cells[] = photo_figure($w, $p, '', $half);
    $artWide = count($cells) % 2 ? '' : ' wide';
    $body = implode("\n    ", $cells);
    $long = str_word_count(html_entity_decode(strip_tags($body))) > 290 ? ' paper-long' : '';   // on paper: one photo, so that the page still fits on one sheet

    $look = '';
    foreach ($r['look'] as $l) $look .= '<li>' . h($l) . '</li>';
    $qs = '';
    foreach ($r['questions'] as $q) $qs .= '<li>' . h($q) . '</li>';
    $words = '';
    foreach ($r['words'] as $t => $d) {
      // a meaning that names its own word would give the answer away, so that word is not asked
      $ask = stripos($d, $t) === false ? ' data-more="' . h(implode('|', other_words($w, $slug, $t, $d))) . '"' : '';
      $words .= "<div$ask><dt>" . h($t) . '</dt><dd>' . h($d) . '</dd></div>';
    }
    $GLOBALS['CHECKS']["$w/$slug"] = substr_count($words, ' data-more=');   // stars to win in the word quiz, for the passport (play.php)
    $srcs = '';
    foreach ($r['sources'] as $s) {
      if (!isset($D['sources'][$s])) { fwrite(STDERR, "unknown source $w/$slug: $s\n"); continue; }
      $srcs .= '<li>' . h($D['sources'][$s]) . '</li>';
    }
    $rel = '';
    foreach ($r['related'] as $s) {
      if (!isset($pages[$s])) { fwrite(STDERR, "unknown related page $w/$slug: $s\n"); continue; }
      $rel .= building_card($w, $s, '(min-width: 641px) 100px, 28vw');
    }
    $cross = '';
    $shortName = fn($n) => preg_replace('~ \([^)]*\)$~', '', $n);   // small pictures leave out the second name: "Snack bar (thermopolium)"
    foreach (cross_links($w, $slug) as [$ow, $os]) {
      $cross .= '<li class="place place-link world-' . $ow . '" data-pp="' . "$ow/$os" . '"><a href="/worlds/' . $ow . '/' . $os . '/"><span class="place-art">' . img($ow, $os, art_alt($ow, $os), '(min-width: 900px) 150px, 28vw', 'loading="lazy"')
        . '</span><span class="tag">' . h($WORLDS[$ow]['name']) . '</span><span class="place-name">' . h($shortName($WORLD_DATA[$ow]['pages'][$os]['name'])) . '</span></a></li>';
    }
    // The world's people who are at home here (build/people.php). One person's story fits; two or three show their names.
    $folks = '';
    $here = array_filter($PEOPLE[$w] ?? [], fn($p) => in_array($slug, $p[3]));
    foreach ($here as $file => [$pname, $prole, $ptext]) {
      $folks .= '<li><a href="/worlds/' . $w . '/people/#' . $file . '">' . img($w, $file, art_alt($w, $file), '140px', 'loading="lazy"') . '<span><b>' . h($pname) . '</b><span class="sr-only">. </span><small>' . h($prole) . '</small>'
        . (count($here) === 1 ? '<span class="sr-only">. </span><span class="folk-text">' . h($ptext) . '</span>' : '') . '</span></a></li>';
    }
    // Teacher guides that use this building page.
    global $TEACH;
    $guides = '';
    foreach ($TEACH as $gs => $g) if (in_array("$w/$slug", $g['links'])) $guides .= '<li><a href="/teachers/' . $gs . '/">' . h($g['h1']) . '</a> <span class="what">(' . h($g['kind']) . ', ' . (ctype_alpha(substr($g['grades'], 1, 1)) ? '' : 'grades ') . h($g['grades']) . ')</span></li>';
    // The last cells: people, teacher guides and sources. The sources fill their row when they would stand alone in it.
    $tail = [];
    if ($folks) $tail[] = '<section class="read b-card folks-box" aria-labelledby="folks-h"><h2 id="folks-h">Who you might meet here</h2><ul class="folks' . (count($here) > 1 ? ' folks-many' : '') . '">' . $folks . '</ul></section>';
    if ($guides) $tail[] = '<section class="read b-card teach-box" aria-labelledby="teach-h"><h2 id="teach-h">Use it in class</h2><ul class="read-list">' . $guides . '</ul></section>';
    $srcWide = count($tail) % 2 ? '' : ' wide';
    $tail[] = '<section class="read b-card sources-box' . $srcWide . '" id="sources" aria-labelledby="src-h"><h2 id="src-h">Sources</h2><p>' . h($D['sourcesIntro']) . '</p><ul class="sources">' . $srcs . '</ul></section>';
    $tail = implode("\n    ", $tail);
    $crossBlock = $cross ? '<h2 id="cross-h">The same idea in other worlds</h2><ul class="places places-pics">' . $cross . '</ul>' : '';
    $prev = $slugs[($k - 1 + count($slugs)) % count($slugs)];
    $next = $slugs[($k + 1) % count($slugs)];
    $hero = crop_img($w, $slug, "Illustration of the " . strtolower($r['name']) . " ($label)", 480, 90, 'fetchpriority="high"');
    $heroFull = "/assets/artwork/$w/" . artwork_name($r['src']) . '.webp';
    $nameH = h($r['name']);
    $aka = '';
    // "Also called: orchard" says nothing under the title "Orchard". A Latin word stays: it says which language it is.
    if (!empty($r['latin']) && (!empty($D['akaLang']) || stripos($r['name'], $r['latin']) === false)) {
      $lang = empty($D['akaLang']) ? '' : ' lang="' . $D['akaLang'] . '"';
      $aka = '<p class="latin">' . h($D['aka']) . ': <i' . $lang . '>' . h($r['latin']) . '</i></p>';
    }
    $summaryH = h($r['summary']);
    $artH = h($r['art']);
    // The drawing again, next to the things to look for. Vehicles show their second illustration there: the back view.
    // data-lb opens the page's first full-size picture, so the viewer doesn't list the same drawing twice.
    $look2 = '<button type="button" class="art-zoom" data-lb="0" aria-label="View the illustration full size">' . crop_img($w, $slug, 'The ' . strtolower($r['name']) . ' again, to look at closely', 260, 60, 'loading="lazy"') . '</button>';
    if (!empty($r['vehicle'])) {
      $rearFull = "/assets/artwork/$w/" . artwork_name($r['src']) . '-back.webp';
      $look2 = '<figure class="rear-view"><button type="button" class="lb art-zoom" data-full="' . $rearFull . '" data-title="' . h($r['name']) . ' (back view)" data-credit="Illustration: The Atlas of Cities, free to use under CC BY 4.0" data-download="' . "$w-$slug-back.webp" . '" aria-label="View the back view full size">'
        . img($w, "rear-$slug", 'Back view of the ' . strtolower($r['name']) . " ($label)", '(min-width: 900px) 260px, 60vw', 'loading="lazy"') . '</button><figcaption>Back view</figcaption></figure>';
    }
    $catH = h($catLabel);
    $gc = classroom_line("/worlds/$w/$slug/", true);
    $step = fn($s, $rel, $label) => '<a href="/worlds/' . $w . '/' . $s . '/" rel="' . $rel . '">' . img($w, $s, '', '64px', 'loading="lazy"') . '<span class="pg-text"><span>' . $label . '</span> ' . h($shortName($pages[$s]['name'])) . '</span></a>';
    $prevLink = $step($prev, 'prev', 'Previous');
    $nextLink = $step($next, 'next', 'Next');
    $pageUrl = url("/worlds/$w/$slug/");
    $pageAddress = preg_replace('~^https?://|/$~', '', $pageUrl);
    // The illustration is free to reuse, and says so to search engines (Google Images shows it as licensable).
    $images = [['@type' => 'ImageObject', 'contentUrl' => url($heroFull), 'license' => 'https://creativecommons.org/licenses/by/4.0/',
      'acquireLicensePage' => url('/artwork/'), 'creditText' => SITE_NAME, 'creator' => ['@type' => 'Organization', 'name' => SITE_NAME],
      'copyrightNotice' => 'Illustration: ' . SITE_NAME . ', CC BY 4.0']];
    foreach ($photos as $p) $images[] = url("/assets/photos/$w/{$p['img']}-1600.webp");
    // Search results show about 160 characters: the page's extra line goes on only where it fits, or a
    // shorter one.
    $desc = $r['summary'];
    // A long name gets the world's shorter title pattern, so the title fits in a search result.
    $pageTitle = sprintf($D['pageTitle'], $r['name']);
    if (strlen($pageTitle) > 60 && !empty($D['pageTitleShort'])) $pageTitle = sprintf($D['pageTitleShort'], $r['name']);
    foreach ([$D['pageDesc'], $D['pageDescShort'] ?? ''] as $more) {
      if ($more !== '' && strlen($r['summary'] . $more) <= 160) { $desc = $r['summary'] . $more; break; }
    }
    // Hand-written for pages people see in Google but don't click (build/seo.php).
    if (isset(SEO["$w/$slug"])) [$pageTitle, $desc] = SEO["$w/$slug"];
    // On the world's map (or driving around it), so the page can point to it there.
    $onMap = in_array($slug, $D['map']) || !empty($r['vehicle']);
    // (these names are shorter on a phone, so the buttons stay in one row)
    // A few places have something more to show or to do (hieroglyphs.php, race.php). One with a button of its own gives the others short names.
    $extra = $GLOBALS['PLACE_EXTRAS']["$w/$slug"] ?? [];
    $goH = $extra['go'] ?? '';
    $names = fn($long, $short) => $goH ? $short : '<span class="b-long">' . $long . '</span><span class="b-short">' . $short . '</span>';
    $findH = $onMap ? '<a class="btn btn-quiet btn-sm" href="/worlds/' . $w . '/#find-' . $slug . '">' . $names('Find it on the map', 'Map') . '</a> ' : '';
    // Every building and vehicle is a city builder piece: open the builder with this one picked.
    if (!in_array("$w/$slug", NOT_PIECES)) $findH = $goH . '<a class="btn ' . ($goH ? 'btn-quiet ' : '') . 'btn-sm" href="/play/city-builder/#pick=' . WORLD_LETTER[$w] . $slug . '">' . (empty($r['vehicle']) ? $names('Build it in your city', 'Build it') : $names('Add it to your city', 'Add to city')) . '</a> ' . $findH;
    $topH = $extra['top'] ?? '';
    $endH = $extra['end'] ?? '';
    page("/worlds/$w/$slug/", [
      'title' => $pageTitle,
      'desc' => h($desc),
      'og' => is_file(PUB . "/assets/og/$w/$slug.jpg") ? "$w/$slug" : $w,
      'ogType' => 'article',
      'ogAlt' => $r['name'] . ', ' . $label . ': an illustration from ' . SITE_NAME,
      'class' => "world world-$w building",
      'lightbox' => true,
      'css' => $extra['css'] ?? [],
      'js' => ['check', ...$extra['js'] ?? []],
      'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/worlds/{$w}/">{$label}</a></li><li><a href="/worlds/{$w}/#{$r['cat']}">{$catH}</a></li><li aria-current="page">{$nameH}</li></ol></nav>
</div>
<section class="wrap b-hero">
  <div class="b-art"><button type="button" class="lb" data-full="{$heroFull}" data-title="{$nameH} (illustration)" data-credit="Illustration: The Atlas of Cities, free to use under CC BY 4.0" data-download="{$w}-{$slug}.webp" aria-label="View the illustration full size">{$hero}</button></div>
  <div class="b-intro">
    <p class="tag">{$label} · {$catH}</p>
    <h1>{$nameH}</h1>
    {$aka}
    <p class="lead">{$summaryH}</p>
    <dl class="facts">{$facts}</dl>
    <p class="b-tools">{$findH}<button type="button" class="btn btn-quiet btn-sm" data-listen hidden aria-pressed="false">Listen</button> <button type="button" class="btn btn-quiet btn-sm js-print">Print</button> <button type="button" class="btn btn-quiet btn-sm" data-copy="{$pageUrl}" hidden>Copy link</button></p>
    <p class="paper-name">Name <i></i> Date <i></i></p>
  </div>
</section>
{$topH}
<article class="wrap b-grid{$long}">
    {$body}
    <section class="read b-card art-box{$artWide}" id="artwork" aria-labelledby="art-h">
      {$look2}
      <div class="art-say">
        <h2 id="art-h"><span class="badge badge-art">Art</span> In this artwork</h2>
        <p>{$artH}</p>
        <div><h3>Look closer</h3><ul class="read-list">{$look}</ul></div>
      </div>
    </section>
    <section class="read b-card think-box" id="think" aria-labelledby="think-h">
      <h2 id="think-h">Think about it</h2>
      <ol class="questions">{$qs}</ol>{$gc}
    </section>
    <section class="read b-card words-box" id="words" data-key="{$w}/{$slug}" aria-labelledby="words-h">
      <h2 id="words-h">Key words</h2>
      <dl class="words">{$words}</dl>
      <p class="check-go" hidden><button type="button" class="btn btn-sm">Check yourself</button></p>
    </section>
    {$tail}
</article>
{$endH}
<section class="wrap section b-more" aria-labelledby="rel-h">
  <h2 id="rel-h">More in {$the}{$label}</h2>
  <ul class="places places-3">{$rel}</ul>
  <nav class="pager pager-pics" aria-label="Previous and next in {$the}{$label}">{$prevLink}<a href="/worlds/{$w}/" class="pager-all">See all</a>{$nextLink}</nav>
  {$crossBlock}
</section>
<p class="paper-from">From The Atlas of Cities, {$pageAddress}. Free to copy for your class.</p>
HTML,
      'ld' => [
        crumbs([['Home', '/'], [$label, "/worlds/$w/"], [$r['name'], "/worlds/$w/$slug/"]]),
        ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $pageTitle, 'description' => $r['summary'],
          'image' => $images, 'inLanguage' => 'en', 'dateModified' => LASTMOD, 'url' => url("/worlds/$w/$slug/"), 'mainEntityOfPage' => url("/worlds/$w/$slug/"),
          'about' => ['@type' => 'Thing', 'name' => $r['name']], 'keywords' => implode(', ', array_merge([$r['name'], $label], array_keys($r['words']))),
          'isPartOf' => ['@type' => 'CollectionPage', 'name' => $D['title'], 'url' => url("/worlds/$w/")],
          'author' => ['@type' => 'Organization', 'name' => SITE_NAME], 'publisher' => ['@type' => 'Organization', 'name' => SITE_NAME, 'logo' => ['@type' => 'ImageObject', 'url' => url('/assets/brand/atlas-logo-512.png')]],
          'isAccessibleForFree' => true, 'educationalUse' => 'Reading, discussion'],
      ],
    ]);
  }
  if ($story) story_page($w, $pages);
}

// ---------- People of each world: /worlds/{world}/people/ (content in build/people.php) ----------
// Everyone stands in one picture; one of them is open under it, drawn big, with a label for what they wear and carry. The picture
// is also a game ("Who am I?"), and two buttons print everyone on one page. Styles: public/css/people.css; script: public/js/people.js.

// Two people of each world, side by side on one strip of ground: the home page, and the people pages for the other worlds.
const PEOPLE_PAIRS = ['egypt' => ['people-2', 'people-6'], 'roman' => ['people-1', 'people-6'], 'medieval' => ['people-2', 'worker-1'], 'modern' => ['people-5', 'worker-1'],
  'green' => ['people-3', 'worker-2'], 'future' => ['people-5', 'people-6'], 'heaven' => ['people-2', 'people-3']];
function people_crowd($skip = '') {
  global $WORLDS, $PEOPLE;
  $crowd = '';
  foreach (PEOPLE_PAIRS as $w => $two) {
    if ($w === $skip) continue;
    $pair = '';
    foreach ($two as $f) $pair .= img($w, $f, art_alt($w, $f), '84px', 'loading="lazy"');   // 256 pixels are enough, also on the sharpest phones
    $crowd .= '<li class="world-' . $w . '"><a href="/worlds/' . $w . '/people/"><span class="pair">' . $pair . '</span><span class="p-name">' . h($WORLDS[$w]['short']) . ' people</span><span class="what">' . count($PEOPLE[$w]) . ' to meet</span></a></li>';
  }
  return $crowd;
}

// The labels around a person. Each has a spot on the picture (--x, --y) and its words at the side (--t), moved up or down where
// two would touch; a line joins the two (--d is how far down it runs). All in hundredths of the picture's height.
// On a phone a label too long for its side breaks into two halves (br.br), so its line still reaches it.
function person_tips($w, $tips) {
  $k = PEOPLE_SCALE[$w] ?? 1;
  $halves = function ($text, $room) {
    $n = strlen($text);
    $cut = 0;
    if ($n > $room) for ($i = 1; $i < $n; $i++) if ($text[$i] === ' ' && (!$cut || abs($n - 2 * $i) < abs($n - 2 * $cut))) $cut = $i;
    return $cut ? h(substr($text, 0, $cut)) . ' <br class="br">' . h(substr($text, $cut + 1)) : h($text);
  };
  $out = '';
  foreach (['l', 'r'] as $side) {
    $list = [];
    foreach ($tips as [$word, $note, $x, $y, $s]) if ($s === $side) $list[] = [$word, $note, 50 + ($x - 50) * $k, 100 - (100 - $y) * $k, 100 - (100 - $y) * $k];
    usort($list, fn($a, $b) => $a[3] <=> $b[3]);
    for ($go = 0; $go < 80; $go++) for ($i = 1; $i < count($list); $i++) {
      $miss = 17 - ($list[$i][4] - $list[$i - 1][4]);
      if ($miss > 0) { $list[$i - 1][4] -= $miss / 2; $list[$i][4] += $miss / 2; }
    }
    $off = $list ? max(0, 6 - $list[0][4]) - max(0, end($list)[4] - 94) : 0;
    foreach ($list as [$word, $note, $x, $y, $t]) {
      $t += $off;
      $d = round($y - $t, 1);
      if (abs($d) < 1) { $t = $y; $d = 0; }
      $down = ($d > 0) === ($side === 'l');   // the line falls or climbs, read from left to right
      $line = $d ? '<svg viewBox="0 0 9 9" preserveAspectRatio="none"><path d="' . ($down ? 'M0 0L9 9' : 'M0 9L9 0') . '"/></svg>' : '';
      $room = min(104, 132 - 2.9 * ($side === 'l' ? 50 - $x : $x - 50));   // pixels on a 360-pixel phone
      $out .= '<li class="tip tip-' . $side . ($d ? '' : ' flat') . '" style="--x:' . round($x, 1) . ';--t:' . round($t, 1) . ';--d:' . $d . '"><span><b>' . $halves($word, $room / 7.6) . '</b>' . ($note === '' ? '' : ' <small>' . $halves($note, $room / 5.6) . '</small>') . '</span><i aria-hidden="true">' . $line . '</i></li>';
    }
  }
  return '<ul class="tips" aria-label="What they wear and carry">' . $out . '</ul>';
}

function people_page($w) {
  global $WORLDS, $WORLD_DATA, $PEOPLE, $PEOPLE_INTRO, $PEOPLE_GEAR;
  [$title, $intro, $tag, $pageTitle, $desc] = $PEOPLE_INTRO[$w];
  $label = $WORLDS[$w]['name'];
  // What a legionary wore (Rome only): six photos, then a line on Ephesians 6 with a link to our sister site's lesson.
  $gear = '';
  if (!empty($PEOPLE_GEAR[$w])) {
    $tiles = '';
    foreach ($PEOPLE_GEAR[$w] as $p) $tiles .= '<li><h3>' . h($p['name']) . '</h3>' . photo_figure($w, $p, 'gear-photo', '(min-width: 900px) 360px, 48vw') . '</li>';
    $gear = '<section class="wrap section gear" id="legionary-gear" aria-labelledby="gear-h"><h2 id="gear-h">What a legionary wore</h2>'
      . '<p class="lead">From head to toe, mostly real pieces kept in museums. Click a photo to see it full size.</p><ul class="gear-grid">' . $tiles . '</ul>'
      . '<p class="gear-note">The apostle Paul lived in this Roman world. In his letter to the Ephesians he used a soldier\'s belt, breastplate, shoes, shield, helmet and sword as a picture of what God gives His people (Ephesians 6:14-17). Our sister site has <a href="' . SISTER_URL . 'armor-of-god/">the armor of God for kids</a>.</p></section>';
  }
  [$bcls, $btxt] = SECTION_TAGS[$tag];
  [$tourSlug, $tour] = world_tour($w);
  $count = count($PEOPLE[$w]);
  $line = $ones = '';
  $list = $bank = [];
  foreach ($PEOPLE[$w] as $file => [$name, $role, $text, $places, $clue, $tips]) {
    $list[] = ['@type' => 'ListItem', 'position' => count($list) + 1, 'name' => $name, 'url' => url("/worlds/$w/people/#$file")];
    foreach ($tips as [$word]) $bank[$word] = ($bank[$word] ?? 0) + 1;
    $size = PEOPLE_SIZE["$w/$file"] ?? 1;
    $line .= '<li><a href="#' . $file . '" data-clue="' . h($clue) . '"><span class="pp-pic"' . ($size === 1 ? '' : ' style="--s:' . $size . '"') . '>' . img($w, $file, '', '(min-width: 700px) 190px, 84px') . '</span><b>' . preg_replace('/\S+-\S+/', '<span>$0</span>', h($name)) . '</b></a></li>';
    // Everyone walks on the world's map; one of them also leads its guided tour.
    $more = '<a class="btn btn-sm" href="/worlds/' . $w . '/#find-' . $file . '">Find them on the map</a>';
    if ($tour && $tour['guide'] === $file) $more .= ' <a class="btn btn-quiet btn-sm" href="/tours/' . $tourSlug . '/">Join their tour</a>';
    if ($w === 'egypt' && $file === 'people-2') $more .= ' <a class="btn btn-quiet btn-sm" href="/play/hieroglyphs/">Write your name like a scribe</a>';
    if ($w === 'medieval' && $file === 'people-2') $more .= ' <a class="btn btn-quiet btn-sm" href="/play/coat-of-arms/#squire">Paint his shield</a>';
    if ($gear && $file === 'people-6') $more .= ' <a class="btn btn-quiet btn-sm" href="#legionary-gear">See the real gear</a>';
    $links = '';
    foreach ($places as $p) {
      if (!isset($WORLD_DATA[$w]['pages'][$p])) { fwrite(STDERR, "unknown people link $w/$file: $p\n"); continue; }
      $links .= '<li><a href="/worlds/' . $w . '/' . $p . '/"><span class="pp-spot">' . crop_img($w, $p, '', 84, 20, 'loading="lazy"') . '</span>' . h($WORLD_DATA[$w]['pages'][$p]['name']) . '</a></li>';
    }
    $ones .= '<li class="pp-one" id="' . $file . '"><div class="pp-fig"><button type="button" class="lb" data-full="/assets/artwork/' . "$w/$file" . '.webp" data-title="' . h("$label: $name") . '" data-credit="Illustration: The Atlas of Cities, free to use under CC BY 4.0" data-download="atlas-of-cities-' . "$w-$file" . '.webp" aria-label="View full size: ' . h($name) . '">'
      . img($w, $file, $name . ', ' . lcfirst($role) . " ($label)", '(min-width: 900px) 410px, 300px', 'loading="lazy"') . '</button>' . person_tips($w, $tips) . '</div>'
      . '<div class="pp-text"><p class="tag">' . h($role) . '</p><h2>' . h($name) . '</h2><p class="pp-read">' . h($text) . '</p>'
      . '<p class="pp-where">Where to find them</p><ul class="pp-places">' . $links . '</ul><p class="pp-go">' . $more . '</p></div></li>';
  }
  // on the sheet with blanks: every word once, with how often it is needed
  ksort($bank, SORT_FLAG_CASE | SORT_STRING);
  $words = implode('', array_map(fn($t, $n) => '<li>' . h($t) . ($n > 1 ? " ($n)" : '') . '</li>', array_keys($bank), $bank));
  $files = array_keys($PEOPLE[$w]);
  $mini = fn($n) => implode('', array_map(fn($f) => img($w, $f, '', '30px', 'loading="lazy"'), array_slice($files, 0, $n)));
  $do = '<li><button type="button" data-paper="poster" hidden><span class="pp-sheet">' . $mini(4) . '</span><span><b>Print the poster</b> Everyone on one page, with labels</span></button></li>'
    . '<li><button type="button" data-paper="blank" hidden><span class="pp-sheet pp-sheet-b">' . $mini(2) . '</span><span><b>Print it to fill in</b> Blank labels and a word bank</span></button></li>';
  if ($tour) $do .= '<li><a href="/tours/' . $tourSlug . '/"><span class="pp-do-pic">' . person_img($tour['world'], $tour['guide'], '80px') . '</span><span><b>Take the tour</b> ' . h($tour['h1']) . '</span></a></li>';
  $do .= '<li><a href="/worlds/' . $w . '/"><span class="pp-do-pic pp-do-map">' . crop_img($w, $WORLDS[$w]['card'], '', 80, 19, 'loading="lazy"') . '</span><span><b>See the whole city</b> Everyone walks on its map</span></a></li>';
  // the next world's people, for "try another" at the end of the game
  $order = array_values(array_filter(WORLD_ORDER, fn($o) => !empty($PEOPLE[$o])));
  $nextW = $order[(array_search($w, $order) + 1) % count($order)];
  $nextName = h($WORLDS[$nextW]['name']);
  $horizon = img($w, 'horizon', '', '(min-width: 760px) 960px, 320px');   // a soft background: a smaller picture will do
  $others = people_crowd($w);
  $titleH = h($title); $introH = h($intro);
  $address = preg_replace('~^https?://~', '', url("/worlds/$w/people/"));
  $gc = classroom_line("/worlds/$w/people/");
  page("/worlds/$w/people/", [
    'title' => $pageTitle,
    'desc' => h($desc),
    'og' => is_file(PUB . "/assets/og/$w/people.jpg") ? "$w/people" : $w,
    'class' => "world world-$w people-page",
    'lightbox' => true,
    'css' => ['people'],
    'js' => ['people'],
    'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/worlds/{$w}/">{$label}</a></li><li aria-current="page">People</li></ol></nav>
</div>
<section class="wrap pp" data-world="{$w}">
  <div class="pp-stage" id="who" style="--n:{$count}">
    <div class="pp-land" aria-hidden="true">{$horizon}</div>
    <div class="pp-say">
      <div><h1>{$titleH}</h1><p class="lead"><span class="badge {$bcls}">{$btxt}</span> {$introH}</p></div>
      <button type="button" class="btn pp-start" hidden>Play: Who am I? <small></small></button>
    </div>
    <div class="pp-game" hidden>
      <div class="pp-bub">
        <p class="pp-n"></p>
        <p class="pp-clue" tabindex="-1"></p>
        <p class="pp-res" aria-live="polite"></p>
        <p class="pp-btns"><button type="button" class="btn btn-sm pp-on">Next</button> <a class="btn btn-quiet btn-sm pp-other" href="/worlds/{$nextW}/people/#who">Try {$nextName}</a> <button type="button" class="btn btn-quiet btn-sm" data-listen=".pp-clue" hidden>Listen</button> <button type="button" class="btn btn-quiet btn-sm pp-stop">Stop</button></p>
      </div>
    </div>
    <ul class="pp-line">{$line}</ul>
  </div>
  <div class="pp-paper"><p class="pp-h">{$titleH}</p><p class="pp-me">Name</p></div>
  <div class="pp-open">
    <p class="pp-bar" hidden><button type="button" class="ctrl" data-listen=".pp-one.on :is(h2, .pp-read)" hidden>Listen</button> <button type="button" class="ctrl" data-turn="-1" aria-label="Previous person">&lsaquo;</button> <span class="pp-at"></span> <button type="button" class="ctrl" data-turn="1" aria-label="Next person">&rsaquo;</button></p>
    <ol class="pp-all">{$ones}</ol>
  </div>
  <div class="pp-paper"><ul class="pp-bank" aria-label="Word bank">{$words}</ul><p class="pp-from">From The Atlas of Cities, {$address}. Free to copy for your class.</p></div>
  <ul class="pp-do">{$do}</ul>{$gc}
</section>
{$gear}
<section class="wrap section pp-others" aria-labelledby="next-h">
  <h2 id="next-h">People of the other worlds</h2>
  <ul class="crowd">{$others}</ul>
</section>
HTML,
    'ld' => [crumbs([['Home', '/'], [$label, "/worlds/$w/"], ['People', "/worlds/$w/people/"]]),
      ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $title, 'numberOfItems' => count($list), 'itemListElement' => $list]],
  ]);
}


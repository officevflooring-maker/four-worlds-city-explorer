<?php
// ---------- /play/coat-of-arms/: make your own coat of arms, and be a herald ----------
// The drawings, the words of a herald and the old shields are in arms.php. Browser side: public/js/arms.js, public/css/arms.css;
// the parts of a coat of arms are a picture with numbers and a quiz, like the covered wagon's (public/js/parts.js, public/css/crane.css).

// ---------- The maker ----------
$caFirst = arms(ARMS_FIRST);
$caButton = fn($cls, $data, $on, $label, $in) => '<button type="button" class="' . $cls . '" ' . $data . ' aria-pressed="' . ($on ? 'true' : 'false') . '"' . ($label ? ' aria-label="' . h($label) . '" title="' . h($label) . '"' : '') . '>' . $in . '</button>';
// What it is shown as: a small picture for each button, in the colors of the shield.
$caShield = 'M14 14H386V170C386 320 300 412 200 470C100 412 14 320 14 170Z';
$caMini = fn($t, $fill = 'var(--a)') => '<g transform="' . $t . '"><path d="' . $caShield . '" fill="' . $fill . '" stroke="#24150c" stroke-width="26" stroke-linejoin="round"/></g>';
const CA_LOOKS = ['full' => 'Coat of arms', 'shield' => 'Shield', 'flag' => 'Flag', 'squire' => 'A squire', 'line' => 'Color it in'];
$caLookArt = [
  'full' => '<path d="M36 5C24 5 14 12 9 24C15 23 18 25 20 29L30 20H42L52 29C54 25 57 23 63 24C58 12 48 5 36 5Z" fill="var(--a)" stroke="#24150c" stroke-width="1.6" stroke-linejoin="round"/><path d="M29 9C29 5 43 5 43 9V21H29Z" fill="#c9d0d8" stroke="#24150c" stroke-width="1.6"/><path d="M31 15H41" stroke="#24150c" stroke-width="2"/>' . $caMini('translate(24.500 18) scale(.0575)') . '<path d="M12 40Q36 47 60 40V46Q36 53 12 46Z" fill="#fbf3dc" stroke="#24150c" stroke-width="1.500"/>',
  'shield' => $caMini('translate(17 4) scale(.095)'),
  'flag' => '<path d="M20 4V50" stroke="#a8703a" stroke-width="3.500" stroke-linecap="round"/><path d="M22 7C32 4 42 10 54 7V41C42 44 32 38 22 41Z" fill="var(--a)" stroke="#24150c" stroke-width="2" stroke-linejoin="round"/>',
  'line' => $caMini('translate(9 4) scale(.095)', '#fff') . '<path d="M43 40L60 16L66 20L49 44L42 47Z" fill="#b8562c" stroke="#222" stroke-width="1.800" stroke-linejoin="round"/>',
];
$caLooks = '';
foreach (CA_LOOKS as $id => $name) $caLooks .= $caButton('ca-look', 'data-look="' . $id . '"', $id === 'full', '', ($id === 'squire' ? '<span class="ca-look-man">' . thumb_img(thumb('medieval', 'people-2'), '', 'loading="eager"') . '</span>'
  : '<svg viewBox="0 0 72 52" aria-hidden="true">' . $caLookArt[$id] . '</svg>') . '<span>' . h($name) . '</span>');

$caShapes = $caPatterns = $caRows = $caSyms = '';
foreach (ARMS_SHAPES as $id => [$name, $d, , , $when]) $caShapes .= $caButton('ca-shape', 'data-s="' . $id . '"', $id === $caFirst['s'], '', '<svg viewBox="-10 -4 420 488" aria-hidden="true"><path d="' . $d . '" fill="var(--a)" stroke="#24150c" stroke-width="15" stroke-linejoin="round"/></svg><b>' . h($name) . '</b><small>' . h($when) . '</small>');
foreach ($ARMS_PATTERNS as $id => [$name, , , , $d]) $caPatterns .= $caButton('ca-pat', 'data-p="' . $id . '"', $id === $caFirst['p'], $name, '<svg viewBox="0 0 400 484" aria-hidden="true"><g clip-path="url(#ca-clip)"><path d="M0 0H400V484H0Z" fill="var(--a)"/>'
  . ($d === 'border' ? '<path d="' . $caShield . '" fill="none" stroke="var(--b)" stroke-width="100"/>' : ($d ? '<path d="' . $d . '" fill="var(--b)"/>' : '')) . '</g><path d="' . $caShield . '" fill="none" stroke="#24150c" stroke-width="18" stroke-linejoin="round"/></svg>');
foreach (['a' => 'Shield', 'b' => 'Pattern', 'c' => 'Symbol'] as $k => $name) {
  $dots = '';
  foreach (ARMS_COLORS as $c => [$hex, $plain, $word]) $dots .= $caButton('ca-dot', 'data-k="' . $k . '" data-v="' . $c . '" style="--d:' . $hex . '"', $caFirst[$k] === $c, '', '<i></i><b>' . $plain . '</b><small>' . $word . '</small>');
  $caRows .= '<div class="ca-row" role="group" aria-label="' . $name . '" data-row="' . $k . '"><span>' . $name . '</span>' . $dots . '</div>';
}
foreach (ARMS_SYMBOLS as $id => [$name]) $caSyms .= $caButton('ca-sym', 'data-y="' . $id . '"', $id === $caFirst['y'], $name, '');
$caSyms .= $caButton('ca-sym ca-none', 'data-y=""', false, 'No symbol', '<svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="15"/><path d="M13.500 34.500L34.500 13.500"/></svg>');
const CA_MOTTOS = ['Brave and kind', 'Never give up', 'Help first', 'Faith, hope, love', 'Truth wins', 'Always ready', 'Stand together', 'Keep your word', 'Small but mighty'];
$caIdeas = '';
foreach (CA_MOTTOS as $m) $caIdeas .= '<button type="button" class="chip" data-motto aria-pressed="' . ($m === ARMS_MOTTO ? 'true' : 'false') . '">' . $m . '</button>';
$caTabs = $caPanel = '';
foreach (['shape' => ['Shield', '<p class="ca-t" id="ca-t1">Shape</p><div class="ca-shapes" role="group" aria-labelledby="ca-t1">' . $caShapes . '</div><p class="ca-t" id="ca-t2">Pattern</p><div class="ca-pats" role="group" aria-labelledby="ca-t2">' . $caPatterns . '</div>'],
    'color' => ['Colors', '<div class="ca-rows"><p class="ca-kinds" aria-hidden="true"><span>Metals</span><span>Colors</span></p>' . $caRows . '</div>'],
    'symbol' => ['Symbol', '<div class="ca-where" role="group" aria-label="Where it goes"><button type="button" class="chip" data-where="shield" aria-pressed="true">On the shield</button><button type="button" class="chip" data-where="helmet" aria-pressed="false">On the helmet</button></div>'
      . '<div class="ca-syms" role="group" aria-label="Symbol">' . $caSyms . '</div><div class="ca-many"><p class="ca-t" id="ca-t3">How many?</p><div class="ca-counts" role="group" aria-labelledby="ca-t3"></div></div>'],
    'motto' => ['Motto', '<label class="ca-t" for="ca-motto">Words to live by</label><input id="ca-motto" type="text" maxlength="28" value="' . h(ARMS_MOTTO) . '" autocomplete="off" enterkeyhint="done"><div class="ca-ideas" role="group" aria-label="Ideas">' . $caIdeas . '</div><p class="ca-note">Families put their motto on a ribbon under the shield.</p>'],
  ] as $id => [$name, $in]) {
  $on = $id === 'shape';
  $caTabs .= '<button type="button" role="tab" id="ca-tab-' . $id . '" aria-controls="ca-p-' . $id . '" aria-selected="' . ($on ? 'true' : 'false') . '"' . ($on ? '' : ' tabindex="-1"') . '>' . $name . '</button>';
  $caPanel .= '<div class="ca-panel" role="tabpanel" id="ca-p-' . $id . '" aria-labelledby="ca-tab-' . $id . '"' . ($on ? '' : ' hidden') . '>' . $in . '</div>';
}
[$caBlazon, $caPlain] = arms_words($caFirst);
$caStage = arms_svg(ARMS_FIRST, 'full', 'A coat of arms: a blue shield with a gold standing lion, a helmet with blue and gold cloth and a lion on top, and a ribbon with the words ' . ARMS_MOTTO, '', ARMS_MOTTO);
$caStyle = '--a:' . ARMS_COLORS[$caFirst['a']][0] . ';--b:' . ARMS_COLORS[$caFirst['b']][0] . ';--c:' . ARMS_COLORS[$caFirst['c']][0];

// ---------- Be the herald: seven words for colors and eight for patterns, as small shields ----------
$caKey = '';
foreach (ARMS_COLORS as $c => [, $plain, $word]) $caKey .= '<li>' . arms_svg("heater-plain-$c-or-star-or-0-star") . '<b>' . $word . '</b><small>' . $plain . '</small></li>';
foreach (['halves' => ['per pale', 'two halves'], 'quarters' => ['quarterly', 'quarters'], 'checks' => ['chequy', 'checks'], 'fess' => ['a fess', 'band across'], 'bend' => ['a bend', 'slanted band'], 'chevron' => ['a chevron', 'like a roof'], 'cross' => ['a cross', 'like a plus'], 'saltire' => ['a saltire', 'like an X']] as $p => [$word, $plain])
  $caKey .= '<li>' . arms_svg("heater-$p-ar-gu-star-or-0-star") . '<b>' . $word . '</b><small>' . $plain . '</small></li>';

// ---------- Old shields, still in use ----------
$caOld = '';
foreach (ARMS_OLD as $id => [$arms, $who, $when, $today]) $caOld .= '<li><button type="button" data-arms="' . $arms . '"><img src="/assets/arms/' . $id . '.svg" width="420" height="500" alt="' . h(arms_words(arms($arms))[1]) . '" loading="lazy" decoding="async"><span class="ca-old-t"><b>' . h($who) . '</b><i>' . h($when) . '</i><span>' . h($today) . '</span></span></button></li>';

// ---------- The parts of a coat of arms: name, what it is, where its number stands, what it points at ----------
const CA_PARTS = [
  ['Crest', 'Stands on top of the helmet.', [196, 46], [392, 96]],
  ['Ring', 'or torse. Twisted cloth under the crest.', [704, 46], [530, 194]],
  ['Helmet', 'With slits to see through.', [450, 262]],
  ['Cloth', 'or mantling. It kept the hot sun off.', [96, 356]],
  ['Shield', 'The most important part.', [800, 800], [618, 700]],
  ['Field', 'The color behind everything.', [310, 480]],
  ['Symbol', 'or charge. An animal, a plant or a thing.', [100, 800], [382, 690]],
  ['Motto', 'A few words to live by.', [176, 938]],
];
function ca_parts() {
  $lines = $nums = $list = '';
  foreach (CA_PARTS as $i => $p) {
    [$x, $y] = $p[2];
    if (isset($p[3])) {
      $lines .= '<path d="M' . $x . ' ' . $y . 'L' . $p[3][0] . ' ' . $p[3][1] . '"/>';
      $nums .= '<circle class="pq-dot" cx="' . $p[3][0] . '" cy="' . $p[3][1] . '" r="10" fill="#f2b52b" stroke="#4a320b" stroke-width="4"/>';
    }
    $nums .= '<g class="pq-num" data-part="' . $i . '" transform="translate(' . $x . ' ' . $y . ')"><g><circle r="36" fill="#f2b52b" stroke="#4a320b" stroke-width="4.500"/><text y="15" fill="#17202b" font-family="system-ui, sans-serif" font-size="43" font-weight="700" text-anchor="middle">' . ($i + 1) . '</text></g></g>';
    $list .= '<li data-find="the ' . strtolower($p[0]) . '"><b>' . h($p[0]) . '</b> <span>' . h($p[1]) . '</span></li>';
  }
  $svg = '<svg viewBox="' . ARMS_BOX['full'] . '" role="group" aria-label="A coat of arms with all its parts: a red shield with a silver horse, a helmet with red and silver cloth, a horse on top and a ribbon with words.">'
    . arms_full(arms('heater-plain-gu-ar-horse-ar-1-horse'), 'Ride on') . '<g fill="none" stroke="#fff" stroke-width="14" stroke-linecap="round">' . $lines . '</g><g fill="none" stroke="#4a320b" stroke-width="6" stroke-linecap="round">' . $lines . '</g>' . $nums . '</svg>';
  return '<section class="wrap section cr pq ca-parts" id="parts" data-quiz aria-labelledby="pq-h"><div class="cr-top"><div class="cr-scene">' . $svg . '</div><div class="cr-side"><h2 id="pq-h">The parts of a coat of arms</h2>'
    . '<div class="pq-bar" hidden><p class="pq-say" role="status">Tap a number, or try the quiz.</p><button type="button" class="btn">Quiz me</button></div><ol class="cr-parts pq-list">' . $list . '</ol></div></div></section>';
}
$caParts = ca_parts();

// ---------- Good to know ----------
$caPair = fn($arms, $far) => '<span class="' . ($far ? 'ca-blur' : '') . '">' . arms_svg($arms) . '</span>';
$caRoll = '';
foreach (['heater-cross-gu-ar-star-or-0-star', 'heater-plain-ar-sa-eagle-sa-1-eagle', 'heater-down-or-az-star-or-0-star', 'heater-chevron-ve-or-star-or-0-star', 'heater-bend-or-gu-star-or-0-star', 'heater-plain-pu-or-lily-or-3-lily', 'heater-checks-az-ar-star-or-0-star', 'heater-plain-gu-or-castle-or-1-castle'] as $t) $caRoll .= arms_svg($t);
$caFacts = [
  ['<span class="ca-two">' . $caPair('heater-plain-az-or-lion-or-1-lion', true) . $caPair('heater-plain-az-or-lion-gu-1-lion', true) . '</span>', 'Which lion can you see?', 'Gold and silver count as metals. Heralds put a metal on a color, or a color on a metal, so that people can tell a shield from far away.'],
  ['<span class="ca-roll">' . $caRoll . '</span>', 'What did heralds do?', 'They ran the tournaments: they called out the knights and judged the matches. They also kept books with rows of painted shields.'],
  ['<span class="ca-seven">' . implode('', array_map(fn($c) => '<i style="--d:' . $c[0] . '"></i>', ARMS_COLORS)) . '</span>', 'What do the colors mean?', 'Nothing fixed. People picked what they liked, or what was easy to see. You can give yours a meaning of your own.'],
  ['<span class="ca-kin">' . arms_svg('heater-bend-ve-or-star-or-0-star') . '<em></em>' . arms_svg('heater-bend-ve-or-star-or-0-star') . '</span>', 'Does my last name have one?', 'No. A coat of arms belongs to one person, and later to the children. It does not belong to everyone with the same name.'],
];
$caFactsH = '';
foreach ($caFacts as [$art, $q, $a]) $caFactsH .= '<li><span class="ca-fact-art">' . $art . '</span><div><h3>' . h($q) . '</h3><p>' . h($a) . '</p></div></li>';

// ---------- More from the Medieval Kingdom: four cards ----------
$kingdomPic = fn($s) => '<span class="pa pa-place" aria-hidden="true">' . img('medieval', $s, '', '(min-width: 900px) 200px, 40vw', 'loading="lazy"') . '</span>';
[$caTour, $caTourData] = world_tour('medieval');
$caMore = play_card('/worlds/medieval/tournament-field/', 'Tournament field', $kingdomPic('tournament-field'), 'Where knights jousted and heralds called their names.')
  . play_card('/worlds/medieval/crane/#lift', 'Treadwheel crane', $kingdomPic('crane'), 'Walk inside the wheel and lift stones for a bell tower.')
  . play_card("/tours/$caTour/", $caTourData['h1'], '<span class="pa pa-tour" aria-hidden="true">' . person_img('medieval', $caTourData['guide'], '110px') . '</span>', 'A short tour with a guide and a question at every stop.')
  . play_card('/teachers/worksheets/coat-of-arms-template/', 'A blank one to print', '<span class="pa pa-print" aria-hidden="true">' . sheet_pic('coat-of-arms-template') . sheet_pic('read-a-coat-of-arms') . '</span>', 'Draw your own on paper, or color shields like a herald.');

$gc = classroom_btn('/play/coat-of-arms/');
page('/play/coat-of-arms/', [
  'title' => 'Coat of arms maker for kids: design your own shield',
  'desc' => h('Design your own coat of arms: pick a shield, a pattern, colors, an animal and a motto. Save it, print it or color it in. With a heralds\' game and eight famous shields. Free, no sign-up.'),
  'og' => 'coat-of-arms',
  'ogAlt' => 'A coat of arms: a blue shield with a gold lion, a helmet with blue and gold cloth, and a ribbon with the words Brave and kind.',
  'class' => 'play arms-page',
  'css' => ['crane', 'arms'],
  'js' => ['arms', 'parts'],
  'body' => <<<HTML
<div class="ca-page world-medieval" style="{$caStyle}">
<svg class="ca-defs" width="0" height="0" aria-hidden="true"><clipPath id="ca-clip"><path d="{$caShield}"/></clipPath></svg>
<section class="wrap ca" data-maker aria-label="Coat of arms maker">
  <div class="ca-head"><h1>Make your own coat of arms</h1><div class="ca-mix"><button type="button" class="btn btn-sm btn-quiet" data-undo disabled>Undo</button><button type="button" class="btn btn-sm" data-mix>Surprise me</button></div></div>
  <div class="ca-show">
    <div class="ca-stage" data-on="full">{$caStage}</div>
    <div class="ca-looks" role="group" aria-label="Show it as">{$caLooks}</div>
    <div class="ca-go"><button type="button" class="btn" data-save>Save picture</button><button type="button" class="btn btn-quiet" data-print>Print</button><button type="button" class="btn btn-quiet" data-link>Copy link</button></div>
  </div>
  <div class="ca-make">
    <noscript><p class="ca-nojs">The maker needs JavaScript. You can <a href="/teachers/worksheets/coat-of-arms-template/">print a blank coat of arms</a> and color it by hand.</p></noscript>
    <div class="ca-tabs" role="tablist" aria-label="Parts to change">{$caTabs}</div>
    <div class="ca-panels">{$caPanel}</div>
    <div class="ca-words">
      <div><p class="ca-says">A herald would say:</p><p class="ca-blazon">{$caBlazon}</p><p class="ca-plain" aria-live="polite">{$caPlain}</p></div>
      <div class="ca-far"><span class="ca-far-pic" aria-hidden="true"></span><p class="ca-verdict"></p></div>
    </div>
  </div>
</section>

<section class="wrap section ca-game" data-herald aria-labelledby="game-h" hidden>
  <div class="ca-game-key"><h2 id="game-h">Be the herald</h2><p>Heralds had their own words for a shield. Many came from French.</p><ul class="ca-key">{$caKey}</ul></div>
  <div class="ca-game-play">
    <p class="ca-round"></p>
    <p class="ca-call"></p>
    <div class="ca-picks" role="group" aria-label="Four shields"></div>
    <div class="ca-answer"><p role="status">Which shield is it?</p><button type="button" class="btn" hidden>Next</button></div>
  </div>
</section>

<section class="wrap section ca-old" aria-labelledby="old-h">
  <div class="sec-row"><div><h2 id="old-h">Old shields you can still see today</h2><p>Tap one to open it in the maker.</p></div></div>
  <ul>{$caOld}</ul>
</section>

{$caParts}

<section class="wrap section ca-facts" aria-labelledby="facts-h">
  <h2 id="facts-h">Good to know</h2>
  <ul>{$caFactsH}</ul>
</section>

<section class="wrap section hub-more" aria-labelledby="more-h">
  <div class="sec-row"><h2 id="more-h">More from the Medieval Kingdom</h2>{$gc}</div>
  <ul class="play-cards hub-cards">{$caMore}</ul>
</section>
</div>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Coat of arms', '/play/coat-of-arms/']]),
    learning('Make your own coat of arms', 'A free maker for a coat of arms with a shield, a pattern, colors, a symbol and a motto, a game with the words of heralds, and eight old shields that are still in use.', '/play/coat-of-arms/', [['@type' => 'Thing', 'name' => 'Coat of arms'], ['@type' => 'Thing', 'name' => 'Heraldry'], ['@type' => 'Thing', 'name' => 'Middle Ages']])],
]);

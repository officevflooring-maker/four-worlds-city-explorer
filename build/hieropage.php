<?php
// ---------- /play/hieroglyphs/: write your name in hieroglyphs ----------
// The signs, the chart and the drawing functions are in hieroglyphs.php. Browser side: public/js/hieroglyphs.js,
// public/css/hieroglyphs.css.

// What a name can be written on: a small picture for each button.
const HG_LOOKS = [
  'wall' => ['Tomb wall', '<rect width="72" height="46" fill="#efd9a6"/><path d="M0 4H72M0 42H72" stroke="#3a2413" stroke-width="8"/><path d="M0 4H72M0 42H72" stroke="#fff2cf" stroke-width="5"/><path d="M0 4H72M0 42H72" stroke="#2a7fa8" stroke-width="5" stroke-dasharray="6 18"/><path d="M12 4H72M12 42H72" stroke="#b8562c" stroke-width="5" stroke-dasharray="6 18"/><rect x="12" y="14" width="44" height="18" rx="8" fill="#fff6dd" stroke="#dca038" stroke-width="4"/><path d="M60 13V33" stroke="#dca038" stroke-width="4" stroke-linecap="round"/>'],
  'papyrus' => ['Papyrus', '<rect width="72" height="46" fill="#5e8398"/><path d="M6 6L20 5L34 7L50 5L66 7L65 22L67 40L48 41L30 39L14 41L5 39L7 22Z" fill="#e8c983" stroke="#a97c37" stroke-width="1.5"/><path d="M8 14H64M8 22H64M8 30H64" stroke="#cfa659" stroke-width="1.5"/><rect x="15" y="14" width="38" height="17" rx="8" fill="#f6e3b2" stroke="#b97a1f" stroke-width="3.5"/><path d="M57 13V32" stroke="#b97a1f" stroke-width="3.5" stroke-linecap="round"/>'],
  'obelisk' => ['Obelisk', '<rect width="72" height="46" fill="#a8d6ea"/><path d="M0 38H72V46H0Z" fill="#ecc988"/><path d="M29 14H43L46 46H26Z" fill="#cf8c79" stroke="#6b2f27" stroke-width="1.5"/><path d="M29 14L36 4L43 14Z" fill="#f6cf5b" stroke="#6b2f27" stroke-width="1.5"/><rect x="31.5" y="18" width="9" height="21" rx="4.5" fill="none" stroke="#f6cf6c" stroke-width="2"/>'],
  'outline' => ['Color it in', '<rect width="72" height="46" fill="#fff"/><rect x="10" y="13" width="42" height="20" rx="9" fill="none" stroke="#222" stroke-width="2"/><path d="M57 12V34" stroke="#222" stroke-width="2"/><path d="M40 40L62 18L67 23L45 45L38 46Z" fill="#b8562c" stroke="#222" stroke-width="1.5"/>'],
];
$looks = '';
foreach (HG_LOOKS as $id => [$name, $d]) $looks .= '<button type="button" class="hg-look" data-look="' . $id . '" aria-pressed="' . ($id === 'wall' ? 'true' : 'false') . '"><svg viewBox="0 0 72 46" width="72" height="46" aria-hidden="true">' . $d . '</svg><span>' . h($name) . '</span></button>';

$hgChart = '';
foreach (HG_ALPHABET as $letter => [$ids, $what]) {
  $pics = '';
  foreach (explode(' ', $ids) as $id) $pics .= hg_img($id, strpos($ids, ' ') ? .36 : .56);
  $hgChart .= '<li><button type="button" class="hg-key" data-type="' . $letter . '"><span class="hg-key-art">' . $pics . '</span><b>' . $letter . '</b><small>' . h($what) . '</small></button></li>';
}
$hgNumbers = '';
foreach (HG_NUMBERS as $n => [$id, $what]) $hgNumbers .= '<li><span class="hg-num-art">' . hg_img($id, .62) . '</span><b>' . number_format($n) . '</b><small>' . h($what) . '</small></li>';

// Two royal names, each sign with its letter: the puzzle that opened hieroglyphs in 1822.
const HG_PTOLEMY = [['p', 'P'], ['t', 'T'], ['lasso', 'O'], ['l', 'L'], ['rib', 'M'], ['y', 'E'], ['s', 'S']];
const HG_CLEOPATRA = [['q', 'K'], ['l', 'L'], ['i', 'E'], ['lasso', 'O'], ['p', 'P'], ['a', 'A'], ['d', 'T'], ['r', 'R'], ['a', 'A']];
$ring1 = $ring2 = '';
foreach (HG_PTOLEMY as [$id, $c]) $ring1 .= '<li data-s="' . $id . '" style="--wd:' . $HG_SIGNS[$id][0] . '"><span>' . hg_img($id, .7) . '</span><b>' . $c . '</b></li>';
foreach (HG_CLEOPATRA as [$id, $c]) $ring2 .= '<li style="--wd:' . $HG_SIGNS[$id][0] . '"><button type="button" data-s="' . $id . '" data-c="' . $c . '" aria-label="' . h(ucfirst(HG_NAMES[$id])) . '"><span>' . hg_img($id, .7) . '</span><b>?</b></button></li>';

$hgFacts = [
  ['<span class="hg-face">' . hg_img('m', .72) . '<i class="hg-arrow"></i></span>', 'Which way do I read?', 'Look at the animals. They face the start of the line, so here you read from left to right. Most Egyptian writing runs the other way.'],
  ['<span class="hg-face"><b class="hg-gone">e</b>' . hg_img('s', .66) . hg_img('t', .8) . hg_img('r', .7) . '</span>', 'Where are the vowels?', 'Scribes wrote down sounds, not spelling, and they left most vowels out. So nobody knows exactly how Egyptian sounded.'],
  ['<span class="hg-face"><svg viewBox="0 0 84 72" width="84" height="72" aria-hidden="true"><g fill="none" stroke="var(--k)" stroke-width="2.6" stroke-linecap="round"><circle cx="36" cy="28" r="25" fill="var(--o)"/><circle cx="36" cy="28" r="6" fill="var(--r)"/><path d="M36 58V70" stroke-width="7"/><path d="M36 58V70" stroke="var(--r)" stroke-width="2.6"/></g></svg></span>', 'Can a sign be a word?', 'Yes. There were hundreds of signs, and many stood for a whole word. A sun with a small stroke means "sun".'],
  ['<span class="hg-face"><svg viewBox="0 0 230 150" width="123" height="80" aria-hidden="true">' . hg_ring(230) . '</svg></span>', 'What is the oval?', 'It is a cartouche: a loop of rope, tied at one end. Scribes drew it around the name of a king or a queen.'],
];
$factsH = '';
foreach ($hgFacts as [$art, $q, $a]) $factsH .= '<li><span class="hg-fact-art">' . $art . '</span><div><h3>' . h($q) . '</h3><p>' . h($a) . '</p></div></li>';

// More from Ancient Egypt: four cards.
$egyptPic = fn($s) => '<span class="pa pa-place" aria-hidden="true">' . img('egypt', $s, '', '(min-width: 900px) 200px, 40vw', 'loading="lazy"') . '</span>';
$tourGuide = '';
foreach ($TOURS as $tid => $t) if ($t['world'] === 'egypt') { $tourGuide = [$tid, $t]; break; }
$hgMore = play_card('/worlds/egypt/scribe-school/', 'Scribe school', $egyptPic('scribe-school'), 'Where children learned to read and write.')
  . play_card('/worlds/egypt/obelisk/', 'Obelisk', $egyptPic('obelisk'), 'Kings had their names carved on one tall stone.')
  . play_card('/tours/' . $tourGuide[0] . '/', 'A walk through Egypt', '<span class="pa pa-tour" aria-hidden="true">' . person_img('egypt', $tourGuide[1]['guide'], '110px') . '</span>', 'A short tour with a guide and a question at every stop.')
  . play_card('/worlds/egypt/people/', 'People of Ancient Egypt', '<span class="pa pa-tour" aria-hidden="true">' . person_img('egypt', 'people-2', '110px') . person_img('egypt', 'people-6', '110px') . '</span>', 'Meet a scribe, a farmer, a palace guard and more.');

$hgStage = hg_svg(['s', 'a', 'm', 'w', 'y', 'l'], 'Samuel in hieroglyphs: folded cloth, vulture, owl, quail chick, two reeds, lion');
$hgSprite = hg_sprite();
$hgStyle = hg_style();
$scribe = img('egypt', 'people-2', '', '(min-width: 901px) 560px, 280px', 'fetchpriority="low"');
$gc = classroom_btn('/play/hieroglyphs/');
page('/play/hieroglyphs/', [
  'title' => 'Write your name in hieroglyphics: free Egyptian alphabet',
  'desc' => h('Type your name and see it in Egyptian hieroglyphs. Save it, print it or color it in. With an A to Z chart, Egyptian numbers and a code to crack. Free, no sign-up.'),
  'og' => 'hieroglyphs',
  'ogAlt' => 'A gold cartouche with the name Samuel in painted hieroglyphs: folded cloth, vulture, owl, quail chick, reeds and lion.',
  'class' => 'play hiero-page',
  'css' => ['hieroglyphs'],
  'js' => ['hieroglyphs'],
  'body' => <<<HTML
<div class="hg-page world-egypt" style="{$hgStyle}">
{$hgSprite}
<section class="wrap hg" data-hiero="full" data-example="Samuel" aria-label="Name maker">
  <div class="hg-ask">
    <h1>Write your name in hieroglyphs</h1>
    <form class="hg-form">
      <label for="hg-name">What is your name?</label>
      <input id="hg-name" class="hg-in" type="text" maxlength="24" placeholder="Samuel" autocomplete="off" autocapitalize="words" spellcheck="false" enterkeyhint="done">
    </form>
    <span class="hg-scribe" aria-hidden="true">{$scribe}</span>
  </div>
  <div class="hg-show">
    <div class="hg-stage" data-on="wall">{$hgStage}</div>
    <ul class="hg-chips" aria-label="Your signs"></ul>
    <p class="hg-hint" data-tip="Tap a sign to change it or leave it out.">Tap a sign to change it or leave it out.</p>
    <div class="hg-bar">
      <div class="hg-looks" role="group" aria-label="Write it on">{$looks}</div>
      <div class="hg-turns"><button type="button" class="chip" data-flip aria-pressed="false">Turn it around</button><button type="button" class="chip" data-bare aria-pressed="false">Leave out vowels</button></div>
      <div class="hg-go"><button type="button" class="btn" data-save>Save picture</button><button type="button" class="btn btn-quiet" data-print>Print</button></div>
    </div>
    <p class="sr-only hg-say" aria-live="polite"></p>
  </div>
</section>

<section class="wrap section hg-alphabet" aria-labelledby="abc-h">
  <div class="sec-row"><div><h2 id="abc-h">The hieroglyph alphabet</h2><p class="hg-tip">One sign for each sound. Tap a sign to add it to your name.</p></div></div>
  <ul class="hg-keys">{$hgChart}</ul>
</section>

<section class="wrap hg-mini hg-secret" data-hiero="note" data-look="papyrus" data-example="Meet me after lunch" aria-labelledby="note-h" hidden>
  <div class="hg-mini-ask">
    <h2 id="note-h">Send a secret message</h2>
    <p>Your friend sees only the signs, and has to read them with the alphabet.</p>
    <form><label for="hg-note">Your message</label><input id="hg-note" class="hg-in" type="text" maxlength="40" placeholder="Meet me after lunch" autocomplete="off" enterkeyhint="done"></form>
    <div class="hg-go hg-mini-go"><button type="button" class="btn" data-send>Get the link</button><button type="button" class="btn btn-quiet" data-print>Print</button></div>
    <p class="hg-sent" role="status">The message is inside the link. We never see it.</p>
  </div>
  <div class="hg-stage" data-on="papyrus"></div>
</section>

<section class="wrap section hg-numbers" aria-labelledby="num-h">
  <div class="hg-num-say" data-hg-num>
    <h2 id="num-h">Egyptian numbers</h2>
    <p>Write each sign as often as you need it, the biggest first. There is no zero.</p>
    <label for="hg-number">Try your age or a year</label>
    <input id="hg-number" type="text" inputmode="numeric" maxlength="7" value="1,234" autocomplete="off">
    <div class="hg-num-out"></div>
  </div>
  <ul class="hg-nums">{$hgNumbers}</ul>
</section>

<section class="wrap section hg-crack" data-crack aria-labelledby="crack-h">
  <div class="sec-head"><h2 id="crack-h">Crack the code</h2><p>For about 1,400 years nobody could read hieroglyphs. In 1822, two names helped to solve the puzzle.</p></div>
  <div class="hg-names">
    <div class="hg-name"><p><strong>1.</strong> This name was on the Rosetta Stone, next to the same words in Greek. It is King Ptolemy.</p><ul class="hg-oval">{$ring1}</ul></div>
    <div class="hg-name"><p><strong>2.</strong> This name was on an obelisk. <span class="hg-task">Three of its signs are in the first name too. Tap them.</span></p><ul class="hg-oval">{$ring2}</ul></div>
  </div>
  <div class="hg-who" hidden><p>You can read three letters now. Who is it?</p><div><button type="button" class="chip">Nefertari</button><button type="button" class="chip" data-right>Cleopatra</button><button type="button" class="chip">Hatshepsut</button></div></div>
  <p class="hg-done" role="status" hidden><strong>Cleopatra!</strong> She was an earlier queen than the famous one. With both names, the French scholar Jean-François Champollion knew enough letters to read many more.</p>
</section>

<section class="wrap section hg-facts" aria-labelledby="facts-h">
  <h2 id="facts-h">Good to know</h2>
  <ul>{$factsH}</ul>
</section>

<section class="wrap section hub-more hg-more" aria-labelledby="more-h">
  <div class="sec-row"><h2 id="more-h">More from Ancient Egypt</h2>{$gc}</div>
  <ul class="play-cards hub-cards">{$hgMore}</ul>
</section>
</div>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Hieroglyphs', '/play/hieroglyphs/']]),
    learning('Write your name in hieroglyphs', 'A free maker that turns a name into Egyptian hieroglyphs, with an alphabet chart, Egyptian numbers and a code to crack.', '/play/hieroglyphs/', [['@type' => 'Thing', 'name' => 'Egyptian hieroglyphs'], ['@type' => 'Thing', 'name' => 'Ancient Egypt']])],
]);

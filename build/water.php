<?php
// Clean water: what the game (waterpage.php), the guide "How do cities get clean water?" (teachpages.php), the printables
// (classroom.php) and the place page share. The pictures come from public/js/waterart.js (tools/make-water-pictures.sh).
// Styles: public/css/water-guide.css.

// The six machines: name, the word scientists use, what it costs in the game, what it does in a few words, and in one more line.
// The prices stand in waterart.js too (TOOLS).
const WATER_TOOLS = [
  'screen' => ['Screen', 'screening', 1, 'Stops leaves and sticks', 'Bars of steel stop leaves, sticks and trash, so that nothing blocks the machines behind them.'],
  'clump' => ['Clump maker', 'coagulation', 2, 'Makes tiny bits stick together', 'A salt of aluminum or iron makes the tiny bits stick together. Slow paddles stir them into clumps called floc.'],
  'rest' => ['Settling tank', 'sedimentation', 2, 'Lets heavy bits sink', 'The water stands nearly still for a few hours. The clumps sink, and clear water runs off at the top.'],
  'filter' => ['Sand filter', 'filtration', 3, 'Catches the last small bits', 'The water trickles down through sand and gravel, sometimes charcoal too. What is still in it stays behind.'],
  'salt' => ['Salt stopper', 'reverse osmosis', 8, 'Only water gets through', 'Strong pumps press the water through holes so small that salt can\'t follow. It takes a lot of power.'],
  'germ' => ['Germ killer', 'disinfection', 1, 'Kills the germs', 'A little chlorine kills the germs. Some of it stays in the water and guards it all the way to your tap.'],
];
const WATER_ICONS = [
  'screen' => '<path d="M5 14h62v33q0 2-2 2H7q-2 0-2-2z" fill="#93d3eb"/><path d="M5 14h31l-4 35H7q-2 0-2-2z" fill="#a98754"/><path d="M8 24q7-8 15-1-7 8-15 1z" fill="#dd8430" stroke="#7a3f10"/><path d="M12 41q6-8 15-2-7 8-15 2z" fill="#8cab3e" stroke="#4d6118"/><path d="M9 32h13M16 32l5-5" stroke="#5b3d1e" stroke-width="2.400" stroke-linecap="round"/><path d="M37 5l-5 43M43.500 5l-5 43M50 5l-5 43M56.500 5l-5 43" stroke="#4f5d66" stroke-width="2.800" stroke-linecap="round"/><path d="M34 6h26" stroke="#e0a531" stroke-width="5.500" stroke-linecap="round"/>',
  'clump' => '<path d="M5 14h62v33q0 2-2 2H7q-2 0-2-2z" fill="#93d3eb"/><path d="M5 14h30v35H7q-2 0-2-2z" fill="#a98754" opacity=".62"/><path d="M36 4v41" stroke="#5c6870" stroke-width="3"/><path d="M25 23h22M28 37h16" stroke="#5c6870" stroke-width="7.500" stroke-linecap="round"/><path d="M25 23h22M28 37h16" stroke="#fff" stroke-width="4.500" stroke-linecap="round"/><path d="M29 1.500h14v7H29z" fill="#e0a531" stroke="#8a6112"/><g fill="#5f4220"><circle cx="9" cy="19" r="1.300"/><circle cx="14" cy="24" r="1.300"/><circle cx="19" cy="19" r="1.300"/><circle cx="10" cy="30" r="1.300"/><circle cx="17" cy="32" r="1.300"/><circle cx="21" cy="28" r="1.300"/><circle cx="11" cy="39" r="1.300"/><circle cx="17" cy="43" r="1.300"/><circle cx="22" cy="39" r="1.300"/><circle cx="8" cy="45" r="1.300"/></g><g fill="#a17038" stroke="#5f4220" stroke-width=".8"><circle cx="55" cy="25" r="4"/><circle cx="60.500" cy="24" r="3.500"/><circle cx="58" cy="29" r="4"/><circle cx="53" cy="40" r="3.500"/><circle cx="58" cy="41" r="4"/></g>',
  'rest' => '<path d="M5 14h62v33q0 2-2 2H7q-2 0-2-2z" fill="#93d3eb"/><path d="M5 40q16-7 33-2t29 1v8q0 2-2 2H7q-2 0-2-2z" fill="#7b5426"/><g fill="#a17038" stroke="#5f4220" stroke-width=".8"><circle cx="13" cy="22" r="3.500"/><circle cx="17.500" cy="23" r="3"/><circle cx="26" cy="31" r="3.500"/><circle cx="30.500" cy="30" r="3"/><circle cx="37" cy="21" r="3"/><circle cx="41" cy="22" r="3.500"/><circle cx="16" cy="37" r="3.500"/></g><path d="M56 18v13M50.500 26.500l5.500 6 5.500-6" stroke="#fff" stroke-width="3.200" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  'filter' => '<path d="M5 14h62v33q0 2-2 2H7q-2 0-2-2z" fill="#7cc6e4"/><path d="M5 14h62v9H5z" fill="#b69a68"/><path d="M5 22h62v12H5z" fill="#e6cc95"/><path d="M9 26h1.500M16 30h1.500M23 25h1.500M30 29h1.500M37 26h1.500M44 31h1.500M51 26h1.500M58 30h1.500M63 25h1.500M12 31.500h1.500M27 32h1.500M41 24.500h1.500M55 24h1.500" stroke="#a9803f" stroke-width="1.800"/><path d="M5 33h62v7H5z" fill="#8d887e"/><g fill="#c9c4b8"><ellipse cx="10" cy="36.500" rx="4" ry="2.600"/><ellipse cx="19" cy="36.500" rx="4" ry="2.600"/><ellipse cx="28" cy="36.500" rx="4" ry="2.600"/><ellipse cx="37" cy="36.500" rx="4" ry="2.600"/><ellipse cx="46" cy="36.500" rx="4" ry="2.600"/><ellipse cx="55" cy="36.500" rx="4" ry="2.600"/><ellipse cx="63" cy="36.500" rx="3.500" ry="2.600"/></g><path d="M20 42.500v3.500M36 42.500v3.500M52 42.500v3.500" stroke="#fff" stroke-width="2.600" stroke-linecap="round"/>',
  'salt' => '<path d="M5 14h62v33q0 2-2 2H7q-2 0-2-2z" fill="#93d3eb"/><path d="M5 14h27v35H7q-2 0-2-2z" fill="#3f98ae"/><g fill="#fff" stroke="#5f7f8c" stroke-width=".8"><path d="M9 19l5 1-1 5-5-1zM19 18l5 2-2 5-5-2zM11 31l5-1 1 5-5 1zM22 30l5 1-1 5-5-1zM9 41l5 1-1 5-5-1zM20 41l5-1 1 5-5 1z"/></g><path d="M32 7h10v42H32z" fill="#f6f2e8" stroke="#6d7c86" stroke-width="1.500"/><path d="M35 11v36M39 13v34" stroke="#6d7c86" stroke-width="1.800" stroke-dasharray="1.600 3"/><path d="M47 31h13M55 25.500l6 5.500-6 5.500" stroke="#fff" stroke-width="3.200" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
  'germ' => '<path d="M11 3h13v8l5 7v28q0 4-4 4H10q-4 0-4-4V18l5-7z" fill="#fff" stroke="#6d7c86" stroke-width="2"/><path d="M7.500 26h20v19.500q0 3-3 3h-14q-3 0-3-3z" fill="#ece35a"/><path d="M10.500 3h14" stroke="#6d7c86" stroke-width="4" stroke-linecap="round"/><g stroke="#2c7a3c" stroke-width="2.400" stroke-linecap="round"><path d="M51 12v-5M51 45v-5M34.500 26h5M62.500 26h5M39.500 14.500l3.500 3.500M59 34l3.500 3.500M39.500 37.500l3.500-3.500M59 18l3.500-3.500"/><circle cx="51" cy="26" r="12" fill="#79cc7b"/></g><circle cx="47" cy="23" r="2" fill="#2c7a3c"/><circle cx="54" cy="28" r="2.500" fill="#2c7a3c"/><path d="M37 12l28 28M65 12L37 40" stroke="#d2261c" stroke-width="5" stroke-linecap="round"/>',
];
function water_icon($id, $w = 72) {
  $tank = $id === 'germ' ? '' : '<path d="M3.500 8v39.500q0 3 3 3h59q3 0 3-3V8" fill="none" stroke="#857f71" stroke-width="3.600" stroke-linecap="round"/>';
  return '<svg class="wa-icon" viewBox="0 0 72 54" width="' . $w . '" height="' . round($w * .75) . '" aria-hidden="true">' . WATER_ICONS[$id] . $tank . '</svg>';
}

// A finished picture: /assets/water/NAME-480.webp and larger.
function water_img($name, $alt = '', $sizes = '100vw', $attrs = 'loading="lazy"') {
  $files = [];
  foreach (glob(PUB . "/assets/water/$name-*.webp") as $f) if (preg_match('~/' . $name . '-(\d+)\.webp$~', $f, $m)) $files[(int) $m[1]] = "/assets/water/$name-$m[1].webp";
  if (!$files) { fwrite(STDERR, "missing water picture $name: run tools/make-water-pictures.sh\n"); return ''; }
  ksort($files);
  $wide = array_key_last($files);
  [$w, $h] = getimagesize(PUB . $files[$wide]);
  return '<img src="' . $files[$wide] . '" srcset="' . implode(', ', array_map(fn($s, $f) => "$f {$s}w", array_keys($files), $files)) . '" sizes="' . $sizes . '" width="' . $w . '" height="' . $h . '" alt="' . h($alt) . '" ' . $attrs . ' decoding="async">';
}

// The way to the game: a wide band on the place page, a tile on the Play page (.race-band in site.css).
function water_band($title, $line, $lazy = true) {
  return '<a class="race-band aqueduct-band water-band" href="/play/clean-water/">' . water_img('band', '', '(min-width: 1101px) 840px, (min-width: 641px) 60vw, 94vw', $lazy ? 'loading="lazy"' : '') . '<span class="race-band-text"><b>' . h($title) . '</b><span>' . h($line) . '</span><span class="btn" data-mine="clean-water">Clean the water</span></span></a>';
}
$waterGo = '<a class="btn btn-sm" href="/play/clean-water/"><span class="b-long">Clean the water</span><span class="b-short">Play</span></a> ';
$PLACE_EXTRAS['modern/water-system'] = ['go' => $waterGo, 'top' => '<div class="wrap race-band-wrap">' . water_band('Clean the water yourself', 'Six machines, six kinds of water. Which machine comes first?') . '</div>'];
unset($waterGo);

// ---------- From the river to your tap: numbers on the picture and a quiz (public/js/parts.js) ----------
// Name, what it is, which half of the picture (they stand below each other on phones), where the number is, and what the quiz
// calls it if that is not "the" and the name.
const WATER_PARTS = [
  ['River', 'Brown, with leaves, mud and germs in it.', 0, 60, 240],
  ['Screen', 'Steel bars stop leaves, sticks and trash.', 0, 156, 138],
  ['Clump maker', 'Tiny bits of mud stick together.', 0, 253, 138],
  ['Settling tank', 'The clumps sink to the bottom.', 0, 350, 138],
  ['Sand filter', 'Sand catches the last small bits.', 0, 447, 138],
  ['Germ killer', 'A little chlorine kills the germs.', 0, 544, 138],
  ['Water tower', 'High up, the water presses on the pipes below.', 1, 96, 70],
  ['Water pipes', 'They run under the streets to every home.', 1, 176, 248],
  ['Homes', 'You turn on the tap, and there it is.', 1, 222, 94],
  ['Sewer', 'Used water leaves in pipes of its own.', 1, 248, 339],
  ['Wastewater plant', 'Used water gets clean here.', 1, 458, 138],
  ['Back to the river', 'Clean again, it goes on its way.', 1, 560, 232, 'the way back to the river'],
];
const WATER_MANY = ['Water pipes', 'Homes'];
function water_halves($attrs = 'loading="lazy"') {
  $nums = ['', ''];
  foreach (WATER_PARTS as $i => [, , $half, $x, $y]) $nums[$half] .= '<g class="pq-num" data-part="' . $i . '" transform="translate(' . $x . ' ' . $y . ')"><g><circle r="15" fill="#f2b52b" stroke="#4a320b" stroke-width="2.500"/><text y="6" fill="#17202b" font-family="system-ui, sans-serif" font-size="17" font-weight="700" text-anchor="middle">' . ($i + 1) . '</text></g></g>';
  $alt = ['The first half of a water works, cut open: brown river water passes a screen, paddles that make clumps, a settling tank, a sand filter and a tank with chlorine. It gets clearer in every tank.', 'The second half: a water tower, clean pipes to three homes, a sewer under them, a wastewater plant and the river.'];
  return array_map(fn($i) => '<div class="aq-half">' . water_img('way-' . ($i + 1), $alt[$i], '(min-width: 1240px) 590px, (min-width: 761px) 48vw, 94vw', $attrs) . '<svg viewBox="0 0 590 400">' . $nums[$i] . '</svg></div>', [0, 1]);
}
function water_parts() {
  $list = '';
  foreach (WATER_PARTS as $p) $list .= '<li data-find="' . ($p[5] ?? 'the ' . strtolower($p[0])) . '"' . (in_array($p[0], WATER_MANY) ? ' data-many' : '') . '><b>' . h($p[0]) . '</b> <span>' . h($p[1]) . '</span></li>';
  return '<section class="wrap cr pq aq-way wg-way" id="parts" data-quiz aria-labelledby="pq-h"><div class="cr-top"><div class="cr-scene">' . implode('', water_halves('')) . '</div><div class="cr-side"><h2 id="pq-h">From the river to your tap</h2>'
    . '<div class="pq-bar" hidden><p class="pq-say" role="status">Tap a number, or try the quiz.</p><button type="button" class="btn">Quiz me</button></div><ol class="cr-parts pq-list">' . $list . '</ol></div></div></section>';
}

// ---------- The pictures of the guide ----------
// [picture, title, line, the word of science]: cards. Not list items, so the Listen button reads each sentence once. $class: 'wg-3'
// (three in a row, on phones a list), 'wg-4', or '' (three in a row, two on phones). $count: with numbers.
function water_cards($cards, $class = '', $count = false) {
  $out = '';
  foreach ($cards as $i => $c) $out .= '<section class="aq-card">' . $c[0] . '<div><h3>' . ($count ? '<b>' . ($i + 1) . '</b> ' : '') . h($c[1]) . '</h3>' . (empty($c[3]) ? '' : '<p class="wg-word">' . h($c[3]) . '</p>') . '<p>' . h($c[2]) . '</p>' . ($c[4] ?? '') . '</div></section>';
  return '<div class="aq-cards ' . $class . '">' . $out . '</div>';
}
const WATER_S = '(min-width: 1000px) 245px, 46vw';
function water_steps() {
  return water_cards([
    [water_img('m-screen', 'A tank with steel bars in it. Leaves and sticks hang on them.', WATER_S), 'Screen', 'Steel bars stop leaves, sticks and trash.', 'screening'],
    [water_img('m-clump', 'Paddles stir brown water. Tiny bits stick together to clumps.', WATER_S), 'Clump maker', 'A salt of aluminum or iron makes tiny bits stick together. The clumps are called floc.', 'coagulation'],
    [water_img('m-rest', 'Clumps sink to the bottom of a tank, and the water gets clear.', WATER_S), 'Settling tank', 'The water stands nearly still for a few hours. The clumps sink.', 'sedimentation'],
    [water_img('m-filter', 'Water runs down through sand and small stones.', WATER_S), 'Sand filter', 'Water trickles through sand and gravel, sometimes charcoal too. The last bits stay behind.', 'filtration'],
    [water_img('m-germ', 'Chlorine drops into clear water. Germs before, no germs after.', WATER_S), 'Germ killer', 'Chlorine kills the germs. A little of it stays in the water and guards it in the pipes.', 'disinfection'],
    [water_img('m-test', 'Three glasses in front of a star: brown, nearly clear and clear.', WATER_S), 'The test', 'A light shines through the water. In the US, the cloudiness has to be 0.3 or less nearly all the time.', 'testing'],
  ], 'wg-steps', true);
}
// How long a grain takes to sink one foot, and where it is after a minute.
const WATER_SINK = [['Coarse sand', '3 seconds'], ['Fine sand', '38 seconds'], ['Silt', '33 minutes'], ['Germs', '35 hours'], ['Clay', '230 days'], ['The finest dust', '63 years']];
function water_sink() {
  $dots = function ($n, $y, $r, $fill, $spread) {
    $out = '';
    for ($i = 0; $i < $n; $i++) $out .= '<circle cx="' . round(27 + ($i + .5) * 46 / $n + ($i % 2 ? 1.5 : -1.5), 1) . '" cy="' . round($y + (($i * 7) % 5) / 4 * $spread, 1) . '" r="' . $r . '" fill="' . $fill . '"/>';
    return $out;
  };
  $grains = [$dots(5, 134, 5, '#b9853f', 1) . $dots(4, 126, 5, '#a3702f', 1), $dots(8, 137, 3.2, '#d0a35c', 1) . $dots(7, 132, 3.2, '#b98a45', 1), $dots(9, 24, 2.6, '#8a6a3f', 8), $dots(7, 21, 3.4, '#3d9a4c', 6), $dots(14, 20, 1.7, '#8a5a34', 7), $dots(20, 19, 1.1, '#6d6a62', 7)];
  $out = '';
  foreach (WATER_SINK as $i => [$name, $time]) $out .= '<li><svg viewBox="0 0 100 150" width="100" height="150" aria-hidden="true"><path d="M22 16V128q0 14 14 14h28q14 0 14-14V16z" fill="#d3ecf6"/>' . $grains[$i] . '<path d="M20 5V128q0 16 16 16h28q16 0 16-16V5" fill="none" stroke="#5d7a88" stroke-width="4" stroke-linecap="round"/><path d="M22 16H78" stroke="#fff" stroke-width="2.500"/></svg><b>' . $time . '</b><i class="sr-only">: </i><span>' . $name . '</span></li>';
  return '<ul class="wg-sink">' . $out . '</ul>';
}
function water_towers() {
  $s = '(min-width: 1000px) 245px, (min-width: 601px) 30vw, 44vw';
  return water_cards([
    [water_img('t-night', 'A water tower at night. The pump is on and the tower fills up.', $s), 'At night', 'Nearly everyone sleeps. The pump fills the tower.'],
    [water_img('t-morning', 'Morning: water runs down from the tower to the homes.', $s), 'In the morning', 'Everyone wants water at once. The tower helps the pump.'],
    [water_img('t-power', 'No power: the pump stands still, and water still runs down from the tower.', $s), 'The power is out', 'The pump stops. Water still runs, until the tower is empty.'],
  ], 'wg-3');
}
function water_sources() {
  $s = '(min-width: 1000px) 245px, (min-width: 601px) 30vw, 44vw';
  $need = fn(...$ids) => '<p class="wg-need">' . implode(' ', array_map(fn($id) => '<span>' . water_icon($id, 48) . '<i>' . WATER_TOOLS[$id][0] . '.</i></span>', $ids)) . '</p>';
  return water_cards([
    [water_img('river', 'A brown river with sticks, leaves and mud in it.', $s), 'A muddy river', 'It needs every step.', '', $need('screen', 'clump', 'rest', 'filter', 'germ')],
    [water_img('lake', 'A calm lake with a fish in green water.', $s), 'A calm lake', 'Most of the mud has already sunk.', '', $need('screen', 'clump', 'filter', 'germ')],
    [water_img('well', 'A well house. Its pipe goes down to water between stones, deep in the ground.', $s), 'A deep well', 'Often clear. Sometimes a little chlorine is enough.', '', $need('germ')],
  ], 'wg-3');
}
function water_after() {
  $s = '(min-width: 1000px) 180px, 46vw';
  return water_cards([
    [water_img('d-screen', 'Dirty water runs against steel bars. Trash hangs on them.', $s), 'Catch the trash', 'Bars stop everything that should not go down a drain.'],
    [water_img('d-rest', 'Brown sludge sinks to the bottom of a tank.', $s), 'Let it sink', 'Sludge sinks. Grease and soap float and get skimmed off.'],
    [water_img('d-air', 'A tank full of air bubbles.', $s), 'Blow in air', 'With air, tiny living things eat the dirt.'],
    [water_img('d-germ', 'Clear water runs around walls, and its germs disappear.', $s), 'Kill the germs', 'Then the water goes back to a river, or gets used again.'],
  ], 'wg-4', true);
}
function water_use() {
  return '<figure class="wg-use">' . water_img('use', 'A pile of 82 jugs, as high as the student beside it. Ten of the jugs are yellow.', '(min-width: 1000px) 780px, 94vw') . '<figcaption><p><b>82 gallons</b> (310 liters): one person, one day, at home in the US</p><p class="wg-ten"><b>10 gallons</b> (38 liters): five minutes with the faucet on</p></figcaption></figure>';
}
function water_needs() {
  $out = '';
  foreach (['n-bottles' => '4 big plastic bottles, cut like this', 'n-dirt' => '½ cup of dirt in 1 quart of water', 'n-alum' => '2 tablespoons of alum, from the spice aisle', 'n-sand' => 'Pebbles, coarse sand and fine sand', 'n-filter' => 'A coffee filter and a rubber band', 'n-tools' => 'Scissors, a spoon and a clock'] as $pic => $text) $out .= '<li>' . water_img($pic, '', '150px') . '<span>' . $text . '</span></li>';
  return '<ul class="aq-needs wg-needs">' . $out . '</ul>';
}
function water_lab() {
  return water_cards([
    [water_img('lab-1', 'A bottle upside down in another one, with small stones, coarse sand and fine sand in it.', WATER_S), 'Build the filter', 'Coffee filter over the neck, rubber band around it. Then pebbles, coarse sand and fine sand. Rinse it with clean water.'],
    [water_img('lab-2', 'A bottle of muddy water gets shaken.', WATER_S), 'Shake', 'Close the muddy water and shake it for 30 seconds.'],
    [water_img('lab-3', 'A jar of alum and a glass with a spoon in it. A clock shows 5.', WATER_S), 'Stir in the alum', 'Stir slowly for 5 minutes. Can you see clumps?'],
    [water_img('lab-4', 'Clumps sink to the bottom of a glass. A clock shows 20.', WATER_S), 'Wait', '20 minutes. Look every 5 minutes: what sinks?'],
    [water_img('lab-5', 'Water is poured from one bottle into the filter.', WATER_S), 'Pour', 'Slowly pour the clear top through the filter. The mud stays in the bottle.'],
    [water_img('lab-6', 'A brown glass and a clear glass. A sign says: do not drink.', WATER_S), 'Compare', 'Put it next to muddy water. Never drink it! Germs can still be in it.'],
  ], '', true);
}

// ---------- Printables ----------
// The steps in a mixed order for the paper: [picture, place in the row, the word of science, what happens].
const WATER_ORDER = [
  ['m-germ', 5, 'disinfection', 'Chlorine kills the germs.'], ['m-rest', 3, 'sedimentation', 'The clumps sink.'], ['m-screen', 1, 'screening', 'Bars stop leaves and sticks.'],
  ['c-tower', 6, 'storage', 'It waits up high for you.'], ['m-filter', 4, 'filtration', 'Sand catches the last bits.'], ['m-clump', 2, 'coagulation', 'Tiny bits stick together.'],
];
function water_sheets($nameLine) {
  $names = array_column(WATER_PARTS, 0);
  $bank = $names;
  sort($bank);
  $halves = water_halves();
  $rows = $rowsKey = '';
  foreach ([0, 1] as $half) {
    $blank = $full = '';
    foreach (WATER_PARTS as $i => [$name, , $on]) if ($on === $half) { $blank .= '<li value="' . ($i + 1) . '"><span></span></li>'; $full .= '<li value="' . ($i + 1) . '"><b>' . $name . '</b></li>'; }
    $rows .= '<div class="aqs-row">' . $halves[$half] . '<ol>' . $blank . '</ol></div>';
    $rowsKey .= '<div class="aqs-row">' . $halves[$half] . '<ol>' . $full . '</ol></div>';
  }
  $words = array_column(WATER_ORDER, 2);
  sort($words);
  $wordBank = fn($list) => '<p class="aqs-bank">' . implode(' · ', array_map(fn($b) => str_replace(' ', '&nbsp;', h($b)), $list)) . '</p>';
  $cards = $cardsKey = '';
  foreach (WATER_ORDER as [$pic, $n, $word, $line]) {
    $img = water_img($pic, $line, '(min-width: 700px) 250px, 46vw');
    $cards .= '<li>' . $img . '<div><i></i><p>' . h($line) . '</p><span></span></div></li>';
    $cardsKey .= '<li>' . $img . '<div><i>' . $n . '</i><p>' . h($line) . '</p><b>' . $word . '</b></div></li>';
  }
  $bottle = '<svg viewBox="0 0 110 150" aria-hidden="true"><path d="M20 6V126q0 16 16 16h38q16 0 16-16V6" fill="none" stroke="#444" stroke-width="3" stroke-linecap="round"/><path d="M20 26q9-4 18 0t17 0 17 0 18 0" fill="none" stroke="#777" stroke-width="1.800" stroke-dasharray="5 4"/></svg>';
  $bottles = implode('', array_map(fn($m) => '<li>' . $bottle . '<b>' . $m . '</b></li>', ['at the start', '5 minutes', '10 minutes', '15 minutes', '20 minutes']));
  $drop = '<svg viewBox="0 0 20 26" aria-hidden="true"><path d="M10 1.500c-6 8-8 12-8 15.500a8 8 0 0 0 16 0c0-3.500-2-7.500-8-15.500z" fill="none" stroke="#444" stroke-width="1.600"/></svg>';
  $rate = implode('', array_map(fn($t) => '<tr><th scope="row">' . $t . '</th><td class="wgs-drops">' . str_repeat($drop, 5) . '</td><td></td></tr>', ['Muddy water', 'After the alum and the wait', 'After the filter']));
  return [
    ['clean-water-diagram', 'Clean water', 'Label the way of clean water', 'Water treatment diagram to label: free worksheet with key',
      'A free water treatment diagram to label: twelve parts from the river to the tap and back, with a word bank and an answer key. One page, for grades 3 to 8.',
      '3-8', '15 minutes',
      $nameLine . '<h2>From the river to your tap</h2><p class="sheet-do">Write the right name next to each number.</p>' . $wordBank($bank) . '<div class="aqs">' . $rows . '</div><p class="aqs-ask">Which part kills the germs? <span></span></p>',
      '<h2>Answer key: from the river to your tap</h2><div class="aqs">' . $rowsKey . '</div><p>Which part kills the germs? <b>The germ killer</b>, number 6. It adds a little chlorine.</p>'],
    ['water-treatment-steps', 'Clean water', 'Water treatment steps: put them in order', 'Water treatment steps worksheet: put them in order',
      'A free water treatment steps worksheet: number six pictures in the right order, then write the science word for each step. With an answer key, for grades 3 to 8.',
      '3-8', '15 minutes',
      $nameLine . '<h2>How does the water get clean?</h2><p class="sheet-do">Write 1 to 6 in the circles, from the river to the tap. Then write the right word under each picture.</p>' . $wordBank($words) . '<ul class="wgs-order">' . $cards . '</ul><h3>What would happen if the sand filter came first?</h3><div class="lines"></div>',
      '<h2>Answer key: how the water gets clean</h2><ul class="wgs-order">' . $cardsKey . '</ul><p><b>If the sand filter came first:</b> leaves, sticks and mud would block the sand, and soon no water would get through.</p>'],
    ['water-filter-experiment', 'Clean water', 'Water filter experiment sheet', 'Water filter experiment worksheet: draw and compare',
      'A free sheet for the water filter experiment: draw how the mud sinks in 20 minutes, rate how cloudy the water is, and explain which step cleaned it best.',
      '4-8', '1 class period',
      $nameLine . '<h2>Our water filter</h2><h3>1. Draw what you see in the bottle.</h3><ul class="wgs-bottles">' . $bottles . '</ul><h3>2. How cloudy is it? Color 1 drop for clear, 5 drops for mud.</h3>'
        . '<table class="plan-needs wgs-rate"><thead><tr><th scope="col">Water</th><th scope="col">How cloudy</th><th scope="col">What it looks like</th></tr></thead><tbody>' . $rate . '</tbody></table>'
        . '<h3>3. Which step cleaned the water best? How do you know?</h3><div class="lines"></div><h3>4. What does a city do next, before anyone drinks it?</h3><div class="lines"></div><p class="wgs-no"><b>Never drink this water.</b> It can look clean and still have germs in it.</p>',
      '<h2>Answer key: our water filter</h2><p><b>1.</b> With every drawing, there should be more mud at the bottom and clearer water above it.</p><p><b>2 and 3.</b> Every team\'s water is different. The best step is the one that took away the most drops in part 2.</p><p><b>4.</b> It kills the germs, for example with a little chlorine, and tests the water.</p>'],
  ];
}

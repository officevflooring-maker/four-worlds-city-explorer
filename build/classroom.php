<?php
// Classroom tools for teachers: printable worksheets with answer keys (/teachers/worksheets/), a
// glossary of every key word (/teachers/glossary/) and a bank of discussion questions
// (/teachers/question-bank/). Included from build.php after play.php, whose data it reuses
// (quiz items and key words, word search puzzles, the city needs and the jobs of building groups).

// Shuffles the same way on every build, so printed copies stay the same.
function seeded_shuffle($list, $seed) {
  mt_srand($seed);
  for ($i = count($list) - 1; $i > 0; $i--) { $j = mt_rand(0, $i); [$list[$i], $list[$j]] = [$list[$j], $list[$i]]; }
  return $list;
}
function name_words($name) {
  return array_filter(preg_split('/[^a-z]+/', strtolower(preg_replace('/\(.*?\)/', '', $name))), fn($w) => strlen($w) > 3);
}
// Six pairs of buildings that do the same job in two worlds; no picture fits a second pair.
function same_job_pairs($wa, $wb, $seed) {
  global $quizItems, $GROUP_JOBS;
  $pairs = [];
  $used = [];
  foreach (seeded_shuffle(array_keys($GROUP_JOBS), $seed) as $g) {
    if (count($pairs) >= 6) break;
    foreach ($quizItems as $a) {
      if ($a['w'] !== $wa || !in_array($g, $a['g'])) continue;
      foreach ($quizItems as $b) {
        if ($b['w'] !== $wb || !in_array($g, $b['g']) || array_intersect(name_words($a['n']), name_words($b['n']))) continue;
        $clash = false;
        foreach ($used as $u) if (array_intersect($u['g'], $a['g']) || array_intersect($u['g'], $b['g'])) $clash = true;
        if ($clash) continue;
        $pairs[] = [$a, $b, $GROUP_JOBS[$g]];
        $used[] = $a;
        $used[] = $b;
        continue 3;
      }
    }
  }
  return $pairs;
}
const SHEET_LETTERS = 'ABCDEFGHIJ';
$nameLine = '<div class="sheet-name"><span>Name: </span><span>Date: </span></div>';

// ---------- Worksheets ----------
// Each: [slug, kind, h1, title, description, grades, time, sheet HTML, answer key HTML or ''].
$SHEETS = [];
foreach (WORLD_ORDER as $w) {
  $W = $WORLDS[$w];
  $cityOf = 'the ' . $W['name'] . (str_ends_with($W['name'], 'City') ? '' : ' city');   // "the Heavenly City", not "the Heavenly City city"
  // Vocabulary: ten words and their meanings, matched by letter.
  $pool = [];
  foreach ($quizWords as $e) if ($e['w'] === $w && strlen($e['d']) <= 80 && strlen($e['t']) <= 22) $pool[strtolower($e['t'])] ??= $e;
  $pick = array_slice(seeded_shuffle(array_values($pool), crc32("$w-vocab")), 0, 10);
  $VOCAB_ROWS[$w] = $pick;   // for the word cards of the unit studies (unitpages.php)
  $VOCAB_WORDS[$w] = array_column($pick, 't');   // the homeschool page's week plan lists them too
  $order = seeded_shuffle(range(0, 9), crc32("$w-vocab-order"));
  $left = '';
  $right = '';
  $key = '';
  foreach ($pick as $n => $e) $left .= '<li><span class="blank"></span> ' . h($e['t']) . '</li>';
  foreach ($order as $pos => $n) $right .= '<li><b>' . SHEET_LETTERS[$pos] . '.</b> ' . h($pick[$n]['d']) . '</li>';
  foreach ($pick as $n => $e) $key .= '<li><b>' . SHEET_LETTERS[array_search($n, $order)] . '</b> ' . h($e['t']) . ': ' . h($e['d']) . ' <span class="key-from">(' . h($e['n']) . ')</span></li>';
  $SHEETS[] = ["$w-vocabulary", 'Vocabulary', $W['name'] . ' vocabulary', $W['name'] . ' vocabulary worksheet with answer key',
    "A free printable vocabulary worksheet: match ten key words from {$cityOf} to their meanings, with an answer key.",
    '3-8', '15 minutes',
    $nameLine . '<h2>' . h($W['name']) . ': key words</h2><p class="sheet-do">Write the letter of the right meaning next to each word.</p>'
      . '<div class="vocab"><div><h3>Words</h3><ol class="vocab-words">' . $left . '</ol></div><div><h3>Meanings</h3><ul class="vocab-means">' . $right . '</ul></div></div>',
    '<h2>Answer key: ' . h($W['name']) . ' key words</h2><ol class="key-list">' . $key . '</ol>'];

  // Word search: the first puzzle for this world.
  $p = $WS_PUZZLES[$w][0];
  $hit = [];
  foreach ($p['w'] as [$word, $r, $c, $dr, $dc]) for ($i = 0; $i < strlen($word); $i++) $hit[($r + $dr * $i) . '-' . ($c + $dc * $i)] = true;
  $grid = '';
  $gridKey = '';
  foreach ($p['g'] as $r => $row) {
    $grid .= '<tr>';
    $gridKey .= '<tr>';
    foreach (str_split($row) as $c => $ch) {
      $grid .= '<td>' . $ch . '</td>';
      $gridKey .= '<td' . (isset($hit["$r-$c"]) ? ' class="k"' : '') . '>' . $ch . '</td>';
    }
    $grid .= '</tr>';
    $gridKey .= '</tr>';
  }
  $wordsList = '';
  foreach ($p['w'] as $e) $wordsList .= '<li><b>' . h(ucfirst(strtolower($e[0]))) . '</b>: ' . h($e[5]) . '</li>';
  $SHEETS[] = ["$w-word-search", 'Word search', $W['name'] . ' word search', $W['name'] . ' word search with answer key',
    "A free printable word search with ten key words from {$cityOf}, each with its meaning, plus an answer key. Words read across, down or diagonally.",
    '2-6', '15 minutes',
    $nameLine . '<h2>' . h($W['name']) . ': word search</h2><p class="sheet-do">Find the ten words. They read across, down or diagonally. Then read what each one means.</p>'
      . '<table class="wsp">' . $grid . '</table><ul class="wsp-words">' . $wordsList . '</ul>',
    '<h2>Answer key: ' . h($W['name']) . ' word search</h2><table class="wsp wsp-key">' . $gridKey . '</table>'];
}

// Compare chart: five city needs, every world. (The address keeps its old name, compare-four-cities-chart.)
$head = '<th scope="col"><span class="sr-only">Need</span></th>';
foreach (WORLD_ORDER as $w) $head .= '<th scope="col" class="world-' . $w . '">' . thumb_img(thumb($w, $WORLDS[$w]['card']), '', '') . h($WORLDS[$w]['name']) . '</th>';
$rows = '';
$keyRows = '';
foreach ($COMPARE as [$ckey, $label, $question, $cells]) {
  $rows .= '<tr><th scope="row">' . h($label) . '<span>' . h($question) . '</span></th>' . str_repeat('<td></td>', count(WORLD_ORDER)) . '</tr>';
  $keyRows .= '<tr><th scope="row">' . h($label) . '</th>';
  foreach (WORLD_ORDER as $w) $keyRows .= '<td><b>' . h($cells[$w][1]) . '</b> ' . h($cells[$w][2]) . '</td>';
  $keyRows .= '</tr>';
}
$SHEETS[] = ['compare-four-cities-chart', 'Compare', 'Compare seven cities', 'Compare seven cities: printable chart with answer key',
  'A free printable chart comparing how seven city worlds, from ancient Egypt to Mars, provide water, places to gather, safe travel, goods and nature.',
  '4-9', '30 to 40 minutes',
  $nameLine . '<h2>How does each city meet its needs?</h2><p class="sheet-do">Use the <b>Compare the worlds</b> page: atlasofcities.org/compare. In each box, write how that world meets the need.</p><div class="chart-wrap"><table class="chart"><thead><tr>' . $head . '</tr></thead><tbody>' . $rows . '</tbody></table></div>'
    . '<p class="sheet-do">Which world meets the needs best, in your opinion? Why?</p><div class="lines"></div>',
  '<h2>Answer key: example answers</h2><p>These are the examples on the Compare page. Accept any answer the student can explain.</p><div class="chart-wrap"><table class="chart chart-key"><thead><tr>' . $head . '</tr></thead><tbody>' . $keyRows . '</tbody></table></div>'];

// Same job, two worlds: draw lines between matching buildings.
foreach ([['roman', 'modern', 'rome-and-today-matching', 'Rome and today', 'Rome and today: same job matching worksheet'],
          ['modern', 'future', 'earth-and-mars-matching', 'Earth and Mars', 'Earth and Mars: same job matching worksheet']] as [$wa, $wb, $slug, $h1, $title]) {
  $pairs = same_job_pairs($wa, $wb, crc32($slug));
  $order = seeded_shuffle(array_keys($pairs), crc32("$slug-order"));
  $left = '';
  $right = '';
  $key = '';
  foreach ($pairs as $n => [$a]) $left .= '<li>' . thumb_img(thumb($a['w'], explode('/', $a['k'])[1]), '', '') . '<span><b>' . ($n + 1) . '.</b> ' . h($a['n']) . '</span></li>';
  foreach ($order as $pos => $n) { $b = $pairs[$n][1]; $right .= '<li>' . thumb_img(thumb($b['w'], explode('/', $b['k'])[1]), '', '') . '<span><b>' . SHEET_LETTERS[$pos] . '.</b> ' . h($b['n']) . '</span></li>'; }
  foreach ($pairs as $n => [$a, $b, $job]) $key .= '<li><b>' . ($n + 1) . ' &rarr; ' . SHEET_LETTERS[array_search($n, $order)] . '</b>: ' . h($a['n']) . ' and ' . h($b['n']) . ' both ' . h($job) . '.</li>';
  $SHEETS[] = [$slug, 'Matching', $h1, $title,
    "A free printable matching worksheet: draw lines between buildings in {$WORLDS[$wa]['name']} and {$WORLDS[$wb]['name']} that do the same job. With an answer key.",
    '3-7', '15 minutes',
    $nameLine . '<h2>' . h($h1) . ': same job, different world</h2><p class="sheet-do">Draw a line from each building on the left to the building on the right that does the same job.</p>'
      . '<div class="match"><div><h3>' . h($WORLDS[$wa]['name']) . '</h3><ul class="match-list">' . $left . '</ul></div><div><h3>' . h($WORLDS[$wb]['name']) . '</h3><ul class="match-list">' . $right . '</ul></div></div>'
      . '<p class="sheet-do">Pick one pair. What changed between the two worlds, and what stayed the same?</p><div class="lines"></div>',
    '<h2>Answer key: ' . h($h1) . '</h2><ol class="key-list">' . $key . '</ol>'];
}

// Plan a city: a grid to draw on, the ten needs, and questions.
$planGrid = str_repeat('<tr>' . str_repeat('<td></td>', 6) . '</tr>', 6);
$planNeeds = '';
foreach ($NEEDS as [$label]) $planNeeds .= '<tr><th scope="row">' . h($label) . '</th><td></td><td></td></tr>';
$SHEETS[] = ['plan-a-city', 'Planning', 'Plan a city', 'Plan a city: printable city planning worksheet',
  'A free printable city planning worksheet: draw a city on a 6 by 6 grid with a building for each of the ten things every city needs.',
  '3-9', '45 minutes',
  $nameLine . '<h2>Plan your city</h2><p class="sheet-do">Draw your city on the grid. Streets run between the squares. Then fill in the table.</p>'
    . '<table class="plan-grid" aria-label="Empty 6 by 6 city grid">' . $planGrid . '</table>'
    . '<table class="plan-needs"><thead><tr><th scope="col">Need</th><th scope="col">What will you build?</th><th scope="col">Which world is it from?</th></tr></thead><tbody>' . $planNeeds . '</tbody></table>'
    . '<p class="sheet-do">Who will live in your city? What would make it a great place to live?</p><div class="lines"></div>'
    . '<p class="sheet-tip">Try it online: build your plan with the city builder at ' . h(url('/play/city-builder/')) . '</p>',
  ''];

// What a city needs: ten places from all the worlds, one for each need of the guide ($CITY_NEEDS in teach.php), and a poster.
const NEED_PLACES = ['water' => 'roman/aqueduct', 'energy' => 'future/power-tower', 'move' => 'medieval/covered-wagon', 'homes' => 'roman/apartment-block', 'food' => 'medieval/bakery',
  'health' => 'modern/health-clinic', 'safety' => 'modern/fire-lookout', 'learn' => 'egypt/scribe-school', 'lead' => 'modern/town-hall', 'meet' => 'modern/park-pond'];
$order = seeded_shuffle(array_keys($CITY_NEEDS), crc32('city-needs-matching'));
$left = '';
$right = '';
$key = '';
foreach ($order as $pos => $id) {
  [$nw, $ns] = explode('/', NEED_PLACES[$id]);
  $right .= '<li>' . thumb_img(thumb($nw, $ns), '', '') . '<span><b>' . SHEET_LETTERS[$pos] . '.</b> ' . h(trim(preg_replace('/\s*\(.*?\)/', '', $WORLD_DATA[$nw]['pages'][$ns]['name']))) . '</span></li>';
}
foreach ($CITY_NEEDS as $id => [$name, , $what]) {
  [$nw, $ns] = explode('/', NEED_PLACES[$id]);
  $left .= '<li><span class="blank"></span> ' . h($name) . '</li>';
  $key .= '<li><b>' . SHEET_LETTERS[array_search($id, $order)] . '</b> ' . h($name) . ': ' . h($WORLD_DATA[$nw]['pages'][$ns]['name']) . ' <span class="key-from">(' . h($WORLDS[$nw]['name']) . ')</span></li>';
}
$SHEETS[] = ['city-needs-matching', 'City needs', 'Match the city needs', 'What does a city need? Matching worksheet with answer key',
  'A free printable worksheet: match ten places, from a Roman aqueduct to a modern park, to the ten things every city needs. With an answer key.',
  '2-6', '15 minutes',
  $nameLine . '<h2>What does a city need?</h2><p class="sheet-do">Each place gives a city one thing it needs. Write its letter next to the need.</p>'
    . '<ul class="need-places">' . $right . '</ul><ol class="vocab-words need-words">' . $left . '</ol>'
    . '<p class="sheet-do">Which need is met closest to your home? What is the building called?</p><div class="lines"></div>',
  '<h2>Answer key: what does a city need?</h2><ol class="key-list">' . $key . '</ol><p>Accept another answer if the student can explain it. A city park has a pond, for example, so it could count as water.</p>'];
$SHEETS[] = ['city-needs-poster', 'City needs', '10 things every city needs: poster', '10 Things Every City Needs: Free Printable Poster',
  'A free one-page poster of the ten things every city needs, from clean water to parks, with a picture and the buildings to look for. Print it for the classroom wall.',
  '2-8', 'one page',
  '<img class="sheet-poster" src="/assets/posters/city-needs-2040.webp" srcset="/assets/posters/city-needs-1020.webp 1020w, /assets/posters/city-needs-2040.webp 2040w" sizes="(min-width: 900px) 790px, 90vw" width="1020" height="1320" alt="Poster: 10 things every city needs. '
    . h(implode(', ', array_map(fn($k, $c) => ($k + 1) . ' ' . lcfirst($c[0]), array_keys(array_values($CITY_NEEDS)), array_values($CITY_NEEDS)))) . '">',
  ''];

// The design a city project: cards to cut out and a rubric, from the lists in teach.php.
$jobsH = '';
foreach ($CITY_JOBS as [$name, $what, $ask, $pic]) $jobsH .= '<li>' . thumb_img(thumb(...explode('/', $pic)), '', '') . '<b>' . h($name) . '</b><span>' . h($what) . '</span><em>Ask: ' . h($ask) . '</em></li>';
$surprisesH = '';
foreach ($CITY_SURPRISES as [$name, $what, $pic]) $surprisesH .= '<li>' . thumb_img(thumb(...explode('/', $pic)), '', '') . '<b>' . h($name) . '</b><span>' . h($what) . '</span></li>';
$SHEETS[] = ['city-project-cards', 'City project', 'City project cards', 'City project cards: team jobs and surprises to print',
  'Free printable cards for a design a city project: four team jobs and six surprises, from a flood to a new factory. Print the page and cut them out.',
  '5-9', 'one page',
  '<h2>Design a city: project cards</h2><p class="sheet-do">Cut out the cards. Everyone on the team takes a job. When your map is ready, draw a surprise and change your city.</p>'
    . '<h3>Team jobs</h3><ul class="cut-cards cut-jobs">' . $jobsH . '</ul><h3>Surprises</h3><ul class="cut-cards">' . $surprisesH . '</ul>',
  ''];
$rubricH = '<tr><th scope="col"><span class="sr-only">Look at</span></th>';
foreach (RUBRIC_POINTS as $pt) $rubricH .= '<th scope="col"><b>' . $pt[0] . '</b> ' . h(substr($pt, 2)) . '</th>';
$rubricH .= '<th scope="col">Points</th></tr></thead><tbody>';
foreach ($CITY_RUBRIC as $row) $rubricH .= '<tr><th scope="row">' . h($row[0]) . '</th>' . implode('', array_map(fn($c) => '<td>' . h($c) . '</td>', array_slice($row, 1))) . '<td></td></tr>';
$SHEETS[] = ['city-project-rubric', 'City project', 'City project rubric', 'City project rubric: free one-page printable',
  'A free one-page rubric for a design a city project: the map, the needs, the reasons, fairness and the presentation, with four levels each and room for comments.',
  '5-9', 'one page',
  '<div class="sheet-name"><span>Team: </span><span>City: </span></div><h2>Design a city: rubric</h2><p class="sheet-do">Circle one box in each row. Write the points at the end of the row, then add them up.</p>'
    . '<table class="rubric"><thead>' . $rubricH . '<tr><th scope="row" colspan="5">Total, out of ' . 4 * count($CITY_RUBRIC) . '</th><td></td></tr></tbody></table>'
    . '<p class="sheet-do">What this team did best</p><div class="lines"></div><p class="sheet-do">One thing to try next time</p><div class="lines"></div>',
  ''];

// The City Builder's challenges to cut out, each with a QR code that opens it (public/assets/qr/, tools/challenge-qr.py).
$chalSheet = '';
foreach (CHALLENGES as $id => [$ct, $cd]) {
  if (!is_file(PUB . "/assets/qr/$id.svg")) fwrite(STDERR, "no QR code for the challenge $id: run tools/challenge-qr.py\n");
  $chalSheet .= '<li>' . challenge_img($id) . '<p><b>' . h($ct) . '</b> ' . h($cd) . '</p><img class="qr" src="/assets/qr/' . $id . '.svg" width="96" height="96" alt="QR code that opens this challenge"></li>';
}
$SHEETS[] = ['city-builder-challenge-cards', 'City Builder', 'City Builder challenge cards', 'City Builder challenge cards with QR codes',
  'Sixteen free city building challenge cards to print and cut out, from a Roman town to a city without cars. Each has a QR code that opens it in the free City Builder.',
  '2-8', 'One class period',
  '<h2>City Builder challenges</h2><p class="sheet-do">Cut out the cards. Pick one, scan its code and build.</p><ul class="cut-cards chal-cut">' . $chalSheet . '</ul>'
    . '<p class="sheet-tip">No camera? Go to atlasofcities.org/play/city-builder and pick the challenge under the map.</p>',
  ''];

// Biomimicry: eight plants and animals to match with what they inspired, and a sheet to design something of your own
// ($NATURE, NATURE_MATCH and NATURE_IDEAS in teach.php; nature_img() in teachpages.php).
$natureBy = array_column(array_merge(...array_values($NATURE)), null, 0);
$order = seeded_shuffle(NATURE_MATCH, crc32('biomimicry-matching'));
$left = '';
$right = '';
$key = '';
foreach (NATURE_MATCH as $n => $art) {
  [, $nature, $made, $does] = $natureBy[$art];
  $left .= '<li>' . nature_img($art, 'a', '', false) . '<span><b>' . ($n + 1) . '.</b> ' . h($nature) . '</span></li>';
  $key .= '<li><b>' . ($n + 1) . ' &rarr; ' . SHEET_LETTERS[array_search($art, $order)] . '</b>: ' . h($nature) . ' and ' . h($made) . '. ' . h($does) . '</li>';
}
foreach ($order as $pos => $art) $right .= '<li>' . nature_img($art, 'b', '', false) . '<span><b>' . SHEET_LETTERS[$pos] . '.</b> ' . h($natureBy[$art][2]) . '</span></li>';
$SHEETS[] = ['biomimicry-matching', 'Biomimicry', 'Nature and inventions', 'Biomimicry worksheet: match nature to the invention',
  'A free printable biomimicry worksheet: match eight plants and animals, from a burr to a humpback whale, to the inventions they inspired. With an answer key.',
  '3-8', '15 minutes',
  $nameLine . '<h2>Nature had the idea first</h2><p class="sheet-do">Draw a line from each plant or animal to the thing it inspired.</p>'
    . '<div class="match match-nature"><div><h3>Nature</h3><ul class="match-list">' . $left . '</ul></div><div><h3>What people made</h3><ul class="match-list">' . $right . '</ul></div></div>'
    . '<p class="sheet-do">Pick one pair. What did people copy?</p><div class="lines"></div>',
  '<h2>Answer key: nature and inventions</h2><ol class="key-list">' . $key . '</ol>'];
$ideas = '';
foreach (NATURE_IDEAS as [$art, $good]) $ideas .= '<li>' . nature_img($art, 'a', '', false) . '<b>' . h($good) . '</b><span>' . h($natureBy[$art][1]) . '</span></li>';
$SHEETS[] = ['biomimicry-design-sheet', 'Biomimicry', 'Design it like nature', 'Biomimicry project sheet: design it like nature',
  'A free one-page biomimicry project sheet: name a problem, find a plant or animal that solves it, draw your design, test it three times and make it better.',
  '4-12', '1 class period',
  $nameLine . '<h2>Design it like nature</h2><ul class="idea-strip">' . $ideas . '</ul>'
    . '<div class="design-top"><div><h3>1. The problem I want to solve</h3><div class="lines"></div></div><div><h3>2. The plant or animal that solves it, and how</h3><div class="lines"></div></div></div>'
    . '<h3>3. My design. Draw it and label the parts.</h3><div class="draw-box"></div>'
    . '<h3>4. My tests</h3><table class="plan-needs test-table"><thead><tr><th scope="col">Test</th><th scope="col">What I changed</th><th scope="col">What happened</th></tr></thead><tbody>'
    . implode('', array_map(fn($n) => '<tr><th scope="row">' . $n . '</th><td></td><td></td></tr>', [1, 2, 3])) . '</tbody></table>'
    . '<h3>5. What I would do next</h3><div class="lines"></div>',
  ''];

array_push($SHEETS, ...hg_sheets($nameLine));   // the hieroglyph alphabet and Egyptian numbers (hieroglyphs.php)
array_push($SHEETS, ...eweek_sheets($nameLine));   // the log and the inspection of Engineers Week (eweek.php)
array_push($SHEETS, ...arms_sheets($nameLine));   // two coats of arms to draw and the words of a herald (arms.php)
array_push($SHEETS, ...mosaic_sheets($nameLine));   // a floor to color, an empty one and mirror lines (mosaic.php)
array_push($SHEETS, ...aqueduct_sheets($nameLine));   // the parts, a puzzle on squares and a test sheet for a model (aqueduct.php)
array_push($SHEETS, ...water_sheets($nameLine));   // the way of the water, its steps in the right order and an experiment (water.php)

// The page of printables. First the sheets about planning and comparing cities, in this order and each with a line of its
// own; then the word sheets and the word searches, one of each for every world.
const HUB_SHEETS = [
  'plan-a-city' => 'Draw a city on a grid and list what you build.',
  'city-project-cards' => 'Four team jobs and six surprises to cut out.',
  'city-project-rubric' => 'Five things to look at, 20 points in all.',
  'city-builder-challenge-cards' => '16 challenges to cut out. Scan one to play it.',
  'engineers-log' => 'Two tests a day, and another team that signs your work.',
  'city-needs-poster' => 'A picture for every need, for the wall.',
  'city-needs-matching' => 'Match ten places to the need each one meets.',
  'compare-four-cities-chart' => 'How each world gets water, travels and more.',
  'rome-and-today-matching' => 'Buildings with the same job, then and now.',
  'earth-and-mars-matching' => 'Buildings with the same job on two planets.',
  'biomimicry-matching' => 'Match eight plants and animals to what they inspired.',
  'biomimicry-design-sheet' => 'From a problem to a tested design, on one page.',
  'hieroglyph-alphabet' => 'Signs from A to Z, a cartouche for your name and six words to read.',
  'egyptian-numbers' => 'Read, write and add with the signs of a scribe.',
  'coat-of-arms-template' => 'A blank shield, helmet and ribbon to draw on and color in.',
  'personal-coat-of-arms' => 'A shield in four parts, one for each thing about you.',
  'read-a-coat-of-arms' => 'Color, draw and describe shields with the words of a herald.',
  'roman-mosaic-template' => 'A dolphin and waves: more than 3,000 tiles to color.',
  'blank-mosaic-template' => 'An empty floor of square tiles, and four borders to copy.',
  'mosaic-symmetry' => 'Finish four floors with a mirror line, then count lines of symmetry.',
  'aqueduct-parts' => 'Ten parts to name, from the spring to the baths.',
  'draw-an-aqueduct' => 'Draw the channel over two lands and find the best plan.',
  'aqueduct-model-test' => 'A plan, the slope and four tests for a cardboard model.',
  'clean-water-diagram' => 'Twelve parts to name, from the river to the tap and back.',
  'water-treatment-steps' => 'Six pictures to number, and a science word for each.',
  'water-filter-experiment' => 'Draw how the mud sinks and rate how cloudy the water is.',
];
// These have a heading of their own.
const HUB_SCRIBE = ['hieroglyph-alphabet', 'egyptian-numbers'];
const HUB_NATURE = ['biomimicry-matching', 'biomimicry-design-sheet'];
const HUB_ARMS = ['coat-of-arms-template', 'personal-coat-of-arms', 'read-a-coat-of-arms'];
const HUB_MOSAIC = ['roman-mosaic-template', 'blank-mosaic-template', 'mosaic-symmetry'];
const HUB_AQUEDUCT = ['aqueduct-parts', 'draw-an-aqueduct', 'aqueduct-model-test'];
const HUB_WATER = ['clean-water-diagram', 'water-treatment-steps', 'water-filter-experiment'];
// The style sheets a printable needs besides site.css.
function sheet_css($slug) {
  foreach ([[['engineers-log'], ['eweek']], [HUB_SCRIBE, ['hieroglyphs']], [HUB_ARMS, ['arms']], [HUB_MOSAIC, ['mosaic']], [HUB_AQUEDUCT, ['aqueduct-guide']], [HUB_WATER, ['aqueduct-guide', 'water-guide']]] as [$group, $css]) if (in_array($slug, $group)) return $css;
  return [];
}
$sheetBy = array_column($SHEETS, null, 0);
// A printable as a card: a picture of its page, its name and, when there is one, its line.
function sheet_card($slug, $name = '') {
  global $sheetBy, $WORLDS;
  [, , $h1, , , $grades] = $sheetBy[$slug];
  $line = HUB_SHEETS[$slug] ?? '';
  $w = strtok($slug, '-');
  return '<li class="sheet-card' . (isset($WORLDS[$w]) ? " world-$w" : (in_array($slug, [...HUB_MOSAIC, ...HUB_AQUEDUCT]) ? ' world-roman' : (in_array($slug, HUB_WATER) ? ' world-modern' : ''))) . '"><a href="/teachers/worksheets/' . $slug . '/"><span class="sheet-art">' . sheet_pic($slug) . '</span>'
    . ($line ? '<span class="tag">Grades ' . h($grades) . '</span>' : '') . '<span class="sheet-t">' . h($name ?: $h1) . '</span>' . ($line ? '<span class="what">' . h($line) . '</span>' : '') . '</a></li>';
}
foreach (array_keys($sheetBy) as $s) if (!isset(HUB_SHEETS[$s]) && !preg_match('/-(vocabulary|word-search)$/', $s)) fwrite(STDERR, "printable not on the worksheets page: $s\n");
// Every place's own page prints as a fact sheet: one card for each world, to its list of places.
$factN = 0;
$factCards = '';
foreach (FACT_SHEETS as $w => $s) {
  $n = count($WORLD_DATA[$w]['pages']);
  $factN += $n;
  $factCards .= '<li class="sheet-card world-' . $w . '"><a href="/worlds/' . $w . '/#dir-h"><span class="sheet-art">' . sheet_pic("fact-$w") . '</span><span class="sheet-t">' . h($WORLDS[$w]['name']) . '</span><span class="what">' . $n . ' sheets</span></a></li>';
}
$sheetCards = '<section class="cat" aria-labelledby="k-fact"><h2 id="k-fact">Fact sheets</h2><p>Every place in the atlas prints as a fact sheet with questions, key words and room to write: ' . $factN . ' in all. Open a place and press Print.</p><ul class="sheet-grid sheet-grid-7 sheet-worlds">' . $factCards . '</ul></section>'
  . '<section class="cat" aria-labelledby="k-plan"><h2 id="k-plan">Plan and compare cities</h2><ul class="sheet-grid sheet-list">' . implode('', array_map('sheet_card', array_diff(array_keys(HUB_SHEETS), HUB_NATURE, HUB_SCRIBE, HUB_ARMS, HUB_MOSAIC, HUB_AQUEDUCT, HUB_WATER))) . '</ul></section>'
  . '<section class="cat" aria-labelledby="k-nature"><h2 id="k-nature">Learn from nature</h2><ul class="sheet-grid sheet-list sheet-list-2">' . implode('', array_map('sheet_card', HUB_NATURE)) . '</ul></section>'
  . '<section class="cat" aria-labelledby="k-scribe"><h2 id="k-scribe">Write like a scribe</h2><ul class="sheet-grid sheet-list sheet-list-2">' . implode('', array_map('sheet_card', HUB_SCRIBE)) . '</ul></section>'
  . '<section class="cat" aria-labelledby="k-arms"><h2 id="k-arms">Design a coat of arms</h2><ul class="sheet-grid sheet-list">' . implode('', array_map('sheet_card', HUB_ARMS)) . '</ul></section>'
  . '<section class="cat" aria-labelledby="k-mosaic"><h2 id="k-mosaic">Lay a Roman mosaic</h2><ul class="sheet-grid sheet-list">' . implode('', array_map('sheet_card', HUB_MOSAIC)) . '</ul></section>'
  . '<section class="cat" aria-labelledby="k-aqueduct"><h2 id="k-aqueduct">Bring the water to Rome</h2><ul class="sheet-grid sheet-list">' . implode('', array_map('sheet_card', HUB_AQUEDUCT)) . '</ul></section>'
  . '<section class="cat" aria-labelledby="k-water"><h2 id="k-water">Clean the water</h2><ul class="sheet-grid sheet-list">' . implode('', array_map('sheet_card', HUB_WATER)) . '</ul></section>';
foreach ([['vocabulary', 'Key words', 'Match ten words to their meanings. Grades 3 to 8, with an answer key.'],
          ['word-search', 'Word searches', 'Find ten words and read what each one means. Grades 2 to 6, with an answer key.']] as [$kind, $h2, $line])
  $sheetCards .= '<section class="cat" aria-labelledby="k-' . $kind . '"><h2 id="k-' . $kind . '">' . $h2 . '</h2><p>' . $line . '</p><ul class="sheet-grid sheet-grid-7 sheet-worlds">'
    . implode('', array_map(fn($w) => sheet_card("$w-$kind", $WORLDS[$w]['name']), WORLD_ORDER)) . '</ul></section>';
// Four more to look at under each printable: a world's other sheet or the rest of its group first, then the ones after it on the page.
function more_sheets($slug) {
  global $WORLDS;
  $hub = array_keys(HUB_SHEETS);
  $w = strtok($slug, '-');
  if (isset($WORLDS[$w]) && !isset(HUB_SHEETS[$slug])) {   // a world's vocabulary or word search
    $kind = substr($slug, strlen($w) + 1);
    $next = WORLD_ORDER[(array_search($w, WORLD_ORDER) + 1) % count(WORLD_ORDER)];
    $list = ["$w-" . ($kind === 'vocabulary' ? 'word-search' : 'vocabulary'), "$next-$kind", 'plan-a-city', 'city-needs-poster'];
  } else {
    $group = current(array_filter([HUB_NATURE, HUB_SCRIBE, HUB_ARMS, HUB_MOSAIC, HUB_AQUEDUCT, HUB_WATER], fn($g) => in_array($slug, $g))) ?: [$slug];
    $k = array_search(end($group), $hub);
    $list = array_slice([...array_diff($group, [$slug]), ...array_map(fn($n) => $hub[($k + $n) % count($hub)], [1, 2, 3, 4])], 0, 4);
  }
  return '<ul class="sheet-grid">' . implode('', array_map('sheet_card', $list)) . '</ul>';
}
$sheetCount = count($SHEETS);
page('/teachers/worksheets/', [
  'title' => 'Free printable city worksheets with answer keys',
  'desc' => h("$sheetCount free printables for classrooms and homeschool: city planning, a poster, clean water, biomimicry, hieroglyphs, coats of arms, Roman mosaics, word searches and more, with answer keys."),
  'class' => 'teachers',
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/teachers/">Teachers &amp; Homeschool</a></li><li aria-current="page">Worksheets</li></ol></nav>
</div>
<section class="wrap section page-head">
  <h1>Printable worksheets</h1>
  <p class="lead">{$sheetCount} free printables that go with the seven city worlds, and a fact sheet for every place. The puzzles have answer keys.</p>
  <div>{$sheetCards}</div>
</section>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/'], ['Worksheets', '/teachers/worksheets/']])],
]);
// What to do on the screen with the same thing. The word searches: '/play/word-search/#egypt'.
const SHEET_ONLINE = [
  'aqueduct-parts' => ['/teachers/how-did-roman-aqueducts-work/#parts', 'Take the quiz online'],
  'draw-an-aqueduct' => ['/play/aqueduct/', 'Build it online'],
  'aqueduct-model-test' => ['/play/aqueduct/', 'Try a slope online'],
  'clean-water-diagram' => ['/teachers/how-do-cities-get-clean-water/#parts', 'Take the quiz online'],
  'water-treatment-steps' => ['/play/clean-water/', 'Play it online'],
  'water-filter-experiment' => ['/play/clean-water/', 'Clean the water online'],
  'roman-mosaic-template' => ['/play/mosaic/#dolphin-waves', 'Color it online'],
  'blank-mosaic-template' => ['/play/mosaic/#rows-blank', 'Lay it online'],
  'mosaic-symmetry' => ['/play/mosaic/#rows-blank', 'Use a mirror online'],
  'coat-of-arms-template' => ['/play/coat-of-arms/', 'Design it online'],
  'personal-coat-of-arms' => ['/play/coat-of-arms/', 'Design it online'],
  'read-a-coat-of-arms' => ['/play/coat-of-arms/', 'Design one online'],
  'hieroglyph-alphabet' => ['/play/hieroglyphs/', 'Write your name online'],
  'plan-a-city' => ['/play/city-builder/', 'Build it online'],
  'city-project-cards' => ['/play/city-builder/', 'Build it online'],
];
foreach ($SHEETS as [$slug, $kind, $h1, $title, $desc, $grades, $time, $sheet, $answers]) {
  $online = SHEET_ONLINE[$slug] ?? (str_ends_with($slug, '-word-search') ? ['/play/word-search/#' . strtok($slug, '-'), 'Play it online'] : null);
  $onlineBtn = $online ? ' <a class="btn btn-quiet" href="' . $online[0] . '">' . $online[1] . '</a>' : '';
  // The guides this sheet goes with (GUIDE_SHEETS in teachpages.php).
  $guides = array_slice(array_keys(array_filter(GUIDE_SHEETS, fn($list) => in_array($slug, $list))), 0, 3);
  $goesWith = array_map(fn($g) => '<a href="/teachers/' . $g . '/">' . h($TEACH[$g]['h1']) . '</a>', $guides);
  foreach (UNIT_STUDIES as $id => [$to, $name]) if (in_array($slug, TEACH_UNITS[$id][5])) array_unshift($goesWith, '<a href="' . $to . '">' . h($name) . '</a>');
  $goesWith = $goesWith ? '<p>Goes with: ' . implode(' · ', $goesWith) . '</p>' : '';
  $more = more_sheets($slug);
  $noun = ['poster' => 'poster', 'cards' => 'cards', 'rubric' => 'rubric'][substr(strrchr($slug, '-'), 1)] ?? 'worksheet';
  $credit = $noun === 'poster' ? '' : '<p class="sheet-credit">The Atlas of Cities · free to print and share for teaching</p>';   // a poster has it in the picture
  $keyBtn = $answers ? ' <button type="button" class="btn btn-quiet js-print-sheet" data-key="1">Print with answer key</button>' : '';
  $keyBox = $answers ? '<details class="sheet-key-box"><summary>Show the answer key</summary><article class="sheet sheet-key">' . $answers . '</article></details>' : '';
  $h1H = h($h1);
  $descH = h($desc);
  $gc = classroom_btn("/teachers/worksheets/$slug/");
  page("/teachers/worksheets/$slug/", [
    'title' => $title,
    'desc' => $descH,
    'class' => 'teachers worksheet',
    'css' => sheet_css($slug),
    'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/teachers/">Teachers &amp; Homeschool</a></li><li><a href="/teachers/worksheets/">Worksheets</a></li><li aria-current="page">{$h1H}</li></ol></nav>
</div>
<section class="wrap sheet-head">
  <p class="tag">Printable {$noun} · Grades {$grades} · {$time}</p>
  <h1>{$h1H}</h1>
  <p class="lead">{$descH}</p>
  <p class="sheet-btns"><button type="button" class="btn js-print-sheet" data-key="0" hidden>Print {$noun}</button>{$keyBtn}{$onlineBtn}{$gc}</p>
</section>
<div class="wrap sheet-wrap">
  <article class="sheet">{$sheet}{$credit}</article>
  {$keyBox}
</div>
<section class="wrap section" aria-labelledby="more-h">
  <h2 id="more-h">More printables</h2>
  {$goesWith}
  {$more}
  <p><a class="btn btn-quiet" href="/teachers/worksheets/">All worksheets</a> <a class="btn btn-quiet" href="/teachers/glossary/">Glossary</a> <a class="btn btn-quiet" href="/teachers/question-bank/">Question bank</a></p>
</section>
HTML,
    'ld' => [crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/'], ['Worksheets', '/teachers/worksheets/'], [$h1, "/teachers/worksheets/$slug/"]]),
      ['@context' => 'https://schema.org', '@type' => 'LearningResource', 'name' => $title, 'description' => $desc, 'url' => url("/teachers/worksheets/$slug/"),
        'inLanguage' => 'en', 'learningResourceType' => 'Worksheet', 'educationalLevel' => "Grades $grades", 'timeRequired' => $time, 'isAccessibleForFree' => true,
        'publisher' => ['@type' => 'Organization', 'name' => SITE_NAME, 'url' => url('/')]]],
  ]);
}

// ---------- Glossary: every key word, A to Z ----------
$gloss = [];
foreach ($WORLD_DATA as $w => $D) foreach ($D['pages'] as $slug => $r) foreach ($r['words'] as $term => $def) {
  $gloss[strtoupper(search_words($term)[0])][] = [$term, $def, $w, $slug, $r['name']];
}
ksort($gloss);
$glossH = '';
$glossJump = '';
$glossCount = 0;
foreach ($gloss as $letter => $list) {
  usort($list, fn($a, $b) => strnatcasecmp($a[0], $b[0]) ?: strcmp($a[2], $b[2]));
  $items = '';
  foreach ($list as [$term, $def, $w, $slug, $pname]) {
    $glossCount++;
    $items .= '<div class="gl-item" data-s="' . h(search_words("$term $def $pname " . $WORLDS[$w]['name'])) . '"><dt>' . h($term) . '</dt><dd>' . h($def)
      . ' <span class="gl-from"><a class="world-' . $w . '" href="/worlds/' . $w . '/' . $slug . '/">' . h($pname) . '</a> · ' . h($WORLDS[$w]['name']) . '</span></dd></div>';
  }
  $id = 'az-' . strtolower($letter);
  $glossH .= '<section class="az-sec" id="' . $id . '" aria-labelledby="' . $id . '-h"><h2 id="' . $id . '-h">' . $letter . '</h2><dl class="gl-list">' . $items . '</dl></section>';
}
$glossJump = az_jump(array_keys($gloss), fn($l) => 'az-' . strtolower($l));
page('/teachers/glossary/', [
  'title' => "City glossary: $glossCount key words with meanings",
  'desc' => h("A free glossary of $glossCount key words about cities, buildings, engineering, nature and space, each with a simple meaning and an illustrated page."),
  'class' => 'teachers glossary',
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/teachers/">Teachers &amp; Homeschool</a></li><li aria-current="page">Glossary</li></ol></nav>
</div>
<section class="wrap section page-head">
  <h1>Glossary</h1>
  <p class="lead">All {$glossCount} key words from the building pages, with what each one means and where to read more. Free to print and share for teaching.</p>
  <div class="sp-form" role="search">
    <label for="gl-q" class="sr-only">Filter the glossary</label>
    <input type="search" id="gl-q" class="az-filter" data-noun="word" placeholder="Try arch, solar or water" autocomplete="off" spellcheck="false" disabled>
  </div>
  <p class="sp-count" aria-live="polite"></p>
  <nav aria-label="Letters"><ul class="az-jump">{$glossJump}</ul></nav>
</section>
<div class="wrap az-all">{$glossH}</div>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/'], ['Glossary', '/teachers/glossary/']])],
]);

// ---------- Question bank: every "Think about it" question, by world and building group ----------
$qb = '';
$qbJump = '';
$qbCount = 0;
$firstQ = null;
foreach (WORLD_ORDER as $w) {
  $D = $WORLD_DATA[$w];
  $cats = '';
  foreach ($D['cats'] as $cat => [$clabel]) {
    $li = '';
    foreach ($D['pages'] as $slug => $r) {
      if ($r['cat'] !== $cat) continue;
      foreach ($r['questions'] as $q) {
        $qbCount++;
        $firstQ ??= [$q, $w, $slug, $r['name']];
        $li .= '<li><span class="qb-q">' . h($q) . '</span> <a class="qb-from" href="/worlds/' . $w . '/' . $slug . '/">' . h($r['name']) . '</a></li>';
      }
    }
    if ($li) $cats .= '<section class="qb-cat"><h3>' . h($clabel) . '</h3><ul class="qb-list">' . $li . '</ul></section>';
  }
  $qb .= '<section class="qb-world world-' . $w . '" id="q-' . $w . '" aria-labelledby="q-' . $w . '-h"><h2 id="q-' . $w . '-h">' . h($WORLDS[$w]['name']) . '</h2>' . $cats . '</section>';
  $qbJump .= '<li><a class="world-link world-' . $w . '" href="#q-' . $w . '">' . h($WORLDS[$w]['name']) . '</a></li>';
}
[$fq, $fw, $fs, $fn] = $firstQ;
$fqH = h($fq);
$fnH = h($fn);
page('/teachers/question-bank/', [
  'title' => "Question bank: $qbCount discussion questions about cities",
  'desc' => h("$qbCount free discussion questions about how cities work, from ancient Egypt to a Mars base, for warm-ups and writing, with a question of the day."),
  'class' => 'teachers question-bank',
  'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/teachers/">Teachers &amp; Homeschool</a></li><li aria-current="page">Question bank</li></ol></nav>
</div>
<section class="wrap section page-head">
  <h1>Question bank</h1>
  <p class="lead">All {$qbCount} "Think about it" questions from the building pages, for warm-ups, discussions and writing prompts. Free to print and share for teaching.</p>
  <div class="qotd">
    <p class="tag">Question of the day</p>
    <p class="qotd-q" aria-live="polite">{$fqH}</p>
    <p class="qotd-from">From: <a href="/worlds/{$fw}/{$fs}/">{$fnH}</a></p>
    <p><button type="button" class="btn btn-quiet qotd-next" hidden>Another question</button></p>
  </div>
  <nav aria-label="Worlds"><ul class="world-links">{$qbJump}</ul></nav>
</section>
<div class="wrap qb">{$qb}</div>
HTML,
  'ld' => [crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/'], ['Question bank', '/teachers/question-bank/']])],
]);

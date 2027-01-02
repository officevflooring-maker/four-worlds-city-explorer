<?php
// One page per lesson guide (/teachers/{slug}/), the topics they belong to, and the picture cards that lead to them. The
// Teachers page is in build/teachhub.php, the homeschool page in build/homeschool.php. Content lives in build/teach.php. Included from build.php after the tours.

// Each topic: address (#id) => [name, name on its tab, world whose colors it takes ('' = the site's), picture on its tab, the
// lessons, what goes with them]. What goes with them: a printable, 'hunt' (the world's map hunt), 'story' (its picture book)
// or 'build:' and a challenge of the City Builder (cities.php).
const TEACH_UNITS = [
  'cities' => ['How cities work', 'How cities work', 'modern', 'modern/town-hall',
    ['what-does-a-city-need', 'how-local-government-works', 'how-do-cities-get-clean-water', 'urban-planning-for-students', 'explore-your-town-scavenger-hunt'],
    ['city-needs-poster', 'city-needs-matching', 'clean-water-diagram', 'modern-vocabulary', 'modern-word-search', 'water', 'hunt', 'build:small-village', 'story']],
  'design' => ['Design a city', 'Design a city', '', 'modern/tower-crane',
    ['design-a-city-project', 'city-builder-challenges', 'engineers-week-activities', 'fantasy-city-worldbuilding', 'discussion-questions-what-makes-a-good-city', 'free-images-for-classroom'],
    ['plan-a-city', 'city-project-cards', 'city-project-rubric', 'city-builder-challenge-cards', 'compare-four-cities-chart', 'build:two-bridges', 'build:walking-city']],
  'egypt' => ['Ancient Egypt', 'Ancient Egypt', 'egypt', 'egypt/pyramid',
    ['how-were-the-pyramids-built', 'daily-life-in-ancient-egypt', 'ancient-egypt-prices'],
    ['egypt-vocabulary', 'egypt-word-search', 'hieroglyph-alphabet', 'names', 'hunt', 'build:nile-town', 'story']],
  'rome' => ['Ancient Rome', 'Ancient Rome', 'roman', 'roman/amphitheater',
    ['daily-life-in-ancient-rome', 'how-did-roman-aqueducts-work', 'roman-engineering-lesson', 'build-a-roman-aqueduct', 'ancient-rome-vs-modern-cities'],
    ['roman-vocabulary', 'roman-word-search', 'aqueduct-parts', 'roman-mosaic-template', 'aqueduct', 'mosaic', 'race', 'hunt', 'build:roman-town', 'story']],
  'middle-ages' => ['The Middle Ages', 'Middle Ages', 'medieval', 'medieval/royal-castle',
    ['how-did-castles-work', 'daily-life-in-a-medieval-town', 'medieval-market-day-lesson'],
    ['medieval-vocabulary', 'medieval-word-search', 'coat-of-arms-template', 'arms', 'crane', 'wagon', 'hunt', 'build:castle-town', 'story']],
  'nature' => ['Nature and green cities', 'Green cities', 'green', 'green/treetop-village',
    ['biomimicry-examples-for-students', 'sustainable-city-project-ideas', 'solarpunk-explained'],
    ['biomimicry-matching', 'biomimicry-design-sheet', 'green-vocabulary', 'green-word-search', 'hunt', 'build:green-city', 'story']],
  'space' => ['Mars and space', 'Mars and space', 'future', 'future/launch-pad',
    ['how-could-humans-live-on-mars', 'design-a-mars-colony-project', 'life-on-the-space-station'],
    ['future-vocabulary', 'future-word-search', 'earth-and-mars-matching', 'hunt', 'build:mars-base', 'story']],
  'jesus' => ['The story of Jesus', 'Story of Jesus', 'heaven', 'heaven/tree-of-life',
    ['story-of-jesus-bible-lesson'],
    ['heaven-vocabulary', 'heaven-word-search', 'hunt', 'build:heaven-city', 'story']],
];
// The homeschool weeks (HOME_WEEKS in homeschool.php) each have a page of their own, a unit study (unitpages.php): its
// address, its name, the painting at its top (chapter and picture of the world's story) and what a child tries at home.
const UNIT_STUDIES = [
  'egypt' => ['/teachers/homeschool/ancient-egypt-unit-study/', 'Ancient Egypt Unit Study', 3, 3, 'a wet sand test'],
  'rome' => ['/teachers/homeschool/ancient-rome-unit-study/', 'Ancient Rome Unit Study', 2, 2, 'a paper bridge'],
  'middle-ages' => ['/teachers/homeschool/middle-ages-unit-study/', 'Middle Ages Unit Study', 1, 3, 'a shoebox drawbridge'],
  'cities' => ['/teachers/homeschool/how-cities-work-unit-study/', 'How Cities Work Unit Study', 2, 2, 'a water filter'],
  'nature' => ['/teachers/homeschool/biomimicry-unit-study/', 'Biomimicry Unit Study', 2, 3, 'a paper seed that spins'],
  'space' => ['/teachers/homeschool/mars-unit-study/', 'Mars Unit Study', 2, 2, 'craters in a pan'],
  'jesus' => ['/teachers/homeschool/life-of-jesus-unit-study/', 'Life of Jesus Unit Study', 1, 1, 'two houses in the rain'],
];
// The order of the lessons in llms.txt and on Pinterest (build.php), with older names for the groups.
const TEACH_GROUPS = [
  ['Projects and lessons', ['design-a-city-project', 'city-builder-challenges', 'engineers-week-activities', 'build-a-roman-aqueduct', 'design-a-mars-colony-project', 'roman-engineering-lesson', 'ancient-rome-vs-modern-cities', 'medieval-market-day-lesson', 'how-local-government-works']],
  ['Ancient Egypt explained', ['how-were-the-pyramids-built', 'daily-life-in-ancient-egypt', 'ancient-egypt-prices']],
  ['Ancient Rome explained', ['daily-life-in-ancient-rome', 'how-did-roman-aqueducts-work']],
  ['The Middle Ages explained', ['how-did-castles-work', 'daily-life-in-a-medieval-town']],
  ['Cities today', ['how-do-cities-get-clean-water', 'what-does-a-city-need', 'urban-planning-for-students', 'explore-your-town-scavenger-hunt']],
  ['Sustainability and nature', ['sustainable-city-project-ideas', 'biomimicry-examples-for-students', 'solarpunk-explained']],
  ['Space and the future', ['how-could-humans-live-on-mars', 'life-on-the-space-station']],
  ['The story of Jesus', ['story-of-jesus-bible-lesson']],
  ['Creative writing and classroom tools', ['fantasy-city-worldbuilding', 'discussion-questions-what-makes-a-good-city', 'free-images-for-classroom']],
];

// Every guide's card: [its short title, the kind of picture, the pictures in it]. The kinds: a world (its land and sky, and the
// pictures that stand there from left to right, the main one with a *), 'two' worlds side by side, 'city' (a city of the
// City Builder), 'needs' (six small places), 'ask' (people with a question), 'frames' (pictures in frames), 'nature' (a
// biomimicry drawing) and 'picture' (any picture of /assets/, with its width and height). "world/name" is a picture from
// another world.
const LESSON_CARDS = [
  'what-does-a-city-need' => ['What does a city need?', 'needs', 'roman/public-fountain', 'medieval/windmill', 'modern/apartment-building', 'modern/corner-store', 'modern/health-clinic', 'modern/park-pond'],
  'how-local-government-works' => ['How does local government work?', 'modern', 'people-2', '*town-hall', 'people-1'],
  'how-do-cities-get-clean-water' => ['How do cities get clean water?', 'picture', 'water/card-640.webp', 640, 456],
  'urban-planning-for-students' => ['Urban planning for students', 'modern', '*mixed-use-building', 'tower-crane'],
  'explore-your-town-scavenger-hunt' => ['Explore your town: a scavenger hunt', 'modern', 'people-6', '*clock-tower', 'people-3'],
  'design-a-city-project' => ['Design a city project', 'city', 'riverside'],
  'city-builder-challenges' => ['16 city building challenges', 'city', 'palm-bend'],
  'engineers-week-activities' => ['Engineers Week: five days', 'picture', 'eweek/bridge.svg', 640, 456],
  'fantasy-city-worldbuilding' => ['How to design a fantasy city', 'city', 'fern-hollow'],
  'discussion-questions-what-makes-a-good-city' => ['What makes a good place to live?', 'ask', 'modern/people-5', 'roman/people-5', 'modern/people-3'],
  'free-images-for-classroom' => ['Free images for the classroom', 'frames', 'egypt/pharaohs-palace', 'roman/amphitheater', 'green/blossom-tree'],
  'how-were-the-pyramids-built' => ['How were the pyramids built?', 'egypt', '*pyramid', 'stone-sledge'],
  'daily-life-in-ancient-egypt' => ['Daily life in ancient Egypt', 'egypt', 'people-1', '*village-house', 'people-3'],
  'ancient-egypt-prices' => ['What did things cost in ancient Egypt?', 'egypt', 'people-2', '*market', 'people-5'],
  'daily-life-in-ancient-rome' => ['Daily life in ancient Rome', 'roman', 'people-5', '*apartment-block', 'people-3'],
  'how-did-roman-aqueducts-work' => ['How did Roman aqueducts work?', 'picture', 'aqueduct/arches-480.webp', 480, 294],
  'roman-engineering-lesson' => ['Roman engineering: arches, roads and domes', 'roman', 'triumphal-arch', '*pantheon'],
  'build-a-roman-aqueduct' => ['Build a Roman aqueduct', 'picture', 'aqueduct/model.svg', 640, 456],
  'ancient-rome-vs-modern-cities' => ['Ancient Rome vs modern cities', 'two', 'roman/forum', 'modern/skyscraper'],
  'how-did-castles-work' => ['How did castles work?', 'medieval', '*royal-castle', 'people-2'],
  'daily-life-in-a-medieval-town' => ['Daily life in the Middle Ages', 'medieval', 'people-1', '*bakery', 'people-3'],
  'medieval-market-day-lesson' => ['Medieval market day', 'medieval', '*market-hall', 'donkey-cart'],
  'biomimicry-examples-for-students' => ['20 biomimicry examples', 'nature', 'kingfisher'],
  'sustainable-city-project-ideas' => ['Sustainable city project ideas', 'green', '*modern/community-garden', 'people-5'],
  'solarpunk-explained' => ['What is solarpunk?', 'green', '*tree-tower-home', 'future/greenhouse-dome'],
  'how-could-humans-live-on-mars' => ['How could humans live on Mars?', 'future', '*greenhouse-dome', 'people-1'],
  'design-a-mars-colony-project' => ['Design a Mars colony', 'city', 'red-valley'],
  'life-on-the-space-station' => ['Life on the Space Station', 'future', '*launch-pad', 'people-2'],
  'story-of-jesus-bible-lesson' => ['The story of Jesus for kids', 'heaven', '*tree-of-life', 'people-3'],
];

// How wide the pictures on a card are (phones, then the rest), so phones load the small sizes.
const CARD_MAIN = '(max-width: 640px) 80px, 104px';
const CARD_SIDE = '(max-width: 640px) 56px, 70px';
// The picture of a card (.la in site.css): decoration, so it has no words for screen readers.
function card_art($kind, ...$pics) {
  global $WORLDS;
  $one = function ($p, $w, $sizes) {
    [$pw, $name] = str_contains($p, '/') ? explode('/', $p) : [$w, $p];
    return img($pw, $name, '', $sizes, 'loading="lazy"');
  };
  if (isset($WORLDS[$kind])) {
    $out = '';
    foreach ($pics as $p) {
      $main = $p[0] === '*';
      $out .= '<span class="' . ($main ? 'la-m' : 'la-x') . '">' . $one(ltrim($p, '*'), $kind, $main ? CARD_MAIN : CARD_SIDE) . '</span>';
    }
    return '<span class="la world-' . $kind . '">' . $out . '</span>';
  }
  if ($kind === 'two') return '<span class="la la-two">' . implode('', array_map(fn($p) => card_art(strtok($p, '/'), '*' . $p), $pics)) . '</span>';
  if ($kind === 'city') return '<span class="la la-pic"><img src="/assets/cities/' . $pics[0] . '-480.webp" width="480" height="270" alt="" decoding="async" loading="lazy"></span>';
  if ($kind === 'picture') return '<span class="la la-pic"><img src="/assets/' . $pics[0] . '" width="' . $pics[1] . '" height="' . $pics[2] . '" alt="" decoding="async" loading="lazy"></span>';
  if ($kind === 'nature') return '<span class="la la-nature">' . nature_img($pics[0]) . '</span>';
  return '<span class="la la-' . $kind . '">' . implode('', array_map(fn($p) => $one($p, '', CARD_SIDE), $pics)) . '</span>';
}
// A card with a picture: address, a word on the picture, title, one or two short facts.
function pic_card($href, $kind, $title, $facts, $art) {
  return '<li class="lc"><a href="' . $href . '">' . $art . '<span class="lc-text"><span class="lc-kind">' . h($kind) . '</span><span class="guide-title">' . h($title) . '</span>'
    . '<span class="lc-facts">' . implode('', array_map(fn($f) => '<span>' . h($f) . '</span>', $facts)) . '</span></span></a></li>';
}
function lesson_facts($slug) {
  global $TEACH;
  $t = $TEACH[$slug];
  return [str_starts_with($t['grades'], 'Teachers') ? str_replace(', ', ', grades ', $t['grades']) : 'Grades ' . $t['grades'], $t['time']];
}
function lesson_card($slug) {
  global $TEACH;
  [$short, $kind] = LESSON_CARDS[$slug];
  return pic_card("/teachers/$slug/", $TEACH[$slug]['kind'], $short, lesson_facts($slug), card_art($kind, ...array_slice(LESSON_CARDS[$slug], 2)));
}

function story_card() {   // the Heavenly City's story page, which goes with the Bible lesson
  global $WORLD_DATA;
  $parts = count(array_filter($WORLD_DATA['heaven']['pages'], fn($r) => isset($r['part'])));
  return pic_card('/worlds/heaven/story/', 'Story', 'Read the story of Jesus', ['All ages', "$parts parts"], card_art('heaven', '*pearl-gate'));
}
// The picture of a tour's card: its first stop, and its guide waving.
function tour_art($t) {
  $stops = array_filter(array_column($t['stops'], 0), fn($p) => !in_array($p, NOT_PIECES));   // no flat street picture
  return '<span class="la la-tour world-' . $t['world'] . '"><span class="la-m">' . img($t['world'], basename(reset($stops)), '', CARD_MAIN, 'loading="lazy"') . '</span><span class="la-g">' . person_img($t['world'], $t['guide'], '(max-width: 640px) 77px, 95px') . '</span></span>';
}
// The cards of a topic: the guided tour of its world, its lessons and what else there is to do. Each guide shows them too.
function unit_cards($id) {
  global $TOURS;
  $w = TEACH_UNITS[$id][2];
  $cards = [];
  foreach ($TOURS as $s => $t) if ($t['world'] === $w)
    $cards[$s] = pic_card("/tours/$s/", 'Guided tour', $t['h1'], ['Grades ' . $t['grades'], count($t['stops']) . ' stops, ' . $t['time']], tour_art($t));
  foreach (TEACH_UNITS[$id][4] as $s) $cards[$s] = lesson_card($s);
  if ($id === 'design') $cards['builder'] = pic_card('/play/city-builder/', 'Game', 'Build your own city', ['10 needs to meet', 'Seven worlds to mix'], card_art('city', 'aurelia'));
  if ($id === 'jesus') {
    $cards['story'] = story_card();
    $cards['sister'] = pic_card(SISTER_URL . 'lessons/', 'Our sister site', 'Bible lessons in order', ['Ages 5 to 12', 'Every Stone Speaks'], '<span class="la la-logo world-heaven"><img src="/assets/brand/every-stone-speaks-320.webp" width="320" height="273" alt="" decoding="async" loading="lazy"></span>');
  }
  return $cards;
}
// The way to a topic's unit study: a wide band on the Teachers and homeschool pages, a card under the guides.
function unit_band($id) {
  [$to, $name, $chapter, $pic, $try] = UNIT_STUDIES[$id];
  $w = TEACH_UNITS[$id][2];
  $fan = '';
  foreach (['plan', 'try', 'mine'] as $s) if (is_file(PUB . "/assets/units/$id-$s.webp")) $fan .= '<img src="/assets/units/' . "$id-$s" . '.webp" width="408" height="528" alt="" decoding="async" loading="lazy">';   // tools/make-classroom-pictures.sh units
  return '<a class="ub world-' . $w . '" href="' . $to . '"><span class="ub-pic">' . story_img($w, $chapter, $pic, '', '(max-width: 640px) 170px, 230px', 'loading="lazy"') . '</span>'
    . '<span class="ub-text"><b>' . h($name) . '</b><span>Five days, with ' . $try . ' and pages to print.</span></span><span class="ub-fan">' . $fan . '</span><span class="btn">Open it</span></a>';
}
function unit_card($id) {
  [$to, $name, $chapter, $pic] = UNIT_STUDIES[$id];
  return pic_card($to, 'Unit study', $name, ['Grades 3-8', '5 days'], '<span class="la la-pic">' . story_img(TEACH_UNITS[$id][2], $chapter, $pic, '', '(max-width: 640px) 160px, 280px', 'loading="lazy"') . '</span>');
}

// Every guide must be in exactly one topic and one group, and have a card.
$unitOf = [];
foreach (TEACH_UNITS as $id => $u) foreach ($u[4] as $slug) $unitOf[$slug][] = $id;
$grouped = array_merge(...array_map(fn($g) => $g[1], TEACH_GROUPS));
foreach (array_keys($TEACH) as $slug) {
  if (!in_array($slug, $grouped)) fwrite(STDERR, "teacher guide not in a group: $slug\n");
  if (count($unitOf[$slug] ?? []) !== 1) exit("build: $slug must be in exactly one topic of TEACH_UNITS (teachpages.php)\n");
  if (!isset(LESSON_CARDS[$slug])) exit("build: give $slug a card in LESSON_CARDS (teachpages.php)\n");
}

// ---------- One page per guide ----------
// The time a guide takes, for search engines, as an ISO 8601 duration: the shortest time it says (a class period
// counted as 45 minutes). Times it cannot read are left out.
function iso_time($t) {
  if (preg_match('/^(\d+)-minute read$/', $t, $m)) return 'PT' . $m[1] . 'M';
  if (preg_match('/^(\d+)(?: to \d+)? class periods?$/', $t, $m)) { $min = 45 * $m[1]; return 'PT' . ($min >= 60 ? intdiv($min, 60) . 'H' . ($min % 60 ? $min % 60 . 'M' : '') : $min . 'M'); }
  if (preg_match('/^(\d+)(?: to \d+)? weeks?$/', $t, $m)) return 'P' . $m[1] . 'W';
  return null;
}
// Online activities that go with a guide: [link, name, one line].
const TEACH_PLAY = [
  'urban-planning-for-students' => ['/play/city-builder/#challenge=walking-city', 'Plan a walking city', 'Put food, learning and nature close to every home. The map shows which homes are too far away.'],
  'sustainable-city-project-ideas' => ['/play/city-builder/#challenge=no-cars', 'Build a city without cars', 'No roads and no vehicles. Can your city still meet all ten needs?'],
  'design-a-mars-colony-project' => ['/play/city-builder/#challenge=mars-base', 'Build a base on Mars', 'Use only Robotic Future pieces and meet all ten needs of a city.'],
  'fantasy-city-worldbuilding' => ['/play/city-builder/', 'Build your own city', 'Lay out a green city, or mix all seven worlds into a new one.'],
  'how-did-castles-work' => ['/play/city-builder/#challenge=castle-town', 'Build a castle town', 'Use only Medieval Kingdom pieces and meet all ten needs of a city.'],
  'daily-life-in-ancient-rome' => ['/play/city-builder/#challenge=roman-town', 'Build a Roman town', 'Use only pieces from Ancient Rome and meet all ten needs of a city.'],
  'daily-life-in-ancient-egypt' => ['/play/city-builder/#challenge=nile-town', 'Build a town on the Nile', 'Use only Ancient Egypt pieces and meet all ten needs of a city.'],
  'how-did-roman-aqueducts-work' => ['/play/aqueduct/', 'Build an aqueduct', 'Draw the channel over valleys and through hills. Will the water arrive?'],
  'how-do-cities-get-clean-water' => ['/play/clean-water/', 'Clean the water', 'Put the machines in the right order and turn brown river water into tap water.'],
  'build-a-roman-aqueduct' => ['/play/aqueduct/', 'Build one on the screen first', 'Eight lands that show what a good slope does.'],
  'medieval-market-day-lesson' => ['/tours/medieval-market-town/', 'A medieval market town', 'A guided tour of the town, with a question at every stop, to start the lesson.'],
  'ancient-rome-vs-modern-cities' => ['/play/quiz/', 'City quiz', 'The "Same job, different world" quiz matches Roman buildings with modern ones.'],
  'discussion-questions-what-makes-a-good-city' => ['/play/city-builder/', 'Build your own city', 'Build a city first, then use these questions to talk about it.'],
];
// Printables that go with a guide (build/classroom.php makes them, and each one links back to its guides).
const EGYPT_SHEETS = ['egypt-vocabulary', 'egypt-word-search'];
const ROMAN_SHEETS = ['roman-vocabulary', 'roman-word-search'];
const MEDIEVAL_SHEETS = ['medieval-vocabulary', 'medieval-word-search'];
const MODERN_SHEETS = ['modern-vocabulary', 'modern-word-search'];
const GREEN_SHEETS = ['green-vocabulary', 'green-word-search'];
const FUTURE_SHEETS = ['future-vocabulary', 'future-word-search'];
const GUIDE_SHEETS = [
  'design-a-city-project' => ['plan-a-city', 'city-project-cards', 'city-project-rubric', 'city-needs-poster'],
  'city-builder-challenges' => ['city-builder-challenge-cards', 'plan-a-city', 'city-needs-poster'],
  'engineers-week-activities' => ['engineers-log', 'draw-an-aqueduct', 'water-treatment-steps', 'plan-a-city'],
  'build-a-roman-aqueduct' => ['aqueduct-model-test', 'draw-an-aqueduct', 'aqueduct-parts'], 'roman-engineering-lesson' => [...ROMAN_SHEETS, 'draw-an-aqueduct'], 'daily-life-in-ancient-rome' => [...ROMAN_SHEETS, 'roman-mosaic-template', 'mosaic-symmetry'], 'how-did-roman-aqueducts-work' => ['aqueduct-parts', 'draw-an-aqueduct', 'roman-vocabulary'],
  'ancient-rome-vs-modern-cities' => ['rome-and-today-matching', 'compare-four-cities-chart'],
  'how-were-the-pyramids-built' => EGYPT_SHEETS, 'daily-life-in-ancient-egypt' => [...EGYPT_SHEETS, 'hieroglyph-alphabet', 'egyptian-numbers'], 'ancient-egypt-prices' => ['egyptian-numbers', 'egypt-vocabulary'],
  'medieval-market-day-lesson' => MEDIEVAL_SHEETS, 'how-did-castles-work' => [...MEDIEVAL_SHEETS, 'coat-of-arms-template', 'read-a-coat-of-arms'], 'daily-life-in-a-medieval-town' => [...MEDIEVAL_SHEETS, 'personal-coat-of-arms', 'coat-of-arms-template'],
  'how-local-government-works' => MODERN_SHEETS, 'how-do-cities-get-clean-water' => ['clean-water-diagram', 'water-treatment-steps', 'water-filter-experiment'],
  'what-does-a-city-need' => ['city-needs-matching', 'city-needs-poster', 'plan-a-city'],   // shown as cards on the page itself
  'urban-planning-for-students' => ['plan-a-city', 'city-project-cards', 'city-needs-poster'],
  'explore-your-town-scavenger-hunt' => ['city-needs-poster', 'modern-word-search'],
  'sustainable-city-project-ideas' => ['plan-a-city', 'city-project-cards', 'city-project-rubric'],
  'biomimicry-examples-for-students' => ['biomimicry-matching', 'biomimicry-design-sheet', ...GREEN_SHEETS], 'solarpunk-explained' => GREEN_SHEETS,
  'design-a-mars-colony-project' => ['plan-a-city', 'future-vocabulary', 'earth-and-mars-matching'],
  'how-could-humans-live-on-mars' => ['future-vocabulary', 'future-word-search', 'earth-and-mars-matching'], 'life-on-the-space-station' => FUTURE_SHEETS,
  'story-of-jesus-bible-lesson' => ['heaven-vocabulary', 'heaven-word-search'],
  'fantasy-city-worldbuilding' => ['plan-a-city'],
  'discussion-questions-what-makes-a-good-city' => ['city-needs-poster', 'compare-four-cities-chart'],
];
function sheet_label($slug) {
  global $WORLDS;
  static $names = ['plan-a-city' => 'Plan a city', 'city-project-cards' => 'Job and surprise cards', 'city-project-rubric' => 'Project rubric', 'city-needs-matching' => 'Match the city needs', 'city-needs-poster' => 'City needs poster',
    'rome-and-today-matching' => 'Rome and today matching', 'earth-and-mars-matching' => 'Earth and Mars matching', 'compare-four-cities-chart' => 'Compare seven cities',
    'city-builder-challenge-cards' => 'Challenge cards', 'engineers-log' => 'Engineer\'s log', 'biomimicry-matching' => 'Nature and inventions', 'biomimicry-design-sheet' => 'Design it like nature',
    'hieroglyph-alphabet' => 'Hieroglyph alphabet', 'egyptian-numbers' => 'Egyptian numbers',
    'coat-of-arms-template' => 'Coat of arms template', 'personal-coat-of-arms' => 'Personal coat of arms', 'read-a-coat-of-arms' => 'Read a coat of arms',
    'aqueduct-parts' => 'Label an aqueduct', 'draw-an-aqueduct' => 'Draw an aqueduct', 'aqueduct-model-test' => 'Aqueduct model test',
    'clean-water-diagram' => 'Label the clean water', 'water-treatment-steps' => 'Water treatment steps', 'water-filter-experiment' => 'Water filter experiment',
    'roman-mosaic-template' => 'Roman mosaic to color', 'blank-mosaic-template' => 'Blank mosaic template', 'mosaic-symmetry' => 'Finish the mosaic'];
  return $names[$slug] ?? $WORLDS[strtok($slug, '-')]['name'] . (str_ends_with($slug, '-vocabulary') ? ' vocabulary' : ' word search');
}
// A small picture of a printable, the way it comes out of the printer (tools/make-classroom-pictures.sh makes them).
function sheet_pic($slug) {
  if (!is_file(PUB . "/assets/sheets/$slug.webp")) { fwrite(STDERR, "no picture of the printable $slug: run tools/make-classroom-pictures.sh\n"); return ''; }
  return '<img class="sheet-pic" src="/assets/sheets/' . $slug . '.webp" width="408" height="528" alt="" decoding="async" loading="lazy">';
}
// The design a city project ($PROJECT_DAYS and $CITY_JOBS in teach.php). Like the need cards, no list items: Listen reads
// each sentence once.
function project_days() {
  global $PROJECT_DAYS;
  $out = '';
  foreach ($PROJECT_DAYS as $n => [$name, $what, $pic, $href, $label]) {
    [$w, $s] = explode('/', $pic);
    $out .= '<section class="day">' . img($w, $s, '', '96px', 'loading="lazy"') . '<div><h3><span class="tag">Day ' . ($n + 1) . '</span> ' . h($name) . '</h3><p>' . h($what) . '</p>'
      . ($href ? '<p class="day-link"><a href="' . $href . '">' . h($label) . '</a></p>' : '') . '</div></section>';
  }
  return '<div class="days">' . $out . '</div>';
}
function project_jobs() {
  global $CITY_JOBS;
  $out = '';
  foreach ($CITY_JOBS as [$name, $what, $ask, $pic]) {
    [$w, $s] = explode('/', $pic);
    $out .= '<section class="job">' . img($w, $s, '', '110px', 'loading="lazy"') . '<h3>' . h($name) . '</h3><p>' . h($what) . '</p><p class="job-ask">Asks: <q>' . h($ask) . '</q></p></section>';
  }
  return '<div class="jobs">' . $out . '</div>';
}
// The City Builder's challenges and example cities (cities.php). A challenge opens from its link; public/js/site.js shows
// the Copy link button where the browser can copy.
function challenge_cards($ids) {
  $out = '';
  foreach ($ids as $id) {
    [$name, $text, , $level, $ask] = CHALLENGES[$id];
    $link = '/play/city-builder/#challenge=' . $id;
    $out .= '<section class="day day-chal" id="' . $id . '">' . challenge_img($id) . '<div><h3><span class="tag">' . h($level) . '<i aria-hidden="true">' . str_repeat('★', CHALLENGE_STARS[$level]) . '</i></span> ' . h($name) . '</h3><p>' . h($text) . '</p><p class="job-ask">Talk about it: ' . h($ask) . '</p>'
      . '<p class="day-link chal-open"><a class="btn btn-sm" href="' . $link . '" aria-label="Open the challenge: ' . h($name) . '">Open</a> <button type="button" class="btn btn-sm btn-quiet" data-copy="' . h(url($link)) . '" aria-label="Copy the link to the challenge: ' . h($name) . '" hidden>Copy link</button></p></div></section>';
  }
  return '<div class="days days-chal" style="--n:' . (count($ids) % 3 ? 2 : 3) . '">' . $out . '</div>';
}
// The way to the class map (classmap.php), with its example class on the picture.
function class_band() {
  return '<a class="class-band" href="/teachers/class-map/"><img src="/assets/classmap/map-640.webp" srcset="/assets/classmap/map-640.webp 640w, /assets/classmap/map-1200.webp 1200w" sizes="(min-width: 800px) 640px, 92vw" width="1200" height="500" alt="" loading="lazy" decoding="async">'
    . '<span class="cb-text"><strong>Your whole class on one map</strong><span>Students copy the links of their cities. You paste them all, and every city gets its place.</span><span class="btn btn-sm">Open the class map</span></span></a>';
}
// One page of The City Unit, free for everyone: twelve surprises for a city that is finished (files from atlas-products city-unit/site.sh).
function surprise_buttons() {
  $out = '';
  foreach (['letter' => ['btn btn-sm', 'US Letter'], 'a4' => ['btn btn-sm btn-quiet', 'A4']] as $size => [$class, $paper]) {
    $f = "/assets/free/city-surprise-cards-$size.pdf";
    if (!is_file(PUB . $f)) { fwrite(STDERR, "public$f is missing (atlas-products: bash city-unit/site.sh)\n"); exit(1); }
    $out .= "<a class=\"$class\" href=\"$f\" download data-buy=\"free-surprise-cards-$size\">Download · $paper (" . number_format(filesize(PUB . $f) / 1048576, 1) . ' MB)</a> ';
  }
  return rtrim($out);
}
function surprise_band() {
  return '<div class="class-band surprise-band"><img src="/assets/shop/city-unit-surprise.webp" width="640" height="828" alt="A page of twelve cards to cut out: The river rises, The bridge is closed, Twenty new families and nine more." loading="lazy" decoding="async">'
    . '<span class="cb-text"><strong>Twelve surprise cards, free</strong><span>The river rises. The bridge is closed. A singer is coming, and thousands want to hear her. One page to print and cut apart.</span><span class="sb-go">' . surprise_buttons() . '</span></span></div>';
}
// The price list of The Market Without Money, free for everyone (files from atlas-products egypt-market/site.sh).
function egypt_prices_band() {
  $out = '';
  foreach (['letter' => ['btn btn-sm', 'US Letter'], 'a4' => ['btn btn-sm btn-quiet', 'A4']] as $size => [$class, $paper]) {
    $f = "/assets/free/egypt-prices-$size.pdf";
    if (!is_file(PUB . $f)) { fwrite(STDERR, "public$f is missing (atlas-products: bash egypt-market/site.sh)\n"); exit(1); }
    $out .= "<a class=\"$class\" href=\"$f\" download data-buy=\"free-egypt-prices-$size\">Download · $paper (" . number_format(filesize(PUB . $f) / 1048576, 1) . ' MB)</a> ';
  }
  return '<div class="class-band surprise-band"><img src="/assets/shop/egypt-market-prices.webp" width="640" height="828" alt="The price list: pictures of 13 goods in five rows, from bread for 1 deben to a pig for 5." loading="lazy" decoding="async">'
    . '<span class="cb-text"><strong>A price list for your wall, free</strong><span>13 things from an Egyptian market with pictures, in deben of copper. A check mark shows the prices that stand in the old notes. The others are our guess.</span><span class="sb-go">' . rtrim($out) . '</span></span></div>';
}
// $page: '' on the City Builder's own page.
function city_cards($page = '/play/city-builder/') {
  $out = '';
  foreach (EXAMPLE_CITIES as $slug => [$name, $kind, $line, $alt, $code])
    $out .= '<li class="place place-link"><a href="' . h("$page#city=$code") . '"><span class="place-art"><img src="/assets/cities/' . $slug . '-800.webp" srcset="/assets/cities/' . $slug . '-480.webp 480w, /assets/cities/' . $slug . '-800.webp 800w" sizes="(min-width: 700px) 360px, 90vw" width="800" height="450" alt="' . h($alt) . '" decoding="async" loading="lazy"></span>'
      . '<span class="tag">' . h($kind) . '</span><span class="place-name">' . h($name) . '</span><span class="what">' . h($line) . '</span></a></li>';
  return '<ul class="places places-3 trio cities">' . $out . '</ul>';
}
// The biomimicry examples ($NATURE and $NATURE_TESTS in teach.php). Each drawing comes as a pair, as the plant or animal
// alone ('a') and as the invention alone ('b'): public/assets/nature/, made by tools/nature-art.py.
function nature_img($name, $side = '', $alt = '', $lazy = true) {
  $file = '/assets/nature/' . $name . ($side ? "-$side" : '') . '.svg';
  if (!is_file(PUB . $file)) fwrite(STDERR, "no drawing $name: run tools/nature-art.py\n");
  return '<img src="' . $file . '" width="' . ($side ? 158 : 340) . '" height="120" alt="' . h($alt) . '" decoding="async"' . ($lazy ? ' loading="lazy"' : '') . '>';
}
function nature_tiles() {
  global $NATURE;
  $out = '';
  $n = 0;
  foreach ($NATURE as $group) foreach ($group as [$art, $nature])
    $out .= '<li><a href="#ex-' . $art . '"><picture><source media="(min-width: 761px)" srcset="/assets/nature/' . $art . '.svg" width="340" height="120">' . nature_img($art, 'a', '', false) . '</picture><span><b>' . ++$n . '</b> ' . h($nature) . '</span></a></li>';
  return '<ol class="nature-tiles">' . $out . '</ol>';
}
function nature_cards($group) {
  global $NATURE;
  $out = '';
  $n = 0;
  foreach ($NATURE as $id => $list) foreach ($list as [$art, $nature, $made, $does, $copied]) {
    $n++;
    if ($id === $group) $out .= '<section class="nature-card" id="ex-' . $art . '"><h3><b>' . $n . '</b> ' . h($nature) . ' <span class="to">to</span> ' . h($made) . '</h3>'
      . '<div>' . nature_img($art, 'a', $nature) . '<p>' . h($does) . '</p></div><div>' . nature_img($art, 'b', $made) . '<p>' . h($copied) . '</p></div></section>';
  }
  return '<div class="nature-cards">' . $out . '</div>';
}
function nature_tests() {
  global $NATURE_TESTS;
  $out = '';
  foreach ($NATURE_TESTS as $n => [$name, $art, $need, $do, $measure])
    $out .= '<section class="nature-test">' . nature_img($art, 'a') . '<div><h3><b>' . ($n + 1) . '</b> ' . h($name) . '</h3><p><strong>You need:</strong> ' . h($need) . '</p><p><strong>Do:</strong> ' . h($do) . '</p><p><strong>Measure:</strong> ' . h($measure) . '</p></div></section>';
  return '<div class="nature-cards">' . $out . '</div>';
}
// What a city needs ($CITY_NEEDS in teach.php): ten small pictures at the top of the guide, each a link to its need below.
function need_tiles() {
  global $CITY_NEEDS;
  $out = '';
  $n = 0;
  foreach ($CITY_NEEDS as $id => [, $short, , , $pic]) {
    [$w, $s] = explode('/', $pic);
    $out .= '<li><a href="#need-' . $id . '">' . img($w, $s, '', '96px') . '<span><b>' . ++$n . '</b> ' . h($short) . '</span></a></li>';
  }
  return '<ol class="need-tiles">' . $out . '</ol>';
}
// One card for each need: what it does, its buildings, and pictures of the same need long ago, today and in space.
// Its parts are not list items, so the Listen button reads each sentence once.
function need_cards() {
  global $CITY_NEEDS, $WORLD_DATA;
  $out = '';
  $n = 0;
  foreach ($CITY_NEEDS as $id => [$name, , $text, $buildings, , $eras]) {
    $pics = '';
    foreach (['Long ago', 'Today', 'In space'] as $i => $when) {
      [$key, $label] = explode('|', $eras[$i]) + [1 => ''];
      [$w, $s] = explode('/', $key);
      if (!isset($WORLD_DATA[$w]['pages'][$s])) { fwrite(STDERR, "unknown need picture $id: $key\n"); continue; }
      $label = $label ?: trim(preg_replace('/\s*\(.*?\)/', '', $WORLD_DATA[$w]['pages'][$s]['name']));
      $flat = in_array($key, NOT_PIECES) ? ' flat' : '';   // ground seen from above, laid down like the other pictures (site.css)
      $pics .= '<a class="world-' . $w . '" href="/worlds/' . $w . '/' . $s . '/"><span class="era">' . $when . '</span><span class="era-pic' . $flat . '">'
        . img($w, $s, art_alt($w, $s), '(min-width: 900px) 120px, 28vw', 'loading="lazy"') . '</span><span class="era-name">' . h($label) . '</span></a>';
    }
    $out .= '<section class="need-card" id="need-' . $id . '" aria-labelledby="need-' . $id . '-h"><div><h3 id="need-' . $id . '-h"><b>' . ++$n . '</b> ' . h($name) . '</h3><p>' . h($text) . '</p><p class="need-bld"><strong>Buildings:</strong> ' . h($buildings) . '</p></div><div class="eras">' . $pics . '</div></section>';
  }
  return '<div class="need-cards">' . $out . '</div>';
}
$slugsT = array_keys($TEACH);
foreach ($slugsT as $k => $slug) {
  $t = $TEACH[$slug];
  $body = '';
  // 'wide' => [function, address, name]: a big picture across the page, right under the quick answer.
  $toc = '<li><a href="#answer">Quick answer</a></li>' . (isset($t['wide']) ? '<li><a href="#' . $t['wide'][1] . '">' . h($t['wide'][2]) . '</a></li>' : '');
  foreach ($t['sections'] as $n => $sec) {
    $id = 's' . ($n + 1);
    $toc .= '<li><a href="#' . $id . '">' . h($sec[0]) . '</a></li>';
    $body .= '<section class="read" aria-labelledby="' . $id . '"><h2 id="' . $id . '">' . h($sec[0]) . '</h2>';
    foreach (array_slice($sec, 1) as $part) {
      if (isset($part['table'])) {
        // ['table' => [[head cells], [row cells], ...]]: the first row is the header, the first cell of a row its name.
        $rows = $part['table'] === 'city-rubric' ? [['Look at', ...RUBRIC_POINTS], ...$CITY_RUBRIC] : $part['table'];
        $head = array_shift($rows);
        $body .= '<div class="read-table-wrap"><table class="read-table"><thead><tr>' . implode('', array_map(fn($c) => '<th scope="col">' . h($c) . '</th>', $head)) . '</tr></thead><tbody>';
        foreach ($rows as $row) $body .= '<tr><th scope="row">' . h($row[0]) . '</th>' . implode('', array_map(fn($c) => '<td>' . h($c) . '</td>', array_slice($row, 1))) . '</tr>';
        $body .= '</tbody></table></div>';
      } elseif (isset($part['list'])) {
        $tag = empty($part['ordered']) ? 'ul' : 'ol';
        $body .= '<' . $tag . ' class="read-list">';
        foreach ($part['list'] as $li) $body .= '<li>' . h($li) . '</li>';
        $body .= '</' . $tag . '>';
      } elseif (isset($part['needs'])) {
        $body .= need_cards();
      } elseif (isset($part['days'])) {
        $body .= project_days();
      } elseif (isset($part['jobs'])) {
        $body .= project_jobs();
      } elseif (isset($part['challenges'])) {
        $body .= challenge_cards($part['challenges']);
      } elseif (isset($part['cities'])) {
        $body .= city_cards();
      } elseif (isset($part['nature'])) {
        $body .= nature_cards($part['nature']);
      } elseif (isset($part['tests'])) {
        $body .= nature_tests();
      } elseif (isset($part['draw'])) {
        $body .= $part['draw']();      // a row of pictures from a function (aqueduct.php)
      } elseif (isset($part['btn'])) {
        $body .= '<p class="read-btn"><a class="btn btn-quiet" href="' . $part['btn'][0] . '">' . h($part['btn'][1]) . '</a></p>';
      } elseif (isset($part['cards'])) {
        // ['cards' => [[link or '', kind, title, one line, picture: 'world/name', 'sheets/printable', 'cities/name' or
        // 'nature/drawing'], ...]]; 'keep' => true prints them too.
        $body .= '<ul class="places places-3 trio' . (empty($part['keep']) ? '' : ' keep') . '">';
        foreach ($part['cards'] as [$href, $tag, $title, $text, $pic]) {
          [$cw, $cs] = explode('/', $pic);
          $picH = match ($cw) {
            'sheets' => sheet_pic($cs),
            'nature' => nature_img($cs),
            'cities' => '<img src="/assets/cities/' . $cs . '-800.webp" width="800" height="450" alt="" decoding="async" loading="lazy">',
            default => img($cw, $cs, '', '90px', 'loading="lazy"'),
          };
          [$open, $close] = $href ? ['<a href="' . $href . '">', '</a>'] : ['<div class="place-plain">', '</div>'];
          $body .= '<li class="place place-link">' . $open . '<span class="place-art">' . $picH . '</span><span class="tag">' . h($tag) . '</span><span class="place-name">' . h($title) . '</span><span class="what">' . h($text) . '</span>' . $close . '</li>';
        }
        $body .= '</ul>';
      } else {
        foreach ($part as $para) $body .= '<p>' . h($para) . '</p>';
      }
    }
    $body .= '</section>';
  }
  $faq = '';
  $faqLd = [];
  foreach ($t['faq'] as [$q, $a]) {
    $faq .= '<div class="faq-item"><h3>' . h($q) . '</h3><p>' . h($a) . '</p></div>';
    $faqLd[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
  }
  $toc .= '<li><a href="#faq">Questions</a></li>' . ($t['links'] ? '<li><a href="#pages">Building pages to use</a></li>' : '') . ($t['sources'] ? '<li><a href="#sources">Sources</a></li>' : '');
  $cards = '';
  foreach ($t['links'] as $key) {
    [$w, $s] = explode('/', $key);
    if (!isset($WORLD_DATA[$w]['pages'][$s])) { fwrite(STDERR, "unknown teacher link $slug: $key\n"); continue; }
    $cards .= str_replace('<span class="place-name">', '<span class="tag">' . h($WORLDS[$w]['name']) . '</span><span class="place-name">', building_card($w, $s, '(min-width: 900px) 200px, 45vw'));
  }
  $pagesBox = $cards ? '<section class="read" id="pages" aria-labelledby="pages-h"><h2 id="pages-h">Building pages to use with this guide</h2><ul class="places places-3">' . $cards . '</ul></section>' : '';
  $srcs = '';
  foreach ($t['sources'] as $s) {
    if (!isset($TEACH_SOURCES[$s])) { fwrite(STDERR, "unknown teacher source $slug: $s\n"); continue; }
    $srcs .= '<li>' . h($TEACH_SOURCES[$s]) . '</li>';
  }
  $srcBox = $srcs ? '<section class="read sources-box" id="sources" aria-labelledby="src-h"><h2 id="src-h">Sources</h2><p>The facts in this guide are based on these sources:</p><ul class="sources">' . $srcs . '</ul></section>' : '';
  // What to do next: the tour and the unit study, then the cards that follow this one in its topic; three or four, with the next lessons of the
  // list where a topic has fewer.
  $unit = $unitOf[$slug][0];
  $topic = unit_cards($unit);
  $atHome = UNIT_STUDIES[$unit][0] ?? '/teachers/homeschool/';
  $at = array_search($slug, array_keys($topic));
  $next = (TEACH_UNITS[$unit][2] ? array_slice($topic, 0, 1) + ['unit' => unit_card($unit)] : []) + array_slice($topic, $at + 1) + array_slice($topic, 0, $at);
  for ($i = 1; count($next) < 3; $i++) $next += [$slugsT[($k + $i) % count($slugsT)] => lesson_card($slugsT[($k + $i) % count($slugsT)])];
  $next = array_slice($next, 0, 4);
  $rel = '<ul class="lcs" style="--n:' . count($next) . '">' . implode('', $next) . '</ul>';
  $h1 = h($t['h1']);
  $quick = h($t['quick']);
  $kind = h($t['kind']);
  $grades = h($t['grades']);
  $time = h($t['time']);
  $subjects = h($t['subjects']);
  $tiles = !empty($t['tiles']) ? need_tiles() : (!empty($t['natureTiles']) ? nature_tiles() : '');
  if (!empty($t['hero'])) {
    // A wide picture under the answer: [picture in /assets/cities/, alt text, caption, link, link text].
    [$pic, $alt, $cap, $href, $label] = $t['hero'];
    [$pw, $ph] = getimagesize(PUB . "/assets/cities/$pic-1600.webp") ?: [1600, 900];
    $tiles .= '<figure class="guide-hero"><a href="' . h($href) . '"><img src="/assets/cities/' . $pic . '-1600.webp" srcset="/assets/cities/' . $pic . '-800.webp 800w, /assets/cities/' . $pic . '-1600.webp 1600w" sizes="(min-width: 960px) 900px, 94vw" width="' . $pw . '" height="' . $ph . '" alt="' . h($alt) . '" fetchpriority="high"></a>'
      . '<figcaption>' . h($cap) . ' <a href="' . h($href) . '">' . h($label) . '</a></figcaption></figure>';
  }
  if (isset($t['wide'])) $tiles .= '</section>' . $t['wide'][0]() . '<section class="wrap guide-head guide-more">';
  $listen = isset($t['wide']) ? '#' . $t['wide'][1] . ' :is(h2, p:not(.pq-say), li), ' : '';
  $try = isset(TEACH_PLAY[$slug]) ? '<p class="try-it"><span class="badge badge-art">Try it online</span> <a href="' . TEACH_PLAY[$slug][0] . '">' . h(TEACH_PLAY[$slug][1]) . '</a>. ' . h(TEACH_PLAY[$slug][2]) . '</p>' : '';
  if (isset(GUIDE_SHEETS[$slug]) && empty($t['tiles'])) $try .= '<div class="try-it print-row"><span class="badge badge-art">Print it</span><ul>'
    . implode('', array_map(fn($s) => '<li><a href="/teachers/worksheets/' . $s . '/">' . sheet_pic($s) . '<span>' . h(sheet_label($s)) . '</span></a></li>', GUIDE_SHEETS[$slug])) . '</ul></div>';
  // A guide that pairs with another guide: 'next' => [link, badge, link text, rest of the line].
  if (!empty($t['next'])) $try .= '<p class="try-it"><span class="badge badge-art">' . h($t['next'][1]) . '</span> <a href="' . $t['next'][0] . '">' . h($t['next'][2]) . '</a> ' . h($t['next'][3]) . '</p>';
  if (!empty($t['sister'])) $try .= '<p class="try-it"><span class="badge badge-belief">More Bible lessons</span> <a href="' . SISTER_URL . '">Every Stone Speaks</a>, our sister site: ' . h($t['sister']) . '</p>';
  $gc = classroom_line("/teachers/$slug/");
  page("/teachers/$slug/", [
    'title' => $t['title'],
    'desc' => h($t['desc']),
    'class' => 'teachers guide',
    'og' => $t['og'] ?? null,         // a share picture of its own (public/assets/og/); without one, page() takes a building's
    'ogAlt' => $t['ogAlt'] ?? null,
    'css' => $t['css'] ?? [],
    'js' => $t['js'] ?? [],
    'body' => <<<HTML
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/teachers/">Teachers &amp; Homeschool</a></li><li aria-current="page">{$h1}</li></ol></nav>
</div>
<section class="wrap guide-head">
  <p class="tag">{$kind}</p>
  <h1>{$h1}</h1>
  <dl class="facts guide-meta"><div><dt>Grades</dt><dd>{$grades}</dd></div><div><dt>Time</dt><dd>{$time}</dd></div><div><dt>Subjects</dt><dd>{$subjects}</dd></div></dl>
  <div class="quick-answer" id="answer"><h2>Quick answer</h2><p>{$quick}</p></div>
  {$tiles}
  {$try}
  {$gc}<p class="share-note">Free to print and share for teaching, in a classroom or a <a href="{$atHome}">homeschool</a>. Please credit The Atlas of Cities.</p>
</section>
<div class="wrap b-layout">
  <aside class="b-toc" aria-label="On this page"><p class="toc-h">On this page</p><ol>{$toc}</ol><p><button type="button" class="btn btn-quiet btn-sm" data-listen="h1, #answer p, {$listen}.b-body > .read:not(#pages):not(.sources-box) h2, .b-body > .read:not(#pages):not(.sources-box) h3, .b-body > .read:not(#pages):not(.sources-box) p:not(.day-link, .read-btn), .b-body > .read:not(#pages):not(.sources-box) li:not(.place)" hidden aria-pressed="false">Listen</button> <button type="button" class="btn btn-quiet btn-sm js-print">Print this page</button></p></aside>
  <article class="b-body">
    {$body}
    <section class="read" id="faq" aria-labelledby="faq-h"><h2 id="faq-h">Questions students and teachers ask</h2>{$faq}</section>
    {$pagesBox}
    {$srcBox}
  </article>
</div>
<section class="wrap section" aria-labelledby="more-h">
  <h2 id="more-h">More for your classroom</h2>
  {$rel}
  <p><a class="btn btn-quiet" href="/teachers/">All teacher guides</a></p>
</section>
HTML,
    'ld' => [
      crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/'], [$t['h1'], "/teachers/$slug/"]]),
      ['@context' => 'https://schema.org', '@type' => 'LearningResource', 'name' => $t['h1'], 'description' => $t['desc'], 'url' => url("/teachers/$slug/"),
        'inLanguage' => 'en', 'learningResourceType' => $t['kind'], 'educationalLevel' => 'Grades ' . $t['grades'],
        'about' => $t['subjects'], 'isAccessibleForFree' => true, 'dateModified' => LASTMOD,
        'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => ['teacher', 'parent', 'student']],
        'publisher' => ['@type' => 'Organization', 'name' => SITE_NAME, 'url' => url('/')]] + (iso_time($t['time']) ? ['timeRequired' => iso_time($t['time'])] : []),
      ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqLd],
    ],
  ]);
}

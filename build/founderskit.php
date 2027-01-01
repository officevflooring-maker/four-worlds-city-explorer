<?php
// ---------- The City Founder's Kit: a visitor's own City Builder city, made into things to print ----------
// Sold at /founders-kit/ (its page is at the end of this file). The kit's pages are drawn in the buyer's browser from the
// city itself: public/js/founderskit.js has the pages, public/js/citypaint.js paints the city, and the buyer's download page
// (/dl/TOKEN/, src/worker.js) adds the part that makes the PDF. That part isn't in this repo: it is in atlas-products
// (founders-kit/maker.js) and in the FILES store, so only buyers get it.
// This file writes public/assets/founders-kit/city.json: every piece of the City Builder, what is true about each place
// (from the world files, nothing new), and the words of the newspaper. Rules for the words: true or clearly a joke, and no
// jokes, money or made-up news in a city that is mostly the Heavenly City (founderskit.js leaves those pages out).

// The places that stand for a city, on its seal and its money: the first one of these that the city has. The rest follow
// in the order of the world files.
const KIT_LANDMARKS = [
  'kroyal-castle', 'gpyramid', 'ramphitheater', 'mcapitol', 'eforest-palace', 'rpantheon', 'mtown-hall', 'flaunch-pad', 'gsphinx', 'egreat-tree-hall',
  'rimperial-palace', 'gpharaohs-palace', 'etreetop-village', 'kabbey', 'mscience-center', 'rtemple', 'gtemple-gateway', 'mlighthouse', 'rlighthouse', 'kwindmill',
  'fcivic-dome', 'fgreenhouse-dome', 'fspaceport', 'raqueduct', 'kgreat-hall', 'kuniversity', 'ggreat-library', 'ghall-of-columns', 'rforum', 'rcircus',
  'mclock-tower', 'kbell-tower', 'mstadium', 'mskyscraper', 'mplace-of-worship', 'kchapel', 'eopen-air-theater', 'ewaterfall-tower', 'espire-house', 'edomed-observatory',
  'hpalace-of-light', 'htree-of-life', 'hpearl-gate', 'hfountain-of-life', 'hhouse-of-many-rooms', 'mpublic-library', 'mschool', 'mplayground', 'rpublic-baths', 'rlibrary',
];

// "Help wanted" in the newspaper: [job, what it takes].
const KIT_JOBS = [
  'gscribe-school' => ['Scribe', 'Must write neatly, and fast.'],
  'ggranary' => ['Grain counter', 'Must not lose count after a thousand.'],
  'gboat-workshop' => ['Boat builder', 'Must like wood shavings in your hair.'],
  'gmarket' => ['Fruit seller', 'Must have a loud, friendly voice.'],
  'ggreat-library' => ['Librarian', 'Must be careful with old scrolls.'],
  'gpalm-grove' => ['Date picker', 'Must be good at climbing.'],
  'gwatchtower' => ['Night guard', 'Must stay awake until sunrise.'],
  'gpyramid' => ['Stone mover', 'Must bring friends. Many friends.'],
  'garchery-range' => ['Archery teacher', 'Must have a steady hand.'],
  'gcaravan-camp' => ['Camel guide', 'Must be patient. The camels are not.'],
  'gfeast-hall' => ['Musician', 'Must know more than one song.'],
  'glotus-garden' => ['Gardener', 'Must not mind wet feet.'],
  'rpublic-baths' => ['Fire keeper', 'Keeps the hot room hot. Must not mind the heat.'],
  'ramphitheater' => ['Trumpet player', 'Must be loud.'],
  'raqueduct' => ['Water engineer', 'Must walk the whole channel and find every leak.'],
  'rschool' => ['Teacher', 'Must know the answer, or how to find it.'],
  'rlibrary' => ['Librarian', 'Must be careful with scrolls.'],
  'rstreet-food' => ['Cook', 'Must be fast at noon.'],
  'rshop' => ['Shopkeeper', 'Must remember every neighbor\'s name.'],
  'rinn' => ['Innkeeper', 'Must keep a light on for late travelers.'],
  'rolive-grove' => ['Olive picker', 'Must bring a long stick.'],
  'rlighthouse' => ['Lighthouse keeper', 'Must stay awake.'],
  'rcrane' => ['Crane walker', 'Must like walking inside a wheel.'],
  'rcircus' => ['Chariot driver', 'Must know left from right.'],
  'rwarehouse' => ['Porter', 'Must be strong, and good at stacking.'],
  'rfarmhouse' => ['Farmhand', 'Must like early mornings.'],
  'kbakery' => ['Baker', 'Must get up before the sun.'],
  'kblacksmith' => ['Blacksmith\'s helper', 'Must not mind sparks.'],
  'kwindmill' => ['Miller', 'Must watch the wind.'],
  'kroyal-castle' => ['Gate guard', 'Must know how a drawbridge works.'],
  'kscriptorium' => ['Book copier', 'Must write in straight lines.'],
  'kbell-tower' => ['Bell ringer', 'Must be on time.'],
  'korchard' => ['Apple picker', 'Must not eat them all.'],
  'kshepherds-cottage' => ['Shepherd', 'Must count sheep without falling asleep.'],
  'kmarket-hall' => ['Cheese seller', 'Must let people taste first.'],
  'kvillage-school' => ['Teacher', 'Must know the answer, or how to find it.'],
  'kherb-garden' => ['Herb gardener', 'Must know mint from sage.'],
  'kvillage-well' => ['Bucket mender', 'Must check the rope every morning.'],
  'kuniversity' => ['Professor', 'Must like long questions.'],
  'kfarmstead' => ['Farmhand', 'Must like early mornings.'],
  'kkitchen' => ['Cook', 'Must taste everything twice.'],
  'mtown-hall' => ['Mayor', 'Must be a good listener.'],
  'mschool' => ['Teacher', 'Must know the answer, or how to find it.'],
  'mpublic-library' => ['Librarian', 'Must love stories and quiet.'],
  'mcorner-store' => ['Shopkeeper', 'Must remember every neighbor\'s name.'],
  'mhealth-clinic' => ['Nurse', 'Must have warm hands.'],
  'mlighthouse' => ['Lighthouse keeper', 'Must stay awake.'],
  'mcommunity-garden' => ['Gardener', 'Must not mind mud.'],
  'mfire-lookout' => ['Fire lookout', 'Must have sharp eyes.'],
  'msports-field' => ['Coach', 'Must own a whistle.'],
  'mstadium' => ['Grass cutter', 'Must mow in straight lines.'],
  'mscience-center' => ['Star watcher', 'Must like late nights.'],
  'mplayground' => ['Slide tester', 'Must know how to have fun.'],
  'mplace-of-worship' => ['Bell ringer', 'Must be early on Sundays.'],
  'mskyscraper' => ['Window washer', 'Must not be afraid of heights.'],
  'mtower-crane' => ['Crane driver', 'Must like a good view.'],
  'mwarehouse' => ['Packer', 'Must be good at puzzles.'],
  'mclock-tower' => ['Clock keeper', 'Must be on time.'],
  'mpark-pond' => ['Park keeper', 'Must be polite to ducks.'],
  'mrecreation-center' => ['Swimming teacher', 'Must not mind getting wet.'],
  'moffice-building' => ['Elevator fixer', 'Must like going up and down.'],
  'etree-library' => ['Seed keeper', 'Must label everything.'],
  'etreehouse-school' => ['Forest teacher', 'Must have good boots.'],
  'ecanopy-market' => ['Berry seller', 'Must leave some to sell.'],
  'ewoodworking-workshop' => ['Toy mender', 'Must be patient with small parts.'],
  'eflower-meadow' => ['Bee watcher', 'Must sit very still.'],
  'egreen-roof-cottage' => ['Roof gardener', 'Must be friends with ladders.'],
  'edomed-observatory' => ['Star watcher', 'Must like late nights.'],
  'eweather-tower' => ['Weather watcher', 'Must look up often.'],
  'emarket-hall' => ['Pumpkin weigher', 'Must be strong.'],
  'fgreenhouse-dome' => ['Space gardener', 'Must be kind to tomatoes.'],
  'findoor-farm' => ['Lettuce grower', 'Must be tidy. The rows are very straight.'],
  'fice-mine' => ['Ice digger', 'Must bring warm gloves.'],
  'frobotics-factory' => ['Robot teacher', 'Must give clear instructions.'],
  'fmission-control' => ['Countdown caller', 'Must count backward from ten.'],
  'fmedical-bay' => ['Doctor', 'Must have warm hands.'],
  'fradio-telescope' => ['Listener', 'Must hear very quiet things.'],
  'frover-track' => ['Rover driver', 'Must not be in a hurry.'],
  'foxygen-factory' => ['Air checker', 'Must take deep breaths.'],
  'fwater-recycler' => ['Water tester', 'Must use every drop twice.'],
];

// "Letters to the founder": one for a need the city doesn't meet yet, and one that says thank you: [letter, signed].
const KIT_LETTERS = [
  'water'  => [['My flowers are thirsty, and so is my cat. Where can we get water?', 'The neighbor with the watering can'], ['The water is close by and clear. My flowers say thank you, and so does my cat.', 'The neighbor with the watering can']],
  'homes'  => [['I love this city, but I have nowhere to sleep. Could you build some homes?', 'A visitor with a suitcase'], ['We moved in on Monday. From the window I can see half the city.', 'The new family']],
  'food'   => [['My stomach is louder than the street. Where can we buy bread?', 'A hungry neighbor'], ['I followed the smell of dinner all the way across town. Thank you for a place to eat.', 'A hungry neighbor']],
  'health' => [['I scraped my knee, and nobody here has a bandage. Could we have a doctor?', 'A neighbor with a sore knee'], ['My knee is better. Thank you for giving the city a place to stay well.', 'A neighbor who can run again']],
  'learn'  => [['My children ask a hundred questions a day, and I have run out of answers. Could we have a school or a library?', 'A tired mother'], ['My children asked a hundred questions today, and somebody else had the answers.', 'A thankful mother']],
  'lead'   => [['Two of us want the same corner for our shops. Who decides?', 'Two shopkeepers'], ['There was a meeting, and everybody got a turn to speak. That is a good way to run a city.', 'The neighbor in the front row']],
  'meet'   => [['I know everybody\'s roof but nobody\'s name. Could we have a place to meet?', 'The neighbor on the corner'], ['I sat on the square for one hour and made three friends.', 'The neighbor on the corner']],
  'work'   => [['I can bake, build and count. Where can I work?', 'Ready on Monday'], ['I start my new job tomorrow. I have already ironed my shirt.', 'Ready on Monday']],
  'safety' => [['Who comes when there is a fire? I would sleep better if I knew.', 'Awake at midnight'], ['Somebody keeps watch at night, so I slept until the birds woke me.', 'Not awake at midnight']],
  'nature' => [['The birds have nowhere to sit. Could we plant a tree?', 'A friend of the birds'], ['I sat under a tree today and read half a book. Please keep planting.', 'A friend of the birds']],
];

// The newspaper of each world: its name, its weather, and one true thing about how news traveled there. The money of each world: its
// name for one and for more, and one true line for the back of the page.
const KIT_WORLDS = [
  'egypt'    => ['paper' => 'Scroll', 'weather' => 'Hot and dry. It is cooler by the water.', 'news' => 'In ancient Egypt, scribes wrote on papyrus, made from a plant that grows by the Nile.', 'coin' => ['deben', 'deben'], 'money' => 'Egypt had no coins for most of its history. A deben was a weight, and people counted prices in it.', 'ink' => '#5b3a10', 'accent' => '#b8791c', 'soft' => '#fbf2de', 'deep' => '#1c6f74'],
  'roman'    => ['paper' => 'Herald', 'weather' => 'Warm and clear. A good day for a walk.', 'news' => 'Romans could read the day\'s news on a public notice in the forum. It was called the Acta Diurna.', 'coin' => ['denarius', 'denarii'], 'money' => 'Rome made its coins at the temple of Juno Moneta. That is where our word "money" comes from.', 'ink' => '#6a1f1a', 'accent' => '#b5542a', 'soft' => '#faf0e6', 'deep' => '#7c2320'],
  'medieval' => ['paper' => 'Crier', 'weather' => 'Windy. Hold on to your hat.', 'news' => 'In many medieval towns a crier called out the news in the street, because few people could read.', 'coin' => ['penny', 'pennies'], 'money' => 'In medieval England people paid with silver pennies. For half a penny they cut one in two.', 'ink' => '#263f2b', 'accent' => '#9a3324', 'soft' => '#f2f4e8', 'deep' => '#2f5a38'],
  'modern'   => ['paper' => 'Gazette', 'weather' => 'Sunny, with a chance of new buildings.', 'news' => 'The first printed newspaper we know of came out in Strasbourg in 1605.', 'coin' => ['dollar', 'dollars'], 'money' => 'Paper money was first used in China, about a thousand years ago.', 'ink' => '#1c2f57', 'accent' => '#c8642a', 'soft' => '#eef3f9', 'deep' => '#23508a'],
  'green'    => ['paper' => 'Leaf', 'weather' => 'Sun and light rain. The trees are pleased.', 'news' => 'Most paper is made from wood, and its fibers can be recycled five to seven times.', 'coin' => ['acorn', 'acorns'], 'money' => 'An oak tree can live for hundreds of years, and it all starts with one acorn.', 'ink' => '#22452a', 'accent' => '#5c8f22', 'soft' => '#f0f6e6', 'deep' => '#2f6b3a'],
  'future'   => ['paper' => 'Signal', 'weather' => 'No rain expected this century.', 'news' => 'News from Mars takes between 3 and 22 minutes to reach Earth, even at the speed of light.', 'coin' => ['credit', 'credits'], 'money' => 'There is no shop on the space station. Food comes up by rocket.', 'ink' => '#1f2a44', 'accent' => '#c94f24', 'soft' => '#f1f3f7', 'deep' => '#274b6d'],
  'heaven'   => ['paper' => '', 'news' => '', 'coin' => null, 'money' => '', 'ink' => '#5a430c', 'accent' => '#b48a1e', 'soft' => '#fdf8ea', 'deep' => '#7a5c12'],
];
// The road and curb of each world, as in builder.css (founderskit.js has no City Builder on its page to read them from).
const KIT_ROADS = [
  'egypt' => ['#cfae74', '#f1dfb0'], 'roman' => ['#cdbb9b', '#f4ead6'], 'medieval' => ['#c9ab8a', '#e9dcc2'], 'modern' => ['#6b6e73', '#d9d6cf'],
  'green' => ['#b8996a', '#8fb36a'], 'future' => ['#3d4a57', '#6fe0f0'], 'heaven' => ['#d9b24c', '#f6f0e1'],
];

// city.json. pieces: as on the class map. places: [name, summary, two facts, two things to look for, a question, a word and
// what it means]. order: the landmarks first.
$kitPlaces = [];
foreach (WORLD_ORDER as $w) {
  foreach ($WORLD_DATA[$w]['pages'] as $slug => $p) {
    $code = WORLD_LETTER[$w] . $slug;
    if (!isset($cityPieces[$code])) continue;
    $facts = [];
    foreach (array_slice($p['facts'], 0, 2, true) as $k => $v) $facts[] = [$k, $v];
    $word = array_key_first($p['words']);
    $kitPlaces[$code] = [$cityPieces[$code]['name'], $p['summary'], $facts, array_slice($p['look'] ?? [], 0, 2), $p['questions'][0] ?? '', $word, $p['words'][$word]];
  }
}
$kitLandmarks = array_values(array_filter(KIT_LANDMARKS, fn($c) => isset($kitPlaces[$c])));
foreach (array_merge(array_keys(KIT_JOBS), $kitLandmarks) as $c) if (!isset($kitPlaces[$c])) { fwrite(STDERR, "founderskit.php: no place called $c.\n"); exit(1); }
$kitWorlds = [];
foreach (KIT_WORLDS as $w => $x) $kitWorlds[$w] = ['name' => $WORLDS[$w]['name']] + $x;
$kitBases = [];
foreach ($cmBases as $w => $b) $kitBases[$w] = $b + ['colors' => KIT_ROADS[$w]];
$kitWords = [
  'pieces' => array_values(array_filter($cmPieces, fn($r) => count($r) > 2)), 'bases' => $kitBases, 'places' => $kitPlaces, 'order' => $kitLandmarks,
  'needs' => array_map(fn($n) => $n[0], $NEEDS), 'worlds' => $kitWorlds, 'jobs' => KIT_JOBS, 'letters' => KIT_LETTERS,
];
array_walk_recursive($kitWords, function (&$v) { if (is_string($v)) $v = preg_replace("/(?<=\p{L})'/u", '’', $v); });   // printed pages get real apostrophes
$kitData = json_encode($kitWords, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@mkdir(PUB . '/assets/founders-kit', 0777, true);
file_put_contents(PUB . '/assets/founders-kit/city.json', $kitData);

/* ---------- The product page and the buyer's page ---------- */
// The ten things: id in founderskit.js => [name, line, which page to show, what its picture shows, name in a Heavenly City].
// The pictures are the sample city's own pages (tools/make-kit-pictures.py).
const KIT_PARTS = [
  'news' => ['The newspaper', 'Two pages about your city. The founder is on the front page, and the back page needs a reporter.', 0, 'The front page of The Riverside Gazette: "Mia Lopez Founds Riverside", over a picture of the city.'],
  'poster' => ['The posters', 'The whole city by day, and again at night with its lights on.', 0, 'A poster of Riverside, a city with a river, tall buildings and a windmill, with the founder\'s name under the title.'],
  'model' => ['The paper model', 'The ground, and a stand-up for every building, tree, person and car.', 's', 'A page of stand-up buildings to cut out and fold, each with the name of its square on the map.'],
  'money' => ['Play money', 'Five bank notes with your buildings on them, a founder\'s pass and an auction game.', 0, 'Ten bank notes in five colors from the Bank of Riverside, signed by the founder, with a pass and the rules of a game.'],
  'map' => ['The street map', 'Every place on a grid, and a page of things to find and ways to walk.', 0, 'A street map of Riverside from above, with letters and numbers on the sides and a list of places.'],
  'cards' => ['City cards', 'A card for each kind of building: what it does and a true fact about it.', 0, 'Nine cards with buildings of Riverside, such as the town hall, the lighthouse and the windmill.'],
  'charter' => ['The founder\'s charter', 'An official paper with a border and a seal. Sign it and frame it.', 0, 'The Charter of Riverside, with the founder\'s name, five promises, a picture of the city and a seal.'],
  'guide' => ['The pocket guide', 'One sheet that folds into a tiny book of eight pages.', 0, 'A sheet with the eight small pages of a guide to Riverside, ready to fold.'],
  'post' => ['Postcards', 'Two of them. On thick paper they can really go in the mail.', 0, 'Two postcards: "Greetings from Riverside" over the city, and the town hall in front of a yellow sun.'],
  'color' => ['The coloring page', 'The whole city in black lines, waiting for crayons.', 0, 'Riverside as a coloring page: every building, tree and car in black lines on white.'],
];
const KIT_SAMPLES = ['riverside', 'aurelia', 'oakwell', 'palm-bend', 'red-valley'];
const KIT_SAMPLE_FOUNDER = 'Mia Lopez';

function kit_picture($id) {
  $f = "/assets/founders-kit/sample/$id.webp";
  if (!is_file(PUB . $f)) { fwrite(STDERR, "founderskit.php: public$f is missing (python tools/make-kit-pictures.py)\n"); return ''; }
  [$w, $h] = getimagesize(PUB . $f);
  return "src=\"$f\" width=\"$w\" height=\"$h\"";
}
// The cities to choose from; kitpage.js puts the visitor's own in front.
function kit_cities() {
  $out = '';
  foreach (KIT_SAMPLES as $n => $slug) {
    [$name, , , , $code] = EXAMPLE_CITIES[$slug];
    $out .= '<li' . ($n ? '' : ' class="kit-sample"') . '><button type="button" class="kit-city" data-code="' . h($code) . '" data-name="' . h($name) . '" aria-pressed="' . ($n ? 'false' : 'true') . '">'
      . '<img src="/assets/cities/' . $slug . '-480.webp" width="480" height="' . getimagesize(PUB . "/assets/cities/$slug-480.webp")[1] . '" alt="" loading="lazy" decoding="async"><span>' . h($name) . '</span><small>Sample</small></button></li>';
  }
  return '<ul class="kit-cities" aria-label="Choose a city">' . $out . '</ul>';
}
function kit_set($making) {
  return '<div class="kit-set" hidden>' . kit_cities()
    . '<div class="kit-names"><label>City name <input name="city" maxlength="32" autocomplete="off" placeholder="My City" value="Riverside"></label>'
    . '<label>' . ($making ? 'Founder (your child)' : 'Founder') . ' <input name="founder" maxlength="32" autocomplete="off" placeholder="Your child\'s name"' . ($making ? '' : ' value="' . KIT_SAMPLE_FOUNDER . '"') . '></label>'
    . ($making ? '<label class="kit-date">Founded on <input type="date" name="date"></label>'
      . '<fieldset class="kit-paper"><legend>Paper</legend><label><input type="radio" name="paper" value="Letter" checked> US Letter</label> <label><input type="radio" name="paper" value="A4"> A4</label></fieldset>' : '') . '</div>'
    . '<form class="kit-link"><details><summary>Is the city on another computer or tablet?</summary><p>Open it there in City Builder, press <b>Copy link</b>, and send the link to yourself. Then paste it here.</p>'
    . '<div class="kit-link-row"><label>City link <input type="text" inputmode="url" autocomplete="off" spellcheck="false" placeholder="https://atlasofcities.org/play/city-builder/#city=..."></label><button class="btn btn-quiet">Use this city</button></div>'
    . '<p class="kit-link-bad" role="alert" hidden>That is not a city link. In City Builder, press Copy link and paste what you get.</p></details></form></div>';
}
function kit_parts($making) {
  $zoom = '<span class="kit-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18"><circle cx="10.5" cy="10.5" r="6" fill="none" stroke="currentColor" stroke-width="2.6"/><path d="m15 15 5.5 5.5M10.5 8v5M8 10.5h5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></span>';
  $out = '';
  foreach (KIT_PARTS as $id => [$name, $line, $page, $alt]) {
    $img = $making ? '' : '<img ' . kit_picture($id) . ' alt="' . h($alt) . '" loading="lazy" decoding="async">';
    $out .= "<li data-part=\"$id\"><button type=\"button\" class=\"kit-look\" disabled aria-label=\"" . h("Look closer: $name") . "\"><span class=\"kit-page\" data-page=\"$id:$page\" data-alt=\"" . h($name) . "\">$img</span>$zoom</button>"
      . ($making ? '<label class="kit-on"><input type="checkbox" value="' . $id . '" checked> <span>' . h($name) . '</span></label>' : '<h3>' . h($name) . '</h3>')
      . '<p>' . h($line) . '</p></li>';
  }
  return "<ol class=\"kit-parts\">$out</ol>";
}
function kit_dialog($making) {
  return '<dialog class="kit-view" aria-label="A closer look"><div class="kit-view-bar"><p class="kit-view-what"><b class="kit-view-name"></b> <span class="kit-view-n" aria-live="polite"></span></p>'
    . '<button type="button" class="btn btn-quiet" data-step="-1"><span aria-hidden="true">&larr;</span> Back</button><button type="button" class="btn btn-quiet" data-step="1">Next <span aria-hidden="true">&rarr;</span></button>'
    . ($making ? '<button type="button" class="btn btn-quiet kit-save">Save as a picture</button>' : '')
    . '<button type="button" class="btn kit-view-x">Close <span aria-hidden="true">&times;</span></button></div><div class="kit-view-page"></div></dialog>';
}
$kitSrc = '/assets/founders-kit/city.json?v=' . substr(md5($kitData), 0, 8);
$kitOpen = shop_open('founders-kit');

shop_page('founders-kit', [
  'title' => 'City Founder\'s Kit: print the city your child built',
  'desc' => 'Turn a city from our free City Builder into ten things to print: a newspaper, posters, play money, a street map, cards and a paper model that stands up.',
  'tag' => 'Print at home · Made from your own city',
  'lead' => 'Your child built a city in our free City Builder. Print it: a newspaper with the founder on the front page, play money, a street map, a paper model for the table and six more things.',
  'facts' => ['Ten things to print', 'As many cities as you like', 'About 25 pages a city'],
  'perfect' => ['proud builders', 'rainy weekends', 'gifts for grandparents'],
  'css' => ['kit'], 'js' => ['citypaint', 'founderskit', 'kitpage'],
  'pic' => '<div class="kit-hero"><div class="kit-table" role="img" aria-label="Riverside as a paper model: a printed ground with stand-up buildings, trees, people and cars in their places."><img ' . kit_picture('table') . ' alt="" fetchpriority="high"></div>'
    . '<p class="kit-turn" hidden><label for="kit-turn">Turn the table</label> <input id="kit-turn" type="range" min="-40" max="40" value="14"></p></div>',
  'again' => $kitOpen ? 'Print your child\'s city' : 'The City Founder\'s Kit is coming soon',
  'body' => '<section class="band kit" id="kit" data-kit="try" data-src="' . $kitSrc . '" data-founder="' . KIT_SAMPLE_FOUNDER . '" data-sample-say="This is {name}, one of our sample cities. Choose another, change the names, or build your own and come back: the pages change to yours." aria-labelledby="kit-h"><div class="wrap">'
    . '<div class="sec-head"><h2 id="kit-h">Ten things to print, all from one city</h2><p class="kit-say" data-say aria-live="polite">This is Riverside, one of our sample cities. Build your own in City Builder, and every page changes to yours.</p></div>'
    . kit_set(false) . kit_parts(false) . '<div class="kit-buy">' . shop_buy('founders-kit') . '<p><a class="btn btn-quiet" href="/play/city-builder/">Build a city first (free)</a></p></div></div></section>'
    . '<section class="wrap section" aria-labelledby="how-h"><div class="sec-head"><h2 id="how-h">How it works</h2></div>'
    . shop_steps([
      ['Build a city.', 'City Builder is free, with no sign-up. Ten buildings are enough for good pages, and more make them richer.'],
      ['Buy the kit once.', 'Your own page opens right after you pay. It finds the cities saved in your browser, or takes a city link.'],
      ['Type the names and print.', 'Choose the parts you want and save them as one PDF. Do it again for the next city.'],
    ]) . '</section>'
    . '<section class="band" aria-labelledby="fit-h"><div class="wrap"><div class="sec-head"><h2 id="fit-h">Is it for you?</h2></div><div class="kit-fit">'
    . '<div><h3>Yes, if</h3><ul><li>your child has built a city and is proud of it</li><li>you want an afternoon with paper, scissors and glue</li><li>you want to mail a grandparent a postcard from it</li></ul></div>'
    . '<div class="kit-no"><h3>Something else fits better, if</h3><ul><li>you teach a whole class: this kit is for one family. The <a href="/class-atlas/">Class Atlas Kit</a> puts all of your students\' cities in one book.</li><li>you want buildings from all seven worlds and have no city yet. See the <a href="/playset/">Build-a-City Play Set</a>.</li><li>you have no color printer</li></ul></div>'
    . '</div></div></section>'
    . '<section class="wrap section narrow" aria-labelledby="faq-h"><h2 id="faq-h">Questions</h2>'
    . shop_faq([
      ['Can I print more than one city?', 'Yes. You pay once, and your family can print every city it builds, as often as you like.'],
      ['We built the city on another computer or tablet.', 'Open it there in City Builder, press <b>Copy link</b> and send the link to yourself. You paste it on your kit page.'],
      ['Where does my child\'s name go?', 'Only on the paper. The names, the city and the pages are made in your browser and never sent to us.'],
      ['What do I need?', 'A color printer, plain paper, scissors and a glue stick. Thick paper (card stock) is better for the cards, the postcards and the stand-ups.'],
      ['What if the city is small?', 'It works from the first building. The pages just say less: a city with five buildings has five cards and a shorter newspaper.'],
      ['What about a Heavenly City?', 'It gets a page with a Bible verse in place of the charter. It has no newspaper and no money, so there are eight things to print.'],
      ...(shop_open('city-detective') ? [['Can we play in our city, too?', 'Yes. <a href="/city-detective/">City Detective</a> prints mystery cases that happen on its streets, and the first one is <a href="/play/city-detective/">free on the screen</a>. The <a href="/family-city/">Family City Pack</a> has both kits for less.']] : []),
      ['How is this different from the Build-a-City Play Set?', 'The Play Set has 109 stand-ups from all seven worlds and one big mat, the same for everyone. This kit prints your own city: its streets, its buildings and its name.'],
      ['Is it part of the Everything Bundle or the membership?', 'No. Those are finished PDFs. The kit makes new pages for every city, so it is sold on its own.'],
    ]) . '</section>' . kit_dialog(false),
]);

// The buyer's page. The Worker shows it at /dl/TOKEN/ with the buyer's own script (src/worker.js); opened any other way it only
// says where the link is.
page('/founders-kit/maker/', [
  'title' => 'Make your City Founder\'s Kit',
  'desc' => 'The page where buyers of the City Founder\'s Kit make their PDFs.',
  'class' => 'shop shop-founders-kit',
  'noindex' => true, 'og' => 'founders-kit',
  'css' => ['kit'], 'js' => ['citypaint', 'founderskit', 'kitpage'],
  'body' => '<div class="kit-maker" data-kit="make" data-src="' . $kitSrc . '" data-sample-say="This is {name}, one of our sample cities. Choose it to try the kit, or build your own in City Builder and come back."><section class="wrap section"><!--kit-note-->'
    . '<h1>Make your City Founder\'s Kit</h1>'
    . '<div class="kit-closed"><p>This page works from your own link: the one that opened after you paid. If you lost it, write to the support address on your payment receipt and we will send it again.</p><p><a class="btn" href="/founders-kit/">See the City Founder\'s Kit</a></p></div>'
    . '<div class="kit-open"><p class="lead">Choose a city, type the names and pick the parts you want. The PDF is made here in your browser.</p>'
    . kit_set(true)
    . '<div class="kit-pick"><h2>What to print</h2><button type="button" class="btn btn-quiet btn-sm" data-all="1">All of it</button><button type="button" class="btn btn-quiet btn-sm" data-all="0">Clear</button></div>'
    . '<p class="kit-say" data-say aria-live="polite"></p>' . kit_parts(true) . '</div></section>'
    . '<div class="kit-bar kit-open"><div class="wrap kit-bar-in"><p class="kit-state" aria-live="polite"></p><a class="btn btn-quiet kit-again" hidden target="_blank">Open to print</a><a class="btn btn-big kit-get" hidden>Save the PDF</a><button type="button" class="btn btn-big kit-make" disabled>Make my PDF</button><progress max="1" value="0" hidden></progress></div></div>'
    . '<section class="wrap section narrow kit-open" aria-labelledby="tips-h"><h2 id="tips-h">When you print</h2><ul class="plain-points">'
    . '<li>In the print window choose <b>Actual size</b> or 100%, so that the ground and the stand-ups fit together.</li>'
    . '<li>Plain paper is fine for everything. Thick paper is better for the cards, the postcards and the stand-ups.</li>'
    . '<li>The newspaper and the postcards go on two sides: turn the paper over and print the second page on the back.</li>'
    . '<li>To mail a postcard in the United States, use paper as thick as an index card.</li>'
    . '<li>The kit is for your own family. Please don\'t share the PDFs online or pass on the address of this page.</li></ul>'
    . '<p>Something not working? Write to the support address on your payment receipt, and we will put it right.</p></section>'
    . kit_dialog(true) . '<!--kit-script--></div>',
]);

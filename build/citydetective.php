<?php
// ---------- City Detective: small mysteries that play in the visitor's own City Builder city ----------
// Free at /play/city-detective/ (the first case of every city, on the screen) and sold at /city-detective/ (cases to print, with the
// family's own names, at three levels, as many as they like). public/js/citydetective.js makes the cases, checks that exactly one
// answer fits, and has the printed pages; detectiveplay.js is the game on the screen, detectivepage.js the product page and the
// buyer's page. The pens are the City Founder's Kit's (founderskit.js, city.json). The part that makes the PDF isn't in this repo: it is
// in atlas-products (city-detective/) and in the FILES store, so only buyers get it (/dl/TOKEN/, src/worker.js).
// This file writes public/assets/city-detective/cases.json.
//
// Rules for the stories: nothing is stolen and nobody is bad. Something is in the wrong basket, and the one who carries it doesn't know.
// No case plays in a Heavenly City: nothing gets lost there.

// id => title, headline, what happened ({city}, {n} helpers), what gives the basket away, in the clues: [the sign, how people notice it, more than
// one?], the end ({who}), and the worlds it fits (none: all).
const CD_CASES = [
  'bell' => ['The Missing Bell', 'The Fair Bell Is Missing', 'Today is the fair in {city}, and it starts when the bell rings. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top. Somebody put the bell into one of them by mistake. Nobody looked under the cloth, so the helper who has it doesn\'t know it.',
    'The bell rings a little with every step.', ['the ringing', 'heard', 0], '{who} had wondered all morning where the ringing came from. The bell is back on its hook, and the fair began only ten minutes late.'],
  'honey' => ['The Missing Honey', 'The Honey Is Missing', 'There will be honey cake for everybody in {city}, but the big jar of honey is gone. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the jar is in one of them. The helper who has it doesn\'t know it.',
    'The lid is not quite closed. Some bees have noticed.', ['the bees', 'saw', 1], '{who} thought the bees just liked the blue cloth. There was enough honey for all the cakes, and a spoonful for the bees.', ['egypt', 'roman', 'medieval', 'modern', 'green']],
  'rolls' => ['The Missing Rolls', 'Twelve Rolls Are Missing', 'The baker of {city} made twelve cinnamon rolls for the grandparents. Now they are gone. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the rolls are in one of them. The helper who has them doesn\'t know it.',
    'The rolls are still warm, and they smell wonderful.', ['the smell of cinnamon', 'noticed', 0], 'All twelve rolls were still warm. {who} got a thirteenth, for carrying them so carefully.'],
  'kitten' => ['The Missing Kitten', 'The Baker\'s Kitten Is Missing', 'The baker\'s kitten sleeps anywhere, and today it fell asleep in a basket. This morning {n} helpers each carried a basket through {city}. All the baskets look the same, with a blue cloth on top. The helper who has the kitten doesn\'t know it.',
    'The kitten woke up at nine, and it has a lot to say.', ['the meowing', 'heard', 0], 'Under {who}’s blue cloth lay the kitten, wide awake and very pleased with the ride.'],
  'paint' => ['The Missing Paint', 'The Blue Paint Is Missing', 'The new sign of {city} is almost done. Only one letter is missing, and so is the pot of blue paint. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the paint is in one of them. The helper who has it doesn\'t know it.',
    'The pot has a tiny hole in the bottom.', ['the blue drops', 'saw', 1], 'There was just enough paint for the last letter. The drops are still on the street, and the children jump from one to the next.'],
  'frog' => ['The Missing Frog', 'The Weather Frog Is Missing', 'When the frog of {city} croaks all morning, it will rain. Now the frog itself is gone. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the frog sits in one of them. The helper who has it doesn\'t know it.',
    'The frog has been croaking since nine o\'clock.', ['the croaking', 'heard', 0], '{who} lifted the cloth, and out hopped the frog. An hour later it rained.', ['egypt', 'roman', 'medieval', 'modern', 'green']],
  'pillow' => ['The Missing Pillow', 'The Softest Pillow Is Missing', 'A guest comes to {city} tonight, and the softest pillow of the city is gone. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the pillow is in one of them. The helper who has it doesn\'t know it.',
    'One corner of the pillow is open.', ['the white feathers', 'saw', 1], 'The guest slept very well. The pillow that {who} carried is a little thinner now.'],
  'hen' => ['The Missing Hen', 'The Fastest Hen Is Missing', 'The hen race of {city} starts at one o\'clock, but the fastest hen is gone. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the hen sits in one of them. The helper who has her doesn\'t know it.',
    'The hen talks to herself while she travels.', ['the clucking', 'heard', 0], '{who} put the basket down, and the hen walked out as if she had paid for the trip. She came in second.', ['egypt', 'roman', 'medieval', 'modern', 'green']],
  'flour' => ['The Missing Flour', 'The Flour Is Missing', 'It is pancake day in {city}, and the flour is gone. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the bag of flour is in one of them. The helper who has it doesn\'t know it.',
    'A corner of the bag is torn.', ['the trail of flour', 'saw', 0], 'Half of the flour was on the street. {who} swept it up, and the other half was enough for very thin pancakes.'],
  'birdseed' => ['The Missing Birdseed', 'The Birdseed Is Missing', 'Every morning somebody feeds the birds of {city}. Today the birdseed is gone. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the seed is in one of them. The helper who has it doesn\'t know it.',
    'The pigeons know exactly which basket it is.', ['the pigeons', 'saw', 1], '{who} had never had so many friends. The pigeons got a big breakfast at lunchtime.', ['egypt', 'roman', 'medieval', 'modern', 'green']],
  'clock' => ['The Missing Clock', 'The Loudest Clock Is Missing', 'The loudest alarm clock of {city} wakes the whole street, and now it is gone. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the clock is in one of them. The helper who has it doesn\'t know it.',
    'You can hear it from ten steps away.', ['the ticking', 'heard', 0], 'The clock went off at the very moment that {who} lifted the cloth. Everybody jumped.', ['modern', 'green', 'future']],
  'soap' => ['The Missing Soap', 'The Giant Soap Is Missing', 'It is cleaning day in {city}, and the giant bar of soap is gone. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the soap is in one of them. The helper who has it doesn\'t know it.',
    'The soap is wet, and it makes bubbles.', ['the soap bubbles', 'saw', 1], 'The streets of {city} have never been so clean. {who} has never had such clean hands.', ['modern', 'green', 'future']],
  'robot' => ['The Missing Robot', 'The Smallest Robot Is Missing', 'The smallest robot of {city} fits into a teacup, and today nobody can find it. This morning {n} helpers each carried a basket through the city. All the baskets look the same, with a blue cloth on top, and the robot sits in one of them. The helper who has it doesn\'t know it.',
    'It beeps at every corner.', ['the beeping', 'heard', 0], 'The robot had counted every corner on the way. It told {who} the number, and it was very proud.', ['modern', 'future']],
];
// Helpers for the places that no name was typed for: names that were used in that world, easy to read.
const CD_NAMES = [
  'egypt' => ['Ani', 'Merit', 'Hori', 'Nefret', 'Senbi', 'Tiye'], 'roman' => ['Marcus', 'Livia', 'Titus', 'Cornelia', 'Julia', 'Felix'], 'medieval' => ['Alice', 'Hugh', 'Matilda', 'Walter', 'Robin', 'Emma'],
  'modern' => ['Grace', 'Leo', 'Rosa', 'Sam', 'Nora', 'Ben'], 'green' => ['Hazel', 'Basil', 'Fern', 'Rowan', 'Linnea', 'Ash'], 'future' => ['Nova', 'Orion', 'Stella', 'Max', 'Vega', 'Tom'], 'heaven' => [],
];
const CD_LEVELS = ['easy' => ['Level 1', '4 helpers, 3 clues', 'For first detectives who can find C4 on a map.'], 'middle' => ['Level 2', '5 helpers, 4 clues', 'Some helpers give directions, or send you to another card.'], 'hard' => ['Level 3', '6 helpers, 6 clues', 'One of the neighbors is mistaken, and nobody knows which one.']];

// The way to the free game: on the Play page and right under City Builder.
function case_band($title, $line, $from) {
  return '<a class="race-band aqueduct-band case-band" href="/play/city-detective/" data-buy="free-' . $from . '-case"><img src="/assets/city-detective/band.webp" width="1280" height="480" alt="" loading="lazy" decoding="async"><span class="race-band-text"><b>' . h($title) . '</b><span>' . h($line) . '</span><span class="btn">Open the case</span></span></a>';
}

$cdCases = [];
foreach (CD_CASES as $id => $x) $cdCases[] = ['id' => $id, 'title' => $x[0], 'head' => $x[1], 'text' => $x[2], 'trace' => $x[3], 'sign' => $x[4][0], 'verb' => $x[4][1], 'many' => $x[4][2], 'end' => $x[5]] + (isset($x[6]) ? ['worlds' => $x[6]] : []);
$cdWords = ['cases' => $cdCases, 'names' => CD_NAMES];
array_walk_recursive($cdWords, function (&$v) { if (is_string($v)) $v = preg_replace("/(?<=\p{L})'/u", '’', $v); });
$cdData = json_encode($cdWords, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@mkdir(PUB . '/assets/city-detective', 0777, true);
file_put_contents(PUB . '/assets/city-detective/cases.json', $cdData);

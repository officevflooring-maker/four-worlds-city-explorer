<?php
// One page for each unit study (/teachers/homeschool/ancient-egypt-unit-study/ and so on): the week of the homeschool page with
// more room. Three things to open each day and a question to talk about, an experiment for the kitchen table, everything to
// print in one go, five moments with real photos, ten words, books to look for and a certificate.
// What a week holds comes from HOME_WEEKS (homeschool.php), the addresses, names and paintings from UNIT_STUDIES (teachpages.php), the words from the
// vocabulary sheets (classroom.php). Included from build.php after homeschool.php.
// Browser side: public/js/homeschool.js (the ticks, shared with the homeschool page), public/js/unit.js (printing) and
// public/css/unit.css, after the two style sheets of the homeschool page.
// Pictures: tools/unit-art.py draws the experiments; "bash tools/make-classroom-pictures.sh units" makes the small pictures of
// this page's own printed sheets and the share pictures.

// Every week, by its key in HOME_WEEKS:
//   title, desc, lead   the page's words
//   alt      what the painting at the top shows
//   story    another painting, for the story's own card on Tuesday
//   goals    what a child can do by Friday: [place, line] x 4
//   subj     the subjects of each day, for families who keep a record
//   see      Monday's three lines, in the order of HOME_WEEKS
//   learn    other lessons than the week's, where the experiment does the same thing or a page tells it better
//   print    a line under each printable
//   game     Friday's game: [address of the Play page, line]
//   ask      a question for each day, and who asks it: [person, question] x 5
//   try      the experiment: name, question, what they need, three steps (drawn by tools/unit-art.py), what happens, a page to
//            go on with [address, name], a line for grown-ups
//   log      the table on the printed sheet: [what to measure, its rows, how many tries]
//   past     five moments: [photo (build/photos/), when, what happened, place]
//   books    three books for the library list: [title, by, year, line, the color of its cover on this page]
// The facts in try, past and books were checked against their sources on Dec 23, 2026 (README, "Unit studies").
const UNIT_PAGES = [
  'egypt' => [
    'title' => 'Ancient Egypt Unit Study: Free 5-Day Plan with Printables',
    'desc' => 'A free ancient Egypt unit study for grades 3 to 8: a plan for five days, a sand and sled experiment, printables with answer keys, a timeline and a book list.',
    'lead' => 'Five days on the Nile, with an experiment and pages to print.',
    'alt' => 'A stone slides over wet sand on a sled while a crowd cheers', 'story' => [2, 2],
    'goals' => [['stone-sledge', 'Show how a giant stone was moved'], ['sailing-boat', 'Tell why the city needs its river'], ['scribe-school', 'Write a name in hieroglyphs'], ['pyramid', 'Put five moments in order']],
    'subj' => ['History', 'Geography, reading', 'Science, history', 'Vocabulary, writing', 'Map skills, design'],
    'see' => ['A lion with the head of a king', 'Stairs lead up to the roof', 'Bundles of reeds, tied together'],
    'print' => ['Ten words to match', 'Ten hidden words', 'A sign for every letter'],
    'game' => ['/play/hieroglyphs/', 'Type it and see the signs'],
    'ask' => [['people-1', 'Why might a ruler want to be shown as a lion?'], ['guide', 'What would happen to this city if the Nile flood failed?'], ['people-5', 'How would you move a giant stone without an engine?'],
      ['people-2', 'Why do cities need people who can read and write?'], ['people-3', 'Why did most people live close to the river?']],
    'try' => ['The wet sand test', 'Does a sled slide better on dry sand or on damp sand?', ['A small box or toy sled', 'Stones to load it', 'Sand on a tray', 'A rubber band', 'A ruler', 'A little water'],
      ['Load the sled. Hook the rubber band to its front.', 'Pull it over dry sand. How long does the band get?', 'Dampen the sand and pull again. Is the band longer or shorter?'],
      'On dry sand a small heap builds up in front of the sled. A little water makes the sand firm, so the sled slides over it and the band stretches less. Scientists in Amsterdam tested this in 2014: the right amount of water cut the pull in half. An Egyptian tomb painting shows a man pouring water in front of a sledge.',
      ['/worlds/egypt/stone-sledge/', 'See the stone sledge'], ''],
    'log' => ['Length of the band', ['On dry sand', 'On damp sand'], 3],
    'past' => [['pyramid-2', 'about 2650 BC', 'The first pyramid is built', 'pyramid'], ['pyramid-3', 'about 2560 BC', 'The Great Pyramid rises at Giza', 'pyramid'], ['obelisk-1', 'about 1460 BC', 'Queen Hatshepsut raises an obelisk', 'obelisk'],
      ['royal-treasury-1', 'about 1325 BC', 'A gold mask is made for Tutankhamun', 'royal-treasury'], ['lotus-pavilion-1', '30 BC', 'Rome takes over Egypt, and later builds here', 'lotus-pavilion']],
    'books' => [['Pyramid', 'David Macaulay', '1975', 'Drawings show how a pyramid went up, stone by stone.', '#a9772c'], ['Seeker of Knowledge', 'James Rumford', '2000', 'A picture book about the man who learned to read hieroglyphs.', '#2f6f86'],
      ['Adventures in Ancient Egypt', 'Linda Bailey', '2000', 'Children travel back in time to the Nile.', '#a4502f']],
  ],
  'rome' => [
    'title' => 'Ancient Rome Unit Study: Free 5-Day Plan with Printables',
    'desc' => 'A free ancient Rome unit study for grades 3 to 8: a plan for five days, a paper bridge experiment, printables with answer keys, a timeline and a book list.',
    'lead' => 'Five days in a Roman city, with an experiment and pages to print.',
    'alt' => 'A child and an engineer check the stones of an aqueduct arch', 'story' => [2, 3],
    'goals' => [['aqueduct', 'Tell how water reached the city'], ['triumphal-arch', 'Show why an arch is strong'], ['apartment-block', 'Describe a day in Rome'], ['amphitheater', 'Put five moments in order']],
    'subj' => ['History', 'Geography, reading', 'Science, history', 'Vocabulary, art', 'Map skills, design'],
    'see' => ['Seven laps, four teams', 'The hall has an opening in its roof', 'Two wheels, often four horses'],
    'learn' => ['how-did-roman-aqueducts-work', 'daily-life-in-ancient-rome'],
    'print' => ['Ten words to match', 'Ten parts to name', 'Color every tile'],
    'game' => ['/play/chariot-race/', '1 to 4 players'],
    'ask' => [['people-3', 'Why do you think fans felt so loyal to a team color?'], ['guide', 'Which Roman invention do you think mattered most?'], ['people-1', 'Where does the water in your home come from?'],
      ['people-2', 'What picture would you choose for your floor?'], ['people-6', 'How does water reach your town, and who is it for?']],
    'try' => ['The paper bridge', 'How many coins can a sheet of paper hold?', ['Two piles of books', 'Two sheets of paper', 'A handful of coins', 'A ruler'],
      ['Set the books 8 inches (20 cm) apart. Lay a sheet across and add coins, one by one.', 'Bend the second sheet into an arch and slide it under the first.', 'Add coins again. How many does it hold now?'],
      'A flat sheet bends down in the middle. An arch is squeezed instead: the weight runs along its curve to the books, and the books push back. The Romans built bridges, aqueducts and whole stadiums on arches of stone.',
      ['/teachers/build-a-roman-aqueduct/', 'Next: build a Roman aqueduct'], ''],
    'log' => ['Coins before it falls', ['Flat sheet', 'With an arch'], 3],
    'past' => [['inn-1', '312 BC', 'Work begins on the Via Appia', 'inn'], ['imperial-statue-1', '27 BC', 'Augustus becomes the first emperor', 'imperial-statue'], ['amphitheater-1', 'about AD 80', 'The Colosseum opens', 'amphitheater'],
      ['pantheon-1', 'about AD 126', 'The Pantheon gets its great dome', 'pantheon'], ['public-baths-1', 'AD 216', 'The Baths of Caracalla open', 'public-baths']],
    'books' => [['City', 'David Macaulay', '1974', 'Drawings show a Roman city being planned and built.', '#a8432f'], ['Detectives in Togas', 'Henry Winterfeld', '1956', 'Roman schoolboys solve a mystery.', '#2f5f86'],
      ['Pompeii… Buried Alive!', 'Edith Kunhardt', '1987', 'An easy reader about the town under the volcano.', '#7f6227']],
  ],
  'middle-ages' => [
    'title' => 'Middle Ages Unit Study: Free 5-Day Plan with Printables',
    'desc' => 'A free Middle Ages unit study for grades 3 to 8: a plan for five days in a medieval town, a drawbridge to build, printables with answer keys, a timeline and books.',
    'lead' => 'Five days in a medieval town, with a drawbridge to build and pages to print.',
    'alt' => 'Villagers walk through an open castle gate under red banners', 'story' => [3, 1],
    'goals' => [['royal-castle', 'Name the parts of a castle'], ['bakery', 'Tell who worked in the town'], ['tournament-field', 'Design a coat of arms'], ['abbey', 'Put five moments in order']],
    'subj' => ['History', 'Geography, reading', 'Science, history', 'Vocabulary, art', 'Map skills, design'],
    'see' => ['Where knights jousted', 'Walls of woven sticks and clay', 'The fastest way to travel'],
    'print' => ['Ten words to match', 'Ten hidden words', 'Draw your own shield'],
    'game' => ['/play/coat-of-arms/', 'Pick a shield and an animal'],
    'ask' => [['people-2', 'How did rules make the joust safer?'], ['guide', 'Which job in this town would you choose? Why?'], ['people-6', 'How is a castle like a home, and how is it like a fort?'],
      ['people-3', 'What would you put on your own shield?'], ['people-1', 'Who lives in the castle, and who lives around it?']],
    'try' => ['A shoebox drawbridge', 'Can you lift a bridge by turning a pencil?', ['A shoebox', 'Scissors', 'String', 'A pencil', 'Tape'],
      ['Cut a door in the end of the box. Leave its bottom edge on.', 'Tie string to both corners of the door. Pass it through two holes and tape it to a pencil.', 'Turn the pencil. The string winds up and the bridge lifts.'],
      'Your pencil is a windlass. In a real castle, ropes or chains ran from the bridge to a windlass in a room above the gate, and guards wound it up. Most drawbridges also had a heavy weight on the other side, because the bridge was too heavy to lift by hand.',
      ['/worlds/medieval/gatehouse/', 'See the town gate'], 'Help with the cutting.'],
    'log' => ['Turns of the pencil', ['Bridge halfway up', 'Bridge all the way up'], 3],
    'past' => [['scriptorium-1', 'around 700', 'The Lindisfarne Gospels are written by hand', 'scriptorium'], ['royal-castle-2', 'about 1070', 'Work begins on Windsor Castle', 'royal-castle'], ['abbey-1', '1132', 'Monks start Fountains Abbey', 'abbey'],
      ['tournament-field-1', 'about 1300 to 1340', 'A painter in Zurich draws a joust', 'tournament-field'], ['gatehouse-2', '1478', 'Lübeck finishes its great town gate', 'gatehouse']],
    'books' => [['Castle', 'David Macaulay', '1977', 'Drawings show a castle in Wales going up, wall by wall.', '#56647e'], ['A Medieval Feast', 'Aliki', '1983', 'A manor gets ready for a visit from the king.', '#8f3f4f'],
      ['The Door in the Wall', 'Marguerite de Angeli', '1949', 'A boy who cannot walk helps to save a castle. It won the Newbery Medal.', '#4f7350']],
  ],
  'cities' => [
    'title' => 'How Cities Work Unit Study: Free 5-Day Plan for Kids',
    'desc' => 'A free community and cities unit study for grades 3 to 8: a plan for five days, a water filter to make, printables with answer keys, a timeline and a book list.',
    'lead' => 'Five days in a modern town, with a water filter to make and pages to print.',
    'alt' => 'A child and a work crew carry wooden beams to build a bridge', 'story' => [3, 3],
    'goals' => [['town-hall', 'Name ten things a city needs'], ['plaza-fountain', 'Tell how dirty water gets clean'], ['public-library', 'Find these places in your town'], ['skyscraper', 'Put five moments in order']],
    'subj' => ['Social studies', 'Geography, reading', 'Science, civics', 'Vocabulary, civics', 'Map skills, design'],
    'see' => ['Steel frames and safe elevators', 'A home for one household', 'Named after the taximeter'],
    'print' => ['Ten words to match', 'What does each place do?', 'Ten hidden words'],
    'game' => ['/play/quiz/', 'Pick a topic'],
    'ask' => [['people-2', 'What would you put at the top of a skyscraper?'], ['guide', 'If you could change one street, what would you change?'], ['people-5', 'What does your own street need most?'],
      ['people-3', 'Which of the ten words fits your own home?'], ['people-6', 'Which buildings meet two needs at once?']],
    'try' => ['Clean the water', 'Can sand and stones clean muddy water?', ['A plastic bottle', 'Cotton balls', 'Clean sand', 'Small stones', 'Muddy water', 'Scissors'],
      ['Cut the bottle in half. Set the top upside down in the bottom.', 'Fill the top: cotton first, then sand, then small stones.', 'Pour in muddy water, slowly. Look at what drips out.'],
      'Each layer catches smaller bits of dirt, so the water comes out clearer. It is still not safe to drink, because germs are too small for this filter. A city filters its water too, and then kills the germs.',
      ['/teachers/how-do-cities-get-clean-water/', 'How do cities get clean water?'], 'Cut the bottle for younger children. Nobody drinks the water.'],
    'log' => ['How the water looks', ['Before', 'After one pour', 'After two pours'], 1],
    'past' => [['water-system-3', '1854', 'A doctor in London traces a sickness to one water pump', 'water-system'], ['park-pond-1', '1858', 'Central Park opens in New York', 'park-pond'], ['community-center-1', '1889', 'Hull House opens its doors in Chicago', 'community-center'],
      ['skyscraper-2', '1930', 'The Chrysler Building is the tallest in the world', 'skyscraper'], ['skyscraper-3', '2010', 'Burj Khalifa opens, 2,717 feet (828 m) tall', 'skyscraper']],
    'books' => [['Underground', 'David Macaulay', '1976', 'Drawings show what lies under a street corner.', '#4d6a8c'], ['How a City Works', 'D. J. Ward', '2018', 'Water, power, recycling and transport, one by one.', '#b45f28'],
      ['The Little House', 'Virginia Lee Burton', '1942', 'A city grows up around a house. It won the Caldecott Medal.', '#a5526a']],
  ],
  'nature' => [
    'title' => 'Biomimicry Unit Study: Free 5-Day Plan with Printables',
    'desc' => 'A free biomimicry unit study for grades 3 to 8: five days of ideas from plants and animals, a paper seed that spins, printables with answer keys, a timeline and books.',
    'lead' => 'Five days of ideas from nature, with a paper seed to fly and pages to print.',
    'alt' => 'A child crosses a rope bridge strung with lanterns, high in the trees', 'story' => [1, 2],
    'goals' => [['spire-house', 'Name five ideas from nature'], ['wild-grove', 'Tell why a maple seed spins'], ['green-roof-cottage', 'Plan a greener town'], ['treetop-village', 'Put five moments in order']],
    'subj' => ['Science', 'Reading, design', 'Science, engineering', 'Vocabulary, science', 'Map skills, design'],
    'see' => ['Homes high in the branches', 'The soil keeps it cool in summer', 'In the Arctic, reindeer pull sleds'],
    'print' => ['Ten words to match', 'Which animal gave the idea?', 'Ten hidden words'],
    'game' => ['/play/shadows/', 'Which shadow is whose?'],
    'ask' => [['people-3', 'How would it feel to sleep in a home that sways in the wind?'], ['guide', 'Which real idea from this tour could work in your town?'], ['people-4', 'Which animal would you ask for help with a problem?'],
      ['people-2', 'What is the plant nearest your door good at?'], ['people-5', 'Where would trees help people most on a hot day?']],
    'try' => ['Seeds that spin', 'What makes a maple seed fall so slowly?', ['Paper', 'Scissors', 'A paper clip', 'A timer', 'A chair to stand on'],
      ['Cut a strip of paper along the red lines.', 'Fold in the sides and clip the bottom. Fold one wing each way.', 'Drop it and time the fall. Then cut the wings shorter and try again.'],
      'The two wings push on the air in opposite directions, and that makes the paper spin. Spinning wings hold it up longer, so it lands more slowly. A maple seed does the same, and the wind has time to carry it away from its tree.',
      ['/teachers/biomimicry-examples-for-students/', 'See 20 biomimicry examples'], 'Hold the chair, or drop it from a stair.'],
    'log' => ['Seconds in the air', ['Long wings', 'Short wings'], 3],
    'past' => [['spire-house-1', '1996', 'Eastgate opens in Harare, cooled like a termite mound', 'spire-house'], ['building-materials-2', '1997', 'A train runs with a nose like a kingfisher\'s beak', 'building-materials'], ['green-roof-cottage-2', '2001', 'A garden grows on top of Chicago City Hall', 'green-roof-cottage'],
      ['tree-library-1', '2008', 'A seed vault opens in the Arctic', 'tree-library'], ['tree-tower-home-1', '2014', 'Two towers full of trees stand in Milan', 'tree-tower-home']],
    'books' => [['Nature Did It First', 'Karen Ansberry', '2020', 'Plants and animals, and what engineers learned from them.', '#3f7a52'], ['Redwoods', 'Jason Chin', '2009', 'A boy finds a book about giant trees in a subway station.', '#8a4b2f'],
      ['The Curious Garden', 'Peter Brown', '2009', 'One boy helps a garden spread across a gray city.', '#3a7186']],
  ],
  'space' => [
    'title' => 'Mars Unit Study: Free 5-Day Space Plan with Printables',
    'desc' => 'A free Mars and space unit study for grades 3 to 8: a plan for five days, craters to make in a pan, printables with answer keys, a timeline and a book list.',
    'lead' => 'Five days on the Moon and Mars, with craters to make and pages to print.',
    'alt' => 'A robot helps a child pack a backpack and a repair kit', 'story' => [1, 2],
    'goals' => [['greenhouse-dome', 'Tell what people need on Mars'], ['launch-pad', 'Compare Earth and Mars'], ['ice-mine', 'Read a crater like a scientist'], ['rover-track', 'Put five moments in order']],
    'subj' => ['Science', 'Reading, science', 'Science, engineering', 'Vocabulary, science', 'Map skills, design'],
    'see' => ['Floods of water soften the noise', 'It travels folded up', 'A car with air inside'],
    'print' => ['Ten words to match', 'Which planet is it?', 'Ten hidden words'],
    'game' => ['/play/zoom/', 'What is the close-up?'],
    'ask' => [['people-1', 'What would you need in a home with no way to pop outside?'], ['guide', 'Would you want to live in this settlement?'], ['people-5', 'What would you miss most on Mars?'],
      ['people-2', 'What is the same on Earth and on Mars?'], ['people-3', 'Which building would you send first?']],
    'try' => ['Craters in a pan', 'What can a crater tell you about the rock that made it?', ['A deep pan', 'Flour, 1 inch (3 cm) deep', 'A little cocoa', 'Small stones', 'A ruler', 'Newspaper for the floor'],
      ['Spread the flour in the pan. Dust it with cocoa.', 'Drop one stone from low down, and one from high up.', 'Measure the craters. Look for rays of white flour.'],
      'A stone from higher up lands faster and digs a wider crater. It throws pale flour out from under the dark top, in rays, like the bright rays around some craters on the Moon. The Moon keeps its craters because it has no air, wind or rain to wear them away.',
      ['/worlds/future/ice-mine/', 'See an ice mine in a crater'], 'Do it outside if you can. Flour flies.'],
    'log' => ['Width of the crater', ['Dropped from low down', 'Dropped from high up'], 3],
    'past' => [['rover-track-1', '1971', 'Astronauts drive a car on the Moon', 'rover-track'], ['robot-helpers-3', '1997', 'A small rover rolls onto Mars', 'robot-helpers'], ['ice-mine-1', '2009', 'A crash into the Moon turns up water', 'ice-mine'],
      ['drone-taxi-1', '2021', 'A helicopter flies on Mars', 'drone-taxi'], ['printed-habitat-1', '2023', 'Four people move into a practice Mars home', 'printed-habitat']],
    'books' => [['Curiosity', 'Markus Motum', '2017', 'The story of a Mars rover, in big pictures.', '#b0502b'], ['Welcome to Mars', 'Buzz Aldrin', '2015', 'A man who walked on the Moon plans a home on Mars, with things to try.', '#3a4f86'],
      ['You Are the First Kid on Mars', 'Patrick O\'Brien', '2009', 'A trip to Mars in pictures, with you in it.', '#7a3f6a']],
  ],
  'jesus' => [
    'title' => 'Life of Jesus Unit Study: Free 5-Day Bible Plan for Kids',
    'desc' => 'A free life of Jesus unit study for ages 8 to 14: five days with the story of Jesus as the Bible tells it, two houses to build, printables and photos of real places.',
    'lead' => 'Five days with the story of Jesus, as the Bible tells it.',
    'alt' => 'A child stands before a tall, open gate of pearl in a golden city', 'story' => [2, 3],
    'goals' => [['bell-tower', 'Tell how Jesus was born'], ['light-crane', 'Retell the story of two builders'], ['garden-of-light', 'Tell what happened on the third day'], ['tree-of-life', 'Find five places in the story']],
    'subj' => ['Bible', 'Bible, reading', 'Bible, science', 'Vocabulary, memory', 'Map skills, design'],
    'see' => ['Luke 1:26–38', 'Luke 2:8–20', 'Matthew 2:1–12'],
    'learn' => ['sky-bridge', 'building-materials'], 'learnLines' => ['Luke 23:32–47', 'Matthew 27:57–28:8'],
    'print' => ['Ten words to match', 'Ten hidden words'],
    'game' => ['/play/puzzle/', 'Pick a picture'],
    'ask' => [['people-1', 'Why do you think the angels told shepherds first?'], ['guide', 'Which part of the story would you like to read again?'], ['people-5', 'What does "He has risen" mean?'],
      ['people-3', 'Which word would you like to explain to a friend?'], ['people-6', 'Read Revelation 21 and 22. Which of your pieces does the Bible describe?']],
    'try' => ['Two houses in the rain', 'Which house will stand, the one on the rock or the one on the sand?', ['A tray', 'A flat stone', 'Sand', 'Toy bricks', 'A cup of water', 'A Bible'],
      ['Put a flat stone and a heap of sand on a tray.', 'Build a small house on each.', 'Read Matthew 7:24–27 aloud, and pour the water like rain.'],
      'Jesus told this story about two builders. The house on the rock stood in the storm: "it did not fall, because its foundation was on the rock" (Matthew 7:25). He said that everyone who hears His words and acts on them is like the wise man who built it.',
      ['/worlds/heaven/light-crane/', 'Read "The wise builder"'], ''],
    'log' => ['What happened in the rain', ['The house on the rock', 'The house on the sand'], 1],
    'past' => [['welcome-hall-1', 'Bethlehem', 'No room in the inn', 'welcome-hall'], ['lantern-circle-1', 'By the Sea of Galilee', 'The light of the world', 'lantern-circle'], ['swan-boat-1', 'A boat from His time', 'Fishers of people', 'swan-boat'],
      ['sky-bridge-1', 'Jerusalem', 'The cross', 'sky-bridge'], ['garden-of-light-1', 'A garden tomb', 'I have seen the Lord!', 'garden-of-light']],
    'books' => [['Luke', 'In the Bible', '24 chapters', 'From the angel\'s message to the empty tomb.', '#7a2f3a'], ['John', 'In the Bible', '21 chapters', 'Living water, the bread of life and the good shepherd.', '#2f4a7a'],
      ['Revelation 21–22', 'In the Bible', '2 chapters', 'The city God promises.', '#8a6a1f']],
  ],
];
const UNIT_DAYS = [['Monday', 'Explore'], ['Tuesday', 'Take the tour'], ['Wednesday', 'Learn and try'], ['Thursday', 'Print'], ['Friday', 'Play']];

// One thing to do: address, picture, name, a short line.
$unitTile = fn($href, $pic, $name, $line) => '<li><a class="ut" href="' . $href . '"><span class="ut-pic">' . $pic . '</span><span class="ut-t">' . str_replace('neighborhoods', 'neighbor&shy;hoods', h($name)) . '</span><span class="ut-l">' . h($line) . '</span></a></li>';
// The picture and the name a game has on the Play page.
$gameArt = function ($href) {
  preg_match('~<a [^>]*>(<span class="pa .*</span>)<span class="play-text"><span class="play-title">(.*?)</span>~s', play_cards([$href], true), $m);
  if (!$m) fwrite(STDERR, "unit studies: no card for $href on the Play page\n");
  return [$m[1] ?? '', html_entity_decode($m[2] ?? '', ENT_QUOTES)];
};
// A sheet of our own that is printed with the unit, small. Before "make-classroom-pictures.sh units" has run there is an empty one.
$ownPic = fn($file) => is_file(PUB . "/assets/units/$file.webp") ? '<img class="sheet-pic" src="/assets/units/' . $file . '.webp" width="408" height="528" alt="" decoding="async" loading="lazy">' : '<span class="sheet-pic pk-blank"></span>';
$sheetName = fn($s) => str_ends_with($s, '-vocabulary') ? 'Vocabulary' : (str_ends_with($s, '-word-search') ? 'Word search' : sheet_label($s));

$unitCards = [];   // each unit's card under the other six: its week's main picture
foreach (array_keys(HOME_WEEKS) as $k => $id) {
  $star = current(array_filter(HOME_WEEKS[$id]['see'], fn($s) => $s[0] === '*'));
  $unitCards[$id] = pic_card(UNIT_STUDIES[$id][0], 'Week ' . ($k + 1), TEACH_UNITS[$id][0], [], card_art(TEACH_UNITS[$id][2], $star));
}
foreach (array_keys(HOME_WEEKS) as $k => $id) {
  $plan = HOME_WEEKS[$id];
  $U = UNIT_PAGES[$id];
  [$name, , $w, , , $more] = TEACH_UNITS[$id];
  [$path, $unitName, $topC, $topP] = UNIT_STUDIES[$id];
  $weekNo = $k + 1;
  $nameH = h($name);
  $nameLow = h(preg_match('~^(The|How|Nature) ~', $name) ? lcfirst($name) : $name);   // inside a sentence
  $h1 = h($unitName);
  $places = $WORLD_DATA[$w]['pages'];
  $placeName = fn($slug) => $places[$slug]['part'][1] ?? $places[$slug]['name'];

  // ---------- The five days ----------
  $tiles = [[], [], [], [], []];
  foreach ($plan['see'] as $i => $s) { $slug = ltrim($s, '*'); $tiles[0][] = $unitTile("/worlds/$w/$slug/", card_art($w, "*$slug"), $placeName($slug), $U['see'][$i]); }
  foreach ($TOURS as $tour => $t) if ($t['world'] === $w) break;
  $tiles[1][] = $unitTile("/tours/$tour/", tour_art($t), $t['h1'], count($t['stops']) . ' stops with a guide');
  $tiles[1][] = $unitTile("/stories/$w/", '<span class="la la-pic">' . story_img($w, $U['story'][0], $U['story'][1], '', '(max-width: 640px) 32vw, 260px', 'loading="lazy"') . '</span>', 'Read a picture story', 'Three short chapters');
  if ($id === 'jesus') $tiles[1][] = $unitTile('/worlds/heaven/story/', card_art('heaven', '*pearl-gate'), 'Read the whole story', count(array_filter($places, fn($r) => isset($r['part']))) . ' short parts');
  else {
    $folk = '';
    foreach (array_slice(array_keys($PEOPLE[$w]), 0, 3) as $i => $p) $folk .= '<span class="' . ($i === 1 ? 'la-m' : 'la-x') . '">' . person_img($w, $p, '90px') . '</span>';
    $tiles[1][] = $unitTile("/worlds/$w/people/", '<span class="la la-folk world-' . $w . '">' . $folk . '</span>', 'Meet the people', 'And guess who is who');
  }
  foreach (array_slice($U['learn'] ?? $plan['learn'], 0, 2) as $i => $s) {
    $tiles[2][] = isset($TEACH[$s]) ? $unitTile("/teachers/$s/", card_art(...array_slice(LESSON_CARDS[$s], 1)), LESSON_CARDS[$s][0], lesson_facts($s)[0]) : $unitTile("/worlds/$w/$s/", card_art($w, "*$s"), $placeName($s), $U['learnLines'][$i]);
  }
  [$tryName, $tryAsk, $tryNeed, $trySteps, $tryWhy, $tryMore, $tryCare] = $U['try'];
  $step = fn($n) => '<img src="/assets/units/' . $id . '-' . $n . '.svg" width="240" height="160" alt="" decoding="async" loading="lazy">';
  $tiles[2][] = $unitTile('#try', '<span class="la la-lab">' . $step(3) . '</span>', $tryName, 'Try it at home');
  foreach ($plan['print'] as $i => $s) $tiles[3][] = $unitTile("/teachers/worksheets/$s/", '<span class="la la-sheet">' . sheet_pic($s) . '</span>', $sheetName($s), $U['print'][$i]);
  if (count($tiles[3]) < 3) $tiles[3][] = $unitTile(SISTER_URL . 'memory-verses/', card_art('frames', 'medieval/gatehouse', 'heaven/lamp-tower', 'green/blossom-tree'), 'Memory verse cards', 'On our sister site');
  $build = substr(current(array_filter($more, fn($m) => str_starts_with($m, 'build:'))), 6);
  [$gamePic, $gameName] = $gameArt($U['game'][0]);
  $tiles[4] = [$unitTile("/worlds/$w/#hunt", '<span class="la la-tm world-' . $w . '"><span class="tm-pic tm-lens">' . thumb_img(thumb($w, $WORLDS[$w]['card'])) . '</span></span>', 'Map hunt', 'Find places from clues'),
    $unitTile("/play/city-builder/#challenge=$build", '<span class="la la-tm world-' . $w . '"><span class="tm-pic tm-town">' . challenge_img($build) . '</span></span>', 'Build ' . lcfirst(CHALLENGES[$build][0]), 'City Builder challenge'),
    $unitTile($U['game'][0], '<span class="ut-game">' . $gamePic . '</span>', $gameName, $U['game'][1])];
  $days = '';
  foreach (UNIT_DAYS as $d => [$dayName, $do]) {
    [$who, $ask] = $U['ask'][$d];
    if (count($tiles[$d]) !== 3) fwrite(STDERR, "unit $id: $dayName has " . count($tiles[$d]) . " things to do, not 3\n");
    $days .= '<li class="ud"><div class="ud-day"><h3><span class="ud-name">' . $dayName . '</span> ' . $do . '</h3><p>' . $U['subj'][$d] . '</p></div><ul class="ud-do">' . implode('', $tiles[$d]) . '</ul>'
      . '<div class="ud-ask' . ($who === 'guide' ? ' ud-guide' : '') . '">' . person_img($w, $who, '150px') . '<p><span class="sr-only">Talk about it: </span>' . h($ask) . '</p></div></li>';
  }

  // ---------- What they can do by Friday, the experiment ----------
  $goals = '';
  foreach ($U['goals'] as [$slug, $line]) {
    if (!thumb($w, $slug)) fwrite(STDERR, "unit $id: no small picture of $slug\n");
    $goals .= '<li>' . thumb_img(thumb($w, $slug), '', '') . '<span>' . h($line) . '</span></li>';
  }
  $steps = '';
  foreach ($trySteps as $i => $line) $steps .= '<li><span class="ul-pic">' . $step($i + 1) . '</span><p><b>' . ($i + 1) . '</b> <span>' . h($line) . '</span></p></li>';
  $need = implode('', array_map(fn($n) => '<li>' . h($n) . '</li>', $tryNeed));
  $care = $tryCare ? '<p class="ul-care"><b>For grown-ups:</b> ' . h($tryCare) . '</p>' : '';
  [$measure, $rows, $tries] = $U['log'];
  $log = '<table class="wk-paper up-log"><thead><tr><th>' . h($measure) . '</th>' . ($tries === 1 ? '<td></td>' : implode('', array_map(fn($n) => "<th>Try $n</th>", range(1, $tries)))) . '</tr></thead><tbody>'
    . implode('', array_map(fn($r) => '<tr><th>' . h($r) . '</th>' . str_repeat('<td></td>', $tries) . '</tr>', $rows)) . '</tbody></table>';
  if ($tries === 1) $log = str_replace('</th><td></td></tr></thead>', '</th><th>What I see</th></tr></thead>', $log);
  $tryNameH = h($tryName);
  $tryAskH = h($tryAsk);
  $tryWhyH = h($tryWhy);
  $tryMoreH = '<a href="' . $tryMore[0] . '">' . h($tryMore[1]) . ' <span aria-hidden="true">&rarr;</span></a>';

  // ---------- Everything to print: this page's own three sheets, the week's printables and their answer keys ----------
  $pack = '';
  foreach (['plan' => 'Week plan', 'try' => 'Experiment', 'mine' => 'Draw and write'] as $own => $label)
    $pack .= '<li><label><input type="checkbox" checked data-own="' . $own . '"><span class="pk-pic">' . $ownPic("$id-$own") . '</span><span class="pk-t">' . $label . '</span></label></li>';
  $keys = 0;
  foreach ($plan['print'] as $s) {
    $hasKey = current(array_filter($SHEETS, fn($r) => $r[0] === $s))[8] !== '';
    $keys += (int) $hasKey;
    $css = in_array($s, HUB_SCRIBE) ? 'hieroglyphs' : (in_array($s, HUB_ARMS) ? 'arms' : (in_array($s, HUB_MOSAIC) ? 'mosaic' : (in_array($s, HUB_AQUEDUCT) ? 'aqueduct-guide' : '')));   // the printable's own style sheet
    $pack .= '<li><label><input type="checkbox" checked data-sheet="' . $s . '"' . ($css ? ' data-css="/css/' . $css . '.css"' : '') . ($hasKey ? ' data-key' : '') . '><span class="pk-pic">' . sheet_pic($s) . '</span><span class="pk-t">' . h($sheetName($s)) . '</span></label></li>';
  }
  $packN = 3 + count($plan['print']) + $keys;

  // ---------- Five moments, ten words, three books ----------
  $photos = json_decode(file_get_contents(__DIR__ . "/photos/$w.json"), true);
  $photos = array_column(array_merge(...array_values($photos)), null, 'img');
  $past = '';
  foreach ($U['past'] as [$pic, $when, $what, $slug]) {
    $p = $photos[$pic] ?? null;
    if (!$p || !isset($places[$slug])) { fwrite(STDERR, "unit $id: no photo $pic or no place $slug\n"); continue; }
    $cap = h($PHOTO_CAPTIONS[$w][$pic]);
    $credit = h('Photo: ' . photo_author($p) . ', ' . $p['license']);
    $f = "/assets/photos/$w/$pic";
    [$pw, $ph] = getimagesize(PUB . "$f-800.webp");
    $past .= '<li><button type="button" class="lb" data-full="' . $f . '-1600.webp" data-title="' . $cap . '" data-credit="' . $credit . ', via Wikimedia Commons" data-download="' . "$w-$pic.webp" . '" aria-label="View full size: ' . $cap . '"><img src="' . $f . '-800.webp" width="' . $pw . '" height="' . $ph . '" alt="" loading="lazy" decoding="async"></button>'
      . '<p><b>' . h($when) . '</b><a href="/worlds/' . $w . '/' . $slug . '/">' . h($what) . '</a><small>' . $credit . '</small></p></li>';
  }
  $words = '';
  foreach ($VOCAB_ROWS[$w] as $e) $words .= '<li><details><summary>' . thumb_img(thumb($w, basename($e['p'], '.webp'))) . '<b>' . h($e['t']) . '</b></summary><p>' . h($e['d']) . ' <a href="' . $e['u'] . '">' . h($e['n']) . '</a></p></details></li>';
  $books = '';
  foreach ($U['books'] as [$title, $by, $year, $line, $color]) $books .= '<li><span class="bk" style="--bk:' . $color . '" aria-hidden="true"><span>' . h($title) . '</span></span><p><b>' . h($title) . '</b><span>' . h($by) . ', ' . h($year) . '</span>' . h($line) . '</p></li>';

  // ---------- Any day, the certificate, the other weeks ----------
  [$bibleTo, $bibleName, $biblePic] = $plan['bible'];
  $any = '';
  foreach ([
    [SISTER_URL . "$bibleTo/", 'wx-bible', thumb_img(thumb($w, $biblePic)), $bibleName, 'Bible lesson on our sister site'],
    $id === 'jesus' ? ['/teachers/story-of-jesus-bible-lesson/', 'wx-bible', thumb_img(thumb('heaven', 'scroll-library')), 'Bible lesson guide', 'For home or church'] : ['/teachers/worksheets/compare-four-cities-chart/', 'wx-sheet', sheet_pic('compare-four-cities-chart'), 'Compare seven cities', 'Fill in one column a week'],
    ["/play/passport/#pp-$w", 'wx-stamp', thumb_img(thumb($w, $WORLDS[$w]['face'] ?? 'people-1')), 'City passport', 'A stamp for every place'],
    ["/worlds/$w/", 'wx-bible', thumb_img(thumb($w, $WORLDS[$w]['card'])), 'The whole city', count($places) . ' places on one map'],
  ] as [$href, $cls, $pic, $title, $line]) $any .= '<li><a href="' . $href . '"><span class="wx-pic ' . $cls . '">' . $pic . '</span><span class="wx-text"><b>' . h($title) . '</b><span>' . h($line) . '</span></span></a></li>';
  $cert = certificate($w, 'finished the unit study', $name, 'Five days of exploring', 'Teacher');
  $others = implode('', array_diff_key($unitCards, [$id => 1]));
  $lead = h($U['lead']);
  $hero = story_img($w, $topC, $topP, $U['alt'], '(min-width: 1180px) 470px, (min-width: 861px) 40vw, 100vw', 'fetchpriority="high"');
  $wordsLine = implode(', ', array_map('h', $VOCAB_WORDS[$w]));
  $booksLine = implode('; ', array_map(fn($b) => h($b[0]) . ' (' . h($b[1]) . ')', $U['books']));
  $pastH = $id === 'jesus' ? 'Five places in the story' : 'Five moments to know';
  $booksH = $id === 'jesus' ? 'Read it in the Bible' : 'Books to look for at the library';
  $paperBooks = $id === 'jesus' ? 'Read more in the Bible' : 'Books';
  $from = 'Free to print and share. The Atlas of Cities, atlasofcities.org' . $path;
  $sheetTop = '<div class="wk-paper wk-top up-name"><p>Name</p><p>Date</p></div>';

  page($path, [
    'title' => $U['title'],
    'desc' => h($U['desc']),
    'class' => 'teachers hs up',
    'css' => ['teachers', 'homeschool', 'unit'],
    'js' => ['homeschool', 'unit'],
    'og' => is_file(PUB . "/assets/og/unit-$id.jpg") ? "unit-$id" : null,
    'ogAlt' => $unitName . ': a free plan for five days',
    'lightbox' => true,
    'body' => <<<HTML
<div class="world-{$w} up-page">
<div class="wrap">
  <nav class="crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/teachers/">Teachers &amp; Homeschool</a></li><li><a href="/teachers/homeschool/">Homeschool</a></li><li aria-current="page">{$nameH}</li></ol></nav>
</div>
<section class="wrap up-head">
  <div>
    <p class="up-no">Week {$weekNo} of 7</p>
    <h1>{$h1}</h1>
    <p class="lead">{$lead}</p>
    <ul class="hs-facts"><li>Free</li><li>Ages 8 to 14 (grades 3 to 8)</li><li>5 days</li><li>30 to 45 minutes a day</li></ul>
    <p class="up-go"><a class="btn" href="#week">Start with Monday</a> <a class="btn btn-quiet" href="#print">Print it all</a></p>
  </div>
  <p class="up-pic">{$hero}</p>
</section>
<section class="wrap up-can" aria-labelledby="can-h">
  <h2 id="can-h">By Friday your child can</h2>
  <ul>{$goals}</ul>
</section>
<div class="wrap weeks up-week" id="week">
  <section class="tu" id="{$id}" data-no="{$weekNo}" aria-labelledby="{$id}-h">
    <h2 id="{$id}-h"><span class="on-screen">The week, day by day</span><span class="wk-paper">{$nameH}: a plan for five days</span></h2>
    <div class="wk-paper wk-top"><p>Name</p><p>Date</p><span class="wk-scan">Scan to open<br>this week <img src="/assets/qr/week-{$id}.svg" width="96" height="96" alt="" loading="lazy" decoding="async"></span></div>
    <ol class="uds">{$days}</ol>
    <p class="wk-foot"><span class="wk-done" role="status"></span></p>
    <h3 class="tu-sub">Any day this week</h3>
    <ul class="wx">{$any}</ul>
    <div class="wk-paper wk-notes"><p><b>Ten words:</b> {$wordsLine}</p><p><b>{$paperBooks}:</b> {$booksLine}</p><p class="wk-from">{$from}</p></div>
  </section>
</div>
<section class="wrap up-try" id="try" aria-labelledby="try-h">
  {$sheetTop}
  <h2 id="try-h"><small>Try it at home</small> {$tryNameH}</h2>
  <p class="ul-ask">{$tryAskH}</p>
  <div class="ul-need"><h3>You need</h3><ul>{$need}</ul></div>
  <ol class="ul-steps">{$steps}</ol>
  {$care}
  <p class="wk-paper up-guess"><b>My guess:</b></p>
  {$log}
  <p class="wk-paper up-draw">Draw what you saw</p>
  <p class="wk-paper up-guess"><b>I think it happened because</b></p><p class="wk-paper up-guess"></p>
  <details class="ul-why"><summary>What happens, and why?</summary><p>{$tryWhyH}</p><p>{$tryMoreH}</p></details>
  <p class="wk-paper up-answer"><b>What happens, and why?</b> {$tryWhyH}</p>
  <p class="wk-paper wk-from">{$from}</p>
</section>
<section class="wk-paper up-mine">
  {$sheetTop}
  <h2>My page about {$nameLow}</h2>
  <p>A place I would like to visit</p><div class="up-box"></div>
  <p>I would go there because</p><div class="up-rule"></div><div class="up-rule"></div>
  <p>Three things I learned this week</p><div class="up-rule"><b>1</b></div><div class="up-rule"><b>2</b></div><div class="up-rule"><b>3</b></div>
  <p>Something I still want to know</p><div class="up-rule"></div>
  <p class="wk-from">{$from}</p>
</section>
<section class="wrap up-pack" id="print" aria-labelledby="print-h">
  <h2 id="print-h">Print the whole unit</h2>
  <ul class="pk">{$pack}</ul>
  <p class="pk-bar"><button type="button" class="btn pk-go" hidden>Print {$packN} pages</button> <label class="pk-key" hidden><input type="checkbox" checked data-keys> With answer keys</label> <span class="pk-tip" role="status">To keep it as a file, choose "Save as PDF" when the print window opens.</span></p>
  <noscript><p>Print this page for the first three sheets. The others are under Thursday.</p></noscript>
</section>
<section class="wrap up-past" aria-labelledby="past-h">
  <h2 id="past-h">{$pastH}</h2>
  <ol class="ups">{$past}</ol>
</section>
<section class="wrap up-words" aria-labelledby="words-h">
  <h2 id="words-h">Ten words to learn <small>Tap a card to see what it means</small></h2>
  <ul class="uw">{$words}</ul>
</section>
<div class="wrap up-two">
  <section class="up-books" aria-labelledby="books-h">
    <h2 id="books-h">{$booksH}</h2>
    <ul class="bks">{$books}</ul>
  </section>
  <section class="up-cert cert-box" aria-labelledby="done-h">
    <h2 id="done-h">All five days done?</h2>
    {$cert}
    <p><button type="button" class="btn js-print-cert" hidden>Print the certificate</button></p>
  </section>
</div>
<section class="wrap up-more" aria-labelledby="more-h">
  <div class="tu-head"><h2 id="more-h">Six more weeks</h2><p><a href="/teachers/homeschool/">See all seven side by side <span aria-hidden="true">&rarr;</span></a></p></div>
  <ul class="lcs" style="--n:6">{$others}</ul>
</section>
</div>
HTML,
    'ld' => [crumbs([['Home', '/'], ['Teachers & Homeschool', '/teachers/'], ['Homeschool', '/teachers/homeschool/'], [$name, $path]]),
      ['@context' => 'https://schema.org', '@type' => 'LearningResource', 'name' => $unitName, 'description' => $U['desc'], 'url' => url($path), 'inLanguage' => 'en', 'isAccessibleForFree' => true,
        'learningResourceType' => 'Unit study', 'educationalLevel' => 'Grades 3 to 8', 'typicalAgeRange' => '8-14', 'timeRequired' => 'P5D', 'about' => $name, 'teaches' => array_column($U['goals'], 1),
        'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => 'parent'], 'isPartOf' => ['@type' => 'CollectionPage', 'name' => 'Free homeschool unit studies', 'url' => url('/teachers/homeschool/')]]],
  ]);
}

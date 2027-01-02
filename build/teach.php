<?php
// Teachers & Schools: 27 guides, lessons and explainers built around the questions teachers,
// students and families search for. Each guide has a quick answer, sections, an FAQ (also
// published as FAQPage structured data), links into the building pages and plain-text sources.
//
// 'kind'  : Lesson, Project, Explainer or Guide (shown as a label)
// 'grades': suggested US grade range;  'time': classroom time;  'subjects': subject areas
// 'links' : building pages this guide uses, as 'world/slug'

require_once __DIR__ . '/cities.php';   // the City Builder's challenges and example cities

// Illustrations on the Artwork page, for the free images guide.
$ART_COUNT = count(glob(__DIR__ . '/../public/assets/artwork/*/*-thumb.webp'));

$TEACH_SOURCES = [
  'discovere'     => 'DiscoverE, "Engineers Week" and "Introduce a Girl to Engineering Day" (dates)',
  'nspe'          => 'National Society of Professional Engineers, "What Is a PE?"',
  'brit-aqueduct' => 'Encyclopaedia Britannica, "Aqueduct"',
  'frontinus'     => 'Frontinus, The Aqueducts of Rome (about AD 97)',
  'natgeo-aqueduct' => 'National Geographic History, "Aqueducts: Quenching Rome\'s Thirst" (2016)',
  'penn-aqueduct' => 'Kenneth D. Matthews on how Roman aqueducts were built, Penn Museum, Expedition magazine (1970)',
  'wiki-aqueduct' => 'Wikipedia, "List of aqueducts in the city of Rome" and "Pont du Gard"',
  'vitruvius'     => 'Vitruvius, On Architecture (1st century BC)',
  'teachengineering' => 'TeachEngineering (University of Colorado Boulder), "Do as the Romans: Construct an Aqueduct!"',
  'sh-insula'     => 'Smarthistory, "Roman domestic architecture: the insula"',
  'sh-pantheon'   => 'Smarthistory, "The Pantheon, Rome"',
  'brit-thermae'  => 'Encyclopaedia Britannica, "Thermae"',
  'brit-circus'   => 'Encyclopaedia Britannica, "Circus" and "Chariot racing"',
  'natgeo-circus' => 'National Geographic, "Inside the thrilling chariot races of ancient Rome\'s Circus Maximus"',
  'masic'         => 'Seymour, Masic and others, "Hot mixing: Mechanistic insights into the durability of ancient Roman concrete", Science Advances (2023)',
  'jackson'       => 'Jackson and others, study of Roman marine concrete, American Mineralogist (2017)',
  'cdc-water'     => 'US Centers for Disease Control and Prevention, "How Water Treatment Works"',
  'epa-water'     => 'US Environmental Protection Agency, "National Primary Drinking Water Regulations" (how cloudy filtered water may be) and "Information about Public Water Systems"',
  'epa-filter'    => 'US Environmental Protection Agency, "Water Filtration", a classroom activity for grades 4 to 8 (2004)',
  'epa-sense'     => 'US Environmental Protection Agency, WaterSense, "Statistics and Facts"',
  'usgs-water'    => 'US Geological Survey, Water Science School: pages on turbidity, groundwater, desalination and wastewater',
  'nyc-water'     => 'New York City Department of Environmental Protection, "Water Supply"',
  'delft-sink'    => 'Delft University of Technology, course notes on drinking water: how long particles take to sink',
  'towers'        => 'Practical Engineering, "How Water Towers Work" (2019)',
  'wiki-water'    => 'Wikipedia, "Water tower", "Water purification" and "Claude \'Bud\' Lewis Carlsbad Desalination Plant"',
  'who-water'     => 'World Health Organization, "Drinking-water" fact sheet, with the numbers of WHO and UNICEF for 2024',
  'epa-septic'    => 'US Environmental Protection Agency, "About Septic Systems"',
  'usfa'          => 'US Fire Administration, "National Fire Department Registry Summary" (2024)',
  'un-wup'        => 'United Nations, "World Urbanization Prospects: The 2018 Revision"',
  'apa'           => 'American Planning Association, "What Is Planning?" and "City by Design" resources for young people',
  'apa-lbcs'      => 'American Planning Association, "Land-Based Classification Standards": color codes for land uses on maps',
  'bls-planners'  => 'US Bureau of Labor Statistics, Occupational Outlook Handbook, "Urban and Regional Planners"',
  'uli'           => 'Urban Land Institute, "UrbanPlan" program for high schools',
  'pbs-e2'        => 'PBS, "e2 design" teacher guide, "Re-design your community" project',
  'nlc'           => 'National League of Cities, "Forms of Municipal Government"',
  'c3'            => 'National Council for the Social Studies, "College, Career, and Civic Life (C3) Framework"',
  'ngss'          => 'Next Generation Science Standards, MS-ETS1 Engineering Design',
  'benyus'        => 'Janine Benyus, "Biomimicry: Innovation Inspired by Nature" (1997)',
  'asknature'     => 'Biomimicry Institute, AskNature database and Youth Design Challenge',
  'mestral'       => 'Lemelson-MIT Program, "George de Mestral: Velcro"',
  'nasm-wright'   => 'Smithsonian National Air and Space Museum, "The Wright Brothers: The Invention of the Aerial Age" (wing warping)',
  'mit-sunflower' => 'MIT News, "Sunflowers inspire more efficient solar power plant" (2012), on Noone, Torrilhon and Mitsos in Solar Energy',
  'nakatsu'       => 'Japan for Sustainability, interview with Eiji Nakatsu on the 500 Series train (2005)',
  'boxfish'       => 'Van Wassenbergh and others, "Boxfish swimming paradox resolved", Journal of the Royal Society Interface (2015)',
  'shaw'          => 'Calderdale Museums, "Percy Shaw"',
  'asme-termites' => 'ASME, "How Do Termite Mounds Regulate Temperature?"',
  'mit-fog'       => 'MIT News, "Out of thick air" (2011), on harvesting fog',
  'osu-mosquito'  => 'Ohio State News, "Looking to mosquitoes for a way to develop painless microneedles"',
  'jlc-lotus'     => 'JLC, "Mimicking Nature, Sto Offers a Self-Cleaning Coating"',
  'lotus-class'   => 'TeachEngineering, "Exploring the Lotus Effect" and "Using Nature as the Solution: Biomimicry in Engineering"',
  'epa-green'     => 'US Environmental Protection Agency, "Green Infrastructure"',
  'epa-heat'      => 'US Environmental Protection Agency, "Heat Island Effect"',
  'nasa-mars'     => 'NASA, Mars facts (atmosphere, gravity, temperature and day length)',
  'nasa-moxie'    => 'NASA Jet Propulsion Laboratory, MOXIE results (2021-2023)',
  'nasa-eclss'    => 'NASA, "Environmental Control and Life Support System" and 98% water recovery (2023)',
  'nasa-iss'      => 'NASA, "International Space Station facts and figures"',
  'nasa-veggie'   => 'NASA, "Veggie" plant growth system',
  'nasa-hrp'      => 'NASA Human Research Program, five hazards of human spaceflight',
  'nasa-chapea'   => 'NASA, Crew Health and Performance Exploration Analog (CHAPEA)',
  'cc'            => 'Creative Commons, "Recommended practices for attribution" and the CC BY 4.0 license',
  'oldenburg'     => 'Ray Oldenburg, "The Great Good Place" (1989)',
  'jacobs'        => 'Jane Jacobs, "The Death and Life of Great American Cities" (1961)',
  'ostrom'        => 'Elinor Ostrom, "Governing the Commons" (1990)',
  'brit-pyramids' => 'Encyclopaedia Britannica, "Pyramids of Giza"',
  'lehner'        => 'Mark Lehner, "The Complete Pyramids" (1997)',
  'tallet'        => 'Pierre Tallet and Mark Lehner, "The Red Sea Scrolls" (2021), on the papyri of Merer found at Wadi al-Jarf',
  'fall-sand'     => 'Fall, Bonn and colleagues, "Sliding Friction on Wet and Dry Sand", Physical Review Letters (2014)',
  'brit-egypt'    => 'Encyclopaedia Britannica, "Ancient Egypt"',
  'prices-janssen' => 'Jac. J. Janssen, "Commodity Prices from the Ramessid Period" (1975)',
  'prices-world-eras' => 'World Eras, "Prices of Commodities" (Encyclopedia.com)',
  'prices-mcdowell' => 'A. G. McDowell, "Village Life in Ancient Egypt: Laundry Lists and Love Songs", page 75',
  'bm-egypt'      => 'The British Museum, ancient Egypt collection and teaching resources',
  'bsb'           => 'The Berean Standard Bible (2023), placed in the public domain',
  'brit-castle'   => 'Encyclopaedia Britannica, "Castle" and "Motte-and-bailey"',
  'brit-middle'   => 'Encyclopaedia Britannica, "Middle Ages"',
  'brit-manor'    => 'Encyclopaedia Britannica, "Manorialism" and "Serfdom"',
  'brit-guild'    => 'Encyclopaedia Britannica, "Guild" and "Apprenticeship"',
  'brit-fair'     => 'Encyclopaedia Britannica, "Fair" and "Market"',
  'un-gwynedd'    => 'UNESCO World Heritage Centre, "Castles and Town Walls of King Edward in Gwynedd"',
  'nt-bodiam'     => 'National Trust, "History of Bodiam Castle"',
  'eh-wharram'    => 'English Heritage, "History of Wharram Percy Deserted Medieval Village"',
  'assize-bread'  => 'The Assize of Bread and Ale (England, about 1266)',
];

// The ten things every city needs, for the guide /teachers/what-does-a-city-need/ (build/teachpages.php), its matching
// worksheet and its poster (build/classroom.php; the poster picture is drawn by tools/make-need-poster.sh from the same words).
// Each: [name, short name, what it does, buildings, picture for its tile, the same need long ago, today and in space].
// A picture's own words go after a bar where the building's name does not say what it has to do with the need.
// The City Builder's own ten needs are $NEEDS in build/play.php: they differ a little, and the guide says so.
$CITY_NEEDS = [
  'water'  => ['Clean water and sewers', 'Clean water', 'Pipes bring clean water in and carry dirty water out. Treatment plants clean it on the way in, and again on the way out.',
    'Water tower, treatment plant, pumping station', 'roman/public-fountain', ['roman/aqueduct', 'modern/water-system', 'future/water-recycler']],
  'energy' => ['Energy', 'Energy', 'Electricity and heat run the lights, the elevators, the hospital and the water pumps.',
    'Power plant, substation, solar farm', 'future/power-tower', ['medieval/windmill', 'modern/skyscraper|Skyscraper elevators', 'future/power-tower']],
  'move'   => ['Ways to get around', 'Transport', 'Streets, sidewalks, bike lanes, buses and trains take people to work and school, and bring in everything the shops sell.',
    'Bus station, train station, bridge', 'modern/taxi', ['roman/ox-cart', 'modern/taxi', 'future/drone-taxi']],
  'homes'  => ['Homes', 'Homes', 'Houses and apartments for big families, small families and people who live alone.',
    'House, apartment building', 'modern/apartment-building', ['roman/apartment-block', 'modern/apartment-building', 'future/printed-habitat']],
  'food'   => ['Food', 'Food', 'Most of it grows outside the city. Trucks, warehouses, markets and shops bring it to the table.',
    'Grocery store, market, bakery, warehouse', 'modern/corner-store', ['egypt/market', 'modern/corner-store', 'future/indoor-farm']],
  'health' => ['Health care', 'Health care', 'Nurses and doctors treat people who are sick, and give vaccines so that fewer people get sick.',
    'Hospital, clinic, pharmacy', 'modern/health-clinic', ['medieval/herb-garden|Herbs for medicine', 'modern/health-clinic', 'future/medical-bay']],
  'safety' => ['Safety', 'Safety', 'Firefighters, police officers and ambulance crews come when something goes wrong, day or night.',
    'Fire station, police station', 'modern/fire-lookout', ['medieval/watchtower', 'modern/fire-lookout', 'future/storm-shelter']],
  'learn'  => ['Schools and libraries', 'Schools', 'Children learn to read, count and ask good questions. Libraries are for everyone, at any age.',
    'School, library, college', 'modern/school', ['egypt/scribe-school', 'modern/school', 'future/science-lab']],
  'lead'   => ['Leaders and laws', 'Leaders', 'A mayor and a council decide things like where the next road goes and how to pay for it. People vote, and can speak up at meetings.',
    'Town hall, courthouse', 'modern/town-hall', ['roman/curia', 'modern/town-hall', 'future/civic-dome']],
  'meet'   => ['Parks and places to meet', 'Parks', 'Room to play, rest and see your neighbors. Trees also cool hot streets in summer.',
    'Park, square, community center', 'modern/park-pond', ['roman/forum', 'modern/park-pond', 'future/public-plaza']],
];

// The design a city project: its example city, days, team jobs, surprises and rubric. The guide shows them, and two of its
// printables (city-project-cards and city-project-rubric in classroom.php) are made from them.
// The example is a City Builder link; tools/make-classroom-pictures.sh makes its pictures.
const EXAMPLE_CITY = EXAMPLE_CITIES['riverside'][4];
// Every place's page prints as a fact sheet. One of each world, as pictures for the page of printables.
const FACT_SHEETS = ['egypt' => 'pyramid', 'roman' => 'amphitheater', 'medieval' => 'windmill', 'modern' => 'skyscraper', 'green' => 'treetop-village', 'future' => 'launch-pad', 'heaven' => 'pearl-gate'];
// [what the day is about, what to do, picture, link, link text]
$PROJECT_DAYS = [
  ['What does a city need?', 'List everything people need in a city. Then check the list against the ten needs.', 'modern/public-library', '/teachers/what-does-a-city-need/', 'See the ten needs'],
  ['Study an example', 'Each team explores one world and finds five buildings, and the need each one meets.', 'roman/forum', '/compare/', 'Compare seven worlds'],
  ['Choose a site', 'Draw the river, the hills and the low ground that could flood. Add a scale and an arrow for north.', 'green/waterfall-tower', '/teachers/worksheets/plan-a-city/', 'Print the grid'],
  ['Place what people need most', 'Water, homes, food, health care, schools and streets go on the map first.', 'modern/apartment-building', '/play/city-builder/', 'Try a layout online'],
  ['Make it a good place to live', 'Add parks, a library and a square to meet in. Check how far people have to walk.', 'modern/plaza-fountain', '', ''],
  ['Test it', 'Draw a surprise card, like a flood or a power cut. What has to change?', 'modern/fire-lookout', '/teachers/worksheets/city-project-cards/', 'Print the cards'],
  ['Present to the city council', 'The class is the council. Each member asks every team one question.', 'modern/town-hall', '/teachers/worksheets/city-project-rubric/', 'Print the rubric'],
  ['Look back (optional)', 'What would you change now that you have seen the other cities?', 'modern/school', '', ''],
];
// [job, what this person does, the question they keep asking, picture]
$CITY_JOBS = [
  ['City planner', 'Draws the map and decides what goes where.', 'Can people walk to it?', 'modern/people-2'],
  ['Engineer', 'Plans the water, power, streets and bridges.', 'What if it breaks?', 'modern/worker-2'],
  ['Environment officer', 'Looks after trees, water, air and waste.', 'Where does the rain go?', 'green/people-5'],
  ['Community advocate', 'Speaks for the people who live there.', 'Who is left out?', 'modern/people-1'],
];
// [surprise, what happens, picture]
$CITY_SURPRISES = [
  ['A flood', 'The river rises 6 feet (2 meters). Which buildings get wet?', 'egypt/sailing-boat'],
  ['A heat wave', 'It is 104 °F (40 °C) for a week. Where can people cool down?', 'egypt/palm-grove'],
  ['A power cut', 'There is no electricity for three days. What still works?', 'future/power-tower'],
  ['A fire', 'A fire starts at the edge of town. How does help get there?', 'modern/fire-lookout'],
  ['A new factory', 'It brings 500 jobs. Where will the workers live?', 'modern/warehouse'],
  ['Twice as many people', 'The city doubles in ten years. What do you build first?', 'modern/apartment-building'],
];
// Each row: what we look at, then what 4, 3, 2 and 1 points look like.
$CITY_RUBRIC = [
  ['Map', 'Clear, drawn to scale, every place labeled, with a key', 'Clear and labeled, with a key', 'Some labels or the key are missing', 'Hard to read'],
  ['Needs', 'All ten needs are met, close to where people live', 'All ten needs are met', 'Six to nine needs are met', 'Five needs or fewer are met'],
  ['Reasons', 'Every big choice is explained, and so is what the team gave up', 'Most big choices are explained', 'A few choices are explained', 'Choices are not explained yet'],
  ['Fair for everyone', 'Children, older people and people who use wheelchairs can reach everything', 'Most people can reach what they need', 'Some places can only be reached by car', 'Some homes are far from what people need'],
  ['Presentation', 'Everyone speaks, and the answers come from the plan', 'Everyone speaks, and most questions get an answer', 'One or two people do most of the talking', 'Hard to follow'],
];
const RUBRIC_POINTS = ['4 Excellent', '3 Good', '2 Getting there', '1 Just started'];

// "20 biomimicry examples for students": the examples in four groups. Each has two drawings of ours in
// public/assets/nature/ (tools/nature-art.py makes them).
// [drawing, plant or animal, what people made, what it does, how it was copied]
$NATURE = [
  'stick' => [
    ['burr', 'Burdock burr', 'Velcro', 'Tiny hooks catch on animal fur, so the seeds travel.', 'Engineer George de Mestral copied the hooks in the 1940s, after burrs stuck to his dog.'],
    ['gecko', 'Gecko', 'Sticky tape with no glue', 'Millions of tiny hairs on its toes let it climb walls and ceilings.', 'Dry tapes and robot grippers hold on, let go and leave nothing behind.'],
    ['mussel', 'Mussel', 'Glue that works in water', 'Its threads hold on to wet rocks in crashing waves.', 'New glues stick under water and inside the body.'],
    ['lotus', 'Lotus leaf', 'Self-cleaning paint', 'Tiny waxy bumps make water roll off, and the dirt goes with it.', 'Some house paints work the same way: rain washes the dirt off the wall.'],
  ],
  'move' => [
    ['kingfisher', 'Kingfisher', 'Bullet train nose', 'Its long, pointed beak dives into water with hardly a splash.', 'Japan\'s 500 Series train (1997) got a nose shaped like the beak. It leaves tunnels more quietly, and it used 15% less electricity than the train before it.'],
    ['owl', 'Owl', 'Quiet power arm for a train', 'Comb-like edges on its wing feathers make its flight almost silent.', 'The same train got tiny teeth on the arm that touches the power line, to cut the noise.'],
    ['bird', 'Birds', 'Airplane controls', 'They twist their wingtips to turn and keep their balance.', 'The Wright brothers twisted the wings of the first airplane (1903) to steer it.'],
    ['boxfish', 'Boxfish', 'Concept car', 'Its boxy body makes quick turns around a coral reef.', 'The Mercedes-Benz Bionic (2005) copied its shape to slip through the air. Later tests showed that the fish itself is built for turning, not for speed.'],
    ['maple', 'Maple seed', 'Spinning drone', 'It spins like a helicopter blade as it falls.', 'Small drones with a single wing spin as they fly.'],
    ['cat', 'Cat\'s eyes', 'Road reflectors', 'They shine back when light hits them in the dark.', 'Percy Shaw invented the road studs called cat\'s eyes in England in 1934. They shine in a car\'s headlights.'],
  ],
  'build' => [
    ['termites', 'Termite mound', 'Building that stays cool', 'Air moves in and out through its tunnels and tiny holes, a bit like breathing.', 'The Eastgate Centre in Harare, Zimbabwe (1996), moves air through the building instead of using ordinary air conditioning.'],
    ['web', 'Spider web', 'Windows birds can see', 'Some silk reflects ultraviolet light, which birds can see.', 'Window glass with ultraviolet lines, so birds don\'t fly into it.'],
    ['comb', 'Honeycomb', 'Light, strong panels', 'Six-sided wax cells hold the most honey with the least wax.', 'Honeycomb panels inside airplanes and doors.'],
    ['whale', 'Humpback whale', 'Bumpy fan blades', 'Bumps on the front edge of its flippers help it turn tightly.', 'Blades with bumpy edges for big fans, tested on wind turbines too.'],
    ['sunflower', 'Sunflower', 'Solar power plant', 'Its seeds are packed in spirals with no space wasted.', 'An MIT study (2012) set a power plant\'s mirrors in the same spirals, so they need less land.'],
    ['moth', 'Moth eye', 'Screens with no glare', 'Tiny bumps stop light bouncing off, so no shine gives the moth away.', 'Anti-glare coatings for screens and solar panels.'],
  ],
  'body' => [
    ['shark', 'Shark skin', 'Surfaces germs can\'t settle on', 'It is covered in tiny tooth-like scales.', 'A pattern of tiny ridges makes it hard for germs to settle. Racing swimsuits copied the scales too.'],
    ['mosquito', 'Mosquito', 'Gentler needles', 'Its thin, jagged mouthparts slide into skin with little pain.', 'Engineers are testing thin needles that hurt less.'],
    ['beetle', 'Namib desert beetle', 'Water from fog', 'Fog turns into drops on its bumpy back and rolls down to its mouth.', 'Nets and surfaces that collect drinking water from fog.'],
    ['morpho', 'Morpho butterfly', 'Color without dye', 'Its bright blue comes from tiny shapes in its wings, not from anything blue inside them.', 'Fabrics and screens that get their color the same way.'],
  ],
];
// Six things to test: [name, drawing, what you need, what to do, what to measure]
$NATURE_TESTS = [
  ['Leaves that stay clean', 'lotus', 'A big kale or cabbage leaf, a lettuce leaf, water, a dropper and pepper.', 'Shake pepper on both leaves. Add drops of water, then tilt each leaf.', 'How far do you tilt each leaf before the drops roll? Which one ends up cleaner?'],
  ['Hooks that hold', 'burr', 'Hook-and-loop tape, a paper cup, string, coins and a magnifier.', 'Look at both sides of the tape. Press them together, hang the cup from one side and add coins until it lets go.', 'How many coins does 1 inch of tape hold? And 2 inches?'],
  ['A dive with no splash', 'kingfisher', 'Modeling clay, a deep tub of water, a ruler and a phone or tablet.', 'Make three noses from the same amount of clay: flat, round, and long like a beak. Drop each one from the same height.', 'Film the splash in slow motion. How high does each one go?'],
  ['A box that breathes', 'termites', 'Two shoeboxes, a paper tube, two thermometers and a sunny window.', 'Cut a low opening in both boxes. Give one box a chimney. Put them both in the sun.', 'Read the thermometers every 5 minutes. Which box stays cooler?'],
  ['Seeds that spin', 'maple', 'Paper, scissors, a paper clip and a timer.', 'Cut a paper helicopter with two wings and clip the bottom. Drop it from the same height each time.', 'How long does it fly with long wings? And with short ones?'],
  ['The strongest tube', 'comb', 'Paper, tape and books.', 'Fold the same size of paper into tubes with three, four and six sides. Stand each one up and stack books on it.', 'How many books does each tube hold before it bends?'],
];
// The pairs on the matching worksheet (build/classroom.php), and the ideas on the design sheet: [drawing, what it is good at]
const NATURE_MATCH = ['kingfisher', 'burr', 'termites', 'cat', 'lotus', 'whale', 'bird', 'comb'];
const NATURE_IDEAS = [['termites', 'Stay cool'], ['gecko', 'Hold on tight'], ['lotus', 'Keep clean'], ['owl', 'Move quietly'], ['beetle', 'Save water'], ['comb', 'Strong but light']];

$TEACH = [

// ===================== Projects and lessons =====================
'design-a-city-project' => [
  'title' => 'Design a City Project: Day-by-Day Plan, Rubric, Printables',
  'h1' => 'Design a city project for grades 5 to 9',
  'desc' => 'A free design a city project for middle school: a plan for each day, team jobs, a grid to draw on, surprise cards and a one-page rubric. On paper or online.',
  'kind' => 'Project', 'grades' => '5-9', 'time' => '5 to 8 class periods', 'subjects' => 'Social studies, geography, math, civics',
  'quick' => 'Teams of three or four plan a city where people can live well. They study an example, draw a map with water, homes, food, jobs, streets and parks, test it with a flood or a power cut, then present it to a "city council" of classmates.',
  // [picture (public/assets/cities/), alt text, caption, link, link text]
  'hero' => ['riverside', 'A small city drawn as a map: two roads cross in front of tall buildings, shops and houses, and a bridge leads over a river with a sailing boat, a farm and a windmill.',
    'Riverside, an example made in the free City Builder. It meets all ten needs.', '/play/city-builder/#city=' . EXAMPLE_CITY, 'Open it and change it'],
  'sections' => [
    ['The plan, day by day', ['days' => true]],
    ['Team jobs', ['Give every student a job. In a team of three, one person takes two.'], ['jobs' => true], ['btn' => ['/teachers/worksheets/city-project-cards/', 'Print the job and surprise cards']]],
    ['Three ways to build it', ['cards' => [
      ['/teachers/worksheets/plan-a-city/', 'On paper', 'Draw it', 'Grid paper, a ruler and colored pencils. One square can stand for 100 meters.', 'sheets/plan-a-city'],
      ['', 'In 3D', 'Build a model', 'Small boxes, paper tubes and bottle caps on a cardboard base. Draw the streets before you glue.', 'modern/building-materials'],
      ['/play/city-builder/', 'Online', 'Use the City Builder', 'Free, with no account. A checklist shows what the city still needs.', 'cities/riverside'],
    ]], [
      'Color the map by use, as city planners do, and add a key. Yellow for homes, red for shops, blue for schools and public buildings and green for parks is easy to read.',
    ], ['draw' => 'class_band']],
    ['Rubric', ['Five things to look at, four points each, 20 points in all.'], ['table' => 'city-rubric'], ['btn' => ['/teachers/worksheets/city-project-rubric/', 'Print the rubric']]],
    ['Math and science in the project', [], ['list' => [
      'Scale: a square 100 meters wide covers 10,000 square meters, or one hectare.',
      'Walking time: at 5 kilometers an hour, one kilometer takes 12 minutes.',
      'Homes: how much land do 100 families need in houses, and how much in apartments?',
      'Rain: which ground soaks it up, and where does the rest go?',
    ]]],
    ['Why it works', [
      'There is no single right answer, so students have to explain what they chose and what they gave up. Real planners do that every day. The Urban Land Institute\'s UrbanPlan program for high schools and PBS\'s "Re-design your community" project are built on the same idea.',
    ]],
  ],
  'faq' => [
    ['What should a design a city project include?', 'A labeled map with a scale and a key, the ten things every city needs, a reason for each big choice, and a plan for at least one emergency.'],
    ['How do you make a city for a school project at home?', 'Start with grid paper or a piece of cardboard. Draw the river and the streets first, add homes, then put a school, a shop, a clinic and a park close to them. Small boxes make good buildings.'],
    ['What grade is a design a city project best for?', 'It works well from grade 5 to grade 9. Younger students can focus on needs and maps. Older students can add budgets, zoning, population growth and climate risks.'],
    ['How long does it take?', 'Plan for 5 to 8 class periods. For a two-day version, give teams the grid and the list of ten needs, build on the first day and present on the second.'],
    ['Can students do it online?', 'Yes. The City Builder on this site is free and needs no account. Students can save a picture of their city, print it or share it with a link.'],
    ['What standards does it support?', 'It supports geography, civics and economics inquiry in the C3 Framework, and engineering design practices in the Next Generation Science Standards (MS-ETS1), when students define criteria and test their designs.'],
  ],
  'links' => ['modern/town-hall', 'modern/apartment-building', 'modern/park-pond', 'roman/forum', 'green/garden-court', 'future/habitat-cluster'],
  'og' => 'design-a-city-project', 'ogAlt' => 'Design a city project: a small city with a river, drawn as a map',
  'sources' => ['uli', 'pbs-e2', 'apa', 'apa-lbcs', 'c3', 'ngss'],
],

'city-builder-challenges' => [
  'title' => '16 City Building Challenges for Students: Free Online Game',
  'h1' => '16 city building challenges for students',
  'desc' => 'Sixteen city building challenges for students, from a Roman town to a city without cars. Share each one by link or QR code. Free online city builder, no accounts.',
  'kind' => 'Online activity', 'grades' => '2-8', 'time' => 'One class period', 'subjects' => 'Social studies, city planning',
  'quick' => 'Each challenge opens in our free City Builder with a goal, such as a Roman town, a base on Mars or two bridges over one long river. A checklist shows what is still missing, and orange signs on the map show what to fix. Share a challenge by link or QR code, and students can start building. They need no account.',
  'og' => 'city-builder', 'ogAlt' => 'A castle town, a Roman town and a Mars base made in the free City Builder',
  'pin' => 'medieval/royal-castle',
  'hero' => ['three-cities', 'Three cities drawn as maps: a Roman town, a castle town and a Mars base.',
    'Made in the free City Builder: Aurelia, Oakwell and Red Valley.', '/play/city-builder/', 'Build your own city'],
  'next' => ['/teachers/design-a-city-project/', 'Longer project', 'Design a city project', 'takes a week: teams plan a city, build it and present it.'],
  'sections' => [
    ['Build a city from one world', ['challenges' => ['castle-town', 'roman-town', 'nile-town', 'mars-base', 'heaven-city', 'forest-city']]],
    ['Think like a city planner', ['challenges' => ['home-street', 'no-cars', 'two-bridges', 'flood-safe', 'ring-road', 'walking-city']]],
    ['Mix all seven worlds', ['challenges' => ['green-city', 'waterfront', 'small-village', 'time-travel']]],
    ['How to run it in class', ['ordered' => true, 'list' => [
      'Pick one challenge. Share its link, or print the cards and let students scan the code.',
      'Give students 15 to 20 minutes to build, alone or in pairs. The goals and the checklist change with every piece, and an orange sign marks a square that breaks a goal.',
      'Stop once in the middle. Ask what is missing, and show the class that tapping a need lists every piece that meets it.',
      'Students name their city. Then they print it, with three questions to answer, or copy its link and hand that in.',
      'Paste all the links into the class map. Show the cities one by one, and talk about the question on the card.',
    ]], ['draw' => 'class_band']],
    ['The city is finished. Now what?', ['Everyone draws a surprise and changes their city until it can handle it. Then ask what they had to give up for it.'], ['draw' => 'surprise_band']],
    ['Example cities', ['Open one on the big screen to show how the City Builder works. Students can change it too: it becomes their own copy.'], ['cities' => true]],
  ],
  'faq' => [
    ['Is the City Builder free?', 'Yes. It is free, with no ads, and students do not need an account.'],
    ['What do students need?', 'A computer, a tablet or a phone with a web browser. There is nothing to install.'],
    ['How do students hand in their city?', 'They can print it, save a picture of it, or copy its link and paste it into an assignment. The link opens the same city on any device, and the class map shows the cities of a whole class together.'],
    ['What if students share a device?', 'A challenge link starts a new city. The one before it is kept under My cities, in the same browser, so each student can come back to their own.'],
    ['How long does a challenge take?', 'Plan on one class period: 15 to 20 minutes to build, then time to share and talk. The ones marked Tricky take the most thought.'],
    ['What do students learn?', 'What every city needs, from water and homes to safety and nature, and how people met those needs in other times and places. The planner challenges add streets, bridges, floods and walking. Students also learn to plan with limits, as city planners do.'],
  ],
  'links' => [],
  'sources' => [],
],
'engineers-week-activities' => [
  'title' => 'Engineers Week Activities for Students: Free 5-Day Plan',
  'h1' => 'Engineers Week activities for your class',
  'desc' => 'Free Engineers Week activities for grades 3 to 8: a paper bridge, an aqueduct, clean water and a city in a storm. On day 5 another team inspects your work.',
  'css' => ['eweek'],
  'kind' => 'Project', 'grades' => '3-8', 'time' => '5 class periods', 'subjects' => 'Science, engineering, math, teamwork',
  'quick' => 'Four days of building, with one test and one number a day. On the fifth day the teams swap seats, look for the weakest place in what another team made, and sign it or send it back. You need paper, books, pennies and a few screens. Engineers Week 2027 is February 21 to 27.',
  'next' => ['/teachers/design-a-city-project/', 'Have more time?', 'Design a city project', 'Teams plan a whole city and present it to a council of classmates.'],
  'sections' => [
    ['The five days', ['Plan 15 minutes to build and test, 10 to change one thing, 10 for the second test and 5 for the log. End every day with something for the table on day 5: the best bridge in an envelope, or a printout, a screenshot or a sketch.'], ['draw' => 'eweek_days']],
    ['The one rule of the week', [
      'Test it, change one thing, test it again. If a team changes three things at once and the bridge gets stronger, nobody can say which one helped. Both numbers go into the log, also when the second one is worse.',
    ], ['btn' => ['/teachers/worksheets/engineers-log/', 'Print the engineer\'s log']]],
    ['Day 1: one sheet of paper, three bridges', ['Let the teams try for ten minutes before you show them this.'], ['draw' => 'eweek_bridges'], [
      'Ask why it works. A flat sheet bends easily. In a fold, part of the paper stands on its edge, and that way it is much harder to bend. Look for the same zigzag inside the wall of a cardboard box.',
    ]],
    ['Day 5: sign it, or send it back', [
      'In every US state, only a licensed professional engineer may sign and seal engineering plans. So before the teams move, ask them one thing: would you put your own name on this?',
    ], ['draw' => 'eweek_inspection'], ['These times fit six teams. Work that comes back is normal, so say that before you start.']],
    ['Less time, or more', [], ['table' => [
      ['You have', 'Do this'],
      ['One class period', 'Day 1, and let the next table count the pennies for the second test.'],
      ['Two class periods', 'Day 1 and day 4. At the end, the next team inspects and signs. Skip the fix.'],
      ['One screen for the class', 'Do days 2 and 3 together on the big screen: the class votes on every step. Day 4 works on paper.'],
      ['No screens at all', 'Every day has a paper version. On day 3, count the steps you had in the right place.'],
      ['Another day', 'Each team draws a surprise card and changes its city until it can handle it.'],
    ]], ['draw' => 'surprise_band']],
  ],
  'faq' => [
    ['When is Engineers Week?', 'In 2027 it runs from February 21 to 27, and Introduce a Girl to Engineering Day is February 25. In 2028 it runs from February 20 to 26. DiscoverE, the group behind Engineers Week, lists the dates of the coming years.'],
    ['What do I need for the week?', 'For each team: about six sheets of printer paper, two piles of books, about 100 pennies or other small coins of one kind, one log and a pencil. For days 2 to 4, a computer, tablet or phone for each team, or the printables.'],
    ['How do I grade it?', 'Look at the log. Did the team change one thing at a time, write down both numbers, and say which change helped most and why? A bridge that fell early can have the best log in the class.'],
    ['Do students need an account?', 'No. All the games and printables here are free, and nobody signs up.'],
    ['Does it fit the Next Generation Science Standards?', 'It fits engineering design in grades 3 to 5 (3-5-ETS1) and middle school (MS-ETS1): students work with limits, test, change one thing and compare results.'],
  ],
  'links' => ['modern/tower-crane', 'roman/aqueduct', 'modern/water-system', 'roman/crane', 'modern/town-hall', 'egypt/lifting-lever'],
  'og' => 'engineers-week', 'ogAlt' => 'A paper bridge folded like a fan between two piles of books, with five stacks of pennies on it',
  'pin' => 'modern/tower-crane',
  'sources' => ['discovere', 'nspe', 'ngss'],
],
'build-a-roman-aqueduct' => [
  'title' => 'Roman Aqueduct Model for Kids: Build One That Really Works',
  'h1' => 'Build a Roman aqueduct model: a STEM project for kids',
  'desc' => 'How kids can build a Roman aqueduct model that really carries water: six steps in pictures with cardboard, tape and books, what to fix, and a test sheet.',
  'css' => ['aqueduct-guide'], 'wide' => ['aqueduct_challenge', 'challenge', 'The challenge'],
  'next' => ['/teachers/how-did-roman-aqueducts-work/', 'Read first', 'How did Roman aqueducts work?', 'The real thing, explained for kids, before you build.'],
  'kind' => 'Project', 'grades' => '4-8', 'time' => '2 to 3 class periods', 'subjects' => 'Science, engineering, history, math',
  'quick' => 'Teams build a channel from cardboard, tape and plastic that carries water from a high "spring" to a cup in the "city" using only gravity. The challenge is to keep a gentle, steady slope across a gap, just as Roman engineers did.',
  'sections' => [
    ['Materials for each team', [], ['draw' => 'aqueduct_needs']],
    ['Six steps', [], ['draw' => 'aqueduct_steps']],
    ['What went wrong?', [], ['table' => [
      ['What you see', 'Why', 'Try this'],
      ['The water stops', 'The channel is flat, or it sags', 'Raise the spring a little, or add a support'],
      ['It splashes over the side', 'It runs too fast', 'Lower the spring, or make the walls higher'],
      ['It drips at a joint', 'There is a gap under the tape', 'Lay the upper piece over the lower one, then tape'],
      ['The bridge wobbles', 'Its feet are too narrow', 'Tape them to the tray, or add books'],
    ]]],
    ['The real science: a gentle slope', [
      'Measure how far your channel goes down, and divide that by its length. This is its slope. 1 centimeter down in 30 is 1/30.',
      'The Romans needed far less. The aqueduct to Nîmes, with the famous Pont du Gard, is about 50 kilometers long and drops only around 12 meters: 1 centimeter for every 40 meters.',
    ]],
    ['Discussion questions', [], ['list' => [
      'Why did the Romans keep most aqueducts underground?',
      'What happened when your slope was too steep, or too flat?',
      'How does your city get its water today, and does it use pumps, gravity or both?',
      'Why might arches be a strong shape for carrying a heavy channel?',
    ]]],
  ],
  'faq' => [
    ['How did Roman aqueducts move water without pumps?', 'They used gravity. The channel sloped very gently downhill all the way from the source to the city, so water flowed on its own.'],
    ['What materials do you need to build a model aqueduct?', 'Cardboard or card, plastic wrap or foil to waterproof it, tape, cups, books or boxes for supports, and water. A tray underneath keeps the classroom dry.'],
    ['How do you make a Roman aqueduct model for kids?', 'Fold card into a U-shaped channel, line it with plastic wrap, and rest it on stacks of books that get a little lower at each step. Pour a cup of water in at the high end and measure how much reaches the cup at the low end.'],
    ['What is a good gradient for a model aqueduct?', 'Start with a drop of about 1 centimeter for every 30 centimeters of channel and adjust. Students will discover that a gentle slope gives a steadier flow than a steep one.'],
    ['Which real aqueduct can students study?', 'The Pont du Gard in France and the aqueduct of Segovia in Spain are famous survivors. See the Aqueduct page on this site for photos.'],
  ],
  'links' => ['roman/aqueduct', 'roman/public-fountain', 'roman/building-materials', 'modern/water-system', 'green/spring-circle', 'future/water-recycler'],
  'sources' => ['teachengineering', 'brit-aqueduct', 'frontinus', 'ngss'],
],

'roman-engineering-lesson' => [
  'title' => 'Roman Engineering Lesson: Arches, Concrete, Roads and Domes',
  'h1' => 'Roman engineering: arches, concrete, roads and domes',
  'desc' => 'A ready-to-teach lesson on Roman engineering: how arches, concrete, roads, domes and cranes worked, with activities and discussion questions.',
  'next' => ['/worlds/roman/crane/#lift', 'Try it', 'Lift a temple stone', 'with a treadwheel crane. Pick one, three or five pulleys and count the steps.'],
  'kind' => 'Lesson', 'grades' => '6-10', 'time' => '1 to 2 class periods', 'subjects' => 'History, engineering, physics',
  'quick' => 'Roman engineers combined the arch, a strong concrete made with volcanic ash, careful surveying and human-powered cranes to build aqueducts, roads, domes and amphitheaters, many of which still stand nearly 2,000 years later.',
  'sections' => [
    ['Lesson goal', [
      'Students explain how four Roman engineering ideas worked, and why some Roman structures have lasted so long.',
    ]],
    ['1. The arch', [
      'An arch carries weight around its curve and down into its supports, pushing the stones together instead of pulling them apart. Stone is very strong when squeezed, so arches let Romans span gaps for bridges, aqueducts and the outer walls of the Colosseum. The central wedge-shaped stone at the top is the keystone.',
    ]],
    ['2. Roman concrete', [
      'Roman concrete was made with lime, water, volcanic ash called pozzolana, and chunks of stone or brick. It could be poured into molds to make walls, vaults and domes. The Pantheon\'s dome, about 43 meters across, is made of it and is still one of the largest unreinforced concrete domes in the world.',
      'Scientists are still studying why it lasts. A 2023 study suggested that small lumps of lime in the mix may help cracks seal themselves when water seeps in.',
    ]],
    ['3. Roads and surveying', [
      'Roman roads were built in layers, from coarse stone at the bottom to fitted paving stones on top, with a curved surface so rain drained off. Surveyors used tools such as the groma to lay out straight lines. The Via Appia, begun in 312 BC, can still be walked today.',
    ]],
    ['4. Cranes and lifting', [
      'The architect Vitruvius described cranes using pulleys and a large treadwheel that workers walked inside. Pulleys trade distance for force, so a few people could lift heavy stone blocks.',
    ]],
    ['Activity: test the arch', [
      'Give pairs a strip of card. First lay it flat across two books and add coins until it sags. Then curve it into an arch between the books, held in place at the ends, and add coins again. Which holds more, and why?',
    ]],
  ],
  'faq' => [
    ['Why do Roman buildings last so long?', 'Good design, durable materials and careful building. Arches keep stone in compression, and Roman concrete is very durable; researchers think lime lumps in the mix may help it heal small cracks.'],
    ['What is Roman concrete made of?', 'Lime, water, volcanic ash (pozzolana) and chunks of rock or broken brick. Some mixes even set underwater, which helped in building harbors.'],
    ['Did the Romans invent the arch?', 'No. Earlier peoples built arches, but the Romans used them on a huge scale in bridges, aqueducts and buildings, often together with concrete.'],
  ],
  'links' => ['roman/aqueduct', 'roman/pantheon', 'roman/amphitheater', 'roman/crane', 'roman/building-materials', 'roman/inn'],
  'sources' => ['sh-pantheon', 'masic', 'jackson', 'vitruvius', 'brit-aqueduct'],
],

'daily-life-in-ancient-rome' => [
  'title' => 'Daily Life in Ancient Rome: Homes, Food, Water and Baths',
  'h1' => 'What was daily life like in ancient Rome?',
  'desc' => 'Daily life for ordinary people in ancient Rome: apartment homes, street food, water from fountains, toilets, baths and chariot races, with questions.',
  'kind' => 'Explainer', 'grades' => '5-12', 'time' => '20-minute read', 'subjects' => 'History',
  'quick' => 'Most people in the city of Rome rented rooms in crowded apartment blocks called insulae. They fetched water from street fountains, bought ready-made food from snack bars, used shared public toilets, and went to the public baths to wash and meet friends.',
  'next' => ['/play/chariot-race/', 'Play', 'Race a chariot', 'around a Roman circus. One to four players on one screen.'],
  'sections' => [
    ['Where people lived', [
      'Wealthy families lived in a domus, a private house built around open courtyards. Most people lived in insulae: apartment blocks several stories high with shops on the ground floor. The best apartments were on the lower floors. Upper floors were cheaper, smaller, hotter and more dangerous, especially because of fire.',
    ]],
    ['Water and toilets', [
      'Aqueducts brought fresh water into the city, but only wealthy homes had it piped in. Everyone else filled jars at public fountains on street corners. Many people used public latrines: long stone benches with holes, shared by many people at once, with water flowing beneath to carry waste away. Well-preserved latrines can still be seen at Ostia and Pompeii.',
    ]],
    ['Food', [
      'Many apartment dwellers had no kitchen, and cooking fires upstairs were dangerous, so people bought hot food from snack bars called thermopolia, which had counters with built-in jars. Bread, porridge, beans, lentils, olives, cheese and fish sauce were everyday foods. For long periods, the government handed out free or cheap grain to many citizens.',
    ]],
    ['The baths', [
      'Going to the public baths was part of almost every Roman\'s day. Entry was cheap. Bathers moved through warm, hot and cold rooms, scraped oil off their skin with a curved tool called a strigil, exercised, met friends and did business.',
    ]],
    ['A day at the races', [
      'Chariot racing was the most popular sport in Rome. At the Circus Maximus, 150,000 people or more cheered for one of four teams: Red, White, Blue or Green. A race was seven laps, and a big day had 24 of them.',
    ]],
    ['Questions for students', [], ['list' => [
      'Which part of Roman daily life would you find hardest? Why?',
      'Why were the best Roman apartments on the lower floors, when today the top floors are often the most expensive?',
      'What modern places do the same jobs as the Roman baths?',
    ]]],
  ],
  'faq' => [
    ['Did Romans have toilets?', 'Yes. Wealthy homes sometimes had private latrines, and cities had public latrines with shared seating, flushed by running water from the aqueducts.'],
    ['Did ancient Romans live in apartments?', 'Yes. Most people in Rome rented rooms in apartment blocks called insulae, which were several stories high with shops on the ground floor.'],
    ['What did ordinary Romans eat?', 'Mostly bread, porridge, beans, lentils, vegetables, olives and cheese, with fish sauce for flavor. Many bought ready-made food from street snack bars.'],
  ],
  'links' => ['roman/apartment-block', 'roman/domus', 'roman/street-food', 'roman/public-baths', 'roman/shop', 'roman/circus'],
  'sources' => ['sh-insula', 'brit-thermae', 'frontinus', 'brit-circus', 'natgeo-circus'],
],

'how-did-roman-aqueducts-work' => [
  'title' => 'How Did Roman Aqueducts Work? Explained for Kids',
  'h1' => 'How did Roman aqueducts work?',
  'desc' => 'How Roman aqueducts worked, explained for kids in pictures: the parts from the spring to the city with a quiz, how they were built, and a free game.',
  'og' => 'aqueduct', 'ogAlt' => 'A Roman aqueduct from the side: water runs from a spring in the hills through a tunnel and over a bridge of arches to a city.',
  'css' => ['crane', 'aqueduct-guide'], 'js' => ['parts'], 'wide' => ['aqueduct_parts', 'parts', 'The parts of an aqueduct'],
  'kind' => 'Explainer', 'grades' => '4-12', 'time' => '10-minute read', 'subjects' => 'History, science',
  'quick' => 'Roman aqueducts used gravity. Engineers built a channel that sloped very gently downhill from a spring or river in the hills to the city. Most of it ran underground; arches carried it across valleys. In the city, the water was split into pipes for fountains, baths and some homes.',
  'next' => ['/teachers/build-a-roman-aqueduct/', 'Make one', 'Build a Roman aqueduct model', 'that really carries water, with cardboard, tape and books.'],
  'sections' => [
    ['Explained for kids', [
      'An aqueduct is a very long, very gentle water slide. Water always runs downhill. So the Romans built a covered stone channel that went down a tiny bit at a time, from a spring in the hills all the way to the city.',
    ]],
    ['How the Romans built one', [], ['draw' => 'aqueduct_how']],
    ['How gentle was the slope?', [], ['draw' => 'aqueduct_slope'], [
      'The aqueduct to Nîmes in France is about 50 kilometers (31 miles) long and drops only around 12 meters (40 feet). Picture a football field with one end about an inch lower.',
    ]],
    ['Where did the water run?', ['Around Rome, about nine of every ten miles were in the ground. There the water stayed clean and cool, and nobody had to build a bridge.'], ['draw' => 'aqueduct_ten']],
    ['Who got the water?', [], ['cards' => [
      ['/worlds/roman/public-fountain/', 'First', 'Fountains', 'Open to everyone, day and night.', 'roman/public-fountain'],
      ['/worlds/roman/public-baths/', 'Then', 'Baths', 'Warm rooms and cold pools for the whole city.', 'roman/public-baths'],
      ['/worlds/roman/domus/', 'Last', 'Some homes', 'Their owners paid by the size of the pipe.', 'roman/domus'],
    ], 'keep' => true]],
    ['Rome\'s eleven aqueducts', ['Together they were more than 300 miles (about 500 km) long. Around AD 97 Frontinus was in charge of them. He wrote a book about leaks, repairs and people who stole water.'], ['draw' => 'aqueduct_rome']],
  ],
  'faq' => [
    ['What is an aqueduct?', 'A channel that brings water from far away. The word comes from Latin: aqua means water, and ducere means to lead.'],
    ['How do Roman aqueducts work, in simple words for kids?', 'Water runs downhill. The Romans built a long covered channel from a spring in the hills that sloped down a tiny bit all the way to the city, so the water flowed there on its own.'],
    ['Did Roman aqueducts use pumps?', 'No. They relied on gravity and a carefully planned downhill slope.'],
    ['Why were most aqueducts underground?', 'An underground channel kept the water clean and cool, protected it from enemies and was cheaper than building arches.'],
    ['How long did it take to build one?', 'The aqueduct to Nîmes took about 15 years, with 800 to 1,000 workers. When it was finished, the water needed about 27 hours to get to the city.'],
    ['Are any Roman aqueducts still standing?', 'Yes. The Pont du Gard in France and the aqueduct of Segovia in Spain are among the best preserved, and parts of Rome\'s aqueducts survive in the Park of the Aqueducts.'],
  ],
  'links' => ['roman/aqueduct', 'roman/public-fountain', 'roman/public-baths', 'modern/water-system'],
  'sources' => ['brit-aqueduct', 'frontinus', 'vitruvius', 'natgeo-aqueduct', 'penn-aqueduct', 'wiki-aqueduct'],
],

'ancient-rome-vs-modern-cities' => [
  'title' => 'Ancient Rome vs Modern Cities: A Compare and Contrast Lesson',
  'h1' => 'Ancient Rome vs modern cities: compare and contrast',
  'desc' => 'A compare and contrast lesson on ancient Rome and modern cities: water, homes, transport, government and fun, with a comparison chart and questions.',
  'kind' => 'Lesson', 'grades' => '6-12', 'time' => '1 class period', 'subjects' => 'History, civics, geography',
  'quick' => 'Ancient Rome and modern cities solve many of the same problems: bringing in water, housing crowds, moving people and goods, governing and entertaining. Comparing them shows what has changed, mostly technology, and what has not: people\'s basic needs.',
  'sections' => [
    ['Comparison chart', [], ['list' => [
      'Water: Roman aqueducts and street fountains / modern treatment plants, pipes and taps.',
      'Housing: insulae apartment blocks / apartment buildings and towers.',
      'Entertainment: amphitheater and chariot racetrack / stadiums.',
      'Government: the Senate house and basilica law courts / city hall, capitol and courthouses.',
      'Shopping: one-room street shops and snack bars / corner stores and restaurants.',
      'Getting around: walking, carts and paved roads / sidewalks, buses, cars and bikes.',
    ]]],
    ['How to run the lesson', [], ['list' => [
      'Pairs choose one row of the chart.',
      'They read the matching Roman and modern building pages on this site (linked below).',
      'Each pair lists two similarities and two differences, with evidence.',
      'The class builds a big Venn diagram together.',
      'Close with: "What problem did Rome solve better than we do?"',
    ]]],
    ['Things students often notice', [
      'Rome had no public school system and most people could not vote, while modern cities have public schools and wider voting rights. Roman apartments had the best rooms at the bottom; modern towers often charge the most for the top. Both cities struggled with fire, traffic and crowded housing.',
    ]],
  ],
  'faq' => [
    ['How was ancient Rome like a modern city?', 'It had apartment blocks, street shops, fast food counters, public baths, paved roads, a water supply system, entertainment venues and crowded housing problems.'],
    ['How was ancient Rome different from modern cities?', 'It had no electricity, engines or public schools, enslaved people did much of the work, and most residents had little say in government.'],
  ],
  'links' => ['roman/apartment-block', 'modern/apartment-building', 'roman/amphitheater', 'modern/stadium', 'roman/curia', 'modern/town-hall'],
  'sources' => ['sh-insula', 'brit-aqueduct', 'c3'],
],

// ===================== Cities today =====================
'how-do-cities-get-clean-water' => [
  'title' => 'How Do Cities Get Clean Water? Explained in Pictures',
  'h1' => 'How do cities get clean water?',
  'desc' => 'How cities get clean water, in pictures: from the river through the treatment plant to your tap. With a quiz, a free game, a class experiment and printables.',
  'og' => 'clean-water', 'ogAlt' => 'A water works cut open: brown river water runs through five tanks and gets clear. A water tower and a tap follow.',
  'css' => ['crane', 'aqueduct-guide', 'water-guide'], 'js' => ['parts'], 'wide' => ['water_parts', 'parts', 'From the river to your tap'],
  'kind' => 'Explainer', 'grades' => '4-12', 'time' => '10-minute read', 'subjects' => 'Science, health, geography',
  'quick' => 'Cities take water from rivers, lakes or wells and clean it in a water treatment plant. The dirt clumps together and sinks, sand filters out the rest, and chlorine kills the germs. Pumps and water towers then push the clean water through pipes to every tap.',
  'next' => ['/teachers/how-did-roman-aqueducts-work/', '2,000 years ago', 'How did Roman aqueducts work?', 'Rome brought its water from the hills without any pumps.'],
  'sections' => [
    ['How is the water cleaned?', [], ['draw' => 'water_steps'], ['Every plant is a little different. Some kill the germs with ultraviolet light or ozone and add chlorine for the way through the pipes.']],
    ['How long does dirt take to sink?', ['Here is what one foot (30 cm) of still water looks like after a minute, and how long each kind of dirt needs to get to the bottom.'], ['draw' => 'water_sink'],
      ['Nobody can wait 230 days for a glass of water. That is why the plant makes clumps. They sink in a few hours.']],
    ['Why are water towers so tall?', ['Water that stands high up presses on the pipes below. Many towers are about 130 feet (40 m) tall.'], ['draw' => 'water_towers']],
    ['River, lake or well?', ['Every city picks the steps its own water needs.'], ['draw' => 'water_sources'], ['btn' => ['/play/clean-water/', 'Clean six kinds of water in the game']]],
    ['Where does used water go?', ['Down the drain, into the sewer and on to a wastewater treatment plant.'], ['draw' => 'water_after']],
    ['How much water do you use?', [], ['draw' => 'water_use']],
    ['Class activity: clean muddy water', ['An experiment from the US Environmental Protection Agency for grades 4 to 8. Each team needs:'], ['draw' => 'water_needs'], ['draw' => 'water_lab'], ['btn' => ['/teachers/worksheets/water-filter-experiment/', 'Print the experiment sheet']]],
  ],
  'faq' => [
    ['Where does tap water come from?', 'From rivers, lakes, reservoirs or wells. New York City, for example, gets a billion gallons a day from 19 reservoirs and 3 lakes, some of them 125 miles away. Your water company can tell you where yours comes from.'],
    ['How do cities clean their water, in simple words?', 'They catch the leaves, make the mud clump and sink, filter the water through sand and kill the germs with a little chlorine.'],
    ['What is municipal water?', 'Water that a city or town cleans and brings to every home through its pipes. In the US, about nine out of ten people get their water from a public water system.'],
    ['Why is chlorine added to drinking water?', 'It kills germs. A little of it stays in the water and keeps it safe on its way through the pipes.'],
    ['Is clear water always safe to drink?', 'No. Germs are too small to see, and so are many chemicals. Water from a well can look crystal clear and still needs a test.'],
    ['What is the difference between a water treatment plant and a wastewater treatment plant?', 'A water treatment plant cleans water before you drink it. A wastewater treatment plant cleans it after it has gone down the drain.'],
    ['Can a city drink sea water?', 'Yes, once the salt is out, but that takes a lot of energy. The plant in Carlsbad, California, can make 50 million gallons of fresh water a day, enough for up to 400,000 people.'],
    ['Does everyone in the world have clean water?', 'No. In 2024, 2.1 billion people, about one in four, still had no safely managed drinking water, say the WHO and UNICEF.'],
  ],
  'links' => ['modern/water-system', 'roman/aqueduct', 'green/wetland-fountain', 'future/water-recycler'],
  'sources' => ['cdc-water', 'epa-filter', 'epa-water', 'epa-sense', 'usgs-water', 'who-water', 'nyc-water', 'delft-sink', 'towers', 'wiki-water'],
],

'what-does-a-city-need' => [
  'title' => 'What Does a City Need to Function? 10 Things, With Pictures',
  'h1' => 'What does a city need to function? 10 things every city needs',
  'desc' => 'Every city and town needs 10 things, from clean water to parks. See the buildings that do each job, print the free worksheet and poster, or build a city.',
  'kind' => 'Explainer', 'grades' => '3-9', 'time' => '1 class period', 'subjects' => 'Social studies, science',
  'quick' => 'Every city needs 10 things to function: clean water and sewers, energy, transport, homes, food, health care, safety, schools, leaders, and parks where people can meet. The pipes, wires and roads that tie them together are called infrastructure.',
  'tiles' => true,
  'og' => 'what-does-a-city-need',
  'ogAlt' => 'Ten things every city needs, each with a picture: water, energy, transport, homes, food, health care, safety, schools, leaders and parks',
  'sections' => [
    ['The 10 things every city needs', [
      'The needs have hardly changed in 2,000 years, but the buildings have. Tap a picture to see how each one works.',
    ], ['needs' => true]],
    ['What does a town need?', [
      'The same ten things, in smaller sizes. A small town may share a hospital or a high school with the towns around it. In the United States, most fire departments rely mainly on volunteers, and more than one home in five uses a septic tank or a small shared system instead of a city sewer.',
    ]],
    ['Build a city that has all 10', [
      'In the free city builder, students place buildings from seven worlds on a map, and a checklist shows what the city still needs. Its ten are a little different: work and nature count on their own, and energy and transport are left out. Ask your class which list they would use.',
    ], ['cards' => [
      ['/play/city-builder/', 'Free game', 'Build your own city', 'Start with an empty map, on a computer, tablet or phone.', 'modern/town-hall'],
      ['/play/city-builder/#challenge=small-village', 'Challenge', 'A small village', 'Meet every need with eight buildings or fewer.', 'modern/single-family-house'],
      ['/play/city-builder/#challenge=mars-base', 'Challenge', 'A base on Mars', 'Meet every need with Robotic Future pieces only.', 'future/pressurized-rover'],
    ]], ['btn' => ['/teachers/city-builder-challenges/', 'See all 16 challenges']], ['draw' => 'class_band']],
    ['Print it for your class', [], ['cards' => [
      ['/teachers/worksheets/city-needs-matching/', 'Worksheet', 'Match the city needs', 'Ten places, ten needs and an answer key.', 'egypt/scribe-school'],
      ['/teachers/worksheets/city-needs-poster/', 'Poster', '10 things every city needs', 'One page for the wall, with a picture for each need.', 'sheets/city-needs-poster'],
      ['/teachers/worksheets/plan-a-city/', 'Worksheet', 'Plan a city', 'Draw a city on a grid and list what you will build.', 'modern/tower-crane'],
    ]]],
    ['Talk about it', [], ['list' => [
      'Which of the ten could your street do without for a day? For a week?',
      'After a big storm, which one would you fix first? Why?',
      'Pick one world on this site and sort its buildings under the ten needs. Which need has the fewest?',
      'What would you add to the list?',
    ]]],
  ],
  'faq' => [
    ['What buildings does every city need?', 'At least a water treatment plant, homes, a grocery store or market, a clinic or hospital, a fire station, a school and a town hall. Bigger cities add power plants, train stations, colleges, courthouses and museums.'],
    ['What is the most important thing a city needs?', 'Clean water is often called the most essential, because without it disease spreads quickly. But a city needs all its systems working together: without power, for example, the water pumps stop.'],
    ['Does a city need jobs?', 'Yes, and every need on the list creates them: plumbers, electricians, bus drivers, builders, cooks, nurses, firefighters, teachers, judges and gardeners. Shops, offices and factories add more.'],
    ['What is infrastructure?', 'The basic systems a community needs to function, such as roads, water pipes, power lines and communication networks.'],
    ['Did ancient cities need the same things?', 'Yes. Ancient Rome had aqueducts for water, apartment blocks for homes, a Senate house for its leaders and the Forum to meet in. Even a base on Mars would need all ten, plus air to breathe.'],
  ],
  'links' => [],   // the need cards link to thirty buildings already
  'pin' => 'modern/town-hall',
  'sources' => ['un-wup', 'cdc-water', 'apa', 'epa-heat', 'epa-septic', 'usfa'],
],

'urban-planning-for-students' => [
  'title' => 'Urban Planning for Students: What Planners Do and How to Start',
  'h1' => 'Urban planning for students',
  'desc' => 'What urban planning is, what city planners do, the big ideas behind good neighborhoods, and planning as a career, with free classroom resources.',
  'kind' => 'Guide', 'grades' => '7-12', 'time' => '15-minute read', 'subjects' => 'Geography, civics, careers',
  'quick' => 'Urban planners help communities decide how land is used: where homes, shops, parks, roads and transit should go, and how to grow fairly and safely. They gather data, listen to residents and write plans that elected leaders vote on.',
  'sections' => [
    ['What planners actually do', [], ['list' => [
      'Study data on population, traffic, housing and the environment.',
      'Hold public meetings so residents can share ideas and concerns.',
      'Write long-range plans and zoning rules.',
      'Review proposals for new buildings.',
      'Work with engineers, architects, environmental scientists and elected officials.',
    ]]],
    ['Big ideas in planning', [], ['list' => [
      'Mixed use: homes, shops and jobs close together so people can walk.',
      '"Eyes on the street": Jane Jacobs\'s idea that busy, watched streets feel safer.',
      'Complete streets: designed for walking, cycling, buses and cars, not cars alone.',
      'Third places: everyday gathering spots such as libraries, cafes and parks.',
      'Green infrastructure: using trees, parks and rain gardens to handle heat and storms.',
      'Equity: making sure every neighborhood has parks, transit, clean air and services.',
    ]]],
    ['Becoming a planner', [
      'Most planners have a master\'s degree in urban or regional planning, often after studying geography, economics, environmental science or architecture. The US Bureau of Labor Statistics describes the job and its outlook. Students can start now: attend a city council meeting, volunteer on a local plan, or join a program such as UrbanPlan or the American Planning Association\'s resources for young people.',
    ]],
  ],
  'faq' => [
    ['What does an urban planner do?', 'Urban planners help communities plan how land is used and how they grow, by studying data, listening to residents and writing plans and rules that elected leaders approve.'],
    ['What should I study to become an urban planner?', 'Geography, economics, environmental science, architecture or public policy are common starting points, usually followed by a master\'s degree in planning.'],
    ['How can students learn about urban planning?', 'Attend a public planning meeting, map your neighborhood, try a design a city project, or explore programs from the American Planning Association and the Urban Land Institute.'],
  ],
  'links' => ['modern/mixed-use-building', 'modern/streets-crosswalks', 'modern/park-pond', 'modern/town-hall', 'modern/suburban-house', 'modern/community-center'],
  'sources' => ['apa', 'bls-planners', 'uli', 'jacobs', 'oldenburg', 'epa-green'],
],

'how-local-government-works' => [
  'title' => 'How Local Government Works: A Civics Lesson for Students',
  'h1' => 'How does local government work?',
  'desc' => 'A civics lesson on how local government works: mayors, councils and city managers, what they decide, and how students can take part.',
  'kind' => 'Lesson', 'grades' => '5-12', 'time' => '1 class period', 'subjects' => 'Civics, government',
  'quick' => 'Most towns are run by an elected council, often with a mayor. Councils pass local laws and budgets for things like parks, libraries, streets, trash collection and planning. Meetings are usually public, and residents can speak.',
  'sections' => [
    ['Two common forms', [
      'In a mayor-council system, voters elect a mayor who runs the city\'s day-to-day work and a council that makes laws. In a council-manager system, the elected council hires a professional city manager to run services.',
    ]],
    ['What local government decides', [], ['list' => [
      'Budgets and local taxes',
      'Streets, sidewalks and traffic safety',
      'Parks, libraries and community centers',
      'Trash, recycling and often water and sewer service',
      'Zoning: what can be built where',
      'Often police, fire and emergency services',
    ]]],
    ['Simulation: a council meeting', [
      'Choose a real local question, such as "Should a parking lot become a park?" Assign roles: mayor, council members, residents for and against, a city planner and a reporter. Hold a 20-minute meeting with public comment, then a vote. Debrief: who was heard, who was missing, and what evidence changed minds?',
    ]],
    ['How students can take part', [
      'Students can attend or watch council meetings, speak during public comment, write to council members, join youth councils, or present a class project, as some middle school classes have done with their city councils.',
    ]],
  ],
  'faq' => [
    ['What does a city council do?', 'A city council passes local laws, approves the budget and makes decisions about local services such as streets, parks, libraries and zoning.'],
    ['Can students speak at a city council meeting?', 'In most places, yes. Many councils have a public comment period open to any resident, including young people.'],
  ],
  'links' => ['modern/town-hall', 'modern/capitol', 'roman/curia', 'green/council-terrace', 'future/civic-dome'],
  'sources' => ['nlc', 'c3', 'ostrom'],
],

// ===================== Sustainability and nature =====================
'sustainable-city-project-ideas' => [
  'title' => 'Sustainable City Project Ideas for Students (Grades 5-12)',
  'h1' => 'Sustainable city project ideas for students',
  'desc' => '12 sustainable city project ideas for students, from rain gardens and green roofs to heat maps and tiny forests, with the real science behind each.',
  'kind' => 'Project', 'grades' => '5-12', 'time' => '1 to 4 weeks', 'subjects' => 'Environmental science, geography, engineering',
  'quick' => 'Strong sustainable city projects pick one real local problem, such as heat, flooding, waste or traffic, research how nature or design could help, then build a model, map or proposal and test or present it.',
  'sections' => [
    ['12 project ideas', [], ['list' => [
      'Map the hottest and coolest spots around school with a thermometer and suggest where trees would help most.',
      'Design a rain garden for a corner of the schoolyard that floods.',
      'Build two model roofs, one plain and one planted, and compare their temperatures under a lamp.',
      'Plan a "tiny forest" of native trees for an unused patch of land.',
      'Audit the school\'s food waste for a week and design a composting plan.',
      'Design a safer route to school with crosswalks, bike lanes and lower speeds.',
      'Create a pollinator meadow plan with native flowers that bloom from spring to fall.',
      'Compare the energy use of LED and older bulbs and calculate savings.',
      'Design a repair cafe for the community.',
      'Study a real green building and present how it saves energy.',
      'Propose a wildlife crossing where animals are hit on a local road.',
      'Write a "future generations" test for a local decision: who benefits in 50 years?',
    ]]],
    ['How to make it strong', [
      'Use real data, show a before and after, explain trade-offs (cost, space, maintenance) and present to someone who can act: the principal, a parent group or the city council.',
    ]],
  ],
  'faq' => [
    ['What is a sustainable city?', 'A city that meets people\'s needs today without making it harder for future generations to meet theirs, by using less energy and water, cutting waste and pollution, and protecting nature.'],
    ['What is an easy sustainable project for middle school?', 'Comparing temperatures of a plain and a planted model roof, or mapping hot spots around school, needs simple materials and gives clear results.'],
  ],
  'links' => ['green/garden-court', 'green/green-roof-cottage', 'green/wild-grove', 'green/flower-meadow', 'green/stag-monument', 'modern/park-pond'],
  'sources' => ['epa-green', 'epa-heat', 'asknature'],
],

'biomimicry-examples-for-students' => [
  'title' => '20 Biomimicry Examples for Students: Pictures and Projects',
  'h1' => '20 biomimicry examples for students',
  'desc' => '20 biomimicry examples for students, with pictures: the plant or animal and what it inspired, from Velcro to a bullet train. Plus 6 science projects to try.',
  'kind' => 'Examples and projects', 'grades' => '4-12', 'time' => '1 to 3 class periods', 'subjects' => 'Science, engineering, design',
  'quick' => 'Biomimicry means solving human problems by copying ideas from nature. Velcro copies the hooks on a burr, a bullet train has a nose like a kingfisher\'s beak, and self-cleaning paint works like a lotus leaf. Here are 20 examples with pictures, then six science projects to test in class.',
  'natureTiles' => true,
  'og' => 'biomimicry-examples',
  'ogAlt' => 'Drawings of six animals and plants, each with the invention it inspired',
  'sections' => [
    ['Things that stick, and things that don\'t', ['nature' => 'stick']],
    ['Trains, planes and cars', ['nature' => 'move']],
    ['Buildings and energy', ['nature' => 'build'], [
      'In Meghalaya, India, people build with living trees. They guide the roots of fig trees across a river, and the bridge gets stronger as it grows.',
      'The Green World on this site is a whole town that learned from nature: a tower that breathes like a termite mound, a hall grown from a living tree and cottages with plant roofs. Its building pages, below, show the real technology behind each one.',
    ]],
    ['Health, water and color', ['nature' => 'body']],
    ['Three kinds of biomimicry', ['Designers often sort biomimicry by what gets copied.'], ['keep' => true, 'cards' => [
      ['', 'Shape', 'Copy a shape', 'A train nose shaped like a kingfisher\'s beak.', 'nature/kingfisher'],
      ['', 'Process', 'Copy how it works', 'Glue that sets under water, the way a mussel\'s does.', 'nature/mussel'],
      ['', 'System', 'Copy a whole system', 'A street where rain soaks into a garden, the way it soaks into a forest floor.', 'nature/forest'],
    ]]],
    ['6 biomimicry science projects for middle school', ['Each project tests a trick from the examples above, with things from the classroom or the kitchen.'], ['tests' => true]],
    ['Design your own', ['Start with a problem. Then look for a plant or animal that has already solved it.'], ['table' => [
      ['The problem', 'Look at', 'How nature does it'],
      ['Stay cool', 'Elephant, termite mound', 'Big, thin ears give off heat. Tunnels keep the air moving.'],
      ['Stay warm', 'Emperor penguin, sea otter', 'Penguins huddle and take turns in the middle. An otter\'s thick fur traps air.'],
      ['Save water', 'Cactus, desert beetle', 'A cactus stem swells up to store rain. The beetle drinks fog.'],
      ['Hold on tight', 'Gecko, mussel, burr', 'Tiny hairs, strong threads, little hooks.'],
      ['Keep clean', 'Lotus leaf', 'Water rolls off its waxy bumps and takes the dirt along.'],
      ['Move quietly', 'Owl', 'Comb-like edges on its feathers break up the air.'],
      ['Be strong but light', 'Honeycomb, bird bone, bamboo', 'They are hollow, with thin walls or struts where they need them.'],
      ['Travel far', 'Dandelion, maple seed', 'One floats under a tuft like a parachute. The other spins.'],
    ]], ['ordered' => true, 'list' => [
      'Pick a problem from the table, or one from your own school or street.',
      'Find a plant or animal that solves it, and write down how.',
      'Sketch an invention, or a part of a building, that works the same way.',
      'Build a simple model and test it. Change one thing, then test it again.',
      'Present the problem, the plant or animal, your design and what the tests showed.',
    ]], ['btn' => ['/teachers/worksheets/biomimicry-design-sheet/', 'Print the design sheet']]],
  ],
  'faq' => [
    ['What is biomimicry in simple words?', 'Copying good ideas from plants and animals to solve human problems.'],
    ['What is the most famous example of biomimicry?', 'Velcro is probably the best known. Its hooks copy the burrs that stuck to an engineer\'s dog.'],
    ['What is an example of biomimicry in a building?', 'The Eastgate Centre in Harare, Zimbabwe. The idea came from termite mounds: air moves through the building and keeps it cool with no ordinary air conditioning. Scientists have since learned that a mound works more like a lung, bringing in fresh air.'],
    ['Does copying nature always work?', 'No, so engineers test their ideas. A car copied the boxfish because its body looked smooth and fast. Later tests showed the fish has more drag than most fish, and that its shape is good for quick turns.'],
    ['Is biomimicry the same as using natural materials?', 'No. Biomimicry copies how nature solves a problem, like the shape of a beak or the bumps on a leaf. A building can be made of steel and glass and still use biomimicry.'],
  ],
  'links' => ['green/building-materials', 'green/spire-house', 'green/great-tree-hall', 'green/green-roof-cottage', 'green/mushroom-cottage', 'green/firefly-tower'],
  'sources' => ['benyus', 'asknature', 'mestral', 'nakatsu', 'nasm-wright', 'boxfish', 'shaw', 'asme-termites', 'mit-sunflower', 'mit-fog', 'osu-mosquito', 'jlc-lotus', 'lotus-class'],
],

'solarpunk-explained' => [
  'title' => 'What Is Solarpunk? A Hopeful Future City Explained for Teens',
  'h1' => 'What is solarpunk?',
  'desc' => 'Solarpunk explained: the hopeful movement that imagines green, fair future cities, with the real technologies behind it and creative prompts.',
  'kind' => 'Explainer', 'grades' => '7-12', 'time' => '10-minute read', 'subjects' => 'English, art, environmental science',
  'quick' => 'Solarpunk is an art, writing and design movement that imagines a hopeful future where cities run on clean energy, are full of plants and are shaped by their communities. It mixes real green technology with imagination and asks: what future do we want to build?',
  'sections' => [
    ['Where it came from', [
      'Solarpunk grew online in the 2010s as a reaction to gloomy science fiction full of ruined, polluted cities. Artists and writers began imagining futures where people solved problems together.',
    ]],
    ['Real technologies in solarpunk worlds', [], ['list' => [
      'Solar panels, wind and geothermal energy.',
      'Green roofs, living walls and vertical forests.',
      'Rain gardens and wetlands that clean water.',
      'Repair cafes, community gardens and shared tools.',
      'Walkable, bike-friendly streets and public transit.',
    ]]],
    ['Creative prompts for class', [], ['list' => [
      'Write a day in the life of a teenager in your town in 2075, solarpunk style.',
      'Redesign one street near school as a solarpunk street. Label every feature.',
      'Pick one building from the Green World on this site and write how it could work in a real city.',
      'Debate: is solarpunk realistic, or just a nice dream? What would it take?',
    ]]],
  ],
  'faq' => [
    ['What does solarpunk mean?', 'A genre and movement that imagines a sustainable, community-focused future powered by clean energy and filled with nature.'],
    ['Is solarpunk real?', 'It is imaginative, but many of its ideas, such as green roofs, solar power and community gardens, already exist today.'],
  ],
  'links' => ['green/tree-tower-home', 'green/canopy-market', 'green/woodworking-workshop', 'green/waterfall-tower', 'green/forest-palace'],
  'sources' => ['epa-green', 'benyus'],
],

// ===================== Space =====================
'how-could-humans-live-on-mars' => [
  'title' => 'How Could Humans Live on Mars? Air, Water, Food and Shelter',
  'h1' => 'How could humans live on Mars?',
  'desc' => 'How humans could survive on Mars: making oxygen, finding water ice, growing food, shielding from radiation and building homes, with real NASA technology.',
  'kind' => 'Explainer', 'grades' => '5-12', 'time' => '15-minute read', 'subjects' => 'Science, engineering',
  'quick' => 'To live on Mars, people would need sealed, pressurized homes shielded from radiation, oxygen made from the carbon dioxide air or from water, water mined from ice, food grown indoors under lights, and reliable power. NASA has already made oxygen on Mars with an experiment called MOXIE.',
  'sections' => [
    ['Why Mars is hard', [], ['list' => [
      'The air is about 95% carbon dioxide and less than 1% as thick as Earth\'s.',
      'Average temperatures are around minus 60 degrees Celsius.',
      'No global magnetic field and a thin atmosphere mean much more radiation.',
      'Gravity is about 38% of Earth\'s.',
      'Messages take about 3 to 22 minutes to reach Earth, and a trip takes months.',
    ]]],
    ['Solving the basics', [], ['list' => [
      'Oxygen: NASA\'s MOXIE split carbon dioxide into oxygen on Mars, making 122 grams in total between 2021 and 2023.',
      'Water: ice exists on Mars and could be mined, melted and cleaned, then recycled again and again as on the space station.',
      'Food: plants grown indoors under LED lights, as in NASA\'s Veggie system.',
      'Shelter: homes covered with Martian soil or built underground to block radiation; 3D-printed habitats are being tested on Earth.',
      'Power: solar panels plus small nuclear reactors for dust storms and night.',
    ]]],
    ['Practice on Earth', [
      'NASA\'s CHAPEA mission had four volunteers live for 378 days (2023 to 2024) inside a 3D-printed Mars habitat in Houston, to study health and teamwork on long missions.',
    ]],
  ],
  'faq' => [
    ['Can humans breathe on Mars?', 'No. The air is mostly carbon dioxide and very thin. People would need spacesuits outside and sealed, pressurized homes.'],
    ['How long does it take to get to Mars?', 'Around six to nine months with current rockets, and good launch windows come about every 26 months.'],
    ['Is there water on Mars?', 'Yes, mostly as ice in the ground and at the poles. Settlers would need to mine and clean it.'],
  ],
  'links' => ['future/oxygen-factory', 'future/ice-mine', 'future/indoor-farm', 'future/printed-habitat', 'future/storm-shelter', 'future/power-tower'],
  'sources' => ['nasa-mars', 'nasa-moxie', 'nasa-eclss', 'nasa-veggie', 'nasa-chapea', 'nasa-hrp'],
],

'design-a-mars-colony-project' => [
  'title' => 'Design a Mars Colony Project for Students: Guide and Rubric',
  'h1' => 'Design a Mars colony: a student project',
  'desc' => 'A complete design a Mars colony project for students: mission brief, team roles, the needs to solve, steps, a rubric and real NASA technology to research.',
  'kind' => 'Project', 'grades' => '5-12', 'time' => '4 to 6 class periods', 'subjects' => 'Science, engineering, math, writing',
  'quick' => 'Teams design a settlement for 20 people on Mars that provides air, water, food, power, shelter, health and community. They must explain the technology for each, how it is built and maintained, and what happens if something fails.',
  'sections' => [
    ['Mission brief', [
      'Your team must plan a settlement for 20 people to live on Mars for two years. Supplies from Earth arrive only every 26 months. Choose a landing site, plan the buildings and systems, and convince "mission control" (the class) that your colony is safe.',
    ]],
    ['Team roles', [], ['list' => [
      'Life support engineer: air and water.',
      'Agriculture lead: food.',
      'Power and construction lead: energy and buildings.',
      'Health and community officer: medicine, exercise, wellbeing and rules.',
    ]]],
    ['Steps', [], ['list' => [
      'Research Mars conditions: air, temperature, gravity, radiation, dust storms.',
      'Choose a site and justify it (near ice? sunny? sheltered?).',
      'Design each system and name the real technology behind it.',
      'Draw a labeled map or build a model.',
      'Write a failure plan: what happens if the power fails, or a dust storm lasts a month?',
      'Present to mission control and answer questions.',
    ]]],
    ['Rubric', [], ['list' => [
      'Science accuracy (30%): real Mars conditions and real technology.',
      'Completeness (25%): all needs met, with backups.',
      'Creativity (15%): smart, original solutions.',
      'Community (15%): health, fairness, decision-making and wellbeing.',
      'Presentation (15%): clear, organized, answers questions.',
    ]]],
  ],
  'faq' => [
    ['What do you need for a Mars colony?', 'Pressurized shelter with radiation shielding, oxygen, water, food, power, medical care, exercise, communication with Earth and a plan for emergencies.'],
    ['How do I make my Mars colony project realistic?', 'Use real conditions and real technology such as MOXIE, water recycling, indoor farming and nuclear power, and include backups for every life-critical system.'],
  ],
  'links' => ['future/habitat-cluster', 'future/lunar-base', 'future/greenhouse-dome', 'future/medical-bay', 'future/civic-dome', 'future/public-plaza'],
  'sources' => ['nasa-mars', 'nasa-moxie', 'nasa-eclss', 'nasa-hrp', 'ngss'],
],

'life-on-the-space-station' => [
  'title' => 'How Do Astronauts Live on the ISS? Air, Water, Food and Exercise',
  'h1' => 'How do astronauts live on the International Space Station?',
  'desc' => 'How astronauts breathe, drink, eat, sleep, exercise and stay healthy on the International Space Station, explained simply with real NASA facts.',
  'kind' => 'Explainer', 'grades' => '3-12', 'time' => '10-minute read', 'subjects' => 'Science',
  'quick' => 'On the International Space Station, oxygen is made by splitting water with electricity, about 98% of water is recycled (including sweat and urine), food is mostly packaged and shipped from Earth, and astronauts exercise about two hours a day to protect their bones and muscles.',
  'sections' => [
    ['Air', [
      'The station makes oxygen by electrolysis: splitting water into hydrogen and oxygen. Carbon dioxide breathed out by the crew is removed by special filters. Fans keep air moving, because in weightlessness warm air does not rise.',
    ]],
    ['Water', [
      'Water is collected from the air (breath and sweat) and from urine, then distilled, filtered and checked. In 2023 NASA announced the station could recover about 98% of the water crews bring aboard.',
    ]],
    ['Food', [
      'Most food is shipped from Earth in packages. Astronauts have also grown and eaten fresh lettuce and other plants in NASA\'s Veggie plant growth system, first eating space-grown lettuce in 2015.',
    ]],
    ['Exercise and health', [
      'Without gravity, bones and muscles weaken. Astronauts exercise about two hours a day on a treadmill (with a harness holding them down), a bicycle and a resistance machine.',
    ]],
    ['Sleep', [
      'Astronauts sleep in small crew cabins, in sleeping bags attached to the wall so they do not float around.',
    ]],
  ],
  'faq' => [
    ['How do astronauts get oxygen on the ISS?', 'By splitting water into hydrogen and oxygen using electricity, a process called electrolysis.'],
    ['Do astronauts drink their own urine?', 'Their urine is cleaned and recycled into drinking water that is purer than much tap water on Earth.'],
    ['Why do astronauts exercise so much?', 'In weightlessness, bones and muscles weaken quickly, so about two hours of exercise a day helps keep them strong.'],
  ],
  'links' => ['future/habitat-cluster', 'future/water-recycler', 'future/indoor-farm', 'future/gravity-gym', 'future/medical-bay', 'future/fab-shop'],
  'sources' => ['nasa-iss', 'nasa-eclss', 'nasa-veggie', 'nasa-hrp'],
],

// ===================== Creative and classroom tools =====================
'fantasy-city-worldbuilding' => [
  'title' => 'How to Design a Fantasy City: Worldbuilding Guide for Students',
  'h1' => 'How to design a fantasy city: a worldbuilding guide',
  'desc' => 'A worldbuilding guide for a believable fantasy city: geography, water, food, government, buildings and culture, with prompts for writing, art and games.',
  'kind' => 'Guide', 'grades' => '6-12', 'time' => '1 to 3 class periods', 'subjects' => 'English, art, game design, geography',
  'quick' => 'A believable fantasy city starts with real questions: where does the water come from, what do people eat, how do they earn a living, who makes decisions, and what makes this place different? Answer those, then let your imagination build the rest.',
  'sections' => [
    ['Start with geography', [
      'Real cities grow where there is water, food and trade: on rivers, coasts, crossroads and fertile land. Decide where your city sits and why people settled there. A city on a cliff, in a forest or on a floating island will grow differently.',
    ]],
    ['Ten questions every fantasy city should answer', [], ['list' => [
      'Where does the water come from, and where does waste go?',
      'What do people eat, and where is it grown?',
      'How do people earn a living?',
      'Who rules, and how do ordinary people have a say?',
      'Where do people gather, celebrate and worship?',
      'How do people travel and move goods?',
      'What are buildings made of, and why?',
      'Who is powerful, and who is left out?',
      'What is the city afraid of: fire, floods, storms or enemies?',
      'What makes visitors gasp when they first arrive?',
    ]]],
    ['Use the Green World as a model', [
      'Every building in this site\'s Green World answers one of these questions in a nature-inspired way, and each page shows the real-world idea behind it: seed vaults, living bridges, geothermal heat. Students can borrow the method: start with a real solution, then imagine how it could look in a world of their own.',
    ]],
    ['Avoiding stereotypes', [
      'Fantasy cultures are invented, so avoid copying real cultures as costumes or making any group simply "good" or "evil". Give every group real needs, skills and disagreements.',
    ]],
  ],
  'faq' => [
    ['How do you make a fantasy city believable?', 'Base it on how real cities work: water, food, work, government and trade, then add imagined buildings and places on top.'],
    ['What is worldbuilding?', 'Creating an imaginary world in detail, including its places, history, peoples and rules, for stories, games or art.'],
  ],
  'links' => ['green/treetop-village', 'green/council-terrace', 'green/canopy-market', 'green/spring-circle', 'green/forest-palace', 'green/tree-library'],
  'sources' => ['ostrom', 'jacobs'],
],

'discussion-questions-what-makes-a-good-city' => [
  'title' => 'What Makes a Good Place to Live? Discussion Questions for Class',
  'h1' => 'What makes a good place to live? Discussion questions',
  'desc' => '30 discussion questions about cities and communities: fairness, nature, technology, history and the future, for seminars, journals and debates.',
  'kind' => 'Lesson', 'grades' => '5-12', 'time' => '1 class period', 'subjects' => 'Social studies, English, civics',
  'quick' => 'Use these open-ended questions to run a Socratic seminar, journal prompts or a debate about what makes a good city. Pair them with the Compare page and any building page for evidence.',
  'sections' => [
    ['Fairness and access', [], ['list' => [
      'Who gets the best parks, schools and air in a city, and why?',
      'Can everyone reach a grocery store, clinic and library without a car?',
      'Who was left out of decisions in ancient Rome? Who is left out today?',
      'Should cities spend money on stadiums or on libraries?',
      'What makes a public space feel welcoming, or unwelcoming?',
    ]]],
    ['Nature and the planet', [], ['list' => [
      'How much of a city should stay wild?',
      'Should trees and green roofs be required on new buildings?',
      'Is it better to improve old buildings or replace them?',
      'Who should pay to protect a city\'s water supply?',
      'What would a city designed by bees, or beavers, look like?',
    ]]],
    ['Technology and the future', [], ['list' => [
      'If robots did most work, what would people choose to do?',
      'Should humans settle Mars before solving problems on Earth?',
      'Who should own resources on the Moon?',
      'Can technology make a city fairer, or only faster?',
      'What should never be automated?',
    ]]],
    ['History', [], ['list' => [
      'What problem did ancient Rome solve better than we do?',
      'Why did Romans build monuments, and why do we?',
      'Which Roman invention do you still use?',
      'How do we know about daily life 2,000 years ago?',
      'What will historians in 2,000 years think of our cities?',
    ]]],
    ['Personal reflection', [], ['list' => [
      'Where do you feel most at home, and why?',
      'What is one thing you would change about your street?',
      'What is your favorite "third place" outside home and school?',
      'Which world on this site would you most like to live in?',
      'What makes a place feel safe to you?',
    ]]],
  ],
  'faq' => [
    ['How do you run a Socratic seminar on cities?', 'Choose 3 to 5 questions, give students a building page or the Compare page to read as evidence, sit in a circle, and let students lead while the teacher only steps in to keep it fair.'],
  ],
  'links' => ['modern/community-center', 'modern/public-library', 'roman/forum', 'green/wild-grove', 'future/civic-dome', 'modern/stadium'],
  'sources' => ['oldenburg', 'jacobs', 'c3'],
],

'free-images-for-classroom' => [
  'title' => 'Free Images for the Classroom: How to Use and Credit CC BY Art',
  'h1' => 'Free images for the classroom: how to use and credit them',
  'desc' => 'How to use free, openly licensed images in slides, worksheets and projects, how to credit them (TASL), and ' . $ART_COUNT . ' free city illustrations.',
  'kind' => 'Guide', 'grades' => 'Teachers, 6-12', 'time' => '5-minute read', 'subjects' => 'All subjects, digital citizenship',
  'quick' => 'Images with a Creative Commons license can be reused if you follow its terms. For CC BY images, such as the ' . $ART_COUNT . ' illustrations on this site, you can use, change and share them for any purpose as long as you give credit: title, author, source and license (TASL).',
  'sections' => [
    ['What CC BY means', [
      'CC BY 4.0 (Creative Commons Attribution) lets anyone copy, share, change and use a work, even commercially, as long as they credit the creator. All illustrations on this site are shared under CC BY 4.0.',
    ]],
    ['How to credit: TASL', [], ['list' => [
      'Title: the name of the image, if it has one.',
      'Author: who made it.',
      'Source: where you found it (a link if online).',
      'License: the license name, ideally linked.',
    ]], [
      'Example: "Aqueduct" illustration by The Atlas of Cities, CC BY 4.0.',
    ]],
    ['Teaching students to credit images', [
      'Make it a habit: every slide image gets a small credit line. This builds digital citizenship and avoids copying other people\'s work without permission. Photos on this site have their own licenses, shown under each photo and on the Photo credits page.',
    ]],
    ['Using this site\'s artwork', [
      'Open the Artwork page, choose a world, and use Save, Print or Full screen. The images work well for slides, worksheets, posters, story prompts and city-design projects.',
    ]],
  ],
  'faq' => [
    ['Can teachers use images from the internet in class?', 'Only if the license allows it or an exception such as fair use applies. The safest choice is openly licensed images, such as Creative Commons or public domain, credited correctly.'],
    ['How do you credit a Creative Commons image?', 'Give the title, author, source and license (TASL). For example: "Aqueduct" by The Atlas of Cities, CC BY 4.0.'],
  ],
  'links' => ['roman/aqueduct', 'modern/public-library', 'green/treetop-village', 'future/greenhouse-dome'],
  'sources' => ['cc'],
],

'explore-your-town-scavenger-hunt' => [
  'title' => 'Explore Your Town: Neighborhood Walk and Scavenger Hunt',
  'h1' => 'Explore your town: a neighborhood walk and scavenger hunt',
  'desc' => 'A printable neighborhood walk and scavenger hunt for classes and families: spot infrastructure, public spaces and nature, then talk about your town.',
  'kind' => 'Lesson', 'grades' => 'K-8', 'time' => '1 walk plus 1 class period', 'subjects' => 'Social studies, science, geography',
  'quick' => 'Take a walk around your school or neighborhood and find the hidden systems that make a town work: fire hydrants, storm drains, crosswalks, curb ramps, street trees and public spaces. Then discuss what is missing.',
  'sections' => [
    ['Scavenger hunt checklist', [], ['list' => [
      'A fire hydrant (part of the water system)',
      'A storm drain (where rain goes)',
      'A crosswalk and a curb ramp',
      'A bus stop, bike rack or bike lane',
      'A manhole cover (what might be under it?)',
      'A utility pole or streetlight',
      'A street tree that gives shade',
      'A bench or place to sit',
      'A public building: library, school, post office or town hall',
      'A place where people gather',
      'A sign of wildlife: birds, bees, a nest',
      'Something that needs fixing',
    ]]],
    ['Safety tips', [
      'Walk in groups with adults, stay on sidewalks, cross only at crosswalks, and agree on a meeting point. Families can do the hunt together on a weekend.',
    ]],
    ['Back in class', [], ['list' => [
      'Which item was easiest to find? Hardest?',
      'Who maintains each thing you found?',
      'What did you expect to find but did not?',
      'What one change would make the walk safer or nicer?',
      'Compare: what would a Roman, green or Martian version of your street look like?',
    ]]],
  ],
  'faq' => [
    ['What is a neighborhood walk activity?', 'A guided walk where students observe and record features of their community, such as infrastructure, public spaces and nature, then discuss what they found.'],
  ],
  'links' => ['modern/streets-crosswalks', 'modern/water-system', 'modern/park-pond', 'modern/public-library', 'modern/plaza-fountain'],
  'sources' => ['apa', 'epa-green'],
],

// ===================== Ancient Egypt =====================
'how-were-the-pyramids-built' => [
  'title' => 'How Were the Pyramids Built? Explained for Kids',
  'h1' => 'How were the pyramids built?',
  'desc' => 'How the pyramids were built, explained for kids: who the workers were, and how giant stones were cut and moved on sledges, boats and ramps.',
  'kind' => 'Explainer', 'grades' => '3-8', 'time' => '20-minute read', 'subjects' => 'History, science, engineering',
  'quick' => 'Teams of paid workers, not slaves, built the pyramids about 4,500 years ago. They cut limestone and granite with copper tools and stone hammers, moved the blocks on wooden sledges, on boats along the Nile and canals, and up ramps of mud brick and rubble. How exactly the top layers were raised is still argued about.',
  'sections' => [
    ['Explained for kids', [
      'Imagine building a mountain out of about 2.3 million stone blocks, many as heavy as a car, with no trucks, no cranes and no iron tools. That is what the Egyptians did at Giza about 4,500 years ago.',
      'Teams of Egyptian workers did the job. They cut the stone with copper chisels and stone hammers, floated blocks on boats along the Nile, dragged them on wooden sledges (wetting the sand made pulling easier) and pushed them up long ramps. The Great Pyramid took about 20 years.',
    ]],
    ['The Great Pyramid', [
      'The Great Pyramid at Giza was built for King Khufu around 2560 BC. It was about 146 meters tall, the tallest building in the world for almost 4,000 years, and it is made of roughly 2.3 million stone blocks. Most of them are local limestone; the finest white limestone for its smooth outer casing came by boat from quarries across the Nile.',
    ]],
    ['Who built it?', [
      'Near the pyramids, archaeologists have found the town where the builders lived, with bakeries and storehouses, and the tombs of workers buried close to the king they worked for. Their skeletons show hard work but also medical care for injuries. This evidence shows that the builders were organized, fed and paid teams of Egyptians, perhaps joined by farmers when the Nile flood covered their fields.',
    ]],
    ['Moving the stones', [], ['list' => [
      'Sledges: tomb paintings show huge statues pulled on wooden sledges. In 2014, scientists showed that wetting the sand in front of a sledge can halve the force needed to pull it.',
      'Boats: in 2013, archaeologists found the oldest known papyri, the logbook of an official named Merer, which describes his crew carrying limestone by boat to Giza for Khufu\'s pyramid.',
      'Ramps: builders raised blocks up ramps of mud brick and rubble. Experts still debate whether the ramps were straight, zigzagged up one face or wrapped around the pyramid.',
      'Levers: wooden levers may have been used to lift and adjust blocks into their final places.',
    ]]],
    ['Try it in class', [], ['list' => [
      'Sledge test: pull a weighted box across dry sand and then wet sand with a spring scale. Which needs less force?',
      'Count the blocks: if a team set 20 blocks an hour, how long would 2.3 million blocks take?',
      'Design a ramp: build a ramp from books and card, and test which slope is easiest for a toy truck.',
    ]]],
  ],
  'faq' => [
    ['How were the pyramids built, in simple words for kids?', 'Teams of Egyptian workers cut big stone blocks with copper and stone tools, moved them on boats and wooden sledges, and pulled them up ramps, layer by layer, for about 20 years.'],
    ['Did slaves build the pyramids?', 'The evidence says no. Archaeologists have found the builders\' town and tombs near the pyramids, which show that paid and well-fed teams of Egyptian workers built them.'],
    ['How long did it take to build the Great Pyramid?', 'About 20 years is the usual estimate, during the reign of King Khufu, around 2560 BC.'],
    ['How did the Egyptians lift the stones so high?', 'Mostly with ramps, sledges and levers. Exactly how the highest blocks were raised is still debated.'],
  ],
  'links' => ['egypt/pyramid', 'egypt/stone-sledge', 'egypt/building-materials', 'egypt/lifting-lever', 'egypt/sailing-boat', 'egypt/sphinx'],
  'sources' => ['brit-pyramids', 'lehner', 'tallet', 'fall-sand'],
],

'daily-life-in-ancient-egypt' => [
  'title' => 'Daily Life in Ancient Egypt: Homes, Food, Work and Play',
  'h1' => 'What was daily life like in ancient Egypt?',
  'desc' => 'Daily life for ordinary people in ancient Egypt: mud-brick homes, bread and beer, farming by the Nile flood, clothes, school for scribes and games, with classroom questions.',
  'kind' => 'Explainer', 'grades' => '3-8', 'time' => '20-minute read', 'subjects' => 'History, geography',
  'quick' => 'Most Egyptians were farmers whose year followed the Nile: the river flooded every summer, leaving rich black soil for crops. People lived in mud-brick houses with flat roofs, ate bread, onions and fish, wore simple linen clothes and played board games such as senet. Only a few boys trained as scribes to read and write.',
  'sections' => [
    ['The year of the Nile', [
      'Egypt has almost no rain, so life depended on the Nile. Egyptians divided the year into three seasons: the flood, when the river covered the fields; the growing season, when they planted wheat, barley and flax in the wet black soil; and the harvest. Farmers lifted water to their fields with a bucket on a pole called a shaduf.',
    ]],
    ['Homes', [
      'Most homes were built of mud bricks, made from Nile mud mixed with straw and dried in the sun. Small windows high in the walls kept out the heat, and people often slept and worked on the flat roofs on hot nights.',
    ]],
    ['Food and clothes', [
      'Bread and beer were everyday food, and workers were often paid in grain. People also ate onions, beans, lentils, fish and fruit such as dates and figs. Clothes were made of linen woven from flax: men wore a simple kilt and women a long dress, and many people went barefoot.',
    ]],
    ['Work, school and play', [
      'Most people farmed, but Egypt also needed builders, potters, bakers, boatmen and scribes. Only a few boys, mostly from scribe families, went to school to learn hieroglyphs, copying texts onto pieces of pottery and limestone. Children played with balls, dolls and toy animals, and families played board games such as senet.',
    ]],
    ['Questions for students', [], ['list' => [
      'Why did almost everything in Egypt depend on one river?',
      'Why might a flat roof be useful in a hot, dry country?',
      'Compare daily life in ancient Egypt and ancient Rome. What was the same, and what was different?',
    ]]],
  ],
  'faq' => [
    ['What did ancient Egyptians eat?', 'Mostly bread and beer, with onions, beans, lentils, fish, dates and figs. Meat was a treat for most families.'],
    ['Did children in ancient Egypt go to school?', 'Most did not. Children helped their families at home and in the fields. A few boys trained as scribes and learned to read and write hieroglyphs.'],
    ['What were ancient Egyptian houses made of?', 'Most were made of mud bricks dried in the sun, with flat roofs and small windows to keep out the heat.'],
  ],
  'links' => ['egypt/mud-brick-house', 'egypt/village-house', 'egypt/scribe-school', 'egypt/family-house', 'egypt/market', 'egypt/lifting-lever'],
  'sources' => ['brit-egypt', 'bm-egypt', 'lehner'],
],

'ancient-egypt-prices' => [
  'title' => 'Ancient Egypt Prices: What Did Things Cost?',
  'h1' => 'What did things cost in ancient Egypt?',
  'desc' => 'How Egyptians paid without coins: the deben explained, real prices for grain, sandals, a goat and an ox, a free price list to print and a swap to try in class.',
  'kind' => 'Explainer and activity', 'grades' => '3-8', 'time' => '20 minutes', 'subjects' => 'History, economics, math',
  'quick' => 'Egyptians had no coins. They swapped goods for goods, and said what each thing was worth in deben, a weight of about 91 grams of copper. In a village of tomb workers around 1200 BC, a sack of grain was worth 2 deben, a pair of sandals 1 to 3, a linen tunic 5 and an ox about 120.',
  'sections' => [
    ['A price without money', [
      'Imagine you have a goat and you need sandals. The sandal maker doesn\'t want a goat. What now? Egyptians solved this with a number. A goat was worth about 3 deben and a pair of sandals about 2, so both people could see what was missing: 1 deben, which is a small jar of oil or a log of wood.',
      'A deben was a weight, about 91 grams of copper, or 3 ounces. It was split into ten smaller weights called kite. Most of the time nobody handed over any copper. People used the number to compare things.',
    ]],
    ['A price list', [
      'These prices come from notes that people wrote in the village of Deir el-Medina, mostly between about 1300 and 1070 BC. Each note was about one swap, and prices went up and down, so read them as examples.',
    ], ['table' => [
      ['What', 'Worth in deben'],
      ['A small jar of sesame oil (half a liter)', '1'],
      ['A log of sycamore wood', '1'],
      ['A pair of sandals', '1 to 3'],
      ['A sack of grain (about 77 liters)', '2'],
      ['A goat', '2 to 3'],
      ['A linen tunic', '5'],
      ['A pig', '5'],
      ['Grain that a tomb worker was paid for a month', 'about 11'],
      ['A donkey', 'about 25 to 30'],
      ['An ox', '120'],
    ]], ['draw' => 'egypt_prices_band']],
    ['Two real receipts', [
      'The village was full of people who could write, and they wrote on whatever was lying around: broken pots and flakes of stone, called ostraca. One note says how a coffin worth 25½ deben was paid for, and another tells about an ox worth 120.',
    ], ['table' => [
      ['For this', 'The buyer gave', 'Worth all together'],
      ['A coffin, 25½ deben', 'copper worth 13½, a pig (5), a goat (3), a smaller goat (2) and two logs (2)', '25½'],
      ['An ox, 120 deben', 'two jars of fat (60), five tunics (25), a fine kilt (20) and a hide (25)', '130'],
    ]], ['The ox was paid with 10 deben too much. Nobody knows why, so ask your students what they think.']],
    ['Try it with four students', ['Give each of the four a note with what they have and what they need. Everyone stands up and tries to swap.'], ['table' => [
      ['Who', 'Has', 'Needs'],
      ['The baker', '2 baskets of bread', '1 pair of sandals'],
      ['The sandal maker', '1 pair of sandals', '2 strings of dried fish'],
      ['The fisher', '2 strings of dried fish', '2 water jars'],
      ['The potter', '2 water jars', '2 baskets of bread'],
    ]], ['ordered' => true, 'list' => [
      'First, nobody may take a thing they don\'t need. How many swaps can they make? None: no two of them want what the other one has.',
      'Now say that everything here is worth 2 deben, and that they may take a thing to swap it again. How many swaps do they need? Three are enough.',
      'Ask the class what changed. What does a number do? Why would you take fish if you don\'t want fish?',
    ]]],
    ['With the whole class', ['In The Market Without Money, each student is a house of the village, with cards to cut out and a list to fill. All 32 houses fit together. On the last morning the class buys the ox.'],
      ['btn' => ['/egypt-market/', 'See the trading game']]],
    ['Questions for students', [], ['list' => [
      'How many pairs of sandals are worth as much as one ox, if a pair is worth 2 deben?',
      'How many months did a tomb worker have to work for an ox, if he could save all of his grain?',
      'Which is better to be paid with, grain or copper? Think about mice, rain and a long trip.',
      'What can we learn about people from a shopping note that we can\'t learn from a pyramid?',
    ]], ['Answers: 60 pairs of sandals, and about 11 months. The other two have no single right answer.']],
  ],
  'faq' => [
    ['Did ancient Egyptians have money?', 'They had no coins until about the last centuries of ancient Egypt. For most of their history they swapped goods, and used weights of copper, silver or gold to say what things were worth.'],
    ['What is a deben?', 'A weight of about 91 grams, or 3 ounces. A thing worth 5 deben was worth as much as 5 deben of copper.'],
    ['How do we know what things cost?', 'From notes on pieces of pottery and stone. Thousands of them were found at Deir el-Medina, the village of the workers who made the royal tombs.'],
    ['How were workers paid?', 'Mostly in grain, for bread and beer. The tomb workers got about five and a half sacks a month, and also fish, vegetables and water.'],
  ],
  'links' => ['egypt/market', 'egypt/granary', 'egypt/scribe-school', 'egypt/village-house', 'egypt/royal-treasury', 'egypt/papyrus-boat'],
  'sources' => ['prices-janssen', 'prices-world-eras', 'prices-mcdowell', 'brit-egypt'],
],

// ===================== The Middle Ages =====================
'how-did-castles-work' => [
  'title' => 'How Did Castles Work? The Parts of a Medieval Castle Explained',
  'h1' => 'How did medieval castles work?',
  'desc' => 'How medieval castles worked: earth mounds and stone keeps, moats, curtain walls, gatehouses and portcullises, who lived inside, and why castles stopped being built, with questions.',
  'next' => ['/worlds/medieval/crane/#lift', 'Try it', 'Build a bell tower', 'with a treadwheel crane, the way castle and church builders lifted stone.'],
  'kind' => 'Explainer', 'grades' => '3-8', 'time' => '20-minute read', 'subjects' => 'History, engineering',
  'quick' => 'A castle was a fortress and a home at the same time. A king or lord lived there with his household and soldiers, and ruled the land around it. Castles were built in rings of defense: a ditch or moat, a high wall with towers, a strong gatehouse and, in the middle, the keep, the strongest tower of all. Most were built in Europe between about 900 and 1500.',
  'sections' => [
    ['From earth mounds to stone walls', [
      'The first castles were quick to build. After the Normans conquered England in 1066, they put up hundreds of motte-and-bailey castles: a wooden tower on a tall earth mound (the motte) above a yard closed in by a fence (the bailey). Over the next two centuries, many were rebuilt in stone, which could not be set on fire.',
    ]],
    ['Rings of defense', ['An attacker had to get through one defense after another.'], ['list' => [
      'A ditch or a moat full of water kept attackers and their ladders away from the walls.',
      'A high curtain wall ran all the way around, with towers sticking out so defenders could shoot along the wall. Round towers were harder to knock down than square corners.',
      'Battlements on top had gaps to shoot through and solid parts to hide behind, and narrow slits let archers shoot out while staying safe.',
      'The gate was the weakest spot, so it became a fortress of its own: a gatehouse with a drawbridge, a heavy grille called a portcullis, and thick wooden doors.',
      'In the middle stood the keep, the strongest tower, where people could hold out to the end.',
    ]]],
    ['Who lived in a castle', [
      'A castle was busy. Besides the lord and lady and their children, it could hold a steward who ran the estate, cooks, grooms for the horses, a blacksmith, a priest, guards and many servants. Everyone ate together in the great hall, where the lord also held court and settled arguments.',
      'A castle needed its own water, so most had a well inside the walls, as well as storerooms, a kitchen and a chapel.',
    ]],
    ['Why castles stopped being built', [
      'By the 1500s, gunpowder cannons could break even thick stone walls. Strong kings also did not want lords to have private fortresses. Builders made low, thick forts for guns instead, and rich families moved into comfortable houses with big windows.',
    ]],
    ['Try it in class', [], ['list' => [
      'Draw a castle plan from above, with every ring of defense labeled.',
      'Build a cardboard gatehouse with a portcullis that goes up and down on a string.',
      'Find the defenses in the pictures of the Royal castle, Gatehouse and Watchtower pages.',
      'Work the treadwheel crane on its page, then explain how builders lifted stone without engines.',
    ]]],
    ['Questions for students', [], ['list' => [
      'Why would a lord want his home to be a fortress?',
      'Why was the gate the weakest part of a castle, and how did builders fix that?',
      'Is there a building in your town that people go to for safety? How is it like a castle?',
    ]]],
  ],
  'faq' => [
    ['What was the strongest part of a castle?', 'The keep, a great tower in the middle. If attackers got past the walls, defenders could hold out there.'],
    ['Why did castles have moats?', 'A ditch or moat kept attackers, ladders and siege machines away from the walls, and made it hard to dig tunnels under them.'],
    ['How long did it take to build a castle?', 'A wooden motte-and-bailey castle could go up in weeks. A big stone castle took years: work on Caernarfon Castle in Wales began in 1283 and went on for about 50 years, and it was never fully finished.'],
  ],
  'links' => ['medieval/royal-castle', 'medieval/gatehouse', 'medieval/watchtower', 'medieval/great-hall', 'medieval/crane', 'medieval/building-materials'],
  'sources' => ['brit-castle', 'un-gwynedd', 'nt-bodiam'],
],

'daily-life-in-a-medieval-town' => [
  'title' => 'Daily Life in the Middle Ages: Homes, Food, Work and School',
  'h1' => 'What was daily life like in the Middle Ages?',
  'desc' => 'Daily life for ordinary people in the Middle Ages: village farms and town trades, timber and thatch homes, bread and pottage, guilds and apprentices, school and play, with questions.',
  'next' => ['/play/coat-of-arms/', 'Make one', 'Design your own coat of arms', 'with a shield, an animal and a motto. Then print it or color it in.'],
  'kind' => 'Explainer', 'grades' => '3-8', 'time' => '20-minute read', 'subjects' => 'History, social studies',
  'quick' => 'Most people in medieval Europe were farmers who lived in villages and worked strips of land in big open fields. Others lived in growing market towns as bakers, smiths, weavers and traders. Homes were made of timber, clay and thatch, bread was eaten at every meal, and church bells marked the hours of the day. Most children worked from a young age, and only a few went to school.',
  'sections' => [
    ['Village and manor', [
      'The Middle Ages lasted about a thousand years, from around AD 500 to 1500. For most of that time, nine people in ten lived in the countryside. The land around a village belonged to a lord, and many peasants, called serfs, owed him work on his fields and could not leave without his permission.',
      'Village fields were divided into long strips, and each family farmed strips scattered across them. Crops took turns, and one field rested each year so the soil could recover. The lord often owned the mill and the oven, and villagers paid to use them.',
    ]],
    ['Homes', [
      'Country cottages had a timber frame filled with wattle and daub, woven sticks covered in clay, under a roof of thatch. Many had one or two rooms, with a fire on a hearth in the middle of the floor and smoke drifting up through the roof.',
      'In towns, houses were tall and narrow, with upper floors that jutted out over the street. A craftsman often had his workshop or shop on the ground floor and his family upstairs.',
    ]],
    ['Food', [
      'Bread was the main food, white for the rich and darker rye or barley bread for everyone else. Most families also ate pottage, a thick stew of grain, peas, beans and vegetables from the garden, and drank ale. Meat was a treat for most people. On Fridays and in Lent, the church asked people not to eat meat, so fish was eaten instead.',
    ]],
    ['Work in town', [
      'Towns held a market every week, and some held a big fair once a year. People in the same trade joined a guild, which set prices and standards and decided who could work in the town. A young person learned a trade as an apprentice, often for seven years, then worked for wages as a journeyman, and could become a master with a workshop of their own.',
    ]],
    ['School, church and play', [
      'Most children never went to school; they learned at home, in the fields or as apprentices. Some boys went to grammar schools to learn Latin, the language of books and the church. Church bells rang the hours, and Sundays and holy days were days of rest. The word "holiday" comes from "holy day". Children played with balls, spinning tops, dolls and toy horses, and towns enjoyed fairs and plays.',
    ]],
    ['Questions for students', [], ['list' => [
      'Why did most people in the Middle Ages live in the countryside?',
      'Why might a town make rules about the weight and price of bread?',
      'Compare a medieval child\'s day with yours. What would you miss, and what might you enjoy?',
    ]]],
  ],
  'faq' => [
    ['What did people eat in the Middle Ages?', 'Mostly bread and pottage, a thick stew of grain, peas, beans and vegetables, with ale to drink. Meat was a treat for most families, and fish was eaten on fast days.'],
    ['Did children go to school in the Middle Ages?', 'Most did not. Children helped at home and in the fields, or learned a trade as apprentices. Some boys went to grammar schools to learn Latin, often taught by a priest.'],
    ['What were medieval houses made of?', 'Most were timber frames filled with wattle and daub, woven sticks covered in clay, with thatched roofs. Castles, churches and rich people\'s houses were built of stone.'],
  ],
  'links' => ['medieval/peasant-cottage', 'medieval/town-house', 'medieval/farmstead', 'medieval/bakery', 'medieval/guild-hall', 'medieval/village-school'],
  'sources' => ['brit-middle', 'brit-manor', 'brit-guild', 'eh-wharram'],
],

'medieval-market-day-lesson' => [
  'title' => 'Medieval Market Day: A Classroom Lesson on Guilds and Trade',
  'h1' => 'Medieval market day: a lesson on guilds and trade',
  'desc' => 'A role-play lesson for grades 3 to 7: students form guilds, agree on rules for quality and fair prices, pay a toll at the town gate and trade at a medieval market.',
  'next' => ['/worlds/medieval/covered-wagon/#parts', 'Quiz', 'Find the parts of a covered wagon', 'that brought goods to the market, and see which wheels paid a toll in York.'],
  'kind' => 'Lesson', 'grades' => '3-7', 'time' => '1 to 2 class periods', 'subjects' => 'History, economics, math',
  'quick' => 'Students form guilds of bakers, weavers, smiths and other trades, write rules for quality and fair prices, then trade at a class market day with paper pennies. Along the way they find out how medieval towns worked: markets and fairs, guilds and apprentices, tolls at the town gate and honest weights. Then they compare it with the shops and rules around them today.',
  'sections' => [
    ['You will need', [], ['list' => [
      'Paper pennies: 10 for each student.',
      'Index cards for goods: each guild draws or writes its goods, one card per item.',
      'A sign for the market cross, and a table or two desks for each guild\'s stall.',
      'A few "short weight" cards for the market inspector to hand out.',
    ]]],
    ['Steps', [], ['list' => [
      'Explore (10 minutes). In pairs, students read the Market hall, Guild hall and Bakery pages and note one rule a medieval town had about trade.',
      'Form guilds (10 minutes). Groups of four or five choose a trade, such as bakers, weavers, smiths, potters or candle makers, and write three rules: one about quality, one about price, and one about who may join.',
      'Make goods (10 minutes). Each guild makes its goods cards and sets a fair price for each.',
      'Through the gate. Every trader pays one penny toll at the town gate to bring goods to market.',
      'Market day (15 minutes). Students take turns as traders and shoppers. A market inspector checks stalls and hands a "short weight" card to any trader who breaks a guild rule.',
      'Talk it over (10 minutes). Use the discussion questions below.',
    ]]],
    ['What students learn', [], ['list' => [
      'Why medieval towns had markets, fairs and gates with tolls.',
      'How guilds set prices and standards, and trained apprentices.',
      'Adding and subtracting with money, and what makes a price fair.',
      'How rules that protect shoppers today grew from old ideas like honest weights.',
    ]]],
    ['Questions for discussion', [], ['list' => [
      'Why did guilds set prices and check the quality of work?',
      'Whom did the guild rules help? Could they keep anyone out?',
      'Why did towns charge a toll at the gate? What did the money pay for?',
      'What rules protect shoppers today, and who checks them?',
    ]]],
  ],
  'faq' => [
    ['What grades is this lesson for?', 'Grades 3 to 7. Younger classes can skip the written rules and just trade; older classes can add a second round in which prices change after a poor harvest.'],
    ['Does it work for homeschool?', 'Yes. With a small group, each child runs two trades, and a parent plays the market inspector and the gatekeeper.'],
    ['Do I need to print anything?', 'No. Paper pennies and goods cards can be cut from scrap paper, and the building pages can be read on screen.'],
  ],
  'links' => ['medieval/market-hall', 'medieval/guild-hall', 'medieval/bakery', 'medieval/blacksmith', 'medieval/market-cross', 'medieval/gatehouse'],
  'sources' => ['brit-guild', 'brit-fair', 'assize-bread'],
],

// ===================== Heavenly City =====================
'story-of-jesus-bible-lesson' => [
  'title' => 'The Story of Jesus for Kids: A Bible Lesson Guide in 35 Parts',
  'h1' => 'The story of Jesus for kids: a Bible lesson guide',
  'desc' => 'Teach the story of Jesus in 35 short parts, as the Bible tells it, using the illustrated Heavenly City: Bible references, a six-week plan, questions and activities.',
  'kind' => 'Lesson', 'grades' => 'K-6', 'time' => '6 weeks, or 35 short sessions', 'subjects' => 'Bible, reading, discussion',
  'quick' => 'The Heavenly City on this site tells the story of Jesus in 35 short parts, as the Bible tells it: from creation and God\'s promise of a Savior, through his birth, life, teaching, death and resurrection, to his promise to come again. Each part gives the Bible reference, a picture to talk about, questions and three key words.',
  'sections' => [
    ['How the story is organized', [
      'Each of the 35 places in the Heavenly City tells one part of the Gospel, in order, in ten chapters: the promise, Jesus is born, growing up, Jesus begins his work, Jesus teaches, Jesus heals and welcomes, the last week, the cross and the empty tomb, the good news spreads, and everything new.',
      'Every part quotes the Berean Standard Bible, which is in the public domain, so the verses can be printed and shared freely. Each page also has a real-world section about the places and history of the Bible, such as Bethlehem, the Sea of Galilee and Jerusalem.',
    ]],
    ['A six-week plan', [], ['list' => [
      'Week 1: parts 1 to 6, the promise and the birth of Jesus.',
      'Week 2: parts 7 to 13, growing up, baptism, the first sign and the first followers.',
      'Week 3: parts 14 to 22, Jesus teaches, heals and welcomes.',
      'Week 4: parts 23 to 27, the last week in Jerusalem.',
      'Week 5: parts 28 to 31, the cross, the empty tomb and Jesus going up into heaven.',
      'Week 6: parts 32 to 35, the good news spreads, and everything new.',
    ]]],
    ['For each part', [], ['list' => [
      'Read the Gospel section aloud, then find the same passage in a Bible.',
      'Look at the picture together and find the details in "Look closer".',
      'Talk through the "Think about it" questions.',
      'Learn the three key words.',
      'Follow the link to the next part.',
    ]]],
    ['Activities', [], ['list' => [
      'Story map: as you go, number the places on a printed map of the city.',
      'Memory verses: choose one key verse from each chapter, such as John 3:16.',
      'Act it out: in small groups, act out a story such as the lost son or Zacchaeus.',
      'Where it happened: find Bethlehem, Nazareth, the Sea of Galilee and Jerusalem on a map.',
    ]]],
  ],
  'faq' => [
    ['Which Bible translation is quoted?', 'The Berean Standard Bible (BSB), which was placed in the public domain in 2023, so the quotations can be printed and shared freely.'],
    ['Is the Heavenly City a real place?', 'The Bible teaches that it is: it promises a holy city, the new Jerusalem, that God\'s people await (Revelation 21:2). These paintings are an artist\'s picture of it from the Bible\'s words, so the look of each building is the artist\'s. The story itself is told as the Bible tells it, with chapter and verse.'],
    ['What ages is it for?', 'The parts are short and written for children from about 5 to 12. Read them aloud with younger children; older children can read the full Bible passages.'],
    ['Can families use it at home?', 'Yes. Reading one part a day takes 35 days, for example through Lent before Easter.'],
  ],
  // A line under the quick answer that links to our sister site (SISTER_URL).
  'sister' => 'seven more Bible lessons for kids, where every building points to Jesus, and a 25-day Advent walk for December.',
  'links' => ['heaven/tree-of-life', 'heaven/welcome-hall', 'heaven/dove-statue', 'heaven/sharing-pavilion', 'heaven/sky-bridge', 'heaven/garden-of-light'],
  'sources' => ['bsb'],
],
];

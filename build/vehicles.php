<?php
// Vehicles: four per world (three in the Green World), each with a back view: from vehicle-batch-01 (car_1..car_4), or for
// Egypt, the Medieval Kingdom and the Heavenly City from the Life RPG game's art.
// Each vehicle becomes a normal page of its world in a new "Vehicles and getting around" group.
// Image files: public/assets/worlds/{world}/{slug}-*.webp (front) and rear-{slug}-*.webp (back),
// copied by tools/copy-people-vehicles.sh. Included from build.php after the world files.

const VEHICLE_CAT = ['Vehicles and getting around', 'How people and goods move around the city.'];

// How each vehicle stands on a city map: its width (% of the map's width), chosen so it looks right next to the
// people, and how far down its front and back pictures the wheels, hooves or hull reach (fraction of the
// picture's height, measured from the pictures), so it stands on the street instead of floating above it.
const VEHICLE_FIT = [
  'roman/ox-cart'            => [6.6, .88, .86], 'roman/chariot'          => [5.6, .93, .90],
  'roman/donkey-cart'        => [6.0, .90, .88], 'roman/litter'           => [6.0, .94, .96],
  'modern/family-car'        => [5.2, .85, .87], 'modern/taxi'            => [5.6, .83, .82],
  'modern/pickup-truck'      => [5.9, .87, .85], 'modern/delivery-van'    => [6.0, .88, .87],
  'green/deer-sleigh'        => [5.8, .91, .91], 'green/flower-cart'      => [5.8, .90, .91],
  'green/mushroom-carriage'  => [5.9, .96, .91],
  'future/hover-car'         => [5.6, .78, .79], 'future/pressurized-rover' => [5.8, .89, .89],
  'future/cargo-pod'         => [6.0, .84, .83], 'future/drone-taxi'      => [6.0, .84, .85],
  'egypt/chariot'            => [7.0, .88, .87], 'egypt/camel'            => [6.4, .94, .95],
  'egypt/ox-cart'            => [8.4, .72, .71], 'egypt/stone-sledge'     => [8.6, .72, .74],
  'heaven/golden-chariot'    => [6.2, .95, .91], 'heaven/cloud-carriage'  => [5.8, .87, .91],
  'heaven/swan-boat'         => [6.2, .93, .87], 'heaven/fruit-donkey'    => [5.8, .91, .93],
  'medieval/covered-wagon'   => [6.4, .91, .92], 'medieval/horse-and-rider' => [5.6, .95, .97],
  'medieval/hay-cart'        => [6.2, .89, .88], 'medieval/donkey-cart'   => [6.0, .85, .86],
];
// How each vehicle gets around in the City Builder (public/js/builder.js). Where it goes: road (only on roads), land (over
// open ground too), water, or air (over everything); how fast, in squares a second; and how it goes up and down on the way:
// trot (an animal, or people on foot) or float.
const VEHICLE_GO = [
  'roman/ox-cart'            => 'land .5 trot',   'roman/chariot'          => 'land 1 trot',
  'roman/donkey-cart'        => 'land .55 trot',  'roman/litter'           => 'land .45 trot',
  'modern/family-car'        => 'road 1.15',      'modern/taxi'            => 'road 1.2',
  'modern/pickup-truck'      => 'road 1.1',       'modern/delivery-van'    => 'road 1',
  'green/deer-sleigh'        => 'land .8 trot',   'green/flower-cart'      => 'land .55 trot',
  'green/mushroom-carriage'  => 'land .6 trot',
  'future/hover-car'         => 'road 1.3 float', 'future/pressurized-rover' => 'land .9',
  'future/cargo-pod'         => 'road 1 float',   'future/drone-taxi'      => 'air 1 float',
  'egypt/chariot'            => 'land 1 trot',    'egypt/camel'            => 'land .5 trot',
  'egypt/ox-cart'            => 'land .45 trot',  'egypt/stone-sledge'     => 'land .25',
  'heaven/golden-chariot'    => 'land .9 trot',   'heaven/cloud-carriage'  => 'land .6 float',
  'heaven/swan-boat'         => 'water .4 float', 'heaven/fruit-donkey'    => 'land .45 trot',
  'medieval/covered-wagon'   => 'land .55 trot',  'medieval/horse-and-rider' => 'land .9 trot',
  'medieval/hay-cart'        => 'land .5 trot',   'medieval/donkey-cart'   => 'land .55 trot',
];

$VEHICLE_SOURCES = [
  'roman' => [
    'brit-roads'   => 'Encyclopaedia Britannica, "Roman road system"',
    'lex-julia'    => 'Tabula Heracleensis (Lex Julia Municipalis, about 45 BC), rules on wagons in the streets of Rome',
    'juvenal'      => 'Juvenal, Satires, Book 1, Satire 3 (on traffic noise in Rome at night)',
    'brit-chariot' => 'Encyclopaedia Britannica, "Chariot" and "Triumph"',
    'diocles'      => 'Inscription honoring the charioteer Gaius Appuleius Diocles (CIL VI 10048), 2nd century AD',
    'natgeo-circus' => 'National Geographic, "Inside the thrilling chariot races of ancient Rome\'s Circus Maximus"',
    'smith-circus' => 'William Smith, A Dictionary of Greek and Roman Antiquities, "Circus" (1890)',
    'suet-augustus' => 'Suetonius, Life of Augustus, chapter 45',
    'brit-cursus'  => 'Encyclopaedia Britannica, "Cursus publicus" (the Roman state transport service)',
    'testaccio'    => 'University of Barcelona, CEIPAC research project on Monte Testaccio and Roman amphorae',
    'brit-litter'  => 'Encyclopaedia Britannica, "Litter" (sedan chair)',
    'suetonius'    => 'Suetonius, "The Life of Julius Caesar", chapter 43',
  ],
  'modern' => [
    'brit-auto'    => 'Encyclopaedia Britannica, "Automobile" and "Model T"',
    'shoup'        => 'Donald Shoup, "The High Cost of Free Parking" (2005)',
    'iea-ev'       => 'International Energy Agency, "Global EV Outlook"',
    'nhtsa-belt'   => 'US National Highway Traffic Safety Administration, "Seat Belts"',
    'brit-taxi'    => 'Encyclopaedia Britannica, "Taxicab" and "Taximeter"',
    'nyc-tlc'      => 'New York City Taxi and Limousine Commission, history and accessible vehicle rules',
    'iihs'         => 'Insurance Institute for Highway Safety, research on vehicle height, front-end design and pedestrian safety',
    'wef-lastmile' => 'World Economic Forum, "The Future of the Last-Mile Ecosystem" (2020)',
    'usps-ngdv'    => 'United States Postal Service, Next Generation Delivery Vehicle program',
    'cpuc'         => 'California Public Utilities Commission, approval of paid driverless taxi service in San Francisco (2023)',
    'ups'          => 'UPS, ORION route planning and the avoidance of left turns',
  ],
  'green' => [
    'brit-sami'    => 'Encyclopaedia Britannica, "Sami" and "Reindeer"',
    'horse-log'    => 'Forestry England and the British Horse Loggers, guidance on working horses in woodland',
    'henryford'    => 'The Henry Ford museum, "Soybean Car" (1941)',
    'natfiber'     => 'Research reviews on natural-fiber composites (flax, hemp and kenaf) in car parts',
    'dacke'        => 'Dacke and colleagues, "Dung beetles use the Milky Way for orientation", Current Biology (2013)',
    'legged'       => 'Research on legged and insect-inspired robots, including the Biomimicry Institute\'s AskNature database',
    'icrh'         => 'International Centre for Reindeer Husbandry, Kautokeino, Norway',
    'brit-horse'   => 'Encyclopaedia Britannica, "Horse"',
    'usfs-fungus'  => 'US Forest Service and the Oregon Encyclopedia, "Humongous fungus" (Armillaria ostoyae), Malheur National Forest',
  ],
  'future' => [
    'maglev'       => 'Central Japan Railway Company, SCMaglev (603 km/h test run, 2015), and Shanghai Maglev Transportation, line opened 2004',
    'cockerell'    => 'Encyclopaedia Britannica, "Hovercraft" (Christopher Cockerell, 1950s)',
    'jaxa-rover'   => 'JAXA and NASA, 2024 agreement for a Japanese pressurized lunar rover for Artemis',
    'nasa-sev'     => 'NASA, "Space Exploration Vehicle" concept and tests',
    'autohaul'     => 'Rio Tinto, autonomous haul trucks in the Pilbara iron ore mines of Western Australia',
    'nasa-clps'    => 'NASA, Commercial Lunar Payload Services (CLPS) robotic Moon deliveries',
    'ingenuity'    => 'NASA Jet Propulsion Laboratory, Ingenuity Mars Helicopter (first flight April 19, 2021; 72 flights)',
    'dragonfly'    => 'NASA and Johns Hopkins Applied Physics Laboratory, Dragonfly rotorcraft mission to Titan',
    'nasa-lrv'     => 'NASA, "The Lunar Roving Vehicle" (Apollo 15, 16 and 17)',
  ],
  'egypt' => [
    'brit-chariot' => 'Encyclopaedia Britannica, "Chariot"',
    'brit-camel'   => 'Encyclopaedia Britannica, "Camel" and "Dromedary"',
    'heide'        => 'Martin Heide and Joaquín Peters, Camels in the Biblical World (2021)',
    'medinet-habu' => 'Reliefs of Ramesses III at Medinet Habu, Thebes, about 1175 BC',
    'bonn'         => 'Fall, Bonn and colleagues, "Sliding Friction on Wet and Dry Sand", Physical Review Letters (2014)',
  ],
  'heaven' => [
    'brit-chariot'    => 'Encyclopaedia Britannica, "Chariot"',
    'brit-maglev'     => 'Encyclopaedia Britannica, "Maglev"',
    'brit-donkey'     => 'Encyclopaedia Britannica, "Donkey"',
    'cnn-biblioburro' => 'CNN Heroes, Luis Soriano and the Biblioburro (2010)',
  ],
  'medieval' => [
    'brit-transport'   => 'Encyclopaedia Britannica, "Wagon" and the history of land transportation',
    'brit-horsecollar' => 'Encyclopaedia Britannica, "Horse collar"',
    'luttrell'         => 'The Luttrell Psalter (England, about 1325 to 1340), pictures of a covered traveling wagon and of a cart with nails in its wheels, British Library',
    'york-wain'        => 'Yorkshire Historical Dictionary, University of York, "Iron-bound wain" (the tolls of York, 1489 and 1497)',
    'masschaele'       => 'James Masschaele, "Transport Costs in Medieval England", Economic History Review (1993)',
    'wiki-wagons'      => 'Wikipedia, "Covered wagon" and "Conestoga wagon"',
    'nps-wagon'        => 'US National Park Service, "Murphy Wagon Replica" and "Emigrant Wagons" (Oregon Trail)',
    'blm-trail'        => 'US Bureau of Land Management, National Historic Oregon Trail Interpretive Center, "Basic Facts about the Oregon Trail"',
    'brit-cooperage'   => 'Encyclopaedia Britannica, "Cooperage"',
  ],
];

$VEHICLES = [
'roman' => [
'ox-cart' => [
  'name' => 'Ox cart', 'latin' => 'plaustrum', 'src' => 'vehicle/car_1.png',
  'summary' => 'A heavy wooden wagon pulled by oxen, used to haul grain, wine, building stone and other heavy loads.',
  'facts' => ['Pulled by' => 'A pair of oxen', 'Speed' => 'Walking pace', 'Carried' => 'Heavy loads: grain, stone, barrels', 'Traveled on' => 'Roman roads and farm tracks'],
  'sections' => [
    ['Slow but strong', [
      'Oxen are cattle trained to work. They are slower than horses, but strong, calm and cheaper to feed, so Romans used them to pull plows and heavy carts. A loaded ox cart moved at about walking pace.',
      'Most carts had solid wooden wheels or wheels with spokes, fixed to an axle. Without springs, the ride was bumpy, so passengers who could afford it preferred other ways to travel.',
    ]],
    ['Roads built for wheels', [
      'Romans built a network of paved roads across their empire, starting with the Via Appia in 312 BC. Roads had layers of stone and gravel, a curved surface so rain drained off, and milestones that showed the distance. They were built mainly for armies, but traders, carts and travelers used them too.',
    ]],
    ['Carts at night', [
      'Rome\'s streets were narrow and crowded. A law from the time of Julius Caesar banned most wagons from the city during the day, with exceptions such as carts carrying materials for public buildings. So deliveries happened at night, and the poet Juvenal complained that the rumble of wagons kept people awake.',
    ]],
  ],
  'art' => 'This illustration shows a cart of barrels pulled by two oxen. Barrels were used in the northern provinces, while Mediterranean traders more often used clay jars called amphorae.',
  'look' => ['How many oxen are pulling the cart?', 'Look at the wheels. What are they made of?'],
  'questions' => ['Why might a city ban delivery carts during the day?', 'What problems do delivery trucks cause in cities today?', 'Why would a farmer choose oxen instead of horses?'],
  'words' => ['Plaustrum' => 'A heavy Roman farm wagon.', 'Axle' => 'The rod that joins two wheels.', 'Milestone' => 'A stone marking the distance along a road.'],
  'sources' => ['brit-roads', 'brit-appia', 'lex-julia', 'juvenal'],
  'related' => ['farmhouse', 'warehouse', 'donkey-cart'],
],
'chariot' => [
  'name' => 'Chariot', 'latin' => 'currus', 'src' => 'vehicle/car_2.png',
  'summary' => 'A light two-wheeled vehicle pulled by horses. Romans raced chariots in the circus and rode them in victory parades.',
  'facts' => ['Wheels' => 'Two', 'Used for' => 'Racing and victory parades', 'Racing teams' => 'Red, White, Blue and Green', 'Four-horse chariot' => 'Quadriga'],
  'sections' => [
    ['Not for war', [
      'Chariots were used in battle in many ancient lands, but by the time Rome was a great power its armies fought on foot and on horseback, not in chariots. Romans used chariots for two things: racing, and the triumph, a parade for a victorious general who rode through Rome in a decorated chariot.',
    ]],
    ['Racing chariots', [
      'Racing chariots were very light, so the horses could run fast. A chariot pulled by two horses was a biga, and one pulled by four was a quadriga. Drivers wrapped the reins around their bodies and carried a knife to cut themselves free in a crash.',
      'The best drivers became rich and famous. An inscription in Rome honors Gaius Appuleius Diocles, who won 1,462 races in the 2nd century AD and earned a huge fortune in prize money.',
    ]],
  ],
  'art' => 'The driver here wears a soldier\'s helmet and cloak, which suits a parade more than a race: racing drivers wore leather caps and tunics in their team\'s color. Real racing chariots were usually pulled by two or four horses.',
  'look' => ['How many wheels does the chariot have?', 'Find the laurel wreath decoration on the side.'],
  'questions' => ['Why would a racing chariot need to be very light?', 'Which modern sports stars are as famous as Roman charioteers?', 'Why might a general want to parade through the city in a chariot?'],
  'words' => ['Biga' => 'A chariot pulled by two horses.', 'Quadriga' => 'A chariot pulled by four horses.', 'Auriga' => 'A chariot driver.'],
  'sources' => ['brit-chariot', 'brit-circus', 'diocles', 'natgeo-circus', 'smith-circus', 'suet-augustus'],
  'related' => ['circus', 'triumphal-arch', 'amphitheater'],
],
'donkey-cart' => [
  'name' => 'Donkey cart', 'latin' => 'carrus', 'src' => 'vehicle/car_3.png',
  'summary' => 'A small cart pulled by a donkey or mule, the everyday delivery van of the Roman world.',
  'facts' => ['Pulled by' => 'Donkeys or mules', 'Carried' => 'Amphorae of oil, wine and fish sauce', 'State service' => 'Cursus publicus', 'Famous trash heap' => 'Monte Testaccio, Rome'],
  'sections' => [
    ['Donkeys and mules', [
      'Donkeys and mules carried much of the Roman world\'s goods, either in carts or with packs on their backs. A mule is the offspring of a donkey and a horse: strong, sure-footed and hardy.',
      'The emperor Augustus set up a state transport service, the cursus publicus, with stations along the main roads where officials could change animals and vehicles. It carried government messages, officials and goods.',
    ]],
    ['Jars for everything', [
      'Romans shipped olive oil, wine and fish sauce in clay jars called amphorae. They had pointed bottoms that could be pushed into sand or stacked in a ship\'s hold, and two handles for carrying.',
      'Used olive oil amphorae were often broken and thrown away. In Rome, a whole hill called Monte Testaccio is made of pieces of tens of millions of them. Stamps and writing on the pieces tell historians where the oil came from.',
    ]],
  ],
  'art' => 'This illustration shows a donkey pulling a cart full of amphorae. The bright clothes and decoration are the artist\'s interpretation.',
  'look' => ['Count the amphorae in the cart.', 'Look at the shape of the jars. How would they stand up?'],
  'questions' => ['Why would traders use clay jars instead of boxes?', 'What does a hill of old jars tell us about Roman trade?', 'What do we throw away today that could tell future historians about us?'],
  'words' => ['Amphora' => 'A two-handled clay jar for oil or wine.', 'Mule' => 'The offspring of a donkey and a horse.', 'Cursus publicus' => 'The Roman state transport service.'],
  'sources' => ['brit-cursus', 'testaccio', 'brit-roads'],
  'related' => ['shop', 'street-food', 'ox-cart'],
],
'litter' => [
  'name' => 'Litter', 'latin' => 'lectica', 'src' => 'vehicle/car_4.png',
  'summary' => 'A covered couch carried on poles by bearers. Rich Romans rode in litters through the crowded streets.',
  'facts' => ['Carried by' => 'Teams of bearers', 'Who rode' => 'Wealthy Romans', 'Bearers' => 'Usually enslaved men', 'Later version' => 'The sedan chair'],
  'sections' => [
    ['Riding above the crowd', [
      'A litter was a couch or chair with a roof and curtains, carried on long poles by bearers. Rich Romans used litters in the city, where wagons were banned by day, and on short trips. They could read, rest or talk with friends while being carried.',
      'Litters were a sign of wealth and power. Julius Caesar limited who could use them in Rome, allowing them only to certain people and on certain days.',
    ]],
    ['The bearers', [
      'Litter bearers, called lecticarii, were usually enslaved men, chosen for their strength and often dressed to match. Slavery was common in the Roman world, and much of the hard physical work of the city was done by enslaved people.',
    ]],
    ['After Rome', [
      'Litters and sedan chairs stayed in use for centuries. In the 1600s and 1700s, hired sedan chairs carried people through the streets of cities such as London and Paris, a little like taxis.',
    ]],
  ],
  'art' => 'This illustration shows a red and gold litter carried by two bearers. Real litters often needed four, six or even eight bearers.',
  'look' => ['How many bearers are carrying the litter?', 'Find the curtains. Why might riders want privacy?'],
  'questions' => ['Is it fair that some people were carried while others did the carrying?', 'What are the "litters" of today: ways only rich people travel?', 'Why would a ruler limit who could use a litter?'],
  'words' => ['Lectica' => 'A Roman litter.', 'Lecticarius' => 'A litter bearer.', 'Sedan chair' => 'A later, chair-shaped litter.'],
  'sources' => ['brit-litter', 'suetonius', 'lex-julia'],
  'related' => ['villa', 'imperial-palace', 'domus'],
],
],

'modern' => [
'family-car' => [
  'name' => 'Family car', 'latin' => 'automobile', 'src' => 'vehicle/car_1.png',
  'summary' => 'The everyday car changed how towns are built: wide roads, parking lots, drive-throughs and suburbs.',
  'facts' => ['Mass production' => 'Ford Model T, from 1908', 'Moving assembly line' => '1913', 'Parked' => 'Most of the day', 'Growing fast' => 'Electric cars'],
  'sections' => [
    ['A car for everyone', [
      'Early cars were handmade and expensive. In 1908 Ford introduced the Model T, and from 1913 built it on a moving assembly line, which cut the price so far that millions of families could buy one.',
      'Cars made it possible to live far from work and shops. Towns spread out into suburbs, with wide roads, highways and large parking lots.',
    ]],
    ['The hidden cost of parking', [
      'A private car sits parked for most of the day. The planner Donald Shoup showed how much land towns give to parking, and argued that free parking encourages more driving and makes everything else more spread out.',
    ]],
    ['Safer and cleaner', [
      'Seat belts are one of the most important safety inventions ever: they greatly reduce the risk of death in a crash. Today more and more cars are electric, which means no exhaust fumes in the street, though making electricity and batteries still has an environmental cost.',
    ]],
  ],
  'art' => 'This illustration shows a small red hatchback. The back view shows the trunk door that opens upward.',
  'look' => ['Compare the front and back views.', 'Where would a family put their shopping?'],
  'questions' => ['How would your town look if nobody owned a car?', 'What could a parking lot be used for instead?', 'Who can\'t drive, and how do they get around?'],
  'words' => ['Assembly line' => 'A factory system where a product moves past workers who each add one part.', 'Suburb' => 'A mainly residential area on the edge of a city.', 'Emissions' => 'Gases released, for example from an exhaust pipe.'],
  'sources' => ['brit-auto', 'shoup', 'nhtsa-belt', 'iea-ev'],
  'related' => ['suburban-house', 'streets-crosswalks', 'taxi'],
],
'taxi' => [
  'name' => 'Taxi', 'latin' => 'taxicab', 'src' => 'vehicle/car_2.png',
  'summary' => 'A car you hire for one trip. Taxis help people who don\'t own a car, and many cities paint them yellow.',
  'facts' => ['Name from' => 'Taximeter, which measures the fare', 'Famous color' => 'Yellow', 'Today' => 'Street taxis and ride-hailing apps', 'Accessible taxis' => 'Fit a wheelchair'],
  'sections' => [
    ['Where the name comes from', [
      'The word taxi comes from the taximeter, a device that measures the distance traveled and calculates the fare. Meters were invented in the 1890s, and motor taxis spread through cities in the early 1900s.',
    ]],
    ['Why yellow?', [
      'Yellow was made popular by the Yellow Cab Company, founded in Chicago in 1915, reportedly because yellow is easy to spot from a distance. New York City has required its licensed street taxis to be yellow since the late 1960s.',
    ]],
    ['Taxis for everyone', [
      'Taxis matter most to people who can\'t drive: children with a carer, older people, people with disabilities and visitors. Cities now require some taxis to carry wheelchairs, with ramps and space inside. Ride-hailing apps changed the business, letting people book and pay from a phone.',
    ]],
    ['Taxis with no driver', [
      'In a few cities, such as Phoenix and San Francisco, people can now ride in taxis with no driver at all, steered by computers, cameras and sensors. In 2023, California allowed paid driverless rides across San Francisco. People still debate how safe they are, and what they mean for the people who drive taxis for a living.',
    ]],
  ],
  'art' => 'This illustration shows a classic yellow taxi with a roof sign and a checkered stripe.',
  'look' => ['Find the sign on the roof. What is it for?', 'Look for the checkered stripe.'],
  'questions' => ['Who in your town most needs taxis?', 'Should taxis be required to carry wheelchairs?', 'How did apps change the way people book a ride?'],
  'words' => ['Fare' => 'The price of a trip.', 'Taximeter' => 'A device that calculates the fare.', 'Ride-hailing' => 'Booking a car ride with an app.'],
  'sources' => ['brit-taxi', 'nyc-tlc', 'cpuc'],
  'related' => ['streets-crosswalks', 'family-car', 'office-building'],
],
'pickup-truck' => [
  'name' => 'Pickup truck', 'latin' => 'light truck', 'src' => 'vehicle/car_3.png',
  'summary' => 'A truck with an open cargo bed, used by builders, farmers and tradespeople to carry tools and materials.',
  'facts' => ['Cargo area' => 'An open bed at the back', 'Used by' => 'Builders, farmers, tradespeople', 'Popular in' => 'North America', 'Safety debate' => 'Tall fronts and blind zones'],
  'sections' => [
    ['A truck that works', [
      'A pickup truck has a cab for the driver and passengers and an open bed for cargo. Builders, farmers, plumbers and electricians use pickups to carry tools, materials and equipment to job sites, and many can tow a trailer.',
    ]],
    ['Bigger and bigger', [
      'In North America, pickup trucks are among the best-selling vehicles, and many people drive them as family cars. Over the years they have grown taller and heavier.',
      'Road safety researchers have found that vehicles with tall, flat fronts are more dangerous to people walking, and can make it hard for the driver to see a small child in front of the vehicle.',
    ]],
    ['Electric pickups', [
      'The first electric pickup trucks went on sale in 2021 and 2022. With no engine at the front, some have an extra storage space there, nicknamed a "frunk", and with the right equipment, some can even power a house during a power outage.',
    ]],
  ],
  'art' => 'This illustration shows a blue four-door pickup. The back view shows the open cargo bed and the tailgate.',
  'look' => ['Find the cargo bed in the back view.', 'Compare the height of the hood with the taxi.'],
  'questions' => ['What jobs really need a pickup truck?', 'Should streets have rules about vehicle size?', 'How could a vehicle be designed to protect people walking?'],
  'words' => ['Payload' => 'How much weight a vehicle can carry.', 'Tailgate' => 'The door at the back of the cargo bed.', 'Blind zone' => 'An area around a vehicle the driver can\'t see.'],
  'sources' => ['iihs', 'brit-auto', 'iea-ev'],
  'related' => ['building-materials', 'tower-crane', 'delivery-van'],
],
'delivery-van' => [
  'name' => 'Delivery van', 'latin' => 'last-mile delivery', 'src' => 'vehicle/car_4.png',
  'summary' => 'A van that brings parcels to the door. As online shopping grows, delivery vans fill more and more streets.',
  'facts' => ['Job' => 'The "last mile" to your door', 'Growing because of' => 'Online shopping', 'Cleaner options' => 'Electric vans, cargo bikes', 'Needs' => 'Places to stop and unload'],
  'sections' => [
    ['The last mile', [
      'A parcel may cross an ocean by ship and a country by truck, but the hardest part is the "last mile": the trip from a local depot to your door. It is often the most expensive part of delivery, with many stops, traffic and parking problems.',
    ]],
    ['Making delivery cleaner', [
      'The World Economic Forum has warned that without changes, growing online shopping will mean many more delivery vans, more traffic and more emissions in city centers. Solutions include electric vans, cargo bikes, parcel lockers where people collect deliveries, and loading zones so vans don\'t block lanes. The US Postal Service is replacing its old mail trucks with a new design, including many electric ones.',
    ]],
    ['No left turns', [
      'A delivery driver may stop more than a hundred times a day, so computers plan the routes. The delivery company UPS plans routes that avoid unnecessary left turns across oncoming traffic. Waiting to turn left wastes time and fuel, and it is when many crashes happen.',
    ]],
  ],
  'art' => 'This illustration shows a plain white van. The back view shows the large rear doors for loading.',
  'look' => ['Find the back doors. Why are they so big?', 'Why might so many vans be plain white?'],
  'questions' => ['How many deliveries come to your street in a week?', 'Would you walk to a parcel locker to reduce traffic?', 'Where can a van stop on your street without blocking anyone?'],
  'words' => ['Last mile' => 'The final step of a delivery, to the door.', 'Depot' => 'A place where parcels are sorted and vans are based.', 'Cargo bike' => 'A bicycle built to carry loads.'],
  'sources' => ['wef-lastmile', 'usps-ngdv', 'ups'],
  'related' => ['warehouse', 'corner-store', 'streets-crosswalks'],
],
],

'green' => [
'deer-sleigh' => [
  'name' => 'Deer sleigh', 'latin' => 'reindeer sleds', 'src' => 'vehicle/car_1.png',
  'summary' => 'A storybook sleigh drawn by deer. In the real Arctic, reindeer have pulled sleds for centuries.',
  'facts' => ['In the picture' => 'A flower-trimmed sleigh pulled by deer', 'Real' => 'Reindeer sleds in the Arctic', 'Why sleds' => 'Runners glide over snow', 'Reindeer' => 'The only widely domesticated deer'],
  'sections' => [
    ['The sleigh in the picture', GREEN_DESIGN, [
      'In the Green World, deer pull a padded sleigh along forest paths, trimmed with flowers and lanterns. It needs no road, no fuel and no engine: just trained animals and a light vehicle.',
    ]],
    ['Real reindeer sleds', GREEN_REAL, [
      'Reindeer are the only deer that have been widely domesticated. For centuries, Arctic peoples such as the Sámi of northern Norway, Sweden, Finland and Russia have herded reindeer for meat, milk and hides, and trained them to pull sleds over snow.',
      'Sleds work because their smooth runners slide easily over snow and ice, so even a heavy load can be pulled with little effort. On soft snow, a sled goes where a wheeled cart would sink.',
    ]],
    ['Animal power today', GREEN_NEXT, [
      'Snowmobiles have replaced many reindeer sleds, but they are noisy and burn fuel. Some herders and tourism businesses still use reindeer, and people are testing electric snowmobiles for quieter travel in the wild.',
    ]],
  ],
  'art' => 'This illustration shows a deer with antlers pulling a sleigh decorated with flowers. It is a storybook scene: a real sleigh in the forest would need snow.',
  'look' => ['Find the lantern on the sleigh.', 'Compare the sleigh with the cart. What is different about how they touch the ground?'],
  'questions' => ['When is a sled better than a wheel?', 'What would it take to care for working animals well?', 'Which is better for a quiet forest: animals or electric vehicles?'],
  'words' => ['Runner' => 'The smooth strip a sled slides on.', 'Domesticated' => 'Tamed and bred by people over many generations.', 'Herder' => 'A person who looks after a herd of animals.'],
  'sources' => ['brit-sami', 'icrh'],
  'related' => ['stag-monument', 'wild-grove', 'flower-cart'],
],
'flower-cart' => [
  'name' => 'Flower cart', 'latin' => 'working horses', 'src' => 'vehicle/car_2.png',
  'summary' => 'A storybook pony cart full of flowers. Real horses still work in some forests, where they do less damage than machines.',
  'facts' => ['In the picture' => 'A pony cart carrying flowers to market', 'Real' => 'Horse logging in woodland', 'Why horses' => 'Lighter on soil than big machines', 'Clean city version' => 'Cargo bikes'],
  'sections' => [
    ['The cart in the picture', GREEN_DESIGN, [
      'A white pony pulls a cart overflowing with lavender and wildflowers to the market. The cart is light, with big wheels for soft paths.',
    ]],
    ['Real working horses', GREEN_REAL, [
      'In some woodlands, horses are still used to drag felled trees out of the forest. This is called horse logging. Heavy machines can squash the soil and damage roots and young trees, while a horse can pick its way between trees on narrow paths. Forestry organizations in Britain and elsewhere use horses in sensitive woods.',
    ]],
    ['Light vehicles in towns', GREEN_NEXT, [
      'In cities, the closest thing to a pony cart today may be the cargo bike: a bicycle, often electric, with a box for children, shopping or deliveries. They take up little space and make no exhaust.',
    ]],
  ],
  'art' => 'This illustration shows a white pony pulling a wooden cart full of flowers, with leaf decorations on the wheels.',
  'look' => ['Find the purple flowers in the cart.', 'Look at the size of the wheels.'],
  'questions' => ['Why might a horse be better than a machine in a forest?', 'Could cargo bikes replace some vans in your town?', 'What does a working animal need to be healthy and safe?'],
  'words' => ['Horse logging' => 'Using horses to move felled trees.', 'Soil compaction' => 'Squashing soil so roots and water can\'t get through.', 'Cargo bike' => 'A bicycle built to carry loads.'],
  'sources' => ['horse-log', 'brit-horse'],
  'related' => ['market-hall', 'flower-meadow', 'canopy-market'],
],
'mushroom-carriage' => [
  'name' => 'Mushroom carriage', 'latin' => 'vehicles made from plants', 'src' => 'vehicle/car_3.png',
  'summary' => 'A storybook toadstool carriage. Real carmakers already use plant fibers, and in 1941 Ford showed a car with plant-based body panels.',
  'facts' => ['In the picture' => 'A carriage shaped like a toadstool', 'Real (1941)' => 'Ford\'s "soybean car"', 'Real today' => 'Flax, hemp and kenaf in car parts', 'Being researched' => 'Mycelium materials'],
  'sections' => [
    ['The carriage in the picture', GREEN_DESIGN, [
      'A small deer pulls a carriage with a red-and-white toadstool roof and glowing windows. Here we picture growing vehicles rather than building them.',
    ]],
    ['Real cars made from plants', GREEN_REAL, [
      'In 1941 Henry Ford showed a car whose body panels were made from a plastic that used soybeans and other plant fibers. It never went into production, but the idea lasted.',
      'Today many cars contain natural fibers such as flax, hemp and kenaf inside door panels and other parts. They are light, which saves energy, and they come from plants that can be grown again.',
    ]],
    ['Grown materials', GREEN_NEXT, [
      'Researchers are testing materials grown from mycelium, the root-like threads of fungi, for packaging, insulation and leather-like fabrics. Growing whole vehicles is still science fiction.',
    ]],
    ['A giant underground', GREEN_REAL, [
      'Fungi can grow to an amazing size. In Oregon\'s Malheur National Forest, a single honey fungus, nicknamed the "humongous fungus", spreads its threads underground across about 965 hectares, the size of more than 1,300 soccer fields. It may be one of the largest living things on Earth.',
    ]],
  ],
  'art' => 'This illustration shows a carriage shaped like a toadstool with a red, spotted roof, pulled by a small deer.',
  'look' => ['Find the spots on the roof.', 'Look for the glowing windows.'],
  'questions' => ['Which parts of a car could be made from plants?', 'What would happen to a plant-based car at the end of its life?', 'Is a lighter car always better?'],
  'words' => ['Natural fiber' => 'A fiber from a plant or animal, such as flax or wool.', 'Composite' => 'A material made of two or more materials combined.', 'Mycelium' => 'The root-like threads of fungi.'],
  'sources' => ['henryford', 'natfiber', 'mycelium', 'usfs-fungus'],
  'related' => ['mushroom-cottage', 'building-materials', 'woodworking-workshop'],
],
],

'future' => [
'hover-car' => [
  'name' => 'Hover car', 'latin' => 'magnetic levitation', 'src' => 'vehicle/car_1.png',
  'summary' => 'A car that floats above the road. Real maglev trains already float on magnets at over 400 km/h.',
  'facts' => ['Real today' => 'Maglev trains', 'Fastest test' => '603 km/h, Japan, 2015', 'In service since' => '2004, Shanghai', 'Older idea' => 'Hovercraft, 1950s'],
  'sections' => [
    ['Floating on magnets', FUT_REAL, [
      'Maglev is short for magnetic levitation. Powerful magnets lift a train a few centimeters above its guideway and push it forward. With no wheels touching a rail, there is less friction and noise.',
      'The Shanghai Maglev has carried passengers to the city\'s airport since 2004, reaching about 430 km/h. In 2015 a Japanese test maglev reached 603 km/h, a world record for a train.',
    ]],
    ['Floating on air', FUT_REAL, [
      'In the 1950s the British engineer Christopher Cockerell developed the hovercraft, which floats on a cushion of air pushed down by fans. Hovercraft can cross water, mud and ice.',
    ]],
    ['Hovering on the Moon and Mars', FUT_WOULD, [
      'A hovercraft could not work on the Moon, because there is no air to push against. A hover car there would need a magnetic track, which would be costly to build. For now, wheels are the practical choice off Earth.',
    ]],
  ],
  'art' => 'This illustration shows a sleek white and red car with glowing blue pads instead of wheels.',
  'look' => ['Find the glowing pads underneath.', 'Compare it with the modern family car.'],
  'questions' => ['Why does a maglev train need a special track?', 'Why couldn\'t a hovercraft work on the Moon?', 'Would floating cars make streets safer or more dangerous?'],
  'words' => ['Levitation' => 'Floating in the air without support.', 'Friction' => 'The force that slows things that rub together.', 'Guideway' => 'The track a maglev train floats along.'],
  'sources' => ['maglev', 'cockerell'],
  'related' => ['spaceport', 'rover-track', 'cargo-pod'],
],
'pressurized-rover' => [
  'name' => 'Pressurized rover', 'latin' => 'mobile habitat', 'src' => 'vehicle/car_2.png',
  'summary' => 'A rugged rover with air inside, so astronauts can drive for days across the Moon without wearing spacesuits.',
  'facts' => ['Apollo rover' => 'Open-top, 1971-1972', 'Planned' => 'Japanese pressurized rover for Artemis', 'Inside' => 'Air, beds, food, toilet', 'Big challenge' => 'Dust and rough ground'],
  'sections' => [
    ['From open rovers to mobile homes', FUT_REAL, [
      'The Apollo Lunar Roving Vehicle was an open, folding electric car. Astronauts had to wear their spacesuits the whole time, so trips lasted only hours.',
      'For longer journeys, space agencies are designing pressurized rovers: closed vehicles with air inside, like small motor homes. In 2024 Japan agreed to provide a pressurized rover for NASA\'s Artemis program, for astronauts to live and work in for weeks. NASA has also tested a rover concept called the Space Exploration Vehicle.',
    ]],
    ['How it would work', FUT_WOULD, [
      'Inside, two astronauts would drive, sleep and eat in normal clothes. To go outside, they would climb into spacesuits attached to the back of the rover through suitports, keeping dust out of the cabin. Big wheels, strong suspension and a radiation shelter would help on long trips.',
    ]],
  ],
  'art' => 'This illustration shows a chunky white and red rover with big wheels and a front cabin with windows.',
  'look' => ['Look at the wheels. Why are they so big?', 'Find the windows of the driver\'s cabin.'],
  'questions' => ['What would you pack for a two-week rover trip on the Moon?', 'Why keep spacesuits outside the cabin?', 'What should happen if the rover breaks down far from base?'],
  'words' => ['Pressurized' => 'Holding air at a pressure people can breathe.', 'Suitport' => 'A hatch where a spacesuit is attached to the outside of a vehicle.', 'Suspension' => 'Springs that smooth out bumps.'],
  'sources' => ['nasa-lrv', 'jaxa-rover', 'nasa-sev', 'nasa-dust'],
  'related' => ['rover-track', 'airlock-hangar', 'lunar-base'],
],
'cargo-pod' => [
  'name' => 'Cargo pod', 'latin' => 'autonomous transport', 'src' => 'vehicle/car_3.png',
  'summary' => 'A self-driving cargo carrier. On Earth, giant trucks in some mines already drive themselves.',
  'facts' => ['Driver' => 'None: a computer drives', 'Real today' => 'Self-driving mine trucks', 'Moon deliveries' => 'Robotic landers (CLPS)', 'Why' => 'Moving supplies without risking crews'],
  'sections' => [
    ['Self-driving trucks today', FUT_REAL, [
      'In the iron ore mines of Western Australia, huge haul trucks have been driven by computers for years, following set routes and watched over from a control center far away. Mines are good places for self-driving vehicles because the routes are fixed and the public is kept out.',
      'NASA also pays companies to land robotic spacecraft on the Moon carrying science instruments and cargo, through its Commercial Lunar Payload Services program.',
    ]],
    ['Robot haulers off Earth', FUT_WOULD, [
      'On the Moon or Mars, robot cargo pods could carry ice from mines, oxygen tanks, spare parts and building materials between the landing pad and the base, day and night, without putting people at risk. Crews would step in only when something went wrong.',
    ]],
    ['The first Moon buggy', FUT_REAL, [
      'Astronauts on Apollo 15, 16 and 17, in 1971 and 1972, drove an electric Lunar Roving Vehicle across the Moon. It folded up to fit inside the lander, carried two astronauts and their tools, and let them explore much farther from their spacecraft than on foot.',
    ]],
  ],
  'art' => 'This illustration shows a boxy white and red cargo vehicle with glowing blue pads underneath.',
  'look' => ['Is there a driver\'s seat?', 'Find the cargo doors in the back view.'],
  'questions' => ['Which jobs should robot vehicles do, and which should people do?', 'Who is responsible if a self-driving vehicle crashes?', 'Why are mines a good place to test self-driving trucks?'],
  'words' => ['Autonomous' => 'Able to work without a person in control.', 'Haul truck' => 'A huge truck for moving rock in a mine.', 'Payload' => 'The cargo a vehicle carries.'],
  'sources' => ['autohaul', 'nasa-clps', 'nasa-isru', 'nasa-lrv'],
  'related' => ['ice-mine', 'robot-helpers', 'operations-center'],
],
'drone-taxi' => [
  'name' => 'Drone taxi', 'latin' => 'rotorcraft', 'src' => 'vehicle/car_4.png',
  'summary' => 'A flying vehicle with four rotors. A small helicopter has already flown on Mars, and a drone will fly on Saturn\'s moon Titan.',
  'facts' => ['First flight on Mars' => 'Ingenuity, April 19, 2021', 'Ingenuity flights' => '72', 'Next' => 'Dragonfly, to Titan', 'On Earth' => 'Electric air taxis being tested'],
  'sections' => [
    ['Flying on Mars', FUT_REAL, [
      'On April 19, 2021, NASA\'s Ingenuity helicopter made the first powered, controlled flight on another planet. Mars\'s air is about 1% as thick as Earth\'s, so Ingenuity\'s blades had to spin very fast to lift it. Planned for five test flights, it made 72 before a damaged blade ended its mission in 2024.',
      'NASA\'s Dragonfly mission will send a car-sized drone with eight rotors to Titan, Saturn\'s largest moon, which has thick air and low gravity, ideal for flying.',
    ]],
    ['Air taxis on Earth', FUT_REAL, [
      'Several companies are testing electric aircraft that take off and land straight up, like big drones, as air taxis for short trips across cities. Noise, safety, batteries and where to land are the big questions.',
    ]],
    ['Flying around a settlement', FUT_WOULD, [
      'On Mars, drones could scout routes for rovers, carry small parcels or inspect equipment. Carrying people would need much bigger and more powerful machines, and the Moon, with no air at all, would need rockets instead of rotors.',
    ]],
  ],
  'art' => 'This illustration shows a white and red craft with four ring-shaped rotors and a small cabin.',
  'look' => ['Count the rotors.', 'Find the antenna on top.'],
  'questions' => ['Why do helicopter blades need to spin faster on Mars?', 'Would you ride in a drone taxi? Why or why not?', 'What rules should flying vehicles follow over a city?'],
  'words' => ['Rotor' => 'A set of spinning blades that lifts an aircraft.', 'Atmosphere' => 'The layer of gas around a planet or moon.', 'Rotorcraft' => 'An aircraft lifted by rotors, such as a helicopter or drone.'],
  'sources' => ['ingenuity', 'dragonfly'],
  'related' => ['spaceport', 'robot-helpers', 'launch-pad'],
],
],
'egypt' => [
'chariot' => [
  'name' => 'Chariot', 'cat' => 'vehicles', 'src' => 'vehicle/car_1.png',
  'summary' => 'A light two-wheeled chariot pulled by horses: the fastest way to travel in Egypt after about 1600 BC.',
  'facts' => ['Arrived' => 'About 1600 BC', 'Pulled by' => 'Two horses', 'Crew' => 'A driver and an archer', 'Famous finds' => 'Six chariots in Tutankhamun\'s tomb'],
  'sections' => [
    ['A new invention', [
      'Horses and chariots reached Egypt around 1600 BC, probably with the Hyksos, rulers from western Asia. Egyptian chariots were light and fast: a frame of bent wood covered with leather, two spoked wheels and a floor of woven leather straps that worked like a spring. A driver steered while an archer shot from beside him.',
    ]],
    ['Royal chariots', [
      'Kings were shown riding chariots into battle and on hunts. When Howard Carter opened the tomb of Tutankhamun in 1922, he found six chariots, some covered in gold. They show how carefully chariots were made: every part could be taken apart, carried and put back together.',
    ]],
    ['Gifts for a king', [
      'Horses and chariots were costly and prized. In the Amarna letters, the kings of other lands sent the pharaoh fine horses and decorated chariots as gifts, and asked for gold in return.',
    ]],
  ],
  'art' => 'The illustration shows a blue and gold chariot pulled by one horse with a feather plume. Real Egyptian chariots were almost always pulled by a pair of horses.',
  'look' => ['Count the spokes in a wheel.', 'Find the feather plume on the horse.'],
  'questions' => ['Why would a light chariot be faster than a heavy one?', 'How might chariots have changed the way wars were fought?', 'What is the fastest way to travel where you live?'],
  'words' => ['Chariot' => 'A light two-wheeled vehicle pulled by horses.', 'Spoke' => 'A bar joining the middle of a wheel to its rim.', 'Plume' => 'A large feather worn for decoration.'],
  'sources' => ['brit-chariot', 'tut-carter', 'amarna-letters', 'shaw'],
  'related' => ['chariot-arena', 'archery-range', 'pharaohs-palace'],
],
'camel' => [
  'name' => 'Camel rider', 'cat' => 'vehicles', 'src' => 'vehicle/car_2.png',
  'summary' => 'A camel with a rider and colorful saddle bags. Camels are perfect for deserts, but they came to Egypt late: for most of its history, donkeys carried the loads.',
  'facts' => ['Kind' => 'The one-humped camel, or dromedary', 'Common in Egypt from' => 'The last few centuries BC', 'Before that' => 'Donkeys carried most loads', 'Good at' => 'Crossing hot, dry deserts'],
  'sections' => [
    ['Ships of the desert', [
      'A dromedary can go for days without drinking, walks easily on soft sand with its wide feet, and can carry heavy loads across the desert. Its hump is a store of fat, not water.',
    ]],
    ['A late arrival', [
      'Egyptian texts hardly mention camels before the first millennium BC. They became common only in Greek and Roman times, when camel caravans linked the Nile with ports on the Red Sea. For thousands of years before that, the donkey was Egypt\'s pack animal: donkeys carried grain, water and goods, and some of the earliest known tame donkeys were buried at Abydos around 3000 BC.',
    ]],
    ['Built for the desert', [
      'A camel can squeeze its nostrils shut against blowing sand, and heavy eyelashes protect its eyes. After a long trip without water, a thirsty camel can drink more than 100 liters in about ten minutes.',
    ]],
  ],
  'art' => 'The illustration shows a camel with a rider, colorful saddle blankets and bags. A camel would have been a rare sight in the Egypt of the pharaohs; the artist added one for desert journeys.',
  'look' => ['Find the saddle bags.', 'Look at the camel\'s feet. Why might they be so wide?'],
  'questions' => ['Why would camels make desert travel easier?', 'How did people manage before they had camels?', 'Which animals help people where you live?'],
  'words' => ['Dromedary' => 'A camel with one hump.', 'Caravan' => 'A group of travelers and animals journeying together.', 'Pack animal' => 'An animal that carries loads.'],
  'sources' => ['brit-camel', 'heide', 'shaw'],
  'related' => ['caravan-camp', 'market', 'ox-cart'],
],
'ox-cart' => [
  'name' => 'Ox cart', 'cat' => 'vehicles', 'src' => 'vehicle/car_3.png',
  'summary' => 'An ox pulling a cart loaded with grain. Wheels came late to Egypt; oxen mostly plowed fields and pulled sledges.',
  'facts' => ['Oxen used for' => 'Plowing, threshing grain and pulling', 'Wheels known from' => 'About 2400 BC, but rarely used for carts', 'Most goods moved by' => 'Boat and donkey', 'Carts shown in' => 'Carvings from about 1200 BC'],
  'sections' => [
    ['Why so few carts?', [
      'The Nile was Egypt\'s highway, so heavy loads usually went by boat, and fields were crossed by canals and soft mud that are hard for wheels. Egyptians knew the wheel: a carving from around 2400 BC shows a ladder on wheels. But wheeled carts only appear now and then, much later. Carvings of King Ramesses III at Medinet Habu, from around 1175 BC, show ox carts carrying the families of the Sea Peoples, migrants who tried to settle in Egypt.',
    ]],
    ['Oxen at work', [
      'Oxen pulled plows after the flood, trod the harvested grain to separate it from the stalks, and dragged sledges loaded with stone. A farmer\'s oxen were among the most valuable things he owned.',
    ]],
    ['Counting the cattle', [
      'Cattle were counted for taxes. A wooden model from the tomb of the official Meketre, made around 1980 BC, shows herdsmen driving his cattle past a shady porch, where Meketre sits with his scribes, who write down every animal.',
    ]],
  ],
  'art' => 'The illustration shows an ox pulling a wooden cart loaded with sacks of grain, with the driver sitting on top.',
  'look' => ['Count the sacks on the cart.', 'Look at the wheels. How are they made?'],
  'questions' => ['Why might a river be better than a road for moving heavy loads?', 'What jobs did oxen do before tractors?', 'How are heavy goods moved near you?'],
  'words' => ['Ox' => 'A cow or bull trained to work (plural oxen).', 'Threshing' => 'Separating grain from the stalks.', 'Migrant' => 'A person who moves to live in another place.'],
  'sources' => ['medinet-habu', 'meketre-cattle', 'shaw', 'brit-egypt'],
  'related' => ['granary', 'stone-sledge', 'palm-grove'],
],
'stone-sledge' => [
  'name' => 'Stone sledge', 'cat' => 'vehicles', 'src' => 'vehicle/car_4.png',
  'summary' => 'Workers dragging a stone block on a wooden sledge, the way Egyptians moved heavy loads over land.',
  'facts' => ['Made of' => 'Wooden runners and crossbeams', 'Pulled by' => 'Teams of workers, sometimes oxen', 'Trick' => 'Pouring water on the sand in front', 'Famous picture' => 'Tomb of Djehutihotep, about 1880 BC'],
  'sections' => [
    ['Dragging a giant', [
      'A painting in the tomb of a governor named Djehutihotep, from around 1880 BC, shows 172 men pulling a huge statue of him on a wooden sledge. A man stands at the front pouring water onto the sand in front of the runners.',
    ]],
    ['Why pour water?', [
      'In 2014, scientists at the University of Amsterdam tested the idea with model sledges. With the right amount of water, sand becomes stiffer, so a sledge slides over it instead of pushing up a heap in front. They found it could halve the force needed. It doesn\'t prove exactly how every stone was moved, but it shows the picture makes sense.',
    ]],
    ['Sledges, not rollers', [
      'People often picture stones being rolled along on logs, but Egyptian paintings show heavy loads on sledges. Rollers sink into soft sand, while a sledge slides well on a firm track, and remains of tracks of mud and timber have been found at ancient building sites.',
    ]],
  ],
  'art' => 'The illustration shows two workers pulling a wooden sledge loaded with a big sandstone block. Real teams were much larger, from dozens to hundreds of people for the heaviest loads.',
  'look' => ['Find the sledge\'s runners.', 'How many workers are pulling?'],
  'questions' => ['Why does wet sand help a sledge slide?', 'How many people would you need to move a statue as heavy as a truck?', 'How are very heavy things moved today?'],
  'words' => ['Sledge' => 'A vehicle that slides on runners instead of wheels.', 'Friction' => 'The force that slows things rubbing together.', 'Runner' => 'A long smooth strip under a sledge.'],
  'sources' => ['bonn', 'arnold', 'lehner'],
  'related' => ['lifting-lever', 'pyramid', 'building-materials'],
],
],
'heaven' => [
// The four vehicles are parts of the story of Jesus too (see build/worlds/heaven.php), in its chapters.
'swan-boat' => [
  'name' => 'Swan boat', 'latin' => 'Luke 5:1–11', 'cat' => 'begins', 'src' => 'vehicle/car_3.png', 'part' => [13, 'Fishers of people'],
  'summary' => 'A swan-shaped golden boat with white wings. From a fishing boat on the Sea of Galilee, Jesus called his first followers.',
  'facts' => ['Read it' => 'Luke 5:1–11 and Mark 4:35–41', 'Where' => 'The Sea of Galilee', 'Key words' => '"From now on you will catch men"', 'Real world' => 'A fishing boat from Jesus\'s time, found in 1986'],
  'sections' => [
    ['Fishers of people', HEAVEN_GOSPEL, [
      'One day, crowds pressed around Jesus on the shore of the Sea of Galilee. He got into a boat belonging to a fisherman named Simon, later called Peter, and taught the people from the water. Then he said: "Put out into deep water and let down your nets for a catch." Simon answered: "Master, we have worked hard all night without catching anything. But because You say so, I will let down the nets" (Luke 5:4–5).',
      'They caught so many fish that their nets began to tear and two boats began to sink. "Do not be afraid," Jesus told Simon. "From now on you will catch men." So Simon, James and John "left everything and followed Him" (Luke 5:10–11).',
      'Later, on the same lake, a storm almost swamped their boat while Jesus slept. He got up and told the wind and the waves, "Be still!", and it was perfectly calm. "Who is this," they asked, "that even the wind and the sea obey Him?" (Mark 4:39–41).',
    ]],
    ['The boat', HEAVEN_PAINTING, [
      'The swan boat glides just above the streets and gardens, and over the pools, carrying people wherever they want to go.',
    ]],
    ['A boat from Jesus\'s time', HEAVEN_REAL, [
      'In 1986, during a drought, two brothers spotted the outline of an old wooden boat in the mud of the Sea of Galilee. Archaeologists dated it to around the time of Jesus. About 8 meters long, it could have carried a crew of fishermen, and it is now shown in a museum on the lake\'s shore.',
    ]],
    ['Swan families', HEAVEN_REAL, [
      'Many swans stay with the same partner for years, often for life, and both parents look after their young, called cygnets. Young cygnets sometimes ride on a parent\'s back, tucked between its wings.',
    ]],
  ],
  'art' => 'The illustration shows a golden boat shaped like a swan, with white wings and a blue seat.',
  'look' => ['Find the swan\'s head.', 'Where is the seat?'],
  'questions' => ['Why do you think the fishermen left everything to follow Jesus?', 'What do you think "you will catch men" means?', 'What did the storm show the disciples about Jesus?'],
  'words' => ['Fisherman' => 'Someone who catches fish for a living.', 'Net' => 'A mesh of knotted string for catching fish.', 'Cygnet' => 'A young swan.'],
  'sources' => ['bible-luke', 'bible-mark', 'wachsmann', 'brit-swan'],
  'related' => ['scroll-library', 'lantern-circle', 'spring-pool'],
],
'fruit-donkey' => [
  'name' => 'Donkey with fruit', 'latin' => 'Matthew 21:1–11', 'cat' => 'week', 'src' => 'vehicle/car_4.png', 'part' => [23, 'The King on a donkey'],
  'summary' => 'A white donkey carrying baskets of fruit and flowers. Jesus rode into Jerusalem on a donkey while crowds waved palm branches and shouted for joy.',
  'facts' => ['Read it' => 'Matthew 21:1–11 and John 12:12–18', 'Where' => 'The road into Jerusalem', 'Key words' => '"Hosanna to the Son of David!"', 'Real world' => 'A donkey library in Colombia'],
  'sections' => [
    ['The King on a donkey', HEAVEN_GOSPEL, [
      'News about Jesus had spread everywhere. He had raised his friend Lazarus from the dead, telling Lazarus\'s sister Martha: "I am the resurrection and the life. Whoever believes in Me will live, even though he dies" (John 11:25).',
      'At Passover time, Jesus came to Jerusalem riding a young donkey, just as the prophet Zechariah had written: "See, your King comes to you, gentle and riding on a donkey" (Matthew 21:5). A huge crowd spread their cloaks on the road, and others cut branches from the trees. They took palm branches and went out to meet him (John 12:13), shouting: "Hosanna to the Son of David! Blessed is He who comes in the name of the Lord! Hosanna in the highest!" (Matthew 21:9).',
      'Christians remember this day on Palm Sunday, a week before Easter.',
    ]],
    ['The donkey', HEAVEN_PAINTING, [
      'The donkey visits every street, and the fruit and flowers in its baskets are free for anyone who wants them.',
    ]],
    ['Donkeys in our world', HEAVEN_REAL, [
      'Donkeys were tamed in Africa about 7,000 years ago and still carry loads in many countries. In Colombia, a teacher named Luis Soriano has for years carried books to children in faraway villages on two donkeys, Alfa and Beto, as his "Biblioburro", or donkey library.',
    ]],
    ['The wild donkey', HEAVEN_REAL, [
      'The donkey\'s wild ancestor, the African wild ass, still lives in the rocky deserts of Eritrea and Ethiopia. It is now critically endangered, with only a few hundred at most left in the wild.',
    ]],
  ],
  'art' => 'The illustration shows a white donkey carrying baskets of fruit and flowers, led by a smiling boy in a white tunic.',
  'look' => ['Find the baskets of fruit.', 'Who is leading the donkey?'],
  'questions' => ['Why do you think Jesus rode a donkey instead of a war horse?', 'Why did the crowd shout "Hosanna"?', 'How could a donkey library help children?'],
  'words' => ['Hosanna' => 'A Hebrew word meaning "Save us!", shouted as praise.', 'Palm Sunday' => 'The Sunday before Easter, remembering Jesus\'s ride into Jerusalem.', 'Humble' => 'Not proud; not thinking you are better than others.'],
  'sources' => ['bible-matthew', 'bible-john', 'bible-zechariah', 'brit-donkey', 'cnn-biblioburro', 'iucn-ass'],
  'related' => ['hall-of-treasures', 'banquet-hall', 'welcome-hall'],
],
'golden-chariot' => [
  'name' => 'Golden chariot', 'latin' => 'Acts 8:26–39', 'cat' => 'news', 'src' => 'vehicle/car_1.png', 'part' => [32, 'Good news on the road'],
  'summary' => 'A small golden chariot pulled by a white horse. An official from Africa, reading the Bible in his chariot, heard the good news about Jesus.',
  'facts' => ['Read it' => 'Acts 2 and Acts 8:26–39', 'Where' => 'The desert road from Jerusalem to Gaza', 'Key words' => '"He was led like a sheep to the slaughter"', 'Real world' => 'The ancient kingdom of Kush, south of Egypt'],
  'sections' => [
    ['Good news on the road', HEAVEN_GOSPEL, [
      'Fifty days after Easter, at the feast of Pentecost, the Holy Spirit came on Jesus\'s followers with "a sound like a mighty rushing wind" and what looked like flames of fire resting on each of them (Acts 2:2–3). Peter told the crowds about Jesus: "Repent and be baptized, every one of you, in the name of Jesus Christ for the forgiveness of your sins" (Acts 2:38). About three thousand people believed that day.',
      'Soon the good news spread beyond Jerusalem. An angel sent Philip, one of Jesus\'s followers, to a desert road. There an official of the queen of the Ethiopians was riding home in his chariot, reading the prophet Isaiah: "He was led like a sheep to the slaughter, and as a lamb before the shearer is silent, so He did not open His mouth" (Acts 8:32).',
      'The official asked who the prophet was talking about. "Then Philip began with this very Scripture and told him the good news about Jesus" (Acts 8:35). When they came to some water, the official was baptized, and he "went on his way rejoicing" (Acts 8:39).',
    ]],
    ['Chariots of fire', HEAVEN_BIBLE, [
      'Long before, the prophet Elijah was taken up to heaven when "a chariot of fire with horses of fire appeared… and Elijah went up into heaven in a whirlwind" (2 Kings 2:11).',
    ]],
    ['The chariot', HEAVEN_PAINTING, [
      'No one in this city is ever in a hurry, so the golden chariot is for slow, happy rides, with room for a friend to sit beside you and talk.',
    ]],
    ['The kingdom of Kush', HEAVEN_REAL, [
      'The "Ethiopians" of the Bible came from the kingdom of Kush, along the Nile south of Egypt, in what is now Sudan. Kush was often ruled by powerful queens with the title kandake, or Candace. Its city of Meroë is famous for about 200 small, steep pyramids.',
    ]],
    ['Real chariots', HEAVEN_REAL, [
      'Light chariots with spoked wheels were first made about 4,000 years ago and spread across Asia, Egypt and Europe. You can find out how Egyptians and Romans used them in the Ancient Egypt and Ancient Rome worlds of this atlas.',
    ]],
  ],
  'art' => 'The illustration shows a small golden chariot with blue seats, pulled by a white horse.',
  'look' => ['Find the white horse.', 'Where could a friend sit beside the driver?'],
  'questions' => ['What was the official reading when Philip met him?', 'Why do you think he wanted to be baptized right away?', 'Who could you tell some good news to?'],
  'words' => ['Pentecost' => 'A feast fifty days after Passover, when the Holy Spirit came on Jesus\'s followers.', 'Official' => 'A person with an important job in a government.', 'Chariot' => 'A light two-wheeled vehicle pulled by horses.'],
  'sources' => ['bible-acts', 'bible-kings', 'brit-kush', 'brit-chariot'],
  'related' => ['cloud-island', 'harp-workshop', 'fruit-donkey'],
],
'cloud-carriage' => [
  'name' => 'Cloud carriage', 'latin' => 'Acts 1:10–11', 'cat' => 'new', 'src' => 'vehicle/car_2.png', 'part' => [34, 'Coming with the clouds'],
  'summary' => 'A little white carriage that floats on a puff of cloud. The Bible promises that Jesus will come back, coming with the clouds.',
  'facts' => ['Read it' => 'Acts 1:10–11, 1 Thessalonians 4:16–17 and Revelation 1:7', 'Where' => 'The Mount of Olives, and the whole world', 'Key words' => '"This same Jesus… will come back"', 'Real world' => 'Maglev trains, lifted by magnets'],
  'sections' => [
    ['Coming with the clouds', HEAVEN_GOSPEL, [
      'As Jesus\'s friends stood staring into the sky where he had gone, two men dressed in white stood beside them. "Men of Galilee," they said, "why do you stand here looking into the sky? This same Jesus, who has been taken from you into heaven, will come back in the same way you have seen Him go into heaven" (Acts 1:11).',
      'The Bible promises: "Behold, He is coming with the clouds, and every eye will see Him" (Revelation 1:7). "The Lord Himself will descend from heaven… with the trumpet of God," and his people will meet him, "and so we will always be with the Lord" (1 Thessalonians 4:16–17). No one knows the day or the hour (Matthew 24:36), so Jesus told his followers to be ready.',
    ]],
    ['Clouds as chariots', HEAVEN_BIBLE, [
      'A psalm praises God for "making the clouds His chariot, walking on the wings of the wind" (Psalm 104:3).',
    ]],
    ['The carriage', HEAVEN_PAINTING, [
      'With no wheels, the carriage never bumps or rattles. It glides wherever its passengers want to go.',
    ]],
    ['Floating for real', HEAVEN_REAL, [
      'Maglev trains really do float: powerful magnets lift them about a centimeter above the track and push them along, so there are no wheels to rub. A maglev line has carried passengers in Shanghai since 2004, and in 2015 a test train in Japan reached 603 kilometers an hour.',
    ]],
  ],
  'art' => 'The illustration shows a little white carriage with gold trim and blue seats, floating on a puff of cloud.',
  'look' => ['Find the cloud under the carriage.', 'Where would passengers sit?'],
  'questions' => ['What did the two men in white promise?', 'Why do you think Jesus told his followers to be ready?', 'How can magnets lift a whole train?'],
  'words' => ['Maglev' => 'Short for magnetic levitation: floating on magnets.', 'Carriage' => 'A vehicle for carrying people.', 'Promise' => 'Saying you will certainly do something.'],
  'sources' => ['bible-acts', 'bible-rev', 'bible-1thess', 'bible-matthew', 'bible-psalms', 'brit-maglev'],
  'related' => ['cloud-island', 'harp-workshop', 'pearl-gate'],
],
],
'medieval' => [
'covered-wagon' => [
  'name' => 'Covered wagon', 'latin' => 'carrier\'s wagon', 'src' => 'vehicle/car_1.png',
  'summary' => 'A four-wheeled wagon with a cloth cover, pulled by horses, that carried goods and travelers between towns.',
  'facts' => ['Pulled by' => 'Horses or oxen', 'Speed' => 'About walking pace', 'Carried' => 'Goods to market, and sometimes passengers', 'Roads' => 'Mostly earth tracks, muddy in winter'],
  'sections' => [
    ['On the road', [
      'Medieval roads were mostly earth tracks. In winter the mud could make them almost impossible to use. Carriers ran wagons between towns on regular days, with goods, letters and sometimes passengers.',
      'Heavy goods often went by river or by sea instead. In England in the 1300s, moving a load by road cost about twice as much as moving it by river.',
    ]],
    ['Horses take over', [
      'For centuries, oxen did the heavy work. Then the padded horse collar spread across Europe. It let a horse pull hard without choking, so more farmers and carters used horses, which were faster than oxen.',
    ]],
  ],
  'art' => 'The illustration shows a wooden wagon with a green cloth cover, a lantern and a basket of apples, pulled by two ponies.',
  'look' => ['Count the wheels.', 'What do you think is under the cover?'],
  'questions' => ['Why might traders send heavy goods by boat instead of by road?', 'Why did the city of York make iron wheels pay, and not wooden ones?', 'What would you pack if your whole family had one wagon?'],
  'words' => ['Carrier' => 'A person who carries goods for others, for a fee.', 'Horse collar' => 'A padded collar that lets a horse pull heavy loads.', 'Wagon' => 'A vehicle with four wheels; a cart has two.'],
  'sources' => ['luttrell', 'york-wain', 'masschaele', 'wiki-wagons', 'nps-wagon', 'blm-trail', 'brit-transport', 'brit-horsecollar'],
  'related' => ['merchants-house', 'market-hall', 'gatehouse'],
],
'horse-and-rider' => [
  'name' => 'Horse and rider', 'latin' => 'palfrey and destrier', 'src' => 'vehicle/car_2.png',
  'summary' => 'A rider on horseback: the fastest way to travel in medieval Europe, for knights, messengers and nobles.',
  'facts' => ['War horse' => 'The destrier, strong and costly', 'Riding horse' => 'The palfrey, with a smooth gait for long trips', 'Gear' => 'Saddle, stirrups and horseshoes', 'Cared for by' => 'Grooms, squires and blacksmiths'],
  'sections' => [
    ['Horses for every job', [
      'Medieval people named horses by their work. The destrier was the knight\'s great war horse, strong enough to carry a rider in armor, and very expensive. The palfrey had a smooth walking gait, comfortable for long journeys. Sturdy packhorses carried loads.',
    ]],
    ['Stirrups and shoes', [
      'Stirrups, which reached Europe in the early Middle Ages, gave riders a steady seat, so a knight could charge with a lance. Iron horseshoes, nailed on by a blacksmith, protected hooves on hard and stony roads.',
    ]],
  ],
  'art' => 'The illustration shows a brown horse in a red cloth with gold lilies, ridden by a young man in a blue tunic and red cape. The lily, or fleur-de-lis, was a common design in medieval heraldry.',
  'look' => ['Find the stirrups.', 'Find the lily shapes on the horse\'s cloth.'],
  'questions' => ['Why would a knight need a different horse from a traveler?', 'How did stirrups help riders?', 'Who looks after animals in your community?'],
  'words' => ['Destrier' => 'A strong war horse ridden by a knight.', 'Palfrey' => 'A riding horse with a smooth, easy gait.', 'Stirrup' => 'A loop hanging from a saddle to hold the rider\'s foot.'],
  'sources' => ['brit-knight', 'brit-transport'],
  'related' => ['blacksmith', 'tournament-field', 'knight-statue'],
],
'hay-cart' => [
  'name' => 'Hay cart', 'latin' => 'haymaking', 'src' => 'vehicle/car_3.png',
  'summary' => 'An ox cart piled high with hay, cut in summer to feed the animals through the winter.',
  'facts' => ['Pulled by' => 'An ox or a horse', 'Haymaking' => 'Early summer, around June', 'Tools' => 'Scythes, rakes and pitchforks', 'Hay fed' => 'Horses, oxen and cows in winter'],
  'sections' => [
    ['Food for the winter', [
      'Grass stops growing in winter, so farmers cut it in summer, left it to dry in the sun, and stored it as hay. Without enough hay, animals went hungry, so haymaking was one of the busiest times of the farming year. Whole villages worked together with scythes, rakes and pitchforks.',
      'Meadows where the best hay grew were valuable, and they were often shared out in strips like the fields.',
    ]],
    ['The labors of the months', [
      'Many medieval prayer books and church carvings show a calendar of the "labors of the months": plowing, sowing, haymaking, harvesting and feasting at Christmas. Haymaking usually belongs to June or July.',
    ]],
  ],
  'art' => 'The illustration shows a wooden cart with a big golden load of hay tied with rope, pulled by an ox.',
  'look' => ['Find the rope that holds the hay on.', 'How high is the hay piled?'],
  'questions' => ['Why did farmers need to store food for their animals?', 'What would happen if it rained all through haymaking?', 'What jobs in your area depend on the seasons?'],
  'words' => ['Hay' => 'Grass that is cut and dried to feed animals.', 'Scythe' => 'A tool with a long curved blade for cutting grass.', 'Meadow' => 'A field of grass, often cut for hay.'],
  'sources' => ['brit-openfield', 'bl-luttrell'],
  'related' => ['farmstead', 'windmill', 'shepherds-cottage'],
],
'donkey-cart' => [
  'name' => 'Donkey cart', 'latin' => 'cooper\'s barrels', 'src' => 'vehicle/car_4.png',
  'summary' => 'A small cart pulled by a donkey, loaded with wooden barrels of ale, wine or salted fish.',
  'facts' => ['Pulled by' => 'A donkey or a pony', 'Barrels held' => 'Ale, wine, salted fish, flour and nails', 'Barrels made by' => 'Coopers', 'Why barrels' => 'Strong, and easy to roll'],
  'sections' => [
    ['Barrels for everything', [
      'Medieval people stored and shipped many goods in wooden barrels: ale, wine, salted herring, butter, flour, even nails. A barrel is strong, keeps things dry, and can be rolled by one person, even when it is heavy.',
      'Barrels were made by coopers. They shaped wooden staves, bent them into a curve and held them tight with hoops of wood or iron. A good barrel did not leak a drop.',
    ]],
    ['Small carts', [
      'Donkeys and ponies pulled small carts through narrow town streets and lanes where big wagons could not fit. Donkeys are patient, strong for their size and need less food than horses.',
    ]],
  ],
  'art' => 'The illustration shows a grey donkey pulling a little wooden cart loaded with barrels.',
  'look' => ['Count the barrels.', 'Find the hoops on each barrel.'],
  'questions' => ['Why is a barrel easier to move than a box of the same weight?', 'What do we pack goods in today?', 'Why would a donkey suit narrow streets?'],
  'words' => ['Cooper' => 'A person who makes barrels.', 'Stave' => 'One of the curved wooden boards of a barrel.', 'Hoop' => 'A ring that holds a barrel together.'],
  'sources' => ['brit-cooperage', 'brit-transport'],
  'related' => ['bakery', 'market-hall', 'feast-hall'],
],
],
];

// Add the vehicles to each world: a new category, the pages and their sources.
foreach ($VEHICLES as $w => $list) {
  $WORLD_DATA[$w]['cats']['vehicles'] = VEHICLE_CAT;
  $WORLD_DATA[$w]['sources'] += $VEHICLE_SOURCES[$w];
  foreach ($list as $slug => $r) {
    if (isset($WORLD_DATA[$w]['pages'][$slug])) fwrite(STDERR, "vehicle slug clashes with a page: $w/$slug\n");
    $WORLD_DATA[$w]['pages'][$slug] = $r + ['cat' => 'vehicles', 'vehicle' => true];
  }
}

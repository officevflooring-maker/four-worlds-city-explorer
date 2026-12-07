<?php
// People of each world, from the supplied people art (people-batch-03): one pose cut from each walk strip.
// Images: public/assets/worlds/{world}/{people-1..6,worker-1..2}-{256,512}.webp, copied by
// tools/copy-people-vehicles.sh. Each world gets a page at /worlds/{world}/people/.
// Each person: [name, short role, text, building pages where you might meet them].

// The Egypt and Heaven pictures leave more room above the head (the figure fills .8 of the frame, not .9), so the
// maps draw those people a little bigger to match the other worlds.
const PEOPLE_SCALE = ['egypt' => 1.125, 'heaven' => 1.125];

$PEOPLE_INTRO = [
  'roman'  => ['People of Ancient Rome', 'Who lived and worked in a Roman city? At its height Rome may have had around a million people, from senators to enslaved workers. Their clothes often showed who they were.', 'history'],
  'modern' => ['People of the Modern Town', 'A town has to work for everyone: children walking to school, runners, older people, dog walkers and workers. Each person uses the same streets in a different way.', 'real',
    'Meet the people of the Modern Town: children, runners, older neighbors, dog walkers and builders, and how each of them uses the same streets.'],
  'green'  => ['People of the Green World', 'The people of this forest city are painted characters, but their jobs are real. Rangers, gardeners, woodworkers, hikers and forest-school children look after forests, water and wildlife in many places today.', 'painting',
    'Meet the people of the Green World: a ranger, gardeners, a woodworker, a hiker and a forest-school child, and the real jobs and ideas behind them.'],
  'future' => ['People and robots of the Future', 'An imagined Moon and Mars settlement. Every person has an important job, and robots do the dull, dirty and dangerous work. The jobs are based on real space careers.', 'speculative'],
  'egypt'  => ['People of Ancient Egypt', 'Who lived and worked along the Nile? Most Egyptians were farmers, but the country also needed scribes, builders, soldiers, priests and traders. In the heat, most people wore simple white linen; jewelry and wigs showed who was rich.', 'history'],
  'heaven' => ['People of the Heavenly City', 'These paintings show the people of the city the Bible promises. The Bible pictures a great crowd "from every nation and tribe and people and tongue" in heaven (Revelation 7:9), where no one is sick, hungry or sad. The pictures show residents, musicians, builders and angels.', 'painting',
    'Meet the people of the Heavenly City: residents, musicians, builders and angels, the Bible verses behind them, and where they appear in the story of Jesus.'],
  'medieval' => ['People of the Medieval Kingdom', 'Who lived in a medieval town? Most people in the Middle Ages were farmers, but towns were full of bakers, masons, carpenters, merchants, monks and nuns, and children who helped with the work. Clothes were made of wool and linen, and bright dyes cost more.', 'history',
    'Meet the people of a medieval town: a baker\'s girl, a squire, a child with a toy horse, a lady with a prayer book, a stonemason and a carpenter.'],
];

$PEOPLE = [
'roman' => [
  'people-1' => ['Roman woman', 'Citizen in a stola', 'A married Roman woman wore a long dress called a stola, often with a shawl called a palla over her head and shoulders when she went out. Women could own property and run businesses, but could not vote or hold office.', ['domus', 'temple-of-vesta', 'public-baths']],
  'people-2' => ['Senator', 'Lawmaker in a toga', 'Only Roman citizens could wear the toga, a big piece of wool wrapped around the body. Senators had a broad purple stripe on their tunic. They met in the Curia to debate and advise.', ['curia', 'forum', 'basilica']],
  'people-3' => ['Roman boy', 'Child in a tunic', 'Children wore simple tunics. Boys from families who could pay went to a teacher from about age seven to learn reading, writing and arithmetic; many children worked instead.', ['school', 'apartment-block', 'circus']],
  'people-4' => ['Merchant', 'Trader carrying amphorae', 'Merchants bought and sold goods such as olive oil, wine and grain, which arrived by ship and were stored in warehouses. Trade linked Rome with the whole Mediterranean.', ['warehouse', 'shop', 'donkey-cart']],
  'people-5' => ['Girl going to market', 'Shopper with a basket', 'Most Romans in the city lived in apartments without kitchens, so they bought food every day from shops, markets and snack bars, and fetched water from public fountains.', ['street-food', 'public-fountain', 'shop']],
  'people-6' => ['Legionary', 'Soldier with a shield', 'Legionaries were professional soldiers who served for about 25 years. As well as fighting, they built roads, bridges, forts and walls.', ['city-walls', 'triumphal-arch', 'victory-column']],
  'worker-1' => ['Stone carrier', 'Builder at work', 'Huge building projects needed thousands of workers, both free laborers and enslaved people. They quarried, carried and lifted stone, with cranes for the heaviest blocks.', ['crane', 'building-materials', 'amphitheater']],
  'worker-2' => ['Carpenter', 'Worker carrying timber', 'Carpenters made roofs, scaffolding, cranes and the wooden molds used to shape concrete arches and domes.', ['crane', 'pantheon', 'aqueduct']],
],
'modern' => [
  'people-1' => ['Neighbor out walking', 'Walking to the shops', 'Walking is the oldest way to get around, and every trip starts and ends on foot. Wide sidewalks, shade trees and short crossings make walking easier and safer.', ['streets-crosswalks', 'mixed-use-building', 'corner-store']],
  'people-2' => ['Office worker', 'Commuting with a briefcase', 'Many people travel into the center each day for work. How they get there, by car, bus, train, bike or on foot, shapes traffic and air quality.', ['office-building', 'skyscraper', 'taxi']],
  'people-3' => ['Teen with a backpack', 'On the way to school', 'Children and teens can\'t drive, so they depend on safe walking and cycling routes, buses and nearby schools, parks and libraries.', ['school', 'public-library', 'recreation-center']],
  'people-4' => ['Runner', 'Out for exercise', 'Parks, paths and sports fields make it easy for people to stay active close to home.', ['park-pond', 'sports-field', 'recreation-center']],
  'people-5' => ['Older neighbor', 'Walking with a cane', 'Benches, curb ramps, even sidewalks and long enough crossing times help older people stay independent. Good design for them helps everyone.', ['health-clinic', 'community-center', 'streets-crosswalks']],
  'people-6' => ['Dog walker', 'Walking the dog', 'Dog walkers are out in every season and often know the neighborhood best. Parks and green spaces matter to them and their dogs.', ['park-pond', 'community-garden', 'playground']],
  'worker-1' => ['Construction worker', 'Carrying supplies', 'Builders wear hard hats and high-visibility vests to stay safe on site.', ['tower-crane', 'building-materials', 'pickup-truck']],
  'worker-2' => ['Carpenter', 'Carrying lumber', 'Carpenters frame houses, build stairs and fit doors and windows.', ['single-family-house', 'building-materials', 'warehouse']],
],
'green' => [
  'people-1' => ['Neighbor in linen', 'Walking to the market', 'Linen is woven from the stems of the flax plant, one of the oldest cloths people make. Flax fibers about 30,000 years old have been found in a cave in Georgia, in the Caucasus.', ['market-hall', 'natural-cottage', 'garden-court']],
  'people-2' => ['Forest ranger', 'Carrying a coil of rope', 'Rangers look after parks and forests. They keep trails safe, watch for fires, count wildlife and teach visitors. The first national park, Yellowstone, was set up in the United States in 1872.', ['wild-grove', 'stag-monument', 'spring-circle']],
  'people-3' => ['Forest-school child', 'Off to learn outdoors', 'At a forest school, children learn outside in all weather: building shelters, finding plants and animals and telling stories. Forest kindergartens began in Denmark in the 1950s.', ['treehouse-school', 'flower-meadow', 'canopy-walkway']],
  'people-4' => ['Hiker', 'With a walking stick and a bedroll', 'Hikers follow marked trails, like the Appalachian Trail in the eastern United States, about 2,200 miles long. Good hikers stay on the path and carry their trash home.', ['forest-gym', 'waterfall-tower', 'domed-observatory']],
  'people-5' => ['Older gardener', 'Watering the gardens', 'In shared gardens, neighbors grow food together. Watering early in the morning or in the evening saves water, because less of it dries up in the sun.', ['garden-court', 'tree-library', 'flower-meadow']],
  'people-6' => ['Walker in a wool cap', 'Out for a walk with a stick', 'Studies link time among trees and green spaces with less stress. Gentle paths and benches help older people enjoy them too.', ['forest-gym', 'council-terrace', 'open-air-theater']],
  'worker-1' => ['Woodworker', 'Carrying a bundle of wood', 'Wood is a material that grows back when foresters plant new trees. Woodworkers build houses and furniture, and repair things so they last longer.', ['woodworking-workshop', 'timber-house', 'living-crane']],
  'worker-2' => ['Apple picker', 'Carrying the harvest', 'An apple tree can bear fruit for many decades. Food grown close to home has a shorter trip to the table.', ['market-hall', 'canopy-market', 'garden-court']],
],
'future' => [
  'people-1' => ['Settler', 'In a light pressure suit', 'Settlers would need suits whenever they went outside. Real spacesuits provide air, pressure, warmth and protection from dust and radiation.', ['airlock-hangar', 'habitat-cluster', 'lunar-base']],
  'people-2' => ['Engineer', 'In an orange flight suit', 'Engineers would keep life support, power and machines running. Astronauts spend a lot of their time on maintenance and repairs.', ['water-recycler', 'power-tower', 'fab-shop']],
  'people-3' => ['Pilot', 'With a visor and flight gear', 'Pilots and rover drivers would move people and cargo safely between landing pads, bases and work sites.', ['spaceport', 'pressurized-rover', 'launch-pad']],
  'people-4' => ['Security robot', 'Armored helper', 'An imagined robot in protective armor. Real robots are mostly used for inspection and dangerous jobs, and people decide what robots are allowed to do.', ['operations-center', 'robot-helpers', 'civic-dome']],
  'people-5' => ['Doctor', 'Scientist in a lab coat', 'Far from Earth, the crew must handle medical problems themselves, with help from doctors on Earth by video and ultrasound guidance.', ['medical-bay', 'science-lab', 'gravity-gym']],
  'people-6' => ['Helper robot', 'Round assistant', 'Small robots like the Astrobee free-flyers on the space station take inventory, film experiments and save astronauts\' time.', ['robot-helpers', 'telepresence', 'habitat-cluster']],
  'worker-1' => ['Cargo robot', 'Carrying a container', 'Robots that lift and carry would move supplies, ice and parts around the base.', ['robotics-factory', 'ice-mine', 'cargo-pod']],
  'worker-2' => ['Cart robot', 'Pushing a supply cart', 'Robots that push carts would move heavy equipment so people don\'t have to.', ['robotic-crane', 'fab-shop', 'building-materials']],
],
'egypt' => [
  'people-1' => ['Water carrier', 'Fetching water from the river', 'Most families fetched water every day from the Nile, a canal or a well, carrying it home in clay jars, often on their heads. At villages far from the river, like Deir el-Medina, donkeys carried the water up.', ['lotus-pool', 'village-house', 'palm-grove']],
  'people-2' => ['Scribe', 'Writer with a papyrus scroll', 'Scribes were among the few people who could read and write. They recorded harvests, taxes and building work, wrote letters and copied texts, and their job was one of the most respected in Egypt.', ['scribe-school', 'house-of-life', 'granary']],
  'people-3' => ['Child with figs', 'Helping at home', 'Children helped their families from an early age: fetching water, minding animals, gathering fruit and helping in the fields. They also played with balls, dolls, spinning tops and board games.', ['palm-grove', 'family-house', 'market']],
  'people-4' => ['Palace guard', 'Guard with a spear and shield', 'Guards watched over palaces, temples and tombs. Egyptian soldiers carried spears, shields, axes and bows, and a famous group of guards called the Medjay kept watch over the desert roads and the royal tombs.', ['pharaohs-palace', 'royal-treasury', 'watchtower']],
  'people-5' => ['Farmer', 'Carrying the harvest', 'Most Egyptians were farmers. When the flood went down they plowed and sowed the wet fields, and in spring they harvested wheat and barley. Part of every harvest was paid to the state as tax.', ['granary', 'palm-grove', 'family-house']],
  'people-6' => ['Woman with a cat', 'Taking the family cat home', 'Egyptian women could own land, run businesses, make contracts and go to court, more rights than women had in many ancient lands. Many families kept cats, which protected stored food from mice.', ['cat-statue', 'garden-villa', 'market']],
  'worker-1' => ['Brick carrier', 'Builder carrying mud bricks', 'Builders made and laid millions of mud bricks for houses, palaces, walls and granaries. Paintings in the tomb of Rekhmire show workers mixing mud, shaping bricks in molds and carrying them away.', ['mud-brick-house', 'building-materials', 'lifting-lever']],
  'worker-2' => ['Young builder', 'Carrying a clay jar', 'Building sites needed water for mixing mortar and plaster, and for thirsty workers. Unglazed clay jars kept water cool, because a little water seeps through the clay and evaporates.', ['building-materials', 'stone-sledge', 'pyramid']],
],
'heaven' => [
  'people-1' => ['Woman in white', 'A resident of the city', 'In the Book of Revelation, a great crowd "from every nation, tribe, people and language" stands in heaven wearing white robes (Revelation 7:9). In these paintings, everyone who lives here is welcome, at home and at peace.', ['welcome-hall', 'garden-of-light', 'marble-cottage']],
  'people-2' => ['Harpist', 'Musician with a golden harp', 'Music fills the Bible: King David played the lyre and wrote many of the psalms, and Paul and Silas sang hymns to God at midnight in prison (Acts 16:25). Harps and lyres are among the oldest instruments: some found in the royal tombs of Ur, in what is now Iraq, are about 4,500 years old.', ['harp-workshop', 'bell-tower', 'lantern-circle']],
  'people-3' => ['Child with a palm branch', 'Waving in celebration', 'When Jesus rode into Jerusalem, the crowds took palm branches and went out to meet him (John 12:13), and Revelation pictures a great crowd in heaven holding palm branches (Revelation 7:9). Palm branches are a sign of joy and victory.', ['fruit-donkey', 'golden-track', 'pearl-gate']],
  'people-4' => ['Angel with a trumpet', 'Messenger with good news', 'In the Bible, angels are God\'s messengers: Gabriel told Mary that she would have a son, Jesus, and the Bible says that the Lord will come back "with the trumpet of God" (1 Thessalonians 4:16). This angel is one artist\'s picture; the Bible describes angels in different ways.', ['angel-statue', 'bell-tower', 'cloud-carriage']],
  'people-5' => ['Elder with a staff', 'Wise and welcoming', 'The Bible honors older people: "Gray hair is a crown of glory" (Proverbs 16:31). Revelation pictures 24 elders dressed in white around God\'s throne (Revelation 4:4), and in many families grandparents are the keepers of stories and advice.', ['hall-of-wisdom', 'school-of-wisdom', 'scroll-library']],
  'people-6' => ['Woman with golden fruit', 'Sharing the harvest', 'Fruit appears all through the Bible, from the trees of the garden of Eden (Genesis 2:9) to the tree of life with its twelve kinds of fruit (Revelation 22:2). The Bible says that "the fruit of the Spirit is love, joy, peace, patience, kindness, goodness, faithfulness, gentleness, and self-control" (Galatians 5:22–23).', ['tree-of-life', 'sharing-pavilion', 'banquet-hall']],
  'worker-1' => ['Angel builder', 'Carrying a gold brick', 'In these paintings, even angels help build. Jesus told his friends that he was going to "prepare a place" for them (John 14:2). Building homes with and for other people is one of the most practical kinds of kindness.', ['light-crane', 'building-materials', 'house-of-many-rooms']],
  'worker-2' => ['Pearl carrier', 'Bringing a pearl for the gates', 'In Revelation, each of the city\'s twelve gates is made of a single pearl (Revelation 21:21). Real pearls grow inside oysters and mussels, layer by layer, around a tiny piece of grit or tissue that got inside.', ['pearl-gate', 'building-materials', 'hall-of-treasures']],
],
'medieval' => [
  'people-1' => ['Baker\'s daughter', 'Carrying fresh loaves', 'Children often worked in the family trade. A baker\'s family rose before dawn to light the oven, and children carried loaves to customers and to market. Bread was so important that its weight and price were set by law.', ['bakery', 'market-hall', 'windmill']],
  'people-2' => ['Squire', 'A knight in training', 'A squire was a teenager training to become a knight. He looked after a knight\'s horse and armor, practiced with sword, shield and lance, and followed his knight to tournaments and to war.', ['training-yard', 'tournament-field', 'knight-statue']],
  'people-3' => ['Child with a toy horse', 'Playing in the street', 'Medieval children played with balls, spinning tops, dolls, marbles and little toy knights and horses. Archaeologists have found toys made of wood, clay and even metal in the mud of old towns like London.', ['peasant-cottage', 'village-well', 'orchard']],
  'people-6' => ['Lady with a prayer book', 'Walking to church at dusk', 'Wealthy families owned books of hours: small, beautifully painted prayer books with prayers for each part of the day. They were often the first books children learned to read from. A lantern with a candle lit the way home after dark.', ['scriptorium', 'chapel', 'manor-house']],
  'worker-1' => ['Stonemason', 'Carrying a cut stone', 'Masons cut and laid the stones of castles, churches and bridges. Master masons also designed buildings, much like architects today. Many masons cut their own small mark into the stones they shaped.', ['building-materials', 'crane', 'abbey']],
  'worker-2' => ['Carpenter', 'Carrying oak beams', 'Carpenters built the timber frames of houses and halls, roofs, floors, carts and the scaffolding builders stood on. They joined beams with wooden pegs instead of nails, using joints that could last for centuries.', ['town-house', 'great-hall', 'building-materials']],
],
];

// What a legionary wore (the Roman people page, under the people): five pieces in museums and one reenactor's copy, from
// head to toe. Photos from Wikimedia Commons, cropped and saved as public/assets/photos/roman/legionary-*-{800,1600}.webp;
// captions in build/photos/roman-captions.php; listed on the Credits page.
$PEOPLE_GEAR = ['roman' => [
  ['img' => 'legionary-helmet', 'name' => 'Helmet', 'file' => 'File:Caerleon, Roman Legionary Museum, Early c1st iron legionary helmet - geograph.org.uk - 7604412.jpg',
    'author' => 'Michael Garlick', 'license' => 'CC BY-SA 2.0', 'licenseUrl' => 'https://creativecommons.org/licenses/by-sa/2.0',
    'page' => 'https://commons.wikimedia.org/wiki/File:Caerleon,_Roman_Legionary_Museum,_Early_c1st_iron_legionary_helmet_-_geograph.org.uk_-_7604412.jpg'],
  ['img' => 'legionary-breastplate', 'name' => 'Body armor', 'file' => 'File:Lorica segmentata remains and recreation.jpg',
    'author' => 'FropFrop', 'license' => 'CC BY-SA 4.0', 'licenseUrl' => 'https://creativecommons.org/licenses/by-sa/4.0',
    'page' => 'https://commons.wikimedia.org/wiki/File:Lorica_segmentata_remains_and_recreation.jpg'],
  ['img' => 'legionary-belt', 'name' => 'Belt', 'file' => 'File:Roman cingulum 1.jpg',
    'author' => 'Matthias Kabel', 'license' => 'CC BY-SA 3.0', 'licenseUrl' => 'https://creativecommons.org/licenses/by-sa/3.0/',
    'page' => 'https://commons.wikimedia.org/wiki/File:Roman_cingulum_1.jpg'],
  ['img' => 'legionary-sword', 'name' => 'Sword', 'file' => 'File:Mainz sword.jpg',
    'author' => 'Jononmac46', 'license' => 'CC BY-SA 4.0', 'licenseUrl' => 'https://creativecommons.org/licenses/by-sa/4.0',
    'page' => 'https://commons.wikimedia.org/wiki/File:Mainz_sword.jpg'],
  ['img' => 'legionary-shield', 'name' => 'Shield', 'file' => 'File:Ag-obj-5959-001-pub-large.jpg',
    'author' => 'Yale University Art Gallery', 'license' => 'Public domain', 'licenseUrl' => '',
    'page' => 'https://commons.wikimedia.org/wiki/File:Ag-obj-5959-001-pub-large.jpg'],
  ['img' => 'legionary-sandal', 'name' => 'Sandal', 'file' => 'File:Caliga, Roman soldiers sandal from the 1st Century AD, Landesmuseum, Mainz (11408265805).jpg',
    'author' => 'Carole Raddato', 'license' => 'CC BY-SA 2.0', 'licenseUrl' => 'https://creativecommons.org/licenses/by-sa/2.0',
    'page' => 'https://commons.wikimedia.org/wiki/File:Caliga,_Roman_soldiers_sandal_from_the_1st_Century_AD,_Landesmuseum,_Mainz_(11408265805).jpg'],
]];

<?php
// The City Builder's challenges and the example cities people can open and change. Used by the City Builder (build/play.php),
// the teacher guides (build/teach.php, build/teachpages.php), the challenge cards (build/classroom.php) and the scripts
// tools/make-classroom-pictures.sh (pictures of the cities) and tools/challenge-qr.py (a QR code for each challenge).

// id => [title, text, goals, picture, how hard, a question to talk about]. The id is the end of the challenge's link,
// /play/city-builder/#challenge=ID, which teachers share and QR codes hold: never change one.
// Goals: ['needs', n] needs met, ['only', world] every piece from one world, ['every', n] buildings from each world,
// ['max', n] buildings at most, ['nature', n] squares with trees, grass or green places, ['water', n] squares of water.
const CHALLENGES = [
  'roman-town'   => ['A Roman town', 'Use only pieces from Ancient Rome and meet all ten needs.', [['only', 'roman'], ['needs', 10]], 'roman/forum',
    'Easy', 'How does water reach your town, and who is it for?'],
  'mars-base'    => ['A base on Mars', 'Use only Robotic Future pieces and meet all ten needs.', [['only', 'future'], ['needs', 10]], 'future/pressurized-rover',
    'Easy', 'Which building would you send first, and why?'],
  'nile-town'    => ['A town on the Nile', 'Use only Ancient Egypt pieces and meet all ten needs.', [['only', 'egypt'], ['needs', 10]], 'egypt/pyramid',
    'Easy', 'Why did most people in ancient Egypt live close to the river?'],
  'castle-town'  => ['A castle town', 'Use only Medieval Kingdom pieces and meet all ten needs.', [['only', 'medieval'], ['needs', 10]], 'medieval/royal-castle',
    'Easy', 'Who lives in the castle, and who lives around it? What do they need from each other?'],
  'heaven-city'  => ['A heavenly city', 'Use only Heavenly City pieces and meet all ten needs.', [['only', 'heaven'], ['needs', 10]], 'heaven/pearl-gate',
    'Easy', 'Read Revelation 21 and 22. Which of your pieces does the Bible describe?'],
  'small-village'=> ['A small village', 'Meet all ten needs with eight buildings or fewer. Trees and ground do not count.', [['needs', 10], ['max', 8]], 'modern/single-family-house',
    'Tricky', 'Which buildings meet two needs at once? Can you do it with only four?'],
  'green-city'   => ['A green city', 'Meet all ten needs and give nature at least ten squares.', [['needs', 10], ['nature', 10]], 'modern/community-garden',
    'Medium', 'Where would trees help people most on a hot day?'],
  'waterfront'   => ['A waterfront city', 'Add at least four squares of water and meet all ten needs.', [['water', 4], ['needs', 10]], 'roman/lighthouse',
    'Medium', 'What is good about living by the water? What could go wrong?'],
  'time-travel'  => ['Time travel town', 'Use at least two buildings from every world and meet all ten needs.', [['every', 2], ['needs', 10]], 'roman/chariot',
    'Tricky', 'Which need looks most different from world to world?'],
  'forest-city'  => ['A green forest city', 'Use only Green World pieces. Which need is hardest? Try to meet nine.', [['only', 'green'], ['needs', 9]], 'green/treetop-village',
    'Medium', 'Which need is missing? What would you invent to meet it?'],
];
// slug => [name, what it is, one line, alt text of its picture, its code for /play/city-builder/#city=CODE]. The pictures
// are public/assets/cities/<slug>-*.webp. Riverside is also the example in the guide "Design a city project".
const EXAMPLE_CITIES = [
  'riverside' => ['Riverside', 'A town by the river', 'Modern homes, shops and a bridge, with a windmill and a sailing boat from other worlds.',
    'A modern town drawn as a map: two roads with cars cross in front of tall buildings, shops and houses, and a bridge leads over a river with a sailing boat, a windmill and a lighthouse.',
    'm8;m~plaza+mtown-hall.m~plaza+mpublic-library.moffice-building.m~road.m~plaza+mplaza-fountain.mskyscraper.mresidential-tower.mapartment-building.mclock-tower.mmixed-use-building.mcorner-store.m~road+mtaxi!1.m~plaza+mpeople-1.m~plaza+mpublic-art.mcultural-center.mwarehouse.mapartment-building.mschool.mstreet-tree.m~road.mstreet-tree.mpark-pond.msports-field.mtower-crane.molder-home.mhealth-clinic.mrecreation-center.m~road.mplayground.mscience-center.mplace-of-worship.mstreet-tree.mstreet-tree.msingle-family-house.msuburban-house.m~road.mstreet-tree+mpeople-4.mcommunity-garden.msingle-family-house.mfire-lookout.m~road.m~road+mfamily-car.m~road+mpeople-2.m~road.m~road+mpickup-truck!2.m~road.m~road+mdelivery-van.m~road.m~water.m~water+gsailing-boat.m~water.m~road.m~water.m~water.m~water.m~water.kwindmill.korchard.rfarmhouse.m~road+mpeople-3.mcommunity-garden.mstreet-tree+mpeople-6.msuburban-house.mlighthouse&name=Riverside'],
  'aurelia' => ['Aurelia', 'A Roman town', 'Baths, a library and an amphitheater, where two paved streets cross.',
    'A Roman town drawn as a map: an amphitheater, baths and the Pantheon beside paved streets that cross, a fountain on a square, and a lighthouse in the water.',
    'r6;ramphitheater.rolive-tree.rapartment-block.r~road.rpantheon.rolive-tree.rdomus.rlibrary.rpublic-baths.r~road.r~plaza+rbasilica.r~plaza+rcuria.rolive-tree.rvilla.rschool.r~road+rdonkey-cart!1.r~plaza+rpublic-fountain.r~plaza+rpeople-1.rshop.r~plaza+rstreet-food.r~plaza+rpeople-4.r~road.r~plaza+rpeople-2.rolive-tree.r~road+rchariot.r~road.r~road.r~road.r~road+rox-cart!2.r~road.rolive-grove.rfarmhouse.raqueduct.r~road.r~water.r~water+rlighthouse&name=Aurelia'],
  'oakwell' => ['Oakwell', 'A castle town', 'A royal castle, a village well, workshops and a bridge over the river.',
    'A medieval town drawn as a map: a castle and an abbey at the top, timber houses across a cobbled street, and a bridge over the river with a windmill beside it.',
    'k6;kroyal-castle.kgatehouse.k~road.kmanor-house.koak-tree.kwatchtower.kabbey.kbell-tower.k~road.kmarket-hall.kguild-hall.ktown-house.kuniversity.k~plaza+kvillage-well.k~road.k~plaza+kpeople-1.k~plaza+kpeople-3.kbakery.koak-tree.kherb-garden.k~road+khay-cart!1.ktower-house.kblacksmith.koak-tree.k~road+kpeople-2.k~road.k~road.k~road+khorse-and-rider.k~road.k~road.k~water.k~water.k~road.k~water.kwindmill.kfarmstead&name=Oakwell'],
  'palm-bend' => ['Palm Bend', 'A town on the Nile', 'Temples, a market and a school beside the river.',
    'An ancient Egyptian town drawn as a map: a pyramid, temples and houses along a road with a camel, a square with a cat statue, and boats on the river at the front.',
    'g6;gpyramid.gsphinx.g~road.gobelisk.gtemple-gateway.gdate-palm.gdate-palm.ghall-of-columns.g~road.g~plaza+gpeople-1.g~plaza+gcat-statue.gpharaohs-palace.ggreat-library.ghouse-of-life.g~road+gcamel!1.g~plaza+gpeople-3.gdate-palm.ggarden-villa.gfamily-house.gmarket.g~road.g~road.g~road.g~road+gox-cart.gscribe-school.ggranary.gdate-palm+gpeople-2.gpalm-grove.gmud-brick-house.gwatchtower.g~water.g~water+gsailing-boat.g~water.g~water.g~water+gpapyrus-boat.g~water&name=Palm%20Bend'],
  'red-valley' => ['Red Valley', 'A base on Mars', 'It recycles its water and grows food under a dome.',
    'A Mars base drawn as a map: a rocket on its launch pad, domes and labs around a crossroads with a hover car and a rover, a greenhouse and glowing light trees.',
    'f6;flaunch-pad.fspace-elevator.fradio-telescope.f~road.foxygen-factory.fpower-tower.fcivic-dome.flunar-base.fstorm-shelter.f~road.frobotics-factory.fcomms-relay.fscience-lab.flight-tree.f~plaza+fpublic-plaza.f~road+fhover-car!1.f~plaza+fpeople-1.fmedical-bay.fgravity-gym.fhabitat-cluster.f~plaza+fpeople-2.f~road.fwater-recycler.flight-tree.f~road.f~road+fpressurized-rover.f~road.f~road.f~road+fcargo-pod!2.f~road.fgreenhouse-dome.findoor-farm.ftree-pod-habitat.f~road+fpeople-3.frover-track.finflatable-habitat&name=Red%20Valley'],
  'fern-hollow' => ['Fern Hollow', 'A green forest village', 'Homes in the trees, a market and a spring. One need is missing: can you spot it?',
    'A forest village drawn as a map: tree houses and pink blossom trees along stone paths, a mushroom cottage, a fountain on a square, and a small home by the water.',
    'e6;egreat-tree-hall.eblossom-tree.etreetop-village.e~road.espire-house.eweather-tower.etree-library.ecouncil-terrace.eblossom-tree.e~road.e~grass+epeople-1.eblossom-tree.ecanopy-market.e~plaza+espring-circle.e~plaza+epeople-2.e~road.ewoodworking-workshop.eforest-gym.e~road.e~road+eflower-cart.e~road.e~road.eblossom-tree.egreen-roof-cottage.emushroom-cottage.eblossom-tree.eflower-meadow.e~road+epeople-3.e~water.e~water.eleafy-cottage.edeer-statue.enatural-cottage.e~road.e~water.e~grass+ehillside-home&name=Fern%20Hollow'],
];
// The city at the top of the home page: a piece of all seven worlds, drawn by the City Builder. The pictures are
// public/assets/cities/seven-worlds-*.webp ("bash tools/make-classroom-pictures.sh home" makes them again).
const HOME_CITY = 'k8;e~grass+egreat-tree-hall.e~grass+eblossom-tree.e~grass+etreetop-village.e~grass+emushroom-cottage.e~road.f~grass+flaunch-pad.f~grass+fspace-elevator.f~grass+fradio-telescope.e~grass+eblossom-tree.e~grass+egreen-roof-cottage.e~plaza+epeople-3.e~grass+eblossom-tree.e~road+eflower-cart!1.f~grass+fgreenhouse-dome.f~grass+fmedical-bay.f~grass+fpower-tower.h~grass+hpalace-of-light.h~grass+hgolden-tree.k~grass+koak-tree.k~grass+kblacksmith.k~road.f~grass+flight-tree.f~plaza+fpeople-5.f~grass+fhabitat-cluster.h~grass+hpearl-gate.h~plaza+hpeople-3.k~grass+kbell-tower.k~grass+kroyal-castle.k~road+khay-cart!1.k~plaza+kvillage-well.m~grass+mskyscraper.m~grass+mresidential-tower.h~road+hgolden-chariot.h~road.k~road+khorse-and-rider.k~road.k~road.m~road+mtaxi!2.m~road.m~road+mfamily-car.h~grass+htree-of-life.g~grass+gpyramid.g~grass+gtemple-gateway.g~grass+gdate-palm.r~road+rchariot!1.r~plaza+rpeople-2.m~grass+mmixed-use-building.m~plaza+mplaza-fountain.g~grass+gsphinx.g~grass+gobelisk.g~grass+gcamel.r~grass+rpantheon.r~road.r~grass+ramphitheater.m~grass+mpublic-library.m~grass+mstreet-tree.g~water.g~water+gsailing-boat.g~water.r~water.r~road.r~water.r~grass+rtriumphal-arch.m~grass+msingle-family-house&name=Seven%20Worlds';

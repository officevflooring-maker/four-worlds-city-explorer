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
  'riverside' => ['Riverside', 'A town by the river', 'Modern homes, shops and parks, with a windmill and a sailing boat from other worlds.',
    'A modern town drawn as a map: tall buildings and a town square at the back, houses and trees around them, and a river with a sailing boat, a farm and a windmill at the front.',
    'm8;mskyscraper.moffice-building.mresidential-tower.mstreet-tree.mapartment-building.mmixed-use-building.mwarehouse.mtower-crane.mclock-tower.m~plaza+mtown-hall.m~plaza+mplaza-fountain.m~plaza+mpublic-library.mcorner-store.mschool.msports-field.mstreet-tree.mhealth-clinic.m~plaza+mpeople-2.m~plaza+mpublic-art.m~plaza+mpeople-1.mcultural-center.mrecreation-center.mplayground.mfire-lookout.mapartment-building.mstreet-tree.mpark-pond.mstreet-tree+mpeople-4.mscience-center.mplace-of-worship.molder-home.msingle-family-house.mcommunity-center.msuburban-house.mstreet-tree.msingle-family-house.molder-home.mstreet-tree+mpeople-6.msuburban-house.mstreet-tree.m~water.m~water.m~water+gsailing-boat.m~water.m~water.m~water.m~water.m~water.kwindmill.korchard.mcommunity-garden.msuburban-house+mfamily-car.molder-home.mstreet-tree.msingle-family-house.mlighthouse.rfarmhouse.mcommunity-garden.mstreet-tree+mpeople-3.msingle-family-house.mstreet-tree+mpeople-5.msuburban-house+mpickup-truck.mstreet-tree.msingle-family-house&name=Riverside'],
  'aurelia' => ['Aurelia', 'A Roman town', 'Baths, a library and an amphitheater around a square with a fountain.',
    'A Roman town drawn as a map: temples, baths and an amphitheater around a paved square with a fountain, and a lighthouse by the water.',
    'r6;rolive-tree.ramphitheater.rolive-tree.rapartment-block.rcity-walls.rolive-tree.rpantheon.r~plaza+rdonkey-cart!1.r~plaza+rpeople-2.rlibrary.rdomus.rvilla.rbasilica.r~plaza+rpeople-1.r~plaza+rpublic-fountain.r~plaza+rchariot.rshop.rolive-tree.rpublic-baths.rcuria.r~plaza+rpeople-4.rstreet-food.rgarden.rlighthouse.rolive-tree.rdomus.rolive-tree.rschool.rvilla.r~water.raqueduct.rfarmhouse.rolive-grove.rwarehouse.r~water.r~water&name=Aurelia'],
  'oakwell' => ['Oakwell', 'A castle town', 'A royal castle, a village well, workshops and farms.',
    'A medieval town drawn as a map: a castle at the top, a stone square with a well, timber houses, a windmill and a river.',
    'k6;kroyal-castle.kgatehouse.koak-tree.kmanor-house.kwatchtower.koak-tree.kabbey.k~plaza+kpeople-1.k~plaza.kgreat-hall.ktown-house.ktower-house.kbell-tower.k~plaza+kpeople-2.kvillage-well.k~plaza+khay-cart.kbakery.koak-tree.kuniversity.koak-tree.kmarket-hall.k~plaza+kpeople-3.kpeasant-cottage.kherb-garden.koak-tree.kblacksmith.k~grass+khorse-and-rider.korchard.kfarmstead.k~water.kwindmill.kpeasant-cottage.koak-tree.k~water.k~water.k~water&name=Oakwell'],
  'palm-bend' => ['Palm Bend', 'A town on the Nile', 'Temples, a market and a school beside the river.',
    'An ancient Egyptian town drawn as a map: a pyramid, temples and a palace around a square with a cat statue, and boats on the river at the front.',
    'g6;gpyramid.gdate-palm.gsphinx.gobelisk.gwatchtower.gdate-palm.gtemple-gateway.ghall-of-columns.g~plaza+gpeople-1.gpharaohs-palace.ggarden-villa.gtown-house.ggreat-library.g~plaza+gpeople-3.gcat-statue.g~plaza+gcamel.ghouse-of-life.gdate-palm.gfamily-house.gmarket.g~plaza+gpeople-2.gscribe-school.g~water.g~water.gdate-palm.ggranary.gpalm-grove.g~water.g~water+gsailing-boat.g~water.gmud-brick-house.gdate-palm.g~water.g~water.glotus-garden.g~water+gpapyrus-boat&name=Palm%20Bend'],
  'red-valley' => ['Red Valley', 'A base on Mars', 'It recycles its water and grows food under a dome.',
    'A Mars base drawn as a map: a rocket on its launch pad, domes, a greenhouse, a rover track and glowing light trees.',
    'f6;flaunch-pad.fradio-telescope.foxygen-factory.fpower-tower.fspace-elevator.fcomms-relay.fcivic-dome.f~plaza+fpeople-1.flunar-base.frobotics-factory.fstorm-shelter.flight-tree.fscience-lab.f~plaza+fpeople-2.fpublic-plaza.f~plaza+fpeople-3.fmedical-bay.fgravity-gym.fhabitat-cluster.flight-tree.fgreenhouse-dome.fwater-recycler.ftree-pod-habitat.f~plaza+fhover-car.finflatable-habitat.fpressurized-rover.findoor-farm.fprinted-habitat.f~plaza+fpeople-4.finflatable-habitat.flight-tree.frover-track.flight-tree.f~plaza+fcargo-pod.fhabitat-cluster.flight-tree&name=Red%20Valley'],
  'fern-hollow' => ['Fern Hollow', 'A green forest village', 'Homes in the trees, a market and a spring. One need is missing: can you spot it?',
    'A forest village drawn as a map: tree houses, a mushroom cottage and pink blossom trees around a spring, with a deer statue by the water.',
    'e6;espire-house.etreetop-village.eblossom-tree.egreat-tree-hall.eblossom-tree.eweather-tower.etree-library.e~grass+epeople-1.ecouncil-terrace.e~plaza.eforest-gym.eblossom-tree.ecanopy-market.e~plaza+epeople-2.espring-circle.e~plaza+epeople-3.ewoodworking-workshop.egreen-roof-cottage.eblossom-tree.ehillside-home.e~grass+eflower-cart.eblossom-tree.eleafy-cottage.e~grass.emushroom-cottage.eblossom-tree.eflower-meadow.enatural-cottage.e~water.e~water.e~grass+epeople-4.etimber-house.eblossom-tree.e~water.e~water.edeer-statue&name=Fern%20Hollow'],
];
// The city at the top of the home page: a piece of all seven worlds, drawn by the City Builder. The pictures are
// public/assets/cities/seven-worlds-*.webp ("bash tools/make-classroom-pictures.sh home" makes them again).
const HOME_CITY = 'k8;e~grass+egreat-tree-hall.e~grass+eblossom-tree.e~grass+etreetop-village.e~grass+eblossom-tree.e~grass+ewaterfall-tower.f~grass+flaunch-pad.f~grass+fspace-elevator.f~grass+fradio-telescope.e~grass+eblossom-tree.e~grass+emushroom-cottage.e~plaza+epeople-3.e~grass+egreen-roof-cottage.f~grass+flight-tree.f~grass+fmedical-bay.f~plaza+fhover-car.f~grass+fpower-tower.e~grass+eflower-meadow.h~grass+hgolden-tree.k~grass+koak-tree.k~grass+kbell-tower.k~grass+ktown-house.f~grass+fgreenhouse-dome.f~plaza+fpeople-5.f~grass+fhabitat-cluster.h~grass+hpalace-of-light.h~plaza+hpeople-3.k~grass+kblacksmith.k~grass+kroyal-castle.k~plaza+kvillage-well.k~grass+kwindmill.m~grass+mskyscraper.m~grass+mresidential-tower.h~grass+hpearl-gate.h~plaza+hgolden-chariot.k~grass+koak-tree.k~plaza+khorse-and-rider.k~plaza+khay-cart.m~grass+mmixed-use-building.m~plaza+mplaza-fountain.m~grass+mstreet-tree.h~grass+hgolden-tree.h~grass+htree-of-life.g~grass+gpyramid.g~grass+gtemple-gateway.r~grass+rpantheon.r~grass+rolive-tree.m~grass+mpublic-library.m~plaza+mtaxi.h~grass+hbell-tower.g~grass+gdate-palm.g~grass+gsphinx.g~grass+gobelisk.r~plaza+rpeople-2.r~grass+ramphitheater.m~grass+mstreet-tree.m~grass+msingle-family-house.g~water.g~water+gsailing-boat.g~water.g~grass+gcamel.r~grass+raqueduct.r~plaza+rpublic-fountain.r~grass+rtriumphal-arch.r~grass+rolive-tree&name=Seven%20Worlds';

<?php
// The City Builder's challenges and the example cities people can open and change. Used by the City Builder (build/play.php),
// the class map (build/classmap.php), the teacher guides (build/teach.php, build/teachpages.php), the challenge cards (build/classroom.php) and the scripts
// tools/make-classroom-pictures.sh (pictures of the cities) and tools/challenge-qr.py (a QR code for each challenge).

// id => [title, text, goals, how hard, a question to talk about, the text in a few words, the small town in its picture (a code
// for /play/city-builder/#city=CODE)]. The id is the end of the challenge's link,
// /play/city-builder/#challenge=ID, which teachers share and QR codes hold: never change one.
// Goals (goal() in public/js/builder.js checks them): ['needs', n] needs met, ['only', world] every piece from one world,
// ['every', n] buildings from each world, ['max', n] buildings at most, ['nature', n] squares with trees, grass or green
// places, ['water', n] squares of water, ['homes', n], ['people', n] and ['cars', n] (vehicles) at least, ['street'] every
// home next to a road, ['near', n] food, learning and nature at most n squares from every home, ['river', n] a river of n
// squares, ['across'] a river from edge to edge, ['bridges', n] bridges over it, ['dry'] no home next to water, ['ring', n]
// buildings inside a ring of roads, ['nocars'] no roads and no vehicles.
const CHALLENGES = [
  'roman-town' => ['A Roman town', 'Use only pieces from Ancient Rome and meet all ten needs.', [['only', 'roman'], ['needs', 10]],
    'Easy', 'How does water reach your town, and who is it for?', 'Only Roman pieces',
    'r3;ramphitheater.rforum.rolive-tree.r~road.r~road+rchariot.r~road.rdomus.rolive-tree.r~plaza+rpeople-2'],
  'castle-town' => ['A castle town', 'Use only Medieval Kingdom pieces and meet all ten needs.', [['only', 'medieval'], ['needs', 10]],
    'Easy', 'Who lives in the castle, and who lives around it? What do they need from each other?', 'Only medieval pieces',
    'k3;kroyal-castle.ktown-house.koak-tree.k~road.k~road+khorse-and-rider.k~road.kpeasant-cottage.k~plaza+kvillage-well.koak-tree'],
  'nile-town' => ['A town on the Nile', 'Use only Ancient Egypt pieces and meet all ten needs.', [['only', 'egypt'], ['needs', 10]],
    'Easy', 'Why did most people in ancient Egypt live close to the river?', 'Only Egyptian pieces',
    'g3;gpyramid.gdate-palm.gfamily-house.g~road.g~road+gcamel.g~road.g~water.g~water+gsailing-boat.g~water'],
  'mars-base' => ['A base on Mars', 'Use only Robotic Future pieces and meet all ten needs.', [['only', 'future'], ['needs', 10]],
    'Easy', 'Which building would you send first, and why?', 'Only Future pieces',
    'f3;flaunch-pad.fcivic-dome.flight-tree.f~road.f~road+fpressurized-rover.f~road.finflatable-habitat.fgreenhouse-dome.f~plaza+fpeople-1'],
  'heaven-city' => ['A heavenly city', 'Use only Heavenly City pieces and meet all ten needs.', [['only', 'heaven'], ['needs', 10]],
    'Easy', 'Read Revelation 21 and 22. Which of your pieces does the Bible describe?', 'Only Heavenly City pieces',
    'h3;hpalace-of-light.hpearl-gate.hgolden-tree.h~road.h~road+hgolden-chariot.h~road.hgolden-tree.h~plaza+hpeople-1.hgarden-villa'],
  'forest-city' => ['A green forest city', 'Use only Green World pieces. Which need is hardest? Try to meet nine.', [['only', 'green'], ['needs', 9]],
    'Medium', 'Which need is missing? What would you invent to meet it?', 'Only Green World pieces',
    'e3;etreetop-village.eblossom-tree.emushroom-cottage.e~road.e~road+edeer-sleigh.e~road.ehillside-home.e~grass+epeople-1.eblossom-tree'],
  'green-city' => ['A green city', 'Meet all ten needs and give nature at least ten squares.', [['needs', 10], ['nature', 10]],
    'Medium', 'Where would trees help people most on a hot day?', '10 squares of nature',
    'm3;mapartment-building.mstreet-tree.mpark-pond.mstreet-tree.m~grass+mpeople-3.mstreet-tree.mcommunity-garden.mstreet-tree.mplayground'],
  'waterfront' => ['A waterfront city', 'Add at least four squares of water and meet all ten needs.', [['water', 4], ['needs', 10]],
    'Medium', 'What is good about living by the water? What could go wrong?', '4 squares of water',
    'm3;msuburban-house.mapartment-building.mstreet-tree.m~plaza+mpeople-1.m~water.m~water.rlighthouse.m~water+gsailing-boat.m~water'],
  'small-village' => ['A small village', 'Meet all ten needs with eight buildings or fewer. Trees and ground do not count.', [['needs', 10], ['max', 8]],
    'Tricky', 'Which buildings meet two needs at once? Can you do it with only four?', '8 buildings at most',
    'm3;kwindmill.m~grass.mschool.m~grass.m~plaza+kvillage-well.m~grass.msingle-family-house.m~grass+mpeople-4.mstreet-tree'],
  'time-travel' => ['Time travel town', 'Use at least two buildings from every world and meet all ten needs.', [['every', 2], ['needs', 10]],
    'Tricky', 'Which need looks most different from world to world?', '2 buildings from every world',
    'k3;mskyscraper.flaunch-pad.gpyramid.kroyal-castle.k~road+rchariot.ramphitheater.etreetop-village.k~grass+kpeople-1.hgolden-tree'],
  'home-street' => ['Homes on a street', 'Build at least eight homes, each one next to a road, and meet all ten needs.', [['homes', 8], ['street'], ['needs', 10]],
    'Easy', 'Who needs to reach your home by road? Think of a fire truck.', '8 homes, each by a road',
    'm3;msingle-family-house.msuburban-house.molder-home.m~road.m~road+mfamily-car.m~road.msuburban-house.msingle-family-house.mstreet-tree'],
  'no-cars' => ['A city without cars', 'Use no roads and no vehicles, bring at least eight people and meet all ten needs.', [['nocars'], ['people', 8], ['needs', 10]],
    'Easy', 'How would people move heavy things, like a bed?', 'No roads, 8 people',
    'm3;mcultural-center.mcorner-store.mstreet-tree.mmixed-use-building.mplaza-fountain.m~plaza+mpeople-1.m~plaza+mpeople-2.m~plaza+mpeople-6.m~plaza+mpeople-4'],
  'two-bridges' => ['Two bridges', 'Make a river all the way across the map, with two bridges over it. Meet all ten needs.', [['across'], ['bridges', 2], ['needs', 10]],
    'Medium', 'What happens in a city when its only bridge has to close?', 'Over one long river',
    'm5;msuburban-house.m~road.mstreet-tree.m~road.mapartment-building.mstreet-tree.m~road+mtaxi!1.msingle-family-house.m~road.mstreet-tree.m~water.m~road.m~water.m~road.m~water.molder-home.m~road.mstreet-tree.m~road+mfamily-car!3.msuburban-house.mstreet-tree.m~road.mcorner-store.m~road.mstreet-tree'],
  'flood-safe' => ['Safe from floods', 'Build a river of at least six squares, with no home next to it. Meet all ten needs.', [['river', 6], ['dry'], ['needs', 10]],
    'Medium', 'What could stand by the river instead of homes?', 'No home by the river',
    'm3;msingle-family-house.msuburban-house.mstreet-tree.molder-home.mstreet-tree.m~water.mstreet-tree.m~water.m~water'],
  'ring-road' => ['A ring road', 'Build a road all the way around at least six buildings. Add four vehicles and meet all ten needs.', [['ring', 6], ['cars', 4], ['needs', 10]],
    'Medium', 'Some big cities have a ring road around them. What is it good for?', 'A road all the way around',
    'm4;m~road.m~road+mtaxi.m~road.m~road.m~road.mskyscraper.mapartment-building.m~road+mfamily-car!1.m~road+mdelivery-van!3.mstreet-tree.mpark-pond.m~road.m~road.m~road.m~road+mpickup-truck!2.m~road'],
  'walking-city' => ['A walking city', 'Give each of your six homes food, learning and nature three squares away or closer. Meet all ten needs.', [['homes', 6], ['near', 3], ['needs', 10]],
    'Tricky', 'What can you walk to from your home? What do you wish was closer?', 'Everything near home',
    'm3;mschool.mapartment-building.mstreet-tree.mcorner-store.m~plaza+mpeople-1.m~plaza+mpeople-4.msuburban-house.m~plaza+mpeople-2.mplayground'],
];
const CHALLENGE_STARS = ['Easy' => 1, 'Medium' => 2, 'Tricky' => 3];
// A challenge's small picture, on nothing (tools/make-classroom-pictures.sh challenges).
function challenge_img($id, $attrs = 'loading="lazy"') {
  if (!is_file(PUB . "/assets/challenges/$id.webp")) fwrite(STDERR, "no picture of the challenge $id: run tools/make-classroom-pictures.sh challenges\n");
  return '<img src="/assets/challenges/' . $id . '.webp" width="360" height="214" alt="" decoding="async" ' . $attrs . '>';
}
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
// The example class on the class map (/teachers/class-map/, build/classmap.php), from the back row to the front: name => the
// slug of an example city above, or a code. Their pictures are public/assets/classmap/<n>-*.webp, by day and at night
// ("bash tools/make-classroom-pictures.sh class" makes them again).
const CLASS_CITIES = [
  'Oakwell' => 'oakwell',
  'Maple Town' => 'm6;mcommunity-center.mplaza-fountain+mpeople-5!1.mwarehouse.mclock-tower.mstadium.mstreet-tree.mbuilding-materials.fmission-control.m~plaza.mgathering-circle+mpeople-1!1.gcat-statue.mstreet-tree.mtower-crane.frobotics-factory.mpublic-art.gmarket.m~road.mcommunity-garden+mworker-1.mstreet-tree.mstreet-tree.rcircus.ewild-grove.m~road.m~plaza.m~road.m~road+mworker-2!1.m~road+mpickup-truck.m~road.m~road+mtaxi!3.m~road+mfamily-car!2.m~plaza.mcapitol.m~water.m~water.m~road+mpeople-4!1.m~water',
  'Palm Bend' => 'palm-bend',
  'Cherry Hill' => 'e6;espire-house.enatural-cottage.egrand-tree-hall.emushroom-cottage.e~road+edeer-sleigh!3.e~water.e~plaza.egreat-tree-hall+epeople-2!1.ebuilding-materials.eblossom-tree.e~road+emushroom-carriage!1.e~water.ewaterfall-tower.ewild-grove.e~road.e~road.e~road+eflower-cart!1.e~road.e~plaza.egathering-circle.egreen-roof-cottage.egarden-court.e~road.e~water.eblossom-tree.eliving-crane.emarket-hall.espring-circle.e~road+epeople-5.e~water.e~plaza.eblossom-tree.eflower-meadow+epeople-4.eopen-air-theater+epeople-6.e~road+eworker-1.eblossom-tree',
  'Red Valley' => 'red-valley',
  'Time Town' => 'k6;enatural-cottage.koak-tree.koak-tree.mplace-of-worship.ewaterfall-tower.koak-tree.etree-tower-home.kbuilding-materials.fwater-recycler.rcircus.rcity-walls.k~plaza+kpeople-3!1.k~plaza.karchery-butts.k~road.kbell-tower.rlighthouse.kherb-garden+kpeople-6.molder-home.koak-tree+kworker-2.k~road.egrand-tree-hall.ktournament-field.growing-pool.k~road+kdonkey-cart!2.k~road+kcovered-wagon.k~road.k~road+kworker-1.k~road+khay-cart.k~road.k~water.k~water.k~road+kpeople-1.k~water.k~water.k~plaza',
  'Aurelia' => 'aurelia',
  'City of Light' => 'h6;hprayer-chapel.hgolden-track.hgolden-tree.hspring-pool.h~plaza.h~plaza+hpeople-3.h~plaza.hlily-garden.htree-of-life.hrainbow-pavilion.hsky-bridge.hgolden-tree+hpeople-5!1.hgarden-of-light.hsharing-pavilion.hgolden-tree.h~road.hpearl-gate.hgolden-tree.hbuilding-materials.hdove-statue.hlantern-circle+hworker-1.h~road.hlight-crane.hangel-statue.h~road+hfruit-donkey.h~road+hcloud-carriage!2.h~road.h~road+hgolden-chariot!1.h~road+hworker-2.h~road.hhall-of-treasures.h~water.h~water.h~road+hpeople-4.h~water.h~water',
  'Riverside' => 'riverside',
  'Nile View' => 'g6;g~plaza.fairlock-hangar.gboat-workshop.rtemple.gdate-palm.gpyramid.glotus-pavilion.fcentrifuge-arena.gdate-palm.gtwin-colossi.gsphinx.eliving-crane.gcaravan-camp.g~road.kabbey.gwatchtower.gsailing-boat.g~plaza.gdate-palm.g~road.gdate-palm+gpeople-4!1.eweather-tower.glotus-pool+gpeople-6!1.g~plaza.g~road+gox-cart.g~road+gchariot!2.g~road+gpeople-2.g~road+gcamel!2.g~road+gworker-1.g~road.g~water.g~road.g~water.g~water.gcat-statue.egreat-tree-hall+gpeople-1!1',
  'Castle Rock' => 'k6;ktower-house.kgreat-hall.kbuilding-materials.koak-tree.k~plaza+kworker-1!1.kshepherds-cottage+kworker-2.kpeasant-cottage.kroyal-castle.koak-tree.ktown-house.kmarket-cross.k~plaza.kuniversity.kknight-statue.koak-tree.k~road.kscriptorium.k~plaza.kvillage-school.kchapel.kcrane.k~road.kvillage-well+kpeople-2.kabbey.k~road+kdonkey-cart.k~road+kpeople-1!1.k~road+kcovered-wagon.k~road.k~road+kpeople-6.k~road.koak-tree.k~water.k~water.k~road+khay-cart!3.k~water.k~water',
  'Mixville' => 'e6;efirefly-tower.fpublic-plaza.ggreat-library.mpark-pond+epeople-5.e~road.korchard.foxygen-factory.eweather-tower.fbuilding-materials.eblossom-tree.e~road+eworker-1.e~water.edomed-observatory.mpark-pond.e~plaza.egreat-tree-hall.e~road.e~water.eblossom-tree.e~plaza.e~road.e~road.e~road+eworker-2!1.e~road+eflower-cart.rpublic-fountain.eblossom-tree.kvillage-well.kgreat-hall+epeople-6.e~road+emushroom-carriage!1.e~water.eblossom-tree.rtemple-of-vesta.gscribe-school+epeople-2.e~plaza.e~road+edeer-sleigh!1.e~water',
  'Lighthouse Bay' => 'm6;mstreet-tree.mcommunity-center.molder-home.mstadium.mplayground+mworker-1!1.m~plaza+mpeople-3.mhealth-clinic.mplaza-fountain.mrecreation-center.mfire-lookout.msuburban-house.m~plaza.mlighthouse.mplace-of-worship.msingle-family-house.mpark-pond.m~road.mpublic-art.mapartment-building.mstreet-tree+mpeople-1.mstreet-tree.m~plaza.m~road.mstreet-tree.m~road+mpeople-5.m~road+mworker-2.m~road.m~road+mfamily-car!2.m~road+mtaxi.m~road.mgathering-circle.mmemorial.m~water.m~water.m~road+mdelivery-van!3.m~water',
  'Fern Hollow' => 'fern-hollow',
];
// The city at the top of the home page: a piece of all seven worlds, drawn by the City Builder. The pictures are
// public/assets/cities/seven-worlds-*.webp, and seven-worlds-quiet-*.webp with empty roads for the home page, where everyone
// moves (living.php). "bash tools/make-classroom-pictures.sh home" makes them again.
const HOME_CITY = 'k8;e~grass+egreat-tree-hall.e~grass+eblossom-tree.e~grass+etreetop-village.e~grass+emushroom-cottage.e~road.f~grass+flaunch-pad.f~grass+fspace-elevator.f~grass+fradio-telescope.e~grass+eblossom-tree.e~grass+egreen-roof-cottage.e~plaza+epeople-3.e~grass+eblossom-tree.e~road+eflower-cart!1.f~grass+fgreenhouse-dome.f~grass+fmedical-bay.f~grass+fpower-tower.h~grass+hpalace-of-light.h~grass+hgolden-tree.k~grass+koak-tree.k~grass+kblacksmith.k~road.f~grass+flight-tree.f~plaza+fpeople-5.f~grass+fhabitat-cluster.h~grass+hpearl-gate.h~plaza+hpeople-3.k~grass+kbell-tower.k~grass+kroyal-castle.k~road+khay-cart!1.k~plaza+kvillage-well.m~grass+mskyscraper.m~grass+mresidential-tower.h~road+hgolden-chariot.h~road.k~road+khorse-and-rider.k~road.k~road.m~road+mtaxi!2.m~road.m~road+mfamily-car.h~grass+htree-of-life.g~grass+gpyramid.g~grass+gtemple-gateway.g~grass+gdate-palm.r~road+rchariot!1.r~plaza+rpeople-2.m~grass+mmixed-use-building.m~plaza+mplaza-fountain.g~grass+gsphinx.g~grass+gobelisk.g~grass+gcamel.r~grass+rpantheon.r~road.r~grass+ramphitheater.m~grass+mpublic-library.m~grass+mstreet-tree.g~water.g~water+gsailing-boat.g~water.r~water.r~road+fhover-car!1.r~water.r~grass+rtriumphal-arch.m~grass+msingle-family-house&name=Seven%20Worlds';

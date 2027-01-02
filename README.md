# The Atlas of Cities: Past, Present and Imagined

(Formerly "Four Worlds City Explorer". The GitHub repository keeps its original name.)

A free educational website: explore seven illustrated isometric cities (Ancient Egypt, Ancient Rome, a Medieval Kingdom, a Modern Town, a Green World, a Robotic Future and an imagined Heavenly City), learn what each building does, and compare how each world provides water, places to gather, safe travel and room for nature.

No accounts, cookies, ads or third-party requests. The free sampler's optional email list is on hold (see "Email list" below). Passport stamps, quiz scores and saved cities stay in the visitor's own browser (localStorage) and are never sent anywhere. The site counts page views and Buy-button clicks itself, as plain numbers with nothing about the visitor (see "Counting and pack downloads" below).

## How it's built

- `public/` is the whole website (static HTML, CSS, JS, images), served by a Cloudflare Worker (see Cloudflare below).
- `build/` holds the content (`data.php`), settings (`config.php`) and the page generator (`build.php`). Edit content there, then run `php build/build.php` to regenerate the HTML in `public/`.
- World and building pages: content in `build/worlds/{world}.php`, photo captions in `build/photos/{world}-captions.php`, photo credits in `build/photos/{world}.json`.
- `tools/fetch-photos.php` finds openly licensed photos on Wikimedia Commons (searches in `tools/photo-queries.txt`, rejected files in `tools/photo-reject.txt`). Every photo was checked by eye.
- Checks: `bash tools/check-site.sh` (links, images, alt text, outbound links) and `php tools/deep-check.php` (ids, JSON-LD, stray characters, titles, photos missing from their page, sitemap).
- `tools/copy-people-vehicles.sh` copies the people art (first pose of each walk strip; the Modern Town's runner is the second pose, the first one is cut off) and the vehicle art (front and back views). Rome, the Modern Town and the Robotic Future use people-batch-03 and vehicle-batch-01. Egypt, the Medieval Kingdom and the Heavenly City use the Life RPG game's art folder. The Green World uses the game's people and vehicle-batch-01's vehicles. Source images are never changed.
- `python tools/clean-people.py` takes the soft white glow off five of those people pictures and specks beside a sixth; run it again after copying them anew. `python tools/make-og-people.py` makes the share picture of each people page (`public/assets/og/{world}/people.jpg`).
- `build/people.php` holds the people: their story, the places where you meet them, a clue in their own words, and labels for what they wear and carry, each with its spot on the picture. `people_page()` in `build/worldpages.php` builds their pages, which have their own style sheet (`public/css/people.css`) and script (`public/js/people.js`: one person at a time, the "Who am I?" game, printing).
- `tools/copy-artwork.sh` exports every supplied illustration for the Artwork page (`public/assets/artwork/`).
- `python tools/make-roads.py` makes the six road shapes of each world for the City Builder (`public/assets/worlds/{world}/ground-road*-256.webp`) from the game's road texture; a folder as its argument writes big ones there to look at.
- `python tools/make-walks.py` makes the four walking steps of every person (`public/assets/worlds/{world}/walk-people-N.webp`) from the game's walk drawings, each step the same size and place as the still picture. The City Builder loads one when that person starts to walk. On every other page `atlasWalk()` in `public/js/site.js` does: people walk when you point at them, and on the People pages when you choose one.
- `python tools/make-night.py` makes the lights of every piece for the night of the City Builder and the world maps (`public/assets/worlds/{world}/lights-*.webp`: lit windows, lamps, fires, headlights), a second picture that lies over the piece's own. The top of the file says how; the places of lamps and fires are written by hand in `LIGHTS`. Run it for a new building or vehicle, then build. A piece without such a picture simply stays dark.
- `tools/make-thumbs.sh` makes the small preview images in `public/assets/thumbs/` (search results, city builder, quiz, passport) from the web-sized building images, people, vehicles and ground textures.
- `bash tools/make-need-poster.sh` draws the wall poster and the share picture of the guide "What does a city need?" from `$CITY_NEEDS` in `build/teach.php` (page made by `tools/need-poster.php`, printed with Chrome). Run it again when a need or its picture changes.
- `bash tools/make-classroom-pictures.sh` takes the small picture of every printable and of seven fact sheets (`public/assets/sheets/`) and has the City Builder draw its example cities and the city at the top of the home page (`HOME_CITY` in `build/cities.php`; all in `public/assets/cities/`), then makes the share pictures of the City Builder, its challenges, "Design a city project" and the biomimicry guide. Build first, run it, then build again. `... names` makes only the share picture of the hieroglyph page, `... arms` only the one of the coat of arms page, `... class` only the cities and the map of the class map page.
- The city at the top of the home page is alive: `build/living.php` holds who drives, walks and sails there and works out every way, `public/js/life.js` moves them, with a button to stop them (nobody moves for visitors who asked their device for less motion). `bash tools/make-classroom-pictures.sh home` draws the city with empty roads, by day and at night, and runs `tools/make-living-city.py`, which puts everyone on one sheet (`life.webp`, and `life-night.webp` with their lights on) and makes the mask that hides them behind buildings (`life-mask.webp`). Run it after changing `HOME_CITY` or `build/living.php`, then build.
- The seven world maps are alive too: `build/streets.php` works out every way through the streets (who is where when, who is in front, which side of a vehicle shows) and `public/js/streets.js` moves the people and vehicles along them. Everyone stops while the mouse or the keyboard is on one of them. Without JavaScript they stand where the map opens. `STREET_WALKS` and `STREET_DRIVES` are timed so that nobody walks into a passing vehicle: check that again after changing one of them.
- The moon button turns day into night on the home page (the second part of `public/js/life.js`), on the world maps (`public/js/night.js`) and in the City Builder. They share one setting and the way day fades into night (`public/js/dusk.js`); the styles are in `public/css/night.css` (the City Builder's in `builder.css`). On the maps it also shows a card about nights in that world (`WORLD_NIGHT` in `build/worldpages.php`). `python tools/make-night-sky.py` draws the stars, the moon and the lights far away in the landscapes (`public/assets/night/`). In the Heavenly City it never gets dark: its button says why (Revelation 21:23).
- `bash tools/make-classroom-pictures.sh challenges` has the City Builder draw the small town on every challenge's tile (`public/assets/challenges/`). Run it after adding a challenge.
- `python tools/challenge-qr.py` draws the QR codes for paper (`public/assets/qr/`), one for every City Builder challenge (the challenge cards) and one for every unit study (the printed week plans), and reads each one back. Run it after adding a challenge or a week.
- `python tools/nature-art.py` draws the pictures of the biomimicry guide and its two printables (`public/assets/nature/`) as small SVG files.
- `python tools/unit-art.py` draws the three steps of every unit study's experiment (`public/assets/units/`), with the pens of `nature-art.py`. `bash tools/make-classroom-pictures.sh units` takes the small pictures of the sheets a unit study prints and makes its share picture: run it after changing how a unit study prints or what it is called, then build again.
- `node tools/browser.mjs steps.json` opens pages in a hidden Chrome at any screen size, clicks, types, prints and takes pictures; how to write the steps is at the top of the file.
- `build/play.php` builds search (`/data/search.json` and the A to Z page), the play hub and the games: city builder (with challenges), quiz, map hunt, memory match, word search, shadow match, zoom detective, picture puzzle, odd one out, world sort and passport. Card memory and Hero Cards are in `build/cardmemory.php` and `build/herocards.php`. The hieroglyphs are in `build/hieroglyphs.php` (every sign drawn once, the letters, the numbers, the two printables, the obelisks of the obelisk page and the small name makers on place pages, `$PLACE_EXTRAS`); their page is `build/hieropage.php`, with `public/css/hieroglyphs.css` and `public/js/hieroglyphs.js`. The script lays signs out the same way as `hg_row()`: change both together. The city builder's challenges and example cities are in `build/cities.php`. The browser code is in `public/js/`: `site.js` (search, phone menu, the stamp note and the new-badge note), `passport.js` (the passport page, with its own style sheet, `public/css/passport.css`), `builder.js` (with its own style sheet, `public/css/builder.css`, loaded on that page only through the `css` key of `page()`), `quiz.js`, `hunt.js` (runs on the world maps), `memory.js`, `wordsearch.js`, `puzzle.js`, `sort.js`, `cardmemory.js` and `herocards.js`. `check.js` is the "Check yourself" word quiz on every place's page.
- `build/teachpages.php` builds the lesson guides (content in `build/teach.php`) and holds the topics of the Teachers page (`TEACH_UNITS`) and the picture of every lesson's card (`LESSON_CARDS`). A new guide needs a line in both, or the build stops. `build/teachhub.php` builds the Teachers page, with its own style sheet (`public/css/teachers.css`) and script (`public/js/teachers.js`). `build/homeschool.php` builds the homeschool page: its weeks are in `HOME_WEEKS`, it uses the Teachers page's tabs and styles, and adds `public/css/homeschool.css` and `public/js/homeschool.js` (ticks and printing). `build/unitpages.php` gives each week a page of its own, a unit study (see "Unit studies" below).
- `build/classroom.php` builds the teacher tools: printable worksheets with answer keys, the glossary and the question bank. Word search puzzles are made once in `build/play.php` and shared by the game and the worksheets.
- `tools/copy-assets.sh` copies the selected artwork from the read-only source folders into `public/assets/worlds/{world}/` as web-sized WebP with transparency kept. The selection is listed in `tools/assets.txt`. Ancient Egypt, the Medieval Kingdom and the Heavenly City come from the Life RPG game's art folder (its full-size originals in `art/inbox/done/{world}/`, and its cut-out horizons). Source images are never changed.

## Preview locally

```bash
php -S localhost:8097 -t public
```

Then open http://localhost:8097/

## Publishing a change

The site is live at https://atlasofcities.org. After each change:

1. Run `php build/build.php`. Canonical links, the sitemap, robots.txt and social share images all use `SITE_URL` in `build/config.php`.
2. Run the checks: `bash tools/check-site.sh` and `php tools/deep-check.php`.
3. Commit and push to `main`. Cloudflare then deploys the Worker.

## Pages

| Path | Page |
| --- | --- |
| `/` | Home: a city made of all seven worlds with their names on it (with a button to stop everyone and one for the night), numbers, world cards, City Builder and games, teachers and printables, tours, vehicles through time, people, compare, artwork, shop (`build/home.php`; its styles are the last part of `site.css`) |
| `/worlds/{world}/` | The city map on the first screen, in front of the world's own landscape (6 x 6 with streets, where people walk and vehicles drive, with a button to stop them and one for the night; point at or tap a place to read what it is, light up a group, names, zoom, full screen, map hunt), then its places by group. Printed, it is the list of places, three or four pages (`build/worldpages.php`) |
| `/worlds/{world}/{place}/` | One page per place: what it was for, how it worked, photos of real sites, artwork notes, questions, key words with a short word quiz, people, sources. Printed, it is a fact sheet with room to write (one page for almost all; the print rules are at the end of `site.css`) |
| `/worlds/{world}/{vehicle}/` | Three or four vehicle pages per world (`build/vehicles.php`), with front and back views |
| `/worlds/{world}/people/` | The people of each world, all in one picture in front of its landscape. Tap one to see them big, with labels for what they wear and carry, their story, and the places where you meet them (`/worlds/roman/people/#people-6` opens the legionary). "Who am I?" turns the picture into a game (`#who` starts it; the best score stays in the browser). Two buttons print everyone on one page, with the labels or with lines to fill in and a word bank |
| `/stories/`, `/stories/{world}/` | A picture-book story for each world, from the Life RPG game (`build/stories.php`) |
| `/tours/`, `/tours/{tour}/` | Seven guided tours, one for each world, each led by a guide (`build/tours.php`) |
| `/artwork/` | Every supplied illustration (453), by world: view full screen, save, print |
| `/credits/` | Photo credits and licenses |
| `/teachers/` | Teachers & Homeschool: nine picture tabs, one topic open at a time (`/teachers/#rome` opens it), each with its guided tour, lessons, printables, map hunt, building challenge and story; the last tab lists all 27 lessons, by grade and by length. Printed, it is that list on one page |
| `/teachers/homeschool/` | Free homeschool unit studies: seven weeks, one for each world, with a plan for five days (`/teachers/homeschool/#egypt` opens that week) and a matching Bible lesson on Every Stone Speaks. Families tick the days (kept in the browser) and print one week or all seven, a page each with a QR code that opens the week's unit study. Then the lessons by subject, more Bible lessons, the classroom tools and questions |
| `/teachers/homeschool/{name}-unit-study/` | Seven unit studies (ancient Egypt, ancient Rome, the Middle Ages, how cities work, biomimicry, Mars, the life of Jesus): three things to open each day and a question to talk about, an experiment, everything to print in one go (tick the pages; answer keys on or off), five moments with photos, ten words, three books and a certificate. The ticks are the homeschool page's |
| `/teachers/{guide}/` | One guide each: quick answer, grades, time, steps, FAQ (FAQPage data), building pages to use, sources |
| `/teachers/free-images-for-classroom/` | How to use and credit the site's CC BY art |
| `/compare/` | One city question across all seven worlds (printable) |
| `/play/` | City games for kids: the City Builder, the coat of arms maker and the chariot race on top, with the mosaic maker, the aqueduct and the water works below them, then the other games in three groups with the visitor's own best results (`public/js/playhub.js` reads them from the browser), the passport and more to explore |
| `/play/city-builder/` | City builder: more than 350 pieces (buildings, trees, ground, people and vehicles) from all seven worlds on a 6 x 6, 8 x 8 or 10 x 10 city; ten needs, sixteen challenges, roads and rivers that join (bends, crossings, bridges: `look()` in `public/js/citypaint.js` picks the shape, for the map and the saved picture), people who walk around and vehicles that drive on the roads (the part "Life" of `builder.js`; how each vehicle gets around is `VEHICLE_GO` in `build/vehicles.php`; a pause button stops them, and they stand still for visitors whose device asks for less motion), a night button (the part "Night"; kept in the browser as `atlas.night`; with the Heavenly City as the ground it stays light, and paper is always day), zoom, full screen, name your city, save a picture, copy a link, print a worksheet. My cities keeps every city built in this browser (`atlas.cities`); a shared city becomes the visitor's own copy once they change it. Links: `#pick=CODE` opens it with a piece picked, `#challenge=ID` starts a challenge with a new city (ids, goals and pictures in `CHALLENGES`, `build/cities.php`; `goal()` in `builder.js` checks each kind of goal, and an orange sign marks every square, person or vehicle that breaks one), `#city=...` is a saved city. Six example cities to start from are `EXAMPLE_CITIES` in the same file; the guide `/teachers/city-builder-challenges/` lists every challenge with its link |
| `/teachers/class-map/` | Class map: a teacher pastes the City Builder links of a class (a document, a table, a chat, with or without names) and every city gets its plot on one map, up to 60. Show them one by one on the big screen, press a need to see who has it, the same map by night, a check list, three things to print (the map, a card for every city, the check list), a picture to save and one link for the whole class (`#map=...`; `#mine` opens the cities kept in this browser). The classes are kept in the browser only (`atlas.class`). The page is `build/classmap.php` (its example class is `CLASS_CITIES` in `build/cities.php`), the script `public/js/classmap.js`. `public/js/citypaint.js` reads a city's code and draws it, here and in the City Builder. `public/js/citypack.js` packs a class into one short link; a link counts the pieces of `build/piece-ids.json`, so that list only ever grows: never sort it or take a line out |
| `/play/quiz/` | City quiz: ten questions in five kinds (name it, which world, same job in another world, key words, who works here) |
| `/play/map-hunt/` | Map hunt: read a clue, find the place on a world map (the game runs on `/worlds/{world}/#hunt`) |
| `/play/memory/` | Memory match: six pairs (same job in two worlds, or picture and name) |
| `/play/word-search/` | Word search: 48 puzzles from the key words (six for each world and six with words from all of them), tap or drag to find words |
| `/play/shadows/`, `/play/zoom/`, `/play/puzzle/`, `/play/odd-one-out/`, `/play/world-sort/` | Shadow match, zoom detective, picture puzzle, odd one out and world sort |
| `/play/hieroglyphs/` | Write your name in hieroglyphs: on a tomb wall, papyrus, an obelisk or as a picture to color, saved as a picture or printed. Below it the alphabet, secret messages (the message is only in the link, `#m=...`), numbers, a code to crack and four short facts. The small makers on the obelisk and scribe school pages hand the name over with `#wall=Name`, `#papyrus=`, `#obelisk=` or `#outline=` |
| `/play/chariot-race/` | Chariot race in a Roman circus for one to four people on one screen: hold to run, let go before a turn. The drawings (circus, chariots, the band on the Play page) are made by `build/race.php`, the page by `build/racepage.php`; `#blue` picks a team. The chariot's page shows the same circus with numbers on it (`$PLACE_EXTRAS`) |
| `/play/coat-of-arms/` | Coat of arms maker: shield shape, 20 patterns, seven colors, 35 symbols, a motto. It says the shield in a herald's words and warns when a color is hard to see from far away. The result can be saved as a picture, printed (also to color in) or sent as a link (`#heater-plain-az-or-lion-or-1-lion`; the motto is never in it), and `#squire` puts it on the squire's arm. Below it a game with heralds' words, eight old shields and the parts quiz (`#parts`). The page is `build/armspage.php`; every drawing is made by `build/arms.php` from `build/arms-kit.json` (helmet, cloth, ribbon) and `build/arms-symbols.json`, which also writes `/data/arms.json` for `public/js/arms.js`. The script draws and names a shield the same way as the PHP: change both together |
| `/play/mosaic/` | Roman mosaic maker: lay, swap or take out stones in 12 colors, with a mirror for 2, 4 or 8 tiles at once; 14 pictures, 7 borders and empty floors; the floor alone, in a villa or as lines to color. Saved as a picture, printed or sent as a link (`#dolphin-rope`, then only the tiles that changed). Below it eight patterns, the layers of a floor with the parts quiz (`#layers`), real floors and four facts. `tools/make-mosaics.py` lays every floor tile by tile (`public/data/mosaic/`) and paints the small pictures: a floor that is live must keep its tiles, because links count them, so a changed one gets a new name. `build/mosaic.php` has the stones, the drawing of the layers and the three printables, `build/mosaicpage.php` the page, `public/js/mosaic.js` the maker; the room is `public/assets/mosaic/villa.svg` |
| `/play/aqueduct/` | Build an aqueduct: move the channel up or down at every post so that it goes down all the way from the spring to the city, with the fewest weeks of bridges and tunnels. Eight lands, then a new one every time (`#land=2027` opens the same land for everyone). `public/js/aqueductart.js` has the lands, the rules and the drawing, `public/js/aqueduct.js` the game; the solved lands stay in the browser (`atlas.aqueduct`). The page is `build/aqueductpage.php`; the picture with ten numbers, the three printables and the pictures of both aqueduct guides are in `build/aqueduct.php` (which counts the weeks like the script: change both together), the cardboard model in `build/aqueductmodel.php`. `bash tools/make-aqueduct-pictures.sh` paints the scenes in `public/assets/aqueduct/` with the game's own drawing |
| `/play/clean-water/` | Clean the water: put six machines in a row (screen, clump maker, settling tank, sand filter, salt stopper, germ killer) until the water is clear enough to drink (0.3 on the cloudiness scale, no germs, no salt), with as few coins as you can. Six waters (river, lake, well, glacier, storm, sea), then a mystery water every time. `public/js/waterart.js` has the rules and the drawing, `public/js/water.js` the game; stars stay in the browser (`atlas.water`). The page is `build/waterpage.php`; the picture with twelve numbers, the cards of the guide `/teachers/how-do-cities-get-clean-water/`, the three printables and the band on the Play page are in `build/water.php` (styles: `public/css/water-guide.css`). `bash tools/make-water-pictures.sh` paints the scenes in `public/assets/water/` with the game's own drawing (`tools/water-pictures.html`) |
| `/worlds/medieval/crane/#lift`, `/worlds/roman/crane/#lift` | A treadwheel crane that works: hold to walk in the wheel, change the wheel, the pulleys or the number of walkers, and build a bell tower or a temple. `build/crane.php` draws it and holds the weights and what they are counted with; `public/js/crane.js` runs it |
| `/worlds/medieval/covered-wagon/#parts`, `#types` | The parts of a covered wagon with a quiz (`public/js/parts.js` runs one for any picture with numbers, see its first lines), and three wagons at one scale. `build/wagon.php` draws them; the horse and the ox are `build/wagon-horse.svg` and `wagon-ox.svg`; the finished pictures go to `public/assets/wagons/` |
| `/play/card-memory/` | Card memory: fourteen of the Life RPG game's painted trading cards, two from each world (`build/cardmemory.php`) |
| `/play/hero-cards/` | Hero Cards: a card duel against the computer with 56 of the game's cards, 8 from each world (`build/herocards.php`) |
| `/play/passport/` | Passport, drawn as an open passport: a stamp for every place page opened, with the stars won in its word quiz, one world at a time; a pet that grows up as you collect stamps; 20 badges for exploring and playing. All kept in the browser. It prints on one or two sheets, with a line for the student's name |
| `/teachers/worksheets/` | 39 printables, each on one page (letter or A4), with answer keys: vocabulary and word search for each world, the hieroglyph alphabet and Egyptian numbers, a blank coat of arms, a coat of arms about me and a page of shields to color by heralds' words, a Roman mosaic to color, an empty one and a page of mosaics to finish with a mirror line, the parts of an aqueduct to label, an aqueduct puzzle on a grid and a test sheet for a model aqueduct, the way of clean water to label, the steps of a water works to put in order and a log for a water filter experiment, compare chart, four matching sheets, city planner, cards and a rubric for the design a city project, City Builder challenge cards with QR codes, a biomimicry design sheet, a wall poster of the ten things a city needs. Every one is shown with a small picture of its page (`bash tools/make-classroom-pictures.sh`, then build again) |
| `/teachers/glossary/` | Every key word from the building pages, A to Z, filtered as you type |
| `/teachers/question-bank/` | Every "Think about it" question by world and group, with a question of the day |
| `/shop/` and each product's page | The shop: printables and Life RPG (`build/shop.php`, `build/printables.php`, `build/games.php`) |
| `/game-night/`, `/classroom-set/`, `/bundle/` | The packs: six family games ($12.99), five classroom packs ($12.99) and the Everything Bundle, all 13 printables for sale ($19.99). `build/packs.php`; what is in each is `SHOP_PACKS` in `build/shop.php`. The ladder (Dec 31, 2026): a single $2 to $5.99, a pack $12.99, the bundle $19.99, the Every Stone Speaks membership $29. A pack must cost less than anything that contains it |
| `/founders-kit/` | City Founder's Kit ($9.99, `build/founderskit.php`, `public/css/kit.css`): prints the visitor's own City Builder city as ten things (newspaper, posters, paper model, play money, map, cards, charter, pocket guide, postcards, coloring page). `public/js/founderskit.js` draws the pages, `kitpage.js` runs the page: a live preview of the visitor's own cities or five samples. Sample pictures: `tools/make-kit-pictures.py`. The part that writes the PDF is private (atlas-products `founders-kit/README.md`), because this repo is public. Outside the packs and the membership |
| `/city-unit/` | The City Unit ($24.99, `build/cityunit.php`, `public/css/cityunit.css`): ten lessons with everything to print for them. One download page has the plan (private: atlas-products `city-unit/`), the Classroom Set's five PDFs and the Class Atlas Kit, which opens at `/dl/TOKEN/class-atlas/` (a `kit` entry in the product's `items` row, `src/worker.js`). `build/cityunit.json` (the lessons' names), the pictures and the free surprise cards (`public/assets/free/city-surprise-cards-*.pdf`, also on the City Builder challenges) come from `bash city-unit/site.sh` there. Ladder for teachers: a pack $4.99 to $5.99, the set $12.99, the kit $19.99, the unit $24.99; it must cost less than the set and the kit bought one by one (the build checks it) |
| `/egypt-market/` | The Market Without Money ($9.99, `build/egyptmarket.php`, `public/css/egyptmarket.css`): an ancient Egypt trading game for a class. Private: atlas-products `egypt-market/`; its `site.sh` makes the pictures, `build/egyptmarket.json` and the free price list |
| `/teachers/ancient-egypt-prices/` | Free page with real prices in deben, two receipts, a swap for four students and the price list to print (counts `free-egypt-prices-letter`, `-a4`) |
| `/teachers/engineers-week-activities/` | Engineers Week, five free days with one test and one number a day, and a team that inspects another team's work (`build/eweek.php`, `public/css/eweek.css`; words in `build/teach.php`). Its sheet is `/teachers/worksheets/engineers-log/`; the pictures in `public/assets/eweek/` come from `python tools/eweek-pictures.py public/assets/eweek`. New dates every year: the quick answer, the first question and the pin in `tools/shop-pins.php`. Shop box: The City Unit. |
| `/class-atlas/` | Class Atlas Kit ($19.99, `build/classatlas.php`, `public/css/classatlas.css`): prints a teacher's whole class of City Builder cities: a book with a page for every student, a wall map on 4 to 12 sheets, an award for each of them, cards, a gallery walk, a page of numbers and a lesson plan. `public/js/classatlas.js` draws the pages (with the pens of `founderskit.js` and the land of `classland.js`), `classatlaspage.js` runs both web pages, `classbook.js` keeps the class: the same one as on the class map (`atlas.class` in the browser). Pictures: `tools/make-atlas-pictures.py` |
| `/treasure-hunt/` | Seven Worlds Treasure Hunt ($9.99, `build/treasurehunt.php`, `public/css/treasurehunt.css`): the visitor types seven hiding places and gets seven clues that lead to them (picture signs, moved letters, a castle, a street map, a lake to read in a mirror, lamps, a picture in pieces), with invitations, labels, cards and a plan. `public/js/treasurehunt.js` draws the pages (with the pens of `founderskit.js`), `treasurehuntpage.js` runs both web pages. The first clue prints free. Nothing typed leaves the browser. Pictures: `tools/make-hunt-pictures.py`. Outside the packs and the membership |
| `/treasure-hunt/maker/` | Its buyer's page, not indexed, shown at `/dl/TOKEN/`. The PDF part is private: atlas-products `treasure-hunt/`, in the FILES store as `treasure-hunt-maker.js` |
| `/class-atlas/maker/` | Its buyer's page, not indexed, shown at `/dl/TOKEN/` like the one below. The PDF part is private: atlas-products `class-atlas/`, in the FILES store as `class-atlas-maker.js` |
| `/city-detective/` | City Detective ($9.99, `build/detectivepages.php`, `public/css/detective.css`): mystery cases set in the visitor's own City Builder city, three levels, 999 numbers a level, eight pages a case. `public/js/citydetective.js` makes each case (every case is checked to have one answer) and draws its pages with the pens of `founderskit.js`; `detectivepage.js` runs the page. The stories are in `build/citydetective.php`. Pictures: `tools/make-detective-pictures.py` |
| `/city-detective/maker/` | Its buyer's page, not indexed, shown at `/dl/TOKEN/`. The PDF part is private: atlas-products `city-detective/`, in the FILES store as `city-detective-maker.js` |
| `/play/city-detective/` | The free game: case 1, Level 1 of every city, on the screen (`public/js/detectiveplay.js`). Counts `case-solved` |
| `/family-city/` | Family City Pack ($14.99): City Founder's Kit and City Detective on one download page, each opens at `/dl/TOKEN/<kit>/` |
| `/founders-kit/maker/` | The buyer's page, not indexed. The Worker shows it at `/dl/TOKEN/` with the private script `/dl/TOKEN/maker.js` (`kitPage` in `src/worker.js`) |
| `/dominoes/`, `/story-starters/` | Free since Dec 31, 2026 (`'free'` in `SHOP`, `build/config.php`): two download buttons in place of a Buy button, files in `public/assets/free/` (`packs.sh` copies them) |
| `/holiday-pack/` | The Family Holiday Pack, a gift with the new calendar. `'paused'` until November 2027 (its address opens `/game-night/`, `public/_redirects`) |
| `/free/` | The free sampler: one page from ten printables, as a PDF in `public/assets/free/` (made by atlas-products `packs.sh`) |
| `/dl/TOKEN/`, `/stats/KEY/` | Not files: a buyer's private download page and the owner's visitor numbers and orders, made by `src/worker.js` |
| `/buy/SLUG/`, `/thanks/` | Not files: the Stripe store's checkout and thank-you step (`src/store.js`, `STRIPE-STORE.md`) |
| `/support/` | How to support the site: by buying from the shop |
| `/search/` | Every page from A to Z, filtered as you type (the header search box uses `/data/search.json`) |
| `/about/` | About, privacy, accessibility, artwork reuse, sources |
| `/guided/`, `/library/` | Old addresses, pointing to `/tours/` and `/artwork/` (not indexed) |

## Unit studies

`UNIT_PAGES` in `build/unitpages.php` holds the words of each one, `HOME_WEEKS` in `build/homeschool.php` what its days are made of, and `UNIT_STUDIES` in `build/teachpages.php` its address, name and painting. Printing is in `public/js/unit.js`: it fetches the worksheets that are ticked, puts them after the page's own three sheets (plan, experiment, my page) and prints them all, each on one page (letter and A4).

What the experiments and moments rest on (checked Dec 23, 2026):

- Wet sand: Daniel Bonn's team, University of Amsterdam, *Physical Review Letters*, 2014 (https://phys.org/news/2014-04-ancient-egyptians-pyramid-stones-sand.html). The painting is in the tomb of Djehutihotep.
- Paper bridge and arch: PBS *Building Big* (https://www.pbs.org/wgbh/buildingbig/educator/act_paper_ei.html).
- Drawbridge: the windlass and the counterweight, https://en.wikipedia.org/wiki/Drawbridge.
- Water filter: National Geographic Kids, "Water Wonders". It must keep the line that nobody drinks the water.
- Paper seed: the same wings as the maple seed in `tools/nature-art.py`.
- Craters: NASA JPL (https://www.jpl.nasa.gov/edu/resources/project/make-a-moon-crater/) and NASA Space Place.
- The two houses: Matthew 7:24-27, Berean Standard Bible.
- The moments: the captions in `build/photos/`, and for Rome, New York, Dubai, Chicago and space the Wikipedia articles on the Pantheon, the Baths of Caracalla, the Chrysler Building, the Burj Khalifa, Chicago City Hall, LCROSS, Ingenuity and Sojourner, and NASA's page on CHAPEA.
- The books: title, author and year from Open Library, publishers' pages and Wikipedia.

## Artwork inventory

Ancient Egypt, the Medieval Kingdom and the Heavenly City come from the Life RPG game's own art folder (`art/inbox/done/{world}/`, and its cut-out horizons). Ancient Rome, the Modern Town, the Green World and the Robotic Future come from these source batches (read-only):

- Buildings: `life-rpg-art-batch-01/art/inbox/{world}/` - 32 PNGs per world (33 in the "elven" folder, which is the Green World), all 1254x1254, transparent.
- Ground and environment: `life-rpg-ground-batch-01/raw/art/inbox/{world}/` - `horizon.png` (2172x724; the Green World's "elven" folder 1983x793), 7 textures `tex_*.png` (1254x1254, opaque), 4 trees `tree_1-4.png` (1254x1254).
- Construction: `life-rpg-construction-batch-01/art/inbox/{world}/` - `crane.png` (1024x1536), `materials.png` (1254x1254), and `roman/aqueduct.png` (1774x887).

The pictures chosen for each world are listed in `tools/assets.txt` (source file to website filename). People, vehicles, story paintings, cards, guides and pets are copied by the other `tools/copy-*.sh` scripts.

Every building picture in these batches is used. Not used yet: some of the ground textures and trees.

## Placeholders and open items

- `SITE_URL` is the site's domain, `https://atlasofcities.org`, served by the Cloudflare Worker (`wrangler.jsonc` attaches the domain and `www` on every deploy). The temporary `atlasofcities.koaa01.workers.dev` address is turned off, and the Hostinger copy (`yellowgreen-crab-278867.hostingersite.com`) sends every visit to the same page on the domain with a permanent redirect (the repo-root `.htaccess`).
- Google Search Console: add `atlasofcities.org` as a Domain property, verified by a TXT record in Cloudflare's DNS, and submit `https://atlasofcities.org/sitemap.xml`. That needs no tag on the site, so `GOOGLE_VERIFY` in `build/config.php` is empty.
- Pinterest: the site is claimed by the Atlas's Pinterest business account, with a tag on the home page (`PINTEREST_VERIFY` in `build/config.php`).
- Icons (`favicon.svg`, PNG icons) are a simple four-diamond mark made for this site; replace them with a real logo when one exists.
- Social share images (`public/assets/og/*.jpg`) are composed from the supplied artwork.

## Cloudflare

A Cloudflare Worker serves the site: `wrangler.jsonc` serves the files in `public/` as static assets and attaches atlasofcities.org and www.atlasofcities.org as custom domains. Its workers.dev address and preview addresses are off. `public/_headers` and `public/_redirects` give Cloudflare the same security headers, caching and redirects as `public/.htaccess` gives Apache.

## Where the Buy buttons go

`SHOP_VIA` in `build/config.php` decides it:

- `'etsy'` (since Nov 11, 2026): every Buy button opens the product's listing in our Etsy shop (each product's `'etsy'`
  listing number in `SHOP`). A product with no Etsy listing says "Coming soon"; Life RPG is one, because it needs a
  key. The Poster Set has a fixed price on Etsy (`'etsy_price'`).
- `'stripe'`: every Buy button opens `/buy/SLUG/`, our own Stripe checkout, and the buyer gets a download page on
  this site. Lemon Squeezy turned the store down on Nov 16, 2026, so the shop moved to Stripe: see `STRIPE-STORE.md`
  for how it works and the owner's setup steps. Switch to `'stripe'` once Stripe is set up and a test purchase worked.

The pages' words about paying, refunds and receipts follow the setting by themselves.

Every free page ends with one or two matching products (`shop_promo_for()` in `build/shop.php`), and product pages show the packs they are part of, a 30-day refund line and, where the free sampler has a page of theirs, a link to it.

## The Stripe store (src/store.js)

`/buy/SLUG/` makes a Stripe Checkout Session (Stripe Managed Payments: Stripe is the seller of record and handles sales
tax), `/thanks/` checks the payment and opens the buyer's download page `/dl/TOKEN/`, and `/stripe-webhook` records
the order when Stripe reports the payment. What is sold comes from `src/catalog.json`, which `php build/build.php`
writes from `SHOP` and `STORE_ALSO` (Every Stone Speaks' packs) in `build/config.php`; the files each order delivers are
the `items` table. An order keeps no name, email or card details. The keys are Cloudflare secrets (`STRIPE_KEY`,
`STRIPE_WEBHOOK_SECRET` and their test-mode twins). Tests: `node tools/store-test.mjs`. Life RPG's Worker
(life-rpg-sell) checks the Life RPG keys in the same database.

## Share to Google Classroom

Every lesson, printable, game, tour, story, unit study, map and place page has the button (`classroom_btn()` and `classroom_line()` in `build/build.php`, since Dec 23, 2026). It is a plain link to `https://classroom.google.com/share?url=…` that opens in a new tab: no Google script, nothing loaded from Google, nothing sent before it is pressed (the About page's Privacy section says so). Google's rules for it (https://developers.google.com/workspace/classroom/brand): its icon stays as it came (`public/assets/brand/google-classroom.svg`, Google's trademark, not part of our CC BY 4.0 artwork), on the left, at least 32 pixels wide; the words stay "Share to Google Classroom"; and pages with the button say in the footer that Google Classroom is a trademark of Google Inc. The button is left out of a page's fingerprint for `build/lastmod.json`. `bash tools/check-site.sh` checks that every button has the address of the page it stands on. Addresses with a `#` part (one challenge, one saved city) have no button yet: Google's guide does not say whether that part is kept.

## Pages for members (build/members.php)

Four classroom pages belong to the lifetime membership of Every Stone Speaks (owner, Dec 24, 2026). The switch, the price and the rules are in
the every-stone-speaks project (`members/README.md`); this build reads the opening day from there. While it is empty, nothing is locked here.
When it is open, this build writes the whole pages into that project, so commit both.

## Counting and pack downloads (src/worker.js)

The Worker's script runs only for `/c/`, `/stats/`, `/dl/`, the store's `/buy/`, `/thanks/` and `/stripe-webhook`, and the email list's `/signup/` (`run_worker_first` in `wrangler.jsonc`); every other address is a plain file. It uses a D1 database, `atlasofcities` (tables in `src/schema.sql`), and a KV namespace, `atlasofcities-files`. Both are on Cloudflare's free plan.

- **Counting.** `public/js/site.js` tells `/c/v` that a page was opened (its address and the website the visit came from) and `/c/e` that a Buy or sampler button was clicked (`data-buy`) or a "Share to Google Classroom" button (`share-` and the page's address with dashes). The row for grown-ups under the City Builder (`shop_builder_row()` in `build/shop.php`; owner, Dec 28, 2026) counts its links as `free-builder-...`. It has no email form of its own, since students play there; its button to the email list on `/free/` shows only while the list is open. The database keeps a number per day. No cookie, no IP address, nothing about the visitor; search robots are left out. The About page's Privacy section says so.
- **The owner's numbers** are at `/stats/KEY/`, with the store's orders and their download pages. The key is in the database (`settings`, `stats_key`) and in atlas-products `packs/secrets.json`. Keep the address private. The same key opens test purchases (`/buy/SLUG/?test=KEY`).
- **Weekly report numbers** (Dec 13, 2026): `/stats/NUMBERS_KEY/numbers.json` gives only the counts (page views per day, top pages, referring websites, button clicks) as JSON for claude-bridge `site_numbers.py`. NUMBERS_KEY is the first 32 characters of SHA-256 of `stats_key + '|numbers'`, so it opens nothing else (no orders, no email list) and changes when the stats key changes. The owner chose this over Google Analytics so the About page's promise stays true (no cookies, nothing loaded from other websites).
- **Pack downloads.** A pack is too big to attach to an order, so its buyer gets a one-page PDF whose link opens `/dl/TOKEN/`: a page listing every file in US Letter and A4. The packs and their files are rows in the database (`packs`); the PDFs are in the KV namespace. atlas-products makes all of it: `bash packs.sh <this folder>` builds the PDFs, pictures and `out/packs/packs.sql`, and `bash packs.sh <this folder> --upload` sends the files. To replace a leaked link, change the pack's token in `packs/secrets.json`, run `packs.sh` again, run the new `packs.sql` on the database and delete the old row, then replace the PDF in the stores.
- **Email list** (`src/signup.js`, since Nov 18, 2026). **On hold until further notice (owner, Dec 28, 2026):** no box, no button, no privacy text, and `/signup/` keeps nothing and opens `/free/`; `/free/remove/` still works. To bring it back, set `EMAIL_LIST` to true in `build/config.php` and `"EMAIL_LIST": "open"` under `vars` in `wrangler.jsonc`. How it works when open: the box on `/free/` (`build/packs.php`) posts to `/signup/`: an email address, the "I'm 18 or older" tick and a hidden field only robots fill in. The `subscribers` table keeps the address, when it joined, the page and the promise it was given (`PROMISE` in signup.js: "a few emails a year: new free pages, new packs and shop news"). Nothing else. `/free/remove/` deletes an address. The sampler still downloads without joining. The owner downloads the list at `/stats/KEY/signups.csv`. Robots are held back by the hidden field, the browser's Origin header, Cloudflare's rate limiter (`SIGNUP_LIMIT` in `wrangler.jsonc`, nothing stored) and a cap of 300 new addresses a day. No email is sent yet: the owner picks an email service before the first one, and then the About page's privacy section names it. Tests: `node tools/signup-test.mjs`.
- **Trying it at home:** `npx wrangler dev` serves the site with the script, using a local copy of the database (`npx wrangler d1 execute atlasofcities --local --file=src/schema.sql` makes its tables).

Picture frames: `python tools/art-bounds.py` records where each world picture's drawing sits in its transparent square (`build/art-bounds.json`), so `crop_img()` can show a place page's picture cut to its drawing. Run it after adding or retaking pictures.

Small pictures: `bash tools/make-small.sh` makes a 240 px size of every world picture (480 and 240 px sizes of the few that only had big ones, a 480 px size of the horizons, and a 256 px size of the ground textures for the city builder and the home page) and of two pictures of each story, which `img()` offers to browsers for the places that show pictures small. Run it after adding or retaking pictures.

The sitemap gives each page the day its content last changed (`build/lastmod.json`, kept by the build).

## Hostinger

Hostinger is still connected to this repo (hPanel: **Websites → Manage → Advanced → Git**, branch `main`, directory empty), but it only redirects. The repo-root `.htaccess` sends every visit to Hostinger's own address on to the same page at https://atlasofcities.org with a permanent redirect. For any other address it serves the site from `public/` at the normal addresses and hides the build files.

## License

The illustrations are shared under Creative Commons Attribution 4.0 (CC BY 4.0): free for anyone to use for any purpose, with credit to "The Atlas of Cities". Photos of real places keep their own Wikimedia Commons licenses (see `/credits/`).

## Support

The Support page (`/support/`) asks visitors to help by buying from the shop, and its button goes to `/shop/`. Until a product has its store link, the page says the shop is coming soon.

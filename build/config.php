<?php
// Site-wide settings. Change SITE_URL to the real domain before going live,
// then run: php build/build.php
const SITE_URL  = 'https://atlasofcities.org';   // the site's domain, served by the Cloudflare Worker (wrangler.jsonc); no trailing slash
const SITE_NAME = 'The Atlas of Cities';
const SITE_TAGLINE = 'Past, Present and Imagined';
const SITE_DESC = 'Explore seven illustrated cities, from ancient Egypt and Rome to a medieval town, a forest city, Mars and a heavenly city, and learn how a city works.';   // 150 characters at most, or search results cut it
// Our sister site: Bible lessons for kids that use these pictures (its own repo, every-stone-speaks). The footer,
// the About page, the Heavenly City pages and the Bible lesson guide link to it.
const SISTER_URL = 'https://everystonespeaks.com/';
// Questions address on About, in the footer and in llms.txt. Cloudflare Email Routing forwards it to the owner's Gmail (Dec 6, 2026).
const HELP_EMAIL = 'help@atlasofcities.org';
// The free sampler's email list (src/signup.js) is on hold until further notice (owner, Dec 28, 2026): no box on /free/, no
// button under the City Builder, no line in the privacy section. To bring it back: true here, and "EMAIL_LIST": "open"
// under "vars" in wrangler.jsonc. /free/remove/ stays up either way, for people who joined before.
const EMAIL_LIST = false;
// Our family game (its own repo, good-and-faithful-site). The footer links to it with Every Stone Speaks, as logo cards
// (owner, Dec 6, 2026: "similar links on atlasofcities" to the ones in that game's footer).
const GAME_URL = 'https://goodandfaithfulgame.com/';
// Where the Buy buttons go:
//   'etsy'   (owner, Nov 11, 2026) every button opens the product's listing in our Etsy shop. A product with no
//            'etsy' listing (Life RPG, which needs a key) says "Coming soon", and the Poster Set has a fixed price
//            ('etsy_price'), since Etsy has no pay-what-you-want.
//   'stripe' (owner, Nov 16, 2026: Lemon Squeezy closed to new stores, "move everything to Stripe") every button
//            opens /buy/SLUG/, our own Stripe checkout (src/store.js), and the buyer gets a download page on this
//            site. Set it once Stripe is set up and a test purchase worked (STRIPE-STORE.md). Until the Worker has a
//            live Stripe key, /buy/ itself still sends buyers to the Etsy listing, so nothing breaks either way.
const SHOP_VIA = 'stripe'; // owner, Nov 21, 2026: "Open the Stripe store"
const ETSY_SHOP = 'https://www.etsy.com/shop/EllaWallShop';
const ETSY_NAME = 'EllaWallShop';
// Our Pinterest page (the footer and the About page link to it).
const PINTEREST_URL = 'https://www.pinterest.com/kubik3016/';
// The shop (build/shop.php): things for grown-ups to buy, each with its own page. 'open' is where Life RPG lives.
// Each 'price' is what our Stripe store charges (the same prices Lemon Squeezy had; owner's, Oct 29 and Nov 11, 2026).
// 'from' means pay what you want, from that price, with 'etsy_price' as the suggested amount. 'etsy' is the Etsy
// listing number. 'tax' is the product's Stripe tax category (STRIPE-STORE.md), when it isn't STORE_TAX.
// 'free' (owner, Dec 31, 2026: "Move some low quality products to our free section"): the whole PDF downloads from the
// product's page, with no checkout. Its files are public/assets/free/SLUG-letter.pdf and SLUG-a4.pdf ('price' is what it cost before).
// (The Lemon Squeezy checkout links that were here went with that store: Lemon Squeezy is winding down.)
// The Support page sends visitors to the shop.
const SHOP = [
  // 'paused' (owner, Dec 5, 2026): one game only, Good & Faithful (free; a yearly subscription later, not sold on
  // this site). Life RPG is off sale: no Buy button, not in the shop list, search or sitemap, and its page is no longer
  // built (/life-rpg/ and /buy/life-rpg/ end up on goodandfaithfulgame.com, public/_redirects). Nobody ever bought a
  // key (D1 orders, Dec 5, 2026).
  'life-rpg'       => ['price' => '$5', 'open' => 'https://life-rpg.atlasofcities.org/', 'tax' => 'txcd_10201000', 'paused' => true],
  'city-builders'  => ['price' => '$3.99', 'etsy' => '4607212846'],
  // 'kit': no PDF to download. The buyer's page makes one from the buyer's own city (build/founderskit.php; its private script is in
  // the FILES store as founders-kit-maker.js). Not in the packs or the membership: those are finished files for one price.
  // The Class Atlas Kit does the same with the cities of a whole class (build/classatlas.php, class-atlas-maker.js).
  'founders-kit'   => ['price' => '$9.99', 'kit' => true],
  'class-atlas'    => ['price' => '$19.99', 'kit' => true],
  // The treasure hunt makes its clues from the buyer's hiding places (build/treasurehunt.php, treasure-hunt-maker.js).
  'treasure-hunt'  => ['price' => '$9.99', 'kit' => true],
  // City Detective makes mystery cases that play in the buyer's own city (build/citydetective.php, city-detective-maker.js). The Family City
  // Pack is the Founder's Kit and City Detective on one download page: more than one of them, less than both one by one.
  'city-detective' => ['price' => '$9.99', 'kit' => true],
  'family-city'    => ['price' => '$14.99'],
  // City Mail: six letters to a child from the people in the city that child built (build/citymail.php, city-mail-maker.js). Letter 1 is free.
  'city-mail'      => ['price' => '$9.99', 'kit' => true],
  // The City Unit (build/cityunit.php): the Classroom Set's five PDFs, the Class Atlas Kit and a plan of ten lessons on one download page.
  // It has finished files too, so it is no 'kit' here. It must cost more than the kit alone and less than the set and the kit bought one by one.
  'city-unit'      => ['price' => '$24.99'],
  // Ten Years Later (build/tenyears.php, ten-years-maker.js) plays ten years in the cities of a class. The City Course (build/citycourse.php) is the
  // City Unit and this game on one download page: more than the unit, less than both one by one.
  'ten-years'      => ['price' => '$14.99', 'kit' => true],
  'city-course'    => ['price' => '$34.99'],
  // The Market Without Money (build/egyptmarket.php): an ancient Egypt trading game for a class. On its own, in no pack.
  'egypt-market'   => ['price' => '$9.99'],
  'classroom-pack' => ['price' => '$5.99', 'etsy' => '4607224048'],
  'posters'        => ['price' => '$2', 'etsy' => '4607220706', 'etsy_price' => '$3.99', 'from' => true, 'tax' => 'txcd_10505001'],
  'journey'        => ['price' => '$4.99', 'etsy' => '4607199085'],
  'bingo'          => ['price' => '$4.99', 'etsy' => '4607214008'],
  'planners'       => ['price' => '$3.99', 'etsy' => '4607193429'],
  'trivia'         => ['price' => '$4.99', 'etsy' => '4607214856'],
  'wordwall'       => ['price' => '$4.99', 'etsy' => '4607217116'],
  'calendar'       => ['price' => '$3.99', 'etsy' => '4607218166'],
  'playset'        => ['price' => '$5.99', 'etsy' => '4607222898'],
  'activity'       => ['price' => '$4.99', 'etsy' => '4607219226', 'tax' => 'txcd_10302000'],
  'memory'         => ['price' => '$3.99', 'etsy' => '4615195472'],
  'dominoes'       => ['price' => '$3.99', 'free' => true],
  'storybook'      => ['price' => '$4.99', 'etsy' => '4615198120', 'tax' => 'txcd_10302000'],
  'story-starters' => ['price' => '$3.99', 'free' => true],
  // The packs (owner, Dec 31, 2026: "Make sure offers do not clash, adjust prices and offers if needed"). The Everything Bundle
  // was $34.99, more than the $29 membership that has all of it. Each step up costs more and holds more: a printable $3.99 to
  // $5.99, a pack for one kind of evening or class $12.99, everything in this shop $19.99, the membership $29.
  // The Family Holiday Pack rests until November 2027: set 'paused' to false then, give it next year's calendar, and take its
  // two lines out of public/_redirects (they send people to the Family Game Night Pack).
  'bundle'         => ['price' => '$19.99', 'etsy' => '4615185881'],
  'game-night'     => ['price' => '$12.99'],
  'classroom-set'  => ['price' => '$12.99'],
  'holiday-pack'   => ['price' => '$14.99', 'etsy' => '4615186407', 'paused' => true],
];
// Stripe tax category for a printable: "Digital other news or documents - downloadable - non subscription - with
// permanent rights". Every category used here is one Stripe Managed Payments accepts. Books (the Storybook, the
// Activity Book) are "Digital Books", the Poster Set "Digital Finished Artwork", Life RPG "Video Games - downloaded".
const STORE_TAX = 'txcd_10503000';
// The sister site's printables, sold through this same store (everystonespeaks.com's Buy buttons open
// https://atlasofcities.org/buy/SLUG/). Keep the names and prices in step with PRODUCTS in every-stone-speaks
// build/config.php. They sell through Stripe once their PDFs are uploaded (a row in the items table).
const STORE_ALSO = [
  'esp-lessons' => ['name' => 'The Walk: Sunday school curriculum', 'line' => 'Seven Bible lessons for Sunday schools and homeschools, ready to print.', 'price' => '$5.99', 'etsy' => '4613091322', 'page' => '/printables/#esp-lessons'],
  'esp-stories' => ['name' => 'Where Is Jesus? Picture stories', 'line' => 'Seven picture stories to read aloud, ready to print.', 'price' => '$4.99', 'etsy' => '4613091768', 'page' => '/printables/#esp-stories', 'tax' => 'txcd_10302000'],
  'esp-puzzles' => ['name' => 'Bible Puzzles', 'line' => 'Bible puzzles for kids 5 to 12, ready to print.', 'price' => '$3.99', 'etsy' => '4613090816', 'page' => '/printables/#esp-puzzles'],
  'esp-bingo'   => ['name' => 'Bible Picture Bingo', 'line' => 'Picture bingo for classes, clubs and family night, ready to print.', 'price' => '$3.99', 'etsy' => '4613075839', 'page' => '/printables/#esp-bingo'],
  'esp-verses'  => ['name' => 'Memory Verse Pack', 'line' => 'Twelve memory verses as posters and cards, ready to print.', 'price' => '$3.99', 'etsy' => '4613076255', 'page' => '/printables/#esp-verses'],
  'esp-advent'  => ['name' => 'The Advent Walk', 'line' => 'All 25 Advent days as cards to print, with an Advent chart.', 'price' => '$3.99', 'etsy' => '4613093078', 'page' => '/advent/'],
  'esp-easter'  => ['name' => 'The Easter Walk', 'line' => 'All 8 days of Holy Week as cards to print, with a Holy Week chart.', 'price' => '$3.99', 'free' => true, 'page' => '/easter/'],
  // A kit for a whole youth group (Dec 31, 2026, atlas-products esp-escape-night): three PDFs and a screen for the TV. Not on Etsy, not in the
  // membership and in no pack.
  'esp-escape-night' => ['name' => 'Before the Water Returns: a Bible escape night', 'line' => 'A Bible escape room for a whole youth group: pages to print, a screen for the TV, and the talk.', 'price' => '$14.99', 'page' => '/youth/escape-night/'],
  // The measuring game for the TV (Dec 31, 2026, atlas-products esp-beyond-measure): a screen and three PDFs, sold the same way.
  'esp-beyond-measure' => ['name' => 'Beyond Measure: a Bible game for your TV', 'line' => 'A measuring game for a whole youth group: the screen for your TV, a leader’s guide, team boards and rulers to take home.', 'price' => '$9.99', 'page' => '/youth/beyond-measure/'],
  // A night on 1 Corinthians 13 (Jan 1, 2027, atlas-products esp-unfair-scoreboard): a screen and three PDFs, sold the same way. And all five youth kits
  // together with one plan for the year (atlas-products esp-big-nights), for less than one by one (name and price: every-stone-speaks build/big-nights.php).
  // The packages of two and of three were never sold: an old link to them goes to the page with the five.
  'esp-unfair-scoreboard' => ['name' => 'The Unfair Scoreboard: a youth night on 1 Corinthians 13', 'line' => 'Twelve short games and a scoreboard that cheats: the screen for your TV, a leader’s guide with the talk, team sheets and cards to draw.', 'price' => '$9.99', 'page' => '/youth/unfair-scoreboard/'],
  'esp-big-nights' => ['name' => 'Five Big Nights: all five youth kits with one plan for the year', 'line' => 'The Night Watch, The Unfair Scoreboard, The Night Everyone Left, Beyond Measure and Before the Water Returns, with your dates, what to do and when, and an invitation for each night.', 'price' => '$34.99', 'page' => '/youth/big-nights/#kit'],
  'esp-youth-nights' => ['name' => 'Three Youth Nights', 'line' => 'Now five youth nights together.', 'price' => '$22.99', 'page' => '/youth/big-nights/#kit', 'paused' => true],
  'esp-two-nights' => ['name' => 'Two Youth Nights', 'line' => 'Now five youth nights together.', 'price' => '$19.99', 'page' => '/youth/big-nights/#kit', 'paused' => true],
  // An evening for Holy Week (Jan 1, 2027, atlas-products esp-everyone-left): a screen and three PDFs, sold the same way. And the same week for two
  // groups of one church, this evening and the paper scene below, for less than one by one (names and prices: every-stone-speaks build/everyone-left.php).
  'esp-everyone-left' => ['name' => 'The Night Everyone Left: a Good Friday evening for a youth group', 'line' => 'A supper where everybody has a small lamp and is one of the people who were there: the screen for your TV, a card for each person, the reading, and a leader’s guide with the talk.', 'price' => '$9.99', 'page' => '/youth/good-friday/'],
  'esp-easter-week' => ['name' => 'Easter Week: The Night Everyone Left and Eight Days in Jerusalem', 'line' => 'The evening for your youth group and the paper scene for the kids, for the same Holy Week.', 'price' => '$14.99', 'page' => '/youth/good-friday/#kit'],
  // A lock-in around one lamp (Jan 1, 2027, atlas-products esp-night-watch): a screen and three PDFs, sold the same way. And the same night with the
  // escape night in its free hours, for less than one by one (names and prices: every-stone-speaks build/night-watch.php).
  'esp-night-watch' => ['name' => 'The Night Watch: a lock-in for a youth group', 'line' => 'One lamp stays on until the sun comes up, and two people at a time sit with it: the screen for your TV, a book with 44 turns, signs and cards, and a leader’s guide with every talk.', 'price' => '$14.99', 'page' => '/youth/night-watch/'],
  'esp-lock-in' => ['name' => 'A Whole Lock-In: The Night Watch and Before the Water Returns', 'line' => 'The lock-in around one lamp, and the escape night for its free hours before midnight.', 'price' => '$22.99', 'page' => '/youth/night-watch/#kit'],
  // The paper scene for Holy Week (Dec 31, 2026, atlas-products esp-easter-scene): four PDFs. Its name and price stand in every-stone-speaks
  // build/easter-scene.php. Not on Etsy, not in the membership and in no pack.
  'esp-easter-scene' => ['name' => 'Eight Days in Jerusalem: a paper scene for Holy Week', 'line' => 'A paper scene of Jerusalem to build one piece a day, from Palm Sunday to Easter morning: 15 sheets in color and in black lines, and the guide.', 'price' => '$9.99', 'page' => '/easter/paper-scene/'],
  // Five days of digging for a small church (Jan 1, 2027, atlas-products esp-dig-week): five PDFs. Its name and price stand in every-stone-speaks
  // build/dig-week.php. Not on Etsy, not in the membership and in no pack.
  'esp-dig-week' => ['name' => 'Dig Week: an archaeology VBS for a small church', 'line' => 'Five days of digging in the sand for 6 to 36 children: the leader’s guide, everything to bury, the long scroll, your room and the notebook.', 'price' => '$39.00', 'page' => '/dig-week/'],
];
// Google Search Console verification code (meta tag on the home page). Empty: the domain is verified as a Domain
// property by a TXT record in Cloudflare's DNS, which needs no tag.
const GOOGLE_VERIFY = '';
// Pinterest's code for claiming the site (a meta tag on the home page), from the Pinterest business account's
// Settings > Link to Pinterest > Websites. Claiming credits the site's pins to that account and turns on its analytics.
const PINTEREST_VERIFY = '9b19873d3a12602c933062df973abefb';
// IndexNow (Nov 20, 2026): tells Bing and the other IndexNow engines about new or changed pages
// (tools/indexnow.php). The build serves it as /<key>.txt, which IndexNow reads to check the key. Never remove it.
const INDEXNOW_KEY = '50f700b5729e2bd2316af3033d4e9606';
const LASTMOD   = '2026-10-29';

// The Life RPG game's six pets (tools/copy-pets.sh), in its order: the passport pet (/play/passport/) and the
// Life RPG page. The names are the game's; public/js/site.js has the same list.
const PETS = ['dog' => 'Puppy', 'cat' => 'Kitten', 'lamb' => 'Lamb', 'horse' => 'Pony', 'robodog' => 'Robo pup', 'fox' => 'Desert fox'];

<?php
// Pinterest pins for what the two shops sell (Dec 31, 2026): 1000 x 1500, made from the products' own pictures.
//   php tools/shop-pins.php          draws the missing pictures and puts the pins into pinterest/pins-extra.json
//   php tools/shop-pins.php --redo   draws all of them again
// Each pin has an 'on' day: tools/pin-queue.php gives it a place from that day on, one of them a day at most, so the shop never fills the
// board. 'own' keeps tools/make-pins.php from drawing over the picture. Say "free" only for what is free, and use the facts of the product's page.
// The boards are on the account already (atlas-products etsy-pins/pins.php made them); the names must match to the letter.
chdir(__DIR__ . '/..');
const ESS = '../every-stone-speaks/public/assets/';
const SHOP = 'public/assets/shop/';
const LOOK = [
  'atlas' => ['The Atlas of Cities', '#142039', '#8a5c0b', '#c99a2e', '#fbefd2', '"Palatino Linotype", Palatino, Georgia, serif', 'public/assets/brand/atlas-emblem-200.webp', 'https://atlasofcities.org'],
  'ess' => ['Every Stone Speaks', '#22344f', '#7d590c', '#b5852a', '#f5e9cc', 'Georgia, serif', ESS . 'logo/logo-240.webp', 'https://everystonespeaks.com'],
];
$PDF = ['Printable PDF', 'Instant download'];
$FREE = ['Free to print', 'US Letter and A4'];
$PINS = [
  'shop-surprise-cards' => ['atlas', '2027-01-11', 'Free printable', '12 surprises for a finished city', 'The river rises. The bridge is closed. What will your students change?', SHOP . 'city-unit-surprise.webp', 600, [], $FREE, '',
    'City Design Project for Kids: 12 Free Surprise Cards', '/teachers/city-builder-challenges/', 'Free Lessons for Teachers and Homeschool',
    'Your students finished their cities. Now the river rises, or a singer is coming and thousands want to hear her. Everyone draws a card and changes their city until it can handle it. One free page to print and cut apart, for cities on paper or in the free City Builder. Grades 3 to 8.'],
  'shop-city-night' => ['atlas', '2027-01-13', 'Social studies unit', 'End your city unit with a City Night', 'Every student is the mayor of a city. The families ask the questions.', SHOP . 'city-unit-night.webp', 980, ['Invitations', 'Mayor badges', 'Question cards'], $PDF, '',
    'City Night: End a Communities Unit With the Families', '/city-unit/', 'Homeschool and Classroom Printables',
    'Half of the class stands by their cities, each with a mayor\'s badge. The families take a question card and walk from city to city. It is the last lesson of The City Unit: ten lessons on how cities work, with everything to print and an atlas of the cities your own students built. Grades 3 to 8.'],
  'shop-ten-lessons' => ['atlas', '2027-01-16', 'Communities unit', 'Ten lessons on how cities work', 'First your class sees how seven cities work. Then every student builds one.', SHOP . 'city-unit-fan.webp', 1000, ['Grades 3 to 8', '45 minutes each', 'Everything to print'], $PDF, '',
    'How Cities Work: Ten Social Studies Lessons, Ready to Teach', '/city-unit/', 'Homeschool and Classroom Printables',
    'What does every city need? Teams learn one world each, from Ancient Egypt to a town on Mars, and match the buildings that do the same job. Then every student plans a city on paper, builds it on the screen and changes it when a surprise comes. Fact cards, word wall, bingo, posters and a kit for a class atlas are in it. Grades 3 to 8.'],
  'shop-class-atlas' => ['atlas', '2027-01-19', 'Made from your own class', 'An atlas of the cities your students built', 'Every student has a page in it', SHOP . 'class-atlas-fan.webp', 1000, ['Class book', 'Wall map', 'An award for everyone'], $PDF, '',
    'Class Book Idea: An Atlas of the Cities Your Students Built', '/class-atlas/', 'Homeschool and Classroom Printables',
    'Students build a city in the free City Builder, with no accounts. You paste their links once, and the Class Atlas Kit prints an atlas with a page for each of them, a map for the wall, an award for everyone and worksheets about their own cities. Good for open house and the last weeks of school.'],
  'shop-ten-years' => ['atlas', '2027-01-20', 'Urban planning game', 'Ten years go by in your students\' cities', 'A flood, a fire, a fair: the big screen checks every map.', SHOP . 'ten-years-fan.webp', 1000, ['Four lessons', 'Halftime repairs', 'A class newspaper'], $PDF, '',
    'Urban Planning Game for a Class: Ten Years in Their Own Cities', '/ten-years-later/', 'Homeschool and Classroom Printables',
    'Students build a city in the free City Builder. Then ten years go by on the big screen: a dry summer, a flood, a fire at night, new families, a fair. Each year is checked on every student\'s own map. At halftime they may change three squares. One year is free to play on the page.'],
  'shop-river-rises' => ['atlas', '2027-02-08', 'Free to play', 'The river rises. Which homes get wet?', 'Play it with a city your students built, on the big screen.', 'public/assets/ten-years/river.webp', 940, [], ['Free on the screen', 'No accounts'], '',
    'Free Flood Lesson: Check the Cities Your Students Built', '/ten-years-later/#try', 'Homeschool and Classroom Printables',
    'It has rained for two weeks, and the water comes over the bank. Students guess how many cities stay dry. Then the map shows every home that stands beside the water. Free in the browser with the example class or your own, and a true story from the Netherlands at the end.'],
  'shop-founders-kit' => ['atlas', '2027-01-22', 'For kids who love to build', 'Your child\'s city, on the front page', 'They build it for free. You print its newspaper, map, money and more.', SHOP . 'founders-kit-fan.webp', 950, ['Ten things to print', 'Works for every city you build'], $PDF, '',
    'Print the City Your Child Built: Newspaper, Map, Money and More', '/founders-kit/', 'Printable Games for Kids',
    'Your child builds a city in the free City Builder. The City Founder\'s Kit makes ten things to print from it: a newspaper, a paper model, play money, a map, postcards and more. You pay once, and it works for every city your family builds.'],
  'shop-treasure-hunt' => ['atlas', '2027-01-15', 'Birthday party at home', 'A treasure hunt in your own house', 'You type the hiding places. The kit turns them into clues.', SHOP . 'treasure-hunt-fan.webp', 980, ['Picture signs', 'A secret letter', 'A castle', 'A mirror'], $PDF, '',
    'Birthday Treasure Hunt for Kids: Clues Made From Your Own House', '/treasure-hunt/', 'Printable Games for Kids',
    'Under the couch, behind the curtain, in the laundry basket: type your own hiding places, and every clue leads to one of them. Children read Egyptian picture signs, a secret Roman letter, a castle with one way through and a lake in a mirror. They also find pieces of a picture, and the whole picture tells where the treasure is. The first clue prints free.'],
  'shop-hunt-signs' => ['atlas', '2027-02-05', 'Free to try', 'Hide a message in Egyptian picture signs', 'Type a place in your house and print the page', 'public/assets/treasure-hunt/sample/egypt.webp', 640, [], ['First clue free', 'No sign-up'], '',
    'Hieroglyphics Treasure Hunt Clue for Kids: Print One Free', '/treasure-hunt/#kit', 'Printable Games for Kids',
    'Type a hiding place, such as under the couch, and the page writes it in Egyptian picture signs with a key for your child. Print it free and hide something there. It is the first clue of a whole treasure hunt through seven worlds, for a birthday or a rainy Saturday.'],
  'shop-city-detective' => ['atlas', '2027-01-27', 'For a rainy afternoon', 'A mystery in the city your child built', 'Read the cards, follow the map and find the basket.', SHOP . 'city-detective-fan.webp', 980, ['Three levels', 'Your own names on the cards', 'A badge for everyone'], $PDF, '',
    'Detective Game for Kids, Set in the City They Built', '/city-detective/', 'Printable Games for Kids',
    'The giant soap is missing, or the honey, or the baker\'s kitten. Four helpers carried baskets through the city this morning, and one of them has it without knowing. Your family reads the helper cards, follows their ways on the map and crosses out names until one is left. It plays in your child\'s own city from the free City Builder, with your own names on the cards.'],
  'shop-city-mail' => ['atlas', '2027-02-18', 'Mail for your child', 'Letters from the city your child built', 'Your child writes back, and the next letter knows it.', SHOP . 'city-mail-fan.webp', 980, ['Six letters', 'Envelopes to fold', 'Letter 1 free'], $PDF, '',
    'Letters for Kids to Print: Pen Pals From the City They Built', '/city-mail/', 'Printable Games for Kids',
    'Your child builds a city in the free City Builder, and the people who live there write back. They ask for a street name, hide something under a flat stone, and argue about an empty square until the builder decides. Each letter has an envelope to fold and a card to fill in, and the next letter uses the answers. The first letter prints free.'],
  'shop-free-case' => ['atlas', '2027-02-12', 'Free to play', 'Who has the wrong basket?', 'Follow four helpers through the city and read the clues.', 'public/assets/city-detective/game.webp', 900, [], ['Free on the screen', 'No sign-up'], '',
    'Free Logic Game for Kids: Solve a Small City Mystery', '/play/city-detective/', 'Printable Games for Kids',
    'Something is missing in the city, and nobody took it. Four helpers carried the same baskets with a blue cloth. Children find each stop on the map, read three clues and work out who has the basket. Free in the browser, with map squares, north and south, and a little logic.'],
  'shop-egypt-market' => ['atlas', '2027-02-01', 'Ancient Egypt lesson', 'A whole class trades without money', 'First most swaps fail. Then a price list goes up.', SHOP . 'egypt-market-fan.webp', 980, ['4 to 35 players', 'Two lessons', '32 houses to cut out'], $PDF, '',
    'Ancient Egypt Trading Game for the Classroom: Barter Without Coins', '/egypt-market/', 'Homeschool and Classroom Printables',
    'Every student is a house in an Egyptian village, and nobody has coins. On the first morning most swaps fail. Then a price list in deben of copper goes up, and the same goods find their way to almost every house. At the end the class buys an ox for 120 deben and reads the receipt of an ox that was really sold like this. Grades 3 to 7, for a class or a homeschool co-op.'],
  'shop-egypt-prices' => ['atlas', '2027-01-21', 'Free printable', 'What did things cost in ancient Egypt?', 'Sandals for 2 deben, a goat for 3, a pig for 5', SHOP . 'egypt-market-prices.webp', 620, [], $FREE, '',
    'Ancient Egypt Prices: Free Price List for Your Classroom Wall', '/teachers/ancient-egypt-prices/', 'Free Lessons for Teachers and Homeschool',
    'Egyptians had no coins. They said what things were worth in deben, a weight of copper. Print a free price list with 13 pictures, read two real receipts that are more than 3,000 years old, and let four students try to swap bread, sandals, fish and water jars. Grades 3 to 8.'],
  'shop-escape-night' => ['ess', '2027-01-25', 'Youth group night', 'The river has stopped. Get your team across.', 'A Bible escape room from Joshua 3 and 4, for the whole group', ESS . 'escape/hero-1440.webp', 940, ['2 to 12 teams', '45 minutes', '12 puzzles'], $PDF, '',
    'Bible Escape Room for a Youth Group: Joshua Crosses the Jordan', '/youth/escape-night/', 'Sunday School Printables',
    'The Jordan is in flood, and your group has to get across. God stops the water. Now every team has twelve puzzles from Joshua 3 and 4 to solve before the river comes back. You print the puzzles, and the river runs on your TV. 2 to 12 teams, 45 minutes. One puzzle is free to try.'],
  'shop-beyond-measure' => ['ess', '2027-01-29', 'Bible game for your TV', 'How tall was Goliath? Your TV shows you.', 'Every team writes down a number. Then the screen measures it.', ESS . 'measure/hero-1440.webp', 940, ['27 questions', '2 to 8 teams', 'Ready in two minutes'], ['Plays in a browser', 'Instant download'], '',
    'Bible Game for Youth Group: Guess the Number, the TV Measures It', '/youth/beyond-measure/', 'Sunday School Printables',
    'How tall was Goliath? How many pigs ran into the lake? Every team writes down one number, and then the TV measures it. Nobody has to know the Bible to play. 27 questions for 2 to 8 teams, with sound, points and a clock. Try the Goliath question free.'],
  'shop-unfair-scoreboard' => ['ess', '2027-01-18', 'Youth group night', 'This scoreboard cheats. On purpose.', 'Twelve games out of one Bible chapter, and then the talk', ESS . 'unfair/hero-1440.webp', 940, ['2 to 8 teams', '60 to 90 minutes', 'Talk written out'], ['Plays in a browser', 'Instant download'], '',
    '1 Corinthians 13 Youth Group Night With a Scoreboard That Cheats', '/youth/unfair-scoreboard/', 'Sunday School Printables',
    'Twelve short games for a youth group, and a scoreboard on your TV that takes points away for too much smiling. Every team writes down what was not fair. At the end all of them find out where the games came from: 1 Corinthians 13. The talk is written out. Play a minute of it free.'],
  'shop-valentines-night' => ['ess', '2027-01-11', 'Free for your youth group', 'A Valentine’s night where nobody needs a date', 'Four games with paper, a lesson and four sheets to print', '../every-stone-speaks/art/valentines.webp', 790, ['Four games', 'A lesson', 'Four sheets to print'], $FREE, '',
    'Valentine’s Day Youth Group Ideas: Games and a Lesson on Love', '/youth/valentines/', 'Sunday School Printables',
    'A Valentine’s night for a whole youth group, and nobody needs a date. Tear paper hearts to make teams, sell a stapler as the perfect gift, act out 1 Corinthians 13 without the love, and put your own name where it says love. Games, lesson and four sheets to print, all free.'],
  'shop-night-watch' => ['ess', '2027-01-29', 'Lock-in for a youth group', 'One lamp, and it is never alone', 'Two people at a time sit with it until the sun comes up', ESS . 'watch/hero-1440.webp', 940, ['6 people or more', 'Eight stories', 'Talks written out'], ['For your TV', 'Instant download'], '',
    'Church Lock-In for a Youth Group: The Night Watch', '/youth/night-watch/', 'Sunday School Printables',
    'At 9 PM you turn on a lamp and promise that it will not be alone until the sun comes up. Two people sit with it, then the next two come. Gideon comes at ten, Paul and Silas at midnight, and the boat on the lake at three. With a screen for your TV that makes the list, a book for the lamp, six games and every talk written out. Move through the night on the page and see it.'],
  'shop-big-nights' => ['ess', '2027-02-08', 'For a youth group', 'Five big nights for your whole year', 'A lock-in, Valentine’s week, Holy Week, September and October', ESS . 'nights/hero-1440.webp', 940, ['Five dates', 'What to do and when', 'Five invitations'], ['For your TV', 'Instant download'], '',
    'Youth Group Calendar Ideas: Five Big Nights for the Whole Year', '/youth/big-nights/', 'Sunday School Printables',
    'Five evenings for a youth group, each at its own time of the year: a lock-in around one lamp in winter, a scoreboard that cheats near Valentine’s Day, a supper in Holy Week, a measuring game in September and an escape night in October. Every one has a screen for your TV and a talk that is written out. Choose the day you meet, and the page shows your five dates.'],
  'shop-invitation-maker' => ['ess', '2027-01-21', 'Free for your youth group', 'Make the invitation in two minutes', 'Type in what, when and where. Send it, or print four on a page.', ESS . 'nights/maker-960.webp', 825, ['A picture for phones', 'Four on a page', 'A text to send'], ['Free', 'No sign-up'], '',
    'Free Youth Group Invitation Maker: Game Night, Bonfire, Movie Night', '/youth/invitation/', 'Sunday School Printables',
    'Type in what you are doing, when and where, and pick one of four pictures. You get an invitation for phones, four on a page to print and hand out, and a text to send. For a game night, a movie night, pizza, a bonfire, worship or the first night back. It is free, and nothing you type leaves your computer.'],
  'shop-night-watches' => ['ess', '2027-02-03', 'Free Bible chart', 'What time is the fourth watch of the night?', 'The watches of the night, and what happened at each hour', ESS . 'watch/lake-960.webp', 940, ['First watch', 'Second', 'Third', 'Fourth'], ['Free to print', 'One page'], '',
    'Night Watches in the Bible: a Free Chart of the Four Watches', '/night-watches/', 'Sunday School Printables',
    'The fourth watch is about 3 to 6 in the morning. That is when Jesus walked on the lake. This free chart shows the four watches in the time of Jesus and the three in older times, with twelve things that happened at night: Gideon, Paul and Silas, Peter and the rooster, Jacob at the river. Move through the night on the page, or print the chart.'],
  'shop-good-friday' => ['ess', '2027-02-10', 'Good Friday for a youth group', 'Everybody gets a lamp and a name', 'You are Peter, or Thomas, or Joanna. And when they leave Him, you turn off your own lamp.', ESS . 'everyone/hero-1440.webp', 940, ['6 people or more', 'About 90 minutes', 'Talk written out'], ['For your TV', 'Instant download'], '',
    'Good Friday Youth Group Night: The Night Everyone Left', '/youth/good-friday/', 'Sunday School Printables',
    'A Good Friday evening for a youth group. Everybody gets a small battery lamp and a card with the name of somebody who was there. You eat supper together and read that night from the Bible, and when your person leaves Jesus, you turn off your lamp. With a screen for your TV, cards for 23 people and a talk that is written out. Sit at the table as Andrew and try it free.'],
  'shop-easter-lesson' => ['ess', '2027-02-17', 'Free Easter lesson for teens', 'Why was the tomb empty?', 'Six teams test six explanations against three clues', ESS . 'everyone/grave-960.webp', 825, ['Six cards', 'A chart', 'The talk'], $FREE, '',
    'Easter Youth Group Lesson: Why Was the Tomb Empty?', '/youth/easter/', 'Sunday School Printables',
    'A free Easter lesson for a youth group. It starts with an empty doughnut box. Then six teams take six explanations for the empty tomb, read what the Bible says and test each one against three clues. At the end you read what the people said who were there. Cards, a chart, the talk and a week of readings to print.'],
  'shop-empty-tomb' => ['ess', '2027-02-08', 'Free Easter printable', 'A paper tomb with a stone that rolls', 'Two pages to print, cut and fold', ESS . 'scene/free-960.webp', 960, [], $FREE, 'Computer picture, made from the sheets you print',
    'Empty Tomb Craft for Kids: Free Printable With a Stone That Rolls', '/easter/paper-scene/#tomb', 'Christian Easter Activities for Kids',
    'Print two pages, cut and fold, and the stone rolls away from the tomb on Easter morning. Free in US Letter and A4, with no sign-up. For Sunday school, a children\'s church lesson or the table at home.'],
  'shop-engineers-week' => ['atlas', '2027-01-12', 'Engineers Week, February 21 to 27', 'How many pennies can one sheet of paper hold?', 'Five days of building, and on day 5 another team inspects your work', 'public/assets/eweek/bridge.svg', 900, ['Grades 3 to 8', 'Paper, books, pennies'], $FREE, '',
    'Engineers Week Activities: a Free 5-Day Plan for Grades 3 to 8', '/teachers/engineers-week-activities/', 'Free Lessons for Teachers and Homeschool',
    'Day 1 is one sheet of paper, two piles of books and a lot of pennies. Then an aqueduct, clean water and a city in a storm. On day 5 the teams swap seats: they look for the place that would break first, and then they sign it or send it back. A free plan for Engineers Week with a log to print.'],
  'shop-paper-bridge' => ['atlas', '2027-02-01', 'STEM in one class period', 'Same paper, three bridges', 'Flat, edges up or folded like a fan: test it, change one thing, test it again', 'public/assets/eweek/three.svg', 940, [], $FREE, '',
    'Paper Bridge STEM Challenge: How Many Pennies Will It Hold?', '/teachers/engineers-week-activities/#bridge', 'Free Lessons for Teachers and Homeschool',
    'Give every team one sheet of paper and a gap of 8 inches between two piles of books. No tape. Count the pennies, change one thing, and count again. The free page shows three ways to fold it and has a log sheet for both numbers. Good for Engineers Week or any day you need a quick STEM challenge.'],
  'shop-dig-week' => ['ess', '2027-01-14', 'VBS for a small church', 'Five days in the sand, and then an empty box', 'Children dig up a jar, a king’s name and a message. On day 5 you open Luke 24.', ESS . 'dig/hero-1440.webp', 940, ['6 to 36 children', 'Sand and flower pots', 'No stage show'], $PDF, 'Computer picture, made from the pieces you print',
    'Archaeology VBS for a Small Church: Five Days of Digging in the Sand', '/dig-week/', 'Sunday School Printables',
    'For four days your children dig up things that people really found: a jar with a scroll, a stone with a king\'s name, half of a message. Every day they ask who the King is. On the fifth day they dig the whole box and find nothing. Then you open Luke 24. For 6 to 36 children, with the guide and everything to print.'],
  'shop-old-letters' => ['ess', '2027-01-18', 'Free for kids', 'Can you read this stone?', 'Write your own name in the letters Israel used when Isaiah lived', ESS . 'dig/dig-960.webp', 940, [], ['Free to use', 'And to print'], 'Hint: start on the right',
    'Write Your Name in Old Hebrew Letters: Free Activity for Kids', '/old-letters/', 'Sunday School Printables',
    'Type your name and see it in the letters people in Israel used when Isaiah lived. It goes from right to left. Then print it with all 22 letters: one is an ox, one is an eye, one is a door. Free, with no sign-up. Good for a lesson on King David, Isaiah or the Dead Sea Scrolls.'],
  'shop-long-scroll' => ['ess', '2027-02-03', 'Free printable', 'Your church writes a scroll 24 feet long', '54 columns of Isaiah. Each person writes one.', ESS . 'dig/kit-free-960.webp', 960, [], $FREE, '',
    'Dead Sea Scrolls Activity: Write a 24 Foot Isaiah Scroll Together', '/dig-week/#scroll', 'Sunday School Printables',
    'The oldest copy of the whole book of Isaiah has 54 columns. Here are 54 short pieces of Isaiah and the empty sheets. Each person in your church writes one column, and then you roll it out through the hall. 35 free pages with a plan for an hour and the story of the jar. No sign-up.'],
  'shop-stone-at-the-door' => ['ess', '2027-02-22', 'VBS idea', 'They walked over it all week', 'On day 4 they turn the stone over and read whose name is on it', ESS . 'dig/day-4-960.webp', 940, ['Ready to print', '30 inches wide'], $PDF, 'Computer picture, made from the pieces you print',
    'VBS Idea: The Stone at the Door With Pilate\'s Name on It', '/dig-week/', 'Sunday School Printables',
    'You lay a big stone at the door with the writing down, and nobody says a word about it. On day 4 the children dig up twelve letters and don\'t know where they belong. Then somebody looks at the floor. The real stone was found in 1961 in the stairs of an old theater. One day of Dig Week, a VBS for a small church.'],
  'shop-holy-week-scene' => ['ess', '2027-02-15', 'Holy Week with kids', 'Build Jerusalem, one day at a time', 'From the donkey at the gate to the stone that rolls away', ESS . 'scene/hero-1440.webp', 960, ['8 days', '15 sheets', 'In color or to color in'], $PDF, 'Computer picture, made from the sheets you print',
    'Holy Week for Kids: A Paper Jerusalem You Build Day by Day', '/easter/paper-scene/', 'Christian Easter Activities for Kids',
    'You build the city on your table, one piece a day. The donkey comes through the gate on Palm Sunday, the curtain tears on Good Friday, and on Easter morning the stone rolls away. A class can build all of it in one lesson. The empty tomb is free to try.'],
  'shop-curtain-tears' => ['ess', '2027-03-01', 'Good Friday with kids', 'On Friday the curtain tears', 'A paper temple, and a moment they will remember', ESS . 'scene/tear-960.webp', 960, [], $PDF, 'Computer picture, made from the sheets you print',
    'Good Friday for Kids: The Temple Curtain Tears in This Paper Scene', '/easter/paper-scene/', 'Christian Easter Activities for Kids',
    '"At that moment the veil of the temple was torn in two from top to bottom." (Matthew 27:51, BSB) In this paper scene of Jerusalem the children tear the curtain themselves, and there is a light behind it. One piece a day, from Palm Sunday to Easter morning.'],
];
$redo = in_array('--redo', $argv, true);
$dir = str_replace('\\', '/', sys_get_temp_dir()) . '/shop-pins';
@mkdir($dir);
$src = fn($p) => 'file:///' . str_replace(['\\', ' '], ['/', '%20'], realpath($p) ?: exit("$p is missing\n"));
$h = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$jobs = $rows = [];
foreach ($PINS as $file => [$site, $on, $kicker, $big, $sub, $pic, $w, $chips, $tags, $note, $title, $link, $board, $desc]) {
  if (strlen($title) > 100 || strlen($desc) > 500) exit("$file: the title or the description is too long for Pinterest\n");
  if (preg_match('/imagin|crystal|[\x{2013}\x{2014}]/ui', $title . $desc . $big . $sub)) exit("$file: a word we do not use\n");
  [$name, $ink, $accent, $mark, $bg, $serif, $logo, $home] = LOOK[$site];
  $rows[] = ['file' => $file, 'own' => true, 'on' => $on, 'title' => $title, 'desc' => $desc, 'link' => $home . $link, 'board' => $board];
  if (!$redo && is_file("public/assets/pins/$file.jpg")) continue;
  $size = strlen($big) > 36 ? 76 : (strlen($big) > 28 ? 84 : 92);
  file_put_contents("$dir/$file.html", "<!doctype html><meta charset=\"utf-8\"><style>*{box-sizing:border-box}body{margin:0;width:1000px;height:1500px;display:flex;flex-direction:column;font-family:'Segoe UI',sans-serif;color:$ink;background:radial-gradient(ellipse 85% 62% at 50% 58%,#fff 0,$bg 80%)}"
    . ".top{padding:62px 60px 0;text-align:center}.k{display:inline-flex;align-items:center;gap:16px;margin:0 0 20px;font:700 27px/1 'Segoe UI',sans-serif;letter-spacing:.13em;text-transform:uppercase;color:$accent}.k:before,.k:after{content:'';width:40px;height:3px;background:$mark}"
    . "h1{margin:0 0 18px;font:700 {$size}px/1.06 $serif;letter-spacing:-.01em;text-wrap:balance}.sub{margin:0;font-size:36px;line-height:1.32;color:#414a5b;text-wrap:balance}"
    . ".art{flex:1;min-height:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:30px;padding:20px 0}.art img{display:block;width:{$w}px;max-height:780px;object-fit:contain}.art img.sheet{width:auto;height:780px;background:#fff;box-shadow:0 18px 40px rgba(20,32,57,.26)}.art img.photo{border-radius:18px;box-shadow:0 14px 34px rgba(20,32,57,.28)}"
    . ".note{margin:-14px 0 0;font-size:25px;color:#565e6c}ul{display:flex;flex-wrap:wrap;justify-content:center;gap:14px;margin:0;padding:0 30px;list-style:none}li{padding:12px 24px;border-radius:999px;background:#fff;border:3px solid $mark;font-weight:600;font-size:29px;line-height:1.2;white-space:nowrap}"
    . ".foot{height:150px;display:flex;align-items:center;gap:22px;padding:0 56px 0 46px;background:$ink;color:#fff}.foot img{height:96px;width:96px;object-fit:contain}.name{font:700 40px/1.05 $serif}.tags{margin-left:auto;text-align:right;font-weight:600;font-size:28px;line-height:1.35;color:#f3dfae}</style>"
    . "<div class=\"top\"><p class=\"k\">{$h($kicker)}</p><h1>{$h($big)}</h1><p class=\"sub\">{$h($sub)}</p></div>"
    . '<div class="art"><img class="' . ($w < 700 ? 'sheet' : (str_starts_with($pic, ESS) ? 'photo' : 'fan')) . "\" src=\"{$src($pic)}\" alt=\"\">" . ($note ? "<p class=\"note\">{$h($note)}</p>" : '') . ($chips ? '<ul><li>' . implode('</li><li>', array_map($h, $chips)) . '</li></ul>' : '') . '</div>'
    . "<div class=\"foot\"><img src=\"{$src($logo)}\" alt=\"\"><span class=\"name\">{$h($name)}</span><span class=\"tags\">" . implode('<br>', array_map($h, $tags)) . '</span></div>');
  $jobs[] = ['name' => $file, 'path' => "/$file.html", 'w' => 1000, 'h' => 1500, 'dpr' => 1, 'steps' => [['wait' => 400], ['js' => '[document.documentElement.scrollHeight,document.querySelector(".art").scrollHeight-document.querySelector(".art").clientHeight].join()', 'label' => 'height, too much'], ['shot' => "$file.png"]]];
}
if ($jobs) {
  file_put_contents("$dir/steps.json", json_encode(['base' => "file:///$dir", 'jobs' => $jobs], JSON_UNESCAPED_SLASHES));
  passthru('node tools/browser.mjs ' . escapeshellarg("$dir/steps.json"), $code);
  if ($code) exit("the pictures were not made\n");
  foreach ($jobs as $j) { exec('ffmpeg -nostdin -loglevel error -y -i ' . escapeshellarg("$dir/{$j['name']}.png") . ' -q:v 4 ' . escapeshellarg("public/assets/pins/{$j['name']}.jpg"), $o, $code); if ($code) exit("{$j['name']}.jpg was not made\n"); }
}
$file = 'pinterest/pins-extra.json';
$extra = array_values(array_filter(json_decode(file_get_contents($file), true), fn($p) => !str_starts_with($p['file'], 'shop-')));
file_put_contents($file, json_encode(array_merge($extra, $rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
echo count($rows) . ' shop pins in ' . $file . ', ' . count($jobs) . " pictures made\n";

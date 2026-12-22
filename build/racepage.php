<?php
// The chariot race, /play/chariot-race/: one to four people drive on one screen. The drawings are in race.php, the game in
// public/js/race.js, the look in public/css/race.css.

// After every race, one of these. The first one comes after the first shipwreck.
$raceFacts = [
  'Romans had a word for a crash: naufragium. It means shipwreck.',
  'A race in Rome was seven laps, and it took about eight or nine minutes.',
  'Up to 12 chariots raced at once, three from each team.',
  'Drivers tied the reins around their waists. They carried a knife to cut themselves free.',
  'Diocles raced for 24 years. He won 1,462 of his 4,257 races.',
  'The winner got a palm branch, a wreath and prize money.',
  'On a big day in Rome there were 24 races.',
  'The inside lane is the shortest, but its turns are the tightest. Roman drivers knew it too.',
];
$raceData = json_encode([
  'boards' => array_map(fn($B) => ['w' => $B['w'], 'h' => $B['h'], 'x' => $B['x'], 'y' => $B['y'], 'L' => $B['L']], RACE_BOARDS),
  'lanes' => RACE_LANES, 'finish' => RACE_FINISH,
  'teams' => array_map(fn($t) => $t[0], RACE_TEAMS), 'colors' => array_map(fn($t) => [$t[1], $t[2]], RACE_TEAMS),
  'facts' => $raceFacts,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$teamsH = $rankH = $padsH = '';
foreach (RACE_TEAMS as $t => [$name]) {
  $teamsH .= '<li><button type="button" class="rc-team t-' . $t . '" data-team="' . $t . '" aria-pressed="' . ($t === 'red' ? 'true' : 'false') . '">' . race_team_pic($t) . '<span>' . $name . '</span><kbd hidden></kbd></button></li>';
  $rankH .= '<li data-team="' . $t . '" class="t-' . $t . '"><b></b><span>' . $name . '</span></li>';
  $padsH .= '<button type="button" class="rc-pad t-' . $t . '" data-team="' . $t . '" tabindex="-1" aria-label="' . $name . '" hidden><kbd></kbd></button>';
}
$walls = '';
foreach (RACE_BOARDS as $b => $B) $walls .= '<svg class="rc-wall rc-' . $b . '" viewBox="0 0 ' . $B['w'] . ' ' . $B['h'] . '" aria-hidden="true">' . race_doors($b) . race_wall($b) . '</svg>';
$wreath = race_wreath();
$soundB = '<button type="button" class="chip rc-sound" data-sound aria-pressed="false"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M3 9v6h4l5 4V5L7 9z"/><path class="rc-waves" d="M15 9.2q2 2.8 0 5.6M17.6 6.8q3.8 5.2 0 10.4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span>Sound</span></button>';

// More from Ancient Rome: four cards.
$romePic = fn($s) => '<span class="pa pa-place" aria-hidden="true">' . img('roman', $s, '', '(min-width: 900px) 200px, 40vw', 'loading="lazy"') . '</span>';
$raceMore = play_card('/worlds/roman/chariot/', 'Chariots', $romePic('chariot'), 'Four teams, star drivers and how a real race worked.')
  . play_card('/worlds/roman/circus/', 'The circus', $romePic('circus'), 'The biggest sports stadium of the Roman world.')
  . play_card('/worlds/roman/triumphal-arch/', 'Triumphal arch', $romePic('triumphal-arch'), 'Where winning generals rode through in a chariot.')
  . play_card('/worlds/roman/amphitheater/', 'Amphitheater', $romePic('amphitheater'), 'Where crowds came to watch gladiators.');
$raceExtras = game_extras('/play/chariot-race/', 'Hold the space bar, the mouse or your finger, and your horses run. Let go before a turn, or your chariot slides out. If the bar above it fills up, you crash. Two, three or four players can race on one screen, each with a key or a button.',
  'How a day at the races worked in Ancient Rome: four teams with their colors, twelve starting gates, a white cloth to start, and eggs and dolphins to count seven laps. You also feel why a turn needs less speed.');

page('/play/chariot-race/', [
  'title' => 'Chariot race game: drive for a team in Ancient Rome',
  'desc' => h('Race a four-horse chariot around a Roman circus. Hold to run, let go before the turn. Free game for 1 to 4 players on one screen, with no sign-up.'),
  'og' => 'chariot-race',
  'ogAlt' => 'Four chariots with four horses each race around a Roman circus, seen from above, with full stands and an obelisk in the middle.',
  'class' => 'play race-page',
  'css' => ['race'],
  'js' => ['race'],
  'body' => <<<HTML
<section class="wrap rc world-roman" data-race data-sprites="/assets/race/chariots.svg" aria-label="Chariot race">
  <div class="rc-head"><h1>Chariot race</h1><p>Hold to run. Let go before a turn.</p></div>
  <div class="rc-stage" tabindex="-1">
    <picture class="rc-ground"><source media="(max-aspect-ratio: 1/1)" srcset="/assets/race/track-tall.svg" width="440" height="700"><img src="/assets/race/track-wide.svg" width="1180" height="460" alt="A Roman circus from above: sand, full stands, twelve starting gates, and a wall in the middle with an obelisk, seven eggs and seven dolphins." fetchpriority="high"></picture>
    <canvas class="rc-marks" aria-hidden="true"></canvas>
    <canvas class="rc-run" aria-hidden="true"></canvas>
    {$walls}
    <div class="rc-hud"><span class="rc-lap"></span><ol class="rc-rank" aria-label="Places">{$rankH}</ol><span class="rc-tools">{$soundB}<button type="button" class="chip" data-back>Stop</button></span></div>
    <div class="rc-pads">{$padsH}</div>
    <p class="rc-call" aria-hidden="true"></p>
    <div class="rc-panel rc-start" hidden>
      <div class="rc-line"><div class="rc-chips" role="group" aria-label="How many players"><button type="button" class="chip" data-players="1" aria-pressed="true">1 player</button><button type="button" class="chip" data-players="2" aria-pressed="false" aria-label="2 players">2</button><button type="button" class="chip" data-players="3" aria-pressed="false" aria-label="3 players">3</button><button type="button" class="chip" data-players="4" aria-pressed="false" aria-label="4 players">4</button></div>{$soundB}</div>
      <ul class="rc-teams" aria-label="Pick your team">{$teamsH}</ul>
      <div class="rc-line"><div class="rc-chips" role="group" aria-label="How long"><button type="button" class="chip" data-laps="3" aria-pressed="true">Short: 3 laps</button><button type="button" class="chip" data-laps="7" aria-pressed="false">Real: 7 laps</button></div><button type="button" class="btn btn-big" data-go>Start the race</button></div>
      <p class="rc-how" data-one="Hold the space bar or the mouse button to run." data-many="Everybody holds their own key or button to run." data-touch-one="Hold a finger anywhere on the circus to run." data-touch-many="Everybody holds their own button to run.">Hold the space bar or the mouse button to run.</p>
    </div>
    <div class="rc-panel rc-end" hidden>
      <div class="rc-won">{$wreath}<h2 class="rc-title"></h2></div>
      <ol class="rc-order"></ol>
      <p class="rc-palms" hidden><i></i><b></b> <span></span></p>
      <p class="rc-fact"></p>
      <div class="rc-line"><button type="button" class="btn" data-again>Race again</button><button type="button" class="btn btn-quiet" data-back>Change teams</button></div>
    </div>
    <noscript><p class="rc-panel">The race needs JavaScript. You can still read how <a href="/worlds/roman/chariot/">a real race worked</a>.</p></noscript>
  </div>
  <p class="sr-only rc-say" aria-live="polite"></p>
  <script type="application/json" id="race-data">{$raceData}</script>
</section>
<section class="wrap section hub-more rc-more" aria-labelledby="more-h">
  <div class="sec-row"><h2 id="more-h">More from Ancient Rome</h2></div>
  <ul class="play-cards hub-cards">{$raceMore}</ul>
</section>
{$raceExtras}
HTML,
  'ld' => [crumbs([['Home', '/'], ['Play and create', '/play/'], ['Chariot race', '/play/chariot-race/']]),
    learning('Chariot race', 'A chariot race for one to four players in a Roman circus: four teams, starting gates, and eggs and dolphins that count the laps.', '/play/chariot-race/', [['@type' => 'Thing', 'name' => 'Chariot racing'], ['@type' => 'Thing', 'name' => 'Ancient Rome']])],
]);

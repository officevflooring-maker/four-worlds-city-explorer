<?php
// Engineers Week (/teachers/engineers-week-activities/): five days, one test a day, and a team that checks another team's work.
// The pictures in public/assets/eweek/ are drawn by a small script; 'eweek-log' is the sheet that goes with it (classroom.php).
// [name, what the class does, the number to write down, picture (src, width, height), link, link text, a second link, its text]
const EWEEK_DAYS = [
  ['A bridge', 'Put two piles of books 8 inches apart and lay one sheet of paper across. No tape, and nothing may hold it up from below. Add pennies one at a time. Take a new sheet for the second test.',
    'How many pennies it held before it fell', ['/assets/eweek/bridge.svg', 640, 456], '#bridge', 'See three bridges', '', ''],
  ['Water for the city', 'Draw a channel that runs downhill all the way from the spring. This button opens the same land for every team. The plan counts when the water reaches the city. Then look for one with less work.',
    'How many weeks of work your channel took', ['/assets/aqueduct/card-420.webp', 420, 299], '/play/aqueduct/#land=24', 'Open land 24', '/teachers/worksheets/draw-an-aqueduct/', 'On paper: use land 1'],
  ['Clean water', 'Put the machines in the right order. Practice on the river, then go on to water 2, the lake. Is the lake clean? Now do it for fewer coins.',
    'How many coins the lake cost you', ['/assets/water/card-640.webp', 640, 456], '/play/clean-water/', 'Clean the water', '/teachers/worksheets/water-treatment-steps/', 'On paper: count right steps'],
  ['A city in a storm', 'Build a city with all ten needs. Then comes the storm: the next team picks three buildings, and you take them away. Press Undo three times to get them back, add a few spares, and let the storm come again.',
    'How many of the ten needs your city still meets', ['/assets/challenges/flood-safe.webp', 360, 214], '/play/city-builder/#challenge=flood-safe', 'Build by a river', '/teachers/worksheets/plan-a-city/', 'On paper: cross out three'],
  ['Inspection day', 'Every team puts its best work of the week on the table. Another team looks for the place that would break first. They sign it, or they send it back with one fix.',
    'On the board, how many were signed at the first look', ['/assets/sheets/engineers-log.webp', 408, 528], '#inspect', 'See the 40 minutes', '/teachers/worksheets/engineers-log/', 'Print the log'],
];
function eweek_days() {
  $out = '';
  foreach (EWEEK_DAYS as $n => [$name, $what, $number, [$src, $w, $h], $href, $label, $href2, $label2]) {
    $out .= '<section class="ewd"><img src="' . $src . '" width="' . $w . '" height="' . $h . '" alt="" loading="lazy" decoding="async"><div><h3><span class="tag">Day ' . ($n + 1) . '</span> ' . h($name) . '</h3><p>' . h($what) . '</p>'
      . '<p class="ewd-no"><b>Write down:</b> ' . lcfirst(h($number)) . '.</p>'
      . '<p class="ewd-go"><a class="btn btn-sm" href="' . $href . '">' . h($label) . '</a>' . ($href2 ? ' <a class="btn btn-sm btn-quiet" href="' . $href2 . '">' . h($label2) . '</a>' : '') . '</p></div></section>';
  }
  return '<div class="ewds">' . $out . '</div>';
}
// One sheet of paper, three ways.
function eweek_bridges() {
  $out = '';
  foreach ([['flat', 'Flat', 'It hangs down in the middle as soon as you put something on it.'],
            ['edge', 'Edges up', 'Fold up an inch along both long sides. The walls make it stiff.'],
            ['zig', 'Zigzag', 'Fold it like a fan, with every fold running from one pile of books to the other.']] as [$f, $name, $text])
    $out .= '<li><img src="/assets/eweek/paper-' . $f . '.svg" width="420" height="230" alt="" loading="lazy" decoding="async"><b>' . $name . '</b><span>' . $text . '</span></li>';
  return '<ul class="ewb" id="bridge">' . $out . '</ul>';
}
// Day 5, minute by minute.
function eweek_inspection() {
  $out = '';
  foreach ([['5', 'Set up', 'Each team leaves its best work and its log on the table, then moves one table on.'],
            ['8', 'Inspect', 'Look for five minutes. Then write down what is done well, where it would break first, and whether you sign it.'],
            ['10', 'Fix', 'Everyone goes back to their own table. Teams with a fix make it. Teams with a signature get ready to show.'],
            ['5', 'Look again', 'The same inspectors come back and check the one thing they asked for.'],
            ['12', 'Show', 'Each team has two minutes: what did the inspectors find, and what did you change?']] as [$min, $name, $text])
    $out .= '<li><b>' . $min . '<small>min</small></b><span><strong>' . $name . '</strong>' . $text . '</span></li>';
  return '<ol class="ewi" id="inspect">' . $out . '</ol>';
}
// The sheet: a line for every day, and the inspection.
function eweek_sheets($nameLine) {
  $rows = '';
  foreach (['The bridge', 'The water channel', 'The clean water', 'The city in a storm'] as $n => $name)
    $rows .= '<tr><th scope="row">' . ($n + 1) . '. ' . $name . '</th><td></td><td></td><td></td></tr>';
  $box = '<span class="ewl-box"></span> ';
  return [['engineers-log', 'Engineers Week', 'Engineer\'s log and inspection sheet', 'Engineer\'s log: free printable for Engineers Week',
    'A free one-page log for Engineers Week: write down your first test, what you changed and the second test, then another team inspects your work and signs it.',
    '3-8', '5 class periods',
    '<div class="sheet-name"><span>Team: </span><span>Class: </span></div><h2>Our engineer\'s log</h2><p class="sheet-do">Test it. Change one thing. Test it again.</p>'
      . '<table class="plan-needs ewl-log"><thead><tr><th scope="col">What we built</th><th scope="col">First test: our number</th><th scope="col">The one thing we changed</th><th scope="col">Second test: our number</th></tr></thead><tbody>' . $rows . '</tbody></table>'
      . '<h3>Which change helped most, and why?</h3><div class="lines ewl-two"></div>'
      . '<div class="ewl-insp"><h2>Inspection</h2><p class="sheet-do">Another team fills in this part. Look closely, but don\'t touch.</p>'
      . '<div class="sheet-name ewl-who"><span>We inspected: </span><span>Built by: </span></div>'
      . '<h3>1. What did they do well?</h3><div class="lines"></div><h3>2. Where would it break first? How do you know?</h3><div class="lines"></div>'
      . '<p class="ewl-say">' . $box . '<b>We sign it.</b> We would use it ourselves.</p><p class="ewl-say">' . $box . '<b>We send it back.</b> Fix this one thing: <i></i></p>'
      . '<p class="ewl-say">' . $box . '<b>Second look:</b> it is fixed, and we sign it.</p>'
      . '<div class="sheet-name ewl-who"><span>Inspectors sign here: </span><span>Date: </span></div></div>', '']];
}

<?php
// ---------- Coats of arms: the drawings, the words of a herald, old shields and three printables ----------
// The maker's page is armspage.php (/play/coat-of-arms/). Browser side: public/js/arms.js, public/css/arms.css. The script
// draws with the same numbers: they are written to /data/arms.json from here.
//
// One coat of arms is a list: s shape, p pattern, a color of the field, b color of the pattern, y symbol, c color of the
// symbol, n how many and where, h symbol on the helmet (its own color is c). As one line of text, the way links have it:
// "heater-plain-az-or-lion-or-1-lion".
//
// A symbol is a line drawing (arms-symbols.json): f = what gets the color, k = its black lines, s = lines drawn with a pen,
// t = thin strings in the symbol's own color, o = 1 when f still needs its outline. The helmet, the cloth and the ribbon
// (arms-kit.json) are lists of [role, path, line width].
$ARMS_ART = json_decode(file_get_contents(__DIR__ . '/arms-symbols.json'), true);
$ARMS_KIT = json_decode(file_get_contents(__DIR__ . '/arms-kit.json'), true);
const ARMS_INK = '#24150c';

// Each color: how it looks, its name, the herald's word for it, and 1 for the two metals.
const ARMS_COLORS = [
  'or' => ['#f0b62b', 'gold', 'or', 1],
  'ar' => ['#f6f4ee', 'silver', 'argent', 1],
  'gu' => ['#b3202c', 'red', 'gules', 0],
  'az' => ['#1f4e9c', 'blue', 'azure', 0],
  've' => ['#2f7d3b', 'green', 'vert', 0],
  'pu' => ['#6f3a8a', 'purple', 'purpure', 0],
  'sa' => ['#26221f', 'black', 'sable', 0],
];
// Shields, all in a box of 400 by 480: name, outline, how much the symbols shrink towards the middle, that middle, when.
const ARMS_SHAPES = [
  'heater' => ['Knight\'s shield', 'M14 14H386V170C386 320 300 412 200 470C100 412 14 320 14 170Z', 1, [200, 226], 'From about 1230'],
  'kite' => ['Long shield', 'M200 10C292 10 356 62 356 146C356 272 272 392 200 474C128 392 44 272 44 146C44 62 108 10 200 10Z', .9, [200, 214], '1000s and 1100s'],
  'joust' => ['Jousting shield', 'M40 40C94 10 150 42 200 30C260 14 322 10 374 40C388 120 386 250 372 330C352 420 270 458 200 468C130 458 48 420 28 330C22 280 20 220 24 194C64 188 82 162 78 132C74 106 50 98 28 102C28 80 32 60 40 40Z', .92, [206, 236], '1400s'],
  'square' => ['Square shield', 'M20 20H380V300C380 410 290 466 200 466C110 466 20 410 20 300Z', 1, [200, 232], 'About 1500'],
  'diamond' => ['Lady\'s diamond', 'M200 6L394 240L200 474L6 240Z', .66, [200, 240], 'From the 1200s'],
];
const ARMS_FLAG = 'M-20 4C60 -16 130 18 200 2S340 -16 420 4V480C340 460 270 496 200 478S60 460 -20 480Z';   // the same picture on a knight's banner

// Patterns: name, group (f = two colors side by side; the others lie on the field), the herald's words, plain words, and
// what gets the second color.
$armsStripe = fn($k1, $k2) => 'M-70 ' . (-70 + $k1) . 'L470 ' . (470 + $k1) . 'V' . (470 + $k2) . 'L-70 ' . (-70 + $k2) . 'Z';
$armsChecks = $armsLozenges = '';
for ($j = 0; $j < 6; $j++) for ($i = 0; $i < 5; $i++) if (($i + $j) % 2) $armsChecks .= 'M' . $i * 80 . ' ' . $j * 80 . 'h80v80h-80z';
for ($j = 0; $j < 5; $j++) for ($i = 0; $i < 6; $i++) $armsLozenges .= 'M' . ($i * 80 - 40) . ' ' . ($j * 120) . 'l40 -60l40 60l-40 60z';
$ARMS_PATTERNS = [
  'plain' => ['Plain', 'f', '%A', '%a', ''],
  'halves' => ['Two halves', 'f', 'Per pale %A and %B', '%a and %b, side by side', 'M200-60H470V540H200Z'],
  'over' => ['Top and bottom', 'f', 'Per fess %A and %B', '%a above %b', 'M-70 226H470V540H-70Z'],
  'corner' => ['Corner to corner', 'f', 'Per bend %A and %B', '%a and %b, cut from corner to corner', 'M-70-70L470 470V540H-70Z'],
  'tent' => ['Tent', 'f', 'Per chevron %A and %B', '%a above %b, cut like a tent', 'M200 180L470 450V540H-70V450Z'],
  'quarters' => ['Quarters', 'q', 'Quarterly %A and %B', '%a and %b in four quarters', 'M200-60H470V222H200ZM-70 222H200V540H-70Z'],
  'triangles' => ['Triangles', 't', 'Per saltire %A and %B', '%a and %b in four triangles', 'M200 210L470-60V480ZM200 210L-70 480V-60Z'],
  'down' => ['Stripes down', 'f', 'Paly of six %A and %B', '%a and %b stripes from top to bottom', 'M67-60H133V540H67ZM200-60H267V540H200ZM333-60H470V540H333Z'],
  'across' => ['Stripes across', 'f', 'Barry of six %A and %B', '%a and %b stripes from side to side', 'M-70 84H470V160H-70ZM-70 236H470V312H-70ZM-70 388H470V540H-70Z'],
  'slanted' => ['Slanted stripes', 'f', 'Bendy of six %A and %B', '%a and %b stripes on a slant', $armsStripe(-262, -152) . $armsStripe(-42, 68) . $armsStripe(178, 420)],
  'checks' => ['Checks', 'f', 'Chequy %A and %B', '%a and %b checks', $armsChecks],
  'diamonds' => ['Diamonds', 'f', 'Lozengy %A and %B', '%a and %b diamonds', $armsLozenges],
  'fess' => ['Band across', 'fess', 'a fess', 'a %b band across', 'M-70 168H470V286H-70Z'],
  'pale' => ['Band down', 'pale', 'a pale', 'a %b band down the middle', 'M140-60H260V540H140Z'],
  'bend' => ['Slanted band', 'bend', 'a bend', 'a slanted %b band', $armsStripe(-76, 76)],
  'chevron' => ['Chevron', 'chevron', 'a chevron', 'a %b chevron', 'M200 132L470 402V526L200 256L-70 526V402Z'],
  'cross' => ['Cross', 'cross', 'a cross', 'a %b cross', 'M153-60H247V148H470V242H247V540H153V242H-70V148H153Z'],
  'saltire' => ['Diagonal cross', 'saltire', 'a saltire', 'a %b diagonal cross', 'M-70-10L-10-70L200 140L410-70L470-10L260 200L470 410L410 470L200 260L-10 470L-70 410L140 200Z'],
  'chief' => ['Top band', 'chief', 'a chief', 'a %b band at the top', 'M-70-60H470V142H-70Z'],
  'border' => ['Border', 'border', 'a bordure', 'a %b border', 'border'],
];
// Where the symbols go in each group: how many => [x, y, size, turn]. The letter says how: a around the band, o on it,
// u under the top band, i inside the border, d down in a row; without a letter they lie on the field.
const ARMS_PLACES = [
  'f' => ['1' => [[200, 226, 262]], '2' => [[107, 208, 182], [293, 208, 182]], '3' => [[110, 124, 164], [290, 124, 164], [200, 320, 162]],
    'd3' => [[200, 88, 128], [200, 222, 128], [200, 356, 126]], '6' => [[84, 92, 108], [200, 92, 108], [316, 92, 108], [138, 218, 108], [262, 218, 108], [200, 344, 108]]],
  'q' => ['1' => [[200, 226, 262]], '3' => [[110, 124, 164], [290, 124, 164], [200, 320, 162]], '4' => [[108, 118, 142], [292, 118, 142], [120, 310, 126], [280, 310, 126]]],
  't' => ['1' => [[200, 226, 262]], '3' => [[110, 124, 164], [290, 124, 164], [200, 320, 162]], '4' => [[200, 88, 116], [82, 210, 112], [318, 210, 112], [200, 350, 116]]],
  'fess' => ['a3' => [[116, 91, 112], [284, 91, 112], [200, 362, 112]], 'o1' => [[200, 227, 96]], 'o3' => [[88, 227, 88], [200, 227, 88], [312, 227, 88]]],
  'pale' => ['a2' => [[77, 196, 104], [323, 196, 104]], 'o1' => [[200, 220, 104]], 'o3' => [[200, 84, 100], [200, 216, 100], [200, 348, 100]]],
  'bend' => ['a2' => [[292, 112, 132], [112, 292, 112]], 'o1' => [[196, 196, 92, 45]], 'o3' => [[88, 88, 84, 45], [196, 196, 84, 45], [298, 298, 84, 45]]],
  'chevron' => ['a3' => [[98, 100, 118], [302, 100, 118], [200, 370, 112]], 'o1' => [[200, 208, 78]], 'o3' => [[200, 206, 74], [96, 306, 74], [304, 306, 74]]],
  'cross' => ['a4' => [[84, 82, 104], [316, 82, 104], [106, 306, 92], [294, 306, 92]], 'o1' => [[200, 195, 84]], 'o5' => [[200, 72, 78], [80, 195, 78], [200, 195, 78], [320, 195, 78], [200, 330, 78]]],
  'saltire' => ['a4' => [[200, 72, 96], [72, 200, 92], [328, 200, 92], [200, 350, 104]], 'o1' => [[200, 200, 84]], 'o5' => [[88, 88, 66], [312, 88, 66], [200, 200, 66], [100, 300, 66], [300, 300, 66]]],
  'chief' => ['u1' => [[200, 296, 232]], 'u3' => [[118, 216, 116], [282, 216, 116], [200, 360, 112]], 'o3' => [[88, 80, 96], [200, 80, 96], [312, 80, 96]]],
  'border' => ['i1' => [[200, 220, 226]], 'i3' => [[128, 146, 112], [272, 146, 112], [200, 306, 116]], 'i6' => [[112, 116, 78], [200, 116, 78], [288, 116, 78], [150, 212, 78], [250, 212, 78], [200, 308, 78]]],
];
// Shields without wide corners have places of their own: the shield, then "group.place".
const ARMS_FITS = [
  'kite' => [
    'f.1' => [[200, 214, 250]], 'q.1' => [[200, 214, 250]], 't.1' => [[200, 214, 250]], 'f.2' => [[116, 190, 158], [284, 190, 158]], 'f.d3' => [[200, 86, 116], [200, 210, 122], [200, 336, 116]],
    'f.3' => [[130, 134, 132], [270, 134, 132], [200, 300, 140]], 'q.3' => [[130, 134, 132], [270, 134, 132], [200, 300, 140]], 't.3' => [[130, 134, 132], [270, 134, 132], [200, 300, 140]],
    'f.6' => [[114, 108, 84], [200, 108, 84], [286, 108, 84], [148, 208, 88], [252, 208, 88], [200, 308, 92]],
    'q.4' => [[124, 138, 108], [276, 138, 108], [136, 290, 92], [264, 290, 92]], 't.4' => [[200, 82, 100], [92, 206, 96], [308, 206, 96], [200, 336, 104]],
    'fess.a3' => [[136, 104, 90], [264, 104, 90], [200, 348, 92]], 'fess.o3' => [[98, 227, 82], [200, 227, 82], [302, 227, 82]],
    'pale.a2' => [[92, 186, 84], [308, 186, 84]], 'bend.a2' => [[276, 124, 112], [126, 280, 92]], 'bend.o3' => [[112, 112, 68, 45], [190, 190, 76, 45], [268, 268, 68, 45]],
    'chevron.a3' => [[128, 118, 94], [272, 118, 94], [200, 352, 92]], 'chevron.o3' => [[200, 206, 72], [116, 290, 64], [284, 290, 64]],
    'cross.a4' => [[104, 98, 78], [296, 98, 78], [114, 292, 72], [286, 292, 72]], 'cross.o5' => [[200, 72, 76], [88, 195, 72], [200, 195, 76], [312, 195, 72], [200, 330, 76]],
    'saltire.a4' => [[200, 72, 92], [86, 200, 84], [314, 200, 84], [200, 340, 92]], 'saltire.o5' => [[112, 112, 58], [288, 112, 58], [200, 200, 64], [124, 276, 56], [276, 276, 56]],
    'chief.o3' => [[118, 90, 74], [200, 90, 74], [282, 90, 74]], 'chief.u1' => [[200, 276, 206]], 'chief.u3' => [[136, 208, 98], [264, 208, 98], [200, 330, 98]],
    'border.i1' => [[200, 206, 196]], 'border.i3' => [[142, 150, 94], [258, 150, 94], [200, 282, 102]], 'border.i6' => [[134, 134, 66], [200, 134, 66], [266, 134, 66], [164, 212, 66], [236, 212, 66], [200, 290, 68]],
  ],
  'joust' => [
    'chief.o3' => [[118, 92, 78], [210, 92, 78], [302, 92, 78]], 'bend.o3' => [[122, 122, 74, 45], [206, 206, 80, 45], [290, 290, 74, 45]],
    'cross.o5' => [[200, 80, 76], [106, 197, 70], [200, 195, 78], [316, 195, 76], [200, 330, 78]], 'saltire.o5' => [[112, 104, 58], [298, 92, 64], [200, 200, 66], [102, 298, 66], [298, 298, 66]],
  ],
  'diamond' => [
    'fess.a3' => [[166, 116, 62], [234, 116, 62], [200, 352, 92]], 'fess.o3' => [[104, 227, 84], [200, 227, 84], [296, 227, 84]],
    'pale.a2' => [[90, 238, 72], [310, 238, 72]], 'pale.o3' => [[200, 116, 84], [200, 232, 84], [200, 348, 84]],
    'bend.a2' => [[266, 144, 86], [134, 316, 86]], 'bend.o1' => [[214, 214, 90, 45]], 'bend.o3' => [[154, 154, 58, 45], [218, 218, 66, 45], [282, 282, 58, 45]],
    'chevron.a3' => [[140, 142, 62], [260, 142, 62], [200, 366, 92]], 'chevron.o3' => [[200, 206, 72], [122, 282, 64], [278, 282, 64]],
    'cross.a4' => [[131, 121, 40], [269, 121, 40], [114, 292, 66], [286, 292, 66]], 'cross.o5' => [[200, 84, 70], [84, 195, 58], [200, 195, 74], [316, 195, 58], [200, 330, 74]],
    'saltire.a4' => [[200, 86, 78], [76, 214, 74], [324, 214, 74], [200, 372, 96]], 'saltire.o5' => [[126, 126, 44], [274, 126, 44], [200, 200, 66], [112, 288, 56], [288, 288, 56]],
    'chief.o3' => [[134, 148, 58], [200, 148, 58], [266, 148, 58]], 'chief.u1' => [[200, 316, 166]], 'chief.u3' => [[144, 242, 74], [256, 242, 74], [200, 352, 84]],
  ],
];
const ARMS_LOW_CHIEF = 'M-70-60H470V186H-70Z';   // the top band of a diamond is taller: its top is only a point

// Symbols: short name, plain words for one and for more, the herald's words for one and for more.
const ARMS_SYMBOLS = [
  'lion' => ['Lion', 'standing lion', 'standing lions', 'a lion rampant', 'lions rampant'],
  'passant' => ['Walking lion', 'walking lion', 'walking lions', 'a lion passant guardant', 'lions passant guardant'],
  'eagle' => ['Eagle', 'eagle', 'eagles', 'an eagle displayed', 'eagles displayed'],
  'horse' => ['Horse', 'rearing horse', 'rearing horses', 'a horse forcene', 'horses forcene'],
  'stag' => ['Stag', 'walking stag', 'walking stags', 'a stag trippant', 'stags trippant'],
  'bear' => ['Bear', 'standing bear', 'standing bears', 'a bear rampant', 'bears rampant'],
  'wolf' => ['Wolf', 'standing wolf', 'standing wolves', 'a wolf rampant', 'wolves rampant'],
  'hound' => ['Hound', 'hound', 'hounds', 'a hound statant', 'hounds statant'],
  'cat' => ['Cat', 'sitting cat', 'sitting cats', 'a cat sejant', 'cats sejant'],
  'rooster' => ['Rooster', 'rooster', 'roosters', 'a rooster', 'roosters'],
  'swan' => ['Swan', 'swimming swan', 'swimming swans', 'a swan naiant', 'swans naiant'],
  'owl' => ['Owl', 'owl', 'owls', 'an owl', 'owls'],
  'bee' => ['Bee', 'flying bee', 'flying bees', 'a bee volant', 'bees volant'],
  'dolphin' => ['Dolphin', 'dolphin', 'dolphins', 'a dolphin embowed', 'dolphins embowed'],
  'oak' => ['Oak tree', 'oak tree', 'oak trees', 'an oak tree', 'oak trees'],
  'wheat' => ['Wheat', 'sheaf of wheat', 'sheaves of wheat', 'a garb', 'garbs'],
  'rose' => ['Rose', 'rose', 'roses', 'a rose', 'roses'],
  'lily' => ['Lily', 'lily', 'lilies', 'a fleur-de-lis', 'fleurs-de-lis'],
  'shell' => ['Shell', 'shell', 'shells', 'an escallop', 'escallops'],
  'sun' => ['Sun', 'sun', 'suns', 'a sun in splendour', 'suns in splendour'],
  'star' => ['Star', 'star', 'stars', 'a mullet', 'mullets'],
  'castle' => ['Castle', 'castle', 'castles', 'a castle', 'castles'],
  'crown' => ['Crown', 'crown', 'crowns', 'a crown', 'crowns'],
  'sword' => ['Sword', 'sword', 'swords', 'a sword', 'swords'],
  'key' => ['Key', 'key', 'keys', 'a key', 'keys'],
  'anchor' => ['Anchor', 'anchor', 'anchors', 'an anchor', 'anchors'],
  'ship' => ['Ship', 'ship', 'ships', 'a ship', 'ships'],
  'harp' => ['Harp', 'harp', 'harps', 'a harp', 'harps'],
  'horn' => ['Hunting horn', 'hunting horn', 'hunting horns', 'a hunting horn', 'hunting horns'],
  'book' => ['Bible', 'open Bible', 'open Bibles', 'an open Bible', 'open Bibles'],
  'cross' => ['Cross', 'cross', 'crosses', 'a Latin cross', 'Latin crosses'],
  'bell' => ['Bell', 'bell', 'bells', 'a bell', 'bells'],
  'wheel' => ['Wheel', 'wheel', 'wheels', 'a wheel', 'wheels'],
  'hammer' => ['Hammer', 'hammer', 'hammers', 'a hammer', 'hammers'],
  'heart' => ['Heart', 'heart', 'hearts', 'a heart', 'hearts'],
];
const ARMS_NUMBERS = [1 => 'one', 'two', 'three', 'four', 'five', 'six'];
const ARMS_FIRST = 'heater-plain-az-or-lion-or-1-lion';   // what the maker shows first
const ARMS_MOTTO = 'Brave and kind';

function arms($text) { return array_combine(['s', 'p', 'a', 'b', 'y', 'c', 'n', 'h'], explode('-', $text)); }   // n '0' is no symbol
$armsIds = 0;
function arms_id() { global $armsIds; return 'arm' . (++$armsIds); }

// ---------- Drawing ----------
// One symbol in one color, its box from 0,0. In a line drawing everything is white, to color in.
function arms_sym($y, $color, $line = false) {
  global $ARMS_ART;
  $d = $ARMS_ART[$y];
  $fill = $line ? '#fff' : ARMS_COLORS[$color][0];
  $dark = !$line && $color === 'sa';
  $edge = $dark ? $fill : ($line ? '#222' : ARMS_INK);
  $ink = $dark ? '#9a938a' : $edge;
  $s = '';
  if (isset($d['t'])) $s .= '<path d="' . $d['t'] . '" stroke="' . $edge . '" stroke-width="13" fill="none"/><path d="' . $d['t'] . '" stroke="' . $fill . '" stroke-width="6" fill="none"/>';
  if (isset($d['o'])) $s .= '<path d="' . $d['f'] . '" fill="' . $fill . '" stroke="' . $edge . '" stroke-width="13" stroke-linejoin="round"/>' . ($dark ? '<path d="' . $d['f'] . '" fill="none" stroke="' . $ink . '" stroke-width="4"/>' : '');
  else $s .= '<path d="' . $d['f'] . '" fill="' . $fill . '" fill-rule="evenodd"/>';
  if (isset($d['s'])) $s .= '<path d="' . $d['s'] . '" fill="none" stroke="' . $ink . '" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>';
  if (isset($d['k'])) $s .= '<path d="' . $d['k'] . '" fill="' . $ink . '" fill-rule="evenodd"/>';
  if ($dark && !isset($d['o'])) $s .= '<path d="' . $d['f'] . '" fill="none" stroke="' . $edge . '" stroke-width="9" stroke-linejoin="round"/>';
  return $s;
}
// How a symbol is moved and sized so that its middle is at x,y (or its foot, on the helmet) and it fills a box of this size.
function arms_fit($y, $x, $top, $size, $turn = 0, $foot = false) {
  global $ARMS_ART;
  $d = $ARMS_ART[$y];
  $k = min($size * ($size > 190 ? 1.14 : .9) / $d['w'], $size / $d['h']);   // a lone symbol may be wide, others need room between them
  $r = fn($v) => round($v, 2);
  return 'translate(' . $r($x) . ' ' . $r($top) . ')' . ($turn ? " rotate($turn)" : '') . ' scale(' . round($k, 4) . ') translate(' . $r(-$d['w'] / 2) . ' ' . $r($foot ? -$d['h'] : -$d['h'] / 2) . ')';
}
function arms_places($A) {
  global $ARMS_PATTERNS;
  if (!$A['n']) return [];
  $g = $ARMS_PATTERNS[$A['p']][1];
  [, , $k, [$cx, $cy]] = ARMS_SHAPES[$A['s']];
  $own = ARMS_FITS[$A['s']]["$g.{$A['n']}"] ?? null;
  if ($own) return $own;
  if ($A['n'][0] === 'o') $k = 1;   // on a band: the band is where it is on every shield
  return array_map(fn($p) => [$cx + ($p[0] - ($k === 1 ? $cx : 200)) * $k, $cy + ($p[1] - ($k === 1 ? $cy : 226)) * $k, $p[2] * $k, $p[3] ?? 0], ARMS_PLACES[$g][$A['n']]);
}
// The shield alone, in its box of 400 by 480. $flag: the same picture on a banner.
function arms_shield($A, $line = false, $flag = false) {
  global $ARMS_PATTERNS;
  $shape = $flag ? ARMS_FLAG : ARMS_SHAPES[$A['s']][1];
  $col = fn($c) => $line ? '#fff' : ARMS_COLORS[$c][0];
  $ink = $line ? '#222' : ARMS_INK;
  $clip = arms_id();
  $path = $A['s'] === 'diamond' && !$flag && $A['p'] === 'chief' ? ARMS_LOW_CHIEF : $ARMS_PATTERNS[$A['p']][4];
  $s = '<clipPath id="' . $clip . '"><path d="' . $shape . '"/></clipPath><g clip-path="url(#' . $clip . ')"><rect x="-20" y="-20" width="440" height="520" fill="' . $col($A['a']) . '"/>';
  if ($path === 'border') $s .= '<path d="' . $shape . '" fill="none" stroke="' . $ink . '" stroke-width="102"/><path d="' . $shape . '" fill="none" stroke="' . $col($A['b']) . '" stroke-width="94"/>';
  elseif ($path) $s .= '<path d="' . $path . '" fill="' . $col($A['b']) . '" stroke="' . $ink . '" stroke-width="4"' . ($flag ? ' transform="translate(-20) scale(1.1 1)"' : '') . '/>';
  $spots = arms_places($flag ? ['s' => 'square'] + $A : $A);
  if (count($spots) > 1) {   // drawn once, used several times
    $id = arms_id();
    $s .= '<defs><g id="' . $id . '">' . arms_sym($A['y'], $A['c'], $line) . '</g></defs>';
    foreach ($spots as $p) $s .= '<use href="#' . $id . '" transform="' . arms_fit($A['y'], ...$p) . '"/>';
  } elseif ($spots) $s .= '<g transform="' . arms_fit($A['y'], ...$spots[0]) . '">' . arms_sym($A['y'], $A['c'], $line) . '</g>';
  if ($flag) $s .= '<path d="M60 -20C100 120 70 300 110 500H-20V-20ZM210 -20C170 160 230 320 190 500H270C310 330 250 170 290 -20ZM420 -20V500H356C390 330 340 170 372 -20Z" fill="#000" opacity=".07"/>';
  elseif (!$line) $s .= '<path d="M-20 0H400C250 70 96 210 60 480H-20Z" fill="#fff" opacity=".08"/>';
  return $s . '</g><path d="' . $shape . '" fill="none" stroke="' . $ink . '" stroke-width="' . ($line ? 7 : 11) . '" stroke-linejoin="round"/>';
}
// The two colors of the cloth: a color outside and a metal inside, taken from the shield when it has them.
function arms_cloth($A) {
  $have = array_merge([$A['a']], $A['p'] === 'plain' ? [] : [$A['b']], $A['n'] ? [$A['c']] : []);
  $color = array_values(array_filter($have, fn($c) => !ARMS_COLORS[$c][3]))[0] ?? 'gu';
  $metal = array_values(array_filter($have, fn($c) => ARMS_COLORS[$c][3]))[0] ?? 'ar';
  return [$color, $metal];
}
function arms_kit($part, $cloth, $line = false) {
  global $ARMS_KIT;
  $ink = $line ? '#222' : ARMS_INK;
  $fills = ['1' => ARMS_COLORS[$cloth[0]][0], '2' => ARMS_COLORS[$cloth[1]][0], 's' => '#c9d0d8', 'g' => '#f0b62b', 'r' => '#d9c79c', 'R' => '#fbf3dc'];
  $s = '';
  foreach ($ARMS_KIT[$part] as [$role, $d, $w]) {
    if ($role === '-') $s .= '<path d="' . $d . '" fill="none" stroke="' . $ink . '" stroke-width="' . $w . '" stroke-linecap="round" opacity=".6"/>';
    elseif ($role === '.' || $role === 'o') $s .= '<path d="' . $d . '" stroke="' . ($role === 'o' && !$line ? '#7a4d10' : $ink) . '" stroke-width="' . $w . '" stroke-linecap="round"/>';
    elseif ($role === 'h' || $role === 'd') $s .= $line ? '' : '<path d="' . $d . '" fill="' . ($role === 'h' ? '#fff' : '#000') . '" opacity="' . ($role === 'h' ? '.5' : '.14') . '"/>';
    elseif ($role === 'k') $s .= '<path d="' . $d . '" fill="' . $ink . '"/>';
    else $s .= '<path d="' . $d . '" fill="' . ($line ? '#fff' : $fills[$role]) . '" stroke="' . $ink . '" stroke-width="' . ($line ? min($w, 4.5) : $w) . '" stroke-linejoin="round"/>';
  }
  return $s;
}
// Everything: cloth, crest, helmet, ring, ribbon and shield. The box is -40 0 980 1010.
function arms_full($A, $motto = '', $line = false) {
  global $ARMS_KIT;
  $cloth = arms_cloth($A);
  $s = arms_kit('cloth', $cloth, $line);
  if ($A['h']) $s .= '<g transform="' . arms_fit($A['h'], 450, 176, 178, 0, true) . '">' . arms_sym($A['h'], $A['c'], $line) . '</g>';
  $s .= arms_kit('helm', $cloth, $line) . arms_kit('ring', $cloth, $line) . arms_kit('ribbon', $cloth, $line);
  if ($motto) {
    $id = arms_id();
    $size = min(50, round(1050 / max(8, strlen($motto))));
    $s .= '<path id="' . $id . '" d="' . $ARMS_KIT['text'] . '" fill="none"/><text font-family="Georgia,\'Times New Roman\',serif" font-weight="700" font-size="' . $size . '" fill="' . ($line ? '#222' : ARMS_INK) . '" letter-spacing="1.5" text-anchor="middle"><textPath href="#' . $id . '" startOffset="50%">' . h($motto) . '</textPath></text>';
  }
  return $s . '<g transform="translate(250 398)">' . arms_shield($A, $line) . '</g>';
}
const ARMS_POLE = '<path d="M-31 -30V560" stroke="#24150c" stroke-width="25" stroke-linecap="round"/><path d="M-31 -30V560" stroke="#a8703a" stroke-width="15" stroke-linecap="round"/><path d="M-34 -30V560" stroke="#c4915a" stroke-width="4"/><circle cx="-31" cy="-44" r="17" fill="#f0b62b" stroke="#24150c" stroke-width="7"/>';
const ARMS_BOX = ['shield' => '-10 -10 420 500', 'flag' => '-60 -70 500 640', 'full' => '-40 -14 980 1024', 'line' => '-40 -14 980 1024'];
// A whole picture. $look: shield, flag, full, or line (to color in). $alt: its text for screen readers.
function arms_svg($text, $look = 'shield', $alt = '', $attrs = '', $motto = '') {
  $A = arms($text);
  $in = $look === 'shield' ? arms_shield($A) : ($look === 'flag' ? ARMS_POLE . arms_shield($A, false, true) : arms_full($A, $motto, $look === 'line'));
  return '<svg viewBox="' . ARMS_BOX[$look] . '"' . ($attrs ? " $attrs" : '') . ($alt ? ' role="img" aria-label="' . h($alt) . '"' : ' aria-hidden="true"') . '>' . $in . '</svg>';
}
// The same as a file of its own: /assets/arms/<name>.svg
function arms_file($name, $text, $look = 'shield', $motto = '') {
  [, , $w, $h] = explode(' ', ARMS_BOX[$look]);
  $svg = str_replace(['<svg ', ' aria-hidden="true"'], ['<svg xmlns="http://www.w3.org/2000/svg" ', ''], arms_svg($text, $look, '', 'width="' . $w . '" height="' . $h . '"', $motto));
  $map = [];   // ids from the start in every file, so that a file changes only when its picture does
  $svg = preg_replace_callback('/\barm\d+\b/', function ($m) use (&$map) { return $map[$m[0]] ??= 'a' . (count($map) + 1); }, $svg);
  race_write($name, $svg, 'arms');
}

// ---------- Words ----------
function arms_words($A) {
  global $ARMS_PATTERNS;
  [, $g, $herald, $plain] = $ARMS_PATTERNS[$A['p']];
  $name = fn($k, $i) => ARMS_COLORS[$A[$k]][$i];
  $n = (string)$A['n'];
  $num = (int)preg_replace('/\D/', '', $n);
  $how = preg_replace('/\d/', '', $n);
  $y = ARMS_SYMBOLS[$A['y']];
  $many = ARMS_NUMBERS[$num] ?? '';
  $h = ($num > 1 ? "$many $y[4]" : $y[3]) . ($n === '2' ? ' in fess' : ($n === 'd3' ? ' in pale' : '')) . ' ' . $name('c', 2);
  $p = ($num > 1 ? "$many " : 'a ') . $name('c', 1) . ' ' . ($num > 1 ? $y[2] : $y[1]);
  if (strlen($g) === 1) {
    $f = ucfirst(strtr($herald, ['%A' => $name('a', 2), '%B' => $name('b', 2)]));
    $q = ucfirst(strtr($plain, ['%a' => $name('a', 1), '%b' => $name('b', 1)]));
    return [$num ? "$f, $h." : "$f.", $num ? "$q, with $p" . ($n === 'd3' ? ' in a column.' : '.') : "$q."];
  }
  $f = ucfirst($name('a', 2));
  $b = $herald . ' ' . $name('b', 2);
  $q = ucfirst($name('a', 1)) . ', with ';
  $band = strtr($plain, ['%b' => $name('b', 1)]);
  if (!$num) return ["$f, $b.", "$q$band."];
  if ($how === 'a') return ["$f, $b between $h.", "$q$band between $p."];
  if ($how === 'o') return ["$f, on $b $h.", "$q$band, and $p on it."];
  if ($how === 'u') return ["$f, $h, $b.", "$q$p below $band."];
  return ["$f, $h within $b.", "$q$p inside $band."];
}

// ---------- Old shields that are still in use: [arms, whose, how old, where it is today] ----------
const ARMS_OLD = [
  'england' => ['heater-plain-gu-or-passant-or-d3-passant', 'England', 'On a king\'s seal, about 1198', 'The soccer team still wears three lions.'],
  'scotland' => ['heater-saltire-az-ar-lion-or-0-lion', 'Scotland', 'Soldiers wore the cross in 1385', 'It is on the flag of Scotland.'],
  'ireland' => ['heater-plain-az-or-harp-or-1-harp', 'Ireland', 'In a book of shields, about 1280', 'The harp is on coins and passports.'],
  'france' => ['heater-plain-az-or-lily-or-3-lily', 'Kings of France', 'Three lilies since 1376', 'Lilies like these are on the flag of Quebec.'],
  'flanders' => ['heater-plain-or-sa-lion-sa-1-lion', 'Flanders, Belgium', 'On a count\'s seal, 1163', 'The black lion is on the flag of Flanders.'],
  'sweden' => ['heater-plain-az-or-crown-or-3-crown', 'Sweden', 'From the 1330s', 'The ice hockey team is called Three Crowns.'],
  'austria' => ['heater-fess-gu-ar-eagle-ar-0-eagle', 'Austria', 'On a duke\'s seal, 1230', 'The flag has the same stripes.'],
  'croatia' => ['heater-checks-gu-ar-lion-ar-0-lion', 'Croatia', 'From 1495', 'The checks are in the middle of the flag.'],
];
foreach (ARMS_OLD as $k => $o) arms_file($k, $o[0]);
// For tiles, cards and buttons on other pages: the coat of arms the maker begins with, and shields made with it.
arms_file('maker', ARMS_FIRST, 'full', ARMS_MOTTO);
const ARMS_SHOW = ['heater-bend-pu-or-star-or-a2-star', 'heater-plain-ve-or-oak-or-1-oak', 'heater-cross-gu-ar-key-or-a4-key', 'heater-chevron-or-az-ship-az-a3-ship', 'heater-checks-sa-ar-horse-ar-0-horse', 'heater-down-ar-gu-horse-sa-1-horse'];
foreach (ARMS_SHOW as $i => $t) arms_file('show-' . ($i + 1), $t);
function arms_img($name, $lazy = true) {
  return '<img src="/assets/arms/' . $name . '.svg" ' . ($name === 'maker' ? 'width="980" height="1024"' : 'width="420" height="500"') . ' alt="" decoding="async"' . ($lazy ? ' loading="lazy"' : '') . '>';
}
function arms_trio($lazy = true) { return arms_img('show-1', $lazy) . arms_img('maker', $lazy) . arms_img('show-2', $lazy); }

// ---------- On three places of the Medieval Kingdom ----------
$armsGo = '<a class="btn btn-sm" href="/play/coat-of-arms/"><span class="b-long">Design a shield</span><span class="b-short">Shield</span></a> ';
foreach (['tournament-field', 'knight-statue', 'training-yard'] as $s) $PLACE_EXTRAS["medieval/$s"] = ['go' => $armsGo];
$PLACE_EXTRAS['medieval/tournament-field']['top'] = '<div class="wrap race-band-wrap"><a class="arms-band" href="/play/coat-of-arms/"><span class="arms-band-text"><b>Make your own coat of arms</b><span>Heralds knew the knights by their shields. What goes on yours?</span><span class="btn">Design my shield</span></span>'
  . '<span class="arms-band-row">' . implode('', array_map(fn($i) => arms_img("show-$i"), [1, 2, 3, 4, 6])) . '</span></a></div>';

// ---------- Three printables, for classroom.php (which knows what each entry is) ----------
// Black lines on white. A blank coat of arms, a shield in four parts, and a worksheet with the words of a herald.
function arms_sheets($nameLine) {
  global $ARMS_KIT;
  $lines = fn($t, $in = '') => '<svg viewBox="-10 -10 420 500" aria-hidden="true">' . arms_shield(arms($t), true) . $in . '</svg>';
  $bare = 'heater-plain-gu-ar-star-or-0-';   // no symbol, nothing on the helmet
  $say = fn($t) => h(arms_words(arms($t))[0]);
  $colors = '';
  foreach (ARMS_COLORS as [, $plain, $word]) $colors .= '<li><i></i><b>' . $plain . '</b>' . $word . '</li>';
  $dash = ' fill="none" stroke="#999" stroke-width="3" stroke-dasharray="11 11"';
  $gray = ' fill="#666" font-family="system-ui, sans-serif" font-size="23" text-anchor="middle"';
  $blank = '<svg class="cas-full" viewBox="-44 -10 988 1012" aria-hidden="true">' . arms_full(arms($bare), '', true) . '<path d="M352 158V62Q352 6 408 6H492Q548 6 548 62V158"' . $dash . '/><text x="450" y="78"' . $gray . '>One more</text><text x="450" y="106"' . $gray . '>symbol here</text></svg>';
  $ribbon = '<g transform="translate(11 -150) scale(.82)">' . arms_kit('ribbon', ['gu', 'ar'], true) . '</g>';
  $part = fn($x, $y, $n, $a, $b) => '<g transform="translate(' . $x . ' ' . $y . ')"><circle r="17" cy="-7" fill="#fff" stroke="#222" stroke-width="2.500"/><text y="0" font-family="system-ui, sans-serif" font-size="20" font-weight="700" text-anchor="middle">' . $n . '</text><text y="31" font-family="system-ui, sans-serif" font-size="19" font-weight="700" text-anchor="middle">' . $a . '</text><text y="54" font-family="system-ui, sans-serif" font-size="19" font-weight="700" text-anchor="middle">' . $b . '</text></g>';
  $four = '<svg class="cas-four" viewBox="0 0 760 676" aria-hidden="true"><g transform="translate(150 0) scale(1.15 1.09)">' . arms_shield(arms('heater-quarters-ar-gu-star-or-0-star'), true) . '</g>'
    . $part(273, 42, 1, 'My family', '') . $part(487, 42, 2, 'What I love', 'to do') . $part(292, 272, 3, 'A place', 'I love') . $part(468, 272, 4, 'What matters', 'most to me') . $ribbon . '</svg>';

  $color = ['heater-chevron-az-or-star-or-0-star', 'heater-cross-ar-gu-star-or-0-star', 'heater-halves-ve-ar-star-or-0-star', 'heater-plain-gu-or-crown-or-3-crown'];
  $draw = ['heater-bend-or-sa-star-or-0-star', 'heater-quarters-ar-az-star-or-0-star', 'heater-saltire-pu-or-star-or-0-star', 'heater-fess-ve-ar-heart-gu-o1-heart'];
  $tag = fn($x, $y, $t) => '<text x="' . $x . '" y="' . $y . '" font-family="system-ui, sans-serif" font-size="42" text-anchor="middle">' . $t . '</text>';
  $tell = [['heater-fess-az-ar-star-or-0-star', $tag(200, 112, 'blue') . $tag(200, 242, 'silver') . $tag(200, 366, 'blue')], ['heater-halves-gu-or-star-or-0-star', $tag(107, 226, 'red') . $tag(293, 226, 'gold')],
    ['heater-quarters-or-ve-star-or-0-star', $tag(107, 130, 'gold') . $tag(293, 130, 'green') . $tag(128, 316, 'green') . $tag(272, 316, 'gold')], ['heater-chief-sa-ar-star-or-0-star', $tag(200, 92, 'silver') . $tag(200, 268, 'black')]];
  $key = '';
  foreach (['fess' => ['a fess', 'band across'], 'bend' => ['a bend', 'slanted band'], 'chevron' => ['a chevron', 'like a roof'], 'cross' => ['a cross', 'like a plus'], 'saltire' => ['a saltire', 'like an X'], 'chief' => ['a chief', 'top band'], 'halves' => ['per pale', 'two halves'], 'quarters' => ['quarterly', 'four quarters']] as $p => [$word, $plain])
    $key .= '<li>' . $lines("heater-$p-ar-gu-star-or-0-star") . '<b>' . $word . '</b>' . $plain . '</li>';
  $row = fn($list, $f) => implode('', array_map(fn($x) => '<li>' . $f($x) . '</li>', $list));
  $row2 = fn($list, $n) => '<ol class="cas-row cas-answers" style="--q:\'' . $n . '\'">' . $row($list, fn($t) => arms_svg($t) . '<b>' . $say($t) . '</b>') . '</ol>';
  return [
    ['coat-of-arms-template', 'Coats of arms', 'Coat of arms template', 'Coat of arms template: free blank printable for kids',
      'A free blank coat of arms to print: a shield, a helmet with cloth, and a ribbon for a motto. Kids draw their own pattern and symbols and color it all in. One page.',
      '1-8', '30 minutes',
      $nameLine . '<h2>Draw your own coat of arms</h2><p class="sheet-do">Draw a pattern and a symbol on the shield. Write words to live by on the ribbon. Then color it all.</p>'
        . '<div class="cas">' . $blank . '<ul class="cas-colors">' . $colors . '</ul><p class="cas-rule"><b>The rule of the heralds:</b> gold and silver are metals. Put a metal on a color, or a color on a metal, and people can see it from far away.</p></div>', ''],
    ['personal-coat-of-arms', 'Coats of arms', 'Personal coat of arms', 'Personal coat of arms template: four things about me',
      'A free all-about-me shield to print, in four parts: my family, what I love to do, a place I love and what matters most to me, with a ribbon for a motto.',
      '1-8', '1 class period',
      $nameLine . '<h2>My own shield</h2><p class="sheet-do">Draw one picture in each part. Write words to live by on the ribbon.</p><div class="cas">' . $four
        . '<h3>What my four pictures mean</h3><ol class="cas-lines"><li></li><li></li><li></li><li></li></ol></div>', ''],
    ['read-a-coat-of-arms', 'Coats of arms', 'Read a coat of arms', 'Heraldry worksheet: read a coat of arms, with answer key',
      'A free heraldry worksheet: learn the words heralds used, color four shields from their descriptions, draw four more and describe four yourself. With an answer key.',
      '3-8', '25 minutes',
      $nameLine . '<h2>Speak like a herald</h2><div class="cas cas-read"><ul class="cas-words">' . $colors . '</ul><ul class="cas-key">' . $key . '</ul>'
        . '<h3>1. Color these shields the way the herald says. The color behind comes first.</h3><ol class="cas-row">' . $row($color, fn($t) => $lines($t) . '<b>' . $say($t) . '</b>') . '</ol>'
        . '<h3>2. Now draw these.</h3><ol class="cas-row">' . $row($draw, fn($t) => $lines($bare) . '<b>' . $say($t) . '</b>') . '</ol>'
        . '<h3>3. What would a herald say?</h3><ol class="cas-row cas-tell">' . $row($tell, fn($t) => $lines($t[0], $t[1]) . '<span></span><span></span>') . '</ol></div>',
      '<h2>Answer key: speak like a herald</h2><div class="cas">' . $row2($color, 1) . $row2($draw, 2) . $row2(array_column($tell, 0), 3) . '</div>'],
  ];
}

// ---------- What the script draws with ----------
@mkdir(PUB . '/data', 0777, true);
file_put_contents(PUB . '/data/arms.json', json_encode([
  'ink' => ARMS_INK, 'colors' => ARMS_COLORS, 'shapes' => ARMS_SHAPES, 'flag' => ARMS_FLAG, 'pole' => ARMS_POLE, 'box' => ARMS_BOX, 'patterns' => $ARMS_PATTERNS, 'lowChief' => ARMS_LOW_CHIEF,
  'places' => ARMS_PLACES, 'fits' => ARMS_FITS, 'symbols' => ARMS_SYMBOLS, 'art' => $ARMS_ART, 'kit' => $ARMS_KIT,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

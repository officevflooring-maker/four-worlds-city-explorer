<?php
// ---------- Hieroglyphs ----------
// The signs are drawn for this site. Every color is a CSS variable (HG_COLORS), so one drawing works as a painting, as a
// carving in stone and as an outline to color in. 100 is the height of a tall sign; flat signs stand on top of each other,
// the way scribes set them. The browser side is public/js/hieroglyphs.js (it reads the drawings from hg_sprite() and sets
// them the same way as hg_groups() and hg_cartouche() here) and public/css/hieroglyphs.css. The page itself is
// /play/hieroglyphs/ (hieropage.php); a small one stands on two places of Ancient Egypt ($PLACE_EXTRAS, below).

// A rope, a stem or a stroke: a colored line inside a dark one.
$hgLine = fn($d, $out, $in, $col) => "<path d=\"$d\" stroke-width=\"$out\"/><path d=\"$d\" stroke=\"var(--$col)\" stroke-width=\"$in\"/>";
$hgReed = '<path fill="var(--g)" d="M11 2C21 6 26 14 26 24V98H20.5V76C15 70.5 9 68 2.5 67Z"/><path stroke-width="1.5" d="M20.5 76C21 54 20 30 14 10M19.8 62C15 60 10 59 5 59M20 50C16 47 11 46 7 46M19.4 38C16 35 12 33.5 8.6 33M18 26C15.5 23.5 13 22 10.4 21"/>';
// [width, height, drawing]
$HG_SIGNS = [
  // A: Egyptian vulture
  'a' => [96, 100, '<path fill="var(--r)" d="M58 68C62 82 71 97 84 98.5C91 99 92 95 90 88L70 64Z"/><path stroke-width="1.5" d="M66 74C70 84 77 92 86 95M72 72C76 80 82 87 89 91"/>'
    . '<path fill="var(--o)" d="M33 58C32 68 31 76 30 84L24 96H36C38 88 41 80 46 73L48 84L44 96H56C58 87 60 80 62 72L52 60Z"/>'
    . '<path fill="var(--s)" d="M3 12C4 6.5 9 4.5 15 5.5C18 3 22 1.5 27 1.5H38C41 8 41 14 43 21C58 34 70 50 80 66L64 76C48 72 35 62 28 48C23 40 21 32 22 22C22 17 21 14 19 12C13 8.5 7 9 3 12Z"/>'
    . '<path fill="var(--b)" d="M31 30C27 44 36 58 52 68C66 77 82 84 95 91C82 64 62 38 43 22C37 21 33 24 31 30Z"/>'
    . '<path stroke="var(--l)" stroke-width="2" d="M37 34C39 48 52 60 70 71M42 30C48 44 62 58 80 74M46 29C55 40 68 54 82 70"/>'
    . '<circle cx="25" cy="8.5" r="1.9" fill="var(--k)" stroke="none"/><path stroke-width="4" d="M12 98H66"/>'],
  // I: reed leaf
  'i' => [28, 100, $hgReed],
  // Y and E: two reed leaves
  'y' => [62, 100, $hgReed . '<g transform="translate(34)">' . $hgReed . '</g>'],
  // W and U: quail chick
  'w' => [72, 100, '<path stroke-width="6.5" d="M37 72C38 82 35 90 31 96M49 73C51 83 48 90 45 96"/><path stroke="var(--r)" stroke-width="2.6" d="M37 72C38 82 35 90 31 96M49 73C51 83 48 90 45 96"/><path stroke-width="4" d="M16 98H56"/>'
    . '<path fill="var(--o)" d="M2 11L9.5 7.5C11 3 15 1.5 19 1.5C26 2 29 8 30 15C32 22 40 29 46 37C54 49 62 57 67 62C71 67 70 73 64 74.5C54 77 42 77 34 71.5C28 60 18 45 13 33C10 26 10 20 9.5 14.5Z"/>'
    . '<path fill="var(--s)" d="M13 33C18 45 28 60 34 71.5C39 75 45 76.5 51 76.2C40 66 30 48 24 34C21 28 14 26 13 33Z" stroke="none"/>'
    . '<path fill="var(--d)" d="M25 26C20 33 25 45 33 51C36 47 35 43 33.5 39.5L42 36C37 30 31 23.5 25 26Z"/><path stroke-width="1.5" d="M50 48C55 55 60 60 65 64M44 50C49 58 55 64 61 68"/>'
    . '<circle cx="17" cy="9" r="1.9" fill="var(--k)" stroke="none"/><path d="M2 11C5 12 7 13 9.5 14.5"/>'],
  // B: foot
  'b' => [52, 100, '<path fill="var(--r)" d="M33 2H46C45 26 45 52 47 74C48 84 49 90 46 95.5C41 99 35 97.5 30 96C22 95 14 98.5 6 98C1 97.5 1 91.5 5 91C16 90 26 87 31 80C36 72 35.5 56 35.5 44C35.5 28 34.5 14 33 2Z"/><path stroke-width="1.5" d="M6 98C8 96 9 94 8.5 91M12 97.5C13.5 95.5 14 93 13.5 90"/><path fill="var(--b)" d="M34.8 60L46.2 58L46.6 65L34.4 67Z"/>'],
  // P: mat
  'p' => [38, 44, '<rect x="2" y="2" width="34" height="40" rx="1.5" fill="var(--g)"/><path stroke="var(--s)" stroke-width="2.4" stroke-dasharray="4 3.6" stroke-linecap="butt" d="M4.5 8.5H34M8.3 14H34M4.5 19.5H34M8.3 25H34M4.5 30.5H34M8.3 36H34"/><path stroke-width="1.6" d="M7 2V42M31 2V42"/><rect x="2" y="2" width="34" height="40" rx="1.5"/>'],
  // F and V: horned viper
  'f' => [102, 36, '<path stroke-width="3.2" d="M8 15C8 10 6 6 3 4M14 14C15 9 18 6 21 5"/><path fill="var(--o)" d="M9 14C4 14 2 17 2 20C2 24.5 6 26.5 11 26C14 25.5 15 24 18 26C25 31 32 34 41 33.5C53 33 59 29 71 30C81 31 91 32.5 99 29.5C100.5 28.5 100 27.5 99 27.3C89 26.5 81 23.5 71 22C59 21 51 25 41 25C33 24.5 27 18 21 15.5C17 14 12 14 9 14Z"/><path stroke="var(--r)" stroke-width="3" d="M28 23.5L30.5 27M40 28L41 31M52 27.5L51 30.5M63 25L62.5 28M74 26L73 28.5M84 27.8L83.5 29.5"/><circle cx="8" cy="19" r="1.7" fill="var(--k)" stroke="none"/>'],
  // M: owl
  'm' => [92, 100, '<path fill="var(--r)" d="M54 72C58 80 60 90 62 97L85 99C89 98.5 89 94 86 88L72 70Z"/><path stroke-width="1.5" d="M66 82L70 97M74 84L79 98"/>'
    . '<path fill="var(--s)" d="M11 22C8 40 12 56 27 67C33 74 42 79 52 76L66 74L44 30Z"/>'
    . '<path fill="var(--o)" d="M40 72C40 80 40 87 39 92L31 97.5H50C50 90 52 83 56 75Z"/><path fill="var(--o)" d="M27 65C27 76 26 85 24.5 91L15 97.5H33C33 90 35 82 39 74Z"/>'
    . '<path stroke-width="1.5" d="M15 38C17 40 19 40 21 38M16 46C18 48 21 48 23 46M20 54C22 56 25 56 27 54M27 61C29 63 31 63 33 61"/>'
    . '<path fill="var(--o)" d="M30 36C25 46 33 60 48 71C60 80 75 86 88 91C78 66 60 44 44.5 31C39 27 33 29 30 36Z"/><path stroke-width="1.6" d="M37 38C39 52 52 66 72 79M43 34C49 49 62 64 80 80M47 32C56 45 68 60 82 77"/>'
    . '<path fill="var(--o)" d="M10 20C8 10 10 4 16 2.5C20 2 23 5 27.5 5C32 5 35 2 39 2.5C45 4 47 10 45 20C44 30 37 36 27.5 36C18 36 11 30 10 20Z"/>'
    . '<circle cx="19.5" cy="17.5" r="7.6" fill="var(--w)" stroke-width="1.8"/><circle cx="35.5" cy="17.5" r="7.6" fill="var(--w)" stroke-width="1.8"/><circle cx="20.5" cy="17.5" r="3.2" fill="var(--k)" stroke="none"/><circle cx="34.5" cy="17.5" r="3.2" fill="var(--k)" stroke="none"/><path fill="var(--d)" stroke-width="1.6" d="M27.5 19L24.6 24.5L27.5 29.5L30.4 24.5Z"/>'],
  // N: water
  'n' => [98, 24, $hgLine('M4 19L11 5L18 19L25 5L32 19L39 5L46 19L53 5L60 19L67 5L74 19L81 5L88 19L94 7', 8.6, 3.8, 'b')],
  // R: mouth
  'r' => [100, 28, '<path fill="var(--r)" d="M2 14C18 5 34 2 50 2C66 2 82 5 98 14C82 23 66 26 50 26C34 26 18 23 2 14Z"/><path stroke-width="2" d="M12 14C30 11.5 40 13 50 14.5C60 13 70 11.5 88 14"/>'],
  // H: twisted wick of flax
  'h' => [30, 100, $hgLine('M15 5C5 5 4 23 15 32C24 39 24 48 15 55C6 62 6 71 15 78L25 96', 7.6, 3.2, 'g') . $hgLine('M15 5C25 5 26 23 15 32C6 39 6 48 15 55C24 62 24 71 15 78L5 96', 7.6, 3.2, 'g') . '<path stroke="var(--g)" stroke-width="3.2" d="M8.5 11C9.5 7 12 5 15 5C18 5 20.5 7 21.5 11"/>'],
  // A: arm
  'arm' => [104, 34, '<path fill="var(--r)" d="M3 6H15C16 13 18 17 25 17.5H66C72 17.5 75 16 79 13C82 10 86 9.5 87 12C87.5 14 85 15.5 83.5 17.5C89 18 95 16.5 99 15.5C102 15.2 102.5 18 100 19.3C96 21.5 92 23 90 25C86 29.5 80 31 73 31H22C8 31 3 22 3 6Z"/><path stroke-width="1.5" d="M83.5 17.5C80 18.5 77 20 75 22"/><path fill="var(--b)" d="M58 17.5H65V31H58Z"/>'],
  // H: reed shelter, seen from above
  'hut' => [48, 48, $hgLine('M7 41V7H41V41H20V24', 9, 4.2, 'o')],
  // Z: door bolt
  'z' => [100, 18, '<path fill="var(--r)" d="M2 6.5H40C41 3 44 2 47 3.5C49 4.5 51 4.5 53 3.5C56 2 59 3 60 6.5H98V11.5H60C59 15 56 16 53 14.5C51 13.5 49 13.5 47 14.5C44 16 41 15 40 11.5H2Z"/><path stroke-width="1.6" d="M50 5V13"/>'],
  // S: folded cloth
  's' => [26, 100, $hgLine('M6 95V16C6 1 20 1 20 16V64', 8.6, 4, 'w')],
  // SH: pool
  'sh' => [102, 28, '<rect x="2" y="2" width="98" height="24" fill="var(--b)"/><path stroke="var(--l)" stroke-width="2" d="M7 10L12 7L17 10L22 7L27 10L32 7L37 10L42 7L47 10L52 7L57 10L62 7L67 10L72 7L77 10L82 7L87 10L92 7L95 9M7 19L12 16L17 19L22 16L27 19L32 16L37 19L42 16L47 19L52 16L57 19L62 16L67 19L72 16L77 19L82 16L87 19L92 16L95 18"/>'],
  // Q: slope of a hill
  'q' => [48, 48, '<path fill="var(--s)" d="M2 46C16 42 18 8 35 3C42 1 46 6 46 13V46Z"/><path fill="var(--r)" stroke-width="1.6" d="M2 46C6 45 9 41 12 37H46V46Z"/><g fill="var(--r)" stroke="none"><circle cx="38" cy="11" r="1.7"/><circle cx="31" cy="16" r="1.7"/><circle cx="39" cy="21" r="1.7"/><circle cx="29" cy="26" r="1.7"/><circle cx="21" cy="31" r="1.7"/><circle cx="37" cy="31" r="1.7"/></g>'],
  // K and C: basket with a handle
  'k' => [110, 38, $hgLine('M92 7C100 3 106 8 105.5 15C105 24 96 28 85 27', 6.8, 2.6, 'g') . '<path fill="var(--g)" d="M2 3H96C92 23 74 35 49 35C24 35 6 23 2 3Z"/><path stroke="var(--s)" stroke-width="2.4" stroke-dasharray="5 4" stroke-linecap="butt" d="M8 9.5H92M14.5 16H86M20 22.5H80M31 29H68"/><path d="M2 3H96C92 23 74 35 49 35C24 35 6 23 2 3Z"/>'],
  // G: jar stand
  'g' => [54, 48, '<path fill="var(--r)" d="M9 8C10 20 8 29 2 39C16 48 38 48 52 39C46 29 44 20 45 8Z"/><rect x="5" y="2" width="44" height="6.5" rx="1.5" fill="var(--o)"/><path fill="var(--w)" d="M27 18L19.5 35H34.5Z"/>'],
  // T: loaf of bread
  't' => [46, 24, '<path fill="var(--o)" d="M2 22C2 8 12 2 23 2C34 2 44 8 44 22Z"/><path stroke-width="1.6" d="M11 14C14 9 19 7 24 7"/>'],
  // CH: tethering rope
  'ch' => [102, 36, $hgLine('M22 9C16 3 5 4 5 9.5C5 15 16 15 22 9H84C100 9 100 27 84 27H22C16 21 5 22 5 27C5 32.5 16 33 22 27', 8, 3.6, 'o')],
  // D: hand
  'd' => [102, 32, '<path fill="var(--r)" d="M24 12L9 12.5C3 13 2 18 2.5 22C3 28 7 30 12 30H64C76 30 84 26.5 100 26.5V11.5C88 11.5 80 5 66 3.5C50 2 36 3 23 4C18.5 4.5 19.5 11.5 24 12Z"/><path stroke-width="2" d="M24 12C36 12.5 46 12 57 14"/><path stroke-width="1.5" d="M4 19H34M4 25H34"/><path fill="var(--b)" d="M84 9.5L91 11V27L84 28Z"/>'],
  // J: cobra
  'j' => [100, 100, '<path fill="var(--g)" d="M2 14C4 7 9 2 15 2C23 3 28 9 27 18C26 25 22 30 26 31.5C36 30.5 54 28.5 68 29.5C84 30.5 92 39 94 53C96 69 94 82 98 95C98.5 98.5 95 99.5 93.5 97C87 84 87 70 86 57.5C85 45 80 39.5 68 39C52 38.5 40 39.5 28 40C17 39.5 14 33 16.5 25.5C18.5 19 17.5 16 13.5 15.5C10.5 15.5 8.5 19 5 19C3 18.5 2 17 2 14Z"/><path stroke-width="1.8" d="M40 30.5V39M50 29.5V38.8M60 29.2V38.8M70 29.8L69 39M79 32.5L75 40M87 38.5L81 44.5M92 47L84.5 50M94 58L86.2 59.5M94.8 68L87 69M95 78L88 79.5M95.8 87L90 88.5"/><circle cx="12" cy="8.5" r="1.9" fill="var(--k)" stroke="none"/>'],
  // L: lion
  'l' => [106, 54, '<path stroke-width="6.5" d="M95 36C87 28 84 20 90 16C94 14 97 17 100 14"/><path stroke="var(--o)" stroke-width="2.8" d="M95 36C87 28 84 20 90 16C94 14 97 17 100 14"/>'
    . '<path fill="var(--o)" d="M44 20C56 21 66 21 78 23C92 25 101 36 104 48V51.5H68C64 51.5 65 46 70 46H80C75 41 70 39 64 39.5C54 41 48 43 43 45L38 51.5H6C1.5 51.5 1.5 45 6 44.5L26 43C32 38 34 32 34 26Z"/>'
    . '<path stroke-width="2" d="M80 46C74 36 80 27 90 29"/>'
    . '<path fill="var(--d)" d="M24 10C28 3 38 1 46 6C54 11 56 21 52 29C48 36 42 41 36 44C31 41 28 37 26 32Z"/>'
    . '<path fill="var(--o)" d="M25 11C20 12 18 15 17 18L12.5 23C12 25 13 26 15 26.5C14 28 14.5 30.5 17 31.5C22 33 28 33 32 29C37 23 36 14 31 11.5C29 10.5 27 10.5 25 11Z"/><path fill="var(--o)" d="M31 10C32 6 37 6 38 10C38.5 13 36 15 33 14.5Z"/>'
    . '<path stroke-width="1.7" d="M15 26.5C18 27.5 21 27 23 25.5M41 13C45 17 46 23 44 29M47 13C51 18 51 25 48 31"/><circle cx="22.5" cy="17.5" r="1.7" fill="var(--k)" stroke="none"/>'],
  // O: curl of rope (also the number 100)
  'o' => [40, 50, $hgLine('M36 45C30 42 25 38 20 34C10 30 5 25 5 17C6 8 13 4.5 20 5C28 5.5 33 11 32.5 17C32 23 27 26.5 22 26C17 25 15 21 16.5 17.5', 8, 3.6, 'o')],
  // CH in KH, the round sign
  'kh' => [44, 44, '<circle cx="22" cy="22" r="20" fill="var(--g)"/><path stroke="var(--s)" stroke-width="2.6" d="M7 13H37M4 22H40M7 31H37"/><circle cx="22" cy="22" r="20"/>'],
  // numbers: 1, 10, (100 is the curl of rope), 1,000, 10,000, 100,000
  '1' => [12, 48, $hgLine('M6 5V43', 8, 3.4, 'r')],
  '10' => [44, 46, $hgLine('M6 41V20C6 0 38 0 38 20V41', 8, 3.4, 'g')],
  '1000' => [44, 100, $hgLine('M22 82V34', 7, 2.8, 'g') . '<path fill="var(--g)" d="M40 6C30 0 12 0 5 9C0 17 2 27 9 32C18 37 32 36 40 31L27 20Z"/><path stroke-width="1.5" d="M26 20C19 19 12 20 6 23M26 19C20 14 14 11 8 10M27 21C22 25 18 29 15 33M27 18C25 12 24 7 24 3"/><path fill="var(--o)" d="M2 98C3 85 12 80 22 80C32 80 41 85 42 98Z"/><path fill="var(--b)" d="M22 84L8 74L13 86ZM22 84L36 74L31 86Z"/>'],
  '10000' => [30, 100, '<path fill="var(--r)" d="M6 98C6 76 11 58 7 38C4 22 6 8 14 3.5C21 0 28 4 27 13C26 19 21 21 18 18C16 26 20 34 22 44C24 60 21 78 21 98Z"/><path fill="var(--w)" stroke-width="1.6" d="M27 11C26 5 20 3.5 18 8C17 12 17.5 15 19 17C23 18.5 26.5 16 27 11Z"/><path stroke-width="1.5" d="M8 44C12 46 16 46 21 43M9 50C13 52 17 52 22 49"/>'],
  '100000' => [84, 100, '<path fill="var(--g)" d="M3 12C2 6 8 4 14 3.5C20 0 27 1 31 6C36 12 46 16 54 26C68 38 74 54 77 72C79 84 80 92 80.5 97C80.6 99.5 78 99.5 77.2 97C73 84 70 72 67 58H30C26 58 25 54 29 53L38 51C28 46 24 38 22 30C20 23 14 20 8 17.5C5 16.5 3.5 15 3 12Z"/><path d="M44 58C42 50 44 42 50 38"/><path fill="var(--s)" stroke="none" d="M30 36C32 43 37 48 43 50C43 44 41 38 36 33Z"/><circle cx="17" cy="9" r="2" fill="var(--k)" stroke="none"/><path stroke-width="1.5" d="M3.5 13.5C7 14 11 14 14 13"/>'],
  // only in the two royal names
  'lasso' => [90, 96, $hgLine('M85 92C72 74 74 60 70 36C67 14 58 4 46 4C32 4 25 14 25 32V52M4 47L25 52C36 44 46 42 46 48C46 54 36 54 25 52C16 66 14 84 23 85C32 85 31 66 25 52', 7.6, 3.2, 'o')],
  'rib' => [100, 20, '<path fill="var(--o)" d="M2 18V9C10 2 22 2 32 4C54 8 78 9 98 9V18Z"/>'],
  'egg' => [20, 26, '<ellipse cx="10" cy="13" rx="7.6" ry="11" fill="var(--s)" transform="rotate(12 10 13)"/>'],
];

// k ink, r red-brown, o ochre, s sand, b blue, l light blue, g green, d dark brown, w white; the ring: go gold, gd its
// twist, in its inside.
const HG_COLORS = 'k:#3a2413;r:#b8562c;o:#e5a93a;s:#f4d794;b:#2a7fa8;l:#a9dbe6;g:#5a9b57;d:#8a4a22;w:#fffaf0;go:#eab13f;gd:#b97a1f;in:#fff6dd';
const HG_NAMES = [
  'a' => 'vulture', 'arm' => 'arm', 'b' => 'foot', 'k' => 'basket', 'd' => 'hand', 'y' => 'two reeds', 'i' => 'reed', 'f' => 'viper', 'g' => 'jar stand', 'h' => 'twisted flax', 'hut' => 'reed hut',
  'j' => 'cobra', 'l' => 'lion', 'm' => 'owl', 'n' => 'water', 'o' => 'curl of rope', 'lasso' => 'lasso', 'p' => 'mat', 'q' => 'hill', 'r' => 'mouth', 's' => 'folded cloth', 't' => 'loaf of bread',
  'w' => 'quail chick', 'z' => 'door bolt', 'sh' => 'pool', 'ch' => 'tethering rope', 'kh' => 'round sign', '1' => 'stroke', '10' => 'cattle hobble', '1000' => 'water lily', '10000' => 'bent finger',
  '100000' => 'tadpole', 'rib' => 'flat sign', 'egg' => 'egg',
];
// Flat signs that stand on the ground when nothing is under them. The others hang in the middle.
const HG_STAND = ['g', 'l', 'p', 'q', 't', 'egg'];
// The chart: letter => [its signs, what they show].
const HG_ALPHABET = [
  'A' => ['a', 'vulture'], 'B' => ['b', 'foot'], 'C' => ['k', 'basket'], 'D' => ['d', 'hand'], 'E' => ['y', 'two reeds'], 'F' => ['f', 'viper'], 'G' => ['g', 'jar stand'], 'H' => ['h', 'twisted flax'],
  'I' => ['i', 'reed'], 'J' => ['j', 'cobra'], 'K' => ['k', 'basket'], 'L' => ['l', 'lion'], 'M' => ['m', 'owl'], 'N' => ['n', 'water'], 'O' => ['o', 'rope'], 'P' => ['p', 'mat'], 'Q' => ['q', 'hill'],
  'R' => ['r', 'mouth'], 'S' => ['s', 'cloth'], 'T' => ['t', 'bread'], 'U' => ['w', 'chick'], 'V' => ['f', 'viper'], 'W' => ['w', 'chick'], 'X' => ['k s', 'basket, cloth'], 'Y' => ['y', 'two reeds'],
  'Z' => ['z', 'door bolt'], 'CH' => ['ch', 'tied rope'], 'SH' => ['sh', 'pool'],
];
const HG_NUMBERS = [1 => ['1', 'a stroke'], 10 => ['10', 'a hobble for cattle'], 100 => ['o', 'a coil of rope'], 1000 => ['1000', 'a water lily'], 10000 => ['10000', 'a bent finger'], 100000 => ['100000', 'a tadpole']];

function hg_style($colors = HG_COLORS) { return '--' . str_replace(';', ';--', $colors); }
// All the drawings, once on a page: hg_img() and the script point to them.
function hg_sprite() {
  global $HG_SIGNS;
  $o = '';
  foreach ($HG_SIGNS as $id => [$w, $h, $d]) $o .= '<symbol id="hg-' . $id . '" viewBox="0 0 ' . "$w $h" . '" data-n="' . HG_NAMES[$id] . '"' . (in_array((string)$id, HG_STAND, true) ? ' data-stand' : '') . '><g fill="none" stroke="var(--k)" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round">' . $d . '</g></symbol>';
  return '<svg id="hg-signs" data-colors="' . HG_COLORS . '" width="0" height="0" style="position:absolute" aria-hidden="true">' . $o . '</svg>';
}
// One sign, $z times its size.
function hg_img($id, $z = .5) {
  global $HG_SIGNS;
  [$w, $h] = $HG_SIGNS[$id];
  return '<svg viewBox="0 0 ' . "$w $h" . '" width="' . round($w * $z, 1) . '" height="' . round($h * $z, 1) . '" aria-hidden="true"><use href="#hg-' . $id . '"/></svg>';
}
// Signs in groups: [[ids], width, height, scale]. Up to three flat signs share the height of one tall one.
function hg_groups($ids) {
  global $HG_SIGNS;
  $out = [];
  for ($i = 0; $i < count($ids);) {
    $g = [$ids[$i++]];
    $h = $HG_SIGNS[$g[0]][1];
    while ($h <= 108 && $HG_SIGNS[$g[0]][1] <= 56 && $i < count($ids) && count($g) < 3 && $HG_SIGNS[$ids[$i]][1] <= 56 && $h + 8 + $HG_SIGNS[$ids[$i]][1] <= 116) {
      $h += 8 + $HG_SIGNS[$ids[$i]][1];
      $g[] = $ids[$i++];
    }
    $k = min(1, 100 / $h);
    $out[] = [$g, max(array_map(fn($x) => $HG_SIGNS[$x][0], $g)) * $k, $h * $k, $k];
  }
  return $out;
}
// Signs side by side, 100 high, from this corner on: [the right edge, drawing].
function hg_row($ids, $x = 0, $top = 0) {
  global $HG_SIGNS;
  $n = fn($x) => rtrim(rtrim(number_format($x, 1, '.', ''), '0'), '.');
  $o = '';
  foreach (hg_groups($ids) as [$g, $gw, $gh, $k]) {
    $y = $top + (count($g) === 1 && in_array((string)$g[0], HG_STAND, true) ? 100 - $gh : (100 - $gh) / 2);
    foreach ($g as $id) {
      [$w, $h, $d] = $HG_SIGNS[$id];
      $o .= '<g transform="translate(' . $n($x + ($gw - $w * $k) / 2) . ' ' . $n($y) . ')' . ($k < 1 ? ' scale(' . round($k, 3) . ')' : '') . '">' . $d . '</g>';
      $y += ($h + 8) * $k;
    }
    $x += $gw + 10;
  }
  return [$x - 10, '<g fill="none" stroke="var(--k)" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round">' . $o . '</g>'];
}
// A name in its cartouche: [width, 150, drawing].
function hg_cartouche($ids) {
  [$x, $o] = hg_row($ids, 42, 25);
  $w = round($x + 56, 1);
  return [$w, 150, hg_ring($w) . $o];
}
// The ring of rope around a name, with its straight end. A whole number of twists goes around it.
function hg_ring($w) {
  $c = min(56, ($w - 29) / 2);
  $round = 10 * round((2 * ($w - 29 - 2 * $c) + 2 * (132 - 2 * $c) + 2 * M_PI * $c) / 10);
  $r = '<rect x="9" y="9" width="' . ($w - 29) . '" height="132" rx="56"';
  $b = '<path d="M' . ($w - 10) . ' 9V141"';
  $o = $r . ' fill="var(--in)" stroke="var(--k)" stroke-width="16"/>' . $r . ' fill="none" stroke="var(--go)" stroke-width="11"/>' . $r . ' fill="none" stroke="var(--gd)" stroke-width="11" pathLength="' . $round . '" stroke-dasharray="2 8"/>';
  return $o . $b . ' stroke="var(--k)" stroke-width="18" stroke-linecap="round"/>' . $b . ' stroke="var(--go)" stroke-width="12.5" stroke-linecap="round"/>' . $b . ' stroke="var(--gd)" stroke-width="12.5" stroke-dasharray="2 8"/>';
}
// Signs without a ring, $z times their size, in the colors around them.
function hg_word($ids, $z = .5) {
  [$w, $o] = hg_row($ids, 3, 3);
  return '<svg viewBox="0 0 ' . round($w + 3, 1) . ' 106" width="' . round(($w + 3) * $z) . '" height="' . round(106 * $z) . '" aria-hidden="true">' . $o . '</svg>';
}
// A number: the biggest signs first, each as often as it is needed, many small ones in two rows (as in the script).
function hg_number($n, $z = .5) {
  global $HG_SIGNS;
  $x = 3; $o = '';
  foreach ([100000 => '100000', 10000 => '10000', 1000 => '1000', 100 => 'o', 10 => '10', 1 => '1'] as $v => $id) {
    $c = intdiv($n, $v);
    $n %= $v;
    if (!$c) continue;
    [$w, $h, $d] = $HG_SIGNS[$id];
    $rows = $h > 90 || $c <= ($v === 1 ? 4 : 2) ? 1 : 2;
    $top = (int) ceil($c / $rows);
    $gap = $v === 1 ? 10 : 5;
    $y = 3 + (100 - $rows * $h - ($rows - 1) * 6) / 2;
    for ($k = 0; $k < $c; $k++) {
      $r = intdiv($k, $top);
      $m = $r ? $c - $top : $top;
      $o .= '<g transform="translate(' . round($x + ($k - $r * $top) * ($w + $gap) + ($top - $m) * ($w + $gap) / 2, 1) . ' ' . round($y + $r * ($h + 6), 1) . ')">' . $d . '</g>';
    }
    $x += $top * ($w + $gap) - $gap + 14;
  }
  return '<svg viewBox="0 0 ' . round($x - 11, 1) . ' 106" width="' . round(($x - 11) * $z) . '" height="' . round(106 * $z) . '" aria-hidden="true"><g fill="none" stroke="var(--k)" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round">' . $o . '</g></svg>';
}
// Black lines on white, to print and to color in.
const HG_LINES = 'k:#222;r:#fff;o:#fff;s:#fff;b:#fff;l:#222;g:#fff;d:#fff;w:#fff;go:#fff;gd:#222;in:#fff';
// Two printables, for classroom.php (which knows what each entry is). Only words whose signs stand for one letter each.
function hg_sheets($nameLine) {
  $chart = '';
  foreach (HG_ALPHABET as $letter => [$ids, $what]) $chart .= '<li>' . hg_word(explode(' ', $ids), .5) . '<b>' . $letter . '</b> ' . h($what) . '</li>';
  $wordList = ['gold' => 'g o l d', 'lion' => 'l i o n', 'ship' => 'sh i p', 'sand' => 's a n d', 'boat' => 'b o a t', 'tomb' => 't o m b'];
  $words = implode('', array_map(fn($ids) => '<li>' . hg_word(explode(' ', $ids), .56) . '<span></span></li>', $wordList));
  $lines = fn($html, $cls = '') => '<div class="hgs' . $cls . '" style="' . hg_style(HG_LINES) . '">' . $html . '</div>';
  $signs = '';
  foreach (HG_NUMBERS as $n => [$id, $what]) $signs .= '<li>' . hg_number($n, .56) . '<b>' . number_format($n) . '</b> ' . h($what) . '</li>';
  $read = [24, 136, 1312, 2203, 10041, 120000];
  $write = [17, 209, 1450, 30012];
  $sum = [[37, 25], [168, 54]];
  $li = fn($list, $f) => implode('', array_map(fn($n) => '<li>' . $f($n) . '</li>', $list));
  return [
    ['hieroglyph-alphabet', 'Hieroglyphs', 'Hieroglyph alphabet', 'Hieroglyphics alphabet printable: write your name',
      'A free printable Egyptian hieroglyph alphabet: a sign for every letter to color in, a cartouche for your name and six words to read. One page, with an answer key.',
      '2-7', '20 minutes',
      $nameLine . '<h2>Write like a scribe</h2><p class="sheet-do">One sign for each sound. Color them in if you like.</p>'
        . $lines('<ul class="hgs-abc">' . $chart . '</ul>'
        . '<h3>1. Write your name. A cartouche is the ring around a royal name.</h3><svg class="hgs-ring" viewBox="0 0 900 150" aria-hidden="true">' . hg_ring(900) . '</svg>'
        . '<h3>2. Read these six words.</h3><ol class="hgs-words">' . $words . '</ol>'
        . '<h3>3. Write a secret word. Can a friend read it?</h3><div class="hgs-box"></div>'),
      '<h2>Answer key: write like a scribe</h2><p><b>2.</b> ' . implode(' · ', array_keys($wordList)) . '</p><p>A name can look different and still be right. Scribes wrote down sounds, and they left most vowels out.</p>'],
    ['egyptian-numbers', 'Hieroglyphs', 'Egyptian numbers', 'Egyptian numbers worksheet with answer key',
      'A free Egyptian numerals worksheet: learn six signs, read and write numbers with them, and add the way a scribe did. One page, with an answer key.',
      '3-7', '20 minutes',
      $nameLine . '<h2>Count like a scribe</h2><p class="sheet-do">Write each sign as often as you need it, the biggest first. There is no zero.</p>'
        . $lines('<ul class="hgs-num">' . $signs . '</ul><p class="hgs-eg"><b>1,234 looks like this:</b> ' . hg_number(1234, .56) . '</p>'
        . '<h3>1. Read these numbers.</h3><ol class="hgs-read">' . $li($read, fn($n) => hg_number($n, .56) . '<span></span>') . '</ol>'
        . '<h3>2. Write these numbers with signs.</h3><ol class="hgs-write">' . $li($write, fn($n) => '<b>' . number_format($n) . '</b><span></span>') . '</ol>'
        . '<h3>3. Add. Ten strokes make one hobble, and ten hobbles make one coil.</h3><ol class="hgs-add">' . $li($sum, fn($s) => hg_number($s[0], .5) . '<b>+</b>' . hg_number($s[1], .5) . '<b>=</b><span></span>') . '</ol>'),
      '<h2>Answer key: Egyptian numbers</h2>' . $lines('<p><b>1.</b> ' . implode(' · ', array_map('number_format', $read)) . '</p><ol class="hgs-read hgs-key">' . $li($write, fn($n) => '<b>' . number_format($n) . '</b> ' . hg_number($n, .5)) . $li($sum, fn($s) => '<b>' . $s[0] . ' + ' . $s[1] . ' = ' . ($s[0] + $s[1]) . '</b> ' . hg_number($s[0] + $s[1], .5)) . '</ol>')],
  ];
}
// A cartouche as a picture of its own, colors and all.
function hg_svg($ids, $alt = '', $cls = '') {
  [$w, $h, $d] = hg_cartouche($ids);
  return '<svg' . ($cls ? ' class="' . $cls . '"' : '') . ' viewBox="0 0 ' . round($w, 1) . ' ' . $h . '" style="' . hg_style() . '"' . ($alt ? ' role="img" aria-label="' . h($alt) . '"' : ' aria-hidden="true"') . '>' . $d . '</svg>';
}
// The maker, small: a text box beside the picture.
function hg_mini($id, $look, $title, $text, $label) {
  return '<section class="wrap hg-mini" data-hiero="small" data-look="' . $look . '" data-example="Samuel" aria-labelledby="' . $id . '-h"><div class="hg-mini-ask"><h2 id="' . $id . '-h">' . h($title) . '</h2><p>' . h($text) . '</p>'
    . '<form><label for="' . $id . '">' . h($label) . '</label><input id="' . $id . '" class="hg-in" type="text" maxlength="24" placeholder="Samuel" autocomplete="off" autocapitalize="words" spellcheck="false" enterkeyhint="done"></form>'
    . '<p class="hg-mini-go"><a class="btn" href="/play/hieroglyphs/" data-big>Save it or print it</a></p></div><div class="hg-stage" data-on="' . $look . '">' . hg_svg(['s', 'a', 'm', 'w', 'y', 'l'], 'Samuel in hieroglyphs') . '</div></section>';
}

// ---------- Where Egypt's obelisks stand today: one picture, all to the same scale ----------
// [height of the stone in meters, the same in feet, city, when it came, one short line]. In the order in which they moved.
const OBELISKS = [
  [20.7, 68, 'Cairo', 'Never moved', 'The oldest one still standing, about 3,900 years old'],
  [29.5, 97, 'Karnak', 'Never moved', 'Raised by Hatshepsut, a woman pharaoh'],
  [25.5, 84, 'Rome', 'About AD 40', 'In front of St. Peter\'s'],
  [32.2, 106, 'Rome', '357', 'The tallest of all, at the Lateran'],
  [18.5, 61, 'Istanbul', '390', 'Its lower part is lost'],
  [9, 30, 'Dorset', '1821', 'At Kingston Lacy in England. It helped people read hieroglyphs'],   // with its base and steps, as its owner measures it (National Trust, object 1257614.1); the stone alone is not published
  [23, 75, 'Paris', '1836', 'Its twin still stands at Luxor'],
  [20.9, 69, 'London', '1878', 'Nicknamed Cleopatra\'s Needle'],
  [21, 69, 'New York', '1881', 'In Central Park. The twin of London\'s'],
];
// The stone, once: every obelisk of the row is this drawing in its own size. The front has real signs, in one dark color.
function obelisk_stone() {
  global $HG_SIGNS;
  $n = fn($x) => rtrim(rtrim(number_format($x, 1, '.', ''), '0'), '.');
  $o = ''; $y = 104; $z = .5;
  // from the top down: single signs, and a name in its ring
  $put = function ($ids) use (&$o, &$y, $z, $HG_SIGNS, $n) {
    foreach (explode(' ', $ids) as $id) { [$w, $h] = $HG_SIGNS[$id]; $k = min($z, 52 / $w); $o .= '<use href="#hg-' . $id . '" x="' . $n(50 - $w * $k / 2) . '" y="' . $n($y) . '" width="' . $n($w * $k) . '" height="' . $n($h * $k) . '"/>'; $y += $h * $k + 10; }
  };
  $put('m n r y');
  $top = $y; $y += 14; $put('i t w s'); $o .= '<rect x="17" y="' . $n($top) . '" width="66" height="' . $n($y - $top) . '" rx="30" fill="none" stroke="var(--k)" stroke-width="5"/><path d="M17 ' . $n($y + 6) . 'H83" stroke="var(--k)" stroke-width="6" stroke-linecap="round"/>'; $y += 24;
  $put('b k a n h d m');
  $front = 'M16 78H84L100 1000H0Z'; $side = 'M84 78L103 68L124 988L100 1000Z'; $tip = 'M16 78L57 0L84 78Z'; $tipSide = 'M84 78L57 0L103 68Z';
  return '<svg width="0" height="0" style="position:absolute" aria-hidden="true"><symbol id="ob-stone" viewBox="-3 -3 130 1006"><path d="' . $side . '" fill="#a9604f"/><path d="' . $front . '" fill="#d3927f"/><path d="' . $tipSide . '" fill="#c9912f"/><path d="' . $tip . '" fill="#f6cf5b"/>'
    . $o . '<path d="' . $front . $side . $tip . $tipSide . '" fill="none" stroke="#6b2f27" stroke-width="4.5" stroke-linejoin="round"/></symbol></svg>';
}
function obelisk_row() {
  $o = '<li class="ob-you"><span class="ob-pic"><svg viewBox="0 0 106 32" style="--ow:10.6;--oh:3.2" aria-hidden="true"><path d="M2 5C2 2.5 3.5 1 6 1H86C89 1 90 3 91 7L93 15L103 17C105 17.5 105.5 19 105.5 21V27H2Z" fill="#f2b52b" stroke="#6b4a10" stroke-width="1.2"/><path d="M7 6H17V14H7ZM20 6H30V14H20ZM33 6H43V14H33ZM46 6H56V14H46ZM59 6H69V14H59ZM74 6H85L87.5 15H74Z" fill="#cfe9f5" stroke="#6b4a10"/><path d="M2 19H105" stroke="#222" stroke-width="1.4"/><circle cx="22" cy="27" r="4.8" fill="#2b2b2b"/><circle cx="22" cy="27" r="2" fill="#bbb"/><circle cx="89" cy="27" r="4.8" fill="#2b2b2b"/><circle cx="89" cy="27" r="2" fill="#bbb"/></svg></span><b>Bus</b><i>for size</i><span class="ob-m">3 m<small>10 ft</small></span></li>';
  foreach (OBELISKS as [$m, $ft, $city, $when, $line]) $o .= '<li><span class="ob-pic"><svg viewBox="-3 -3 130 1006" style="--ow:' . round($m * .13, 2) . ';--oh:' . $m . '" aria-hidden="true"><use href="#ob-stone"/></svg></span><b>' . h($city) . '</b><i>' . h($when) . '</i><span class="ob-m">' . $m . ' m<small>' . $ft . ' ft</small></span><small class="ob-line">' . h($line) . '</small></li>';
  // the biggest one, which never left the rock: it lies on its side, to the same scale
  $rock = '<svg class="ob-lying" viewBox="0 0 430 58" style="--ow:43;--oh:5.8" aria-hidden="true"><path d="M0 0H430V58H0Z" fill="#b98474"/><path d="M8 30L46 12H420V48H46Z" fill="#8a5447"/><path d="M12 29L48 14L418 9V43L48 41Z" fill="#dca694" stroke="#6b2f27" stroke-width="1.5" stroke-linejoin="round"/><path d="M48 14V41" stroke="#6b2f27" stroke-width="1.2"/><path d="M252 11L262 20L255 28L268 35L262 42M262 20L281 24L292 19" fill="none" stroke="#4a1d16" stroke-width="2.2" stroke-linejoin="round"/></svg>';
  return '<section class="wrap ob" aria-labelledby="ob-h"><h2 id="ob-h">Where did Egypt\'s obelisks go?</h2><p class="ob-lead">All drawn to the same scale, in the order they moved.</p>'
    . obelisk_stone() . '<ol class="ob-row">' . $o . '</ol>'
    . '<div class="ob-rock"><span class="ob-lie">' . $rock . '</span><p><strong>The biggest one never stood up.</strong> The Unfinished Obelisk still lies in its quarry at Aswan. It is 42 m (137 ft) long, and it cracked while workers were cutting it free.</p></div>'
    . '<p class="ob-note">Heights are of the stone alone, without its base. Only the one in Dorset is measured with it.</p></section>';
}

// What two places of Ancient Egypt show besides their text: under the picture at the top, and at the end.
$hgWrap = fn($html, $signs = true) => '<div class="hg-page" style="' . hg_style() . '">' . ($signs ? hg_sprite() : '') . $html . '</div>';
$PLACE_EXTRAS = [
  'egypt/scribe-school' => ['top' => $hgWrap(hg_mini('hg-scribe', 'papyrus', 'Write your name like a scribe', 'Each sign stands for a sound. The oval is a cartouche, a ring for a royal name.', 'Your name')), 'css' => ['hieroglyphs'], 'js' => ['hieroglyphs']],
  'egypt/obelisk' => ['top' => $hgWrap(obelisk_row()), 'end' => $hgWrap(hg_mini('hg-ob', 'obelisk', 'Put your name on an obelisk', 'Obelisks stood in pairs at a temple gate, with the ruler\'s name carved from top to bottom.', 'Your name'), false), 'css' => ['hieroglyphs'], 'js' => ['hieroglyphs']],
];

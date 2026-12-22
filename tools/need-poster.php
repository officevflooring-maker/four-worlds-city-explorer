<?php
// The page behind the pictures of "10 things every city needs" (tools/make-need-poster.sh photographs it with Chrome):
//   php tools/need-poster.php poster   the wall poster, letter paper upright (1020 x 1320, taken at twice the size)
//   php tools/need-poster.php og       the sharing picture of /teachers/what-does-a-city-need/ (1200 x 630)
// The words and pictures come from $CITY_NEEDS in build/teach.php, so the poster and the page never disagree.
require __DIR__ . '/../build/teach.php';
$kind = $argv[1] ?? 'poster';
$art = 'file:///' . str_replace('\\', '/', realpath(__DIR__ . '/../public/assets'));
$cells = '';
$n = 0;
foreach ($CITY_NEEDS as [$name, $short, , $buildings, $pic]) {
  $n++;
  $e = fn($s) => htmlspecialchars($s, ENT_QUOTES);
  $img = '<img src="' . "$art/worlds/$pic-480.webp" . '" alt="">';
  $cells .= $kind === 'og'
    ? "<li>$img<span>{$e($short)}</span></li>"
    : "<li>$img<div><h2><b>$n</b> {$e($name)}</h2><p><em>Look for:</em> {$e(lcfirst($buildings))}</p></div></li>";
}
$size = $kind === 'og' ? '1200px;height:630px' : '1020px;height:1320px';
$top = $kind === 'og'
  ? '<h1>What does a city need?</h1>'
  : '<p class="q">What does a city need to function?</p><h1>10 things every city needs</h1>';
$foot = $kind === 'og' ? '' : "<footer><img src=\"$art/brand/aoc-icon-64.webp\" alt=\"\"><span><strong>The Atlas of Cities</strong> · atlasofcities.org · free to print and share for teaching</span></footer>";
echo <<<HTML
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>10 things every city needs</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { width: $size; overflow: hidden; background: #fff; color: #17202b; font: 19px/1.35 system-ui, "Segoe UI", Arial, sans-serif; display: flex; flex-direction: column; }
h1, h2, .q { font-family: "Palatino Linotype", Palatino, Georgia, serif; }
ol { list-style: none; display: grid; }
img { object-fit: contain; }
.poster { padding: 40px 48px 26px; }
.poster .q { color: #a63d1a; font-size: 29px; font-weight: 700; text-align: center; }
.poster h1 { margin: 2px 0 20px; font-size: 68px; line-height: 1.05; letter-spacing: -.01em; text-align: center; }
.poster ol { flex: 1; grid-template-columns: 1fr 1fr; gap: 12px; }
.poster li { display: grid; grid-template-columns: 176px 1fr; align-items: center; gap: 12px; padding: 8px 14px 8px 10px; border: 2px solid #e4dfd4; border-radius: 18px; }
.poster li img { width: 176px; height: 176px; }
.poster h2 { font-size: 29px; line-height: 1.12; }
.poster h2 b { display: inline-grid; place-items: center; width: 36px; height: 36px; margin-right: 2px; border-radius: 50%; background: #23396b; color: #fff; font: 700 20px/1 system-ui, "Segoe UI", Arial, sans-serif; vertical-align: 3px; }
.poster p { margin-top: 8px; color: #3b4655; }
.poster em { color: #23396b; font-style: normal; font-weight: 700; }
.poster .q { margin: 0; }
footer { display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 16px; color: #536072; font-size: 17px; }
footer img { width: 34px; height: 34px; }
footer strong { color: #17202b; }
.og { padding: 34px 40px 26px; background: #fbf5e8; }
.og h1 { margin-bottom: 18px; font-size: 76px; line-height: 1; letter-spacing: -.01em; text-align: center; }
.og ol { flex: 1; grid-template-columns: repeat(5, 1fr); gap: 14px; }
.og li { display: flex; flex-direction: column; align-items: center; justify-content: space-between; padding: 8px 6px 12px; border-radius: 18px; background: #fff; box-shadow: 0 2px 8px rgb(60 40 0 / .12); }
.og li img { width: 160px; height: 160px; }
.og li span { font: 700 27px/1 "Palatino Linotype", Palatino, Georgia, serif; }
</style></head>
<body class="$kind">$top<ol>$cells</ol>$foot</body></html>
HTML;

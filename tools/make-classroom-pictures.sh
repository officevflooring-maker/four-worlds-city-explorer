#!/usr/bin/env bash
# Makes the pictures of the classroom pages, from the built site in public/:
#   public/assets/sheets/<printable>.webp   a small picture of every printable, the way it comes out of the printer
#   public/assets/sheets/fact-<world>.webp   the same for one place of each world (FACT_SHEETS in build/teach.php)
#   public/assets/cities/<city>-*.webp   the City Builder's example cities (EXAMPLE_CITIES in build/cities.php)
#   public/assets/cities/seven-worlds-*.webp   the city of the home page (HOME_CITY in the same file), also with empty roads by day and at night: seven-worlds-quiet-*, seven-worlds-night-*
#   public/assets/cities/life.webp, life-night.webp, life-mask.webp   everyone who moves through it (build/living.php, tools/make-living-city.py)
#   public/assets/challenges/<challenge>.webp   the small town of every City Builder challenge (CHALLENGES in the same file)
#   public/assets/og/city-builder.jpg   the sharing picture of the City Builder and its challenges
#   public/assets/og/design-a-city-project.jpg   that guide's sharing picture
#   public/assets/og/biomimicry-examples.jpg   the sharing picture of /teachers/biomimicry-examples-for-students/
#   public/assets/og/hieroglyphs.jpg   the sharing picture of /play/hieroglyphs/
#   public/assets/og/chariot-race.jpg   the sharing picture of /play/chariot-race/
#   public/assets/og/coat-of-arms.jpg   the sharing picture of /play/coat-of-arms/
#   public/assets/og/mosaic.jpg   the sharing picture of /play/mosaic/
#   public/assets/classmap/<n>-*.webp, <n>-night-*.webp   the cities of the example class on the class map (CLASS_CITIES in build/cities.php), on nothing
#   public/assets/classmap/map-*.webp and public/assets/og/class-map.jpg   all of them on one map, and the same with a title, for sharing
#   public/assets/units/<week>-plan.webp, -try.webp, -mine.webp   the three sheets every unit study prints of its own page (build/unitpages.php)
#   public/assets/og/unit-<week>.jpg   the sharing picture of that unit study
# Run it after adding or changing a printable or an example city: build the site, run this, then build the site again.
# "bash tools/make-classroom-pictures.sh sheets" makes only the first kind, "... cities" only the example cities and their share pictures, "... home" only the home page's city, "... challenges" only the challenges, "... names" only the hieroglyphs, "... race" only the chariot race, "... arms" only the coat of arms, "... mosaic" only the Roman mosaic, "... units" only the unit studies, "... class" only the class map. Needs php, node, Chrome, ffmpeg with libwebp, and for the home page's city python with Pillow and numpy.
set -euo pipefail
cd "$(dirname "$0")/.."
PORT=8127
TMP="$(mktemp -d)"
php -S 127.0.0.1:$PORT -t public >/dev/null 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null; rm -rf "$TMP"' EXIT
php -r '
  require "build/teach.php";
  $jobs = [];
  // letter paper at 96 dots an inch, with the printer margins
  $what = $argv[2] ?? "all";
  if ($what === "all" || $what === "sheets") foreach (glob("public/teachers/worksheets/*/index.html") as $f) {
    $slug = basename(dirname($f));
    $jobs[] = ["name" => $slug, "path" => "/teachers/worksheets/$slug/", "w" => 816, "h" => 1056, "steps" => [["media" => "print"],
      ["js" => "document.body.style.cssText=\"padding:38px;background:#fff\"", "quiet" => true], ["wait" => 400], ["shot" => "$slug.png"]]];
  }
  if ($what === "all" || $what === "sheets") foreach (FACT_SHEETS as $w => $s) $jobs[] = ["name" => "fact-$w", "path" => "/worlds/$w/$s/", "w" => 816, "h" => 1056, "steps" => [["media" => "print"],
    ["js" => "document.body.style.cssText=\"padding:38px;background:#fff\";document.querySelectorAll(\".b-hero img,.b-grid img\").forEach(i=>i.loading=\"eager\")", "quiet" => true], ["wait" => 700], ["shot" => "fact-$w.png"]]];
  // the City Builder draws its example cities; each picture is caught before it is saved, without the words and the sky
  $catch = "CanvasRenderingContext2D.prototype.fillText=function(){};HTMLCanvasElement.prototype.toBlob=function(f){window.cityPicture=this.toDataURL();f(null)};"
    . "(function(p,fill){p.fillRect=function(x,y,w,h){if(this.canvas.width!==1600||w!==1600)fill.call(this,x,y,w,h)}})(CanvasRenderingContext2D.prototype,CanvasRenderingContext2D.prototype.fillRect);";
  // at night without the stars and the moon, too: nothing else on that canvas is filled the way it stands
  $dark = "localStorage.setItem(\"atlas.night\",\"true\");(function(p,fill){p.fill=function(){if(this.canvas.width!==1600||!this.getTransform().isIdentity)fill.apply(this,arguments)}})(CanvasRenderingContext2D.prototype,CanvasRenderingContext2D.prototype.fill);";
  $draw = fn($name, $code, $png, $more = "") => ["name" => $name, "path" => "/play/city-builder/#city=" . $code, "w" => 1366, "h" => 700,
    "init" => "localStorage.setItem(\"atlas.life\",\"false\");localStorage.removeItem(\"atlas.night\");" . $catch . $more, "steps" => [["wait" => 900], ["click" => "[data-act=picture]"], ["wait" => 3000], ["save" => $png, "from" => "window.cityPicture"]]];
  if ($what === "all" || $what === "home") {
    require "build/living.php";
    $jobs[] = $draw("seven-worlds", HOME_CITY, "seven-worlds.png");
    foreach (living_drawings() as $id => $code) $jobs[] = $draw($id, $code, "$id.png", str_starts_with($id, "front") ? "CanvasRenderingContext2D.prototype.fillRect=function(){};" : (str_ends_with($id, "night") ? $dark : ""));
  }
  if ($what === "all" || $what === "challenges") foreach (CHALLENGES as $id => $c) $jobs[] = $draw("challenge-$id", $c[6], "challenge-$id.png");
  if ($what === "all" || $what === "cities") {
    foreach (EXAMPLE_CITIES as $slug => $c) $jobs[] = $draw($slug, $c[4], "map-$slug.png");
    // three of them with a title, for sharing
    $pics = "";
    foreach (["aurelia" => "left:-60px;top:140px;width:640px", "red-valley" => "right:-60px;top:140px;width:640px", "oakwell" => "left:200px;top:142px;width:800px"] as $slug => $place)
      $pics .= "<img style=\"$place\" src=\"file:///" . str_replace("\\", "/", $argv[1]) . "/map-$slug.png\">";
    file_put_contents($argv[1] . "/builder.html", "<!doctype html><meta charset=\"utf-8\"><style>body{position:relative;margin:0;width:1200px;height:630px;background:#fbf5e8;color:#17202b;font-family:Georgia,serif;overflow:hidden}h1{position:absolute;left:48px;top:30px;margin:0;font-size:88px;line-height:1.05}img{position:absolute}"
      . "p{position:absolute;left:50px;bottom:26px;margin:0;font-size:30px;font-weight:bold;color:#23396b}</style><h1>Build your own city</h1>$pics<p>The Atlas of Cities</p>");
    $jobs[] = ["name" => "builder", "path" => "file:///" . str_replace("\\", "/", $argv[1]) . "/builder.html", "w" => 1200, "h" => 630, "steps" => [["wait" => 700], ["shot" => "builder.png"],
      // and without it, wider, on the pale sky: the picture at the top of the challenges guide
      ["js" => "document.querySelectorAll(\"h1,p\").forEach(e=>e.remove());document.body.style.cssText=\"height:500px;background:linear-gradient(#e8eff7,#f7f5f0)\";document.querySelectorAll(\"img\").forEach(i=>{i.style.top=parseInt(i.style.top)-104+\"px\"})", "quiet" => true],
      ["size" => [1200, 500]], ["wait" => 300], ["shot" => "three.png"]], "dpr" => 2];
  }
  // six of the biomimicry drawings (tools/nature-art.py) with a title, for sharing
  if ($what === "all") {
    $by = array_column(array_merge(...array_values($NATURE)), null, 0);
    $cells = "";
    foreach (["kingfisher" => "Bullet train", "burr" => "Velcro", "termites" => "Cool building", "bird" => "Airplane", "comb" => "Strong panel", "whale" => "Fan blades"] as $art => $made)
      $cells .= "<li><img src=\"file:///" . str_replace("\\", "/", getcwd()) . "/public/assets/nature/$art.svg\"><span>" . $by[$art][1] . "</span><span>$made</span></li>";
    file_put_contents($argv[1] . "/bio.html", "<!doctype html><meta charset=\"utf-8\"><style>body{margin:0;width:1200px;height:630px;background:#fbf5e8;color:#17202b;font-family:Georgia,serif;overflow:hidden}h1{margin:34px 48px 0;font-size:74px;line-height:1.05}"
      . "ul{list-style:none;display:grid;grid-template-columns:repeat(3,1fr);gap:18px 26px;margin:26px 48px 0;padding:0}li{display:grid;grid-template-columns:1fr 1fr;font-size:25px;font-weight:bold;text-align:center}img{grid-column:1/3;width:100%;margin-bottom:6px}p{margin:22px 50px 0;font-size:30px;font-weight:bold;color:#23396b}</style>"
      . "<h1>20 biomimicry examples</h1><ul>$cells</ul><p>The Atlas of Cities</p>");
    $jobs[] = ["name" => "bio", "path" => "file:///" . str_replace("\\", "/", $argv[1]) . "/bio.html", "w" => 1200, "h" => 630, "steps" => [["wait" => 500], ["shot" => "bio.png"]]];
  }
  // a name in hieroglyphs on a painted wall, and the scribe who wrote it
  if ($what === "all" || $what === "names") {
    function h($s) { return htmlspecialchars((string)$s); }
    require "build/hieroglyphs.php";
    $signs = ["s", "a", "m", "w", "y", "l"];
    $z = 842 / hg_cartouche($signs)[0];
    $x = 42;
    $letters = "";
    foreach (hg_groups($signs) as $k => [, $w]) { $letters .= "<b style=\"left:" . round(306 + ($x + $w / 2) * $z) . "px\">" . "SAMUEL"[$k] . "</b>"; $x += $w + 10; }
    $band = "repeating-linear-gradient(90deg,#2a7fa8 0 30px,#fff2cf 30px 60px,#5a9b57 60px 90px,#fff2cf 90px 120px,#b8562c 120px 150px,#fff2cf 150px 180px,#e5a93a 180px 210px,#fff2cf 210px 240px)";
    file_put_contents($argv[1] . "/names.html", "<!doctype html><meta charset=\"utf-8\"><style>body{position:relative;margin:0;width:1200px;height:630px;background:$band 0 0/100% 24px no-repeat,$band 0 100%/100% 24px no-repeat,#efd9a6;color:#3a2413;font-family:Georgia,serif;overflow:hidden}"
      . "h1{margin:0;padding:62px 0 0;font-size:68px;line-height:1;text-align:center}svg{position:absolute;left:306px;top:186px;width:842px}b{position:absolute;top:408px;font-size:60px;line-height:1;transform:translateX(-50%);color:#b8562c}img{position:absolute;left:-108px;top:118px;width:512px}p{position:absolute;right:54px;bottom:52px;margin:0;font-size:34px;font-weight:bold;color:#23396b}</style>"
      . "<h1>Write your name in hieroglyphs</h1><img src=\"file:///" . str_replace("\\", "/", getcwd()) . "/public/assets/worlds/egypt/people-2-512.webp\">" . hg_svg($signs) . $letters . "<p>The Atlas of Cities</p>");
    $jobs[] = ["name" => "names", "path" => "file:///" . str_replace("\\", "/", $argv[1]) . "/names.html", "w" => 1200, "h" => 630, "steps" => [["wait" => 500], ["shot" => "names.png"]]];
  }
  // the circus with its four chariots (build/race.php writes the picture)
  if ($what === "all" || $what === "race") {
    file_put_contents($argv[1] . "/race.html", "<!doctype html><meta charset=\"utf-8\"><style>body{position:relative;margin:0;width:1200px;height:630px;background:#fbf5e8;color:#3a2413;font-family:Georgia,serif;overflow:hidden}h1{margin:0;padding:34px 0 0 44px;font-size:92px;line-height:1}img{position:absolute;left:30px;bottom:26px;width:1140px}p{position:absolute;right:46px;top:72px;margin:0;font-size:34px;font-weight:bold;color:#23396b}</style>"
      . "<h1>Race a chariot</h1><p>The Atlas of Cities</p><img src=\"file:///" . str_replace("\\", "/", getcwd()) . "/public/assets/race/race-day.svg\">");
    $jobs[] = ["name" => "race", "path" => "file:///" . str_replace("\\", "/", $argv[1]) . "/race.html", "w" => 1200, "h" => 630, "steps" => [["wait" => 500], ["shot" => "race.png"]]];
  }
  // the coat of arms its maker begins with, and three shields made with it (build/arms.php writes the pictures)
  if ($what === "all" || $what === "arms") {
    $dir = "file:///" . str_replace("\\", "/", getcwd()) . "/public/assets/arms";
    $pics = "<img style=\"left:612px;top:16px;width:574px\" src=\"$dir/maker.svg\">";
    foreach ([1, 3, 2] as $k => $i) $pics .= "<img style=\"left:" . (54 + 158 * $k) . "px;top:336px;width:138px\" src=\"$dir/show-$i.svg\">";
    file_put_contents($argv[1] . "/arms.html", "<!doctype html><meta charset=\"utf-8\"><style>body{position:relative;margin:0;width:1200px;height:630px;background:linear-gradient(#cfe6f2,#f4f3e6 72%,#c9dba9 72%,#dbe8c3);color:#17202b;font-family:Georgia,serif;overflow:hidden}h1{position:absolute;left:54px;top:36px;width:500px;margin:0;font-size:86px;line-height:1.04}img{position:absolute}p{position:absolute;left:56px;bottom:34px;margin:0;font-size:34px;font-weight:bold;color:#23396b}</style>"
      . "<h1>Make your own coat of arms</h1>$pics<p>The Atlas of Cities</p>");
    $jobs[] = ["name" => "arms", "path" => "file:///" . str_replace("\\", "/", $argv[1]) . "/arms.html", "w" => 1200, "h" => 630, "steps" => [["wait" => 500], ["shot" => "arms.png"]]];
  }
  // the floor its maker begins with, in the room of a villa (the page paints it), and three small floors
  if ($what === "all" || $what === "mosaic") {
    $jobs[] = ["name" => "mosaic-room", "path" => "/play/mosaic/", "w" => 1366, "h" => 900, "dpr" => 2, "init" => "localStorage.clear()",
      "steps" => [["wait" => 1200], ["click" => "[data-look=villa]"], ["wait" => 1200], ["save" => "mosaic-room.png", "from" => "document.querySelector(\".mo-stage canvas\").toDataURL()"]]];
    $pics = "";
    foreach (["peacock", "knot", "swirl"] as $k => $n) $pics .= "<img class=\"s\" style=\"left:" . (56 + 154 * $k) . "px\" src=\"file:///" . str_replace("\\", "/", getcwd()) . "/public/assets/mosaic/$n-160.webp\">";
    file_put_contents($argv[1] . "/mosaic.html", "<!doctype html><meta charset=\"utf-8\"><style>body{position:relative;margin:0;width:1200px;height:630px;background:linear-gradient(#fbf5e6,#ecdcb9) 0 -16px/100% 690px;color:#3a2413;font-family:Georgia,serif;overflow:hidden}h1{position:absolute;left:54px;top:44px;width:500px;margin:0;font-size:75px;line-height:1.05}.r{position:absolute;right:-8px;top:-16px;width:690px}.s{position:absolute;top:350px;width:128px;border:5px solid #a5301f;border-radius:4px}p{position:absolute;left:56px;bottom:30px;margin:0;font-size:32px;font-weight:bold;color:#23396b}</style>"
      . "<img class=\"r\" src=\"file:///" . str_replace("\\", "/", $argv[1]) . "/mosaic-room.png\"><h1>Make your own Roman mosaic</h1>$pics<p>The Atlas of Cities</p>");
    $jobs[] = ["name" => "mosaic", "path" => "file:///" . str_replace("\\", "/", $argv[1]) . "/mosaic.html", "w" => 1200, "h" => 630, "steps" => [["wait" => 600], ["shot" => "mosaic.png"]]];
  }
  // a unit study: its three sheets as they are printed, and those sheets beside a painting of the week, for sharing
  if ($what === "all" || $what === "units") foreach (glob("public/teachers/homeschool/*-unit-study/index.html") as $f) {
    $html = file_get_contents($f);
    preg_match("~<section class=.tu. id=.([a-z-]+)~", $html, $id);
    preg_match("~<h1>(.*?)</h1>~", $html, $h1);
    preg_match("~up-pic.><img src=.([^ ?]+)-600~", $html, $art);
    $id = $id[1];
    $steps = [["js" => "document.querySelectorAll(\"img\").forEach(i=>i.loading=\"eager\")", "quiet" => true], ["wait" => 2500], ["media" => "print"]];
    foreach (["plan", "try", "mine"] as $own) {
      $no = implode(" ", array_map(fn($o) => "no-$o", array_diff(["plan", "try", "mine"], [$own])));
      array_push($steps, ["js" => "document.body.style.cssText=\"padding:38px;background:#fff\";document.body.classList.remove(\"no-plan\",\"no-try\",\"no-mine\");\"print-pack $no\".split(\" \").forEach(c=>document.body.classList.add(c))", "quiet" => true], ["wait" => 300], ["shot" => "unit-$id-$own.png"]);
    }
    $jobs[] = ["name" => "unit-$id", "path" => "/teachers/homeschool/" . basename(dirname($f)) . "/", "w" => 816, "h" => 1056, "steps" => $steps];
    $here = "file:///" . str_replace("\\", "/", getcwd()) . "/public";
    $tmp = "file:///" . str_replace("\\", "/", $argv[1]);
    $pics = "";
    foreach (["plan" => "left:52px;transform:rotate(-4deg)", "try" => "left:246px;transform:rotate(1.5deg)", "mine" => "left:440px;transform:rotate(5deg)"] as $own => $place) $pics .= "<img class=\"s\" style=\"$place\" src=\"$tmp/unit-$id-$own.png\">";
    file_put_contents($argv[1] . "/unit-$id.html", "<!doctype html><meta charset=\"utf-8\"><style>body{position:relative;margin:0;width:1200px;height:630px;background:#fbf5e8;color:#17202b;font-family:Georgia,serif;overflow:hidden}h1{position:relative;width:530px;margin:0;padding:42px 0 0 52px;font-size:72px;line-height:1.06}h1+p{position:relative;margin:16px 0 0 54px;font-size:29px;font-weight:bold;color:#7a5410}"
      . ".p{position:absolute;right:0;top:0;width:612px;height:630px;object-fit:cover}.s{position:absolute;top:346px;width:186px;border:1px solid #d9ceb8;background:#fff;box-shadow:0 8px 22px rgb(20 32 57/.34)}.n{position:absolute;right:26px;bottom:24px;margin:0;padding:9px 22px;border-radius:99px;background:#fff;font-size:27px;font-weight:bold;color:#23396b}</style>"
      . "<img class=\"p\" src=\"$here$art[1]-1200.webp\"><h1>" . str_replace(" Unit Study", "<br>Unit Study", $h1[1]) . "</h1><p>Five days, free to print</p>$pics<p class=\"n\">The Atlas of Cities</p>");
    $jobs[] = ["name" => "unit-og-$id", "path" => "$tmp/unit-$id.html", "w" => 1200, "h" => 630, "steps" => [["wait" => 700], ["shot" => "unit-og-$id.png"]]];
  }
  // the example class of the class map: its page has the pieces and the painter, so it paints every city by day and at night
  if ($what === "all" || $what === "class") {
    $steps = [["wait" => 800], ["js" => "window.done={};(async()=>{const d=JSON.parse(document.getElementById(\"cm-data\").textContent),W={g:\"egypt\",r:\"roman\",k:\"medieval\",m:\"modern\",e:\"green\",f:\"future\",h:\"heaven\"},P={};"
      . "d.pieces.forEach(x=>{if(x.length>3)P[x[0]]=CityPaint.piece({code:x[0],kind:x[1],src:x[3],needs:x[4],fit:x[5],go:x[6],rear:x[7],lights:x[8],lights2:x[9]},W[x[0][0]],x[2])});"
      . "const A=CityPaint(P,d.bases,()=>false,w=>{const e=document.body.appendChild(document.createElement(\"div\"));e.className=\"world-\"+w;e.innerHTML=\"<div class=city></div>\";const c=getComputedStyle(e.firstChild),v=[\"--road\",\"--curb\"].map(n=>c.getPropertyValue(n).trim());e.remove();return v},{});"
      . "let n=0;for(const c of [...document.querySelectorAll(\".cm-city\")].map(e=>e.dataset.code)){n++;for(const q of [\"\",\"-night\"])done[n+q]=(await A.paint(A.read(c).state,1040,true,!!q,true)).toDataURL()}})();0", "quiet" => true], ["wait" => 25000]];
    foreach (range(1, count(CLASS_CITIES)) as $n) foreach (["", "-night"] as $q) $steps[] = ["save" => "class-$n$q.png", "from" => "done[\"$n$q\"]"];
    $jobs[] = ["name" => "class", "path" => "/teachers/class-map/", "w" => 1366, "h" => 700, "init" => "localStorage.clear()", "steps" => $steps];
    // 14 cities stand in rows of four and three; P is half the width of a plot (build/classmap.php)
    $P = 150;
    $roads = $pics = "";
    for ($c = -650; $c <= 1450; $c += 100) $roads .= "M0 {$c}l1400 700M0 " . ($c + 700) . "l1400 -700";
    $n = 0;
    for ($r = 0; $n < count(CLASS_CITIES); $r++) for ($c = 0; $c < 4 - $r % 2 && $n < count(CLASS_CITIES); $c++) {
      $n++;
      $pics .= "<img style=\"left:" . (2 * $c + .1 + $r % 2) * $P . "px;bottom:" . (500 - (.4 + .9925 + $r / 2) * $P) . "px\" src=\"file:///" . str_replace("\\", "/", $argv[1]) . "/class-$n.png\">";
    }
    file_put_contents($argv[1] . "/class.html", "<!doctype html><meta charset=\"utf-8\"><style>body{position:relative;margin:0;width:1200px;height:630px;background:#fbf5e8;color:#17202b;font-family:Georgia,serif;overflow:hidden}h1{margin:0;padding:34px 0 0 44px;font-size:70px;line-height:1}p{position:absolute;right:26px;bottom:20px;margin:0;padding:6px 18px;border-radius:99px;background:rgb(255 255 255/.94);font-size:26px;font-weight:bold;color:#23396b}"
      . "div{position:absolute;left:0;bottom:0;width:1200px;height:500px;background:#c4dba0;overflow:hidden}svg{position:absolute;left:0;top:" . .4 * $P . "px;width:" . 14 * $P . "px;height:" . 14 * $P . "px;overflow:visible}path{fill:none;stroke:#eadfc2;stroke-width:14}path+path{stroke:#b3a78f;stroke-width:9.4}path+path+path{stroke:#f7f1df;stroke-width:1;stroke-dasharray:6 5.18}img{position:absolute;width:" . 1.8 * $P . "px}</style>"
      . "<h1>Your whole class on one map</h1><div><svg viewBox=\"0 0 1400 1400\"><path d=\"$roads\"/><path d=\"$roads\"/><path d=\"$roads\"/></svg>$pics</div><p>The Atlas of Cities</p>");
    $jobs[] = ["name" => "class-og", "path" => "file:///" . str_replace("\\", "/", $argv[1]) . "/class.html", "w" => 1200, "h" => 630, "dpr" => 2, "steps" => [["wait" => 900], ["shot" => "class-og.png"],
      ["js" => "document.querySelectorAll(\"h1,p\").forEach(e=>e.remove());document.body.style.height=\"500px\"", "quiet" => true], ["size" => [1200, 500]], ["wait" => 300], ["shot" => "class-map.png"]]];
  }
  file_put_contents($argv[1] . "/steps.json", json_encode(["base" => "http://127.0.0.1:'$PORT'", "jobs" => $jobs]));
' "$(cygpath -m "$TMP")" "${1:-all}"
node tools/browser.mjs "$(cygpath -m "$TMP/steps.json")" | grep -v " saved " || true
mkdir -p public/assets/sheets public/assets/cities public/assets/challenges
for f in public/teachers/worksheets/*/index.html; do
  s="$(basename "$(dirname "$f")")"
  [ -f "$TMP/$s.png" ] || continue
  ffmpeg -nostdin -loglevel error -y -i "$TMP/$s.png" -vf "scale=408:-1:flags=lanczos" -c:v libwebp -quality 78 "public/assets/sheets/$s.webp"
done
for f in "$TMP"/fact-*.png; do
  [ -f "$f" ] || continue
  ffmpeg -nostdin -loglevel error -y -i "$f" -vf "scale=408:-1:flags=lanczos" -c:v libwebp -quality 78 "public/assets/sheets/$(basename "$f" .png).webp"
done
# the home page's city, cut to its drawing, with nothing behind it, and everyone who moves through it
[ -f "$TMP/seven-worlds.png" ] && for c in seven-worlds seven-worlds-quiet seven-worlds-night; do
  for w in 1600 1200 900 640; do
    ffmpeg -nostdin -loglevel error -y -i "$TMP/$c.png" -vf "crop=1600:862:0:ih-868,scale=$w:-2:flags=lanczos" -c:v libwebp -quality 80 -compression_level 6 "public/assets/cities/$c-$w.webp"
  done
done
[ -f "$TMP/front-down.png" ] && python tools/make-living-city.py "$(cygpath -m "$TMP")"
# the challenges, all with the front corner of the ground at the same place, and nothing behind them
for f in "$TMP"/challenge-*.png; do
  [ -f "$f" ] || continue
  s="$(basename "$f" .png)"
  ffmpeg -nostdin -loglevel error -y -i "$f" -vf "format=rgba,pad=1600:1300:0:1300-ih:color=black@0,crop=1600:950:0:344,scale=360:214:flags=lanczos" -c:v libwebp -quality 82 -compression_level 6 "public/assets/challenges/${s#challenge-}.webp"
done
if [ -f "$TMP/map-riverside.png" ]; then
  # every city on the same pale sky, 1600 x 900; the empty strip under it held the words
  for f in "$TMP"/map-*.png; do
    s="$(basename "$f" .png)"
    s="${s#map-}"
    ffmpeg -nostdin -loglevel error -y -f lavfi -i "color=c=0xe8eff7:s=1600x900,format=rgb24,geq=r='232+15*Y/900':g='239+6*Y/900':b='247-7*Y/900'" -i "$f" -filter_complex "[0][1]overlay=0:H-h+30" -frames:v 1 "$TMP/sky-$s.png"
    for w in 800 480; do ffmpeg -nostdin -loglevel error -y -i "$TMP/sky-$s.png" -vf "scale=$w:-2:flags=lanczos" -c:v libwebp -quality 82 "public/assets/cities/$s-$w.webp"; done
  done
  ffmpeg -nostdin -loglevel error -y -i "$TMP/sky-riverside.png" -c:v libwebp -quality 84 public/assets/cities/riverside-1600.webp
  ffmpeg -nostdin -loglevel error -y -i "$TMP/builder.png" -vf "scale=1200:630:flags=lanczos" -frames:v 1 -q:v 3 public/assets/og/city-builder.jpg
  for w in 1600 800; do ffmpeg -nostdin -loglevel error -y -i "$TMP/three.png" -vf "scale=$w:-2:flags=lanczos" -c:v libwebp -quality 82 "public/assets/cities/three-cities-$w.webp"; done
  F="fontfile='C\:/Windows/Fonts/georgiab.ttf'"
  ffmpeg -nostdin -loglevel error -y -f lavfi -i "color=c=0xfbf5e8:s=1200x630" -i "$TMP/map-riverside.png" -filter_complex "[1]scale=1060:-1:flags=lanczos[c];[0][c]overlay=W-w+14:H-h+34,drawtext=$F:text='Design a':fontsize=70:fontcolor=0x17202b:x=48:y=34,drawtext=$F:text='city project':fontsize=70:fontcolor=0x17202b:x=48:y=108,drawtext=$F:text='The Atlas of Cities':fontsize=30:fontcolor=0x23396b:x=50:y=560" -frames:v 1 -q:v 3 public/assets/og/design-a-city-project.jpg
fi
[ -f "$TMP/bio.png" ] && ffmpeg -nostdin -loglevel error -y -i "$TMP/bio.png" -vf "scale=1200:630" -frames:v 1 -q:v 3 public/assets/og/biomimicry-examples.jpg
[ -f "$TMP/race.png" ] && ffmpeg -nostdin -loglevel error -y -i "$TMP/race.png" -frames:v 1 -q:v 3 public/assets/og/chariot-race.jpg
[ -f "$TMP/arms.png" ] && ffmpeg -nostdin -loglevel error -y -i "$TMP/arms.png" -frames:v 1 -q:v 3 public/assets/og/coat-of-arms.jpg
[ -f "$TMP/mosaic.png" ] && ffmpeg -nostdin -loglevel error -y -i "$TMP/mosaic.png" -frames:v 1 -q:v 3 public/assets/og/mosaic.jpg
for f in "$TMP"/unit-og-*.png; do
  [ -f "$f" ] || continue
  s="$(basename "$f" .png)"
  s="${s#unit-og-}"
  ffmpeg -nostdin -loglevel error -y -i "$f" -frames:v 1 -q:v 5 "public/assets/og/unit-$s.jpg"
  for own in plan try mine; do ffmpeg -nostdin -loglevel error -y -i "$TMP/unit-$s-$own.png" -vf "scale=408:-1:flags=lanczos" -c:v libwebp -quality 78 "public/assets/units/$s-$own.webp"; done
done
[ -f "$TMP/names.png" ] && ffmpeg -nostdin -loglevel error -y -i "$TMP/names.png" -frames:v 1 -q:v 3 public/assets/og/hieroglyphs.jpg
if [ -f "$TMP/class-1.png" ]; then
  mkdir -p public/assets/classmap
  for f in "$TMP"/class-[0-9]*.png; do
    s="$(basename "$f" .png)"
    for w in 520 260; do ffmpeg -nostdin -loglevel error -y -i "$f" -vf "scale=$w:-1:flags=lanczos" -c:v libwebp -quality 80 -compression_level 6 "public/assets/classmap/${s#class-}-$w.webp"; done
  done
  for w in 1200 640; do ffmpeg -nostdin -loglevel error -y -i "$TMP/class-map.png" -vf "scale=$w:-1:flags=lanczos" -c:v libwebp -quality 80 -compression_level 6 "public/assets/classmap/map-$w.webp"; done
  ffmpeg -nostdin -loglevel error -y -i "$TMP/class-og.png" -vf "scale=1200:630:flags=lanczos" -frames:v 1 -q:v 5 public/assets/og/class-map.jpg
fi
ls -la public/assets/sheets public/assets/cities | awk '{print $5, $9}' | tail -n +2

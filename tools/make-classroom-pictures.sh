#!/usr/bin/env bash
# Makes the pictures of the classroom pages, from the built site in public/:
#   public/assets/sheets/<printable>.webp   a small picture of every printable, the way it comes out of the printer
#   public/assets/cities/riverside-*.webp   the example city of /teachers/design-a-city-project/ (EXAMPLE_CITY in build/teach.php)
#   public/assets/og/design-a-city-project.jpg   that guide's sharing picture
# Run it after adding or changing a printable: build the site, run this, then build the site again.
# "bash tools/make-classroom-pictures.sh sheets" makes only the first kind. Needs php, node, Chrome and ffmpeg with libwebp.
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
  foreach (glob("public/teachers/worksheets/*/index.html") as $f) {
    $slug = basename(dirname($f));
    $jobs[] = ["name" => $slug, "path" => "/teachers/worksheets/$slug/", "w" => 816, "h" => 1056, "steps" => [["media" => "print"],
      ["js" => "document.body.style.cssText=\"padding:38px;background:#fff\"", "quiet" => true], ["wait" => 400], ["shot" => "$slug.png"]]];
  }
  // the City Builder draws the example city; its picture is caught before it is saved, without the words on it, and once
  // more without its sky, for the sharing picture
  $catch = "CanvasRenderingContext2D.prototype.fillText=function(){};HTMLCanvasElement.prototype.toBlob=function(f){window.cityPicture=this.toDataURL();f(null)};";
  $noSky = "(function(p,fill){p.fillRect=function(x,y,w,h){if(w!==this.canvas.width||h!==this.canvas.height)fill.call(this,x,y,w,h)}})(CanvasRenderingContext2D.prototype,CanvasRenderingContext2D.prototype.fillRect);";
  if (($argv[2] ?? "") !== "sheets") foreach (["city.png" => $catch, "city-cut.png" => $catch . $noSky] as $file => $init) $jobs[] = ["name" => $file, "path" => "/play/city-builder/#city=" . EXAMPLE_CITY, "w" => 1366, "h" => 700,
    "init" => $init, "steps" => [["wait" => 900], ["click" => "[data-act=picture]"], ["wait" => 3000], ["save" => $file, "from" => "window.cityPicture"]]];
  file_put_contents($argv[1] . "/steps.json", json_encode(["base" => "http://127.0.0.1:'$PORT'", "jobs" => $jobs]));
' "$(cygpath -m "$TMP")" "${1:-all}"
node tools/browser.mjs "$(cygpath -m "$TMP/steps.json")" | grep -v " saved " || true
mkdir -p public/assets/sheets public/assets/cities
for f in public/teachers/worksheets/*/index.html; do
  s="$(basename "$(dirname "$f")")"
  ffmpeg -nostdin -loglevel error -y -i "$TMP/$s.png" -vf "scale=408:-1:flags=lanczos" -c:v libwebp -quality 78 "public/assets/sheets/$s.webp"
done
if [ -f "$TMP/city.png" ]; then
  # the empty strip at the bottom held the words
  for w in 1600 800; do ffmpeg -nostdin -loglevel error -y -i "$TMP/city.png" -vf "crop=iw:ih-30:0:0,scale=$w:-1:flags=lanczos" -c:v libwebp -quality 84 "public/assets/cities/riverside-$w.webp"; done
  F="fontfile='C\:/Windows/Fonts/georgiab.ttf'"
  ffmpeg -nostdin -loglevel error -y -f lavfi -i "color=c=0xfbf5e8:s=1200x630" -i "$TMP/city-cut.png" -filter_complex "[1]scale=1060:-1:flags=lanczos[c];[0][c]overlay=W-w+14:H-h+34,drawtext=$F:text='Design a':fontsize=76:fontcolor=0x17202b:x=48:y=44,drawtext=$F:text='city project':fontsize=76:fontcolor=0x17202b:x=48:y=126,drawtext=$F:text='The Atlas of Cities':fontsize=30:fontcolor=0x23396b:x=50:y=560" -frames:v 1 -q:v 3 public/assets/og/design-a-city-project.jpg
fi
ls -la public/assets/sheets public/assets/cities | awk '{print $5, $9}' | tail -n +2

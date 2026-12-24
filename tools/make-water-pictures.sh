#!/usr/bin/env bash
# Makes the finished pictures of the clean water game, its guide and its printables from public/js/waterart.js (the scenes are in
# tools/water-pictures.html):
#   public/assets/water/<scene>-<width>.webp   the pictures on the pages
#   public/assets/og/clean-water.jpg   the sharing picture of /play/clean-water/ and of the guide
#   public/assets/worlds/modern/water-system-<width>.webp and public/assets/artwork/modern/water-works.webp   the scene "place", the
#     picture of the place "Water system" (then also: rm public/assets/og/modern/water-system.jpg; php tools/make-og-places.php modern;
#     python tools/art-bounds.py)
# Run it after a change to a drawing, then build the site again. "bash tools/make-water-pictures.sh river m-screen" makes only
# those scenes. Needs php, node, Chrome and ffmpeg with libwebp.
set -euo pipefail
cd "$(dirname "$0")/.."
PORT=8129
# scene, width, height, the widths to save, quality
SCENES="game 1180 350 1180,780 80
band 840 250 1680,840 80
card 640 456 640,420 80
c-tower 640 456 640,420 80
way-1 590 400 1180,590 78
way-2 590 400 1180,590 78
m-screen 480 270 720,480 80
m-clump 480 270 720,480 80
m-rest 480 270 720,480 80
m-filter 480 270 720,480 80
m-salt 480 270 720,480 80
m-germ 480 270 720,480 80
m-test 480 270 720,480 80
river 480 320 720,480 80
lake 480 320 720,480 80
well 480 320 720,480 80
glacier 480 320 480 80
storm 480 320 480 80
sea 480 320 480 80
t-night 480 330 720,480 80
t-morning 480 330 720,480 80
t-power 480 330 720,480 80
d-screen 480 330 720,480 80
d-rest 480 330 720,480 80
d-air 480 330 720,480 80
d-germ 480 330 720,480 80
lab-1 480 310 720,480 80
lab-2 480 310 720,480 80
lab-3 480 310 720,480 80
lab-4 480 310 720,480 80
lab-5 480 310 720,480 80
lab-6 480 310 720,480 80
use 960 330 1260,960,640 80
n-bottles 300 190 480,300 80
n-dirt 300 190 480,300 80
n-alum 300 190 480,300 80
n-sand 300 190 480,300 80
n-filter 300 190 480,300 80
n-tools 300 190 480,300 80
og 1200 630 - 0
place 960 960 - 88"
TMP="$(mktemp -d)"
php -S 127.0.0.1:$PORT -t public >/dev/null 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null; rm -rf "$TMP"' EXIT
want=" ${*:-all} "
page="file:///$(cygpath -m "$PWD")/tools/water-pictures.html"
jobs=""
while read -r name w h widths q; do
  [[ "$want" == *" all "* || "$want" == *" $name "* ]] || continue
  clear=; [ "$name" = place ] && clear=',"clear":true'
  jobs="$jobs${jobs:+,}{\"name\":\"$name\",\"path\":\"$page?scene=$name&at=http://127.0.0.1:$PORT\",\"w\":$w,\"h\":$h,\"dpr\":2,\"steps\":[{\"wait\":1500},{\"shot\":\"$name.png\"$clear}]}"
done <<< "$SCENES"
echo "{\"base\":\"\",\"jobs\":[$jobs]}" > "$TMP/steps.json"
node tools/browser.mjs "$(cygpath -m "$TMP/steps.json")" | grep -v " saved " || true
mkdir -p public/assets/water
while read -r name w h widths q; do
  [ -f "$TMP/$name.png" ] || continue
  if [ "$name" = og ]; then
    ffmpeg -nostdin -loglevel error -y -i "$TMP/og.png" -vf "scale=1200:630:flags=lanczos" -frames:v 1 -q:v 3 public/assets/og/clean-water.jpg
    continue
  fi
  if [ "$name" = place ]; then
    for width in 960 480 240; do ffmpeg -nostdin -loglevel error -y -i "$TMP/place.png" -vf "scale=$width:-2:flags=lanczos" -c:v libwebp -quality "$q" -compression_level 6 "public/assets/worlds/modern/water-system-$width.webp"; done
    ffmpeg -nostdin -loglevel error -y -i "$TMP/place.png" -vf "scale=1254:-2:flags=lanczos" -c:v libwebp -quality 92 -compression_level 6 public/assets/artwork/modern/water-works.webp
    ffmpeg -nostdin -loglevel error -y -i "$TMP/place.png" -vf "scale=480:-2:flags=lanczos" -c:v libwebp -quality 85 -compression_level 6 public/assets/artwork/modern/water-works-thumb.webp
    continue
  fi
  for width in ${widths//,/ }; do ffmpeg -nostdin -loglevel error -y -i "$TMP/$name.png" -vf "scale=$width:-2:flags=lanczos" -c:v libwebp -quality "$q" -compression_level 6 "public/assets/water/$name-$width.webp"; done
done <<< "$SCENES"
ls -la public/assets/water public/assets/og/clean-water.jpg | awk '{print $5, $9}' | tail -n +2

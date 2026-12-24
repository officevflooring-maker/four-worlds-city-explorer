#!/usr/bin/env bash
# Makes the finished pictures of the Roman aqueducts from public/js/aqueductart.js (the scenes are in tools/aqueduct-pictures.html):
#   public/assets/aqueduct/<scene>-<width>.webp   for the game, the two guides, the cards and the printables
#   public/assets/og/aqueduct.jpg   the sharing picture of /play/aqueduct/ and the two guides
# Run it after a change to a drawing, then build the site again. "bash tools/make-aqueduct-pictures.sh ditch arches" makes only
# those scenes. Needs php, node, Chrome and ffmpeg with libwebp.
set -euo pipefail
cd "$(dirname "$0")/.."
PORT=8128
# scene, width, height, the widths to save, quality
SCENES="game 1180 400 1180,780 80
ditch 720 440 720,480 80
arches 720 440 720,480 80
tunnel 720 440 720,480 80
way-1 590 400 1180,590 78
way-2 590 400 1180,590 78
find 720 440 720,480 80
survey 720 440 720,480 80
share 720 440 720,480 80
flat 480 230 640,400 78
gentle 480 230 640,400 78
steep 480 230 640,400 78
card 640 456 640,420 80
band 840 240 1680,840 80
og 1200 630 - 0"
TMP="$(mktemp -d)"
php -S 127.0.0.1:$PORT -t public >/dev/null 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null; rm -rf "$TMP"' EXIT
want=" ${*:-all} "
page="file:///$(cygpath -m "$PWD")/tools/aqueduct-pictures.html"
jobs=""
while read -r name w h widths q; do
  [[ "$want" == *" all "* || "$want" == *" $name "* ]] || continue
  jobs="$jobs${jobs:+,}{\"name\":\"$name\",\"path\":\"$page?scene=$name&at=http://127.0.0.1:$PORT\",\"w\":$w,\"h\":$h,\"dpr\":2,\"steps\":[{\"wait\":1500},{\"shot\":\"$name.png\"}]}"
done <<< "$SCENES"
echo "{\"base\":\"\",\"jobs\":[$jobs]}" > "$TMP/steps.json"
node tools/browser.mjs "$(cygpath -m "$TMP/steps.json")" | grep -v " saved " || true
mkdir -p public/assets/aqueduct
while read -r name w h widths q; do
  [ -f "$TMP/$name.png" ] || continue
  if [ "$name" = og ]; then
    ffmpeg -nostdin -loglevel error -y -i "$TMP/og.png" -vf "scale=1200:630:flags=lanczos" -frames:v 1 -q:v 3 public/assets/og/aqueduct.jpg
    continue
  fi
  for width in ${widths//,/ }; do ffmpeg -nostdin -loglevel error -y -i "$TMP/$name.png" -vf "scale=$width:-2:flags=lanczos" -c:v libwebp -quality "$q" -compression_level 6 "public/assets/aqueduct/$name-$width.webp"; done
done <<< "$SCENES"
ls -la public/assets/aqueduct public/assets/og/aqueduct.jpg | awk '{print $5, $9}' | tail -n +2

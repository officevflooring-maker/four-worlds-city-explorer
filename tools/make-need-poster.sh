#!/usr/bin/env bash
# Makes the two pictures of "10 things every city needs" from tools/need-poster.php (words and pictures: $CITY_NEEDS in
# build/teach.php): the wall poster for /teachers/worksheets/city-needs-poster/ (public/assets/posters/city-needs-*.webp,
# in three sizes) and the guide's sharing picture (public/assets/og/what-does-a-city-need.jpg).
# Run it again after changing the ten needs, then build the site. Needs php, Chrome and ffmpeg with libwebp.
set -euo pipefail
cd "$(dirname "$0")/.."
CHROME="/c/Program Files/Google/Chrome/Application/chrome.exe"
TMP="$(mktemp -d)"
shot() {   # poster or og, window size, how many times larger
  php tools/need-poster.php "$1" > "$TMP/$1.html"
  "$CHROME" --headless=new --disable-gpu --hide-scrollbars --allow-file-access-from-files --window-size="$2" --force-device-scale-factor="$3" \
    --virtual-time-budget=4000 --screenshot="$(cygpath -w "$TMP/$1.png")" "file:///$(cygpath -m "$TMP/$1.html")" >/dev/null 2>&1
}
shot poster 1020,1320 2
shot og 1200,630 1
mkdir -p public/assets/posters
ffmpeg -nostdin -loglevel error -y -i "$TMP/poster.png" -c:v libwebp -quality 82 public/assets/posters/city-needs-2040.webp
for w in 1020 340; do ffmpeg -nostdin -loglevel error -y -i "$TMP/poster.png" -vf "scale=$w:-1:flags=lanczos" -c:v libwebp -quality 80 public/assets/posters/city-needs-$w.webp; done
ffmpeg -nostdin -loglevel error -y -i "$TMP/og.png" -q:v 3 public/assets/og/what-does-a-city-need.jpg
rm -rf "$TMP"
ls -la public/assets/posters public/assets/og/what-does-a-city-need.jpg

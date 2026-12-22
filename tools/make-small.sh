#!/usr/bin/env bash
# A small size of every building, vehicle and tree picture, for places that show them small (the home page,
# the world maps on phones): {name}-240.webp, half as wide as {name}-480.webp. build.php's img() offers it to
# browsers next to the larger sizes, and they pick the smallest one that is sharp enough.
# Usage: bash tools/make-small.sh   (needs ffmpeg with libwebp; skips pictures that already have their small size)
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
n=0
# The horizons come 960 and 1600 px wide; the world cards on the home page show them much smaller.
for big in "$ROOT"/public/assets/worlds/*/horizon-960.webp; do
  small="${big%-960.webp}-480.webp"
  [ -f "$small" ] && [ "$small" -nt "$big" ] && continue
  ffmpeg -nostdin -loglevel error -y -i "$big" -vf "format=rgba,scale=480:-1:flags=lanczos" -c:v libwebp -quality 80 -compression_level 6 "$small"
  n=$((n + 1))
done
# A few wide pictures (sphinx, aqueduct, sky bridge) come 960 and 1600 px wide as well.
for big in "$ROOT"/public/assets/worlds/*/*-960.webp; do
  small="${big%-960.webp}-480.webp"
  [ -f "$small" ] && continue
  ffmpeg -nostdin -loglevel error -y -i "$big" -vf "format=rgba,scale=480:-1:flags=lanczos" -c:v libwebp -quality 80 -compression_level 6 "$small"
  n=$((n + 1))
done
for big in "$ROOT"/public/assets/worlds/*/*-480.webp; do
  case "$big" in */horizon-480.webp) continue ;; esac
  small="${big%-480.webp}-240.webp"
  # a retaken picture gets a new small size too
  [ -f "$small" ] && [ "$small" -nt "$big" ] && continue
  ffmpeg -nostdin -loglevel error -y -i "$big" -vf "format=rgba,scale=iw/2:-1:flags=lanczos" -c:v libwebp -quality 80 -compression_level 4 "$small"
  n=$((n + 1))
done
# The ground textures too: {name}-256.webp for the city builder, whose squares are never wider than that.
for big in "$ROOT"/public/assets/worlds/*/ground-*.webp; do
  case "$big" in *-256.webp) continue ;; esac
  small="${big%.webp}-256.webp"
  [ -f "$small" ] && [ "$small" -nt "$big" ] && continue
  ffmpeg -nostdin -loglevel error -y -i "$big" -vf "format=rgb24,scale=256:256:flags=lanczos" -c:v libwebp -quality 80 -compression_level 6 "$small"
  n=$((n + 1))
done
# The photos of a legionary's gear, small on the Roman people page.
for big in "$ROOT"/public/assets/photos/roman/legionary-*-800.webp; do
  small="${big%-800.webp}-480.webp"
  [ -f "$small" ] && [ "$small" -nt "$big" ] && continue
  ffmpeg -nostdin -loglevel error -y -i "$big" -vf "scale=iw*3/5:-1:flags=lanczos" -c:v libwebp -quality 80 -compression_level 6 "$small"
  n=$((n + 1))
done
# Two pictures of each story, for the small cards that lead to it.
for big in "$ROOT"/public/assets/stories/*/1-[13]-600.webp; do
  small="${big%-600.webp}-240.webp"
  [ -f "$small" ] && [ "$small" -nt "$big" ] && continue
  ffmpeg -nostdin -loglevel error -y -i "$big" -vf "scale=240:-2:flags=lanczos" -c:v libwebp -quality 80 -compression_level 6 "$small"
  n=$((n + 1))
done
echo "made $n small pictures"

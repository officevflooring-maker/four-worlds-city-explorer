#!/usr/bin/env bash
# Copies the Life RPG game's "bonus" art used on the site. Source folders are only read, never changed.
#   guide_{world}: the guide who leads each world's tour (cut to the figure)
#     -> public/assets/worlds/{world}/guide-{256,512}.webp
#     Ancient Egypt's guide is the redraw without elf ears (the game took it in at 15:06 on 2026-11-03); the files
#     below skip the older picture with elf ears.
#     The Green World's guide is the redraw with one hand on the watering can (Dec 5, 2026; the older 1024 x 1024
#     picture had an extra hand on the can), so her crop below is for the new 1199 x 1312 picture.
#   cert_{world}: the certificate frames, and seal: the gold seal, for the tour certificates
#     -> public/assets/certificates/{world}-{768,1536}.webp and seal-{160,320}.webp
# Usage: bash tools/copy-bonus-art.sh   (needs ffmpeg with libwebp; skips files that already exist)
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
LRPG="${LRPG_ART:-/c/Users/ax707/Projects/good-and-faithful/good-and-faithful-game/art}"
B="$LRPG/inbox/done/bonus"
webp() { # in, out, filter, quality
  [ -f "$2" ] && return
  ffmpeg -nostdin -loglevel error -y -i "$1" -vf "$3" -c:v libwebp -quality "$4" -compression_level 4 "$2"; echo "ok ${2#$ROOT/}"; }
C="$ROOT/public/assets/certificates"
mkdir -p "$C"
# Where each figure sits in its 1024 x 1024 picture (w:h:x:y). The Green World's source files are named "elven".
declare -A FIG=([roman]=778:1016:98:4 [modern]=886:1014:46:6 [green]=1137:1312:46:0 [future]=902:994:87:13 [heaven]=908:1012:51:0 [egypt]=872:1019:51:5 [medieval]=904:1018:45:6)
for world in "${!FIG[@]}"; do
  src="$world"; [ "$world" = green ] && src=elven
  [ "$world" = egypt ] && [ -z "$(find "$B/guide_egypt.png" -newermt '2026-11-03 15:00')" ] && { echo "skip egypt: the guide with elf ears"; continue; }
  fig="crop=${FIG[$world]},format=rgba"
  webp "$B/guide_$src.png" "$ROOT/public/assets/worlds/$world/guide-256.webp" "$fig,scale=256:-2:flags=lanczos" 82
  webp "$B/guide_$src.png" "$ROOT/public/assets/worlds/$world/guide-512.webp" "$fig,scale=512:-2:flags=lanczos" 85
done
for world in roman modern green future egypt heaven medieval; do
  src="$world"; [ "$world" = green ] && src=elven
  webp "$B/cert_$src.png" "$C/$world-768.webp" "format=rgba,scale=768:-2:flags=lanczos" 85
  webp "$B/cert_$src.png" "$C/$world-1536.webp" "format=rgba" 88
done
seal="crop=712:986:149:16,format=rgba"
webp "$B/seal.png" "$C/seal-160.webp" "$seal,scale=160:-2:flags=lanczos" 85
webp "$B/seal.png" "$C/seal-320.webp" "$seal,scale=320:-2:flags=lanczos" 88

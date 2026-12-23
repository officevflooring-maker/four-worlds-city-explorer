#!/usr/bin/env bash
# Copies the supplied people and vehicle art. Source folders are only read, never changed.
#   People: the first pose (left 512 x 512 frame) of each walk strip in people-batch-03
#     -> public/assets/worlds/{world}/{people-1..6,worker-1..2}-{256,512}.webp   (site use)
#     -> public/assets/artwork/{world}/{name}.webp and {name}-thumb.webp      (Artwork page)
#   Vehicles: vehicle-batch-01 car_N (front view) and car_N_back (back view)
#   Ancient Egypt, the Heavenly City and the Green World's people: the same pictures from the Life RPG game's
#     full-size originals (art/inbox/done/{world}/people_N, worker_N and car_N[_back])
#     -> public/assets/worlds/{world}/{slug}-{480,960}.webp and rear-{slug}-{480,960}.webp
#     -> public/assets/artwork/{world}/vehicle-car-N[-back].webp and -thumb.webp
#     A back view goes to the upper left, as the front view goes to the lower right: the two that came the other way round
#     (the hover car's and the cargo pod's) are mirrored.
# Usage: bash tools/copy-people-vehicles.sh   (needs ffmpeg with libwebp; skips files that already exist)
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SRC="${ART_SOURCE:-/c/Users/ax707/Documents/Codex/2026-10-25/referenced-chatgpt-conversation-this-is-an/outputs}"
LRPG="${LRPG_ART:-/c/Users/ax707/OneDrive/Desktop/Stuff/Life Game/life-rpg/art}"
webp() { # in, out, filter, quality
  [ -f "$2" ] && return
  ffmpeg -nostdin -loglevel error -y -i "$1" -vf "$3" -c:v libwebp -quality "$4" -compression_level 4 "$2"; }
# Vehicle page slugs, in source order car_1..car_4.
declare -A CARS=(
  [roman]="ox-cart chariot donkey-cart litter"
  [modern]="family-car taxi pickup-truck delivery-van"
  [green]="deer-sleigh flower-cart mushroom-carriage"
  [future]="hover-car pressurized-rover cargo-pod drone-taxi"
  [egypt]="chariot camel ox-cart stone-sledge"
  [heaven]="golden-chariot cloud-carriage swan-boat fruit-donkey"
  [medieval]="covered-wagon horse-and-rider hay-cart donkey-cart"
)
for world in roman modern green future egypt heaven medieval; do
  W="$ROOT/public/assets/worlds/$world"; A="$ROOT/public/assets/artwork/$world"
  mkdir -p "$W" "$A"
  if [ "$world" = egypt ] || [ "$world" = heaven ] || [ "$world" = medieval ]; then
    strips=("$LRPG/inbox/done/$world/"people_[0-9].png "$LRPG/inbox/done/$world/"worker_[0-9].png); cars="$LRPG/inbox/done/$world"
  elif [ "$world" = green ]; then
    # The Green World (source folders still named "elven"): the walkers redrawn as ordinary people on 2026-11-03,
    # from the game's inbox or, once the game has imported them, its done folder. The older elf walkers in the done
    # folder are left out, and so is the fourth vehicle.
    strips=()
    for n in people_1 people_2 people_3 people_4 people_5 people_6 worker_1 worker_2; do
      f=$(find "$LRPG/inbox/elven" "$LRPG/inbox/done/elven" -maxdepth 1 -name "$n.png" -newermt 2026-11-03 2>/dev/null | head -n 1)
      [ -n "$f" ] && strips+=("$f")
    done
    cars="$SRC/vehicle-batch-01/art/inbox/elven"
  else
    strips=("$SRC/people-batch-03/art/inbox/$world/"*.png); cars="$SRC/vehicle-batch-01/art/inbox/$world"
  fi
  for f in "${strips[@]}"; do
    name=$(basename "$f" .png); name="${name//_/-}"
    # The Medieval Kingdom's guard and farmer (people_4 and people_5) still have a grey background: left out.
    [ "$world/$name" = medieval/people-4 ] || [ "$world/$name" = medieval/people-5 ] && continue
    pose="crop=512:512:0:0,format=rgba"
    # The runner's first pose has her head and foot cut off by the frame: use the second one.
    [ "$world/$name" = modern/people-4 ] && pose="crop=512:512:512:0,format=rgba"
    # The Green World's flower-crown child came with a soft white glow around the figure: drop its light, partly
    # see-through pixels.
    # The Medieval Kingdom's walkers came with a faint glow and colored fringes around the figure, all nearly
    # see-through: drop every pixel under half opacity.
    [ "$world" = medieval ] && pose="$pose,geq=r='r(X,Y)':g='g(X,Y)':b='b(X,Y)':a='if(lt(alpha(X,Y),128),0,alpha(X,Y))'"
    [ "$world/$name" = green/people-3 ] && pose="$pose,geq=r='r(X,Y)':g='g(X,Y)':b='b(X,Y)':a='if(gt(min(min(r(X,Y),g(X,Y)),b(X,Y)),170)*lt(alpha(X,Y),240),0,alpha(X,Y))'"
    webp "$f" "$W/$name-256.webp" "$pose,scale=256:-1:flags=lanczos" 82
    webp "$f" "$W/$name-512.webp" "$pose" 85
    webp "$f" "$A/$name.webp" "$pose" 90
    webp "$f" "$A/$name-thumb.webp" "$pose,scale=480:-1:flags=lanczos" 80
  done
  n=1
  for slug in ${CARS[$world]}; do
    for side in "" "_back"; do
      in="$cars/car_$n$side.png"; way="format=rgba"
      case "$slug$side" in hover-car_back|cargo-pod_back) way="format=rgba,hflip" ;; esac
      out="$W/$slug"; [ -n "$side" ] && out="$W/rear-$slug"
      webp "$in" "$out-480.webp" "$way,scale=480:-1:flags=lanczos" 82
      webp "$in" "$out-960.webp" "$way,scale=960:-1:flags=lanczos" 82
      art="$A/vehicle-car-$n${side//_/-}"
      webp "$in" "$art.webp" "$way" 88
      webp "$in" "$art-thumb.webp" "$way,scale=480:-1:flags=lanczos" 80
    done
    n=$((n + 1))
  done
  echo "ok $world"
done

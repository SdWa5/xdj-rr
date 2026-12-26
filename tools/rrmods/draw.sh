#!/usr/bin/env bash
# Draws the menu, the start screen, waveforms and the Color FX of RRMODS with the code of RRMODS itself.
#
# Needs gcc, Docker and a checkout of https://github.com/DJJohanLi/RRMODS. The code of RRMODS runs in a container
# without network and without access to any file.
#
# Usage: tools/rrmods/draw.sh CHECKOUT > tools/rrmods/drawn.json
set -euo pipefail

if [ $# -ne 1 ] || [ ! -f "$1/source/src/mods/menu/menu.c" ]; then
    echo 'Usage: tools/rrmods/draw.sh CHECKOUT_OF_RRMODS > tools/rrmods/drawn.json' >&2
    exit 1
fi

source="$1/source"
here="$(dirname "$(realpath "$0")")"
folder="$(mktemp -d)"
trap 'rm --recursive "$folder"' EXIT

# The menu can also change settings and open its browser. Nothing here calls that, so those functions may be missing.
gcc -O2 -w \
    -I "$source/src" \
    -I "$source/third_party/xz/upstream" \
    -static \
    -Wl,--unresolved-symbols=ignore-all \
    -o "$folder/draw" "$here/draw.c" \
    -lm

docker run \
    --rm \
    --network none \
    --read-only \
    --user "$(id -u):$(id -g)" \
    --volume "$folder/draw:/draw:ro" \
    debian:trixie-slim \
    /draw

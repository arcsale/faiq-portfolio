#!/bin/sh
# Decode base64-encoded binary assets (*.b64) back to their real files.
# The repo ships images, the CV and the favicon as *.b64 text because the
# GitHub push tool cannot carry binary files. Run at Docker build time
# (Dockerfile) and locally after cloning, to restore the working files.
set -e
cd "$(dirname "$0")/.."
find . -name '*.b64' -not -path './.git/*' -exec sh -c 'for f; do base64 -d "$f" > "${f%.b64}" && rm "$f"; done' _ {} +
echo "Binary assets decoded."

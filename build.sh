#!/usr/bin/env bash
# Build the Prowl Station .dlm package.
# Usage: ./build.sh
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
OUT="$HERE/prowl-station.dlm"

cd "$HERE/plugin"

# Validate PHP syntax if php is available.
if command -v php >/dev/null 2>&1; then
  php -l search.php
fi

rm -f "$OUT"
# Files must sit at the archive root (no parent folder).
tar -zcf "$OUT" INFO search.php

echo "Built: $OUT"
tar -tzf "$OUT"

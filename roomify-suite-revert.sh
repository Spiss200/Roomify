#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
LAST=$(ls -1d storage/app/roomify-suite-backup/*/ 2>/dev/null | sort | tail -1 || true)
if [ -n "${LAST}" ]; then
  (cd "${LAST}" && find . -name '*.blade.php' -print0) | while IFS= read -r -d '' f; do
    cp "${LAST}${f#./}" "$f"; echo "pulih: $f"
  done
else
  grep -rl "partials.roomify-account-suite" resources/views | while read -r f; do
    grep -v "partials.roomify-account-suite" "$f" > "$f.tmp" && mv "$f.tmp" "$f"; echo "dilepas: $f"
  done
fi
rm -f resources/views/partials/roomify-account-suite.blade.php
php artisan view:clear
echo "Selesai. Tampilan kembali seperti semula."

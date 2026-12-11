#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
LAST=$(ls -1d storage/app/roomify-ui-backup/*/ 2>/dev/null | sort | tail -1 || true)
if [ -z "${LAST}" ]; then echo "Tidak ada cadangan."; exit 1; fi
echo "Memulihkan dari: ${LAST}"
(cd "${LAST}" && find . -name '*.blade.php' -print0) | while IFS= read -r -d '' f; do
  cp "${LAST}${f#./}" "$f"
  echo "pulih: $f"
done
rm -f resources/views/partials/roomify-polish.blade.php
php artisan view:clear
php artisan config:clear
echo "Selesai. Bar jam sistem kembali seperti semula."

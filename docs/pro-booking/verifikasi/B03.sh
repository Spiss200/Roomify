#!/usr/bin/env bash
## HARUS: halaman /booking/cari menampilkan timeline status (pending -> paid/cancelled), voucher versi cetak print-friendly (print:hidden pada layout chrome & print:block stamp pada voucher), tombol batal A5, legacy-scan 0 temuan, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

for f in resources/views/booking/lookup.blade.php resources/views/layouts/app.blade.php resources/views/components/footer.blade.php resources/views/components/ai-chat-widget.blade.php; do
  npx -y modern-web-guidance@latest legacy-scan "$f" --json | grep -q '"totalFindings": 0'
done

php artisan test --filter=test_a5_cancellation_policy_allows_h_minus_2_with_refund_and_audit_and_rejects_h_0

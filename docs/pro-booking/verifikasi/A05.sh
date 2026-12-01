#!/usr/bin/env bash
## HARUS: pembatalan H-2 mengubah status ke cancelled + payments.status=refunded + audit_log tercatat, pembatalan H-0 ditolak, COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/booking/lookup.blade.php --json | grep -q '"totalFindings": 0'
php artisan test --filter=test_a5_cancellation_policy_allows_h_minus_2_with_refund_and_audit_and_rejects_h_0

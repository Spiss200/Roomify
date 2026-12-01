#!/usr/bin/env bash
## HARUS: /terms-of-service mengembalikan HTTP 200, memuat status simulasi pembayaran, aturan check-in KTP, kebijakan pembatalan H-1, kewajiban pengguna, legacy-scan 0 temuan, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/legal/terms.blade.php --json | grep -q '"totalFindings": 0'

php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$res = $kernel->handle(Illuminate\Http\Request::create("/terms-of-service", "GET"));
echo "HTTP " . $res->getStatusCode() . "\n";
if ($res->getStatusCode() !== 200) exit(1);
$body = $res->getContent();
foreach (["simulasi pembayaran", "KTP", "24 jam", "Kewajiban Pengguna"] as $needle) {
    if (stripos($body, $needle) === false) { echo "Missing: $needle\n"; exit(1); }
}
'

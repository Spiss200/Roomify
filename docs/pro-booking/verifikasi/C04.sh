#!/usr/bin/env bash
## HARUS: footer dan checkout form memuat tautan ke /privacy-policy, /terms-of-service, dan /refund-policy, legacy-scan 0 temuan, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/components/footer.blade.php --json | grep -q '"totalFindings": 0'
npx -y modern-web-guidance@latest legacy-scan resources/views/booking/form.blade.php --json | grep -q '"totalFindings": 0'

php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

foreach (["/", "/hotel/hotel-001/book"] as $uri) {
    $res = $kernel->handle(Illuminate\Http\Request::create($uri, "GET"));
    echo $uri . " => HTTP " . $res->getStatusCode() . "\n";
    if ($res->getStatusCode() !== 200) exit(1);
    $html = $res->getContent();
    foreach (["/privacy-policy", "/terms-of-service", "/refund-policy"] as $link) {
        if (strpos($html, $link) === false) { echo "Missing $link in $uri\n"; exit(1); }
    }
}
'

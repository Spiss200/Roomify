#!/usr/bin/env bash
## HARUS: /privacy-policy mengembalikan HTTP 200, memuat jenis data, dasar hukum PDP, retensi dump 7 hari, hak penghapusan purge, kontak DPO, legacy-scan 0 temuan, dan COUNT(*) roomify.bookings = 559.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
echo "bookings=${CNT}"
[[ "$CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }

npx -y modern-web-guidance@latest legacy-scan resources/views/legal/privacy.blade.php --json | grep -q '"totalFindings": 0'

php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$res = $kernel->handle(Illuminate\Http\Request::create("/privacy-policy", "GET"));
echo "HTTP " . $res->getStatusCode() . "\n";
if ($res->getStatusCode() !== 200) exit(1);
$body = $res->getContent();
foreach (["retensi", "7 hari", "purge", "UU PDP", "privacy@roomify-medan.example"] as $needle) {
    if (stripos($body, $needle) === false) { echo "Missing: $needle\n"; exit(1); }
}
'

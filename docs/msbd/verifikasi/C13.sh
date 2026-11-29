#!/usr/bin/env bash
# Diminta: Verifikasi least-privilege roomify_app (C13.sql), uji SQL injection terparametrisasi (binding log), dan prosedur purge PDP [M11].
# HARUS: roomify_app ditolak audit_log/migrations/DDL, payload injection menjadi query ber-binding ?, purge PDP tercatat di log, bookings=559.
set -euo pipefail

echo "=== 1. VERIFIKASI LEAST PRIVILEGE (C13.sql sebagai roomify_app) ==="
mariadb -h 127.0.0.1 -P 3306 -u roomify_app -papp_secret < docs/msbd/verifikasi/C13.sql

echo "=== 2. UJI PARAMETER INJECTION MELALUI ENDPOINT LARAVEL (QUERY LOG BER-BINDING) ==="
# HARUS: payload "' OR '1'='1" tidak dieksekusi sebagai SQL mentah, melainkan parameter binding "?" dan DB user = roomify_app@localhost
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

Illuminate\Support\Facades\DB::connection()->enableQueryLog();
$dbUser = Illuminate\Support\Facades\DB::selectOne("SELECT CURRENT_USER() AS u")->u;
$before = Illuminate\Support\Facades\DB::table("bookings")->count();

$payload = "\x27 OR \x271\x27=\x271; DROP TABLE bookings; --";
$req = Illuminate\Http\Request::create("/api/msbd/bookings-payments", "GET", [
    "mode" => "eager",
    "limit" => 5,
    "q" => $payload,
]);
$res = $kernel->handle($req);
$queries = Illuminate\Support\Facades\DB::getQueryLog();
$after = Illuminate\Support\Facades\DB::table("bookings")->count();

echo json_encode([
    "runtime_db_user" => $dbUser,
    "http_status" => $res->getStatusCode(),
    "bookings_before" => $before,
    "bookings_after" => $after,
    "item_count_with_injection_payload" => json_decode($res->getContent(), true)["count"] ?? null,
    "captured_binding_queries" => array_values(array_map(fn($q) => [
        "sql" => $q["query"],
        "bindings" => $q["bindings"],
    ], array_filter($queries, fn($q) => str_contains($q["query"], "like ?")))),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
'

echo "=== 3. PROSEDUR PURGE DATA SUBJEK PDP & RETENSI DUMP 7 HARI ==="
# HARUS: PII subjek uji teranonimkan, dummy dump > 7 hari terhapus, dan entri log purge tertulis
bash database/msbd/07_pdp_purge.sh "pdp.subjek@test.local" --drill
tail -n 4 storage/logs/pdp_purge.log

mariadb -h 127.0.0.1 -P 3306 -u roomify_app -papp_secret roomify -e "SELECT COUNT(*) AS bookings_akhir FROM bookings;"
# HARUS: bookings_akhir = 559

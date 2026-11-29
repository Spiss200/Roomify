#!/usr/bin/env bash
# Diminta: Verifikasi model Booking (relasi payments & auditLogs, cast no_ktp encrypted) + view v_booking_public [M05,M11].
# HARUS: DESCRIBE v_booking_public tanpa no_ktp, nilai no_ktp di DB != nilai model (cast encrypted), relasi payments/auditLogs jalan, bookings=559.
set -euo pipefail

mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret < docs/msbd/verifikasi/C04.sql

DB_USERNAME=roomify DB_PASSWORD=roomify_secret php artisan tinker --execute='
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

$b = Booking::firstOrFail();
$raw = DB::table("bookings")->where("id", $b->id)->value("no_ktp");
$pub = DB::table("v_booking_public")->where("id", $b->id)->first();
$pubCols = array_keys((array) $pub);

assert($b->no_ktp !== $raw, "no_ktp model harus terdekripsi berbeda dari nilai mentah DB");
assert(str_starts_with($raw, "eyJ"), "no_ktp DB harus ciphertext Laravel");
assert(!in_array("no_ktp", $pubCols, true), "v_booking_public tidak boleh memuat no_ktp");

$payCount = $b->payments()->count();
$auditCount = $b->auditLogs()->count();
echo json_encode([
    "booking_id" => $b->id,
    "db_no_ktp_prefix" => substr($raw, 0, 16) . "...",
    "model_no_ktp_len" => strlen((string) $b->no_ktp),
    "db_ne_model" => ($raw !== $b->no_ktp),
    "payments_rel_count" => $payCount,
    "audit_logs_rel_count" => $auditCount,
    "v_booking_public_has_no_ktp" => in_array("no_ktp", $pubCols, true),
], JSON_PRETTY_PRINT) . PHP_EOL;
'
# HARUS: db_ne_model=true, v_booking_public_has_no_ktp=false, tanpa exception

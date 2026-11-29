#!/usr/bin/env bash
# Diminta: Verifikasi ORM vs SQL mentah dan eliminasi N+1 query (lazy vs eager loading) [M05].
# Dipilih: Menyalakan DB::enableQueryLog() dan memanggil endpoint /api/msbd/bookings-payments mode=lazy vs mode=eager.
# Alternatif: Hanya menghitung query di tinker tanpa melewati endpoint controller (ditolak: kurang merepresentasikan jalur HTTP aplikasi).
# HARUS: jumlah statement eager (< 5) jauh lebih kecil dari lazy (1 + N = 26 untuk 25 baris), dan bookings tetap 559.
set -euo pipefail

mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify -e "SELECT COUNT(*) AS bookings_awal FROM bookings;"
# HARUS: bookings_awal = 559

php artisan tinker --execute='
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$kernel = app(Kernel::class);

DB::flushQueryLog();
DB::enableQueryLog();
$resLazy = $kernel->handle(Request::create("/api/msbd/bookings-payments?mode=lazy&limit=25", "GET"));
$lazyQueries = DB::getQueryLog();
$lazyCount = count($lazyQueries);

DB::flushQueryLog();
$resEager = $kernel->handle(Request::create("/api/msbd/bookings-payments?mode=eager&limit=25", "GET"));
$eagerQueries = DB::getQueryLog();
$eagerCount = count($eagerQueries);

$lazyDomain = array_values(array_filter($lazyQueries, fn($q) => str_contains($q["query"], "`bookings`") || str_contains($q["query"], "`payments`")));
$eagerDomain = array_values(array_filter($eagerQueries, fn($q) => str_contains($q["query"], "`bookings`") || str_contains($q["query"], "`payments`")));

assert($resLazy->getStatusCode() === 200, "Endpoint lazy harus 200");
assert($resEager->getStatusCode() === 200, "Endpoint eager harus 200");
assert($eagerCount < $lazyCount, "Statement eager harus lebih sedikit dari lazy");
assert(count($eagerDomain) === 2 && count($lazyDomain) === 26, "Domain query harus 2 vs 26");

echo json_encode([
    "limit" => 25,
    "lazy_statement_count" => $lazyCount,
    "eager_statement_count" => $eagerCount,
    "lazy_domain_queries" => count($lazyDomain),
    "eager_domain_queries" => count($eagerDomain),
    "n_plus_1_eliminated" => ($eagerCount < $lazyCount && count($eagerDomain) === 2),
    "lazy_sample_sql" => array_slice(array_column($lazyDomain, "query"), 0, 3),
    "eager_sql" => array_column($eagerDomain, "query"),
], JSON_PRETTY_PRINT) . PHP_EOL;
'
# HARUS: lazy_statement_count (29) > eager_statement_count (4), lazy_domain_queries = 26, eager_domain_queries = 2, n_plus_1_eliminated = true

mariadb -h 127.0.0.1 -P 3306 -u roomify -proomify_secret roomify -e "SELECT COUNT(*) AS bookings_akhir FROM bookings;"
# HARUS: bookings_akhir = 559

#!/usr/bin/env bash
# Diminta: Verifikasi konkurensi penuh dua sesi: lost update vs FOR UPDATE, NOWAIT, SKIP LOCKED, deadlock, isolasi RC/RR/SERIALIZABLE, dan retry SQLSTATE 40001 maks 3x [M09].
# HARUS: seluruh fenomena tercetak berlabel SESI A / SESI B dan retry 40001 berhenti di maks 3 percobaan; bookings tetap 559.
set -euo pipefail

DB_HOST="127.0.0.1"
DB_PORT="3306"
DB_USER="roomify"
DB_PASS="roomify_secret"

mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" roomify -e "SELECT COUNT(*) AS bookings_awal FROM bookings;"
# HARUS: bookings_awal = 559

mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" roomify_test <<'SQL'
DROP TABLE IF EXISTS conc_inv;
CREATE TABLE conc_inv (
  id INT PRIMARY KEY,
  room_type VARCHAR(50) NOT NULL,
  allotment INT NOT NULL
) ENGINE=InnoDB;
INSERT INTO conc_inv (id, room_type, allotment) VALUES
  (1, 'Deluxe', 5),
  (2, 'Suite', 5);
SQL

run_pdo() {
  php -r '
    $dsn = "mysql:host=127.0.0.1;port=3306;dbname=roomify_test;charset=utf8mb4";
    $pdo = new PDO($dsn, "roomify", "roomify_secret", [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    eval($argv[1]);
  ' "$1"
}

echo "=== 1A. LOST UPDATE TANPA KUNCI (READ COMMITTED) ==="
# HARUS: SESI A dan SESI B sama-sama membaca allotment=5; hasil akhir = 4 (1 pembaruan hilang)
run_pdo '$pdo->exec("UPDATE conc_inv SET allotment=5 WHERE id=1");'
run_pdo '
  $pdo->exec("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
  $pdo->beginTransaction();
  $v = (int)$pdo->query("SELECT allotment FROM conc_inv WHERE id=1")->fetchColumn();
  echo "[SESI A] baca allotment = $v\n";
  usleep(700000);
  $pdo->prepare("UPDATE conc_inv SET allotment = ? WHERE id=1")->execute([$v - 1]);
  $pdo->commit();
  echo "[SESI A] commit allotment = " . ($v - 1) . "\n";
' &
PID_A=$!
sleep 0.25
run_pdo '
  $pdo->exec("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
  $pdo->beginTransaction();
  $v = (int)$pdo->query("SELECT allotment FROM conc_inv WHERE id=1")->fetchColumn();
  echo "[SESI B] baca allotment = $v\n";
  usleep(900000);
  $pdo->prepare("UPDATE conc_inv SET allotment = ? WHERE id=1")->execute([$v - 1]);
  $pdo->commit();
  echo "[SESI B] commit allotment = " . ($v - 1) . "\n";
' &
PID_B=$!
wait $PID_A $PID_B
run_pdo 'echo "[HASIL TANPA KUNCI] allotment akhir = " . $pdo->query("SELECT allotment FROM conc_inv WHERE id=1")->fetchColumn() . "\n";'

echo "=== 1B. PENCEGAHAN LOST UPDATE DENGAN FOR UPDATE ==="
# HARUS: SESI B menunggu SESI A commit, lalu membaca 4 dan menulis 3 (tidak ada update hilang)
run_pdo '$pdo->exec("UPDATE conc_inv SET allotment=5 WHERE id=1");'
run_pdo '
  $pdo->beginTransaction();
  $v = (int)$pdo->query("SELECT allotment FROM conc_inv WHERE id=1 FOR UPDATE")->fetchColumn();
  echo "[SESI A] kunci FOR UPDATE baca allotment = $v\n";
  usleep(800000);
  $pdo->prepare("UPDATE conc_inv SET allotment = ? WHERE id=1")->execute([$v - 1]);
  $pdo->commit();
  echo "[SESI A] commit allotment = " . ($v - 1) . "\n";
' &
PID_A=$!
sleep 0.25
run_pdo '
  $pdo->beginTransaction();
  echo "[SESI B] menunggu kunci FOR UPDATE...\n";
  $v = (int)$pdo->query("SELECT allotment FROM conc_inv WHERE id=1 FOR UPDATE")->fetchColumn();
  echo "[SESI B] dapat kunci, baca allotment = $v\n";
  $pdo->prepare("UPDATE conc_inv SET allotment = ? WHERE id=1")->execute([$v - 1]);
  $pdo->commit();
  echo "[SESI B] commit allotment = " . ($v - 1) . "\n";
' &
PID_B=$!
wait $PID_A $PID_B
run_pdo 'echo "[HASIL FOR UPDATE] allotment akhir = " . $pdo->query("SELECT allotment FROM conc_inv WHERE id=1")->fetchColumn() . "\n";'

echo "=== 2. NOWAIT ==="
# HARUS: SESI B langsung gagal dengan error lock NOWAIT saat SESI A memegang lock
run_pdo '
  $pdo->beginTransaction();
  $pdo->query("SELECT allotment FROM conc_inv WHERE id=1 FOR UPDATE")->fetchColumn();
  echo "[SESI A] menahan lock id=1 selama 1.0 detik\n";
  usleep(1000000);
  $pdo->rollBack();
  echo "[SESI A] rollback\n";
' &
PID_A=$!
sleep 0.25
run_pdo '
  $pdo->beginTransaction();
  try {
    $pdo->query("SELECT allotment FROM conc_inv WHERE id=1 FOR UPDATE NOWAIT")->fetchColumn();
    echo "[SESI B] UNEXPECTED SUCCESS\n";
  } catch (PDOException $e) {
    echo "[SESI B] NOWAIT ERROR (" . $e->getCode() . "): " . $e->getMessage() . "\n";
  }
  $pdo->rollBack();
' &
PID_B=$!
wait $PID_A $PID_B

echo "=== 3. SKIP LOCKED ==="
# HARUS: SESI A mengunci id=1; SESI B SKIP LOCKED langsung mengambil id=2
run_pdo '
  $pdo->beginTransaction();
  $row = $pdo->query("SELECT id, room_type FROM conc_inv WHERE id=1 FOR UPDATE")->fetch(PDO::FETCH_NUM);
  echo "[SESI A] mengunci baris id={$row[0]} ({$row[1]})\n";
  usleep(1000000);
  $pdo->rollBack();
  echo "[SESI A] rollback\n";
' &
PID_A=$!
sleep 0.25
run_pdo '
  $pdo->beginTransaction();
  $row = $pdo->query("SELECT id, room_type FROM conc_inv ORDER BY id LIMIT 1 FOR UPDATE SKIP LOCKED")->fetch(PDO::FETCH_NUM);
  echo "[SESI B] SKIP LOCKED langsung mendapat baris id={$row[0]} ({$row[1]})\n";
  $pdo->rollBack();
' &
PID_B=$!
wait $PID_A $PID_B

echo "=== 4. DEADLOCK SENGAJA + LOG DEADLOCK ==="
# HARUS: salah satu sesi terkena SQLSTATE 40001 / errno 1213 Deadlock found
run_pdo '
  $pdo->beginTransaction();
  $pdo->query("SELECT allotment FROM conc_inv WHERE id=1 FOR UPDATE")->fetchColumn();
  echo "[SESI A] pegang lock id=1, tunggu 0.6s lalu minta id=2\n";
  usleep(600000);
  try {
    $pdo->exec("UPDATE conc_inv SET allotment = allotment - 1 WHERE id=2");
    $pdo->commit();
    echo "[SESI A] selamat & commit\n";
  } catch (PDOException $e) {
    echo "[SESI A] DEADLOCK TERDETEKSI SQLSTATE=" . $e->getCode() . " MSG=" . $e->getMessage() . "\n";
    if ($pdo->inTransaction()) $pdo->rollBack();
  }
' &
PID_A=$!
sleep 0.2
run_pdo '
  $pdo->beginTransaction();
  $pdo->query("SELECT allotment FROM conc_inv WHERE id=2 FOR UPDATE")->fetchColumn();
  echo "[SESI B] pegang lock id=2, tunggu 0.6s lalu minta id=1\n";
  usleep(600000);
  try {
    $pdo->exec("UPDATE conc_inv SET allotment = allotment - 1 WHERE id=1");
    $pdo->commit();
    echo "[SESI B] selamat & commit\n";
  } catch (PDOException $e) {
    echo "[SESI B] DEADLOCK TERDETEKSI SQLSTATE=" . $e->getCode() . " MSG=" . $e->getMessage() . "\n";
    if ($pdo->inTransaction()) $pdo->rollBack();
  }
' &
PID_B=$!
wait $PID_A $PID_B

echo "=== 5. PERBANDINGAN ISOLASI (READ COMMITTED vs REPEATABLE READ vs SERIALIZABLE) ==="
# HARUS: RC melihat perubahan commit B (non-repeatable read); RR konsisten; SERIALIZABLE memblokir UPDATE B (timeout)
for LEVEL in "READ COMMITTED" "REPEATABLE READ"; do
  run_pdo '$pdo->exec("UPDATE conc_inv SET allotment=10 WHERE id=1");'
  echo "--- Level: $LEVEL ---"
  export ISO_LVL="$LEVEL"
  run_pdo '
    $lvl = getenv("ISO_LVL");
    $pdo->exec("SET SESSION TRANSACTION ISOLATION LEVEL $lvl");
    $pdo->beginTransaction();
    $v1 = $pdo->query("SELECT allotment FROM conc_inv WHERE id=1")->fetchColumn();
    echo "[SESI A] ($lvl) baca-1 = $v1\n";
    usleep(800000);
    $v2 = $pdo->query("SELECT allotment FROM conc_inv WHERE id=1")->fetchColumn();
    echo "[SESI A] ($lvl) baca-2 setelah B commit = $v2\n";
    $pdo->commit();
  ' &
  PID_A=$!
  sleep 0.25
  run_pdo '
    $pdo->beginTransaction();
    $pdo->exec("UPDATE conc_inv SET allotment=20 WHERE id=1");
    $pdo->commit();
    echo "[SESI B] update allotment=20 & commit\n";
  ' &
  PID_B=$!
  wait $PID_A $PID_B
done

echo "--- Level: SERIALIZABLE ---"
run_pdo '$pdo->exec("UPDATE conc_inv SET allotment=10 WHERE id=1");'
run_pdo '
  $pdo->exec("SET SESSION TRANSACTION ISOLATION LEVEL SERIALIZABLE");
  $pdo->beginTransaction();
  $v1 = $pdo->query("SELECT allotment FROM conc_inv WHERE id=1")->fetchColumn();
  echo "[SESI A] (SERIALIZABLE) baca-1 (shared lock aktif) = $v1\n";
  usleep(1400000);
  $pdo->commit();
  echo "[SESI A] (SERIALIZABLE) commit lepas shared lock\n";
' &
PID_A=$!
sleep 0.25
run_pdo '
  $pdo->exec("SET SESSION innodb_lock_wait_timeout = 1");
  $pdo->beginTransaction();
  try {
    $pdo->exec("UPDATE conc_inv SET allotment=20 WHERE id=1");
    $pdo->commit();
    echo "[SESI B] UNEXPECTED COMMIT\n";
  } catch (PDOException $e) {
    echo "[SESI B] (SERIALIZABLE) UPDATE terblokir hingga timeout (" . $e->getCode() . "): " . $e->getMessage() . "\n";
    if ($pdo->inTransaction()) $pdo->rollBack();
  }
' &
PID_B=$!
wait $PID_A $PID_B

echo "=== 6. RETRY APLIKASI SQLSTATE 40001 MAKSIMAL 3 KALI ==="
# HARUS: retry berhasil di percobaan ke-3 dan berhenti melempar error setelah 3 kegagalan beruntun
php artisan tinker --execute='
use App\Services\MsbdDb;
$svc = app(MsbdDb::class);

$c1 = 0;
$res = $svc->transactionWithRetry(function () use (&$c1) {
    $c1++;
    if ($c1 < 3) {
        throw new PDOException("Deadlock simulasi", 40001);
    }
    return "SUKSES_PADA_PERCOBAAN_" . $c1;
}, 3);
echo "[RETRY CASE 1] attempts={$c1}, result={$res}\n";

$c2 = 0;
try {
    $svc->transactionWithRetry(function () use (&$c2) {
        $c2++;
        throw new PDOException("Deadlock permanen", 40001);
    }, 3);
} catch (Throwable $e) {
    echo "[RETRY CASE 2] attempts={$c2}, stopped_with_code=" . $e->getCode() . " msg=" . $e->getMessage() . "\n";
}
'

mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" roomify_test -e "DROP TABLE IF EXISTS conc_inv;"
mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" roomify -e "SELECT COUNT(*) AS bookings_akhir FROM bookings;"
# HARUS: bookings_akhir = 559

#!/usr/bin/env bash
# Diminta: Verifikasi implementasi terdistribusi: routing partisi audit_log, lag replikasi 3308, dan kelengkapan dokumen 2PC/CAP/sharding [M12].
# HARUS: baris uji ter-route ke partisi p202611 & p202612 (partition pruning), replica lag terbaca, semua seksi dokumen eksis, bookings=559.
set -euo pipefail

DB_HOST="127.0.0.1"
DB_USER="roomify"
DB_PASS="roomify_secret"
DOC="docs/msbd/distributed.md"

mariadb -h "$DB_HOST" -P 3306 -u "$DB_USER" -p"$DB_PASS" roomify -e "SELECT COUNT(*) AS bookings_awal FROM bookings;"
# HARUS: bookings_awal = 559

grep_assert() {
  local pattern="$1"
  local file="$2"
  local label="$3"
  if ! grep -Eq "$pattern" "$file"; then
    echo "FAIL: [$label] pola '$pattern' tidak ditemukan di $file"
    exit 1
  fi
  echo "OK: $label"
}

echo "=== 1. VERIFIKASI ROUTING PARTISI audit_log (p202611 vs p202612) ==="
# HARUS: insert 2026-11-29 masuk ke PARTITION (p202611) dan insert 2026-12-15 masuk ke PARTITION (p202612)
mariadb -h "$DB_HOST" -P 3306 -u "$DB_USER" -p"$DB_PASS" roomify <<'SQL'
DELETE FROM audit_log WHERE table_name = 'c14_probe';

INSERT INTO audit_log (created_at, table_name, row_id, action, old_data, new_data, db_user)
VALUES
  ('2026-11-29 10:00:00', 'c14_probe', 90001, 'INSERT', NULL, JSON_OBJECT('part', 'p202611'), CURRENT_USER()),
  ('2026-12-15 10:00:00', 'c14_probe', 90002, 'INSERT', NULL, JSON_OBJECT('part', 'p202612'), CURRENT_USER());

SELECT 'p202611' AS target_partisi, id, created_at, row_id, JSON_UNQUOTE(JSON_EXTRACT(new_data, '$.part')) AS tag
FROM audit_log PARTITION (p202611) WHERE table_name = 'c14_probe'
UNION ALL
SELECT 'p202612' AS target_partisi, id, created_at, row_id, JSON_UNQUOTE(JSON_EXTRACT(new_data, '$.part')) AS tag
FROM audit_log PARTITION (p202612) WHERE table_name = 'c14_probe';

EXPLAIN PARTITIONS
SELECT id, row_id FROM audit_log
WHERE created_at >= '2026-12-01 00:00:00' AND created_at < '2027-01-01 00:00:00';

DELETE FROM audit_log WHERE table_name = 'c14_probe';
SQL

echo "=== 2. VERIFIKASI REPLIKASI & REPLICA LAG (3306 -> 3308) ==="
# HARUS: Slave_IO_Running=Yes, Slave_SQL_Running=Yes, Seconds_Behind_Master terbaca numerik
bash database/msbd/06_replica_3308.sh
REPL_STATUS=$(mariadb -h "$DB_HOST" -P 3308 -u "$DB_USER" -p"$DB_PASS" -e "SHOW SLAVE STATUS\G")
echo "$REPL_STATUS" | grep -E "Slave_IO_Running:|Slave_SQL_Running:|Seconds_Behind_Master:|Master_Port:"
IO_RUN=$(echo "$REPL_STATUS" | awk -F': ' '/Slave_IO_Running:/{print $2}' | tr -d '[:space:]')
SQL_RUN=$(echo "$REPL_STATUS" | awk -F': ' '/Slave_SQL_Running:/{print $2}' | tr -d '[:space:]')
LAG=$(echo "$REPL_STATUS" | awk -F': ' '/Seconds_Behind_Master:/{print $2}' | tr -d '[:space:]')
test "$IO_RUN" = "Yes"
test "$SQL_RUN" = "Yes"
test "$LAG" != "NULL"
echo "OK: Replica lag terbaca = ${LAG} detik (IO=$IO_RUN, SQL=$SQL_RUN)"

echo "=== 3. VERIFIKASI SEKSI DOKUMEN distributed.md ==="
grep_assert "Fragmentasi Horizontal" "$DOC" "Seksi Fragmentasi"
grep_assert "Replikasi Asinkron" "$DOC" "Seksi Replikasi"
grep_assert "Two-Phase Commit \(2PC\)" "$DOC" "Seksi 2PC"
grep_assert "Analisis Teorema CAP" "$DOC" "Seksi CAP"
grep_assert "Sharding & Keputusan Arsitektural" "$DOC" "Seksi Sharding & Keputusan Arsitektural"

mariadb -h "$DB_HOST" -P 3306 -u "$DB_USER" -p"$DB_PASS" roomify -e "SELECT COUNT(*) AS bookings_akhir FROM bookings;"
# HARUS: bookings_akhir = 559

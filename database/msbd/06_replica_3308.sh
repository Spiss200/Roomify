#!/usr/bin/env bash
# Diminta: Replikasi asinkron dua instans MariaDB (primary 3306 -> replica 3308) [M10,M12].
# Dipilih: Instans replica user-space pada port 3308 dengan CHANGE MASTER TO ke primary 3306 (repl@127.0.0.1).
# Alternatif: Docker Compose multi-container (ditolak: Docker Desktop nonaktif & primary 3306 berjalan native).
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ME="$(whoami)"
REPL_DIR="/tmp/roomify_msbd_replica_3308_${ME}"
SOCK="${REPL_DIR}/replica.sock"
PIDFILE="${REPL_DIR}/replica.pid"
ERRLOG="${REPL_DIR}/replica.err"
DUMP_FILE="${ROOT_DIR}/docs/msbd/backup/roomify_drill_repl_init.sql"

if mariadb -h 127.0.0.1 -P 3308 -u roomify -proomify_secret -e "SELECT 1;" >/dev/null 2>&1; then
  IO_RUN=$(mariadb -h 127.0.0.1 -P 3308 -u roomify -proomify_secret -Nse "SHOW SLAVE STATUS\G" | awk -F': ' '/Slave_IO_Running:/{print $2}' | tr -d '[:space:]')
  SQL_RUN=$(mariadb -h 127.0.0.1 -P 3308 -u roomify -proomify_secret -Nse "SHOW SLAVE STATUS\G" | awk -F': ' '/Slave_SQL_Running:/{print $2}' | tr -d '[:space:]')
  if [[ "$IO_RUN" == "Yes" && "$SQL_RUN" == "Yes" ]]; then
    echo "[REPLICA 3308] Sudah berjalan & sinkron (IO=$IO_RUN, SQL=$SQL_RUN)."
    exit 0
  fi
fi

mkdir -p "$REPL_DIR" "${ROOT_DIR}/docs/msbd/backup"

if [[ ! -d "${REPL_DIR}/mysql" ]]; then
  echo "[REPLICA 3308] Inisialisasi datadir replica..."
  mariadb-install-db --datadir="$REPL_DIR" --user="$ME" --skip-test-db >/dev/null
fi

if ! mariadb -S "$SOCK" -u "$ME" -e "SELECT 1;" >/dev/null 2>&1; then
  echo "[REPLICA 3308] Menyalakan mariadbd replica di port 3308..."
  nohup /usr/sbin/mariadbd --no-defaults \
    --datadir="$REPL_DIR" \
    --port=3308 \
    --bind-address=127.0.0.1 \
    --socket="$SOCK" \
    --pid-file="$PIDFILE" \
    --log-error="$ERRLOG" \
    --server-id=2 \
    --log-bin=replica-bin \
    --binlog-format=ROW \
    --relay-log=relay-bin \
    --read-only=1 \
    --log-bin-trust-function-creators=1 \
    --event-scheduler=OFF \
    >/dev/null 2>&1 &

  for _ in $(seq 1 30); do
    if mariadb -S "$SOCK" -u "$ME" -e "SELECT 1;" >/dev/null 2>&1; then
      break
    fi
    sleep 0.5
  done
fi

mariadb -S "$SOCK" -u "$ME" <<'SQL'
CREATE USER IF NOT EXISTS 'roomify'@'localhost' IDENTIFIED BY 'roomify_secret';
CREATE USER IF NOT EXISTS 'roomify'@'127.0.0.1' IDENTIFIED BY 'roomify_secret';
GRANT ALL PRIVILEGES ON *.* TO 'roomify'@'localhost' WITH GRANT OPTION;
GRANT ALL PRIVILEGES ON *.* TO 'roomify'@'127.0.0.1' WITH GRANT OPTION;
FLUSH PRIVILEGES;
SQL

echo "[REPLICA 3308] Dump konsisten dari primary 3306 (--master-data=2)..."
mariadb-dump -h 127.0.0.1 -P 3306 -u roomify -proomify_secret \
  --single-transaction --routines --triggers --events --master-data=2 \
  --databases roomify roomify_test > "$DUMP_FILE"

MASTER_LINE=$(grep -m1 "CHANGE MASTER TO" "$DUMP_FILE")
LOG_FILE=$(echo "$MASTER_LINE" | sed -n "s/.*MASTER_LOG_FILE='\([^']*\)'.*/\1/p")
LOG_POS=$(echo "$MASTER_LINE" | sed -n "s/.*MASTER_LOG_POS=\([0-9]*\).*/\1/p")

echo "[REPLICA 3308] Muat dump ke replica & pasang CHANGE MASTER TO ($LOG_FILE @ $LOG_POS)..."
mariadb -S "$SOCK" -u "$ME" < "$DUMP_FILE"
mariadb -S "$SOCK" -u "$ME" <<SQL
STOP SLAVE;
RESET SLAVE ALL;
CHANGE MASTER TO
  MASTER_HOST='127.0.0.1',
  MASTER_PORT=3306,
  MASTER_USER='repl',
  MASTER_PASSWORD='repl_secret',
  MASTER_LOG_FILE='${LOG_FILE}',
  MASTER_LOG_POS=${LOG_POS};
START SLAVE;
SQL

sleep 1
mariadb -h 127.0.0.1 -P 3308 -u roomify -proomify_secret -e "SHOW SLAVE STATUS\G" | grep -E "Slave_IO_Running:|Slave_SQL_Running:|Seconds_Behind_Master:|Master_Log_File:"

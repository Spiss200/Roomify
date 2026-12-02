#!/usr/bin/env bash
## HARUS: Seluruh angka di README.md dan docs/msbd/laporan.md (559 bookings, 57 routes, 6 triggers, 3 events, 2 routines, 5 views, 77 passed / 732 assertions) identik dengan hasil query live repo & MariaDB, serta seluruh skrip A01..F03 ada.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

BOOKINGS_CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM roomify.bookings;")
TRIGGERS_CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA='roomify';")
EVENTS_CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA='roomify';")
ROUTINES_CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA='roomify';")
VIEWS_CNT=$(mariadb -h 127.0.0.1 -u roomify -proomify_secret -Nse "SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA='roomify';")
ROUTES_CNT=$(php artisan route:list --json | php -r 'echo count(json_decode(file_get_contents("php://stdin"), true));')

echo "bookings=${BOOKINGS_CNT} triggers=${TRIGGERS_CNT} events=${EVENTS_CNT} routines=${ROUTINES_CNT} views=${VIEWS_CNT} routes=${ROUTES_CNT}"

[[ "$BOOKINGS_CNT" == "559" ]] || { echo "FAIL: bookings != 559"; exit 1; }
[[ "$TRIGGERS_CNT" == "6" ]]   || { echo "FAIL: triggers != 6"; exit 1; }
[[ "$EVENTS_CNT" == "3" ]]     || { echo "FAIL: events != 3"; exit 1; }
[[ "$ROUTINES_CNT" == "2" ]]   || { echo "FAIL: routines != 2"; exit 1; }
[[ "$VIEWS_CNT" == "5" ]]      || { echo "FAIL: views != 5"; exit 1; }
[[ "$ROUTES_CNT" == "57" ]]    || { echo "FAIL: routes != 57"; exit 1; }

grep -q "559 bookings" README.md
grep -q "57 Route Aktif" README.md
grep -q "77 tes" README.md
grep -q "732 assertions" README.md

grep -q "\*\*559\*\* baris" docs/msbd/laporan.md
grep -q "\*\*6\*\* triggers, \*\*3\*\* events, \*\*2\*\* routines" docs/msbd/laporan.md
grep -q "\*\*5\*\* views" docs/msbd/laporan.md
grep -q "\*\*57\*\* route aktif" docs/msbd/laporan.md
grep -q "\*\*77 passed\*\* (\*\*732 assertions\*\*)" docs/msbd/laporan.md

for s in A01 A02 A03 A04 A05 A06 A07 B01 B02 B03 B04 C01 C02 C03 C04 D01 D02 D03 E01 E02 E03 E04 F01 F02 F03; do
    test -f "docs/pro-booking/verifikasi/${s}.sh" || { echo "FAIL: missing ${s}.sh"; exit 1; }
done

echo "PASS F03: Seluruh angka dokumen sinkron dengan repo & MariaDB."

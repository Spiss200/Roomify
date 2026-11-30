<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MsbdDemoController extends Controller
{
    public function index(): View
    {
        $schemaName = DB::getDatabaseName() ?: 'roomify';
        $sections = [];

        // 1. Ringkasan objek dari information_schema
        $sections['s1'] = $this->runSection(function () use ($schemaName) {
            $triggers = (int) (DB::selectOne(
                'SELECT COUNT(*) AS cnt FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ?',
                [$schemaName]
            )->cnt ?? 0);
            $events = (int) (DB::selectOne(
                'SELECT COUNT(*) AS cnt FROM information_schema.EVENTS WHERE EVENT_SCHEMA = ?',
                [$schemaName]
            )->cnt ?? 0);
            $routines = (int) (DB::selectOne(
                'SELECT COUNT(*) AS cnt FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = ?',
                [$schemaName]
            )->cnt ?? 0);
            $views = (int) (DB::selectOne(
                'SELECT COUNT(*) AS cnt FROM information_schema.VIEWS WHERE TABLE_SCHEMA = ?',
                [$schemaName]
            )->cnt ?? 0);

            return [
                'schema' => $schemaName,
                'triggers' => $triggers,
                'events' => $events,
                'routines' => $routines,
                'views' => $views,
            ];
        });

        // 2. fn_hitung_total(350000, 2, 0.11)
        $sections['s2'] = $this->runSection(function () {
            $row = DB::selectOne('SELECT fn_hitung_total(350000, 2, 0.11) AS total');
            return [
                'expression' => 'fn_hitung_total(350000, 2, 0.11)',
                'total' => $row->total ?? null,
            ];
        });

        // 3. Demo trigger AMAN: DB::transaction + rollBack()
        $sections['s3'] = $this->runSection(function () {
            $countBefore = (int) DB::table('bookings')->count();
            $priceColumn = Schema::hasColumn('bookings', 'price_per_night') ? 'price_per_night' : 'room_price';
            $demoCode = 'RMF-DEMO-' . date('His');

            $triggeredTotal = null;
            $paymentsAuto = 0;
            $auditInfo = 'Tidak diukur';

            DB::beginTransaction();
            try {
                $auditBefore = null;
                try {
                    $auditBefore = (int) DB::table('audit_log')->count();
                } catch (\Throwable $e) {
                    $auditBefore = null;
                }

                $bookingId = DB::table('bookings')->insertGetId([
                    'booking_code' => $demoCode,
                    'user_id' => 1,
                    'hotel_id' => 'hotel-demo-msbd',
                    'hotel_name' => 'Hotel Demo MSBD',
                    'room_type' => 'Deluxe Demo',
                    $priceColumn => 350000,
                    'checkin_date' => '2027-02-10',
                    'checkout_date' => '2027-02-12',
                    'nights' => 2,
                    'guests' => 2,
                    'guest_name' => 'Demo Trigger',
                    'guest_email' => 'demo@roomify.local',
                    'guest_phone' => '081200009999',
                    'no_ktp' => 'enc_demo_trigger',
                    'subtotal' => 700000,
                    'tax' => 0,
                    'total_price' => 0,
                    'payment_method' => 'pending',
                    'payment_status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $inserted = DB::table('bookings')->where('id', $bookingId)->first();
                $triggeredTotal = $inserted->total_price ?? null;
                $paymentsAuto = (int) DB::table('payments')
                    ->where('booking_id', $bookingId)
                    ->where('status', 'pending')
                    ->count();

                if ($auditBefore !== null) {
                    try {
                        $auditAfter = (int) DB::table('audit_log')->count();
                        $auditInfo = '+' . ($auditAfter - $auditBefore) . ' baris';
                    } catch (\Throwable $e) {
                        $auditInfo = 'Ditolak least-privilege (roomify_app)';
                    }
                } else {
                    $auditInfo = 'Dilindungi least-privilege (roomify_app ditolak SELECT audit_log)';
                }
            } finally {
                DB::rollBack();
            }

            $countAfter = (int) DB::table('bookings')->count();

            return [
                'price_column' => $priceColumn,
                'booking_code' => $demoCode,
                'triggered_total' => $triggeredTotal,
                'payments_auto' => $paymentsAuto,
                'audit_info' => $auditInfo,
                'count_before' => $countBefore,
                'count_after' => $countAfter,
                'rolled_back' => $countBefore === $countAfter,
            ];
        });

        // 4. Idempotency: CALL sp_proses_pembayaran pada booking paid -> tangkap SQLSTATE 45000
        $sections['s4'] = $this->runSection(function () {
            $paidBooking = DB::table('bookings')
                ->where('payment_status', 'paid')
                ->select('id', 'booking_code', 'payment_status')
                ->first();

            if (! $paidBooking) {
                return [
                    'booking_code' => '-',
                    'sqlstate' => '-',
                    'rejected' => false,
                    'message' => 'Tidak ada booking berstatus paid untuk diuji.',
                ];
            }

            $sqlState = null;
            $message = 'Tidak ditolak';
            $rejected = false;

            try {
                DB::statement('CALL sp_proses_pembayaran(?, ?, ?)', [
                    $paidBooking->id,
                    'bca',
                    'DEMO-IDEM-' . time(),
                ]);
            } catch (QueryException $e) {
                $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
                $message = (string) ($e->errorInfo[2] ?? $e->getMessage());
                $rejected = ($sqlState === '45000') || str_contains($message, 'sudah dibayar');
            }

            return [
                'booking_id' => $paidBooking->id,
                'booking_code' => $paidBooking->booking_code,
                'sqlstate' => $sqlState,
                'rejected' => $rejected,
                'message' => $message,
            ];
        });

        // 5. v_booking_detail LIMIT 5
        $sections['s5'] = $this->runSection(function () {
            $rows = DB::select('SELECT * FROM v_booking_detail LIMIT 5');
            return $this->toTable($rows);
        });

        // 6. v_booking_own user 1 vs user 2
        $sections['s6'] = $this->runSection(function () {
            DB::statement('REPLACE INTO app_session_user(conn_id, user_id) VALUES (CONNECTION_ID(), ?)', [1]);
            $u1Rows = DB::select('SELECT id, booking_code, user_id, hotel_name, total_price, payment_status FROM v_booking_own LIMIT 5');

            DB::statement('REPLACE INTO app_session_user(conn_id, user_id) VALUES (CONNECTION_ID(), ?)', [2]);
            $u2Rows = DB::select('SELECT id, booking_code, user_id, hotel_name, total_price, payment_status FROM v_booking_own LIMIT 5');

            return [
                'user_1' => $this->toTable($u1Rows),
                'user_2' => $this->toTable($u2Rows),
            ];
        });

        // 7. mv_pendapatan_bulanan (seluruh baris)
        $sections['s7'] = $this->runSection(function () {
            $rows = DB::select('SELECT * FROM mv_pendapatan_bulanan ORDER BY bulan');
            return $this->toTable($rows);
        });

        // 8. Daftar event (information_schema.EVENTS)
        $sections['s8'] = $this->runSection(function () use ($schemaName) {
            $rows = DB::select(
                'SELECT EVENT_NAME, INTERVAL_VALUE, INTERVAL_FIELD, STATUS, LAST_EXECUTED FROM information_schema.EVENTS WHERE EVENT_SCHEMA = ? ORDER BY EVENT_NAME',
                [$schemaName]
            );
            return $this->toTable($rows);
        });

        // 9. Partisi audit_log (information_schema.PARTITIONS)
        $sections['s9'] = $this->runSection(function () use ($schemaName) {
            $rows = DB::select(
                'SELECT PARTITION_NAME, PARTITION_METHOD, PARTITION_EXPRESSION, PARTITION_DESCRIPTION, TABLE_ROWS FROM information_schema.PARTITIONS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY PARTITION_ORDINAL_POSITION',
                [$schemaName, 'audit_log']
            );
            return $this->toTable($rows);
        });

        // 10. EXPLAIN query dashboard
        $sections['s10'] = $this->runSection(function () {
            $rows = DB::select(
                "EXPLAIN SELECT id, booking_code, hotel_name, total_price, payment_status FROM bookings WHERE user_id = 156 ORDER BY id DESC LIMIT 10"
            );
            return $this->toTable($rows);
        });

        // 11. CTE + window: pendapatan paid per bulan + running total (SUM OVER) + LAG
        $sections['s11'] = $this->runSection(function () {
            $rows = DB::select(
                "WITH bulanan AS (
                    SELECT DATE_FORMAT(created_at, '%Y-%m') AS bulan,
                           COUNT(*) AS total_paid,
                           SUM(total_price) AS pendapatan
                    FROM bookings
                    WHERE payment_status = 'paid'
                    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                )
                SELECT bulan,
                       total_paid,
                       pendapatan,
                       SUM(pendapatan) OVER (ORDER BY bulan) AS running_total,
                       LAG(pendapatan) OVER (ORDER BY bulan) AS bulan_sebelumnya
                FROM bulanan
                ORDER BY bulan"
            );
            return $this->toTable($rows);
        });

        // 12. Bukti restore: COUNT roomify_restore_test.bookings (null-safe)
        $sections['s12'] = $this->runSection(function () {
            $row = DB::selectOne('SELECT COUNT(*) AS cnt FROM roomify_restore_test.bookings');
            return [
                'count' => $row->cnt ?? null,
            ];
        });

        // 13. Matriks role statis (app_rw / app_report)
        $sections['s13'] = [
            'ok' => true,
            'error' => null,
            'data' => [
                'columns' => ['Role / User', 'Target Schema', 'Hak DML / Execute', 'Akses Ditolak (Least Privilege)'],
                'rows' => [
                    ['app_rw (roomify_app)', 'roomify.*', 'SELECT, INSERT, UPDATE, DELETE pada tabel/view aplikasi + EXECUTE sp_proses_pembayaran & fn_hitung_total', 'audit_log, migrations, roomify_test.*, seluruh DDL (CREATE/ALTER/DROP)'],
                    ['app_report (roomify_report)', 'roomify.* (view/MV/audit)', 'SELECT (read-only) pada v_booking_detail, mv_pendapatan_bulanan, audit_log', 'INSERT, UPDATE, DELETE, EXECUTE prosedur tulis, tabel mentah sensitif, seluruh DDL'],
                ],
            ],
        ];

        return view('msbd.index', [
            'sections' => $sections,
            'schemaName' => $schemaName,
        ]);
    }

    /**
     * @return array{ok: bool, data: mixed, error: ?string}
     */
    private function runSection(callable $fn): array
    {
        try {
            return [
                'ok' => true,
                'data' => $fn(),
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'data' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param array<int, object> $rows
     * @return array{columns: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function toTable(array $rows): array
    {
        if (empty($rows)) {
            return ['columns' => [], 'rows' => []];
        }

        $columns = array_keys((array) $rows[0]);
        $formattedRows = array_map(static function ($row) use ($columns) {
            $arr = (array) $row;
            return array_map(static fn ($col) => $arr[$col] ?? null, $columns);
        }, $rows);

        return [
            'columns' => $columns,
            'rows' => $formattedRows,
        ];
    }
}

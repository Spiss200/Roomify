<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        $sql = preg_replace('/^\s*USE\s+roomify\s*;\s*$/mi', '', file_get_contents(database_path('msbd/01_objek.sql')));
        DB::unprepared($sql);
        Schema::table('bookings', function ($t) {
            if (!Schema::hasIndex('bookings','idx_bookings_user_created')) $t->index(['user_id','created_at'],'idx_bookings_user_created');
            if (!Schema::hasIndex('bookings','idx_bookings_hotel_dates')) $t->index(['hotel_id','checkin_date','checkout_date'],'idx_bookings_hotel_dates');
        });
        Schema::table('payments', function ($t) {
            if (!Schema::hasIndex('payments','idx_payments_status')) $t->index('status','idx_payments_status');
        });
        try { DB::statement('SET GLOBAL event_scheduler = ON'); } catch (\Throwable $e) {}
    }
    public function down(): void
    {
        DB::unprepared('DROP EVENT IF EXISTS evt_refresh_mv; DROP EVENT IF EXISTS evt_expire_unpaid;
            DROP VIEW IF EXISTS v_booking_detail; DROP VIEW IF EXISTS v_booking_own; DROP VIEW IF EXISTS v_booking_pending;
            DROP TRIGGER IF EXISTS trg_bookings_total; DROP TRIGGER IF EXISTS trg_bookings_overbook;
            DROP TRIGGER IF EXISTS trg_bookings_auto_payment; DROP TRIGGER IF EXISTS trg_bookings_audit_ins;
            DROP TRIGGER IF EXISTS trg_bookings_audit_upd; DROP TRIGGER IF EXISTS trg_payments_audit_upd;
            DROP PROCEDURE IF EXISTS sp_proses_pembayaran; DROP FUNCTION IF EXISTS fn_hitung_total;
            DROP SEQUENCE IF EXISTS seq_invoice; DROP TABLE IF EXISTS payments; DROP TABLE IF EXISTS audit_log;
            DROP TABLE IF EXISTS room_inventory; DROP TABLE IF EXISTS mv_pendapatan_bulanan;');
    }
};

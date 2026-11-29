<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3 (Contract): wajibkan price_per_night NOT NULL, perbarui trigger/view, pertahankan fasad v_bookings_legacy, dan hapus room_price.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('bookings', 'room_price') && Schema::hasColumn('bookings', 'price_per_night')) {
            DB::statement('UPDATE bookings SET price_per_night = COALESCE(price_per_night, room_price, 0) WHERE price_per_night IS NULL');
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE bookings MODIFY COLUMN price_per_night INT NOT NULL');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_bookings_ec_ins;');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_bookings_ec_upd;');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_bookings_total;');
            DB::unprepared('
                CREATE TRIGGER trg_bookings_total BEFORE INSERT ON bookings FOR EACH ROW
                IF (@msbd_loading IS NULL) THEN
                  SET NEW.total_price = fn_hitung_total(NEW.price_per_night, NEW.nights, 0.11);
                END IF
            ');
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS v_booking_public');
            DB::statement('DROP VIEW IF EXISTS v_bookings_legacy');
        }

        if (Schema::hasColumn('bookings', 'room_price')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropColumn('room_price');
            });
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('CREATE VIEW v_booking_public AS
                SELECT id, booking_code, user_id, hotel_id, hotel_name, hotel_foto, room_type, price_per_night,
                       checkin_date, checkin_time, checkout_date, checkout_time, nights, guests,
                       guest_name, guest_email, guest_phone, special_requests, subtotal, tax,
                       total_price, payment_method, payment_status, created_at, updated_at
                FROM bookings');
        } else {
            DB::statement('CREATE OR REPLACE VIEW v_booking_own AS
                SELECT b.* FROM bookings b
                JOIN app_session_user s ON s.conn_id = CONNECTION_ID() AND b.user_id = s.user_id');

            DB::statement('CREATE OR REPLACE VIEW v_booking_public AS
                SELECT id, booking_code, user_id, hotel_id, hotel_name, hotel_foto, room_type, price_per_night,
                       checkin_date, checkin_time, checkout_date, checkout_time, nights, guests,
                       guest_name, guest_email, guest_phone, special_requests, subtotal, tax,
                       total_price, payment_method, payment_status, created_at, updated_at
                FROM bookings');

            DB::statement('CREATE OR REPLACE VIEW v_bookings_legacy AS
                SELECT id, booking_code, user_id, hotel_id, hotel_name, hotel_foto, room_type,
                       price_per_night AS room_price, price_per_night,
                       checkin_date, checkin_time, checkout_date, checkout_time, nights, guests,
                       guest_name, guest_email, guest_phone, no_ktp, special_requests,
                       subtotal, tax, total_price, payment_method, payment_status, created_at, updated_at
                FROM bookings');
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('bookings', 'room_price')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->integer('room_price')->nullable()->after('room_type');
            });
            DB::statement('UPDATE bookings SET room_price = price_per_night');
        }
    }
};

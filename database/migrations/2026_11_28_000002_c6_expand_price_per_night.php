<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1 (Expand): tambah kolom nullable price_per_night dan view fasad v_bookings_legacy.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('bookings', 'price_per_night')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->integer('price_per_night')->nullable()->after('room_price');
            });
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('CREATE OR REPLACE VIEW v_bookings_legacy AS
                SELECT id, booking_code, user_id, hotel_id, hotel_name, hotel_foto, room_type,
                       COALESCE(room_price, price_per_night) AS room_price, price_per_night,
                       checkin_date, checkin_time, checkout_date, checkout_time, nights, guests,
                       guest_name, guest_email, guest_phone, no_ktp, special_requests,
                       subtotal, tax, total_price, payment_method, payment_status, created_at, updated_at
                FROM bookings');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS v_bookings_legacy');
        }
        if (Schema::hasColumn('bookings', 'price_per_night')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropColumn('price_per_night');
            });
        }
    }
};

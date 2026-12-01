<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * A1: Tambah kolom idempotency_key (UNIQUE NULL-able) di bookings + backfill UUID baris lama + perbarui v_booking_public.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('bookings', 'idempotency_key')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('idempotency_key', 64)->nullable()->unique()->after('booking_code');
            });
        }

        // Backfill UUID pada seluruh baris lama tanpa mengubah jumlah baris
        DB::table('bookings')
            ->select('id')
            ->whereNull('idempotency_key')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('bookings')
                        ->where('id', $row->id)
                        ->update(['idempotency_key' => (string) Str::uuid()]);
                }
            });

        // Pastikan v_booking_public mengekspos idempotency_key tanpa no_ktp
        $priceCol = Schema::hasColumn('bookings', 'price_per_night') ? 'price_per_night' : 'room_price';
        $sql = "SELECT id, booking_code, idempotency_key, user_id, hotel_id, hotel_name, hotel_foto, room_type, {$priceCol},
                       checkin_date, checkin_time, checkout_date, checkout_time, nights, guests,
                       guest_name, guest_email, guest_phone, special_requests, subtotal, tax,
                       total_price, payment_method, payment_status, created_at, updated_at
                FROM bookings";

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS v_booking_public');
            DB::statement("CREATE VIEW v_booking_public AS {$sql}");
        } else {
            DB::statement("CREATE OR REPLACE VIEW v_booking_public AS {$sql}");
        }
    }

    public function down(): void
    {
        $priceCol = Schema::hasColumn('bookings', 'price_per_night') ? 'price_per_night' : 'room_price';
        $sql = "SELECT id, booking_code, user_id, hotel_id, hotel_name, hotel_foto, room_type, {$priceCol},
                       checkin_date, checkin_time, checkout_date, checkout_time, nights, guests,
                       guest_name, guest_email, guest_phone, special_requests, subtotal, tax,
                       total_price, payment_method, payment_status, created_at, updated_at
                FROM bookings";

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS v_booking_public');
            DB::statement("CREATE VIEW v_booking_public AS {$sql}");
        } else {
            DB::statement("CREATE OR REPLACE VIEW v_booking_public AS {$sql}");
        }

        if (Schema::hasColumn('bookings', 'idempotency_key')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropUnique('bookings_idempotency_key_unique');
                $table->dropColumn('idempotency_key');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $driver = DB::getDriverName();
        $sql = 'SELECT id, booking_code, user_id, hotel_id, hotel_name, hotel_foto, room_type, room_price,
                       checkin_date, checkin_time, checkout_date, checkout_time, nights, guests,
                       guest_name, guest_email, guest_phone, special_requests, subtotal, tax,
                       total_price, payment_method, payment_status, created_at, updated_at
                FROM bookings';

        if ($driver === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS v_booking_public');
            DB::statement("CREATE VIEW v_booking_public AS {$sql}");
        } else {
            DB::statement("CREATE OR REPLACE VIEW v_booking_public AS {$sql}");
        }

        if (Schema::hasTable('bookings')) {
            DB::table('bookings')->select('id', 'no_ktp')->orderBy('id')->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    if (empty($row->no_ktp)) {
                        continue;
                    }
                    try {
                        Crypt::decryptString($row->no_ktp);
                    } catch (\Throwable $e) {
                        DB::table('bookings')->where('id', $row->id)->update([
                            'no_ktp' => Crypt::encryptString((string) $row->no_ktp),
                        ]);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_booking_public');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 (Dual-write + Backfill): isi price_per_night dari room_price dan pasang trigger sinkronisasi dua arah.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('bookings', 'room_price') && Schema::hasColumn('bookings', 'price_per_night')) {
            DB::statement('UPDATE bookings SET price_per_night = room_price WHERE price_per_night IS NULL');
        }

        if (DB::getDriverName() !== 'sqlite' && Schema::hasColumn('bookings', 'room_price')) {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_bookings_ec_ins;');
            DB::unprepared('
                CREATE TRIGGER trg_bookings_ec_ins BEFORE INSERT ON bookings FOR EACH ROW
                PRECEDES trg_bookings_total
                BEGIN
                  IF NEW.price_per_night IS NULL AND NEW.room_price IS NOT NULL THEN
                    SET NEW.price_per_night = NEW.room_price;
                  ELSEIF NEW.room_price IS NULL AND NEW.price_per_night IS NOT NULL THEN
                    SET NEW.room_price = NEW.price_per_night;
                  ELSEIF NEW.price_per_night IS NOT NULL AND NEW.room_price <> NEW.price_per_night THEN
                    SET NEW.room_price = NEW.price_per_night;
                  END IF;
                END
            ');

            DB::unprepared('DROP TRIGGER IF EXISTS trg_bookings_ec_upd;');
            DB::unprepared('
                CREATE TRIGGER trg_bookings_ec_upd BEFORE UPDATE ON bookings FOR EACH ROW
                BEGIN
                  IF NEW.price_per_night IS NOT NULL AND NOT (NEW.price_per_night <=> OLD.price_per_night) THEN
                    SET NEW.room_price = NEW.price_per_night;
                  ELSEIF NEW.room_price IS NOT NULL AND NOT (NEW.room_price <=> OLD.room_price) THEN
                    SET NEW.price_per_night = NEW.room_price;
                  END IF;
                END
            ');

            DB::statement('CREATE OR REPLACE VIEW v_bookings_legacy AS
                SELECT id, booking_code, user_id, hotel_id, hotel_name, hotel_foto, room_type,
                       COALESCE(price_per_night, room_price) AS room_price, price_per_night,
                       checkin_date, checkin_time, checkout_date, checkout_time, nights, guests,
                       guest_name, guest_email, guest_phone, no_ktp, special_requests,
                       subtotal, tax, total_price, payment_method, payment_status, created_at, updated_at
                FROM bookings');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_bookings_ec_ins;');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_bookings_ec_upd;');
        }
    }
};

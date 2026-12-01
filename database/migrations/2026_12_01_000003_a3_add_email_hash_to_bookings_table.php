<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A3: Tambah kolom email_hash = SHA-256(lower(email)) pada bookings, backfill data lama, dan perbarui v_booking_public.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('bookings', 'email_hash')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('email_hash', 64)->nullable()->index()->after('guest_email');
            });
        }

        // Backfill SHA-256(lower(trim(guest_email))) untuk seluruh baris lama
        DB::table('bookings')
            ->select('id', 'guest_email')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $hash = hash('sha256', mb_strtolower(trim((string) $row->guest_email)));
                    DB::table('bookings')
                        ->where('id', $row->id)
                        ->update(['email_hash' => $hash]);
                }
            });

        $this->refreshPublicView(includeEmailHash: true);
    }

    public function down(): void
    {
        $this->refreshPublicView(includeEmailHash: false);

        if (Schema::hasColumn('bookings', 'email_hash')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropIndex(['email_hash']);
                $table->dropColumn('email_hash');
            });
        }
    }

    private function refreshPublicView(bool $includeEmailHash): void
    {
        $priceCol = Schema::hasColumn('bookings', 'price_per_night') ? 'price_per_night' : 'room_price';
        $hashCol = $includeEmailHash ? 'email_hash, ' : '';
        $sql = "SELECT id, booking_code, idempotency_key, user_id, hotel_id, hotel_name, hotel_foto, room_type, {$priceCol},
                       checkin_date, checkin_time, checkout_date, checkout_time, nights, guests,
                       guest_name, guest_email, {$hashCol}guest_phone, special_requests, subtotal, tax,
                       total_price, payment_method, payment_status, created_at, updated_at
                FROM bookings";

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS v_booking_public');
            DB::statement("CREATE VIEW v_booking_public AS {$sql}");
        } else {
            DB::statement("CREATE OR REPLACE VIEW v_booking_public AS {$sql}");
        }
    }
};

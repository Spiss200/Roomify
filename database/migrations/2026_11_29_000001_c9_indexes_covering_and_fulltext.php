<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * C9 [M06]: Covering index untuk dashboard user & FULLTEXT index hotel_name pada tabel bookings.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasIndex('bookings', 'idx_bookings_dash_cover')) {
                $table->index(
                    ['user_id', 'created_at', 'payment_status', 'total_price', 'booking_code', 'id'],
                    'idx_bookings_dash_cover'
                );
            }
        });

        if (DB::getDriverName() !== 'sqlite' && ! Schema::hasIndex('bookings', 'ft_bookings_hotel_name')) {
            DB::statement('ALTER TABLE bookings ADD FULLTEXT INDEX ft_bookings_hotel_name (hotel_name)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite' && Schema::hasIndex('bookings', 'ft_bookings_hotel_name')) {
            DB::statement('ALTER TABLE bookings DROP INDEX ft_bookings_hotel_name');
        }

        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasIndex('bookings', 'idx_bookings_dash_cover')) {
                $table->dropIndex('idx_bookings_dash_cover');
            }
        });
    }
};

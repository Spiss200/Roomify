<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A7: Tambah kolom terstruktur pada tabel reviews untuk review gating (paid + checkout < today, maks 1/booking, Verified stay).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->after('user_id')->unique('reviews_booking_id_unique')->constrained('bookings')->nullOnDelete();
            $table->string('hotel_id', 64)->nullable()->after('booking_id');
            $table->string('reviewer_name', 120)->nullable()->after('hotel_id');
            $table->unsignedTinyInteger('rating')->nullable()->after('reviewer_name');
            $table->text('comment')->nullable()->after('rating');
            $table->boolean('verified_stay')->default(false)->after('comment');

            $table->index(['hotel_id', 'verified_stay'], 'reviews_hotel_verified_idx');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE reviews ADD CONSTRAINT chk_review_rating CHECK (rating IS NULL OR (rating >= 1 AND rating <= 5))');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE reviews DROP CONSTRAINT IF EXISTS chk_review_rating');
        }

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex('reviews_hotel_verified_idx');
            $table->dropForeign(['user_id']);
            $table->dropForeign(['booking_id']);
            $table->dropUnique('reviews_booking_id_unique');
            $table->dropColumn([
                'user_id',
                'booking_id',
                'hotel_id',
                'reviewer_name',
                'rating',
                'comment',
                'verified_stay',
            ]);
        });
    }
};

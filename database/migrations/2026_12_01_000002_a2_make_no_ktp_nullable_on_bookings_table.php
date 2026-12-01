<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A2: Ubah kolom bookings.no_ktp menjadi NULL-able (opsional saat checkout; wajib ditunjukkan saat check-in) dengan enkripsi tetap aktif.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('bookings', 'no_ktp')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('no_ktp', 255)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bookings', 'no_ktp')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('no_ktp', 255)->nullable(false)->change();
            });
        }
    }
};

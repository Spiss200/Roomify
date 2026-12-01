<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A5: Izinkan status 'refunded' pada constraint chk_pay_status tabel payments untuk simulasi pembatalan H-1.
 */
return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS chk_pay_status');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT chk_pay_status CHECK (status IN ('pending','success','failed','expired','refunded'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("UPDATE payments SET status = 'failed' WHERE status = 'refunded'");
            DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS chk_pay_status');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT chk_pay_status CHECK (status IN ('pending','success','failed','expired'))");
        }
    }
};

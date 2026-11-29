<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;

class MsbdTransfer extends Command
{
    protected $signature = 'msbd:transfer {--sqlite=database/database.sqlite}';
    protected $description = 'Pindahkan users/bookings/reviews SQLite -> MariaDB, salin semua kolom dinamis';

    private function copyTable(PDO $src, string $table): int
    {
        if (!Schema::hasTable($table)) return 0;
        $target = Schema::getColumnListing($table);
        $has = $src->query("SELECT name FROM sqlite_master WHERE type='table' AND name='{$table}'")->fetch();
        if (!$has) return 0;
        $rows = $src->query("SELECT * FROM {$table}")->fetchAll(PDO::FETCH_ASSOC);
        $n = 0;
        foreach ($rows as $row) {
            $data = [];
            foreach ($row as $k => $v) if (in_array($k, $target, true)) $data[$k] = $v;
            if ($table === 'bookings' && !in_array('room_price', $target, true) && in_array('price_per_night', $target, true) && isset($row['room_price'])) {
                $data['price_per_night'] = $row['room_price'];
            }
            if (!isset($data['id'])) continue;
            if ($table === 'bookings' && ($data['payment_status'] ?? '') === 'unpaid') $data['payment_status'] = 'pending';
            DB::table($table)->updateOrInsert(['id' => $data['id']], $data);
            $n++;
        }
        return $n;
    }

    public function handle(): int
    {
        $path = base_path($this->option('sqlite'));
        if (!is_file($path)) { $this->error("File SQLite tidak ada: $path"); return 1; }
        $src = new PDO('sqlite:'.$path);
        $src->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        DB::statement('SET @msbd_loading = 1');   // trigger bisnis tidur selama transfer
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');

        $u = $this->copyTable($src, 'users');     $this->info("users dipindah: $u");
        $b = $this->copyTable($src, 'bookings');  $this->info("bookings dipindah: $b");
        $r = $this->copyTable($src, 'reviews');   $this->info("reviews dipindah: $r");

        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        DB::statement('SET @msbd_loading = NULL');
        $this->info('✅ transfer selesai — trigger bisnis aktif kembali');
        return 0;
    }
}

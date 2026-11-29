<?php
namespace App\Services;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class MsbdDb
{
    /**
     * Jalankan transaksi dengan retry otomatis saat terjadi SQLSTATE 40001 (deadlock / serialization failure).
     */
    public function transactionWithRetry(callable $callback, int $maxAttempts = 3): mixed
    {
        $attempt = 0;
        while (true) {
            $attempt++;
            try {
                return DB::transaction($callback);
            } catch (\Throwable $e) {
                $sqlState = $e instanceof QueryException ? ($e->errorInfo[0] ?? $e->getCode()) : $e->getCode();
                $driverCode = $e instanceof QueryException ? ($e->errorInfo[1] ?? null) : null;
                $isSerializationFailure = ((string) $sqlState === '40001') || ((int) $driverCode === 1213);

                if (! $isSerializationFailure || $attempt >= $maxAttempts) {
                    throw $e;
                }
                usleep(50_000 * $attempt);
            }
        }
    }

    // Pembayaran atomik + idempotency dijamin procedure (SIGNAL bila sudah paid).
    public function pay(int $bookingId, string $method, string $reference): void
    {
        $this->transactionWithRetry(function () use ($bookingId, $method, $reference) {
            DB::statement('CALL sp_proses_pembayaran(?, ?, ?)', [$bookingId, $method, $reference]);
        }, 3);
    }
    // Isolasi baris ala-RLS: set variabel sesi lalu baca view.
    public function ownBookings(int $userId)
    {
        DB::statement('REPLACE INTO app_session_user(conn_id,user_id) VALUES (CONNECTION_ID(), ?)', [$userId]);
        return DB::table('v_booking_own')->orderByDesc('id')->get();
    }
    public function report()
    {
        return DB::table('mv_pendapatan_bulanan')->orderBy('bulan')->get();
    }
    public function detail()
    {
        return DB::table('v_booking_detail')->orderByDesc('id')->get();
    }
    public function publicBookingByCode(string $code)
    {
        return DB::table('v_booking_public')->where('booking_code', $code)->first();
    }
    public function publicBookingsByUser(int $userId, int $limit = 3)
    {
        return DB::table('v_booking_public')->where('user_id', $userId)->orderByDesc('id')->take($limit)->get();
    }
}

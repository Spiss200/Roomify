<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;

class MsbdDb
{
    // Pembayaran atomik + idempotency dijamin procedure (SIGNAL bila sudah paid).
    public function pay(int $bookingId, string $method, string $reference): void
    {
        DB::transaction(function () use ($bookingId, $method, $reference) {
            DB::statement('CALL sp_proses_pembayaran(?, ?, ?)', [$bookingId, $method, $reference]);
        });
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

<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\MsbdDb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingClaimController extends Controller
{
    public function claim(Request $request, MsbdDb $msbd): RedirectResponse
    {
        $user = $request->user();
        $emailHash = Booking::computeEmailHash($user->email);

        $claimed = $msbd->transactionWithRetry(function () use ($user, $emailHash): int {
            $rows = Booking::whereNull('user_id')
                ->where('email_hash', $emailHash)
                ->lockForUpdate()
                ->get();

            foreach ($rows as $booking) {
                $booking->update(['user_id' => $user->id]);
            }

            return $rows->count();
        }, 3);

        if ($claimed > 0) {
            return redirect()->route('dashboard')
                ->with('status', "{$claimed} pemesanan tamu ber-email {$user->email} berhasil diklaim ke akun Anda.");
        }

        return redirect()->route('dashboard')
            ->with('status', 'Tidak ada pemesanan tamu baru yang perlu diklaim.');
    }
}

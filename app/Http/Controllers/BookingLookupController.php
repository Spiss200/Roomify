<?php

namespace App\Http\Controllers;

use App\Http\Requests\LookupBookingRequest;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BookingLookupController extends Controller
{
    private const SAFE_COLUMNS = [
        'id',
        'booking_code',
        'user_id',
        'hotel_id',
        'hotel_name',
        'hotel_foto',
        'room_type',
        'price_per_night',
        'checkin_date',
        'checkin_time',
        'checkout_date',
        'checkout_time',
        'nights',
        'guests',
        'guest_name',
        'guest_email',
        'email_hash',
        'guest_phone',
        'special_requests',
        'subtotal',
        'tax',
        'total_price',
        'payment_method',
        'payment_status',
        'created_at',
        'updated_at',
    ];

    public function index(Request $request)
    {
        $booking = null;
        $canCancel = false;
        $cancelReason = null;

        $verified = session('lookup_verified');
        if (is_array($verified) && ! empty($verified['booking_code']) && ! empty($verified['email_hash'])) {
            $booking = Booking::select(self::SAFE_COLUMNS)
                ->with('payments:id,booking_id,method,amount,status,reference,paid_at,created_at')
                ->where('booking_code', $verified['booking_code'])
                ->where('email_hash', $verified['email_hash'])
                ->first();

            if ($booking) {
                [$canCancel, $cancelReason] = $this->evaluateCancellation($booking);
            } else {
                session()->forget('lookup_verified');
            }
        }

        return view('booking.lookup', [
            'booking'        => $booking,
            'canCancel'      => $canCancel,
            'cancelReason'   => $cancelReason,
            'prefillCode'    => old('booking_code', $request->query('booking_code', $booking?->booking_code ?? '')),
            'prefillEmail'   => old('email', $booking?->guest_email ?? ''),
        ]);
    }

    public function search(LookupBookingRequest $request)
    {
        $validated = $request->validated();
        $code = strtoupper(trim($validated['booking_code']));
        $hash = Booking::computeEmailHash($validated['email']);

        $booking = Booking::select(self::SAFE_COLUMNS)
            ->where('booking_code', $code)
            ->where('email_hash', $hash)
            ->first();

        if (! $booking) {
            session()->forget('lookup_verified');

            return back()
                ->withInput($request->only('booking_code', 'email'))
                ->withErrors([
                    'lookup' => 'Data pemesanan tidak ditemukan atau email tidak cocok. Periksa kembali kode pemesanan dan email Anda.',
                ]);
        }

        session([
            'lookup_verified' => [
                'booking_code' => $booking->booking_code,
                'email_hash'   => $hash,
            ],
        ]);

        return redirect()->route('booking.lookup');
    }

    public function reset()
    {
        session()->forget('lookup_verified');

        return redirect()->route('booking.lookup');
    }

    public static function evaluateCancellation(Booking $booking): array
    {
        if ($booking->payment_status === 'cancelled') {
            return [false, 'Pemesanan ini sudah dibatalkan sebelumnya.'];
        }

        if ($booking->payment_status === 'expired') {
            return [false, 'Pemesanan ini telah kedaluwarsa secara otomatis oleh sistem.'];
        }

        if (! in_array($booking->payment_status, ['pending', 'paid'], true)) {
            return [false, 'Status pemesanan saat ini tidak dapat dibatalkan.'];
        }

        $checkinMoment = Carbon::parse($booking->checkin_date?->format('Y-m-d') ?? $booking->checkin_date)
            ->setTime(14, 0, 0);

        if ($checkinMoment->gt(now()->addHours(24))) {
            return [true, 'Memenuhi syarat pembatalan gratis (> 24 jam sebelum waktu check-in 14:00 WIB).'];
        }

        return [false, 'Pembatalan tidak diizinkan karena waktu check-in kurang dari 24 jam (< H-1).'];
    }
}

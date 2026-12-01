<?php

namespace App\Http\Controllers;

use App\Http\Requests\LookupBookingRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\MsbdDb;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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

    public function cancel(Request $request, MsbdDb $msbd)
    {
        $verified = session('lookup_verified');
        if (! is_array($verified) || empty($verified['booking_code']) || empty($verified['email_hash'])) {
            return redirect()->route('booking.lookup')
                ->withErrors(['lookup' => 'Sesi verifikasi pemesanan telah berakhir. Silakan cari ulang kode pemesanan Anda.']);
        }

        $result = $msbd->transactionWithRetry(function () use ($verified) {
            $locked = Booking::where('booking_code', $verified['booking_code'])
                ->where('email_hash', $verified['email_hash'])
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                return ['ok' => false, 'reason' => 'Data pemesanan tidak ditemukan.'];
            }

            [$allowed, $reason] = self::evaluateCancellation($locked);
            if (! $allowed) {
                return ['ok' => false, 'reason' => $reason];
            }

            $locked->update(['payment_status' => 'cancelled']);

            $payment = Payment::where('booking_id', $locked->id)
                ->whereIn('status', ['success', 'pending'])
                ->latest('id')
                ->first();

            if ($payment) {
                $payment->update(['status' => 'refunded']);
            } else {
                Payment::create([
                    'booking_id' => $locked->id,
                    'method'     => $locked->payment_method ?: 'refund',
                    'amount'     => (int) $locked->total_price,
                    'status'     => 'refunded',
                    'reference'  => 'RFD-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                    'paid_at'    => now(),
                ]);
            }

            return ['ok' => true, 'booking' => $locked->fresh()];
        }, 3);

        if (! $result['ok']) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $result['reason']], 422);
            }

            return redirect()->route('booking.lookup')->withErrors(['cancel' => $result['reason']]);
        }

        return redirect()->route('booking.lookup')
            ->with('status', 'Pemesanan ' . $result['booking']->booking_code . ' berhasil dibatalkan dan pengembalian dana (simulasi) telah dicatat.');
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

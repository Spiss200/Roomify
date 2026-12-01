<?php

namespace App\Http\Controllers;

use App\Mail\BookingConfirmationMail;
use App\Models\Booking;
use App\Services\MsbdDb;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{
    public function __construct(protected MsbdDb $msbd) {}

    public function show()
    {
        $booking = session('booking');

        if (! $booking) {
            return redirect()->route('search')->with('error', 'Tidak ada data pemesanan.');
        }

        return view('payment.show', compact('booking'));
    }

    public function process(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|string|in:bca,mandiri,bni,va,gopay,ovo',
        ]);

        $booking = session('booking');

        if (! $booking && ! $request->filled('booking_id')) {
            return redirect()->route('search')->with('error', 'Sesi pemesanan telah berakhir.');
        }

        $bookingId = (int) ($request->input('booking_id') ?? ($booking['booking_id'] ?? 0));
        $method    = $request->input('payment_method');
        $reference = 'REF-' . now()->format('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));

        try {
            $bookingModel = DB::transaction(function () use ($bookingId, $booking, $method, $reference) {
                if ($bookingId <= 0 && $booking) {
                    $created = Booking::create([
                        'booking_code'     => $booking['booking_code'] ?? ('RMF-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -4))),
                        'user_id'          => Auth::id(),
                        'hotel_id'         => $booking['hotel_id'],
                        'hotel_name'       => $booking['hotel_name'],
                        'hotel_foto'       => $booking['hotel_foto'] ?? null,
                        'room_type'        => $booking['room_type'],
                        'price_per_night'  => (int) ($booking['price_per_night'] ?? $booking['room_price']),
                        'checkin_date'     => $booking['checkin'],
                        'checkin_time'     => $booking['checkin_time'] ?? '14:00 WIB',
                        'checkout_date'    => $booking['checkout'],
                        'checkout_time'    => $booking['checkout_time'] ?? '12:00 WIB',
                        'nights'           => (int) $booking['nights'],
                        'guests'           => (int) $booking['guests'],
                        'guest_name'       => $booking['name'],
                        'guest_email'      => $booking['email'],
                        'guest_phone'      => $booking['phone'],
                        'no_ktp'           => filled($booking['no_ktp'] ?? null) ? $booking['no_ktp'] : null,
                        'special_requests' => $booking['special_requests'] ?? null,
                        'subtotal'         => (int) $booking['subtotal'],
                        'tax'              => (int) round($booking['subtotal'] * 0.11),
                        'total_price'      => (int) round($booking['subtotal'] * 1.11),
                        'payment_method'   => 'pending',
                        'payment_status'   => 'pending',
                    ]);
                    $bookingId = $created->id;
                }

                // Panggil stored procedure sp_proses_pembayaran melalui MsbdDb::pay()
                $this->msbd->pay($bookingId, $method, $reference);

                // SAVEPOINT untuk langkah sampingan (tidak membatalkan transaksi utama bila gagal)
                DB::statement('SAVEPOINT sp_payment_side');
                try {
                    Booking::where('id', $bookingId)->update([
                        'payment_method' => $method,
                        'tax'            => (int) round(((int) Booking::where('id', $bookingId)->value('subtotal')) * 0.11),
                    ]);
                } catch (\Throwable $sideEx) {
                    DB::statement('ROLLBACK TO SAVEPOINT sp_payment_side');
                }

                return Booking::findOrFail($bookingId);
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '45000' || str_contains($e->getMessage(), '45000') || str_contains($e->getMessage(), 'Booking sudah dibayar')) {
                $msg = 'Booking sudah dibayar sebelumnya. Pembayaran ganda ditolak oleh sistem.';
                if ($request->expectsJson()) {
                    return response()->json(['message' => $msg], 422);
                }
                return back()->withErrors(['payment_method' => $msg])->setStatusCode(422);
            }
            throw $e;
        }

        $tax   = (int) ($bookingModel->tax ?: round($bookingModel->subtotal * 0.11));
        $total = (int) $bookingModel->total_price;

        $emailDispatched = false;
        if (filled($bookingModel->guest_email)) {
            try {
                Mail::to($bookingModel->guest_email)->send(new BookingConfirmationMail($bookingModel));
                $emailDispatched = true;
            } catch (\Throwable $mailEx) {
                Log::warning('Gagal mengirim email konfirmasi booking', [
                    'booking_code' => $bookingModel->booking_code,
                    'error'        => $mailEx->getMessage(),
                ]);
            }
        }

        session()->forget('checkout_idempotency_key');

        session([
            'invoice_id'      => $bookingModel->booking_code,
            'booking_id'      => $bookingModel->id,
            'payment_method'  => $method,
            'payment_tax'     => $tax,
            'payment_total'   => $total,
            'email_dispatched' => $emailDispatched,
        ]);

        return view('payment.success', [
            'booking'        => $booking ?? $bookingModel->toArray(),
            'bookingRecord'  => $bookingModel,
            'invoice'        => $bookingModel->booking_code,
            'payment_method' => $method,
            'tax'            => $tax,
            'total'          => $total,
        ]);
    }

    public function success()
    {
        $booking = session('booking');
        $invoice = session('invoice_id');

        if (! $invoice) {
            return redirect()->route('search');
        }

        return view('payment.success', [
            'booking'        => $booking,
            'invoice'        => $invoice,
            'payment_method' => session('payment_method'),
            'tax'            => session('payment_tax'),
            'total'          => session('payment_total'),
        ]);
    }
}

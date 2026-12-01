<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Services\FusekiClient;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function __construct(
        protected FusekiClient $fuseki,
    ) {}

    public function showForm(string $id, Request $request)
    {
        $p = 'PREFIX roomify: <https://roomify.example/ontology#>';

        $rows = $this->fuseki->select("$p
            SELECT ?nama ?alamat ?bintang ?harga ?foto WHERE {
              roomify:$id a roomify:Hotel ;
                roomify:name ?nama ;
                roomify:address ?alamat .
              OPTIONAL { roomify:$id roomify:startPrice ?harga }
              OPTIONAL { roomify:$id roomify:starRating ?bintang }
              OPTIONAL { roomify:$id roomify:hasPhoto ?ph . ?ph roomify:photoUrl ?foto }
            } LIMIT 1");

        if (! $rows) abort(404, 'Hotel tidak ditemukan');

        $h = $rows[0];

        $kamar = $this->fuseki->select("$p
            SELECT ?tipe ?harga ?kapasitas WHERE {
              roomify:$id roomify:hasRoom ?r .
              ?r roomify:roomType ?tipe ;
                 roomify:pricePerNight ?harga ;
                 roomify:maxGuests ?kapasitas .
            } ORDER BY ASC(?harga)");

        if (empty($kamar)) {
            return redirect()->route('hotel.detail', ['id' => $id])
                ->with('error', 'Data kamar belum tersedia untuk reservasi online.');
        }

        $hotel = [
            'nama'       => $h['nama'],
            'alamat'     => $h['alamat'],
            'starRating' => $h['bintang'] ?? null,
            'startPrice' => !empty($h['harga']) ? (int) $h['harga'] : 0,
            'foto'       => $h['foto'] ?? '/images/placeholder.svg',
            'kamar'      => $kamar,
        ];

        $today = now()->format('Y-m-d');
        $tomorrow = now()->addDay()->format('Y-m-d');
        $idempotencyKey = session('checkout_idempotency_key') ?: (string) Str::uuid();
        session(['checkout_idempotency_key' => $idempotencyKey]);

        return view('booking.form', [
            'hotel'          => $hotel,
            'id'             => $id,
            'checkin'        => $request->input('checkin', $today),
            'checkout'       => $request->input('checkout', $tomorrow),
            'checkin_time'   => '14:00 WIB',
            'checkout_time'  => '12:00 WIB',
            'guests'         => $request->input('guests', 1),
            'idempotencyKey' => $idempotencyKey,
        ]);
    }

    public function store(StoreBookingRequest $request)
    {
        $validated = $request->validated();
        $idempotencyKey = filled($validated['idempotency_key'] ?? null)
            ? trim((string) $validated['idempotency_key'])
            : null;

        if ($idempotencyKey !== null) {
            $existing = Booking::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $this->redirectExistingBooking($existing, $validated);
            }
        }

        if ((float) $validated['room_price'] <= 0) {
            return redirect()->route('hotel.detail', ['id' => $validated['hotel_id']])
                ->with('error', 'Hotel ini belum memiliki tarif kamar yang valid untuk reservasi online.');
        }

        $kamar = $this->fuseki->select("
            PREFIX roomify: <https://roomify.example/ontology#>
            SELECT ?tipe WHERE {
              roomify:{$validated['hotel_id']} roomify:hasRoom ?r .
            } LIMIT 1");

        if (empty($kamar)) {
            return redirect()->route('hotel.detail', ['id' => $validated['hotel_id']])
                ->with('error', 'Data kamar belum tersedia untuk reservasi online.');
        }

        $checkin  = \Carbon\Carbon::parse($validated['checkin']);
        $checkout = \Carbon\Carbon::parse($validated['checkout']);
        $nights   = max(1, $checkin->diffInDays($checkout));
        $roomPrice = (int) $validated['room_price'];
        $subtotal  = $roomPrice * $nights;
        $bookingCode = 'RMF-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

        try {
            $bookingModel = DB::transaction(function () use ($validated, $bookingCode, $idempotencyKey, $roomPrice, $nights, $subtotal) {
                $created = Booking::create([
                    'booking_code'     => $bookingCode,
                    'idempotency_key'  => $idempotencyKey,
                    'user_id'          => Auth::id(),
                    'hotel_id'         => $validated['hotel_id'],
                    'hotel_name'       => $validated['hotel_name'],
                    'hotel_foto'       => $validated['hotel_foto'] ?? null,
                    'room_type'        => $validated['room_type'],
                    'price_per_night'  => $roomPrice,
                    'checkin_date'     => $validated['checkin'],
                    'checkin_time'     => '14:00 WIB',
                    'checkout_date'    => $validated['checkout'],
                    'checkout_time'    => '12:00 WIB',
                    'nights'           => $nights,
                    'guests'           => (int) $validated['guests'],
                    'guest_name'       => $validated['name'],
                    'guest_email'      => $validated['email'],
                    'guest_phone'      => $validated['phone'],
                    'no_ktp'           => filled($validated['no_ktp'] ?? null) ? $validated['no_ktp'] : null,
                    'special_requests' => $validated['special_requests'] ?? null,
                    'subtotal'         => $subtotal,
                    'tax'              => 0,
                    'total_price'      => 0,
                    'payment_method'   => 'pending',
                    'payment_status'   => 'pending',
                ]);

                return $created->refresh();
            });
        } catch (QueryException $e) {
            if ($idempotencyKey !== null && ($e->getCode() === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062)) {
                $existing = Booking::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $this->redirectExistingBooking($existing, $validated);
                }
            }
            if ($e->getCode() === '45000' || str_contains($e->getMessage(), '45000') || str_contains($e->getMessage(), 'Kamar penuh')) {
                throw ValidationException::withMessages([
                    'room_type' => 'Kamar penuh pada rentang tanggal tersebut. Silakan pilih tipe kamar atau tanggal lain.',
                ]);
            }
            throw $e;
        }

        $this->putBookingInSession($bookingModel, $validated);

        return redirect()->route('payment.show');
    }

    protected function putBookingInSession(Booking $bookingModel, array $input = []): void
    {
        session(['booking' => array_merge($input, [
            'booking_id'       => $bookingModel->id,
            'booking_code'     => $bookingModel->booking_code,
            'hotel_id'         => $bookingModel->hotel_id,
            'hotel_name'       => $bookingModel->hotel_name,
            'hotel_foto'       => $bookingModel->hotel_foto,
            'room_type'        => $bookingModel->room_type,
            'room_price'       => (int) $bookingModel->price_per_night,
            'checkin'          => optional($bookingModel->checkin_date)->format('Y-m-d') ?? ($input['checkin'] ?? ''),
            'checkout'         => optional($bookingModel->checkout_date)->format('Y-m-d') ?? ($input['checkout'] ?? ''),
            'checkin_time'     => $bookingModel->checkin_time,
            'checkout_time'    => $bookingModel->checkout_time,
            'nights'           => (int) $bookingModel->nights,
            'guests'           => (int) $bookingModel->guests,
            'name'             => $bookingModel->guest_name,
            'email'            => $bookingModel->guest_email,
            'phone'            => $bookingModel->guest_phone,
            'special_requests' => $bookingModel->special_requests,
            'subtotal'         => (int) $bookingModel->subtotal,
            'total_price'      => (int) $bookingModel->total_price,
        ])]);
    }

    protected function redirectExistingBooking(Booking $existing, array $validated = [])
    {
        $this->putBookingInSession($existing, $validated);

        if ($existing->payment_status === 'paid') {
            session([
                'invoice_id'     => $existing->booking_code,
                'booking_id'     => $existing->id,
                'payment_method' => $existing->payment_method,
                'payment_tax'    => (int) ($existing->tax ?? round($existing->subtotal * 0.11)),
                'payment_total'  => (int) $existing->total_price,
            ]);

            return redirect()->route('payment.success');
        }

        return redirect()->route('payment.show')
            ->with('info', 'Permintaan pemesanan yang sama terdeteksi — menampilkan data pemesanan awal Anda.');
    }

    public function confirm(Request $request)
    {
        $booking = session('booking');
        $invoice = session('invoice_id');

        session()->forget(['booking', 'invoice_id']);

        return view('payment.success', compact('booking', 'invoice'));
    }

    /**
     * Endpoint daftar booking + payments untuk demonstrasi N+1 (lazy vs eager), tanpa kolom sensitif no_ktp.
     */
    public function listWithPayments(Request $request)
    {
        $mode = $request->query('mode', 'eager');
        $limit = max(1, min(50, (int) $request->query('limit', 25)));
        $cols = ['id', 'booking_code', 'hotel_id', 'hotel_name', 'room_type', 'price_per_night', 'total_price', 'payment_status'];
        $q = $request->query('q');

        if ($mode === 'lazy') {
            $query = Booking::select($cols)->orderBy('id')->limit($limit);
            if ($q !== null && $q !== '') {
                $query->where('hotel_name', 'like', "%{$q}%");
            }
            $bookings = $query->get();
            $data = $bookings->map(function (Booking $b) {
                $payments = $b->payments; // memicu N+1 query per baris
                return [
                    'id' => $b->id,
                    'booking_code' => $b->booking_code,
                    'hotel_name' => $b->hotel_name,
                    'total_price' => $b->total_price,
                    'payment_status' => $b->payment_status,
                    'payments_count' => $payments->count(),
                ];
            });
        } else {
            $query = Booking::select($cols)->with('payments:id,booking_id,method,amount,status,reference')->orderBy('id')->limit($limit);
            if ($q !== null && $q !== '') {
                $query->where('hotel_name', 'like', "%{$q}%");
            }
            $bookings = $query->get();
            $data = $bookings->map(function (Booking $b) {
                return [
                    'id' => $b->id,
                    'booking_code' => $b->booking_code,
                    'hotel_name' => $b->hotel_name,
                    'total_price' => $b->total_price,
                    'payment_status' => $b->payment_status,
                    'payments_count' => $b->payments->count(),
                ];
            });
        }

        return response()->json([
            'mode' => $mode,
            'count' => $data->count(),
            'items' => $data,
        ]);
    }
}

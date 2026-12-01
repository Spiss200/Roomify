<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmationMail;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_form_contains_idempotency_uuid_hidden_input(): void
    {
        $response = $this->get('/hotel/hotel-001/book');
        $response->assertStatus(200);
        $response->assertSee('name="idempotency_key"', false);
        $response->assertSee('Pilih Kamar')
            ->assertSee('Data Tamu')
            ->assertSee('Konfirmasi')
            ->assertSee('Pajak &amp; Layanan (11%)', false);
        $this->assertNotEmpty(session('checkout_idempotency_key'));
    }

    public function test_a1_idempotency_double_submit_returns_same_booking_without_duplicate(): void
    {
        $key = (string) Str::uuid();
        $payload = [
            'idempotency_key' => $key,
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => "d'primahotel Kualanamu Medan",
            'room_type'       => 'Deluxe',
            'room_price'      => 650000,
            'checkin'         => now()->addDays(5)->format('Y-m-d'),
            'checkout'        => now()->addDays(7)->format('Y-m-d'),
            'guests'          => 2,
            'name'            => 'Dwi Prasetyo',
            'email'           => 'dwi@example.com',
            'phone'           => '081234567890',
            'no_ktp'          => '1271012345678901',
            'consent'         => '1',
        ];

        $first = $this->post(route('booking.store'), $payload);
        $first->assertRedirect(route('payment.show'));

        $second = $this->post(route('booking.store'), $payload);
        $second->assertRedirect(route('payment.show'));

        $this->assertSame(1, Booking::where('idempotency_key', $key)->count());

        // Simulasikan booking sudah dibayar lalu submit ulang dengan idempotency_key yang sama → redirect ke success
        $booking = Booking::where('idempotency_key', $key)->first();
        $booking->update(['payment_status' => 'paid', 'payment_method' => 'bca']);

        $third = $this->post(route('booking.store'), $payload);
        $third->assertRedirect(route('payment.success'));
        $this->assertSame(1, Booking::where('idempotency_key', $key)->count());
    }

    public function test_a2_nik_is_optional_and_consent_checkbox_is_required(): void
    {
        $base = [
            'idempotency_key' => (string) Str::uuid(),
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => "d'primahotel Kualanamu Medan",
            'room_type'       => 'Deluxe',
            'room_price'      => 650000,
            'checkin'         => now()->addDays(10)->format('Y-m-d'),
            'checkout'        => now()->addDays(12)->format('Y-m-d'),
            'guests'          => 2,
            'name'            => 'Siti Rahma',
            'email'           => 'siti@example.com',
            'phone'           => '081299990000',
        ];

        // Tanpa consent -> wajib ditolak
        $noConsent = $this->from('/hotel/hotel-001/book')->post(route('booking.store'), $base);
        $noConsent->assertSessionHasErrors('consent');

        // Dengan consent & tanpa NIK -> sukses dan no_ktp NULL
        $withConsentNoNik = $this->post(route('booking.store'), $base + ['consent' => '1']);
        $withConsentNoNik->assertRedirect(route('payment.show'));

        $booking = Booking::where('guest_email', 'siti@example.com')->first();
        $this->assertNotNull($booking);
        $this->assertNull($booking->no_ktp);
    }

    public function test_a3_confirmation_email_sent_and_email_hash_saved(): void
    {
        Mail::fake();

        $payload = [
            'idempotency_key' => (string) Str::uuid(),
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => "d'primahotel Kualanamu Medan",
            'room_type'       => 'Deluxe',
            'room_price'      => 500000,
            'checkin'         => now()->addDays(14)->format('Y-m-d'),
            'checkout'        => now()->addDays(16)->format('Y-m-d'),
            'guests'          => 2,
            'name'            => 'Rina Wijaya',
            'email'           => 'Rina.Wijaya@Example.COM',
            'phone'           => '081277778888',
            'consent'         => '1',
        ];

        $this->post(route('booking.store'), $payload)->assertRedirect(route('payment.show'));
        $pay = $this->post(route('payment.process'), ['payment_method' => 'bca']);
        $pay->assertStatus(200);

        $booking = Booking::where('guest_email', 'Rina.Wijaya@Example.COM')->first();
        $this->assertNotNull($booking);
        $this->assertSame(hash('sha256', 'rina.wijaya@example.com'), $booking->email_hash);

        Mail::assertSent(BookingConfirmationMail::class, function (BookingConfirmationMail $mail) use ($booking) {
            $rendered = html_entity_decode($mail->render(), ENT_QUOTES, 'UTF-8');
            return $mail->hasTo('Rina.Wijaya@Example.COM')
                && str_contains($rendered, $booking->booking_code)
                && str_contains($rendered, $booking->hotel_name)
                && str_contains($rendered, 'Cek pesanan')
                && str_contains($rendered, '/booking/cari');
        });
    }

    public function test_a4_public_booking_lookup_matches_email_hash_returns_neutral_error_and_rate_limits(): void
    {
        $booking = Booking::create([
            'booking_code'    => 'RMF-TEST-A401',
            'idempotency_key' => (string) Str::uuid(),
            'user_id'         => null,
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => 'Hotel Sakura Test',
            'room_type'       => 'Deluxe',
            'price_per_night' => 450000,
            'checkin_date'    => now()->addDays(5)->format('Y-m-d'),
            'checkin_time'    => '14:00 WIB',
            'checkout_date'   => now()->addDays(7)->format('Y-m-d'),
            'checkout_time'   => '12:00 WIB',
            'nights'          => 2,
            'guests'          => 2,
            'guest_name'      => 'Andi Tamu',
            'guest_email'     => 'andi@example.com',
            'guest_phone'     => '081200001111',
            'no_ktp'          => '1271012345678901',
            'subtotal'        => 900000,
            'tax'             => 99000,
            'total_price'     => 999000,
            'payment_method'  => 'bca',
            'payment_status'  => 'paid',
        ]);

        $this->get(route('booking.lookup'))->assertStatus(200);

        // 1. Sukses lookup (email huruf besar kecil sama saja, tidak membocorkan no_ktp)
        $ok = $this->post(route('booking.lookup.search'), [
            'booking_code' => 'RMF-TEST-A401',
            'email'        => 'ANDI@Example.com',
        ]);
        $ok->assertRedirect(route('booking.lookup'));

        $page = $this->get(route('booking.lookup'));
        $page->assertStatus(200)
            ->assertSee($booking->booking_code)
            ->assertSee('Hotel Sakura Test')
            ->assertDontSee('1271012345678901');

        // 2 & 3. Kode ada tapi email salah vs kode tidak ada -> pesan error netral identik
        $wrongEmail = $this->from(route('booking.lookup'))->post(route('booking.lookup.search'), [
            'booking_code' => 'RMF-TEST-A401',
            'email'        => 'salah@example.com',
        ]);
        $wrongEmail->assertSessionHasErrors('lookup');
        $err1 = session('errors')->first('lookup');

        $wrongCode = $this->from(route('booking.lookup'))->post(route('booking.lookup.search'), [
            'booking_code' => 'RMF-TIDAK-ADA',
            'email'        => 'salah@example.com',
        ]);
        $wrongCode->assertSessionHasErrors('lookup');
        $err2 = session('errors')->first('lookup');
        $this->assertSame($err1, $err2);

        // 4 & 5 & 6. Percobaan ke-6 dalam 1 menit kena rate limit HTTP 429
        $this->post(route('booking.lookup.search'), ['booking_code' => 'RMF-X', 'email' => 'a@b.com'])->assertStatus(302);
        $this->post(route('booking.lookup.search'), ['booking_code' => 'RMF-X', 'email' => 'a@b.com'])->assertStatus(302);
        $this->post(route('booking.lookup.search'), ['booking_code' => 'RMF-X', 'email' => 'a@b.com'])->assertStatus(429);
    }

    public function test_a5_cancellation_policy_allows_h_minus_2_with_refund_and_audit_and_rejects_h_0(): void
    {
        // Booking H-3 (> 24 jam sebelum check-in) -> boleh batal + refund + audit
        $eligible = Booking::create([
            'booking_code'    => 'RMF-TEST-A5OK',
            'idempotency_key' => (string) Str::uuid(),
            'user_id'         => null,
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => 'Hotel H-3 Test',
            'room_type'       => 'Deluxe',
            'price_per_night' => 400000,
            'checkin_date'    => now()->addDays(3)->format('Y-m-d'),
            'checkin_time'    => '14:00 WIB',
            'checkout_date'   => now()->addDays(5)->format('Y-m-d'),
            'checkout_time'   => '12:00 WIB',
            'nights'          => 2,
            'guests'          => 2,
            'guest_name'      => 'Bima Eligible',
            'guest_email'     => 'bima@example.com',
            'guest_phone'     => '081233334444',
            'subtotal'        => 800000,
            'tax'             => 88000,
            'total_price'     => 888000,
            'payment_method'  => 'bca',
            'payment_status'  => 'paid',
        ]);
        Payment::where('booking_id', $eligible->id)->update(['status' => 'success', 'method' => 'bca', 'paid_at' => now()]);

        $this->post(route('booking.lookup.search'), [
            'booking_code' => 'RMF-TEST-A5OK',
            'email'        => 'bima@example.com',
        ])->assertRedirect(route('booking.lookup'));

        $this->get(route('booking.lookup'))
            ->assertStatus(200)
            ->assertSee('Batalkan Pemesanan');

        $cancelOk = $this->post(route('booking.cancel'));
        $cancelOk->assertRedirect(route('booking.lookup'))->assertSessionHas('status');

        $this->assertSame('cancelled', $eligible->fresh()->payment_status);
        $this->assertTrue(Payment::where('booking_id', $eligible->id)->where('status', 'refunded')->exists());
        $this->assertTrue(
            AuditLog::where('table_name', 'bookings')
                ->where('row_id', $eligible->id)
                ->where('action', 'UPDATE')
                ->exists()
        );

        // Booking H-0 (check-in hari ini) -> tombol batal disembunyikan & POST ditolak kebijakan
        $h0 = Booking::create([
            'booking_code'    => 'RMF-TEST-A5NO',
            'idempotency_key' => (string) Str::uuid(),
            'user_id'         => null,
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => 'Hotel H-0 Test',
            'room_type'       => 'Deluxe',
            'price_per_night' => 400000,
            'checkin_date'    => now()->format('Y-m-d'),
            'checkin_time'    => '14:00 WIB',
            'checkout_date'   => now()->addDay()->format('Y-m-d'),
            'checkout_time'   => '12:00 WIB',
            'nights'          => 1,
            'guests'          => 1,
            'guest_name'      => 'Citra H0',
            'guest_email'     => 'citra@example.com',
            'guest_phone'     => '081255556666',
            'subtotal'        => 400000,
            'tax'             => 44000,
            'total_price'     => 444000,
            'payment_method'  => 'mandiri',
            'payment_status'  => 'paid',
        ]);

        $this->post(route('booking.lookup.search'), [
            'booking_code' => 'RMF-TEST-A5NO',
            'email'        => 'citra@example.com',
        ])->assertRedirect(route('booking.lookup'));

        $this->get(route('booking.lookup'))
            ->assertStatus(200)
            ->assertDontSee('Batalkan Pemesanan');

        $cancelDenied = $this->post(route('booking.cancel'));
        $cancelDenied->assertRedirect(route('booking.lookup'))->assertSessionHasErrors('cancel');
        $this->assertSame('paid', $h0->fresh()->payment_status);
    }

    public function test_a6_login_or_register_offers_and_executes_guest_booking_claim_with_audit(): void
    {
        $guestBooking = Booking::create([
            'booking_code'    => 'RMF-TEST-CLAIM1',
            'idempotency_key' => (string) Str::uuid(),
            'user_id'         => null,
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => 'Hotel Klaim Test',
            'room_type'       => 'Suite',
            'price_per_night' => 750000,
            'checkin_date'    => now()->addDays(4)->format('Y-m-d'),
            'checkin_time'    => '14:00 WIB',
            'checkout_date'   => now()->addDays(6)->format('Y-m-d'),
            'checkout_time'   => '12:00 WIB',
            'nights'          => 2,
            'guests'          => 2,
            'guest_name'      => 'Klaim User',
            'guest_email'     => 'Klaim.User@Example.COM',
            'guest_phone'     => '081266667777',
            'subtotal'        => 1500000,
            'tax'             => 165000,
            'total_price'     => 1665000,
            'payment_method'  => 'bca',
            'payment_status'  => 'paid',
        ]);

        // Registrasi user baru dengan email yang sama -> session menawarkan klaim & dashboard menampilkannya
        $reg = $this->post('/register', [
            'name'                  => 'Klaim User',
            'email'                 => 'klaim.user@example.com',
            'password'              => 'Password!123',
            'password_confirmation' => 'Password!123',
        ]);
        $reg->assertRedirect(route('dashboard', absolute: false));
        $reg->assertSessionHas('claim_available', 1);

        $dashBefore = $this->get(route('dashboard'));
        $dashBefore->assertStatus(200)
            ->assertSee('RMF-TEST-CLAIM1')
            ->assertSee('Klaim 1 Booking Sekarang');

        // Eksekusi klaim -> user_id terisi, audit trigger UPDATE tercatat, muncul di riwayat dashboard
        $claimRes = $this->post(route('booking.claim'));
        $claimRes->assertRedirect(route('dashboard'))->assertSessionHas('status');

        $userId = auth()->id();
        $this->assertNotNull($userId);
        $this->assertSame($userId, $guestBooking->fresh()->user_id);
        $this->assertTrue(
            AuditLog::where('table_name', 'bookings')
                ->where('row_id', $guestBooking->id)
                ->where('action', 'UPDATE')
                ->exists()
        );

        $dashAfter = $this->get(route('dashboard'));
        $dashAfter->assertStatus(200)
            ->assertSee('RMF-TEST-CLAIM1')
            ->assertDontSee('Klaim 1 Booking Sekarang');
    }

    public function test_a7_review_gating_allows_verified_paid_past_checkout_once_and_rejects_uneligible(): void
    {
        $owner = \App\Models\User::factory()->create();
        $otherUser = \App\Models\User::factory()->create();

        // 1. Tamu belum login ditolak ke /login
        $this->post(route('reviews.store', ['id' => 'hotel-001']), [
            'booking_id' => 1,
            'rating'     => 5,
            'comment'    => 'Ulasan tidak boleh lewat tanpa login.',
        ])->assertRedirect(route('login'));

        $eligibleBooking = Booking::create([
            'booking_code'    => 'RMF-TEST-REVOK',
            'idempotency_key' => (string) Str::uuid(),
            'user_id'         => $owner->id,
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => 'Hotel Sakura Review',
            'room_type'       => 'Deluxe',
            'price_per_night' => 500000,
            'checkin_date'    => now()->subDays(4)->format('Y-m-d'),
            'checkin_time'    => '14:00 WIB',
            'checkout_date'   => now()->subDay()->format('Y-m-d'),
            'checkout_time'   => '12:00 WIB',
            'nights'          => 3,
            'guests'          => 2,
            'guest_name'      => $owner->name,
            'guest_email'     => $owner->email,
            'guest_phone'     => '081200009999',
            'subtotal'        => 1500000,
            'tax'             => 165000,
            'total_price'     => 1665000,
            'payment_method'  => 'bca',
            'payment_status'  => 'paid',
        ]);

        $pendingBooking = Booking::create([
            'booking_code'    => 'RMF-TEST-REVPND',
            'idempotency_key' => (string) Str::uuid(),
            'user_id'         => $owner->id,
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => 'Hotel Sakura Review',
            'room_type'       => 'Deluxe',
            'price_per_night' => 500000,
            'checkin_date'    => now()->subDays(3)->format('Y-m-d'),
            'checkin_time'    => '14:00 WIB',
            'checkout_date'   => now()->subDay()->format('Y-m-d'),
            'checkout_time'   => '12:00 WIB',
            'nights'          => 2,
            'guests'          => 1,
            'guest_name'      => $owner->name,
            'guest_email'     => $owner->email,
            'guest_phone'     => '081200009999',
            'subtotal'        => 1000000,
            'tax'             => 110000,
            'total_price'     => 1110000,
            'payment_method'  => 'pending',
            'payment_status'  => 'pending',
        ]);

        $futureCheckoutBooking = Booking::create([
            'booking_code'    => 'RMF-TEST-REVFUT',
            'idempotency_key' => (string) Str::uuid(),
            'user_id'         => $owner->id,
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => 'Hotel Sakura Review',
            'room_type'       => 'Deluxe',
            'price_per_night' => 500000,
            'checkin_date'    => now()->format('Y-m-d'),
            'checkin_time'    => '14:00 WIB',
            'checkout_date'   => now()->addDay()->format('Y-m-d'),
            'checkout_time'   => '12:00 WIB',
            'nights'          => 1,
            'guests'          => 1,
            'guest_name'      => $owner->name,
            'guest_email'     => $owner->email,
            'guest_phone'     => '081200009999',
            'subtotal'        => 500000,
            'tax'             => 55000,
            'total_price'     => 555000,
            'payment_method'  => 'bca',
            'payment_status'  => 'paid',
        ]);

        // 2. User lain dilarang mengulas booking orang lain (403)
        $this->actingAs($otherUser)
            ->post(route('reviews.store', ['id' => 'hotel-001']), [
                'booking_id' => $eligibleBooking->id,
                'rating'     => 5,
                'comment'    => 'Bukan pemesanan saya tetapi mencoba kirim ulasan.',
            ])
            ->assertStatus(403);

        // 3. Pending booking ditolak
        $this->actingAs($owner)
            ->from(route('hotel.detail', ['id' => 'hotel-001']))
            ->post(route('reviews.store', ['id' => 'hotel-001']), [
                'booking_id' => $pendingBooking->id,
                'rating'     => 5,
                'comment'    => 'Mencoba mengulas booking yang belum dibayar.',
            ])
            ->assertSessionHasErrors('booking_id');

        // 4. Booking checkout >= hari ini ditolak
        $this->actingAs($owner)
            ->from(route('hotel.detail', ['id' => 'hotel-001']))
            ->post(route('reviews.store', ['id' => 'hotel-001']), [
                'booking_id' => $futureCheckoutBooking->id,
                'rating'     => 4,
                'comment'    => 'Checkout belum selesai jadi harus ditolak oleh gate.',
            ])
            ->assertSessionHasErrors('booking_id');

        // 5. Booking paid dengan checkout < hari ini berhasil + badge Verified stay muncul
        $this->actingAs($owner)
            ->from(route('hotel.detail', ['id' => 'hotel-001']))
            ->post(route('reviews.store', ['id' => 'hotel-001']), [
                'booking_id' => $eligibleBooking->id,
                'rating'     => 5,
                'comment'    => 'Kamar luas, bersih, resepsionis sigap saat check-in malam.',
            ])
            ->assertRedirect(route('hotel.detail', ['id' => 'hotel-001']))
            ->assertSessionHas('review_status');

        $this->assertTrue(
            \App\Models\Review::where('booking_id', $eligibleBooking->id)
                ->where('verified_stay', true)
                ->where('rating', 5)
                ->exists()
        );

        // 6. Maksimal 1 ulasan per booking -> percobaan kedua ditolak
        $this->actingAs($owner)
            ->from(route('hotel.detail', ['id' => 'hotel-001']))
            ->post(route('reviews.store', ['id' => 'hotel-001']), [
                'booking_id' => $eligibleBooking->id,
                'rating'     => 4,
                'comment'    => 'Mencoba mengirim ulasan kedua untuk booking yang sama.',
            ])
            ->assertSessionHasErrors('booking_id');

        $this->assertSame(1, \App\Models\Review::where('booking_id', $eligibleBooking->id)->count());

        // 7. Halaman detail hotel menampilkan ulasan dan badge Verified stay
        $detail = $this->get(route('hotel.detail', ['id' => 'hotel-001']));
        $detail->assertStatus(200)
            ->assertSee('Verified stay')
            ->assertSee('Kamar luas, bersih, resepsionis sigap saat check-in malam.');
    }

    public function test_b2_checkout_displays_room_hold_countdown_and_expire_contract(): void
    {
        $response = $this->get('/hotel/hotel-001/book');
        $response->assertStatus(200)
            ->assertSee('Tahanan Kamar Sementara (15 Menit)')
            ->assertSee('Tahanan kamar berakhir')
            ->assertSee('evt_expire_unpaid');
    }

    public function test_d2_review_form_only_renders_for_authenticated_user_with_eligible_booking(): void
    {
        $this->get(route('hotel.detail', ['id' => 'hotel-001']))
            ->assertStatus(200)
            ->assertDontSee('Kirim Ulasan Verified Stay')
            ->assertDontSee('name="comment"', false);

        $user = \App\Models\User::factory()->create();

        // User login tanpa booking eligible tetap tidak melihat form ulasan
        $this->actingAs($user)
            ->get(route('hotel.detail', ['id' => 'hotel-001']))
            ->assertStatus(200)
            ->assertDontSee('Kirim Ulasan Verified Stay');

        // Buat booking paid + checkout sudah lewat -> form ulasan muncul
        Booking::create([
            'booking_code'    => 'RMF-TEST-D2ELIG',
            'idempotency_key' => (string) Str::uuid(),
            'user_id'         => $user->id,
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => 'Hotel Sakura Review',
            'room_type'       => 'Deluxe',
            'price_per_night' => 500000,
            'checkin_date'    => now()->subDays(5)->format('Y-m-d'),
            'checkin_time'    => '14:00 WIB',
            'checkout_date'   => now()->subDays(2)->format('Y-m-d'),
            'checkout_time'   => '12:00 WIB',
            'nights'          => 3,
            'guests'          => 2,
            'guest_name'      => $user->name,
            'guest_email'     => $user->email,
            'guest_phone'     => '081200001111',
            'subtotal'        => 1500000,
            'tax'             => 165000,
            'total_price'     => 1665000,
            'payment_method'  => 'bca',
            'payment_status'  => 'paid',
        ]);

        $this->actingAs($user)
            ->get(route('hotel.detail', ['id' => 'hotel-001']))
            ->assertStatus(200)
            ->assertSee('Kirim Ulasan Verified Stay')
            ->assertSee('RMF-TEST-D2ELIG');
    }

    public function test_d3_cached_review_stats_populate_and_invalidate_on_new_review(): void
    {
        \Illuminate\Support\Facades\Cache::forget('hotel_review_stats:all');
        \Illuminate\Support\Facades\Cache::forget('hotel_review_stats:hotel-001');

        $user = \App\Models\User::factory()->create();
        $booking = Booking::create([
            'booking_code'    => 'RMF-TEST-D3CCH',
            'idempotency_key' => (string) Str::uuid(),
            'user_id'         => $user->id,
            'hotel_id'        => 'hotel-001',
            'hotel_name'      => "d'primahotel Kualanamu Medan",
            'room_type'       => 'Deluxe',
            'price_per_night' => 500000,
            'checkin_date'    => now()->subDays(4)->format('Y-m-d'),
            'checkin_time'    => '14:00 WIB',
            'checkout_date'   => now()->subDays(2)->format('Y-m-d'),
            'checkout_time'   => '12:00 WIB',
            'nights'          => 2,
            'guests'          => 1,
            'guest_name'      => $user->name,
            'guest_email'     => $user->email,
            'guest_phone'     => '081234560000',
            'subtotal'        => 1000000,
            'tax'             => 110000,
            'total_price'     => 1110000,
            'payment_method'  => 'bca',
            'payment_status'  => 'paid',
        ]);

        // Primed cache before review -> count 0
        $this->get('/search?q=primahotel')->assertStatus(200);
        $this->get(route('hotel.detail', ['id' => 'hotel-001']))->assertStatus(200);
        $this->assertTrue(\Illuminate\Support\Facades\Cache::has('hotel_review_stats:all'));
        $this->assertTrue(\Illuminate\Support\Facades\Cache::has('hotel_review_stats:hotel-001'));
        $this->assertSame(0, \Illuminate\Support\Facades\Cache::get('hotel_review_stats:hotel-001')['count']);

        // Kirim ulasan -> cache di-invalidate dan halaman search & detail langsung memunculkan skor DB + badge Verified stay
        $this->actingAs($user)
            ->post(route('reviews.store', ['id' => 'hotel-001']), [
                'booking_id' => $booking->id,
                'rating'     => 5,
                'comment'    => 'Ulasan terverifikasi untuk validasi cache statistik 5 menit.',
            ])
            ->assertRedirect(route('hotel.detail', ['id' => 'hotel-001']));

        $searchRes = $this->get('/search?q=primahotel');
        $searchRes->assertStatus(200)->assertSee('Verified stay');

        $detailRes = $this->get(route('hotel.detail', ['id' => 'hotel-001']));
        $detailRes->assertStatus(200)
            ->assertSee('1 ulasan Verified stay')
            ->assertSee('Verified stay');

        $cachedHotel = \Illuminate\Support\Facades\Cache::get('hotel_review_stats:hotel-001');
        $this->assertSame(1, $cachedHotel['count']);
        $this->assertEquals(5.0, $cachedHotel['avg_rating']);
    }

    public function test_e1_custom_404_and_500_pages_are_on_brand(): void
    {
        $notFoundRes = $this->get('/halaman-tidak-ditemukan-roomify-e1');
        $notFoundRes->assertStatus(404)
            ->assertSee('Halaman Tidak', false)
            ->assertSee('Cari Hotel di Medan');

        $html500 = view('errors.500')->render();
        $this->assertStringContainsString('500', $html500);
        $this->assertStringContainsString('Terjadi Kendala', $html500);
        $this->assertStringContainsString('/search', $html500);
        $this->assertStringContainsString('Instrument Serif', $html500);
    }

    public function test_e3_seo_meta_and_static_sitemap(): void
    {
        foreach (['/', '/search', '/landmark', '/semantik', '/msbd', '/wishlist', '/booking/cari', '/privacy-policy', '/terms-of-service', '/refund-policy'] as $uri) {
            $res = $this->get($uri);
            $res->assertStatus(200)
                ->assertSee('<meta name="description"', false)
                ->assertSee('<meta property="og:title"', false)
                ->assertSee('<meta property="og:description"', false);
        }

        $sitemapPath = public_path('sitemap.xml');
        $this->assertFileExists($sitemapPath);
        $xml = simplexml_load_file($sitemapPath);
        $this->assertNotFalse($xml);
        $locs = [];
        foreach ($xml->url as $u) {
            $locs[] = (string) $u->loc;
        }
        $this->assertContains('http://localhost/booking/cari', $locs);
        $this->assertContains('http://localhost/privacy-policy', $locs);
        $this->assertContains('http://localhost/landmark/lm-maimun', $locs);
    }

    public function test_e4_consistent_skeleton_loaders_across_views(): void
    {
        $this->get('/search')->assertStatus(200)
            ->assertSee('id="skeleton-grid"', false)
            ->assertSee('roomify-skeleton-card', false);

        $this->get('/wishlist')->assertStatus(200)
            ->assertSee('id="wishlist-skeleton-grid"', false)
            ->assertSee('roomify-skeleton-card', false);

        $this->get('/booking/cari')->assertStatus(200)
            ->assertSee('id="lookup-skeleton"', false)
            ->assertSee('id="manage-booking-skeleton"', false);
    }
}

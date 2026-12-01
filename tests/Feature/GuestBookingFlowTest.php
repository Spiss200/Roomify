<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}

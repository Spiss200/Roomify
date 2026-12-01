<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Services\MsbdDb;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MsbdMariaDbTest extends TestCase
{
    use RefreshDatabase;

    public function test_overbook_ditolak_oleh_trigger_dan_kembalikan_error_validasi_room_type(): void
    {
        DB::table('room_inventory')->updateOrInsert(
            ['hotel_id' => 'hotel-001', 'room_type' => 'Deluxe'],
            ['allotment' => 1]
        );

        $payload = [
            'hotel_id'         => 'hotel-001',
            'hotel_name'       => "d'primahotel Kualanamu Medan",
            'room_type'        => 'Deluxe',
            'room_price'       => 650000,
            'checkin'          => '2027-03-10',
            'checkout'         => '2027-03-12',
            'guests'           => 2,
            'name'             => 'Tamu Pertama',
            'email'            => 'pertama@test.local',
            'phone'            => '081211112222',
            'no_ktp'           => '1271012345678901',
            'consent'          => '1',
            'special_requests' => null,
        ];

        $first = $this->post(route('booking.store'), $payload);
        $first->assertRedirect(route('payment.show'));

        $payload['name'] = 'Tamu Overbook';
        $payload['email'] = 'overbook@test.local';

        $second = $this->from('/hotel/hotel-001/book')->post(route('booking.store'), $payload);
        $second->assertSessionHasErrors('room_type');
        $this->assertSame(1, Booking::where('hotel_id', 'hotel-001')->count());
    }

    public function test_idempotency_pay_menolak_pembayaran_ganda_dengan_http_422(): void
    {
        $booking = Booking::create([
            'booking_code'     => 'RMF-IDEM-001',
            'user_id'          => User::factory()->create()->id,
            'hotel_id'         => 'hotel-001',
            'hotel_name'       => "d'primahotel Kualanamu Medan",
            'room_type'        => 'Deluxe',
            'price_per_night'  => 500000,
            'checkin_date'     => '2027-04-01',
            'checkout_date'    => '2027-04-03',
            'nights'           => 2,
            'guests'           => 2,
            'guest_name'       => 'Uji Idempotency',
            'guest_email'      => 'idem@test.local',
            'guest_phone'      => '081233334444',
            'no_ktp'           => '1271012345678902',
            'subtotal'         => 1000000,
            'tax'              => 0,
            'total_price'      => 0,
            'payment_method'   => 'pending',
            'payment_status'   => 'pending',
        ]);

        $firstPay = $this->post(route('payment.process'), [
            'booking_id'     => $booking->id,
            'payment_method' => 'bca',
        ]);
        $firstPay->assertStatus(200);
        $this->assertSame('paid', $booking->fresh()->payment_status);

        $secondPay = $this->postJson(route('payment.process'), [
            'booking_id'     => $booking->id,
            'payment_method' => 'bca',
        ]);
        $secondPay->assertStatus(422);
        $this->assertStringContainsString('Booking sudah dibayar', $secondPay->json('message'));
        $this->assertSame(
            1,
            DB::table('payments')->where('booking_id', $booking->id)->where('status', 'success')->count()
        );
    }

    public function test_isolasi_v_booking_own_memisahkan_baris_antar_user(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Booking::create([
            'booking_code'     => 'RMF-OWN-A',
            'user_id'          => $userA->id,
            'hotel_id'         => 'hotel-001',
            'hotel_name'       => 'Hotel Alpha',
            'room_type'        => 'Deluxe',
            'price_per_night'  => 400000,
            'checkin_date'     => '2027-05-01',
            'checkout_date'    => '2027-05-02',
            'nights'           => 1,
            'guests'           => 1,
            'guest_name'       => 'Pemesan A',
            'guest_email'      => 'a@test.local',
            'guest_phone'      => '081200000001',
            'no_ktp'           => '1271012345678903',
            'subtotal'         => 400000,
            'tax'              => 0,
            'total_price'      => 0,
            'payment_method'   => 'pending',
            'payment_status'   => 'pending',
        ]);

        Booking::create([
            'booking_code'     => 'RMF-OWN-B',
            'user_id'          => $userB->id,
            'hotel_id'         => 'hotel-002',
            'hotel_name'       => 'Hotel Beta',
            'room_type'        => 'Suite',
            'price_per_night'  => 600000,
            'checkin_date'     => '2027-05-03',
            'checkout_date'    => '2027-05-04',
            'nights'           => 1,
            'guests'           => 1,
            'guest_name'       => 'Pemesan B',
            'guest_email'      => 'b@test.local',
            'guest_phone'      => '081200000002',
            'no_ktp'           => '1271012345678904',
            'subtotal'         => 600000,
            'tax'              => 0,
            'total_price'      => 0,
            'payment_method'   => 'pending',
            'payment_status'   => 'pending',
        ]);

        $msbd = app(MsbdDb::class);
        $ownA = $msbd->ownBookings($userA->id);
        $ownB = $msbd->ownBookings($userB->id);

        $this->assertCount(1, $ownA);
        $this->assertSame('RMF-OWN-A', $ownA->first()->booking_code);
        $this->assertCount(1, $ownB);
        $this->assertSame('RMF-OWN-B', $ownB->first()->booking_code);

        $respA = $this->actingAs($userA)->get('/dashboard');
        $respA->assertStatus(200);
        $respA->assertSee('RMF-OWN-A');
        $respA->assertDontSee('RMF-OWN-B');
    }

    public function test_keamanan_migrasi_expand_contract_dan_fasad_v_bookings_legacy(): void
    {
        $this->assertTrue(Schema::hasColumn('bookings', 'price_per_night'));
        $this->assertFalse(Schema::hasColumn('bookings', 'room_price'));

        $booking = Booking::create([
            'booking_code'     => 'RMF-EC-TEST',
            'user_id'          => User::factory()->create()->id,
            'hotel_id'         => 'hotel-001',
            'hotel_name'       => 'Hotel Legacy Fasad',
            'room_type'        => 'Superior',
            'price_per_night'  => 725000,
            'checkin_date'     => '2027-06-01',
            'checkout_date'    => '2027-06-02',
            'nights'           => 1,
            'guests'           => 1,
            'guest_name'       => 'Fasad User',
            'guest_email'      => 'fasad@test.local',
            'guest_phone'      => '081200000005',
            'no_ktp'           => '1271012345678905',
            'subtotal'         => 725000,
            'tax'              => 0,
            'total_price'      => 0,
            'payment_method'   => 'pending',
            'payment_status'   => 'pending',
        ]);

        $legacyRow = DB::table('v_bookings_legacy')->where('id', $booking->id)->first();
        $this->assertNotNull($legacyRow);
        $this->assertSame(725000, (int) $legacyRow->room_price);
        $this->assertSame(725000, (int) $legacyRow->price_per_night);
        $this->assertSame(725000, $booking->room_price);
    }

    public function test_masking_no_ktp_terenkripsi_dan_dikecualikan_dari_v_booking_public(): void
    {
        $plainNik = '1271098765432109';
        $booking = Booking::create([
            'booking_code'     => 'RMF-MASK-01',
            'user_id'          => User::factory()->create()->id,
            'hotel_id'         => 'hotel-001',
            'hotel_name'       => 'Hotel Masking',
            'room_type'        => 'Deluxe',
            'price_per_night'  => 550000,
            'checkin_date'     => '2027-07-01',
            'checkout_date'    => '2027-07-02',
            'nights'           => 1,
            'guests'           => 1,
            'guest_name'       => 'Masking User',
            'guest_email'      => 'mask@test.local',
            'guest_phone'      => '081200000006',
            'no_ktp'           => $plainNik,
            'subtotal'         => 550000,
            'tax'              => 0,
            'total_price'      => 0,
            'payment_method'   => 'pending',
            'payment_status'   => 'pending',
        ]);

        $rawDbKtp = DB::table('bookings')->where('id', $booking->id)->value('no_ktp');
        $this->assertNotSame($plainNik, $rawDbKtp);
        $this->assertStringStartsWith('eyJ', (string) $rawDbKtp);
        $this->assertSame($plainNik, $booking->fresh()->no_ktp);

        $publicRow = app(MsbdDb::class)->publicBookingByCode('RMF-MASK-01');
        $this->assertNotNull($publicRow);
        $this->assertArrayNotHasKey('no_ktp', (array) $publicRow);
    }

    public function test_laporan_admin_identik_dengan_mv_pendapatan_bulanan(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        DB::table('mv_pendapatan_bulanan')->updateOrInsert(
            ['bulan' => '2026-10-01'],
            ['jumlah_booking' => 4, 'pendapatan' => 2500000, 'refreshed_at' => now()]
        );
        DB::table('mv_pendapatan_bulanan')->updateOrInsert(
            ['bulan' => '2026-11-01'],
            ['jumlah_booking' => 6, 'pendapatan' => 4750000, 'refreshed_at' => now()]
        );

        $mvBookings = (int) DB::table('mv_pendapatan_bulanan')->sum('jumlah_booking');
        $mvRevenue = (int) DB::table('mv_pendapatan_bulanan')->sum('pendapatan');

        $response = $this->actingAs($admin)->get('/admin');
        $response->assertStatus(200);
        $response->assertSee($mvBookings . ' Lunas (MV)');
        $response->assertSee('Rp ' . number_format($mvRevenue, 0, ',', '.'));
    }
}

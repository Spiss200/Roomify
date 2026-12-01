<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'booking_id',
        'hotel_id',
        'reviewer_name',
        'rating',
        'comment',
        'verified_stay',
    ];

    protected $casts = [
        'rating'        => 'integer',
        'verified_stay' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('verified_stay', true);
    }

    /**
     * Evaluasi syarat review gating:
     * hanya booking berstatus paid dengan checkout < hari ini, milik user terkait, dan maksimal 1 ulasan per booking.
     *
     * @return array{0: bool, 1: string|null}
     */
    public static function isBookingEligible(?Booking $booking, ?int $userId, ?string $hotelId = null): array
    {
        if (! $booking || ! $userId || (int) $booking->user_id !== (int) $userId) {
            return [false, 'Pemesanan tidak ditemukan atau bukan milik akun Anda.'];
        }

        if ($hotelId !== null && (string) $booking->hotel_id !== (string) $hotelId) {
            return [false, 'Pemesanan tidak sesuai dengan hotel yang dipilih.'];
        }

        if ($booking->payment_status !== 'paid') {
            return [false, 'Hanya pemesanan berstatus lunas (paid) yang dapat diulas.'];
        }

        if (! $booking->checkout_date || ! $booking->checkout_date->lt(now()->startOfDay())) {
            return [false, 'Ulasan baru dapat ditulis setelah tanggal check-out selesai.'];
        }

        if ($booking->review()->exists()) {
            return [false, 'Anda sudah memberikan ulasan untuk pemesanan ini (maksimal 1 ulasan per booking).'];
        }

        return [true, null];
    }

    /**
     * Statistik jumlah ulasan & rata-rata rating terverifikasi per hotel dari DB (cache 5 menit).
     *
     * @return array<string, array{count: int, avg_rating: float}>
     */
    public static function cachedAllHotelStats(): array
    {
        return Cache::remember('hotel_review_stats:all', 300, function () {
            return static::query()
                ->select('hotel_id')
                ->selectRaw('COUNT(*) as review_count')
                ->selectRaw('AVG(rating) as avg_rating')
                ->whereNotNull('hotel_id')
                ->where('verified_stay', true)
                ->whereNotNull('rating')
                ->groupBy('hotel_id')
                ->get()
                ->mapWithKeys(fn ($row) => [
                    (string) $row->hotel_id => [
                        'count'      => (int) $row->review_count,
                        'avg_rating' => round((float) $row->avg_rating, 1),
                    ],
                ])
                ->all();
        });
    }

    /**
     * Statistik jumlah ulasan & rating rata-rata satu hotel dari DB (cache 5 menit).
     *
     * @return array{count: int, avg_rating: ?float}
     */
    public static function cachedHotelStats(string $hotelId): array
    {
        return Cache::remember("hotel_review_stats:{$hotelId}", 300, function () use ($hotelId) {
            $agg = static::query()
                ->selectRaw('COUNT(*) as review_count, AVG(rating) as avg_rating')
                ->where('hotel_id', $hotelId)
                ->where('verified_stay', true)
                ->whereNotNull('rating')
                ->first();

            $count = (int) ($agg->review_count ?? 0);

            return [
                'count'      => $count,
                'avg_rating' => $count > 0 ? round((float) $agg->avg_rating, 1) : null,
            ];
        });
    }
}

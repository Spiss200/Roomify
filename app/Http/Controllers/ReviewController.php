<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, string $id)
    {
        $validated = $request->validated();
        $booking = Booking::findOrFail((int) $validated['booking_id']);

        if ((int) $booking->user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak berhak memberi ulasan untuk pemesanan ini.');
        }

        [$eligible, $reason] = Review::isBookingEligible($booking, Auth::id(), $id);
        if (! $eligible) {
            throw ValidationException::withMessages([
                'booking_id' => $reason,
            ]);
        }

        try {
            Review::create([
                'user_id'       => Auth::id(),
                'booking_id'    => $booking->id,
                'hotel_id'      => $id,
                'reviewer_name' => Auth::user()->name,
                'rating'        => (int) $validated['rating'],
                'comment'       => trim((string) $validated['comment']),
                'verified_stay' => true,
            ]);
        } catch (QueryException $e) {
            // Tangkap pelanggaran UNIQUE booking_id bila terjadi race-condition submit ganda
            if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'reviews_booking_id_unique')) {
                throw ValidationException::withMessages([
                    'booking_id' => 'Anda sudah memberikan ulasan untuk pemesanan ini (maksimal 1 ulasan per booking).',
                ]);
            }
            throw $e;
        }

        Cache::forget("hotel_review_stats:{$id}");
        Cache::forget('hotel_review_stats:all');

        return redirect()
            ->route('hotel.detail', ['id' => $id])
            ->with('review_status', 'Terima kasih! Ulasan Verified Stay Anda berhasil dipublikasikan.');
    }
}

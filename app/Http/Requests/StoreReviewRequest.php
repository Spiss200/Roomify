<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'rating'     => ['required', 'integer', 'min:1', 'max:5'],
            'comment'    => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'booking_id.required' => 'Pilih pemesanan yang ingin diulas.',
            'booking_id.exists'   => 'Data pemesanan tidak valid.',
            'rating.required'     => 'Pilih rating bintang 1 sampai 5.',
            'rating.min'          => 'Rating minimal 1 bintang.',
            'rating.max'          => 'Rating maksimal 5 bintang.',
            'comment.required'    => 'Tuliskan pengalaman menginap Anda.',
            'comment.min'         => 'Ulasan minimal 10 karakter.',
            'comment.max'         => 'Ulasan maksimal 1000 karakter.',
        ];
    }
}

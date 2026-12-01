<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idempotency_key'  => 'nullable|string|max:64',
            'hotel_id'         => 'required|string',
            'room_type'        => 'required|string',
            'checkin'          => 'required|date',
            'checkout'         => 'required|date|after:checkin',
            'guests'           => 'required|integer|min:1',
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|max:255',
            'phone'            => 'required|string|max:30',
            'no_ktp'           => 'nullable|string|min:16|max:20',
            'consent'          => 'required|accepted',
            'special_requests' => 'nullable|string|max:1000',
            'room_price'       => 'required|numeric|min:0',
            'hotel_name'       => 'required|string',
            'hotel_foto'       => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'no_ktp.min'       => 'Nomor KTP harus terdiri dari minimal 16 digit jika diisi.',
            'consent.required' => 'Anda wajib menyetujui Kebijakan Privasi & Syarat Ketentuan sebelum memesan.',
            'consent.accepted' => 'Anda wajib menyetujui Kebijakan Privasi & Syarat Ketentuan sebelum memesan.',
        ];
    }
}

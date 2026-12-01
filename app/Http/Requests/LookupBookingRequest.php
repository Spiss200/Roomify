<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LookupBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'booking_code' => 'required|string|max:64',
            'email'        => 'required|email|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'booking_code.required' => 'Kode pemesanan wajib diisi.',
            'email.required'        => 'Alamat email pemesan wajib diisi.',
            'email.email'           => 'Format alamat email tidak valid.',
        ];
    }
}

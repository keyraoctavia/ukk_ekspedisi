<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImporDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // dijaga middleware role:admin
    }

    public function rules(): array
    {
        $aturan = ['required', 'file', 'mimes:csv,txt', 'max:5120'];

        return ['kurir' => $aturan, 'pelanggan' => $aturan, 'paket' => $aturan];
    }

    public function messages(): array
    {
        return [
            'required' => 'Berkas :attribute wajib dipilih.',
            'mimes'    => 'Berkas :attribute harus berformat CSV.',
            'max'      => 'Berkas :attribute maksimal 5 MB.',
        ];
    }
}
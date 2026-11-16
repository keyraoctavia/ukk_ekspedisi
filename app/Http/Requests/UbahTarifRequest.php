<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UbahTarifRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // dijaga middleware role:manajer
    }

    public function rules(): array
    {
        return ['tarif_per_kg' => ['required', 'integer', 'min:1', 'max:10000000']];
    }

    public function messages(): array
    {
        return [
            'tarif_per_kg.required' => 'Tarif wajib diisi.',
            'tarif_per_kg.integer'  => 'Tarif harus berupa angka bulat.',
            'tarif_per_kg.min'      => 'Tarif minimal Rp1.',
        ];
    }
}
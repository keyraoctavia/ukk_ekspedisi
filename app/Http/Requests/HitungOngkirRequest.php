<?php

namespace App\Http\Requests;

use App\Enums\Layanan;
use App\Support\Teks;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HitungOngkirRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kota_tujuan'  => Teks::rapikanNama((string) $this->kota_tujuan),
            'berat_aktual' => str_replace(',', '.', (string) $this->berat_aktual),
        ]);
    }

    public function rules(): array
    {
        return [
            'kota_tujuan'  => ['required', 'string', 'max:100'],
            'berat_aktual' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'layanan'      => ['required', Rule::enum(Layanan::class)],
            'nilai_cod'    => ['nullable', 'integer', 'min:0'],
            'zona_manual'  => ['nullable', 'in:1,2,3'],
        ];
    }
}
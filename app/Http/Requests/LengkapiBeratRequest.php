<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LengkapiBeratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // dijaga middleware role:admin
    }

    protected function prepareForValidation(): void
    {
        // terima koma sebagai pemisah desimal (2,5 menjadi 2.5)
        $this->merge([
            'berat_aktual' => str_replace(',', '.', (string) $this->berat_aktual),
        ]);
    }

    public function rules(): array
    {
        return [
            'berat_aktual' => ['required', 'numeric', 'gt:0', 'max:99999'],
            // dipakai hanya bila Pusat Wilayah tidak memberi zona; kosong = pertahankan zona tersimpan
            'zona_manual'  => ['nullable', 'in:1,2,3'],
        ];
    }

    public function messages(): array
    {
        return [
            'berat_aktual.required' => 'Berat wajib diisi.',
            'berat_aktual.numeric'  => 'Berat harus berupa angka.',
            'berat_aktual.gt'       => 'Berat harus lebih dari 0.',
            'berat_aktual.max'      => 'Berat terlalu besar (maksimal 99.999 kg).',
            'zona_manual.in'        => 'Zona harus 1, 2, atau 3.',
        ];
    }
}
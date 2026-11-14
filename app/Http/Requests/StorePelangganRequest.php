<?php

namespace App\Http\Requests;

use App\Rules\TeleponValid;
use App\Services\TeleponService;
use App\Support\Teks;
use Illuminate\Foundation\Http\FormRequest;

class StorePelangganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // hak akses dijaga middleware role:admin di route
    }

    /** Rapikan SEBELUM validasi supaya hasilnya masuk ke $request->validated(). */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama'    => Teks::rapikanNama((string) $this->nama),
            'telepon' => TeleponService::normalisasi((string) $this->telepon) ?? $this->telepon,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama'    => ['required', 'string', 'max:100'],
            'telepon' => ['required', new TeleponValid],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'    => 'Nama wajib diisi.',
            'telepon.required' => 'Nomor telepon wajib diisi.',
        ];
    }
}
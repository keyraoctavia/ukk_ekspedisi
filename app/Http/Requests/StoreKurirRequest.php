<?php

namespace App\Http\Requests;

use App\Rules\TeleponValid;
use App\Services\TeleponService;
use App\Support\Teks;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKurirRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // hak akses dijaga middleware role:admin
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama'    => Teks::rapikanNama((string) $this->nama),
            'telepon' => TeleponService::normalisasi((string) $this->telepon) ?? $this->telepon,
            'email'   => filled($this->email) ? strtolower(trim((string) $this->email)) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama'    => ['required', 'string', 'max:100'],
            'telepon' => ['required', new TeleponValid],
            // O5: email boleh kosong; bila diisi harus valid dan unik (abaikan akun kurir yang sedang diubah)
            'email'   => ['nullable', 'email:rfc', 'max:100', Rule::unique('users', 'email')->ignore($this->route('kurir')?->user_id)],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'    => 'Nama wajib diisi.',
            'telepon.required' => 'Nomor telepon wajib diisi.',
            'email.email'      => 'Format email tidak valid.',
            'email.unique'     => 'Email ini sudah dipakai akun lain.',
        ];
    }
}
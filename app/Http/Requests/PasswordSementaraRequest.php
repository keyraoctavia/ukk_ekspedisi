<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PasswordSementaraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password_sementara' => ['required', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'password_sementara.required' => 'Password sementara wajib diisi.',
            'password_sementara.min'      => 'Password sementara minimal 8 karakter.',
        ];
    }
}
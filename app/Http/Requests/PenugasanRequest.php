<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PenugasanRequest extends FormRequest
{

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kurir_id'=>['required','exists:kurir,id'],
            'catatan'=>['nullable','string','max:255'],
        ];
    }

    public function messages(): array
    {
        return[
            'kurir_id.required'=>'Pilih kurir terlebih dahulu',
            'kurir_id.exists'=>'Kurir tidak ditemukan',
        ];
    }
}

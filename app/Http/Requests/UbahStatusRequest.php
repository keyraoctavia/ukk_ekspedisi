<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UbahStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; //dijaga middleware role:admin
    }

    public function rules(): array
    {
        return [
            'catatan' => ['nullable', 'string','max:255']];
    }
}

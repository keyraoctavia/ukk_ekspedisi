<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class LaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // dijaga middleware role:manajer
    }

    public function rules(): array
    {
        return [
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_mulai.date'              => 'Tanggal mulai tidak valid.',
            'tanggal_akhir.date'              => 'Tanggal akhir tidak valid.',
            'tanggal_akhir.after_or_equal'    => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ];
    }

    // Bawaan: tanggal 1 bulan ini sampai hari ini /
    public function mulai(): Carbon
    {
        return $this->filled('tanggal_mulai') ? Carbon::parse($this->tanggal_mulai) : now()->startOfMonth();
    }

    public function akhir(): Carbon
    {
        return $this->filled('tanggal_akhir') ? Carbon::parse($this->tanggal_akhir) : now();
    }
}
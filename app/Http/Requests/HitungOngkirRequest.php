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
            'panjang'      => $this->desimal($this->panjang),
            'lebar'        => $this->desimal($this->lebar),
            'tinggi'       => $this->desimal($this->tinggi),
            'asuransi'     => $this->boolean('asuransi'),
        ]);
    }

    private function desimal(mixed $nilai): ?string
    {
        return filled($nilai) ? str_replace(',', '.', (string) $nilai) : null;
    }

    public function rules(): array
    {
        return [
            'kota_tujuan'  => ['required', 'string', 'max:100'],
            'berat_aktual' => ['required', 'numeric', 'gt:0', 'max:99999'],
            // dimensi yang belum lengkap diabaikan saat pratinjau (tidak menjadi galat)
            'panjang'      => ['nullable', 'numeric', 'gt:0', 'max:999'],
            'lebar'        => ['nullable', 'numeric', 'gt:0', 'max:999'],
            'tinggi'       => ['nullable', 'numeric', 'gt:0', 'max:999'],
            'layanan'      => ['required', Rule::enum(Layanan::class)],
            'nilai_cod'    => ['nullable', 'integer', 'min:0'],
            'asuransi'     => ['boolean'],
            'nilai_barang' => ['nullable', 'integer', 'min:0'],
            'zona_manual'  => ['nullable', 'in:1,2,3'],
        ];
    }
}

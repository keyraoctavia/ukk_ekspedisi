<?php

namespace App\Http\Requests;

use App\Enums\Layanan;
use App\Rules\TeleponValid;
use App\Services\TeleponService;
use App\Support\Teks;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // dijaga middleware role:admin
    }

    protected function prepareForValidation(): void
    {
        $cod      = $this->boolean('cod');
        $asuransi = $this->boolean('asuransi');

        $this->merge([
            'cod'              => $cod,
            'asuransi'         => $asuransi,
            'penerima_nama'    => Teks::rapikanNama((string) $this->penerima_nama),
            'kota_tujuan'      => Teks::rapikanNama((string) $this->kota_tujuan),
            'penerima_telepon' => TeleponService::normalisasi((string) $this->penerima_telepon) ?? $this->penerima_telepon,
            'berat_aktual'     => str_replace(',', '.', (string) $this->berat_aktual),   // "1,5" jadi "1.5"
            'panjang'          => $this->desimal($this->panjang),
            'lebar'            => $this->desimal($this->lebar),
            'tinggi'           => $this->desimal($this->tinggi),
            'nilai_cod'        => $cod ? $this->nilai_cod : null,
            'nilai_barang'     => $asuransi ? $this->nilai_barang : null,
        ]);
    }

    private function desimal(mixed $nilai): ?string
    {
        return filled($nilai) ? str_replace(',', '.', (string) $nilai) : null;
    }

    public function rules(): array
    {
        return [
            'pengirim_id'      => ['required', 'exists:pelanggan,id'],
            'penerima_nama'    => ['required', 'string', 'max:100'],
            'penerima_telepon' => ['required', new TeleponValid],
            'penerima_alamat'  => ['required', 'string', 'max:500'],
            'kota_tujuan'      => ['required', 'string', 'max:100'],
            'berat_aktual'     => ['required', 'numeric', 'gt:0', 'max:99999'],
            // O1: dimensi opsional, tetapi harus diisi lengkap (ketiganya) atau kosong semua
            'panjang'          => ['nullable', 'required_with:lebar,tinggi', 'numeric', 'gt:0', 'max:999'],
            'lebar'            => ['nullable', 'required_with:panjang,tinggi', 'numeric', 'gt:0', 'max:999'],
            'tinggi'           => ['nullable', 'required_with:panjang,lebar', 'numeric', 'gt:0', 'max:999'],
            'layanan'          => ['required', Rule::enum(Layanan::class)],
            'cod'              => ['boolean'],
            'nilai_cod'        => [Rule::requiredIf(fn () => $this->boolean('cod')), 'nullable', 'integer', 'min:1'],
            // O2: asuransi opsional
            'asuransi'         => ['boolean'],
            'nilai_barang'     => [Rule::requiredIf(fn () => $this->boolean('asuransi')), 'nullable', 'integer', 'min:1'],
            'zona_manual'      => ['nullable', 'in:1,2,3'],
        ];
    }

    public function messages(): array
    {
        return [
            'pengirim_id.required'      => 'Pengirim wajib dipilih.',
            'pengirim_id.exists'        => 'Pengirim tidak ditemukan.',
            'penerima_nama.required'    => 'Nama penerima wajib diisi.',
            'penerima_telepon.required' => 'Telepon penerima wajib diisi.',
            'penerima_alamat.required'  => 'Alamat penerima wajib diisi.',
            'kota_tujuan.required'      => 'Kota tujuan wajib diisi.',
            'berat_aktual.required'     => 'Berat wajib diisi.',
            'berat_aktual.numeric'      => 'Berat harus berupa angka.',
            'berat_aktual.gt'           => 'Berat harus lebih dari 0.',
            'panjang.required_with'     => 'Panjang wajib diisi bila lebar atau tinggi diisi.',
            'lebar.required_with'       => 'Lebar wajib diisi bila panjang atau tinggi diisi.',
            'tinggi.required_with'      => 'Tinggi wajib diisi bila panjang atau lebar diisi.',
            'panjang.numeric'           => 'Panjang harus berupa angka.',
            'lebar.numeric'             => 'Lebar harus berupa angka.',
            'tinggi.numeric'            => 'Tinggi harus berupa angka.',
            'panjang.gt'                => 'Panjang harus lebih dari 0.',
            'lebar.gt'                  => 'Lebar harus lebih dari 0.',
            'tinggi.gt'                 => 'Tinggi harus lebih dari 0.',
            'layanan.required'          => 'Layanan wajib dipilih.',
            'nilai_cod.required'        => 'Nilai COD wajib diisi untuk paket COD.',
            'nilai_cod.min'             => 'Nilai COD minimal Rp1.',
            'nilai_barang.required'     => 'Nilai barang wajib diisi bila memakai asuransi.',
            'nilai_barang.integer'      => 'Nilai barang harus berupa bilangan bulat.',
            'nilai_barang.min'          => 'Nilai barang minimal Rp1.',
            'zona_manual.in'            => 'Zona manual harus 1, 2, atau 3.',
        ];
    }
}

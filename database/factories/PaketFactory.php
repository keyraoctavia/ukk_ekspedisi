<?php

namespace Database\Factories;

use App\Models\Pelanggan;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'no_resi'   => 'PKE-'.now()->format('ymd').'-'.str_pad((string) fake()->unique()->numberBetween(1,9999),4,'0',STR_PAD_LEFT),
            'tanggal_masuk'=> now()->toDateString(),
            'pengirim_id'=>Pelanggan::factory(),
            'penerima_nama'=> fake()->name(),
            'penerima_telepon'=>'0812'.fake()->numerify('########'),
            'penerima_alamat'=>fake()->address(),
            'kota_tujuan'=>'Bandung',
            'zona'                    => 1,
            'zona_manual'             => false,
            'berat_aktual'            => 1,
            'berat_tagih'             => 1,
            'layanan'                 => 'reguler',
            'tarif_per_kg_saat_input' => 8000,
            'ongkir'                  => 8000,
            'cod'                     => false,
            'nilai_cod'               => 0,
            'biaya_cod'               => 0,
            'status'                  => 'diterima',
            'jumlah_gagal_kirim'      => 0,
        ];
    }
}

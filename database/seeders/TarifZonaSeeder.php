<?php

namespace Database\Seeders;

use App\Models\TarifZona;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TarifZonaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
    foreach ([
        [1, 'Bandung Raya', 8000],
        [2, 'Jawa Barat Lainnya', 12000],
        [3, 'Luar Jawa Barat', 20000],
    ] as [$zona, $nama, $tarif]) {
        TarifZona::firstOrCreate(['zona' => $zona], [
            'nama_zona' => $nama,
            'tarif_per_kg' => $tarif,
        ]);
    }
    }
}

<?php

namespace Database\Seeders;

use App\Models\TarifZona;
use Illuminate\Database\Seeder;

class TarifZonaSeeder extends Seeder
{
    /** Membaca master_zona_tarif.csv. firstOrCreate: menjalankan ulang TIDAK mengembalikan tarif yang sudah diubah Manajer. */
    public function run(): void
    {
        $h = fopen(database_path('seeders/data/master_zona_tarif.csv'), 'r');
        fgetcsv($h);                                            // lewati header

        while (($r = fgetcsv($h)) !== false) {
            if (count($r) < 3 || trim($r[0]) === '') {
                continue;
            }
            TarifZona::firstOrCreate(
                ['zona' => (int) $r[0]],
                ['nama_zona' => trim($r[1]), 'tarif_per_kg' => (int) $r[2]],
            );
        }
        fclose($h);
    }
}
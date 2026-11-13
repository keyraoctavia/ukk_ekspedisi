<?php

namespace Database\Seeders;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
   public function run(): void
    {
    DB::transaction(function () {
        $kurir = Kurir::whereHas('user', fn ($q) => $q->where('aktif', true))
            ->withCount(['paket as dikirim_count' => fn ($q) => $q->where('status', 'dikirim')])
            ->orderBy('kode')->firstOrFail();

        $pengirim = Pelanggan::firstOrFail();
        $sudahDemo = Paket::where('kurir_id', $kurir->id)->where('status', 'dikirim')
                          ->where('no_resi', 'like', 'PKE-260101-90%')->count();
        $nonDemo = $kurir->dikirim_count - $sudahDemo;
        $butuh = max(0, $kurir->batas_paket - $nonDemo);   // 20 - paket Dikirim asli

        for ($i = 1; $i <= $butuh; $i++) {
            $paket = Paket::firstOrCreate(
                ['no_resi' => sprintf('PKE-260101-90%02d', $i)],
                [
                    'tanggal_masuk' => '2026-01-01', 'pengirim_id' => $pengirim->id,
                    'penerima_nama' => "Penerima Demo $i", 'penerima_telepon' => '081200000000',
                    'penerima_alamat' => 'Jl. Demo No. '.$i, 'kota_tujuan' => 'Bandung',
                    'zona' => 1, 'berat_aktual' => 1, 'berat_tagih' => 1,
                    'layanan' => 'reguler', 'tarif_per_kg_saat_input' => 8000, 'ongkir' => 8000,
                    'status' => 'dikirim', 'kurir_id' => $kurir->id,
                ]
            );
            if ($paket->wasRecentlyCreated) {
                $paket->riwayat()->create([
                    'status_lama' => 'transit', 'status_baru' => 'dikirim',
                    'catatan' => 'Data demo', 'waktu' => now(),
                ]);
            }
        }
    });
    }
}

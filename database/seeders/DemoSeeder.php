<?php

namespace Database\Seeders;

use App\Enums\Layanan;
use App\Enums\StatusPaket;
use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\TarifZona;
use App\Services\NomorResiService;
use App\Services\OngkirService;
use App\Services\TeleponService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    private const KODE_KURIR = 'KUR-02';
    private const PENANDA    = 'Penerima Demo';

    public function run(NomorResiService $resi, OngkirService $ongkir): void
    {
        $kurir    = Kurir::where('kode', self::KODE_KURIR)->first();
        $pengirim = Pelanggan::orderBy('id')->first();

        if (! $kurir || ! $pengirim) {
            $this->command?->error('Kurir KUR-02 dan data pelanggan belum ada. Jalankan impor data awal dulu.');

            return;
        }

        $baris   = $this->bacaCsv(database_path('seeders/data/seed_paket_dikirim.csv'));
        $tanggal = Carbon::create(2026, 11, 2);        // sesudah data historis terakhir (1 Nov 2026)

        DB::transaction(function () use ($kurir, $pengirim, $baris, $tanggal, $resi, $ongkir) {
            $k = Kurir::whereKey($kurir->id)->lockForUpdate()->firstOrFail();

            $demoAda   = Paket::where('kurir_id', $k->id)->where('status', 'dikirim')
                ->where('penerima_nama', 'like', self::PENANDA.'%')->count();
            $bukanDemo = $k->jumlahPaketDikirim() - $demoAda;          // 4 dari data awal
            $perlu     = max(0, $k->batas_paket - $bukanDemo);         // 20 - 4 = 16

            foreach (array_slice($baris, 0, $perlu) as $b) {
                $telepon = TeleponService::normalisasi($b['telepon_penerima']) ?? $b['telepon_penerima'];

                // idempoten: baris demo yang sudah pernah dibuat tidak dibuat lagi (apa pun statusnya sekarang)
                if (Paket::where('penerima_nama', $b['penerima'])->where('penerima_telepon', $telepon)->exists()) {
                    continue;
                }

                $zona       = (int) $b['zona'];
                $tarif      = TarifZona::findOrFail($zona)->tarif_per_kg;
                $berat      = (float) $b['berat_kg'];
                $beratTagih = $ongkir->beratTagih($berat);
                $layanan    = strtolower($b['layanan']) === 'express' ? Layanan::Express : Layanan::Reguler;

                $paket = Paket::create([
                    'no_resi'                 => $resi->berikutnya($tanggal),
                    'tanggal_masuk'           => $tanggal->toDateString(),
                    'pengirim_id'             => $pengirim->id,
                    'penerima_nama'           => $b['penerima'],
                    'penerima_telepon'        => $telepon,
                    'penerima_alamat'         => $b['alamat_penerima'],
                    'kota_tujuan'             => $b['kota_tujuan'],
                    'zona'                    => $zona,
                    'zona_manual'             => false,
                    'berat_aktual'            => $berat,
                    'berat_tagih'             => $beratTagih,
                    'layanan'                 => $layanan,
                    'tarif_per_kg_saat_input' => $tarif,
                    'ongkir'                  => $ongkir->ongkir($tarif, $beratTagih, $layanan),
                    'status'                  => StatusPaket::Dikirim,       // boleh diisi langsung oleh seeder
                    'kurir_id'                => $k->id,
                ]);

                $paket->riwayat()->create([
                    'status_lama' => StatusPaket::Transit, 'status_baru' => StatusPaket::Dikirim,
                    'pelaku_id'   => null, 'pelaku_peran' => null,
                    'catatan'     => 'Data demo', 'waktu' => $tanggal,
                ]);
            }
        });
    }

    private function bacaCsv(string $path): array
    {
        $h = fopen($path, 'r');
        $header = array_map('trim', fgetcsv($h));
        $hasil = [];

        while (($r = fgetcsv($h)) !== false) {
            if (count($r) === count($header)) {
                $hasil[] = array_combine($header, array_map('trim', $r));
            }
        }
        fclose($h);

        return $hasil;
    }
}
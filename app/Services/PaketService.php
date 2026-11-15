<?php

namespace App\Services;

use App\Enums\Layanan;
use App\Enums\StatusPaket;
use App\Exceptions\Domain\AturanBisnisDilanggar;
use App\Models\Paket;
use App\Models\TarifZona;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaketService
{
    public function __construct(
        private PusatWilayahService $pusat,
        private OngkirService $ongkir,
        private NomorResiService $resi,
    ) {
    }

    // Hitung zona dan biaya. Dipakai pratinjau di form dan penyimpanan, supaya hasilnya selalu sama /
    public function hitung(array $d): array
    {
        $berat    = $this->ongkir->beratTagih((float) $d['berat_aktual']);
        $layanan  = Layanan::from($d['layanan']);
        $nilaiCod = (int) ($d['nilai_cod'] ?? 0);

        $hasil  = $this->pusat->cariZona($d['kota_tujuan']);
        $zona   = $hasil['zona'];
        $manual = false;

        // zona manual hanya dipakai bila layanan tidak memberi zona (mati / key ditolak / kota tidak dikenal)
        if ($zona === null && ! empty($d['zona_manual'])) {
            $zona   = (int) $d['zona_manual'];
            $manual = true;
        }

        $hasilDasar = [
            'zona'              => $zona,
            'zona_manual'       => $manual,
            'perlu_zona_manual' => $zona === null,
            'alasan'            => $hasil['alasan'],
            'berat_tagih'       => $berat,
            'tarif_per_kg'      => null,
            'ongkir'            => null,
            'biaya_cod'         => $this->ongkir->biayaCod($nilaiCod),
            'total_bayar_loket' => null,
        ];

        if ($zona === null) {
            return $hasilDasar;
        }

        $tarif  = TarifZona::findOrFail($zona)->tarif_per_kg;
        $ongkir = $this->ongkir->ongkir($tarif, $berat, $layanan);

        return array_merge($hasilDasar, [
            'tarif_per_kg'      => $tarif,
            'ongkir'            => $ongkir,
            'total_bayar_loket' => $ongkir + $hasilDasar['biaya_cod'],
        ]);
    }

    public function buat(array $d, User $admin): Paket
    {
        $d['nilai_cod'] = ! empty($d['cod']) ? (int) $d['nilai_cod'] : 0;

        // panggilan HTTP dilakukan SEBELUM transaksi supaya koneksi database tidak tertahan
        $h = $this->hitung($d);

        if ($h['zona'] === null) {
            throw new AturanBisnisDilanggar('Zona tidak dapat ditentukan. Pilih zona secara manual.', 'ZONA_PERLU_MANUAL');
        }

        return DB::transaction(function () use ($d, $admin, $h) {
            $hari = now();

            $paket = Paket::create([
                'no_resi'                 => $this->resi->berikutnya($hari),
                'tanggal_masuk'           => $hari->toDateString(),
                'pengirim_id'             => $d['pengirim_id'],
                'penerima_nama'           => $d['penerima_nama'],
                'penerima_telepon'        => $d['penerima_telepon'],
                'penerima_alamat'         => $d['penerima_alamat'],
                'kota_tujuan'             => $d['kota_tujuan'],
                'zona'                    => $h['zona'],
                'zona_manual'             => $h['zona_manual'],
                'berat_aktual'            => $d['berat_aktual'],
                'berat_tagih'             => $h['berat_tagih'],
                'layanan'                 => $d['layanan'],
                'tarif_per_kg_saat_input' => $h['tarif_per_kg'],   // snapshot harga
                'ongkir'                  => $h['ongkir'],
                'cod'                     => $d['nilai_cod'] > 0,
                'nilai_cod'               => $d['nilai_cod'],
                'biaya_cod'               => $h['biaya_cod'],
                'status'                  => StatusPaket::Diterima,
                'dicatat_oleh'            => $admin->id,
            ]);

            $paket->riwayat()->create([
                'status_lama'  => null,
                'status_baru'  => StatusPaket::Diterima,
                'pelaku_id'    => $admin->id,
                'pelaku_peran' => 'admin',
                'catatan'      => 'Paket diterima di loket',
                'waktu'        => now(),
            ]);

            return $paket;
        });
    }
}
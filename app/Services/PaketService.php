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
        $aktual   = (float) $d['berat_aktual'];
        $layanan  = Layanan::from($d['layanan']);
        $nilaiCod = (int) ($d['nilai_cod'] ?? 0);

        // O1: berat volumetrik (hanya bila panjang, lebar, tinggi terisi lengkap)
        $volumetrik = $this->ongkir->beratVolumetrik(
            $this->angka($d['panjang'] ?? null),
            $this->angka($d['lebar'] ?? null),
            $this->angka($d['tinggi'] ?? null),
        );
        $berat = $this->ongkir->beratTagih($aktual, $volumetrik);

        // O2: asuransi opsional
        $nilaiBarang   = ! empty($d['asuransi']) ? (int) ($d['nilai_barang'] ?? 0) : 0;
        $biayaAsuransi = $this->ongkir->biayaAsuransi($nilaiBarang);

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
            'berat_volumetrik'  => $volumetrik,
            'dasar_berat'       => $this->ongkir->dasarBerat($aktual, $volumetrik),
            'berat_tagih'       => $berat,
            'tarif_per_kg'      => null,
            'ongkir'            => null,
            'biaya_cod'         => $this->ongkir->biayaCod($nilaiCod),
            'biaya_asuransi'    => $biayaAsuransi,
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
            'total_bayar_loket' => $ongkir + $hasilDasar['biaya_cod'] + $biayaAsuransi,
        ]);
    }

    public function buat(array $d, User $admin): Paket
    {
        $d['nilai_cod']    = ! empty($d['cod']) ? (int) $d['nilai_cod'] : 0;
        $d['nilai_barang'] = ! empty($d['asuransi']) ? (int) ($d['nilai_barang'] ?? 0) : 0;

        // panggilan HTTP dilakukan SEBELUM transaksi supaya koneksi database tidak tertahan
        $h = $this->hitung($d);

        if ($h['zona'] === null) {
            throw new AturanBisnisDilanggar('Zona tidak dapat ditentukan. Pilih zona secara manual.', 'ZONA_PERLU_MANUAL');
        }

        return DB::transaction(function () use ($d, $admin, $h) {
            $hari = now();
            $adaDimensi = $h['berat_volumetrik'] !== null;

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
                'panjang'                 => $adaDimensi ? $d['panjang'] : null,
                'lebar'                   => $adaDimensi ? $d['lebar'] : null,
                'tinggi'                  => $adaDimensi ? $d['tinggi'] : null,
                'berat_volumetrik'        => $h['berat_volumetrik'],
                'layanan'                 => $d['layanan'],
                'tarif_per_kg_saat_input' => $h['tarif_per_kg'],   // snapshot harga
                'ongkir'                  => $h['ongkir'],
                'cod'                     => $d['nilai_cod'] > 0,
                'nilai_cod'               => $d['nilai_cod'],
                'biaya_cod'               => $h['biaya_cod'],
                'asuransi'                => $d['nilai_barang'] > 0,
                'nilai_barang'            => $d['nilai_barang'],
                'biaya_asuransi'          => $h['biaya_asuransi'],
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

    // Verifikasi paket yang beratnya kosong (data awal): isi berat, hitung ulang zona, berat tagih, dan ongkir,
    // lalu hapus penanda perlu verifikasi.
    public function lengkapiBerat(Paket $paket, float $berat, ?int $zonaManual = null): Paket
    {
        // panggilan HTTP ke Pusat Wilayah di luar transaksi (koneksi database tidak ditahan)
        $hasil = $this->pusat->cariZona($paket->kota_tujuan);

        return DB::transaction(function () use ($paket, $berat, $zonaManual, $hasil) {
            $p = Paket::whereKey($paket->id)->lockForUpdate()->firstOrFail();

            if (! $p->perlu_verifikasi) {
                throw new AturanBisnisDilanggar('Paket ini sudah diverifikasi.', 'BERAT_SUDAH_ADA');
            }

            // Zona: 1) dari Pusat Wilayah, 2) pilihan manual Admin, 3) zona yang sudah tersimpan
            if ($hasil['zona'] !== null) {
                $zona   = $hasil['zona'];
                $manual = false;
            } elseif ($zonaManual !== null) {
                $zona   = $zonaManual;
                $manual = true;
            } else {
                $zona   = (int) $p->zona;
                $manual = (bool) $p->zona_manual;
            }

            // Tarif: zona tidak berubah memakai tarif saat paket dicatat, zona berubah memakai tarif zona saat ini
            $tarif = ($zona === (int) $p->zona && $p->tarif_per_kg_saat_input !== null)
                ? (int) $p->tarif_per_kg_saat_input
                : (int) TarifZona::findOrFail($zona)->tarif_per_kg;

            $beratTagih = $this->ongkir->beratTagih($berat);

            $p->update([
                'zona'                    => $zona,
                'zona_manual'             => $manual,
                'berat_aktual'            => $berat,
                'berat_tagih'             => $beratTagih,
                'tarif_per_kg_saat_input' => $tarif,
                'ongkir'                  => $this->ongkir->ongkir($tarif, $beratTagih, $p->layanan),
                'perlu_verifikasi'        => false,
            ]);

            return $p;
        });
    }

    private function angka(mixed $nilai): ?float
    {
        return is_numeric($nilai) ? (float) $nilai : null;
    }
}

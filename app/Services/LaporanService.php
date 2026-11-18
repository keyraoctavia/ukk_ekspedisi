<?php

namespace App\Services;

use App\Enums\StatusPaket;
use App\Models\Kurir;
use App\Models\Paket;
use App\Models\PaketRiwayat;
use App\Models\TarifZona;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class LaporanService
{
    // Jumlah paket yang masuk pada periode (menurut tanggal masuk),
    // dikelompokkan menurut status SAAT INI.
    public function pengiriman(CarbonInterface $mulai, CarbonInterface $akhir): array
    {
        $data = Paket::whereBetween('tanggal_masuk', [$mulai->toDateString(), $akhir->toDateString()])
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $hasil = [];
        foreach (StatusPaket::cases() as $s) {
            $hasil[$s->value] = (int) ($data[$s->value] ?? 0);   // status tanpa paket tampil 0
        }

        return $hasil;
    }

    // Pendapatan per zona kota tujuan: ongkir + biaya COD + biaya asuransi (O2)
    // dari semua paket yang masuk pada periode, apa pun status akhirnya.
    public function pendapatanPerZona(CarbonInterface $mulai, CarbonInterface $akhir): Collection
    {
        $baris = Paket::whereBetween('tanggal_masuk', [$mulai->toDateString(), $akhir->toDateString()])
            ->selectRaw('zona, COUNT(*) as jumlah,
                COALESCE(SUM(ongkir), 0) as ongkir,
                COALESCE(SUM(biaya_cod), 0) as biaya_cod,
                COALESCE(SUM(biaya_asuransi), 0) as biaya_asuransi')
            ->groupBy('zona')
            ->get()
            ->keyBy('zona');

        return TarifZona::orderBy('zona')->get()->map(function ($z) use ($baris) {   // zona 1-3 selalu tampil
            $ongkir   = (int) ($baris[$z->zona]->ongkir ?? 0);
            $biayaCod = (int) ($baris[$z->zona]->biaya_cod ?? 0);
            $asuransi = (int) ($baris[$z->zona]->biaya_asuransi ?? 0);

            return [
                'zona'           => $z->zona,
                'nama'           => $z->nama_zona,
                'jumlah'         => (int) ($baris[$z->zona]->jumlah ?? 0),
                'ongkir'         => $ongkir,
                'biaya_cod'      => $biayaCod,
                'biaya_asuransi' => $asuransi,
                'total'          => $ongkir + $biayaCod + $asuransi,   // pendapatan zona ini
            ];
        });
    }

    // UC-19: paket yang pernah gagal kirim beserta catatan gagal terakhir.
    public function daftarGagalKirim(CarbonInterface $mulai, CarbonInterface $akhir): Collection
    {
        return Paket::whereBetween('tanggal_masuk', [$mulai->toDateString(), $akhir->toDateString()])
            ->where('jumlah_gagal_kirim', '>', 0)
            ->with(['kurir.user', 'riwayat' => fn ($q) => $q->where('status_baru', 'gagal_kirim')])
            ->orderByDesc('jumlah_gagal_kirim')
            ->orderBy('id')
            ->get()
            ->map(fn ($p) => [
                'no_resi'      => $p->no_resi,
                'kota'         => $p->kota_tujuan,
                'jumlah_gagal' => $p->jumlah_gagal_kirim,
                'status'       => $p->status->label(),
                'kurir'        => $p->kurir ? $p->kurir->kode.' '.$p->kurir->user?->nama : '-',
                'catatan'      => $p->riwayat->last()?->catatan,
            ]);
    }

    // Rekap COD per kurir: semua paket COD Terkirim sampai hari ini (tanpa batas periode),
    // dipisah antara belum dan sudah disetor.
    public function rekapCod(): Collection
    {
        $baris = Paket::where('cod', true)
            ->where('status', 'terkirim')
            ->whereNotNull('kurir_id')
            ->selectRaw('kurir_id,
                SUM(CASE WHEN disetor_pada IS NULL THEN nilai_cod ELSE 0 END) as belum,
                SUM(CASE WHEN disetor_pada IS NOT NULL THEN nilai_cod ELSE 0 END) as sudah')
            ->groupBy('kurir_id')
            ->get()
            ->keyBy('kurir_id');

        return Kurir::with('user')->orderBy('kode')->get()->map(fn ($k) => [   // termasuk kurir nonaktif
            'kode'  => $k->kode,
            'nama'  => $k->user?->nama,
            'aktif' => $k->aktif(),
            'belum' => (int) ($baris[$k->id]->belum ?? 0),
            'sudah' => (int) ($baris[$k->id]->sudah ?? 0),
        ]);
    }

    // O3: performa kurir pada periode. Dihitung per percobaan antar (kejadian Terkirim
    // dan Gagal Kirim yang dicatat kurir di paket_riwayat). Kurir tanpa percobaan tetap
    // tampil dengan persen null.
    public function performaKurir(CarbonInterface $mulai, CarbonInterface $akhir): Collection
    {
        $baris = PaketRiwayat::where('pelaku_peran', 'kurir')
            ->whereIn('status_baru', ['terkirim', 'gagal_kirim'])
            ->whereBetween('waktu', [$mulai->copy()->startOfDay(), $akhir->copy()->endOfDay()])
            ->selectRaw("pelaku_id,
                SUM(CASE WHEN status_baru = 'terkirim' THEN 1 ELSE 0 END) as terkirim,
                SUM(CASE WHEN status_baru = 'gagal_kirim' THEN 1 ELSE 0 END) as gagal")
            ->groupBy('pelaku_id')
            ->get()
            ->keyBy('pelaku_id');

        return Kurir::with('user')->orderBy('kode')->get()->map(function ($k) use ($baris) {
            $terkirim = (int) ($baris[$k->user_id]->terkirim ?? 0);
            $gagal    = (int) ($baris[$k->user_id]->gagal ?? 0);
            $total    = $terkirim + $gagal;

            return [
                'kode'            => $k->kode,
                'nama'            => $k->user?->nama,
                'aktif'           => $k->aktif(),
                'terkirim'        => $terkirim,
                'gagal'           => $gagal,
                'total'           => $total,
                'persen_terkirim' => $total ? round($terkirim / $total * 100, 1) : null,
                'persen_gagal'    => $total ? round($gagal / $total * 100, 1) : null,
            ];
        });
    }
}
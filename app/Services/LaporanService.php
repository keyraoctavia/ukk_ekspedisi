<?php

namespace App\Services;

use App\Enums\StatusPaket;
use App\Models\Kurir;
use App\Models\Paket;
use App\Models\TarifZona;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class LaporanService
{
    //Jumlah paket yang masuk pada periode(menurut tanggal masuk), dikelompokkan menurut status SAAT INI/
    public function pengiriman(CarbonInterface $mulai, CarbonInterface $akhir): array
    {
        $data= Paket::whereBetween('tanggal_masuk',[$mulai->toDateString(), $akhir->toDateString()])
        ->selectRaw('status, COUNT(*) as jumlah')
        ->groupBy('status')->pluck('jumlah','status');

        $hasil=[];
        foreach( StatusPaket::cases() as $s){
            $hasil[$s->value] = (int) ($data[$s->value] ?? 0); // status tanpa paket tampil 0
        }

        return $hasil;
    }

    //Ongkir + biaya COD semua paket yang masuk pada periode, apapun status akhirnya, per zona kota tujuan
    public function pendapatanPerZona(CarbonInterface $mulai, CarbonInterface $akhir): Collection
    {
        $baris= Paket::whereBetween('tanggal_masuk',[$mulai->toDateString(), $akhir->toDateString()])
            ->selectRaw('zona, COUNT(*) as jumlah, COALESCE(SUM(ongkir), 0) as ongkir, COALESCE(SUM(biaya_cod), 0) as biaya_cod')
            ->groupBy('zona')->get()->keyBy('zona');

        return TarifZona::orderBy('zona')->get()->map(fn ($z) => [      // zona 1-3 selalu tampil
            'zona'      => $z->zona,
            'nama'      => $z->nama_zona,
            'jumlah'    => (int) ($baris[$z->zona]->jumlah ?? 0),
            'ongkir'    => (int) ($baris[$z->zona]->ongkir ?? 0),
            'biaya_cod' => (int) ($baris[$z->zona]->biaya_cod ?? 0),
        ]);
    }

    //UC-19:paket yang pernah gagal kirim beserta catatan gagal terakhir/
    public function daftarGagalKirim(CarbonInterface $mulai, CarbonInterface $akhir): Collection
    {
        return Paket::whereBetween('tanggal_masuk', [$mulai->toDateString(), $akhir->toDateString()])
            ->where('jumlah_gagal_kirim', '>', 0)
            ->with(['kurir.user', 'riwayat' => fn ($q) => $q->where('status_baru', 'gagal_kirim')])
            ->orderByDesc('jumlah_gagal_kirim')->orderBy('id')->get()
            ->map(fn ($p) => [
                'no_resi'      => $p->no_resi,
                'kota'         => $p->kota_tujuan,
                'jumlah_gagal' => $p->jumlah_gagal_kirim,
                'status'       => $p->status->label(),
                'kurir'        => $p->kurir ? $p->kurir->kode.' '.$p->kurir->user?->nama : '-',
                'catatan'      => $p->riwayat->last()?->catatan,
            ]);
    }

    // Semua paket COD Terkirim sampai hari ini (tanpa batas periode), dipisah belum dan sudah disetor /
    public function rekapCod(): Collection
    {
        $baris = Paket::where('cod', true)->where('status', 'terkirim')->whereNotNull('kurir_id')
            ->selectRaw('kurir_id,
                SUM(CASE WHEN disetor_pada IS NULL THEN nilai_cod ELSE 0 END) as belum,
                SUM(CASE WHEN disetor_pada IS NOT NULL THEN nilai_cod ELSE 0 END) as sudah')
            ->groupBy('kurir_id')->get()->keyBy('kurir_id');

        return Kurir::with('user')->orderBy('kode')->get()->map(fn ($k) => [    // termasuk kurir nonaktif
            'kode'  => $k->kode,
            'nama'  => $k->user?->nama,
            'aktif' => $k->aktif(),
            'belum' => (int) ($baris[$k->id]->belum ?? 0),
            'sudah' => (int) ($baris[$k->id]->sudah ?? 0),
        ]);
    }
}
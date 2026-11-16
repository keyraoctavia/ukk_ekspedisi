<?php

namespace App\Services;

use App\Enums\StatusPaket;
use App\Exceptions\Domain\AturanBisnisDilanggar;
use App\Models\Paket;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class StatusPaketService
{
    public function keTransit(Paket $paket, User $admin, ?string $catatan = null): Paket
    {
        return $this->ubah($paket->id,
        StatusPaket::Transit, $admin, 'admin' , $catatan);
    }

    public function retur(Paket $paket, User $admin, ?string $catatan = null) : Paket
    {
        return $this->ubah($paket->id,
        StatusPaket::Retur, $admin, 'admin', $catatan,
        function(Paket $p){
            if($p->jumlah_gagal_kirim <2){
                throw new AturanBisnisDilanggar('Retur hanya boleh setelah gagal kirim 2 kali', 'TRANSISI_DITOLAK');
            }
        });
    }

    public function terkirim(Paket $paket, User $kurirUser, ?string $catatan = null):Paket
    {
        return $this->ubah($paket->id,
        StatusPaket::Terkirim, $kurirUser, 'kurir',
        $catatan, function (Paket $p)use ($kurirUser){
            $this->pastikanMilikKurir($p, $kurirUser);
        });
    }

    public function gagalKirim(Paket $paket, User $kurirUser, ?string $catatan):Paket
    {
        if(blank($catatan)){
            throw new AturanBisnisDilanggar('Catatan gagal kirim wajib diisi','CATATAN_WAJIB');
        }
        return $this->ubah($paket->id,
        StatusPaket::GagalKirim, $kurirUser, 'kurir',
        $catatan, function (Paket $p) use ($kurirUser){
            $this->pastikanMilikKurir($p, $kurirUser);
            $p->jumlah_gagal_kirim++;
            //maksimum 2 dijaga CHECK + transisi
        });
    }

    //satu-satunya tempat status berubah(kecuali penugasan)
    public function ubah(int $paketId, StatusPaket $baru,
    User $pelaku,string $peran,
                        ?string $catatan = null, ?
                        \Closure $sebelumSimpan = null)
                        :Paket
    {
        return DB::transaction(function () use ($paketId, $baru, $pelaku, $peran, $catatan, $sebelumSimpan) {
            $p = Paket::whereKey($paketId)->lockForUpdate()->firstOrFail();
            $lama = $p->status;

            if (!$lama->bolehKe($baru)) {
                throw new AturanBisnisDilanggar(
                    "Status tidak boleh berubah dari {$lama->label()} ke {$baru->label()}.", 'TRANSISI_DITOLAK');
            }
            if ($sebelumSimpan) $sebelumSimpan($p);

            $p->status = $baru;
            $p->save();

            $p->riwayat()->create([
                'status_lama' => $lama, 'status_baru' => $baru,
                'pelaku_id' => $pelaku->id, 'pelaku_peran' => $peran,
                'catatan' => $catatan, 'waktu' => now(),
            ]);
            return $p;
        });
    }

    public function pastikanMilikKurir(Paket $p,User $u): void
    {
        if($p->kurir?->user_id !== $u->id){
            throw new AturanBisnisDilanggar('Paket ini bukan milik anda', 'BUKAN_MILIK_KURIR');
        }
    }
}
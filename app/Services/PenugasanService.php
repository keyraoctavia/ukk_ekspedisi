<?php

namespace App\Services;

use App\Enums\StatusPaket;
use App\Exceptions\Domain\AturanBisnisDilanggar;
use App\Models\Kurir;
use App\Models\Paket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PenugasanService
{
    public function tugaskan(Paket $paket, Kurir $kurir, User $admin, ?string $catatan = null): Paket
    {
        return DB::transaction(function () use ($paket, $kurir, $admin, $catatan) {
            // Serialisasi per kurir dan per paket
            $k = Kurir::whereKey($kurir->id)->lockForUpdate()->with('user')->firstOrFail();
            $p = Paket::whereKey($paket->id)->lockForUpdate()->firstOrFail();

            if (! $k->aktif()) {
                throw new AturanBisnisDilanggar('Kurir nonaktif tidak dapat ditugaskan', 'KURIR_NONAKTIF');
            }

            if ($p->status === StatusPaket::GagalKirim && $p->jumlah_gagal_kirim >= 2) {
                throw new AturanBisnisDilanggar(
                    'Sudah gagal 2 kali. Paket tidak bisa dikirim ulang; ubah ke Retur.',
                    'GAGAL_2X'
                );
            }

            if (! in_array($p->status, [StatusPaket::Transit, StatusPaket::GagalKirim], true)) {
                throw new AturanBisnisDilanggar(
                    "Paket berstatus {$p->status->label()} tidak dapat ditugaskan",
                    'TRANSISI_DITOLAK'
                );
            }

            if ($k->jumlahPaketDikirim() + 1 > $k->batas_paket) {
                throw new AturanBisnisDilanggar(
                    "Kurir sudah membawa {$k->batas_paket} paket",
                    'BATAS_MUATAN'
                );
            }

            $lama = $p->status;

            $p->update([
                'status'   => StatusPaket::Dikirim,
                'kurir_id' => $k->id,
            ]);

            // Catatan sengaja tanpa nama atau kode kurir: catatan tampil di cek resi publik
            $p->riwayat()->create([
                'status_lama'  => $lama,
                'status_baru'  => StatusPaket::Dikirim,
                'pelaku_id'    => $admin->id,
                'pelaku_peran' => 'admin',
                'catatan'      => collect([
                    $lama === StatusPaket::GagalKirim ? 'Kirim ulang' : null,
                    $catatan,
                ])->filter()->implode('. ') ?: null,
                'waktu'        => now(),
            ]);

            return $p;
        });
    }
}
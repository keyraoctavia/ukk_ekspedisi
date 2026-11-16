<?php

namespace App\Services;

use App\Models\Paket;

class TrackingService
{
    // Hanya data aman yang boleh keluar. Model Paket tidak pernah dikirim ke view publik: tidak ada alamat, nilai COD, data pengirim, atau nama petugas./
    public function cari(string $resi): ?array
    {
        $p = Paket::with('riwayat')->where('no_resi', strtoupper(trim($resi)))->first();
        if (! $p) {
            return null;
        }

        return [
            'no_resi'     => $p->no_resi,
            'status'      => $p->status->label(),
            'status_kode' => $p->status->value,
            'telepon'     => TeleponService::samarkan($p->penerima_telepon),   // disamarkan di server
            'riwayat'     => $p->riwayat->map(fn ($r) => [
                'waktu'   => $r->waktu->format('d M Y H:i'),
                'status'  => $r->status_baru->label(),
                'catatan' => $r->catatan,
            ])->all(),
        ];
    }
}
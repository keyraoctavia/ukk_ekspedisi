<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Hanya data yang dibutuhkan kurir. biaya_cod, data pengirim, dan tarif tidak dikirim /
class PaketKurirResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'no_resi'          => $this->no_resi,
            'status'           => $this->status->value,
            'penerima_nama'    => $this->penerima_nama,
            'penerima_telepon' => $this->penerima_telepon,
            'penerima_alamat'  => $this->penerima_alamat,
            'kota_tujuan'      => $this->kota_tujuan,
            'berat_tagih'      => $this->berat_tagih,
            'layanan'          => $this->layanan->value,
            'jumlah_gagal_kirim' => (int) $this->jumlah_gagal_kirim,    // tanda "pernah gagal" di APK
            'cod'              => $this->cod,
            'nilai_cod'        => $this->when($this->cod, $this->nilai_cod),
            'sudah_disetor'    => $this->when($this->cod, $this->sudahDisetor()),
        ];
    }
}

<?php

namespace App\Services;

use App\Enums\StatusPaket;
use App\Exceptions\Domain\AturanBisnisDilanggar;
use App\Models\Paket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SetoranCodService{
    //Setoran dicatat per paket sebesar seluruh nilai COD. Status paket TIDAK berubah/
    public function catat(Paket $paket, User $admin):Paket
    {
        return DB::transaction(function () use ($paket, $admin){
            $p=Paket::whereKey($paket->id)->lockForUpdate()->firstOrFail();

            if (! $p->cod || $p->status !== StatusPaket::Terkirim){
                throw new AturanBisnisDilanggar('Setoran hanya dapat dicatat untuk paket COD berstatus Terkirim', 'BUKAN_COD');
            }

            if($p->sudahDisetor()){
                throw new AturanBisnisDilanggar('Setoran paket ini sudah dicatat', 'SUDAH_DISETOR');
            }

            $p->update(['disetor_pada' => now(),'disetor_oleh'=> $admin->id]);

            return $p;
        });
    }
}
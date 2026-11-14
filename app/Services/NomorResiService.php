<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class NomorResiService
{
    // Format PKE-YYMMDD-0001. Urutan reset tiap hari, tidak pernah ganda/
    public function berikutnya(CarbonInterface $tanggal): string
    {
        return DB::transaction(function () use ($tanggal) {
            $t = $tanggal->toDateString();

            DB::table('resi_harian')->insertOrIgnore(['tanggal' => $t, 'nomor_terakhir' => 0]);

            // dua admin yang menyimpan bersamaan tidak mendapat nomor sama
            $baris = DB::table('resi_harian')->where('tanggal', $t)->lockForUpdate()->first();
            $nomor = $baris->nomor_terakhir + 1;

            DB::table('resi_harian')->where('tanggal', $t)->update(['nomor_terakhir' => $nomor]);

            return 'PKE-'.$tanggal->format('ymd').'-'.str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);
        });
    }
}
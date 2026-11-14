<?php

namespace App\Services;

use App\Enums\Layanan;
use App\Exceptions\Domain\AturanBisnisDilanggar;

class OngkirService
{
    //Dibulatkan ke atas per kg, minimum 1 kg. /
    public function beratTagih(float $beratAktual): int
    {
        if ($beratAktual <= 0) {
            throw new AturanBisnisDilanggar('Berat harus lebih dari 0.', 'BERAT_TIDAK_VALID');
        }

        return max(1, (int) ceil(round($beratAktual, 2)));
    }

    //Ongkir = tarif per kg x berat tagih. Express +50% (dibulatkan ke atas, hitung bilangan bulat). /
    public function ongkir(int $tarifPerKg, int $beratTagih, Layanan $layanan): int
    {
        $dasar = $tarifPerKg * $beratTagih;

        return $layanan === Layanan::Express ? intdiv($dasar * 3 + 1, 2) : $dasar;
    }

    //Biaya COD 2% dari nilai COD, minimum Rp2.000 (0 bila bukan COD). /
    public function biayaCod(int $nilaiCod): int
    {
        return $nilaiCod > 0 ? max(2000, intdiv($nilaiCod * 2 + 99, 100)) : 0;
    }
}
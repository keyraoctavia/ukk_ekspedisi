<?php

namespace App\Services;

use App\Enums\Layanan;
use App\Exceptions\Domain\AturanBisnisDilanggar;

class OngkirService
{
    // O1: pembagi berat volumetrik (cm3 per kg)
    public const PEMBAGI_VOLUMETRIK = 6000;

    // O2: tarif asuransi per mil (5 per mil = 0,5%)
    private const ASURANSI_PER_MIL = 5;

    // O1: berat volumetrik = panjang x lebar x tinggi (cm) / 6000. Null bila dimensi tidak lengkap. /
    public function beratVolumetrik(?float $panjang, ?float $lebar, ?float $tinggi): ?float
    {
        if (! $panjang || ! $lebar || ! $tinggi || $panjang <= 0 || $lebar <= 0 || $tinggi <= 0) {
            return null;
        }

        return round($panjang * $lebar * $tinggi / self::PEMBAGI_VOLUMETRIK, 2);
    }

    // O1: 'volumetrik' bila berat volumetrik lebih besar dari berat aktual, selain itu 'aktual'. /
    public function dasarBerat(float $beratAktual, ?float $volumetrik = null): string
    {
        return ($volumetrik !== null && $volumetrik > $beratAktual) ? 'volumetrik' : 'aktual';
    }

    //Dibulatkan ke atas per kg, minimum 1 kg. Bila ada berat volumetrik yang lebih besar, itu yang dipakai. /
    public function beratTagih(float $beratAktual, ?float $volumetrik = null): int
    {
        if ($beratAktual <= 0) {
            throw new AturanBisnisDilanggar('Berat harus lebih dari 0.', 'BERAT_TIDAK_VALID');
        }

        $dasar = max($beratAktual, $volumetrik ?? 0);

        return max(1, (int) ceil(round($dasar, 2)));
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

    // O2: asuransi 0,5% dari nilai barang, dibulatkan ke atas (0 bila tanpa asuransi). /
    public function biayaAsuransi(int $nilaiBarang): int
    {
        return $nilaiBarang > 0
            ? intdiv($nilaiBarang * self::ASURANSI_PER_MIL + 999, 1000)
            : 0;
    }
}

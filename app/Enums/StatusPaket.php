<?php
namespace App\Enums;

enum StatusPaket: string
{
    case Diterima   = 'diterima';
    case Transit    = 'transit';
    case Dikirim    = 'dikirim';
    case Terkirim   = 'terkirim';
    case GagalKirim = 'gagal_kirim';
    case Retur      = 'retur';

    public function label(): string
    {
        return match($this){
            self::GagalKirim =>'Gagal Kirim',
            default => ucfirst($this->value),
        };
    }

    /** @return StatusPaket[] */
    public function transisiDiizinkan(): array
    {
        return match ($this) {
            self::Diterima   => [self::Transit],
            self::Transit    => [self::Dikirim],
            self::Dikirim    => [self::Terkirim, self::GagalKirim],
            self::GagalKirim => [self::Dikirim, self::Retur],
            default          => [],           // Terkirim, Retur = final
        };
    }

    public function bolehKe(self $baru): bool
    {
        return in_array($baru,$this->transisiDiizinkan(),true);
    }

    public function final() : bool
    {
        return in_array($this,[self :: Terkirim, self::Retur], true);
    }


}

<?php

namespace Tests\Unit;

use App\Services\TeleponService;
use PHPUnit\Framework\TestCase;

class TeleponServiceTest extends TestCase
{
    public function test_format_berbeda_dinormalisasi_ke_08(): void
    {
        $this->assertSame('081234567890', TeleponService::normalisasi('+6281234567890'));
        $this->assertSame('081234567890', TeleponService::normalisasi('6281234567890'));
        $this->assertSame('081234567890', TeleponService::normalisasi('0812-3456-7890'));
        $this->assertSame('081234567890', TeleponService::normalisasi('0812 3456 7890'));
    }

    public function test_nomor_tidak_valid_ditolak(): void
    {
        $this->assertNull(TeleponService::normalisasi('0812abc4567'));   // ada huruf
        $this->assertNull(TeleponService::normalisasi('08123'));         // kurang dari 10 digit
        $this->assertNull(TeleponService::normalisasi(''));
        $this->assertNull(TeleponService::normalisasi('7123456789012')); // tidak diawali 08
    }

    public function test_alasan_dan_samarkan(): void
    {
        $this->assertSame('Nomor telepon tidak boleh berisi huruf.', TeleponService::alasanTidakValid('08ab'));
        $this->assertSame('Nomor telepon minimal 10 digit.', TeleponService::alasanTidakValid('08123'));
        $this->assertSame('0812345****', TeleponService::samarkan('08123456789'));
    }
}
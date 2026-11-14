<?php

namespace Tests\Unit;

use App\Enums\Layanan;
use App\Exceptions\Domain\AturanBisnisDilanggar;
use App\Services\OngkirService;
use PHPUnit\Framework\TestCase;

class OngkirServiceTest extends TestCase
{
    public function test_berat_dibulatkan_ke_atas_minimum_1_kg(): void
    {
        $s = new OngkirService;

        $this->assertSame(1, $s->beratTagih(0.4));
        $this->assertSame(1, $s->beratTagih(1.0));
        $this->assertSame(2, $s->beratTagih(1.01));
        $this->assertSame(2, $s->beratTagih(1.2));
        $this->assertSame(3, $s->beratTagih(3.0));
    }

    public function test_berat_nol_atau_negatif_ditolak(): void
    {
        $this->expectException(AturanBisnisDilanggar::class);
        (new OngkirService)->beratTagih(0);
    }

    public function test_ongkir_reguler_dan_express_plus_50_persen(): void
    {
        $s = new OngkirService;

        $this->assertSame(8000, $s->ongkir(8000, 1, Layanan::Reguler));
        $this->assertSame(24000, $s->ongkir(12000, 2, Layanan::Reguler));
        $this->assertSame(36000, $s->ongkir(12000, 2, Layanan::Express));
        $this->assertSame(60000, $s->ongkir(20000, 2, Layanan::Express));
    }

    public function test_biaya_cod_2_persen_minimum_2000(): void
    {
        $s = new OngkirService;

        $this->assertSame(0, $s->biayaCod(0));
        $this->assertSame(2000, $s->biayaCod(50000));    // 2% = 1.000 -> minimum 2.000
        $this->assertSame(2000, $s->biayaCod(100000));   // 2% = 2.000
        $this->assertSame(4000, $s->biayaCod(200000));
        $this->assertSame(3001, $s->biayaCod(150001));   // dibulatkan ke atas
    }
}
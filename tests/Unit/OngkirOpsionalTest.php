<?php

namespace Tests\Unit;

use App\Services\OngkirService;
use PHPUnit\Framework\TestCase;

class OngkirOpsionalTest extends TestCase
{
    // ---- O1: berat volumetrik ----
    public function test_berat_volumetrik_dihitung_dari_dimensi_dibagi_6000(): void
    {
        $s = new OngkirService;

        $this->assertSame(10.0, $s->beratVolumetrik(50, 40, 30));
        $this->assertSame(1.0, $s->beratVolumetrik(30, 20, 10));
        $this->assertSame(0.17, $s->beratVolumetrik(10, 10, 10));
    }

    public function test_berat_volumetrik_null_bila_dimensi_tidak_lengkap(): void
    {
        $s = new OngkirService;

        $this->assertNull($s->beratVolumetrik(null, 40, 30));
        $this->assertNull($s->beratVolumetrik(50, null, 30));
        $this->assertNull($s->beratVolumetrik(50, 40, null));
    }

    public function test_berat_tagih_memakai_volumetrik_bila_lebih_besar(): void
    {
        $s = new OngkirService;

        $this->assertSame(10, $s->beratTagih(2, 10.0));       // 50x40x30, aktual 2 kg
        $this->assertSame(5, $s->beratTagih(5, 0.17));        // 10x10x10, aktual 5 kg tetap 5
        $this->assertSame(11, $s->beratTagih(2, 10.01));      // dibulatkan ke atas
        $this->assertSame(2, $s->beratTagih(1.2));            // tanpa dimensi, perilaku lama
    }

    public function test_dasar_berat(): void
    {
        $s = new OngkirService;

        $this->assertSame('volumetrik', $s->dasarBerat(2, 10.0));
        $this->assertSame('aktual', $s->dasarBerat(5, 0.17));
        $this->assertSame('aktual', $s->dasarBerat(5, null));
        $this->assertSame('aktual', $s->dasarBerat(10, 10.0));
    }

    // ---- O2: asuransi ----
    public function test_biaya_asuransi_setengah_persen_dibulatkan_ke_atas(): void
    {
        $s = new OngkirService;

        $this->assertSame(0, $s->biayaAsuransi(0));
        $this->assertSame(5000, $s->biayaAsuransi(1000000));
        $this->assertSame(2500, $s->biayaAsuransi(500000));
        $this->assertSame(1, $s->biayaAsuransi(1));           // 0,005 dibulatkan ke atas
        $this->assertSame(501, $s->biayaAsuransi(100001));    // 500,005 dibulatkan ke atas
    }
}

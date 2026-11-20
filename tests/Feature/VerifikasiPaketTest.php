<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\User;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

// Verifikasi paket data awal yang beratnya kosong: zona, berat tagih, dan ongkir dihitung
class VerifikasiPaketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);      // Zona 1 Rp8.000, Zona 2 Rp12.000, Zona 3 Rp20.000
        config(['pusat_wilayah.url' => 'http://pusat.test', 'pusat_wilayah.api_key' => 'kunci-uji']);
    }

    private function paketTanpaBerat(array $lain = []): Paket
    {
        return Paket::factory()->create($lain + [
            'zona' => 1, 'zona_manual' => false, 'tarif_per_kg_saat_input' => 8000, 'layanan' => 'reguler',
            'berat_aktual' => null, 'berat_tagih' => null, 'ongkir' => null, 'perlu_verifikasi' => true,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_zona_dihitung_ulang_dari_pusat_wilayah_dan_tarif_zona_baru_dipakai(): void
    {
        Http::fake(['*' => Http::response(['zona' => 3], 200)]);
        $paket = $this->paketTanpaBerat();

        $this->actingAs($this->admin())->put("/paket/{$paket->id}/berat", ['berat_aktual' => '1,2'])
            ->assertRedirect(route('paket.show', $paket))
            ->assertSessionHas('sukses');

        $p = $paket->fresh();
        $this->assertSame(3, (int) $p->zona);
        $this->assertFalse($p->zona_manual);
        $this->assertSame(2, (int) $p->berat_tagih);              // 1,2 kg dibulatkan ke atas
        $this->assertSame(20000, (int) $p->tarif_per_kg_saat_input);
        $this->assertSame(40000, (int) $p->ongkir);               // 2 x 20.000
        $this->assertFalse($p->perlu_verifikasi);
    }

    public function test_zona_sama_memakai_tarif_saat_paket_dicatat_walau_tarif_sudah_berubah(): void
    {
        Http::fake(['*' => Http::response(['zona' => 1], 200)]);
        \App\Models\TarifZona::where('zona', 1)->update(['tarif_per_kg' => 9000]);   // Manajer menaikkan tarif
        $paket = $this->paketTanpaBerat();                                              // dicatat saat tarif 8.000

        $this->actingAs($this->admin())->put("/paket/{$paket->id}/berat", ['berat_aktual' => '3']);

        $this->assertSame(24000, (int) $paket->fresh()->ongkir);  // 3 x 8.000
    }

    public function test_layanan_express_menambah_50_persen(): void
    {
        Http::fake(['*' => Http::response(['zona' => 1], 200)]);
        $paket = $this->paketTanpaBerat(['layanan' => 'express']);

        $this->actingAs($this->admin())->put("/paket/{$paket->id}/berat", ['berat_aktual' => '0,4']);

        $p = $paket->fresh();
        $this->assertSame(1, (int) $p->berat_tagih);               // minimum 1 kg
        $this->assertSame(12000, (int) $p->ongkir);                // 8.000 x 1,5
    }

    public function test_pusat_wilayah_mati_memakai_zona_manual_pilihan_admin(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $paket = $this->paketTanpaBerat();

        $this->actingAs($this->admin())->put("/paket/{$paket->id}/berat", ['berat_aktual' => '2', 'zona_manual' => '2']);

        $p = $paket->fresh();
        $this->assertSame(2, (int) $p->zona);
        $this->assertTrue($p->zona_manual);                        // ditandai zona manual
        $this->assertSame(24000, (int) $p->ongkir);                // 2 x 12.000 (tarif zona 2 saat ini)
        $this->assertFalse($p->perlu_verifikasi);
    }

    public function test_pusat_wilayah_mati_tanpa_pilihan_mempertahankan_zona_tersimpan(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $paket = $this->paketTanpaBerat(['zona' => 1, 'zona_manual' => true]);

        $this->actingAs($this->admin())->put("/paket/{$paket->id}/berat", ['berat_aktual' => '2']);

        $p = $paket->fresh();
        $this->assertSame(1, (int) $p->zona);
        $this->assertTrue($p->zona_manual);
        $this->assertSame(16000, (int) $p->ongkir);
    }

    public function test_paket_yang_sudah_diverifikasi_ditolak_dan_berat_tidak_valid_ditolak(): void
    {
        Http::fake(['*' => Http::response(['zona' => 1], 200)]);
        $paket = $this->paketTanpaBerat();
        $admin = $this->admin();

        $this->actingAs($admin)->put("/paket/{$paket->id}/berat", ['berat_aktual' => '0'])->assertSessionHasErrors('berat_aktual');
        $this->actingAs($admin)->put("/paket/{$paket->id}/berat", ['berat_aktual' => 'abc'])->assertSessionHasErrors('berat_aktual');

        $this->actingAs($admin)->put("/paket/{$paket->id}/berat", ['berat_aktual' => '2'])->assertSessionHas('sukses');
        $this->actingAs($admin)->put("/paket/{$paket->id}/berat", ['berat_aktual' => '5'])->assertSessionHas('galat');

        $this->assertSame(16000, (int) $paket->fresh()->ongkir);   // tidak berubah oleh percobaan kedua
    }

    public function test_tombol_verifikasi_tampil_di_daftar_dan_halaman_form_dapat_dibuka(): void
    {
        $paket = $this->paketTanpaBerat();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/paket')->assertOk()->assertSee('Verifikasi');
        $this->actingAs($admin)->get("/paket/{$paket->id}/berat")->assertOk()->assertSee('Verifikasi Paket');
    }
}

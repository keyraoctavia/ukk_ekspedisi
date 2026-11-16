<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\User;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetoranCodTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
    }

    private function paketCod(array $ubah = []): Paket
    {
        $kurir = Kurir::factory()->create();

        return Paket::factory()->create(array_merge(
            ['status' => 'terkirim', 'kurir_id' => $kurir->id, 'cod' => true, 'nilai_cod' => 150000, 'biaya_cod' => 3000], $ubah));
    }

    public function test_setoran_dicatat_status_tidak_berubah_dan_tidak_bisa_dua_kali(): void
    {
        $admin = User::factory()->admin()->create();
        $p = $this->paketCod();

        $this->actingAs($admin)->post("/cod/{$p->id}/setor")->assertRedirect(route('cod.index'));

        $p->refresh();
        $this->assertNotNull($p->disetor_pada);
        $this->assertSame($admin->id, $p->disetor_oleh);
        $this->assertSame('terkirim', $p->status->value);          // status tidak berubah
        $this->assertSame(150000, (int) $p->nilai_cod);            // jumlah utuh, tanpa potongan biaya COD

        $this->actingAs($admin)->post("/cod/{$p->id}/setor")->assertSessionHas('kode_galat', 'SUDAH_DISETOR');
    }

    public function test_setoran_ditolak_untuk_paket_bukan_cod_atau_belum_terkirim(): void
    {
        $admin = User::factory()->admin()->create();
        $bukanCod = $this->paketCod(['cod' => false, 'nilai_cod' => 0, 'biaya_cod' => 0]);
        $belum = $this->paketCod(['status' => 'dikirim']);

        $this->actingAs($admin)->post("/cod/{$bukanCod->id}/setor")->assertSessionHas('kode_galat', 'BUKAN_COD');
        $this->actingAs($admin)->post("/cod/{$belum->id}/setor")->assertSessionHas('kode_galat', 'BUKAN_COD');
        $this->assertNull($belum->fresh()->disetor_pada);
    }

    public function test_hanya_admin_yang_boleh_mencatat_setoran(): void
    {
        $p = $this->paketCod();

        $this->actingAs(User::factory()->manajer()->create())->post("/cod/{$p->id}/setor")->assertForbidden();
        $this->actingAs(User::factory()->manajer()->create())->get('/cod')->assertForbidden();
        $this->assertNull($p->fresh()->disetor_pada);
    }
}
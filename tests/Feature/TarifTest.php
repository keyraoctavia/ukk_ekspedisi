<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\TarifZona;
use App\Models\User;
use App\Models\TarifRiwayat;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarifTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
    }

    public function test_manajer_mengubah_tarif_dan_paket_lama_tidak_berubah(): void
    {
        $manajer = User::factory()->manajer()->create();
        $lama = Paket::factory()->create(['zona' => 2, 'tarif_per_kg_saat_input' => 12000, 'ongkir' => 24000]);

        $this->actingAs($manajer)->put('/tarif/2', ['tarif_per_kg' => 15000])->assertRedirect(route('tarif.index'));

        $t = TarifZona::find(2);
        $this->assertSame(15000, (int) $t->tarif_per_kg);
        $this->assertSame($manajer->id, $t->diubah_oleh);
        $this->assertSame(24000, (int) $lama->fresh()->ongkir);               // paket lama tetap
        $this->assertSame(12000, (int) $lama->fresh()->tarif_per_kg_saat_input);
    }

    public function test_admin_hanya_boleh_melihat_tarif(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/tarif')->assertOk();
        $this->actingAs($admin)->put('/tarif/2', ['tarif_per_kg' => 99999])->assertForbidden();
        $this->assertSame(12000, (int) TarifZona::find(2)->tarif_per_kg);
    }

    public function test_tarif_tidak_valid_ditolak(): void
    {
        $manajer = User::factory()->manajer()->create();

        $this->actingAs($manajer)->put('/tarif/1', ['tarif_per_kg' => 0])->assertSessionHasErrors('tarif_per_kg');
        $this->actingAs($manajer)->put('/tarif/1', ['tarif_per_kg' => 'abc'])->assertSessionHasErrors('tarif_per_kg');
        $this->assertSame(8000, (int) TarifZona::find(1)->tarif_per_kg);
    }

    public function test_perubahan_tarif_tercatat_di_riwayat(): void
    {
    $manajer = User::factory()->manajer()->create();

    $this->actingAs($manajer)->put('/tarif/1', ['tarif_per_kg' => 9000]);
    $this->actingAs($manajer)->put('/tarif/1', ['tarif_per_kg' => 9000]);   // sama: tidak dicatat

    $this->assertSame(1, TarifRiwayat::count());
    $r = TarifRiwayat::first();
    $this->assertSame([1, 8000, 9000, $manajer->id],
        [$r->zona, $r->tarif_lama, $r->tarif_baru, $r->diubah_oleh]);
    }
}

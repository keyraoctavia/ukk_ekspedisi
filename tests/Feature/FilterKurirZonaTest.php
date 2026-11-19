<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\User;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterKurirZonaTest extends TestCase
{
    use RefreshDatabase;

    public function test_filter_zona_menampilkan_kurir_yang_membawa_zona_itu_atau_masih_kosong(): void
    {
        $this->seed(TarifZonaSeeder::class);
        $admin = User::factory()->admin()->create();

        $zona1 = Kurir::factory()->create();   // membawa paket Zona 1
        $zona2 = Kurir::factory()->create();   // membawa paket Zona 2
        $kosong = Kurir::factory()->create();  // belum membawa paket

        Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $zona1->id, 'zona' => 1]);
        Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $zona2->id, 'zona' => 2]);
        $paket = Paket::factory()->create(['status' => 'transit', 'zona' => 1]);

        $this->actingAs($admin)->get("/paket/{$paket->id}/penugasan?zona=1")
            ->assertOk()
            ->assertSee($zona1->kode)
            ->assertSee($kosong->kode)
            ->assertDontSee($zona2->kode);

        // Tanpa filter: semua kurir aktif tetap tampil
        $this->actingAs($admin)->get("/paket/{$paket->id}/penugasan")
            ->assertOk()
            ->assertSee($zona1->kode)
            ->assertSee($zona2->kode)
            ->assertSee($kosong->kode);
    }
}

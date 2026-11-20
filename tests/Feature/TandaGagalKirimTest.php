<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\User;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Tanda "Pernah gagal N kali kirim" di Admin (web) dan Kurir (API/APK)
class TandaGagalKirimTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
    }

    public function test_admin_melihat_tanda_di_daftar_dan_detail_paket_yang_dikirim_ulang(): void
    {
        $kurir = Kurir::factory()->create();
        $paket = Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $kurir->id, 'jumlah_gagal_kirim' => 1, 'zona' => 1]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/paket')->assertOk()->assertSee('Pernah gagal 1x kirim');
        $this->actingAs($admin)->get("/paket/{$paket->id}")->assertOk()->assertSee('Pernah gagal 1x kirim');
    }

    public function test_paket_yang_belum_pernah_gagal_tidak_diberi_tanda(): void
    {
        Paket::factory()->create(['status' => 'transit', 'jumlah_gagal_kirim' => 0, 'zona' => 1]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/paket')->assertOk()->assertDontSee('Pernah gagal');
    }

    public function test_halaman_penugasan_menampilkan_tanda_pada_paket_gagal_kirim(): void
    {
        $kurir = Kurir::factory()->create();
        $paket = Paket::factory()->create(['status' => 'gagal_kirim', 'kurir_id' => $kurir->id, 'jumlah_gagal_kirim' => 1, 'zona' => 1]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/penugasan')->assertOk()->assertSee('Pernah gagal 1x kirim');
        $this->actingAs($admin)->get("/paket/{$paket->id}/penugasan")->assertOk()
            ->assertSee('Pernah gagal 1x kirim')->assertSee('Bila gagal sekali lagi');
    }

    public function test_api_kurir_mengirim_jumlah_gagal_kirim_untuk_tanda_di_apk(): void
    {
        $kurir = Kurir::factory()->create();
        Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $kurir->id, 'jumlah_gagal_kirim' => 1, 'zona' => 1]);
        Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $kurir->id, 'jumlah_gagal_kirim' => 0, 'zona' => 1]);
        Sanctum::actingAs($kurir->user);

        $data = collect($this->getJson('/api/v1/paket')->assertOk()->json('data'));

        $this->assertEqualsCanonicalizing([0, 1], $data->pluck('jumlah_gagal_kirim')->all());
    }
}

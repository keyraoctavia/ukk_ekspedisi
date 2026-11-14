<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\KurirService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KurirTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menambah_kurir_dengan_kode_otomatis(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/kurir', ['nama' => 'asep rahmat', 'telepon' => '+6281234567890'])
            ->assertRedirect(route('kurir.index'));
        $this->actingAs($admin)->post('/kurir', ['nama' => 'rudi hartono', 'telepon' => '081234567891']);

        $this->assertDatabaseHas('kurir', ['kode' => 'KUR-01', 'telepon' => '081234567890']);
        $this->assertDatabaseHas('kurir', ['kode' => 'KUR-02']);
        $this->assertDatabaseHas('users', ['username' => 'KUR-01', 'nama' => 'Asep Rahmat', 'peran' => 'kurir']);
    }

    public function test_telepon_kurir_berisi_huruf_ditolak(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/kurir', ['nama' => 'Asep', 'telepon' => '0812abc4567'])
            ->assertSessionHasErrors('telepon');

        $this->assertDatabaseCount('kurir', 0);
    }

    public function test_buat_akun_wajib_ganti_password_dan_tidak_bisa_dua_kali(): void
    {
        $admin = User::factory()->admin()->create();
        $kurir = app(KurirService::class)->buat(['nama' => 'Asep', 'telepon' => '081234567890']);

        $this->actingAs($admin)->post("/kurir/{$kurir->id}/akun", ['password_sementara' => 'Sementara1'])
            ->assertRedirect(route('kurir.index'));

        $user = $kurir->user()->first();
        $this->assertTrue(Hash::check('Sementara1', $user->password_hash));
        $this->assertTrue($user->wajib_ganti_password);

        $this->actingAs($admin)->from('/kurir')
            ->post("/kurir/{$kurir->id}/akun", ['password_sementara' => 'Lainnya123'])
            ->assertSessionHas('kode_galat', 'AKUN_SUDAH_ADA');
    }

    public function test_password_sementara_minimal_8_karakter(): void
    {
        $admin = User::factory()->admin()->create();
        $kurir = app(KurirService::class)->buat(['nama' => 'Asep', 'telepon' => '081234567890']);

        $this->actingAs($admin)->post("/kurir/{$kurir->id}/akun", ['password_sementara' => 'abc'])
            ->assertSessionHasErrors('password_sementara');
    }

    public function test_nonaktifkan_kurir_tanpa_paket_berhasil(): void
    {
        $admin = User::factory()->admin()->create();
        $kurir = app(KurirService::class)->buat(['nama' => 'Asep', 'telepon' => '081234567890']);

        $this->actingAs($admin)->post("/kurir/{$kurir->id}/nonaktifkan")->assertRedirect(route('kurir.index'));

        $this->assertFalse((bool) $kurir->user()->first()->aktif);
    }

    public function test_manajer_hanya_boleh_melihat_kurir(): void
    {
        $manajer = User::factory()->manajer()->create();

        $this->actingAs($manajer)->get('/kurir')->assertOk();
        $this->actingAs($manajer)->get('/kurir/create')->assertForbidden();
        $this->actingAs($manajer)->post('/kurir', ['nama' => 'X', 'telepon' => '081234567890'])->assertForbidden();
    }
}
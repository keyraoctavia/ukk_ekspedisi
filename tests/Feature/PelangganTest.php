<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PelangganTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menambah_pelanggan_dan_data_dirapikan(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/pelanggan', ['nama' => 'toko maju  jaya', 'telepon' => '+6281234567890'])
            ->assertRedirect(route('pelanggan.index'));

        $this->assertDatabaseHas('pelanggan', ['nama' => 'Toko Maju Jaya', 'telepon' => '081234567890']);
    }

    public function test_telepon_berisi_huruf_ditolak(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/pelanggan', ['nama' => 'Toko A', 'telepon' => '0812abc4567'])
            ->assertSessionHasErrors('telepon');

        $this->assertDatabaseCount('pelanggan', 0);
    }

    public function test_manajer_hanya_boleh_melihat(): void
    {
        $manajer = User::factory()->manajer()->create();

        $this->actingAs($manajer)->get('/pelanggan')->assertOk();
        $this->actingAs($manajer)->get('/pelanggan/create')->assertForbidden();
        $this->actingAs($manajer)->post('/pelanggan', ['nama' => 'X', 'telepon' => '081234567890'])->assertForbidden();
    }
}
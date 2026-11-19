<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PelangganCepatTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menambah_pelanggan_lewat_json_dan_data_dirapikan(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/pelanggan/cepat', ['nama' => 'toko baru  sejahtera', 'telepon' => '+6281234567890'])
            ->assertCreated()
            ->assertJson(['nama' => 'Toko Baru Sejahtera', 'telepon' => '081234567890']);

        $this->assertDatabaseHas('pelanggan', ['nama' => 'Toko Baru Sejahtera', 'telepon' => '081234567890']);
    }

    public function test_telepon_tidak_valid_ditolak_dengan_pesan(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/pelanggan/cepat', ['nama' => 'Toko A', 'telepon' => '0812abc4567'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('telepon');

        $this->assertDatabaseCount('pelanggan', 0);
    }

    public function test_manajer_tidak_boleh_menambah_pelanggan(): void
    {
        $this->actingAs(User::factory()->manajer()->create())
            ->postJson('/pelanggan/cepat', ['nama' => 'Toko A', 'telepon' => '081234567890'])
            ->assertForbidden();
    }
}

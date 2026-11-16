<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\User;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
    }

    public function test_cek_resi_menyamarkan_telepon_dan_menyembunyikan_data_sensitif(): void
    {
        $pengirim = Pelanggan::factory()->create(['nama' => 'Toko Rahasia Jaya']);
        $kurir = Kurir::factory()->create();
        $kurir->user->update(['nama' => 'Petugas Rahasia']);
        $admin = User::factory()->admin()->create(['nama' => 'Admin Rahasia']);

        $p = Paket::factory()->create([
            'no_resi' => 'PKE-261114-0001', 'pengirim_id' => $pengirim->id,
            'penerima_telepon' => '081278912345', 'penerima_alamat' => 'Jl. Alamat Rahasia 99',
            'cod' => true, 'nilai_cod' => 123457, 'biaya_cod' => 2469,
            'status' => 'dikirim', 'kurir_id' => $kurir->id,
        ]);
        $p->riwayat()->create([
            'status_lama' => 'transit', 'status_baru' => 'dikirim', 'pelaku_id' => $admin->id,
            'pelaku_peran' => 'admin', 'catatan' => 'Dalam perjalanan', 'waktu' => now(),
        ]);

        $res = $this->get('/cek-resi?resi=PKE-261114-0001')->assertOk();

        $res->assertSee('0812789****');
        $res->assertSee('Dalam perjalanan');
        $res->assertDontSee('081278912345');
        $res->assertDontSee('Alamat Rahasia');
        $res->assertDontSee('123457');
        $res->assertDontSee('Toko Rahasia Jaya');
        $res->assertDontSee('Petugas Rahasia');
        $res->assertDontSee('Admin Rahasia');
    }

    public function test_halaman_dapat_dibuka_tanpa_login(): void
    {
        $this->get('/cek-resi')->assertOk();
    }

    public function test_pesan_untuk_resi_kosong_salah_format_dan_tidak_ditemukan(): void
    {
        $this->get('/cek-resi?resi=')->assertSee('Nomor resi wajib diisi.');
        $this->get('/cek-resi?resi=ABC')->assertSee('Format nomor resi tidak sesuai');
        $this->get('/cek-resi?resi=PKE-261114-9999')->assertSee('Nomor resi tidak ditemukan.');
    }
}

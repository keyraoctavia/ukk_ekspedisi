<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\User;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiKurirTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
    }

    private function kurirLogin(): Kurir
    {
        $kurir = Kurir::factory()->create();
        Sanctum::actingAs($kurir->user);

        return $kurir;
    }

    public function test_login_berhasil_dengan_kode_huruf_kecil(): void
    {
        $kurir = Kurir::factory()->create();

        $this->postJson('/api/v1/login', ['kode' => strtolower($kurir->kode), 'password' => 'Sementara1'])
            ->assertOk()
            ->assertJsonStructure(['token', 'wajib_ganti_password', 'kurir' => ['kode', 'nama']])
            ->assertJsonPath('wajib_ganti_password', false);
    }

    public function test_login_salah_dan_akun_nonaktif_ditolak(): void
    {
        $kurir = Kurir::factory()->create();

        $this->postJson('/api/v1/login', ['kode' => $kurir->kode, 'password' => 'salah'])
            ->assertUnauthorized()->assertJsonPath('kode', 'KREDENSIAL_SALAH');

        $kurir->user->update(['aktif' => false]);
        $this->postJson('/api/v1/login', ['kode' => $kurir->kode, 'password' => 'Sementara1'])
            ->assertForbidden()->assertJsonPath('kode', 'AKUN_NONAKTIF');
    }

    public function test_wajib_ganti_password_memblokir_endpoint_lain_sampai_diganti(): void
    {
        $kurir = Kurir::factory()->create();
        $kurir->user->update(['wajib_ganti_password' => true]);
        Sanctum::actingAs($kurir->user);

        $this->getJson('/api/v1/paket')->assertForbidden()->assertJsonPath('kode', 'WAJIB_GANTI_PASSWORD');
        $this->getJson('/api/v1/cod')->assertForbidden()->assertJsonPath('kode', 'WAJIB_GANTI_PASSWORD');
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('wajib_ganti_password', true);

        $this->postJson('/api/v1/password', [
            'password_lama' => 'Sementara1', 'password_baru' => 'PasswordBaru1', 'password_baru_confirmation' => 'PasswordBaru1',
        ])->assertOk();

        $this->getJson('/api/v1/paket')->assertOk();
    }

    public function test_validasi_ganti_password(): void
    {
        $this->kurirLogin();

        $this->postJson('/api/v1/password', ['password_lama' => 'salah', 'password_baru' => 'PasswordBaru1', 'password_baru_confirmation' => 'PasswordBaru1'])
            ->assertStatus(422)->assertJsonValidationErrors('password_lama');
        $this->postJson('/api/v1/password', ['password_lama' => 'Sementara1', 'password_baru' => 'abc', 'password_baru_confirmation' => 'abc'])
            ->assertStatus(422)->assertJsonValidationErrors('password_baru');
        $this->postJson('/api/v1/password', ['password_lama' => 'Sementara1', 'password_baru' => 'Sementara1', 'password_baru_confirmation' => 'Sementara1'])
            ->assertStatus(422)->assertJsonValidationErrors('password_baru');
    }

    public function test_daftar_hanya_paket_dikirim_milik_kurir_sendiri(): void
    {
        $saya = $this->kurirLogin();
        $lain = Kurir::factory()->create();

        $milik = Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $saya->id]);
        Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $lain->id]);
        Paket::factory()->create(['status' => 'transit']);
        Paket::factory()->create(['status' => 'terkirim', 'kurir_id' => $saya->id]);

        $this->getJson('/api/v1/paket')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $milik->id);
    }

    public function test_kurir_menandai_terkirim_dan_riwayat_mencatat_pelaku_kurir(): void
    {
        $saya = $this->kurirLogin();
        $p = Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $saya->id]);

        $this->postJson("/api/v1/paket/{$p->id}/terkirim", ['catatan' => 'Diterima satpam'])
            ->assertOk()->assertJsonPath('data.status', 'terkirim');

        $r = $p->riwayat()->get()->last();
        $this->assertSame('kurir', $r->pelaku_peran);
        $this->assertSame($saya->user_id, $r->pelaku_id);
        $this->assertSame('Diterima satpam', $r->catatan);
    }

    public function test_gagal_kirim_wajib_catatan_dan_menambah_hitungan(): void
    {
        $saya = $this->kurirLogin();
        $p = Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $saya->id]);

        $this->postJson("/api/v1/paket/{$p->id}/gagal-kirim", [])->assertStatus(422)->assertJsonValidationErrors('catatan');
        $this->assertSame('dikirim', $p->fresh()->status->value);

        $this->postJson("/api/v1/paket/{$p->id}/gagal-kirim", ['catatan' => 'Penerima tidak di tempat'])->assertOk();

        $p->refresh();
        $this->assertSame('gagal_kirim', $p->status->value);
        $this->assertSame(1, $p->jumlah_gagal_kirim);
    }

    public function test_paket_kurir_lain_tidak_bisa_dibuka_atau_diubah(): void
    {
        $this->kurirLogin();
        $lain = Kurir::factory()->create();
        $p = Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $lain->id]);

        $this->getJson("/api/v1/paket/{$p->id}")->assertForbidden();
        $this->postJson("/api/v1/paket/{$p->id}/terkirim")->assertForbidden();
        $this->postJson("/api/v1/paket/{$p->id}/gagal-kirim", ['catatan' => 'x'])->assertForbidden();
        $this->assertSame('dikirim', $p->fresh()->status->value);
    }

    public function test_paket_yang_bukan_dikirim_tidak_bisa_dilaporkan(): void
    {
        $saya = $this->kurirLogin();
        $p = Paket::factory()->create(['status' => 'terkirim', 'kurir_id' => $saya->id]);

        $this->postJson("/api/v1/paket/{$p->id}/terkirim")->assertStatus(422)->assertJsonPath('kode', 'TRANSISI_DITOLAK');
    }

    public function test_peran_lain_dan_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/v1/paket')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/v1/paket')->assertForbidden();
    }

    public function test_cod_menampilkan_total_belum_disetor(): void
    {
        $saya = $this->kurirLogin();

        Paket::factory()->create(['status' => 'terkirim', 'kurir_id' => $saya->id, 'cod' => true, 'nilai_cod' => 100000, 'biaya_cod' => 2000]);
        Paket::factory()->create(['status' => 'terkirim', 'kurir_id' => $saya->id, 'cod' => true, 'nilai_cod' => 50000, 'biaya_cod' => 2000, 'disetor_pada' => now()]);
        Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $saya->id, 'cod' => true, 'nilai_cod' => 70000, 'biaya_cod' => 2000]);
        Paket::factory()->create(['status' => 'terkirim', 'kurir_id' => $saya->id]);   // bukan COD

        $this->getJson('/api/v1/cod')->assertOk()
            ->assertJsonPath('total_belum_disetor', 100000)
            ->assertJsonCount(2, 'paket');
    }
}
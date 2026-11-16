<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\User;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusPenugasanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_mengubah_ke_transit_dan_riwayat_tercatat(): void
    {
        $p = Paket::factory()->create();

        $this->actingAs($this->admin)->post("/paket/{$p->id}/transit", ['catatan' => 'Tiba di hub'])
            ->assertRedirect(route('paket.show', $p));

        $this->assertSame('transit', $p->fresh()->status->value);
        $r = $p->riwayat()->get()->last();
        $this->assertSame('diterima', $r->status_lama->value);
        $this->assertSame('transit', $r->status_baru->value);
        $this->assertSame($this->admin->id, $r->pelaku_id);
        $this->assertSame('admin', $r->pelaku_peran);
        $this->assertSame('Tiba di hub', $r->catatan);
    }

    public function test_loncat_status_ditolak(): void
    {
        $kurir = Kurir::factory()->create();
        $p = Paket::factory()->create();   // masih Diterima

        $this->actingAs($this->admin)->post("/paket/{$p->id}/penugasan", ['kurir_id' => $kurir->id])
            ->assertSessionHas('kode_galat', 'TRANSISI_DITOLAK');

        $this->assertSame('diterima', $p->fresh()->status->value);
        $this->assertNull($p->fresh()->kurir_id);
    }

    public function test_mundur_status_ditolak(): void
    {
        $p = Paket::factory()->create(['status' => 'transit']);

        $this->actingAs($this->admin)->post("/paket/{$p->id}/transit")
            ->assertSessionHas('kode_galat', 'TRANSISI_DITOLAK');
    }

    public function test_penugasan_berhasil_mengubah_status_dan_mencatat_riwayat(): void
    {
        $kurir = Kurir::factory()->create();
        $p = Paket::factory()->create(['status' => 'transit']);

        $this->actingAs($this->admin)->post("/paket/{$p->id}/penugasan", ['kurir_id' => $kurir->id, 'catatan' => 'Prioritas'])
            ->assertRedirect(route('paket.show', $p));

        $p->refresh();
        $this->assertSame('dikirim', $p->status->value);
        $this->assertSame($kurir->id, $p->kurir_id);
        $r = $p->riwayat()->get()->last();
        $this->assertSame('transit', $r->status_lama->value);
        $this->assertSame('dikirim', $r->status_baru->value);
        $this->assertSame('Prioritas', $r->catatan);
        $this->assertStringNotContainsString($kurir->kode, (string) $r->catatan);
    }

    public function test_batas_20_paket_dikirim_per_kurir(): void
    {
        $kurir = Kurir::factory()->create();
        Paket::factory()->count(20)->create(['status' => 'dikirim', 'kurir_id' => $kurir->id]);
        $p = Paket::factory()->create(['status' => 'transit']);

        $this->actingAs($this->admin)->post("/paket/{$p->id}/penugasan", ['kurir_id' => $kurir->id])
            ->assertSessionHas('kode_galat', 'BATAS_MUATAN');

        $this->assertSame('transit', $p->fresh()->status->value);
        $this->assertSame(20, $kurir->jumlahPaketDikirim());
    }

    public function test_kurir_nonaktif_tidak_bisa_ditugaskan_termasuk_kirim_ulang(): void
    {
        $kurir = Kurir::factory()->create();
        $kurir->user->update(['aktif' => false]);

        $baru = Paket::factory()->create(['status' => 'transit']);
        $this->actingAs($this->admin)->post("/paket/{$baru->id}/penugasan", ['kurir_id' => $kurir->id])
            ->assertSessionHas('kode_galat', 'KURIR_NONAKTIF');

        $gagal = Paket::factory()->create(['status' => 'gagal_kirim', 'jumlah_gagal_kirim' => 1, 'kurir_id' => $kurir->id]);
        $this->actingAs($this->admin)->post("/paket/{$gagal->id}/penugasan", ['kurir_id' => $kurir->id])
            ->assertSessionHas('kode_galat', 'KURIR_NONAKTIF');
    }

    public function test_kirim_ulang_setelah_gagal_pertama_boleh_ke_kurir_lain(): void
    {
        $lama = Kurir::factory()->create();
        $baru = Kurir::factory()->create();
        $p = Paket::factory()->create(['status' => 'gagal_kirim', 'jumlah_gagal_kirim' => 1, 'kurir_id' => $lama->id]);

        $this->actingAs($this->admin)->post("/paket/{$p->id}/penugasan", ['kurir_id' => $baru->id])
            ->assertRedirect();

        $p->refresh();
        $this->assertSame('dikirim', $p->status->value);
        $this->assertSame($baru->id, $p->kurir_id);
        $this->assertSame(1, $p->jumlah_gagal_kirim);
    }

    public function test_setelah_gagal_kedua_kirim_ulang_ditolak_dan_hanya_retur(): void
    {
        $kurir = Kurir::factory()->create();
        $p = Paket::factory()->create(['status' => 'gagal_kirim', 'jumlah_gagal_kirim' => 2, 'kurir_id' => $kurir->id]);

        $this->actingAs($this->admin)->post("/paket/{$p->id}/penugasan", ['kurir_id' => $kurir->id])
            ->assertSessionHas('kode_galat', 'GAGAL_2X');
        $this->assertSame('gagal_kirim', $p->fresh()->status->value);

        $this->actingAs($this->admin)->post("/paket/{$p->id}/retur", ['catatan' => 'Dikembalikan ke pengirim'])
            ->assertRedirect(route('paket.show', $p));
        $this->assertSame('retur', $p->fresh()->status->value);
    }

    public function test_retur_sebelum_gagal_kedua_ditolak(): void
    {
        $kurir = Kurir::factory()->create();
        $p = Paket::factory()->create(['status' => 'gagal_kirim', 'jumlah_gagal_kirim' => 1, 'kurir_id' => $kurir->id]);

        $this->actingAs($this->admin)->post("/paket/{$p->id}/retur")
            ->assertSessionHas('kode_galat', 'TRANSISI_DITOLAK');
        $this->assertSame('gagal_kirim', $p->fresh()->status->value);
    }

    public function test_status_final_tidak_bisa_diubah(): void
    {
        $kurir = Kurir::factory()->create();
        $terkirim = Paket::factory()->create(['status' => 'terkirim', 'kurir_id' => $kurir->id]);
        $retur = Paket::factory()->create(['status' => 'retur', 'jumlah_gagal_kirim' => 2, 'kurir_id' => $kurir->id]);

        foreach ([$terkirim, $retur] as $p) {
            $this->actingAs($this->admin)->post("/paket/{$p->id}/transit")->assertSessionHas('kode_galat', 'TRANSISI_DITOLAK');
            $this->actingAs($this->admin)->post("/paket/{$p->id}/penugasan", ['kurir_id' => $kurir->id])
                ->assertSessionHas('kode_galat', 'TRANSISI_DITOLAK');
        }
    }

    public function test_kurir_yang_membawa_paket_dikirim_tidak_bisa_dinonaktifkan(): void
    {
        $kurir = Kurir::factory()->create();
        Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $kurir->id]);

        $this->actingAs($this->admin)->post("/kurir/{$kurir->id}/nonaktifkan")
            ->assertSessionHas('kode_galat', 'KURIR_MASIH_MEMBAWA_PAKET');

        $this->assertTrue((bool) $kurir->user()->first()->aktif);
    }

    public function test_manajer_tidak_boleh_mengubah_status_atau_menugaskan(): void
    {
        $manajer = User::factory()->manajer()->create();
        $kurir = Kurir::factory()->create();
        $p = Paket::factory()->create(['status' => 'transit']);

        $this->actingAs($manajer)->get('/penugasan')->assertForbidden();
        $this->actingAs($manajer)->post("/paket/{$p->id}/transit")->assertForbidden();
        $this->actingAs($manajer)->post("/paket/{$p->id}/penugasan", ['kurir_id' => $kurir->id])->assertForbidden();
    }
}
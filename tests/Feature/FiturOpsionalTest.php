<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\User;
use App\Services\LaporanService;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FiturOpsionalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
    }

    private function paketTransit(int $hariLalu): Paket
    {
        $paket = Paket::factory()->create(['status' => 'transit']);
        $paket->riwayat()->create([
            'status_lama' => 'diterima', 'status_baru' => 'transit',
            'waktu' => now()->subDays($hariLalu),
        ]);

        return $paket;
    }

    // ---- O4 ----
    public function test_paket_transit_lebih_dari_3_hari_ditandai_tertahan(): void
    {
        $lama  = $this->paketTransit(4);
        $baru  = $this->paketTransit(2);
        $final = Paket::factory()->create(['status' => 'diterima']);

        $ids = Paket::tertahan()->pluck('id')->all();

        $this->assertContains($lama->id, $ids);
        $this->assertNotContains($baru->id, $ids);
        $this->assertNotContains($final->id, $ids);
        $this->assertTrue($lama->fresh()->sedangTertahan());
        $this->assertFalse($baru->fresh()->sedangTertahan());
        $this->assertSame(4, $lama->fresh()->lamaTransitHari());
    }

    public function test_paket_yang_sudah_keluar_dari_transit_tidak_tertahan(): void
    {
        $kurir = Kurir::factory()->create();
        $paket = $this->paketTransit(10);
        $paket->update(['status' => 'dikirim', 'kurir_id' => $kurir->id]);

        $this->assertFalse(Paket::tertahan()->whereKey($paket->id)->exists());
    }

    public function test_dashboard_admin_menampilkan_jumlah_tertahan(): void
    {
        $this->paketTransit(5);
        $this->paketTransit(1);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Tertahan di Transit');
    }

    // ---- O2 ----
    public function test_pendapatan_per_zona_ikut_menghitung_biaya_asuransi(): void
    {
        Paket::factory()->create([
            'tanggal_masuk' => '2026-11-10', 'zona' => 1, 'ongkir' => 8000, 'biaya_cod' => 0,
            'asuransi' => true, 'nilai_barang' => 1000000, 'biaya_asuransi' => 5000,
        ]);
        Paket::factory()->create([                       // tanpa asuransi
            'tanggal_masuk' => '2026-11-11', 'zona' => 1, 'ongkir' => 8000, 'biaya_cod' => 2000,
        ]);
        Paket::factory()->create([                       // di luar periode: tidak ikut
            'tanggal_masuk' => '2026-12-05', 'zona' => 1, 'ongkir' => 8000, 'biaya_asuransi' => 9999,
        ]);

        $z = app(LaporanService::class)
            ->pendapatanPerZona(\Carbon\Carbon::parse('2026-11-01'), \Carbon\Carbon::parse('2026-11-30'))
            ->keyBy('zona');

        $this->assertSame(16000, $z[1]['ongkir']);
        $this->assertSame(2000, $z[1]['biaya_cod']);
        $this->assertSame(5000, $z[1]['biaya_asuransi']);
        $this->assertSame(23000, $z[1]['total']);        // 16.000 + 2.000 + 5.000
        $this->assertSame(0, $z[2]['total']);
    }

    // ---- O3 ----
    public function test_performa_kurir_menghitung_persentase_terkirim_dan_gagal(): void
    {
        $kurir = Kurir::factory()->create();
        $kurirKosong = Kurir::factory()->create();

        foreach (['terkirim', 'terkirim', 'terkirim', 'gagal_kirim'] as $hasil) {
            $paket = Paket::factory()->create([
                'status' => $hasil, 'kurir_id' => $kurir->id,
                'jumlah_gagal_kirim' => $hasil === 'gagal_kirim' ? 1 : 0,
            ]);
            $paket->riwayat()->create([
                'status_lama' => 'dikirim', 'status_baru' => $hasil,
                'pelaku_id' => $kurir->user_id, 'pelaku_peran' => 'kurir',
                'waktu' => now(),
            ]);
        }

        $hasil = app(LaporanService::class)
            ->performaKurir(now()->startOfMonth(), now())
            ->keyBy('kode');

        $this->assertSame(3, $hasil[$kurir->kode]['terkirim']);
        $this->assertSame(1, $hasil[$kurir->kode]['gagal']);
        $this->assertSame(75.0, $hasil[$kurir->kode]['persen_terkirim']);
        $this->assertSame(25.0, $hasil[$kurir->kode]['persen_gagal']);

        // kurir tanpa percobaan tetap tampil, persen null (tidak bagi nol)
        $this->assertSame(0, $hasil[$kurirKosong->kode]['total']);
        $this->assertNull($hasil[$kurirKosong->kode]['persen_terkirim']);
    }

    public function test_halaman_performa_kurir_hanya_untuk_manajer(): void
    {
        $this->actingAs(User::factory()->manajer()->create())
            ->get('/laporan/performa-kurir')->assertOk()->assertSee('Performa Kurir');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/laporan/performa-kurir')->assertForbidden();
    }

    public function test_admin_melengkapi_berat_paket_perlu_verifikasi(): void
        {
    Http::fake();       // Pusat Wilayah tidak memberi zona, jadi zona tersimpan dipertahankan
    $paket = Paket::factory()->create([
        'zona' => 2, 'tarif_per_kg_saat_input' => 12000,
        'berat_aktual' => null, 'berat_tagih' => null, 'ongkir' => null, 'perlu_verifikasi' => true,
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->put("/paket/{$paket->id}/berat", ['berat_aktual' => '2,5'])
        ->assertRedirect(route('paket.show', $paket));

    $p = $paket->fresh();
    $this->assertSame(3, (int) $p->berat_tagih);       // 2,5 kg dibulatkan ke atas
    $this->assertSame(36000, (int) $p->ongkir);        // 3 x 12.000
    $this->assertFalse($p->perlu_verifikasi);
    }

    public function test_manajer_tidak_boleh_melengkapi_berat(): void
    {
    $paket = Paket::factory()->create(['perlu_verifikasi' => true, 'berat_aktual' => null, 'ongkir' => null]);

    $this->actingAs(User::factory()->manajer()->create())
        ->put("/paket/{$paket->id}/berat", ['berat_aktual' => '2'])
        ->assertForbidden();
    }
}
<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\User;
use App\Services\LaporanService;
use Carbon\Carbon;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
    }

    public function test_laporan_pengiriman_dan_pendapatan_menurut_tanggal_masuk(): void
    {
        $kurir = Kurir::factory()->create();

        // di dalam periode
        Paket::factory()->create(['tanggal_masuk' => '2026-11-10', 'zona' => 1, 'ongkir' => 8000, 'biaya_cod' => 0, 'status' => 'diterima']);
        Paket::factory()->create(['tanggal_masuk' => '2026-11-12', 'zona' => 2, 'ongkir' => 24000, 'biaya_cod' => 2000, 'cod' => true, 'nilai_cod' => 50000,
            'status' => 'terkirim', 'kurir_id' => $kurir->id]);
        Paket::factory()->create(['tanggal_masuk' => '2026-11-14', 'zona' => 2, 'ongkir' => 12000, 'status' => 'retur', 'jumlah_gagal_kirim' => 2, 'kurir_id' => $kurir->id]);
        // di luar periode: tidak boleh dihitung
        Paket::factory()->create(['tanggal_masuk' => '2026-10-31', 'zona' => 1, 'ongkir' => 99999]);

        $service = app(LaporanService::class);
        $mulai = Carbon::parse('2026-11-01');
        $akhir = Carbon::parse('2026-11-30');

        $p = $service->pengiriman($mulai, $akhir);
        $this->assertSame(1, $p['diterima']);
        $this->assertSame(1, $p['terkirim']);
        $this->assertSame(1, $p['retur']);
        $this->assertSame(0, $p['transit']);          // status tanpa paket tampil 0
        $this->assertSame(3, array_sum($p));

        $z = $service->pendapatanPerZona($mulai, $akhir)->keyBy('zona');
        $this->assertSame(8000, $z[1]['ongkir']);
        $this->assertSame(36000, $z[2]['ongkir']);     // 24000 + 12000, apa pun status akhirnya
        $this->assertSame(2000, $z[2]['biaya_cod']);
        $this->assertSame(0, $z[3]['jumlah']);         // zona kosong tetap tampil
    }

    public function test_pendapatan_laporan_tidak_berubah_saat_tarif_diubah(): void
    {
        Paket::factory()->create(['tanggal_masuk' => '2026-11-10', 'zona' => 2, 'ongkir' => 24000]);
        \App\Models\TarifZona::where('zona', 2)->update(['tarif_per_kg' => 99000]);

        $z = app(LaporanService::class)->pendapatanPerZona(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'))->keyBy('zona');

        $this->assertSame(24000, $z[2]['ongkir']);     // memakai angka saat transaksi, bukan tarif sekarang
    }

    public function test_daftar_gagal_kirim_memuat_catatan_terakhir(): void
    {
        $kurir = Kurir::factory()->create();
        $p = Paket::factory()->create(['tanggal_masuk' => '2026-11-10', 'status' => 'gagal_kirim', 'jumlah_gagal_kirim' => 1, 'kurir_id' => $kurir->id]);
        $p->riwayat()->create(['status_lama' => 'dikirim', 'status_baru' => 'gagal_kirim', 'pelaku_id' => $kurir->user_id,
            'pelaku_peran' => 'kurir', 'catatan' => 'Penerima tidak di tempat', 'waktu' => now()]);

        $daftar = app(LaporanService::class)->daftarGagalKirim(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));

        $this->assertCount(1, $daftar);
        $this->assertSame('Penerima tidak di tempat', $daftar->first()['catatan']);
    }

    public function test_rekap_cod_tanpa_batas_periode_dipisah_belum_dan_sudah(): void
    {
        $kurir = Kurir::factory()->create();
        $base = ['status' => 'terkirim', 'kurir_id' => $kurir->id, 'cod' => true, 'biaya_cod' => 2000];

        Paket::factory()->create($base + ['nilai_cod' => 100000, 'tanggal_masuk' => '2025-01-01']);
        Paket::factory()->create($base + ['nilai_cod' => 50000, 'tanggal_masuk' => '2026-11-10', 'disetor_pada' => now()]);
        Paket::factory()->create(['status' => 'dikirim', 'kurir_id' => $kurir->id, 'cod' => true, 'nilai_cod' => 70000, 'biaya_cod' => 2000]);

        $r = app(LaporanService::class)->rekapCod()->firstWhere('kode', $kurir->kode);

        $this->assertSame(100000, $r['belum']);
        $this->assertSame(50000, $r['sudah']);
    }

    public function test_hanya_manajer_yang_boleh_membuka_laporan(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/laporan')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/laporan/rekap-cod')->assertForbidden();
        $this->actingAs(User::factory()->manajer()->create())->get('/laporan')->assertOk();
        $this->actingAs(User::factory()->manajer()->create())->get('/laporan/rekap-cod')->assertOk();
    }

    public function test_tanggal_akhir_sebelum_mulai_ditolak(): void
    {
        $this->actingAs(User::factory()->manajer()->create())
            ->get('/laporan?tanggal_mulai=2026-11-10&tanggal_akhir=2026-11-01')
            ->assertSessionHasErrors('tanggal_akhir');
    }

    public function test_dashboard_admin_dan_manajer_dapat_dibuka(): void
    {
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertOk();
    $this->actingAs(User::factory()->manajer()->create())->get('/dashboard')->assertOk();
    }
}
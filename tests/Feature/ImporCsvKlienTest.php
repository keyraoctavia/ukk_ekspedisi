<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Services\ImporDataAwalService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImporCsvKlienTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
        config(['pusat_wilayah.url' => 'http://pw.test/ekspedisi', 'pusat_wilayah.api_key' => 'kunci-uji']);

        // tiruan layanan Pusat Wilayah: Bandung Raya = 1, Jawa Barat lainnya = 2, selebihnya = 3
        Http::fake(function ($request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $q);
            $peta = ['bandung' => 1, 'cimahi' => 1, 'soreang' => 1,
                     'bogor' => 2, 'bekasi' => 2, 'cirebon' => 2, 'garut' => 2, 'sukabumi' => 2, 'tasikmalaya' => 2];

            return Http::response(['kota' => $q['kota'], 'zona' => $peta[strtolower($q['kota'])] ?? 3], 200);
        });
    }

    private function impor(): array
    {
        return app(ImporDataAwalService::class)->jalankan(
            database_path('data-awal/kurir.csv'),
            database_path('data-awal/pelanggan.csv'),
            database_path('data-awal/paket_historis.csv'),
        );
    }

    public function test_ringkasan_impor_sesuai_data_klien(): void
    {
        $h = $this->impor();

        $this->assertSame(8, $h['kurir']['disimpan']);
        $this->assertSame(40, $h['pelanggan']['disimpan']);

        $this->assertSame(63, $h['paket']['dibaca']);
        $this->assertSame(60, $h['paket']['disimpan']);
        $this->assertSame(3, $h['paket']['resi_ganda']);
        $this->assertSame(5, $h['paket']['perlu_verifikasi']);
        $this->assertSame([], $h['paket']['bermasalah']);
    }

        public function test_data_dirapikan_dan_aturan_status_dipatuhi(): void
    {
        $this->impor();

        // telepon seragam 08..., nama rapi (dibandingkan di PHP karena collation MySQL tidak membedakan huruf besar/kecil)
        $this->assertSame(0, Pelanggan::where('telepon', 'like', '+%')->orWhere('telepon', 'like', '62%')->count());
        $nama = Pelanggan::pluck('nama')->all();
        $this->assertContains('Rina Santoso', $nama);
        $this->assertNotContains('RINA SANTOSO', $nama);

        // jumlah per status (resi ganda sudah disatukan)
        $status = Paket::selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');
        $this->assertSame(25, (int) $status['terkirim']);
        $this->assertSame(9, (int) $status['diterima']);
        $this->assertSame(12, (int) $status['dikirim']);
        $this->assertSame(7, (int) $status['transit']);
        $this->assertSame(7, (int) $status['retur']);

        // Diterima dan Transit tidak punya kurir
        $this->assertSame(0, Paket::whereIn('status', ['diterima', 'transit'])->whereNotNull('kurir_id')->count());
        // Retur berarti sudah gagal dua kali
        $this->assertSame(7, Paket::where('status', 'retur')->where('jumlah_gagal_kirim', 2)->count());
        // KUR-02 membawa 4 paket Dikirim
        $this->assertSame(4, Kurir::where('kode', 'KUR-02')->firstOrFail()->jumlahPaketDikirim());
    }

    public function test_paket_tanpa_berat_dan_cod_historis(): void
    {
        $this->impor();

        $tanpaBerat = Paket::where('perlu_verifikasi', true)->get();
        $this->assertCount(5, $tanpaBerat);
        $this->assertTrue($tanpaBerat->every(fn ($p) => $p->berat_aktual === null && $p->ongkir === null));

        // COD historis berstatus Terkirim dianggap sudah disetor
        $this->assertSame(0, Paket::where('cod', true)->where('status', 'terkirim')->whereNull('disetor_pada')->count());
        $this->assertSame(2306000, (int) Paket::where('cod', true)->where('status', 'terkirim')->sum('nilai_cod'));

        // tanggal masuk dari tanggal_terima
        $this->assertSame('2026-10-04', Paket::where('no_resi', 'PKE-261004-0002')->firstOrFail()->tanggal_masuk->toDateString());
    }

    public function test_impor_diulang_tidak_menggandakan_data(): void
    {
        $this->impor();
        $ulang = $this->impor();

        $this->assertSame(8, Kurir::count());
        $this->assertSame(40, Pelanggan::count());
        $this->assertSame(60, Paket::count());
        $this->assertSame(60, $ulang['paket']['sudah_ada']);
        $this->assertSame(0, $ulang['paket']['disimpan']);
    }

    public function test_demo_seeder_membuat_kur02_tepat_20_paket_dikirim_dan_aman_diulang(): void
    {
        $this->impor();

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);                       // dijalankan ulang

        $kur02 = Kurir::where('kode', 'KUR-02')->firstOrFail();
        $this->assertSame(20, $kur02->jumlahPaketDikirim());
        $this->assertSame(16, Paket::where('penerima_nama', 'like', 'Penerima Demo%')->count());
        $this->assertSame(60 + 16, Paket::count());           // data impor tidak berkurang, hanya ditambah 16

        // kurir lain tidak tersentuh
        $this->assertSame(2, Kurir::where('kode', 'KUR-01')->firstOrFail()->jumlahPaketDikirim());
    }

    public function test_demo_seeder_tidak_error_bila_kurir_belum_ada(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(0, Paket::count());
    }
}
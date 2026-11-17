<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\User;
use App\Services\ImporDataAwalService;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImporDataAwalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
        config(['pusat_wilayah.url' => 'http://pw.test/ekspedisi', 'pusat_wilayah.api_key' => 'kunci-uji']);
        Http::fake(['*' => Http::response(['zona' => 1], 200)]);
    }

    private function csv(string $isi): string
    {
        $p = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($p, $isi);

        return $p;
    }

    private function berkas(): array
    {
        return [
            $this->csv("kode,nama,telepon\nKUR-01,asep rahmat,+6281234567890\nKUR-02,RUDI HARTONO,62812-3456-7891\nKUR-03,Salah,0812abc\n"),
            $this->csv("nama,telepon\ntoko maju jaya,+6281234567890\nTOKO BAKERY HOUSE,081234567891\n"),
            $this->csv(
                "no_resi,tanggal_terima,pengirim,nama_penerima,telepon_penerima,alamat,kota_tujuan,berat,layanan,cod,nilai_cod,status,kode_kurir\n"
                ."PKE-260101-0001,2026-01-01,Toko Maju Jaya,siti aminah,+6281278912345,Jl A,Bandung,1.2,reguler,0,0,terkirim,KUR-01\n"
                ."PKE-260101-0001,2026-01-01,Toko Maju Jaya,siti aminah,+6281278912345,Jl A,Bandung,1.2,reguler,0,0,terkirim,KUR-01\n"
                ."PKE-260101-0002,01/01/2026,Toko Maju Jaya,budi,081278912346,Jl B,Garut,,express,1,100000,terkirim,KUR-01\n"
            ),
        ];
    }

    public function test_impor_merapikan_data_menyatukan_resi_ganda_dan_menandai_tanpa_berat(): void
    {
        $hasil = app(ImporDataAwalService::class)->jalankan(...$this->berkas());

        // kurir: telepon dirapikan, baris bermasalah dicatat tanpa menggagalkan yang lain
        $this->assertSame('081234567890', Kurir::where('kode', 'KUR-01')->value('telepon'));
        $this->assertSame('081234567891', Kurir::where('kode', 'KUR-02')->value('telepon'));
        $this->assertSame('Rudi Hartono', User::where('username', 'KUR-02')->value('nama'));
        $this->assertDatabaseMissing('kurir', ['kode' => 'KUR-03']);
        $this->assertCount(1, $hasil['kurir']['bermasalah']);

        // pelanggan: telepon dan nama dirapikan
        $this->assertDatabaseHas('pelanggan', ['nama' => 'Toko Maju Jaya', 'telepon' => '081234567890']);
        $this->assertDatabaseHas('pelanggan', ['nama' => 'Toko Bakery House']);

        // paket: resi ganda jadi satu
        $this->assertSame(1, Paket::where('no_resi', 'PKE-260101-0001')->count());
        $this->assertSame(1, $hasil['paket']['resi_ganda']);
        $this->assertSame(2, Paket::count());

        // paket tanpa berat: perlu verifikasi, ongkir kosong, tanggal masuk dari tanggal_terima
        $tanpaBerat = Paket::where('no_resi', 'PKE-260101-0002')->firstOrFail();
        $this->assertTrue($tanpaBerat->perlu_verifikasi);
        $this->assertNull($tanpaBerat->berat_tagih);
        $this->assertNull($tanpaBerat->ongkir);
        $this->assertSame('2026-01-01', $tanpaBerat->tanggal_masuk->toDateString());
        $this->assertSame(1, $hasil['paket']['perlu_verifikasi']);

        // historis Terkirim COD dianggap sudah disetor
        $this->assertNotNull($tanpaBerat->disetor_pada);
        $this->assertSame(100000, (int) $tanpaBerat->nilai_cod);

        // paket berberat: ongkir dihitung (zona 1, 1,2 kg jadi 2 kg x 8000)
        $this->assertSame(16000, (int) Paket::where('no_resi', 'PKE-260101-0001')->value('ongkir'));

        // riwayat awal
        $this->assertSame('Impor data awal', $tanpaBerat->riwayat()->first()->catatan);
    }

    public function test_impor_diulang_tidak_menggandakan_data(): void
    {
        $service = app(ImporDataAwalService::class);
        $service->jalankan(...$this->berkas());
        $service->jalankan(...$this->berkas());

        $this->assertSame(2, Kurir::count());
        $this->assertSame(2, Pelanggan::count());
        $this->assertSame(2, Paket::count());
    }

    public function test_kolom_wajib_hilang_menghentikan_impor_dengan_pesan(): void
    {
        $this->expectException(\App\Exceptions\Domain\AturanBisnisDilanggar::class);

        app(ImporDataAwalService::class)->jalankan(
            $this->csv("nama,telepon\nAsep,081234567890\n"),   // tidak ada kolom kode
            $this->csv("nama,telepon\nToko,081234567890\n"),
            $this->csv("no_resi,tanggal_terima,kota_tujuan\n"),
        );
    }

    public function test_hanya_admin_yang_boleh_membuka_menu_impor(): void
    {
        $this->actingAs(User::factory()->manajer()->create())->get('/impor')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/impor')->assertOk();
    }
}
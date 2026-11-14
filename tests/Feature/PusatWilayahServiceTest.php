<?php

namespace Tests\Feature;

use App\Services\PusatWilayahService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PusatWilayahServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'pusat_wilayah.url'     => 'http://pw.test/ekspedisi',
            'pusat_wilayah.api_key' => 'kunci-uji',
            'pusat_wilayah.timeout' => 2,
        ]);
    }

    public function test_kota_dikenal_mengembalikan_zona_dan_mengirim_api_key(): void
    {
        Http::fake(['*' => Http::response(['kota' => 'Bandung', 'zona' => 1], 200)]);

        $hasil = (new PusatWilayahService)->cariZona('Bandung');

        $this->assertSame(['zona' => 1, 'alasan' => null], $hasil);
        Http::assertSent(fn (Request $r) => $r->hasHeader('X-API-Key', 'kunci-uji')
            && str_contains($r->url(), '/wilayah')
            && str_contains($r->url(), 'kota=Bandung'));
    }

    public function test_zona_null_berarti_kota_tidak_dikenal(): void
    {
        Http::fake(['*' => Http::response(['kota' => 'Atlantis', 'zona' => null], 200)]);

        $this->assertSame(['zona' => null, 'alasan' => 'tidak_dikenal'],
            (new PusatWilayahService)->cariZona('Atlantis'));
    }

    public function test_api_key_ditolak_tidak_membuat_sistem_error(): void
    {
        Http::fake(['*' => Http::response(['error' => 'API key tidak valid'], 401)]);

        $this->assertSame(['zona' => null, 'alasan' => 'tidak_tersedia'],
            (new PusatWilayahService)->cariZona('Bandung'));
    }

    public function test_layanan_mati_tidak_membuat_sistem_error(): void
    {
        Http::fake(fn () => throw new ConnectionException('layanan mati'));

        $this->assertSame(['zona' => null, 'alasan' => 'tidak_tersedia'],
            (new PusatWilayahService)->cariZona('Bandung'));
    }

    public function test_konfigurasi_kosong_diperlakukan_sebagai_tidak_tersedia(): void
    {
        config(['pusat_wilayah.api_key' => null]);
        Http::fake();

        $this->assertSame(['zona' => null, 'alasan' => 'tidak_tersedia'],
            (new PusatWilayahService)->cariZona('Bandung'));
        Http::assertNothingSent();
    }
}
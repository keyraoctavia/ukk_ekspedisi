<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\TarifZona;
use App\Models\User;
use Database\Seeders\TarifZonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TarifZonaSeeder::class);
        config([
            'pusat_wilayah.url'     => 'http://pw.test/ekspedisi',
            'pusat_wilayah.api_key' => 'kunci-uji',
        ]);
    }

    private function data(array $ubah = []): array
    {
        $pengirim = Pelanggan::first() ?? Pelanggan::create(['nama' => 'Toko A', 'telepon' => '081234567890']);

        return array_merge([
            'pengirim_id'      => $pengirim->id,
            'penerima_nama'    => 'siti  aminah',
            'penerima_telepon' => '+6281278912345',
            'penerima_alamat'  => 'Jl. Asia Afrika No. 8',
            'kota_tujuan'      => 'Cimahi',
            'berat_aktual'     => '1,2',
            'layanan'          => 'express',
            'cod'              => 1,
            'nilai_cod'        => 100000,
        ], $ubah);
    }

    public function test_admin_menyimpan_paket_dengan_ongkir_dan_riwayat_awal(): void
    {
        Http::fake(['*' => Http::response(['kota' => 'Cimahi', 'zona' => 2], 200)]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/paket', $this->data())->assertRedirect();

        $p = Paket::firstOrFail();
        $this->assertSame('PKE-'.now()->format('ymd').'-0001', $p->no_resi);
        $this->assertSame(2, $p->zona);
        $this->assertFalse($p->zona_manual);
        $this->assertSame(2, $p->berat_tagih);                 // 1,2 kg dibulatkan ke atas
        $this->assertSame(12000, $p->tarif_per_kg_saat_input);
        $this->assertSame(36000, $p->ongkir);                  // 12000 x 2 x 1,5
        $this->assertSame(2000, $p->biaya_cod);                // 2% dari 100.000
        $this->assertSame('081278912345', $p->penerima_telepon);
        $this->assertSame('Siti Aminah', $p->penerima_nama);
        $this->assertSame('diterima', $p->status->value);
        $this->assertSame(1, $p->riwayat()->count());
        $this->assertSame($admin->id, $p->dicatat_oleh);
    }

    public function test_resi_berurutan(): void
    {
        Http::fake(['*' => Http::response(['zona' => 1], 200)]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/paket', $this->data(['cod' => 0]));
        $this->actingAs($admin)->post('/paket', $this->data(['cod' => 0]));

        $this->assertSame(
            ['PKE-'.now()->format('ymd').'-0001', 'PKE-'.now()->format('ymd').'-0002'],
            Paket::orderBy('id')->pluck('no_resi')->all()
        );
    }

    public function test_ongkir_paket_lama_tidak_berubah_saat_tarif_diubah(): void
    {
        Http::fake(['*' => Http::response(['zona' => 2], 200)]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/paket', $this->data(['cod' => 0, 'layanan' => 'reguler', 'berat_aktual' => '2']));
        $lama = Paket::firstOrFail();
        $this->assertSame(24000, $lama->ongkir);

        TarifZona::where('zona', 2)->update(['tarif_per_kg' => 99000]);

        $this->actingAs($admin)->post('/paket', $this->data(['cod' => 0, 'layanan' => 'reguler', 'berat_aktual' => '2']));

        $this->assertSame(24000, $lama->fresh()->ongkir);                 // paket lama tetap
        $this->assertSame(198000, Paket::orderByDesc('id')->first()->ongkir);   // paket baru pakai tarif baru
    }

    public function test_layanan_mati_meminta_zona_manual_lalu_bisa_disimpan(): void
    {
        Http::fake(fn () => throw new ConnectionException('layanan mati'));
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/paket', $this->data())
            ->assertSessionHas('kode_galat', 'ZONA_PERLU_MANUAL');
        $this->assertDatabaseCount('paket', 0);

        $this->actingAs($admin)->post('/paket', $this->data(['zona_manual' => 3, 'cod' => 0, 'berat_aktual' => '1']))
            ->assertRedirect();

        $p = Paket::firstOrFail();
        $this->assertSame(3, $p->zona);
        $this->assertTrue($p->zona_manual);
        $this->assertSame(30000, $p->ongkir);                  // 20000 x 1 x 1,5 (express)
    }

    public function test_api_key_ditolak_memakai_zona_manual(): void
    {
        Http::fake(['*' => Http::response(['error' => 'API key tidak valid'], 401)]);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/paket', $this->data(['zona_manual' => 1, 'cod' => 0]))->assertRedirect();

        $this->assertTrue(Paket::firstOrFail()->zona_manual);
    }

    public function test_zona_manual_dari_browser_diabaikan_bila_layanan_memberi_zona(): void
    {
        Http::fake(['*' => Http::response(['zona' => 2], 200)]);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/paket', $this->data(['zona_manual' => 3, 'cod' => 0]));

        $p = Paket::firstOrFail();
        $this->assertSame(2, $p->zona);
        $this->assertFalse($p->zona_manual);
    }

    public function test_pratinjau_ongkir_mengembalikan_json(): void
    {
        Http::fake(['*' => Http::response(['zona' => 2], 200)]);

        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/paket/hitung-ongkir', [
                'kota_tujuan' => 'Cimahi', 'berat_aktual' => '1,2', 'layanan' => 'express', 'nilai_cod' => 100000,
            ])
            ->assertOk()
            ->assertJson(['zona' => 2, 'berat_tagih' => 2, 'ongkir' => 36000, 'biaya_cod' => 2000, 'total_bayar_loket' => 38000]);
    }

    public function test_validasi_input_paket(): void
    {
        Http::fake(['*' => Http::response(['zona' => 1], 200)]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/paket', $this->data(['berat_aktual' => '0']))->assertSessionHasErrors('berat_aktual');
        $this->actingAs($admin)->post('/paket', $this->data(['penerima_telepon' => '0812abc4567']))->assertSessionHasErrors('penerima_telepon');
        $this->actingAs($admin)->post('/paket', $this->data(['penerima_telepon' => '08123']))->assertSessionHasErrors('penerima_telepon');
        $this->actingAs($admin)->post('/paket', $this->data(['nilai_cod' => null]))->assertSessionHasErrors('nilai_cod');
        $this->actingAs($admin)->post('/paket', $this->data(['layanan' => 'kilat']))->assertSessionHasErrors('layanan');

        $this->assertDatabaseCount('paket', 0);
    }

    public function test_manajer_tidak_boleh_mengakses_paket(): void
    {
        $manajer = User::factory()->manajer()->create();

        $this->actingAs($manajer)->get('/paket')->assertForbidden();
        $this->actingAs($manajer)->get('/paket/create')->assertForbidden();
        $this->actingAs($manajer)->post('/paket', [])->assertForbidden();
    }
}
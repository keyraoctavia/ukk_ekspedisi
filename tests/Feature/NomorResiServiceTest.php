<?php

namespace Tests\Feature;

use App\Services\NomorResiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NomorResiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_nomor_berurutan_dan_reset_tiap_hari(): void
    {
        Carbon::setTestNow('2026-11-14 10:00:00');
        $s = new NomorResiService;

        $this->assertSame('PKE-261114-0001', $s->berikutnya(now()));
        $this->assertSame('PKE-261114-0002', $s->berikutnya(now()));
        $this->assertSame('PKE-261115-0001', $s->berikutnya(now()->addDay()));   // hari baru, kembali ke 0001
        $this->assertSame('PKE-261114-0003', $s->berikutnya(now()));              // hari lama lanjut
    }

    public function test_nomor_tidak_pernah_ganda(): void
    {
        Carbon::setTestNow('2026-11-14 10:00:00');
        $s = new NomorResiService;

        $hasil = collect(range(1, 25))->map(fn () => $s->berikutnya(now()));

        $this->assertCount(25, $hasil->unique());
        $this->assertSame('PKE-261114-0025', $hasil->last());
    }
}
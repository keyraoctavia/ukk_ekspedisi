<?php

namespace App\Console\Commands;

use App\Exceptions\Domain\AturanBisnisDilanggar;
use App\Services\ImporDataAwalService;
use Illuminate\Console\Command;

class ImporDataAwal extends Command
{
    protected $signature = 'import:data-awal {--kurir=} {--pelanggan=} {--paket=}';

    protected $description = 'Impor data awal klien (kurir, pelanggan, paket historis) dari berkas CSV';

    public function handle(ImporDataAwalService $service): int
    {
        $dir = database_path('data-awal');

        try {
            $hasil = $service->jalankan(
                $this->option('kurir') ?: "$dir/kurir.csv",
                $this->option('pelanggan') ?: "$dir/pelanggan.csv",
                $this->option('paket') ?: "$dir/paket_historis.csv",
            );
        } catch (AturanBisnisDilanggar $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($hasil as $nama => $r) {
            $this->info(strtoupper($nama));
            $this->table(
                ['Dibaca', 'Disimpan', 'Resi ganda', 'Sudah ada', 'Perlu verifikasi', 'Bermasalah'],
                [[$r['dibaca'], $r['disimpan'], $r['resi_ganda'], $r['sudah_ada'], $r['perlu_verifikasi'], count($r['bermasalah'])]],
            );
            foreach ($r['bermasalah'] as $m) {
                $this->warn("  - $m");
            }
        }

        return self::SUCCESS;
    }
}
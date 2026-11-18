<?php

namespace App\Services;

use App\Enums\StatusPaket;
use App\Models\Paket;

class DashboardService
{
    public function __construct(private LaporanService $laporan)
    {
    }

    public function admin(): array
    {
        $hari = [];
        for ($i = 6; $i >= 0; $i--) {
            $tgl = now()->subDays($i);
            $hari[] = ['label' => $tgl->format('d M'), 'jumlah' => Paket::whereDate('tanggal_masuk', $tgl->toDateString())->count()];
        }

        return [
            'masukHariIni' => Paket::whereDate('tanggal_masuk', today())->count(),
            'gagalKirim'   => Paket::where('status', 'gagal_kirim')->count(),
            'transit'      => Paket::where('status', 'transit')->count(),
            'tertahan'     => Paket::tertahan()->count(),   // O4: Transit lebih dari 3 hari
            'dikirim'      => Paket::where('status', 'dikirim')->count(),
            'codBelum'     => (int) Paket::where('cod', true)->where('status', 'terkirim')->whereNull('disetor_pada')->sum('nilai_cod'),
            'grafikHarian' => [
                'jenis' => 'line', 'judul' => 'Paket masuk 7 hari terakhir',
                'label' => array_column($hari, 'label'), 'data' => array_column($hari, 'jumlah'),
            ],
        ];
    }

    public function manajer(): array
    {
        $mulai = now()->startOfMonth();
        $akhir = now();
        $status = $this->laporan->pengiriman($mulai, $akhir);
        $zona = $this->laporan->pendapatanPerZona($mulai, $akhir);

        return [
            'masukBulanIni'   => array_sum($status),
            'pendapatan'      => (int) $zona->sum('total'),   // ongkir + biaya COD + asuransi
            'codBelum'        => (int) Paket::where('cod', true)->where('status', 'terkirim')->whereNull('disetor_pada')->sum('nilai_cod'),
            'gagalKirim'      => $status['gagal_kirim'],
            'grafikStatus'    => [
                'jenis' => 'doughnut', 'judul' => 'Status paket bulan ini',
                'label' => array_map(fn ($s) => $s->label(), StatusPaket::cases()),
                'data' => array_values($status),
                'kunciStatus' => array_map(fn ($s) => $s->value, StatusPaket::cases()),
            ],
            'grafikZona'      => [
                'jenis' => 'bar', 'judul' => 'Pendapatan per zona bulan ini (Rp)',
                'label' => $zona->map(fn ($z) => 'Zona '.$z['zona'])->all(),
                'data' => $zona->map(fn ($z) => $z['total'])->all(),
            ],
        ];
    }
}
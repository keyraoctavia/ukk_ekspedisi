<?php

namespace App\Http\Controllers\Web;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Paket;

class DashboardController extends Controller
{
    public function index()
    {
        $gagalKirim = Paket::where('status', 'gagal_kirim')->count();

        // Rekap COD: cod=1 AND status='terkirim' AND disetor_pada IS NULL (04 §7)
        $codBelumDisetor = (int) Paket::where('cod', true)
            ->where('status', 'terkirim')
            ->whereNull('disetor_pada')
            ->sum('nilai_cod');

        if (auth()->user()->peran === Peran::Admin) {
            return view('dashboard.admin', [
                'masukHariIni'    => Paket::whereDate('tanggal_masuk', today())->count(),
                'gagalKirim'      => $gagalKirim,
                'transit'         => Paket::where('status', 'transit')->count(),
                'dikirim'         => Paket::where('status', 'dikirim')->count(),
                'codBelumDisetor' => $codBelumDisetor,
            ]);
        }

        $bulanIni = Paket::whereYear('tanggal_masuk', now()->year)
            ->whereMonth('tanggal_masuk', now()->month);

        return view('dashboard.manajer', [
            'paketBulanIni'      => (clone $bulanIni)->count(),
            // pendapatan memakai kolom snapshot ongkir + biaya_cod
            'pendapatanBulanIni' => (int) (clone $bulanIni)->sum('ongkir') + (int) (clone $bulanIni)->sum('biaya_cod'),
            'codBelumDisetor'    => $codBelumDisetor,
            'gagalKirim'         => $gagalKirim,
        ]);
    }
}
<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaporanRequest;
use App\Services\LaporanService;

class LaporanController extends Controller
{
    public function index(LaporanRequest $request, LaporanService $service)
    {
        $mulai = $request->mulai();
        $akhir = $request->akhir();

        return view('laporan.index', [
            'mulai'      => $mulai,
            'akhir'      => $akhir,
            'pengiriman' => $service->pengiriman($mulai, $akhir),
            'pendapatan' => $service->pendapatanPerZona($mulai, $akhir),
            'gagal'      => $service->daftarGagalKirim($mulai, $akhir),
        ]);
    }

    public function rekapCod(LaporanService $service)
    {
        return view('laporan.rekap-cod', ['rekap' => $service->rekapCod()]);
    }

    // O3: persentase paket terkirim dan gagal per kurir
    public function performaKurir(LaporanRequest $request, LaporanService $service)
    {
        $mulai = $request->mulai();
        $akhir = $request->akhir();

        return view('laporan.performa-kurir', [
            'mulai'  => $mulai,
            'akhir'  => $akhir,
            'performa' => $service->performaKurir($mulai, $akhir),
        ]);
    }
}
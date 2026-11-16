<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UbahStatusRequest;
use App\Models\Paket;
use App\Services\StatusPaketService;

class StatusPaketController extends Controller
{
    public function transit(UbahStatusRequest $request,Paket $paket, StatusPaketService $service)
    {
        $service->keTransit($paket, $request->user(), $request->catatan);

        return redirect()->route('paket.show', $paket)->with('sukses','Status paket diubah ke Transit');
    }

    public function retur(UbahStatusRequest $request, Paket $paket, StatusPaketService $service)
    {
        $service->retur($paket, $request->user(), $request->catatan);

        return redirect()->route('paket.show', $paket)->with('sukses', 'Status paket diubah ke Retur');
    }
}

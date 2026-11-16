<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UbahTarifRequest;
use App\Models\TarifZona;

class TarifController extends Controller
{
    public function index()
    {
        $tarif = TarifZona::orderBy('zona')->get();

        return view('tarif.index', compact('tarif'));
    }

    // Hanya mengubah tarif zona. Paket lama tidak tersentuh karena ongkirnya sudah disimpan di tabel paket. /
    public function update(UbahTarifRequest $request, TarifZona $tarif)
    {
        $tarif->update([
            'tarif_per_kg' => $request->tarif_per_kg,
            'diubah_oleh'  => $request->user()->id,
        ]);

        return redirect()->route('tarif.index')
            ->with('sukses', "Tarif Zona {$tarif->zona} diubah. Hanya berlaku untuk paket yang dibuat sesudah ini.");
    }
}
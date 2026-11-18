<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UbahTarifRequest;
use App\Models\TarifZona;
use App\Models\TarifRiwayat;
use Illuminate\Support\Facades\DB;

class TarifController extends Controller
{
    public function index()
    {
    return view('tarif.index', [
        'tarif'   => TarifZona::orderBy('zona')->get(),
        'riwayat' => TarifRiwayat::with('pengubah')->orderByDesc('waktu')->orderByDesc('id')->limit(20)->get(),
    ]);
    }

    public function update(UbahTarifRequest $request, TarifZona $tarif)
    {
    $lama = (int) $tarif->tarif_per_kg;
    $baru = (int) $request->tarif_per_kg;

    DB::transaction(function () use ($request, $tarif, $lama, $baru) {
        $tarif->update(['tarif_per_kg' => $baru, 'diubah_oleh' => $request->user()->id]);

        if ($lama !== $baru) {
            TarifRiwayat::create([
                'zona' => $tarif->zona, 'tarif_lama' => $lama, 'tarif_baru' => $baru,
                'diubah_oleh' => $request->user()->id, 'waktu' => now(),
            ]);
        }
    });

    return redirect()->route('tarif.index')
        ->with('sukses', "Tarif Zona {$tarif->zona} diubah. Hanya berlaku untuk paket yang dibuat sesudah ini.");
    }
}
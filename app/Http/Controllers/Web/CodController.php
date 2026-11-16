<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Kurir;
use App\Models\Paket;
use App\Services\SetoranCodService;
use Illuminate\Http\Request;

class CodController extends Controller
{
    public function index(Request $request)
    {
        $dasar = Paket::where('cod', true)->where('status','terkirim')
            ->when($request->filled('kurir_id'), fn ($q) => $q->where('kurir_id', $request->kurir_id))
            ->when($request->status === 'belum', fn ($q) => $q->whereNull('disetor_pada'))
            ->when($request->status === 'sudah', fn ($q) => $q->whereNotNull('disetor_pada'));

        $totalBelum= (clone $dasar)->whereNull('disetor_pada')->sum('nilai_cod');
        $daftar = (clone $dasar)->with('kurir.user')->orderByDesc('id')->paginate(10)->withQueryString();
        $kurir = Kurir::with('user')->orderBy('kode')->get();

        return view('cod.index', compact('daftar','kurir','totalBelum'));
    }

    public function setor(Request $request, Paket $paket, SetoranCodService $service)
    {
        $service->catat($paket, $request->user());

        return redirect()->route('cod.index')->with('sukses', "Setoran{$paket->no_resi} dicatat");
    }
}

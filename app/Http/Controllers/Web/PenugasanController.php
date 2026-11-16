<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PenugasanRequest;
use App\Models\Kurir;
use App\Models\Paket;
use App\Services\PenugasanService;

class PenugasanController extends Controller
{
    //Daftar paket yang siap ditugaskan: Transit dan Gagal Kirim (kirim ulang). /
    public function index()
    {
        $daftar = Paket::whereIn('status', ['transit', 'gagal_kirim'])
            ->with('kurir.user')
            ->orderBy('id')
            ->paginate(10);

        return view('penugasan.index', compact('daftar'));
    }

    public function create(Paket $paket)
    {
        $kurir = Kurir::with('user')
            ->withCount(['paket as dikirim_count' => fn ($q) => $q->where('status', 'dikirim')])
            ->orderBy('kode')->get()
            ->filter(fn ($k) => $k->aktif())->values();     // hanya kurir aktif

        return view('penugasan.create', compact('paket', 'kurir'));
    }

    public function store(PenugasanRequest $request, Paket $paket, PenugasanService $service)
    {
        $kurir = Kurir::findOrFail($request->kurir_id);
        $service->tugaskan($paket, $kurir, $request->user(), $request->catatan);

        return redirect()->route('paket.show', $paket)->with('sukses', "Paket ditugaskan ke {$kurir->kode}.");
    }
}

<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKurirRequest;
use App\Http\Requests\UpdateKurirRequest;
use App\Models\Kurir;
use App\Services\KurirService;
use Illuminate\Http\Request;

class KurirController extends Controller
{
    public function index(Request $request)
    {
        $daftar = Kurir::with('user')
            ->withCount(['paket as dikirim_count' => fn ($q) => $q->where('status', 'dikirim')])
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->q;
                $query->where(fn ($w) => $w->where('kode', 'like', "%{$kata}%")
                    ->orWhere('telepon', 'like', "%{$kata}%")
                    ->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$kata}%")));
            })
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        return view('kurir.index', compact('daftar'));
    }

    public function create()
    {
        return view('kurir.create');
    }

    public function store(StoreKurirRequest $request, KurirService $service)
    {
        $kurir = $service->buat($request->validated());

        return redirect()->route('kurir.index')
            ->with('sukses', "Kurir {$kurir->kode} berhasil ditambahkan. Buat akun login lewat tombol Buat Akun.");
    }

    public function edit(Kurir $kurir)
    {
        $kurir->load('user');

        return view('kurir.edit', compact('kurir'));
    }

    public function update(UpdateKurirRequest $request, Kurir $kurir, KurirService $service)
    {
        $service->ubah($kurir, $request->validated());

        return redirect()->route('kurir.index')->with('sukses', 'Data kurir berhasil diubah.');
    }

    public function nonaktifkan(Kurir $kurir, KurirService $service)
    {
        $service->nonaktifkan($kurir);

        return redirect()->route('kurir.index')->with('sukses', "Kurir {$kurir->kode} dinonaktifkan.");
    }
}
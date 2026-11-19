<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePelangganRequest;
use App\Http\Requests\UpdatePelangganRequest;
use App\Models\Pelanggan;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $daftar =Pelanggan :: query()
            ->when($request->filled('q'), function ($query) use ($request){
                $kata = $request->q;
                $query->where(fn($w) => $w->where('nama','like', "%{$kata}%")
                    ->orWhere('telepon','like', "%{$kata}%"));
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

            return view('pelanggan.index', compact('daftar'));
    }

    public function create()
    {
        return view('pelanggan.create');
    }

    public function store(StorePelangganRequest $request)
    {
        Pelanggan :: create($request->validated());

        return redirect()->route('pelanggan.index')->with('sukses','Pelanggan berhasil ditambahkan');
    }

    // Tambah cepat dari form input paket (JSON), tanpa pindah halaman. Validasi sama dengan store().
    public function storeCepat(StorePelangganRequest $request)
    {
        $pelanggan = Pelanggan::create($request->validated());

        return response()->json([
            'id'      => $pelanggan->id,
            'nama'    => $pelanggan->nama,
            'telepon' => $pelanggan->telepon,
        ], 201);
    }

    public function edit(Pelanggan $pelanggan)
    {
        return view('pelanggan.edit', compact('pelanggan'));
    }

    public function update(UpdatePelangganRequest $request, Pelanggan $pelanggan)
    {
        $pelanggan->update($request->validated());

        return redirect()->route('pelanggan.index')->with('sukses', 'Pelanggan berhasil diubah');
    }
}

<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImporDataRequest;
use App\Services\ImporDataAwalService;

class ImporController extends Controller
{
    public function index()
    {
        return view('impor.index', ['ringkasan' => null]);
    }

    public function store(ImporDataRequest $request, ImporDataAwalService $service)
    {
        // berkas dibaca dari lokasi sementara upload PHP, tidak disimpan permanen
        $ringkasan = $service->jalankan(
            $request->file('kurir')->getRealPath(),
            $request->file('pelanggan')->getRealPath(),
            $request->file('paket')->getRealPath(),
        );

        return view('impor.index', compact('ringkasan'));
    }
}
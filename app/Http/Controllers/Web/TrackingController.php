<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\TrackingService;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index(Request $request, TrackingService $service)
    {
        $hasil = null;
        $pesan = null;

        if ($request->has('resi')) {
            $resi = strtoupper(trim((string) $request->resi));

            if ($resi === '') {
                $pesan = 'Nomor resi wajib diisi.';
            } elseif (! preg_match('/^PKE-\d{6}-\d{4}$/', $resi)) {
                $pesan = 'Format nomor resi tidak sesuai (contoh: PKE-261114-0001).';
            } else {
                $hasil = $service->cari($resi);
                if (! $hasil) {
                    $pesan = 'Nomor resi tidak ditemukan. Periksa kembali nomor resi Anda.';
                }
            }
        }

        return view('tracking.index', compact('hasil', 'pesan'));
    }
}
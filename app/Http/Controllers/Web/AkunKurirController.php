<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PasswordSementaraRequest;
use App\Models\Kurir;
use App\Services\KurirService;

class AkunKurirController extends Controller
{
    public function buat(PasswordSementaraRequest $request, Kurir $kurir, KurirService $service)
    {
        $service->buatAkun($kurir, $request->password_sementara);

        return redirect()->route('kurir.index')
            ->with('sukses', "Akun {$kurir->kode} dibuat. Kurir wajib mengganti password saat login pertama.");
    }

    public function reset(PasswordSementaraRequest $request, Kurir $kurir, KurirService $service)
    {
        $service->resetPassword($kurir, $request->password_sementara);

        return redirect()->route('kurir.index')
            ->with('sukses', "Password {$kurir->kode} direset. Kurir wajib menggantinya saat login berikutnya.");
    }
}
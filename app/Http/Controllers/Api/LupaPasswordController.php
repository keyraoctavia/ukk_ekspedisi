<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ResetPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// O5: lupa password lewat email. Endpoint publik (tanpa token), dibatasi throttle di routes/api.php
class LupaPasswordController extends Controller
{
    public function minta(Request $request, ResetPasswordService $service): JsonResponse
    {
        $data = $request->validate(['kode' => ['required', 'string', 'max:20']]);

        $service->minta($data['kode']);

        // respons sama untuk semua kasus: tidak membocorkan apakah kode kurir terdaftar atau punya email
        return response()->json([
            'message' => 'Jika kode kurir terdaftar dan punya email, kode reset sudah dikirim ke email itu. '
                .'Bila tidak ada email masuk, minta Admin mereset password Anda.',
        ]);
    }

    public function reset(Request $request, ResetPasswordService $service): JsonResponse
    {
        $data = $request->validate([
            'kode'          => ['required', 'string', 'max:20'],
            'kode_reset'    => ['required', 'digits:6'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'kode_reset.digits'       => 'Kode reset terdiri dari 6 angka.',
            'password_baru.min'       => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $service->reset($data['kode'], $data['kode_reset'], $data['password_baru']);

        return response()->json(['message' => 'Password berhasil diganti. Silakan masuk dengan password baru.']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode'     => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', strtoupper(trim($data['kode'])))->where('peran', 'kurir')->first();

        // pesan sengaja umum: tidak membedakan kode salah atau password salah
        if (! $user || ! $user->password_hash || ! Hash::check($data['password'], $user->password_hash)) {
            return response()->json(['message' => 'Kode kurir atau password salah.', 'kode' => 'KREDENSIAL_SALAH'], 401);
        }
        if (! $user->aktif) {
            return response()->json(['message' => 'Akun nonaktif.', 'kode' => 'AKUN_NONAKTIF'], 403);
        }

        return response()->json([
            'token'                => $user->createToken('apk-kurir')->plainTextToken,
            'wajib_ganti_password' => $user->wajib_ganti_password,
            'kurir'                => ['kode' => $user->username, 'nama' => $user->nama],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if (method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user  = $request->user();
        $kurir = $user->kurir;

        return response()->json([
            'kode'                    => $user->username,
            'nama'                    => $user->nama,
            'jumlah_dikirim'          => $kurir->jumlahPaketDikirim(),
            'total_cod_belum_disetor' => $kurir->totalCodBelumDisetor(),
            'wajib_ganti_password'    => $user->wajib_ganti_password,
        ]);
    }

    public function ubahPassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_baru.min'       => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password tidak sama.',
            'password_baru.different' => 'Password baru tidak boleh sama dengan password lama.',
        ]);

        if (! Hash::check($data['password_lama'], $user->password_hash)) {
            return response()->json([
                'message' => 'Password lama salah.',
                'errors'  => ['password_lama' => ['Password lama salah.']],
            ], 422);
        }

        $user->update(['password_hash' => $data['password_baru'], 'wajib_ganti_password' => false]);

        return response()->json(['message' => 'Password berhasil diganti.']);
    }
}
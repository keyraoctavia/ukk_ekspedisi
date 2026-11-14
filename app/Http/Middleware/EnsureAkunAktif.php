<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->aktif) {
            // API (kurir): cabut semua token, balas JSON
            if ($request->is('api/*') || $request->expectsJson()) {
                $user->tokens()->delete();

                return response()->json([
                    'message' => 'Akun nonaktif.',
                    'kode'    => 'AKUN_NONAKTIF',
                ], 403);
            }

            // Web (admin/manajer): logout dan kembali ke halaman login
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['username' => 'Akun nonaktif.']);
        }

        return $next($request);
    }
}
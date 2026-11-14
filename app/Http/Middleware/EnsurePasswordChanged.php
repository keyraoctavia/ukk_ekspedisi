<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->wajib_ganti_password) {
            return response()->json([
                'message' => 'Anda wajib mengganti password terlebih dahulu.',
                'kode'    => 'WAJIB_GANTI_PASSWORD',
            ], 403);
        }

        return $next($request);
    }
}
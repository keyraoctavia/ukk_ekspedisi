<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GagalKirimRequest;
use App\Http\Resources\PaketKurirResource;
use App\Models\Paket;
use App\Services\StatusPaketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PengantaranController extends Controller
{
    // Hanya paket Dikirim milik kurir yang login /
    public function index(Request $request): JsonResponse
    {
        $paket = Paket::where('kurir_id', $request->user()->kurir->id)
            ->where('status', 'dikirim')->orderBy('id')->get();

        return response()->json(['data' => PaketKurirResource::collection($paket)->resolve()]);
    }

    public function show(Paket $paket): JsonResponse
    {
        Gate::authorize('aksesKurir', $paket);

        return response()->json(['data' => (new PaketKurirResource($paket))->resolve()]);
    }

    public function terkirim(Request $request, Paket $paket, StatusPaketService $service): JsonResponse
    {
        Gate::authorize('aksesKurir', $paket);
        $p = $service->terkirim($paket, $request->user(), $request->input('catatan'));

        return response()->json(['message' => 'Paket ditandai Terkirim.', 'data' => (new PaketKurirResource($p))->resolve()]);
    }

    public function gagalKirim(GagalKirimRequest $request, Paket $paket, StatusPaketService $service): JsonResponse
    {
        Gate::authorize('aksesKurir', $paket);
        $p = $service->gagalKirim($paket, $request->user(), $request->catatan);

        return response()->json(['message' => 'Paket ditandai Gagal Kirim.', 'data' => (new PaketKurirResource($p))->resolve()]);
    }
}

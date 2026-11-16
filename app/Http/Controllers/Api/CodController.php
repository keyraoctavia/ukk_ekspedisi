<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaketKurirResource;
use App\Models\Paket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CodController extends Controller
{
    // Paket COD berstatus Terkirim milik kurir + total yang belum disetor /
    public function index(Request $request): JsonResponse
    {
        $kurir = $request->user()->kurir;

        $paket = Paket::where('kurir_id', $kurir->id)
            ->where('cod', true)->where('status', 'terkirim')
            ->orderByDesc('id')->get();

        return response()->json([
            'total_belum_disetor' => $kurir->totalCodBelumDisetor(),
            'paket'               => PaketKurirResource::collection($paket)->resolve(),
        ]);
    }
}
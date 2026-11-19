<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PenugasanRequest;
use App\Models\Kurir;
use App\Models\Paket;
use App\Services\PenugasanService;
use Illuminate\Http\Request;

class PenugasanController extends Controller
{
    //Daftar paket yang siap ditugaskan: Transit dan Gagal Kirim (kirim ulang). /
    public function index()
    {
        $daftar = Paket::whereIn('status', ['transit', 'gagal_kirim'])
            ->with('kurir.user')
            ->orderBy('id')
            ->paginate(10);

        return view('penugasan.index', compact('daftar'));
    }

    public function create(Request $request, Paket $paket)
    {
        // Filter zona (opsional). Kosong atau "semua" = tampilkan seluruh kurir aktif.
        $zona = in_array((int) $request->zona, [1, 2, 3], true) ? (int) $request->zona : null;

        $kurir = Kurir::with([
                'user',
                'paket' => fn ($q) => $q->where('status', 'dikirim')->select('id', 'kurir_id', 'zona'),
            ])
            ->withCount(['paket as dikirim_count' => fn ($q) => $q->where('status', 'dikirim')])
            ->orderBy('kode')->get()
            ->filter(fn ($k) => $k->aktif())->values();     // hanya kurir aktif

        // Zona yang sedang dibawa tiap kurir, dihitung dari paket berstatus Dikirim
        $kurir->each(fn ($k) => $k->zona_dibawa = $k->paket->pluck('zona')->map(fn ($z) => (int) $z)->unique()->sort()->values()->all());

        $jumlahSemua = $kurir->count();

        if ($zona) {
            // Hanya tampilan: kurir yang sudah membawa paket zona itu, atau yang masih kosong.
            // Aturan penugasan (batas 20, kurir nonaktif) tidak berubah.
            $kurir = $kurir->filter(fn ($k) => $k->zona_dibawa === [] || in_array($zona, $k->zona_dibawa, true))->values();
        }

        return view('penugasan.create', compact('paket', 'kurir', 'zona', 'jumlahSemua'));
    }

    public function store(PenugasanRequest $request, Paket $paket, PenugasanService $service)
    {
        $kurir = Kurir::findOrFail($request->kurir_id);
        $service->tugaskan($paket, $kurir, $request->user(), $request->catatan);

        return redirect()->route('paket.show', $paket)->with('sukses', "Paket ditugaskan ke {$kurir->kode}.");
    }
}

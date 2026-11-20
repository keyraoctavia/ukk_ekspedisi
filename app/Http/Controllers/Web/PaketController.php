<?php

namespace App\Http\Controllers\Web;

use App\Enums\StatusPaket;
use App\Http\Controllers\Controller;
use App\Http\Requests\HitungOngkirRequest;
use App\Http\Requests\StorePaketRequest;
use App\Http\Requests\LengkapiBeratRequest;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\TarifZona;
use App\Services\PaketService;
use Illuminate\Http\Request;

class PaketController extends Controller
{
    public function index(Request $request)
    {
        $status = StatusPaket::tryFrom((string) $request->status);

        $daftar = Paket::with(['pengirim', 'kurir.user'])
            // O4: waktu masuk Transit, dimuat sekali supaya penanda "tertahan" tidak N+1
            ->withMax(['riwayat as transit_sejak' => fn ($q) => $q->where('status_baru', 'transit')], 'waktu')
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->q;
                $query->where(fn ($w) => $w->where('no_resi', 'like', "%{$kata}%")
                    ->orWhere('penerima_nama', 'like', "%{$kata}%"));
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($request->boolean('tertahan'), fn ($query) => $query->tertahan())
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('paket.index', compact('daftar'));
    }

    public function create()
    {
        $pelanggan = Pelanggan::orderBy('nama')->get(['id', 'nama', 'telepon']);

        return view('paket.create', compact('pelanggan'));
    }

    // Pratinjau biaya untuk form (JSON). Nilai final tetap dihitung ulang di server saat simpan. /
    public function hitungOngkir(HitungOngkirRequest $request, PaketService $service)
    {
        return response()->json($service->hitung($request->validated()));
    }

    public function store(StorePaketRequest $request, PaketService $service)
    {
        $paket = $service->buat($request->validated(), $request->user());

        return redirect()->route('paket.struk', $paket)
            ->with('sukses', "Paket {$paket->no_resi} berhasil dicatat. Serahkan struk ke pengirim.");
    }

    public function show(Paket $paket)
    {
        $paket->load(['pengirim', 'kurir.user', 'riwayat.pelaku', 'tarifZona']);

        return view('paket.show', compact('paket'));
    }

    public function struk(Paket $paket)
    {
        $paket->load('pengirim');

        return view('paket.struk', compact('paket'));
    }

    public function berat(Paket $paket)
    {
    abort_unless($paket->perlu_verifikasi, 404);

    return view('paket.berat', [
        'paket' => $paket,
        'tarif' => TarifZona::orderBy('zona')->get(),
    ]);
    }

    public function simpanBerat(LengkapiBeratRequest $request, Paket $paket, PaketService $service)
    {
    $p = $service->lengkapiBerat(
        $paket,
        (float) $request->berat_aktual,
        $request->filled('zona_manual') ? (int) $request->zona_manual : null,
    );

    return redirect()->route('paket.show', $p)->with('sukses', sprintf(
        'Paket %s diverifikasi. Zona %d%s, berat tagih %d kg, ongkir Rp%s.',
        $p->no_resi,
        $p->zona,
        $p->zona_manual ? ' (zona manual)' : '',
        $p->berat_tagih,
        number_format((int) $p->ongkir, 0, ',', '.'),
    ));
    }
}

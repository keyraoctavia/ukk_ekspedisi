<?php

namespace App\Services;


use App\Enums\Peran;
use App\Enums\StatusPaket;
use App\Exceptions\Domain\AturanBisnisDilanggar;
use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\TarifZona;
use App\Models\User;
use App\Support\Teks;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ImporDataAwalService
{   
    // Dipakai HANYA bila Pusat Wilayah tidak memberi zona. Paketnya ditandai zona manual/
    private const ZONA_CADANGAN = [
        'bandung' => 1, 'cimahi' => 1, 'soreang' => 1,
        'bogor' => 2, 'bekasi' => 2, 'cirebon' => 2, 'garut' => 2, 'sukabumi' => 2, 'tasikmalaya' => 2,
        'jakarta' => 3, 'medan' => 3, 'semarang' => 3, 'surabaya' => 3, 'tangerang' => 3, 'yogyakarta' => 3,
    ];

    // SESUAIKAN dengan header CSV klien. Kunci = nama baku, nilai = nama header yang dikenali (huruf kecil)
    private const ALIAS_KURIR = [
        'kode'    => ['kode', 'kode_kurir', 'id_kurir'],
        'nama'    => ['nama', 'nama_kurir'],
        'telepon' => ['telepon', 'no_telepon', 'no_hp', 'hp', 'telp'],
    ];

    private const ALIAS_PELANGGAN = [
        'nama'    => ['nama', 'nama_pelanggan', 'pelanggan'],
        'telepon' => ['telepon', 'no_telepon', 'no_hp', 'hp', 'telp'],
    ];

    private const ALIAS_PAKET = [
        'no_resi'            => ['no_resi', 'resi', 'nomor_resi'],
        'tanggal_terima'     => ['tanggal_terima', 'tanggal_masuk', 'tgl_terima'],
        'pengirim'           => ['pengirim', 'nama_pengirim', 'pelanggan'],
        'telepon_pengirim'   => ['telepon_pengirim', 'hp_pengirim'],
        'penerima_nama'      => ['nama_penerima', 'penerima', 'penerima_nama'],
        'penerima_telepon'   => ['telepon_penerima', 'hp_penerima', 'penerima_telepon'],
        'penerima_alamat'    => ['alamat_penerima', 'alamat', 'penerima_alamat'],
        'kota_tujuan'        => ['kota_tujuan', 'kota'],
        'berat'              => ['berat', 'berat_kg', 'berat_aktual'],
        'layanan'            => ['layanan'],
        'cod'                => ['cod'],
        'nilai_cod'          => ['nilai_cod', 'cod_nilai'],
        'status'             => ['status'],
        'kode_kurir'         => ['kode_kurir', 'kurir', 'id_kurir'],
        'zona'               => ['zona'],
        'jumlah_gagal_kirim' => ['jumlah_gagal_kirim', 'gagal_kirim'],
    ];

    private array $cacheZona = [];

    public function __construct(
        private PusatWilayahService $pusat,
        private OngkirService $ongkir,
    ) {
    }

    // Urutan: kurir, pelanggan, paket (paket butuh keduanya). Tiap berkas satu transaksi /
    public function jalankan(string $kurirPath, string $pelangganPath, string $paketPath): array
    {
        $kurir     = $this->bacaCsv($kurirPath, self::ALIAS_KURIR, ['kode', 'telepon']);
        $pelanggan = $this->bacaCsv($pelangganPath, self::ALIAS_PELANGGAN, ['nama', 'telepon']);
        $paket     = $this->bacaCsv($paketPath, self::ALIAS_PAKET, ['no_resi', 'tanggal_terima', 'kota_tujuan']);

        return [
            'kurir'     => DB::transaction(fn () => $this->imporKurir($kurir)),
            'pelanggan' => DB::transaction(fn () => $this->imporPelanggan($pelanggan)),
            'paket'     => DB::transaction(fn () => $this->imporPaket($paket)),
        ];
    }

    private function imporKurir(array $baris): array
    {
        $r = $this->ringkasan();

        foreach ($baris as $b) {
            $r['dibaca']++;
            $kode = strtoupper($b['kode'] ?? '');
            $telepon = TeleponService::normalisasi($b['telepon'] ?? '');

            if ($kode === '' || $telepon === null) {
                $r['bermasalah'][] = "Baris {$b['_baris']}: ".($kode === '' ? 'kode kurir kosong' : TeleponService::alasanTidakValid($b['telepon'] ?? ''));
                continue;
            }

            // akun login dibuat tanpa password; password sementara diisi KurirAkunSeeder
            $user = User::firstOrCreate(['username' => $kode], [
                'nama' => Teks::rapikanNama($b['nama'] ?? $kode), 'peran' => Peran::Kurir,
                'aktif' => true, 'wajib_ganti_password' => false,
            ]);
            Kurir::updateOrCreate(['kode' => $kode], ['user_id' => $user->id, 'telepon' => $telepon]);
            $r['disimpan']++;
        }

        return $r;
    }

    private function imporPelanggan(array $baris): array
    {
        $r = $this->ringkasan();

        foreach ($baris as $b) {
            $r['dibaca']++;
            $nama = Teks::rapikanNama($b['nama'] ?? '');
            $telepon = TeleponService::normalisasi($b['telepon'] ?? '');

            if ($nama === '' || $telepon === null) {
                $r['bermasalah'][] = "Baris {$b['_baris']}: ".($nama === '' ? 'nama kosong' : TeleponService::alasanTidakValid($b['telepon'] ?? ''));
                continue;
            }

            Pelanggan::firstOrCreate(['nama' => $nama, 'telepon' => $telepon]);
            $r['disimpan']++;
        }

        return $r;
    }

    private function imporPaket(array $baris): array
    {
        $r = $this->ringkasan();
        $dilihat = [];

        foreach ($baris as $b) {
            $r['dibaca']++;
            $no = $b['_baris'];
            $resi = strtoupper($b['no_resi'] ?? '');

            if ($resi === '') {
                $r['bermasalah'][] = "Baris $no: nomor resi kosong";
                continue;
            }

            // resi ganda DALAM berkas: baris pertama dipakai, sisanya dilewati
            if (isset($dilihat[$resi])) {
                $r['resi_ganda']++;
                continue;
            }
            $dilihat[$resi] = true;

            // resi yang sudah ada di database (impor diulang): tidak digandakan
            if (Paket::where('no_resi', $resi)->exists()) {
                $r['sudah_ada']++;
                continue;
            }

            try {
                $dibuat = $this->buatPaket($b, $resi, $alasan);
            } catch (\Throwable $e) {
                $dibuat = null;
                $alasan = $e->getMessage();
            }

            if (! $dibuat) {
                $r['bermasalah'][] = "Baris $no ($resi): $alasan";
                continue;
            }

            $r['disimpan']++;
            if ($dibuat->perlu_verifikasi) {
                $r['perlu_verifikasi']++;
            }
        }

        return $r;
    }

    private function buatPaket(array $b, string $resi, ?string &$alasan): ?Paket
    {
        $tanggal = $this->tanggal($b['tanggal_terima'] ?? '');
        if (! $tanggal) {
            $alasan = 'tanggal_terima tidak dapat dibaca';
            return null;
        }

        $kota = Teks::rapikanNama($b['kota_tujuan'] ?? '');
        if ($kota === '') {
            $alasan = 'kota tujuan kosong';
            return null;
        }

        $teleponPenerima = TeleponService::normalisasi($b['penerima_telepon'] ?? '');
        if ($teleponPenerima === null) {
            $alasan = 'telepon penerima: '.TeleponService::alasanTidakValid($b['penerima_telepon'] ?? '');
            return null;
        }

        [$zona, $zonaManual] = $this->zonaUntuk($kota, $b['zona'] ?? null);
        if ($zona === null) {
            $alasan = "zona kota $kota tidak dapat ditentukan";
            return null;
        }

        $pengirim = $this->cariPengirim($b);
        if (! $pengirim) {
            $alasan = 'pengirim tidak ditemukan';
            return null;
        }

        $status = $this->status($b['status'] ?? '');
        if (! $status) {
            $alasan = 'status tidak dikenal: '.($b['status'] ?? '');
            return null;
        }

        $kodeKurir = strtoupper($b['kode_kurir'] ?? '');

        // Diterima dan Transit tidak boleh punya kurir (state diagram: kurir_id = NULL).
        // Kode kurir pada baris seperti itu di CSV diabaikan.
        $sudahDibawaKurir = in_array($status, [
            StatusPaket::Dikirim, StatusPaket::Terkirim, StatusPaket::GagalKirim, StatusPaket::Retur,
        ], true);
        $kurir = ($sudahDibawaKurir && $kodeKurir !== '') ? Kurir::where('kode', $kodeKurir)->first() : null;

        if ($status === StatusPaket::Dikirim && ! $kurir) {
            $alasan = 'status Dikirim tetapi kurir tidak ditemukan';
            return null;
        }

        // berat kosong: tetap disimpan, ditandai perlu verifikasi, ongkir dikosongkan
        $berat = str_replace(',', '.', $b['berat'] ?? '');
        $berat = is_numeric($berat) && (float) $berat > 0 ? (float) $berat : null;

        $tarif = TarifZona::findOrFail($zona)->tarif_per_kg;
        $layanan = str_contains(strtolower($b['layanan'] ?? ''), 'express') ? 'express' : 'reguler';
        $beratTagih = $berat !== null ? $this->ongkir->beratTagih($berat) : null;
        $ongkir = $beratTagih !== null ? $this->ongkir->ongkir($tarif, $beratTagih, \App\Enums\Layanan::from($layanan)) : null;

        $nilaiCod = (int) preg_replace('/\D/', '', $b['nilai_cod'] ?? '');
        $cod = $nilaiCod > 0;
        $gagal = match (true) {
            is_numeric($b['jumlah_gagal_kirim'] ?? null) => min(2, (int) $b['jumlah_gagal_kirim']),
            $status === StatusPaket::Retur              => 2,    // aturan: Retur hanya setelah gagal dua kali
            $status === StatusPaket::GagalKirim         => 1,
            default                                     => 0,
        };

        $paket = Paket::create([
            'no_resi'                 => $resi,
            'tanggal_masuk'           => $tanggal->toDateString(),        // dari kolom tanggal_terima
            'pengirim_id'             => $pengirim->id,
            'penerima_nama'           => Teks::rapikanNama($b['penerima_nama'] ?? '') ?: '-',
            'penerima_telepon'        => $teleponPenerima,
            'penerima_alamat'         => $b['penerima_alamat'] ?? '' ?: '-',
            'kota_tujuan'             => $kota,
            'zona'                    => $zona,
            'zona_manual'             => $zonaManual,
            'berat_aktual'            => $berat,
            'berat_tagih'             => $beratTagih,
            'perlu_verifikasi'        => $berat === null,
            'layanan'                 => $layanan,
            'tarif_per_kg_saat_input' => $tarif,
            'ongkir'                  => $ongkir,
            'cod'                     => $cod,
            'nilai_cod'               => $cod ? $nilaiCod : 0,
            'biaya_cod'               => $this->ongkir->biayaCod($cod ? $nilaiCod : 0),
            'status'                  => $status,
            'jumlah_gagal_kirim'      => $gagal,
            'kurir_id'                => $kurir?->id,
            'disetor_pada'            => ($status === StatusPaket::Terkirim && $cod) ? $tanggal : null,   // historis Terkirim dianggap sudah disetor
        ]);

        $paket->riwayat()->create([
            'status_lama'  => null,
            'status_baru'  => $status,
            'pelaku_id'    => null,
            'pelaku_peran' => null,
            'catatan'      => 'Impor data awal',
            'waktu'        => $tanggal,
        ]);

        return $paket;
    }

    private function cariPengirim(array $b): ?Pelanggan
    {
        $nama = Teks::rapikanNama($b['pengirim'] ?? '');
        if ($nama === '') {
            return null;
        }

        $ada = Pelanggan::where('nama', $nama)->first();
        if ($ada) {
            return $ada;
        }

        $telepon = TeleponService::normalisasi($b['telepon_pengirim'] ?? '');

        return $telepon ? Pelanggan::create(['nama' => $nama, 'telepon' => $telepon]) : null;
    }

    /** @return array{0: ?int, 1: bool} [zona, ditandai zona manual] */
    private function zonaUntuk(string $kota, ?string $zonaCsv): array
    {
        if (in_array($zonaCsv, ['1', '2', '3'], true)) {
            return [(int) $zonaCsv, false];
        }

        $kunci = strtolower($kota);
        if (! array_key_exists($kunci, $this->cacheZona)) {
            $zona = $this->pusat->cariZona($kota)['zona'];

            $this->cacheZona[$kunci] = $zona !== null
                ? [$zona, false]
                : (isset(self::ZONA_CADANGAN[$kunci]) ? [self::ZONA_CADANGAN[$kunci], true] : [null, false]);
        }

        return $this->cacheZona[$kunci];
    }

    private function status(string $s): ?StatusPaket
    {
        $k = str_replace([' ', '-'], '_', strtolower(trim($s)));

        return $k === '' ? StatusPaket::Diterima : StatusPaket::tryFrom($k);
    }

    private function tanggal(string $s): ?Carbon
    {
        $s = trim($s);
        if ($s === '') {
            return null;
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd/m/y'] as $format) {
            try {
                $d = Carbon::createFromFormat($format, $s);
                if ($d && $d->format($format) === $s) {
                    return $d->startOfDay();
                }
            } catch (\Throwable) {
            }
        }
        try {
            return Carbon::parse($s)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function ringkasan(): array
    {
        return ['dibaca' => 0, 'disimpan' => 0, 'resi_ganda' => 0, 'sudah_ada' => 0, 'perlu_verifikasi' => 0, 'bermasalah' => []];
    }

    // Baca CSV: deteksi pemisah (, atau ;), buang BOM, petakan header lewat alias, lewati baris kosong /
    private function bacaCsv(string $path, array $alias, array $wajib): array
    {
        if (! is_file($path)) {
            throw new AturanBisnisDilanggar('Berkas tidak ditemukan: '.basename($path), 'CSV_TIDAK_VALID');
        }

        $h = fopen($path, 'r');
        $pertama = (string) fgets($h);
        rewind($h);
        $pemisah = substr_count($pertama, ';') > substr_count($pertama, ',') ? ';' : ',';

        $header = fgetcsv($h, 0, $pemisah);
        if (! $header) {
            throw new AturanBisnisDilanggar('Berkas kosong: '.basename($path), 'CSV_TIDAK_VALID');
        }

        $peta = [];
        foreach ($header as $i => $nama) {
            $nama = str_replace(' ', '_', strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $nama))));
            foreach ($alias as $baku => $daftar) {
                if (in_array($nama, $daftar, true)) {
                    $peta[$i] = $baku;
                    break;
                }
            }
        }
        foreach ($wajib as $w) {
            if (! in_array($w, $peta, true)) {
                fclose($h);
                throw new AturanBisnisDilanggar("Kolom wajib '$w' tidak ditemukan pada ".basename($path).'.', 'CSV_TIDAK_VALID');
            }
        }

        $hasil = [];
        $no = 1;
        while (($baris = fgetcsv($h, 0, $pemisah)) !== false) {
            $no++;
            if (count(array_filter($baris, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $item = ['_baris' => $no];
            foreach ($peta as $i => $baku) {
                $item[$baku] = isset($baris[$i]) ? trim((string) $baris[$i]) : '';
            }
            $hasil[] = $item;
        }
        fclose($h);

        return $hasil;
    }
}

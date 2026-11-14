<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PusatWilayahService
{
    /**
     * @return array{zona: ?int, alasan: ?string}
     *   alasan: null (ditemukan) | 'tidak_dikenal' (zona null) | 'tidak_tersedia' (layanan mati / API key ditolak)
     */
    public function cariZona(string $kota): array
    {
        $url  = config('pusat_wilayah.url');
        $key  = config('pusat_wilayah.api_key');
        $kota = trim($kota);

        if (blank($url) || blank($key) || $kota === '') {
            return ['zona' => null, 'alasan' => 'tidak_tersedia'];
        }

        try {
            $res = Http::acceptJson()
                ->withHeaders(['X-API-Key' => $key])
                ->timeout(config('pusat_wilayah.timeout'))
                ->get(rtrim($url, '/').'/wilayah', ['kota' => $kota]);
        } catch (\Throwable $e) {                       // mati, timeout, DNS, SSL
            Log::warning('Pusat Wilayah tidak dapat dihubungi: '.$e->getMessage());

            return ['zona' => null, 'alasan' => 'tidak_tersedia'];
        }

        if ($res->failed()) {                           // 401 API key salah, 400, 5xx
            Log::warning('Pusat Wilayah merespons '.$res->status());

            return ['zona' => null, 'alasan' => 'tidak_tersedia'];
        }

        $zona = $res->json('zona');

        return in_array($zona, [1, 2, 3], true)
            ? ['zona' => $zona, 'alasan' => null]
            : ['zona' => null, 'alasan' => 'tidak_dikenal'];     // "zona": null
    }
}
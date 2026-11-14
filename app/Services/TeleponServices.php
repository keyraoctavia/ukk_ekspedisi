<?php

namespace App\Services;

class TeleponServices
{
    public static function normalisasi(string $nomor): ?string
    {
        $nomor = trim($nomor);
        if ($nomor === '' || preg_match('/[A-Za-z]/', $nomor)) {
            return null;                                   // kosong / berisi huruf
        }
        $d = preg_replace('/[^\d+]/', '', $nomor);         // buang spasi, -, ()
        if (str_starts_with($d, '+62')) {
            $d = '0'.substr($d, 3);
        } elseif (str_starts_with($d, '62')) {
            $d = '0'.substr($d, 2);
        }
        $d = preg_replace('/\D/', '', $d);

        return preg_match('/^08\d{8,11}$/', $d) ? $d : null;   // 10-13 digit, diawali 08
    }

    /** Alasan penolakan untuk pesan error yang jelas. */
    public static function alasanTidakValid(string $nomor): string
    {
        if (preg_match('/[A-Za-z]/', $nomor)) {
            return 'Nomor telepon tidak boleh berisi huruf.';
        }
        $digit = strlen(preg_replace('/\D/', '', $nomor));
        if ($digit < 10) {
            return 'Nomor telepon minimal 10 digit.';
        }
        if ($digit > 15) {
            return 'Nomor telepon terlalu panjang.';
        }
        return 'Format nomor telepon tidak valid. Gunakan 08..., 62..., atau +62....';
    }

    /** Dipakai cek resi publik: 7 digit awal tampil, sisanya bintang. */
    public static function samarkan(string $nomor): string
    {
        $n = self::normalisasi($nomor) ?? $nomor;
        return substr($n, 0, 7).str_repeat('*', max(0, strlen($n) - 7));
    }
}
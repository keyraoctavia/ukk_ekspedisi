<?php

namespace App\Support;

class Teks
{
     public static function rapikanNama(string $nama): string
    {
        $nama = trim(preg_replace('/\s+/', ' ', $nama));
        return mb_convert_case($nama, MB_CASE_TITLE, 'UTF-8');
    }
}
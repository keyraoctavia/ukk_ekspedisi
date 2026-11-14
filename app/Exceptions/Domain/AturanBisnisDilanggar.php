<?php

namespace App\Exceptions\Domain;

use RuntimeException;

class AturanBisnisDilanggar extends RuntimeException
{
    public function __construct(string $message, public readonly string $kode = 'ATURAN_BISNIS')
    {
        parent::__construct($message);
    }
}
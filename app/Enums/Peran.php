<?php

namespace App\Enums;

enum Peran: string
{
    case Admin   = 'admin';
    case Manajer = 'manajer';
    case Kurir   = 'kurir';
}
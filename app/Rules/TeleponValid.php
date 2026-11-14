<?php

namespace App\Rules;

use App\Services\TeleponService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class TeleponValid implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (TeleponService::normalisasi((string) $value) === null){
            $fail(TeleponService::alasanTidakValid((string) $value));
        }
    }
}

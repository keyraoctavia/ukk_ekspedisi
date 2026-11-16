<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Paket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PaketPolicy
{
    // Kurir hanya boleh membuka atau mengubah paket miliknya sendiri. /
    public function aksesKurir(User $user, Paket $paket): Response
    {
        return $user->peran === Peran::Kurir && $paket->kurir?->user_id === $user->id
            ? Response::allow()
            : Response::deny('Paket ini bukan milik Anda.');
    }
}
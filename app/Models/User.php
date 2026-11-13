<?php

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'username',
        'nama',
        'password_hash',
        'peran',
        'aktif',
        'wajib_ganti_password',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'password_hash'        => 'hashed',
            'aktif'                => 'boolean',
            'wajib_ganti_password' => 'boolean',
            'peran'                => Peran::class,
        ];
    }

    // Kolom password di database bernama password_hash (sesuai ERD)
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    public function kurir(): HasOne
    {
        return $this->hasOne(Kurir::class, 'user_id');
    }

    public function adalah(Peran $peran): bool
    {
        return $this->peran === $peran;
    }
}
<?php

namespace Database\Factories;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'username'             => fake()->unique()->userName(),
            'nama'                 => fake()->name(),
            'password_hash'        => 'Password12345', // di-hash otomatis oleh cast 'hashed'
            'peran'                => Peran::Admin,
            'aktif'                => true,
            'wajib_ganti_password' => false,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['peran' => Peran::Admin]);
    }

    public function manajer(): static
    {
        return $this->state(fn () => ['peran' => Peran::Manajer]);
    }

    public function kurir(): static
    {
        return $this->state(fn () => ['peran' => Peran::Kurir]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => ['aktif' => false]);
    }
}
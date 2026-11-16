<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class KurirFactory extends Factory
{
    public function definition(): array
    {
        $kode = 'KUR-'.str_pad((string) fake()->unique()->numberBetween(1, 99), 2, '0', STR_PAD_LEFT);

        return [
            'user_id'     => fn () => User::factory()->kurir()->create([
                'username'      => $kode,
                'password_hash' => 'Sementara1',
            ])->id,
            'kode'        => $kode,
            'telepon'     => '0812'.fake()->numerify('########'),
            'batas_paket' => 20,
        ];
    }
}
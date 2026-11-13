<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class KurirAkunSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {   
    User::where('peran', 'kurir')->whereNull('password_hash')->each(function (User $u) {
        $u->update([
            'password_hash' => 'Kurir#2026',   // password sementara, tulis di README
            'wajib_ganti_password' => true,
        ]);
    });
    }
}

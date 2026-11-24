<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;


class StafSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
    User::updateOrCreate(['username' => 'admin.rina'], [
        'nama' => 'Rina Kusuma',
        'password_hash' => 'Admin12345',      // cast 'hashed' pada model
        'peran' => 'admin',
        'aktif' => true,
        'wajib_ganti_password' => false,
    ]);
    User::updateOrCreate(['username' => 'manajer.dedi'], [
        'nama' => 'Dedi',
        'password_hash' => 'Manajer12345',
        'peran' => 'manajer',
        'aktif' => true,
        'wajib_ganti_password' => false,
    ]);
    User::updateOrCreate(['username' => 'admin.key'], [
        'nama' => 'Keyra',
        'password_hash' => 'Admin12345',      // cast 'hashed' pada model
        'peran' => 'admin',
        'aktif' => true,
        'wajib_ganti_password' => false,
    ]);
    }
}

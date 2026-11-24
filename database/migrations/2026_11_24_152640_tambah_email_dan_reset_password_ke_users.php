<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// O5: email (boleh kosong) dan kode reset password sekali pakai untuk kurir
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 100)->nullable()->unique()->after('nama');
            $table->string('reset_kode_hash')->nullable()->after('wajib_ganti_password');
            $table->dateTime('reset_kadaluarsa_pada')->nullable()->after('reset_kode_hash');
            $table->unsignedTinyInteger('reset_percobaan')->default(0)->after('reset_kadaluarsa_pada');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn(['email', 'reset_kode_hash', 'reset_kadaluarsa_pada', 'reset_percobaan']);
        });
    }
};

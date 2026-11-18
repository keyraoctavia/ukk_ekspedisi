<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
    Schema::create('tarif_riwayat', function (Blueprint $table) {
        $table->id();
        $table->unsignedTinyInteger('zona');
        $table->unsignedInteger('tarif_lama');
        $table->unsignedInteger('tarif_baru');
        $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
        $table->dateTime('waktu')->useCurrent();

        $table->foreign('zona')->references('zona')->on('tarif_zona')->restrictOnDelete();
        $table->index(['zona', 'waktu']);
    });
    }  

    public function down(): void
    {
    Schema::dropIfExists('tarif_riwayat');
    }
};

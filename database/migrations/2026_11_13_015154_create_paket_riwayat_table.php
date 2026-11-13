<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $status = ['diterima', 'transit', 'dikirim', 'terkirim', 'gagal_kirim', 'retur'];

        Schema::create('paket_riwayat', function (Blueprint $table) use ($status) {
            $table->id();
            $table->foreignId('paket_id')->constrained('paket')->restrictOnDelete();
            $table->enum('status_lama', $status)->nullable();
            $table->enum('status_baru', $status);
            $table->foreignId('pelaku_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('pelaku_peran', ['admin', 'kurir'])->nullable();
            $table->text('catatan')->nullable();
            $table->dateTime('waktu')->useCurrent();
            $table->index(['paket_id', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paket_riwayat');
    }
};
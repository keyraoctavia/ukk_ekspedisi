<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket', function (Blueprint $table) {
            $table->id();
            $table->string('no_resi', 20)->unique();
            $table->date('tanggal_masuk')->index();
            $table->foreignId('pengirim_id')->constrained('pelanggan')->restrictOnDelete();
            $table->string('penerima_nama', 100);
            $table->string('penerima_telepon', 15);
            $table->text('penerima_alamat');
            $table->string('kota_tujuan', 100);
            $table->unsignedTinyInteger('zona');
            $table->boolean('zona_manual')->default(false);
            $table->decimal('berat_aktual', 8, 2)->nullable();
            $table->unsignedInteger('berat_tagih')->nullable();
            $table->boolean('perlu_verifikasi')->default(false);
            $table->enum('layanan', ['reguler', 'express'])->default('reguler');
            $table->unsignedInteger('tarif_per_kg_saat_input')->nullable();
            $table->unsignedInteger('ongkir')->nullable();
            $table->boolean('cod')->default(false);
            $table->unsignedBigInteger('nilai_cod')->default(0);
            $table->unsignedInteger('biaya_cod')->default(0);
            $table->enum('status', ['diterima', 'transit', 'dikirim', 'terkirim', 'gagal_kirim', 'retur'])->default('diterima');
            $table->unsignedTinyInteger('jumlah_gagal_kirim')->default(0);
            $table->foreignId('kurir_id')->nullable()->constrained('kurir')->restrictOnDelete();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('disetor_pada')->nullable();
            $table->foreignId('disetor_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->foreign('zona')->references('zona')->on('tarif_zona')->restrictOnDelete();
            $table->index('status');
            $table->index(['kurir_id', 'status']);
            $table->index(['cod', 'status', 'disetor_pada']);
        });

        DB::statement('ALTER TABLE paket ADD CONSTRAINT chk_paket_gagal CHECK (jumlah_gagal_kirim <= 2)');
        DB::statement("ALTER TABLE paket ADD CONSTRAINT chk_paket_kurir CHECK (status <> 'dikirim' OR kurir_id IS NOT NULL)");
        DB::statement('ALTER TABLE paket ADD CONSTRAINT chk_paket_cod CHECK (cod = 0 OR nilai_cod > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('paket');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_zona', function (Blueprint $table) {
            $table->unsignedTinyInteger('zona')->primary();
            $table->string('nama_zona', 50);
            $table->unsignedInteger('tarif_per_kg');
            $table->foreignId('diubah_oleh')->nullable()
                  ->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at')->nullable();
        });

        DB::statement('ALTER TABLE tarif_zona ADD CONSTRAINT chk_tarif_positif CHECK (tarif_per_kg > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_zona');
    }
};
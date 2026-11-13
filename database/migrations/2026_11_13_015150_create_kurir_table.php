<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kurir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()
            ->unique()
            ->connstrained('users')
            ->restrictOnDelete();
            $table->string('kode',10)->unique();
            $table->string('telepon',15);
            $table->unsignedTinyInteger('batas_paket')->default(20);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kurir');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paket', function (Blueprint $table) {
            // O1: berat volumetrik (dimensi dalam cm)
            $table->decimal('panjang', 6, 1)->nullable()->after('berat_tagih');
            $table->decimal('lebar', 6, 1)->nullable()->after('panjang');
            $table->decimal('tinggi', 6, 1)->nullable()->after('lebar');
            $table->decimal('berat_volumetrik', 8, 2)->nullable()->after('tinggi');

            // O2: asuransi opsional
            $table->boolean('asuransi')->default(false)->after('biaya_cod');
            $table->unsignedBigInteger('nilai_barang')->default(0)->after('asuransi');
            $table->unsignedInteger('biaya_asuransi')->default(0)->after('nilai_barang');
        });
    }

    public function down(): void
    {
        Schema::table('paket', function (Blueprint $table) {
            $table->dropColumn([
                'panjang', 'lebar', 'tinggi', 'berat_volumetrik',
                'asuransi', 'nilai_barang', 'biaya_asuransi',
            ]);
        });
    }
};

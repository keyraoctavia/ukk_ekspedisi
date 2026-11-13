<?php

namespace App\Models;

use App\Enums\Layanan;
use App\Enums\StatusPaket;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paket extends Model
{
    use HasFactory;
    protected $table = 'paket';
    protected $guarded = ['id'];

    protected function casts():array
    {
        return[
            'tanggal_masuk' => 'date',
            'status' => StatusPaket::class,
            'layanan' => Layanan::class,
            'zona_manual' => 'boolean',
            'perlu_verifikasi' =>'boolean', 'cod' => 'boolean',
            'berat_aktual'=> 'decimal:2',
            'disetor_pada'=> 'datetime', 
        ];
    }

    public function pengirim(): BelongsTo { 
        return $this->belongsTo(Pelanggan::class, 'pengirim_id'); }

    public function kurir(): BelongsTo { 
        return $this->belongsTo(Kurir::class); }

    public function tarifZona(): BelongsTo { 
        return $this->belongsTo(TarifZona::class, 'zona', 'zona');}

    public function riwayat(): HasMany { 
        return $this->hasMany(PaketRiwayat::class)->orderBy('waktu')->orderBy('id'); }

    public function pencatat(): BelongsTo { 
        return $this->belongsTo(User::class, 'dicatat_oleh'); }

    public function penyetor(): BelongsTo { 
        return $this->belongsTo(User::class, 'disetor_oleh'); }

    public function bolehKirimUlang(): bool { 
        return $this->status === StatusPaket::GagalKirim && $this->jumlah_gagal_kirim < 2; }

    public function bolehRetur(): bool { 
        return $this->status === StatusPaket::GagalKirim && $this->jumlah_gagal_kirim >= 2; }

    public function sudahDisetor(): bool { 
        return $this->disetor_pada !== null; }

    public function totalBayarLoket(): int {
         return (int) $this->ongkir + (int) $this->biaya_cod; }
}

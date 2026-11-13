<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kurir extends Model
{
    use HasFactory;
    protected $table='kurir';
    protected $fillable= ['user_id','kode','telepon','batas_paket'];
    
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function paket(): HasMany {
        return $this->hasMany(Paket::class, 'kurir_id');
    }

    public function aktif(): bool { 
        return (bool) $this->user?->aktif;
    }

    public function jumlahPaketDikirim(): int {
         return $this->paket()->where('status', 'dikirim')->count(); 
    }

    public function bisaDitugaskan(): bool { 
        return $this->aktif() && $this->jumlahPaketDikirim() < $this->batas_paket; 
    }

    public function totalCodBelumDisetor(): int
    {
        return (int) $this->paket()->where('cod', true)->where('status', 'terkirim')
                    ->whereNull('disetor_pada')->sum('nilai_cod');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TarifZona extends Model
{
    protected $table = 'tarif_zona';
    protected $primaryKey = 'zona';
    public $incrementing =false;
    const CREATED_AT = null;
    protected $fillable =[
        'zona',
        'nama_zona',
        'tarif_per_kg',
        'diubah_oleh'
    ];

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class,'diubah_oleh');
    }

    public function paket(): HasMany
    {
    return $this->hasMany(Paket::class, 'zona', 'zona');
    }
}

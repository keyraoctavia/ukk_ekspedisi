<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarifRiwayat extends Model
{
    protected $table = 'tarif_riwayat';
    public $timestamps = false;
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['waktu' => 'datetime'];
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
<?php

namespace App\Models;

use App\Enums\StatusPaket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaketRiwayat extends Model
{
    protected $table ='paket_riwayat';
    public $timestamps = false;
    protected $guarded= ['id'];
    protected function casts():array
    {
        return['waktu' => 'datetime',
               'status_lama' => StatusPaket ::class, 
               'status_baru' => StatusPaket::class];
    }

    public function paket(): BelongsTo { 
        return $this->belongsTo(Paket::class); }

    public function pelaku(): BelongsTo { 
        return $this->belongsTo(User::class, 'pelaku_id'); }
}

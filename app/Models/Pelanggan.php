<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Pelanggan extends Model
{
    use HasFactory;
    protected $table='pelanggan';
    protected $fillable=['nama','telepon'];
    public function paket(): HasMany 
    {
        return $this->hasMany(Paket::class, 'pengirim_id');
    }
}

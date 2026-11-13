<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResiHarian extends Model
{
    protected $table = 'resi_harian';
    protected $primaryKey= 'tanggal';
    public $incrementing= false;
    protected $keyType= 'string';
    public $timestamps=false;
    protected $fillable = ['tanggal', 'nomor_terakhir'];
}

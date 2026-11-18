<?php

namespace App\Models;

use App\Enums\Layanan;
use App\Enums\StatusPaket;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paket extends Model
{
    use HasFactory;

    // O4: paket dianggap tertahan bila berada di status Transit lebih dari 3 hari
    public const BATAS_TERTAHAN_HARI = 3;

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
            'asuransi' => 'boolean',
            'berat_aktual'=> 'decimal:2',
            'berat_volumetrik' => 'decimal:2',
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

    // O2: asuransi ikut dibayar di loket
    public function totalBayarLoket(): int {
         return (int) $this->ongkir + (int) $this->biaya_cod + (int) $this->biaya_asuransi; }

    /**
     * O4: paket berstatus Transit yang sudah lebih dari 3 hari.
     * Waktu masuk Transit diambil dari paket_riwayat. Bila riwayat Transit tidak ada
     * (mis. data impor), dipakai updated_at sebagai cadangan.
     */
    public function scopeTertahan(Builder $query): Builder
    {
        $batas = now()->subDays(self::BATAS_TERTAHAN_HARI);

        return $query->where('status', StatusPaket::Transit->value)
            ->where(function (Builder $w) use ($batas) {
                $w->whereHas('riwayat', fn ($r) => $r->where('status_baru', 'transit')->where('waktu', '<', $batas))
                  ->orWhere(fn (Builder $x) => $x
                      ->whereDoesntHave('riwayat', fn ($r) => $r->where('status_baru', 'transit'))
                      ->where('updated_at', '<', $batas));
            });
    }

    // O4: kapan paket masuk Transit (null bila status bukan Transit).
    // Memakai atribut transit_sejak bila sudah dimuat lewat withMax() supaya tidak N+1.
    public function transitSejak(): ?CarbonInterface
    {
        if ($this->status !== StatusPaket::Transit) {
            return null;
        }

        $nilai = array_key_exists('transit_sejak', $this->attributes)
            ? $this->attributes['transit_sejak']
            : $this->riwayat()->reorder()->where('status_baru', 'transit')->max('waktu');

        return $nilai ? \Illuminate\Support\Carbon::parse($nilai) : $this->updated_at;
    }

    public function sedangTertahan(): bool
    {
        $sejak = $this->transitSejak();

        return $sejak !== null && $sejak->lt(now()->subDays(self::BATAS_TERTAHAN_HARI));
    }

    public function lamaTransitHari(): ?int
    {
        $sejak = $this->transitSejak();

        return $sejak ? (int) floor(abs($sejak->diffInDays(now()))) : null;
    }
}
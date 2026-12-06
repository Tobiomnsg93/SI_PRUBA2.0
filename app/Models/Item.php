<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama', 'kode', 'kategori', 'stok_total', 'stok_rusak',
        'kondisi', 'catatan_kondisi', 'lokasi', 'aktif',
    ];

    protected $casts = [
        'stok_total' => 'integer',
        'stok_rusak' => 'integer',
        'aktif'      => 'boolean',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function surveys(): HasMany
    {
        return $this->hasMany(BookingSurvey::class);
    }

    public function scopeBisaDipinjam(Builder $query): Builder
    {
        return $query->where('aktif', true)
            ->where('kondisi', 'baik')
            ->whereColumn('stok_rusak', '<', 'stok_total');
    }

    // Unit layak pakai (belum dikurangi booking yang beririsan)
    public function getStokLayakAttribute(): int
    {
        return max(0, $this->stok_total - $this->stok_rusak);
    }
}
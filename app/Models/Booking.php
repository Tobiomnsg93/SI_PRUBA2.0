<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'nama_peminjam', 'nim_peminjam', 'jenis',
        'room_id', 'item_id', 'jumlah',
        'tanggal', 'jam_mulai', 'jam_selesai', 'keperluan',
        'surat_pengajuan', 'nomor_surat_pengajuan',
        'status', 'catatan_tu', 'validator_id',
        'submitted_at', 'validated_at',
    ];

    protected $casts = [
        'tanggal'      => 'date',
        'jumlah'       => 'integer',
        'submitted_at' => 'datetime',
        'validated_at' => 'datetime',
    ];

    // Peminjam
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // TU yang memvalidasi
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validator_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BookingLog::class)->orderBy('created_at');
    }

    public function disposition(): HasOne
    {
        return $this->hasOne(Disposition::class);
    }

    public function survey(): HasOne
    {
        return $this->hasOne(BookingSurvey::class);
    }

    public function isRuangan(): bool
    {
        return $this->jenis === 'ruangan';
    }

    public function isBarang(): bool
    {
        return $this->jenis === 'barang';
    }
}
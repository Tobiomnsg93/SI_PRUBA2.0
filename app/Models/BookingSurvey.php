<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingSurvey extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id', 'user_id', 'item_id',
        'kondisi_setelah', 'jumlah_bermasalah',
        'fungsi_normal', 'kelengkapan_lengkap',
        'catatan', 'foto', 'ditindaklanjuti', 'catatan_tu',
    ];

    protected $casts = [
        'jumlah_bermasalah'   => 'integer',
        'fungsi_normal'       => 'boolean',
        'kelengkapan_lengkap' => 'boolean',
        'ditindaklanjuti'     => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    // Mahasiswa pengisi
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingLog extends Model
{
    use HasFactory;

    // Tabel booking_logs hanya punya created_at
    const UPDATED_AT = null;

    protected $fillable = ['booking_id', 'status', 'catatan', 'user_id'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    // Pelaku aksi
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
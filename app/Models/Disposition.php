<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Disposition extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id', 'nomor_surat', 'tanggal_surat', 'catatan',
        'signer_id', 'kode_verifikasi', 'diterbitkan_oleh',
    ];

    protected $casts = ['tanggal_surat' => 'date'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(Signer::class);
    }

    // TU yang menerbitkan surat
    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }
}
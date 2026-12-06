<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'nim', 'email', 'password', 'role', 'aktif'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'aktif' => 'boolean',
        ];
    }

    // Pengajuan yang dibuat user ini (mahasiswa)
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    // Pengajuan yang divalidasi user ini (TU)
    public function validatedBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'validator_id');
    }

    // Riwayat aksi user pada booking
    public function bookingLogs(): HasMany
    {
        return $this->hasMany(BookingLog::class);
    }

    // Surat disposisi yang diterbitkan user ini (TU)
    public function dispositions(): HasMany
    {
        return $this->hasMany(Disposition::class, 'diterbitkan_oleh');
    }

    // Survei yang diisi user ini (mahasiswa)
    public function surveys(): HasMany
    {
        return $this->hasMany(BookingSurvey::class);
    }

    public function isMahasiswa(): bool { return $this->role === 'mahasiswa'; }
    public function isTu(): bool        { return in_array($this->role, ['tu', 'admin'], true); }
}
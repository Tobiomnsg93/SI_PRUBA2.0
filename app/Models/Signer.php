<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Signer extends Model
{
    use HasFactory;

    protected $fillable = ['nama', 'jabatan', 'nip', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function dispositions(): HasMany
    {
        return $this->hasMany(Disposition::class);
    }
}
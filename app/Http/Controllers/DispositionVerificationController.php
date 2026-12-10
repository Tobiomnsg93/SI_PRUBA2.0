<?php

namespace App\Http\Controllers;

use App\Models\Disposition;

class DispositionVerificationController extends Controller
{
    public function show(string $kode)
    {
        $disposition = Disposition::with(['booking.room', 'booking.item', 'signer'])
            ->where('kode_verifikasi', $kode)
            ->first();

        if (!$disposition) {
            abort(404, 'Kode verifikasi tidak ditemukan.');
        }

        return response()->view('verification', ['disposition' => $disposition]);
    }
}

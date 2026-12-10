<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Disposition;
use Inertia\Inertia;

class TuReportController extends Controller
{
    public function reports()
    {
        $dispositions = Disposition::with(['booking.room', 'booking.item', 'signer'])
            ->latest('tanggal_surat')->get()->map(fn (Disposition $disposition) => [
                'id' => $disposition->id,
                'nomor' => $disposition->nomor_surat,
                'tanggal' => $disposition->tanggal_surat->format('d M Y'),
                'pemohon' => $disposition->booking?->nama_peminjam,
                'objek' => $disposition->booking?->jenis === 'ruangan'
                    ? $disposition->booking->room?->nama
                    : $disposition->booking->item?->nama,
                'penandatangan' => $disposition->signer?->nama,
                'kode' => $disposition->kode_verifikasi,
            ]);

        return Inertia::render('TU/Index', [
            'section' => 'reports',
            'title' => 'Laporan dan Arsip Surat',
            'dispositions' => $dispositions,
        ]);
    }
}

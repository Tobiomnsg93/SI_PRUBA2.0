<?php

namespace App\Support;

use App\Models\Booking;

class TuApplicationPresenter
{
    public static function toArray(Booking $booking): array
    {
        $booking->loadMissing(['room', 'item', 'user', 'disposition.signer']);

        return [
            'id' => $booking->id,
            'nama' => $booking->nama_peminjam,
            'nim' => $booking->nim_peminjam,
            'jenis' => $booking->jenis,
            'objek' => $booking->jenis === 'ruangan' ? $booking->room?->nama : $booking->item?->nama,
            'tanggal' => $booking->tanggal->format('d M Y'),
            'tanggal_iso' => $booking->tanggal->toDateString(),
            'jam' => substr($booking->jam_mulai, 0, 5) . ' - ' . substr($booking->jam_selesai, 0, 5),
            'jumlah' => $booking->jumlah,
            'keperluan' => $booking->keperluan,
            'nomor_surat' => $booking->nomor_surat_pengajuan,
            'surat_pengajuan' => $booking->surat_pengajuan,
            'status' => str($booking->status)->replace('_', ' ')->ucfirst()->value(),
            'status_raw' => $booking->status,
            'catatan' => $booking->catatan_tu,
            'disposition' => $booking->disposition ? [
                'nomor' => $booking->disposition->nomor_surat,
                'kode' => $booking->disposition->kode_verifikasi,
                'penandatangan' => $booking->disposition->signer?->nama,
            ] : null,
        ];
    }
}

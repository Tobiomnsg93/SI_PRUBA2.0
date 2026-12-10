<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function events(Request $request)
    {
        $from = $request->date('from')?->toDateString();
        $to = $request->date('to')?->toDateString();
        $jenis = $request->string('jenis')->toString();

        $query = Booking::with(['room', 'item', 'user'])
            ->when($from && $to, fn ($query) => $query->whereBetween('tanggal', [$from, $to]))
            ->when($jenis && in_array($jenis, ['ruangan', 'barang'], true), fn ($query) => $query->where('jenis', $jenis))
            ->whereIn('status', ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei']);

        $events = $query->get()->map(function (Booking $booking) use ($request) {
            $isOwner = $booking->user_id === $request->user()->id;
            $objek = $booking->jenis === 'ruangan' ? $booking->room?->nama : $booking->item?->nama;

            return [
                'id' => $booking->id,
                'title' => $objek . ($booking->jenis === 'barang' ? " ({$booking->jumlah})" : ''),
                'start' => $booking->tanggal->toDateString() . 'T' . substr($booking->jam_mulai, 0, 5),
                'end' => $booking->tanggal->toDateString() . 'T' . substr($booking->jam_selesai, 0, 5),
                'jenis' => $booking->jenis,
                'status' => $booking->status,
                'disetujui' => $booking->status === 'disetujui',
                'peminjam' => $request->user()->isTu() ? $booking->nama_peminjam : ($isOwner ? 'Saya' : null),
                'nim' => $request->user()->isTu() ? $booking->nim_peminjam : null,
                'keperluan' => $isOwner || $request->user()->isTu() ? $booking->keperluan : null,
            ];
        });

        return response()->json(['events' => $events]);
    }
}

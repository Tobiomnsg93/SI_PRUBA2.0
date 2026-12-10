<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TuCalendarController extends Controller
{
    public function calendar(Request $request)
    {
        $this->advanceFinishedBookings();
        $month = $request->string('month')->toString();
        $start = $month !== '' ? now()->createFromFormat('Y-m', $month)->startOfMonth() : now()->startOfMonth();
        $bookings = Booking::with(['room', 'item', 'user'])
            ->whereBetween('tanggal', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->whereIn('status', ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei'])
            ->orderBy('tanggal')->orderBy('jam_mulai')
            ->get()
            ->map(fn (Booking $booking) => [
                'id' => $booking->id,
                'nama' => $request->user()->isTu() ? $booking->nama_peminjam : ($booking->user_id === $request->user()->id ? 'Saya' : null),
                'nim' => $request->user()->isTu() ? $booking->nim_peminjam : null,
                'jenis' => $booking->jenis,
                'objek' => $booking->jenis === 'ruangan' ? $booking->room?->nama : $booking->item?->nama,
                'tanggal' => $booking->tanggal->toDateString(),
                'mulai' => substr($booking->jam_mulai, 0, 5),
                'selesai' => substr($booking->jam_selesai, 0, 5),
                'status' => str($booking->status)->replace('_', ' ')->ucfirst()->value(),
                'url' => $request->user()->isTu() ? route('tu.application', $booking) : null,
            ]);

        return Inertia::render('TU/Index', [
            'section' => 'calendar',
            'title' => 'Kalender Peminjaman',
            'calendarMonth' => $start->format('Y-m'),
            'calendarLabel' => $start->translatedFormat('F Y'),
            'bookings' => $bookings,
            'calendarRole' => $request->user()->isTu() ? 'tu' : 'mahasiswa',
        ]);
    }

    private function advanceFinishedBookings(): void
    {
        $now = now('Asia/Makassar');
        $bookings = Booking::where('status', 'disetujui')->get();

        foreach ($bookings as $booking) {
            $finishedAt = $booking->tanggal->copy()->setTimeFromTimeString($booking->jam_selesai);
            if ($now->lt($finishedAt)) {
                continue;
            }

            $booking->status = $booking->jenis === 'barang' ? 'menunggu_survei' : 'selesai';
            $booking->save();
            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => $booking->status,
                'catatan' => $booking->jenis === 'barang'
                    ? 'Peminjaman berakhir dan survei kondisi barang dapat diisi.'
                    : 'Peminjaman ruangan telah selesai.',
                'user_id' => null,
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSurvey;
use App\Models\Item;
use Carbon\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $hariIni = Carbon::today('Asia/Makassar');

        $antrian = Booking::with(['user', 'room', 'item'])
            ->where('status', 'menunggu')
            ->orderBy('submitted_at')
            ->limit(5)
            ->get()
            ->map(fn (Booking $booking) => [
                'id' => $booking->id,
                'nama' => $booking->nama_peminjam,
                'nim' => $booking->nim_peminjam,
                'tanggal' => $booking->tanggal->translatedFormat('d M/Y'),
                'jam' => substr($booking->jam_mulai, 0, 5) . ' - ' . substr($booking->jam_selesai, 0, 5),
                'objek' => $booking->jenis === 'ruangan' ? $booking->room?->nama : $booking->item?->nama,
            ]);

        $surveiTerbaru = BookingSurvey::with(['booking', 'item'])
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (BookingSurvey $survey) => [
                'id' => $survey->id,
                'barang' => $survey->item?->nama,
                'kondisi' => str($survey->kondisi_setelah)->replace('_', ' ')->ucfirst()->value(),
                'status' => $survey->ditindaklanjuti ? 'Tindak lanjut' : 'Belum',
            ]);

        $jadwalHariIni = Booking::with(['room', 'item'])
            ->whereDate('tanggal', $hariIni)
            ->whereIn('status', ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei'])
            ->orderBy('jam_mulai')
            ->limit(6)
            ->get()
            ->map(fn (Booking $booking) => [
                'id' => $booking->id,
                'objek' => $booking->jenis === 'ruangan' ? $booking->room?->nama : $booking->item?->nama,
                'jam' => substr($booking->jam_mulai, 0, 5) . ' - ' . substr($booking->jam_selesai, 0, 5),
                'status' => str($booking->status)->replace('_', ' ')->ucfirst()->value(),
            ]);

        return Inertia::render('Home', [
            'dashboardType' => 'tu',
            'stats' => [
                'menunggu' => Booking::where('status', 'menunggu')->count(),
                'disetujuiHariIni' => Booking::where('status', 'disetujui')->whereDate('tanggal', $hariIni)->count(),
                'surveiBelumDicek' => BookingSurvey::where('ditindaklanjuti', false)->count(),
                'barangRusak' => Item::sum('stok_rusak'),
            ],
            'antrian' => $antrian,
            'surveiTerbaru' => $surveiTerbaru,
            'jadwalHariIni' => $jadwalHariIni,
            'tanggalDashboard' => $hariIni->translatedFormat('l, d F Y'),
        ]);
    }
}

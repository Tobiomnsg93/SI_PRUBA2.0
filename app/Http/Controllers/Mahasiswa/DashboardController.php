<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Carbon\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = request()->user();
        $activeStatuses = ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei'];
        $bookings = $user->bookings()
            ->with(['room', 'item'])
            ->latest('submitted_at')
            ->limit(5)
            ->get();

        $recentBookings = $bookings->map(function (Booking $booking) use ($user) {
            $queuePosition = $booking->status === 'menunggu'
                ? Booking::where('status', 'menunggu')
                    ->where('submitted_at', '<', $booking->submitted_at)
                    ->count() + 1
                : null;

            return [
                'id' => $booking->id,
                'objek' => $booking->jenis === 'ruangan' ? $booking->room?->nama : $booking->item?->nama,
                'tanggal' => $booking->tanggal->translatedFormat('d M Y'),
                'jam' => substr($booking->jam_mulai, 0, 5) . ' - ' . substr($booking->jam_selesai, 0, 5),
                'status' => str($booking->status)->replace('_', ' ')->ucfirst()->value(),
                'antrian' => $queuePosition,
            ];
        });

        $surveiBelumDiisi = $user->bookings()
            ->where('status', 'menunggu_survei')
            ->whereDoesntHave('survey')
            ->exists();
        $pendingSurveyCount = $user->bookings()
            ->where('jenis', 'barang')
            ->where('status', 'menunggu_survei')
            ->whereDoesntHave('survey')
            ->count();

        $jadwalMendatang = $user->bookings()
            ->with(['room', 'item'])
            ->whereIn('status', $activeStatuses)
            ->whereDate('tanggal', '>=', Carbon::today('Asia/Makassar'))
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->limit(5)
            ->get()
            ->map(fn (Booking $booking) => [
                'id' => $booking->id,
                'objek' => $booking->jenis === 'ruangan' ? $booking->room?->nama : $booking->item?->nama,
                'tanggal' => $booking->tanggal->translatedFormat('d M Y'),
                'jam' => substr($booking->jam_mulai, 0, 5) . ' - ' . substr($booking->jam_selesai, 0, 5),
                'status' => str($booking->status)->replace('_', ' ')->ucfirst()->value(),
            ]);

        return Inertia::render('Home', [
            'dashboardType' => 'mahasiswa',
            'tanggalDashboard' => Carbon::today('Asia/Makassar')->translatedFormat('l, d F Y'),
            'surveiBelumDiisi' => $surveiBelumDiisi,
            'surveiBelumDiisiCount' => $pendingSurveyCount,
            'statsMahasiswa' => [
                'menunggu' => $user->bookings()->where('status', 'menunggu')->count(),
                'disetujui' => $user->bookings()->where('status', 'disetujui')->whereDate('tanggal', '>=', Carbon::today('Asia/Makassar'))->count(),
                'perluPerbaikan' => $user->bookings()->where('status', 'perlu_perbaikan')->count(),
                'perluSurvei' => $pendingSurveyCount,
            ],
            'peminjamanTerbaru' => $recentBookings,
            'jadwalMendatang' => $jadwalMendatang,
        ]);
    }
}

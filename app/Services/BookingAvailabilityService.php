<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;

class BookingAvailabilityService
{
    public function blockReason(User $user): ?string
    {
        $pendingSurvey = $user->bookings()
            ->where('jenis', 'barang')
            ->where('status', 'menunggu_survei')
            ->whereDoesntHave('survey')
            ->exists();

        if ($pendingSurvey) {
            return 'Pengajuan baru diblokir karena masih ada survei kondisi barang yang belum diisi.';
        }

        $activeCount = $user->bookings()
            ->whereIn('status', ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei'])
            ->count();

        if ($activeCount >= 3) {
            return 'Pengajuan baru diblokir karena Anda sudah memiliki 3 pengajuan aktif.';
        }

        return null;
    }

    public function findRoomConflict(int $roomId, string $tanggal, string $mulai, string $selesai): ?string
    {
        $booking = Booking::with('room')
            ->where('jenis', 'ruangan')
            ->where('room_id', $roomId)
            ->whereDate('tanggal', $tanggal)
            ->whereIn('status', ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei'])
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->orderBy('jam_mulai')
            ->first();

        return $booking ? ($booking->room?->nama ?? 'Ruangan') . ' sudah dibooking pada ' .
            $booking->tanggal->format('d M Y') . ' ' . substr($booking->jam_mulai, 0, 5) . '-' . substr($booking->jam_selesai, 0, 5) . '.' : null;
    }

    public function bookedItemQuantity(int $itemId, string $tanggal, string $mulai, string $selesai): int
    {
        return (int) Booking::where('jenis', 'barang')
            ->where('item_id', $itemId)
            ->whereDate('tanggal', $tanggal)
            ->whereIn('status', ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei'])
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->sum('jumlah');
    }

}

<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Item;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class BookingWorkflowService
{
    public function __construct(private BookingAvailabilityService $availability)
    {
    }

    public function submit(User $user, array $data, UploadedFile $applicationFile): Booking
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($user, $data, $applicationFile, &$storedPath) {
                $user = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();
                if ($reason = $this->availability->blockReason($user)) {
                    throw ValidationException::withMessages(['pengajuan' => $reason]);
                }

                if ($data['jenis'] === 'ruangan') {
                    $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
                    if (!$room->aktif) {
                        throw ValidationException::withMessages(['room_id' => 'Ruangan tidak aktif dan tidak dapat dipinjam.']);
                    }

                    $conflict = $this->availability->findRoomConflict(
                        $room->id,
                        $data['tanggal'],
                        $data['jam_mulai'],
                        $data['jam_selesai'],
                    );
                } else {
                    $item = Item::whereKey($data['item_id'])->lockForUpdate()->firstOrFail();
                    if (!$item->aktif || $item->kondisi !== 'baik') {
                        throw ValidationException::withMessages(['item_id' => 'Barang tidak layak dan tidak dapat dipinjam.']);
                    }

                    $available = $item->stok_total - $item->stok_rusak;
                    $booked = $this->availability->bookedItemQuantity(
                        $item->id,
                        $data['tanggal'],
                        $data['jam_mulai'],
                        $data['jam_selesai'],
                    );
                    $remaining = $available - $booked;

                    if ($remaining <= 0) {
                        throw ValidationException::withMessages([
                            'tanggal' => "Stok {$item->nama} sudah habis pada jadwal tersebut.",
                        ]);
                    }
                    if ((int) $data['jumlah'] > $remaining) {
                        throw ValidationException::withMessages([
                            'jumlah' => "Sisa stok tersedia pada jadwal tersebut hanya {$remaining} unit.",
                        ]);
                    }

                    $conflict = null;
                }

                if ($conflict) {
                    throw ValidationException::withMessages(['tanggal' => $conflict]);
                }

                $storedPath = $applicationFile->store('surat-pengajuan', 'local');
                if (!is_string($storedPath)) {
                    throw new RuntimeException('Surat pengajuan gagal disimpan.');
                }

                $booking = Booking::create([
                    'user_id' => $user->id,
                    'nama_peminjam' => $user->name,
                    'nim_peminjam' => $user->nim,
                    'jenis' => $data['jenis'],
                    'room_id' => $data['jenis'] === 'ruangan' ? $data['room_id'] : null,
                    'item_id' => $data['jenis'] === 'barang' ? $data['item_id'] : null,
                    'jumlah' => $data['jenis'] === 'barang' ? $data['jumlah'] : null,
                    'tanggal' => $data['tanggal'],
                    'jam_mulai' => $data['jam_mulai'],
                    'jam_selesai' => $data['jam_selesai'],
                    'keperluan' => $data['keperluan'],
                    'surat_pengajuan' => $storedPath,
                    'nomor_surat_pengajuan' => $data['nomor_surat_pengajuan'] ?? null,
                    'status' => 'menunggu',
                    'submitted_at' => now('Asia/Makassar'),
                ]);

                BookingLog::create([
                    'booking_id' => $booking->id,
                    'status' => 'menunggu',
                    'catatan' => 'Pengajuan dikirim.',
                    'user_id' => $user->id,
                ]);

                return $booking;
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function cancel(Booking $booking, User $actor): void
    {
        DB::transaction(function () use ($booking, $actor) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'menunggu') {
                throw ValidationException::withMessages(['status' => 'Status pengajuan sudah berubah.']);
            }

            $booking->status = 'dibatalkan';
            $booking->save();
            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => 'dibatalkan',
                'catatan' => 'Pengajuan dibatalkan oleh mahasiswa.',
                'user_id' => $actor->id,
            ]);
        });
    }

    public function resubmit(Booking $booking, User $actor, UploadedFile $applicationFile): void
    {
        $storedPath = null;

        try {
            $oldPath = DB::transaction(function () use ($booking, $actor, $applicationFile, &$storedPath) {
                $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                if ($booking->status !== 'perlu_perbaikan') {
                    throw ValidationException::withMessages(['status' => 'Status pengajuan sudah berubah.']);
                }

                $oldPath = $booking->surat_pengajuan;
                $storedPath = $applicationFile->store('surat-pengajuan', 'local');
                if (!is_string($storedPath)) {
                    throw new RuntimeException('Surat pengajuan baru gagal disimpan.');
                }

                $booking->surat_pengajuan = $storedPath;
                $booking->status = 'menunggu';
                $booking->submitted_at = now('Asia/Makassar');
                $booking->save();

                BookingLog::create([
                    'booking_id' => $booking->id,
                    'status' => 'menunggu',
                    'catatan' => 'Surat pengajuan diunggah ulang.',
                    'user_id' => $actor->id,
                ]);

                return $oldPath;
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }
    }
}

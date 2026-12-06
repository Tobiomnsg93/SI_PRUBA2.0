<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResubmitBookingRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\StoreSurveyRequest;
use App\Models\Booking;
use App\Models\BookingSurvey;
use App\Models\BookingLog;
use App\Models\Disposition;
use App\Models\Item;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class MahasiswaController extends Controller
{
    public function catalog(Request $request)
    {
        $jenis = $request->string('jenis')->toString();

        $rooms = $jenis === 'barang' ? collect() : Room::where('aktif', true)->orderBy('nama')->get()->map(fn (Room $room) => [
            'id' => $room->id,
            'jenis' => 'ruangan',
            'nama' => $room->nama,
            'kode' => $room->kode,
            'meta' => 'Kapasitas ' . $room->kapasitas . ' orang',
            'lokasi' => $room->lokasi,
            'detail' => $room->fasilitas,
            'tersedia' => true,
        ]);

        $items = $jenis === 'ruangan' ? collect() : Item::where('aktif', true)->orderBy('nama')->get()->map(fn (Item $item) => [
            'id' => $item->id,
            'jenis' => 'barang',
            'nama' => $item->nama,
            'kode' => $item->kode,
            'meta' => 'Stok tersedia ' . max(0, $item->stok_total - $item->stok_rusak),
            'lokasi' => $item->lokasi,
            'detail' => $item->kategori,
            'tersedia' => $item->stok_total > $item->stok_rusak,
        ]);

        return Inertia::render('Mahasiswa/Index', [
            'section' => 'catalog',
            'title' => 'Katalog Ruangan dan Barang',
            'catalog' => $rooms->concat($items)->values(),
            'filters' => ['jenis' => $jenis ?: 'semua'],
        ]);
    }

    public function create(Request $request)
    {
        return Inertia::render('Mahasiswa/Index', [
            'section' => 'create',
            'title' => 'Ajukan Peminjaman',
            'rooms' => Room::where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'kode']),
            'items' => Item::where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'kode']),
            'prefill' => [
                'tanggal' => $request->string('tanggal')->toString(),
                'jenis' => $request->string('jenis')->toString(),
                'room_id' => $request->integer('room_id') ?: null,
                'item_id' => $request->integer('item_id') ?: null,
            ],
            'bookingBlocked' => $this->bookingIsBlocked($request->user()),
            'blockReason' => $this->bookingBlockReason($request->user()),
        ]);
    }

    public function store(StoreBookingRequest $request)
    {
        $user = $request->user();
        $blockReason = $this->bookingBlockReason($user);
        if ($blockReason) {
            throw ValidationException::withMessages(['pengajuan' => $blockReason]);
        }

        $booking = DB::transaction(function () use ($request, $user) {
            Booking::lockForUpdate()->get();

            $data = $request->validated();
            $conflict = null;
            if ($data['jenis'] === 'ruangan') {
                $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
                if (!$room->aktif) {
                    throw ValidationException::withMessages(['room_id' => 'Ruangan tidak aktif dan tidak dapat dipinjam.']);
                }
                $conflict = $this->findRoomConflict($room->id, $data['tanggal'], $data['jam_mulai'], $data['jam_selesai']);
            } else {
                $item = Item::whereKey($data['item_id'])->lockForUpdate()->firstOrFail();
                if (!$item->aktif || $item->kondisi !== 'baik') {
                    throw ValidationException::withMessages(['item_id' => 'Barang tidak layak dan tidak dapat dipinjam.']);
                }
                $available = $item->stok_total - $item->stok_rusak;
                $booked = $this->bookedItemQuantity($item->id, $data['tanggal'], $data['jam_mulai'], $data['jam_selesai']);
                $remaining = $available - $booked;
                if ((int) $data['jumlah'] > $remaining) {
                    throw ValidationException::withMessages([
                        'jumlah' => "Sisa stok tersedia pada jadwal tersebut hanya {$remaining} unit.",
                    ]);
                }
                $conflict = $remaining <= 0 ? $this->findItemConflict($item->id, $data['tanggal'], $data['jam_mulai'], $data['jam_selesai']) : null;
            }

            if ($conflict) {
                throw ValidationException::withMessages([
                    'tanggal' => $conflict,
                ]);
            }

            $path = $request->file('surat_pengajuan')->store('surat-pengajuan', 'local');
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
                'surat_pengajuan' => $path,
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

        return redirect()->route('mahasiswa.booking', $booking)
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu validasi TU.');
    }

    public function bookings(Request $request)
    {
        $query = $request->user()->bookings()->with(['room', 'item', 'disposition.signer'])->latest('submitted_at');
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $bookings = $query->get()->map(fn (Booking $booking) => $this->bookingData($booking));

        return Inertia::render('Mahasiswa/Index', [
            'section' => 'bookings',
            'title' => 'Peminjaman Saya',
            'bookings' => $bookings,
            'filters' => ['status' => $request->string('status')->toString()],
        ]);
    }

    public function booking(Booking $booking)
    {
        abort_unless(
            request()->user()->isTu() || $booking->user_id === request()->user()->id,
            403
        );
        $booking->load(['room', 'item', 'disposition.signer', 'logs.user', 'survey.item']);

        return Inertia::render('Mahasiswa/Index', [
            'section' => 'booking-detail',
            'title' => 'Detail Peminjaman',
            'booking' => $this->bookingData($booking),
            'logs' => $booking->logs->map(fn ($log) => [
                'status' => str($log->status)->replace('_', ' ')->ucfirst()->value(),
                'catatan' => $log->catatan,
                'waktu' => $log->created_at?->format('d M Y H:i'),
            ]),
        ]);
    }

    public function cancel(Booking $booking)
    {
        abort_unless($booking->user_id === request()->user()->id, 403);
        if ($booking->status !== 'menunggu') {
            return back()->with('error', 'Pengajuan hanya dapat dibatalkan saat berstatus Menunggu.');
        }

        DB::transaction(function () use ($booking) {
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
                'user_id' => request()->user()->id,
            ]);
        });

        return back()->with('success', 'Pengajuan berhasil dibatalkan.');
    }

    public function repair(Booking $booking)
    {
        abort_unless($booking->user_id === request()->user()->id, 403);
        abort_unless($booking->status === 'perlu_perbaikan', 403);
        $booking->load(['room', 'item', 'disposition.signer']);

        return Inertia::render('Mahasiswa/Index', [
            'section' => 'repair',
            'title' => 'Perbaiki Pengajuan',
            'booking' => $this->bookingData($booking),
        ]);
    }

    public function resubmit(ResubmitBookingRequest $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        abort_unless($booking->status === 'perlu_perbaikan', 403);

        DB::transaction(function () use ($request, $booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'perlu_perbaikan') {
                throw ValidationException::withMessages(['status' => 'Status pengajuan sudah berubah.']);
            }

            $oldPath = $booking->surat_pengajuan;
            $newPath = $request->file('surat_pengajuan')->store('surat-pengajuan', 'local');
            $booking->surat_pengajuan = $newPath;
            $booking->status = 'menunggu';
            $booking->submitted_at = now('Asia/Makassar');
            $booking->save();

            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
            }

            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => 'menunggu',
                'catatan' => 'Surat pengajuan diunggah ulang.',
                'user_id' => $request->user()->id,
            ]);
        });

        return redirect()->route('mahasiswa.booking', $booking)
            ->with('success', 'Surat baru berhasil dikirim dan antrian diperbarui.');
    }

    public function surveys()
    {
        $surveys = $this->surveyQuery()->get()->map(fn (BookingSurvey $survey) => [
            'id' => $survey->id,
            'booking_id' => $survey->booking_id,
            'barang' => $survey->item?->nama,
            'kondisi' => str($survey->kondisi_setelah)->replace('_', ' ')->ucfirst()->value(),
            'jumlah' => $survey->jumlah_bermasalah,
            'fungsi_normal' => $survey->fungsi_normal,
            'kelengkapan_lengkap' => $survey->kelengkapan_lengkap,
            'catatan' => $survey->catatan,
            'ditindaklanjuti' => $survey->ditindaklanjuti,
            'tanggal' => $survey->created_at?->format('d M Y'),
        ]);

        $pending = request()->user()->bookings()
            ->with(['item'])
            ->where('jenis', 'barang')
            ->where('status', 'menunggu_survei')
            ->whereDoesntHave('survey')
            ->get()
            ->map(fn (Booking $booking) => [
                'id' => $booking->id,
                'barang' => $booking->item?->nama,
                'tanggal' => $booking->tanggal->format('d M Y'),
            ]);

        return Inertia::render('Mahasiswa/Index', [
            'section' => 'surveys',
            'title' => 'Survei Kondisi Barang',
            'pendingSurveys' => $pending,
            'surveyResults' => $surveys,
        ]);
    }

    public function surveyForm(Booking $booking)
    {
        abort_unless($booking->user_id === request()->user()->id, 403);
        abort_unless($booking->jenis === 'barang' && $booking->status === 'menunggu_survei', 403);
        abort_if($booking->survey()->exists(), 403);

        $finishedAt = $booking->tanggal->copy()->setTimeFromTimeString($booking->jam_selesai);
        abort_if(now('Asia/Makassar')->lt($finishedAt), 403);
        $booking->load(['item']);

        return Inertia::render('Mahasiswa/Index', [
            'section' => 'survey-form',
            'title' => 'Isi Survei Kondisi Barang',
            'booking' => $this->bookingData($booking),
        ]);
    }

    public function surveyStore(StoreSurveyRequest $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        abort_unless($booking->jenis === 'barang' && $booking->status === 'menunggu_survei', 403);
        abort_if($booking->survey()->exists(), 403);

        $finishedAt = $booking->tanggal->copy()->setTimeFromTimeString($booking->jam_selesai);
        abort_if(now('Asia/Makassar')->lt($finishedAt), 403);

        DB::transaction(function () use ($request, $booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'menunggu_survei' || $booking->survey()->exists()) {
                throw ValidationException::withMessages(['survei' => 'Survei sudah dikirim atau status peminjaman berubah.']);
            }

            $data = $request->validated();
            $foto = null;
            if ($request->hasFile('foto')) {
                $foto = $request->file('foto')->store('foto-survei', 'local');
            }

            BookingSurvey::create([
                'booking_id' => $booking->id,
                'user_id' => $request->user()->id,
                'item_id' => $booking->item_id,
                'kondisi_setelah' => $data['kondisi_setelah'],
                'jumlah_bermasalah' => $data['kondisi_setelah'] === 'baik' ? 0 : $data['jumlah_bermasalah'],
                'fungsi_normal' => $request->boolean('fungsi_normal'),
                'kelengkapan_lengkap' => $request->boolean('kelengkapan_lengkap'),
                'catatan' => $data['catatan'] ?? null,
                'foto' => $foto,
            ]);

            $booking->status = 'selesai';
            $booking->save();
            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => 'selesai',
                'catatan' => 'Survei kondisi barang diisi.',
                'user_id' => $request->user()->id,
            ]);
        });

        return redirect()->route('mahasiswa.surveys')
            ->with('success', 'Survei berhasil dikirim dan menunggu pemeriksaan TU.');
    }

    public function surveyResult(BookingSurvey $survey)
    {
        abort_unless(
            request()->user()->isTu() || $survey->user_id === request()->user()->id,
            403
        );
        $survey->load(['booking.item', 'item']);

        return Inertia::render('Mahasiswa/Index', [
            'section' => 'survey-result',
            'title' => 'Hasil Survei',
            'survey' => [
                'id' => $survey->id,
                'barang' => $survey->item?->nama,
                'tanggal' => $survey->booking?->tanggal->format('d M Y'),
                'kondisi' => str($survey->kondisi_setelah)->replace('_', ' ')->ucfirst()->value(),
                'jumlah' => $survey->jumlah_bermasalah,
                'fungsi_normal' => $survey->fungsi_normal,
                'kelengkapan_lengkap' => $survey->kelengkapan_lengkap,
                'catatan' => $survey->catatan,
                'foto' => $survey->foto ? route('mahasiswa.file.survey', $survey) : null,
                'ditindaklanjuti' => $survey->ditindaklanjuti,
                'catatan_tu' => $survey->catatan_tu,
                'dikirim' => $survey->created_at?->format('d M Y H:i'),
            ],
        ]);
    }

    public function dispositionPdf(Booking $booking)
    {
        abort_unless(
            request()->user()->isTu() || $booking->user_id === request()->user()->id,
            403
        );
        $booking->load(['room', 'item', 'disposition.signer', 'disposition.penerbit']);
        abort_unless($booking->disposition, 404);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('disposition', ['booking' => $booking])
            ->setPaper('a4', 'portrait');
        $filename = 'surat-disposisi-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $booking->disposition->nomor_surat) . '.pdf';
        return $pdf->download($filename);
    }

    public function privateApplication(Booking $booking)
    {
        abort_unless(
            request()->user()->isTu() || $booking->user_id === request()->user()->id,
            403
        );
        abort_if(!$booking->surat_pengajuan || !Storage::disk('local')->exists($booking->surat_pengajuan), 404);
        return Storage::disk('local')->download($booking->surat_pengajuan);
    }

    public function privateSurvey(BookingSurvey $survey)
    {
        abort_unless(
            request()->user()->isTu() || $survey->user_id === request()->user()->id,
            403
        );
        abort_if(!$survey->foto || !Storage::disk('local')->exists($survey->foto), 404);
        return Storage::disk('local')->download($survey->foto);
    }

    public function calendarEvents(Request $request)
    {
        $from = $request->date('from')?->toDateString();
        $to = $request->date('to')?->toDateString();
        $jenis = $request->string('jenis')->toString();

        $query = Booking::with(['room', 'item', 'user'])
            ->when($from && $to, fn ($q) => $q->whereBetween('tanggal', [$from, $to]))
            ->when($jenis && in_array($jenis, ['ruangan', 'barang'], true), fn ($q) => $q->where('jenis', $jenis))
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

    private function surveyQuery()
    {
        return BookingSurvey::with(['booking', 'item'])
            ->where('user_id', request()->user()->id)
            ->latest();
    }

    private function bookingIsBlocked($user): bool
    {
        return $this->bookingBlockReason($user) !== null;
    }

    private function bookingBlockReason($user): ?string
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

    private function findRoomConflict(int $roomId, string $tanggal, string $mulai, string $selesai): ?string
    {
        $booking = Booking::with('room')
            ->where('jenis', 'ruangan')
            ->where('room_id', $roomId)
            ->where('tanggal', $tanggal)
            ->whereIn('status', ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei'])
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->orderBy('jam_mulai')
            ->first();

        return $booking ? $booking->room->nama . ' sudah dibooking pada ' .
            $booking->tanggal->format('d M Y') . ' ' . substr($booking->jam_mulai, 0, 5) . '-' . substr($booking->jam_selesai, 0, 5) . '.' : null;
    }

    private function bookedItemQuantity(int $itemId, string $tanggal, string $mulai, string $selesai): int
    {
        return (int) Booking::where('jenis', 'barang')
            ->where('item_id', $itemId)
            ->where('tanggal', $tanggal)
            ->whereIn('status', ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei'])
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->sum('jumlah');
    }

    private function findItemConflict(int $itemId, string $tanggal, string $mulai, string $selesai): ?string
    {
        $item = Item::find($itemId);
        return $item ? "Stok {$item->nama} sudah habis pada jadwal tersebut." : null;
    }

    private function bookingData(Booking $booking): array
    {
        $booking->loadMissing(['room', 'item', 'disposition.signer']);

        return [
            'id' => $booking->id,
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
                'tanggal' => $booking->disposition->tanggal_surat->format('d M Y'),
                'kode' => $booking->disposition->kode_verifikasi,
                'penandatangan' => $booking->disposition->signer?->nama,
            ] : null,
        ];
    }
}

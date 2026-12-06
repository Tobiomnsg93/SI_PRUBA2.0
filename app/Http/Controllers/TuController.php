<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\BookingSurvey;
use App\Models\Disposition;
use App\Models\Item;
use App\Models\Room;
use App\Models\Signer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TuController extends Controller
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

    public function applications(Request $request)
    {
        $query = Booking::with(['room', 'item', 'user', 'disposition.signer'])
            ->latest('submitted_at');
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }
        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('nim_peminjam', 'like', "%{$search}%")
                    ->orWhere('nomor_surat_pengajuan', 'like', "%{$search}%");
            });
        }

        $applications = $query->get()->map(fn (Booking $b) => $this->applicationData($b));
        return Inertia::render('TU/Index', [
            'section' => 'applications',
            'title' => 'Pengajuan Peminjaman',
            'applications' => $applications,
            'signers' => Signer::where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'jabatan', 'nip']),
            'filters' => ['status' => $request->string('status')->toString(), 'search' => $request->string('search')->toString()],
        ]);
    }

    public function application(Booking $booking)
    {
        $booking->load(['room', 'item', 'user', 'logs.user', 'disposition.signer']);
        return Inertia::render('TU/Index', [
            'section' => 'application-detail',
            'title' => 'Detail Pengajuan',
            'application' => $this->applicationData($booking),
            'logs' => $booking->logs->map(fn (BookingLog $log) => [
                'status' => str($log->status)->replace('_', ' ')->ucfirst()->value(),
                'catatan' => $log->catatan,
                'pelaku' => $log->user?->name,
                'waktu' => $log->created_at?->format('d M Y H:i'),
            ]),
            'signers' => Signer::where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'jabatan', 'nip']),
        ]);
    }

    public function applicationAction(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'action' => 'required|in:perbaikan,ditolak',
            'catatan' => 'required|string|max:3000',
        ]);

        DB::transaction(function () use ($booking, $validated, $request) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'menunggu') {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses dan tidak dapat diproses kembali.']);
            }

            $status = $validated['action'] === 'perbaikan'
                ? 'perlu_perbaikan'
                : 'ditolak';
            $booking->status = $status;
            $booking->catatan_tu = $validated['catatan'];
            $booking->validator_id = $request->user()->id;
            $booking->validated_at = now();
            $booking->save();

            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => $status,
                'catatan' => $validated['catatan'] ?? null,
                'user_id' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Status pengajuan berhasil diperbarui.');
    }

    public function publication(Booking $booking)
    {
        abort_unless($booking->status === 'menunggu', 403);
        $booking->load(['room', 'item', 'user']);
        $year = now('Asia/Makassar')->year;
        $sequence = str_pad((string) (Disposition::whereYear('created_at', $year)->count() + 1), 3, '0', STR_PAD_LEFT);

        return Inertia::render('TU/Index', [
            'section' => 'publication',
            'title' => 'Penerbitan Surat Disposisi',
            'application' => $this->applicationData($booking),
            'signers' => Signer::where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'jabatan', 'nip']),
            'suggestedDispositionNumber' => $sequence . '/PEM/' . $year,
        ]);
    }

    public function publish(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'nomor_surat' => 'required|string|max:100|unique:dispositions,nomor_surat',
            'tanggal_surat' => 'required|date',
            'signer_id' => 'required|exists:signers,id',
            'catatan' => 'nullable|string|max:3000',
        ]);

        DB::transaction(function () use ($booking, $validated, $request) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'menunggu') {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses dan tidak dapat diterbitkan kembali.']);
            }

            Disposition::create([
                'booking_id' => $booking->id,
                'nomor_surat' => $validated['nomor_surat'],
                'tanggal_surat' => $validated['tanggal_surat'],
                'catatan' => $validated['catatan'] ?? null,
                'signer_id' => $validated['signer_id'],
                'kode_verifikasi' => Str::upper(Str::random(10)),
                'diterbitkan_oleh' => $request->user()->id,
            ]);

            $booking->status = 'disetujui';
            $booking->validator_id = $request->user()->id;
            $booking->validated_at = now('Asia/Makassar');
            $booking->catatan_tu = $validated['catatan'] ?? null;
            $booking->save();

            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => 'disetujui',
                'catatan' => 'Surat disposisi diterbitkan.',
                'user_id' => $request->user()->id,
            ]);
        });

        return redirect()->route('tu.application', $booking)
            ->with('success', 'Surat disposisi berhasil diterbitkan.');
    }

    public function privateApplication(Booking $booking)
    {
        abort_if(!$booking->surat_pengajuan || !Storage::disk('local')->exists($booking->surat_pengajuan), 404);
        return Storage::disk('local')->download($booking->surat_pengajuan);
    }

    public function dispositionPdf(Booking $booking)
    {
        $booking->load(['room', 'item', 'disposition.signer', 'disposition.penerbit']);
        abort_unless($booking->disposition, 404);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('disposition', ['booking' => $booking])
            ->setPaper('a4', 'portrait');
        $filename = 'surat-disposisi-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $booking->disposition->nomor_surat) . '.pdf';
        return $pdf->download($filename);
    }

    public function surveys()
    {
        $surveys = BookingSurvey::with(['booking.room', 'booking.item', 'item', 'user'])
            ->latest()->get()->map(fn (BookingSurvey $survey) => [
                'id' => $survey->id,
                'booking_id' => $survey->booking_id,
                'nama' => $survey->user?->name,
                'barang' => $survey->item?->nama,
                'kondisi' => str($survey->kondisi_setelah)->replace('_', ' ')->ucfirst()->value(),
                'jumlah' => $survey->jumlah_bermasalah,
                'catatan' => $survey->catatan,
                'ditindaklanjuti' => $survey->ditindaklanjuti,
                'tanggal' => $survey->created_at?->format('d M Y'),
            ]);

        return Inertia::render('TU/Index', [
            'section' => 'surveys',
            'title' => 'Hasil Survei',
            'surveys' => $surveys,
        ]);
    }

    public function followUp(Request $request, BookingSurvey $survey)
    {
        $validated = $request->validate(['catatan_tu' => 'nullable|string|max:3000']);
        DB::transaction(function () use ($survey, $validated) {
            $survey = BookingSurvey::whereKey($survey->id)->lockForUpdate()->firstOrFail();
            if ($survey->ditindaklanjuti) {
                return;
            }
            if (!$survey->ditindaklanjuti && in_array($survey->kondisi_setelah, ['rusak_ringan', 'rusak_berat', 'hilang'])) {
                $item = Item::whereKey($survey->item_id)->lockForUpdate()->firstOrFail();
                $newBroken = min($item->stok_total, $item->stok_rusak + $survey->jumlah_bermasalah);
                $item->stok_rusak = $newBroken;
                if ($newBroken >= $item->stok_total) {
                    $item->kondisi = 'rusak';
                }
                $item->catatan_kondisi = $validated['catatan_tu'] ?: $item->catatan_kondisi;
                $item->save();
            }
            $survey->ditindaklanjuti = true;
            $survey->catatan_tu = $validated['catatan_tu'] ?? null;
            $survey->save();
        });
        return back()->with('success', 'Survei telah ditindaklanjuti.');
    }

    public function rooms()
    {
        return Inertia::render('TU/Index', [
            'section' => 'rooms',
            'title' => 'Data Ruangan',
            'rooms' => Room::orderBy('nama')->get(),
        ]);
    }

    public function storeRoom(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255', 'kode' => 'required|string|max:50',
            'kapasitas' => 'required|integer|min:1', 'lokasi' => 'nullable|string|max:255',
            'fasilitas' => 'nullable|string|max:1000', 'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        Room::create($data);
        return back()->with('success', 'Ruangan berhasil ditambahkan.');
    }

    public function updateRoom(Request $request, Room $room)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255', 'kode' => 'required|string|max:50',
            'kapasitas' => 'required|integer|min:1', 'lokasi' => 'nullable|string|max:255',
            'fasilitas' => 'nullable|string|max:1000', 'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        $room->update($data);
        return back()->with('success', 'Ruangan berhasil diperbarui.');
    }

    public function destroyRoom(Room $room)
    {
        $room->delete();
        return back()->with('success', 'Ruangan berhasil dihapus.');
    }

    public function items()
    {
        return Inertia::render('TU/Index', [
            'section' => 'items',
            'title' => 'Data Barang',
            'items' => Item::orderBy('nama')->get(),
        ]);
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255', 'kode' => 'required|string|max:50',
            'kategori' => 'nullable|string|max:255', 'stok_total' => 'required|integer|min:0',
            'stok_rusak' => 'required|integer|min:0', 'kondisi' => 'required|in:baik,rusak',
            'lokasi' => 'nullable|string|max:255', 'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        Item::create($data);
        return back()->with('success', 'Barang berhasil ditambahkan.');
    }

    public function updateItem(Request $request, Item $item)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255', 'kode' => 'required|string|max:50',
            'kategori' => 'nullable|string|max:255', 'stok_total' => 'required|integer|min:0',
            'stok_rusak' => 'required|integer|min:0', 'kondisi' => 'required|in:baik,rusak',
            'lokasi' => 'nullable|string|max:255', 'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        $item->update($data);
        return back()->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroyItem(Item $item)
    {
        $item->delete();
        return back()->with('success', 'Barang berhasil dihapus.');
    }

    public function signers()
    {
        return Inertia::render('TU/Index', [
            'section' => 'signers',
            'title' => 'Data Penandatangan',
            'signers' => Signer::orderBy('nama')->get(),
        ]);
    }

    public function storeSigner(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255', 'jabatan' => 'required|string|max:255',
            'nip' => 'nullable|string|max:100', 'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        Signer::create($data);
        return back()->with('success', 'Penandatangan berhasil ditambahkan.');
    }

    public function updateSigner(Request $request, Signer $signer)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255', 'jabatan' => 'required|string|max:255',
            'nip' => 'nullable|string|max:100', 'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        $signer->update($data);
        return back()->with('success', 'Penandatangan berhasil diperbarui.');
    }

    public function destroySigner(Signer $signer)
    {
        $signer->delete();
        return back()->with('success', 'Penandatangan berhasil dihapus.');
    }

    public function users()
    {
        return Inertia::render('TU/Index', [
            'section' => 'users',
            'title' => 'Data Pengguna',
            'users' => User::orderBy('role')->orderBy('name')->get(['id', 'name', 'nim', 'email', 'role', 'aktif']),
        ]);
    }

    public function toggleUser(User $user)
    {
        $user->aktif = !$user->aktif;
        $user->save();
        return back()->with('success', 'Status akun berhasil diperbarui.');
    }

    public function reports()
    {
        $dispositions = Disposition::with(['booking.room', 'booking.item', 'signer'])
            ->latest('tanggal_surat')->get()->map(fn (Disposition $d) => [
                'id' => $d->id,
                'nomor' => $d->nomor_surat,
                'tanggal' => $d->tanggal_surat->format('d M Y'),
                'pemohon' => $d->booking?->nama_peminjam,
                'objek' => $d->booking?->jenis === 'ruangan' ? $d->booking->room?->nama : $d->booking->item?->nama,
                'penandatangan' => $d->signer?->nama,
                'kode' => $d->kode_verifikasi,
            ]);

        return Inertia::render('TU/Index', [
            'section' => 'reports',
            'title' => 'Laporan dan Arsip Surat',
            'dispositions' => $dispositions,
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

    private function applicationData(Booking $b): array
    {
        $b->loadMissing(['room', 'item', 'user', 'disposition.signer']);
        return [
            'id' => $b->id,
            'nama' => $b->nama_peminjam,
            'nim' => $b->nim_peminjam,
            'jenis' => $b->jenis,
            'objek' => $b->jenis === 'ruangan' ? $b->room?->nama : $b->item?->nama,
            'tanggal' => $b->tanggal->format('d M Y'),
            'tanggal_iso' => $b->tanggal->toDateString(),
            'jam' => substr($b->jam_mulai, 0, 5) . ' - ' . substr($b->jam_selesai, 0, 5),
            'jumlah' => $b->jumlah,
            'keperluan' => $b->keperluan,
            'nomor_surat' => $b->nomor_surat_pengajuan,
            'surat_pengajuan' => $b->surat_pengajuan,
            'status' => str($b->status)->replace('_', ' ')->ucfirst()->value(),
            'status_raw' => $b->status,
            'catatan' => $b->catatan_tu,
            'disposition' => $b->disposition ? [
                'nomor' => $b->disposition->nomor_surat,
                'kode' => $b->disposition->kode_verifikasi,
                'penandatangan' => $b->disposition->signer?->nama,
            ] : null,
        ];
    }
}

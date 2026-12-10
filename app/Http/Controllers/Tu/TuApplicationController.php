<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Disposition;
use App\Models\Signer;
use App\Support\TuApplicationPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TuApplicationController extends Controller
{
    public function applications(Request $request)
    {
        $query = Booking::with(['room', 'item', 'user', 'disposition.signer'])->latest('submitted_at');
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }
        if ($search = $request->string('search')->toString()) {
            $query->where(function ($query) use ($search) {
                $query->where('nama_peminjam', 'like', "%{$search}%")
                    ->orWhere('nim_peminjam', 'like', "%{$search}%")
                    ->orWhere('nomor_surat_pengajuan', 'like', "%{$search}%");
            });
        }

        return Inertia::render('TU/Index', [
            'section' => 'applications',
            'title' => 'Pengajuan Peminjaman',
            'applications' => $query->get()->map(fn (Booking $booking) => TuApplicationPresenter::toArray($booking)),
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
            'application' => TuApplicationPresenter::toArray($booking),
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

            $status = $validated['action'] === 'perbaikan' ? 'perlu_perbaikan' : 'ditolak';
            $booking->status = $status;
            $booking->catatan_tu = $validated['catatan'];
            $booking->validator_id = $request->user()->id;
            $booking->validated_at = now();
            $booking->save();

            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => $status,
                'catatan' => $validated['catatan'],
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
            'application' => TuApplicationPresenter::toArray($booking),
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

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('disposition', ['booking' => $booking])->setPaper('a4', 'portrait');
        $filename = 'surat-disposisi-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $booking->disposition->nomor_surat) . '.pdf';
        return $pdf->download($filename);
    }
}

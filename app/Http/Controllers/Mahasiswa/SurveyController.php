<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSurveyRequest;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\BookingSurvey;
use App\Support\BookingPresenter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SurveyController extends Controller
{
    public function index()
    {
        $surveys = BookingSurvey::with(['booking', 'item'])
            ->where('user_id', request()->user()->id)
            ->latest()
            ->get()
            ->map(fn (BookingSurvey $survey) => [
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

    public function create(Booking $booking)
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
            'booking' => BookingPresenter::toArray($booking),
        ]);
    }

    public function store(StoreSurveyRequest $request, Booking $booking)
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

    public function show(BookingSurvey $survey)
    {
        abort_unless(request()->user()->isTu() || $survey->user_id === request()->user()->id, 403);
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
}

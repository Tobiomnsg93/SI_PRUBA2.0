<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResubmitBookingRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Item;
use App\Models\Room;
use App\Services\BookingAvailabilityService;
use App\Services\BookingWorkflowService;
use App\Support\BookingPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BookingController extends Controller
{
    public function __construct(
        private BookingAvailabilityService $availability,
        private BookingWorkflowService $workflow,
    ) {
    }

    public function create(Request $request)
    {
        $blockReason = $this->availability->blockReason($request->user());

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
            'bookingBlocked' => $blockReason !== null,
            'blockReason' => $blockReason,
        ]);
    }

    public function store(StoreBookingRequest $request)
    {
        $booking = $this->workflow->submit(
            $request->user(),
            $request->validated(),
            $request->file('surat_pengajuan'),
        );

        return redirect()->route('mahasiswa.booking', $booking)
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu validasi TU.');
    }

    public function index(Request $request)
    {
        $query = $request->user()->bookings()->with(['room', 'item', 'disposition.signer'])->latest('submitted_at');
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        return Inertia::render('Mahasiswa/Index', [
            'section' => 'bookings',
            'title' => 'Peminjaman Saya',
            'bookings' => $query->get()->map(fn (Booking $booking) => BookingPresenter::toArray($booking)),
            'filters' => ['status' => $request->string('status')->toString()],
        ]);
    }

    public function show(Booking $booking)
    {
        abort_unless(request()->user()->isTu() || $booking->user_id === request()->user()->id, 403);
        $booking->load(['room', 'item', 'disposition.signer', 'logs.user', 'survey.item']);

        return Inertia::render('Mahasiswa/Index', [
            'section' => 'booking-detail',
            'title' => 'Detail Peminjaman',
            'booking' => BookingPresenter::toArray($booking),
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

        $this->workflow->cancel($booking, request()->user());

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
            'booking' => BookingPresenter::toArray($booking),
        ]);
    }

    public function resubmit(ResubmitBookingRequest $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        abort_unless($booking->status === 'perlu_perbaikan', 403);

        $this->workflow->resubmit($booking, $request->user(), $request->file('surat_pengajuan'));

        return redirect()->route('mahasiswa.booking', $booking)
            ->with('success', 'Surat baru berhasil dikirim dan antrian diperbarui.');
    }
}

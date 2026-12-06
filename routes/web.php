<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TuController;
use App\Http\Controllers\MahasiswaController;
use App\Models\Booking;
use App\Models\BookingSurvey;
use App\Models\Item;
use App\Models\Disposition;
use Carbon\Carbon;


Route::get('/', function () {
    return Inertia::render('Home', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    $user = request()->user();

    return redirect()->route($user->isTu() ? 'tu.dashboard' : 'mahasiswa.dashboard');
})->middleware(['auth', 'active'])->name('dashboard');

Route::get('/tu/dashboard', function () {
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
            'objek' => $booking->jenis === 'ruangan'
                ? $booking->room?->nama
                : $booking->item?->nama,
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
            'objek' => $booking->jenis === 'ruangan'
                ? $booking->room?->nama
                : $booking->item?->nama,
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
})->middleware(['auth', 'active', 'role:tu'])->name('tu.dashboard');

Route::get('/mahasiswa/dashboard', function () {
    $user = request()->user();
    $activeStatuses = ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei'];
    $bookings = $user->bookings()
        ->with(['room', 'item'])
        ->latest('submitted_at')
        ->limit(5)
        ->get();

    $recentBookings = $bookings->map(function (Booking $booking) {
        $queuePosition = $booking->status === 'menunggu'
            ? Booking::where('status', 'menunggu')
                ->where('submitted_at', '<', $booking->submitted_at)
                ->count() + 1
            : null;

        return [
            'id' => $booking->id,
            'objek' => $booking->jenis === 'ruangan'
                ? $booking->room?->nama
                : $booking->item?->nama,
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
            'objek' => $booking->jenis === 'ruangan'
                ? $booking->room?->nama
                : $booking->item?->nama,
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
})->middleware(['auth', 'active', 'role:mahasiswa'])->name('mahasiswa.dashboard');

Route::get('/home', fn () => redirect()->route('dashboard'))
    ->middleware(['auth', 'active']);

Route::middleware(['auth', 'active', 'role:tu'])->prefix('tu')->group(function () {
    Route::get('/kalender', [TuController::class, 'calendar'])->name('tu.calendar');
    Route::get('/pengajuan', [TuController::class, 'applications'])->name('tu.applications');
    Route::get('/pengajuan/{booking}', [TuController::class, 'application'])->name('tu.application');
    Route::post('/pengajuan/{booking}/aksi', [TuController::class, 'applicationAction'])->name('tu.application.action');
    Route::get('/pengajuan/{booking}/terbitkan', [TuController::class, 'publication'])->name('tu.publication');
    Route::post('/pengajuan/{booking}/terbitkan', [TuController::class, 'publish'])->name('tu.publish');
    Route::get('/pengajuan/{booking}/surat', [TuController::class, 'privateApplication'])->name('tu.application.file');
    Route::get('/pengajuan/{booking}/disposisi', [TuController::class, 'dispositionPdf'])->name('tu.disposition.file');

    Route::get('/survei', [TuController::class, 'surveys'])->name('tu.surveys');
    Route::post('/survei/{survey}/tindak-lanjut', [TuController::class, 'followUp'])->name('tu.survey.followup');

    Route::get('/ruangan', [TuController::class, 'rooms'])->name('tu.rooms');
    Route::post('/ruangan', [TuController::class, 'storeRoom'])->name('tu.rooms.store');
    Route::put('/ruangan/{room}', [TuController::class, 'updateRoom'])->name('tu.rooms.update');
    Route::delete('/ruangan/{room}', [TuController::class, 'destroyRoom'])->name('tu.rooms.destroy');

    Route::get('/barang', [TuController::class, 'items'])->name('tu.items');
    Route::post('/barang', [TuController::class, 'storeItem'])->name('tu.items.store');
    Route::put('/barang/{item}', [TuController::class, 'updateItem'])->name('tu.items.update');
    Route::delete('/barang/{item}', [TuController::class, 'destroyItem'])->name('tu.items.destroy');

    Route::get('/penandatangan', [TuController::class, 'signers'])->name('tu.signers');
    Route::post('/penandatangan', [TuController::class, 'storeSigner'])->name('tu.signers.store');
    Route::put('/penandatangan/{signer}', [TuController::class, 'updateSigner'])->name('tu.signers.update');
    Route::delete('/penandatangan/{signer}', [TuController::class, 'destroySigner'])->name('tu.signers.destroy');

    Route::get('/pengguna', [TuController::class, 'users'])->name('tu.users');
    Route::post('/pengguna/{user}/status', [TuController::class, 'toggleUser'])->name('tu.users.toggle');

    Route::get('/laporan', [TuController::class, 'reports'])->name('tu.reports');
});

Route::middleware(['auth', 'active', 'role:mahasiswa'])->group(function () {
    Route::get('/katalog', [MahasiswaController::class, 'catalog'])->name('mahasiswa.catalog');
    Route::get('/peminjaman/create', [MahasiswaController::class, 'create'])->name('mahasiswa.booking.create');
    Route::post('/peminjaman', [MahasiswaController::class, 'store'])->name('mahasiswa.booking.store');
    Route::get('/peminjaman', [MahasiswaController::class, 'bookings'])->name('mahasiswa.bookings');
    Route::post('/peminjaman/{booking}/batalkan', [MahasiswaController::class, 'cancel'])->name('mahasiswa.booking.cancel');
    Route::get('/peminjaman/{booking}/perbaiki', [MahasiswaController::class, 'repair'])->name('mahasiswa.booking.repair');
    Route::post('/peminjaman/{booking}/perbaiki', [MahasiswaController::class, 'resubmit'])->name('mahasiswa.booking.resubmit');
    Route::get('/peminjaman/{booking}', [MahasiswaController::class, 'booking'])->name('mahasiswa.booking');
    Route::get('/survei', [MahasiswaController::class, 'surveys'])->name('mahasiswa.surveys');
    Route::get('/survei/{booking}/isi', [MahasiswaController::class, 'surveyForm'])->name('mahasiswa.survey.form');
    Route::post('/survei/{booking}/isi', [MahasiswaController::class, 'surveyStore'])->name('mahasiswa.survey.store');
    Route::get('/survei-hasil/{survey}', [MahasiswaController::class, 'surveyResult'])->name('mahasiswa.survey.result');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/kalender/events', [MahasiswaController::class, 'calendarEvents'])->name('calendar.events');
    Route::get('/berkas/surat-pengajuan/{booking}', [MahasiswaController::class, 'privateApplication'])->name('mahasiswa.file.application');
    Route::get('/berkas/foto-survei/{survey}', [MahasiswaController::class, 'privateSurvey'])->name('mahasiswa.file.survey');
    Route::get('/berkas/surat-disposisi/{booking}', [MahasiswaController::class, 'dispositionPdf'])->name('mahasiswa.file.disposition');
});

Route::get('/kalender', [TuController::class, 'calendar'])
    ->middleware(['auth', 'active']);

Route::get('/verifikasi/{kode}', function (string $kode) {
    $disposition = Disposition::with(['booking.room', 'booking.item', 'signer'])
        ->where('kode_verifikasi', $kode)
        ->first();

    if (!$disposition) {
        abort(404, 'Kode verifikasi tidak ditemukan.');
    }

    return response()->view('verification', ['disposition' => $disposition]);
})->name('disposition.verify');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/news', [NewsController::class, 'index']);
});

require __DIR__ . '/auth.php';

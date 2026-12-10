<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\DispositionVerificationController;
use App\Http\Controllers\Tu\TuApplicationController;
use App\Http\Controllers\Tu\TuCalendarController;
use App\Http\Controllers\Tu\TuItemController;
use App\Http\Controllers\Tu\TuReportController;
use App\Http\Controllers\Tu\TuRoomController;
use App\Http\Controllers\Tu\TuSignerController;
use App\Http\Controllers\Tu\TuSurveyController;
use App\Http\Controllers\Tu\TuUserController;
use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboardController;
use App\Http\Controllers\Mahasiswa\BookingController;
use App\Http\Controllers\Mahasiswa\CalendarController;
use App\Http\Controllers\Mahasiswa\CatalogController;
use App\Http\Controllers\Mahasiswa\DocumentController;
use App\Http\Controllers\Mahasiswa\SurveyController;
use App\Http\Controllers\Tu\DashboardController as TuDashboardController;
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

Route::get('/tu/dashboard', [TuDashboardController::class, 'index'])
    ->middleware(['auth', 'active', 'role:tu'])
    ->name('tu.dashboard');

Route::get('/mahasiswa/dashboard', [MahasiswaDashboardController::class, 'index'])
    ->middleware(['auth', 'active', 'role:mahasiswa'])
    ->name('mahasiswa.dashboard');

Route::get('/home', fn () => redirect()->route('dashboard'))
    ->middleware(['auth', 'active']);

Route::middleware(['auth', 'active', 'role:tu'])->prefix('tu')->group(function () {
    Route::get('/kalender', [TuCalendarController::class, 'calendar'])->name('tu.calendar');
    Route::get('/pengajuan', [TuApplicationController::class, 'applications'])->name('tu.applications');
    Route::get('/pengajuan/{booking}', [TuApplicationController::class, 'application'])->name('tu.application');
    Route::post('/pengajuan/{booking}/aksi', [TuApplicationController::class, 'applicationAction'])->name('tu.application.action');
    Route::get('/pengajuan/{booking}/terbitkan', [TuApplicationController::class, 'publication'])->name('tu.publication');
    Route::post('/pengajuan/{booking}/terbitkan', [TuApplicationController::class, 'publish'])->name('tu.publish');
    Route::get('/pengajuan/{booking}/surat', [TuApplicationController::class, 'privateApplication'])->name('tu.application.file');
    Route::get('/pengajuan/{booking}/disposisi', [TuApplicationController::class, 'dispositionPdf'])->name('tu.disposition.file');

    Route::get('/survei', [TuSurveyController::class, 'surveys'])->name('tu.surveys');
    Route::post('/survei/{survey}/tindak-lanjut', [TuSurveyController::class, 'followUp'])->name('tu.survey.followup');

    Route::get('/ruangan', [TuRoomController::class, 'rooms'])->name('tu.rooms');
    Route::post('/ruangan', [TuRoomController::class, 'storeRoom'])->name('tu.rooms.store');
    Route::put('/ruangan/{room}', [TuRoomController::class, 'updateRoom'])->name('tu.rooms.update');
    Route::delete('/ruangan/{room}', [TuRoomController::class, 'destroyRoom'])->name('tu.rooms.destroy');

    Route::get('/barang', [TuItemController::class, 'items'])->name('tu.items');
    Route::post('/barang', [TuItemController::class, 'storeItem'])->name('tu.items.store');
    Route::put('/barang/{item}', [TuItemController::class, 'updateItem'])->name('tu.items.update');
    Route::delete('/barang/{item}', [TuItemController::class, 'destroyItem'])->name('tu.items.destroy');

    Route::get('/penandatangan', [TuSignerController::class, 'signers'])->name('tu.signers');
    Route::post('/penandatangan', [TuSignerController::class, 'storeSigner'])->name('tu.signers.store');
    Route::put('/penandatangan/{signer}', [TuSignerController::class, 'updateSigner'])->name('tu.signers.update');
    Route::delete('/penandatangan/{signer}', [TuSignerController::class, 'destroySigner'])->name('tu.signers.destroy');

    Route::get('/pengguna', [TuUserController::class, 'users'])->name('tu.users');
    Route::post('/pengguna/{user}/status', [TuUserController::class, 'toggleUser'])->name('tu.users.toggle');

    Route::get('/laporan', [TuReportController::class, 'reports'])->name('tu.reports');
});

Route::middleware(['auth', 'active', 'role:mahasiswa'])->group(function () {
    Route::get('/katalog', [CatalogController::class, 'index'])->name('mahasiswa.catalog');
    Route::get('/peminjaman/create', [BookingController::class, 'create'])->name('mahasiswa.booking.create');
    Route::post('/peminjaman', [BookingController::class, 'store'])->name('mahasiswa.booking.store');
    Route::get('/peminjaman', [BookingController::class, 'index'])->name('mahasiswa.bookings');
    Route::post('/peminjaman/{booking}/batalkan', [BookingController::class, 'cancel'])->name('mahasiswa.booking.cancel');
    Route::get('/peminjaman/{booking}/perbaiki', [BookingController::class, 'repair'])->name('mahasiswa.booking.repair');
    Route::post('/peminjaman/{booking}/perbaiki', [BookingController::class, 'resubmit'])->name('mahasiswa.booking.resubmit');
    Route::get('/peminjaman/{booking}', [BookingController::class, 'show'])->name('mahasiswa.booking');
    Route::get('/survei', [SurveyController::class, 'index'])->name('mahasiswa.surveys');
    Route::get('/survei/{booking}/isi', [SurveyController::class, 'create'])->name('mahasiswa.survey.form');
    Route::post('/survei/{booking}/isi', [SurveyController::class, 'store'])->name('mahasiswa.survey.store');
    Route::get('/survei-hasil/{survey}', [SurveyController::class, 'show'])->name('mahasiswa.survey.result');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/kalender/events', [CalendarController::class, 'events'])->name('calendar.events');
    Route::get('/berkas/surat-pengajuan/{booking}', [DocumentController::class, 'privateApplication'])->name('mahasiswa.file.application');
    Route::get('/berkas/foto-survei/{survey}', [DocumentController::class, 'privateSurvey'])->name('mahasiswa.file.survey');
    Route::get('/berkas/surat-disposisi/{booking}', [DocumentController::class, 'dispositionPdf'])->name('mahasiswa.file.disposition');
});

Route::get('/kalender', [TuCalendarController::class, 'calendar'])
    ->middleware(['auth', 'active']);

Route::get('/verifikasi/{kode}', [DispositionVerificationController::class, 'show'])
    ->name('disposition.verify');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/news', [NewsController::class, 'index']);
});

require __DIR__ . '/auth.php';

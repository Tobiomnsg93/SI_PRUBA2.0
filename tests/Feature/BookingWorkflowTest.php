<?php

use App\Models\Booking;
use App\Models\Item;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingAvailabilityService;
use App\Services\BookingWorkflowService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function createWorkflowBooking(User $user, array $attributes): Booking
{
    return Booking::create(array_merge([
        'user_id' => $user->id,
        'nama_peminjam' => $user->name,
        'nim_peminjam' => $user->nim ?? '23080001',
        'jenis' => 'ruangan',
        'room_id' => null,
        'item_id' => null,
        'jumlah' => null,
        'tanggal' => '2026-12-20',
        'jam_mulai' => '10:00',
        'jam_selesai' => '11:00',
        'keperluan' => 'Kegiatan mahasiswa',
        'surat_pengajuan' => 'surat-pengajuan/existing.pdf',
        'status' => 'menunggu',
        'submitted_at' => now(),
    ], $attributes));
}

test('booking workflow stores a room booking and its initial log', function () {
    Storage::fake('local');
    $user = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true, 'nim' => '23080001']);
    $room = Room::create([
        'nama' => 'Ruang A',
        'kode' => 'RA-01',
        'kapasitas' => 20,
        'lokasi' => 'Gedung A',
        'aktif' => true,
    ]);

    $booking = app(BookingWorkflowService::class)->submit($user, [
        'jenis' => 'ruangan',
        'room_id' => $room->id,
        'tanggal' => '2026-12-20',
        'jam_mulai' => '10:00',
        'jam_selesai' => '11:00',
        'keperluan' => 'Kegiatan mahasiswa',
    ], UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'));

    expect($booking->status)->toBe('menunggu');
    $this->assertDatabaseHas('booking_logs', [
        'booking_id' => $booking->id,
        'status' => 'menunggu',
        'catatan' => 'Pengajuan dikirim.',
    ]);
    Storage::disk('local')->assertExists($booking->surat_pengajuan);
});

test('booking workflow rejects an overlapping room booking', function () {
    Storage::fake('local');
    $existingUser = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true, 'nim' => '23080001']);
    $requestingUser = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true, 'nim' => '23080002']);
    $room = Room::create([
        'nama' => 'Ruang B',
        'kode' => 'RB-01',
        'kapasitas' => 20,
        'lokasi' => 'Gedung B',
        'aktif' => true,
    ]);
    createWorkflowBooking($existingUser, ['room_id' => $room->id]);
    expect(app(BookingAvailabilityService::class)->findRoomConflict(
        $room->id,
        '2026-12-20',
        '10:30',
        '11:30',
    ))->not->toBeNull();

    try {
        app(BookingWorkflowService::class)->submit($requestingUser, [
            'jenis' => 'ruangan',
            'room_id' => $room->id,
            'tanggal' => '2026-12-20',
            'jam_mulai' => '10:30',
            'jam_selesai' => '11:30',
            'keperluan' => 'Kegiatan mahasiswa',
        ], UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'));
        $this->fail('Overlapping room booking should be rejected.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('tanggal');
    }

    expect(Booking::count())->toBe(1);
});

test('booking workflow rejects item requests exceeding remaining stock', function () {
    Storage::fake('local');
    $existingUser = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true, 'nim' => '23080001']);
    $requestingUser = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true, 'nim' => '23080002']);
    $item = Item::create([
        'nama' => 'Proyektor',
        'kode' => 'PR-01',
        'kategori' => 'Elektronik',
        'stok_total' => 2,
        'stok_rusak' => 0,
        'kondisi' => 'baik',
        'aktif' => true,
    ]);
    createWorkflowBooking($existingUser, [
        'jenis' => 'barang',
        'room_id' => null,
        'item_id' => $item->id,
        'jumlah' => 1,
    ]);
    expect(app(BookingAvailabilityService::class)->bookedItemQuantity(
        $item->id,
        '2026-12-20',
        '10:30',
        '11:30',
    ))->toBe(1);

    try {
        app(BookingWorkflowService::class)->submit($requestingUser, [
            'jenis' => 'barang',
            'item_id' => $item->id,
            'jumlah' => 2,
            'tanggal' => '2026-12-20',
            'jam_mulai' => '10:30',
            'jam_selesai' => '11:30',
            'keperluan' => 'Kegiatan mahasiswa',
        ], UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'));
        $this->fail('Item request exceeding remaining stock should be rejected.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('jumlah');
    }

    expect(Booking::count())->toBe(1);
});

test('booking workflow reports unavailable items instead of negative stock', function () {
    Storage::fake('local');
    $existingUser = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true, 'nim' => '23080001']);
    $requestingUser = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true, 'nim' => '23080002']);
    $item = Item::create([
        'nama' => 'Kamera',
        'kode' => 'KM-01',
        'kategori' => 'Elektronik',
        'stok_total' => 1,
        'stok_rusak' => 0,
        'kondisi' => 'baik',
        'aktif' => true,
    ]);
    createWorkflowBooking($existingUser, [
        'jenis' => 'barang',
        'room_id' => null,
        'item_id' => $item->id,
        'jumlah' => 1,
    ]);

    try {
        app(BookingWorkflowService::class)->submit($requestingUser, [
            'jenis' => 'barang',
            'item_id' => $item->id,
            'jumlah' => 1,
            'tanggal' => '2026-12-20',
            'jam_mulai' => '10:30',
            'jam_selesai' => '11:30',
            'keperluan' => 'Kegiatan mahasiswa',
        ], UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'));
        $this->fail('Unavailable item should be rejected.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('tanggal');
        expect($exception->errors()['tanggal'][0])->toContain('Stok Kamera sudah habis');
    }

    expect(Booking::count())->toBe(1);
});

test('booking workflow cancels a waiting booking and records the action', function () {
    $user = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true, 'nim' => '23080001']);
    $booking = createWorkflowBooking($user, []);

    app(BookingWorkflowService::class)->cancel($booking, $user);

    expect($booking->fresh()->status)->toBe('dibatalkan');
    $this->assertDatabaseHas('booking_logs', [
        'booking_id' => $booking->id,
        'status' => 'dibatalkan',
        'user_id' => $user->id,
    ]);
});

test('booking workflow resubmits a corrected booking and removes the old file', function () {
    Storage::fake('local');
    $user = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true, 'nim' => '23080001']);
    $oldPath = 'surat-pengajuan/old.pdf';
    Storage::disk('local')->put($oldPath, 'old document');
    $booking = createWorkflowBooking($user, [
        'status' => 'perlu_perbaikan',
        'surat_pengajuan' => $oldPath,
    ]);

    app(BookingWorkflowService::class)->resubmit(
        $booking,
        $user,
        UploadedFile::fake()->create('surat-baru.pdf', 100, 'application/pdf'),
    );

    $booking->refresh();
    expect($booking->status)->toBe('menunggu')
        ->and($booking->surat_pengajuan)->not->toBe($oldPath);
    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($booking->surat_pengajuan);
    $this->assertDatabaseHas('booking_logs', [
        'booking_id' => $booking->id,
        'status' => 'menunggu',
        'catatan' => 'Surat pengajuan diunggah ulang.',
    ]);
});

test('verification route returns not found for an unknown code', function () {
    $this->get(route('disposition.verify', 'unknown-code'))
        ->assertNotFound();
});

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Room;
use App\Models\Item;
use App\Models\Signer;
use App\Models\Booking;
use App\Models\BookingLog;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $tu = User::create([
            'name' => 'Staf TU',
            'nim' => null,
            'email' => 'tu@sipruba.ac.id',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'tu',
            'aktif' => true,
        ]);

        $mahasiswa = collect([
            ['name' => 'I Gusti Ngurah Mahasiswa', 'nim' => '2308601001', 'email' => 'mahasiswa1@sipruba.ac.id'],
            ['name' => 'Kadek Ayu Mahasiswa', 'nim' => '2308601002', 'email' => 'mahasiswa2@sipruba.ac.id'],
            ['name' => 'Komang Putra Mahasiswa', 'nim' => '2308601003', 'email' => 'mahasiswa3@sipruba.ac.id'],
        ])->map(fn (array $data) => User::create([
            ...$data,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'mahasiswa',
            'aktif' => true,
        ]));

        $roomNames = [
            'DH 101', 'DH 102', 'DH 103', 'DH 104', 'DH 105',
            'DH 201', 'DH 202', 'DH 203', 'DH 204', 'DH 205',
            'Lab Power', 'Lab Komputer', 'Ruang Sidang', 'Ruang Ujian',
        ];
        $rooms = collect($roomNames)->map(function (string $name, int $index) {
            return Room::create([
                'nama' => $name,
                'kode' => 'RM-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'kapasitas' => $name === 'Ruang Sidang' ? 30 : ($name === 'Ruang Ujian' ? 50 : 40),
                'lokasi' => 'Gedung DH',
                'fasilitas' => 'Meja, kursi, pencahayaan',
                'aktif' => true,
            ]);
        });

        $items = collect([
            ['nama' => 'Proyektor', 'kode' => 'INV-PRO-001', 'kategori' => 'Audio Visual', 'stok_total' => 6, 'stok_rusak' => 0],
            ['nama' => 'Kabel HDMI', 'kode' => 'INV-HDMI-001', 'kategori' => 'Kabel', 'stok_total' => 20, 'stok_rusak' => 1],
            ['nama' => 'Kursi', 'kode' => 'INV-KUR-001', 'kategori' => 'Perabot', 'stok_total' => 100, 'stok_rusak' => 3],
            ['nama' => 'Meja', 'kode' => 'INV-MEJA-001', 'kategori' => 'Perabot', 'stok_total' => 50, 'stok_rusak' => 2],
        ])->map(fn (array $data) => Item::create([
            ...$data,
            'kondisi' => 'baik',
            'lokasi' => 'Gudang Gedung DH',
            'aktif' => true,
        ]));

        Signer::create(['nama' => 'Dr. I Made Adhi, S.T., M.T.', 'jabatan' => 'Koordinator Tata Usaha', 'nip' => '198501012010121001', 'aktif' => true]);
        Signer::create(['nama' => 'Ir. Nyoman Wirawan, M.T.', 'jabatan' => 'Koordinator Program Studi', 'nip' => '197804102005011002', 'aktif' => true]);

        $statuses = ['menunggu', 'perlu_perbaikan', 'disetujui', 'menunggu_survei', 'ditolak', 'dibatalkan', 'selesai'];
        foreach ($statuses as $index => $status) {
            $student = $mahasiswa[$index % $mahasiswa->count()];
            $isRoom = $index % 2 === 0;
            $booking = Booking::create([
                'user_id' => $student->id,
                'nama_peminjam' => $student->name,
                'nim_peminjam' => $student->nim,
                'jenis' => $isRoom ? 'ruangan' : 'barang',
                'room_id' => $isRoom ? $rooms[$index % $rooms->count()]->id : null,
                'item_id' => $isRoom ? null : $items[$index % $items->count()]->id,
                'jumlah' => $isRoom ? null : ($index % 3) + 1,
                'tanggal' => now()->addDays($index - 2)->toDateString(),
                'jam_mulai' => sprintf('%02d:00:00', 8 + $index),
                'jam_selesai' => sprintf('%02d:00:00', 10 + $index),
                'keperluan' => 'Contoh kegiatan praktikum dan rapat',
                'surat_pengajuan' => 'surat-contoh/' . ($index + 1) . '.pdf',
                'nomor_surat_pengajuan' => 'SP-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'status' => $status,
                'catatan_tu' => $status === 'perlu_perbaikan' ? 'Surat pengajuan belum dilengkapi tanda tangan.' : null,
                'validator_id' => in_array($status, ['disetujui', 'ditolak', 'menunggu_survei', 'selesai']) ? $tu->id : null,
                'submitted_at' => now()->subHours(7 - $index),
                'validated_at' => in_array($status, ['disetujui', 'ditolak', 'menunggu_survei', 'selesai']) ? now()->subHour() : null,
            ]);

            BookingLog::create([
                'booking_id' => $booking->id,
                'status' => 'menunggu',
                'catatan' => 'Pengajuan dibuat.',
                'user_id' => $student->id,
            ]);
            if ($status !== 'menunggu') {
                BookingLog::create([
                    'booking_id' => $booking->id,
                    'status' => $status,
                    'catatan' => 'Contoh perubahan status.',
                    'user_id' => $tu->id,
                ]);
            }
        }
    }
}

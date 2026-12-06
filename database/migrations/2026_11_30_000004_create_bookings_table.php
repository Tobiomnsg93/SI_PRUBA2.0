<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nama_peminjam');
            $table->string('nim_peminjam');
            $table->enum('jenis', ['ruangan', 'barang']);
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('jumlah')->nullable();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->text('keperluan');
            $table->string('surat_pengajuan');
            $table->string('nomor_surat_pengajuan')->nullable();
            $table->enum('status', [
                'menunggu', 'perlu_perbaikan', 'disetujui',
                'menunggu_survei', 'ditolak', 'dibatalkan', 'selesai',
            ])->default('menunggu');
            $table->text('catatan_tu')->nullable();
            $table->foreignId('validator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'tanggal', 'jam_mulai', 'jam_selesai'], 'bookings_room_schedule_index');
            $table->index(['item_id', 'tanggal', 'jam_mulai', 'jam_selesai'], 'bookings_item_schedule_index');
            $table->index('status');
            $table->index(['status', 'submitted_at']);
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_ruangan_check CHECK ((jenis = 'ruangan' AND room_id IS NOT NULL AND item_id IS NULL) OR (jenis = 'barang' AND item_id IS NOT NULL AND room_id IS NULL AND jumlah IS NOT NULL AND jumlah > 0))");
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_waktu_check CHECK (jam_selesai > jam_mulai)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};

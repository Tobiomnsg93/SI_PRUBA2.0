<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bookings') || DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE bookings DROP CONSTRAINT bookings_ruangan_check');
        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_ruangan_check CHECK (
            (jenis = 'ruangan' AND item_id IS NULL)
            OR
            (jenis = 'barang' AND item_id IS NOT NULL AND room_id IS NULL AND jumlah IS NOT NULL AND jumlah > 0)
        )");
    }

    public function down(): void
    {
        if (! Schema::hasTable('bookings') || DB::getDriverName() !== 'mysql') {
            return;
        }

        if (DB::table('bookings')->where('jenis', 'ruangan')->whereNull('room_id')->exists()) {
            throw new RuntimeException('Cannot restore the room booking constraint while bookings reference deleted rooms.');
        }

        DB::statement('ALTER TABLE bookings DROP CONSTRAINT bookings_ruangan_check');
        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_ruangan_check CHECK (
            (jenis = 'ruangan' AND room_id IS NOT NULL AND item_id IS NULL)
            OR
            (jenis = 'barang' AND item_id IS NOT NULL AND room_id IS NULL AND jumlah IS NOT NULL AND jumlah > 0)
        )");
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bookings')) {
            return;
        }

        DB::table('bookings')->where('status', 'perbaikan')->update(['status' => 'perlu_perbaikan']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bookings MODIFY status ENUM(
                'menunggu',
                'perlu_perbaikan',
                'disetujui',
                'menunggu_survei',
                'ditolak',
                'dibatalkan',
                'selesai'
            ) NOT NULL DEFAULT 'menunggu'");
        }
    }

    public function down(): void
    {
    }
};

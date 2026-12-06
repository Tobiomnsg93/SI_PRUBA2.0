<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->enum('kondisi_setelah', ['baik', 'rusak_ringan', 'rusak_berat', 'hilang']);
            $table->unsignedInteger('jumlah_bermasalah')->default(0);
            $table->boolean('fungsi_normal');
            $table->boolean('kelengkapan_lengkap');
            $table->text('catatan')->nullable();
            $table->string('foto')->nullable();
            $table->boolean('ditindaklanjuti')->default(false);
            $table->text('catatan_tu')->nullable();
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE booking_surveys ADD CONSTRAINT booking_surveys_masalah_check CHECK ((kondisi_setelah = 'baik' AND jumlah_bermasalah = 0) OR (kondisi_setelah <> 'baik' AND jumlah_bermasalah > 0))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_surveys');
    }
};

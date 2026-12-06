<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kode')->unique();
            $table->string('kategori');
            $table->unsignedInteger('stok_total');
            $table->unsignedInteger('stok_rusak')->default(0);
            $table->enum('kondisi', ['baik', 'rusak', 'perawatan'])->default('baik');
            $table->text('catatan_kondisi')->nullable();
            $table->string('lokasi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE items ADD CONSTRAINT items_stok_rusak_check CHECK (stok_rusak <= stok_total)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};

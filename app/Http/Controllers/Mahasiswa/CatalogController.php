<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Room;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $jenis = $request->string('jenis')->toString();

        $rooms = $jenis === 'barang' ? collect() : Room::where('aktif', true)->orderBy('nama')->get()->map(fn (Room $room) => [
            'id' => $room->id,
            'jenis' => 'ruangan',
            'nama' => $room->nama,
            'kode' => $room->kode,
            'meta' => 'Kapasitas ' . $room->kapasitas . ' orang',
            'lokasi' => $room->lokasi,
            'detail' => $room->fasilitas,
            'tersedia' => true,
        ]);

        $items = $jenis === 'ruangan' ? collect() : Item::where('aktif', true)->orderBy('nama')->get()->map(fn (Item $item) => [
            'id' => $item->id,
            'jenis' => 'barang',
            'nama' => $item->nama,
            'kode' => $item->kode,
            'meta' => 'Stok tersedia ' . max(0, $item->stok_total - $item->stok_rusak),
            'lokasi' => $item->lokasi,
            'detail' => $item->kategori,
            'tersedia' => $item->stok_total > $item->stok_rusak,
        ]);

        return Inertia::render('Mahasiswa/Index', [
            'section' => 'catalog',
            'title' => 'Katalog Ruangan dan Barang',
            'catalog' => $rooms->concat($items)->values(),
            'filters' => ['jenis' => $jenis ?: 'semua'],
        ]);
    }
}

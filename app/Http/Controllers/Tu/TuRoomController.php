<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TuRoomController extends Controller
{
    public function rooms()
    {
        return Inertia::render('TU/Index', [
            'section' => 'rooms',
            'title' => 'Data Ruangan',
            'rooms' => Room::orderBy('nama')->get(),
        ]);
    }

    public function storeRoom(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|max:50',
            'kapasitas' => 'required|integer|min:1',
            'lokasi' => 'nullable|string|max:255',
            'fasilitas' => 'nullable|string|max:1000',
            'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        Room::create($data);

        return back()->with('success', 'Ruangan berhasil ditambahkan.');
    }

    public function updateRoom(Request $request, Room $room)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|max:50',
            'kapasitas' => 'required|integer|min:1',
            'lokasi' => 'nullable|string|max:255',
            'fasilitas' => 'nullable|string|max:1000',
            'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        $room->update($data);

        return back()->with('success', 'Ruangan berhasil diperbarui.');
    }

    public function destroyRoom(Room $room)
    {
        $room->delete();
        return back()->with('success', 'Ruangan berhasil dihapus.');
    }
}

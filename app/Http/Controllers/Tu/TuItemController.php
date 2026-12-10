<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TuItemController extends Controller
{
    public function items()
    {
        return Inertia::render('TU/Index', [
            'section' => 'items',
            'title' => 'Data Barang',
            'items' => Item::orderBy('nama')->get(),
        ]);
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|max:50',
            'kategori' => 'nullable|string|max:255',
            'stok_total' => 'required|integer|min:0',
            'stok_rusak' => 'required|integer|min:0',
            'kondisi' => 'required|in:baik,rusak',
            'lokasi' => 'nullable|string|max:255',
            'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        Item::create($data);

        return back()->with('success', 'Barang berhasil ditambahkan.');
    }

    public function updateItem(Request $request, Item $item)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|max:50',
            'kategori' => 'nullable|string|max:255',
            'stok_total' => 'required|integer|min:0',
            'stok_rusak' => 'required|integer|min:0',
            'kondisi' => 'required|in:baik,rusak',
            'lokasi' => 'nullable|string|max:255',
            'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        $item->update($data);

        return back()->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroyItem(Item $item)
    {
        $item->delete();
        return back()->with('success', 'Barang berhasil dihapus.');
    }
}

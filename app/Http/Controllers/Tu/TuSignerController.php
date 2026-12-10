<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Signer;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TuSignerController extends Controller
{
    public function signers()
    {
        return Inertia::render('TU/Index', [
            'section' => 'signers',
            'title' => 'Data Penandatangan',
            'signers' => Signer::orderBy('nama')->get(),
        ]);
    }

    public function storeSigner(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:255',
            'nip' => 'nullable|string|max:100',
            'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        Signer::create($data);

        return back()->with('success', 'Penandatangan berhasil ditambahkan.');
    }

    public function updateSigner(Request $request, Signer $signer)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:255',
            'nip' => 'nullable|string|max:100',
            'aktif' => 'boolean',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        $signer->update($data);

        return back()->with('success', 'Penandatangan berhasil diperbarui.');
    }

    public function destroySigner(Signer $signer)
    {
        $signer->delete();
        return back()->with('success', 'Penandatangan berhasil dihapus.');
    }
}

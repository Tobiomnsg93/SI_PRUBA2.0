<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;

class TuUserController extends Controller
{
    public function users()
    {
        return Inertia::render('TU/Index', [
            'section' => 'users',
            'title' => 'Data Pengguna',
            'users' => User::orderBy('role')->orderBy('name')->get(['id', 'name', 'nim', 'email', 'role', 'aktif']),
        ]);
    }

    public function toggleUser(User $user)
    {
        $user->aktif = !$user->aktif;
        $user->save();

        return back()->with('success', 'Status akun berhasil diperbarui.');
    }
}

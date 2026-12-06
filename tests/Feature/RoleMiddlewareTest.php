<?php

use App\Models\User;

test('tu dashboard is forbidden for mahasiswa', function () {
    $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true]);

    $this->actingAs($mahasiswa)
        ->get('/tu/dashboard')
        ->assertForbidden();
});

test('mahasiswa dashboard is forbidden for tu', function () {
    $tu = User::factory()->create(['role' => 'tu', 'aktif' => true]);

    $this->actingAs($tu)
        ->get('/mahasiswa/dashboard')
        ->assertForbidden();
});

test('tu can open tu dashboard', function () {
    $tu = User::factory()->create(['role' => 'tu', 'aktif' => true]);

    $this->actingAs($tu)
        ->get('/tu/dashboard')
        ->assertOk();
});

test('legacy admin role uses tu dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin', 'aktif' => true]);

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertRedirect(route('tu.dashboard'));

    $this->actingAs($admin)
        ->get('/tu/dashboard')
        ->assertOk();
});

test('mahasiswa dashboard shows only personal booking data', function () {
    $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'aktif' => true]);

    $response = $this->actingAs($mahasiswa)->get('/mahasiswa/dashboard');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Home')
            ->where('dashboardType', 'mahasiswa')
            ->where('statsMahasiswa.menunggu', 0)
            ->has('peminjamanTerbaru', 0)
        );
});

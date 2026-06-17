<?php
// database/seeders/LabSeeder.php

namespace Database\Seeders;

use App\Models\Lab;
use App\Models\User;
use Illuminate\Database\Seeder;

class LabSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Lab Pertama (Fotografi) ───────────────────────────────────────────────
        $labFoto = Lab::create([
            'name'        => 'Lab Fotografi',
            'type'        => 'photography', // <-- Ini yang jadi pembeda UI
            'code'        => 'LAB-FOTO-001',
            'description' => 'Lab khusus untuk pemotretan komersial, penyewaan alat kamera, dan studio lighting.',
            'image'       => 'default-lab-foto.jpg',
            'logo'        => 'logo-lab-foto.png',
            'email'       => 'studio@labfoto.com',
            'phone'       => '02212345678',
            'address'     => 'Gedung Fakultas, UPI Bandung',
            'is_active'   => true,
        ]);

        $adminFoto = User::where('email', 'admin.foto@lab.com')->first();
        if ($adminFoto) {
            $labFoto->users()->attach($adminFoto->id, [
                'role'      => 'lab_admin',
                'joined_at' => now(),
            ]);
        }

        // ─── Lab Kedua (Komputer / Multimedia) ─────────────────────────────────────────────────
        $labMulti = Lab::create([
            'name'        => 'Lab Komputer Multimedia',
            'type'        => 'computer', // <-- Tipe untuk lab komputer
            'code'        => 'LAB-MULTI-001',
            'description' => 'Lab terpadu untuk pengembangan proyek animasi 3D, Virtual Reality, dan riset interaktif.',
            'image'       => 'default-lab-multi.jpg',
            'logo'        => 'logo-lab-multi.png',
            'email'       => 'komputer@labmulti.com',
            'phone'       => '02287654321',
            'address'     => 'Gedung Fakultas, UPI Bandung',
            'is_active'   => true,
        ]);

        $adminMulti = User::where('email', 'admin.multi@lab.com')->first();
        if ($adminMulti) {
            $labMulti->users()->attach($adminMulti->id, [
                'role'      => 'lab_admin',
                'joined_at' => now(),
            ]);
        }

        // ─── Opsional: Lab Ketiga (Audio) ─────────────────────────────────────────────────
        // Bisa kamu tambahkan sendiri dengan 'type' => 'audio'
    }
}
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Super Admin ──────────────────────────────────────────────────────────
        $super = User::create([
            'name'      => 'Super Administrator',
            'email'     => 'super@admin.com',
            'password'  => Hash::make('password'),
            'role'      => 'super_admin',
            'phone'     => '08111111111',
            'is_active' => true,
        ]);
        $super->assignRole('super_admin');

        // ─── Lab Admin 1 (Fotografi) ──────────────────────────────────────────────
        $lab1 = User::create([
            'name'      => 'Admin Lab Fotografi',
            'email'     => 'admin.foto@lab.com',
            'password'  => Hash::make('password'),
            'role'      => 'lab_admin',
            'phone'     => '08222222222',
            'is_active' => true,
        ]);
        $lab1->assignRole('lab_admin');

        // ─── Lab Admin 2 (Multimedia) ─────────────────────────────────────────────
        $lab2 = User::create([
            'name'      => 'Admin Lab Multimedia',
            'email'     => 'admin.multi@lab.com',
            'password'  => Hash::make('password'),
            'role'      => 'lab_admin',
            'phone'     => '08333333333',
            'is_active' => true,
        ]);
        $lab2->assignRole('lab_admin');

        // ─── Mahasiswa Pendidikan Multimedia UPI ──────────────────────────────────
        $mahasiswaList = [
            ['name' => 'Mochamad Irfan Hidayat', 'rfid_uid' => '0013586610'],
            ['name' => 'Raden Muhammad',         'rfid_uid' => '0013559992'],
            ['name' => 'Rizki Dwi',              'rfid_uid' => '0013901483'],
            ['name' => 'Aryadhika',              'rfid_uid' => '0013627930'],
            ['name' => 'Faishal Rifqi',          'rfid_uid' => '0013631856'],
            ['name' => 'Satira Lutfia',          'rfid_uid' => '0013684797'],
            ['name' => 'Perwira Ali',            'rfid_uid' => '0013609563'],
            ['name' => 'Salman Fariz',           'rfid_uid' => '0013649483'],
            ['name' => 'Dinda Aisyah',           'rfid_uid' => '0013476111'],
            ['name' => 'Iwanul Hakim',           'rfid_uid' => '0013802475'],
        ];

        foreach ($mahasiswaList as $index => $mhs) {
            // Generate email dari nama tanpa spasi & huruf kecil semua (contoh: rizkidwi@upi.edu)
            $email = strtolower(str_replace(' ', '', $mhs['name'])) . '@upi.edu';

            // Generate dummy phone number biar unik tiap user
            $dummyPhone = '08444444' . str_pad($index, 3, '0', STR_PAD_LEFT);

            $user = User::create([
                'name'      => $mhs['name'],
                'email'     => $email,
                'password'  => Hash::make('password'), // Semua password defaultnya 'password'
                'role'      => 'user',
                'rfid_uid'  => $mhs['rfid_uid'],
                'phone'     => $dummyPhone,
                'is_active' => true,
            ]);

            $user->assignRole('user');
        }
    }
}

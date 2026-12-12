<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
{
    User::forceCreate([
        'name'     => 'Admin',
        'email'    => 'admin@mail.com',
        'password' => Hash::make('admin123'),
        'role'     => 'admin',
    ]);

<<<<<<< HEAD
    User::forceCreate([
        'name'     => 'User Biasa',
        'email'    => 'user@mail.com',
        'password' => Hash::make('user123'),
        'role'     => 'user',
    ]);
}
=======
        User::forceCreate([
            'name' => 'User',
            'email' => 'user@mail.com',
            'password' => Hash::make('user123'),
            'role' => 'user',
        ]);

        DB::table('ekspedisi')->insertOrIgnore([
            [
                'kode' => 'JNE',
                'nama_ekspedisi' => 'JNE Express',
                'nomor_telepon' => '021-2927-8888',
                'layanan' => 'Reguler',
                'zonasi' => 'Nasional',
            ],
            [
                'kode' => 'JNT',
                'nama_ekspedisi' => 'J&T Express',
                'nomor_telepon' => '021-8066-1888',
                'layanan' => 'Express',
                'zonasi' => 'Nasional',
            ],
            [
                'kode' => 'SICEPAT',
                'nama_ekspedisi' => 'SiCepat Ekspres',
                'nomor_telepon' => '021-5020-0050',
                'layanan' => 'Reguler',
                'zonasi' => 'Nasional',
            ],
        ]);
    }
>>>>>>> f55e678 (feat: tambah endpoint API /api/ekspedisi)
}

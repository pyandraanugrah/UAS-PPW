<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@lab.test'],
            [
                'name' => 'Petugas Lab',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'pembaca@lab.test'],
            [
                'name' => 'Mahasiswa',
                'password' => Hash::make('pembaca123'),
                'role' => 'pembaca',
            ]
        );
    }
}

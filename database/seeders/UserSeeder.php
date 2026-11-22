<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Akun Pemilik (Owner)
        User::firstOrCreate(
            ['email' => 'owner@bolensansaisha.com'],
            [
                'name' => 'Pemilik Sansaisha',
                'password' => Hash::make('password123'),
                'role' => 'owner',
                'is_active' => true,
            ]
        );

        // 2. Akun Staf Operasional / Kasir (Staff)
        User::firstOrCreate(
            ['email' => 'staff@bolensansaisha.com'],
            [
                'name' => 'Staf Operasional',
                'password' => Hash::make('password123'),
                'role' => 'staff',
                'is_active' => true,
            ]
        );
    }
}

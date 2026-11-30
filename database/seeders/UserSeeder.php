<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        // Admin Account
        User::updateOrCreate(
            ['email' => 'admin@cargotrace.com'],
            [
                'name' => 'Alexander Vance',
                'password' => $password,
                'role' => 'ADMIN',
                'company_name' => 'CargoTrace Global Operations',
                'phone' => '+1 (555) 019-2834',
                'avatar' => null,
            ]
        );

        // Logistics Operator Account
        User::updateOrCreate(
            ['email' => 'operator@cargotrace.com'],
            [
                'name' => 'Budi Santoso',
                'password' => $password,
                'role' => 'OPERATOR',
                'company_name' => 'Maritime Terminal Operations Hub',
                'phone' => '+62 811-9876-5432',
                'avatar' => null,
            ]
        );

        // Customer Account 1 (as in reference screenshot)
        User::updateOrCreate(
            ['email' => 'sultan@cargotrace.com'],
            [
                'name' => 'Sultan Iskandar',
                'password' => $password,
                'role' => 'CUSTOMER',
                'company_name' => 'PT Nusantara Makmur Logistik',
                'phone' => '+62 812-3456-7890',
                'avatar' => null,
            ]
        );

        // Customer Account 2
        User::updateOrCreate(
            ['email' => 'customer@cargotrace.com'],
            [
                'name' => 'Elena Rostova',
                'password' => $password,
                'role' => 'CUSTOMER',
                'company_name' => 'Trans-Eurasia Import & Export Corp',
                'phone' => '+49 30 901820',
                'avatar' => null,
            ]
        );
    }
}

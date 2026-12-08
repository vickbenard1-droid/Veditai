<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::updateOrCreate(
            ['email' => 'admin@vedit.ai'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('VeditAdmin2026!Secure'),
                'role' => 'super_admin',
                'two_factor_pin' => '749201',
                'two_factor_enabled' => false,
                'status' => 'active',
            ]
        );
    }
}

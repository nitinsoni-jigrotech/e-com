<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Store Admin',
                'password' => Hash::make('password'),
                'phone' => '9876543210',
                'shop_name' => 'RepairSource Wholesale HQ',
                'gst_number' => '07AABCU9603R1ZM',
                'default_address' => 'Shop 14, Gaffar Market, Karol Bagh, New Delhi 110005',
                'email_verified_at' => now(),
            ]
        );
        $admin->forceFill(['is_admin' => true])->save();

        $customer = User::updateOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Rajesh Mobile Care',
                'password' => Hash::make('password'),
                'phone' => '9811223344',
                'shop_name' => 'Rajesh Mobile Repair & Spares',
                'gst_number' => '27AAACR5055K1Z7',
                'default_address' => '21 Lamington Road, Grant Road East, Mumbai 400007',
                'email_verified_at' => now(),
            ]
        );
        $customer->forceFill(['is_admin' => false])->save();
    }
}

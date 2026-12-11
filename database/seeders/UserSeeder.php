<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed 1 Admin/Owner account and 2 tenant accounts for development and isolation testing.
     */
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@mausewabooth.test']);
        $admin->fill([
            'name' => 'Owner Mau Sewa Booth',
            'phone' => '081200000001',
            'password' => Hash::make('password'),
        ]);
        $admin->role = Role::Admin;
        $admin->save();

        $tenants = [
            [
                'email' => 'penyewa1@mausewabooth.test',
                'name' => 'Panitia Expo Kampus',
                'phone' => '081200000011',
            ],
            [
                'email' => 'penyewa2@mausewabooth.test',
                'name' => 'EO Kreatif Nusantara',
                'phone' => '081200000012',
            ],
        ];

        foreach ($tenants as $data) {
            $tenant = User::firstOrNew(['email' => $data['email']]);
            $tenant->fill([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'password' => Hash::make('password'),
            ]);
            $tenant->role = Role::Tenant;
            $tenant->save();
        }
    }
}

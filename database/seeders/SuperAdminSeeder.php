<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $phone = env('SUPER_ADMIN_PHONE');
        $password = env('SUPER_ADMIN_PASSWORD');

        if (! $phone || ! $password) {
            throw new \RuntimeException(
                'Super Admin credentials are missing from the environment.'
            );
        }

        $user = User::firstOrCreate(
            ['phone' => $phone],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'password' => $password,
                'locale' => 'ar',
                'phone_verified_at' => now(),
                'must_change_password' => true,
                'is_active' => true,
            ]
        );

        $user->assignRole('super_admin');
    }
}

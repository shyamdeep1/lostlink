<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = config('lostlink.admin_password');

        if (empty($password)) {
            throw new RuntimeException('LOSTLINK_ADMIN_PASSWORD is not set.');
        }

        User::updateOrCreate(
            ['email' => config('lostlink.admin_email')],
            [
                'name' => 'Admin',
                'password' => Hash::make($password),
                'role' => UserRole::Admin,
                'is_active' => true,
            ]
        );
    }
}

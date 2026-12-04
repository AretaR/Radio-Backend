<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('app.admin.email');
        $password = config('app.admin.password');
        $name = config('app.admin.name', 'Admin');

        if (blank($password)) {
            $this->command?->warn('ADMIN_PASSWORD is not set — skipping admin user creation.');

            return;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
            ]
        );

        $this->command?->info("Admin user ready: {$user->email}");
    }
}

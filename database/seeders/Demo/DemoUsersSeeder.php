<?php

namespace Database\Seeders\Demo;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['Elena Vargas', 'manager@riameldemo.test', UserRole::Manager],
            ['Marco Dela Peña', 'secretary@riameldemo.test', UserRole::Secretary],
            ['Andres Cruz', 'flockman01@riameldemo.test', UserRole::Flockman],
            ['Benito Santos', 'flockman02@riameldemo.test', UserRole::Flockman],
            ['Carlo Reyes', 'flockman03@riameldemo.test', UserRole::Flockman],
            ['Diego Ramos', 'flockman04@riameldemo.test', UserRole::Flockman],
            ['Emilio Garcia', 'flockman05@riameldemo.test', UserRole::Flockman],
            ['Felix Mendoza', 'flockman06@riameldemo.test', UserRole::Flockman],
            ['Gino Aquino', 'flockman07@riameldemo.test', UserRole::Flockman],
            ['Hector Villanueva', 'flockman08@riameldemo.test', UserRole::Flockman],
            ['Ismael Bautista', 'flockman09@riameldemo.test', UserRole::Flockman],
            ['Jomar Flores', 'flockman10@riameldemo.test', UserRole::Flockman],
            ['Kevin Dela Cruz', 'flockman11@riameldemo.test', UserRole::Flockman],
        ];

        foreach ($users as [$name, $email, $role]) {
            User::query()->updateOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'Password123!', 'role' => $role, 'is_active' => true,
            ]);
        }
    }
}

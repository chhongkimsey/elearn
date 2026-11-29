<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserRoleSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name'     => 'System Admin',
                'email'    => 'admin@test.com',
                'role'     => 'admin',
                'password' => Hash::make('password'),
            ],
            [
                'name'     => 'Default Teacher',
                'email'    => 'teacher@test.com',
                'role'     => 'teacher',
                'password' => Hash::make('password'),
            ],
            [
                'name'     => 'Default Student',
                'email'    => 'student@test.com',
                'role'     => 'student',
                'password' => Hash::make('password'),
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }
    }
}
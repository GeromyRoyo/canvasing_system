<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $head = User::updateOrCreate(
            ['email' => 'head@canvass.test'],
            [
                'name' => 'Maria Santos',
                'password' => 'password',
                'role' => UserRole::Head,
                'phone' => '0917 000 0001',
                'is_active' => true,
            ],
        );

        User::updateOrCreate(
            ['email' => 'member@canvass.test'],
            [
                'name' => 'Juan Dela Cruz',
                'password' => 'password',
                'role' => UserRole::Member,
                'phone' => '0917 000 0002',
                'is_active' => true,
                'created_by' => $head->id,
            ],
        );

        User::updateOrCreate(
            ['email' => 'member2@canvass.test'],
            [
                'name' => 'Ana Reyes',
                'password' => 'password',
                'role' => UserRole::Member,
                'phone' => '0917 000 0003',
                'is_active' => true,
                'created_by' => $head->id,
            ],
        );

        User::updateOrCreate(
            ['email' => 'vendor@canvass.test'],
            [
                'name' => 'Vendor Contact',
                'password' => 'password',
                'role' => UserRole::Member,
                'phone' => '0917 000 0004',
                'is_active' => true,
                'created_by' => $head->id,
            ],
        );
    }
}

<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@canvass.test'],
            [
                'name' => 'Alexis Mendoza',
                'position' => 'System Administrator',
                'phone' => '0917-555-0200',
                'role' => UserRole::Admin,
                'is_active' => true,
                'password' => 'password',
            ],
        );

        User::updateOrCreate(
            ['email' => 'employee@canvass.test'],
            [
                'name' => 'Juan Dela Cruz',
                'position' => 'Administrative Officer',
                'phone' => '0917-555-0202',
                'role' => UserRole::Employee,
                'is_active' => true,
                'password' => 'password',
            ],
        );

        $suppliers = Supplier::orderBy('code')->get();

        foreach ($suppliers as $index => $supplier) {
            User::updateOrCreate(
                ['email' => 'supplier'.($index + 1).'@canvass.test'],
                [
                    'name' => $supplier->contact_person,
                    'position' => 'Supplier Representative',
                    'phone' => $supplier->phone,
                    'role' => UserRole::Supplier,
                    'supplier_id' => $supplier->id,
                    'is_active' => true,
                    'password' => 'password',
                ],
            );
        }
    }
}

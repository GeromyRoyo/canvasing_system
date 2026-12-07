<?php

namespace Database\Seeders;

use App\Enums\AccreditationStatus;
use App\Enums\SupplierStatus;
use App\Models\Budget;
use App\Models\Department;
use App\Models\Supplier;
use App\Models\SupplierCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProcurementMasterDataSeeder extends Seeder
{
    /**
     * Minimal development master data so the purchase-request form is usable.
     * Adjust or replace these records with the organization's real data.
     */
    public function run(): void
    {
        $department = Department::updateOrCreate(
            ['code' => 'ADM'],
            ['name' => 'Administration', 'is_active' => true],
        );

        Budget::updateOrCreate(
            [
                'department_id' => $department->id,
                'fiscal_year' => (int) now()->year,
                'code' => 'GENERAL',
            ],
            [
                'allocated_amount' => 500000,
                'is_active' => true,
            ],
        );

        $categories = collect([
            'Office Supplies', 'Furniture', 'IT Equipment', 'Printing Services', 'Cleaning Supplies',
        ])->mapWithKeys(fn (string $name) => [
            $name => SupplierCategory::updateOrCreate(['name' => $name]),
        ]);

        $suppliers = [
            [
                'business_name' => 'Villasis Office & School Supply',
                'contact_person' => 'Juan Dela Cruz',
                'email' => 'sales@villasisoffice.test',
                'phone' => '075 555 1201',
                'city' => 'Villasis',
                'province' => 'Pangasinan',
                'categories' => ['Office Supplies', 'Printing Services'],
            ],
            [
                'business_name' => 'Rosales Commercial Center',
                'contact_person' => 'Maria Santos',
                'email' => 'info@rosalescommercial.test',
                'phone' => '075 555 1204',
                'city' => 'Rosales',
                'province' => 'Pangasinan',
                'categories' => ['Office Supplies', 'Furniture'],
            ],
            [
                'business_name' => 'Urdaneta Office Warehouse',
                'contact_person' => 'Ana Reyes',
                'email' => 'sales@urdanetaoffice.test',
                'phone' => '075 555 1205',
                'city' => 'Urdaneta City',
                'province' => 'Pangasinan',
                'categories' => ['IT Equipment', 'Office Supplies'],
            ],
        ];

        $firstSupplier = null;

        foreach ($suppliers as $data) {
            $supplier = Supplier::updateOrCreate(
                ['business_name' => $data['business_name']],
                [
                    'contact_person' => $data['contact_person'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'city' => $data['city'],
                    'province' => $data['province'],
                    'status' => SupplierStatus::Active,
                    'accreditation_status' => AccreditationStatus::Accredited,
                    'accredited_at' => now()->toDateString(),
                ],
            );

            $supplier->categories()->sync(
                collect($data['categories'])->map(fn (string $name) => $categories->get($name)->id)->all(),
            );

            $firstSupplier ??= $supplier;
        }

        if ($firstSupplier) {
            User::query()
                ->where('email', 'vendor@canvass.test')
                ->update(['supplier_id' => $firstSupplier->id]);
        }
    }
}

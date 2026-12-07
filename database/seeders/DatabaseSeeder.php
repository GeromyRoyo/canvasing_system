<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            StoreSeeder::class,
            ItemSeeder::class,
            PriceSeeder::class,
            DemoCanvassSeeder::class,
            ProcurementSettingsSeeder::class,
            ProcurementRolesSeeder::class,
            ProcurementMasterDataSeeder::class,
            ProcurementApprovalSeeder::class,
        ]);
    }
}

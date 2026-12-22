<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'code' => 'SUP-001',
                'name' => 'Urdaneta Office Essentials',
                'contact_person' => 'Maria Lourdes Ramos',
                'email' => 'sales@urdaneta-office.test',
                'phone' => '0917-555-0101',
                'address' => '112 Rizal Street, Poblacion',
                'categories' => 'Office Supplies, Paper Products, Writing Materials, Office Equipment, Furniture, Packaging Materials, Printing Services, School Supplies',
            ],
            [
                'code' => 'SUP-002',
                'name' => 'Pangasinan School Supply Hub',
                'contact_person' => 'Roberto Villanueva',
                'email' => 'orders@pangasinan-school.test',
                'phone' => '0917-555-0102',
                'address' => '45 McArthur Highway, Nancayasan',
                'categories' => 'School Supplies, Educational Materials, Art Supplies, Office Supplies, Paper Products, Writing Materials, Packaging Materials, Printing Services, Office Equipment, Furniture, Medical Supplies',
            ],
            [
                'code' => 'SUP-003',
                'name' => 'Northgate Computer & Peripherals',
                'contact_person' => 'Angelo Fernandez',
                'email' => 'sales@northgate-computer.test',
                'phone' => '0917-555-0103',
                'address' => '88 Alexander Street, Poblacion',
                'categories' => 'Computers, Peripherals, IT Equipment, Office Equipment, Office Supplies, Electrical Supplies, Cleaning Equipment, Tools, Furniture, Packaging Materials, Paper Products, Printing Services',
            ],
            [
                'code' => 'SUP-004',
                'name' => 'Urdaneta Industrial Hardware',
                'contact_person' => 'Benito Aquino',
                'email' => 'counter@urdaneta-hardware.test',
                'phone' => '0917-555-0104',
                'address' => '203 Binalonan Road, Nancayasan',
                'categories' => 'Hardware, Tools, Construction Supplies, Electrical Supplies, Lighting, Safety Equipment, Cleaning Equipment, Furniture, Packaging Materials, First Aid',
            ],
            [
                'code' => 'SUP-005',
                'name' => 'Ilocos-Region Janitorial Supply',
                'contact_person' => 'Cristina Bautista',
                'email' => 'sales@ilocos-janitorial.test',
                'phone' => '0917-555-0105',
                'address' => '17 Agno Street, Poblacion',
                'categories' => 'Janitorial Supplies, Cleaning Equipment, Pantry Supplies, Safety Equipment, First Aid, Medical Supplies, Office Equipment, Furniture',
            ],
            [
                'code' => 'SUP-006',
                'name' => 'Poblacion Print & Packaging',
                'contact_person' => 'Daniel Navarro',
                'email' => 'print@poblacion-packaging.test',
                'phone' => '0917-555-0106',
                'address' => '66 Iglesia Street, Poblacion',
                'categories' => 'Printing Services, Packaging Materials, Paper Products, Office Supplies, Writing Materials, Art Supplies, School Supplies, Office Equipment, Tools, Furniture',
            ],
            [
                'code' => 'SUP-007',
                'name' => 'Agno Trading & General Merchandise',
                'contact_person' => 'Teresita Manalo',
                'email' => 'trading@agno-general.test',
                'phone' => '0917-555-0107',
                'address' => '9 Dagupan Road, Bayaoas',
                'categories' => 'General Merchandise, Grocery, Pantry Supplies, Office Supplies, Paper Products, Writing Materials, School Supplies, Art Supplies, Janitorial Supplies, Cleaning Equipment, Packaging Materials, Printing Services, Hardware, Tools, Electrical Supplies, Lighting, Furniture, Office Equipment, Medical Supplies, First Aid, Safety Equipment, Computers, Peripherals',
            ],
            [
                'code' => 'SUP-008',
                'name' => 'Urdaneta Electrical Solutions',
                'contact_person' => 'Ferdinand Soriano',
                'email' => 'sales@urdaneta-electrical.test',
                'phone' => '0917-555-0108',
                'address' => '154 Sison Street, Poblacion',
                'categories' => 'Electrical Supplies, Lighting, Power Tools, Hardware, Tools, Computers, Peripherals, Safety Equipment, Office Equipment, Furniture',
            ],
            [
                'code' => 'SUP-009',
                'name' => 'Binalonan Road Furniture Mart',
                'contact_person' => 'Lorna Castillo',
                'email' => 'furniture@binalonan-road.test',
                'phone' => '0917-555-0109',
                'address' => '301 Binalonan Road, San Vicente',
                'categories' => 'Furniture, Fixtures, Office Equipment, Office Supplies, Packaging Materials, Printing Services, Cleaning Equipment, Janitorial Supplies, Pantry Supplies, Hardware, Tools, Lighting',
            ],
            [
                'code' => 'SUP-010',
                'name' => 'Metro Urdaneta Medical Supplies',
                'contact_person' => 'Dr. Ramon Evangelista',
                'email' => 'orders@metro-urdaneta-medical.test',
                'phone' => '0917-555-0110',
                'address' => '24 Rizal Street, Poblacion',
                'categories' => 'Medical Supplies, Safety Equipment, First Aid, Janitorial Supplies, Cleaning Equipment, Pantry Supplies, Lighting, Furniture, Office Equipment',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(
                ['code' => $supplier['code']],
                array_merge($supplier, [
                    'city' => 'Urdaneta City',
                    'province' => 'Pangasinan',
                    'status' => 'active',
                    'is_demo' => true,
                    'notes' => 'Supplier record created for this system.',
                ]),
            );
        }
    }
}

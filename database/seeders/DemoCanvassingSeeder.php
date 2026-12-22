<?php

namespace Database\Seeders;

use App\Enums\CanvassingStatus;
use App\Enums\QuotationStatus;
use App\Enums\RfqStatus;
use App\Models\CanvassingRequest;
use App\Models\Supplier;
use App\Models\SupplierQuotation;
use App\Models\User;
use App\Support\DocumentNumber;
use Illuminate\Database\Seeder;

class DemoCanvassingSeeder extends Seeder
{
    public function run(): void
    {
        $employee = User::where('email', 'employee@canvass.test')->first();

        if (! $employee) {
            return;
        }

        $pending = CanvassingRequest::firstOrCreate(
            ['reference_no' => 'CR-2026-0001'],
            [
                'requested_by' => $employee->id,
                'purpose' => 'Procurement of office and school supplies for the organization\'s community literacy program.',
                'requesting_budget' => 15000,
                'status' => CanvassingStatus::Processed,
                'submitted_at' => now()->subDays(2),
            ],
        );

        if ($pending->items()->count() === 0) {
            $pending->items()->createMany([
                [
                    'name' => 'A4 Bond Paper',
                    'category' => 'Paper Products',
                    'quantity' => 20,
                    'unit' => 'ream',
                    'specifications' => '70-80 gsm, 500 sheets per ream, bright white',
                ],
                [
                    'name' => 'Ballpoint Pens',
                    'category' => 'Writing Materials',
                    'quantity' => 10,
                    'unit' => 'box',
                    'specifications' => 'Black ink, 0.7mm tip, 12 pieces per box',
                ],
                [
                    'name' => 'Whiteboard Marker',
                    'category' => 'Writing Materials',
                    'quantity' => 5,
                    'unit' => 'box',
                    'specifications' => 'Assorted colors, low odor, 12 pieces per box',
                ],
            ]);
        }

        $received = CanvassingRequest::firstOrCreate(
            ['reference_no' => 'CR-2026-0002'],
            [
                'requested_by' => $employee->id,
                'purpose' => 'Upgrade of the organization\'s computer workstation for records management and online reporting.',
                'requesting_budget' => 150000,
                'status' => CanvassingStatus::QuotationsReceived,
                'quotation_deadline' => now()->addDays(2)->toDateString(),
                'submitted_at' => now()->subDays(12),
                'sent_at' => now()->subDays(10),
                'quotations_received_at' => now()->subDay(),
            ],
        );

        if ($received->items()->count() === 0) {
            $received->items()->createMany([
                [
                    'name' => 'Laptop Computer',
                    'category' => 'Computers',
                    'quantity' => 2,
                    'unit' => 'unit',
                    'specifications' => 'Intel Core i5 or equivalent, 16GB RAM, 512GB SSD, 14-inch display',
                ],
                [
                    'name' => 'Wireless Mouse',
                    'category' => 'Peripherals',
                    'quantity' => 5,
                    'unit' => 'piece',
                    'specifications' => '2.4 GHz wireless, USB receiver, ergonomic design',
                ],
                [
                    'name' => 'USB Flash Drive, 64GB',
                    'category' => 'Peripherals',
                    'quantity' => 10,
                    'unit' => 'piece',
                    'specifications' => '64GB capacity, USB 3.0 or higher',
                ],
            ]);
        }

        if ($received->rfqs()->count() > 0) {
            return;
        }

        $items = $received->items->keyBy('name');
        $supplierCodes = ['SUP-003', 'SUP-001', 'SUP-007'];
        $suppliers = Supplier::whereIn('code', $supplierCodes)->get()->keyBy('code');

        $quoteMatrix = [
            'SUP-003' => [
                'Laptop Computer' => [
                    'product' => 'Lenovo ThinkBook 14 G6', 'brand' => 'Lenovo', 'model' => 'ThinkBook 14 G6',
                    'description' => 'Business laptop with 14-inch FHD display.', 'price' => 42500, 'qty' => 12,
                    'delivery' => '5-7 calendar days', 'specs' => 'Intel Core i5-1335U, 16GB RAM, 512GB SSD, Windows 11 Pro',
                    'alt' => false, 'remarks' => 'Brand new with 1-year manufacturer warranty.',
                ],
                'Wireless Mouse' => [
                    'product' => 'Logitech M185 Wireless Mouse', 'brand' => 'Logitech', 'model' => 'M185',
                    'description' => 'Compact wireless mouse with USB receiver.', 'price' => 850, 'qty' => 40,
                    'delivery' => '3-5 calendar days', 'specs' => '2.4 GHz, 1000 DPI, 12-month battery life',
                    'alt' => false, 'remarks' => null,
                ],
                'USB Flash Drive, 64GB' => [
                    'product' => 'Kingston DataTraveler Exodia 64GB', 'brand' => 'Kingston', 'model' => 'DTX/64GB',
                    'description' => 'USB 3.2 flash drive with key loop.', 'price' => 480, 'qty' => 80,
                    'delivery' => '3-5 calendar days', 'specs' => '64GB, USB 3.2 Gen 1',
                    'alt' => false, 'remarks' => null,
                ],
            ],
            'SUP-001' => [
                'Laptop Computer' => [
                    'product' => 'Lenovo ThinkBook 14 G6 (equivalent)', 'brand' => 'Lenovo', 'model' => 'ThinkBook 14 G6',
                    'description' => 'Equivalent business laptop sourced through our IT partner.', 'price' => 44900, 'qty' => 8,
                    'delivery' => '7-10 calendar days', 'specs' => 'Intel Core i5, 16GB RAM, 512GB SSD, 14-inch FHD',
                    'alt' => true, 'remarks' => 'Alternative offer: equivalent specifications, slightly longer lead time.',
                ],
                'Wireless Mouse' => [
                    'product' => 'Logitech M185 Wireless Mouse', 'brand' => 'Logitech', 'model' => 'M185',
                    'description' => 'Wireless optical mouse.', 'price' => 950, 'qty' => 25,
                    'delivery' => '5-7 calendar days', 'specs' => '2.4 GHz wireless, USB receiver',
                    'alt' => true, 'remarks' => 'Alternative offer from our office peripherals line.',
                ],
                'USB Flash Drive, 64GB' => [
                    'product' => 'Kingston DataTraveler Exodia 64GB', 'brand' => 'Kingston', 'model' => 'DTX/64GB',
                    'description' => '64GB USB 3.2 flash drive.', 'price' => 550, 'qty' => 50,
                    'delivery' => '5-7 calendar days', 'specs' => '64GB, USB 3.2',
                    'alt' => false, 'remarks' => null,
                ],
            ],
            'SUP-007' => [
                'Laptop Computer' => [
                    'product' => 'HP ProBook 440 G10 (equivalent)', 'brand' => 'HP', 'model' => 'ProBook 440 G10',
                    'description' => 'Equivalent business-grade laptop.', 'price' => 45500, 'qty' => 5,
                    'delivery' => '10-12 calendar days', 'specs' => 'Intel Core i5-1335U, 16GB RAM, 512GB SSD, 14-inch FHD',
                    'alt' => true, 'remarks' => 'Alternative brand with comparable business specifications.',
                ],
                'Wireless Mouse' => [
                    'product' => 'A4Tech OP-620D (equivalent)', 'brand' => 'A4Tech', 'model' => 'OP-620D',
                    'description' => 'Wired optical mouse offered as an alternative.', 'price' => 900, 'qty' => 30,
                    'delivery' => '7-10 calendar days', 'specs' => 'USB wired, 1200 DPI',
                    'alt' => true, 'remarks' => 'Alternative offer: wired instead of wireless.',
                ],
                'USB Flash Drive, 64GB' => [
                    'product' => 'SanDisk Ultra Flair 64GB', 'brand' => 'SanDisk', 'model' => 'Ultra Flair 64GB',
                    'description' => 'Metal USB 3.0 flash drive for backup and field reports.', 'price' => 520, 'qty' => 45,
                    'delivery' => '5-7 calendar days', 'specs' => '64GB, USB 3.0, up to 150 MB/s read speed',
                    'alt' => false, 'remarks' => null,
                ],
            ],
        ];

        foreach ($supplierCodes as $code) {
            $supplier = $suppliers->get($code);

            if (! $supplier) {
                continue;
            }

            $rfq = $received->rfqs()->create([
                'supplier_id' => $supplier->id,
                'rfq_no' => DocumentNumber::rfq($received, $supplier),
                'sent_at' => now()->subDays(10),
                'deadline' => now()->addDays(2)->toDateString(),
                'status' => RfqStatus::Responded,
                'notes' => 'Please submit your best quotation on or before the deadline.',
            ]);

            $quotation = SupplierQuotation::create([
                'supplier_rfq_id' => $rfq->id,
                'supplier_id' => $supplier->id,
                'quotation_no' => DocumentNumber::quotation($rfq),
                'status' => QuotationStatus::Submitted,
                'remarks' => 'Prices are inclusive of delivery within Urdaneta City.',
                'submitted_at' => now()->subDays(3),
            ]);

            $total = 0;

            foreach ($items as $item) {
                $line = $quoteMatrix[$code][$item->name];
                $lineTotal = round($line['price'] * (float) $item->quantity, 2);
                $total += $lineTotal;

                $quotation->items()->create([
                    'canvassing_request_item_id' => $item->id,
                    'is_alternative' => $line['alt'],
                    'product_name' => $line['product'],
                    'category' => $item->category,
                    'description' => $line['description'],
                    'brand' => $line['brand'],
                    'model' => $line['model'],
                    'unit_price' => $line['price'],
                    'available_quantity' => $line['qty'],
                    'delivery_time' => $line['delivery'],
                    'specifications' => $line['specs'],
                    'remarks' => $line['remarks'],
                    'total_price' => $lineTotal,
                ]);
            }

            $quotation->update(['total_amount' => round($total, 2)]);
        }
    }
}

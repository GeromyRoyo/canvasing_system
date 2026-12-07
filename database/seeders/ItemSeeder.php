<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Bond Paper A4', 'sku' => 'PAP-A4', 'unit' => 'ream', 'category' => 'Paper', 'description' => 'Multi-purpose A4 copy paper, 70–80 gsm.'],
            ['name' => 'Ballpen (Black)', 'sku' => 'PEN-BLK', 'unit' => 'pc', 'category' => 'Writing', 'description' => 'Retractable black ballpen, 0.7 mm tip.'],
            ['name' => 'Printer Ink (Black)', 'sku' => 'INK-BLK', 'unit' => 'bottle', 'category' => 'Printing', 'description' => 'Refill ink for office inkjet printers.'],
            ['name' => 'Office Chair', 'sku' => 'CHR-OFC', 'unit' => 'pc', 'category' => 'Furniture', 'description' => 'Ergonomic mesh office chair with adjustable height.'],
            ['name' => 'Heavy-Duty Stapler', 'sku' => 'STP-HD', 'unit' => 'pc', 'category' => 'Desktop', 'description' => 'Stapler for up to 100 sheets, includes a box of staples.'],
            ['name' => 'Folder (Long, Blue)', 'sku' => 'FLD-BLU', 'unit' => 'pack', 'category' => 'Filing', 'description' => 'Pack of 10 long blue paper folders.'],
            ['name' => 'Whiteboard Marker (Black)', 'sku' => 'MRK-WB', 'unit' => 'pc', 'category' => 'Writing', 'description' => 'Low-odor dry-erase marker for whiteboards.'],
            ['name' => 'Paper Shredder', 'sku' => 'SHR-8', 'unit' => 'pc', 'category' => 'Equipment', 'description' => '8-sheet cross-cut shredder for office documents.'],
            ['name' => 'Desk Organizer', 'sku' => 'ORG-DSK', 'unit' => 'pc', 'category' => 'Desk Accessories', 'description' => 'Multi-compartment metal desk organizer.'],
            ['name' => 'Laptop 14-inch', 'sku' => 'LAP-14', 'unit' => 'unit', 'category' => 'IT Equipment', 'description' => '14-inch business laptop, 16GB RAM, 512GB SSD.'],
        ];

        foreach ($items as $item) {
            Item::updateOrCreate(
                ['sku' => $item['sku']],
                $item + ['is_active' => true],
            );
        }

        // Retire the old mixed demo catalog (pantry/electrical items) so the
        // suggestions stay focused on office supplies and equipment.
        Item::query()
            ->whereIn('sku', ['RIC-WM', 'COF-BN', 'SAN-500', 'LED-9W', 'EXT-5M'])
            ->update(['is_active' => false]);
    }
}

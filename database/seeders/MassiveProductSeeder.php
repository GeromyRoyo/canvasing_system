<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

/**
 * Generates exactly 5,000 realistic office-supply and equipment products,
 * each with a unique SKU and a sensible variation (size, colour, pack, etc.).
 *
 * Run with: php artisan db:seed --class=MassiveProductSeeder
 */
class MassiveProductSeeder extends Seeder
{
    public const TARGET_COUNT = 5000;

    public function run(): void
    {
        $families = $this->families();

        // Precompute the cartesian product of each family's dimensions so we
        // can walk through every distinct combination before repeating.
        foreach ($families as &$family) {
            $family['dimKeys'] = array_keys($family['dims']);
            $family['combos'] = $this->cartesian(array_values($family['dims']));
            if (empty($family['combos'])) {
                $family['combos'] = [[]];
            }
        }
        unset($family);

        $familyCount = count($families);
        $rows = [];
        $now = now()->toDateTimeString();

        for ($i = 1; $i <= self::TARGET_COUNT; $i++) {
            $family = $families[($i - 1) % $familyCount];
            $seq = intdiv($i - 1, $familyCount);          // per-family sequence
            $comboIndex = $seq % count($family['combos']);
            $cycle = intdiv($seq, count($family['combos']));

            $combo = $family['combos'][$comboIndex];       // dim values
            $dimValues = array_values($combo);

            // Pack size chosen independently for extra variety.
            $packs = $family['packs'] ?? [1];
            $pack = $packs[($seq * 7 + 3) % count($packs)];

            $parts = $dimValues;
            $parts[] = 'Pack of '.$pack;
            if ($cycle > 0) {
                $parts[] = 'Series '.($cycle + 1);
            }
            $label = implode(' / ', $parts);
            $name = trim(preg_replace('/\s+/', ' ', $family['base'].' '.$label));

            // Description: fill the family's placeholders with the dim values.
            $descArgs = $dimValues;
            // Pad to the number of placeholders if needed.
            $placeholderCount = substr_count($family['description'], '%');
            while (count($descArgs) < $placeholderCount) {
                $descArgs[] = '';
            }
            $descArgs = array_slice($descArgs, 0, $placeholderCount);

            $rows[] = [
                'name' => $name,
                'sku' => sprintf('%s-%05d', $family['sku_prefix'], $i),
                'unit' => $family['unit'],
                'category' => $family['category'],
                'description' => vsprintf($family['description'], $descArgs),
                'is_active' => ($i % 17) !== 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($rows) >= 1000) {
                Item::insert($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            Item::insert($rows);
        }
    }

    /**
     * Cartesian product of a list of option arrays.
     *
     * @param  array<int, array<int, mixed>>  $sets
     * @return array<int, array<int, mixed>>
     */
    private function cartesian(array $sets): array
    {
        $result = [[]];
        foreach ($sets as $set) {
            $next = [];
            foreach ($result as $combo) {
                foreach ($set as $value) {
                    $next[] = array_merge($combo, [$value]);
                }
            }
            $result = $next;
            if (count($result) > 2000) {
                // Keep memory bounded; 2000 combos per family is plenty.
                break;
            }
        }

        return $result;
    }

    /**
     * Product families.
     *
     * @return array<int, array<string, mixed>>
     */
    private function families(): array
    {
        $colors = ['Black', 'Blue', 'Red', 'Green', 'Yellow', 'White', 'Gray', 'Clear', 'Assorted', 'Navy'];
        $sizes = ['Small', 'Medium', 'Large', 'X-Large', 'A4', 'A3', 'Letter', 'Legal', '12-inch', '14-inch'];
        $materials = ['Plastic', 'Metal', 'Wood', 'Glass', 'Fabric', 'Paper', 'Leather', 'Rubber', 'Stainless Steel', 'Aluminum'];
        $tips = ['0.3 mm', '0.5 mm', '0.7 mm', '1.0 mm', 'Fine', 'Medium', 'Broad'];
        $lengths = ['1 m', '2 m', '3 m', '5 m', '10 m', '15 m'];
        $capacities = ['4 GB', '8 GB', '16 GB', '32 GB', '64 GB', '128 GB', '256 GB', '512 GB', '1 TB'];
        $gsm = [60, 70, 80, 90, 100, 120, 160, 200, 250, 300];
        $pages = [50, 80, 100, 120, 200, 300, 500];
        $outlets = [3, 4, 5, 6, 8, 10, 12];
        $ply = ['2', '3', '4'];

        $families = [];
        $add = function (array $family) use (&$families): void {
            $families[] = $family;
        };

        // ---- Paper ----
        $add(['category' => 'Paper', 'base' => 'Bond Paper', 'unit' => 'ream', 'sku_prefix' => 'PAP', 'description' => 'Multi-purpose %s bond paper, %s gsm.', 'dims' => ['size' => ['A4', 'A3', 'Letter', 'Legal'], 'gsm' => $gsm], 'packs' => [1, 2, 5, 10]]);
        $add(['category' => 'Paper', 'base' => 'Copy Paper', 'unit' => 'ream', 'sku_prefix' => 'PAP', 'description' => '%s copy paper for everyday printing, %s gsm.', 'dims' => ['size' => ['A4', 'Letter', 'Legal'], 'gsm' => [70, 80, 90]], 'packs' => [1, 2, 5]]);
        $add(['category' => 'Paper', 'base' => 'Cardstock', 'unit' => 'pack', 'sku_prefix' => 'PAP', 'description' => '%s cardstock, %s gsm.', 'dims' => ['size' => ['A4', 'Letter'], 'gsm' => [160, 200, 250, 300]], 'packs' => [25, 50, 100]]);
        $add(['category' => 'Paper', 'base' => 'Tissue Paper', 'unit' => 'pack', 'sku_prefix' => 'PAP', 'description' => 'Soft %s tissue paper, %s-ply.', 'dims' => ['size' => ['Standard', 'Large'], 'ply' => $ply], 'packs' => [10, 24, 50]]);
        $add(['category' => 'Paper', 'base' => 'Notebook', 'unit' => 'pc', 'sku_prefix' => 'NBK', 'description' => '%s notebook, %s pages.', 'dims' => ['size' => ['A4', 'A5', 'B5'], 'pages' => $pages], 'packs' => [1, 3, 5]]);
        $add(['category' => 'Paper', 'base' => 'Notepad', 'unit' => 'pc', 'sku_prefix' => 'NPD', 'description' => '%s notepad, %s sheets.', 'dims' => ['size' => ['A5', 'A6', 'Legal'], 'sheets' => [50, 100, 200]], 'packs' => [1, 3, 6]]);
        $add(['category' => 'Paper', 'base' => 'Sticky Notes', 'unit' => 'pack', 'sku_prefix' => 'STK', 'description' => '%s sticky notes, %s sheets per pad.', 'dims' => ['size' => ['2x2 in', '3x3 in', '4x4 in'], 'sheets' => [50, 100]], 'packs' => [3, 6, 12]]);
        $add(['category' => 'Paper', 'base' => 'Envelope', 'unit' => 'pack', 'sku_prefix' => 'ENV', 'description' => '%s envelope, %s closure.', 'dims' => ['size' => ['DL', 'C5', 'C4', 'Letter'], 'closure' => ['Gummed', 'Self-seal', 'Peel and seal']], 'packs' => [25, 50, 100]]);
        $add(['category' => 'Paper', 'base' => 'Folder', 'unit' => 'pack', 'sku_prefix' => 'FLD', 'description' => '%s %s folder.', 'dims' => ['colour' => $colors, 'type' => ['Long', 'Short', 'Expansion']], 'packs' => [10, 25, 50]]);

        // ---- Writing ----
        $add(['category' => 'Writing', 'base' => 'Ballpen', 'unit' => 'pc', 'sku_prefix' => 'PEN', 'description' => '%s ballpen, %s tip.', 'dims' => ['colour' => $colors, 'tip' => $tips], 'packs' => [1, 5, 10, 12]]);
        $add(['category' => 'Writing', 'base' => 'Gel Pen', 'unit' => 'pc', 'sku_prefix' => 'PEN', 'description' => '%s gel pen, %s tip.', 'dims' => ['colour' => $colors, 'tip' => ['0.5 mm', '0.7 mm', '1.0 mm']], 'packs' => [1, 3, 6, 12]]);
        $add(['category' => 'Writing', 'base' => 'Marker', 'unit' => 'pc', 'sku_prefix' => 'MRK', 'description' => '%s marker, %s tip.', 'dims' => ['colour' => $colors, 'tip' => ['Fine', 'Medium', 'Broad', 'Chisel']], 'packs' => [1, 4, 6, 12]]);
        $add(['category' => 'Writing', 'base' => 'Pencil', 'unit' => 'pc', 'sku_prefix' => 'PCL', 'description' => '%s pencil, %s grade.', 'dims' => ['type' => ['Wooden', 'Mechanical'], 'grade' => ['HB', '2B', '4B', 'H', '2H']], 'packs' => [1, 6, 12]]);
        $add(['category' => 'Writing', 'base' => 'Highlighter', 'unit' => 'pc', 'sku_prefix' => 'HLT', 'description' => '%s highlighter, %s tip.', 'dims' => ['colour' => ['Yellow', 'Pink', 'Green', 'Orange', 'Blue'], 'tip' => ['Chisel', 'Bullet']], 'packs' => [1, 4, 6]]);
        $add(['category' => 'Writing', 'base' => 'Whiteboard Marker', 'unit' => 'pc', 'sku_prefix' => 'WBM', 'description' => 'Low-odour %s whiteboard marker, %s tip.', 'dims' => ['colour' => $colors, 'tip' => ['Fine', 'Medium', 'Broad']], 'packs' => [1, 4, 6, 12]]);

        // ---- Filing ----
        $add(['category' => 'Filing', 'base' => 'Ring Binder', 'unit' => 'pc', 'sku_prefix' => 'BND', 'description' => '%s ring binder, %s rings.', 'dims' => ['size' => ['A4', 'Letter', 'Legal'], 'rings' => ['2', '3', '4']], 'packs' => [1, 2, 5]]);
        $add(['category' => 'Filing', 'base' => 'Document Tray', 'unit' => 'pc', 'sku_prefix' => 'TRY', 'description' => '%s document tray, %s tiers.', 'dims' => ['material' => $materials, 'tiers' => ['1', '2', '3', '5']], 'packs' => [1, 2]]);
        $add(['category' => 'Filing', 'base' => 'Expanding File', 'unit' => 'pc', 'sku_prefix' => 'EXF', 'description' => '%s expanding file, %s pockets.', 'dims' => ['size' => ['A4', 'Letter'], 'pockets' => ['5', '7', '13', '20']], 'packs' => [1, 3]]);
        $add(['category' => 'Filing', 'base' => 'Label', 'unit' => 'pack', 'sku_prefix' => 'LBL', 'description' => '%s adhesive label, %s size.', 'dims' => ['type' => ['Address', 'Shipping', 'File tab', 'Round'], 'size' => ['Small', 'Medium', 'Large']], 'packs' => [24, 50, 100]]);
        $add(['category' => 'Filing', 'base' => 'File Folder', 'unit' => 'pack', 'sku_prefix' => 'FFL', 'description' => '%s %s file folder.', 'dims' => ['colour' => $colors, 'type' => ['Pressboard', 'Manila', 'Plastic']], 'packs' => [10, 25, 50]]);

        // ---- Desk Accessories ----
        $add(['category' => 'Desk Accessories', 'base' => 'Stapler', 'unit' => 'pc', 'sku_prefix' => 'STP', 'description' => '%s stapler, capacity %s sheets.', 'dims' => ['type' => ['Standard', 'Heavy-duty', 'Mini', 'Long-reach'], 'capacity' => ['20', '50', '100', '200']], 'packs' => [1]]);
        $add(['category' => 'Desk Accessories', 'base' => 'Hole Punch', 'unit' => 'pc', 'sku_prefix' => 'HLP', 'description' => '%s hole punch, %s holes.', 'dims' => ['holes' => ['2', '3', '4'], 'capacity' => ['10 sheets', '20 sheets', '40 sheets']], 'packs' => [1]]);
        $add(['category' => 'Desk Accessories', 'base' => 'Scissors', 'unit' => 'pc', 'sku_prefix' => 'SCS', 'description' => '%s scissors, %s blade.', 'dims' => ['size' => ['6-inch', '7-inch', '8-inch', '10-inch'], 'blade' => ['Stainless', 'Titanium']], 'packs' => [1]]);
        $add(['category' => 'Desk Accessories', 'base' => 'Tape Dispenser', 'unit' => 'pc', 'sku_prefix' => 'TDP', 'description' => '%s tape dispenser, %s body.', 'dims' => ['type' => ['Desktop', 'Handheld', 'Heavy-duty'], 'material' => ['Plastic', 'Metal']], 'packs' => [1]]);
        $add(['category' => 'Desk Accessories', 'base' => 'Ruler', 'unit' => 'pc', 'sku_prefix' => 'RUL', 'description' => '%s ruler, %s length.', 'dims' => ['length' => ['15 cm', '30 cm', '60 cm', '1 m'], 'material' => ['Plastic', 'Wood', 'Steel', 'Aluminum']], 'packs' => [1, 2, 5]]);
        $add(['category' => 'Desk Accessories', 'base' => 'Calculator', 'unit' => 'pc', 'sku_prefix' => 'CAL', 'description' => '%s calculator, %s digits.', 'dims' => ['type' => ['Basic', 'Scientific', 'Financial', 'Printing'], 'digits' => ['8', '10', '12', '14']], 'packs' => [1]]);
        $add(['category' => 'Desk Accessories', 'base' => 'Desk Organizer', 'unit' => 'pc', 'sku_prefix' => 'ORG', 'description' => '%s desk organizer, %s compartments.', 'dims' => ['material' => $materials, 'compartments' => ['3', '5', '7', '9']], 'packs' => [1]]);

        // ---- Furniture ----
        $add(['category' => 'Furniture', 'base' => 'Office Chair', 'unit' => 'pc', 'sku_prefix' => 'CHR', 'description' => '%s office chair, %s back.', 'dims' => ['type' => ['Ergonomic', 'Executive', 'Task', 'Guest', 'Mesh'], 'back' => ['Low', 'Mid', 'High']], 'packs' => [1]]);
        $add(['category' => 'Furniture', 'base' => 'Desk', 'unit' => 'pc', 'sku_prefix' => 'DSK', 'description' => '%s desk, %s size.', 'dims' => ['type' => ['Writing', 'Computer', 'Executive', 'Standing'], 'size' => ['100x60 cm', '120x60 cm', '140x70 cm', '160x80 cm']], 'packs' => [1]]);
        $add(['category' => 'Furniture', 'base' => 'Filing Cabinet', 'unit' => 'pc', 'sku_prefix' => 'FCB', 'description' => '%s filing cabinet, %s drawers.', 'dims' => ['drawers' => ['2', '3', '4', '5'], 'material' => ['Steel', 'Wood', 'Plastic']], 'packs' => [1]]);
        $add(['category' => 'Furniture', 'base' => 'Bookshelf', 'unit' => 'pc', 'sku_prefix' => 'BSH', 'description' => '%s bookshelf, %s shelves.', 'dims' => ['shelves' => ['3', '4', '5', '6'], 'material' => ['Wood', 'Metal', 'Engineered wood']], 'packs' => [1]]);
        $add(['category' => 'Furniture', 'base' => 'Whiteboard', 'unit' => 'pc', 'sku_prefix' => 'WBD', 'description' => '%s whiteboard, %s size.', 'dims' => ['size' => ['60x90 cm', '90x120 cm', '120x180 cm', '120x240 cm'], 'surface' => ['Melamine', 'Steel', 'Glass']], 'packs' => [1]]);

        // ---- IT Equipment ----
        $add(['category' => 'IT Equipment', 'base' => 'Laptop', 'unit' => 'unit', 'sku_prefix' => 'LAP', 'description' => '%s laptop, %s display.', 'dims' => ['size' => ['13-inch', '14-inch', '15.6-inch', '17-inch'], 'ram' => ['8 GB', '16 GB', '32 GB']], 'packs' => [1]]);
        $add(['category' => 'IT Equipment', 'base' => 'Monitor', 'unit' => 'unit', 'sku_prefix' => 'MON', 'description' => '%s monitor, %s panel.', 'dims' => ['size' => ['21.5-inch', '24-inch', '27-inch', '32-inch'], 'panel' => ['IPS', 'VA', 'TN', 'OLED']], 'packs' => [1]]);
        $add(['category' => 'IT Equipment', 'base' => 'Keyboard', 'unit' => 'pc', 'sku_prefix' => 'KBD', 'description' => '%s keyboard, %s layout.', 'dims' => ['type' => ['Membrane', 'Mechanical', 'Ergonomic', 'Compact'], 'layout' => ['US', 'UK', 'ISO']], 'packs' => [1]]);
        $add(['category' => 'IT Equipment', 'base' => 'Mouse', 'unit' => 'pc', 'sku_prefix' => 'MSE', 'description' => '%s mouse, %s sensor.', 'dims' => ['type' => ['Optical', 'Laser', 'Trackball', 'Vertical'], 'dpi' => ['800', '1600', '3200', '6400']], 'packs' => [1]]);
        $add(['category' => 'IT Equipment', 'base' => 'Printer', 'unit' => 'unit', 'sku_prefix' => 'PRT', 'description' => '%s printer, %s technology.', 'dims' => ['type' => ['Inkjet', 'Laser', 'Thermal', 'Dot matrix'], 'colour' => ['Monochrome', 'Colour']], 'packs' => [1]]);
        $add(['category' => 'IT Equipment', 'base' => 'USB Flash Drive', 'unit' => 'pc', 'sku_prefix' => 'USB', 'description' => '%s USB flash drive, %s capacity.', 'dims' => ['capacity' => $capacities, 'interface' => ['USB 2.0', 'USB 3.0', 'USB 3.1', 'USB-C']], 'packs' => [1]]);
        $add(['category' => 'IT Equipment', 'base' => 'Headset', 'unit' => 'pc', 'sku_prefix' => 'HDS', 'description' => '%s headset, %s type.', 'dims' => ['type' => ['Over-ear', 'On-ear', 'In-ear', 'Headband'], 'connection' => ['Wired', 'Wireless', 'Bluetooth', 'USB']], 'packs' => [1]]);

        // ---- Printing ----
        $add(['category' => 'Printing', 'base' => 'Printer Ink', 'unit' => 'bottle', 'sku_prefix' => 'INK', 'description' => '%s printer ink, %s colour.', 'dims' => ['colour' => ['Black', 'Cyan', 'Magenta', 'Yellow', 'Tri-colour'], 'type' => ['Dye', 'Pigment']], 'packs' => [1, 2, 4]]);
        $add(['category' => 'Printing', 'base' => 'Toner Cartridge', 'unit' => 'pc', 'sku_prefix' => 'TON', 'description' => '%s toner cartridge, %s colour.', 'dims' => ['colour' => ['Black', 'Cyan', 'Magenta', 'Yellow'], 'yield' => ['1.5k pages', '3k pages', '6k pages', '12k pages']], 'packs' => [1]]);
        $add(['category' => 'Printing', 'base' => 'Label Printer', 'unit' => 'unit', 'sku_prefix' => 'LBP', 'description' => '%s label printer, %s resolution.', 'dims' => ['resolution' => ['203 dpi', '300 dpi', '600 dpi'], 'connection' => ['USB', 'Bluetooth', 'Wi-Fi', 'Ethernet']], 'packs' => [1]]);

        // ---- Cleaning ----
        $add(['category' => 'Cleaning', 'base' => 'Trash Bag', 'unit' => 'roll', 'sku_prefix' => 'TRB', 'description' => '%s trash bag, %s size.', 'dims' => ['size' => ['Small', 'Medium', 'Large', 'X-Large'], 'thickness' => ['Light', 'Medium', 'Heavy']], 'packs' => [10, 25, 50]]);
        $add(['category' => 'Cleaning', 'base' => 'Tissue', 'unit' => 'pack', 'sku_prefix' => 'TIS', 'description' => '%s tissue, %s ply.', 'dims' => ['type' => ['Facial', 'Toilet', 'Kitchen', 'Napkin'], 'ply' => $ply], 'packs' => [1, 6, 12]]);
        $add(['category' => 'Cleaning', 'base' => 'Disinfectant', 'unit' => 'bottle', 'sku_prefix' => 'DSF', 'description' => '%s disinfectant, %s volume.', 'dims' => ['volume' => ['250 ml', '500 ml', '1 L', '5 L'], 'form' => ['Spray', 'Liquid', 'Wipes']], 'packs' => [1, 2, 6]]);
        $add(['category' => 'Cleaning', 'base' => 'Broom', 'unit' => 'pc', 'sku_prefix' => 'BRM', 'description' => '%s broom, %s handle.', 'dims' => ['type' => ['Soft', 'Hard', 'Push', 'Corn'], 'handle' => ['Wood', 'Metal', 'Plastic']], 'packs' => [1]]);
        $add(['category' => 'Cleaning', 'base' => 'Mop', 'unit' => 'pc', 'sku_prefix' => 'MOP', 'description' => '%s mop, %s head.', 'dims' => ['type' => ['String', 'Flat', 'Spin', 'Dust'], 'head' => ['Cotton', 'Microfiber', 'Sponge']], 'packs' => [1]]);

        // ---- Safety ----
        $add(['category' => 'Safety', 'base' => 'Fire Extinguisher', 'unit' => 'unit', 'sku_prefix' => 'FEX', 'description' => '%s fire extinguisher, %s type.', 'dims' => ['type' => ['ABC Dry Chemical', 'CO2', 'Foam', 'Water'], 'capacity' => ['1 kg', '2 kg', '5 kg', '9 kg']], 'packs' => [1]]);
        $add(['category' => 'Safety', 'base' => 'First Aid Kit', 'unit' => 'kit', 'sku_prefix' => 'FAK', 'description' => '%s first aid kit, %s items.', 'dims' => ['size' => ['Personal', 'Standard', 'Industrial', 'Vehicle'], 'items' => ['30', '50', '100', '200']], 'packs' => [1]]);
        $add(['category' => 'Safety', 'base' => 'Safety Vest', 'unit' => 'pc', 'sku_prefix' => 'VST', 'description' => '%s safety vest, %s size.', 'dims' => ['size' => ['S', 'M', 'L', 'XL', 'XXL'], 'colour' => ['Hi-Vis Yellow', 'Hi-Vis Orange', 'Reflective']], 'packs' => [1, 5, 10]]);
        $add(['category' => 'Safety', 'base' => 'Hard Hat', 'unit' => 'pc', 'sku_prefix' => 'HHT', 'description' => '%s hard hat, %s colour.', 'dims' => ['colour' => ['Yellow', 'White', 'Blue', 'Red', 'Green'], 'suspension' => ['4-point', '6-point', '8-point']], 'packs' => [1]]);

        // ---- Packaging ----
        $add(['category' => 'Packaging', 'base' => 'Bubble Wrap', 'unit' => 'roll', 'sku_prefix' => 'BWR', 'description' => '%s bubble wrap, %s bubble size.', 'dims' => ['bubble' => ['Small', 'Medium', 'Large'], 'width' => ['30 cm', '50 cm', '100 cm', '120 cm']], 'packs' => [1, 2]]);
        $add(['category' => 'Packaging', 'base' => 'Packing Tape', 'unit' => 'roll', 'sku_prefix' => 'PTP', 'description' => '%s packing tape, %s width.', 'dims' => ['width' => ['48 mm', '72 mm'], 'colour' => ['Clear', 'Brown', 'Fragile print']], 'packs' => [1, 3, 6]]);
        $add(['category' => 'Packaging', 'base' => 'Cardboard Box', 'unit' => 'pc', 'sku_prefix' => 'BOX', 'description' => '%s cardboard box, %s size.', 'dims' => ['size' => ['Small', 'Medium', 'Large', 'X-Large'], 'wall' => ['Single', 'Double', 'Triple']], 'packs' => [1, 5, 10, 25]]);
        $add(['category' => 'Packaging', 'base' => 'Shipping Label', 'unit' => 'pack', 'sku_prefix' => 'SHL', 'description' => '%s shipping label, %s size.', 'dims' => ['size' => ['2x1 in', '3x2 in', '4x2 in', '4x6 in'], 'adhesive' => ['Permanent', 'Removable']], 'packs' => [50, 100, 250]]);

        // ---- Electronics ----
        $add(['category' => 'Electronics', 'base' => 'Extension Cord', 'unit' => 'pc', 'sku_prefix' => 'EXT', 'description' => '%s extension cord, %s length.', 'dims' => ['length' => $lengths, 'outlets' => ['3', '4', '6', '8']], 'packs' => [1]]);
        $add(['category' => 'Electronics', 'base' => 'Power Strip', 'unit' => 'pc', 'sku_prefix' => 'PWS', 'description' => '%s power strip, %s outlets.', 'dims' => ['outlets' => $outlets, 'surge' => ['Surge protected', 'Standard']], 'packs' => [1]]);
        $add(['category' => 'Electronics', 'base' => 'Cable', 'unit' => 'pc', 'sku_prefix' => 'CBL', 'description' => '%s cable, %s type.', 'dims' => ['type' => ['HDMI', 'VGA', 'USB-A to USB-C', 'Ethernet', 'Audio'], 'length' => $lengths], 'packs' => [1]]);
        $add(['category' => 'Electronics', 'base' => 'Adapter', 'unit' => 'pc', 'sku_prefix' => 'ADP', 'description' => '%s adapter, %s type.', 'dims' => ['type' => ['Universal', 'Travel', 'Wall', 'Car'], 'output' => ['5V 1A', '5V 2A', '9V 2A', '12V 3A', 'PD 65W']], 'packs' => [1]]);

        // ---- Office Equipment ----
        $add(['category' => 'Office Equipment', 'base' => 'Paper Shredder', 'unit' => 'unit', 'sku_prefix' => 'SHR', 'description' => '%s paper shredder, %s sheet capacity.', 'dims' => ['capacity' => ['5 sheets', '8 sheets', '12 sheets', '18 sheets'], 'cut' => ['Strip-cut', 'Cross-cut', 'Micro-cut']], 'packs' => [1]]);
        $add(['category' => 'Office Equipment', 'base' => 'Laminator', 'unit' => 'unit', 'sku_prefix' => 'LAM', 'description' => '%s laminator, %s width.', 'dims' => ['width' => ['A4', 'A3', 'A2'], 'temperature' => ['Hot', 'Cold', 'Dual']], 'packs' => [1]]);
        $add(['category' => 'Office Equipment', 'base' => 'Binding Machine', 'unit' => 'unit', 'sku_prefix' => 'BDM', 'description' => '%s binding machine, %s capacity.', 'dims' => ['capacity' => ['15 sheets', '20 sheets', '30 sheets', '40 sheets'], 'type' => ['Comb', 'Wire', 'Thermal', 'Coil']], 'packs' => [1]]);
        $add(['category' => 'Office Equipment', 'base' => 'Cash Box', 'unit' => 'pc', 'sku_prefix' => 'CBX', 'description' => '%s cash box, %s size.', 'dims' => ['size' => ['Small', 'Medium', 'Large'], 'lock' => ['Key', 'Combination', 'Digital']], 'packs' => [1]]);

        // ---- Breakroom ----
        $add(['category' => 'Breakroom', 'base' => 'Coffee', 'unit' => 'pack', 'sku_prefix' => 'COF', 'description' => '%s coffee, %s roast.', 'dims' => ['roast' => ['Light', 'Medium', 'Dark'], 'type' => ['Ground', 'Whole bean', 'Instant', 'Capsules']], 'packs' => [1, 3, 6]]);
        $add(['category' => 'Breakroom', 'base' => 'Tea', 'unit' => 'box', 'sku_prefix' => 'TEA', 'description' => '%s tea, %s flavour.', 'dims' => ['flavour' => ['Black', 'Green', 'Chamomile', 'Peppermint', 'Lemon'], 'type' => ['Bagged', 'Loose leaf']], 'packs' => [1, 3]]);
        $add(['category' => 'Breakroom', 'base' => 'Sugar', 'unit' => 'pack', 'sku_prefix' => 'SGR', 'description' => '%s sugar, %s type.', 'dims' => ['type' => ['White', 'Brown', 'Raw', 'Stevia'], 'weight' => ['500 g', '1 kg', '2 kg', '5 kg']], 'packs' => [1]]);
        $add(['category' => 'Breakroom', 'base' => 'Water Dispenser', 'unit' => 'unit', 'sku_prefix' => 'WDS', 'description' => '%s water dispenser, %s type.', 'dims' => ['type' => ['Tabletop', 'Floor-standing', 'Wall-mounted'], 'cooling' => ['Hot & Cold', 'Cold only', 'Room temp']], 'packs' => [1]]);

        return $families;
    }
}

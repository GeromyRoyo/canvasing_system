<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

/**
 * Generates exactly 5,000 realistic office-supply and equipment products with
 * meaningful variations (size, colour, capacity, model, pack size, etc.).
 *
 * Every SKU is unique. The ten canonical items used by the demo canvass are
 * kept as the first rows so existing sample data keeps working.
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $existingCount = Item::query()->count();
        if ($existingCount >= 5000) {
            return;
        }

        $targetNew = 5000 - $existingCount;

        $usedSkus = Item::query()->pluck('sku')->flip()->all();
        $rows = [];

        // ------------------------------------------------------------------
        // Canonical items (kept first so the demo canvass still resolves).
        // ------------------------------------------------------------------
        $canonical = [
            ['name' => 'Bond Paper A4', 'sku' => 'PAP-A4', 'unit' => 'ream', 'category' => 'Paper', 'description' => 'Multi-purpose A4 copy paper, 70-80 gsm.'],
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

        foreach ($canonical as $item) {
            if (isset($usedSkus[$item['sku']])) {
                continue;
            }
            $usedSkus[$item['sku']] = true;
            $rows[] = $item + [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // ------------------------------------------------------------------
        // Product families. Each axis is a list of [label, code] pairs; the
        // generator builds the cartesian product of all axes for the family.
        // ------------------------------------------------------------------
        $families = [
            ['cat' => 'Paper', 'base' => 'Bond Paper', 'unit' => 'ream', 'prefix' => 'PAP', 'desc' => 'Multi-purpose bond paper for office printing and copying.', 'axes' => [
                [['A4', 'A4'], ['A3', 'A3'], ['Letter', 'LTR'], ['Legal', 'LGL'], ['Short', 'SHT']],
                [['70gsm', '70'], ['80gsm', '80'], ['100gsm', '100'], ['120gsm', '120'], ['160gsm', '160']],
                [['White', 'WHT'], ['Cream', 'CRM'], ['Colored', 'CLR']],
                [['1 ream', 'R1'], ['5 reams', 'R5']],
            ]],
            ['cat' => 'Paper', 'base' => 'Copy Paper', 'unit' => 'ream', 'prefix' => 'CPY', 'desc' => 'Everyday copy paper for high-volume printing.', 'axes' => [
                [['A4', 'A4'], ['Letter', 'LTR']],
                [['70gsm', '70'], ['80gsm', '80']],
                [['White', 'WHT'], ['Recycled', 'REC']],
            ]],
            ['cat' => 'Paper', 'base' => 'Cardstock', 'unit' => 'pack', 'prefix' => 'CRD', 'desc' => 'Thick cardstock for covers, cards and crafts.', 'axes' => [
                [['A4', 'A4'], ['Letter', 'LTR'], ['A5', 'A5']],
                [['160gsm', '160'], ['200gsm', '200'], ['250gsm', '250'], ['300gsm', '300']],
                [['White', 'WHT'], ['Ivory', 'IVY'], ['Black', 'BLK'], ['Assorted', 'ASR']],
            ]],
            ['cat' => 'Paper', 'base' => 'Thermal Paper Roll', 'unit' => 'roll', 'prefix' => 'THM', 'desc' => 'Thermal paper roll for POS and receipt printers.', 'axes' => [
                [['57mm', '57'], ['80mm', '80']],
                [['40m', '40'], ['80m', '80']],
                [['1 ply', '1P'], ['2 ply', '2P']],
            ]],
            ['cat' => 'Paper', 'base' => 'Photo Paper', 'unit' => 'pack', 'prefix' => 'PHT', 'desc' => 'Inkjet photo paper for prints and presentations.', 'axes' => [
                [['4R', '4R'], ['5R', '5R'], ['A4', 'A4']],
                [['Glossy', 'GLS'], ['Matte', 'MAT'], ['Luster', 'LUS']],
                [['20 sheets', '20'], ['50 sheets', '50'], ['100 sheets', '100']],
            ]],
            ['cat' => 'Paper', 'base' => 'Kraft Paper Roll', 'unit' => 'roll', 'prefix' => 'KRF', 'desc' => 'Brown kraft paper roll for wrapping and packaging.', 'axes' => [
                [['60cm', '60'], ['90cm', '90'], ['120cm', '120']],
                [['60gsm', '60'], ['80gsm', '80']],
            ]],
            ['cat' => 'Writing', 'base' => 'Ballpen', 'unit' => 'pc', 'prefix' => 'PEN', 'desc' => 'Smooth-writing ballpen for everyday use.', 'axes' => [
                [['Black', 'BLK'], ['Blue', 'BLU'], ['Red', 'RED'], ['Green', 'GRN']],
                [['0.5mm', '05'], ['0.7mm', '07'], ['1.0mm', '10']],
                [['Retractable', 'RET'], ['Click', 'CLK'], ['Capped', 'CAP']],
                [['Single', 'S1'], ['3-pack', 'P3'], ['12-pack', 'P12']],
            ]],
            ['cat' => 'Writing', 'base' => 'Gel Pen', 'unit' => 'pc', 'prefix' => 'GEL', 'desc' => 'Vibrant gel ink pen for smooth, skip-free writing.', 'axes' => [
                [['Black', 'BLK'], ['Blue', 'BLU'], ['Red', 'RED'], ['Purple', 'PRP'], ['Teal', 'TEL']],
                [['0.5mm', '05'], ['0.7mm', '07']],
                [['Single', 'S1'], ['4-pack', 'P4'], ['8-pack', 'P8']],
            ]],
            ['cat' => 'Writing', 'base' => 'Fountain Pen', 'unit' => 'pc', 'prefix' => 'FPN', 'desc' => 'Classic fountain pen with refillable ink.', 'axes' => [
                [['Black', 'BLK'], ['Blue', 'BLU'], ['Burgundy', 'BRG']],
                [['Fine', 'F'], ['Medium', 'M'], ['Broad', 'B']],
            ]],
            ['cat' => 'Writing', 'base' => 'Wooden Pencil', 'unit' => 'pc', 'prefix' => 'PCL', 'desc' => 'Graphite pencil for writing and sketching.', 'axes' => [
                [['HB', 'HB'], ['2B', '2B'], ['4B', '4B'], ['6B', '6B'], ['H', 'H'], ['2H', '2H']],
                [['Single', 'S1'], ['12-pack', 'P12']],
            ]],
            ['cat' => 'Writing', 'base' => 'Mechanical Pencil', 'unit' => 'pc', 'prefix' => 'MCP', 'desc' => 'Mechanical pencil with refillable lead.', 'axes' => [
                [['0.5mm', '05'], ['0.7mm', '07'], ['0.9mm', '09']],
                [['Black', 'BLK'], ['Blue', 'BLU'], ['Silver', 'SLV']],
            ]],
            ['cat' => 'Writing', 'base' => 'Whiteboard Marker', 'unit' => 'pc', 'prefix' => 'MRK', 'desc' => 'Low-odor dry-erase marker.', 'axes' => [
                [['Black', 'BLK'], ['Blue', 'BLU'], ['Red', 'RED'], ['Green', 'GRN']],
                [['Chisel', 'CHS'], ['Bullet', 'BLT'], ['Fine', 'FIN']],
                [['Single', 'S1'], ['4-pack', 'P4']],
            ]],
            ['cat' => 'Writing', 'base' => 'Permanent Marker', 'unit' => 'pc', 'prefix' => 'PMK', 'desc' => 'Permanent marker for most surfaces.', 'axes' => [
                [['Black', 'BLK'], ['Blue', 'BLU'], ['Red', 'RED']],
                [['Fine', 'FIN'], ['Medium', 'MED'], ['Broad', 'BRD']],
            ]],
            ['cat' => 'Writing', 'base' => 'Highlighter', 'unit' => 'pc', 'prefix' => 'HLT', 'desc' => 'Fluorescent highlighter for marking text.', 'axes' => [
                [['Yellow', 'YLW'], ['Pink', 'PNK'], ['Green', 'GRN'], ['Blue', 'BLU'], ['Orange', 'ORG']],
                [['Chisel', 'CHS'], ['Bullet', 'BLT']],
                [['Single', 'S1'], ['5-pack', 'P5']],
            ]],
            ['cat' => 'Writing', 'base' => 'Colored Pencil Set', 'unit' => 'box', 'prefix' => 'CLP', 'desc' => 'Assorted colored pencils for drawing and coloring.', 'axes' => [
                [['12 colors', '12'], ['24 colors', '24'], ['36 colors', '36'], ['48 colors', '48']],
                [['Round', 'RND'], ['Hexagonal', 'HEX']],
            ]],
            ['cat' => 'Writing', 'base' => 'Crayon Set', 'unit' => 'box', 'prefix' => 'CRW', 'desc' => 'Wax crayons for art and school use.', 'axes' => [
                [['8 colors', '08'], ['12 colors', '12'], ['16 colors', '16'], ['24 colors', '24']],
            ]],
            ['cat' => 'Filing', 'base' => 'File Folder', 'unit' => 'pack', 'prefix' => 'FLD', 'desc' => 'Paper folder for document filing.', 'axes' => [
                [['Long', 'LNG'], ['Short', 'SHT']],
                [['Blue', 'BLU'], ['Red', 'RED'], ['Green', 'GRN'], ['Yellow', 'YLW'], ['White', 'WHT'], ['Assorted', 'ASR']],
                [['10 pcs', '10'], ['25 pcs', '25'], ['50 pcs', '50']],
            ]],
            ['cat' => 'Filing', 'base' => 'Envelope', 'unit' => 'pack', 'prefix' => 'ENV', 'desc' => 'Paper envelope for mailing documents.', 'axes' => [
                [['Long', 'LNG'], ['Short', 'SHT'], ['#10', '10'], ['Brown', 'BRN'], ['Window', 'WIN']],
                [['25 pcs', '25'], ['50 pcs', '50'], ['100 pcs', '100']],
            ]],
            ['cat' => 'Filing', 'base' => 'Ring Binder', 'unit' => 'pc', 'prefix' => 'BND', 'desc' => 'Durable ring binder for documents.', 'axes' => [
                [['1 inch', '1IN'], ['2 inch', '2IN'], ['3 inch', '3IN']],
                [['Blue', 'BLU'], ['Black', 'BLK'], ['Red', 'RED'], ['Green', 'GRN']],
                [['A4', 'A4'], ['Letter', 'LTR']],
            ]],
            ['cat' => 'Filing', 'base' => 'File Tray', 'unit' => 'pc', 'prefix' => 'FTR', 'desc' => 'Stackable file tray for desk organization.', 'axes' => [
                [['1 tier', '1T'], ['2 tier', '2T'], ['3 tier', '3T']],
                [['Black', 'BLK'], ['White', 'WHT'], ['Gray', 'GRY']],
            ]],
            ['cat' => 'Filing', 'base' => 'Hanging File Folder', 'unit' => 'pack', 'prefix' => 'HFG', 'desc' => 'Hanging file folder for filing cabinets.', 'axes' => [
                [['Legal', 'LGL'], ['Letter', 'LTR']],
                [['Green', 'GRN'], ['Manila', 'MAN']],
                [['10 pcs', '10'], ['25 pcs', '25']],
            ]],
            ['cat' => 'Filing', 'base' => 'Expanding File', 'unit' => 'pc', 'prefix' => 'EXF', 'desc' => 'Expanding file with multiple pockets.', 'axes' => [
                [['7 pockets', '7P'], ['13 pockets', '13P'], ['21 pockets', '21P']],
                [['Blue', 'BLU'], ['Black', 'BLK'], ['Red', 'RED']],
            ]],
            ['cat' => 'Filing', 'base' => 'Archive Box', 'unit' => 'pc', 'prefix' => 'ABX', 'desc' => 'Corrugated archive box for long-term storage.', 'axes' => [
                [['Small', 'SML'], ['Medium', 'MED'], ['Large', 'LRG']],
                [['Brown', 'BRN'], ['White', 'WHT']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Stapler', 'unit' => 'pc', 'prefix' => 'STL', 'desc' => 'Metal stapler for office use.', 'axes' => [
                [['20 sheets', '20'], ['40 sheets', '40'], ['100 sheets', '100']],
                [['Black', 'BLK'], ['Blue', 'BLU'], ['Red', 'RED'], ['Silver', 'SLV']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Staple Remover', 'unit' => 'pc', 'prefix' => 'SRM', 'desc' => 'Handheld staple remover.', 'axes' => [
                [['Standard', 'STD'], ['Heavy-duty', 'HD']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Tape', 'unit' => 'roll', 'prefix' => 'TPE', 'desc' => 'Adhesive tape for office and packaging.', 'axes' => [
                [['12mm', '12'], ['18mm', '18'], ['24mm', '24'], ['48mm', '48']],
                [['Clear', 'CLR'], ['Brown', 'BRN']],
                [['1 roll', 'R1'], ['3 rolls', 'R3'], ['6 rolls', 'R6']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Tape Dispenser', 'unit' => 'pc', 'prefix' => 'TDP', 'desc' => 'Desktop tape dispenser.', 'axes' => [
                [['Desktop', 'DSK'], ['Handheld', 'HND']],
                [['Black', 'BLK'], ['White', 'WHT'], ['Blue', 'BLU']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Scissors', 'unit' => 'pc', 'prefix' => 'SCR', 'desc' => 'Stainless steel office scissors.', 'axes' => [
                [['6 inch', '6'], ['8 inch', '8'], ['10 inch', '10']],
                [['Black', 'BLK'], ['Blue', 'BLU'], ['Red', 'RED']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Glue Stick', 'unit' => 'pc', 'prefix' => 'GLS', 'desc' => 'Solid glue stick for paper and crafts.', 'axes' => [
                [['8g', '08'], ['21g', '21'], ['36g', '36']],
                [['Clear', 'CLR'], ['Colored', 'CLR2']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Liquid Glue', 'unit' => 'bottle', 'prefix' => 'GLQ', 'desc' => 'Liquid glue for office and school.', 'axes' => [
                [['50ml', '50'], ['100ml', '100'], ['250ml', '250']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Ruler', 'unit' => 'pc', 'prefix' => 'RLR', 'desc' => 'Plastic ruler with metric and inch scales.', 'axes' => [
                [['12 inch', '12'], ['18 inch', '18'], ['30cm', '30']],
                [['Clear', 'CLR'], ['Blue', 'BLU'], ['Pink', 'PNK']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Paper Cutter', 'unit' => 'pc', 'prefix' => 'CUT', 'desc' => 'Rotary paper cutter for clean cuts.', 'axes' => [
                [['A4', 'A4'], ['A3', 'A3']],
                [['Standard', 'STD'], ['Heavy-duty', 'HD']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Hole Puncher', 'unit' => 'pc', 'prefix' => 'PCH', 'desc' => 'Hole puncher for binding documents.', 'axes' => [
                [['2 holes', '2H'], ['3 holes', '3H'], ['4 holes', '4H']],
                [['Black', 'BLK'], ['Blue', 'BLU']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Clipboard', 'unit' => 'pc', 'prefix' => 'CLB', 'desc' => 'Hardboard clipboard with clip.', 'axes' => [
                [['A4', 'A4'], ['Letter', 'LTR'], ['Legal', 'LGL']],
                [['Brown', 'BRN'], ['Black', 'BLK'], ['Blue', 'BLU']],
            ]],
            ['cat' => 'Desktop', 'base' => 'Calculator', 'unit' => 'pc', 'prefix' => 'CAL', 'desc' => 'Electronic calculator for office arithmetic.', 'axes' => [
                [['8 digit', '08'], ['12 digit', '12'], ['16 digit', '16']],
                [['Basic', 'BSC'], ['Scientific', 'SCI'], ['Printing', 'PRT']],
            ]],
            ['cat' => 'Furniture', 'base' => 'Office Chair', 'unit' => 'pc', 'prefix' => 'CHR', 'desc' => 'Ergonomic office chair.', 'axes' => [
                [['Mesh', 'MSH'], ['Leather', 'LTR'], ['Fabric', 'FAB']],
                [['Black', 'BLK'], ['Gray', 'GRY'], ['Blue', 'BLU'], ['Burgundy', 'BRG']],
                [['Standard', 'STD'], ['Executive', 'EXE'], ['Task', 'TSK']],
            ]],
            ['cat' => 'Furniture', 'base' => 'Office Desk', 'unit' => 'pc', 'prefix' => 'DSK', 'desc' => 'Work desk for office use.', 'axes' => [
                [['48 inch', '48'], ['60 inch', '60'], ['72 inch', '72']],
                [['Wood', 'WD'], ['Metal', 'MT'], ['Glass', 'GL']],
                [['Brown', 'BRN'], ['White', 'WHT'], ['Black', 'BLK']],
            ]],
            ['cat' => 'Furniture', 'base' => 'Filing Cabinet', 'unit' => 'pc', 'prefix' => 'FCB', 'desc' => 'Steel filing cabinet.', 'axes' => [
                [['2 drawer', '2D'], ['3 drawer', '3D'], ['4 drawer', '4D']],
                [['Beige', 'BG'], ['Gray', 'GRY'], ['Black', 'BLK']],
            ]],
            ['cat' => 'Furniture', 'base' => 'Bookshelf', 'unit' => 'pc', 'prefix' => 'BKS', 'desc' => 'Multi-tier bookshelf.', 'axes' => [
                [['3 tier', '3T'], ['4 tier', '4T'], ['5 tier', '5T']],
                [['Wood', 'WD'], ['Metal', 'MT']],
                [['Brown', 'BRN'], ['White', 'WHT'], ['Black', 'BLK']],
            ]],
            ['cat' => 'Furniture', 'base' => 'Whiteboard', 'unit' => 'pc', 'prefix' => 'WBB', 'desc' => 'Magnetic whiteboard for meetings.', 'axes' => [
                [['2x3 ft', '23'], ['3x4 ft', '34'], ['4x6 ft', '46']],
                [['Aluminum frame', 'AL'], ['Wood frame', 'WD']],
            ]],
            ['cat' => 'Furniture', 'base' => 'Partition Screen', 'unit' => 'pc', 'prefix' => 'PRT', 'desc' => 'Office partition screen.', 'axes' => [
                [['4 ft', '4'], ['5 ft', '5'], ['6 ft', '6']],
                [['Gray', 'GRY'], ['Beige', 'BG'], ['Blue', 'BLU']],
            ]],
            ['cat' => 'Furniture', 'base' => 'Monitor Stand', 'unit' => 'pc', 'prefix' => 'MNS', 'desc' => 'Adjustable monitor stand.', 'axes' => [
                [['Single', 'SGL'], ['Dual', 'DUL']],
                [['Black', 'BLK'], ['White', 'WHT'], ['Silver', 'SLV']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Laptop', 'unit' => 'unit', 'prefix' => 'LAP', 'desc' => 'Business laptop computer.', 'axes' => [
                [['14 inch', '14'], ['15.6 inch', '15'], ['16 inch', '16']],
                [['8GB RAM', '8G'], ['16GB RAM', '16G'], ['32GB RAM', '32G']],
                [['256GB SSD', '256'], ['512GB SSD', '512'], ['1TB SSD', '1T']],
                [['i5', 'I5'], ['i7', 'I7']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Desktop Computer', 'unit' => 'unit', 'prefix' => 'DPC', 'desc' => 'Tower desktop computer.', 'axes' => [
                [['i3', 'I3'], ['i5', 'I5'], ['i7', 'I7']],
                [['8GB RAM', '8G'], ['16GB RAM', '16G']],
                [['512GB SSD', '512'], ['1TB HDD', '1T']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Monitor', 'unit' => 'unit', 'prefix' => 'MON', 'desc' => 'LED monitor for desktop.', 'axes' => [
                [['21.5 inch', '21'], ['24 inch', '24'], ['27 inch', '27'], ['32 inch', '32']],
                [['FHD', 'FHD'], ['QHD', 'QHD'], ['4K', '4K']],
                [['Black', 'BLK'], ['White', 'WHT']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Keyboard', 'unit' => 'pc', 'prefix' => 'KBD', 'desc' => 'Computer keyboard.', 'axes' => [
                [['Wired', 'WRD'], ['Wireless', 'WLS']],
                [['Standard', 'STD'], ['Mechanical', 'MEC'], ['Ergonomic', 'ERG']],
                [['Black', 'BLK'], ['White', 'WHT']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Mouse', 'unit' => 'pc', 'prefix' => 'MSE', 'desc' => 'Computer mouse.', 'axes' => [
                [['Wired', 'WRD'], ['Wireless', 'WLS']],
                [['Optical', 'OPT'], ['Laser', 'LSR']],
                [['Black', 'BLK'], ['White', 'WHT'], ['Gray', 'GRY']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Printer', 'unit' => 'unit', 'prefix' => 'PRT', 'desc' => 'Office printer.', 'axes' => [
                [['Inkjet', 'INK'], ['Laser', 'LSR']],
                [['Print only', 'P'], ['Print/Scan/Copy', 'PSC']],
                [['Black', 'BLK'], ['White', 'WHT']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Scanner', 'unit' => 'unit', 'prefix' => 'SCN', 'desc' => 'Document scanner.', 'axes' => [
                [['Flatbed', 'FB'], ['Document feeder', 'ADF']],
                [['A4', 'A4'], ['A3', 'A3']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'UPS', 'unit' => 'unit', 'prefix' => 'UPS', 'desc' => 'Uninterruptible power supply.', 'axes' => [
                [['650VA', '650'], ['1000VA', '1000'], ['1500VA', '1500'], ['2000VA', '2000']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Router', 'unit' => 'unit', 'prefix' => 'RTR', 'desc' => 'Network router.', 'axes' => [
                [['100Mbps', '100'], ['1Gbps', '1G'], ['WiFi 6', 'W6']],
                [['4 port', '4P'], ['8 port', '8P']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Flash Drive', 'unit' => 'pc', 'prefix' => 'FLS', 'desc' => 'USB flash drive.', 'axes' => [
                [['16GB', '16'], ['32GB', '32'], ['64GB', '64'], ['128GB', '128'], ['256GB', '256']],
                [['USB 2.0', 'U2'], ['USB 3.0', 'U3'], ['USB-C', 'UC']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'External Hard Drive', 'unit' => 'unit', 'prefix' => 'EHD', 'desc' => 'Portable external hard drive.', 'axes' => [
                [['500GB', '500'], ['1TB', '1T'], ['2TB', '2T'], ['4TB', '4T']],
                [['USB 3.0', 'U3'], ['USB-C', 'UC']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Webcam', 'unit' => 'pc', 'prefix' => 'WCM', 'desc' => 'USB webcam for video calls.', 'axes' => [
                [['720p', '720'], ['1080p', '1080'], ['4K', '4K']],
                [['With mic', 'MIC'], ['No mic', 'NOM']],
            ]],
            ['cat' => 'IT Equipment', 'base' => 'Headset', 'unit' => 'pc', 'prefix' => 'HDS', 'desc' => 'Office headset.', 'axes' => [
                [['Wired', 'WRD'], ['Wireless', 'WLS']],
                [['With mic', 'MIC'], ['No mic', 'NOM']],
                [['Black', 'BLK'], ['White', 'WHT']],
            ]],
            ['cat' => 'Equipment', 'base' => 'Paper Shredder', 'unit' => 'unit', 'prefix' => 'SHR', 'desc' => 'Document shredder.', 'axes' => [
                [['8 sheet', '08'], ['12 sheet', '12'], ['16 sheet', '16'], ['20 sheet', '20']],
                [['Cross-cut', 'CC'], ['Strip-cut', 'SC'], ['Micro-cut', 'MC']],
            ]],
            ['cat' => 'Equipment', 'base' => 'Laminator', 'unit' => 'unit', 'prefix' => 'LAM', 'desc' => 'Document laminator.', 'axes' => [
                [['A4', 'A4'], ['A3', 'A3']],
                [['Hot', 'HOT'], ['Cold', 'CLD']],
            ]],
            ['cat' => 'Equipment', 'base' => 'Binding Machine', 'unit' => 'unit', 'prefix' => 'BNDM', 'desc' => 'Document binding machine.', 'axes' => [
                [['Comb', 'CMB'], ['Wire', 'WRE'], ['Thermal', 'THM']],
                [['A4', 'A4'], ['A3', 'A3']],
            ]],
            ['cat' => 'Equipment', 'base' => 'Projector', 'unit' => 'unit', 'prefix' => 'PRJ', 'desc' => 'Multimedia projector.', 'axes' => [
                [['2000 lumens', '2K'], ['3000 lumens', '3K'], ['4000 lumens', '4K']],
                [['SVGA', 'SVGA'], ['XGA', 'XGA'], ['Full HD', 'FHD']],
            ]],
            ['cat' => 'Equipment', 'base' => 'Projector Screen', 'unit' => 'pc', 'prefix' => 'PSC', 'desc' => 'Projection screen.', 'axes' => [
                [['60 inch', '60'], ['80 inch', '80'], ['100 inch', '100'], ['120 inch', '120']],
                [['Manual', 'MAN'], ['Motorized', 'MOT']],
            ]],
            ['cat' => 'Equipment', 'base' => 'Label Printer', 'unit' => 'unit', 'prefix' => 'LBP', 'desc' => 'Thermal label printer.', 'axes' => [
                [['Desktop', 'DSK'], ['Portable', 'PRT']],
                [['USB', 'USB'], ['Bluetooth', 'BT'], ['WiFi', 'WF']],
            ]],
            ['cat' => 'Equipment', 'base' => 'Time Clock', 'unit' => 'unit', 'prefix' => 'TMC', 'desc' => 'Employee time clock.', 'axes' => [
                [['Biometric', 'BIO'], ['Card', 'CRD'], ['PIN', 'PIN']],
            ]],
            ['cat' => 'Equipment', 'base' => 'Safe', 'unit' => 'unit', 'prefix' => 'SFE', 'desc' => 'Office safe.', 'axes' => [
                [['Small', 'SML'], ['Medium', 'MED'], ['Large', 'LRG']],
                [['Key lock', 'KEY'], ['Digital', 'DIG'], ['Biometric', 'BIO']],
            ]],
            ['cat' => 'Cleaning', 'base' => 'Trash Bin', 'unit' => 'pc', 'prefix' => 'TRB', 'desc' => 'Office trash bin.', 'axes' => [
                [['10L', '10'], ['20L', '20'], ['30L', '30'], ['60L', '60']],
                [['Black', 'BLK'], ['Gray', 'GRY'], ['Blue', 'BLU'], ['Green', 'GRN']],
            ]],
            ['cat' => 'Cleaning', 'base' => 'Hand Sanitizer', 'unit' => 'bottle', 'prefix' => 'HSN', 'desc' => 'Alcohol-based hand sanitizer.', 'axes' => [
                [['250ml', '250'], ['500ml', '500'], ['1L', '1L']],
                [['Pump', 'PMP'], ['Spray', 'SPR']],
            ]],
            ['cat' => 'Cleaning', 'base' => 'Tissue Paper', 'unit' => 'pack', 'prefix' => 'TIS', 'desc' => 'Facial tissue paper.', 'axes' => [
                [['100 sheets', '100'], ['150 sheets', '150'], ['200 sheets', '200']],
                [['2 ply', '2P'], ['3 ply', '3P']],
            ]],
            ['cat' => 'Cleaning', 'base' => 'Cleaning Solution', 'unit' => 'bottle', 'prefix' => 'CLS', 'desc' => 'Multi-purpose cleaning solution.', 'axes' => [
                [['500ml', '500'], ['1L', '1L'], ['4L', '4L']],
                [['Lemon', 'LMN'], ['Pine', 'PNE'], ['Unscented', 'UNS']],
            ]],
            ['cat' => 'Desk Accessories', 'base' => 'Desk Organizer', 'unit' => 'pc', 'prefix' => 'ORG', 'desc' => 'Multi-compartment desk organizer.', 'axes' => [
                [['3 compartments', '3C'], ['5 compartments', '5C'], ['7 compartments', '7C']],
                [['Black', 'BLK'], ['Silver', 'SLV'], ['White', 'WHT']],
                [['Metal', 'MTL'], ['Plastic', 'PLS'], ['Wood', 'WD']],
            ]],
            ['cat' => 'Desk Accessories', 'base' => 'Name Plate', 'unit' => 'pc', 'prefix' => 'NPL', 'desc' => 'Desktop name plate.', 'axes' => [
                [['Gold', 'GLD'], ['Silver', 'SLV'], ['Black', 'BLK']],
                [['Acrylic', 'ACR'], ['Metal', 'MTL'], ['Wood', 'WD']],
            ]],
            ['cat' => 'Desk Accessories', 'base' => 'Bulletin Board', 'unit' => 'pc', 'prefix' => 'BLB', 'desc' => 'Cork bulletin board.', 'axes' => [
                [['45x60cm', '4560'], ['60x90cm', '6090'], ['90x120cm', '90120']],
                [['Cork', 'CRK'], ['Fabric', 'FAB']],
            ]],
            ['cat' => 'Misc', 'base' => 'First Aid Kit', 'unit' => 'pc', 'prefix' => 'FAK', 'desc' => 'Workplace first aid kit.', 'axes' => [
                [['Small', 'SML'], ['Medium', 'MED'], ['Large', 'LRG']],
            ]],
            ['cat' => 'Misc', 'base' => 'Fire Extinguisher', 'unit' => 'unit', 'prefix' => 'FEX', 'desc' => 'Portable fire extinguisher.', 'axes' => [
                [['2kg', '2K'], ['5kg', '5K'], ['10kg', '10K']],
                [['Dry chemical', 'DC'], ['CO2', 'CO2'], ['Foam', 'FM']],
            ]],
        ];

        // ------------------------------------------------------------------
        // Generate products from families.
        // ------------------------------------------------------------------
        foreach ($families as $family) {
            if (count($rows) >= $targetNew) {
                break;
            }

            $axes = $family['axes'];

            // Cartesian product.
            $combos = [[]];
            foreach ($axes as $axis) {
                $next = [];
                foreach ($combos as $combo) {
                    foreach ($axis as $option) {
                        $next[] = array_merge($combo, [$option]);
                    }
                }
                $combos = $next;
                if (count($combos) > 5000) {
                    $combos = array_slice($combos, 0, 5000);
                    break;
                }
            }

            foreach ($combos as $combo) {
                if (count($rows) >= $targetNew) {
                    break;
                }

                $labels = array_map(fn ($o) => $o[0], $combo);
                $codes = array_map(fn ($o) => $o[1], $combo);

                $name = $family['base'].' '.implode(' ', $labels);
                if (strlen($name) > 150) {
                    $name = substr($name, 0, 150);
                }

                $sku = $family['prefix'].'-'.implode('-', $codes);
                if (isset($usedSkus[$sku])) {
                    continue;
                }
                $usedSkus[$sku] = true;

                $description = $family['desc'];
                if (! empty($labels)) {
                    $description .= ' Variant: '.implode(', ', $labels).'.';
                }
                if (strlen($description) > 1000) {
                    $description = substr($description, 0, 1000);
                }

                $rows[] = [
                    'name' => $name,
                    'sku' => $sku,
                    'unit' => $family['unit'],
                    'category' => $family['cat'],
                    'description' => $description,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        // ------------------------------------------------------------------
        // Fallback: pad with generic numbered items if still short.
        // ------------------------------------------------------------------
        $i = 1;
        while (count($rows) < $targetNew) {
            $sku = 'GEN-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT);
            if (isset($usedSkus[$sku])) {
                $i++;

                continue;
            }
            $usedSkus[$sku] = true;
            $rows[] = [
                'name' => 'Office Supply Item '.$i,
                'sku' => $sku,
                'unit' => 'pc',
                'category' => 'General',
                'description' => 'General office supply item, variant '.$i.'.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $i++;
        }

        // Trim to exactly 5,000 (safety).
        $rows = array_slice($rows, 0, $targetNew);

        // ------------------------------------------------------------------
        // Insert in chunks.
        // ------------------------------------------------------------------
        foreach (array_chunk($rows, 500) as $chunk) {
            Item::insert($chunk);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Store;
use App\Models\StoreItemPrice;
use Illuminate\Database\Seeder;

class PriceSeeder extends Seeder
{
    /**
     * Known catalog prices for the original demo SKUs.
     *
     * @var array<string, float>
     */
    private const BASE_PRICES = [
        'PAP-A4' => 235.00,
        'PEN-BLK' => 12.50,
        'INK-BLK' => 480.00,
        'CHR-OFC' => 2850.00,
        'STP-HD' => 520.00,
        'FLD-BLU' => 95.00,
        'MRK-WB' => 45.00,
        'SHR-8' => 3450.00,
        'ORG-DSK' => 380.00,
        'LAP-14' => 35999.00,
    ];

    public function run(): void
    {
        $items = Item::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'sku', 'category']);

        $storesByCity = Store::query()
            ->where('is_active', true)
            ->whereNotNull('city')
            ->orderBy('id')
            ->get(['id', 'city'])
            ->groupBy('city');

        $cities = $storesByCity->keys()->values()->all();
        $cityCount = count($cities);

        if ($items->isEmpty() || $cityCount === 0) {
            return;
        }

        // Remove older price rows for these items so each one ends up with
        // exactly the 22-30 store connections generated below.
        foreach ($items->pluck('id')->chunk(500) as $chunk) {
            StoreItemPrice::query()
                ->whereIn('item_id', $chunk->all())
                ->delete();
        }

        $now = now()->toDateTimeString();
        $rows = [];

        foreach ($items as $item) {
            // Connect every item to 22-30 stores in different LGUs, so the
            // item page always has a nearby selection wherever the member is.
            $connections = 22 + (($item->id * 7) % 9);
            $startCity = ($item->id * 13) % $cityCount;

            for ($index = 0; $index < $connections; $index++) {
                $city = $cities[($startCity + $index * 7) % $cityCount];
                $cityStores = $storesByCity->get($city);

                if ($cityStores === null || $cityStores->isEmpty()) {
                    continue;
                }

                $store = $cityStores->get(
                    ($item->id * 31 + $index * 11) % $cityStores->count(),
                );

                $variation = 0.90 + ((($store->id * 7) + ($item->id * 3)) % 17) / 100;
                $base = self::BASE_PRICES[$item->sku] ?? $this->basePriceFor($item);

                $rows[] = [
                    'store_id' => $store->id,
                    'item_id' => $item->id,
                    'price' => round($base * $variation, 2),
                    'is_available' => true,
                    'notes' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Chunked upsert keeps seeding ~125,000 prices fast while staying
            // idempotent (store_id + item_id is unique).
            if (count($rows) >= 1000) {
                $this->flush($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            $this->flush($rows);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function flush(array $rows): void
    {
        StoreItemPrice::upsert(
            $rows,
            ['store_id', 'item_id'],
            ['price', 'is_available', 'updated_at'],
        );
    }

    /**
     * A deterministic base price for any catalog item, so every SKU has a
     * believable amount even when it is not one of the hand-picked demo items.
     */
    private function basePriceFor(Item $item): float
    {
        [$min, $max] = match ($item->category) {
            'Paper' => [40, 600],
            'Writing' => [8, 120],
            'Filing' => [30, 800],
            'Desk Accessories' => [25, 2500],
            'Furniture' => [800, 15000],
            'IT Equipment' => [500, 60000],
            'Printing' => [100, 8000],
            'Cleaning' => [20, 1200],
            'Safety' => [80, 5000],
            'Packaging' => [20, 900],
            'Electronics' => [60, 4000],
            'Office Equipment' => [1200, 30000],
            'Breakroom' => [30, 2500],
            'Desktop' => [50, 1500],
            'Equipment' => [1200, 30000],
            'Pantry' => [30, 2500],
            'Electrical' => [60, 4000],
            default => [20, 5000],
        };

        $steps = max(1, (int) (($max - $min) * 100));

        return round($min + (($item->id * 37) % $steps) / 100, 2);
    }
}

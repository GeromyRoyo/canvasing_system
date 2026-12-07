<?php

namespace Database\Seeders;

use App\Enums\CanvassRequestStatus;
use App\Models\Canvass;
use App\Models\CanvassRequest;
use App\Models\Item;
use App\Models\User;
use App\Services\CanvassService;
use App\Services\StoreLocator;
use Illuminate\Database\Seeder;
use Throwable;

class DemoCanvassSeeder extends Seeder
{
    /**
     * Notes marker used to recognise canvasses created by this seeder.
     */
    private const DEMO_NOTES = 'Seeded example: please compare stock availability before purchase.';

    public function run(): void
    {
        $member = User::query()->where('email', 'member@canvass.test')->first();
        $head = User::query()->where('email', 'head@canvass.test')->first();
        $bondPaper = Item::query()->where('sku', 'PAP-A4')->first();
        $ballpen = Item::query()->where('sku', 'PEN-BLK')->first();

        if (! $member || ! $head || ! $bondPaper) {
            return;
        }

        // Drop an earlier demo canvass so the sample follows the current
        // (Pangasinan) store catalog instead of old Cebu stores.
        Canvass::query()->where('notes', self::DEMO_NOTES)->get()->each->delete();

        $latitude = (float) config('canvass.default_lat');
        $longitude = (float) config('canvass.default_lng');

        // A head request for Bond Paper, linked to the demo canvass below.
        $bondRequest = CanvassRequest::updateOrCreate(
            [
                'requested_by' => $head->id,
                'item_id' => $bondPaper->id,
                'notes' => 'Seeded head request: bond paper for the office.',
            ],
            [
                'min_price' => 210.00,
                'quantity' => 20,
                'status' => CanvassRequestStatus::Open,
                'closed_at' => null,
            ],
        );

        try {
            $stores = app(StoreLocator::class)
                ->nearbyForItem($bondPaper, $latitude, $longitude)
                ->take((int) config('canvass.min_stores', 3))
                ->map(fn (array $row) => $row['store']->id)
                ->all();

            if (count($stores) < (int) config('canvass.min_stores', 3)) {
                return;
            }

            app(CanvassService::class)->create(
                member: $member,
                item: $bondPaper,
                storeIds: $stores,
                latitude: $latitude,
                longitude: $longitude,
                locationLabel: config('canvass.default_label').' (demo location)',
                notes: self::DEMO_NOTES,
                quantity: 5,
                canvassRequest: $bondRequest,
            );
        } catch (Throwable $exception) {
            report($exception);
        }

        // A second open request for ballpens (no submission yet).
        if ($ballpen) {
            CanvassRequest::updateOrCreate(
                [
                    'requested_by' => $head->id,
                    'item_id' => $ballpen->id,
                    'notes' => 'Seeded head request: black ballpens for the staff.',
                ],
                [
                    'min_price' => 11.00,
                    'quantity' => 100,
                    'status' => CanvassRequestStatus::Open,
                    'closed_at' => null,
                ],
            );
        }
    }
}

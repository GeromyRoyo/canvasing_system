<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePricesRequest;
use App\Models\Item;
use App\Models\Store;
use App\Models\StoreItemPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PriceController extends Controller
{
    /**
     * Price catalog for one store at a time.
     */
    public function index(Request $request): View
    {
        $stores = Store::query()->active()->orderBy('name')->get();

        $selectedStore = $stores->firstWhere('id', $request->integer('store')) ?? $stores->first();

        $items = Item::query()->active()->orderBy('name')->get();

        /** @var Collection<int, StoreItemPrice> $prices */
        $prices = $selectedStore
            ? StoreItemPrice::query()
                ->where('store_id', $selectedStore->id)
                ->get()
                ->keyBy('item_id')
            : collect();

        return view('admin.prices.index', compact('stores', 'selectedStore', 'items', 'prices'));
    }

    /**
     * Upsert the price rows for a store. Blank prices remove the row.
     */
    public function update(UpdatePricesRequest $request, Store $store): RedirectResponse
    {
        $validItemIds = Item::query()->active()->pluck('id')->all();
        $rows = (array) $request->input('prices', []);

        $saved = 0;

        DB::transaction(function () use ($store, $rows, $validItemIds, &$saved) {
            foreach ($rows as $itemId => $row) {
                $itemId = (int) $itemId;

                if (! in_array($itemId, $validItemIds, true) || ! is_array($row)) {
                    continue;
                }

                $price = $row['price'] ?? null;

                if ($price === null || $price === '') {
                    StoreItemPrice::query()
                        ->where('store_id', $store->id)
                        ->where('item_id', $itemId)
                        ->delete();

                    continue;
                }

                StoreItemPrice::updateOrCreate(
                    ['store_id' => $store->id, 'item_id' => $itemId],
                    [
                        'price' => $price,
                        'is_available' => (bool) ($row['available'] ?? false),
                    ],
                );

                $saved++;
            }
        });

        return redirect()
            ->route('admin.prices.index', ['store' => $store->id])
            ->with('status', "{$saved} price(s) saved for {$store->name}.");
    }
}

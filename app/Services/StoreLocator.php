<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StoreLocator
{
    /**
     * Find active stores that sell the given item, ordered by distance
     * from the supplied coordinates and limited to the search radius.
     *
     * @return Collection<int, array{store: Store, price: float, distance_km: float}>
     */
    public function nearbyForItem(Item $item, float $latitude, float $longitude): Collection
    {
        $radius = (float) config('canvass.radius_km', 10);
        $limit = (int) config('canvass.max_suggestions', 20);

        $stores = Store::query()
            ->active()
            ->with(['prices' => fn ($query) => $query
                ->where('item_id', $item->id)
                ->where('is_available', true),
            ])
            ->whereHas('prices', fn ($query) => $query
                ->where('item_id', $item->id)
                ->where('is_available', true),
            )
            ->get()
            ->map(function (Store $store) use ($latitude, $longitude) {
                $price = $store->prices->first();

                return [
                    'store' => $store,
                    'price' => (float) $price->price,
                    'distance_km' => round($this->distanceKm(
                        $latitude,
                        $longitude,
                        (float) $store->latitude,
                        (float) $store->longitude,
                    ), 2),
                ];
            })
            ->sortBy('distance_km')
            ->values();

        $nearby = $stores
            ->filter(fn (array $row) => $row['distance_km'] <= $radius)
            // Automatic price sorting: cheapest store first, with distance
            // acting as the tie-breaker for equal prices.
            ->sortBy('price')
            ->take($limit)
            ->values();

        // Keep the price data visible even when the member's real location is
        // outside the search radius (for example, canvassing from another
        // city): fall back to the closest stores that carry the item.
        return $nearby->isNotEmpty()
            ? $nearby
            : $stores->take($limit)->values();
    }

    /**
     * Featured stores near the given coordinates, ordered by distance.
     *
     * Returns an array with the store rows, whether the radius fallback was
     * used, and the configured radius so the UI can explain the result.
     *
     * @return array{
     *     stores: Collection<int, array{store: Store, distance_km: float, item_count: int}>,
     *     outside_radius: bool,
     *     radius: float
     * }
     */
    public function featuredNearby(float $latitude, float $longitude, ?int $limit = null): array
    {
        $radius = (float) config('canvass.radius_km', 25);
        $limit = max(1, $limit ?? (int) config('canvass.featured_limit', 12));

        // Narrow the candidates with an approximate bounding box before the
        // exact Haversine calculation, so a catalog of thousands of stores
        // stays fast on every page load.
        $latDelta = ($radius / 111.045) * 1.05;
        $lngDelta = ($radius / (111.045 * max(cos(deg2rad($latitude)), 0.01))) * 1.05;

        $nearby = $this->featuredWithPrices(
            $latitude,
            $longitude,
            fn (Builder $query) => $query
                ->whereBetween('latitude', [$latitude - $latDelta, $latitude + $latDelta])
                ->whereBetween('longitude', [$longitude - $lngDelta, $longitude + $lngDelta]),
        )
            ->filter(fn (array $row) => $row['distance_km'] <= $radius)
            ->sortBy('distance_km')
            ->take($limit)
            ->values();

        if ($nearby->isNotEmpty()) {
            return [
                'stores' => $nearby,
                'outside_radius' => false,
                'radius' => $radius,
            ];
        }

        // Keep featured stores visible even when the member is outside the
        // search radius: fall back to the closest stores that carry prices.
        $closest = $this->featuredWithPrices($latitude, $longitude)
            ->sortBy('distance_km')
            ->take($limit)
            ->values();

        return [
            'stores' => $closest,
            'outside_radius' => $closest->isNotEmpty(),
            'radius' => $radius,
        ];
    }

    /**
     * Featured stores that have at least one available price, with distance
     * and priced-item count attached.
     *
     * @param  (callable(Builder): void)|null  $scope
     * @return Collection<int, array{store: Store, distance_km: float, item_count: int}>
     */
    private function featuredWithPrices(float $latitude, float $longitude, ?callable $scope = null): Collection
    {
        $query = Store::query()
            ->active()
            ->featured()
            ->whereHas('prices', fn (Builder $query) => $query->available())
            ->withCount(['prices as item_count' => fn (Builder $query) => $query->available()]);

        if ($scope !== null) {
            $scope($query);
        }

        return $query
            ->get()
            ->map(fn (Store $store) => [
                'store' => $store,
                'distance_km' => round($this->distanceKm(
                    $latitude,
                    $longitude,
                    (float) $store->latitude,
                    (float) $store->longitude,
                ), 2),
                'item_count' => (int) $store->item_count,
            ]);
    }

    /**
     * Great-circle distance between two coordinates, in kilometres.
     */
    public function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;

        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        $a = min(1.0, max(0.0, $a));

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}

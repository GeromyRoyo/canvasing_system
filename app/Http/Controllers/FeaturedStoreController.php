<?php

namespace App\Http\Controllers;

use App\Services\StoreLocator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeaturedStoreController extends Controller
{
    public function __construct(private readonly StoreLocator $locator) {}

    /**
     * Location-aware landing page for featured partner stores.
     */
    public function index(Request $request): View
    {
        $hasCoordinates = is_numeric($request->query('lat'))
            && is_numeric($request->query('lng'));

        $latitude = $hasCoordinates
            ? (float) $request->query('lat')
            : (float) config('canvass.default_lat');

        $longitude = $hasCoordinates
            ? (float) $request->query('lng')
            : (float) config('canvass.default_lng');

        $label = $hasCoordinates
            ? (string) $request->query('label', config('canvass.default_label'))
            : (string) config('canvass.default_label');

        $result = $this->locator->featuredNearby($latitude, $longitude);

        return view('stores.featured', [
            'stores' => $result['stores'],
            'outsideRadius' => $result['outside_radius'],
            'radius' => $result['radius'],
            'label' => $label,
            'usingDefault' => ! $hasCoordinates,
            'defaultLabel' => config('canvass.default_label'),
        ]);
    }

    /**
     * JSON feed used when the member shares or updates their location.
     */
    public function nearby(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->locator->featuredNearby(
            (float) $validated['lat'],
            (float) $validated['lng'],
        );

        return response()->json([
            'stores' => $result['stores']->map(fn (array $row) => [
                'id' => $row['store']->id,
                'name' => $row['store']->name,
                'address' => $row['store']->fullAddress(),
                'contact_number' => $row['store']->contact_number,
                'distance_km' => $row['distance_km'],
                'item_count' => $row['item_count'],
            ])->values(),
            'outside_radius' => $result['outside_radius'],
            'radius' => $result['radius'],
        ]);
    }
}

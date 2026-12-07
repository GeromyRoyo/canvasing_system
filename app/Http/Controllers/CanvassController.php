<?php

namespace App\Http\Controllers;

use App\Enums\CanvassStatus;
use App\Http\Requests\StoreCanvassRequest;
use App\Models\Canvass;
use App\Models\CanvassRequest;
use App\Models\Item;
use App\Models\StoreItemPrice;
use App\Services\CanvassService;
use App\Services\StoreLocator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CanvassController extends Controller
{
    public function __construct(
        private readonly CanvassService $canvasses,
        private readonly StoreLocator $locator,
    ) {}

    /**
     * Item search landing page for members.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', Canvass::class);

        $term = trim((string) $request->query('q', ''));
        $sort = $this->resolveSort($request);

        $items = $this->searchItems($term, $sort, $term !== '' ? 30 : 18);

        $openRequests = CanvassRequest::query()
            ->open()
            ->with('item')
            ->latest('created_at')
            ->take(6)
            ->get();

        return view('canvass.create', [
            'items' => $items,
            'term' => $term,
            'sort' => $sort,
            'activeItemCount' => Item::query()->active()->count(),
            'latitude' => (float) $request->query('lat', config('canvass.default_lat')),
            'longitude' => (float) $request->query('lng', config('canvass.default_lng')),
            'locationLabel' => (string) $request->query('label', config('canvass.default_label')),
            'openRequests' => $openRequests,
        ]);
    }

    /**
     * Lightweight item matches used by the search bar autocomplete.
     */
    public function suggest(Request $request): JsonResponse
    {
        $this->authorize('create', Canvass::class);

        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $items = $this->searchItems($term, 'price_asc', 8);

        return response()->json($items->map(fn (Item $item) => [
            'id' => $item->id,
            'name' => $item->name,
            'sku' => $item->sku,
            'category' => $item->category,
            'unit' => $item->unit,
            'url' => route('canvass.item', $item),
            'lowest_price' => $item->lowest_price === null
                ? null
                : (float) $item->lowest_price,
            'store_count' => (int) $item->store_count,
        ])->values());
    }

    /**
     * Re-render just the item grid for live (dynamic) search results.
     */
    public function results(Request $request): JsonResponse
    {
        $this->authorize('create', Canvass::class);

        $term = trim((string) $request->query('q', ''));
        $sort = $this->resolveSort($request);

        $items = $this->searchItems($term, $sort, $term !== '' ? 30 : 18);

        return response()->json([
            'html' => view('canvass.partials.item-results', [
                'items' => $items,
                'term' => $term,
                'sort' => $sort,
            ])->render(),
            'count' => $items->count(),
            'term' => $term,
        ]);
    }

    private function resolveSort(Request $request): string
    {
        $sort = (string) $request->query('sort', 'price_asc');

        return in_array($sort, ['price_asc', 'price_desc', 'name'], true)
            ? $sort
            : 'price_asc';
    }

    /**
     * Active catalog items with their lowest available price and the number
     * of stores carrying them. Price-sorted by default so the cheapest
     * options always surface first.
     *
     * @return Collection<int, Item>
     */
    private function searchItems(string $term, string $sort, int $limit): Collection
    {
        $priceStats = StoreItemPrice::query()
            ->available()
            ->selectRaw('item_id, MIN(price) as lowest_price, COUNT(*) as store_count')
            ->groupBy('item_id');

        $query = Item::query()
            ->active()
            ->search($term)
            ->leftJoinSub($priceStats, 'price_stats', fn ($join) => $join
                ->on('price_stats.item_id', '=', 'items.id'))
            ->select('items.*', 'price_stats.lowest_price', 'price_stats.store_count');

        // Items without a price stay at the bottom of both price orders.
        if ($sort !== 'name') {
            $query->orderByRaw('price_stats.lowest_price IS NULL ASC');
            $query->orderBy(
                'price_stats.lowest_price',
                $sort === 'price_desc' ? 'desc' : 'asc',
            );
        }

        return $query
            ->orderBy('items.name')
            ->limit($limit)
            ->get();
    }

    /**
     * Nearby stores selling the chosen item, with prices and distances.
     */
    public function item(Request $request, Item $item): View|RedirectResponse
    {
        $this->authorize('create', Canvass::class);

        if (! $item->is_active) {
            return redirect()
                ->route('canvass.create')
                ->with('error', 'That item is no longer active.');
        }

        $location = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'label' => ['nullable', 'string', 'max:255'],
            'request' => ['nullable', 'integer'],
        ]);

        $usedFallback = ! isset($location['lat'], $location['lng']);

        // Optional head request context: only an open request for this item
        // is accepted, otherwise the page behaves like a normal canvass.
        $canvassRequest = isset($location['request'])
            ? CanvassRequest::query()
                ->with('requester')
                ->open()
                ->whereKey($location['request'])
                ->where('item_id', $item->id)
                ->first()
            : null;

        $latitude = (float) ($location['lat'] ?? config('canvass.default_lat'));
        $longitude = (float) ($location['lng'] ?? config('canvass.default_lng'));
        $locationLabel = $location['label'] ?? config('canvass.default_label');

        $stores = $this->locator->nearbyForItem($item, $latitude, $longitude);

        $radius = (float) config('canvass.radius_km', 10);

        // True when the locator fell back to the closest stores because none
        // sit inside the configured radius (member is far from the stores).
        $outsideRadius = $stores->isNotEmpty()
            && $stores->first()['distance_km'] > $radius;

        return view('canvass.item', [
            'item' => $item,
            'stores' => $stores,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'locationLabel' => $locationLabel,
            'usedFallback' => $usedFallback,
            'outsideRadius' => $outsideRadius,
            'radius' => $radius,
            'minimum' => (int) config('canvass.min_stores', 3),
            'maximum' => (int) config('canvass.max_stores', 5),
            'canvassRequest' => $canvassRequest,
        ]);
    }

    /**
     * Save the selected stores, generate the PDF snapshot and submit it.
     */
    public function store(StoreCanvassRequest $request): RedirectResponse
    {
        $item = Item::query()->active()->findOrFail($request->integer('item_id'));

        $canvassRequest = $request->filled('canvass_request_id')
            ? CanvassRequest::query()
                ->open()
                ->whereKey($request->integer('canvass_request_id'))
                ->where('item_id', $item->id)
                ->first()
            : null;

        $canvass = $this->canvasses->create(
            member: $request->user(),
            item: $item,
            storeIds: (array) $request->input('store_ids', []),
            latitude: (float) $request->input('latitude'),
            longitude: (float) $request->input('longitude'),
            locationLabel: $request->input('location_label'),
            notes: $request->input('notes'),
            quantity: (float) $request->input('quantity', 1),
            canvassRequest: $canvassRequest,
        );

        return redirect()
            ->route('canvasses.show', $canvass)
            ->with('status', "Canvass {$canvass->reference_no} saved and submitted for approval.");
    }

    /**
     * Canvass history: members see their own, heads see everything.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = trim((string) $request->query('status', ''));
        $term = trim((string) $request->query('q', ''));

        $canvasses = Canvass::query()
            ->with(['user', 'item', 'selections', 'files'])
            ->when(! $user->isHead(), fn (Builder $query) => $query->where('user_id', $user->id))
            ->when(
                $status !== '' && array_key_exists($status, CanvassStatus::options()),
                fn (Builder $query) => $query->where('status', $status),
            )
            ->when($term !== '', function (Builder $query) use ($term) {
                $like = '%'.$term.'%';

                $query->where(function (Builder $query) use ($like) {
                    $query->where('reference_no', 'like', $like)
                        ->orWhereHas('item', fn (Builder $item) => $item->where('name', 'like', $like))
                        ->orWhereHas('user', fn (Builder $member) => $member->where('name', 'like', $like));
                });
            })
            ->latest('submitted_at')
            ->paginate(10)
            ->withQueryString();

        return view('canvasses.index', compact('canvasses', 'status', 'term'));
    }

    public function show(Canvass $canvass): View
    {
        $this->authorize('view', $canvass);

        $canvass->load(['user', 'item', 'request.requester', 'selections.store', 'files', 'approvals.head', 'approver']);

        return view('canvasses.show', ['canvass' => $canvass]);
    }

    /**
     * Print-friendly sheet (browser print / save as PDF).
     */
    public function print(Canvass $canvass): View
    {
        $this->authorize('view', $canvass);

        $canvass->load(['user', 'item', 'request.requester', 'selections.store', 'approver']);

        return view('canvasses.print', ['canvass' => $canvass]);
    }

    /**
     * Stream the saved PDF inside the browser.
     */
    public function preview(Canvass $canvass): StreamedResponse
    {
        $this->authorize('view', $canvass);

        $file = $this->canvasses->ensureFile($canvass);

        return Storage::disk($file->disk)->response(
            $file->path,
            $file->original_name,
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * Download the saved PDF snapshot.
     */
    public function download(Canvass $canvass): StreamedResponse
    {
        $this->authorize('view', $canvass);

        $file = $this->canvasses->ensureFile($canvass);

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }
}

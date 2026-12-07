<?php

namespace App\Http\Controllers;

use App\Enums\CanvassRequestStatus;
use App\Enums\CanvassStatus;
use App\Http\Requests\StoreCanvassRequestRequest;
use App\Models\CanvassRequest;
use App\Models\Item;
use App\Models\StoreItemPrice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CanvassRequestController extends Controller
{
    /**
     * Heads see every request they created; members see the open ones.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = trim((string) $request->query('status', ''));

        if ($status !== '' && ! array_key_exists($status, CanvassRequestStatus::options())) {
            $status = '';
        }

        $requests = CanvassRequest::query()
            ->with(['item', 'requester'])
            ->withCount([
                'canvasses',
                'canvasses as approved_canvasses_count' => fn (Builder $query) => $query
                    ->where('status', CanvassStatus::Approved->value),
            ])
            ->when(! $user->isHead(), fn (Builder $query) => $query->open())
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->orderByRaw('case when status = ? then 0 else 1 end', [CanvassRequestStatus::Open->value])
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        $counts = $user->isHead()
            ? [
                'open' => CanvassRequest::query()->open()->count(),
                'closed' => CanvassRequest::query()->closed()->count(),
            ]
            : [];

        return view('requests.index', compact('requests', 'status', 'counts'));
    }

    public function create(): View
    {
        $selectedItem = old('item_id')
            ? Item::query()->active()->find((int) old('item_id'))
            : null;

        return view('requests.create', compact('selectedItem'));
    }

    /**
     * Item matches with their lowest recorded price for the request combobox.
     */
    public function suggest(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $priceStats = StoreItemPrice::query()
            ->available()
            ->selectRaw('item_id, MIN(price) as lowest_price, COUNT(*) as store_count')
            ->groupBy('item_id');

        $items = Item::query()
            ->active()
            ->search($term)
            ->leftJoinSub($priceStats, 'price_stats', fn ($join) => $join
                ->on('price_stats.item_id', '=', 'items.id'))
            ->select('items.*', 'price_stats.lowest_price', 'price_stats.store_count')
            ->orderByRaw('price_stats.lowest_price IS NULL ASC')
            ->orderBy('price_stats.lowest_price')
            ->orderBy('items.name')
            ->limit(8)
            ->get();

        return response()->json($items->map(fn (Item $item) => [
            'id' => $item->id,
            'name' => $item->name,
            'sku' => $item->sku,
            'unit' => $item->unit,
            'category' => $item->category,
            'lowest_price' => $item->lowest_price === null
                ? null
                : (float) $item->lowest_price,
            'store_count' => (int) $item->store_count,
        ])->values());
    }

    public function store(StoreCanvassRequestRequest $request): RedirectResponse
    {
        $canvassRequest = CanvassRequest::create([
            'item_id' => $request->integer('item_id'),
            'requested_by' => $request->user()->id,
            'min_price' => (float) $request->input('min_price'),
            'quantity' => (float) $request->input('quantity'),
            'notes' => $request->input('notes'),
            'status' => CanvassRequestStatus::Open,
        ]);

        return redirect()
            ->route('requests.show', $canvassRequest)
            ->with('status', "Members can now canvass {$canvassRequest->item->name}.");
    }

    /**
     * Request detail: members can open the store picker, heads see submissions.
     */
    public function show(Request $request, CanvassRequest $canvassRequest): View
    {
        $user = $request->user();

        abort_if(! $user->isHead() && ! $canvassRequest->isOpen(), 404);

        $canvassRequest->load(['item', 'requester']);

        if ($user->isHead()) {
            $canvassRequest->load([
                'canvasses' => fn ($query) => $query
                    ->with(['user', 'selections'])
                    ->latest('submitted_at'),
            ]);
        }

        return view('requests.show', ['canvassRequest' => $canvassRequest]);
    }

    public function close(CanvassRequest $canvassRequest): RedirectResponse
    {
        $canvassRequest->update([
            'status' => CanvassRequestStatus::Closed,
            'closed_at' => now(),
        ]);

        return back()->with('status', "Request for {$canvassRequest->item->name} was closed.");
    }

    public function reopen(CanvassRequest $canvassRequest): RedirectResponse
    {
        $canvassRequest->update([
            'status' => CanvassRequestStatus::Open,
            'closed_at' => null,
        ]);

        return back()->with('status', "Request for {$canvassRequest->item->name} is open again.");
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ItemRequest;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        $items = Item::query()
            ->withCount('prices')
            ->when($term !== '', function (Builder $query) use ($term) {
                $like = '%'.$term.'%';

                $query->where(function (Builder $query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('sku', 'like', $like)
                        ->orWhere('category', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.items.index', compact('items', 'term'));
    }

    public function create(): View
    {
        return view('admin.items.form', [
            'item' => new Item([
                'unit' => 'pc',
                'is_active' => true,
            ]),
        ]);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $item = Item::create($data);

        return redirect()
            ->route('admin.items.index')
            ->with('status', "{$item->name} added to the item catalog.");
    }

    public function edit(Item $item): View
    {
        return view('admin.items.form', ['item' => $item]);
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $item->update($data);

        return redirect()
            ->route('admin.items.index')
            ->with('status', "{$item->name} updated.");
    }

    public function toggle(Item $item): RedirectResponse
    {
        $item->update(['is_active' => ! $item->is_active]);

        return back()->with(
            'status',
            $item->is_active
                ? "{$item->name} is now searchable by members."
                : "{$item->name} has been hidden from members.",
        );
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRequest;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        $stores = Store::query()
            ->withCount('prices')
            ->when($term !== '', function (Builder $query) use ($term) {
                $like = '%'.$term.'%';

                $query->where(function (Builder $query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('address', 'like', $like)
                        ->orWhere('city', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.stores.index', compact('stores', 'term'));
    }

    public function create(): View
    {
        return view('admin.stores.form', [
            'store' => new Store([
                'latitude' => config('canvass.default_lat'),
                'longitude' => config('canvass.default_lng'),
                'is_active' => true,
            ]),
        ]);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $store = Store::create($data);

        return redirect()
            ->route('admin.stores.index')
            ->with('status', "{$store->name} added to the store directory.");
    }

    public function edit(Store $store): View
    {
        return view('admin.stores.form', ['store' => $store]);
    }

    public function update(StoreRequest $request, Store $store): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $store->update($data);

        return redirect()
            ->route('admin.stores.index')
            ->with('status', "{$store->name} updated.");
    }

    public function toggle(Store $store): RedirectResponse
    {
        $store->update(['is_active' => ! $store->is_active]);

        return back()->with(
            'status',
            $store->is_active
                ? "{$store->name} is now included in nearby searches."
                : "{$store->name} has been hidden from nearby searches.",
        );
    }
}

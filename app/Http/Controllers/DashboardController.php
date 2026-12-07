<?php

namespace App\Http\Controllers;

use App\Enums\CanvassRequestStatus;
use App\Enums\CanvassStatus;
use App\Models\Canvass;
use App\Models\CanvassRequest;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // Sample data for the dashboard: active catalog items plus their best
        // available price and how many stores carry them.
        $suggested = Item::query()
            ->active()
            ->withMin(['prices as lowest_price' => fn ($query) => $query->available()], 'price')
            ->withCount(['prices as store_count' => fn ($query) => $query->available()])
            ->orderBy('name')
            ->take(6)
            ->get();

        if ($user->isHead()) {
            $stats = [
                'pending' => Canvass::query()->pending()->count(),
                'approved' => Canvass::query()->where('status', CanvassStatus::Approved->value)->count(),
                'requests' => CanvassRequest::query()->open()->count(),
                'members' => User::query()->members()->count(),
            ];

            $recent = Canvass::query()
                ->with(['user', 'item', 'selections'])
                ->orderByRaw('case when status = ? then 0 else 1 end', [CanvassStatus::Submitted->value])
                ->latest('submitted_at')
                ->take(6)
                ->get();

            $requestItems = CanvassRequest::query()
                ->with('item')
                ->withCount('canvasses')
                ->orderByRaw('case when status = ? then 0 else 1 end', [CanvassRequestStatus::Open->value])
                ->latest('created_at')
                ->take(5)
                ->get();

            return view('dashboard', compact('stats', 'recent', 'suggested', 'requestItems'));
        }

        $stats = [
            'total' => Canvass::query()->ownedBy($user)->count(),
            'pending' => Canvass::query()->ownedBy($user)->pending()->count(),
            'approved' => Canvass::query()->ownedBy($user)->where('status', CanvassStatus::Approved->value)->count(),
            'rejected' => Canvass::query()->ownedBy($user)->where('status', CanvassStatus::Rejected->value)->count(),
        ];

        $recent = Canvass::query()
            ->ownedBy($user)
            ->with(['item', 'selections'])
            ->latest('submitted_at')
            ->take(5)
            ->get();

        $openRequests = CanvassRequest::query()
            ->open()
            ->with(['item', 'requester'])
            ->latest('created_at')
            ->take(4)
            ->get();

        return view('dashboard', compact('stats', 'recent', 'suggested', 'openRequests'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalAction;
use App\Enums\CanvassStatus;
use App\Models\Canvass;
use App\Services\CanvassService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(private readonly CanvassService $canvasses) {}

    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', CanvassStatus::Submitted->value));

        if ($status !== 'all' && ! array_key_exists($status, CanvassStatus::options())) {
            $status = CanvassStatus::Submitted->value;
        }

        $term = trim((string) $request->query('q', ''));

        $canvasses = Canvass::query()
            ->with(['user', 'item', 'selections', 'files'])
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($term !== '', function (Builder $query) use ($term) {
                $like = '%'.$term.'%';

                $query->where(function (Builder $query) use ($like) {
                    $query->where('reference_no', 'like', $like)
                        ->orWhereHas('item', fn (Builder $item) => $item->where('name', 'like', $like))
                        ->orWhereHas('user', fn (Builder $member) => $member->where('name', 'like', $like));
                });
            })
            ->orderByRaw('case when status = ? then 0 else 1 end', [CanvassStatus::Submitted->value])
            ->latest('submitted_at')
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'pending' => Canvass::query()->pending()->count(),
            'approved' => Canvass::query()->where('status', CanvassStatus::Approved->value)->count(),
            'rejected' => Canvass::query()->where('status', CanvassStatus::Rejected->value)->count(),
        ];

        return view('approvals.index', compact('canvasses', 'status', 'term', 'counts'));
    }

    /**
     * Review page with the saved PDF alongside the submitted data.
     */
    public function show(Canvass $canvass): View
    {
        $canvass->load(['user', 'item', 'selections.store', 'files', 'approvals.head', 'approver']);

        return view('approvals.show', ['canvass' => $canvass]);
    }

    public function approve(Request $request, Canvass $canvass): RedirectResponse
    {
        return $this->decide($request, $canvass, ApprovalAction::Approved);
    }

    public function reject(Request $request, Canvass $canvass): RedirectResponse
    {
        return $this->decide($request, $canvass, ApprovalAction::Rejected);
    }

    private function decide(Request $request, Canvass $canvass, ApprovalAction $action): RedirectResponse
    {
        if (! $canvass->isPending()) {
            return redirect()
                ->route('approvals.show', $canvass)
                ->with('error', 'This canvass has already been decided.');
        }

        $this->authorize('approve', $canvass);

        $validated = $request->validate([
            'remarks' => [
                $action === ApprovalAction::Rejected ? 'required' : 'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'remarks.required' => 'Please explain why this canvass is being rejected.',
        ]);

        $this->canvasses->decide($canvass, $request->user(), $action, $validated['remarks'] ?? null);

        return redirect()
            ->route('approvals.index', ['status' => $action->status()->value])
            ->with('status', "Canvass {$canvass->reference_no} was {$action->label()}.");
    }
}

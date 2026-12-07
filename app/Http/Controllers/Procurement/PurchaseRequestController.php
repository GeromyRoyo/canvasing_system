<?php

namespace App\Http\Controllers\Procurement;

use App\Enums\PurchaseRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\StorePurchaseRequestRequest;
use App\Http\Requests\Procurement\UpdatePurchaseRequestRequest;
use App\Models\Budget;
use App\Models\Department;
use App\Models\PurchaseRequest;
use App\Services\Procurement\PurchaseRequestService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function __construct(private readonly PurchaseRequestService $requests) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = trim((string) $request->query('status', ''));

        if ($status !== '' && ! array_key_exists($status, PurchaseRequestStatus::options())) {
            $status = '';
        }

        $requests = PurchaseRequest::query()
            ->with(['department', 'requestor', 'items'])
            ->when(
                ! $user->can(Permissions::PURCHASE_REQUESTS_VIEW_ALL),
                fn ($query) => $query->where('requestor_id', $user->id),
            )
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('procurement.purchase-requests.index', compact('requests', 'status'));
    }

    public function create(): View
    {
        $this->authorize('create', PurchaseRequest::class);

        $departments = Department::query()->active()->orderBy('name')->get();
        $budgets = Budget::query()->active()->orderBy('fiscal_year', 'desc')->get();

        return view('procurement.purchase-requests.create', compact('departments', 'budgets'));
    }

    public function store(StorePurchaseRequestRequest $request): RedirectResponse
    {
        $purchaseRequest = $this->requests->create($request->validated(), $request->user());

        return redirect()
            ->route('purchase-requests.show', $purchaseRequest)
            ->with('status', "Purchase request {$purchaseRequest->number} saved as a draft.");
    }

    public function show(PurchaseRequest $purchase_request): View
    {
        $this->authorize('view', $purchase_request);

        $purchase_request->load(['department', 'requestor', 'budget', 'items', 'approvals.approver']);

        return view('procurement.purchase-requests.show', compact('purchase_request'));
    }

    public function edit(PurchaseRequest $purchase_request): View
    {
        $this->authorize('update', $purchase_request);

        $departments = Department::query()->active()->orderBy('name')->get();
        $budgets = Budget::query()->active()->orderBy('fiscal_year', 'desc')->get();

        return view('procurement.purchase-requests.edit', compact(
            'purchase_request', 'departments', 'budgets',
        ));
    }

    public function update(UpdatePurchaseRequestRequest $request, PurchaseRequest $purchase_request): RedirectResponse
    {
        $this->authorize('update', $purchase_request);

        $this->requests->update($purchase_request, $request->validated());

        return redirect()
            ->route('purchase-requests.show', $purchase_request)
            ->with('status', "Purchase request {$purchase_request->number} updated.");
    }

    public function submit(PurchaseRequest $purchase_request): RedirectResponse
    {
        $this->authorize('submit', $purchase_request);

        $this->requests->submit($purchase_request);

        return redirect()
            ->route('purchase-requests.show', $purchase_request)
            ->with('status', "Purchase request {$purchase_request->number} submitted for approval.");
    }

    public function destroy(PurchaseRequest $purchase_request): RedirectResponse
    {
        $this->authorize('delete', $purchase_request);

        $this->requests->delete($purchase_request);

        return redirect()
            ->route('purchase-requests.index')
            ->with('status', "Purchase request {$purchase_request->number} deleted.");
    }
}

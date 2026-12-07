<?php

namespace App\Http\Controllers\Procurement;

use App\Enums\PurchaseRequestStatus;
use App\Enums\RfqStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\StoreRfqRequest;
use App\Http\Requests\Procurement\UpdateRfqRequest;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Services\Procurement\RfqService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RfqController extends Controller
{
    public function __construct(private readonly RfqService $rfqs) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = trim((string) $request->query('status', ''));

        if (! array_key_exists($status, RfqStatus::options())) {
            $status = '';
        }

        $rfqs = Rfq::query()
            ->with(['purchaseRequest', 'buyer', 'items', 'suppliers.supplier'])
            ->when(
                ! $user->can(Permissions::RFQS_CREATE),
                fn ($query) => $query->whereHas('suppliers.supplier.users', fn ($query) => $query
                    ->whereKey($user->id)),
            )
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('procurement.rfqs.index', compact('rfqs', 'status'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Rfq::class);

        $purchaseRequests = PurchaseRequest::query()
            ->where('status', PurchaseRequestStatus::Approved)
            ->with('department')
            ->orderByDesc('id')
            ->get();

        $suppliers = Supplier::query()
            ->active()
            ->accredited()
            ->orderBy('business_name')
            ->get();

        return view('procurement.rfqs.create', compact(
            'purchaseRequests', 'suppliers',
        ))->with('selectedPr', (int) $request->query('pr', 0));
    }

    public function store(StoreRfqRequest $request): RedirectResponse
    {
        $rfq = $this->rfqs->create($request->validated(), $request->user());

        return redirect()
            ->route('rfqs.show', $rfq)
            ->with('status', "RFQ {$rfq->number} created. Review it before sending.");
    }

    public function show(Rfq $rfq): View
    {
        $this->authorize('view', $rfq);

        $rfq->load([
            'purchaseRequest.department',
            'buyer',
            'items',
            'suppliers.supplier',
            'quotations.supplier',
        ]);

        return view('procurement.rfqs.show', compact('rfq'));
    }

    public function edit(Rfq $rfq): View
    {
        $this->authorize('update', $rfq);

        $suppliers = Supplier::query()
            ->active()
            ->accredited()
            ->orderBy('business_name')
            ->get();
        $selected = $rfq->suppliers->pluck('supplier_id')->all();
        $rfq->load('items');

        return view('procurement.rfqs.edit', compact('rfq', 'suppliers', 'selected'));
    }

    public function update(UpdateRfqRequest $request, Rfq $rfq): RedirectResponse
    {
        $this->authorize('update', $rfq);

        $this->rfqs->update($rfq, $request->validated());

        return redirect()
            ->route('rfqs.show', $rfq)
            ->with('status', "RFQ {$rfq->number} updated.");
    }

    public function send(Rfq $rfq): RedirectResponse
    {
        $this->authorize('send', $rfq);

        $this->rfqs->send($rfq);

        return redirect()
            ->route('rfqs.show', $rfq)
            ->with('status', "RFQ {$rfq->number} sent to invited suppliers.");
    }

    public function close(Rfq $rfq): RedirectResponse
    {
        $this->authorize('view', $rfq);

        $this->rfqs->close($rfq);

        return redirect()
            ->route('rfqs.show', $rfq)
            ->with('status', "RFQ {$rfq->number} closed.");
    }

    public function destroy(Rfq $rfq): RedirectResponse
    {
        $this->authorize('delete', $rfq);

        $this->rfqs->delete($rfq);

        return redirect()
            ->route('rfqs.index')
            ->with('status', "RFQ {$rfq->number} deleted.");
    }

    public function print(Rfq $rfq): View
    {
        $this->authorize('view', $rfq);

        $rfq->load(['purchaseRequest.department', 'items', 'suppliers.supplier']);

        return view('procurement.rfqs.print', compact('rfq'));
    }
}

<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreQuotationRequest;
use App\Http\Requests\Vendor\UpdateQuotationRequest;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Services\Procurement\QuotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class QuotationController extends Controller
{
    public function __construct(private readonly QuotationService $quotations) {}

    public function dashboard(Request $request): View
    {
        $supplier = $request->user()->supplier;

        $rfqs = $supplier
            ? Rfq::query()
                ->whereHas('suppliers', fn ($query) => $query->where('supplier_id', $supplier->id))
                ->with(['purchaseRequest', 'quotations' => fn ($query) => $query
                    ->where('supplier_id', $supplier->id)])
                ->latest()
                ->paginate(12)
                ->withQueryString()
            : new LengthAwarePaginator([], 0, 12);

        return view('vendor.dashboard', compact('supplier', 'rfqs'));
    }

    public function create(Rfq $rfq): View
    {
        $this->authorize('view', $rfq);

        $rfq->load('items');

        return view('vendor.quotations.form', [
            'rfq' => $rfq,
            'quotation' => null,
            'items' => $rfq->items->map(fn ($item) => [
                'rfq_item_id' => $item->id,
                'item_name' => $item->item_name,
                'specifications' => $item->specifications,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'unit_price' => 0,
                'tax_amount' => 0,
                'specs_offered' => null,
                'is_compliant' => true,
            ])->all(),
        ]);
    }

    public function store(StoreQuotationRequest $request, Rfq $rfq): RedirectResponse
    {
        $this->authorize('view', $rfq);

        $quotation = $this->quotations->create(
            $request->validated(),
            $rfq,
            $request->user()->supplier,
            $request->user(),
        );

        return redirect()
            ->route('vendor.quotations.show', $quotation)
            ->with('status', "Quotation {$quotation->number} saved as a draft.");
    }

    public function show(Quotation $quotation): View
    {
        $this->authorize('view', $quotation);

        $quotation->load(['rfq.items', 'items.rfqItem', 'documents']);

        return view('vendor.quotations.show', compact('quotation'));
    }

    public function edit(Quotation $quotation): View
    {
        $this->authorize('update', $quotation);

        $quotation->load('rfq.items', 'items');

        return view('vendor.quotations.form', [
            'rfq' => $quotation->rfq,
            'quotation' => $quotation,
            'items' => $quotation->items->map(fn ($item) => [
                'rfq_item_id' => $item->rfq_item_id,
                'item_name' => $item->rfqItem->item_name,
                'specifications' => $item->rfqItem->specifications,
                'quantity' => $item->quantity,
                'unit' => $item->rfqItem->unit,
                'unit_price' => $item->unit_price,
                'tax_amount' => $item->tax_amount,
                'specs_offered' => $item->specs_offered,
                'is_compliant' => $item->is_compliant,
            ])->all(),
        ]);
    }

    public function update(UpdateQuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('update', $quotation);

        $this->quotations->update($quotation, $request->validated());

        return redirect()
            ->route('vendor.quotations.show', $quotation)
            ->with('status', "Quotation {$quotation->number} updated.");
    }

    public function submit(Quotation $quotation): RedirectResponse
    {
        $this->authorize('submit', $quotation);

        $this->quotations->submit($quotation);

        return redirect()
            ->route('vendor.quotations.show', $quotation)
            ->with('status', "Quotation {$quotation->number} submitted.");
    }
}

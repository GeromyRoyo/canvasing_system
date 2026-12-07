<?php

namespace App\Http\Controllers\Procurement;

use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\StoreQuotationRequest;
use App\Http\Requests\Procurement\UpdateQuotationRequest;
use App\Models\Quotation;
use App\Models\QuotationDocument;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Services\Procurement\QuotationService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuotationController extends Controller
{
    public function __construct(private readonly QuotationService $quotations) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = trim((string) $request->query('status', ''));

        if (! array_key_exists($status, QuotationStatus::options())) {
            $status = '';
        }

        $quotations = Quotation::query()
            ->with(['rfq', 'supplier', 'items'])
            ->when(
                ! $user->can(Permissions::QUOTATIONS_VIEW_ALL),
                fn ($query) => $query->where(function ($query) use ($user) {
                    $query->where('supplier_id', $user->supplier_id)
                        ->orWhere('submitted_by', $user->id);
                }),
            )
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('procurement.quotations.index', compact('quotations', 'status'));
    }

    public function create(Request $request, Rfq $rfq): View
    {
        $this->authorize('create', Quotation::class);

        $rfq->load('items');
        $suppliers = Supplier::query()
            ->whereIn('id', $rfq->suppliers()->pluck('supplier_id'))
            ->orderBy('business_name')
            ->get();

        return view('procurement.quotations.create', compact('rfq', 'suppliers'))
            ->with('selectedSupplier', (int) $request->query('supplier', 0));
    }

    public function store(StoreQuotationRequest $request, Rfq $rfq): RedirectResponse
    {
        $supplier = Supplier::findOrFail($request->integer('supplier_id'));
        $quotation = $this->quotations->create(
            $request->validated(),
            $rfq,
            $supplier,
            $request->user(),
        );

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('status', "Quotation {$quotation->number} encoded as a draft.");
    }

    public function show(Quotation $quotation): View
    {
        $this->authorize('view', $quotation);

        $quotation->load(['rfq.items', 'supplier', 'items.rfqItem', 'documents.uploader']);

        return view('procurement.quotations.show', compact('quotation'));
    }

    public function edit(Quotation $quotation): View
    {
        $this->authorize('update', $quotation);

        $quotation->load(['rfq.items', 'items']);

        return view('procurement.quotations.edit', compact('quotation'));
    }

    public function update(UpdateQuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('update', $quotation);

        $this->quotations->update($quotation, $request->validated());

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('status', "Quotation {$quotation->number} updated.");
    }

    public function submit(Quotation $quotation): RedirectResponse
    {
        $this->authorize('submit', $quotation);

        $this->quotations->submit($quotation);

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('status', "Quotation {$quotation->number} submitted.");
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        $this->authorize('delete', $quotation);
        $rfqId = $quotation->rfq_id;

        $quotation->delete();

        return redirect()
            ->route('rfqs.show', $rfqId)
            ->with('status', 'Quotation removed.');
    }

    public function downloadDocument(QuotationDocument $document): StreamedResponse
    {
        $this->authorize('view', $document->quotation);

        abort_unless(
            Storage::disk(config('canvass.file_disk', 'local'))->exists($document->file_path),
            404,
        );

        return Storage::disk(config('canvass.file_disk', 'local'))
            ->download($document->file_path, $document->original_name);
    }

    public function destroyDocument(QuotationDocument $document): RedirectResponse
    {
        $this->authorize('update', $document->quotation);

        $this->quotations->deleteDocument($document);

        return redirect()
            ->route('quotations.show', $document->quotation_id)
            ->with('status', 'Document removed.');
    }
}

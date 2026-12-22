<?php

namespace App\Http\Controllers;

use App\Enums\CanvassingStatus;
use App\Enums\RfqStatus;
use App\Models\CanvassingRequest;
use App\Models\CanvassingSelection;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\SupplierQuotationItem;
use App\Models\SupplierRfq;
use App\Services\PdfService;
use App\Support\DocumentNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CanvassingRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = CanvassingRequest::with('requester')
            ->withCount('items')
            ->latest();

        if ($user->isEmployee()) {
            $query->where('requested_by', $user->id);
        }

        $status = $request->string('status')->toString();

        if ($request->filled('status') && array_key_exists($status, CanvassingStatus::options())) {
            if ($status === CanvassingStatus::Processed->value) {
                $query->whereIn('status', CanvassingStatus::inProgressValues());
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->trim().'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('reference_no', 'like', $term)
                    ->orWhere('purpose', 'like', $term)
                    ->orWhereHas('requester', fn ($q) => $q->where('name', 'like', $term));
            });
        }

        $requests = $query->paginate(10)->withQueryString();
        $counts = CanvassingRequest::query()
            ->when($user->isEmployee(), fn ($q) => $q->where('requested_by', $user->id))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('canvassing.index', compact('requests', 'counts'));
    }

    /**
     * Employee canvassing workspace: requests sent to suppliers, showing
     * which ones are ready (quotations submitted by all invited suppliers)
     * so the employee can canvass, choose the lowest price per item, and
     * submit selections with an automatically summed selected total.
     */
    public function canvassIndex(Request $request): View
    {
        $rows = CanvassingRequest::query()
            ->forUser($request->user())
            ->whereIn('status', [
                CanvassingStatus::SentToSuppliers,
                CanvassingStatus::AwaitingQuotations,
                CanvassingStatus::QuotationsReceived,
                CanvassingStatus::Completed,
            ])
            ->with(['items', 'rfqs.supplier', 'rfqs.quotation.items', 'selections'])
            ->latest()
            ->get()
            ->map(function (CanvassingRequest $canvassingRequest) {
                $submitted = $canvassingRequest->rfqs
                    ->filter(fn (SupplierRfq $rfq) => $rfq->quotation?->isSubmitted())
                    ->count();

                return [
                    'request' => $canvassingRequest,
                    'submitted' => $submitted,
                    'rfqCount' => $canvassingRequest->rfqs->count(),
                    'ready' => $canvassingRequest->status === CanvassingStatus::QuotationsReceived,
                    'selectedCount' => $canvassingRequest->selections->count(),
                    'selectedTotal' => (float) $canvassingRequest->selections->sum('total_price'),
                ];
            })
            ->sort(function (array $a, array $b) {
                $readyCompare = (int) $b['ready'] <=> (int) $a['ready'];

                if ($readyCompare !== 0) {
                    return $readyCompare;
                }

                return $b['request']->created_at <=> $a['request']->created_at;
            })
            ->values();

        $readyCount = $rows->filter(fn (array $row) => $row['ready'])->count();

        return view('canvassing.canvass', compact('rows', 'readyCount'));
    }

    public function create(): View
    {
        return view('canvassing.create', [
            'catalog' => $this->itemCatalog(),
            'categories' => $this->itemCategories(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRequest($request);

        $canvassingRequest = DB::transaction(function () use ($data, $request) {
            $canvassingRequest = CanvassingRequest::create([
                'reference_no' => DocumentNumber::requestReference(),
                'requested_by' => $request->user()->id,
                'purpose' => $data['purpose'],
                'requesting_budget' => $data['requesting_budget'],
                'status' => CanvassingStatus::Processed,
                'submitted_at' => now(),
            ]);

            foreach ($data['items'] as $item) {
                $canvassingRequest->items()->create([
                    'name' => $item['name'],
                    'category' => $item['category'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'specifications' => $item['specifications'] ?? null,
                ]);
            }

            return $canvassingRequest;
        });

        return redirect()
            ->route('canvassing.show', $canvassingRequest)
            ->with('status', 'Canvassing request generated. The request form and canvassing form are ready.');
    }

    public function show(Request $request, CanvassingRequest $canvassingRequest): View
    {
        $this->ensureView($request, $canvassingRequest);

        $canvassingRequest->load([
            'requester',
            'items.selection.supplier',
            'rfqs.supplier',
            'rfqs.quotation.items',
            'selections.requestItem',
            'selections.supplier',
            'selections.quotationItem',
        ]);

        $canManage = $request->user()->isAdmin() || $canvassingRequest->requested_by === $request->user()->id;

        return view('canvassing.show', compact('canvassingRequest', 'canManage'));
    }

    public function edit(Request $request, CanvassingRequest $canvassingRequest): View
    {
        $this->ensureView($request, $canvassingRequest);
        abort_unless($canvassingRequest->canBeEditedBy($request->user()), 403, 'Only processed requests that have not been sent to suppliers can be edited.');

        $canvassingRequest->load('items');

        $categories = $this->itemCategories();

        $categories = collect($categories)
            ->merge($canvassingRequest->items->pluck('category')->filter())
            ->unique()
            ->sort()
            ->values()
            ->all();

        return view('canvassing.edit', [
            'canvassingRequest' => $canvassingRequest,
            'catalog' => $this->itemCatalog(),
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, CanvassingRequest $canvassingRequest): RedirectResponse
    {
        $this->ensureView($request, $canvassingRequest);
        abort_unless($canvassingRequest->canBeEditedBy($request->user()), 403, 'Only processed requests that have not been sent to suppliers can be edited.');

        $data = $this->validateRequest($request);

        DB::transaction(function () use ($data, $canvassingRequest, $request) {
            $canvassingRequest->update([
                'purpose' => $data['purpose'],
                'requesting_budget' => $data['requesting_budget'],
                'status' => CanvassingStatus::Processed,
                'submitted_at' => $canvassingRequest->submitted_at ?: now(),
            ]);

            $canvassingRequest->items()->delete();

            foreach ($data['items'] as $item) {
                $canvassingRequest->items()->create([
                    'name' => $item['name'],
                    'category' => $item['category'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'specifications' => $item['specifications'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route('canvassing.show', $canvassingRequest)
            ->with('status', 'Canvassing request updated. The generated forms reflect the latest items.');
    }

    public function destroy(Request $request, CanvassingRequest $canvassingRequest): RedirectResponse
    {
        $this->ensureView($request, $canvassingRequest);
        abort_unless($canvassingRequest->canBeEditedBy($request->user()), 403, 'Only processed requests that have not been sent to suppliers can be deleted.');

        $canvassingRequest->delete();

        return redirect()->route('canvassing.index')->with('status', 'Canvassing request deleted.');
    }

    public function letter(Request $request, CanvassingRequest $canvassingRequest): View
    {
        $this->ensureView($request, $canvassingRequest);

        return view('canvassing.letter', $this->letterData($canvassingRequest));
    }

    public function letterPdf(Request $request, CanvassingRequest $canvassingRequest, PdfService $pdf): \Illuminate\Http\Response
    {
        $this->ensureView($request, $canvassingRequest);

        return $pdf->download(
            'pdf.request-letter',
            $this->letterData($canvassingRequest),
            'request-letter-'.$canvassingRequest->reference_no.'.pdf',
        );
    }

    public function canvassingSheet(Request $request, CanvassingRequest $canvassingRequest): View
    {
        $this->ensureView($request, $canvassingRequest);

        $canvassingRequest->load(['requester', 'items']);

        return view('canvassing.sheet', compact('canvassingRequest'));
    }

    public function canvassingSheetPdf(Request $request, CanvassingRequest $canvassingRequest, PdfService $pdf): \Illuminate\Http\Response
    {
        $this->ensureView($request, $canvassingRequest);

        $canvassingRequest->load(['requester', 'items']);

        return $pdf->download(
            'pdf.canvassing-sheet',
            ['canvassingRequest' => $canvassingRequest],
            'canvassing-sheet-'.$canvassingRequest->reference_no.'.pdf',
            'A4',
            'landscape',
        );
    }

    public function selectSuppliers(Request $request, CanvassingRequest $canvassingRequest): View|RedirectResponse
    {
        $this->ensureManage($request, $canvassingRequest);

        if (! $canvassingRequest->canSelectSuppliers()) {
            return redirect()->route('canvassing.show', $canvassingRequest)
                ->withErrors(['suppliers' => 'Suppliers cannot be changed after quotations have been started or submitted.']);
        }

        $canvassingRequest->load(['items', 'rfqs']);
        $suppliers = Supplier::active()
            ->with(['products' => fn ($query) => $query->where('is_active', true)->select('id', 'supplier_id', 'category', 'is_active')])
            ->withCount('products')
            ->get()
            ->sortBy([
                fn (Supplier $supplier) => $supplier->isAlignedWithRequest($canvassingRequest) ? 0 : 1,
                fn (Supplier $supplier) => -1 * $supplier->matchedItemsFor($canvassingRequest)->count(),
                fn (Supplier $supplier) => $supplier->name,
            ])
            ->values();
        $alignedSuppliersCount = $suppliers->filter(fn (Supplier $supplier) => $supplier->isAlignedWithRequest($canvassingRequest))->count();
        $required = (int) config('canvass.required_suppliers', 3);

        return view('canvassing.suppliers', compact('canvassingRequest', 'suppliers', 'alignedSuppliersCount', 'required'));
    }

    public function sendToSuppliers(Request $request, CanvassingRequest $canvassingRequest): RedirectResponse
    {
        $this->ensureManage($request, $canvassingRequest);
        abort_unless($canvassingRequest->canSelectSuppliers(), 422, 'Suppliers cannot be changed after quotations have been started or submitted.');

        $data = $request->validate([
            'supplier_ids' => ['required', 'array', 'size:3'],
            'supplier_ids.*' => ['required', 'integer', 'distinct', 'exists:suppliers,id'],
            'deadline' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'supplier_ids.size' => 'Select exactly three active suppliers.',
        ]);

        $canvassingRequest->load('items');

        $suppliers = Supplier::whereIn('id', $data['supplier_ids'])
            ->where('status', 'active')
            ->with(['products' => fn ($query) => $query->where('is_active', true)->select('id', 'supplier_id', 'category', 'is_active')])
            ->get();

        if ($suppliers->count() !== 3) {
            throw ValidationException::withMessages([
                'supplier_ids' => 'All three selected suppliers must be active.',
            ]);
        }

        $unaligned = $suppliers
            ->reject(fn (Supplier $supplier) => $supplier->isAlignedWithRequest($canvassingRequest))
            ->pluck('name');

        if ($unaligned->isNotEmpty()) {
            throw ValidationException::withMessages([
                'supplier_ids' => 'Each selected supplier must be aligned with the item categories in this request: '.$unaligned->implode(', ').'.',
            ]);
        }

        $uncoveredItems = $canvassingRequest->items
            ->filter(function ($item) use ($suppliers) {
                return $suppliers->every(fn (Supplier $supplier) => ! $supplier->supportsCategory((string) $item->category));
            })
            ->map(fn ($item) => $item->name.' ('.$item->category.')');

        if ($uncoveredItems->isNotEmpty()) {
            throw ValidationException::withMessages([
                'supplier_ids' => 'The selected suppliers do not cover all items to canvass: '.$uncoveredItems->implode(', ').'.',
            ]);
        }

        DB::transaction(function () use ($canvassingRequest, $suppliers, $data) {
            $locked = CanvassingRequest::lockForUpdate()->findOrFail($canvassingRequest->id);
            abort_unless($locked->canSelectSuppliers(), 422);

            $locked->rfqs()->delete();

            foreach ($suppliers as $supplier) {
                SupplierRfq::create([
                    'canvassing_request_id' => $locked->id,
                    'supplier_id' => $supplier->id,
                    'rfq_no' => DocumentNumber::rfq($locked, $supplier),
                    'sent_at' => now(),
                    'deadline' => $data['deadline'],
                    'status' => RfqStatus::Sent,
                ]);
            }

            $locked->update([
                'status' => CanvassingStatus::SentToSuppliers,
                'sent_at' => now(),
                'quotation_deadline' => $data['deadline'],
            ]);
        });

        return redirect()->route('canvassing.show', $canvassingRequest)
            ->with('status', 'Request sent to three suppliers. RFQ letters are ready to print.');
    }

    public function rfqPrint(Request $request, CanvassingRequest $canvassingRequest, SupplierRfq $rfq): View
    {
        $this->ensureView($request, $canvassingRequest);
        $this->ensureRfqBelongs($canvassingRequest, $rfq);

        $rfq->load('supplier', 'request.requester', 'request.items');

        return view('canvassing.rfq-letter', compact('rfq'));
    }

    public function rfqPdf(Request $request, CanvassingRequest $canvassingRequest, SupplierRfq $rfq, PdfService $pdf): \Illuminate\Http\Response
    {
        $this->ensureView($request, $canvassingRequest);
        $this->ensureRfqBelongs($canvassingRequest, $rfq);

        $rfq->load('supplier', 'request.requester', 'request.items');

        return $pdf->download(
            'pdf.rfq',
            ['rfq' => $rfq],
            'rfq-'.$rfq->rfq_no.'.pdf',
        );
    }

    public function comparison(Request $request, CanvassingRequest $canvassingRequest): View|RedirectResponse
    {
        $this->ensureView($request, $canvassingRequest);

        if (! in_array($canvassingRequest->status, [
            CanvassingStatus::SentToSuppliers,
            CanvassingStatus::AwaitingQuotations,
            CanvassingStatus::QuotationsReceived,
            CanvassingStatus::Completed,
        ], true)) {
            return redirect()->route('canvassing.show', $canvassingRequest)
                ->withErrors(['comparison' => 'Quotations are not yet available for comparison.']);
        }

        $canvassingRequest->load(['items.selection', 'rfqs.supplier', 'rfqs.quotation.items']);

        $rfqs = $canvassingRequest->rfqs
            ->sortBy(fn (SupplierRfq $rfq) => $rfq->supplier->name)
            ->values();

        $comparison = [];
        foreach ($canvassingRequest->items as $item) {
            $columns = [];
            $lowest = null;
            $highest = null;

            foreach ($rfqs as $rfq) {
                $quoteItem = $rfq->quotation?->items->firstWhere('canvassing_request_item_id', $item->id);
                $available = $quoteItem ? $quoteItem->isAvailable() : false;

                if ($available) {
                    $price = (float) $quoteItem->unit_price;
                    $lowest = $lowest === null ? $price : min($lowest, $price);
                    $highest = $highest === null ? $price : max($highest, $price);
                }

                $columns[] = [
                    'rfq' => $rfq,
                    'item' => $quoteItem,
                    'available' => $available,
                ];
            }

            $comparison[] = [
                'request_item' => $item,
                'columns' => $columns,
                'lowest' => $lowest,
                'highest' => $highest,
                'selection' => $item->selection,
            ];
        }

        $selections = $canvassingRequest->selections->keyBy('canvassing_request_item_id');
        $canSelect = $canvassingRequest->status === CanvassingStatus::QuotationsReceived;

        return view('canvassing.comparison', compact('canvassingRequest', 'rfqs', 'comparison', 'selections', 'canSelect'));
    }

    public function saveSelections(Request $request, CanvassingRequest $canvassingRequest): RedirectResponse
    {
        $this->ensureManage($request, $canvassingRequest);
        abort_unless(
            $canvassingRequest->status === CanvassingStatus::QuotationsReceived,
            403,
            'Supplier selections can only be saved after quotations are received.',
        );

        $validated = $request->validate([
            'selections' => ['required', 'array'],
            'selections.*.quotation_item_id' => ['required', 'integer'],
            'selections.*.reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $canvassingRequest->load(['items', 'rfqs.quotation.items']);

        $allQuoteItems = $canvassingRequest->rfqs
            ->flatMap(fn (SupplierRfq $rfq) => $rfq->quotation?->items ?? collect())
            ->keyBy('id');

        $rows = [];

        foreach ($canvassingRequest->items as $item) {
            $entry = $validated['selections'][$item->id] ?? null;

            if (! $entry || empty($entry['quotation_item_id'])) {
                throw ValidationException::withMessages([
                    'selections.'.$item->id.'.quotation_item_id' => 'Choose a supplier for '.$item->name.'.',
                ]);
            }

            $quoteItem = $allQuoteItems->get((int) $entry['quotation_item_id']);

            if (! $quoteItem || (int) $quoteItem->canvassing_request_item_id !== (int) $item->id) {
                throw ValidationException::withMessages([
                    'selections.'.$item->id.'.quotation_item_id' => 'The selected quotation line does not match this item.',
                ]);
            }

            if ((int) $quoteItem->quotation->rfq->canvassing_request_id !== (int) $canvassingRequest->id) {
                throw ValidationException::withMessages([
                    'selections.'.$item->id.'.quotation_item_id' => 'The selected quotation does not belong to this request.',
                ]);
            }

            if (! $quoteItem->isAvailable()) {
                throw ValidationException::withMessages([
                    'selections.'.$item->id.'.quotation_item_id' => 'The selected supplier cannot fully supply this item.',
                ]);
            }

            $availablePrices = $allQuoteItems
                ->filter(fn (SupplierQuotationItem $qi) => (int) $qi->canvassing_request_item_id === (int) $item->id && $qi->isAvailable())
                ->pluck('unit_price')
                ->map(fn ($price) => (float) $price);

            $lowest = $availablePrices->min();
            $isLowest = $lowest !== null && abs((float) $quoteItem->unit_price - (float) $lowest) < 0.005;
            $reason = trim((string) ($entry['reason'] ?? ''));

            if (! $isLowest && $reason === '') {
                throw ValidationException::withMessages([
                    'selections.'.$item->id.'.reason' => 'Provide a reason for not choosing the lowest comparable price for '.$item->name.'.',
                ]);
            }

            $rows[] = [
                'canvassing_request_id' => $canvassingRequest->id,
                'canvassing_request_item_id' => $item->id,
                'supplier_id' => $quoteItem->quotation->supplier_id,
                'supplier_quotation_item_id' => $quoteItem->id,
                'unit_price' => $quoteItem->unit_price,
                'total_price' => round((float) $quoteItem->unit_price * (float) $item->quantity, 2),
                'is_lowest' => $isLowest,
                'selection_reason' => $reason ?: null,
                'selected_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::transaction(function () use ($canvassingRequest, $rows) {
            CanvassingSelection::where('canvassing_request_id', $canvassingRequest->id)->delete();

            foreach ($rows as $row) {
                CanvassingSelection::create($row);
            }

            $canvassingRequest->update([
                'report_no' => $canvassingRequest->report_no ?: DocumentNumber::report($canvassingRequest),
                'report_generated_at' => now(),
                'report_submitted_at' => null,
            ]);
        });

        return redirect()->route('canvassing.report', $canvassingRequest)
            ->with('status', 'Selections submitted. The canvassing form and final report have been generated with the selected item list and requesting budget.');
    }

    public function report(Request $request, CanvassingRequest $canvassingRequest): View|RedirectResponse
    {
        $this->ensureView($request, $canvassingRequest);

        if (! $canvassingRequest->selections()->exists()) {
            return redirect()->route('canvassing.comparison', $canvassingRequest)
                ->withErrors(['report' => 'Select a supplier for every item before generating the report.']);
        }

        $canvassingRequest->load([
            'requester',
            'items.selection.supplier',
            'items.selection.quotationItem',
            'rfqs.supplier',
            'rfqs.quotation.items',
            'selections.requestItem',
            'selections.supplier',
            'selections.quotationItem',
        ]);

        $canSubmit = $canvassingRequest->status === CanvassingStatus::QuotationsReceived;

        return view('canvassing.report', compact('canvassingRequest', 'canSubmit'));
    }

    public function reportPdf(Request $request, CanvassingRequest $canvassingRequest, PdfService $pdf): \Illuminate\Http\Response
    {
        $this->ensureView($request, $canvassingRequest);
        abort_unless($canvassingRequest->selections()->exists(), 404);

        $canvassingRequest->load([
            'requester',
            'items.selection.supplier',
            'items.selection.quotationItem',
            'rfqs.supplier',
            'rfqs.quotation.items',
            'selections.requestItem',
            'selections.supplier',
            'selections.quotationItem',
        ]);

        return $pdf->download(
            'pdf.report',
            [
                'canvassingRequest' => $canvassingRequest,
                'suppliers' => $canvassingRequest->rfqs->pluck('supplier'),
            ],
            'canvassing-report-'.$canvassingRequest->reference_no.'.pdf',
            'A4',
            'landscape',
        );
    }

    public function reportShowPdf(Request $request, CanvassingRequest $canvassingRequest, PdfService $pdf): \Illuminate\Http\Response
    {
        $this->ensureView($request, $canvassingRequest);
        abort_unless($canvassingRequest->selections()->exists(), 404);

        $canvassingRequest->load([
            'requester',
            'items.selection.supplier',
            'items.selection.quotationItem',
            'rfqs.supplier',
            'rfqs.quotation.items',
            'selections.requestItem',
            'selections.supplier',
            'selections.quotationItem',
        ]);

        return $pdf->stream(
            'pdf.report',
            [
                'canvassingRequest' => $canvassingRequest,
                'suppliers' => $canvassingRequest->rfqs->pluck('supplier'),
            ],
            'canvassing-report-'.$canvassingRequest->reference_no.'.pdf',
            'A4',
            'landscape',
        );
    }

    public function submitReport(Request $request, CanvassingRequest $canvassingRequest): RedirectResponse
    {
        $this->ensureManage($request, $canvassingRequest);
        abort_unless($canvassingRequest->status === CanvassingStatus::QuotationsReceived, 403);
        abort_unless($canvassingRequest->allItemsSelected(), 422, 'Every item must have a selected supplier.');

        $canvassingRequest->update([
            'status' => CanvassingStatus::Completed,
            'report_no' => $canvassingRequest->report_no ?: DocumentNumber::report($canvassingRequest),
            'report_generated_at' => $canvassingRequest->report_generated_at ?: now(),
            'report_submitted_at' => now(),
        ]);

        return redirect()->route('canvassing.show', $canvassingRequest)
            ->with('status', 'Canvassing report completed.');
    }

    /**
     * Distinct active supplier products used for item-name suggestions,
     * expanded with the configured variants for each catalog item.
     * The product entry supplies the category and unit for its variants.
     */
    private function itemCatalog(): array
    {
        $products = SupplierProduct::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['name', 'category', 'unit'])
            ->unique(fn (SupplierProduct $product) => mb_strtolower($product->name))
            ->values();

        $variants = config('item_variants', []);
        $catalog = [];

        foreach ($products as $product) {
            $catalog[mb_strtolower($product->name)] = [
                'name' => $product->name,
                'category' => $product->category,
                'unit' => $product->unit,
            ];
        }

        foreach ($products as $product) {
            foreach ($variants[$product->name] ?? [] as $variantName) {
                $catalog[mb_strtolower($variantName)] ??= [
                    'name' => $variantName,
                    'category' => $product->category,
                    'unit' => $product->unit,
                ];
            }
        }

        ksort($catalog);

        return array_values($catalog);
    }

    /**
     * Categories that can be chosen from the category dropdown.
     */
    private function itemCategories(): array
    {
        return SupplierProduct::query()
            ->where('is_active', true)
            ->whereNotNull('category')
            ->where('category', '<>', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->all();
    }

    private function validateRequest(Request $request): array
    {
        return $request->validate([
            'purpose' => ['required', 'string', 'max:2000'],
            'requesting_budget' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'items' => ['required', 'array', 'min:1', 'max:40'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.category' => ['required', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'items.*.unit' => ['required', 'string', 'max:40'],
            'items.*.specifications' => ['nullable', 'string', 'max:2000'],
            'action' => ['nullable', 'in:generate'],
        ], [
            'items.required' => 'Add at least one item to canvass.',
            'items.*.name.required' => 'Every item needs a name.',
            'items.*.category.required' => 'Choose a category for every item.',
            'items.*.quantity.min' => 'Quantity must be greater than zero.',
            'requesting_budget.required' => 'Enter the budget requested for this canvassing.',
            'requesting_budget.min' => 'The requesting budget must be greater than zero.',
        ]);
    }

    private function ensureView(Request $request, CanvassingRequest $canvassingRequest): void
    {
        abort_unless($canvassingRequest->canBeViewedBy($request->user()), 403);
    }

    private function ensureManage(Request $request, CanvassingRequest $canvassingRequest): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || (int) $canvassingRequest->requested_by === (int) $user->id, 403);
    }

    private function ensureRfqBelongs(CanvassingRequest $canvassingRequest, SupplierRfq $rfq): void
    {
        abort_unless((int) $rfq->canvassing_request_id === (int) $canvassingRequest->id, 404);
    }

    private function letterData(CanvassingRequest $canvassingRequest): array
    {
        $canvassingRequest->load(['requester', 'items']);

        return [
            'canvassingRequest' => $canvassingRequest,
            'orgName' => config('canvass.org_name'),
            'orgAddress' => config('canvass.org_address'),
        ];
    }
}

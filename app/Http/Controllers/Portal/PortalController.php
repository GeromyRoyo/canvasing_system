<?php

namespace App\Http\Controllers\Portal;

use App\Enums\CanvassingStatus;
use App\Enums\QuotationStatus;
use App\Enums\RfqStatus;
use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\SupplierQuotation;
use App\Models\SupplierQuotationItem;
use App\Models\SupplierRfq;
use App\Support\DocumentNumber;
use App\Support\ItemSimilarity;
use App\Support\ProductModelName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $supplier = $this->supplierFor($request);

        $rfqs = $supplier->rfqs()
            ->with(['request.items', 'quotation'])
            ->whereNotNull('sent_at')
            ->latest()
            ->paginate(10);

        $all = $supplier->rfqs()->with('quotation')->whereNotNull('sent_at')->get();

        $awaiting = $all->filter(fn (SupplierRfq $rfq) => ! $rfq->quotation || ! $rfq->quotation->isSubmitted())->count();
        $submitted = $all->filter(fn (SupplierRfq $rfq) => $rfq->quotation?->isSubmitted())->count();
        $dueSoon = $all->filter(fn (SupplierRfq $rfq) => ! $rfq->isOverdue()
            && $rfq->deadline->copy()->endOfDay()->lte(now()->addDays(2)))->count();

        $stats = [
            ['label' => 'Assigned RFQs', 'value' => $all->count(), 'foot' => 'Requests sent to your store'],
            ['label' => 'Awaiting Quotation', 'value' => $awaiting, 'foot' => 'Still open for submission'],
            ['label' => 'Submitted', 'value' => $submitted, 'foot' => 'Quotations received by the organization'],
            ['label' => 'Due Soon', 'value' => $dueSoon, 'foot' => 'Deadline within two days'],
        ];

        return view('portal.dashboard', compact('supplier', 'rfqs', 'stats'));
    }

    public function items(Request $request): View
    {
        $supplier = $this->supplierFor($request);

        $allProducts = $supplier->products()
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $allCategories = SupplierProduct::query()
            ->whereNotNull('category')
            ->where('category', '<>', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $selectedCategory = $request->string('category')->toString();
        $searchTerm = $request->string('q')->trim()->toString();

        $filteredProducts = $allProducts
            ->when($selectedCategory !== '', function ($collection) use ($selectedCategory) {
                return $collection->filter(fn (SupplierProduct $p) => ($p->category ?: 'Uncategorized') === $selectedCategory);
            })
            ->when($searchTerm !== '', function ($collection) use ($searchTerm) {
                $needle = mb_strtolower($searchTerm);
                return $collection->filter(function (SupplierProduct $p) use ($needle) {
                    return str_contains(mb_strtolower((string) $p->name), $needle)
                        || str_contains(mb_strtolower((string) $p->category), $needle)
                        || str_contains(mb_strtolower((string) $p->brand), $needle)
                        || str_contains(mb_strtolower((string) $p->model), $needle)
                        || str_contains(mb_strtolower((string) $p->specifications), $needle);
                });
            })
            ->values();

        $groupedByCategory = $filteredProducts->groupBy(fn (SupplierProduct $p) => $p->category ?: 'Uncategorized');
        $categoryCounts = $allProducts
            ->groupBy(fn (SupplierProduct $p) => $p->category ?: 'Uncategorized')
            ->map(fn ($group) => $group->count());

        return view('portal.items', [
            'supplier' => $supplier,
            'allProducts' => $allProducts,
            'filteredProducts' => $filteredProducts,
            'groupedByCategory' => $groupedByCategory,
            'categoryCounts' => $categoryCounts,
            'allCategories' => $allCategories,
            'selectedCategory' => $selectedCategory,
            'searchTerm' => $searchTerm,
        ]);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $supplier = $this->supplierFor($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:150'],
            'model' => ['nullable', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:40'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'stock_quantity' => ['required', 'integer', 'min:1', 'max:9999999'],
            'specifications' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $existing = $supplier->products()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['name']))])
            ->first();

        if ($existing) {
            $existing->update([
                'category' => $data['category'] ?: $existing->category,
                'brand' => $data['brand'] ?? $existing->brand,
                'model' => $data['model'] ?? $existing->model,
                'unit' => $data['unit'] ?: $existing->unit,
                'unit_price' => $data['unit_price'],
                'stock_quantity' => (int) $existing->stock_quantity + (int) $data['stock_quantity'],
                'specifications' => ($data['specifications'] ?? null) ?: $existing->specifications,
                'description' => ($data['description'] ?? null) ?: $existing->description,
                'is_active' => true,
            ]);
            $supplier->ensureCategoryListed($existing->category);

            return redirect()->route('portal.items.index', ['category' => $existing->category])
                ->with('status', 'Resupplied '.$existing->name.' (+'.$data['stock_quantity'].' '.$existing->unit.'). New stock: '.$existing->stock_quantity.' '.$existing->unit.'.');
        }

        $product = $supplier->products()->create([
            'name' => trim($data['name']),
            'category' => trim($data['category']),
            'brand' => $data['brand'] ?? null,
            'model' => ! empty($data['model'] ?? null)
                ? $data['model']
                : ProductModelName::generate(trim($data['name']), trim($data['category']), $data['brand'] ?? null, $data['specifications'] ?? null),
            'unit' => trim($data['unit']),
            'unit_price' => $data['unit_price'],
            'stock_quantity' => $data['stock_quantity'],
            'specifications' => $data['specifications'] ?? null,
            'description' => ($data['description'] ?? null) ?: (trim($data['name']).' supplied by '.$supplier->name),
            'is_active' => true,
        ]);
        $supplier->ensureCategoryListed($product->category);

        return redirect()->route('portal.items.index', ['category' => $product->category])
            ->with('status', 'Added new supply item "'.$product->name.'" under '.$product->category.'.');
    }

    public function resupplyItem(Request $request, SupplierProduct $product): RedirectResponse
    {
        $supplier = $this->supplierFor($request);
        abort_unless((int) $product->supplier_id === (int) $supplier->id, 403);

        $data = $request->validate([
            'add_quantity' => ['required', 'integer', 'min:1', 'max:9999999'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $updates = [
            'stock_quantity' => (int) $product->stock_quantity + (int) $data['add_quantity'],
            'is_active' => true,
        ];

        if ($request->filled('unit_price')) {
            $updates['unit_price'] = $data['unit_price'];
        }

        $product->update($updates);

        return back()->with('status', 'Resupplied '.$product->name.' (+'.$data['add_quantity'].' '.$product->unit.'). New stock: '.$product->stock_quantity.' '.$product->unit.'.');
    }

    public function showRfq(Request $request, SupplierRfq $rfq): View
    {
        $supplier = $this->supplierFor($request);

        $rfq = $supplier->rfqs()
            ->with(['request.requester', 'request.items', 'quotation.items'])
            ->whereNotNull('sent_at')
            ->findOrFail($rfq->id);

        return view('portal.rfq', compact('supplier', 'rfq'));
    }

    public function quoteForm(Request $request, SupplierRfq $rfq): View|RedirectResponse
    {
        $supplier = $this->supplierFor($request);

        $rfq = $supplier->rfqs()
            ->with(['request.items', 'quotation.items'])
            ->whereNotNull('sent_at')
            ->findOrFail($rfq->id);

        if ($rfq->isOverdue()) {
            return redirect()->route('portal.rfq.show', $rfq)
                ->withErrors(['deadline' => 'The quotation deadline has passed. Quotations can no longer be changed.']);
        }

        $quotation = $rfq->quotation;
        $quoted = $quotation?->items->keyBy('canvassing_request_item_id') ?? collect();
        $products = $supplier->products()->where('is_active', true)->orderBy('name')->get();

        $similarProductsByItem = [];
        foreach ($rfq->request->items as $item) {
            $similarProductsByItem[$item->id] = ItemSimilarity::similarProducts($item, $products);
        }

        return view('portal.quote-form', compact('supplier', 'rfq', 'quotation', 'quoted', 'products', 'similarProductsByItem'));
    }

    public function saveQuote(Request $request, SupplierRfq $rfq): RedirectResponse
    {
        $supplier = $this->supplierFor($request);

        $rfq = $supplier->rfqs()->with('request.items')->whereNotNull('sent_at')->findOrFail($rfq->id);

        if ($rfq->isOverdue()) {
            return redirect()->route('portal.rfq.show', $rfq)
                ->withErrors(['deadline' => 'The quotation deadline has passed.']);
        }

        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.supplier_product_id' => ['nullable', 'integer', 'exists:supplier_products,id'],
            'items.*.not_available' => ['nullable', 'boolean'],
            'items.*.is_alternative' => ['nullable', 'boolean'],
            'items.*.product_name' => ['nullable', 'string', 'max:255'],
            'items.*.category' => ['nullable', 'string', 'max:150'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
            'items.*.brand' => ['nullable', 'string', 'max:150'],
            'items.*.model' => ['nullable', 'string', 'max:150'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'items.*.delivery_time' => ['nullable', 'string', 'max:120'],
            'items.*.specifications' => ['nullable', 'string', 'max:2000'],
            'items.*.remarks' => ['nullable', 'string', 'max:2000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpeg,png,jpg', 'max:'.config('canvass.max_quotation_document_kb', 5120)],
            'action' => ['required', 'in:save,submit'],
        ], [
            'items.*.supplier_product_id.required' => 'Choose a similar item from your inventory, or tick "cannot supply this item".',
        ]);

        foreach ($rfq->request->items as $item) {
            if (! isset($data['items'][$item->id])) {
                throw ValidationException::withMessages([
                    'items.'.$item->id.'.supplier_product_id' => 'Complete the quotation for '.$item->name.'.',
                ]);
            }
        }

        // Every offered item must be one of the supplier's own active inventory
        // items that is similar to the requested canvassing item. Manual or
        // unrelated ("no other else") items are rejected. A line may instead
        // be marked not available when the supplier has no similar item.
        $resolvedProducts = [];

        foreach ($rfq->request->items as $item) {
            $row = $data['items'][$item->id];

            if (! empty($row['not_available'])) {
                $resolvedProducts[$item->id] = null;
                continue;
            }

            $productId = $row['supplier_product_id'] ?? null;

            if (! $productId) {
                throw ValidationException::withMessages([
                    'items.'.$item->id.'.supplier_product_id' => 'Choose a similar item from your inventory for '.$item->name.', or tick "We cannot supply this item".',
                ]);
            }

            $product = $supplier->products()
                ->whereKey($productId)
                ->where('is_active', true)
                ->first();

            if (! $product) {
                throw ValidationException::withMessages([
                    'items.'.$item->id.'.supplier_product_id' => 'Select a product from your own active inventory.',
                ]);
            }

            if (! ItemSimilarity::isSimilar($item, $product)) {
                throw ValidationException::withMessages([
                    'items.'.$item->id.'.supplier_product_id' => '"'.$product->name.'" is not similar to the requested item "'.$item->name.'". Only items similar to the requested item can be offered — no other items.',
                ]);
            }

            $resolvedProducts[$item->id] = $product;
        }

        DB::transaction(function () use ($request, $rfq, $supplier, $data, $resolvedProducts) {
            $quotation = SupplierQuotation::firstOrNew(['supplier_rfq_id' => $rfq->id]);

            if (! $quotation->exists) {
                $quotation->supplier_id = $supplier->id;
                $quotation->quotation_no = DocumentNumber::quotation($rfq);
                $quotation->status = QuotationStatus::Draft;
            }

            $quotation->remarks = $data['remarks'] ?? null;

            if ($request->hasFile('document')) {
                if ($quotation->document_path) {
                    Storage::disk('local')->delete($quotation->document_path);
                }

                $file = $request->file('document');
                $quotation->document_path = $file->store('quotations', 'local');
                $quotation->document_original_name = $file->getClientOriginalName();
            }

            $quotation->save();

            $total = 0.0;
            $keptItemIds = [];

            foreach ($rfq->request->items as $item) {
                $row = $data['items'][$item->id];
                $product = $resolvedProducts[$item->id] ?? null;

                if ($product) {
                    // Brand, model, category, and specifications always come
                    // from the supplier's own inventory record.
                    $unitPrice = round((float) $product->unit_price, 2);
                    $available = (float) $product->stock_quantity;
                    $lineTotal = round($unitPrice * (float) $item->quantity, 2);
                    $total += $lineTotal;

                    SupplierQuotationItem::updateOrCreate(
                        [
                            'supplier_quotation_id' => $quotation->id,
                            'canvassing_request_item_id' => $item->id,
                        ],
                        [
                            'supplier_product_id' => $product->id,
                            'is_alternative' => ItemSimilarity::normalize($product->name) !== ItemSimilarity::normalize($item->name),
                            'product_name' => $product->name,
                            'category' => $product->category,
                            'description' => $product->description,
                            'brand' => $product->brand,
                            'model' => $product->model,
                            'unit_price' => $unitPrice,
                            'available_quantity' => $available,
                            'delivery_time' => null,
                            'specifications' => $product->specifications,
                            'remarks' => $row['remarks'] ?? null,
                            'total_price' => $lineTotal,
                        ],
                    );
                } else {
                    // Supplier has no similar item for this request line.
                    SupplierQuotationItem::updateOrCreate(
                        [
                            'supplier_quotation_id' => $quotation->id,
                            'canvassing_request_item_id' => $item->id,
                        ],
                        [
                            'supplier_product_id' => null,
                            'is_alternative' => false,
                            'product_name' => $item->name,
                            'category' => $item->category,
                            'description' => null,
                            'brand' => null,
                            'model' => null,
                            'unit_price' => 0,
                            'available_quantity' => 0,
                            'delivery_time' => null,
                            'specifications' => $item->specifications,
                            'remarks' => $row['remarks'] ?? null,
                            'total_price' => 0,
                        ],
                    );
                }

                $keptItemIds[] = $item->id;
            }

            SupplierQuotationItem::where('supplier_quotation_id', $quotation->id)
                ->whereNotIn('canvassing_request_item_id', $keptItemIds)
                ->delete();

            $submit = $data['action'] === 'submit';

            $quotation->total_amount = round($total, 2);
            $quotation->status = $submit
                ? QuotationStatus::Submitted
                : ($quotation->isSubmitted() ? QuotationStatus::Submitted : QuotationStatus::Draft);

            if ($submit) {
                $quotation->submitted_at = now();
            }

            $quotation->save();

            if ($submit) {
                $rfq->update(['status' => RfqStatus::Responded]);
            }

            $this->refreshRequestStatus($rfq);
        });

        return redirect()->route('portal.rfq.show', $rfq)
            ->with('status', $data['action'] === 'submit'
                ? 'Quotation submitted. The organization can now compare your prices.'
                : 'Quotation draft saved.');
    }

    public function downloadDocument(Request $request, SupplierQuotation $quotation): StreamedResponse
    {
        $user = $request->user();

        if ($user->isSupplier()) {
            abort_unless((int) $quotation->supplier_id === (int) $user->supplier_id, 403);
        } else {
            abort_unless($user->isInternal(), 403);
            abort_unless($quotation->rfq->request->canBeViewedBy($user), 403);
        }

        abort_unless($quotation->document_path && Storage::disk('local')->exists($quotation->document_path), 404);

        return Storage::disk('local')->download(
            $quotation->document_path,
            $quotation->document_original_name ?: basename($quotation->document_path),
        );
    }

    private function supplierFor(Request $request): Supplier
    {
        $supplier = $request->user()->supplier;

        abort_unless($supplier, 403, 'No supplier store is linked to this account.');

        return $supplier;
    }

    private function refreshRequestStatus(SupplierRfq $rfq): void
    {
        $canvassingRequest = $rfq->request->fresh(['rfqs.quotation']);

        if ($canvassingRequest->status === CanvassingStatus::Completed) {
            return;
        }

        $sent = $canvassingRequest->rfqs->whereNotNull('sent_at')->count();
        $submitted = $canvassingRequest->rfqs
            ->filter(fn (SupplierRfq $item) => $item->quotation?->isSubmitted())
            ->count();

        if ($sent > 0 && $submitted >= $sent) {
            $canvassingRequest->update([
                'status' => CanvassingStatus::QuotationsReceived,
                'quotations_received_at' => $canvassingRequest->quotations_received_at ?: now(),
            ]);

            return;
        }

        if ($submitted > 0) {
            $canvassingRequest->update(['status' => CanvassingStatus::AwaitingQuotations]);

            return;
        }

        $canvassingRequest->update(['status' => CanvassingStatus::SentToSuppliers]);
    }
}

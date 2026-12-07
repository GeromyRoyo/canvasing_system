<?php

namespace App\Http\Controllers\Procurement;

use App\Enums\AccreditationStatus;
use App\Enums\DocumentReviewStatus;
use App\Enums\SupplierStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\StoreSupplierRequest;
use App\Http\Requests\Procurement\UpdateSupplierRequest;
use App\Models\Supplier;
use App\Models\SupplierCategory;
use App\Models\SupplierDocument;
use App\Services\Procurement\SupplierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierController extends Controller
{
    public function __construct(private readonly SupplierService $suppliers) {}

    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $category = (int) $request->query('category', 0);

        if (! array_key_exists($status, AccreditationStatus::options())) {
            $status = '';
        }

        $suppliers = Supplier::query()
            ->search($term)
            ->when($status !== '', fn ($query) => $query->where('accreditation_status', $status))
            ->when($category > 0, fn ($query) => $query
                ->whereHas('categories', fn ($query) => $query->whereKey($category)))
            ->with('categories')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = SupplierCategory::query()->orderBy('name')->get();

        return view('procurement.suppliers.index', compact(
            'suppliers', 'categories', 'term', 'status', 'category',
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Supplier::class);

        $categories = SupplierCategory::query()->orderBy('name')->get();

        return view('procurement.suppliers.create', compact('categories'));
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = $this->suppliers->create($request->validated());

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('status', "Supplier {$supplier->displayName()} registered.");
    }

    public function reviews(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));

        if (! array_key_exists($status, DocumentReviewStatus::options())) {
            $status = '';
        }

        $documents = SupplierDocument::query()
            ->with('supplier', 'reviewer')
            ->when($status !== '', fn ($query) => $query->where('review_status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('procurement.suppliers.reviews', compact('documents', 'status'));
    }

    public function reviewDocument(Request $request, SupplierDocument $document): RedirectResponse
    {
        $this->authorize('accredit', $document->supplier);

        $validated = $request->validate([
            'review_status' => ['required', 'in:'.implode(',', array_column(DocumentReviewStatus::cases(), 'value'))],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->suppliers->reviewDocument(
            $document,
            DocumentReviewStatus::from($validated['review_status']),
            $validated['review_notes'] ?? null,
            $request->user(),
        );

        return redirect()
            ->route('suppliers.show', $document->supplier_id)
            ->with('status', 'Document review saved.');
    }

    public function show(Supplier $supplier): View
    {
        $this->authorize('view', $supplier);

        $supplier->load(['categories', 'documents.reviewer']);

        return view('procurement.suppliers.show', compact('supplier'));
    }

    public function edit(Supplier $supplier): View
    {
        $this->authorize('update', $supplier);

        $categories = SupplierCategory::query()->orderBy('name')->get();
        $supplier->load('categories');

        return view('procurement.suppliers.edit', compact('supplier', 'categories'));
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('update', $supplier);

        $this->suppliers->update($supplier, $request->validated());

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('status', "Supplier {$supplier->displayName()} updated.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $this->authorize('delete', $supplier);

        $this->suppliers->delete($supplier);

        return redirect()
            ->route('suppliers.index')
            ->with('status', 'Supplier removed.');
    }

    public function accredit(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('accredit', $supplier);

        $status = $request->validate([
            'accreditation_status' => ['required', 'in:'.implode(',', array_keys(AccreditationStatus::options()))],
        ])['accreditation_status'];

        $this->suppliers->accredit($supplier, AccreditationStatus::from($status));

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('status', "Accreditation set to {$supplier->accreditation_status->label()}.");
    }

    public function setStatus(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('update', $supplier);

        $status = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(SupplierStatus::options()))],
        ])['status'];

        $this->suppliers->setStatus($supplier, SupplierStatus::from($status));

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('status', "Supplier status set to {$supplier->status->label()}.");
    }

    public function downloadDocument(SupplierDocument $document): StreamedResponse
    {
        $this->authorize('view', $document->supplier);

        abort_unless(
            Storage::disk(config('canvass.file_disk', 'local'))->exists($document->file_path),
            404,
        );

        return Storage::disk(config('canvass.file_disk', 'local'))
            ->download($document->file_path, $document->original_name);
    }

    public function destroyDocument(SupplierDocument $document): RedirectResponse
    {
        $this->authorize('update', $document->supplier);

        $this->suppliers->deleteDocument($document);

        return redirect()
            ->route('suppliers.show', $document->supplier_id)
            ->with('status', 'Document removed.');
    }
}

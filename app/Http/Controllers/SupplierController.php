<?php

namespace App\Http\Controllers;

use App\Models\CanvassingRequest;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Support\DocumentNumber;
use App\Support\ProductModelName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $query = Supplier::withCount(['products', 'rfqs'])->latest();

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->trim().'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('contact_person', 'like', $term)
                    ->orWhere('categories', 'like', $term);
            });
        }

        if ($request->filled('status') && in_array($request->string('status')->toString(), ['active', 'inactive'], true)) {
            $query->where('status', $request->string('status')->toString());
        }

        $suppliers = $query->paginate(12)->withQueryString();

        return view('suppliers.index', compact('suppliers'));
    }

    public function create(Request $request): View
    {
        return view('suppliers.form', [
            'supplier' => null,
            'canvassingRequest' => $this->returnRequest($request)?->load('items'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateSupplier($request);

        $data['code'] = DocumentNumber::supplierCode();
        $data['is_demo'] = false;
        $data['city'] = $data['city'] ?: 'Urdaneta City';
        $data['province'] = $data['province'] ?: 'Pangasinan';

        $supplier = Supplier::create($data);

        $canvassingRequest = $this->returnRequest($request);

        if ($canvassingRequest
            && ($request->user()->isAdmin() || (int) $canvassingRequest->requested_by === (int) $request->user()->id)
            && $canvassingRequest->canSelectSuppliers()) {
            return redirect()->route('canvassing.suppliers', $canvassingRequest)
                ->with('status', 'Supplier registered. You can now select it for this canvassing request.');
        }

        return redirect()->route('suppliers.show', $supplier)
            ->with('status', 'Supplier registered. Add inventory products so the supplier can quote.');
    }

    public function show(Request $request, Supplier $supplier): View
    {
        $supplier->load([
            'products' => fn ($query) => $query->orderBy('category')->orderBy('name'),
            'user',
            'rfqs' => fn ($query) => $query->with('request', 'quotation')->latest(),
        ]);

        $isAdmin = $request->user()->isAdmin();
        $allCategories = SupplierProduct::query()
            ->whereNotNull('category')
            ->where('category', '<>', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $selectedCategory = $request->string('category')->toString();
        $searchTerm = $request->string('q')->trim()->toString();

        $filteredProducts = $supplier->products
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

        $groupedProducts = $filteredProducts->groupBy(fn (SupplierProduct $p) => $p->category ?: 'Uncategorized');
        $categoryCounts = $supplier->products
            ->groupBy(fn (SupplierProduct $p) => $p->category ?: 'Uncategorized')
            ->map(fn ($group) => $group->count());

        return view('suppliers.show', compact(
            'supplier',
            'isAdmin',
            'allCategories',
            'selectedCategory',
            'searchTerm',
            'filteredProducts',
            'groupedProducts',
            'categoryCounts',
        ));
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', [
            'supplier' => $supplier,
            'canvassingRequest' => null,
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $this->validateSupplier($request, $supplier);

        if ($data['status'] === 'inactive' && $supplier->rfqs()->whereNull('sent_at')->exists()) {
            // Draft RFQs do not block deactivation; sent RFQs remain historical records.
        }

        $supplier->update($data);

        return redirect()->route('suppliers.show', $supplier)->with('status', 'Supplier updated.');
    }

    public function toggle(Supplier $supplier): RedirectResponse
    {
        $supplier->update([
            'status' => $supplier->isActive() ? 'inactive' : 'active',
        ]);

        return back()->with('status', 'Supplier marked as '.$supplier->status.'.');
    }

    public function storeProduct(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $this->validateProduct($request, $supplier);

        $supplier->products()->create($data);
        $supplier->ensureCategoryListed($data['category'] ?? null);

        return redirect()->route('suppliers.show', $supplier)->with('status', 'Supplier product added.');
    }

    public function createProduct(Supplier $supplier): View
    {
        return view('suppliers.product-form', ['supplier' => $supplier, 'product' => null]);
    }

    public function editProduct(Supplier $supplier, SupplierProduct $product): View
    {
        abort_unless((int) $product->supplier_id === (int) $supplier->id, 404);

        return view('suppliers.product-form', compact('supplier', 'product'));
    }

    public function updateProduct(Request $request, Supplier $supplier, SupplierProduct $product): RedirectResponse
    {
        abort_unless((int) $product->supplier_id === (int) $supplier->id, 404);

        $product->update($this->validateProduct($request, $supplier, $product));

        return redirect()->route('suppliers.show', $supplier)->with('status', 'Supplier product updated.');
    }

    public function destroyProduct(Supplier $supplier, SupplierProduct $product): RedirectResponse
    {
        abort_unless((int) $product->supplier_id === (int) $supplier->id, 404);

        $product->delete();

        return redirect()->route('suppliers.show', $supplier)->with('status', 'Supplier product removed.');
    }

    private function returnRequest(Request $request): ?CanvassingRequest
    {
        $id = $request->integer('canvassing_request');

        if (! $id) {
            return null;
        }

        $canvassingRequest = CanvassingRequest::find($id);

        abort_unless($canvassingRequest && $canvassingRequest->canBeViewedBy($request->user()), 404);

        return $canvassingRequest;
    }

    private function validateSupplier(Request $request, ?Supplier $supplier = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('suppliers', 'email')->ignore($supplier?->id)],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', 'max:120'],
            'categories' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return $data;
    }

    private function validateProduct(Request $request, Supplier $supplier, ?SupplierProduct $product = null): array
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('supplier_products', 'name')
                    ->where(fn ($query) => $query->where('supplier_id', $supplier->id))
                    ->ignore($product?->id),
            ],
            'category' => ['nullable', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:150'],
            'model' => ['nullable', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:2000'],
            'specifications' => ['nullable', 'string', 'max:2000'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:9999999'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        if (empty($data['model'] ?? null)) {
            $data['model'] = ProductModelName::generate(
                $data['name'],
                $data['category'] ?? null,
                $data['brand'] ?? null,
                $data['specifications'] ?? null,
            );
        }

        if (! $data['is_active'] && $product === null) {
            $data['is_active'] = true;
        }

        return $data;
    }
}

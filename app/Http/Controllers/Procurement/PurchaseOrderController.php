<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\GeneratePurchaseOrderRequest;
use App\Models\AbstractOfCanvass;
use App\Models\PurchaseOrder;
use App\Services\Procurement\PurchaseOrderPdfService;
use App\Services\Procurement\PurchaseOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(
        private readonly PurchaseOrderService $orders,
        private readonly PurchaseOrderPdfService $pdf,
    ) {}

    public function index(): View
    {
        $orders = PurchaseOrder::query()
            ->with(['supplier', 'purchaseRequest', 'abstract'])
            ->latest()
            ->paginate(12);

        return view('procurement.purchase-orders.index', compact('orders'));
    }

    public function generate(GeneratePurchaseOrderRequest $request): RedirectResponse
    {
        $abstract = AbstractOfCanvass::findOrFail($request->integer('abstract_id'));
        $this->authorize('create', PurchaseOrder::class);

        $orders = $this->orders->generate($abstract, $request->user());

        return redirect()
            ->route('purchase-orders.show', $orders->first())
            ->with('status', $orders->count() > 1
                ? "{$orders->count()} purchase orders generated for the awarded suppliers."
                : "Purchase order {$orders->first()->number} generated.");
    }

    public function show(PurchaseOrder $purchase_order): View
    {
        $this->authorize('view', $purchase_order);

        $purchase_order->load([
            'supplier', 'purchaseRequest.department', 'rfq',
            'abstract', 'items', 'creator',
        ]);

        return view('procurement.purchase-orders.show', compact('purchase_order'));
    }

    public function issue(PurchaseOrder $purchase_order): RedirectResponse
    {
        $this->authorize('issue', $purchase_order);

        $this->orders->issue($purchase_order);

        return redirect()
            ->route('purchase-orders.show', $purchase_order)
            ->with('status', "Purchase order {$purchase_order->number} issued.");
    }

    public function print(PurchaseOrder $purchase_order): View
    {
        $this->authorize('print', $purchase_order);

        $purchase_order->load([
            'supplier', 'purchaseRequest.department', 'rfq',
            'abstract', 'items', 'creator',
        ]);

        return view('procurement.purchase-orders.print', compact('purchase_order'));
    }

    public function pdf(PurchaseOrder $purchase_order): Response
    {
        $this->authorize('print', $purchase_order);

        return $this->pdf->stream($purchase_order);
    }
}

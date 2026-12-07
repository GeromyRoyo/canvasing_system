<?php

namespace App\Services\Procurement;

use App\Enums\AbstractStatus;
use App\Enums\PurchaseOrderStatus;
use App\Models\AbstractOfCanvass;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * Generate one purchase order per awarded supplier.
     *
     * @return Collection<int, PurchaseOrder>
     */
    public function generate(AbstractOfCanvass $abstract, User $creator): Collection
    {
        if ($abstract->status !== AbstractStatus::Approved) {
            throw ValidationException::withMessages([
                'abstract' => 'Purchase orders can only be generated from an approved abstract.',
            ]);
        }

        if (PurchaseOrder::query()->where('abstract_id', $abstract->id)->exists()) {
            throw ValidationException::withMessages([
                'abstract' => 'Purchase orders have already been generated for this abstract.',
            ]);
        }

        return DB::transaction(function () use ($abstract, $creator) {
            $orders = collect();

            foreach ($abstract->awards()->with('items.abstractItem.selectedQuotationItem.quotation')->get() as $award) {
                $quotation = $award->items->first()?->abstractItem?->selectedQuotationItem?->quotation;
                $leadTimes = $award->items->map(fn ($item) => $item->abstractItem
                    ?->selectedQuotationItem?->quotation?->lead_time_days)
                    ->filter()
                    ->values();
                $taxes = 0;

                foreach ($award->items as $awardItem) {
                    $taxes += (float) ($awardItem->abstractItem?->selectedQuotationItem?->tax_amount ?? 0);
                }

                $delivery = (float) ($quotation?->delivery_fee ?? 0);
                $discount = (float) ($quotation?->discount_amount ?? 0);
                $total = (float) $award->award_amount + $taxes + $delivery - $discount;

                $order = PurchaseOrder::create([
                    'number' => $this->numbers->generate('PO', 'purchase_orders', 'number'),
                    'abstract_id' => $abstract->id,
                    'supplier_id' => $award->supplier_id,
                    'purchase_request_id' => $abstract->rfq->purchase_request_id,
                    'rfq_id' => $abstract->rfq_id,
                    'created_by' => $creator->id,
                    'status' => PurchaseOrderStatus::Draft,
                    'order_date' => now()->toDateString(),
                    'expected_delivery_date' => $leadTimes->isNotEmpty()
                        ? now()->addDays((int) $leadTimes->max())->toDateString()
                        : null,
                    'payment_terms' => $quotation?->payment_terms,
                    'total_amount' => round($total, 2),
                    'authorized_signatory' => null,
                ]);

                foreach ($award->items as $awardItem) {
                    $selected = $awardItem->abstractItem?->selectedQuotationItem;
                    $lineTax = (float) ($selected?->tax_amount ?? 0);

                    PurchaseOrderItem::create([
                        'purchase_order_id' => $order->id,
                        'supplier_award_item_id' => $awardItem->id,
                        'item_name' => $awardItem->abstractItem?->rfqItem?->item_name ?? 'Item',
                        'quantity' => $awardItem->quantity,
                        'unit' => $awardItem->abstractItem?->rfqItem?->unit ?? '',
                        'unit_price' => $awardItem->unit_price,
                        'tax_amount' => $lineTax,
                        'total' => round((float) $awardItem->total + $lineTax, 2),
                        'specifications' => $awardItem->abstractItem?->rfqItem?->specifications,
                    ]);
                }

                $this->audit->record(
                    'purchase_order.generated',
                    $order,
                    [],
                    $order->load('items')->toArray(),
                    'purchase_order',
                    $order->id,
                );

                foreach ([$abstract->rfq->buyer_id, $abstract->rfq->purchaseRequest->requestor_id] as $userId) {
                    Notification::create([
                        'user_id' => $userId,
                        'type' => 'purchase_order.generated',
                        'title' => 'Purchase order generated',
                        'message' => "{$order->number} was generated for {$order->supplier->business_name}.",
                        'data' => ['purchase_order_id' => $order->id],
                        'related_type' => PurchaseOrder::class,
                        'related_id' => $order->id,
                    ]);
                }

                $orders->push($order);
            }

            return $orders->each(fn (PurchaseOrder $order) => $order->load('items', 'supplier'));
        });
    }

    public function issue(PurchaseOrder $order): PurchaseOrder
    {
        if ($order->status !== PurchaseOrderStatus::Draft) {
            throw ValidationException::withMessages([
                'order' => 'Only a draft purchase order can be issued.',
            ]);
        }

        $before = $order->toArray();
        $order->update([
            'status' => PurchaseOrderStatus::Issued,
            'issued_at' => now(),
        ]);

        $this->audit->record(
            'purchase_order.issued',
            $order,
            $before,
            $order->toArray(),
            'purchase_order',
            $order->id,
        );

        Notification::create([
            'user_id' => $order->purchaseRequest->requestor_id,
            'type' => 'purchase_order.issued',
            'title' => 'Purchase order issued',
            'message' => "{$order->number} has been issued to {$order->supplier->business_name}.",
            'data' => ['purchase_order_id' => $order->id],
            'related_type' => PurchaseOrder::class,
            'related_id' => $order->id,
        ]);

        return $order;
    }
}

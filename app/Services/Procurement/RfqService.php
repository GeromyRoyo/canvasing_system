<?php

namespace App\Services\Procurement;

use App\Enums\PurchaseRequestStatus;
use App\Enums\RfqStatus;
use App\Enums\RfqSupplierStatus;
use App\Mail\RfqInvitation;
use App\Models\Notification;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\RfqItem;
use App\Models\RfqSupplier;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class RfqService
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $buyer): Rfq
    {
        $purchaseRequest = PurchaseRequest::findOrFail($data['purchase_request_id']);

        if ($purchaseRequest->status !== PurchaseRequestStatus::Approved) {
            throw ValidationException::withMessages([
                'purchase_request_id' => 'Only an approved purchase request can be canvassed.',
            ]);
        }

        return DB::transaction(function () use ($data, $buyer, $purchaseRequest) {
            $rfq = Rfq::create([
                'number' => $this->numbers->generate('RFQ', 'rfqs', 'number'),
                'purchase_request_id' => $purchaseRequest->id,
                'buyer_id' => $buyer->id,
                'rfq_date' => $data['rfq_date'],
                'deadline' => $data['deadline'],
                'delivery_requirements' => $data['delivery_requirements'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'status' => RfqStatus::Draft,
            ]);

            foreach ($purchaseRequest->items as $item) {
                RfqItem::create([
                    'rfq_id' => $rfq->id,
                    'purchase_request_item_id' => $item->id,
                    'item_name' => $item->item_name,
                    'specifications' => $item->specifications,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                ]);
            }

            $this->syncSuppliers($rfq, $data['supplier_ids']);

            $this->audit->record(
                'rfq.created',
                $rfq,
                [],
                $rfq->toArray(),
                'rfq',
                $rfq->id,
            );

            return $rfq->load(['items', 'suppliers.supplier']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Rfq $rfq, array $data): Rfq
    {
        $this->ensureDraft($rfq);

        return DB::transaction(function () use ($rfq, $data) {
            $before = $rfq->toArray();

            $rfq->update([
                'rfq_date' => $data['rfq_date'],
                'deadline' => $data['deadline'],
                'delivery_requirements' => $data['delivery_requirements'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
            ]);

            $this->syncSuppliers($rfq, $data['supplier_ids']);

            $this->audit->record(
                'rfq.updated',
                $rfq,
                $before,
                $rfq->toArray(),
                'rfq',
                $rfq->id,
            );

            return $rfq->load(['items', 'suppliers.supplier']);
        });
    }

    public function send(Rfq $rfq): Rfq
    {
        $this->ensureDraft($rfq);

        if ($rfq->suppliers()->count() === 0) {
            throw ValidationException::withMessages([
                'supplier_ids' => 'Invite at least one supplier before sending.',
            ]);
        }

        $before = $rfq->toArray();
        $now = now();

        DB::transaction(function () use ($rfq, $before, $now) {
            $rfq->update([
                'status' => RfqStatus::Sent,
                'sent_at' => $now,
            ]);

            $rfq->suppliers()
                ->where('status', RfqSupplierStatus::Invited->value)
                ->update([
                    'status' => RfqSupplierStatus::Sent->value,
                    'sent_at' => $now,
                ]);

            $this->audit->record(
                'rfq.sent',
                $rfq,
                $before,
                $rfq->toArray(),
                'rfq',
                $rfq->id,
            );
        });

        foreach ($rfq->suppliers()->with('supplier')->get() as $invitation) {
            $this->notifySupplier($rfq, $invitation->supplier);
        }

        return $rfq->load(['items', 'suppliers.supplier']);
    }

    public function close(Rfq $rfq): Rfq
    {
        $before = $rfq->toArray();
        $rfq->update(['status' => RfqStatus::Closed]);

        $this->audit->record(
            'rfq.closed',
            $rfq,
            $before,
            $rfq->toArray(),
            'rfq',
            $rfq->id,
        );

        return $rfq;
    }

    public function delete(Rfq $rfq): void
    {
        $this->ensureDraft($rfq);

        $before = $rfq->load(['items', 'suppliers'])->toArray();
        $id = $rfq->id;

        DB::transaction(function () use ($rfq, $before, $id) {
            $rfq->delete();

            $this->audit->record('rfq.deleted', null, $before, [], 'rfq', $id);
        });
    }

    private function ensureDraft(Rfq $rfq): void
    {
        if ($rfq->status !== RfqStatus::Draft) {
            throw ValidationException::withMessages([
                'rfq' => 'This RFQ has already been sent and can no longer be changed.',
            ]);
        }
    }

    /**
     * @param  array<int, int>  $supplierIds
     */
    private function syncSuppliers(Rfq $rfq, array $supplierIds): void
    {
        $supplierIds = array_values(array_unique(array_map('intval', $supplierIds)));
        $existing = $rfq->suppliers()->pluck('supplier_id', 'id')->all();

        foreach ($existing as $id => $supplierId) {
            if (! in_array((int) $supplierId, $supplierIds, true)) {
                $rfq->suppliers()->whereKey($id)->delete();
            }
        }

        $current = $rfq->suppliers()->pluck('supplier_id')->map(fn ($id) => (int) $id)->all();

        foreach (array_diff($supplierIds, $current) as $supplierId) {
            RfqSupplier::create([
                'rfq_id' => $rfq->id,
                'supplier_id' => $supplierId,
                'status' => RfqSupplierStatus::Invited,
            ]);
        }
    }

    private function notifySupplier(Rfq $rfq, Supplier $supplier): void
    {
        if ($supplier->email) {
            Mail::to($supplier->email)->send(new RfqInvitation($rfq, $supplier));
        }

        foreach ($supplier->users()->active()->get() as $user) {
            Notification::create([
                'user_id' => $user->id,
                'type' => 'rfq.invited',
                'title' => 'New Request for Quotation',
                'message' => "RFQ {$rfq->number} is ready for your quotation.",
                'data' => ['rfq_id' => $rfq->id],
                'related_type' => Rfq::class,
                'related_id' => $rfq->id,
            ]);
        }
    }
}

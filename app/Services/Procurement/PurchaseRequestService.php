<?php

namespace App\Services\Procurement;

use App\Enums\PurchaseRequestStatus;
use App\Models\ApprovalRecord;
use App\Models\Notification;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseRequestService
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $user): PurchaseRequest
    {
        return DB::transaction(function () use ($data, $user) {
            $request = PurchaseRequest::create([
                'number' => $this->numbers->generate('PR', 'purchase_requests', 'number'),
                'department_id' => $data['department_id'],
                'requestor_id' => $user->id,
                'budget_id' => $data['budget_id'] ?? null,
                'required_date' => $data['required_date'] ?? null,
                'purpose' => $data['purpose'],
                'justification' => $data['justification'] ?? null,
                'status' => PurchaseRequestStatus::Draft,
            ]);

            $this->syncItems($request, $data['items']);
            $request->update(['estimated_total' => $this->total($request)]);

            $this->audit->record(
                'purchase_request.created',
                $request,
                [],
                $request->toArray(),
                'purchase_request',
                $request->id,
            );

            return $request->load('items');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PurchaseRequest $request, array $data): PurchaseRequest
    {
        return DB::transaction(function () use ($request, $data) {
            $before = $request->toArray();

            $request->update([
                'department_id' => $data['department_id'],
                'budget_id' => $data['budget_id'] ?? null,
                'required_date' => $data['required_date'] ?? null,
                'purpose' => $data['purpose'],
                'justification' => $data['justification'] ?? null,
            ]);

            $this->syncItems($request, $data['items']);
            $request->update(['estimated_total' => $this->total($request)]);

            $this->audit->record(
                'purchase_request.updated',
                $request,
                $before,
                $request->toArray(),
                'purchase_request',
                $request->id,
            );

            return $request->load('items');
        });
    }

    public function delete(PurchaseRequest $request): void
    {
        $before = $request->load('items')->toArray();
        $id = $request->id;

        DB::transaction(function () use ($request, $before, $id) {
            $request->delete();

            $this->audit->record(
                'purchase_request.deleted',
                null,
                $before,
                [],
                'purchase_request',
                $id,
            );
        });
    }

    public function submit(PurchaseRequest $request): PurchaseRequest
    {
        if ($request->items()->count() === 0) {
            throw ValidationException::withMessages([
                'items' => 'Add at least one item before submitting.',
            ]);
        }

        if ($request->budget_id !== null) {
            $remaining = (float) $request->budget->remainingAmount();

            if ((float) $request->estimated_total > $remaining) {
                throw ValidationException::withMessages([
                    'budget_id' => 'The estimated total exceeds the remaining budget.',
                ]);
            }
        }

        $before = $request->toArray();
        $request->update([
            'status' => PurchaseRequestStatus::Submitted,
            'submitted_at' => now(),
        ]);

        $this->audit->record(
            'purchase_request.submitted',
            $request,
            $before,
            $request->toArray(),
            'purchase_request',
            $request->id,
        );

        foreach (User::role(Roles::DEPARTMENT_HEAD)->active()->get() as $approver) {
            Notification::create([
                'user_id' => $approver->id,
                'type' => 'purchase_request.submitted',
                'title' => 'Purchase request submitted',
                'message' => "{$request->number} is waiting for your review.",
                'data' => ['purchase_request_id' => $request->id],
                'related_type' => PurchaseRequest::class,
                'related_id' => $request->id,
            ]);
        }

        return $request;
    }

    public function approve(PurchaseRequest $request, User $approver, ?string $comments = null): PurchaseRequest
    {
        return DB::transaction(function () use ($request, $approver, $comments) {
            $before = $request->toArray();
            $now = now();

            $request->update(['status' => PurchaseRequestStatus::Approved]);

            if ($request->budget_id !== null) {
                $request->budget()->increment('spent_amount', $request->estimated_total);
            }

            ApprovalRecord::create([
                'approvable_type' => PurchaseRequest::class,
                'approvable_id' => $request->id,
                'approver_id' => $approver->id,
                'decision' => 'approved',
                'comments' => $comments,
                'acted_at' => $now,
            ]);

            $this->audit->record(
                'purchase_request.approved',
                $request,
                $before,
                $request->toArray(),
                'purchase_request',
                $request->id,
            );

            return $request;
        });
    }

    public function reject(PurchaseRequest $request, User $approver, string $comments): PurchaseRequest
    {
        return DB::transaction(function () use ($request, $approver, $comments) {
            $before = $request->toArray();
            $now = now();

            $request->update(['status' => PurchaseRequestStatus::Rejected]);

            ApprovalRecord::create([
                'approvable_type' => PurchaseRequest::class,
                'approvable_id' => $request->id,
                'approver_id' => $approver->id,
                'decision' => 'rejected',
                'comments' => $comments,
                'acted_at' => $now,
            ]);

            $this->audit->record(
                'purchase_request.rejected',
                $request,
                $before,
                $request->toArray(),
                'purchase_request',
                $request->id,
            );

            return $request;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(PurchaseRequest $request, array $items): void
    {
        $keep = [];

        foreach ($items as $row) {
            if (trim((string) ($row['item_name'] ?? '')) === '') {
                continue;
            }

            $quantity = (float) $row['quantity'];
            $unitPrice = (float) $row['estimated_unit_price'];

            $attributes = [
                'item_name' => trim((string) $row['item_name']),
                'category' => $row['category'] ?? null,
                'quantity' => $quantity,
                'unit' => $row['unit'],
                'specifications' => $row['specifications'] ?? null,
                'estimated_unit_price' => $unitPrice,
                'estimated_total' => round($quantity * $unitPrice, 2),
                'notes' => $row['notes'] ?? null,
            ];

            $id = $row['id'] ?? null;
            $existing = $id ? $request->items()->find($id) : null;

            $item = $existing
                ? tap($existing)->update($attributes)
                : $request->items()->create($attributes);

            $keep[] = $item->id;
        }

        if ($keep !== []) {
            $request->items()->whereNotIn('id', $keep)->delete();
        }
    }

    private function total(PurchaseRequest $request): float
    {
        return (float) $request->items()->sum('estimated_total');
    }
}

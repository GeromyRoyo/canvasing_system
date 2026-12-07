<?php

namespace App\Services\Procurement;

use App\Enums\AbstractStatus;
use App\Enums\ApprovalDecision;
use App\Enums\PurchaseRequestStatus;
use App\Models\AbstractOfCanvass;
use App\Models\ApprovalRecord;
use App\Models\ApprovalStep;
use App\Models\ApprovalWorkflow;
use App\Models\Notification;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovalWorkflowService
{
    public const TYPE_PURCHASE_REQUEST = 'purchase_request';

    public const TYPE_ABSTRACT = 'abstract_of_canvass';

    public function __construct(private readonly AuditService $audit) {}

    public function workflowFor(string $type, float $amount): ApprovalWorkflow
    {
        $workflow = ApprovalWorkflow::query()
            ->active()
            ->where('applicable_type', $type)
            ->where('min_amount', '<=', $amount)
            ->where(fn ($query) => $query
                ->whereNull('max_amount')
                ->orWhere('max_amount', '>=', $amount))
            ->orderByDesc('min_amount')
            ->first();

        if ($workflow) {
            return $workflow->load('steps');
        }

        // Graceful fallback when no hierarchy has been configured yet.
        $workflow = new ApprovalWorkflow([
            'name' => 'Default single-step approval',
            'applicable_type' => $type,
            'is_active' => true,
        ]);
        $workflow->setRelation('steps', collect([
            new ApprovalStep([
                'label' => 'Approver',
                'role' => Roles::APPROVER,
                'step_order' => 1,
                'is_active' => true,
            ]),
        ]));

        return $workflow;
    }

    /**
     * @return Collection<int, ApprovalStep>
     */
    public function steps(string $type, float $amount): Collection
    {
        return $this->workflowFor($type, $amount)->steps
            ->filter(fn ($step) => $step->is_active)
            ->values();
    }

    public function currentStep(User $user, object $approvable, string $type, float $amount): ?ApprovalStep
    {
        $approved = ApprovalRecord::query()
            ->where('approvable_type', $approvable::class)
            ->where('approvable_id', $approvable->id)
            ->where('decision', ApprovalDecision::Approved->value)
            ->count();

        return $this->steps($type, $amount)->get($approved);
    }

    public function canDecide(User $user, object $approvable, string $type, float $amount): bool
    {
        if (! $user->can('approvals.decide')) {
            return false;
        }

        $step = $this->currentStep($user, $approvable, $type, $amount);

        if (! $step) {
            return false;
        }

        if ($step->approver_user_id !== null) {
            return $step->approver_user_id === $user->id;
        }

        return $user->hasRole($step->role);
    }

    public function decide(
        object $approvable,
        string $type,
        User $approver,
        ApprovalDecision $decision,
        ?string $comments = null,
    ): ApprovalRecord {
        $amount = (float) ($approvable->estimated_total ?? $approvable->total_amount ?? 0);
        $steps = $this->steps($type, $amount);
        $step = $this->currentStep($approver, $approvable, $type, $amount);

        if (! $step) {
            throw ValidationException::withMessages([
                'approval' => 'There is no pending approval step for this transaction.',
            ]);
        }

        if (! $this->canDecide($approver, $approvable, $type, $amount)) {
            throw ValidationException::withMessages([
                'approval' => 'You are not assigned to approve this transaction at this level.',
            ]);
        }

        return DB::transaction(function () use (
            $approvable, $type, $approver, $decision, $comments, $steps, $step,
        ) {
            $before = $approvable->toArray();

            $record = ApprovalRecord::create([
                'approvable_type' => $approvable::class,
                'approvable_id' => $approvable->id,
                'approval_step_id' => $step->id ?: null,
                'approver_id' => $approver->id,
                'decision' => $decision->value,
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $isLast = $steps->search(fn ($candidate) => $candidate->id === $step->id) === $steps->count() - 1;

            if ($decision === ApprovalDecision::Approved && $isLast) {
                $this->finalize($approvable, $type);
            } elseif ($decision === ApprovalDecision::Rejected) {
                $approvable->update(['status' => $type === self::TYPE_PURCHASE_REQUEST
                    ? PurchaseRequestStatus::Rejected
                    : AbstractStatus::Rejected]);
            } elseif ($decision === ApprovalDecision::Returned) {
                $approvable->update(['status' => $type === self::TYPE_PURCHASE_REQUEST
                    ? PurchaseRequestStatus::Draft
                    : AbstractStatus::Draft]);
            }

            $this->audit->record(
                'approval.'.$decision->value,
                $approvable,
                $before,
                $approvable->toArray(),
                $type,
                $approvable->id,
            );

            $this->notifySubmitter($approvable, $type, $decision, $approver);

            return $record;
        });
    }

    /**
     * Pending transactions for the given approver, grouped by type.
     *
     * @return array{purchase_requests: Collection, abstracts: Collection}
     */
    public function pendingFor(User $user): array
    {
        $purchaseRequests = PurchaseRequest::query()
            ->where('status', PurchaseRequestStatus::Submitted)
            ->with(['department', 'requestor', 'items'])
            ->get()
            ->filter(fn ($request) => $this->canDecide(
                $user, $request, self::TYPE_PURCHASE_REQUEST, (float) $request->estimated_total,
            ));

        $abstracts = AbstractOfCanvass::query()
            ->where('status', AbstractStatus::Submitted)
            ->with(['rfq.purchaseRequest', 'awards.supplier'])
            ->get()
            ->filter(fn ($abstract) => $this->canDecide(
                $user, $abstract, self::TYPE_ABSTRACT, (float) $abstract->total_amount,
            ));

        return [
            'purchase_requests' => $purchaseRequests->values(),
            'abstracts' => $abstracts->values(),
        ];
    }

    private function finalize(object $approvable, string $type): void
    {
        $approvable->update([
            'status' => $type === self::TYPE_PURCHASE_REQUEST
                ? PurchaseRequestStatus::Approved
                : AbstractStatus::Approved,
        ]);

        if ($approvable instanceof PurchaseRequest && $approvable->budget_id !== null) {
            $approvable->budget()->increment('spent_amount', $approvable->estimated_total);
        }
    }

    private function notifySubmitter(object $approvable, string $type, ApprovalDecision $decision, User $approver): void
    {
        $userId = $approvable instanceof PurchaseRequest
            ? $approvable->requestor_id
            : $approvable->prepared_by;

        Notification::create([
            'user_id' => $userId,
            'type' => 'approval.'.$decision->value,
            'title' => 'Approval decision',
            'message' => ($type === self::TYPE_PURCHASE_REQUEST ? 'Purchase request ' : 'Abstract ').
                $approvable->number.' was '.str_replace('_', ' ', $decision->value).' by '.$approver->name.'.',
            'data' => ['decision' => $decision->value],
            'related_type' => $approvable::class,
            'related_id' => $approvable->id,
        ]);
    }
}

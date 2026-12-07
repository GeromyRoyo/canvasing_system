<?php

namespace App\Http\Controllers\Procurement;

use App\Enums\ApprovalDecision;
use App\Http\Controllers\Controller;
use App\Models\AbstractOfCanvass;
use App\Models\ApprovalRecord;
use App\Models\PurchaseRequest;
use App\Services\Procurement\ApprovalWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(private readonly ApprovalWorkflowService $approvals) {}

    public function index(): View
    {
        $pending = $this->approvals->pendingFor(auth()->user());

        return view('procurement.approvals.index', compact('pending'));
    }

    public function show(string $type, int $id): View
    {
        $approvable = $this->resolve($type, $id);
        $workflowType = $this->workflowType($type);
        $amount = $this->amount($approvable);

        abort_unless(
            $this->approvals->canDecide(auth()->user(), $approvable, $workflowType, $amount),
            403,
        );

        $steps = $this->approvals->steps($workflowType, $amount);
        $records = ApprovalRecord::query()
            ->where('approvable_type', $approvable::class)
            ->where('approvable_id', $approvable->id)
            ->with('approver')
            ->oldest()
            ->get();

        if ($approvable instanceof PurchaseRequest) {
            $approvable->load(['department', 'requestor', 'items', 'budget']);
        } else {
            $approvable->load(['rfq.purchaseRequest', 'preparedBy', 'awards.supplier', 'items.rfqItem']);
        }

        return view('procurement.approvals.show', compact(
            'approvable', 'type', 'steps', 'records', 'amount',
        ));
    }

    public function decide(Request $request, string $type, int $id): RedirectResponse
    {
        $approvable = $this->resolve($type, $id);
        $workflowType = $this->workflowType($type);

        $validated = $request->validate([
            'decision' => ['required', 'in:'.implode(',', array_column(ApprovalDecision::cases(), 'value'))],
            'comments' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->approvals->decide(
            $approvable,
            $workflowType,
            $request->user(),
            ApprovalDecision::from($validated['decision']),
            $validated['comments'] ?? null,
        );

        return redirect()
            ->route('workflow-approvals.index')
            ->with('status', 'Your decision has been recorded.');
    }

    private function resolve(string $type, int $id): PurchaseRequest|AbstractOfCanvass
    {
        return $type === 'pr'
            ? PurchaseRequest::findOrFail($id)
            : AbstractOfCanvass::findOrFail($id);
    }

    private function workflowType(string $type): string
    {
        return $type === 'pr'
            ? ApprovalWorkflowService::TYPE_PURCHASE_REQUEST
            : ApprovalWorkflowService::TYPE_ABSTRACT;
    }

    private function amount(PurchaseRequest|AbstractOfCanvass $approvable): float
    {
        return (float) ($approvable->estimated_total ?? $approvable->total_amount ?? 0);
    }
}

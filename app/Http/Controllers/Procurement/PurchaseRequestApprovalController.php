<?php

namespace App\Http\Controllers\Procurement;

use App\Enums\ApprovalDecision;
use App\Http\Controllers\Controller;
use App\Models\PurchaseRequest;
use App\Services\Procurement\ApprovalWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PurchaseRequestApprovalController extends Controller
{
    public function __construct(private readonly ApprovalWorkflowService $approvals) {}

    public function approve(Request $request, PurchaseRequest $purchase_request): RedirectResponse
    {
        $this->authorize('approve', $purchase_request);

        $this->approvals->decide(
            $purchase_request,
            ApprovalWorkflowService::TYPE_PURCHASE_REQUEST,
            $request->user(),
            ApprovalDecision::Approved,
            $request->input('comments'),
        );

        return redirect()
            ->route('purchase-requests.show', $purchase_request)
            ->with('status', "Your approval for {$purchase_request->number} has been recorded.");
    }

    public function reject(Request $request, PurchaseRequest $purchase_request): RedirectResponse
    {
        $this->authorize('approve', $purchase_request);

        $comments = $request->validate([
            'comments' => ['required', 'string', 'max:1000'],
        ])['comments'];

        $this->approvals->decide(
            $purchase_request,
            ApprovalWorkflowService::TYPE_PURCHASE_REQUEST,
            $request->user(),
            ApprovalDecision::Rejected,
            $comments,
        );

        return redirect()
            ->route('purchase-requests.show', $purchase_request)
            ->with('status', "Purchase request {$purchase_request->number} was rejected.");
    }
}

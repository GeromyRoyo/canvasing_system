<?php

use App\Enums\AbstractStatus;
use App\Enums\ApprovalDecision;
use App\Enums\PurchaseRequestStatus;
use App\Models\AbstractOfCanvass;
use App\Models\ApprovalRecord;
use App\Models\ApprovalWorkflow;
use App\Models\Budget;
use App\Models\Department;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Rfq;
use App\Models\User;
use App\Services\Procurement\ApprovalWorkflowService;
use App\Support\Roles;
use Database\Seeders\ProcurementApprovalSeeder;
use Database\Seeders\ProcurementRolesSeeder;
use Database\Seeders\ProcurementSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed(ProcurementSettingsSeeder::class);
    $this->seed(ProcurementRolesSeeder::class);
    $this->seed(ProcurementApprovalSeeder::class);
});

function approvalUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function approvalRequest(float $total): PurchaseRequest
{
    $department = Department::create(['name' => 'Administration']);
    $budget = Budget::create([
        'department_id' => $department->id,
        'code' => 'GENERAL',
        'fiscal_year' => 2026,
        'allocated_amount' => 1000000,
    ]);

    $request = PurchaseRequest::create([
        'number' => 'PR-2026-0300',
        'department_id' => $department->id,
        'requestor_id' => approvalUser(Roles::REQUESTOR)->id,
        'budget_id' => $budget->id,
        'purpose' => 'Office supplies',
        'status' => PurchaseRequestStatus::Submitted,
        'submitted_at' => now(),
        'estimated_total' => $total,
    ]);

    PurchaseRequestItem::create([
        'purchase_request_id' => $request->id,
        'item_name' => 'Bond Paper',
        'quantity' => 10,
        'unit' => 'ream',
        'estimated_unit_price' => $total / 10,
        'estimated_total' => $total,
    ]);

    return $request;
}

it('creates configurable approval levels from the seeded settings', function () {
    expect(ApprovalWorkflow::count())->toBe(8)
        ->and(ApprovalWorkflow::where('applicable_type', ApprovalWorkflowService::TYPE_PURCHASE_REQUEST)->count())->toBe(4)
        ->and(ApprovalWorkflow::where('applicable_type', ApprovalWorkflowService::TYPE_ABSTRACT)->count())->toBe(4);
});

it('requires every level before a purchase request is approved', function () {
    $request = approvalRequest(60000);
    $departmentHead = approvalUser(Roles::DEPARTMENT_HEAD);
    $manager = approvalUser(Roles::PURCHASING_MANAGER);

    $this->actingAs($departmentHead)
        ->post(route('workflow-approvals.decide', ['pr', $request->id]), [
            'decision' => 'approved',
            'comments' => 'Within department budget.',
        ])
        ->assertRedirect();

    expect($request->fresh()->status)->toBe(PurchaseRequestStatus::Submitted)
        ->and(ApprovalRecord::count())->toBe(1);

    $this->actingAs($manager)
        ->post(route('workflow-approvals.decide', ['pr', $request->id]), [
            'decision' => 'approved',
        ])
        ->assertRedirect();

    expect($request->fresh()->status)->toBe(PurchaseRequestStatus::Approved)
        ->and((float) $request->budget->fresh()->spent_amount)->toBe(60000.0)
        ->and(ApprovalRecord::count())->toBe(2);
});

it('blocks an unassigned approver from deciding', function () {
    $request = approvalRequest(60000);
    $requestor = User::query()->findOrFail($request->requestor_id);

    $this->actingAs($requestor)
        ->get(route('workflow-approvals.show', ['pr', $request->id]))
        ->assertForbidden();

    $this->actingAs($requestor)
        ->post(route('workflow-approvals.decide', ['pr', $request->id]), ['decision' => 'approved'])
        ->assertForbidden();
});

it('can return a request for revision or reject it', function () {
    $request = approvalRequest(10000);
    $head = approvalUser(Roles::DEPARTMENT_HEAD);

    $this->actingAs($head)
        ->post(route('workflow-approvals.decide', ['pr', $request->id]), [
            'decision' => 'returned',
            'comments' => 'Add a specification.',
        ])
        ->assertRedirect();

    expect($request->fresh()->status)->toBe(PurchaseRequestStatus::Draft);

    $request->update(['status' => PurchaseRequestStatus::Submitted]);

    $this->actingAs($head)
        ->post(route('workflow-approvals.decide', ['pr', $request->id]), [
            'decision' => 'rejected',
            'comments' => 'No budget available.',
        ])
        ->assertRedirect();

    expect($request->fresh()->status)->toBe(PurchaseRequestStatus::Rejected)
        ->and(ApprovalRecord::where('decision', ApprovalDecision::Rejected->value)->count())->toBe(1);
});

it('applies the abstract approval hierarchy', function () {
    $department = Department::create(['name' => 'Administration']);
    $pr = PurchaseRequest::create([
        'number' => 'PR-2026-0301',
        'department_id' => $department->id,
        'requestor_id' => approvalUser(Roles::REQUESTOR)->id,
        'purpose' => 'Office supplies',
        'status' => PurchaseRequestStatus::Approved,
    ]);
    $rfq = Rfq::create([
        'number' => 'RFQ-2026-0301',
        'purchase_request_id' => $pr->id,
        'buyer_id' => approvalUser(Roles::BUYER)->id,
        'rfq_date' => now()->toDateString(),
        'deadline' => now()->addDays(5),
    ]);

    $abstract = AbstractOfCanvass::create([
        'number' => 'AC-2026-0300',
        'rfq_id' => $rfq->id,
        'prepared_by' => approvalUser(Roles::BUYER)->id,
        'status' => AbstractStatus::Submitted,
        'total_amount' => 1500000,
    ]);

    $manager = approvalUser(Roles::PURCHASING_MANAGER);
    $finance = approvalUser(Roles::FINANCE_OFFICER);
    $generalManager = approvalUser(Roles::GENERAL_MANAGER);

    foreach ([$manager, $finance] as $approver) {
        $this->actingAs($approver)
            ->post(route('workflow-approvals.decide', ['abstract', $abstract->id]), ['decision' => 'approved'])
            ->assertRedirect();

        expect($abstract->fresh()->status)->toBe(AbstractStatus::Submitted);
    }

    $this->actingAs($generalManager)
        ->post(route('workflow-approvals.decide', ['abstract', $abstract->id]), ['decision' => 'approved'])
        ->assertRedirect();

    expect($abstract->fresh()->status)->toBe(AbstractStatus::Approved);
});

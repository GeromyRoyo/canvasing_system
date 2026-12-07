<?php

use App\Enums\PurchaseRequestStatus;
use App\Models\ApprovalRecord;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Department;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\ProcurementRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed(ProcurementRolesSeeder::class);
});

function prDepartment(): Department
{
    return Department::create(['name' => 'Administration', 'code' => 'ADM']);
}

function prBudget(Department $department): Budget
{
    return Budget::create([
        'department_id' => $department->id,
        'code' => 'GENERAL',
        'fiscal_year' => 2026,
        'allocated_amount' => 10000,
    ]);
}

function prRequestor(): User
{
    $user = User::factory()->create();
    $user->assignRole(Roles::REQUESTOR);

    return $user;
}

function prBuyer(): User
{
    $user = User::factory()->create();
    $user->assignRole(Roles::BUYER);

    return $user;
}

function prApprover(): User
{
    $user = User::factory()->create();
    $user->assignRole(Roles::APPROVER);

    return $user;
}

function prPayload(Department $department, Budget $budget, float $price = 250): array
{
    return [
        'department_id' => $department->id,
        'budget_id' => $budget->id,
        'purpose' => 'Office supplies',
        'required_date' => now()->addDays(7)->format('Y-m-d'),
        'items' => [
            ['item_name' => 'Bond Paper', 'quantity' => 10, 'unit' => 'ream', 'estimated_unit_price' => $price],
            ['item_name' => 'Ballpen', 'quantity' => 20, 'unit' => 'pc', 'estimated_unit_price' => 15],
        ],
    ];
}

it('shows the purchase request form with master data and one item row', function () {
    $department = prDepartment();
    prBudget($department);

    $this->actingAs(prRequestor())
        ->get(route('purchase-requests.create'))
        ->assertOk()
        ->assertSee('New purchase request')
        ->assertSee($department->name);
});

it('creates a draft purchase request with multiple items and an estimated total', function () {
    $department = prDepartment();
    $budget = prBudget($department);

    $this->actingAs(prRequestor())
        ->post(route('purchase-requests.store'), prPayload($department, $budget))
        ->assertRedirect();

    $request = PurchaseRequest::firstOrFail();

    expect($request->number)->toStartWith('PR-'.now()->year.'-')
        ->and($request->status)->toBe(PurchaseRequestStatus::Draft)
        ->and($request->items)->toHaveCount(2)
        ->and((float) $request->estimated_total)->toBe(2800.0)
        ->and(AuditLog::where('action', 'purchase_request.created')->count())->toBe(1);
});

it('restricts request visibility to the owner unless the user can view all', function () {
    $department = prDepartment();
    $budget = prBudget($department);
    $owner = prRequestor();
    $other = prRequestor();

    $this->actingAs($owner)
        ->post(route('purchase-requests.store'), prPayload($department, $budget))
        ->assertRedirect();

    $request = PurchaseRequest::firstOrFail();

    $this->actingAs($other)->get(route('purchase-requests.show', $request))->assertForbidden();

    $this->actingAs(prBuyer())
        ->get(route('purchase-requests.show', $request))
        ->assertOk()
        ->assertSee($request->number);
});

it('submits a request and blocks submission above the remaining budget', function () {
    $department = prDepartment();
    $budget = prBudget($department);
    $requestor = prRequestor();

    $this->actingAs($requestor)
        ->post(route('purchase-requests.store'), prPayload($department, $budget))
        ->assertRedirect();

    $request = PurchaseRequest::firstOrFail();

    $this->actingAs($requestor)
        ->post(route('purchase-requests.submit', $request))
        ->assertRedirect();

    expect($request->fresh()->status)->toBe(PurchaseRequestStatus::Submitted)
        ->and($request->fresh()->submitted_at)->not->toBeNull();

    $tooExpensive = prPayload($department, $budget, 9000);

    $this->actingAs($requestor)
        ->post(route('purchase-requests.store'), $tooExpensive)
        ->assertRedirect();

    $big = PurchaseRequest::orderByDesc('id')->firstOrFail();

    $this->actingAs($requestor)
        ->post(route('purchase-requests.submit', $big))
        ->assertSessionHasErrors('budget_id');

    expect($big->fresh()->status)->toBe(PurchaseRequestStatus::Draft);
});

it('lets an approver approve or reject with a recorded decision', function () {
    $department = prDepartment();
    $budget = prBudget($department);

    $requestor = prRequestor();

    $this->actingAs($requestor)
        ->post(route('purchase-requests.store'), prPayload($department, $budget))
        ->assertRedirect();

    $request = PurchaseRequest::firstOrFail();
    $approver = prApprover();

    $this->actingAs($requestor)
        ->post(route('purchase-requests.submit', $request))
        ->assertRedirect();

    $this->actingAs($approver)
        ->post(route('purchase-requests.approve', $request), ['comments' => 'Within budget'])
        ->assertRedirect();

    expect($request->fresh()->status)->toBe(PurchaseRequestStatus::Approved)
        ->and((float) $budget->fresh()->spent_amount)->toBe(2800.0)
        ->and(ApprovalRecord::count())->toBe(1);

    $this->actingAs($requestor)
        ->post(route('purchase-requests.store'), prPayload($department, $budget))
        ->assertRedirect();

    $second = PurchaseRequest::orderByDesc('id')->firstOrFail();

    $this->actingAs($requestor)
        ->post(route('purchase-requests.submit', $second))
        ->assertRedirect();

    $this->actingAs($approver)
        ->post(route('purchase-requests.reject', $second), ['comments' => 'Missing specification'])
        ->assertRedirect();

    expect($second->fresh()->status)->toBe(PurchaseRequestStatus::Rejected)
        ->and(ApprovalRecord::where('decision', 'rejected')->count())->toBe(1);
});

it('requires at least one item', function () {
    $department = prDepartment();
    $budget = prBudget($department);
    $payload = prPayload($department, $budget);
    $payload['items'] = [];

    $this->actingAs(prRequestor())
        ->post(route('purchase-requests.store'), $payload)
        ->assertSessionHasErrors('items');
});

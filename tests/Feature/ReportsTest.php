<?php

use App\Enums\AbstractStatus;
use App\Enums\AccreditationStatus;
use App\Enums\ApprovalDecision;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\QuotationStatus;
use App\Enums\RfqStatus;
use App\Enums\SupplierStatus;
use App\Models\AbstractOfCanvass;
use App\Models\ApprovalRecord;
use App\Models\Budget;
use App\Models\Department;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Rfq;
use App\Models\RfqItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Procurement\AuditService;
use App\Services\Procurement\ReportService;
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

function reportAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Roles::SYSTEM_ADMINISTRATOR);

    return $user;
}

function reportFixture(User $admin): array
{
    $department = Department::create(['name' => 'Administration']);
    $budget = Budget::create([
        'department_id' => $department->id,
        'code' => 'GENERAL',
        'fiscal_year' => 2026,
        'allocated_amount' => 10000,
        'spent_amount' => 2500,
    ]);

    $request = PurchaseRequest::create([
        'number' => 'PR-2026-0500',
        'department_id' => $department->id,
        'requestor_id' => $admin->id,
        'budget_id' => $budget->id,
        'purpose' => 'Bond paper',
        'status' => PurchaseRequestStatus::Approved,
        'submitted_at' => now(),
        'estimated_total' => 2500,
    ]);

    $prItem = PurchaseRequestItem::create([
        'purchase_request_id' => $request->id,
        'item_name' => 'Bond Paper A4',
        'quantity' => 10,
        'unit' => 'ream',
        'estimated_unit_price' => 250,
        'estimated_total' => 2500,
    ]);

    $supplier = Supplier::create([
        'business_name' => 'Report Supplier',
        'status' => SupplierStatus::Active,
        'accreditation_status' => AccreditationStatus::Accredited,
    ]);

    $rfq = Rfq::create([
        'number' => 'RFQ-2026-0500',
        'purchase_request_id' => $request->id,
        'buyer_id' => $admin->id,
        'rfq_date' => now()->toDateString(),
        'deadline' => now()->addDays(5),
        'status' => RfqStatus::Sent,
    ]);
    $rfqItem = RfqItem::create([
        'rfq_id' => $rfq->id,
        'purchase_request_item_id' => $prItem->id,
        'item_name' => $prItem->item_name,
        'quantity' => $prItem->quantity,
        'unit' => $prItem->unit,
    ]);

    $quotation = Quotation::create([
        'number' => 'QT-2026-0500',
        'rfq_id' => $rfq->id,
        'supplier_id' => $supplier->id,
        'status' => QuotationStatus::Submitted,
        'total_amount' => 2500,
        'submitted_at' => now(),
    ]);
    QuotationItem::create([
        'quotation_id' => $quotation->id,
        'rfq_item_id' => $rfqItem->id,
        'unit_price' => 250,
        'quantity' => 10,
        'subtotal' => 2500,
        'is_compliant' => true,
    ]);

    $abstract = AbstractOfCanvass::create([
        'number' => 'AC-2026-0500',
        'rfq_id' => $rfq->id,
        'prepared_by' => $admin->id,
        'status' => AbstractStatus::Approved,
        'total_amount' => 2500,
    ]);

    $order = PurchaseOrder::create([
        'number' => 'PO-2026-0500',
        'abstract_id' => $abstract->id,
        'supplier_id' => $supplier->id,
        'purchase_request_id' => $request->id,
        'rfq_id' => $rfq->id,
        'created_by' => $admin->id,
        'status' => PurchaseOrderStatus::Issued,
        'order_date' => now()->toDateString(),
        'total_amount' => 2500,
        'issued_at' => now(),
    ]);
    PurchaseOrderItem::create([
        'purchase_order_id' => $order->id,
        'item_name' => 'Bond Paper A4',
        'quantity' => 10,
        'unit' => 'ream',
        'unit_price' => 250,
        'total' => 2500,
    ]);

    ApprovalRecord::create([
        'approvable_type' => PurchaseRequest::class,
        'approvable_id' => $request->id,
        'approver_id' => $admin->id,
        'decision' => ApprovalDecision::Approved,
        'acted_at' => now(),
    ]);

    app(AuditService::class)->record('purchase_request.approved', $request, [], [], 'purchase_request', $request->id);

    return [$request, $rfq, $supplier, $abstract, $order];
}

it('lists every report for an authorized user', function () {
    $admin = reportAdmin();
    reportFixture($admin);

    $response = $this->actingAs($admin)
        ->get(route('reports.index'))
        ->assertOk();

    foreach (ReportService::TYPES as $type) {
        $response->assertSee(route('reports.show', $type));
    }
});

it('renders and exports every report type', function () {
    $admin = reportAdmin();
    reportFixture($admin);

    foreach (ReportService::TYPES as $type) {
        $this->actingAs($admin)
            ->get(route('reports.show', $type))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('reports.pdf', $type))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
});

it('shows transaction data and budget utilization in the relevant reports', function () {
    $admin = reportAdmin();
    reportFixture($admin);

    $this->actingAs($admin)
        ->get(route('reports.show', 'purchase-requests'))
        ->assertOk()
        ->assertSee('PR-2026-0500')
        ->assertSee($admin->name);

    $this->actingAs($admin)
        ->get(route('reports.show', 'budget-utilization'))
        ->assertOk()
        ->assertSee('Administration')
        ->assertSee('25.0%');

    $this->actingAs($admin)
        ->get(route('reports.show', 'supplier-performance'))
        ->assertOk()
        ->assertSee('Report Supplier');

    $this->actingAs($admin)
        ->get(route('reports.show', 'transaction-history'))
        ->assertOk()
        ->assertSee('PO-2026-0500');
});

it('filters purchase request reports by status', function () {
    $admin = reportAdmin();
    reportFixture($admin);

    $this->actingAs($admin)
        ->get(route('reports.show', ['type' => 'purchase-requests', 'status' => 'draft']))
        ->assertOk()
        ->assertDontSee('PR-2026-0500');
});

it('blocks unauthorized roles and unknown report types', function () {
    $vendor = User::factory()->create();
    $vendor->assignRole(Roles::VENDOR);

    $this->actingAs($vendor)
        ->get(route('reports.index'))
        ->assertForbidden();

    $this->actingAs(reportAdmin())
        ->get(route('reports.show', 'does-not-exist'))
        ->assertNotFound();
});

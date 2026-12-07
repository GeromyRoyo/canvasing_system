<?php

use App\Enums\AbstractStatus;
use App\Enums\AccreditationStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\QuotationStatus;
use App\Enums\RfqStatus;
use App\Enums\SupplierStatus;
use App\Models\AbstractItem;
use App\Models\AbstractOfCanvass;
use App\Models\Department;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Rfq;
use App\Models\RfqItem;
use App\Models\Supplier;
use App\Models\SupplierAward;
use App\Models\SupplierAwardItem;
use App\Models\User;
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

function poBuyer(): User
{
    $user = User::factory()->create();
    $user->assignRole(Roles::BUYER);

    return $user;
}

/**
 * @return array{0: AbstractOfCanvass, 1: Collection, 2: Collection}
 */
function poFixture(bool $split = false): array
{
    $buyer = poBuyer();
    $department = Department::create(['name' => 'Administration']);
    $pr = PurchaseRequest::create([
        'number' => 'PR-2026-0400',
        'department_id' => $department->id,
        'requestor_id' => User::factory()->create()->id,
        'purpose' => 'Office supplies',
        'status' => PurchaseRequestStatus::Approved,
    ]);

    $rfq = Rfq::create([
        'number' => 'RFQ-2026-0400',
        'purchase_request_id' => $pr->id,
        'buyer_id' => $buyer->id,
        'rfq_date' => now()->toDateString(),
        'deadline' => now()->addDays(5),
        'status' => RfqStatus::Sent,
    ]);

    $suppliers = collect([0, 1, 2])->map(fn ($i) => Supplier::create([
        'business_name' => "Supplier {$i}",
        'email' => "supplier{$i}@test.test",
        'status' => SupplierStatus::Active,
        'accreditation_status' => AccreditationStatus::Accredited,
    ]));

    $rfqItems = collect([0, 1])->map(function ($i) use ($pr, $rfq) {
        $prItem = PurchaseRequestItem::create([
            'purchase_request_id' => $pr->id,
            'item_name' => $i === 0 ? 'Bond Paper' : 'Ballpen',
            'quantity' => $i === 0 ? 10 : 5,
            'unit' => $i === 0 ? 'ream' : 'box',
            'estimated_unit_price' => $i === 0 ? 100 : 40,
            'estimated_total' => $i === 0 ? 1000 : 200,
        ]);

        return RfqItem::create([
            'rfq_id' => $rfq->id,
            'purchase_request_item_id' => $prItem->id,
            'item_name' => $prItem->item_name,
            'quantity' => $prItem->quantity,
            'unit' => $prItem->unit,
        ]);
    });

    $quotations = $suppliers->map(function (Supplier $supplier, $index) use ($rfq, $rfqItems) {
        $quotation = Quotation::create([
            'number' => "QT-2026-040{$index}",
            'rfq_id' => $rfq->id,
            'supplier_id' => $supplier->id,
            'status' => QuotationStatus::Submitted,
            'delivery_fee' => 50,
            'payment_terms' => '30 days',
            'lead_time_days' => 3 + $index,
            'total_amount' => 2000,
            'submitted_at' => now(),
        ]);

        foreach ($rfqItems as $line => $rfqItem) {
            QuotationItem::create([
                'quotation_id' => $quotation->id,
                'rfq_item_id' => $rfqItem->id,
                'unit_price' => ($line === 0 ? 100 : 40) + ($index * 10),
                'quantity' => $rfqItem->quantity,
                'subtotal' => (($line === 0 ? 100 : 40) + ($index * 10)) * $rfqItem->quantity,
                'tax_amount' => 20,
                'is_compliant' => true,
            ]);
        }

        return $quotation->load('items');
    });

    $abstract = AbstractOfCanvass::create([
        'number' => 'AC-2026-0400',
        'rfq_id' => $rfq->id,
        'prepared_by' => $buyer->id,
        'status' => AbstractStatus::Approved,
        'award_type' => $split ? 'split' : 'single',
        'total_amount' => 2000,
    ]);

    $selected = [];
    foreach ($rfqItems as $rfqItem) {
        $quotationIndex = ($split && $rfqItem === $rfqItems[1]) ? 1 : 0;
        $quotation = $quotations[$quotationIndex];

        $selected[] = AbstractItem::create([
            'abstract_id' => $abstract->id,
            'rfq_item_id' => $rfqItem->id,
            'selected_quotation_item_id' => $quotation->items->firstWhere('rfq_item_id', $rfqItem->id)->id,
            'lowest_price' => 100,
            'lowest_compliant_price' => 100,
        ]);
    }

    $grouped = $split ? [0 => [$selected[0]], 1 => [$selected[1]]] : [0 => $selected];

    foreach ($grouped as $supplierIndex => $items) {
        $award = SupplierAward::create([
            'abstract_id' => $abstract->id,
            'supplier_id' => $suppliers[$supplierIndex]->id,
            'award_amount' => 1000,
        ]);

        foreach ($items as $abstractItem) {
            SupplierAwardItem::create([
                'supplier_award_id' => $award->id,
                'abstract_item_id' => $abstractItem->id,
                'quantity' => $abstractItem->selectedQuotationItem->quantity,
                'unit_price' => $abstractItem->selectedQuotationItem->unit_price,
                'total' => $abstractItem->selectedQuotationItem->subtotal,
            ]);
        }
    }

    return [$abstract, $suppliers, $quotations];
}

it('generates one purchase order with taxed totals from an approved abstract', function () {
    [$abstract, $suppliers] = poFixture();

    $this->actingAs(poBuyer())
        ->post(route('purchase-orders.generate'), ['abstract_id' => $abstract->id])
        ->assertRedirect();

    $order = PurchaseOrder::firstOrFail();

    expect(PurchaseOrder::count())->toBe(1)
        ->and($order->number)->toStartWith('PO-'.now()->year.'-')
        ->and($order->status)->toBe(PurchaseOrderStatus::Draft)
        ->and($order->supplier_id)->toBe($suppliers[0]->id)
        ->and($order->items)->toHaveCount(2)
        ->and((float) $order->total_amount)->toBe(1090.0);
});

it('generates separate purchase orders for a split award', function () {
    [$abstract] = poFixture(true);

    $this->actingAs(poBuyer())
        ->post(route('purchase-orders.generate'), ['abstract_id' => $abstract->id])
        ->assertRedirect();

    expect(PurchaseOrder::count())->toBe(2)
        ->and(PurchaseOrder::query()->distinct()->count('supplier_id'))->toBe(2);
});

it('refuses to generate from an abstract that is not approved', function () {
    [$abstract] = poFixture();
    $abstract->update(['status' => AbstractStatus::Submitted]);

    $this->actingAs(poBuyer())
        ->post(route('purchase-orders.generate'), ['abstract_id' => $abstract->id])
        ->assertSessionHasErrors('abstract');

    expect(PurchaseOrder::count())->toBe(0);
});

it('locks a purchase order after issuing it', function () {
    [$abstract] = poFixture();

    $this->actingAs(poBuyer())
        ->post(route('purchase-orders.generate'), ['abstract_id' => $abstract->id])
        ->assertRedirect();

    $order = PurchaseOrder::firstOrFail();

    $this->actingAs(poBuyer())
        ->post(route('purchase-orders.issue', $order))
        ->assertRedirect();

    expect($order->fresh()->status)->toBe(PurchaseOrderStatus::Issued)
        ->and($order->fresh()->issued_at)->not->toBeNull();

    $this->actingAs(poBuyer())
        ->post(route('purchase-orders.issue', $order))
        ->assertSessionHasErrors('order');
});

it('renders printable and PDF purchase orders', function () {
    [$abstract] = poFixture();

    $this->actingAs(poBuyer())
        ->post(route('purchase-orders.generate'), ['abstract_id' => $abstract->id])
        ->assertRedirect();

    $order = PurchaseOrder::firstOrFail();

    $this->actingAs(poBuyer())
        ->get(route('purchase-orders.print', $order))
        ->assertOk()
        ->assertSee($order->number);

    $this->actingAs(poBuyer())
        ->get(route('purchase-orders.pdf', $order))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('restricts purchase orders to permitted roles', function () {
    [$abstract] = poFixture();

    $requestor = User::factory()->create();
    $requestor->assignRole(Roles::REQUESTOR);

    $this->actingAs($requestor)
        ->get(route('purchase-orders.index'))
        ->assertForbidden();
});

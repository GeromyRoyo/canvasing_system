<?php

use App\Enums\AccreditationStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\RfqStatus;
use App\Enums\RfqSupplierStatus;
use App\Enums\SupplierStatus;
use App\Mail\RfqInvitation;
use App\Models\Department;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\ProcurementRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed(ProcurementRolesSeeder::class);
});

function rfqBuyer(): User
{
    $user = User::factory()->create();
    $user->assignRole(Roles::BUYER);

    return $user;
}

function rfqApprovedRequest(): PurchaseRequest
{
    $department = Department::create(['name' => 'Administration']);
    $request = PurchaseRequest::create([
        'number' => 'PR-2026-0099',
        'department_id' => $department->id,
        'requestor_id' => User::factory()->create()->id,
        'purpose' => 'Office supplies',
        'status' => PurchaseRequestStatus::Approved,
        'estimated_total' => 1000,
    ]);

    PurchaseRequestItem::create([
        'purchase_request_id' => $request->id,
        'item_name' => 'Bond Paper A4',
        'quantity' => 10,
        'unit' => 'ream',
        'estimated_unit_price' => 100,
        'estimated_total' => 1000,
    ]);

    return $request;
}

function rfqSupplier(string $name = 'Accredited Supplier'): Supplier
{
    return Supplier::create([
        'business_name' => $name,
        'email' => strtolower(Str::slug($name)).'@supplier.test',
        'status' => SupplierStatus::Active,
        'accreditation_status' => AccreditationStatus::Accredited,
    ]);
}

function rfqPayload(PurchaseRequest $request, Supplier $supplier): array
{
    return [
        'purchase_request_id' => $request->id,
        'supplier_ids' => [$supplier->id],
        'rfq_date' => now()->toDateString(),
        'deadline' => now()->addDays(5)->format('Y-m-d\TH:i'),
        'payment_terms' => '30 days after delivery',
    ];
}

it('creates an RFQ from an approved PR and copies its items', function () {
    $request = rfqApprovedRequest();
    $supplier = rfqSupplier();

    $this->actingAs(rfqBuyer())
        ->post(route('rfqs.store'), rfqPayload($request, $supplier))
        ->assertRedirect();

    $rfq = Rfq::firstOrFail();

    expect($rfq->number)->toStartWith('RFQ-'.now()->year.'-')
        ->and($rfq->status)->toBe(RfqStatus::Draft)
        ->and($rfq->items)->toHaveCount(1)
        ->and($rfq->items->first()->item_name)->toBe('Bond Paper A4')
        ->and($rfq->suppliers)->toHaveCount(1);
});

it('rejects a purchase request that is not approved', function () {
    $request = rfqApprovedRequest();
    $request->update(['status' => PurchaseRequestStatus::Draft]);
    $supplier = rfqSupplier();

    $this->actingAs(rfqBuyer())
        ->post(route('rfqs.store'), rfqPayload($request, $supplier))
        ->assertSessionHasErrors('purchase_request_id');
});

it('sends the RFQ, notifies the supplier and locks editing', function () {
    Mail::fake();

    $request = rfqApprovedRequest();
    $supplier = rfqSupplier();
    $buyer = rfqBuyer();

    $this->actingAs($buyer)
        ->post(route('rfqs.store'), rfqPayload($request, $supplier))
        ->assertRedirect();

    $rfq = Rfq::firstOrFail();

    $this->actingAs($buyer)
        ->post(route('rfqs.send', $rfq))
        ->assertRedirect();

    expect($rfq->fresh()->status)->toBe(RfqStatus::Sent)
        ->and($rfq->fresh()->sent_at)->not->toBeNull()
        ->and($rfq->suppliers->first()->fresh()->status)->toBe(RfqSupplierStatus::Sent);

    Mail::assertSent(RfqInvitation::class);

    $this->actingAs($buyer)
        ->put(route('rfqs.update', $rfq), rfqPayload($request, $supplier))
        ->assertForbidden();
});

it('limits vendors to RFQs sent to their own supplier', function () {
    $request = rfqApprovedRequest();
    $invited = rfqSupplier('Invited Supplier');
    $other = rfqSupplier('Other Supplier');

    $this->actingAs(rfqBuyer())
        ->post(route('rfqs.store'), rfqPayload($request, $invited))
        ->assertRedirect();

    $rfq = Rfq::firstOrFail();

    $vendor = User::factory()->create(['supplier_id' => $invited->id]);
    $vendor->assignRole(Roles::VENDOR);
    $outsider = User::factory()->create(['supplier_id' => $other->id]);
    $outsider->assignRole(Roles::VENDOR);

    $this->actingAs($vendor)->get(route('rfqs.show', $rfq))->assertOk();
    $this->actingAs($outsider)->get(route('rfqs.show', $rfq))->assertForbidden();
});

it('renders a printable RFQ document', function () {
    $request = rfqApprovedRequest();
    $supplier = rfqSupplier();

    $this->actingAs(rfqBuyer())
        ->post(route('rfqs.store'), rfqPayload($request, $supplier))
        ->assertRedirect();

    $rfq = Rfq::firstOrFail();

    $this->actingAs(rfqBuyer())
        ->get(route('rfqs.print', $rfq))
        ->assertOk()
        ->assertSee($rfq->number)
        ->assertSee('Bond Paper A4');
});

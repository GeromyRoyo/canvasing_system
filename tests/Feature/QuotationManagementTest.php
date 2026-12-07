<?php

use App\Enums\AccreditationStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\QuotationStatus;
use App\Enums\RfqStatus;
use App\Enums\RfqSupplierStatus;
use App\Enums\SupplierStatus;
use App\Models\Department;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\RfqItem;
use App\Models\RfqSupplier;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Roles;
use Carbon\CarbonInterface;
use Database\Seeders\ProcurementRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed(ProcurementRolesSeeder::class);
});

function quotationBuyer(): User
{
    $user = User::factory()->create();
    $user->assignRole(Roles::BUYER);

    return $user;
}

function quotationSupplier(string $name = 'Quoting Supplier'): Supplier
{
    return Supplier::create([
        'business_name' => $name,
        'email' => 'quote@supplier.test',
        'status' => SupplierStatus::Active,
        'accreditation_status' => AccreditationStatus::Accredited,
    ]);
}

function quotationRfq(Supplier $supplier, ?CarbonInterface $deadline = null): Rfq
{
    $department = Department::create(['name' => 'Administration']);
    $pr = PurchaseRequest::create([
        'number' => 'PR-2026-0100',
        'department_id' => $department->id,
        'requestor_id' => User::factory()->create()->id,
        'purpose' => 'Bond paper',
        'status' => PurchaseRequestStatus::Approved,
    ]);

    $rfq = Rfq::create([
        'number' => 'RFQ-2026-0100',
        'purchase_request_id' => $pr->id,
        'buyer_id' => quotationBuyer()->id,
        'rfq_date' => now()->toDateString(),
        'deadline' => $deadline ?? now()->addDays(5),
        'status' => RfqStatus::Sent,
        'sent_at' => now(),
    ]);

    $prItem = PurchaseRequestItem::create([
        'purchase_request_id' => $pr->id,
        'item_name' => 'Bond Paper A4',
        'quantity' => 10,
        'unit' => 'ream',
        'estimated_unit_price' => 100,
        'estimated_total' => 1000,
    ]);

    RfqItem::create([
        'rfq_id' => $rfq->id,
        'purchase_request_item_id' => $prItem->id,
        'item_name' => 'Bond Paper A4',
        'quantity' => 10,
        'unit' => 'ream',
    ]);

    RfqSupplier::create([
        'rfq_id' => $rfq->id,
        'supplier_id' => $supplier->id,
        'status' => RfqSupplierStatus::Sent,
        'sent_at' => now(),
    ]);

    return $rfq->load('items');
}

function quotationPayload(Rfq $rfq, ?UploadedFile $file = null): array
{
    $payload = [
        'delivery_fee' => 50,
        'discount_amount' => 10,
        'lead_time_days' => 3,
        'payment_terms' => '30 days',
        'items' => [[
            'rfq_item_id' => $rfq->items->first()->id,
            'quantity' => 10,
            'unit_price' => 100,
            'tax_amount' => 20,
            'specs_offered' => '70 gsm white',
            'is_compliant' => 1,
        ]],
    ];

    if ($file !== null) {
        $payload['documents'] = [['type' => 'Quotation', 'file' => $file]];
    }

    return $payload;
}

it('computes totals when a buyer manually encodes a quotation', function () {
    $supplier = quotationSupplier();
    $rfq = quotationRfq($supplier);

    $payload = quotationPayload($rfq);
    $payload['supplier_id'] = $supplier->id;

    $this->actingAs(quotationBuyer())
        ->post(route('quotations.store', $rfq), $payload)
        ->assertRedirect();

    $quotation = Quotation::firstOrFail();

    // 10 x 100 + 20 tax + 50 delivery - 10 discount = 1060
    expect((float) $quotation->subtotal)->toBe(1000.0)
        ->and((float) $quotation->tax_amount)->toBe(20.0)
        ->and((float) $quotation->total_amount)->toBe(1060.0)
        ->and($quotation->status)->toBe(QuotationStatus::Draft);
});

it('lets a vendor submit a quotation but hides it from other vendors', function () {
    Storage::fake('local');

    $supplier = quotationSupplier();
    $rfq = quotationRfq($supplier);
    $file = UploadedFile::fake()->create('quote.pdf', 100, 'application/pdf');

    $vendor = User::factory()->create(['supplier_id' => $supplier->id]);
    $vendor->assignRole(Roles::VENDOR);

    $this->actingAs($vendor)
        ->get(route('vendor.quotations.create', $rfq))
        ->assertOk();

    $this->actingAs($vendor)
        ->post(route('vendor.quotations.store', $rfq), quotationPayload($rfq, $file))
        ->assertRedirect();

    $quotation = Quotation::firstOrFail();

    expect($quotation->documents)->toHaveCount(1)
        ->and(Storage::disk('local')->exists($quotation->documents->first()->file_path))->toBeTrue();

    $this->actingAs($vendor)
        ->post(route('vendor.quotations.submit', $quotation))
        ->assertRedirect();

    expect($quotation->fresh()->status)->toBe(QuotationStatus::Submitted);

    $outsider = User::factory()->create(['supplier_id' => quotationSupplier('Other')->id]);
    $outsider->assignRole(Roles::VENDOR);

    $this->actingAs($outsider)
        ->get(route('vendor.quotations.show', $quotation))
        ->assertForbidden();
});

it('locks quotations after submission and enforces the deadline', function () {
    $supplier = quotationSupplier();
    $rfq = quotationRfq($supplier, now()->subDay());

    $payload = quotationPayload($rfq);
    $payload['supplier_id'] = $supplier->id;

    $this->actingAs(quotationBuyer())
        ->post(route('quotations.store', $rfq), $payload)
        ->assertSessionHasErrors('deadline');

    SystemSetting::updateOrCreate(['key' => 'allow_late_submission'], ['value' => '1', 'group' => 'procurement']);

    $this->actingAs(quotationBuyer())
        ->post(route('quotations.store', $rfq), $payload)
        ->assertRedirect();

    $quotation = Quotation::firstOrFail();

    $this->actingAs(quotationBuyer())
        ->post(route('quotations.submit', $quotation))
        ->assertRedirect();

    $this->actingAs(quotationBuyer())
        ->put(route('quotations.update', $quotation), quotationPayload($rfq))
        ->assertSessionHasErrors('quotation');
});

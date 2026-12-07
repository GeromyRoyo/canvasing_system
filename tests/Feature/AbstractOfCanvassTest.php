<?php

use App\Enums\AbstractStatus;
use App\Enums\AccreditationStatus;
use App\Enums\AwardType;
use App\Enums\PurchaseRequestStatus;
use App\Enums\QuotationStatus;
use App\Enums\RfqStatus;
use App\Enums\RfqSupplierStatus;
use App\Enums\SupplierStatus;
use App\Models\AbstractOfCanvass;
use App\Models\Department;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Rfq;
use App\Models\RfqItem;
use App\Models\RfqSupplier;
use App\Models\Supplier;
use App\Models\SystemSetting;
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

function abstractBuyer(): User
{
    $user = User::factory()->create();
    $user->assignRole(Roles::BUYER);

    return $user;
}

/**
 * @return array{0: Rfq, 1: Collection, 2: User}
 */
function abstractFixture(int $quoteCount = 3): array
{
    $buyer = abstractBuyer();
    $department = Department::create(['name' => 'Administration']);
    $pr = PurchaseRequest::create([
        'number' => 'PR-2026-0200',
        'department_id' => $department->id,
        'requestor_id' => User::factory()->create()->id,
        'purpose' => 'Office supplies',
        'status' => PurchaseRequestStatus::Approved,
    ]);

    $prItems = collect([
        ['Bond Paper', 'ream', 10, 100],
        ['Ballpen', 'box', 5, 40],
    ])->map(fn ($row) => PurchaseRequestItem::create([
        'purchase_request_id' => $pr->id,
        'item_name' => $row[0],
        'unit' => $row[1],
        'quantity' => $row[2],
        'estimated_unit_price' => $row[3],
        'estimated_total' => $row[2] * $row[3],
    ]));

    $rfq = Rfq::create([
        'number' => 'RFQ-2026-0200',
        'purchase_request_id' => $pr->id,
        'buyer_id' => $buyer->id,
        'rfq_date' => now()->toDateString(),
        'deadline' => now()->addDays(5),
        'status' => RfqStatus::Sent,
        'sent_at' => now(),
    ]);

    $rfqItems = $prItems->map(fn ($item) => RfqItem::create([
        'rfq_id' => $rfq->id,
        'purchase_request_item_id' => $item->id,
        'item_name' => $item->item_name,
        'quantity' => $item->quantity,
        'unit' => $item->unit,
    ]));

    $prices = [100, 120, 90];
    $suppliers = collect();

    for ($index = 0; $index < $quoteCount; $index++) {
        $supplier = Supplier::create([
            'business_name' => "Supplier {$index}",
            'email' => "supplier{$index}@test.test",
            'status' => SupplierStatus::Active,
            'accreditation_status' => AccreditationStatus::Accredited,
        ]);
        $suppliers->push($supplier);

        RfqSupplier::create([
            'rfq_id' => $rfq->id,
            'supplier_id' => $supplier->id,
            'status' => RfqSupplierStatus::Sent,
            'sent_at' => now(),
        ]);

        $quotation = Quotation::create([
            'number' => "QT-2026-020{$index}",
            'rfq_id' => $rfq->id,
            'supplier_id' => $supplier->id,
            'status' => QuotationStatus::Submitted,
            'total_amount' => ($prices[$index] * 10) + (($prices[$index] - 60) * 5),
            'submitted_at' => now(),
        ]);

        foreach ($rfqItems as $line => $rfqItem) {
            $unitPrice = $line === 0 ? $prices[$index] : $prices[$index] - 60;

            QuotationItem::create([
                'quotation_id' => $quotation->id,
                'rfq_item_id' => $rfqItem->id,
                'unit_price' => $unitPrice,
                'quantity' => $rfqItem->quantity,
                'subtotal' => $unitPrice * $rfqItem->quantity,
                'is_compliant' => $index !== 1 || $line !== 0,
            ]);
        }
    }

    return [$rfq->load('items'), $suppliers, $buyer];
}

it('requires three valid quotations before generating an abstract', function () {
    [$rfq, $suppliers, $buyer] = abstractFixture(2);

    $this->actingAs($buyer)
        ->post(route('abstracts.generate'), ['rfq_id' => $rfq->id])
        ->assertSessionHasErrors('quotations');

    SystemSetting::updateOrCreate(
        ['key' => 'allow_sole_source'],
        ['value' => '1', 'group' => 'procurement'],
    );

    $this->actingAs($buyer)
        ->post(route('abstracts.generate'), [
            'rfq_id' => $rfq->id,
            'sole_source_justification' => 'Only two suppliers are accredited for this category.',
        ])
        ->assertRedirect();

    expect(AbstractOfCanvass::count())->toBe(1);
});

it('computes lowest prices and recommends the lowest compliant supplier', function () {
    [$rfq, $suppliers, $buyer] = abstractFixture();

    $this->actingAs($buyer)
        ->post(route('abstracts.generate'), ['rfq_id' => $rfq->id])
        ->assertRedirect();

    $abstract = AbstractOfCanvass::firstOrFail();

    expect($abstract->status)->toBe(AbstractStatus::Draft)
        ->and($abstract->items)->toHaveCount(2)
        ->and((float) $abstract->items->first()->lowest_price)->toBe(90.0)
        ->and((float) $abstract->items->first()->lowest_compliant_price)->toBe(90.0)
        ->and($abstract->awards->pluck('supplier_id')->all())->toBe([$suppliers[2]->id]);
});

it('requires justification when recommending a higher-priced supplier', function () {
    [$rfq, $suppliers, $buyer] = abstractFixture();

    $this->actingAs($buyer)
        ->post(route('abstracts.generate'), ['rfq_id' => $rfq->id])
        ->assertRedirect();

    $abstract = AbstractOfCanvass::firstOrFail();
    $selected = $abstract->items->first()->selected_quotation_item_id;
    $higher = QuotationItem::query()
        ->where('rfq_item_id', $abstract->items->first()->rfq_item_id)
        ->where('unit_price', 100)
        ->firstOrFail();

    $payload = [
        'award_type' => 'single',
        'selections' => [
            $abstract->items[0]->id => $higher->id,
            $abstract->items[1]->id => $abstract->items[1]->selected_quotation_item_id,
        ],
    ];

    expect($selected)->not->toBe($higher->id);

    $this->actingAs($buyer)
        ->put(route('abstracts.update', $abstract), $payload)
        ->assertSessionHasErrors('justification');

    $this->actingAs($buyer)
        ->put(route('abstracts.update', $abstract), $payload + [
            'justification' => 'Shorter delivery lead time.',
            'recommendation' => 'Supplier 0',
        ])
        ->assertRedirect();

    expect($abstract->fresh()->awards->first()->supplier_id)
        ->toBe($suppliers[0]->id);
});

it('supports split awards across different suppliers', function () {
    [$rfq, $suppliers, $buyer] = abstractFixture();

    $this->actingAs($buyer)
        ->post(route('abstracts.generate'), ['rfq_id' => $rfq->id])
        ->assertRedirect();

    $abstract = AbstractOfCanvass::firstOrFail();
    $rfqItems = $rfq->items->all();

    $firstSupplierItem = QuotationItem::query()
        ->where('rfq_item_id', $rfqItems[0]->id)
        ->where('unit_price', 100)
        ->firstOrFail();
    $secondSupplierItem = QuotationItem::query()
        ->where('rfq_item_id', $rfqItems[1]->id)
        ->where('unit_price', 30)
        ->firstOrFail();

    $this->actingAs($buyer)
        ->put(route('abstracts.update', $abstract), [
            'award_type' => 'split',
            'justification' => 'Split to meet delivery requirements.',
            'selections' => [
                $abstract->items[0]->id => $firstSupplierItem->id,
                $abstract->items[1]->id => $secondSupplierItem->id,
            ],
        ])
        ->assertRedirect();

    expect($abstract->fresh()->award_type)->toBe(AwardType::Split)
        ->and($abstract->fresh()->awards)->toHaveCount(2);
});

it('locks the abstract after submission and prints the comparison', function () {
    [$rfq, $suppliers, $buyer] = abstractFixture();

    $this->actingAs($buyer)
        ->post(route('abstracts.generate'), ['rfq_id' => $rfq->id])
        ->assertRedirect();

    $abstract = AbstractOfCanvass::firstOrFail();

    $this->actingAs($buyer)
        ->get(route('abstracts.print', $abstract))
        ->assertOk()
        ->assertSee($abstract->number)
        ->assertSee('Supplier 0');

    $this->actingAs($buyer)
        ->post(route('abstracts.submit', $abstract))
        ->assertRedirect();

    expect($abstract->fresh()->status)->toBe(AbstractStatus::Submitted);

    $this->actingAs($buyer)
        ->put(route('abstracts.update', $abstract), ['award_type' => 'single', 'selections' => []])
        ->assertSessionHasErrors();
});

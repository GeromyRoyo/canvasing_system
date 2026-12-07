<?php

use App\Enums\AccreditationStatus;
use App\Enums\DocumentReviewStatus;
use App\Enums\SupplierStatus;
use App\Models\Supplier;
use App\Models\SupplierDocument;
use App\Models\User;
use App\Support\Roles;
use App\Support\SupplierDocumentTypes;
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

function reviewBuyer(): User
{
    $user = User::factory()->create();
    $user->assignRole(Roles::BUYER);

    return $user;
}

function reviewRequestor(): User
{
    $user = User::factory()->create();
    $user->assignRole(Roles::REQUESTOR);

    return $user;
}

function reviewSupplier(): Supplier
{
    return Supplier::create([
        'business_name' => 'Stock List Supplier',
        'email' => 'stock@supplier.test',
        'status' => SupplierStatus::Active,
        'accreditation_status' => AccreditationStatus::Accredited,
    ]);
}

it('offers Available Stock Items in the supplier registration form', function () {
    $this->actingAs(reviewBuyer())
        ->get(route('suppliers.create'))
        ->assertOk()
        ->assertSee(SupplierDocumentTypes::STOCK_ITEMS);
});

it('accepts an available stock items document on registration', function () {
    Storage::fake('local');

    $file = UploadedFile::fake()->create('stock-list.pdf', 100, 'application/pdf');

    $this->actingAs(reviewBuyer())
        ->post(route('suppliers.store'), [
            'business_name' => 'Stock List Supplier',
            'category_ids' => [],
            'documents' => [[
                'type' => SupplierDocumentTypes::STOCK_ITEMS,
                'file' => $file,
            ]],
        ])
        ->assertRedirect();

    $document = SupplierDocument::firstOrFail();

    expect($document->type)->toBe(SupplierDocumentTypes::STOCK_ITEMS)
        ->and($document->review_status)->toBe(DocumentReviewStatus::Pending)
        ->and(Storage::disk('local')->exists($document->file_path))->toBeTrue();
});

it('lets a buyer verify or reject a stock list and shows the decision', function () {
    $supplier = reviewSupplier();
    $document = SupplierDocument::create([
        'supplier_id' => $supplier->id,
        'type' => SupplierDocumentTypes::STOCK_ITEMS,
        'file_path' => 'suppliers/1/stock.pdf',
        'original_name' => 'stock.pdf',
    ]);

    $this->actingAs(reviewBuyer())
        ->post(route('suppliers.documents.review', $document), [
            'review_status' => 'approved',
            'review_notes' => 'Stock list verified.',
        ])
        ->assertRedirect(route('suppliers.show', $supplier));

    expect($document->fresh()->review_status)->toBe(DocumentReviewStatus::Approved)
        ->and($document->fresh()->review_notes)->toBe('Stock list verified.')
        ->and($document->fresh()->reviewed_by)->not->toBeNull();

    $this->actingAs(reviewBuyer())
        ->get(route('suppliers.show', $supplier))
        ->assertOk()
        ->assertSee('Stock list verified.');

    $this->actingAs(reviewBuyer())
        ->post(route('suppliers.documents.review', $document), [
            'review_status' => 'rejected',
            'review_notes' => 'Prices missing.',
        ])
        ->assertRedirect();

    expect($document->fresh()->review_status)->toBe(DocumentReviewStatus::Rejected);
});

it('blocks unauthorized users from reviewing documents', function () {
    $document = SupplierDocument::create([
        'supplier_id' => reviewSupplier()->id,
        'type' => SupplierDocumentTypes::STOCK_ITEMS,
        'file_path' => 'suppliers/1/stock.pdf',
        'original_name' => 'stock.pdf',
    ]);

    $this->actingAs(reviewRequestor())
        ->post(route('suppliers.documents.review', $document), ['review_status' => 'approved'])
        ->assertForbidden();

    $this->actingAs(reviewRequestor())
        ->get(route('suppliers.reviews'))
        ->assertForbidden();
});

it('lists pending documents in the review queue', function () {
    $supplier = reviewSupplier();

    $pending = SupplierDocument::create([
        'supplier_id' => $supplier->id,
        'type' => SupplierDocumentTypes::STOCK_ITEMS,
        'file_path' => 'suppliers/1/stock.pdf',
        'original_name' => 'stock-list.pdf',
    ]);

    SupplierDocument::create([
        'supplier_id' => $supplier->id,
        'type' => SupplierDocumentTypes::BUSINESS_PERMIT,
        'file_path' => 'suppliers/1/permit.pdf',
        'original_name' => 'permit.pdf',
        'review_status' => DocumentReviewStatus::Approved,
    ]);

    $this->actingAs(reviewBuyer())
        ->get(route('suppliers.reviews', ['status' => 'pending']))
        ->assertOk()
        ->assertSee('stock-list.pdf')
        ->assertDontSee('permit.pdf');
});

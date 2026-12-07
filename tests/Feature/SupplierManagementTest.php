<?php

use App\Enums\AccreditationStatus;
use App\Models\AuditLog;
use App\Models\Supplier;
use App\Models\SupplierCategory;
use App\Models\User;
use App\Support\Roles;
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

function supplierUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function supplierPayload(SupplierCategory $category, ?UploadedFile $file = null): array
{
    $payload = [
        'business_name' => 'Test Office Supply',
        'trade_name' => 'Test Supply',
        'registration_no' => 'REG-1234',
        'contact_person' => 'Juan Dela Cruz',
        'email' => 'sales@testsupply.test',
        'phone' => '075 555 0001',
        'address' => 'Rizal Street',
        'city' => 'Villasis',
        'province' => 'Pangasinan',
        'category_ids' => [$category->id],
    ];

    if ($file !== null) {
        $payload['documents'] = [
            ['type' => 'Business permit', 'file' => $file],
        ];
    }

    return $payload;
}

it('lets a buyer register a supplier with categories and a document', function () {
    Storage::fake('local');

    $category = SupplierCategory::create(['name' => 'Office Supplies']);
    $file = UploadedFile::fake()->create('permit.pdf', 100, 'application/pdf');

    $this->actingAs(supplierUser(Roles::BUYER))
        ->post(route('suppliers.store'), supplierPayload($category, $file))
        ->assertRedirect();

    $supplier = Supplier::firstOrFail();

    expect($supplier->accreditation_status)->toBe(AccreditationStatus::Pending)
        ->and($supplier->categories)->toHaveCount(1)
        ->and($supplier->documents)->toHaveCount(1)
        ->and(Storage::disk('local')->exists($supplier->documents->first()->file_path))->toBeTrue()
        ->and(AuditLog::where('action', 'supplier.created')->count())->toBe(1);
});

it('restricts supplier management to permitted roles', function () {
    $category = SupplierCategory::create(['name' => 'Office Supplies']);
    $payload = supplierPayload($category);

    $this->actingAs(supplierUser(Roles::REQUESTOR))
        ->post(route('suppliers.store'), $payload)
        ->assertForbidden();

    $this->actingAs(supplierUser(Roles::VENDOR))
        ->get(route('suppliers.index'))
        ->assertForbidden();

    $this->actingAs(supplierUser(Roles::REQUESTOR))
        ->get(route('suppliers.index'))
        ->assertOk();
});

it('filters suppliers by category and accreditation status', function () {
    $category = SupplierCategory::create(['name' => 'Office Supplies']);
    $other = SupplierCategory::create(['name' => 'Furniture']);

    $this->actingAs(supplierUser(Roles::BUYER))
        ->post(route('suppliers.store'), supplierPayload($category))
        ->assertRedirect();

    $this->actingAs(supplierUser(Roles::BUYER))
        ->post(route('suppliers.store'), [
            ...supplierPayload($other),
            'business_name' => 'Second Supplier',
            'registration_no' => 'REG-5678',
        ])
        ->assertRedirect();

    $second = Supplier::where('business_name', 'Second Supplier')->firstOrFail();
    $this->actingAs(supplierUser(Roles::BUYER))
        ->post(route('suppliers.accredit', $second), ['accreditation_status' => 'accredited'])
        ->assertRedirect();

    $this->actingAs(supplierUser(Roles::REQUESTOR))
        ->get(route('suppliers.index', ['category' => $other->id, 'status' => 'accredited']))
        ->assertOk()
        ->assertSee('Second Supplier')
        ->assertDontSee('Test Office Supply');
});

it('downloads and removes supporting documents', function () {
    Storage::fake('local');

    $category = SupplierCategory::create(['name' => 'Office Supplies']);
    $file = UploadedFile::fake()->create('permit.pdf', 100, 'application/pdf');

    $this->actingAs(supplierUser(Roles::BUYER))
        ->post(route('suppliers.store'), supplierPayload($category, $file))
        ->assertRedirect();

    $document = Supplier::firstOrFail()->documents->firstOrFail();

    $this->actingAs(supplierUser(Roles::REQUESTOR))
        ->get(route('suppliers.documents.download', $document))
        ->assertOk();

    $this->actingAs(supplierUser(Roles::BUYER))
        ->delete(route('suppliers.documents.destroy', $document))
        ->assertRedirect();

    expect(Storage::disk('local')->exists($document->file_path))->toBeFalse()
        ->and(Supplier::firstOrFail()->documents)->toHaveCount(0);
});

it('validates duplicate business names', function () {
    $category = SupplierCategory::create(['name' => 'Office Supplies']);

    $this->actingAs(supplierUser(Roles::BUYER))
        ->post(route('suppliers.store'), supplierPayload($category))
        ->assertRedirect();

    $this->actingAs(supplierUser(Roles::BUYER))
        ->post(route('suppliers.store'), supplierPayload($category))
        ->assertSessionHasErrors('business_name');
});

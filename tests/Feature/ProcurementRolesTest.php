<?php

use App\Models\User;
use App\Support\Permissions;
use App\Support\Roles;
use Database\Seeders\ProcurementRolesSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

it('seeds all procurement roles and permissions', function () {
    $this->seed(ProcurementRolesSeeder::class);

    expect(Role::count())->toBe(count(Roles::all()))
        ->and(Permission::count())->toBe(count(Permissions::all()))
        ->and(Role::findByName(Roles::SYSTEM_ADMINISTRATOR)->permissions->count())
        ->toBe(count(Permissions::all()));
});

it('assigns the new roles to the preserved demo accounts', function () {
    $this->seed(UserSeeder::class);
    $this->seed(ProcurementRolesSeeder::class);

    $head = User::query()->where('email', 'head@canvass.test')->firstOrFail();
    $member = User::query()->where('email', 'member@canvass.test')->firstOrFail();

    expect($head->hasRole(Roles::SYSTEM_ADMINISTRATOR))->toBeTrue()
        ->and($head->can(Permissions::USERS_MANAGE))->toBeTrue()
        ->and($head->can(Permissions::PURCHASE_REQUESTS_APPROVE))->toBeTrue()
        ->and($member->hasRole(Roles::REQUESTOR))->toBeTrue()
        ->and($member->can(Permissions::PURCHASE_REQUESTS_CREATE))->toBeTrue()
        ->and($member->cannot(Permissions::SUPPLIERS_CREATE))->toBeTrue();

    $buyer = User::query()->where('email', 'member2@canvass.test')->firstOrFail();

    expect($buyer->hasRole(Roles::BUYER))->toBeTrue()
        ->and($buyer->can(Permissions::SUPPLIERS_CREATE))->toBeTrue();
});

it('guards procurement routes with the permission middleware', function () {
    $this->seed(ProcurementRolesSeeder::class);

    Route::middleware(['auth', 'permission:'.Permissions::SUPPLIERS_CREATE])
        ->get('/__permission_probe', fn () => response('allowed'));

    $requestor = User::factory()->create();
    $requestor->assignRole(Roles::REQUESTOR);

    $this->actingAs($requestor)
        ->get('/__permission_probe')
        ->assertForbidden();

    $buyer = User::factory()->create();
    $buyer->assignRole(Roles::BUYER);

    $this->actingAs($buyer)
        ->get('/__permission_probe')
        ->assertOk()
        ->assertSee('allowed');
});

it('sends vendor accounts to the vendor portal after login', function () {
    $this->seed(ProcurementRolesSeeder::class);

    $vendor = User::factory()->create(['password' => bcrypt('password')]);
    $vendor->assignRole(Roles::VENDOR);

    $this->post('/login', [
        'email' => $vendor->email,
        'password' => 'password',
    ])->assertRedirect(route('vendor.dashboard'));
});

it('gives vendors quotation access but no buyer permissions', function () {
    $this->seed(ProcurementRolesSeeder::class);

    $vendor = User::factory()->create();
    $vendor->assignRole(Roles::VENDOR);

    expect($vendor->can(Permissions::QUOTATIONS_SUBMIT))->toBeTrue()
        ->and($vendor->can(Permissions::RFQS_VIEW))->toBeTrue()
        ->and($vendor->cannot(Permissions::RFQS_CREATE))->toBeTrue()
        ->and($vendor->cannot(Permissions::ABSTRACTS_VIEW))->toBeTrue();
});

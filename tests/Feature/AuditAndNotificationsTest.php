<?php

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Notification;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\Procurement\AuditService;
use App\Services\Procurement\PurchaseRequestService;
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

function auditUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('records the acting user in an append-only audit entry', function () {
    $user = auditUser(Roles::SYSTEM_ADMINISTRATOR);
    $this->actingAs($user);

    $log = app(AuditService::class)->record('test.action');

    expect($log->user_name)->toBe($user->name)
        ->and($log->created_at)->not->toBeNull();

    expect(fn () => $log->update(['action' => 'rewritten']))
        ->toThrow(RuntimeException::class);

    expect(fn () => $log->delete())->toThrow(RuntimeException::class);

    expect(AuditLog::count())->toBe(1);
});

it('logs sign-ins', function () {
    $user = User::factory()->create(['password' => bcrypt('password')]);
    $user->assignRole(Roles::REQUESTOR);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect();

    expect(AuditLog::where('action', 'auth.login')->count())->toBe(1);
});

it('restricts the audit viewer to permitted roles', function () {
    $admin = auditUser(Roles::SYSTEM_ADMINISTRATOR);
    $requestor = auditUser(Roles::REQUESTOR);

    $log = app(AuditService::class)->record('purchase_request.created');

    $this->actingAs($requestor)
        ->get(route('audit-logs.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('audit-logs.index'))
        ->assertOk()
        ->assertSee('purchase_request.created');

    $this->actingAs($admin)
        ->get(route('audit-logs.show', $log))
        ->assertOk();
});

it('filters audit entries by action', function () {
    $admin = auditUser(Roles::SYSTEM_ADMINISTRATOR);
    $this->actingAs($admin);

    app(AuditService::class)->record('rfq.sent');
    app(AuditService::class)->record('quotation.submitted');

    $this->get(route('audit-logs.index', ['action' => 'rfq']))
        ->assertOk()
        ->assertSee('rfq.sent')
        ->assertDontSee('>quotation.submitted</span>', false);
});

it('lists notifications and marks them read for their owner only', function () {
    $owner = auditUser(Roles::REQUESTOR);
    $other = auditUser(Roles::REQUESTOR);

    $notification = Notification::create([
        'user_id' => $owner->id,
        'type' => 'approval.approved',
        'title' => 'Request approved',
        'message' => 'PR-2026-0001 was approved.',
    ]);

    $this->actingAs($owner)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Request approved');

    $this->actingAs($other)
        ->post(route('notifications.read', $notification))
        ->assertForbidden();

    $this->actingAs($owner)
        ->post(route('notifications.read', $notification))
        ->assertRedirect();

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('notifies department heads when a purchase request is submitted', function () {
    $head = auditUser(Roles::DEPARTMENT_HEAD);
    $requestor = auditUser(Roles::REQUESTOR);
    $department = Department::create(['name' => 'Administration']);

    $this->actingAs($requestor);

    app(PurchaseRequestService::class)->create([
        'department_id' => $department->id,
        'purpose' => 'Office supplies',
        'items' => [[
            'item_name' => 'Bond Paper',
            'quantity' => 10,
            'unit' => 'ream',
            'estimated_unit_price' => 100,
        ]],
    ], $requestor);

    $request = PurchaseRequest::firstOrFail();
    app(PurchaseRequestService::class)->submit($request);

    expect(Notification::query()
        ->where('user_id', $head->id)
        ->where('type', 'purchase_request.submitted')
        ->count())->toBe(1);
});

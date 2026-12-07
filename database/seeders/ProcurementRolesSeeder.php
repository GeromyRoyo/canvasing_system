<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ProcurementRolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $requestor = [
            Permissions::PURCHASE_REQUESTS_VIEW_OWN,
            Permissions::PURCHASE_REQUESTS_CREATE,
            Permissions::PURCHASE_REQUESTS_EDIT,
            Permissions::PURCHASE_REQUESTS_SUBMIT,
            Permissions::SUPPLIERS_VIEW,
            Permissions::QUOTATIONS_VIEW,
            Permissions::REPORTS_VIEW,
            Permissions::NOTIFICATIONS_VIEW,
        ];

        $buyer = [
            Permissions::PURCHASE_REQUESTS_VIEW_ALL,
            Permissions::SUPPLIERS_VIEW,
            Permissions::SUPPLIERS_CREATE,
            Permissions::SUPPLIERS_EDIT,
            Permissions::SUPPLIERS_ACCREDIT,
            Permissions::RFQS_VIEW,
            Permissions::RFQS_CREATE,
            Permissions::RFQS_EDIT,
            Permissions::RFQS_SEND,
            Permissions::QUOTATIONS_VIEW,
            Permissions::QUOTATIONS_VIEW_ALL,
            Permissions::QUOTATIONS_CREATE,
            Permissions::QUOTATIONS_EDIT,
            Permissions::QUOTATIONS_SUBMIT,
            Permissions::ABSTRACTS_VIEW,
            Permissions::ABSTRACTS_CREATE,
            Permissions::ABSTRACTS_EDIT,
            Permissions::ABSTRACTS_SUBMIT,
            Permissions::ABSTRACTS_DECIDE,
            Permissions::PURCHASE_ORDERS_VIEW,
            Permissions::PURCHASE_ORDERS_CREATE,
            Permissions::PURCHASE_ORDERS_PRINT,
            Permissions::REPORTS_VIEW,
            Permissions::NOTIFICATIONS_VIEW,
        ];

        $vendor = [
            Permissions::RFQS_VIEW,
            Permissions::QUOTATIONS_VIEW,
            Permissions::QUOTATIONS_CREATE,
            Permissions::QUOTATIONS_EDIT,
            Permissions::QUOTATIONS_SUBMIT,
            Permissions::NOTIFICATIONS_VIEW,
        ];

        $approver = [
            Permissions::PURCHASE_REQUESTS_VIEW_ALL,
            Permissions::PURCHASE_REQUESTS_APPROVE,
            Permissions::ABSTRACTS_VIEW,
            Permissions::ABSTRACTS_DECIDE,
            Permissions::APPROVALS_VIEW,
            Permissions::APPROVALS_DECIDE,
            Permissions::PURCHASE_ORDERS_VIEW,
            Permissions::REPORTS_VIEW,
            Permissions::AUDIT_LOGS_VIEW,
            Permissions::NOTIFICATIONS_VIEW,
        ];

        $administrator = Permissions::all();

        $assignments = [
            Roles::REQUESTOR => $requestor,
            Roles::BUYER => $buyer,
            Roles::VENDOR => $vendor,
            Roles::APPROVER => $approver,
            Roles::DEPARTMENT_HEAD => $approver,
            Roles::PURCHASING_MANAGER => $approver,
            Roles::FINANCE_OFFICER => $approver,
            Roles::GENERAL_MANAGER => $approver,
            Roles::SYSTEM_ADMINISTRATOR => $administrator,
        ];

        foreach ($assignments as $roleName => $permissions) {
            Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Preserve the legacy Head/Member accounts while giving them the new
        // procurement roles. The old single `role` column stays untouched.
        User::query()->where('email', 'head@canvass.test')->first()
            ?->syncRoles([
                Roles::SYSTEM_ADMINISTRATOR,
                Roles::APPROVER,
                Roles::DEPARTMENT_HEAD,
                Roles::PURCHASING_MANAGER,
                Roles::FINANCE_OFFICER,
                Roles::GENERAL_MANAGER,
            ]);

        User::query()->where('email', 'member@canvass.test')->first()
            ?->syncRoles([Roles::REQUESTOR]);

        User::query()->where('email', 'member2@canvass.test')->first()
            ?->syncRoles([Roles::REQUESTOR, Roles::BUYER]);

        User::query()->where('email', 'vendor@canvass.test')->first()
            ?->syncRoles([Roles::VENDOR]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

<?php

use App\Models\Budget;
use App\Models\Department;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\ProcurementSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('creates the procurement tables alongside the legacy canvass tables', function () {
    $tables = [
        'departments', 'budgets', 'suppliers', 'supplier_categories',
        'supplier_category_supplier', 'supplier_documents',
        'purchase_requests', 'purchase_request_items',
        'rfqs', 'rfq_items', 'rfq_suppliers',
        'quotations', 'quotation_items', 'quotation_documents',
        'abstracts_of_canvass', 'abstract_items', 'supplier_awards', 'supplier_award_items',
        'approval_workflows', 'approval_steps', 'approval_records',
        'purchase_orders', 'purchase_order_items',
        'notifications', 'audit_logs', 'system_settings',
        'users', 'items', 'stores', 'canvasses',
    ];

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Missing table: {$table}");
    }
});

it('links a purchase request to its department, budget and items', function () {
    $department = Department::create(['name' => 'Administration', 'code' => 'ADM']);
    $user = User::factory()->create(['department_id' => $department->id]);
    $budget = Budget::create([
        'department_id' => $department->id,
        'code' => 'GENERAL',
        'fiscal_year' => 2026,
        'allocated_amount' => 500000,
    ]);

    $request = PurchaseRequest::create([
        'number' => 'PR-2026-0001',
        'department_id' => $department->id,
        'requestor_id' => $user->id,
        'budget_id' => $budget->id,
        'purpose' => 'Office supplies',
    ]);

    PurchaseRequestItem::create([
        'purchase_request_id' => $request->id,
        'item_name' => 'Bond Paper A4',
        'quantity' => 10,
        'unit' => 'ream',
        'estimated_unit_price' => 250,
        'estimated_total' => 2500,
    ]);

    expect($request->department->id)->toBe($department->id)
        ->and($request->budget->id)->toBe($budget->id)
        ->and($request->items)->toHaveCount(1)
        ->and($user->department->id)->toBe($department->id)
        ->and($budget->remainingAmount())->toBe(500000.0);
});

it('seeds configurable procurement defaults', function () {
    $this->seed(ProcurementSettingsSeeder::class);

    expect(SystemSetting::get('min_valid_quotations'))->toBe('3')
        ->and(SystemSetting::get('require_non_lowest_justification'))->toBe('1')
        ->and(SystemSetting::get('approval_level_2'))->toBe('200000');
});

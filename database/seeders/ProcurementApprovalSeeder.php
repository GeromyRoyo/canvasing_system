<?php

namespace Database\Seeders;

use App\Models\ApprovalStep;
use App\Models\ApprovalWorkflow;
use App\Models\SystemSetting;
use App\Services\Procurement\ApprovalWorkflowService;
use App\Support\Roles;
use Illuminate\Database\Seeder;

class ProcurementApprovalSeeder extends Seeder
{
    public function run(): void
    {
        $level1 = $this->threshold('approval_level_1', 50000);
        $level2 = $this->threshold('approval_level_2', 200000);
        $level3 = $this->threshold('approval_level_3', 1000000);

        $bands = [
            [0, $level1],
            [$level1, $level2],
            [$level2, $level3],
            [$level3, null],
        ];

        foreach ($bands as $index => [$min, $max]) {
            $this->workflow(
                ApprovalWorkflowService::TYPE_PURCHASE_REQUEST,
                'Purchase request approval level '.($index + 1),
                $min,
                $max,
                array_slice([
                    [Roles::DEPARTMENT_HEAD, 'Department Head review'],
                    [Roles::PURCHASING_MANAGER, 'Purchasing Manager review'],
                    [Roles::FINANCE_OFFICER, 'Finance Officer review'],
                    [Roles::GENERAL_MANAGER, 'General Manager approval'],
                ], 0, $index + 1),
            );

            $this->workflow(
                ApprovalWorkflowService::TYPE_ABSTRACT,
                'Abstract of Canvass approval level '.($index + 1),
                $min,
                $max,
                array_slice([
                    [Roles::PURCHASING_MANAGER, 'Purchasing review'],
                    [Roles::FINANCE_OFFICER, 'Finance review'],
                    [Roles::GENERAL_MANAGER, 'Management approval'],
                ], 0, max(1, $index)),
            );
        }
    }

    private function threshold(string $key, int $default): float
    {
        $value = SystemSetting::get($key);

        return $value === null || $value === '' ? $default : (float) $value;
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $steps
     */
    private function workflow(string $type, string $name, float $min, ?float $max, array $steps): void
    {
        $workflow = ApprovalWorkflow::query()->firstOrCreate(
            ['applicable_type' => $type, 'min_amount' => $min],
            ['name' => $name, 'max_amount' => $max, 'is_active' => true],
        );

        foreach ($steps as $index => [$role, $label]) {
            ApprovalStep::query()->updateOrCreate(
                ['approval_workflow_id' => $workflow->id, 'step_order' => $index + 1],
                ['label' => $label, 'role' => $role, 'is_active' => true],
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class ProcurementSettingsSeeder extends Seeder
{
    /**
     * Configurable defaults. Values can be changed later from Management →
     * System Settings; no procurement rule is hard-coded in the UI.
     */
    public function run(): void
    {
        $settings = [
            ['key' => 'min_valid_quotations', 'value' => '3', 'group' => 'procurement', 'description' => 'Valid quotations required before an Abstract of Canvass can be generated.'],
            ['key' => 'allow_sole_source', 'value' => '1', 'group' => 'procurement', 'description' => 'Allow documented sole-source exceptions to the minimum quote rule.'],
            ['key' => 'allow_late_submission', 'value' => '0', 'group' => 'procurement', 'description' => 'Allow quotations after the RFQ deadline (documented exception).'],
            ['key' => 'require_non_lowest_justification', 'value' => '1', 'group' => 'procurement', 'description' => 'Require written justification when recommending a non-lowest compliant bidder.'],
            ['key' => 'allow_split_award', 'value' => '1', 'group' => 'procurement', 'description' => 'Allow different suppliers to win different line items.'],
            ['key' => 'lock_finalized_records', 'value' => '1', 'group' => 'procurement', 'description' => 'Lock approved PRs, abstracts and purchase orders against direct edits.'],
            ['key' => 'approval_level_1', 'value' => '50000', 'group' => 'approval', 'description' => 'Amount up to which a Department Head may approve.'],
            ['key' => 'approval_level_2', 'value' => '200000', 'group' => 'approval', 'description' => 'Amount up to which a Purchasing Manager may approve.'],
            ['key' => 'approval_level_3', 'value' => '1000000', 'group' => 'approval', 'description' => 'Amount up to which a Finance Officer may approve.'],
            ['key' => 'approval_level_4', 'value' => '', 'group' => 'approval', 'description' => 'Amount above which the General Manager must approve (no upper limit).'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting,
            );
        }
    }
}

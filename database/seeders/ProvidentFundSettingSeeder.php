<?php

namespace Database\Seeders;

use App\Models\ProvidentFundSetting;
use Illuminate\Database\Seeder;

class ProvidentFundSettingSeeder extends Seeder
{
    public function run(): void
    {
        if (ProvidentFundSetting::count() === 0) {
            ProvidentFundSetting::create([
                'employee_contribution_percent' => 10.00,
                'company_contribution_percent'  => 10.00,
                'is_active'                     => true,
            ]);
        }
    }
}
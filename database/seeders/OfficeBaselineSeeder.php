<?php

namespace Database\Seeders;

use App\Models\CashAccount;
use App\Models\Department;
use App\Models\Designation;
use App\Models\DiscountPolicy;
use App\Models\ExpenseCategory;
use App\Models\KpiDefinition;
use App\Models\LeaveType;
use App\Models\OfficeSetting;
use App\Models\Role;
use Illuminate\Database\Seeder;

class OfficeBaselineSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            'TAX' => 'Tax',
            'OPS' => 'Operations',
            'FIN' => 'Finance',
            'HR' => 'Human Resources',
            'MKT' => 'Marketing',
            'ADM' => 'Administration',
        ];
        foreach ($departments as $code => $name) {
            $department = Department::query()->updateOrCreate(['code' => $code], ['name' => $name]);
            Designation::query()->firstOrCreate([
                'department_id' => $department->id,
                'name' => $name.' Officer',
            ]);
        }

        $roles = Role::query()->pluck('id', 'slug');
        $bands = [
            ['No approval', '0.00', '0.00', null, true, false, 1],
            ['Up to 5% — Operations Manager', '0.01', '5.00', 'operations_manager', false, false, 2],
            ['5% to 15% — Operations Manager', '5.01', '15.00', 'operations_manager', false, false, 3],
            ['5% to 15% — Tax Lead', '5.01', '15.00', 'tax_lead', false, false, 4],
            ['15% to 25% — Managing Partner', '15.01', '25.00', 'managing_partner', false, false, 5],
            ['Above 25% — Managing Partner', '25.01', '100.00', 'managing_partner', false, true, 6],
        ];
        foreach ($bands as [$name, $min, $max, $role, $auto, $justification, $sort]) {
            DiscountPolicy::query()->updateOrCreate(
                ['name' => $name],
                [
                    'min_percent' => $min,
                    'max_percent' => $max,
                    'approver_role_id' => $role ? $roles[$role] : null,
                    'auto_approve' => $auto,
                    'justification_required' => $justification,
                    'sort' => $sort,
                ],
            );
        }

        foreach ([
            'productivity' => ['40.00', 'Standard service value credited, completed services and backlog'],
            'quality' => ['25.00', 'Rework, reviewer findings and checklist completion'],
            'timeliness' => ['15.00', 'On-time completion and delay causes'],
            'client_service' => ['10.00', 'Follow-up and validated client feedback'],
            'conduct' => ['10.00', 'Confidentiality, handover and teamwork'],
        ] as $category => [$weight, $description]) {
            KpiDefinition::query()->updateOrCreate(
                ['role_id' => null, 'category' => $category],
                ['weight' => $weight, 'description' => $description],
            );
        }

        foreach ([['Annual', 'annual', 14], ['Sick', 'sick', 8], ['Casual', 'casual', 10]] as [$name, $code, $quota]) {
            LeaveType::query()->updateOrCreate(['code' => $code], ['name' => $name, 'annual_quota' => $quota, 'paid' => true]);
        }

        CashAccount::query()->updateOrCreate(['name' => 'Cash on hand'], ['type' => 'cash', 'opening_balance' => 0, 'active' => true]);
        CashAccount::query()->updateOrCreate(['name' => 'Bank account'], ['type' => 'bank', 'opening_balance' => 0, 'active' => true]);

        foreach (['Office supplies', 'Utilities', 'Travel', 'Professional fees', 'Petty cash'] as $name) {
            ExpenseCategory::query()->firstOrCreate(['name' => $name]);
        }

        foreach ([
            'firm_name' => 'Bindrule',
            'currency' => 'PKR',
            'country' => 'Pakistan',
            'timezone' => 'Asia/Karachi',
        ] as $key => $value) {
            OfficeSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}

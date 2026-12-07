<?php

namespace Database\Seeders;

use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceFeeVersion;
use Illuminate\Database\Seeder;

class ServiceCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $category = ServiceCategory::query()->updateOrCreate(
            ['code' => 'TAX'],
            ['name' => 'Individual tax', 'active' => true],
        );

        $services = [
            ['SAL-RET', 'Salaried Person Tax Return', 3000, true],
            ['FRL-RET', 'Freelancer Tax Return', 5000, true],
            ['BUS-RET', 'Business Individual Tax Return', 8000, true],
            ['WST-PREP', 'Wealth Statement Preparation', 2000, true],
            ['NTN-REG', 'NTN Registration', 2000, false],
            ['WST-REC', 'Wealth Statement Reconciliation', 3000, true],
            ['RET-REV', 'Return Revision', 5000, true],
            ['TAX-ADV', 'Tax Advisory Consultation', 3000, false],
            ['OVS-RET', 'Overseas Pakistani Tax Return', 8000, true],
            ['PROP-ADV', 'Property Tax Advisory', 5000, true],
            ['REFUND', 'Tax Refund Assistance', 5000, true],
            ['FBR-UPD', 'FBR Profile Update', 1500, false],
        ];

        $checklist = [
            'CNIC / identity information',
            'Salary certificate or employment income evidence',
            'Bank statement or profit certificate',
            'Withholding tax certificates',
            'Prior return or wealth statement',
            'Other supporting evidence (optional)',
        ];

        foreach ($services as [$code, $name, $fee, $review]) {
            $service = Service::query()->updateOrCreate(
                ['code' => $code],
                [
                    'category_id' => $category->id,
                    'name' => $name,
                    'description' => 'Illustrative Phase 1 service. Fees are examples until management approves a tariff.',
                    'active' => true,
                    'requires_review' => $review,
                    'credit_enabled' => true,
                    'turnaround_days' => 7,
                ],
            );

            ServiceFeeVersion::query()->updateOrCreate(
                ['service_id' => $service->id, 'version' => 1],
                [
                    'amount' => $fee,
                    'currency' => 'PKR',
                    'effective_from' => '2026-07-01',
                    'is_current' => ! $service->feeVersions()->where('is_current', true)->where('version', '!=', 1)->exists(),
                ],
            );

            $template = ChecklistTemplate::query()->firstOrCreate(
                ['service_id' => $service->id, 'name' => $name.' checklist'],
                ['active' => true, 'tax_year_label' => '2026'],
            );

            if ($template->items()->count() === 0) {
                foreach ($checklist as $index => $label) {
                    ChecklistTemplateItem::query()->create([
                        'template_id' => $template->id,
                        'label' => $label,
                        'required' => ! str_contains($label, 'optional'),
                        'sort' => $index + 1,
                    ]);
                }
            }
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceFeeVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('services.view'), 403);

        return view('services.index', [
            'services' => Service::query()->with(['category', 'currentFee'])->orderBy('name')->get(),
            'categories' => ServiceCategory::query()->orderBy('name')->get(),
            'canManage' => auth()->user()->hasPermission('services.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('services.manage'), 403);
        $data = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'code' => ['required', 'string', 'max:40', 'unique:services,code'],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'amount' => ['required', 'numeric', 'min:0'],
            'turnaround_days' => ['required', 'integer', 'min:1', 'max:365'],
            'requires_review' => ['nullable', 'boolean'],
            'checklist' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($data) {
            $service = Service::query()->create([
                'category_id' => $data['category_id'],
                'code' => strtoupper($data['code']),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'active' => true,
                'requires_review' => (bool) ($data['requires_review'] ?? false),
                'credit_enabled' => true,
                'turnaround_days' => $data['turnaround_days'],
            ]);
            ServiceFeeVersion::query()->create([
                'service_id' => $service->id,
                'version' => 1,
                'amount' => $data['amount'],
                'currency' => 'PKR',
                'effective_from' => now()->toDateString(),
                'is_current' => true,
            ]);
            $this->storeChecklist($service, $data['checklist'] ?? '');
        });

        return back()->with('status', 'Service added. Existing cases keep their own fee snapshot.');
    }

    public function updateFee(Request $request, Service $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('services.manage'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($service, $data) {
            $current = $service->feeVersions()->where('is_current', true)->first();
            $version = (int) $service->feeVersions()->max('version') + 1;
            if ($current) {
                $current->update([
                    'is_current' => false,
                    'effective_to' => $data['effective_from'],
                ]);
            }
            ServiceFeeVersion::query()->create([
                'service_id' => $service->id,
                'version' => $version,
                'amount' => $data['amount'],
                'currency' => 'PKR',
                'effective_from' => $data['effective_from'],
                'is_current' => true,
            ]);
        });

        return back()->with('status', 'A new fee version is now current. Historical cases were not rewritten.');
    }

    private function storeChecklist(Service $service, string $checklist): void
    {
        $lines = collect(preg_split('/\r\n|\r|\n/', $checklist) ?: [])
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();
        if ($lines->isEmpty()) {
            return;
        }

        $template = ChecklistTemplate::query()->create([
            'service_id' => $service->id,
            'name' => $service->name.' checklist',
            'active' => true,
        ]);
        foreach ($lines as $index => $line) {
            ChecklistTemplateItem::query()->create([
                'template_id' => $template->id,
                'label' => $line,
                'required' => ! str_ends_with($line, '(optional)'),
                'sort' => $index + 1,
            ]);
        }
    }
}

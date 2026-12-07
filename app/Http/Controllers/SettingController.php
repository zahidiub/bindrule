<?php

namespace App\Http\Controllers;

use App\Models\DiscountPolicy;
use App\Models\Holiday;
use App\Models\KpiDefinition;
use App\Models\OfficeSetting;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('settings.manage'), 403);

        return view('settings.index', [
            'settings' => OfficeSetting::query()->orderBy('key')->get(),
            'policies' => DiscountPolicy::query()->with('approverRole')->orderBy('sort')->get(),
            'roles' => Role::query()->orderBy('name')->get(),
            'holidays' => Holiday::query()->orderBy('holiday_date')->get(),
            'kpis' => KpiDefinition::query()->whereNull('role_id')->orderBy('category')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('settings.manage'), 403);
        $data = $request->validate([
            'settings' => ['nullable', 'array'],
            'settings.*' => ['nullable', 'string', 'max:500'],
            'holiday_name' => ['nullable', 'string', 'max:120'],
            'holiday_date' => ['nullable', 'date'],
            'kpi' => ['nullable', 'array'],
            'kpi.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        foreach ($data['settings'] ?? [] as $key => $value) {
            if (! is_string($key) || ! preg_match('/^[a-z0-9_\.]+$/', $key)) {
                continue;
            }
            OfficeSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        if (filled($data['holiday_name'] ?? null) && filled($data['holiday_date'] ?? null)) {
            Holiday::query()->updateOrCreate(
                ['holiday_date' => $data['holiday_date']],
                ['name' => $data['holiday_name']],
            );
        }

        foreach ($data['kpi'] ?? [] as $category => $weight) {
            if (! is_string($category)) {
                continue;
            }
            KpiDefinition::query()->whereNull('role_id')->where('category', $category)->update(['weight' => $weight]);
        }

        return back()->with('status', 'Settings saved.');
    }
}

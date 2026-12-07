<?php

namespace App\Http\Controllers;

use App\Models\ServiceCase;
use App\Services\AttributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AttributionController extends Controller
{
    public function store(Request $request, ServiceCase $serviceCase, AttributionService $attribution): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('attribution.finalize') || $request->user()->hasPermission('attribution.adjust'), 403);

        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.employee_id' => ['nullable', 'integer'],
            'lines.*.percentage' => ['nullable', 'numeric'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $attribution->finalize($serviceCase, $request->user(), $data['lines'], $data['reason'] ?? null);

        return back()->with('status', 'Service credit saved against the standard fee, not the discounted charge.');
    }
}

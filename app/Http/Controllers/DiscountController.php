<?php

namespace App\Http\Controllers;

use App\Models\DiscountRequest;
use App\Models\ServiceCase;
use App\Services\DiscountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiscountController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('discounts.view') || auth()->user()->hasPermission('discounts.approve'), 403);

        return view('discounts.index', [
            'requests' => DiscountRequest::query()->with(['serviceCase.client', 'requester', 'decider'])->latest()->paginate(20),
        ]);
    }

    public function store(Request $request, ServiceCase $serviceCase, DiscountService $discounts): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('discounts.request'), 403);
        $data = $request->validate([
            'percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $discounts->request($serviceCase, $request->user(), (string) $data['percent'], $data['reason']);

        return back()->with('status', 'Discount request recorded. Employee credit still uses the standard fee.');
    }

    public function decide(Request $request, DiscountRequest $discount, DiscountService $discounts): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected,returned'],
            'decision_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $discounts->decide($discount, $request->user(), $data['decision'], $data['decision_notes'] ?? null);

        return back()->with('status', 'Discount decision recorded.');
    }
}

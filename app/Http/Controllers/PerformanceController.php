<?php

namespace App\Http\Controllers;

use App\Models\AttributionLine;
use App\Models\Employee;
use App\Models\PerformanceReview;
use App\Models\PerformanceTarget;
use App\Services\PerformanceCalculator;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerformanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('performance.view_own') || $user->hasPermission('performance.view_team'), 403);
        $reviews = PerformanceReview::query()->with(['employee', 'reviewer'])->latest();
        if (! $user->hasPermission('performance.view_team') && $user->employee) {
            $reviews->where('employee_id', $user->employee->id);
        }

        $credit = '0.00';
        if ($user->employee) {
            AttributionLine::query()->where('employee_id', $user->employee->id)
                ->whereHas('set', fn ($query) => $query->where('status', 'finalized'))
                ->pluck('credit_amount')
                ->each(function ($amount) use (&$credit) {
                    $credit = Money::add($credit, $amount);
                });
        }

        return view('performance.index', [
            'reviews' => $reviews->paginate(20),
            'employees' => $user->hasPermission('performance.finalize')
                ? Employee::query()->whereIn('status', ['active', 'probation'])->orderBy('first_name')->get()
                : collect(),
            'ownCredit' => $credit,
            'targets' => $user->employee
                ? PerformanceTarget::query()->where('employee_id', $user->employee->id)->latest()->limit(6)->get()
                : collect(),
        ]);
    }

    public function store(Request $request, PerformanceCalculator $calculator): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('performance.finalize'), 403);
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'productivity' => ['required', 'numeric', 'min:0', 'max:100'],
            'quality' => ['required', 'numeric', 'min:0', 'max:100'],
            'timeliness' => ['required', 'numeric', 'min:0', 'max:100'],
            'client_service' => ['required', 'numeric', 'min:0', 'max:100'],
            'conduct' => ['required', 'numeric', 'min:0', 'max:100'],
            'comments' => ['nullable', 'string', 'max:2000'],
            'service_value_target' => ['nullable', 'numeric', 'min:0'],
        ]);

        $score = $calculator->score($data);
        $review = PerformanceReview::query()->create([
            'employee_id' => $data['employee_id'],
            'reviewer_id' => $request->user()->id,
            'period_start' => $data['period_start'],
            'period_end' => $data['period_end'],
            'productivity' => $data['productivity'],
            'quality' => $data['quality'],
            'timeliness' => $data['timeliness'],
            'client_service' => $data['client_service'],
            'conduct' => $data['conduct'],
            'weights' => $score['weights'],
            'total_score' => $score['total'],
            'rating' => $score['rating'],
            'comments' => $data['comments'] ?? null,
            'status' => 'draft',
        ]);

        if (filled($data['service_value_target'] ?? null)) {
            PerformanceTarget::query()->create([
                'employee_id' => $data['employee_id'],
                'period_type' => 'custom',
                'period_start' => $data['period_start'],
                'period_end' => $data['period_end'],
                'service_value_target' => $data['service_value_target'],
            ]);
        }

        return back()->with('status', 'Draft review '.$review->rating.' ('.$review->total_score.') saved. Service credit is separate from pay.');
    }

    public function finalize(PerformanceReview $review): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('performance.finalize'), 403);
        abort_if($review->status === 'finalized', 422);
        $review->update(['status' => 'finalized', 'finalized_at' => now()]);

        return back()->with('status', 'Performance review finalized.');
    }
}

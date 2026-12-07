<?php

namespace App\Http\Controllers;

use App\Enums\CaseStatus;
use App\Models\AttributionLine;
use App\Models\DiscountRequest;
use App\Models\Invoice;
use App\Models\LeaveRequest;
use App\Models\ServiceCase;
use App\Models\Task;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $employeeId = $user->employee?->id;

        $cases = ServiceCase::query()->visibleTo($user);
        $open = (clone $cases)->whereNotIn('status', [CaseStatus::Completed->value, CaseStatus::Cancelled->value])->count();
        $overdue = (clone $cases)->whereNotIn('status', [CaseStatus::Completed->value, CaseStatus::Cancelled->value])
            ->whereDate('target_on', '<', now()->toDateString())
            ->count();

        $myTasks = $employeeId
            ? Task::query()->where('assignee_employee_id', $employeeId)->whereIn('status', ['open', 'in_progress'])->orderBy('due_on')->limit(8)->get()
            : collect();

        $credit = '0.00';
        if ($employeeId) {
            AttributionLine::query()
                ->where('employee_id', $employeeId)
                ->whereHas('set', fn ($query) => $query->where('status', 'finalized')->where('finalized_at', '>=', now()->startOfMonth()))
                ->pluck('credit_amount')
                ->each(function ($amount) use (&$credit) {
                    $credit = Money::add($credit, $amount);
                });
        }

        $outstanding = '0.00';
        if ($user->hasPermission('billing.view') || $user->hasPermission('reports.finance') || $user->hasPermission('reports.management')) {
            Invoice::query()->where('status', '!=', 'void')->pluck('balance')->each(function ($amount) use (&$outstanding) {
                $outstanding = Money::add($outstanding, $amount);
            });
        }

        return view('dashboard', [
            'openCases' => $open,
            'overdueCases' => $overdue,
            'myTasks' => $myTasks,
            'monthCredit' => $credit,
            'outstanding' => $outstanding,
            'pendingDiscounts' => $user->hasPermission('discounts.approve')
                ? DiscountRequest::query()->where('status', 'pending')->count()
                : 0,
            'pendingLeave' => $user->hasPermission('hr.leave')
                ? LeaveRequest::query()->where('status', 'pending')->count()
                : 0,
            'notifications' => $user->unreadNotifications()->limit(8)->get(),
        ]);
    }

    public function readNotification(string $id): RedirectResponse
    {
        $notification = auth()->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return back();
    }
}

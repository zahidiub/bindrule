<?php

namespace App\Http\Controllers;

use App\Models\CashbookEntry;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.view') || $user->hasPermission('expenses.submit') || $user->hasPermission('expenses.approve'), 403);
        $expenses = Expense::query()->with(['category', 'employee'])->latest();
        if (! $user->hasPermission('finance.view') && ! $user->hasPermission('expenses.approve') && $user->employee) {
            $expenses->where('employee_id', $user->employee->id);
        }

        return view('expenses.index', [
            'expenses' => $expenses->paginate(20),
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('expenses.submit'), 403);
        abort_unless($request->user()->employee, 422, 'Your login is not linked to an employee record.');
        $data = $request->validate([
            'category_id' => ['required', 'exists:expense_categories,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'spent_on' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        Expense::query()->create($data + [
            'expense_no' => Sequence::next('expense', 'EXP'),
            'employee_id' => $request->user()->employee->id,
            'status' => 'submitted',
        ]);

        return back()->with('status', 'Expense submitted for approval.');
    }

    public function decide(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('expenses.approve'), 403);
        abort_if($expense->employee_id === $request->user()->employee?->id, 403, 'You cannot approve your own expense.');
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected,paid']]);
        $expense->update([
            'status' => $data['decision'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        if ($data['decision'] === 'paid') {
            $accountId = \App\Models\CashAccount::query()->where('type', 'cash')->value('id');
            if ($accountId) {
                CashbookEntry::query()->create([
                    'cash_account_id' => $accountId,
                    'entry_date' => now()->toDateString(),
                    'direction' => 'out',
                    'amount' => $expense->amount,
                    'category' => 'expense',
                    'description' => $expense->expense_no.' '.$expense->description,
                    'reference_type' => Expense::class,
                    'reference_id' => $expense->id,
                    'recorded_by' => $request->user()->id,
                ]);
            }
        }

        return back()->with('status', 'Expense '.$data['decision'].'.');
    }
}

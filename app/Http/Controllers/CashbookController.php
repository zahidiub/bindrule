<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\CashbookEntry;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashbookController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('finance.view'), 403);
        $accounts = CashAccount::query()->where('active', true)->get();
        $balances = [];
        foreach ($accounts as $account) {
            $balance = Money::of($account->opening_balance);
            foreach ($account->entries()->get(['direction', 'amount']) as $entry) {
                $balance = $entry->direction === 'in'
                    ? Money::add($balance, $entry->amount)
                    : Money::sub($balance, $entry->amount);
            }
            $balances[$account->id] = $balance;
        }

        return view('cashbook.index', [
            'accounts' => $accounts,
            'balances' => $balances,
            'entries' => CashbookEntry::query()->with(['account', 'recorder'])->latest('entry_date')->latest('id')->paginate(30),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('finance.manage'), 403);
        $data = $request->validate([
            'cash_account_id' => ['required', 'exists:cash_accounts,id'],
            'entry_date' => ['required', 'date'],
            'direction' => ['required', 'in:in,out'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'category' => ['required', 'string', 'max:40'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        CashbookEntry::query()->create($data + ['recorded_by' => $request->user()->id]);

        return back()->with('status', 'Cashbook entry recorded.');
    }
}

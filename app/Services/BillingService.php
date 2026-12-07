<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CashAccount;
use App\Models\CashbookEntry;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Models\ServiceCase;
use App\Models\User;
use App\Support\Money;
use App\Support\Sequence;
use Illuminate\Support\Facades\DB;

final class BillingService
{
    public function issue(ServiceCase $case, User $user): Invoice
    {
        if ($case->invoices()->where('status', '!=', 'void')->exists()) {
            throw new BusinessRuleException('This case already has an invoice. Void it before issuing another.');
        }

        if ($case->discountRequests()->where('status', 'pending')->exists()) {
            throw new BusinessRuleException('Resolve the pending discount before invoicing.');
        }

        return DB::transaction(function () use ($case, $user) {
            $invoice = Invoice::query()->create([
                'invoice_no' => Sequence::next('invoice', 'INV'),
                'client_id' => $case->client_id,
                'case_id' => $case->id,
                'standard_fee' => $case->standard_fee,
                'discount_amount' => $case->discount_amount,
                'net_charge' => $case->net_charge,
                'amount_paid' => '0.00',
                'amount_refunded' => '0.00',
                'balance' => $case->net_charge,
                'status' => Money::cmp($case->net_charge, '0') === 0 ? 'paid' : 'issued',
                'issued_on' => now()->toDateString(),
                'due_on' => now()->addDays(7)->toDateString(),
                'issued_by' => $user->id,
            ]);

            AuditLogger::record('invoice.issued', $invoice, 'Invoice '.$invoice->invoice_no.' issued.');

            return $invoice;
        });
    }

    public function receive(Invoice $invoice, User $user, string $amount, string $method, ?string $reference, string $date): Receipt
    {
        if ($invoice->status === 'void') {
            throw new BusinessRuleException('Cannot collect against a void invoice.');
        }

        $amount = Money::of($amount);
        if (Money::cmp($amount, '0') <= 0) {
            throw new BusinessRuleException('Receipt amount must be greater than zero.');
        }

        if (Money::cmp($amount, $invoice->balance) > 0) {
            throw new BusinessRuleException('Receipt cannot exceed the outstanding balance of '.Money::format($invoice->balance).'.');
        }

        if (! in_array($method, ['cash', 'bank', 'cheque', 'online'], true)) {
            throw new BusinessRuleException('Choose a valid payment method.');
        }

        return DB::transaction(function () use ($invoice, $user, $amount, $method, $reference, $date) {
            $receipt = Receipt::query()->create([
                'receipt_no' => Sequence::next('receipt', 'RCT'),
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'received_by' => $user->id,
                'received_on' => $date,
            ]);

            $account = $this->accountFor($method);
            CashbookEntry::query()->create([
                'cash_account_id' => $account->id,
                'entry_date' => $date,
                'direction' => 'in',
                'amount' => $amount,
                'category' => 'collection',
                'description' => 'Receipt '.$receipt->receipt_no.' for '.$invoice->invoice_no,
                'reference_type' => Receipt::class,
                'reference_id' => $receipt->id,
                'recorded_by' => $user->id,
            ]);

            $invoice->recalculate();
            AuditLogger::record('receipt.recorded', $receipt, 'Collected '.Money::format($amount).'.');

            return $receipt;
        });
    }

    public function credit(Invoice $invoice, User $user, string $amount, string $reason): CreditNote
    {
        if ($invoice->status === 'void') {
            throw new BusinessRuleException('Cannot credit a void invoice.');
        }

        $amount = Money::of($amount);
        if (Money::cmp($amount, '0') <= 0) {
            throw new BusinessRuleException('Credit amount must be greater than zero.');
        }

        $remainingObligation = Money::sub($invoice->net_charge, $invoice->amount_refunded);
        if (Money::cmp($amount, $remainingObligation) > 0) {
            throw new BusinessRuleException('Credit note cannot exceed the remaining charge.');
        }

        if (strlen(trim($reason)) < 8) {
            throw new BusinessRuleException('Record a reason for the credit note.');
        }

        return DB::transaction(function () use ($invoice, $user, $amount, $reason) {
            $note = CreditNote::query()->create([
                'credit_no' => Sequence::next('credit', 'CRN'),
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'reason' => $reason,
                'authorized_by' => $user->id,
            ]);

            $refundCash = Money::sub($amount, $invoice->balance);
            if (Money::cmp($refundCash, '0') < 0) {
                $refundCash = '0.00';
            }

            if (Money::cmp($refundCash, '0') > 0) {
                $account = CashAccount::query()->where('active', true)->orderBy('id')->firstOrFail();
                CashbookEntry::query()->create([
                    'cash_account_id' => $account->id,
                    'entry_date' => now()->toDateString(),
                    'direction' => 'out',
                    'amount' => $refundCash,
                    'category' => 'refund',
                    'description' => 'Refund '.$note->credit_no.' for '.$invoice->invoice_no,
                    'reference_type' => CreditNote::class,
                    'reference_id' => $note->id,
                    'recorded_by' => $user->id,
                ]);
            }

            $invoice->recalculate();
            AuditLogger::record('credit_note.issued', $note, 'Credit note '.$note->credit_no.' issued. Original invoice kept.');

            return $note;
        });
    }

    private function accountFor(string $method): CashAccount
    {
        $type = $method === 'cash' ? 'cash' : 'bank';

        return CashAccount::query()->where('active', true)->where('type', $type)->first()
            ?? CashAccount::query()->where('active', true)->firstOrFail();
    }
}

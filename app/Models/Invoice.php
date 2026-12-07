<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'invoice_no', 'client_id', 'case_id', 'standard_fee', 'discount_amount', 'net_charge',
        'amount_paid', 'amount_refunded', 'balance', 'status', 'issued_on', 'due_on', 'issued_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'standard_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'net_charge' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'amount_refunded' => 'decimal:2',
            'balance' => 'decimal:2',
            'issued_on' => 'date',
            'due_on' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function serviceCase(): BelongsTo
    {
        return $this->belongsTo(ServiceCase::class, 'case_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class);
    }

    public function recalculate(): void
    {
        $paid = Money::of('0');
        foreach ($this->receipts()->pluck('amount') as $amount) {
            $paid = Money::add($paid, $amount);
        }

        $refunded = Money::of('0');
        foreach ($this->creditNotes()->pluck('amount') as $amount) {
            $refunded = Money::add($refunded, $amount);
        }

        $obligation = Money::sub($this->net_charge, $refunded);
        if (Money::cmp($obligation, '0') < 0) {
            $obligation = '0.00';
        }
        $signed = Money::sub($obligation, $paid);
        $balance = Money::cmp($signed, '0') > 0 ? $signed : '0.00';
        $status = $this->status === 'void' ? 'void' : match (true) {
            Money::cmp($balance, '0') === 0 => 'paid',
            Money::cmp($paid, '0') > 0 => 'partial',
            default => 'issued',
        };

        $this->forceFill([
            'amount_paid' => $paid,
            'amount_refunded' => $refunded,
            'balance' => $balance,
            'status' => $status,
        ])->save();
    }
}

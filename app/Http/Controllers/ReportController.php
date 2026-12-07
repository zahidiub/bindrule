<?php

namespace App\Http\Controllers;

use App\Models\AttributionLine;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Models\ServiceCase;
use App\Services\AuditLogger;
use App\Support\Csv;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->canView($user), 403);
        [$from, $to] = $this->range($request);

        return view('reports.index', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'summary' => $this->summary($from, $to),
            'rows' => $this->rows($from, $to),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('reports.export') && $this->canView($user), 403);
        [$from, $to] = $this->range($request);
        $rows = $this->rows($from, $to);
        AuditLogger::record('report.exported', null, 'Attribution report exported for '.$from->toDateString().' to '.$to->toDateString().'.');

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Employee', 'Department', 'Case', 'Client no', 'Standard value', 'Discount', 'Net charge', 'Collected', 'Outstanding', 'Allocation %', 'Employee credit']);
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($value) => Csv::safe($value), $row));
            }
            fclose($out);
        }, 'service-credit-'.$from->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    private function canView(mixed $user): bool
    {
        foreach (['reports.management', 'reports.operations', 'reports.tax', 'reports.finance', 'reports.hr'] as $permission) {
            if ($user->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(Request $request): array
    {
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now()->endOfMonth();

        return [$from->startOfDay(), $to->endOfDay()];
    }

    /**
     * @return array<string, string|int>
     */
    private function summary(Carbon $from, Carbon $to): array
    {
        $invoices = Invoice::query()->whereBetween('issued_on', [$from->toDateString(), $to->toDateString()])->where('status', '!=', 'void')->get();
        $standard = '0.00';
        $discount = '0.00';
        $net = '0.00';
        foreach ($invoices as $invoice) {
            $standard = Money::add($standard, $invoice->standard_fee);
            $discount = Money::add($discount, $invoice->discount_amount);
            $net = Money::add($net, $invoice->net_charge);
        }
        $collected = '0.00';
        foreach (Receipt::query()->whereBetween('received_on', [$from->toDateString(), $to->toDateString()])->pluck('amount') as $amount) {
            $collected = Money::add($collected, $amount);
        }
        $outstanding = '0.00';
        foreach (Invoice::query()->where('status', '!=', 'void')->pluck('balance') as $amount) {
            $outstanding = Money::add($outstanding, $amount);
        }

        return [
            'cases_opened' => ServiceCase::query()->whereBetween('opened_on', [$from->toDateString(), $to->toDateString()])->count(),
            'cases_completed' => ServiceCase::query()->whereBetween('completed_on', [$from->toDateString(), $to->toDateString()])->count(),
            'standard' => $standard,
            'discount' => $discount,
            'net' => $net,
            'collected' => $collected,
            'outstanding' => $outstanding,
        ];
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function rows(Carbon $from, Carbon $to): array
    {
        return AttributionLine::query()
            ->with(['employee.department', 'set.serviceCase.client', 'set.serviceCase.invoices'])
            ->whereHas('set', fn ($query) => $query->where('status', 'finalized')->whereBetween('finalized_at', [$from, $to]))
            ->get()
            ->map(function (AttributionLine $line) {
                $case = $line->set->serviceCase;
                $invoice = $case?->invoices->first();

                return [
                    $line->employee?->name,
                    $line->employee?->department?->name,
                    $case?->case_no,
                    $case?->client?->client_no,
                    (string) $case?->standard_fee,
                    (string) $case?->discount_amount,
                    (string) $case?->net_charge,
                    (string) ($invoice->amount_paid ?? '0.00'),
                    (string) ($invoice->balance ?? $case?->net_charge),
                    (string) $line->percentage,
                    (string) $line->credit_amount,
                ];
            })
            ->all();
    }
}

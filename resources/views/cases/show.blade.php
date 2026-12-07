<x-app-layout :title="$case->title" eyebrow="{{ $case->case_no }} · {{ $case->status->label() }}">
    <div class="grid gap-4 md:grid-cols-4">
        <div class="panel"><p class="text-xs text-ink/50">Standard fee</p><p class="text-xl font-semibold">{{ \App\Support\Money::format($case->standard_fee) }}</p></div>
        <div class="panel"><p class="text-xs text-ink/50">Approved discount</p><p class="text-xl font-semibold">{{ \App\Support\Money::format($case->discount_amount) }}</p></div>
        <div class="panel"><p class="text-xs text-ink/50">Net client charge</p><p class="text-xl font-semibold">{{ \App\Support\Money::format($case->net_charge) }}</p></div>
        <div class="panel"><p class="text-xs text-ink/50">Credit pool</p><p class="text-xl font-semibold">{{ \App\Support\Money::format($case->standard_fee) }}</p><p class="text-xs text-ink/50">Not reduced by the discount.</p></div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <section class="panel lg:col-span-2 space-y-4">
            <p class="text-sm"><a class="text-copper" href="{{ route('clients.show', $case->client) }}">{{ $case->client->legal_name }}</a> · {{ $case->service->name }} · Tax year {{ $case->tax_year }} · Target {{ $case->target_on?->format('d M Y') ?? '—' }}</p>
            @if (auth()->user()->hasPermission('cases.assign'))
                <form method="POST" action="{{ route('cases.assign', $case) }}" class="grid gap-2 md:grid-cols-4">
                    @csrf
                    @foreach (['owner_employee_id' => 'Owner', 'preparer_employee_id' => 'Preparer', 'reviewer_employee_id' => 'Reviewer'] as $field => $label)
                        <label class="text-sm">{{ $label }}
                            <select class="input" name="{{ $field }}">
                                <option value="">—</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected($case->{$field} == $employee->id)>{{ $employee->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                    <button class="btn self-end">Assign</button>
                </form>
            @else
                <p class="text-sm">Preparer {{ $case->preparer?->name ?? '—' }} · Reviewer {{ $case->reviewer?->name ?? '—' }}</p>
            @endif

            @if ($workpapers)
                <form method="POST" action="{{ route('cases.update', $case) }}" class="space-y-2">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="title" value="{{ $case->title }}">
                    <input type="hidden" name="priority" value="{{ $case->priority }}">
                    <h2 class="font-semibold">Working papers</h2>
                    <p class="text-xs text-ink/50">Figures here are notes for professional review. The system does not compute tax or file with FBR.</p>
                    @foreach (['salary' => 'Salary', 'business' => 'Business', 'freelance' => 'Freelance', 'property' => 'Property', 'capital_gain' => 'Capital gain', 'other' => 'Other'] as $key => $label)
                        <label class="text-sm">{{ $label }}<input class="input" name="working_papers[{{ $key }}]" value="{{ $case->working_papers[$key] ?? '' }}"></label>
                    @endforeach
                    <button class="btn">Save working papers</button>
                </form>
                <div>
                    <h2 class="font-semibold">Document checklist</h2>
                    @foreach ($case->checklist as $item)
                        <form method="POST" action="{{ route('cases.checklist', [$case, $item]) }}" class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                            @csrf
                            <span class="min-w-48">{{ $item->label }}</span>
                            <select class="input mt-0 max-w-[12rem]" name="status">
                                @foreach (['missing','received','verified','not_applicable'] as $status)
                                    <option value="{{ $status }}" @selected($item->status === $status)>{{ str_replace('_', ' ', $status) }}</option>
                                @endforeach
                            </select>
                            <button class="btn-quiet">Update</button>
                        </form>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-ink/60">Tax workpapers and source documents are hidden for your role.</p>
            @endif
        </section>
        <section class="panel space-y-3">
            <h2 class="font-semibold">Move the case</h2>
            @php
                $next = [
                    'open' => ['in_preparation', 'waiting_for_client', 'cancelled'],
                    'waiting_for_client' => ['in_preparation', 'cancelled'],
                    'in_preparation' => ['in_review', 'waiting_for_client', 'cancelled'],
                    'in_review' => ['pending_client_confirmation', 'changes_requested', 'cancelled'],
                    'changes_requested' => ['in_preparation', 'cancelled'],
                    'pending_client_confirmation' => ['ready_to_file', 'cancelled'],
                    'ready_to_file' => ['filed', 'completed', 'cancelled'],
                    'filed' => ['completed', 'cancelled'],
                    'completed' => ['reopened'],
                    'reopened' => ['in_preparation', 'cancelled'],
                ][$case->status->value] ?? [];
            @endphp
            @foreach ($next as $to)
                <form method="POST" action="{{ route('cases.transition', $case) }}" class="space-y-2 border-t border-line pt-2">
                    @csrf
                    <input type="hidden" name="to" value="{{ $to }}">
                    @if (in_array($to, ['waiting_for_client','cancelled','reopened','changes_requested','pending_client_confirmation','ready_to_file']))
                        <input class="input" name="{{ in_array($to, ['pending_client_confirmation','ready_to_file']) ? 'comment' : 'reason' }}" placeholder="Reason or note" required>
                    @endif
                    @if ($to === 'filed')
                        <input class="input" name="filing_channel" placeholder="Channel, e.g. IRIS" required>
                        <input class="input" type="date" name="filing_date" required>
                        <input class="input" name="filing_reference" placeholder="Acknowledgement number" required>
                    @endif
                    @if ($to === 'completed' && $case->status->value === 'ready_to_file')
                        <input class="input" name="filing_waived_reason" placeholder="Reason if not filed">
                    @endif
                    <button class="btn w-full">{{ str_replace('_', ' ', $to) }}</button>
                </form>
            @endforeach
            <p class="text-xs text-ink/50">Filing reference {{ $case->filing_reference ?? 'not recorded' }}</p>
        </section>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        @if (auth()->user()->hasPermission('discounts.request'))
            <form method="POST" action="{{ route('discounts.store', $case) }}" class="panel space-y-2">
                @csrf
                <h2 class="font-semibold">Request a discount</h2>
                <input class="input" name="percent" placeholder="Percent" required>
                <textarea class="input" name="reason" rows="2" placeholder="Reason" required></textarea>
                <button class="btn">Submit request</button>
            </form>
        @endif
        @if (auth()->user()->hasPermission('billing.invoice'))
            <form method="POST" action="{{ route('invoices.store', $case) }}" class="panel">
                @csrf
                <h2 class="font-semibold">Invoice</h2>
                <p class="mt-2 text-sm">Shows standard fee, discount, and net charge separately.</p>
                <button class="btn mt-3">Issue invoice</button>
            </form>
        @endif
        @if ($workpapers && auth()->user()->hasPermission('documents.upload'))
            <form method="POST" action="{{ route('cases.documents.store', $case) }}" enctype="multipart/form-data" class="panel space-y-2">
                @csrf
                <h2 class="font-semibold">Upload evidence</h2>
                <input class="input" type="file" name="file" required>
                <input class="input" name="category" placeholder="Category" required>
                <select class="input" name="classification"><option value="confidential">Confidential workpaper</option><option value="internal">Internal</option><option value="financial">Financial</option></select>
                <button class="btn">Upload</button>
            </form>
        @endif
        @if ($case->status->value === 'completed' && (auth()->user()->hasPermission('attribution.finalize') || auth()->user()->hasPermission('attribution.adjust')))
            <form method="POST" action="{{ route('attribution.store', $case) }}" class="panel space-y-2">
                @csrf
                <h2 class="font-semibold">Service credit</h2>
                <p class="text-xs text-ink/50">Percentages must total 100. Credit is calculated on {{ \App\Support\Money::format($case->standard_fee) }}.</p>
                @for ($i = 0; $i < 3; $i++)
                    <div class="grid grid-cols-2 gap-2">
                        <select class="input" name="lines[{{ $i }}][employee_id]">
                            <option value="">Employee</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                            @endforeach
                        </select>
                        <input class="input" name="lines[{{ $i }}][percentage]" placeholder="%">
                    </div>
                @endfor
                <input class="input" name="reason" placeholder="Required only when adjusting finalized credit">
                <button class="btn">Finalize credit</button>
            </form>
        @endif
    </div>

    <section class="panel mt-4 overflow-x-auto">
        <h2 class="font-semibold">Documents</h2>
        <ul class="mt-2 text-sm">
            @foreach ($case->documents as $document)
                @if ($document->classification !== 'confidential' || $workpapers)
                    <li class="flex justify-between gap-3 py-1"><span>{{ $document->original_name }} · v{{ $document->version }} · {{ $document->classification }}</span><a class="text-copper" href="{{ route('documents.download', $document) }}">Download</a></li>
                @endif
            @endforeach
        </ul>
        <h2 class="mt-4 font-semibold">Credit history</h2>
        @foreach ($case->attributionSets as $set)
            <p class="mt-2 text-sm">{{ ucfirst($set->status) }} pool {{ \App\Support\Money::format($set->credit_pool) }} · credit {{ \App\Support\Money::format($set->total_credit) }}</p>
            <ul class="text-sm">
                @foreach ($set->lines as $line)
                    <li>{{ $line->employee->name }} {{ $line->percentage }}% · {{ \App\Support\Money::format($line->credit_amount) }}</li>
                @endforeach
            </ul>
        @endforeach
        <h2 class="mt-4 font-semibold">Activity</h2>
        <ul class="mt-2 space-y-1 text-sm">
            @foreach ($case->activities as $activity)
                <li><span class="text-ink/50">{{ $activity->created_at->format('d M Y H:i') }}</span> {{ $activity->summary }}</li>
            @endforeach
        </ul>
    </section>
</x-app-layout>

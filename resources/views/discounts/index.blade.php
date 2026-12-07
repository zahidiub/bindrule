<x-app-layout title="Discounts" eyebrow="Approvals">
    <div class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>Case</th><th>Requester</th><th>Percent</th><th>Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach ($requests as $discount)
                <tr>
                    <td><a class="text-copper" href="{{ route('cases.show', $discount->serviceCase) }}">{{ $discount->serviceCase->case_no }}</a></td>
                    <td>{{ $discount->requester->name }}</td>
                    <td>{{ $discount->percent }}%</td>
                    <td>{{ \App\Support\Money::format($discount->amount) }}</td>
                    <td>{{ $discount->status }}</td>
                    <td>
                        @if ($discount->status === 'pending' && auth()->user()->hasPermission('discounts.approve'))
                            <form method="POST" action="{{ route('discounts.decide', $discount) }}" class="flex gap-2">
                                @csrf
                                <select class="input mt-0" name="decision"><option value="approved">Approve</option><option value="rejected">Reject</option><option value="returned">Return</option></select>
                                <input class="input mt-0" name="decision_notes" placeholder="Note">
                                <button class="btn-quiet">Decide</button>
                            </form>
                        @else
                            {{ $discount->decider?->name }}
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $requests->links() }}</div>
    </div>
</x-app-layout>

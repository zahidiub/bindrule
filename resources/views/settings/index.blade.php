<x-app-layout title="Settings" eyebrow="Administration">
    <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
        @csrf
        <section class="panel space-y-3">
            <h2 class="font-semibold">Office</h2>
            @foreach ($settings as $setting)
                <label class="text-sm">{{ $setting->key }}<input class="input" name="settings[{{ $setting->key }}]" value="{{ $setting->value }}"></label>
            @endforeach
            <div class="grid gap-3 md:grid-cols-2">
                <input class="input" name="holiday_name" placeholder="Holiday name">
                <input class="input" type="date" name="holiday_date">
            </div>
        </section>
        <section class="panel">
            <h2 class="font-semibold">KPI weights</h2>
            @foreach ($kpis as $kpi)
                <label class="mt-2 block text-sm">{{ $kpi->category }}<input class="input" name="kpi[{{ $kpi->category }}]" value="{{ $kpi->weight }}"></label>
            @endforeach
        </section>
        <button class="btn">Save settings</button>
    </form>
    <section class="panel mt-4">
        <h2 class="font-semibold">Discount bands</h2>
        <ul class="mt-2 text-sm">
            @foreach ($policies as $policy)
                <li>{{ $policy->name }} · {{ $policy->min_percent }}–{{ $policy->max_percent }}% · {{ $policy->auto_approve ? 'Automatic' : ($policy->approverRole?->name ?? 'Managing Partner') }}</li>
            @endforeach
        </ul>
        <h2 class="mt-4 font-semibold">Holidays</h2>
        <ul class="mt-2 text-sm">@foreach ($holidays as $holiday)<li>{{ $holiday->holiday_date->format('d M Y') }} · {{ $holiday->name }}</li>@endforeach</ul>
    </section>
</x-app-layout>

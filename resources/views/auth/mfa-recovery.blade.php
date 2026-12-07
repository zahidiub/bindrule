<x-guest-layout heading="Save your recovery codes">
    <p class="text-sm text-ink/70">Each code works once if you lose the authenticator app. This list is not shown again.</p>
    <ul class="mt-4 space-y-1 font-mono text-sm">
        @forelse ($codes as $code)
            <li>{{ $code }}</li>
        @empty
            <li>No new codes are waiting. Continue to the office.</li>
        @endforelse
    </ul>
    <a class="btn mt-6 w-full" href="{{ route('dashboard') }}">Go to dashboard</a>
</x-guest-layout>

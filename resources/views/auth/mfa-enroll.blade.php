<x-guest-layout heading="Set up your authenticator">
    <p class="text-sm text-ink/70">Add this key to an authenticator app, then enter the 6-digit code. The key is shown only so you can enroll. It is stored encrypted.</p>
    <p class="mt-4 break-all rounded-md bg-white px-3 py-2 font-mono text-sm">{{ $secret }}</p>
    <p class="mt-2 break-all text-xs text-ink/50">{{ $uri }}</p>
    <form method="POST" action="{{ route('mfa.confirm') }}" class="mt-4 space-y-4">
        @csrf
        <div>
            <label class="label" for="code">Authenticator code</label>
            <input class="input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required>
        </div>
        @if ($errors->any())
            <p class="text-sm text-copper">{{ $errors->first() }}</p>
        @endif
        <button class="btn w-full">Confirm authenticator</button>
    </form>
</x-guest-layout>

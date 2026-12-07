<x-guest-layout heading="Confirm it is you">
    <form method="POST" action="{{ route('mfa.verify') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="code">Authenticator code</label>
            <input class="input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code">
        </div>
        <div>
            <label class="label" for="recovery_code">Or a recovery code</label>
            <input class="input" id="recovery_code" name="recovery_code" autocomplete="off">
        </div>
        @if ($errors->any())
            <p class="text-sm text-copper">{{ $errors->first() }}</p>
        @endif
        <button class="btn w-full">Continue</button>
    </form>
</x-guest-layout>

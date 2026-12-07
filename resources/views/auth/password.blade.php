<x-guest-layout heading="Set a new password">
    <p class="mb-4 text-sm text-ink/70">Use at least 12 characters with upper and lower case letters, a number, and a symbol. This password cannot match a recent one.</p>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="label" for="current_password">Current password</label>
            <input class="input" id="current_password" name="current_password" type="password" required>
        </div>
        <div>
            <label class="label" for="password">New password</label>
            <input class="input" id="password" name="password" type="password" required>
        </div>
        <div>
            <label class="label" for="password_confirmation">Confirm password</label>
            <input class="input" id="password_confirmation" name="password_confirmation" type="password" required>
        </div>
        @if ($errors->any())
            <p class="text-sm text-copper">{{ $errors->first() }}</p>
        @endif
        <button class="btn w-full">Update password</button>
    </form>
</x-guest-layout>

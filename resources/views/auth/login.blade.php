<x-guest-layout heading="Sign in">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="email">Work email</label>
            <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </div>
        <div>
            <label class="label" for="password">Password</label>
            <input class="input" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        @if ($errors->any())
            <p class="text-sm text-copper">{{ $errors->first() }}</p>
        @endif
        <button class="btn w-full">Sign in</button>
    </form>
</x-guest-layout>

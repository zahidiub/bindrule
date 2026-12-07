@props(['title' => 'Dashboard', 'eyebrow' => 'Bindrule'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper text-ink antialiased">
<div class="flex min-h-screen">
    <aside class="hidden w-60 shrink-0 flex-col bg-ink text-paper md:flex">
        <div class="border-b border-white/10 px-5 py-5">
            <p class="text-xs uppercase tracking-[0.18em] text-paper/60">Pakistan · PKR</p>
            <p class="mt-1 text-lg font-semibold">{{ \App\Models\OfficeSetting::getValue('firm_name', config('app.name')) }}</p>
        </div>
        <nav class="flex flex-1 flex-col gap-1 px-3 py-4">
            @foreach (\App\Support\Navigation::items() as $item)
                <a href="{{ route($item['route']) }}" class="rounded-md px-3 py-2 text-sm {{ request()->routeIs($item['active']) ? 'bg-white/10' : 'text-paper/80 hover:bg-white/5' }}">{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="p-3">
            @csrf
            <button class="w-full rounded-md px-3 py-2 text-left text-sm text-paper/70 hover:bg-white/5">Sign out</button>
        </form>
    </aside>
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="border-b border-line bg-card px-4 py-4 md:px-8">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-[0.16em] text-ink/50">{{ $eyebrow }}</p>
                    <h1 class="text-2xl font-semibold">{{ $title }}</h1>
                </div>
                <div class="text-right text-sm">
                    <p class="font-medium">{{ auth()->user()->name }}</p>
                    <p class="text-ink/60">{{ auth()->user()->roles->pluck('name')->join(', ') }}</p>
                </div>
            </div>
            <nav class="mt-3 flex gap-2 overflow-x-auto md:hidden">
                @foreach (\App\Support\Navigation::items() as $item)
                    <a href="{{ route($item['route']) }}" class="shrink-0 rounded-full border border-line px-3 py-1 text-xs">{{ $item['label'] }}</a>
                @endforeach
            </nav>
        </header>
        <main class="px-4 py-6 md:px-8">
            @if (session('status'))
                <p class="mb-4 rounded-md border border-moss/30 bg-moss/10 px-3 py-2 text-sm">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p class="mb-4 rounded-md border border-copper/30 bg-copper/10 px-3 py-2 text-sm">{{ session('error') }}</p>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-md border border-copper/30 bg-copper/10 px-3 py-2 text-sm">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>

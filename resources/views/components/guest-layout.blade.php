@props(['heading' => 'Bindrule'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-ink px-4 text-ink">
    <div class="w-full max-w-md rounded-lg bg-paper p-8 shadow-xl">
        <p class="text-xs uppercase tracking-[0.18em] text-ink/50">Professional services</p>
        <h1 class="mt-2 text-2xl font-semibold">{{ $heading }}</h1>
        <div class="mt-6">{{ $slot }}</div>
    </div>
</body>
</html>

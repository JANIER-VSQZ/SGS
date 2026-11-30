@props(['code', 'title', 'description'])
<!DOCTYPE html>
<html lang="es" data-appearance="{{ $appearance ?? 'system' }}" @class(['dark' => ($appearance ?? 'system') === 'dark'])>
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @include('appearance')
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-dvh items-center justify-center p-6">
    <main class="panel w-full max-w-lg p-8 text-center">
        <p class="eyebrow text-green-ink">{{ $code }}</p><h1 class="mt-3 text-2xl font-bold text-foreground">{{ $title }}</h1>
        <p class="mt-4 text-sm leading-relaxed text-muted-foreground">{{ $description }}</p>
        <a href="{{ route('home') }}" class="button-primary mt-6">Volver al inicio</a>
    </main>
</body>
</html>

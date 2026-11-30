@props(['code', 'title', 'description'])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/Organigrama/app.css', 'resources/js/Organigrama/app.js'])
</head>
<body class="flex min-h-dvh items-center justify-center p-6">
    <main class="panel w-full max-w-lg p-8 text-center">
        <p class="eyebrow text-green-ink">{{ $code }}</p><h1 class="mt-3 text-2xl font-bold text-dark">{{ $title }}</h1>
        <p class="mt-4 text-sm leading-relaxed text-muted">{{ $description }}</p>
        @auth
            <a href="{{ route('organigrama.dashboard') }}" class="button-primary mt-6">Volver al panel principal</a>
        @else
            <a href="{{ route('organigrama.index') }}" class="button-primary mt-6">Volver al organigrama</a>
        @endauth
    </main>
</body>
</html>

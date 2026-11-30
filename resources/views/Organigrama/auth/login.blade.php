<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light">
    <title>Iniciar sesión | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('asonog-logo.png') }}">
    @vite(['resources/css/Organigrama/app.css', 'resources/js/Organigrama/app.js'])
</head>
<body class="flex min-h-dvh items-center justify-center px-5 py-10">
    <main class="w-full max-w-md">
        <section class="panel p-7 shadow-sm sm:p-9">
            <div class="mb-8 text-center">
                <img src="{{ asset('asonog-logo.png') }}" alt="Logo de la institución" class="mx-auto mb-5 h-16 w-24 rounded-full object-cover">
                <p class="text-sm font-semibold text-green-dark">Gestión institucional</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-dark">Iniciar sesión</h1>
                <p class="mt-2 text-sm text-muted">Ingrese sus credenciales para continuar.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="form-label">Correo electrónico</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="form-input" placeholder="nombre@institucion.org">
                </div>
                <div>
                    <label for="password" class="form-label">Contraseña</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required class="form-input" placeholder="Ingrese su contraseña">
                </div>
                <label class="flex items-center gap-2 text-sm text-muted">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 rounded border-border accent-green-dark">
                    Mantener mi sesión iniciada
                </label>
                <button type="submit" class="w-full rounded-lg bg-green-dark px-4 py-3 text-sm font-semibold text-white transition hover:bg-green-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-dark">
                    Entrar al sistema
                </button>
            </form>
            <p class="mt-5 text-center text-sm"><a href="{{ route('organigrama.index') }}" class="text-link">Volver al organigrama público</a></p>
        </section>
        <p class="mt-6 text-center text-xs text-muted">{{ config('app.name') }}</p>
    </main>
</body>
</html>

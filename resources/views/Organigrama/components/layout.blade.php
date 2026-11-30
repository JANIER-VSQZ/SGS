@props(['title' => 'Panel principal', 'publico' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-appearance="{{ $appearance ?? 'system' }}" @class(['dark' => ($appearance ?? 'system') === 'dark'])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('asonog-logo.png') }}">
    @include('appearance')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/Organigrama/app.js'])
</head>
<body class="font-sans antialiased" data-organigrama-module>
    <a href="#contenido" class="sr-only fixed top-3 left-3 z-50 rounded-lg bg-green-dark px-4 py-3 text-green-dark-foreground focus:not-sr-only">Saltar al contenido</a>

    @unless($publico)
        <aside class="fixed inset-y-0 left-0 hidden w-64 overflow-y-auto border-r border-border bg-card lg:block">
            <x-organigrama::navigation />
        </aside>

        <dialog class="mobile-navigation" data-mobile-navigation aria-label="Menú principal">
            <div class="absolute top-5 right-3">
                <button type="button" class="icon-button" data-close-navigation aria-label="Cerrar menú"><x-organigrama::icon name="close" /></button>
            </div>
            <x-organigrama::navigation />
        </dialog>
    @endunless

    <div @class(['min-h-dvh', 'lg:pl-64' => !$publico])>
        @if($publico)
            <header class="border-b border-border bg-card">
                <div class="mx-auto flex min-h-20 max-w-7xl flex-wrap items-center justify-between gap-3 px-5 py-3 sm:px-8 xl:px-12">
                    <a href="{{ route('organigrama.index') }}" class="flex items-center gap-3 text-sm font-semibold text-foreground sm:text-base">
                        <img src="{{ asset('asonog-logo.png') }}" alt="" class="h-10 w-14 object-contain" />
                        {{ config('app.name') }}
                    </a>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-organigrama::appearance />
                        @can(['organigrama.administrar', 'empleados.gestionar'])
                            <a href="{{ route('organigrama.dashboard') }}" class="button-secondary">Administración</a>
                        @endcan
                        <a href="{{ route('dashboard') }}" class="button-secondary">Inicio</a>
                        <x-organigrama::logout />
                    </div>
                </div>
            </header>
        @else
            <header class="flex min-h-20 flex-wrap items-center justify-between gap-4 border-b border-border bg-card px-5 py-3 sm:px-8 xl:px-12">
                <div class="flex items-center gap-3">
                    <button type="button" class="icon-button lg:hidden" data-open-navigation aria-label="Abrir menú" aria-haspopup="dialog"><x-organigrama::icon name="menu" /></button>
                    <div>
                        <p class="text-sm font-semibold text-foreground">Gestión de organigrama</p>
                        <p class="mt-0.5 text-xs text-muted-foreground">{{ $title }}</p>
                    </div>
                </div>
                <time class="hidden items-center gap-2 text-sm text-muted-foreground sm:flex" datetime="{{ now()->toDateString() }}">
                    <x-organigrama::icon name="calendar" class="size-4" />
                    {{ now()->translatedFormat('j \d\e F \d\e Y') }}
                </time>
                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-muted-foreground sm:inline">{{ auth()->user()->name }}</span>
                    <x-organigrama::appearance />
                    <x-organigrama::logout />
                </div>
            </header>
        @endif

        <main id="contenido" class="mx-auto max-w-7xl px-5 py-8 sm:px-8 xl:px-12" tabindex="-1">
            @if (session('success'))
                <x-organigrama::alert class="mb-6">{{ session('success') }}</x-organigrama::alert>
            @endif
            @if (session('error'))
                <x-organigrama::alert type="error" class="mb-6">{{ session('error') }}</x-organigrama::alert>
            @endif
            @if ($errors->any())
                <x-organigrama::alert type="error" class="mb-6">
                    <p class="font-semibold">Revise los datos ingresados.</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-organigrama::alert>
            @endif

            {{ $slot }}
        </main>

        <footer class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-2 px-5 py-6 text-xs text-muted-foreground sm:px-8 xl:px-12">
            <span>{{ config('app.name') }}</span>
        </footer>
    </div>
</body>
</html>

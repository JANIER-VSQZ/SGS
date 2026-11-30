<div class="flex h-full flex-col px-5 py-7">
    <a href="{{ route(auth()->user()->can('empleados.gestionar') ? 'organigrama.dashboard' : 'organigrama.index') }}" class="flex items-center gap-3 px-2" aria-label="Organigrama: ir al inicio">
        <span class=" h-12 w-20 flex size-10 items-center justify-center rounded-xl text-foreground">
            <img src="{{ asset('asonog-logo.png') }}" alt="" class="h-12 w-20 rounded-full object-contain" />
        </span>
        <span>
            <span class="block text-lg font-bold tracking-tight text-foreground">{{ config('app.name') }}</span>
            <span class="block text-xs text-muted-foreground">Gestión institucional</span>
        </span>
    </a>

    <nav class="mt-10 flex-1" aria-label="Navegación principal">
        @can('empleados.gestionar')
            <a href="{{ route('organigrama.dashboard') }}" class="nav-item" @if(request()->routeIs('organigrama.dashboard')) aria-current="page" @endif>
                <x-organigrama::icon name="home" /> Menú principal
            </a>
        @endcan

        @foreach ([
            'GESTIÓN' => [
                ['building', 'Departamentos', 'organigrama.departamentos.index', 'departamentos.gestionar'],
                ['briefcase', 'Cargos', 'organigrama.cargos.index', 'cargos.gestionar'],
                ['position', 'Puestos', 'organigrama.puestos.index', 'puestos.gestionar'],
                ['people', 'Empleados', 'organigrama.empleados.index', 'empleados.gestionar'],
            ],
            'ESTRUCTURA' => [
                ['assignment', 'Asignaciones', 'organigrama.asignaciones.index', 'asignaciones.gestionar'],
                ['relations', 'Relaciones jerárquicas', 'organigrama.jerarquias.index', 'jerarquias.gestionar'],
                ['structure', 'Organigrama', 'organigrama.estructura', 'empleados.gestionar'],
            ],
            'CALENDARIO' => [['calendar', 'Cumpleaños', 'organigrama.cumpleanos.index', 'empleados.gestionar']],
        ] as $group => $items)
            @php($items = array_filter($items, fn ($item) => auth()->user()->can($item[3])))
            @continue($items === [])
            <p class="eyebrow mt-7 mb-2 px-3 text-muted-foreground">{{ $group }}</p>
            <ul class="space-y-0.5">
                @foreach ($items as [$icon, $label, $ruta])
                    <li>
                        @php($patron = $ruta === 'organigrama.estructura' ? $ruta : \Illuminate\Support\Str::beforeLast($ruta, '.').'.*')
                        <a href="{{ route($ruta) }}" class="nav-item hover:bg-background" @if(request()->routeIs($patron)) aria-current="page" @endif>
                            <x-organigrama::icon :name="$icon" /><span>{{ $label }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach

        <a href="{{ route('organigrama.index') }}" class="nav-item mt-7 hover:bg-background">
            <x-organigrama::icon name="structure" /> Vista de solo lectura
        </a>
        <a href="{{ route('dashboard') }}" class="nav-item hover:bg-background">
            <x-organigrama::icon name="home" /> Volver al inicio
        </a>
    </nav>
</div>

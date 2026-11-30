<x-organigrama::layout title="Panel principal">
    <div class="mb-7 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-foreground">Menú principal</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted-foreground">Gestiona Personas, puestos y equipos.</p>
        </div>
    </div>
    <section class= "w-full h-full">
        <div>
            <a href="{{ route('organigrama.estructura') }}" class="module-card hover:border-secondary">
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-green-soft text-green-ink"><x-organigrama::icon
                        :name="'structure'" /></span>
                <div>
                    <h3 class="text-sm font-semibold text-foreground">Organigrama</h3>
                    <p class="mt-1 text-sm leading-relaxed text-muted-foreground">Vista del organigrama interactivo.</p>
                </div>
            </a>
        </div>
    </section>

    <div class="mt-8 grid gap-6 xl:grid-cols-3">
        <section id="modulos" class="xl:col-span-2" aria-labelledby="modulos-titulo">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs text-muted-foreground">Accesos rápidos</span>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ([['people', 'Empleados', 'Información personal, perfiles y trayectoria dentro de la institución.', 'empleados'], ['building', 'Departamentos', 'Áreas que dan forma a la estructura organizacional.', 'departamentos'], ['briefcase', 'Cargos', 'Catálogo de funciones institucionales.', 'cargos'], ['position', 'Puestos', 'Posiciones de cada equipo, ocupantes e historial.', 'puestos']] as [$icon, $label, $description, $recurso])
                    @continue(auth()->user()->cannot($recurso.'.gestionar'))
                    <a href="{{ route('organigrama.'.$recurso.'.index') }}" class="module-card hover:border-secondary">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-green-soft text-green-ink"><x-organigrama::icon
                                :name="$icon" /></span>
                        <div>
                            <h3 class="text-sm font-semibold text-foreground">{{ $label }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-muted-foreground">{{ $description }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="cumpleanos-titulo">
            <h2 id="cumpleanos-titulo" class="mb-4 text-lg font-semibold text-foreground">Próximos cumpleaños</h2>
            <div class="panel">
                <div class="p-5"><x-organigrama::upcoming-birthdays :eventos="$cumpleanos" /><a class="text-link mt-5 inline-block"
                        href="{{ route('organigrama.cumpleanos.index') }}">Ver calendario de cumpleaños</a></div>
            </div>
        </section>
    </div>


</x-organigrama::layout>

@php($rutaOrganigrama = $publico ? 'organigrama.index' : 'organigrama.estructura')

<x-organigrama::layout title="Organigrama" :publico="$publico">
    <x-organigrama::page-header title="Organigrama" description="Explora los puestos, sus ocupantes y las relaciones de tu institución.">
        @unless($publico)
            @can('jerarquias.gestionar')
                <a class="button-secondary" href="{{ route('organigrama.jerarquias.index') }}">Gestionar relaciones</a>
            @endcan
            @can('puestos.gestionar')
                <a class="button-secondary" href="{{ route('organigrama.puestos.index') }}">Ver puestos</a>
            @endcan
        @endunless
    </x-organigrama::page-header>

    <details class="panel mb-5 p-4">
        <summary class="cursor-pointer text-sm font-semibold text-green-ink">Filtros del organigrama</summary>
        <form id="filtros-organigrama" method="GET" action="{{ route($rutaOrganigrama) }}" class="mt-4" aria-label="Filtros del organigrama">
            @if(count($datos['nodos']) === 0 && filled($filtros['q'] ?? null))
                <input type="hidden" name="q" value="{{ $filtros['q'] }}">
            @endif
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[1fr_2fr_1fr_auto]">
                <x-organigrama::input type="date" name="fecha" label="Fecha de consulta" :value="$datos['fecha']" required min="0001-01-01" />
                <x-organigrama::select name="departamento_id" label="Departamento" :options="$departamentos" :value="$datos['departamento']['id'] ?? ''" placeholder="Todos los departamentos" />
                <x-organigrama::select name="nivel" label="Nivel jerárquico" :options="$niveles" :value="$datos['nivel'] ?? ''" placeholder="Todos los niveles" />
                <div class="flex items-end gap-2 pb-1"><button class="button-primary" type="submit">Consultar</button><a class="button-secondary" href="{{ route($rutaOrganigrama) }}">Hoy</a></div>
            </div>
        </form>
    </details>

    <section data-organigrama @if($publico) data-organigrama-publico @endif @if($nodoEnfocado) data-nodo-enfocado="{{ $nodoEnfocado['id'] }}" @endif aria-label="Organigrama interactivo">
        <script type="application/json" data-organigrama-datos>{!! \Illuminate\Support\Js::encode($datos) !!}</script>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 text-sm">
            <p class="text-muted-foreground"><strong class="text-foreground">{{ $datos['resumen']['puestos'] }}</strong> puestos <span aria-hidden="true">·</span> <strong class="text-foreground">{{ $datos['resumen']['vacantes'] }}</strong> vacantes <span aria-hidden="true">·</span> <strong class="text-foreground">{{ $datos['resumen']['relaciones'] }}</strong> relaciones</p>
            <p class="text-xs text-muted-foreground">{{ \Carbon\CarbonImmutable::parse($datos['fecha'])->format('d/m/Y') }} · {{ $datos['departamento']['nombre'] ?? 'Estructura completa' }}{{ $datos['nivel'] !== null ? ' · Hasta nivel '.$datos['nivel'] : '' }}</p>
        </div>

        @if(isset($filtros['puesto_id']) && !$nodoEnfocado)
            <p class="mb-4 text-sm text-muted-foreground" role="status">El puesto solicitado no aparece con los filtros seleccionados.</p>
        @endif

        @if($datos['resumen']['conexiones_externas'] > 0)
            <div class="mb-4 flex items-start gap-3 rounded-xl border border-primary/40 bg-yellow-soft p-4 text-sm leading-relaxed text-foreground"><x-organigrama::icon name="info" />
                @if($datos['nivel'] !== null)
                    <p>Hay {{ $datos['resumen']['conexiones_externas'] }} relaciones con puestos de otros niveles o departamentos. Puedes consultarlas en el detalle del puesto o <a class="font-semibold underline" href="{{ route($rutaOrganigrama, ['fecha' => $datos['fecha'], 'q' => $filtros['q'] ?? null]) }}">ver la estructura completa</a>.</p>
                @else
                    <p>Hay {{ $datos['resumen']['conexiones_externas'] }} relaciones con otras áreas. Puedes consultarlas en el detalle del puesto o <a class="font-semibold underline" href="{{ route($rutaOrganigrama, ['fecha' => $datos['fecha'], 'q' => $filtros['q'] ?? null]) }}">ver todos los departamentos</a>.</p>
                @endif
            </div>
        @endif

        @if(count($datos['nodos']) === 0)
            <div class="panel">
                @if($datos['nivel'] !== null)
                    <x-organigrama::empty-state icon="structure" title="No hay puestos para esta consulta">No hay puestos hasta el nivel seleccionado para esta fecha y departamento. Selecciona otro nivel o consulta todos los niveles.</x-organigrama::empty-state>
                    <div class="pb-7 text-center"><a class="button-primary" href="{{ route($rutaOrganigrama, ['fecha' => $datos['fecha'], 'departamento_id' => $datos['departamento']['id'] ?? null, 'q' => $filtros['q'] ?? null]) }}">Ver todos los niveles</a></div>
                @elseif($publico)
                    <x-organigrama::empty-state icon="structure" title="No hay puestos para esta consulta">Selecciona otra fecha o departamento para consultar el organigrama.</x-organigrama::empty-state>
                @else
                    <x-organigrama::empty-state icon="structure" title="No hay puestos para esta consulta">Registra puestos o selecciona otra fecha o departamento. Los puestos vacantes también se incluyen en el organigrama.</x-organigrama::empty-state>
                    @can('puestos.gestionar')
                        <div class="pb-7 text-center"><a class="button-primary" href="{{ route('organigrama.puestos.create') }}">Registrar puesto</a></div>
                    @endcan
                @endif
            </div>
        @else
            <details class="panel mb-4 p-4">
                <summary class="cursor-pointer text-sm font-semibold text-green-ink">Buscar en el organigrama</summary>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><label class="form-label" for="buscar-organigrama">Buscar empleado, cargo o departamento</label><input class="form-input" id="buscar-organigrama" name="q" form="filtros-organigrama" type="search" maxlength="120" value="{{ $filtros['q'] ?? '' }}" data-graph-search autocomplete="off"><p class="mt-1 text-xs text-muted-foreground" data-search-status role="status" aria-live="polite">Selecciona un puesto para ver sus detalles.</p></div>
                    <div><label class="form-label" for="seleccionar-puesto">Ir a un puesto</label><select class="form-input" id="seleccionar-puesto" data-node-picker><option value="">Seleccione un puesto</option>@foreach($datos['nodos'] as $nodo)<option value="{{ $nodo['id'] }}">{{ $nodo['cargo'] }} · {{ $nodo['departamento'] }} · {{ $nodo['empleado'] ?? 'Vacante' }}</option>@endforeach</select></div>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-2"><button class="button-secondary" type="button" data-previous-match disabled>Anterior coincidencia</button><button class="button-secondary" type="button" data-next-match disabled>Siguiente coincidencia</button><button class="button-secondary" type="button" data-clear-search>Limpiar búsqueda</button></div>
            </details>
            
            @unless($publico)
            <details class="panel mb-4 p-4" data-graph-export-panel>
                <summary class="cursor-pointer text-sm font-semibold text-green-ink">Exportar organigrama a PDF</summary>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div><label class="form-label" for="pdf-formato">Papel</label><select id="pdf-formato" class="form-input" data-pdf-format><option value="a3">A3</option><option value="a4">A4</option><option value="letter">Carta</option></select></div>
                    <div><label class="form-label" for="pdf-orientacion">Orientación</label><select id="pdf-orientacion" class="form-input" data-pdf-orientation><option value="landscape">Horizontal</option><option value="portrait">Vertical</option></select></div>
                    <div><label class="form-label" for="pdf-modo">Contenido</label><select id="pdf-modo" class="form-input" data-pdf-mode><option value="organigrama">Solo organigrama</option><option value="detalles">Solo detalles</option><option value="ambos">Organigrama y detalles</option></select></div>
                    <div>
                        <label class="form-label" for="pdf-nodos">Nodos del gráfico</label>
                        <select id="pdf-nodos" class="form-input disabled:cursor-not-allowed disabled:opacity-60" data-pdf-node-style aria-describedby="pdf-nodos-ayuda">
                            <option value="completos">Completos</option>
                            <option value="simplificados">Simplificados</option>
                        </select>
                        <p id="pdf-nodos-ayuda" class="mt-1 text-xs text-muted-foreground">Los simplificados muestran el cargo y el ocupante.</p>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button type="button" class="button-primary w-full sm:w-auto" data-graph-export disabled>Descargar PDF</button>
                    <p class="text-sm text-green-ink" data-export-status role="status" aria-live="polite"></p>
                </div>
            </details>
            
            @endunless
            <div id="organigrama-grafico" class="organigrama-layout grid min-w-0 gap-5" data-graph-layout>
                <div class="panel min-w-0 overflow-hidden" data-graph-panel>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border p-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <button class="icon-button" type="button" data-zoom-out aria-label="Alejar" title="Alejar">−</button>
                            <span class="min-w-12 text-center text-xs text-muted-foreground" data-zoom-label>100 %</span>
                            <button class="icon-button" type="button" data-zoom-in aria-label="Acercar" title="Acercar">+</button>
                            <button class="button-secondary" type="button" data-fit>Ajustar</button>
                            <button class="button-secondary" type="button" data-relayout>Reorganizar</button>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button class="button-secondary" type="button" data-graph-fullscreen aria-controls="organigrama-grafico" aria-pressed="false" title="Ver el organigrama en pantalla completa" disabled>Pantalla completa</button>
                            <button class="button-secondary" type="button" data-clear-selection>Quitar selección</button>
                        </div>
                    </div>
                    
                    <div class="organigrama-canvas" data-graph-canvas role="img" aria-label="Grafo de puestos y supervisiones. Usa la búsqueda o el selector para consultar un puesto con teclado."></div>
                    <div class="flex flex-wrap gap-x-5 gap-y-2 border-t border-border px-4 py-3 text-xs text-muted-foreground" aria-label="Leyenda de supervisión">
                        <span class="flex items-center gap-2"><span class="graph-legend-line bg-green-dark"></span>Directa</span>
                        <span class="flex items-center gap-2"><span class="graph-legend-line border-t-2 border-dashed border-primary"></span>Funcional</span>
                        <span class="flex items-center gap-2"><span class="graph-legend-line border-t-2 border-dotted border-secondary"></span>Por proyecto</span>
                        <span class="flex items-center gap-2"><span class="size-3 rounded border border-yellow-light bg-yellow-soft"></span>Vacante</span>
                    </div>
                    <p class="border-b border-border/60 bg-background px-4 py-2 text-xs text-muted-foreground" data-graph-status role="status">Cargando organigrama…</p>
                </div>
                <aside class="panel min-w-0 self-start p-5 overflow-y-auto h-[calc(100vh-100px)]" aria-label ="Detalle del puesto seleccionado" data-node-details hidden></aside>
            </div>
        @endif
        <noscript><div class="panel mt-4 p-5 text-sm text-muted-foreground">Activa JavaScript para visualizar el organigrama.@unless($publico) Puedes consultar la estructura en los módulos de puestos, asignaciones y relaciones.@endunless</div></noscript>
    </section>
</x-organigrama::layout>

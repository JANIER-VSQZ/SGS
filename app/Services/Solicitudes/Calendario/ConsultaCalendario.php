<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Calendario;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\EstadoPublicacion;
use App\Enums\Solicitudes\TipoEventoCalendario;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\EntregableTrabajoPolicy;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Policies\Solicitudes\TrabajoPolicy;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;

/**
 * @phpstan-type FiltrosCalendario array{
 *     inicio: string,
 *     fin: string,
 *     tipo?: string|null,
 *     proyecto_id?: int|null,
 *     responsable_id?: int|null,
 *     estado?: string|null
 * }
 * @phpstan-type Opcion array{id: int, nombre: string}
 * @phpstan-type Evento array{
 *     id: string,
 *     tipo: value-of<TipoEventoCalendario>,
 *     titulo: string,
 *     inicio: string,
 *     fin: string|null,
 *     dia_completo: bool,
 *     estado: string|null,
 *     vencido: bool,
 *     proyecto: Opcion|null,
 *     responsables: list<Opcion>,
 *     descripcion: string|null,
 *     origen_id: int,
 *     url_origen: string
 * }
 */
class ConsultaCalendario
{
    private const array RELACIONES_PROYECTO = [
        'iniciativa:id,origen,proyecto_id',
        'iniciativa.solicitud:id,iniciativa_id,solicitante_id',
        'iniciativa.proyecto:id,nombre',
    ];

    public function __construct(
        private readonly TrabajoPolicy $trabajos,
        private readonly EntregableTrabajoPolicy $entregables,
        private readonly IniciativaPolicy $iniciativas,
    ) {
    }

    /**
     * @param  FiltrosCalendario  $filtros
     * @return array{
     *     eventos: list<Evento>,
     *     opciones: array{proyectos: list<Opcion>, responsables: list<Opcion>}
     * }
     */
    public function eventos(User $usuario, array $filtros): array
    {
        $zona = config()->string('app.timezone');
        $inicio = Date::parse($filtros['inicio'], $zona)->startOfDay();
        $fin = Date::parse($filtros['fin'], $zona)->startOfDay();
        $verProyectos = Gate::forUser($usuario)->allows('viewAny', Proyecto::class);
        $entregablesVisibles = $this->entregables->visiblesPara($usuario);

        $eventos = [
            ...$this->eventosTrabajo(
                $this->trabajos->visiblesPara($usuario),
                $usuario,
                $inicio,
                $fin,
                $verProyectos,
            ),
            ...$this->eventosEfemerides($usuario, $inicio, $fin, $verProyectos),
            ...$this->eventosCampanas($usuario, $inicio, $fin, $verProyectos),
            ...$this->eventosPublicaciones(
                $usuario,
                $entregablesVisibles,
                $inicio,
                $fin,
                $verProyectos,
            ),
            ...$this->eventosOperaciones(
                $usuario,
                $entregablesVisibles,
                $inicio,
                $fin,
                $verProyectos,
            ),
        ];

        $tipo = $filtros['tipo'] ?? null;
        $estado = $filtros['estado'] ?? null;
        $proyectoId = $filtros['proyecto_id'] ?? null;
        $responsableId = $filtros['responsable_id'] ?? null;

        $proyectos = [];
        $responsables = [];
        $coincidencias = [];

        foreach ($eventos as $evento) {
            $proyecto = $evento['proyecto'];

            if ($proyecto !== null) {
                $proyectos[$proyecto['id']] = $proyecto;
            }

            foreach ($evento['responsables'] as $responsable) {
                $responsables[$responsable['id']] = $responsable;
            }

            if (
                ($tipo !== null && $evento['tipo'] !== $tipo)
                || ($estado !== null && $evento['estado'] !== $estado)
                || ($proyectoId !== null && ($proyecto['id'] ?? null) !== $proyectoId)
                || ($responsableId !== null && !in_array(
                    $responsableId,
                    array_column($evento['responsables'], 'id'),
                    true,
                ))
            ) {
                continue;
            }

            $coincidencias[] = $evento;
        }

        $coincidencias = $this->ordenarPorInicio($coincidencias);

        uasort($proyectos, fn(array $primero, array $segundo): int => strnatcasecmp($primero['nombre'], $segundo['nombre']));

        uasort($responsables, fn(array $primero, array $segundo): int => strnatcasecmp($primero['nombre'], $segundo['nombre']));

        return [
            'eventos' => $coincidencias,
            'opciones' => [
                'proyectos' => array_values($proyectos),
                'responsables' => array_values($responsables),
            ],
        ];
    }

    /** @return list<Evento> */
    public function eventosDeSolicitudesPropias(
        User $usuario,
        CarbonInterface $inicio,
        CarbonInterface $fin,
    ): array {
        $gate = Gate::forUser($usuario);
        if (
            $gate->denies('solicitudes.ver_propias')
            || $gate->denies('viewAny', IniciativaComunicacional::class)
        ) {
            return [];
        }

        $trabajos = TrabajoComunicacional::query()
            ->aceptados()
            ->whereHas('iniciativa', static fn(Builder $iniciativa): Builder => $iniciativa
                ->solicitudes()
                ->whereRelation('solicitud', 'solicitante_id', $usuario->id));

        return $this->ordenarPorInicio([
            ...$this->eventosTrabajo(
                $trabajos,
                $usuario,
                $inicio,
                $fin,
                verProyectos: false,
                deSolicitudesPropias: true,
            ),
        ]);
    }

    /**
     * @param  list<Evento>  $eventos
     * @return list<Evento>
     */
    private function ordenarPorInicio(array $eventos): array
    {
        usort(
            $eventos,
            static fn(array $primero, array $segundo): int =>
                [$primero['inicio'], $primero['id']] <=> [$segundo['inicio'], $segundo['id']],
        );

        return $eventos;
    }

    private function urlSolicitudPropia(TrabajoComunicacional $trabajo): ?string
    {
        $codigo = $trabajo->iniciativa?->codigo;

        return $codigo === null
            ? null
            : route('solicitudes.show', ['codigo' => $codigo], absolute: false);
    }

    /**
     * @param  Builder<TrabajoComunicacional>  $trabajos
     * @return iterable<int, Evento>
     */
    private function eventosTrabajo(
        Builder $trabajos,
        User $usuario,
        CarbonInterface $inicio,
        CarbonInterface $fin,
        bool $verProyectos,
        bool $deSolicitudesPropias = false,
    ): iterable {
        $trabajos
            ->select([
                'id',
                'codigo',
                'titulo',
                'iniciativa_id',
                'estado_aprobacion',
                'estado_ejecucion',
                'fecha_entrega_solicitada',
                ...($deSolicitudesPropias ? [] : ['fecha_entrega_acordada']),
            ])
            ->with($deSolicitudesPropias ? ['iniciativa:id,codigo'] : [
                ...($verProyectos ? self::RELACIONES_PROYECTO : []),
                'asignaciones' => fn($asignaciones) => $asignaciones
                    ->activas()
                    ->select(['id', 'trabajo_id', 'usuario_id', 'es_responsable_principal'])
                    ->orderByDesc('es_responsable_principal')
                    ->orderBy('id'),
                'asignaciones.usuario:id,name',
            ]);

        $plazos = clone $trabajos;

        if ($deSolicitudesPropias) {
            $this->enRango($plazos, 'fecha_entrega_solicitada', $inicio, $fin);
        } else {
            $plazos->where(
                fn(Builder $query): Builder => $query
                    ->where(fn(Builder $acordada): Builder => $this->enRango(
                        $acordada,
                        'fecha_entrega_acordada',
                        $inicio,
                        $fin,
                    ))
                    ->orWhere(fn(Builder $solicitada): Builder => $this->enRango(
                        $solicitada->whereNull('fecha_entrega_acordada'),
                        'fecha_entrega_solicitada',
                        $inicio,
                        $fin,
                    )),
            );
        }

        foreach ($plazos->get() as $trabajo) {
            $urlOrigen = $deSolicitudesPropias ? $this->urlSolicitudPropia($trabajo) : null;
            if ($deSolicitudesPropias && $urlOrigen === null) {
                continue;
            }

            yield $this->evento(
                TipoEventoCalendario::TRABAJO,
                $trabajo->id,
                $trabajo->titulo,
                $deSolicitudesPropias ? $trabajo->fecha_entrega_solicitada : $trabajo->fechaLimite(),
                $trabajo,
                $usuario,
                $verProyectos,
                estado: $trabajo->estado_ejecucion?->value,
                vencido: !$deSolicitudesPropias && $trabajo->estaVencido(),
                responsables: $deSolicitudesPropias ? [] : $this->responsablesTrabajo($trabajo),
                descripcion: $deSolicitudesPropias || $trabajo->fecha_entrega_acordada === null
                ? 'Plazo solicitado'
                : 'Plazo acordado',
                urlOrigen: $urlOrigen,
            );
        }

        $trabajosConCobertura = (clone $trabajos)
            ->whereHas('detalleCobertura', fn(Builder $cobertura): Builder => $cobertura
                ->where('fecha_inicio_evento', '<', $fin)
                ->where(fn(Builder $solapamiento): Builder => $solapamiento
                    ->where('fecha_inicio_evento', '>=', $inicio)
                    ->orWhere('fecha_fin_actividad', '>', $inicio)))
            ->with('detalleCobertura:id,trabajo_id,fecha_inicio_evento,fecha_fin_actividad')
            ->get();

        foreach ($trabajosConCobertura as $trabajo) {
            $cobertura = $trabajo->detalleCobertura;
            $inicioCobertura = $cobertura?->fecha_inicio_evento;
            $urlOrigen = $deSolicitudesPropias ? $this->urlSolicitudPropia($trabajo) : null;

            if (
                $cobertura === null || $inicioCobertura === null
                || ($deSolicitudesPropias && $urlOrigen === null)
            ) {
                continue;
            }

            $finCobertura = $cobertura->fecha_fin_actividad;

            yield $this->evento(
                TipoEventoCalendario::COBERTURA,
                $cobertura->id,
                $trabajo->titulo,
                $inicioCobertura,
                $trabajo,
                $usuario,
                $verProyectos,
                fin: $finCobertura?->gt($inicioCobertura) ? $finCobertura : null,
                estado: $trabajo->estado_ejecucion?->value,
                responsables: $deSolicitudesPropias ? [] : $this->responsablesTrabajo($trabajo),
                urlOrigen: $urlOrigen,
            );
        }
    }

    /**
     * @param  Builder<EntregableTrabajo>  $entregables
     * @return iterable<int, Evento>
     */
    private function eventosPublicaciones(
        User $usuario,
        Builder $entregables,
        CarbonInterface $inicio,
        CarbonInterface $fin,
        bool $verProyectos,
    ): iterable {
        $publicaciones = Publicacion::query()
            ->whereIn(
                'entregable_id',
                (clone $entregables)->paraPublicacion()->select('entregables_trabajo.id'),
            )
            ->whereIn('estado', [
                EstadoPublicacion::PROGRAMADA->value,
                EstadoPublicacion::PUBLICADA->value,
                EstadoPublicacion::CANCELADA->value,
            ])
            ->where(fn(Builder $query): Builder => $query
                ->where(fn(Builder $programada): Builder => $this->enRango($programada, 'fecha_programada', $inicio, $fin))
                ->orWhere(fn(Builder $confirmada): Builder => $this->enRango(
                    $confirmada->publicadas()->whereNull('fecha_programada'),
                    'fecha_publicacion',
                    $inicio,
                    $fin,
                )))
            ->with([
                'entregable:id,trabajo_id,nombre',
                ...$this->relacionesConTrabajo('entregable.trabajo', $verProyectos),
                'plataforma:id,nombre',
                'responsable:id,name',
            ])
            ->get([
                'id',
                'entregable_id',
                'plataforma_id',
                'estado',
                'fecha_programada',
                'fecha_publicacion',
                'responsable_id',
                'publicado_por',
            ]);

        $ahora = Date::now()->startOfSecond();

        foreach ($publicaciones as $publicacion) {
            $entregable = $publicacion->entregable;
            $trabajo = $entregable?->trabajo;
            $estado = $publicacion->estado;
            $fechaReal = $publicacion->fecha_publicacion;
            $fecha = $publicacion->fecha_programada ?? $fechaReal;

            if (
                $entregable === null || $trabajo === null || $fecha === null
                || ($estado === EstadoPublicacion::PUBLICADA && !$publicacion->estaConfirmada())
            ) {
                continue;
            }

            $contexto = [];
            $plataforma = $publicacion->plataforma;

            if ($plataforma !== null) {
                $contexto[] = 'Plataforma: ' . $plataforma->nombre;
            }

            if (
                $estado === EstadoPublicacion::PUBLICADA
                && $publicacion->fecha_programada !== null
                && $fechaReal !== null
                && !$fechaReal->equalTo($publicacion->fecha_programada)
            ) {
                $contexto[] = 'Publicada el ' . $fechaReal->format('d/m/Y H:i');
            }

            if ($trabajo->estado_ejecucion === CodigoEstadoEjecucion::CANCELADO) {
                $contexto[] = 'Trabajo cancelado';
            }

            yield $this->evento(
                TipoEventoCalendario::PUBLICACION,
                $publicacion->id,
                'Publicación · ' . $entregable->nombre,
                $fecha,
                $trabajo,
                $usuario,
                $verProyectos,
                estado: $estado?->value,
                vencido: $estado === EstadoPublicacion::PROGRAMADA
                && $trabajo->estado_ejecucion !== CodigoEstadoEjecucion::CANCELADO
                && $fecha->lt($ahora),
                responsables: $this->persona($publicacion->responsable),
                descripcion: $contexto === [] ? null : implode(' · ', $contexto),
            );
        }
    }

    /**
     * @param  Builder<EntregableTrabajo>  $entregables
     * @return iterable<int, Evento>
     */
    private function eventosOperaciones(
        User $usuario,
        Builder $entregables,
        CarbonInterface $inicio,
        CarbonInterface $fin,
        bool $verProyectos,
    ): iterable {
        foreach ([TipoEventoCalendario::IMPRESION, TipoEventoCalendario::ENTREGA] as $tipo) {
            $esImpresion = $tipo === TipoEventoCalendario::IMPRESION;
            $columnaFecha = $esImpresion ? 'fecha_impresion' : 'fecha_entrega';
            $columnaDestino = $esImpresion ? 'se_imprime' : 'se_entrega';
            $relacionPersona = $esImpresion ? 'impresor' : 'entregador';
            $titulo = $esImpresion ? 'Impresión realizada' : 'Entrega realizada';

            $operaciones = $this->enRango(
                (clone $entregables)->where($columnaDestino, true),
                $columnaFecha,
                $inicio,
                $fin,
            )->with([
                        ...$this->relacionesConTrabajo('trabajo', $verProyectos),
                        $relacionPersona . ':id,name',
                    ])->get([
                        'id',
                        'trabajo_id',
                        'nombre',
                        'se_imprime',
                        'se_entrega',
                        'fecha_impresion',
                        'impreso_por',
                        'cantidad_impresiones',
                        'fecha_entrega',
                        'entregado_por',
                    ]);

            foreach ($operaciones as $entregable) {
                $trabajo = $entregable->trabajo;
                $fecha = $esImpresion ? $entregable->fecha_impresion : $entregable->fecha_entrega;
                $realizada = $esImpresion ? $entregable->impresionRealizada() : $entregable->entregaRealizada();

                if ($trabajo === null || $fecha === null || !$realizada) {
                    continue;
                }

                yield $this->evento(
                    $tipo,
                    $entregable->id,
                    $titulo . ' · ' . $entregable->nombre,
                    $fecha,
                    $trabajo,
                    $usuario,
                    $verProyectos,
                    estado: 'realizado',
                    responsables: $this->persona(
                        $esImpresion ? $entregable->impresor : $entregable->entregador,
                    ),
                );
            }
        }
    }

    /** @return iterable<int, Evento> */
    private function eventosEfemerides(
        User $usuario,
        CarbonInterface $inicio,
        CarbonInterface $fin,
        bool $verProyectos,
    ): iterable {
        if (Gate::forUser($usuario)->denies('viewAny', Efemeride::class)) {
            return;
        }

        $desde = $inicio->toDateString();
        $hasta = $fin->toDateString();
        $ultimoDia = $fin->copy()->subDay();
        $meses = [];

        for ($mes = $inicio->copy()->startOfMonth(); $mes->lte($ultimoDia); $mes = $mes->addMonth()) {
            $meses[] = $mes->month;
        }

        $efemerides = Efemeride::query()
            ->activos()
            ->where(fn(Builder $query): Builder => $query
                ->where(fn(Builder $unicas): Builder => $unicas
                    ->where('es_recurrente', false)
                    ->where('fecha', '>=', $desde)
                    ->where('fecha', '<', $hasta))
                ->orWhere(fn(Builder $anuales): Builder => $anuales
                    ->where('es_recurrente', true)
                    ->whereIn('mes', $meses)))
            ->with($verProyectos ? ['proyecto:id,nombre'] : [])
            ->get(['id', 'nombre', 'fecha', 'dia', 'mes', 'es_recurrente', 'proyecto_id']);

        foreach ($efemerides as $efemeride) {
            $url = route('catalogos.efemerides.index', [
                'efemeride_id' => $efemeride->id,
            ], absolute: false);

            foreach ($this->fechasEfemeride($efemeride, $inicio, $fin) as $fecha) {
                yield $this->datosEvento(
                    TipoEventoCalendario::EFEMERIDE,
                    $efemeride->id,
                    $efemeride->nombre,
                    $fecha,
                    $url,
                    proyecto: $verProyectos ? $efemeride->proyecto : null,
                    diaCompleto: true,
                    descripcion: $efemeride->es_recurrente ? 'Conmemoración anual' : 'Conmemoración única',
                    ocurrencia: $fecha,
                );
            }
        }
    }

    /** @return iterable<int, string> */
    private function fechasEfemeride(
        Efemeride $efemeride,
        CarbonInterface $inicio,
        CarbonInterface $fin,
    ): iterable {
        if (!$efemeride->es_recurrente) {
            if ($efemeride->fecha !== null) {
                yield $efemeride->fecha->toDateString();
            }

            return;
        }

        $mes = $efemeride->mes;
        $dia = $efemeride->dia;

        if ($mes === null || $dia === null) {
            return;
        }

        $desde = $inicio->toDateString();
        $hasta = $fin->toDateString();
        $ultimoAnio = $fin->copy()->subDay()->year;

        for ($anio = $inicio->year; $anio <= $ultimoAnio; $anio++) {
            if (!checkdate($mes, $dia, $anio)) {
                continue;
            }

            $fecha = sprintf('%04d-%02d-%02d', $anio, $mes, $dia);

            if ($fecha >= $desde && $fecha < $hasta) {
                yield $fecha;
            }
        }
    }

    /** @return iterable<int, Evento> */
    private function eventosCampanas(
        User $usuario,
        CarbonInterface $inicio,
        CarbonInterface $fin,
        bool $verProyectos,
    ): iterable {
        if (!$this->iniciativas->verPlanificaciones($usuario)) {
            return;
        }

        $coberturaCoincidente = $this->trabajos->visiblesPara($usuario)
            ->select('trabajos_comunicacionales.id')
            ->whereColumn(
                'trabajos_comunicacionales.iniciativa_id',
                'planificaciones_comunicacionales.iniciativa_id',
            )
            ->where('trabajos_comunicacionales.estado_ejecucion', '!=', CodigoEstadoEjecucion::CANCELADO->value)
            ->whereHas('detalleCobertura', fn(Builder $cobertura): Builder => $cobertura
                ->whereColumn(
                    'detalles_cobertura.fecha_inicio_evento',
                    'planificaciones_comunicacionales.fecha_ocurrencia',
                ));

        $campanas = $this->enRango(PlanificacionComunicacional::query(), 'fecha_ocurrencia', $inicio, $fin)
            ->whereHas('iniciativa', fn(Builder $iniciativa): Builder => $iniciativa->planificaciones())
            ->whereNotExists($coberturaCoincidente->toBase())
            ->with([
                'iniciativa:id,codigo,nombre_actividad,proyecto_id',
                ...($verProyectos ? ['iniciativa.proyecto:id,nombre'] : []),
            ])
            ->get(['id', 'iniciativa_id', 'fecha_ocurrencia']);

        foreach ($campanas as $campana) {
            $iniciativa = $campana->iniciativa;
            $fecha = $campana->fecha_ocurrencia;

            if ($iniciativa === null || $fecha === null) {
                continue;
            }

            yield $this->datosEvento(
                TipoEventoCalendario::CAMPANA,
                $campana->id,
                $iniciativa->nombre_actividad,
                $fecha->toIso8601String(),
                route('iniciativas.show', ['iniciativa' => $iniciativa->codigo], absolute: false),
                proyecto: $verProyectos ? $iniciativa->proyecto : null,
                descripcion: 'Ocurrencia prevista de la campaña',
            );
        }
    }

    /**
     * @template TModelo of Model
     *
     * @param  Builder<TModelo>  $consulta
     * @return Builder<TModelo>
     */
    private function enRango(
        Builder $consulta,
        string $columna,
        CarbonInterface $inicio,
        CarbonInterface $fin,
    ): Builder {
        return $consulta->where($columna, '>=', $inicio)->where($columna, '<', $fin);
    }

    /** @return list<string> */
    private function relacionesConTrabajo(string $rutaTrabajo, bool $verProyectos): array
    {
        return [
            $rutaTrabajo . ':id,codigo,iniciativa_id,estado_ejecucion',
            ...($verProyectos ? array_map(
                fn(string $relacion): string => $rutaTrabajo . '.' . $relacion,
                self::RELACIONES_PROYECTO,
            ) : []),
        ];
    }

    /** @return list<Opcion> */
    private function responsablesTrabajo(TrabajoComunicacional $trabajo): array
    {
        return array_values($trabajo->asignaciones
            ->map(fn(AsignacionTrabajo $asignacion): array => [
                'id' => $asignacion->usuario->id,
                'nombre' => $asignacion->usuario->name,
            ])
            ->all());
    }

    /** @return list<Opcion> */
    private function persona(?User $usuario): array
    {
        return $usuario === null ? [] : [['id' => $usuario->id, 'nombre' => $usuario->name]];
    }

    /**
     * @param  list<Opcion>  $responsables
     * @return Evento
     */
    private function evento(
        TipoEventoCalendario $tipo,
        int $origenId,
        string $titulo,
        CarbonInterface $inicio,
        TrabajoComunicacional $trabajo,
        User $usuario,
        bool $verProyectos,
        ?CarbonInterface $fin = null,
        ?string $estado = null,
        bool $vencido = false,
        array $responsables = [],
        ?string $descripcion = null,
        ?string $urlOrigen = null,
    ): array {
        $proyecto = null;
        $iniciativa = $verProyectos ? $trabajo->iniciativa : null;

        if ($iniciativa !== null && $this->iniciativas->view($usuario, $iniciativa)) {
            $proyecto = $iniciativa->proyecto;
        }

        $url = $urlOrigen ?? route(
            'trabajos.show',
            ['trabajo' => $trabajo->codigo],
            absolute: false,
        );

        if ($urlOrigen === null && $tipo === TipoEventoCalendario::COBERTURA) {
            $url .= '#informacion-original-trabajo';
        }
        return [
            ...$this->datosEvento(
                $tipo,
                $origenId,
                $titulo,
                $inicio->toIso8601String(),
                $url,
                proyecto: $proyecto,
                descripcion: $descripcion,
            ),
            'fin' => $fin?->toIso8601String(),
            'estado' => $estado,
            'vencido' => $vencido,
            'responsables' => $responsables,
        ];
    }

    /** @return Evento */
    private function datosEvento(
        TipoEventoCalendario $tipo,
        int $origenId,
        string $titulo,
        string $inicio,
        string $url,
        ?Proyecto $proyecto = null,
        bool $diaCompleto = false,
        ?string $descripcion = null,
        ?string $ocurrencia = null,
    ): array {
        $id = $tipo->value . ':' . $origenId;

        return [
            'id' => $ocurrencia === null ? $id : $id . ':' . $ocurrencia,
            'tipo' => $tipo->value,
            'titulo' => $titulo,
            'inicio' => $inicio,
            'fin' => null,
            'dia_completo' => $diaCompleto,
            'estado' => null,
            'vencido' => false,
            'proyecto' => $proyecto === null ? null : [
                'id' => $proyecto->id,
                'nombre' => $proyecto->nombre,
            ],
            'responsables' => [],
            'descripcion' => $descripcion,
            'origen_id' => $origenId,
            'url_origen' => $url,
        ];
    }
}

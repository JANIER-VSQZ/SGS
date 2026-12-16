<?php

declare(strict_types=1);

namespace App\Services;

use AgendaDashboard;
use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\TipoEventoCalendario;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Policies\Solicitudes\TrabajoPolicy;
use App\Services\Solicitudes\Trabajos\ConsultaAtencionTrabajos;
use App\Services\Solicitudes\Calendario\ConsultaCalendario;
use Carbon\CarbonInterface;
use DatosDashboard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;

/**
 * @phpstan-type AccesoRapido 'nueva_solicitud'|'nueva_planificacion'|'mis_solicitudes'|'mis_trabajos'|'calendario'|'revisar_solicitudes'|'administrar_usuarios'|'administrar_roles'
 * @phpstan-type MotivoAtencion 'solicitud_requiere_cambios'|'solicitud_reenviada'|'solicitud_pendiente_revision'|'trabajo_sin_asignar'|'trabajo_vencido'|'trabajo_proximo_a_vencer'|'publicacion_vencida'|'impresion_pendiente'|'entrega_pendiente'
 * @phpstan-type Periodo array{inicio: string, fin_exclusivo: string}
 * @phpstan-type EnlaceListado array{etiqueta: string, url: string}
 * @phpstan-type FilaAtencion array{
 *     id: string,
 *     codigo: string,
 *     titulo: string,
 *     motivos: non-empty-list<MotivoAtencion>,
 *     fecha: string|null,
 *     url: string
 * }
 * @phpstan-type EventoAgenda array{
 *     id: string,
 *     tipo: value-of<TipoEventoCalendario>,
 *     titulo: string,
 *     inicio: string,
 *     fin: string|null,
 *     dia_completo: bool,
 *     estado: string|null,
 *     vencido: bool,
 *     url_origen: string
 * }
 * @phpstan-type TrabajoDashboard array{
 *     codigo: string,
 *     titulo: string,
 *     servicio: string,
 *     estado_ejecucion: value-of<CodigoEstadoEjecucion>,
 *     fecha_limite: string,
 *     vencido: bool,
 *     principal: bool
 * }
 * @phpstan-type SolicitudDashboard array{
 *     codigo: string,
 *     nombre_actividad: string,
 *     fecha_envio: string,
 *     estados_aprobacion: list<value-of<CodigoEstadoAprobacion>>,
 *     puede_corregir: bool
 * }
 * @phpstan-type EstadoTrabajosDashboard array{
 *     periodo: Periodo,
 *     total: non-negative-int,
 *     distribucion: array<value-of<CodigoEstadoEjecucion>, non-negative-int>
 * }
 * @phpstan-type EventoActividad array{
 *     id: int,
 *     accion: string,
 *     descripcion: string,
 *     fecha: string,
 *     persona: string|null,
 *     url: string|null
 * }
 * @phpstan-type AtencionDashboard array{
 *     elementos: list<FilaAtencion>,
 *     enlaces: list<EnlaceListado>
 * }
 * 
 * @phpstan-type AgendaDashboard array{
 *     periodo: Periodo,
 *     eventos: list<EventoAgenda>,
 *     url_calendario: string|null
 * }
 * 
 * @phpstan-type DatosDashboard array{
 *     fechaActual: string,
 *     zonaHoraria: string,
 *     accesosRapidos: list<AccesoRapido>,
 *     requiereAtencion: AtencionDashboard|null,
 *     proximasActividades: AgendaDashboard|null,
 *     misTrabajos: list<TrabajoDashboard>|null,
 *     misSolicitudes: list<SolicitudDashboard>|null,
 *     estadoTrabajos: EstadoTrabajosDashboard|null,
 *     actividadReciente: list<EventoActividad>|null
 * }
 */
class ConsultaDashboard
{
    private const int LIMITE_ATENCION = 6;

    private const int LIMITE_LISTADO = 6;

    private const int LIMITE_AGENDA = 6;

    private const array PRIORIDAD_ATENCION = [
        'solicitud_requiere_cambios' => 1,
        'trabajo_vencido' => 2,
        'publicacion_vencida' => 3,
        'solicitud_reenviada' => 4,
        'solicitud_pendiente_revision' => 5,
        'trabajo_sin_asignar' => 6,
        'trabajo_proximo_a_vencer' => 7,
        'impresion_pendiente' => 8,
        'entrega_pendiente' => 9,
    ];

    public function __construct(
        private readonly IniciativaPolicy $iniciativas,
        private readonly TrabajoPolicy $trabajos,
        private readonly ConsultaAtencionTrabajos $atencionTrabajos,
        private readonly ConsultaCalendario $calendario,
        private readonly ConsultaActividadDashboard $actividad,
    ) {
    }

    /** @return DatosDashboard */
    public function datos(User $usuario): array
    {
        $zona = config()->string('app.timezone');
        $ahora = Date::now($zona)->toImmutable()->startOfSecond();
        $gate = Gate::forUser($usuario);
        $vercalendario = $gate->allows('calendario.ver');
        $verPropias = $gate->allows('solicitudes.ver_propias')
            && $gate->allows('viewAny', IniciativaComunicacional::class);
        $puedeCorregir = $verPropias && $gate->allows('solicitudes.crear');
        $puedeRevisar = $gate->allows('revisarSolicitudes', IniciativaComunicacional::class);
        $verMisTrabajos = $gate->allows('verMisTrabajos', TrabajoComunicacional::class);

        $corregibles = $puedeCorregir ? $this->solicitudesCorregibles($usuario) : [];
        $alertasTrabajo = $this->atencionTrabajos->consultar($usuario, $ahora, self::LIMITE_ATENCION);
        $elementos = $alertasTrabajo['elementos'] ?? [];
        $enlaces = $alertasTrabajo['enlaces'] ?? [];

        if ($puedeCorregir) {
            foreach ($corregibles as $iniciativa) {
                $elementos[] = $this->filaSolicitud(
                    $iniciativa,
                    'solicitud_requiere_cambios',
                    $iniciativa->solicitud?->fecha_envio,
                    'solicitudes.corregir',
                );
            }
            $enlaces[] = [
                'etiqueta' => 'Mis solicitudes con cambios',
                'url' => route('solicitudes.index', [
                    'estado_aprobacion' => CodigoEstadoAprobacion::REQUIERE_CAMBIOS->value,
                ], absolute: false),
            ];
        }

        if ($puedeRevisar) {
            $elementos = [...$elementos, ...$this->solicitudesParaRevision($usuario)];
            $enlaces[] = [
                'etiqueta' => 'Revisión de solicitudes',
                'url' => route('solicitudes.aprobaciones.index', absolute: false),
            ];
        }

        usort(
            $elementos,
            static fn(array $primero, array $segundo): int => self::PRIORIDAD_ATENCION[$primero['motivos'][0]]
                <=> self::PRIORIDAD_ATENCION[$segundo['motivos'][0]],
        );

        return [
            'fechaActual' => $ahora->toDateString(),
            'zonaHoraria' => $zona,
            'accesosRapidos' => array_keys(array_filter([
                'nueva_solicitud' => $verPropias && $gate->allows('create', IniciativaComunicacional::class),
                'nueva_planificacion' => $gate->allows('planificar', IniciativaComunicacional::class),
                'mis_solicitudes' => $verPropias,
                'mis_trabajos' => $verMisTrabajos,
                'calendario' => $vercalendario,
                'revisar_solicitudes' => $puedeRevisar,
                'administrar_usuarios' => $gate->allows('usuarios.administrar'),
                'administrar_roles' => $gate->allows('roles.gestionar'),
            ])),
            'requiereAtencion' => $puedeCorregir || $puedeRevisar || $alertasTrabajo !== null
                ? ['elementos' => array_slice($elementos, 0, self::LIMITE_ATENCION), 'enlaces' => $enlaces]
                : null,
            'proximasActividades' => $this->proximasActividades(
                $usuario,
                $ahora,
                $vercalendario,
                $verPropias,
            ),
            'misTrabajos' => $verMisTrabajos ? $this->misTrabajos($usuario, $ahora) : null,
            'misSolicitudes' => $verPropias ? $this->misSolicitudes($usuario, $corregibles) : null,
            'estadoTrabajos' => $gate->allows('viewAny', TrabajoComunicacional::class)
                ? $this->estadoTrabajos($usuario, $ahora)
                : null,
            'actividadReciente' => $this->actividad->consultar($usuario),
        ];
    }

    /** @return EstadoTrabajosDashboard */
    private function estadoTrabajos(User $usuario, CarbonInterface $ahora): array
    {
        $hoy = $ahora->copy()->startOfDay();
        $inicio = $hoy->copy()->subDays(29);
        $fin = $hoy->copy()->addDay();

        $conteos = $this->trabajos->visiblesPara($usuario)
            ->where('trabajos_comunicacionales.created_at', '>=', $inicio)
            ->where('trabajos_comunicacionales.created_at', '<', $fin)
            ->toBase()
            ->select('trabajos_comunicacionales.estado_ejecucion')
            ->selectRaw('COUNT(*) AS cantidad')
            ->groupBy('trabajos_comunicacionales.estado_ejecucion')
            ->pluck('cantidad', 'estado_ejecucion');

        $distribucion = [];

        foreach (CodigoEstadoEjecucion::cases() as $estado) {
            $distribucion[$estado->value] = max(0, (int) $conteos->get($estado->value, 0));
        }

        return [
            'periodo' => [
                'inicio' => $inicio->toDateString(),
                'fin_exclusivo' => $fin->toDateString(),
            ],
            'total' => array_sum($distribucion),
            'distribucion' => $distribucion,
        ];
    }

    /** @return AgendaDashboard|null */
    private function proximasActividades(
        User $usuario,
        CarbonInterface $ahora,
        bool $verCalendario,
        bool $verPropias,
    ): ?array {
        if (!$verCalendario && !$verPropias) {
            return null;
        }

        $inicio = $ahora->copy()->startOfDay();
        $fin = $inicio->copy()->addDays(7);
        $periodo = [
            'inicio' => $inicio->toDateString(),
            'fin_exclusivo' => $fin->toDateString(),
        ];

        $eventos = $verCalendario
            ? $this->calendario->eventos($usuario, [
                'inicio' => $periodo['inicio'],
                'fin' => $periodo['fin_exclusivo'],
            ])['eventos']
            : $this->calendario->eventosDeSolicitudesPropias($usuario, $inicio, $fin);
        
        $eventos = array_slice($eventos, 0, self::LIMITE_AGENDA);

        return [
            'periodo' => $periodo,
            'eventos' => array_map(static fn(array $evento): array => [
                'id' => $evento['id'],
                'tipo' => $evento['tipo'],
                'titulo' => $evento['titulo'],
                'inicio' => $evento['inicio'],
                'fin' => $evento['fin'],
                'dia_completo' => $evento['dia_completo'],
                'estado' => $evento['estado'],
                'vencido' => $evento['vencido'],
                'url_origen' => $evento['url_origen'],
            ], $eventos),
            'url_calendario' => $verCalendario ? route('calendario.index', absolute: false) : null,
        ];
    }

    /** @return list<IniciativaComunicacional> */
    private function solicitudesCorregibles(User $usuario): array
    {
        $iniciativas = $this->solicitudesPropias($usuario)
            ->with('solicitud.ultimaRevision:id,solicitud_id,ronda,decision,reenvio_id')
            ->whereHas('solicitud.ultimaRevision', static fn(Builder $revision): Builder => $revision
                ->where('decision', CodigoEstadoAprobacion::REQUIERE_CAMBIOS)
                ->whereNull('reenvio_id'))
            ->lazy(32)
            ->filter(fn(IniciativaComunicacional $iniciativa): bool => $this->iniciativas
                ->corregirSolicitud($usuario, $iniciativa))
            ->take(self::LIMITE_ATENCION)
            ->all();

        return array_values($iniciativas);
    }

    /** @return Builder<IniciativaComunicacional> */
    private function solicitudesPropias(User $usuario): Builder
    {
        /** @var Builder<IniciativaComunicacional> $consulta */
        $consulta = IniciativaComunicacional::query()
            ->select(['id', 'codigo', 'nombre_actividad', 'origen'])
            ->solicitudes()
            ->whereRelation('solicitud', 'solicitante_id', $usuario->id)
            ->with([
                'solicitud:id,iniciativa_id,solicitante_id,fecha_envio',
                'trabajos:id,iniciativa_id,estado_aprobacion,estado_ejecucion',
            ])
            ->orderByDesc($this->fechaEnvio())
            ->orderByDesc('id');

        return $consulta;
    }

    /**
     * @param  list<IniciativaComunicacional>  $corregibles
     * @return list<SolicitudDashboard>
     */
    private function misSolicitudes(User $usuario, array $corregibles): array
    {
        $corregibles = array_slice($corregibles, 0, self::LIMITE_LISTADO);
        $ids = array_map(
            static fn(IniciativaComunicacional $iniciativa): int => $iniciativa->id,
            $corregibles,
        );
        $faltantes = self::LIMITE_LISTADO - count($corregibles);
        $recientes = $faltantes > 0
            ? $this->solicitudesPropias($usuario)->whereKeyNot($ids)->limit($faltantes)->get()->all()
            : [];

        $filas = [];
        foreach ([...$corregibles, ...$recientes] as $iniciativa) {
            if ($iniciativa->solicitud === null) {
                continue;
            }

            $estados = [];
            foreach ($iniciativa->trabajos as $trabajo) {
                $estado = $trabajo->estado_aprobacion?->value;
                if ($estado !== null && !in_array($estado, $estados, true)) {
                    $estados[] = $estado;
                }
            }

            $filas[] = [
                'codigo' => $iniciativa->codigo,
                'nombre_actividad' => $iniciativa->nombre_actividad,
                'fecha_envio' => $iniciativa->solicitud->fecha_envio->toIso8601String(),
                'estados_aprobacion' => $estados,
                'puede_corregir' => in_array($iniciativa->id, $ids, true),
            ];
        }

        return $filas;
    }

    /** @return list<FilaAtencion> */
    private function solicitudesParaRevision(User $usuario): array
    {
        $solicitudes = IniciativaComunicacional::query()
            ->select(['id', 'codigo', 'nombre_actividad', 'origen'])
            ->solicitudes()
            ->whereHas('solicitud', static fn(Builder $solicitud): Builder => $solicitud
                ->where(static fn(Builder $autor): Builder => $autor
                    ->where('solicitante_id', '!=', $usuario->id)
                    ->orWhereNull('solicitante_id')))
            ->whereHas('trabajos', static fn(Builder $trabajos): Builder => $trabajos
                ->evaluablesParaAprobacion())
            ->withExists([
                'solicitud as reenviada' => static fn(Builder $solicitud): Builder => $solicitud
                    ->whereHas('ultimaRevision', static fn(Builder $revision): Builder => $revision
                        ->whereNotNull('reenvio_id')),
            ])
            ->with([
                'solicitud:id,iniciativa_id,solicitante_id,fecha_envio',
                'solicitud.ultimaRevision:id,solicitud_id,ronda,reenvio_id',
                'solicitud.ultimaRevision.reenvio:id,created_at',
            ])
            ->orderByDesc('reenviada')
            ->orderBy($this->fechaEnvio())
            ->orderBy('id')
            ->limit(self::LIMITE_ATENCION)
            ->get();

        $filas = [];
        foreach ($solicitudes as $iniciativa) {
            if (!$this->iniciativas->decidirSolicitud($usuario, $iniciativa)) {
                continue;
            }

            $solicitud = $iniciativa->solicitud;
            $reenvio = $solicitud?->ultimaRevision?->reenvio;

            $filas[] = $this->filaSolicitud(
                $iniciativa,
                $reenvio === null ? 'solicitud_pendiente_revision' : 'solicitud_reenviada',
                $reenvio->created_at ?? $solicitud?->fecha_envio,
                'solicitudes.aprobaciones.show',
            );
        }

        return $filas;
    }

    /** @return Builder<Solicitud> */
    private function fechaEnvio(): Builder
    {
        return Solicitud::query()->select('fecha_envio')
            ->whereColumn('solicitudes.iniciativa_id', 'iniciativas_comunicacionales.id');
    }

    /**
     * @param  MotivoAtencion  $motivo
     * @return FilaAtencion
     */
    private function filaSolicitud(
        IniciativaComunicacional $iniciativa,
        string $motivo,
        ?CarbonInterface $fecha,
        string $ruta,
    ): array {
        return [
            'id' => 'solicitud:' . $iniciativa->codigo,
            'codigo' => $iniciativa->codigo,
            'titulo' => $iniciativa->nombre_actividad,
            'motivos' => [$motivo],
            'fecha' => $fecha?->toIso8601String(),
            'url' => route($ruta, ['iniciativa' => $iniciativa->codigo], absolute: false),
        ];
    }

    /** @return list<TrabajoDashboard> */
    private function misTrabajos(User $usuario, CarbonInterface $ahora): array
    {
        $trabajos = $this->trabajos->visiblesPara($usuario)
            ->disponiblesParaEjecucion()
            ->asignadosA($usuario->id)
            ->select([
                'id',
                'codigo',
                'titulo',
                'tipo_servicio_id',
                'estado_aprobacion',
                'estado_ejecucion',
                'fecha_entrega_acordada',
                'fecha_entrega_solicitada',
            ])
            ->with('tipoServicio:id,nombre')
            ->addSelect([
                'principal' => AsignacionTrabajo::query()
                    ->activas()
                    ->deUsuario($usuario->id)
                    ->principales()
                    ->whereColumn('asignaciones_trabajo.trabajo_id', 'trabajos_comunicacionales.id')
                    ->selectRaw('1')
                    ->limit(1),
            ])
            ->orderByRaw('COALESCE(fecha_entrega_acordada, fecha_entrega_solicitada)')
            ->orderBy('id')
            ->limit(self::LIMITE_LISTADO)
            ->get();

        $filas = [];
        foreach ($trabajos as $trabajo) {
            $estado = $trabajo->estado_ejecucion;
            if ($estado === null) {
                continue;
            }

            $filas[] = [
                'codigo' => $trabajo->codigo,
                'titulo' => $trabajo->titulo,
                'servicio' => $trabajo->tipoServicio->nombre,
                'estado_ejecucion' => $estado->value,
                'fecha_limite' => $trabajo->fechaLimite()->toIso8601String(),
                'vencido' => $trabajo->estaVencido($ahora),
                'principal' => (bool) $trabajo->getAttribute('principal'),
            ];
        }

        return $filas;
    }
}

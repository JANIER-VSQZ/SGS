<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Enums\Solicitudes\OrientacionVideo;
use App\Enums\Solicitudes\TipoProduccionVideo;
use App\Enums\Solicitudes\UnidadMedida;
use App\Models\Organigrama\DepartamentoGeografico;
use App\Models\Organigrama\Municipio;
use App\Models\Solicitudes\Archivos\IniciativaArchivo;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Catalogos\DimensionProducto;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\ModalidadCobertura;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use App\Models\Solicitudes\Catalogos\TipoProducto;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Models\Solicitudes\Trabajos\DetalleVideo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Policies\Solicitudes\TrabajoPolicy;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DatosIniciativa
{
    public function __construct(
        private IniciativaPolicy $policy,
        private RequisitosAdjuntos $requisitos,
        private RevisionesSolicitud $revisiones,
        private TrabajoPolicy $trabajos,
    ) {}

    /** @return array{trabajosAccesibles: list<int>, seguimientoTrabajos: list<array{id: int, responsable: ?string, fecha_limite: string}>} */
    public function seguimientoTrabajos(IniciativaComunicacional $iniciativa, User $usuario): array
    {
        $visibles = $this->trabajos->visiblesPara($usuario)
            ->where('iniciativa_id', $iniciativa->id)
            ->with(['asignaciones' => fn (HasMany $asignaciones) => $asignaciones
                ->activas()->principales()->with('usuario:id,name')])
            ->get();

        $seguimiento = array_values($visibles->map(fn (TrabajoComunicacional $trabajo): array => [
            'id' => $trabajo->id,
            'responsable' => $trabajo->asignaciones->first()?->usuario?->name,
            'fecha_limite' => $trabajo->fechaLimite()->format('Y-m-d\TH:i'),
        ])->all());

        return [
            'trabajosAccesibles' => array_column($seguimiento, 'id'),
            'seguimientoTrabajos' => $seguimiento,
        ];
    }

    /** @return array<string, mixed> */
    public function encabezado(IniciativaComunicacional $iniciativa, User $usuario): array
    {
        return [
            'id' => $iniciativa->id,
            'codigo' => $iniciativa->codigo,
            'nombre_actividad' => $iniciativa->nombre_actividad,
            'origen' => $iniciativa->origen?->value,
            'proyecto' => $iniciativa->proyecto?->nombre,
            'persona' => ($iniciativa->esSolicitud() ? $iniciativa->solicitud?->solicitante : $iniciativa->creador)?->name,
            'fecha_registro' => $iniciativa->created_at?->format('Y-m-d\TH:i'),
            'puede_editar' => $this->policy->update($usuario, $iniciativa),
            'puede_cancelar' => $this->policy->cancelar($usuario, $iniciativa),
        ];
    }

    /** @return array<string, mixed> */
    public function trabajoBasico(TrabajoComunicacional $trabajo): array
    {
        return [
            'id' => $trabajo->id,
            'codigo' => $trabajo->codigo,
            'titulo' => $trabajo->titulo,
            'servicio' => $trabajo->tipoServicio->nombre,
            'estado_aprobacion' => $trabajo->estado_aprobacion?->value,
            'estado_ejecucion' => $trabajo->estado_ejecucion?->value,
        ];
    }

    /**
     * @param  Collection<int, TrabajoComunicacional>  $trabajos
     * @return array{
     *     estado: value-of<Ejecucion>|'sin_trabajos'|'sin_trabajos_operativos',
     *     porcentaje: int|null,
     *     operativos: int,
     *     sin_iniciar: int,
     *     en_curso: int,
     *     en_pausa: int,
     *     terminados: int,
     *     cancelados: int,
     *     vencidos: int
     * }
     */
    public function resumenEjecucion(Collection $trabajos): array
    {
        $conteos = array_fill_keys(array_column(Ejecucion::cases(), 'value'), 0);
        $vencidos = 0;

        foreach ($trabajos as $trabajo) {
            $estado = $trabajo->estado_ejecucion;
            if ($estado === null || ($estado !== Ejecucion::CANCELADO && ! $trabajo->estaAceptado())) {
                continue;
            }

            $conteos[$estado->value]++;
            $vencidos += (int) $trabajo->estaVencido();
        }

        $sinIniciar = $conteos[Ejecucion::SIN_INICIAR->value];
        $enPausa = $conteos[Ejecucion::EN_PAUSA->value];
        $terminados = $conteos[Ejecucion::TERMINADO->value];
        $cancelados = $conteos[Ejecucion::CANCELADO->value];
        $operativos = array_sum($conteos) - $cancelados;

        return [
            'estado' => match (true) {
                $trabajos->isEmpty() => 'sin_trabajos',
                $cancelados === $trabajos->count() => Ejecucion::CANCELADO->value,
                $operativos === 0 => 'sin_trabajos_operativos',
                $terminados === $operativos => Ejecucion::TERMINADO->value,
                $sinIniciar === $operativos => Ejecucion::SIN_INICIAR->value,
                $enPausa === $operativos - $terminados => Ejecucion::EN_PAUSA->value,
                default => Ejecucion::EN_CURSO->value,
            },
            'porcentaje' => $operativos > 0 ? intdiv($terminados * 100, $operativos) : null,
            'operativos' => $operativos,
            'sin_iniciar' => $sinIniciar,
            'en_curso' => $conteos[Ejecucion::EN_CURSO->value],
            'en_pausa' => $enPausa,
            'terminados' => $terminados,
            'cancelados' => $cancelados,
            'vencidos' => $vencidos,
        ];
    }

    /** @return array<string, mixed> */
    public function detalle(IniciativaComunicacional $iniciativa, User $usuario, ?int $version = null): array
    {
        $contenido = $this->contenido($iniciativa, $usuario);

        return [
            ...$this->encabezado($iniciativa, $usuario),
            ...$contenido,
            'resumen_ejecucion' => $this->resumenEjecucion($iniciativa->trabajos),
            'puede_corregir' => $this->policy->corregirSolicitud($usuario, $iniciativa),
            'revisiones' => $iniciativa->solicitud === null ? [] : $this->revisiones->historial($iniciativa->solicitud),
            ...($version !== null ? ['version' => $version] : $this->seguimiento($iniciativa, $usuario)),
        ];
    }

    /** @return array{adjuntos: list<array<string, mixed>>, trabajos: list<array<string, mixed>>, ...<string, mixed>} */
    public function contenido(IniciativaComunicacional $iniciativa, User $usuario): array
    {
        $iniciativa->loadMissing([
            'proyecto', 'creador.empleado', 'solicitud.solicitante.empleado', 'planificacion',
            'trabajos.tipoServicio', 'trabajos.detalleCobertura.tiposCobertura',
            'trabajos.detalleCobertura.momentosClave', 'trabajos.detalleCobertura.vocerias',
            'trabajos.detalleCobertura.personasTestimonios', 'trabajos.detalleVideo.plataformasPublicacion', 'trabajos.detallesGraficos.plataformasPublicacion',
            'asociacionesArchivos.archivo', 'asociacionesArchivos.usoArchivo',
            'trabajos.asociacionesArchivos.archivo', 'trabajos.asociacionesArchivos.usoArchivo',
        ]);

        $persona = $iniciativa->esSolicitud() ? $iniciativa->solicitud?->solicitante : $iniciativa->creador;

        return [
            'empleado' => $persona?->empleado?->nombre_completo,
            'creador' => $iniciativa->creador->name,
            'fecha_envio' => $iniciativa->solicitud?->fecha_envio->format('Y-m-d\TH:i'),
            'planificacion' => $this->campos($iniciativa->planificacion),
            'adjuntos' => $this->adjuntos($iniciativa->asociacionesArchivos, $usuario),
            'trabajos' => array_values($iniciativa->trabajos->map(fn (TrabajoComunicacional $trabajo): array => $this->trabajo($trabajo, $usuario))->all()),
        ] + ($this->campos($iniciativa) ?? []);
    }

    /** @return array<string, mixed> */
    public function catalogos(bool $soloActivos): array
    {
        $servicios = TipoServicio::query()->when($soloActivos, fn ($query) => $query->activos())
            ->orderBy('nombre')->get(['id', 'nombre', 'codigo', 'descripcion', 'activo']);

        return [
            'proyectos' => $this->opciones(Proyecto::class, $soloActivos),
            'efemerides' => $this->opciones(Efemeride::class, $soloActivos),
            'prioridades' => $this->opciones(Prioridad::class, $soloActivos),
            'plataformas' => $this->opciones(Plataforma::class, $soloActivos),
            'modalidades' => ModalidadCobertura::query()->when($soloActivos, fn ($query) => $query->activos())
                ->orderBy('nombre')->get(['id', 'nombre', 'activo'])
                ->map(fn (ModalidadCobertura $modalidad): array => [
                    'id' => $modalidad->id,
                    'nombre' => $modalidad->nombre,
                    'activo' => $modalidad->activo,
                    'permite_sede' => $modalidad->permiteSede(),
                    'permite_reunion_virtual' => $modalidad->permiteReunionVirtual(),
                ]),
            'tipos_cobertura' => $this->opciones(TipoCobertura::class, $soloActivos),
            'departamentos' => DepartamentoGeografico::query()->orderBy('nombre')->get(['id', 'nombre']),
            'municipios' => Municipio::query()->with('departamentoGeografico:id,nombre')->orderBy('nombre')->get()
                ->map(fn (Municipio $municipio): array => [
                    'id' => $municipio->id,
                    'nombre' => $municipio->nombre.' · '.$municipio->departamentoGeografico->nombre,
                    'departamento_id' => $municipio->departamento_id,
                ]),
            'tipos_producto' => $this->opciones(TipoProducto::class, $soloActivos),
            'dimensiones' => DimensionProducto::query()->when($soloActivos, fn ($query) => $query->activos())
                ->orderBy('nombre')->get(['id', 'nombre', 'activo', 'ancho', 'alto', 'unidad_medida'])
                ->map(fn (DimensionProducto $dimension): array => [
                    'id' => $dimension->id,
                    'nombre' => $dimension->nombre,
                    'activo' => $dimension->activo,
                    'ancho' => $dimension->ancho,
                    'alto' => $dimension->alto,
                    'unidad' => $dimension->unidad_medida->value,
                ]),
            'unidades_medida' => array_map(fn (UnidadMedida $unidad): array => ['id' => $unidad->value, 'nombre' => match ($unidad) {
                UnidadMedida::PIXELES => 'Píxeles (px)',
                UnidadMedida::MILIMETROS => 'Milímetros (mm)',
                UnidadMedida::CENTIMETROS => 'Centímetros (cm)',
                UnidadMedida::METROS => 'Metros (m)',
                UnidadMedida::PULGADAS => 'Pulgadas (in)',
            }], UnidadMedida::cases()),
            'servicios' => $servicios,
            'tipos_produccion' => array_map(fn (TipoProduccionVideo $tipo): array => ['id' => $tipo->value, 'nombre' => match ($tipo) {
                TipoProduccionVideo::PRODUCCION => 'Producción',
                TipoProduccionVideo::EDICION => 'Edición',
                TipoProduccionVideo::PRODUCCION_EDICION => 'Producción y edición',
            }], TipoProduccionVideo::cases()),
            'orientaciones' => array_map(fn (OrientacionVideo $orientacion): array => ['id' => $orientacion->value, 'nombre' => Str::headline($orientacion->value)], OrientacionVideo::cases()),
            'requisitos_adjuntos' => $this->requisitos->paraServicios(array_values($servicios->map(fn (TipoServicio $servicio): int => $servicio->id)->all()))->map(fn (TipoServicioUsoArchivo $regla): array => [
                'tipo_servicio_id' => $regla->tipo_servicio_id,
                'id' => $regla->uso_archivo_id,
                'nombre' => match ($regla->usoArchivo->codigo) {
                    'agenda' => 'Agenda o programa',
                    'logotipo' => 'Logotipos oficiales',
                    default => $regla->usoArchivo->nombre,
                },
                'ambito' => $regla->ambito->value,
                'cantidad_minima' => $regla->cantidad_minima,
                'cantidad_maxima' => $regla->cantidad_maxima,
                'tamano_maximo_bytes' => $regla->tamano_maximo_bytes,
                'formatos_permitidos' => $regla->formatos_permitidos,
                'permite_enlace_externo' => $regla->permite_enlace_externo,
            ]),
            'limites_adjuntos' => config('iniciativas.adjuntos'),
        ];
    }

    /**
     * @param  class-string<Model>  $modelo
     * @return Collection<int, Model>
     */
    private function opciones(string $modelo, bool $soloActivos): Collection
    {
        return $modelo::query()->when($soloActivos, fn ($query) => $query->where('activo', true))
            ->orderBy('nombre')->get(['id', 'nombre', 'activo']);
    }

    /** @return array<string, mixed> */
    public function trabajo(TrabajoComunicacional $trabajo, User $usuario): array
    {
        $trabajo->loadMissing([
            'tipoServicio', 'detalleCobertura.tiposCobertura', 'detalleCobertura.momentosClave',
            'detalleCobertura.vocerias', 'detalleCobertura.personasTestimonios',
            'detalleVideo.plataformasPublicacion', 'detallesGraficos.plataformasPublicacion',
            'asociacionesArchivos.archivo', 'asociacionesArchivos.usoArchivo',
        ]);

        $cobertura = $trabajo->detalleCobertura;

        return [
            ...$this->trabajoBasico($trabajo),
            ...$this->campos($trabajo),
            'cobertura' => $cobertura === null ? null : [
                ...$this->campos($cobertura),
                'tipos_cobertura' => $cobertura->tiposCobertura->modelKeys(),
                'momentos_clave' => $cobertura->momentosClave->map(fn (Model $registro): array => $this->campos($registro)),
                'vocerias' => $cobertura->vocerias->map(fn (Model $registro): array => $this->campos($registro)),
                'personas_testimonios' => $cobertura->personasTestimonios->map(fn (Model $registro): array => $this->campos($registro)),
            ],
            'video' => $trabajo->detalleVideo === null ? null : $this->detalleConPlataformas($trabajo->detalleVideo),
            'graficos' => $trabajo->detallesGraficos->map(fn (DetalleProductoGrafico $registro): array => $this->detalleConPlataformas($registro)),
            'adjuntos' => $this->adjuntos($trabajo->asociacionesArchivos, $usuario),
            'motivo_cancelacion' => $trabajo->motivo_cancelacion,
            'motivo_rechazo' => $trabajo->motivo_rechazo,
        ];
    }

    /** @return array<string, mixed> */
    private function detalleConPlataformas(DetalleVideo|DetalleProductoGrafico $detalle): array
    {
        return [
            ...($this->campos($detalle) ?? []),
            'plataformas_publicacion_ids' => $detalle->plataformasPublicacion->modelKeys(),
        ];
    }

    /** @return array<string, mixed>|null */
    private function campos(?Model $modelo): ?array
    {
        if ($modelo === null) {
            return null;
        }

        $campos = ['id' => $modelo->getKey()];
        foreach ($modelo->getFillable() as $campo) {
            $valor = $modelo->getAttribute($campo);
            $campos[$campo] = match (true) {
                $valor instanceof CarbonInterface => $valor->format('Y-m-d\TH:i'),
                $valor instanceof BackedEnum => $valor->value,
                default => $valor,
            };
        }

        return $campos;
    }

    /**
     * @param  Collection<int, covariant IniciativaArchivo|TrabajoArchivo>  $asociaciones
     * @return list<array<string, mixed>>
     */
    private function adjuntos(Collection $asociaciones, User $usuario): array
    {
        return array_values($asociaciones->filter(fn (IniciativaArchivo|TrabajoArchivo $adjunto): bool => $this->policy->verAdjunto($usuario, $adjunto))
            ->map(fn (IniciativaArchivo|TrabajoArchivo $adjunto): array => [
                'id' => $adjunto->id,
                'archivo_id' => $adjunto->archivo_id,
                'uso_archivo_id' => $adjunto->uso_archivo_id,
                'uso' => $adjunto->usoArchivo->nombre,
                'nombre' => $adjunto->archivo->nombre_original,
                'tipo' => $adjunto->archivo->mime_type,
                'tamano_bytes' => $adjunto->archivo->tamano_bytes,
                'url_externa' => $adjunto->archivo->esArchivoExterno() && in_array(parse_url($adjunto->archivo->url_externa ?? '', PHP_URL_SCHEME), ['http', 'https'], true)
                    ? $adjunto->archivo->url_externa : null,
                'descargable' => ! $adjunto->archivo->esArchivoExterno() && $adjunto->archivo->disco === 'local',
                'es_interno' => $adjunto->es_interno,
            ])->all());
    }

    /** @return array<string, mixed> */
    private function seguimiento(IniciativaComunicacional $iniciativa, User $usuario): array
    {
        return [
            'historial' => $iniciativa->historial()->with('usuario:id,name')
                ->whereIn('accion', [
                    'iniciativa_registrada', 'iniciativa_actualizada', 'trabajo_retirado_de_registro', 'trabajo_cancelado', 'iniciativa_cancelada',
                    'cambios_solicitados', 'solicitud_reenviada', 'observaciones_confirmadas', 'trabajo_aceptado', 'trabajo_rechazado',
                ])
                ->latest()->orderByDesc('id')->get()->map(fn (HistorialIniciativa $evento): array => [
                    'id' => $evento->id,
                    'descripcion' => $evento->descripcion,
                    'persona' => $evento->usuario->name,
                    'fecha' => $evento->created_at->format('Y-m-d\TH:i'),
                ]),
            'comentarios' => $iniciativa->comentarios()->with('usuario:id,name')->whereNull('entregable_id')
                ->when(! $this->policy->gestionar($usuario), fn ($query) => $query->noInternos())
                ->latest()->get()->map(fn (ComentarioIniciativa $comentario): array => [
                    'id' => $comentario->id,
                    'descripcion' => $comentario->comentario,
                    'persona' => $comentario->usuario->name,
                    'fecha' => $comentario->created_at?->format('Y-m-d\TH:i'),
                ]),
        ];
    }
}

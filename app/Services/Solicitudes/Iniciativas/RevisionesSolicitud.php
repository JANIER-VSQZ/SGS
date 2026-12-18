<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\ObservacionRevision;
use App\Models\Solicitudes\Iniciativas\RevisionSolicitud;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RevisionesSolicitud
{
    public const array CAMPOS_GENERALES = [
        'proyecto_id', 'nombre_actividad', 'fecha_inicio', 'fecha_finalizacion', 'objetivo_comunicacional', 'descripcion',
        'publico_objetivo', 'mensaje_principal', 'observaciones',
    ];

    public const array CAMPOS_TRABAJO = [
        'titulo', 'prioridad_id', 'fecha_inicio_solicitada', 'fecha_entrega_solicitada', 'indicaciones_adicionales',
    ];

    private const array CAMPOS_COBERTURA = [
        'fecha_inicio_evento', 'fecha_fin_actividad', 'fecha_limite_cobertura', 'municipio_id', 'modalidad_id',
        'publico_participante', 'entidades_participantes', 'requiere_transporte', 'requiere_hospedaje',
        'requerimientos_especiales', 'lugar_evento', 'direccion', 'enlace_ubicacion', 'enlace_reunion_virtual',
        'tipos_cobertura', 'momentos_clave', 'vocerias', 'personas_testimonios',
    ];

    private const array CAMPOS_VIDEO = [
        'tipo_produccion', 'duracion_estimada_segundos', 'formato_video', 'orientacion', 'requiere_grabacion',
        'requiere_subtitulos', 'requiere_locucion', 'resolucion', 'relacion_aspecto',
    ];

    private const array CAMPOS_GRAFICOS = [
        'cantidad_piezas', 'dimensiones_id', 'ancho_personalizado', 'alto_personalizado', 'unidad_medida_personalizada',
        'tipo_producto_id', 'contenido_textual', 'descripcion', 'indicaciones_diseno',
    ];

    /**
     * @param  list<array{tipo: string, campo?: string|null, trabajo_id?: int|string|null, adjunto_id?: int|string|null, accion_archivo?: string|null, descripcion: string}>  $observaciones
     * @param  list<int|string>  $confirmadas
     */
    public function registrar(
        IniciativaComunicacional $iniciativa,
        User $usuario,
        Aprobacion $decision,
        int $version,
        ?string $motivo,
        array $observaciones,
        array $confirmadas,
    ): RevisionSolicitud {
        $solicitud = $iniciativa->solicitud()->firstOrFail();
        $pendientes = $this->porConfirmar($solicitud)->keyBy('id');
        $confirmadas = array_map('intval', $confirmadas);
        if (array_diff($confirmadas, $pendientes->modelKeys()) !== []) {
            throw ValidationException::withMessages(['confirmadas' => 'Selecciona observaciones pendientes de confirmación de esta solicitud.']);
        }
        if ($decision === Aprobacion::ACEPTADA && $pendientes->except($confirmadas)->isNotEmpty()) {
            throw ValidationException::withMessages(['confirmadas' => 'Confirma todas las observaciones pendientes antes de aceptar la solicitud.']);
        }

        $revision = $solicitud->revisiones()->make();
        $revision->revisor()->associate($usuario);
        $revision->ronda = max(0, (int) $solicitud->revisiones()->max('ronda')) + 1;
        abort_if($version < 0, 422);
        $revision->version_revisada = $version;
        $revision->decision = $decision;
        $revision->motivo = $motivo;

        if (! $revision->save()) {
            throw new RuntimeException('No se pudo guardar la revisión.');
        }

        foreach ($observaciones as $indice => $datos) {
            $observacion = $revision->observaciones()->make();
            $observacion->tipo = $datos['tipo'];
            $observacion->descripcion = $datos['descripcion'];
            $this->asociarElemento($iniciativa, $observacion, $datos, "observaciones.$indice");
            if (! $observacion->save()) {
                throw new RuntimeException('No se pudo guardar la observación.');
            }
        }

        foreach ($pendientes->only($confirmadas) as $observacion) {
            $observacion->resolucion()->associate($revision);
            if (! $observacion->save()) {
                throw new RuntimeException('No se pudo confirmar la observación.');
            }
        }

        return $revision;
    }

    /**
     * @param  array{tipo: string, campo?: string|null, trabajo_id?: int|string|null, adjunto_id?: int|string|null, accion_archivo?: string|null, descripcion: string}  $datos
     */
    private function asociarElemento(IniciativaComunicacional $iniciativa, ObservacionRevision $observacion, array $datos, string $ruta): void
    {
        $trabajo = null;
        $referencia = [];
        $campo = $datos['campo'] ?? null;
        $tipo = $datos['tipo'];

        if (isset($datos['trabajo_id'])) {
            $trabajo = $iniciativa->trabajos->find((int) $datos['trabajo_id']);
            if ($trabajo === null || ! in_array($trabajo->estado_aprobacion, [Aprobacion::PENDIENTE, Aprobacion::EN_REVISION], true)) {
                throw ValidationException::withMessages(["$ruta.trabajo_id" => 'El trabajo no está disponible para esta revisión.']);
            }
            $observacion->trabajo_id = $trabajo->id;
            $referencia = ['trabajo' => $trabajo->id, 'titulo' => $trabajo->titulo, 'codigo' => $trabajo->codigo];
        }

        if ($campo !== null) {
            $validos = $tipo === 'campo' ? self::CAMPOS_GENERALES : $this->camposTrabajo($trabajo?->tipoServicio->codigo);
            if (! in_array($campo, $validos, true)) {
                throw ValidationException::withMessages(["$ruta.campo" => 'Selecciona un campo válido para este elemento.']);
            }
            $observacion->campo = $campo;
        }

        if ($tipo === 'archivo') {
            $adjunto = ($trabajo ?? $iniciativa)->asociacionesArchivos->find((int) ($datos['adjunto_id'] ?? 0));
            if ($adjunto === null || $adjunto->es_interno) {
                throw ValidationException::withMessages(["$ruta.adjunto_id" => 'El adjunto no está disponible en este elemento.']);
            }
            $observacion->iniciativa_archivo_id = $trabajo === null ? $adjunto->id : null;
            $observacion->trabajo_archivo_id = $trabajo !== null ? $adjunto->id : null;
            $observacion->accion_archivo = $datos['accion_archivo'] ?? 'revisar';
            $referencia += ['adjunto' => $adjunto->id, 'archivo' => $adjunto->archivo->nombre_original];
        }

        $observacion->referencia = $referencia === [] ? null : $referencia;
    }

    /** @return list<string> */
    private function camposTrabajo(?CodigoTipoServicio $servicio): array
    {
        $detalles = match ($servicio) {
            CodigoTipoServicio::COBERTURA => ['cobertura', self::CAMPOS_COBERTURA],
            CodigoTipoServicio::VIDEO => ['video', self::CAMPOS_VIDEO],
            CodigoTipoServicio::PRODUCTO_GRAFICO => ['graficos', self::CAMPOS_GRAFICOS],
            null => null,
        };

        $campos = $servicio === CodigoTipoServicio::COBERTURA
            ? self::CAMPOS_TRABAJO
            : array_values(array_diff(self::CAMPOS_TRABAJO, ['fecha_inicio_solicitada']));

        return $detalles === null ? $campos : [
            ...$campos,
            ...array_map(fn (string $campo): string => $detalles[0].'.'.$campo, $detalles[1]),
        ];
    }

    /** @return Collection<int, ObservacionRevision> */
    private function porConfirmar(Solicitud $solicitud): Collection
    {
        return ObservacionRevision::query()
            ->whereHas('revision', fn ($query) => $query->where('solicitud_id', $solicitud->id)->whereNotNull('reenvio_id'))
            ->whereNull('revision_resolucion_id')
            ->get();
    }

    /** @param array<int|string, array{atendida?: bool|int|string, respuesta?: string|null}> $respuestas */
    public function responder(RevisionSolicitud $revision, array $respuestas): void
    {
        $observaciones = $revision->observaciones()->get()->keyBy('id');
        if (array_diff(array_keys($respuestas), $observaciones->modelKeys()) !== []) {
            throw ValidationException::withMessages(['respuestas' => 'Hay respuestas que no pertenecen a la ronda activa.']);
        }

        foreach ($observaciones as $observacion) {
            $datos = $respuestas[$observacion->id] ?? [];
            $atendida = (bool) ($datos['atendida'] ?? false);
            $respuesta = $datos['respuesta'] ?? null;
            if (! $atendida && ($respuesta === null || trim($respuesta) === '')) {
                throw ValidationException::withMessages(["respuestas.{$observacion->id}" => 'Marca la observación como atendida o escribe una respuesta.']);
            }

            $observacion->atendida = $atendida;
            $observacion->respuesta = $respuesta;
            if (! $observacion->save()) {
                throw new RuntimeException('No se pudo guardar la respuesta a la observación.');
            }
        }
    }

    /** @return list<array<string, mixed>> */
    public function historial(Solicitud $solicitud): array
    {
        return array_values($solicitud->revisiones()->with(['revisor:id,name', 'observaciones.resolucion:ronda,id', 'reenvio'])
            ->orderByDesc('ronda')->get()->map(fn (RevisionSolicitud $revision): array => [
                'id' => $revision->id,
                'ronda' => $revision->ronda,
                'version' => $revision->version_revisada,
                'decision' => $revision->decision->value,
                'motivo' => $revision->motivo,
                'revisor' => $revision->revisor->name,
                'fecha' => $revision->created_at?->format('Y-m-d\TH:i'),
                'reenvio' => $revision->reenvio === null ? null : [
                    'version' => $revision->reenvio->id,
                    'fecha' => $revision->reenvio->created_at->format('Y-m-d\TH:i'),
                    'antes' => $revision->reenvio->valores_anteriores['cambios'] ?? [],
                    'despues' => $revision->reenvio->valores_nuevos['cambios'] ?? [],
                ],
                'observaciones' => $revision->observaciones->map(fn (ObservacionRevision $observacion): array => [
                    'id' => $observacion->id,
                    'tipo' => $observacion->tipo,
                    'campo' => $observacion->campo,
                    'accion_archivo' => $observacion->accion_archivo,
                    'referencia' => $observacion->referencia,
                    'descripcion' => $observacion->descripcion,
                    'estado' => $observacion->estado(),
                    'respuesta' => $observacion->respuesta,
                    'ronda_resolucion' => $observacion->resolucion?->ronda,
                ])->values()->all(),
            ])->all());
    }
}

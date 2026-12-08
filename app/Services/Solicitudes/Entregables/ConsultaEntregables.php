<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Entregables;

use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\EntregableTrabajoPolicy;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Services\Solicitudes\Iniciativas\RequisitosAdjuntos;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class ConsultaEntregables
{
    public function __construct(
        private readonly EntregableTrabajoPolicy $entregable,
        private readonly IniciativaPolicy $iniciativas,
        private readonly RequisitosAdjuntos $requisitos,
    ) {}

    /**
     * @return array{
     *     puedeVerEntregables: bool,
     *     puedeCrearEntregable: bool,
     *     entregables: list<array<string, mixed>>,
     *     plataformas: list<array{id: int, nombre: string}>,
     *     usosEntregable: list<array{id: int, nombre: string, permite_enlace_externo: bool}>,
     *     limitesEntregables: array<string, mixed>
     * }
     */
    public function paraTrabajo(TrabajoComunicacional $trabajo, User $usuario, bool $verInterno): array
    {
        $gate = Gate::forUser($usuario);
        $gate->authorize('view', $trabajo);

        $props = [
            'puedeVerEntregables' => $gate->allows('viewAny', EntregableTrabajo::class),
            'puedeCrearEntregable' => false,
            'entregables' => [],
            'plataformas' => [],
            'usosEntregable' => [],
            'limitesEntregables' => [
                'max_archivo_kb' => config()->integer('iniciativas.adjuntos.max_archivo_kb'),
                'max_total_kb' => config()->integer('iniciativas.adjuntos.max_total_kb'),
                'max_archivos' => config()->integer('iniciativas.adjuntos.max_archivos'),
                'extensiones' => config()->array('iniciativas.adjuntos.extensiones'),
            ],
        ];

        if (! $props['puedeVerEntregables']) {
            return $props;
        }

        $permisos = $this->entregable->permisosParaTrabajo($usuario, $trabajo);
        $puedeDescargar = $usuario->hasPermission('entregables.descargar');

        $entregables = $trabajo->entregables()->with([
            'creador:id,name',
            'impresor:id,name',
            'entregador:id,name',
            'asociacionesArchivos.archivo',
            'asociacionesArchivos.usoArchivo:id,nombre',
            'publicaciones.plataforma:id,nombre',
            'publicaciones.responsable:id,name',
            'publicaciones.publicador:id,name',
        ])->latest('id')->get();

        $props['puedeCrearEntregable'] = $permisos['crear'];
        $props['entregables'] = array_values($entregables
            ->map(fn (EntregableTrabajo $entregable): array => $this->producto(
                $entregable, $usuario, $permisos, $verInterno, $puedeDescargar,
            ))->all());

        if ($permisos['crear'] || $permisos['editar']) {
            $props['usosEntregable'] = array_values($this->requisitos->paraEntregable($trabajo)
                ->groupBy('uso_archivo_id')
                ->map(function (Collection $reglas): array {
                    $regla = $reglas->firstOrFail();

                    return [
                        'id' => $regla->uso_archivo_id,
                        'nombre' => $regla->usoArchivo->nombre,
                        'permite_enlace_externo' => ! $reglas->contains('permite_enlace_externo', false),
                    ];
                })->sortBy('nombre')->all());
        }

        if ($permisos['gestionarPublicaciones']) {
            $props['plataformas'] = array_values(Plataforma::query()->activos()->orderBy('nombre')
                ->get(['id', 'nombre'])
                ->map(fn (Plataforma $plataforma): array => [
                    'id' => $plataforma->id,
                    'nombre' => $plataforma->nombre,
                ])->all());
        }

        return $props;

    }

    /** @return list<array<string, mixed>> */
    public function paraSolicitud(IniciativaComunicacional $iniciativa, User $usuario): array
    {
        $iniciativa->loadMissing('solicitud');

        if (! $this->entregable->puedeConsultarSolicitud($usuario, $iniciativa)) {
            return [];
        }

        $puedeDescargar = $usuario->hasPermission('entregables.descargar');
        $trabajos = $iniciativa->trabajos()->aceptados()
            ->with([
                'entregables' => fn ($query) => $query->where('se_entrega', true)
                    ->whereNotNull('fecha_entrega')
                    ->whereNotNull('entregado_por')
                    ->whereHas('archivosCompartibles')
                    ->orderBy('id'),
                'entregables.archivosCompartibles.archivo',
                'entregables.archivosCompartibles.usoArchivo:id,nombre',
            ])->orderBy('id')->get();

        return array_values($trabajos->filter(fn (TrabajoComunicacional $trabajo): bool => $trabajo->entregables->isNotEmpty())
            ->map(fn (TrabajoComunicacional $trabajo): array => [
                'trabajo_codigo' => $trabajo->codigo,
                'trabajo_titulo' => $trabajo->titulo,
                'entregables' => $trabajo->entregables->map(fn (EntregableTrabajo $entregable): array => [
                    'id' => $entregable->id,
                    'nombre' => $entregable->nombre,
                    'descripcion' => $entregable->descripcion,
                    'fecha_entrega' => $entregable->fecha_entrega?->format('Y-m-d\TH:i'),
                    'archivos' => $entregable->archivosCompartibles
                        ->map(fn (EntregableArchivo $adjunto): array => $this->archivo($adjunto, $puedeDescargar))
                        ->values()->all(),
                ])->values()->all(),
            ])->all());
    }

    /**
     * @param  array{crear: bool, editar: bool, eliminar: bool, registrarImpresion: bool, registrarEntrega: bool, gestionarPublicaciones: bool}  $permisos
     * @return array<string, mixed>
     */
    private function producto(
        EntregableTrabajo $entregable,
        User $usuario,
        array $permisos,
        bool $verInterno,
        bool $puedeDescargar,
    ): array {
        $gestionarPublicaciones = $permisos['gestionarPublicaciones'] && $entregable->requierePublicacion();
        $datosImpresion = $entregable->fecha_impresion !== null
            || $entregable->impreso_por !== null
            || $entregable->cantidad_impresiones !== null;
        $datosEntrega = $entregable->fecha_entrega !== null || $entregable->entregado_por !== null;
        $publicaciones = $entregable->publicaciones;
        $tienePublicadas = $publicaciones->contains(
            fn (Publicacion $publicacion): bool => $publicacion->estado === EstadoPublicacion::PUBLICADA,
        );
        $tienePublicacionesSinCancelar = $publicaciones->contains(
            fn (Publicacion $publicacion): bool => $publicacion->estado !== EstadoPublicacion::CANCELADA,
        );
        $tieneVersionesHistoricas = $entregable->asociacionesArchivos
            ->contains(fn (EntregableArchivo $adjunto): bool => $adjunto->version_anterior_id !== null);

        return [
            'id' => $entregable->id,
            'nombre' => $entregable->nombre,
            'descripcion' => $entregable->descripcion,
            'observaciones' => $verInterno ? $entregable->observaciones : null,
            'creado_por' => $entregable->creador?->name,
            'se_publica' => $entregable->requierePublicacion(),
            'se_imprime' => $entregable->requiereImpresion(),
            'se_entrega' => $entregable->requiereEntrega(),
            'destinos' => $entregable->estadoDestinos(),
            'cantidad_impresiones' => $entregable->cantidad_impresiones,
            'fecha_impresion' => $entregable->fecha_impresion?->format('Y-m-d\TH:i'),
            'impreso_por' => $entregable->impresor?->name,
            'fecha_entrega' => $entregable->fecha_entrega?->format('Y-m-d\TH:i'),
            'entregado_por' => $entregable->entregador?->name,
            'archivos' => $entregable->asociacionesArchivos
                ->filter(fn (EntregableArchivo $adjunto): bool => $this->iniciativas->verAdjunto($usuario, $adjunto))
                ->map(fn (EntregableArchivo $adjunto): array => $this->archivo($adjunto, $puedeDescargar))
                ->values()->all(),
            'publicaciones' => $publicaciones
                ->map(fn (Publicacion $publicacion): array => $this->publicacion(
                    $publicacion, $gestionarPublicaciones, $verInterno,
                ))->values()->all(),
            'permisos' => [
                'editar' => $permisos['editar'],
                'editarArchivos' => $permisos['editar'] && ! $datosImpresion && ! $datosEntrega && ! $tienePublicadas,
                'destinosBloqueados' => [
                    'publicacion' => $entregable->requierePublicacion() && $tienePublicacionesSinCancelar,
                    'impresion' => $entregable->requiereImpresion() && $datosImpresion,
                    'entrega' => $entregable->requiereEntrega() && $datosEntrega,
                ],
                'eliminar' => $permisos['eliminar'] && ! $datosImpresion && ! $datosEntrega
                    && ! $tienePublicacionesSinCancelar && ! $tieneVersionesHistoricas,
                'registrarImpresion' => $permisos['registrarImpresion'] && $entregable->requiereImpresion(),
                'corregirImpresion' => $permisos['registrarImpresion'] && $entregable->requiereImpresion() && $datosImpresion,
                'registrarEntrega' => $permisos['registrarEntrega'] && $entregable->requiereEntrega()
                    && ! $entregable->entregaRealizada(),
                'gestionarPublicaciones' => $gestionarPublicaciones,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function archivo(EntregableArchivo $adjunto, bool $puedeDescargar): array
    {
        $archivo = $adjunto->archivo;

        return [
            'id' => $adjunto->id,
            'nombre' => $archivo->nombre_original,
            'uso_archivo_id' => $adjunto->uso_archivo_id,
            'uso' => $adjunto->usoArchivo->nombre,
            'tipo' => $archivo->mime_type,
            'tamano_bytes' => $archivo->tamano_bytes,
            'es_interno' => $adjunto->es_interno,
            'es_enlace' => $archivo->esArchivoExterno(),
            'descargable' => $puedeDescargar,
        ];
    }

    /** @return array<string, mixed> */
    private function publicacion(Publicacion $publicacion, bool $gestionar, bool $verInterno): array
    {
        $estado = $publicacion->estado;
        $modificable = $gestionar && in_array($estado, [
            EstadoPublicacion::PENDIENTE,
            EstadoPublicacion::PROGRAMADA,
        ], true);
        $url = $publicacion->url_publicacion;
        $urlValida = $publicacion->estaConfirmada()
            && is_string($url)
            && Validator::make(['url' => $url], ['url' => ['required', 'url:http,https', 'max:2048']])->passes();

        return [
            'id' => $publicacion->id,
            'plataforma_id' => $publicacion->plataforma_id,
            'plataforma' => $publicacion->plataforma->nombre,
            'estado' => $estado?->value,
            'fecha_programada' => $publicacion->fecha_programada?->format('Y-m-d\TH:i'),
            'fecha_publicacion' => $publicacion->fecha_publicacion?->format('Y-m-d\TH:i'),
            'url_publicacion' => $urlValida ? $url : null,
            'texto_publicacion' => $verInterno || $gestionar || $publicacion->estaConfirmada()
                ? $publicacion->texto_publicacion
                : null,
            'observaciones' => $verInterno || $gestionar ? $publicacion->observaciones : null,
            'responsable' => $publicacion->responsable?->name,
            'publicador' => $publicacion->publicador?->name,
            'permisos' => ['editar' => $modificable, 'confirmar' => $modificable, 'cancelar' => $modificable],
        ];
    }
}

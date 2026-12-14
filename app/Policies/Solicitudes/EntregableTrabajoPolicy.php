<?php

declare(strict_types=1);

namespace App\Policies\Solicitudes;

use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Role;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;

class EntregableTrabajoPolicy
{
    private const array ESTADOS_OPERATIVOS = [
        Ejecucion::EN_CURSO,
        Ejecucion::EN_PAUSA,
        Ejecucion::TERMINADO,
    ];

    /**
     * Create a new policy instance.
     */
    public function __construct(
        private readonly TrabajoPolicy $trabajos,
        private readonly IniciativaPolicy $iniciativas,
    ) {}

    public function viewAny(User $usuario): bool
    {
        return $usuario->hasPermission('entregables.ver')
            && $this->trabajos->viewAny($usuario);
    }

    /** @return Builder<EntregableTrabajo> */
    public function visiblesPara(User $usuario): Builder
    {
        $consulta = EntregableTrabajo::query();

        if (! $this->viewAny($usuario)) {
            return $consulta->whereKey([]);
        }

        return $consulta->whereIn(
            'trabajo_id',
            $this->trabajos->visiblesPara($usuario)
                ->select('trabajos_comunicacionales.id'),
        );
    }

    public function puedeOperarEntregables(User $usuario): bool
    {
        return $usuario->hasPermission('entregables.ver')
            && $usuario->hasRole(Role::COMUNICACIONES)
            && ! $usuario->hasRole(Role::ADMINISTRADOR);
    }

    /** @return Builder<EntregableTrabajo> */
    public function operablesPara(User $usuario): Builder
    {
        $consulta = $this->visiblesPara($usuario);

        if (! $this->puedeOperarEntregables($usuario)) {
            return $consulta->whereKey([]);
        }

        return $consulta->whereHas('trabajo', static fn (Builder $trabajo): Builder => $trabajo
            ->whereIn('estado_ejecucion', self::ESTADOS_OPERATIVOS)
            ->asignadosA($usuario->id));

    }

    public function view(User $usuario, EntregableTrabajo $entregables): Response
    {
        $visible = ! $entregables->trashed()
            && $this->visiblesPara($usuario)->whereKey($entregables->getKey())->exists();

        return $visible ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $usuario, TrabajoComunicacional $trabajo): bool
    {
        return $this->puedeOperar($usuario, $trabajo, 'entregables.crear');
    }

    public function update(User $usuario, EntregableTrabajo $entregable): bool
    {
        return $this->puedeOperarEntregable($usuario, $entregable, 'entregables.editar');
    }

    public function delete(User $usuario, EntregableTrabajo $entregable): bool
    {
        return $this->puedeOperarEntregable($usuario, $entregable, 'entregables.eliminar');
    }

    public function registrarImpresion(User $usuario, EntregableTrabajo $entregable): bool
    {
        return $this->puedeOperarEntregable($usuario, $entregable, 'entregables.registrar_impresion');
    }

    public function registrarEntrega(User $usuario, EntregableTrabajo $entregable): bool
    {
        return $this->puedeOperarEntregable($usuario, $entregable, 'entregables.registrar_entrega');
    }

    public function gestionarPublicaciones(User $usuario, EntregableTrabajo $entregable): bool
    {
        return $this->puedeOperarEntregable($usuario, $entregable, 'entregables.gestionar_publicaciones');
    }

    public function descargar(
        User $usuario,
        EntregableTrabajo $entregable,
        EntregableArchivo $adjunto,
    ): Response {
        return $usuario->hasPermission('entregables.descargar')
            && $adjunto->entregable_id === $entregable->id
            && $this->view($usuario, $entregable)->allowed()
            && $this->iniciativas->verAdjunto($usuario, $adjunto)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function puedeConsultarSolicitud(User $usuario, IniciativaComunicacional $iniciativa): bool
    {
        return $usuario->hasPermission('entregables.ver')
            && $usuario->hasPermission('solicitudes.ver_propias')
            && $iniciativa->esSolicitud()
            && $iniciativa->solicitud?->solicitante_id === $usuario->id
            && $this->iniciativas->view($usuario, $iniciativa);
    }

    public function verParaSolicitante(User $usuario, EntregableTrabajo $entregable): Response
    {
        if ($entregable->trashed() || ! $entregable->requiereEntrega()) {
            return Response::denyAsNotFound();
        }

        $trabajo = $entregable->trabajo;
        $iniciativa = $trabajo?->iniciativa;

        return $trabajo?->estaAceptado() === true
            && $iniciativa !== null
            && $this->puedeConsultarSolicitud($usuario, $iniciativa)
            && $entregable->archivosCompartibles()->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function descargarParaSolicitante(
        User $usuario,
        EntregableTrabajo $entregable,
        EntregableArchivo $adjunto,
    ): Response {
        return $usuario->hasPermission('entregables.descargar')
            && $adjunto->entregable_id === $entregable->id
            && ! $adjunto->es_interno
            && $this->verParaSolicitante($usuario, $entregable)->allowed()
            && ! $adjunto->versionSiguiente()->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    private function puedeOperarEntregable(
        User $usuario,
        EntregableTrabajo $entregable,
        string $permiso,
    ): bool {
        $trabajo = $entregable->trabajo;

        return ! $entregable->trashed()
            && $trabajo !== null
            && $this->puedeOperar($usuario, $trabajo, $permiso);
    }

    /** @return array{crear: bool, editar: bool, eliminar: bool, registrarImpresion: bool, registrarEntrega: bool, gestionarPublicaciones: bool} */
    public function permisosParaTrabajo(User $usuario, TrabajoComunicacional $trabajo): array
    {
        $operador = $this->tieneAlcanceOperativo($usuario, $trabajo);

        return [
            'crear' => $operador && $usuario->hasPermission('entregables.crear'),
            'editar' => $operador && $usuario->hasPermission('entregables.editar'),
            'eliminar' => $operador && $usuario->hasPermission('entregables.eliminar'),
            'registrarImpresion' => $operador && $usuario->hasPermission('entregables.registrar_impresion'),
            'registrarEntrega' => $operador && $usuario->hasPermission('entregables.registrar_entrega'),
            'gestionarPublicaciones' => $operador && $usuario->hasPermission('entregables.gestionar_publicaciones'),
        ];
    }

    private function puedeOperar(
        User $usuario,
        TrabajoComunicacional $trabajo,
        string $permiso,
    ): bool {
        return $usuario->hasPermission($permiso)
            && $this->tieneAlcanceOperativo($usuario, $trabajo);
    }

    private function tieneAlcanceOperativo(User $usuario, TrabajoComunicacional $trabajo): bool
    {
        return $this->puedeOperarEntregables($usuario)
            && in_array($trabajo->estado_ejecucion, self::ESTADOS_OPERATIVOS, true)
            && $this->trabajos->view($usuario, $trabajo)->allowed()
            && $trabajo->asignaciones()->activas()->deUsuario($usuario->id)->exists();
    }
}

<?php

namespace App\Policies\Solicitudes;

use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Role;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;

class TrabajoPolicy
{
    /**
     * Create a new policy instance.
     */
    public function __construct(private readonly IniciativaPolicy $iniciativas) {}

    public function viewAny(User $usuario): bool
    {
        return $usuario->hasPermission('trabajos.ver');
    }

    public function verMisTrabajos(User $usuario): bool
    {
        return $this->viewAny($usuario)
            && $usuario->hasPermission('trabajos.ejecutar')
            && ! $usuario->hasRole(Role::ADMINISTRADOR);
    }

    /** @return Builder<TrabajoComunicacional> */
    private function consultaPorOrigen(User $usuario): Builder
    {
        $query = TrabajoComunicacional::query();

        if (! $this->viewAny($usuario)) {
            return $query->whereKey([]);
        }

        if (! $this->iniciativas->verPlanificaciones($usuario)) {
            $query->whereHas('iniciativa', fn (Builder $iniciativa): Builder => $iniciativa->solicitudes());
        }

        return $query;
    }

    /** @return Builder<TrabajoComunicacional> */
    public function visiblesPara(User $usuario): Builder
    {
        $query = $this->consultaPorOrigen($usuario)->conOrigenOperativo();

        return $usuario->hasPermission('trabajos.ver_todos')
            ? $query
            : $query->asignadosA($usuario->id);
    }

    public function view(User $usuario, TrabajoComunicacional $trabajo): Response
    {
        $visible = $this->visiblesPara($usuario)->whereKey($trabajo->getKey())->exists();

        return $visible ? Response::allow() : Response::denyAsNotFound();
    }

    public function ejecutar(User $usuario, TrabajoComunicacional $trabajo): bool
    {
        return $this->verMisTrabajos($usuario)
            && $this->consultaPorOrigen($usuario)
                ->disponiblesParaEjecucion()
                ->asignadosA($usuario->id)
                ->whereKey($trabajo->getkey())
                ->exists();
    }

    public function descargar(
        User $usuario,
        TrabajoComunicacional $trabajo,
        TrabajoArchivo $adjunto,
    ): Response {
        $permitido = $adjunto->trabajo_id === $trabajo->id
            && $this->view($usuario, $trabajo)->allowed()
            && $this->iniciativas->verAdjunto($usuario, $adjunto);

        return $permitido ? Response::allow() : Response::denyAsNotFound();
    }

    public function asignar(User $usuario, TrabajoComunicacional $trabajo): bool
    {
        return $this->puedeGestionarTrabajo($usuario, $trabajo, 'trabajos.asignar');
    }

    public function reasignar(User $usuario, TrabajoComunicacional $trabajo): bool
    {
        return $this->puedeGestionarTrabajo($usuario, $trabajo, 'trabajos.reasignar');
    }

    public function gestionar(User $usuario, TrabajoComunicacional $trabajo): bool
    {
        return $this->puedeGestionarTrabajo($usuario, $trabajo, 'trabajos.gestionar');
    }

    public function cancelar(User $usuario, TrabajoComunicacional $trabajo): bool
    {
        return $this->puedeGestionarTrabajo($usuario, $trabajo, 'trabajos.cancelar')
            && in_array($trabajo->estado_ejecucion, Ejecucion::CODIGOS_PENDIENTES, true);
    }

    public function tienePermisoOperativo(User $usuario, string $permiso): bool
    {
        return $usuario->hasPermission($permiso) && ! $usuario->hasRole(Role::ADMINISTRADOR);

    }

    private function puedeGestionarTrabajo(
        User $usuario,
        TrabajoComunicacional $trabajo,
        string $permiso,
    ): bool {
        return $this->tienePermisoOperativo($usuario, $permiso)
            && $this->view($usuario, $trabajo)->allowed();
    }
}

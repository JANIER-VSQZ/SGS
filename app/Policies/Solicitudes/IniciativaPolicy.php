<?php

declare(strict_types=1);

namespace App\Policies\Solicitudes;

use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Models\Role;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Archivos\IniciativaArchivo;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class IniciativaPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $this->verTodas($usuario)
            || ($this->permiso($usuario, 'solicitudes.ver_propias')
                && ($this->permiso($usuario, 'iniciativas.ver_propias') || $this->permiso($usuario, 'iniciativas.ver')));
    }

    public function verTodas(User $usuario): bool
    {
        return $this->permiso($usuario, 'iniciativas.ver') && $this->permiso($usuario, 'solicitudes.ver_todas');
    }

    public function verPlanificaciones(User $usuario): bool
    {
        return $this->verTodas($usuario) && $usuario->roles->contains('nombre', Role::COMUNICACIONES);
    }

    public function view(User $usuario, IniciativaComunicacional $iniciativa): bool
    {
        if ($iniciativa->esPlanificacion()) {
            return $this->verPlanificaciones($usuario);
        }

        return $this->viewAny($usuario) && ($this->verTodas($usuario) || $this->esPropia($usuario, $iniciativa));
    }

    public function create(User $usuario): bool
    {
        return $this->viewAny($usuario)
            && ! $usuario->roles->contains('nombre', Role::ADMINISTRADOR)
            && $this->permiso($usuario, 'solicitudes.crear');
    }

    public function planificar(User $usuario): bool
    {
        return $this->verPlanificaciones($usuario) && $this->create($usuario) && $this->gestionar($usuario);
    }

    public function update(User $usuario, IniciativaComunicacional $iniciativa): bool
    {
        if (! $this->puedeModificar($usuario, $iniciativa)) {
            return false;
        }

        $iniciativa->loadMissing('trabajos');
        $estadosEditables = $iniciativa->origen === OrigenIniciativa::PLANIFICACION
            ? [Aprobacion::ACEPTADA]
            : [Aprobacion::PENDIENTE];

        return $iniciativa->trabajos->isNotEmpty() && $iniciativa->trabajos->every(
            fn (TrabajoComunicacional $trabajo): bool => $trabajo->estado_ejecucion === Ejecucion::SIN_INICIAR
                && in_array($trabajo->estado_aprobacion, $estadosEditables, true)
        );
    }

    public function cancelar(User $usuario, IniciativaComunicacional $iniciativa): bool
    {
        return $this->puedeModificar($usuario, $iniciativa)
            && $iniciativa->loadMissing('trabajos')->trabajos->contains(
                fn (TrabajoComunicacional $trabajo): bool => $this->trabajoCancelable($usuario, $trabajo)
            );
    }

    public function trabajoCancelable(User $usuario, TrabajoComunicacional $trabajo): bool
    {
        if (in_array($trabajo->estado_aprobacion, [Aprobacion::RECHAZADA, Aprobacion::RETIRADA], true)) {
            return false;
        }

        if ($trabajo->estaAceptado()) {
            return Gate::forUser($usuario)->allows('cancelar', $trabajo);
        }

        return $this->gestionar($usuario)
            ? in_array($trabajo->estado_ejecucion, Ejecucion::CODIGOS_PENDIENTES, true)
            : $trabajo->estado_ejecucion === Ejecucion::SIN_INICIAR
                && in_array($trabajo->estado_aprobacion, [Aprobacion::PENDIENTE, Aprobacion::EN_REVISION, Aprobacion::REQUIERE_CAMBIOS], true);
    }

    public function descargar(User $usuario, IniciativaComunicacional $iniciativa, IniciativaArchivo|TrabajoArchivo $adjunto): bool
    {
        return $this->view($usuario, $iniciativa) && $this->verAdjunto($usuario, $adjunto);
    }

    public function verAdjunto(User $usuario, IniciativaArchivo|TrabajoArchivo|EntregableArchivo $adjunto): bool
    {
        return ! $adjunto->es_interno || $adjunto->archivo->subido_por === $usuario->id || $this->gestionar($usuario);
    }

    public function gestionar(User $usuario): bool
    {
        return $this->permiso($usuario, 'solicitudes.gestionar');
    }

    public function revisarSolicitudes(User $usuario): bool
    {
        return $this->verTodas($usuario)
            && $usuario->roles->contains('nombre', Role::COMUNICACIONES)
            && ! $usuario->roles->contains('nombre', Role::ADMINISTRADOR);
    }

    public function revisarSolicitud(
        User $usuario,
        IniciativaComunicacional $iniciativa,
    ): bool {
        return $this->revisarSolicitudes($usuario)
            && $iniciativa->esSolicitud()
            && $iniciativa->solicitud !== null;
    }

    public function decidirSolicitud(User $usuario, IniciativaComunicacional $iniciativa): bool
    {
        return $this->revisarSolicitud($usuario, $iniciativa)
            && ! $this->esPropia($usuario, $iniciativa);
    }

    public function corregirSolicitud(User $usuario, IniciativaComunicacional $iniciativa): bool
    {
        if (! $this->enviarCorreccion($usuario, $iniciativa)) {
            return false;
        }

        $revision = $iniciativa->solicitud?->ultimaRevision;

        return $revision?->decision === Aprobacion::REQUIERE_CAMBIOS && $revision->reenvio_id === null
            && $this->trabajosEnEtapa($iniciativa, Aprobacion::REQUIERE_CAMBIOS);
    }

    public function enviarCorreccion(User $usuario, IniciativaComunicacional $iniciativa): bool
    {
        return $this->viewAny($usuario)
            && $this->permiso($usuario, 'solicitudes.crear')
            && $this->permiso($usuario, 'solicitudes.ver_propias')
            && $this->esPropia($usuario, $iniciativa);
    }

    public function trabajosEnEtapa(IniciativaComunicacional $iniciativa, Aprobacion ...$estados): bool
    {
        $trabajos = $iniciativa->loadMissing('trabajos')->trabajos
            ->reject(fn (TrabajoComunicacional $trabajo): bool => $trabajo->estado_aprobacion === Aprobacion::RETIRADA);

        return $trabajos->isNotEmpty() && $trabajos->every(
            fn (TrabajoComunicacional $trabajo): bool => $trabajo->estado_ejecucion === Ejecucion::SIN_INICIAR
                && in_array($trabajo->estado_aprobacion, $estados, true),
        );
    }

    private function puedeModificar(User $usuario, IniciativaComunicacional $iniciativa): bool
    {
        return $this->view($usuario, $iniciativa)
        && ! $usuario->roles->contains('nombre', Role::ADMINISTRADOR)
        && (
            $this->gestionar($usuario)
            || (
                $this->permiso($usuario, 'solicitudes.crear')
                && $this->esPropia($usuario, $iniciativa)
            )
        );
    }

    private function esPropia(User $usuario, IniciativaComunicacional $iniciativa): bool
    {
        return $iniciativa->esSolicitud() && $iniciativa->solicitud?->solicitante_id === $usuario->id;
    }

    private function permiso(User $usuario, string $permiso): bool
    {
        return $usuario->is_active && $usuario->loadMissing('roles.permissions')->roles->contains(
            fn ($rol): bool => $rol->permissions->contains('nombre', $permiso)
        );
    }
}

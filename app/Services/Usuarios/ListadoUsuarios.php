<?php

namespace App\Services\Usuarios;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Empleado;
use App\Models\Role;
use App\Models\User;
use App\Services\Organigrama\CorreoEmpleadoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** @phpstan-type Filtros array{tab: 'usuarios'|'empleados', q: string, estado: string, rol: int|null} */
class ListadoUsuarios
{
    public function __construct(private CorreoEmpleadoService $correos) {}

    /**
     * @param  Filtros  $filtros
     * @return array<string, mixed>
     */
    public function obtener(User $actor, array $filtros): array
    {
        $registrados = User::query()->count();
        $activos = User::query()->where('is_active', true)->count();

        return [
            'filtros' => $filtros,
            'indicadores' => [
                'registrados' => $registrados,
                'activos' => $activos,
                'inactivos' => $registrados - $activos,
                'empleados_sin_cuenta' => Empleado::query()->whereDoesntHave('user')->count(),
            ],
            'roles' => Role::query()->orderBy('nombre')->get(['id', 'nombre']),
            'permisos' => [
                'crear' => $actor->hasPermission('usuarios.crear'),
                'cambiar_rol' => $actor->hasPermission('usuarios.asignar_roles'),
                'cambiar_estado' => $actor->hasPermission('usuarios.cambiar_estado'),
                'restablecer' => $actor->hasPermission('usuarios.restablecer_contrasena'),
            ],
            'usuarios' => $filtros['tab'] === 'usuarios' ? $this->usuarios($actor, $filtros) : null,
            'empleados' => $filtros['tab'] === 'empleados' ? $this->empleados($filtros) : null,
        ];
    }

    /**
     * @param  Filtros  $filtros
     * @return array<string, mixed>
     */
    private function usuarios(User $actor, array $filtros): array
    {
        $patron = $this->patron($filtros['q']);

        return User::query()
            ->with(['roles:id,nombre', 'empleado:id,nombres,apellidos,estado,fotografia'])
            ->when($patron !== null, fn (Builder $query) => $query->where(fn (Builder $busqueda) => $busqueda
                ->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$patron])
                ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$patron])))
            ->when($filtros['estado'] !== '', fn (Builder $query) => $query->where('is_active', $filtros['estado'] === 'activo'))
            ->when($filtros['rol'] !== null, fn (Builder $query) => $query->whereHas('roles', fn (Builder $roles) => $roles->whereKey($filtros['rol'])))
            ->orderBy('name')->orderBy('id')
            ->paginate(15, ['id', 'name', 'email', 'empleado_id', 'is_active', 'created_at'])
            ->appends($filtros)
            ->through(fn (User $usuario): array => [
                'id' => $usuario->id,
                'nombre' => $usuario->name,
                'correo' => $usuario->email,
                'empleado' => $usuario->empleado?->nombre_completo,
                'fotografia' => $this->fotografia($usuario->empleado),
                'roles' => array_values($usuario->roles->map(fn (Role $rol): array => ['id' => $rol->id, 'nombre' => $rol->nombre])->all()),
                'activo' => $usuario->is_active,
                'empleado_inactivo' => $usuario->empleado?->estado === EstadoRegistro::Inactivo,
                'es_propio' => $actor->is($usuario),
                'creado' => $usuario->created_at?->toDateString(),
            ])->toArray();
    }

    /**
     * @param  Filtros  $filtros
     * @return array<string, mixed>
     */
    private function empleados(array $filtros): array
    {
        $patron = $this->patron($filtros['q']);
        $nombre = DB::connection()->getDriverName() === 'mysql'
            ? "CONCAT(nombres, ' ', apellidos)"
            : "(nombres || ' ' || apellidos)";

        $empleados = Empleado::query()
            ->whereDoesntHave('user')
            ->with(['correos', 'sede:id,nombre', 'asignacionesVigentes.puesto.cargo'])
            ->when($patron !== null, fn (Builder $query) => $query->where(fn (Builder $busqueda) => $busqueda
                ->whereRaw("LOWER({$nombre}) LIKE ? ESCAPE '!'", [$patron])
                ->orWhereHas('correos', fn (Builder $correos) => $correos->whereRaw("LOWER(correo) LIKE ? ESCAPE '!'", [$patron]))))
            ->when($filtros['estado'] !== '', fn (Builder $query) => $query->where('estado', $filtros['estado']))
            ->orderBy('apellidos')->orderBy('nombres')->orderBy('id')
            ->paginate(15, ['id', 'nombres', 'apellidos', 'estado', 'fotografia', 'sede_id'])
            ->appends($filtros);

        $seleccionados = $empleados->getCollection()
            ->mapWithKeys(fn (Empleado $empleado): array => [$empleado->id => $this->correos->seleccionar($empleado)]);
        $correos = $seleccionados->filter()
            ->map(fn ($correo): string => $this->correos->normalizar($correo->correo))
            ->unique()->values();
        $ocupados = $correos->isEmpty() ? [] : User::query()
            ->whereIn(DB::raw('LOWER(email)'), $correos->all())
            ->pluck('email')->map(fn (string $correo): string => $this->correos->normalizar($correo))->all();

        return $empleados->through(function (Empleado $empleado) use ($seleccionados, $ocupados): array {
            $seleccion = $seleccionados->get($empleado->id);
            $correo = $seleccion === null ? null : $this->correos->normalizar($seleccion->correo);
            $activo = $empleado->estado === EstadoRegistro::Activo;
            $motivo = match (true) {
                ! $activo => 'empleado_inactivo',
                $seleccion === null => 'sin_correo',
                ! $this->correos->esValido($seleccion) => 'correo_invalido',
                in_array($correo, $ocupados, true) => 'correo_duplicado',
                default => null,
            };
            $asignacion = $empleado->asignacionesVigentes
                ->sortBy([['es_principal', 'desc'], ['fecha_inicio', 'desc'], ['id', 'desc']])
                ->first();

            return [
                'id' => $empleado->id,
                'nombre' => $empleado->nombre_completo,
                'correo' => $correo,
                'tipo_correo' => $seleccion?->tipo,
                'correo_principal' => $seleccion->es_principal ?? false,
                'fotografia' => $this->fotografia($empleado),
                'puesto' => $asignacion?->puesto->cargo->nombre,
                'sede' => $empleado->sede?->nombre,
                'activo' => $activo,
                'motivo' => $motivo,
            ];
        })->toArray();
    }

    private function fotografia(?Empleado $empleado): ?string
    {
        return $empleado?->fotografia === null ? null : route('organigrama.empleados.fotografia', $empleado);
    }

    private function patron(string $texto): ?string
    {
        return $texto === '' ? null : '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($texto)).'%';
    }
}

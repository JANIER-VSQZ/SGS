<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Usuarios\CambiarEstadoUsuario;
use App\Actions\Usuarios\CambiarRolUsuario;
use App\Actions\Usuarios\CrearUsuarioDesdeEmpleado;
use App\Enums\EstadoRegistro;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUsuarioRequest;
use App\Http\Requests\Admin\UpdateEstadoRequest;
use App\Http\Requests\Admin\UpdateRolRequest;
use App\Models\User;
use App\Services\Usuarios\ListadoUsuarios;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class UsuarioController extends Controller
{
    public function index(Request $request, ListadoUsuarios $listado): Response
    {
        Gate::authorize('viewAny', User::class);

        $tab = $request->query('tab') === 'empleados' ? 'empleados' : 'usuarios';
        $estado = $request->query('estado');
        $texto = $request->query('q');
        $rol = $tab === 'usuarios'
            ? filter_var($request->query('rol'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;

        return Inertia::render('admin/usuarios/index', $listado->obtener($request->user(), [
            'tab' => $tab,
            'q' => is_string($texto) ? mb_substr(trim($texto), 0, 120) : '',
            'estado' => is_string($estado) ? EstadoRegistro::tryFrom($estado)->value ?? '' : '',
            'rol' => $rol === false ? null : $rol,
        ]));
    }

    public function store(StoreUsuarioRequest $request, CrearUsuarioDesdeEmpleado $crear): RedirectResponse
    {
        $usuario = $crear->execute($request->integer('empleado_id'));
        $error = $this->enviarEnlace($usuario);

        Inertia::flash('toast', $error === null
            ? ['type' => 'success', 'message' => 'Cuenta creada. Se envió el enlace para establecer la contraseña.']
            : ['type' => 'error', 'message' => 'La cuenta se creó correctamente. '.$error]);

        return to_route('admin.usuarios.index', ['q' => $usuario->email]);
    }

    public function updateRol(UpdateRolRequest $request, User $user, CambiarRolUsuario $cambiar): RedirectResponse
    {
        $cambiar->execute($request->user(), $user, $request->integer('role_id'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se actualizó el rol de la cuenta.']);

        return back();
    }

    public function updateEstado(UpdateEstadoRequest $request, User $user, CambiarEstadoUsuario $cambiar): RedirectResponse
    {
        $activo = $request->boolean('is_active');
        $cambiar->execute($request->user(), $user, $activo);

        Inertia::flash('toast', ['type' => 'success', 'message' => $activo ? 'Se activó la cuenta.' : 'Se desactivó la cuenta.']);

        return back();
    }

    public function restablecerContrasena(User $user): RedirectResponse
    {
        Gate::authorize('resetPassword', $user);

        $error = $this->enviarEnlace($user);

        Inertia::flash('toast', $error === null
            ? ['type' => 'success', 'message' => 'Se envió el enlace para restablecer la contraseña.']
            : ['type' => 'error', 'message' => $error]);

        return back();
    }

    private function enviarEnlace(User $usuario): ?string
    {
        try {
            $resultado = Password::broker(config('fortify.passwords'))->sendResetLink(['email' => $usuario->email]);
        } catch (Throwable $exception) {
            report($exception);

            return 'No se pudo enviar el enlace. Puedes reenviarlo desde la lista de usuarios.';
        }

        return match ($resultado) {
            Password::RESET_LINK_SENT => null,
            Password::RESET_THROTTLED => 'Espera un momento antes de volver a enviar el enlace.',
            default => 'No se pudo enviar el enlace. Puedes volver a intentarlo desde la lista de usuarios.',
        };
    }
}

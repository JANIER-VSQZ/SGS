<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (($usuario !== null && ! $usuario->is_active) || $this->desactivadoDuranteSegundoFactor($request)) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(403, 'Tu cuenta ha sido desactivada.');
            }

            return redirect()->route('login')
                ->withErrors([
                    'email' => 'Tu cuenta ha sido desactivada.',
                ]);
        }

        return $next($request);
    }

    private function desactivadoDuranteSegundoFactor(Request $request): bool
    {
        if (! $request->routeIs('two-factor.login', 'two-factor.login.store')) {
            return false;
        }

        $usuarioId = $request->session()->get('login.id');

        return $usuarioId !== null && User::query()->whereKey($usuarioId)->where('is_active', false)->exists();
    }
}

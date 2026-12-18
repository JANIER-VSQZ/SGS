<?php

namespace App\Providers;

use App\Models\Role;
use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Patrocinador;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\Catalogos\EfemeridePolicy;
use App\Policies\Solicitudes\Catalogos\PatrocinadorPolicy;
use App\Policies\Solicitudes\Catalogos\PlataformaPolicy;
use App\Policies\Solicitudes\Catalogos\ProyectoPolicy;
use App\Policies\Solicitudes\Catalogos\TipoCoberturaPolicy;
use App\Policies\Solicitudes\EntregableTrabajoPolicy;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Policies\Solicitudes\TrabajoPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::addNamespace('organigrama', resource_path('views/Organigrama'));
        Blade::anonymousComponentPath(resource_path('views/Organigrama/components'), 'organigrama');

        Gate::define('organigrama.administrar', fn (User $user): bool => $user->is_active
            && $user->roles()->whereIn('roles.nombre', ['administrador', 'comunicaciones'])->exists());

        Gate::define('usuarios.administrar', fn (User $user): bool => $user->is_active && $user->hasRole(Role::ADMINISTRADOR));

        foreach (config('access.permissions', []) as $permission) {

            Gate::define(
                $permission,
                fn (User $user) => $user->hasPermission($permission)
            );
        }

        Gate::policy(Proyecto::class, ProyectoPolicy::class);
        Gate::policy(EntregableTrabajo::class, EntregableTrabajoPolicy::class);
        Gate::policy(Patrocinador::class, PatrocinadorPolicy::class);
        Gate::policy(Efemeride::class, EfemeridePolicy::class);
        Gate::policy(TipoCobertura::class, TipoCoberturaPolicy::class);
        Gate::policy(IniciativaComunicacional::class, IniciativaPolicy::class);
        Gate::policy(TrabajoComunicacional::class, TrabajoPolicy::class);
        Gate::policy(Plataforma::class, PlataformaPolicy::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

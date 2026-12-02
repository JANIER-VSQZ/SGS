<?php

namespace App\Providers;

use App\Models\Role;
use App\Models\User;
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

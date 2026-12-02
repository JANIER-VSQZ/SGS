<?php

namespace App\Models;

use App\Models\Organigrama\Empleado;
use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected $attributes = ['is_active' => true];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole(string $role): bool
    {
        return $this->roles()
            ->where('roles.nombre', $role)
            ->exists();
    }

    /** @param Builder<static> $query */
    public function scopeConCorreo(Builder $query, string $correo): void
    {
        $query->whereRaw('LOWER(email) = ?', [Str::lower($correo)]);
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->roles()
            ->whereHas('permissions', function (Builder $query) use ($permission) {
                $query->where('permissions.nombre', $permission);
            })
            ->exists();
    }

    /** @return BelongsTo<Empleado, $this> */
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    /** @return HasMany<IniciativaComunicacional, $this> */
    public function iniciativasCreadas(): HasMany
    {
        return $this->hasMany(IniciativaComunicacional::class, 'creado_por');
    }

    /** @return HasMany<Solicitud, $this> */
    public function solicitudesComunicacionales(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'solicitante_id');
    }

    /** @return HasMany<TrabajoComunicacional, $this> */
    public function trabajosEvaluados(): HasMany
    {
        return $this->hasMany(TrabajoComunicacional::class, 'evaluado_por');
    }

    /** @return HasMany<TrabajoComunicacional, $this> */
    public function trabajosCancelados(): HasMany
    {
        return $this->hasMany(TrabajoComunicacional::class, 'cancelado_por');
    }

    /** @return HasMany<AsignacionTrabajo, $this> */
    public function asignacionesComunicacionales(): HasMany
    {
        return $this->hasMany(AsignacionTrabajo::class, 'usuario_id');
    }

    /** @return HasMany<AsignacionTrabajo, $this> */
    public function asignacionesComunicacionalesRealizadas(): HasMany
    {
        return $this->hasMany(AsignacionTrabajo::class, 'asignado_por');
    }

    /** @return HasMany<AsignacionTrabajo, $this> */
    public function desasignacionesComunicacionalesRealizadas(): HasMany
    {
        return $this->hasMany(AsignacionTrabajo::class, 'desasignado_por');
    }

    /** @return HasMany<EntregableTrabajo, $this> */
    public function entregablesComunicacionales(): HasMany
    {
        return $this->hasMany(EntregableTrabajo::class, 'responsable_id');
    }

    /** @return HasMany<Publicacion, $this> */
    public function publicacionesComunicacionales(): HasMany
    {
        return $this->hasMany(Publicacion::class, 'publicado_por');
    }

    /** @return HasMany<Archivo, $this> */
    public function archivosComunicacionales(): HasMany
    {
        return $this->hasMany(Archivo::class, 'subido_por');
    }

    /** @return HasMany<HistorialIniciativa, $this> */
    public function registrosHistorialComunicacional(): HasMany
    {
        return $this->hasMany(HistorialIniciativa::class, 'usuario_id');
    }

    /** @return HasMany<ComentarioIniciativa, $this> */
    public function comentariosComunicacionales(): HasMany
    {
        return $this->hasMany(ComentarioIniciativa::class, 'usuario_id');
    }
}

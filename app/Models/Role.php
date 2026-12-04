<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    public const string ADMINISTRADOR = 'administrador';

    public const string COMUNICACIONES = 'comunicaciones';

    public const string SOLICITANTE = 'solicitante';

    protected $fillable = [
        'nombre',
        'description',
    ];

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /** @return BelongsToMany<Permission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /** Ambos cambios administrativos adquieren primero este bloqueo dentro de su transacción. */
    public static function bloquearAdministracion(): self
    {
        return self::query()->where('nombre', self::ADMINISTRADOR)->lockForUpdate()->firstOrFail();
    }

    public function hayOtroUsuarioActivo(User $usuario): bool
    {
        return $this->users()
            ->where('users.is_active', true)
            ->where('users.id', '!=', $usuario->id)
            ->lockForUpdate()
            ->first() !== null;
    }
}

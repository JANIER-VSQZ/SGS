<?php

namespace App\Models\Organigrama;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Concerns\FiltraPorEstado;
use Database\Factories\PuestoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property EstadoRegistro $estado
 */
#[Fillable(['codigo', 'cargo_id', 'departamento_id', 'estado', 'descripcion'])]
#[UseFactory(PuestoFactory::class)]
class Puesto extends Model
{
    /** @use HasFactory<PuestoFactory> */
    use FiltraPorEstado, HasFactory;

    protected $table = 'puestos';

    protected $attributes = ['estado' => 'activo'];

    protected function casts(): array
    {
        return ['estado' => EstadoRegistro::class];
    }

    /** @return BelongsTo<Cargo, $this> */
    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class, 'cargo_id');
    }

    /** @return BelongsTo<Departamento, $this> */
    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class, 'departamento_id');
    }

    /** @return HasMany<Asignacion, $this> */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'puesto_id');
    }

    /** @return HasOne<Asignacion, $this> */
    public function asignacionVigente(): HasOne
    {
        return $this->hasOne(Asignacion::class, 'puesto_id')->vigentes();
    }

    /**
     * Includes past and future occupants; filter through asignaciones for a date.
     *
     * @return BelongsToMany<Empleado, $this>
     */
    public function empleados(): BelongsToMany
    {
        return $this->belongsToMany(Empleado::class, 'asignaciones', 'puesto_id', 'empleado_id')
            ->withPivot('id', 'fecha_inicio', 'fecha_fin', 'es_principal')->withTimestamps();
    }

    /** @return HasMany<RelacionJerarquica, $this> */
    public function relacionesComoSuperior(): HasMany
    {
        return $this->hasMany(RelacionJerarquica::class, 'puesto_superior_id');
    }

    /** @return HasMany<RelacionJerarquica, $this> */
    public function relacionesComoSubordinado(): HasMany
    {
        return $this->hasMany(RelacionJerarquica::class, 'puesto_subordinado_id');
    }

    /**
     * Includes historical edges and their type and validity period.
     *
     * @return BelongsToMany<Puesto, $this>
     */
    public function superiores(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'relaciones_jerarquicas', 'puesto_subordinado_id', 'puesto_superior_id')
            ->withPivot('id', 'tipo', 'fecha_inicio', 'fecha_fin')->withTimestamps();
    }

    /** @return BelongsToMany<Puesto, $this> */
    public function subordinados(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'relaciones_jerarquicas', 'puesto_superior_id', 'puesto_subordinado_id')
            ->withPivot('id', 'tipo', 'fecha_inicio', 'fecha_fin')->withTimestamps();
    }
}

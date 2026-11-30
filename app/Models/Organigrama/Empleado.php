<?php

namespace App\Models\Organigrama;

use App\Casts\Fecha;
use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Concerns\FiltraPorEstado;
use Database\Factories\EmpleadoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


#[Fillable(['nombres', 'apellidos', 'fecha_nacimiento', 'fecha_ingreso', 'municipio_residencia_id', 'sede_id', 'tipo_vinculacion_id', 'fotografia', 'estado', 'observaciones'])]
#[UseFactory(EmpleadoFactory::class)]
class Empleado extends Model
{
    /** @use HasFactory<EmpleadoFactory> */
    use FiltraPorEstado, HasFactory;

    public const EDAD_MINIMA = 15;

    protected $table = 'empleados';

    protected $attributes = ['estado' => 'activo'];

    public static function fechaNacimientoMaxima(): string
    {
        return today()->subYearsNoOverflow(self::EDAD_MINIMA)->toDateString();
    }

    protected function casts(): array
    {
        return ['fecha_nacimiento' => Fecha::class, 'fecha_ingreso' => Fecha::class, 'estado' => EstadoRegistro::class];
    }

    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn () => trim($this->nombres.' '.$this->apellidos));
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'empleado_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function municipioResidencia(): BelongsTo
    {
        return $this->belongsTo(Municipio::class, 'municipio_residencia_id');
    }

    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class);
    }

    public function tipoVinculacion(): BelongsTo
    {
        return $this->belongsTo(TipoVinculacion::class);
    }

    public function correos(): HasMany
    {
        return $this->hasMany(CorreoEmpleado::class);
    }

    public function telefonos(): HasMany
    {
        return $this->hasMany(TelefonoEmpleado::class);
    }

    public function contactosEmergencia(): HasMany
    {
        return $this->hasMany(ContactoEmergencia::class)->orderBy('prioridad');
    }

    public function asignacionesVigentes(): HasMany
    {
        return $this->asignaciones()->vigentes();
    }

    /** All historical assignments; use asignaciones()->vigentesEn($fecha) for a snapshot. */
    public function puestos(): BelongsToMany
    {
        return $this->belongsToMany(Puesto::class, 'asignaciones', 'empleado_id', 'puesto_id')
            ->withPivot('id', 'fecha_inicio', 'fecha_fin', 'es_principal')->withTimestamps();
    }
}

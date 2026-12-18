<?php

namespace App\Models\Organigrama;

use App\Casts\Fecha;
use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Concerns\FiltraPorEstado;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\User;
use App\Services\Organigrama\CorreoEmpleadoService;
use Carbon\CarbonImmutable;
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
use Illuminate\Notifications\Notifiable;


/**
 * @property EstadoRegistro $estado
 * @property CarbonImmutable|null $fecha_nacimiento
 * @property CarbonImmutable|null $fecha_ingreso
 */
#[Fillable(['nombres', 'apellidos', 'fecha_nacimiento', 'fecha_ingreso', 'municipio_residencia_id', 'sede_id', 'tipo_vinculacion_id', 'fotografia', 'estado', 'observaciones'])]
#[UseFactory(EmpleadoFactory::class)]
class Empleado extends Model
{
    /** @use HasFactory<EmpleadoFactory> */
    use FiltraPorEstado, HasFactory, Notifiable;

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

    /** @return Attribute<string, never> */
    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn () => trim($this->nombres.' '.$this->apellidos));
    }

    /** @return HasMany<Asignacion, $this> */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class, 'empleado_id');
    }

    /** @return BelongsToMany<Proyecto, $this> */
    public function proyectos(): BelongsToMany
    {
        return $this->belongsToMany(Proyecto::class);
    }

    /** @return HasOne<User, $this> */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /** @return BelongsTo<Municipio, $this> */
    public function municipioResidencia(): BelongsTo
    {
        return $this->belongsTo(Municipio::class, 'municipio_residencia_id');
    }

    /** @return BelongsTo<Sede, $this> */
    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class);
    }

    /** @return BelongsTo<TipoVinculacion, $this> */
    public function tipoVinculacion(): BelongsTo
    {
        return $this->belongsTo(TipoVinculacion::class);
    }

    /** @return HasMany<CorreoEmpleado, $this> */
    public function correos(): HasMany
    {
        return $this->hasMany(CorreoEmpleado::class);
    }

    public function routeNotificationForMail(): ?string
    {
        return app(CorreoEmpleadoService::class)->principalValido($this);
    }

    /** @return HasMany<TelefonoEmpleado, $this> */
    public function telefonos(): HasMany
    {
        return $this->hasMany(TelefonoEmpleado::class);
    }

    /** @return HasMany<ContactoEmergencia, $this> */
    public function contactosEmergencia(): HasMany
    {
        return $this->hasMany(ContactoEmergencia::class)->orderBy('prioridad');
    }

    /** @return HasMany<Asignacion, $this> */
    public function asignacionesVigentes(): HasMany
    {
        return $this->asignaciones()->vigentes();
    }

    /**
     * All historical assignments; use asignaciones()->vigentesEn($fecha) for a snapshot.
     *
     * @return BelongsToMany<Puesto, $this>
     */
    public function puestos(): BelongsToMany
    {
        return $this->belongsToMany(Puesto::class, 'asignaciones', 'empleado_id', 'puesto_id')
            ->withPivot('id', 'fecha_inicio', 'fecha_fin', 'es_principal')->withTimestamps();
    }
}

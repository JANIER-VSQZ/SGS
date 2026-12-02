<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CodigoEstadoEjecucion|null $codigo */
#[Fillable(['nombre', 'codigo', 'activo'])]
class EstadoEjecucion extends Model
{
    use FiltraPorActivo;

    public const array CODIGOS_PENDIENTES = [
        CodigoEstadoEjecucion::SIN_INICIAR,
        CodigoEstadoEjecucion::EN_CURSO,
        CodigoEstadoEjecucion::EN_PAUSA,
    ];

    protected $table = 'estados_ejecucion';

    protected $attributes = [
        'activo' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'codigo' => CodigoEstadoEjecucion::class,
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<TrabajoComunicacional, $this> */
    public function trabajos(): HasMany
    {
        return $this->hasMany(TrabajoComunicacional::class, 'estado_ejecucion_id');
    }

    /** @return HasMany<EntregableTrabajo, $this> */
    public function entregables(): HasMany
    {
        return $this->hasMany(EntregableTrabajo::class, 'estado_ejecucion_id');
    }
}

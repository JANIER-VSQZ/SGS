<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CodigoEstadoAprobacion|null $codigo */
#[Fillable(['nombre', 'codigo', 'activo'])]
class EstadoAprobacion extends Model
{
    use FiltraPorActivo;

    protected $table = 'estados_aprobacion';

    protected $attributes = [
        'activo' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'codigo' => CodigoEstadoAprobacion::class,
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<TrabajoComunicacional, $this> */
    public function trabajos(): HasMany
    {
        return $this->hasMany(TrabajoComunicacional::class, 'estado_aprobacion_id');
    }
}

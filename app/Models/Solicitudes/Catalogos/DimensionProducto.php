<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Enums\Solicitudes\UnidadMedida;
use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'ancho', 'alto', 'unidad_medida', 'activo'])]
class DimensionProducto extends Model
{
    use FiltraPorActivo;

    protected $table = 'dimensiones_productos';

    protected $attributes = [
        'activo' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'ancho' => 'decimal:2',
            'alto' => 'decimal:2',
            'unidad_medida' => UnidadMedida::class,
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<DetalleProductoGrafico, $this> */
    public function detallesGraficos(): HasMany
    {
        return $this->hasMany(DetalleProductoGrafico::class, 'dimensiones_id');
    }
}

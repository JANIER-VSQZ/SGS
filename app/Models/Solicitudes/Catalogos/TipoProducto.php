<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use Database\Factories\Solicitudes\Catalogos\TipoProductoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'descripcion', 'activo'])]
class TipoProducto extends Model
{
    use FiltraPorActivo;

    /** @use HasFactory<TipoProductoFactory> */
    use HasFactory;

    protected $table = 'tipos_producto';

    protected $attributes = [
        'activo' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<DetalleProductoGrafico, $this> */
    public function detallesGraficos(): HasMany
    {
        return $this->hasMany(DetalleProductoGrafico::class, 'tipo_producto_id');
    }
}

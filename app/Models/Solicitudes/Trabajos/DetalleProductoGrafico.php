<?php

namespace App\Models\Solicitudes\Trabajos;

use App\Enums\Solicitudes\UnidadMedida;
use App\Models\Solicitudes\Catalogos\DimensionProducto;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Catalogos\TipoProducto;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use Database\Factories\Solicitudes\Trabajos\DetalleProductoGraficoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'cantidad_piezas',
    'dimensiones_id',
    'ancho_personalizado',
    'alto_personalizado',
    'unidad_medida_personalizada',
    'contenido_textual',
    'descripcion',
    'indicaciones_diseno',
    'tipo_producto_id',
    'requiere_publicacion',
    'plataforma_publicacion_id',
    'fecha_publicacion_programada',
    'requiere_impresion',
    'cantidad_impresiones_solicitadas',
])]
class DetalleProductoGrafico extends Model
{
    /** @use HasFactory<DetalleProductoGraficoFactory> */
    use HasFactory;

    protected $table = 'detalles_productos_graficos';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'cantidad_piezas' => 'integer',
            'ancho_personalizado' => 'decimal:2',
            'alto_personalizado' => 'decimal:2',
            'unidad_medida_personalizada' => UnidadMedida::class,
            'requiere_publicacion' => 'boolean',
            'plataforma_publicacion_id' => 'integer',
            'fecha_publicacion_programada' => 'datetime',
            'requiere_impresion' => 'boolean',
            'cantidad_impresiones_solicitadas' => 'integer',
        ];
    }

    /** @return BelongsTo<TrabajoComunicacional, $this> */
    public function trabajo(): BelongsTo
    {
        return $this->belongsTo(TrabajoComunicacional::class, 'trabajo_id');
    }

    /** @return BelongsTo<TipoProducto, $this> */
    public function tipoProducto(): BelongsTo
    {
        return $this->belongsTo(TipoProducto::class, 'tipo_producto_id');
    }

    /** @return BelongsTo<DimensionProducto, $this> */
    public function dimension(): BelongsTo
    {
        return $this->belongsTo(DimensionProducto::class, 'dimensiones_id');
    }

    /** @return BelongsToMany<Plataforma, $this> */
    public function plataformasPublicacion(): BelongsToMany
    {
        return $this->belongsToMany(Plataforma::class, 'detalle_grafico_plataforma', 'detalle_producto_grafico_id', 'plataforma_id')
            ->orderBy('plataformas.id');
    }

    /** @return HasMany<EntregableTrabajo, $this> */
    public function entregables(): HasMany
    {
        return $this->hasMany(EntregableTrabajo::class, 'detalle_producto_grafico_id');
    }
}

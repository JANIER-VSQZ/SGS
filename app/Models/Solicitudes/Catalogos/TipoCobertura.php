<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['nombre', 'descripcion', 'activo'])]
class TipoCobertura extends Model
{
    use FiltraPorActivo;

    protected $table = 'tipos_cobertura';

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

    /** @return BelongsToMany<DetalleCobertura, $this> */
    public function coberturas(): BelongsToMany
    {
        return $this->belongsToMany(DetalleCobertura::class, 'detalle_cobertura_tipo', 'tipo_cobertura_id', 'cobertura_id');
    }
}

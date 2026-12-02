<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'descripcion', 'activo'])]
class ModalidadCobertura extends Model
{
    use FiltraPorActivo;

    protected $table = 'modalidades_cobertura';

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

    /** @return HasMany<DetalleCobertura, $this> */
    public function coberturas(): HasMany
    {
        return $this->hasMany(DetalleCobertura::class, 'modalidad_id');
    }
}

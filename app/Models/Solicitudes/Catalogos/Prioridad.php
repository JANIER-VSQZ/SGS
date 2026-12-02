<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'codigo', 'nivel', 'activo'])]
class Prioridad extends Model
{
    use FiltraPorActivo;

    protected $table = 'prioridades';

    protected $attributes = [
        'activo' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'nivel' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<TrabajoComunicacional, $this> */
    public function trabajos(): HasMany
    {
        return $this->hasMany(TrabajoComunicacional::class, 'prioridad_id');
    }
}

<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CodigoTipoServicio $codigo */
#[Fillable(['nombre', 'codigo', 'descripcion', 'activo'])]
class TipoServicio extends Model
{
    use FiltraPorActivo;

    protected $table = 'tipos_servicio';

    protected $attributes = [
        'activo' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'codigo' => CodigoTipoServicio::class,
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<TrabajoComunicacional, $this> */
    public function trabajos(): HasMany
    {
        return $this->hasMany(TrabajoComunicacional::class, 'tipo_servicio_id');
    }

    /** @return HasMany<TipoServicioUsoArchivo, $this> */
    public function requisitosArchivos(): HasMany
    {
        return $this->hasMany(TipoServicioUsoArchivo::class, 'tipo_servicio_id');
    }
}

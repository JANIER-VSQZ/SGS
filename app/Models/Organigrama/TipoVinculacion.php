<?php

namespace App\Models\Organigrama;

use App\Enums\EstadoRegistro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoVinculacion extends Model
{
    protected $table = 'tipos_vinculacion';

    protected $fillable = ['nombre', 'descripcion', 'estado'];

    protected function casts(): array
    {
        return ['estado' => EstadoRegistro::class];
    }

    /** @return HasMany<Empleado, $this> */
    public function empleados(): HasMany
    {
        return $this->hasMany(Empleado::class, 'tipo_vinculacion_id');
    }
}

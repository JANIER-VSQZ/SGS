<?php

namespace App\Models\Organigrama;

use App\Enums\EstadoRegistro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sede extends Model
{
    protected $fillable = ['municipio_id', 'nombre', 'direccion', 'descripcion', 'estado'];

    protected function casts(): array
    {
        return ['estado' => EstadoRegistro::class];
    }

    /** @return BelongsTo<Municipio, $this> */
    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }

    /** @return HasMany<Empleado, $this> */
    public function empleados(): HasMany
    {
        return $this->hasMany(Empleado::class);
    }
}

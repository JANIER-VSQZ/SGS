<?php

namespace App\Models\Organigrama;

use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Municipio extends Model
{
    protected $table = 'municipios';

    protected $fillable = ['departamento_id', 'nombre'];

    /** @return BelongsTo<DepartamentoGeografico, $this> */
    public function departamentoGeografico(): BelongsTo
    {
        return $this->belongsTo(DepartamentoGeografico::class, 'departamento_id');
    }

    /** @return HasMany<Empleado, $this> */
    public function empleados(): HasMany
    {
        return $this->hasMany(Empleado::class, 'municipio_residencia_id');
    }

    /** @return HasMany<DetalleCobertura, $this> */
    public function coberturasComunicacionales(): HasMany
    {
        return $this->hasMany(DetalleCobertura::class, 'municipio_id');
    }
}

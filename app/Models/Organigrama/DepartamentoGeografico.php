<?php

namespace App\Models\Organigrama;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DepartamentoGeografico extends Model
{
    protected $table = 'departamentos_geograficos';

    protected $fillable = ['nombre'];

    /** @return HasMany<Municipio, $this> */
    public function municipios(): HasMany
    {
        return $this->hasMany(Municipio::class, 'departamento_id');
    }
}

<?php

namespace App\Models\Solicitudes\Trabajos;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['nombre', 'rol', 'organizacion', 'dato_contacto', 'responsable_enlace'])]
#[Hidden(['dato_contacto', 'responsable_enlace'])]
class PersonaTestimonio extends Model
{
    protected $table = 'personas_testimonios';

    /** @return BelongsTo<DetalleCobertura, $this> */
    public function cobertura(): BelongsTo
    {
        return $this->belongsTo(DetalleCobertura::class, 'cobertura_id');
    }
}

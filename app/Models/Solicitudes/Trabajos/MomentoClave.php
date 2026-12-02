<?php

namespace App\Models\Solicitudes\Trabajos;

use Database\Factories\Solicitudes\Trabajos\MomentoClaveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['nombre', 'descripcion', 'fecha_inicio', 'fecha_fin'])]
class MomentoClave extends Model
{
    /** @use HasFactory<MomentoClaveFactory> */
    use HasFactory;

    protected $table = 'momentos_clave';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
        ];
    }

    /** @return BelongsTo<DetalleCobertura, $this> */
    public function cobertura(): BelongsTo
    {
        return $this->belongsTo(DetalleCobertura::class, 'cobertura_id');
    }
}

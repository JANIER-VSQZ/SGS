<?php

namespace App\Models\Solicitudes\Archivos;

use App\Enums\Solicitudes\AmbitoArchivo;
use App\Enums\Solicitudes\EtapaRequeridaArchivo;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property AmbitoArchivo $ambito
 * @property list<string>|null $formatos_permitidos
 */
#[Fillable([
    'tipo_servicio_id',
    'uso_archivo_id',
    'cantidad_minima',
    'cantidad_maxima',
    'tamano_maximo_bytes',
    'formatos_permitidos',
    'etapa_requerida',
    'permite_enlace_externo',
    'ambito',
])]
class TipoServicioUsoArchivo extends Model
{
    protected $table = 'tipo_servicio_uso_archivo';

    protected $attributes = [
        'cantidad_minima' => 0,
        'permite_enlace_externo' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'cantidad_minima' => 'integer',
            'cantidad_maxima' => 'integer',
            'tamano_maximo_bytes' => 'integer',
            'formatos_permitidos' => 'array',
            'etapa_requerida' => EtapaRequeridaArchivo::class,
            'permite_enlace_externo' => 'boolean',
            'ambito' => AmbitoArchivo::class,
        ];
    }

    /** @return BelongsTo<TipoServicio, $this> */
    public function tipoServicio(): BelongsTo
    {
        return $this->belongsTo(TipoServicio::class, 'tipo_servicio_id');
    }

    /** @return BelongsTo<UsoArchivo, $this> */
    public function usoArchivo(): BelongsTo
    {
        return $this->belongsTo(UsoArchivo::class, 'uso_archivo_id');
    }
}

<?php

namespace App\Models\Solicitudes\Archivos;

use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Concerns\FiltraPorVisibilidadInterna;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Database\Factories\Solicitudes\Archivos\TrabajoArchivoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['observaciones'])]
#[Hidden(['observaciones'])]
class TrabajoArchivo extends Model
{
    use FiltraPorVisibilidadInterna;

    /** @use HasFactory<TrabajoArchivoFactory> */
    use HasFactory;

    protected $table = 'trabajo_archivo';

    protected $attributes = [
        'es_interno' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_interno' => 'boolean',
        ];
    }

    /** @return BelongsTo<TrabajoComunicacional, $this> */
    public function trabajo(): BelongsTo
    {
        return $this->belongsTo(TrabajoComunicacional::class, 'trabajo_id');
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'archivo_id');
    }

    /** @return BelongsTo<UsoArchivo, $this> */
    public function usoArchivo(): BelongsTo
    {
        return $this->belongsTo(UsoArchivo::class, 'uso_archivo_id');
    }
}

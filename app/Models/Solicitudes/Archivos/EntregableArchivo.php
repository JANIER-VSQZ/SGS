<?php

namespace App\Models\Solicitudes\Archivos;

use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Concerns\FiltraPorVisibilidadInterna;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use Database\Factories\Solicitudes\Archivos\EntregableArchivoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['observaciones'])]
#[Hidden(['observaciones'])]
class EntregableArchivo extends Model
{
    use FiltraPorVisibilidadInterna;

    /** @use HasFactory<EntregableArchivoFactory> */
    use HasFactory;

    protected $table = 'entregable_archivo';

    protected $attributes = [
        'es_interno' => true,
        'version' => 1,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'es_interno' => 'boolean',
        ];
    }

    /** @return BelongsTo<EntregableTrabajo, $this> */
    public function entregable(): BelongsTo
    {
        return $this->belongsTo(EntregableTrabajo::class, 'entregable_id');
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

    /** @return BelongsTo<EntregableArchivo, $this> */
    public function versionAnterior(): BelongsTo
    {
        return $this->belongsTo(EntregableArchivo::class, 'version_anterior_id');
    }

    /** @return HasOne<EntregableArchivo, $this> */
    public function versionSiguiente(): HasOne
    {
        return $this->hasOne(EntregableArchivo::class, 'version_anterior_id');
    }
}

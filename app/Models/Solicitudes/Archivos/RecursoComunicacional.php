<?php

namespace App\Models\Solicitudes\Archivos;

use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use Database\Factories\Solicitudes\Archivos\RecursoComunicacionalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['proyecto_id', 'nombre', 'activo', 'descripcion'])]
class RecursoComunicacional extends Model
{
    use FiltraPorActivo;

    /** @use HasFactory<RecursoComunicacionalFactory> */
    use HasFactory;

    protected $table = 'recursos_comunicacionales';

    protected $attributes = [
        'activo' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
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

    /** @return BelongsTo<Proyecto, $this> */
    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }
}

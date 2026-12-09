<?php

namespace App\Models\Solicitudes\Trabajos;

use App\Enums\Solicitudes\OrientacionVideo;
use App\Enums\Solicitudes\TipoProduccionVideo;
use App\Models\Solicitudes\Catalogos\Plataforma;
use Database\Factories\Solicitudes\Trabajos\DetalleVideoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'tipo_produccion',
    'duracion_estimada_segundos',
    'formato_video',
    'orientacion',
    'requiere_grabacion',
    'requiere_subtitulos',
    'requiere_locucion',
    'resolucion',
    'relacion_aspecto',
    'requiere_publicacion',
    'plataforma_publicacion_id',
    'fecha_publicacion_programada',
])]
class DetalleVideo extends Model
{
    /** @use HasFactory<DetalleVideoFactory> */
    use HasFactory;

    protected $table = 'detalles_video';

    protected $attributes = [
        'requiere_grabacion' => false,
        'requiere_subtitulos' => false,
        'requiere_locucion' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tipo_produccion' => TipoProduccionVideo::class,
            'orientacion' => OrientacionVideo::class,
            'duracion_estimada_segundos' => 'integer',
            'requiere_grabacion' => 'boolean',
            'requiere_subtitulos' => 'boolean',
            'requiere_locucion' => 'boolean',
            'requiere_publicacion' => 'boolean',
            'plataforma_publicacion_id' => 'integer',
            'fecha_publicacion_programada' => 'datetime',
        ];
    }

    /** @return BelongsTo<TrabajoComunicacional, $this> */
    public function trabajo(): BelongsTo
    {
        return $this->belongsTo(TrabajoComunicacional::class, 'trabajo_id');
    }

    /** @return BelongsToMany<Plataforma, $this> */
    public function plataformasPublicacion(): BelongsToMany
    {
        return $this->belongsToMany(Plataforma::class, 'detalle_video_plataforma', 'detalle_video_id', 'plataforma_id')
            ->orderBy('plataformas.id');
    }
}

<?php

namespace App\Models\Solicitudes\Trabajos;

use App\Models\Organigrama\Municipio;
use App\Models\Solicitudes\Catalogos\ModalidadCobertura;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Trabajos\DetalleCoberturaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonInterface $fecha_inicio_evento
 * @property CarbonInterface|null $fecha_fin_actividad
 */
#[Fillable([
    'fecha_inicio_evento',
    'fecha_fin_actividad',
    'municipio_id',
    'modalidad_id',
    'publico_participante',
    'entidades_participantes',
    'historias_relevantes',
    'fecha_limite_cobertura',
    'requiere_transporte',
    'requiere_hospedaje',
    'requerimientos_especiales',
    'lugar_evento',
    'direccion',
    'enlace_ubicacion',
    'enlace_reunion_virtual',
])]
#[Hidden([
    'direccion',
    'enlace_ubicacion',
    'enlace_reunion_virtual',
    'historias_relevantes',
    'requerimientos_especiales',
])]
class DetalleCobertura extends Model
{
    /** @use HasFactory<DetalleCoberturaFactory> */
    use HasFactory;

    protected $table = 'detalles_cobertura';

    protected $attributes = [
        'requiere_transporte' => false,
        'requiere_hospedaje' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_inicio_evento' => 'datetime',
            'fecha_fin_actividad' => 'datetime',
            'fecha_limite_cobertura' => 'datetime',
            'publico_participante' => 'integer',
            'requiere_transporte' => 'boolean',
            'requiere_hospedaje' => 'boolean',
        ];
    }

    /** @return BelongsTo<TrabajoComunicacional, $this> */
    public function trabajo(): BelongsTo
    {
        return $this->belongsTo(TrabajoComunicacional::class, 'trabajo_id');
    }

    /** @return BelongsTo<Municipio, $this> */
    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class, 'municipio_id');
    }

    /** @return BelongsTo<ModalidadCobertura, $this> */
    public function modalidad(): BelongsTo
    {
        return $this->belongsTo(ModalidadCobertura::class, 'modalidad_id');
    }

    /** @return BelongsToMany<TipoCobertura, $this> */
    public function tiposCobertura(): BelongsToMany
    {
        return $this->belongsToMany(TipoCobertura::class, 'detalle_cobertura_tipo', 'cobertura_id', 'tipo_cobertura_id');
    }

    /** @return HasMany<MomentoClave, $this> */
    public function momentosClave(): HasMany
    {
        return $this->hasMany(MomentoClave::class, 'cobertura_id');
    }

    /** @return HasMany<VoceriaInstitucional, $this> */
    public function vocerias(): HasMany
    {
        return $this->hasMany(VoceriaInstitucional::class, 'cobertura_id');
    }

    /** @return HasMany<PersonaTestimonio, $this> */
    public function personasTestimonios(): HasMany
    {
        return $this->hasMany(PersonaTestimonio::class, 'cobertura_id');
    }
}

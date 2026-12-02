<?php

namespace App\Models\Organigrama;

use App\Casts\Fecha;
use App\Enums\TipoRelacion;
use App\Models\Organigrama\Concerns\TieneVigencia;
use Carbon\CarbonImmutable;
use Database\Factories\RelacionJerarquicaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property TipoRelacion $tipo
 * @property CarbonImmutable $fecha_inicio
 * @property CarbonImmutable|null $fecha_fin
 * @property CarbonImmutable|null $cerrada_en
 */
#[Fillable(['puesto_superior_id', 'puesto_subordinado_id', 'tipo', 'fecha_inicio', 'fecha_fin'])]
#[UseFactory(RelacionJerarquicaFactory::class)]
class RelacionJerarquica extends Model
{
    /** @use HasFactory<RelacionJerarquicaFactory> */
    use HasFactory, TieneVigencia;

    protected $table = 'relaciones_jerarquicas';

    protected function casts(): array
    {
        return [
            'fecha_inicio' => Fecha::class,
            'fecha_fin' => Fecha::class,
            'cerrada_en' => 'immutable_datetime',
            'tipo' => TipoRelacion::class,
        ];
    }

    /** @return BelongsTo<Puesto, $this> */
    public function superior(): BelongsTo
    {
        return $this->belongsTo(Puesto::class, 'puesto_superior_id');
    }

    /** @return BelongsTo<Puesto, $this> */
    public function subordinado(): BelongsTo
    {
        return $this->belongsTo(Puesto::class, 'puesto_subordinado_id');
    }
}

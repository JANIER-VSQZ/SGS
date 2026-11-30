<?php

namespace App\Models\Organigrama;

use App\Casts\Fecha;
use App\Models\Organigrama\Concerns\TieneVigencia;
use Database\Factories\AsignacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['empleado_id', 'puesto_id', 'fecha_inicio', 'fecha_fin', 'es_principal'])]
#[UseFactory(AsignacionFactory::class)]
class Asignacion extends Model
{
    /** @use HasFactory<AsignacionFactory> */
    use HasFactory, TieneVigencia;

    protected $table = 'asignaciones';

    protected $attributes = ['es_principal' => false];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => Fecha::class,
            'fecha_fin' => Fecha::class,
            'cerrada_en' => 'immutable_datetime',
            'es_principal' => 'boolean',
        ];
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function puesto(): BelongsTo
    {
        return $this->belongsTo(Puesto::class, 'puesto_id');
    }
}

<?php

namespace App\Models\Organigrama;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Concerns\FiltraPorEstado;
use Database\Factories\CargoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property EstadoRegistro $estado
 */
#[Fillable(['nombre', 'descripcion', 'estado'])]
#[UseFactory(CargoFactory::class)]
class Cargo extends Model
{
    /** @use HasFactory<CargoFactory> */
    use FiltraPorEstado, HasFactory;

    protected $table = 'cargos';

    protected $attributes = ['estado' => 'activo'];

    protected function casts(): array
    {
        return ['estado' => EstadoRegistro::class];
    }

    /** @return HasMany<Puesto, $this> */
    public function puestos(): HasMany
    {
        return $this->hasMany(Puesto::class, 'cargo_id');
    }
}

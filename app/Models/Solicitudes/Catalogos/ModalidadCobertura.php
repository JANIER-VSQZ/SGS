<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use Database\Factories\Solicitudes\Catalogos\ModalidadCoberturaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['nombre', 'descripcion', 'activo'])]
class ModalidadCobertura extends Model
{
    use FiltraPorActivo;

    /** @use HasFactory<ModalidadCoberturaFactory> */
    use HasFactory;

    protected $table = 'modalidades_cobertura';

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

    public function permiteSede(): bool
    {
        return Str::slug($this->nombre) !== 'virtual';
    }

    public function permiteReunionVirtual(): bool
    {
        return in_array(Str::slug($this->nombre), ['virtual', 'hibrida'], true);
    }

    /** @return HasMany<DetalleCobertura, $this> */
    public function coberturas(): HasMany
    {
        return $this->hasMany(DetalleCobertura::class, 'modalidad_id');
    }
}

<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use Database\Factories\Solicitudes\Catalogos\PatrocinadorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'activo'])]
#[UseFactory(PatrocinadorFactory::class)]
class Patrocinador extends Model
{
    use FiltraPorActivo;

    /** @use HasFactory<PatrocinadorFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'patrocinadores';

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

    /** @return HasMany<Proyecto, $this> */
    public function proyectos(): HasMany
    {
        return $this->hasMany(Proyecto::class, 'patrocinador_id');
    }
}

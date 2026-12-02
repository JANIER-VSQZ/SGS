<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use App\Models\Solicitudes\Entregables\Publicacion;
use Database\Factories\Solicitudes\Catalogos\PlataformaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'activo'])]
class Plataforma extends Model
{
    use FiltraPorActivo;

    /** @use HasFactory<PlataformaFactory> */
    use HasFactory;

    protected $table = 'plataformas';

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

    /** @return HasMany<Publicacion, $this> */
    public function publicaciones(): HasMany
    {
        return $this->hasMany(Publicacion::class, 'plataforma_id');
    }
}

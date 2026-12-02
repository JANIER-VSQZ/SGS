<?php

namespace App\Models\Solicitudes\Iniciativas;

use App\Models\Solicitudes\Concerns\FiltraPorVisibilidadInterna;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Factories\Solicitudes\Iniciativas\ComentarioIniciativaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['comentario'])]
#[Hidden(['comentario'])]
class ComentarioIniciativa extends Model
{
    use FiltraPorVisibilidadInterna;

    /** @use HasFactory<ComentarioIniciativaFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'comentarios_iniciativa';

    protected $attributes = [
        'es_interno' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_interno' => 'boolean',
        ];
    }

    /** @return BelongsTo<IniciativaComunicacional, $this> */
    public function iniciativa(): BelongsTo
    {
        return $this->belongsTo(IniciativaComunicacional::class, 'iniciativa_id');
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** @return BelongsTo<TrabajoComunicacional, $this> */
    public function trabajo(): BelongsTo
    {
        return $this->belongsTo(TrabajoComunicacional::class, 'trabajo_id');
    }

    /** @return BelongsTo<EntregableTrabajo, $this> */
    public function entregable(): BelongsTo
    {
        return $this->belongsTo(EntregableTrabajo::class, 'entregable_id');
    }
}

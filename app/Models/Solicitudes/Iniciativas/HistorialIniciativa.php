<?php

namespace App\Models\Solicitudes\Iniciativas;

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Database\Factories\Solicitudes\Iniciativas\HistorialIniciativaFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Hidden(['accion', 'descripcion', 'valores_anteriores', 'valores_nuevos'])]
class HistorialIniciativa extends Model
{
    /** @use HasFactory<HistorialIniciativaFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'historial_iniciativas';

    /** @return array{valores_anteriores: 'array', valores_nuevos: 'array'} */
    protected function casts(): array
    {
        return [
            'valores_anteriores' => 'array',
            'valores_nuevos' => 'array',
        ];
    }

    /** @return BelongsTo<IniciativaComunicacional, $this> */
    public function iniciativa(): BelongsTo
    {
        return $this->belongsTo(IniciativaComunicacional::class, 'iniciativa_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** @return BelongsTo<TrabajoComunicacional, $this> */
    public function trabajo(): BelongsTo
    {
        return $this->belongsTo(TrabajoComunicacional::class, 'trabajo_id')->withTrashed();
    }

    /** @return BelongsTo<EntregableTrabajo, $this> */
    public function entregable(): BelongsTo
    {
        return $this->belongsTo(EntregableTrabajo::class, 'entregable_id')->withTrashed();
    }
}

<?php

declare(strict_types=1);

namespace App\Models\Solicitudes\Iniciativas;

use Database\Factories\Solicitudes\Iniciativas\ObservacionRevisionFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property array{trabajo?: int, adjunto?: int, titulo?: string, codigo?: string, archivo?: string|null}|null $referencia */
#[UseFactory(ObservacionRevisionFactory::class)]
class ObservacionRevision extends Model
{
    /** @use HasFactory<ObservacionRevisionFactory> */
    use HasFactory;

    protected $table = 'observaciones_revision';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['referencia' => 'array', 'atendida' => 'boolean'];
    }

    /** @return BelongsTo<RevisionSolicitud, $this> */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(RevisionSolicitud::class);
    }

    /** @return BelongsTo<RevisionSolicitud, $this> */
    public function resolucion(): BelongsTo
    {
        return $this->belongsTo(RevisionSolicitud::class, 'revision_resolucion_id');
    }

    public function estado(): string
    {
        return match (true) {
            $this->revision_resolucion_id !== null => 'resuelta',
            $this->atendida => 'atendida',
            $this->respuesta !== null => 'respondida',
            default => 'pendiente',
        };
    }
}

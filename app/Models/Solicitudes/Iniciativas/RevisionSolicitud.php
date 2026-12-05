<?php

declare(strict_types=1);

namespace App\Models\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Models\User;
use Database\Factories\Solicitudes\Iniciativas\RevisionSolicitudFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CodigoEstadoAprobacion $decision */
#[UseFactory(RevisionSolicitudFactory::class)]
class RevisionSolicitud extends Model
{
    /** @use HasFactory<RevisionSolicitudFactory> */
    use HasFactory;

    protected $table = 'revisiones_solicitud';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['decision' => CodigoEstadoAprobacion::class];
    }

    /** @return BelongsTo<Solicitud, $this> */
    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class);
    }

    /** @return BelongsTo<User, $this> */
    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<HistorialIniciativa, $this> */
    public function reenvio(): BelongsTo
    {
        return $this->belongsTo(HistorialIniciativa::class);
    }

    /** @return HasMany<ObservacionRevision, $this> */
    public function observaciones(): HasMany
    {
        return $this->hasMany(ObservacionRevision::class, 'revision_id')->orderBy('id');
    }
}

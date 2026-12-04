<?php

namespace App\Models\Solicitudes\Iniciativas;

use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Iniciativas\SolicitudFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property CarbonInterface $fecha_envio */
class Solicitud extends Model
{
    /** @use HasFactory<SolicitudFactory> */
    use HasFactory;

    protected $table = 'solicitudes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_envio' => 'datetime',
        ];
    }

    /** @return BelongsTo<IniciativaComunicacional, $this> */
    public function iniciativa(): BelongsTo
    {
        return $this->belongsTo(IniciativaComunicacional::class, 'iniciativa_id');
    }

    /** @return BelongsTo<User, $this> */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }
}

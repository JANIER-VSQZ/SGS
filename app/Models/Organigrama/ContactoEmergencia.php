<?php

namespace App\Models\Organigrama;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactoEmergencia extends Model
{
    protected $table = 'contactos_emergencia';

    protected $fillable = ['parentesco_id', 'nombres', 'apellidos', 'municipio_residencia_id', 'prioridad', 'observaciones'];

    /** @return BelongsTo<Empleado, $this> */
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    /** @return BelongsTo<Parentesco, $this> */
    public function parentesco(): BelongsTo
    {
        return $this->belongsTo(Parentesco::class);
    }

    /** @return BelongsTo<Municipio, $this> */
    public function municipioResidencia(): BelongsTo
    {
        return $this->belongsTo(Municipio::class, 'municipio_residencia_id');
    }

    /** @return HasMany<TelefonoContacto, $this> */
    public function telefonos(): HasMany
    {
        return $this->hasMany(TelefonoContacto::class, 'contacto_emergencia_id')
            ->orderByDesc('es_principal')->orderBy('id');
    }
}

<?php

namespace App\Models\Organigrama;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelefonoContacto extends Model
{
    protected $table = 'telefonos_contactos';

    protected $fillable = ['numero', 'es_principal'];

    protected function casts(): array
    {
        return ['es_principal' => 'boolean'];
    }

    /** @return BelongsTo<ContactoEmergencia, $this> */
    public function contacto(): BelongsTo
    {
        return $this->belongsTo(ContactoEmergencia::class, 'contacto_emergencia_id');
    }
}

<?php

namespace App\Models\Organigrama;

use App\Enums\EstadoRegistro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parentesco extends Model
{
    protected $fillable = ['nombre', 'estado'];

    protected function casts(): array
    {
        return ['estado' => EstadoRegistro::class];
    }

    /** @return HasMany<ContactoEmergencia, $this> */
    public function contactosEmergencia(): HasMany
    {
        return $this->hasMany(ContactoEmergencia::class);
    }
}

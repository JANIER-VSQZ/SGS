<?php

namespace App\Http\Requests\Solicitudes\Catalogos\Plataformas;

use App\Models\Solicitudes\Catalogos\Plataforma;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePlataformaRequest extends PlataformaRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Plataforma::class) ?? false;
    }
}

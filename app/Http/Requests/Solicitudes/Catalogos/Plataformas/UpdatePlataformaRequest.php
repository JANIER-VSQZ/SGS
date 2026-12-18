<?php

namespace App\Http\Requests\Solicitudes\Catalogos\Plataformas;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePlataformaRequest extends PlataformaRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('plataforma')) ?? false;
    }
}

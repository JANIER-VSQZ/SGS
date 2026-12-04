<?php

declare(strict_types= 1);

namespace App\Http\Requests\Solicitudes;

use App\Enums\Solicitudes\OrigenIniciativa;
use App\Http\Requests\Solicitudes\Iniciativas\GuardarIniciativaRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GuardarSolicitudRequest extends GuardarIniciativaRequest
{
   protected function prepareForValidation(): void
   {
        parent::prepareForValidation();

        $this->merge(['origen' => OrigenIniciativa::SOLICITUD->value]);
   }
}

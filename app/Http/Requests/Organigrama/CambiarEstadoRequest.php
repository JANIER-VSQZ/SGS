<?php

namespace App\Http\Requests\Organigrama;

use App\Enums\EstadoRegistro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CambiarEstadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string|Enum>> */
    public function rules(): array
    {
        return ['estado' => ['required', Rule::enum(EstadoRegistro::class)]];
    }
}

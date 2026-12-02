<?php

namespace App\Http\Requests\Organigrama;

use Illuminate\Foundation\Http\FormRequest;

class FinalizarVigenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['fecha_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:0001-01-01']];
    }
}

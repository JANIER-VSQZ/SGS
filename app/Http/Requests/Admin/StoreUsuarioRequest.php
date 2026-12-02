<?php

namespace App\Http\Requests\Admin;

use App\Models\Organigrama\Empleado;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreUsuarioRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'empleado_id' => ['required', 'integer', 'exists:'.Empleado::class.',id'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'empleado_id.*' => 'Selecciona un empleado existente.',
        ];
    }
}

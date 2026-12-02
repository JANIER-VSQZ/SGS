<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\Organigrama\CorreoEmpleadoService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (config('fortify.lowercase_usernames') && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->profileRules($this->user()->id);
    }

    /** @return list<callable(Validator): void> */
    public function after(CorreoEmpleadoService $correos): array
    {
        return [
            function (Validator $validator) use ($correos): void {
                if ($validator->errors()->has('email')) {
                    return;
                }

                $usuario = $this->user();
                $email = $this->string('email')->toString();

                if ($correos->normalizar($email) === $correos->normalizar($usuario->email)) {
                    return;
                }

                if (User::query()->conCorreo($email)->whereKeyNot($usuario->id)->exists()
                    || $correos->reservadoParaEmpleado($email, $usuario->empleado_id)) {
                    $validator->errors()->add('email', 'No se puede utilizar este correo electrónico.');
                }
            },
        ];
    }
}

<?php

namespace App\Rules\Organigrama;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NombreDepartamentoValido implements ValidationRule
{
    public function validate(string $atribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('validation.string')->translate();

            return;
        }

        $patron = '/^[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]*(?: (?:[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]*|de|del|la|las|el|los|y|en|para|con))*$/u';

        if (! preg_match($patron, $value)) {
            $fail('validation.departamento_formato')->translate();

            return;
        }

        if (preg_match('/\b(\p{L})\1{2,}\b/iu', $value)) {
            $fail('validation.letras_repetidas')->translate();

            return;
        }

        if (preg_match('/\b(?:abc|abcd|abcde|qwerty|qwertyuiop|asdf|asdfgh|zxcv)\b/iu', $value)) {
            $fail('validation.patron_invalido')->translate();
        }

    }
}

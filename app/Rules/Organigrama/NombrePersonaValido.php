<?php

namespace App\Rules\Organigrama;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NombrePersonaValido implements ValidationRule
{
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (! is_string($value)) {
            $fail('validation.string')->translate();

            return;
        }

        // Validar formato
        $patron = '/\A[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]*(?:[-\'’][A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]*)*(?: (?:[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]*(?:[-\'’][A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]*)*|de|del|la|las|los|y))*\z/u';

        if (! preg_match($patron, $value)) {
            $fail('validation.nombre_formato')->translate();

            return;
        }

        // Detectar palabras con letras idénticas
        if (preg_match('/\b(\p{L})\1{2,}\b/iu', $value)) {
            $fail('validation.letras_repetidas')->translate();

            return;
        }

        // Detectar patrones comunes de relleno
        if (preg_match('/\b(?:abc|abcd|abcde|qwerty|qwertyuiop|asdf|asdfgh|zxcv)\b/iu', $value)) {
            $fail('validation.patron_invalido')->translate();
        }
    }
}

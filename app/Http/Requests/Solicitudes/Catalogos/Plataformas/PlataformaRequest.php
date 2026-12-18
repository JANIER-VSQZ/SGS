<?php

namespace App\Http\Requests\Solicitudes\Catalogos\Plataformas;

use App\Models\Solicitudes\Catalogos\Plataforma;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

abstract class PlataformaRequest extends FormRequest
{
    /** @return array<string, list<string|Unique>> */
    public function rules(): array
    {
        $plataforma = $this->route('plataforma');
        $unico = Rule::unique(Plataforma::class, 'nombre');

        if ($plataforma instanceof Plataforma) {
            $unico->ignore($plataforma);
        }

        return [
            'nombre' => ['required', 'string', 'max:100', $unico],
        ];
    }

    /** @return array{nombre: string} */
    public function datos(): array
    {
        return [
            'nombre' => $this->safe()->string('nombre')->toString(),
        ];
    }
}

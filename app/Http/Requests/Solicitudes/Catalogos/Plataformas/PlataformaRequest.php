<?php

namespace App\Http\Requests\Solicitudes\Catalogos\Plataformas;

use App\models\Solicitudes\Catalogos\Plataforma;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

abstract class PlataformaRequest extends FormRequest
{
    /** @return array<string, list<string|Unique>> */
    public function rules(): array
    {
        $plataforma = $this->route('plataformas');
        $unico = Rule::unique(Plataforma::class, 'nombre');

        if ($plataforma instanceof Plataforma) {
            $unico->ignore($plataforma);
        }

        return [
            'nombre' => ['nullable', 'required_without:descripcion', 'string', 'max:100', $unico],
        ];
    }

    /** @return array{nombre: string|null, descripcion: string|null} */
    public function datos(): array
    {
        return [
            'nombre' => $this->validated('nombre'),
        ];
    }
}

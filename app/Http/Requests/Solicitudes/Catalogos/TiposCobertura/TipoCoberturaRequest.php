<?php

namespace App\Http\Requests\Solicitudes\Catalogos\TiposCobertura;

use App\Models\Solicitudes\Catalogos\TipoCobertura;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

abstract class TipoCoberturaRequest extends FormRequest
{
    /** @return array<string, list<string|Unique>> */
    public function rules(): array
    {
        $tipoCobertura = $this->route('tipoCobertura');
        $unico = Rule::unique(TipoCobertura::class, 'nombre');

        if ($tipoCobertura instanceof TipoCobertura) {
            $unico->ignore($tipoCobertura);
        }

        return [
            'nombre' => ['nullable', 'required_without:descripcion', 'string', 'max:100', $unico],
            'descripcion' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** @return array{nombre: string|null, descripcion: string|null} */
    public function datos(): array
    {
        return [
            'nombre' => $this->validated('nombre'),
            'descripcion' => $this->validated('descripcion'),
        ];
    }
}

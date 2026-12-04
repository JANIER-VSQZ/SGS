<?php

namespace App\Http\Requests\Solicitudes\Catalogos\Efemerides;

use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Proyecto;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\ProhibitedIf;
use Illuminate\Validation\Rules\RequiredIf;
use Illuminate\Validation\Validator;

abstract class EfemerideRequest extends FormRequest
{
    /** @return array<string, list<string|Exists|ProhibitedIf|RequiredIf>> */
    public function rules(): array
    {
        $recurrente = $this->boolean('es_recurrente');
        $efemeride = $this->route('efemeride');
        $proyectoActual = $efemeride instanceof Efemeride ? $efemeride->proyecto_id : null;

        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'fecha' => ['nullable', Rule::requiredIf(! $recurrente), Rule::prohibitedIf($recurrente), 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'dia' => ['nullable', Rule::requiredIf($recurrente), Rule::prohibitedIf(! $recurrente), 'integer', 'between:1,31'],
            'mes' => ['nullable', Rule::requiredIf($recurrente), Rule::prohibitedIf(! $recurrente), 'integer', 'between:1,12'],
            'dias_anticipacion' => ['nullable', 'integer', 'between:0,65535'],
            'proyecto_id' => ['nullable', 'integer', Rule::exists(Proyecto::class, 'id')
                ->where(fn (Builder $query) => $query->where('activo', true)->orWhere('id', $proyectoActual))],
            'es_recurrente' => ['required', 'boolean'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('es_recurrente') || $validator->errors()->hasAny(['es_recurrente', 'dia', 'mes'])) {
                    return;
                }

                if (! checkdate($this->integer('mes'), $this->integer('dia'), 2000)) {
                    $validator->errors()->add('dia', 'El día indicado no existe en el mes seleccionado.');
                }
            },
        ];
    }

    /** @return array{nombre: string, descripcion: string|null, fecha: string|null, dia: int|null, mes: int|null, dias_anticipacion: int, proyecto_id: int|null, es_recurrente: bool} */
    public function datos(): array
    {
        $recurrente = $this->boolean('es_recurrente');

        return [
            'nombre' => $this->validated('nombre'),
            'descripcion' => $this->validated('descripcion'),
            'fecha' => $recurrente ? null : $this->validated('fecha'),
            'dia' => $recurrente ? $this->integer('dia') : null,
            'mes' => $recurrente ? $this->integer('mes') : null,
            'dias_anticipacion' => $this->integer('dias_anticipacion'),
            'proyecto_id' => $this->filled('proyecto_id') ? $this->integer('proyecto_id') : null,
            'es_recurrente' => $recurrente,
        ];
    }
}

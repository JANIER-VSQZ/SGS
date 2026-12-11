<?php

namespace App\Http\Requests\Solicitudes\Calendario;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\EstadoPublicacion;
use App\Enums\Solicitudes\TipoEventoCalendario;
use App\Services\Solicitudes\Calendario\ConsultaCalendario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** @phpstan-import-type FiltrosCalendario from ConsultaCalendario */
class ListarEventosCalendarioRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'inicio' => ['bail', 'required', 'date_format:Y-m-d'],
            'fin' => ['bail', 'required', 'date_format:Y-m-d', 'after:inicio'],
            'tipo' => ['nullable', Rule::enum(TipoEventoCalendario::class)],
            'proyecto_id' => ['nullable', 'integer', 'min:1'],
            'responsable_id' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', Rule::in([
                ...array_column(CodigoEstadoEjecucion::cases(), 'value'),
                EstadoPublicacion::PROGRAMADA->value,
                EstadoPublicacion::PUBLICADA->value,
                EstadoPublicacion::CANCELADA->value,
                'realizado',
            ])],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['inicio', 'fin'])) {
                return;
            }

            $zona = config()->string('app.timezone');
            $inicio = Date::parse($this->string('inicio')->toString(), $zona);
            $fin = Date::parse($this->string('fin')->toString(), $zona);

            if ($fin->gt($inicio->copy()->addDays(42))) {
                $validator->errors()->add('fin', 'El rango puede abarcar hasta 42 días.');
            }
        }];
    }

    /** @return FiltrosCalendario */
    public function filtros(): array
    {
        $validados = $this->safe();

        return [
            'inicio' => $validados->string('inicio')->toString(),
            'fin' => $validados->string('fin')->toString(),
            'tipo' => $validados->filled('tipo') ? $validados->string('tipo')->toString() : null,
            'proyecto_id' => $validados->filled('proyecto_id') ? $validados->integer('proyecto_id') : null,
            'responsable_id' => $validados->filled('responsable_id') ? $validados->integer('responsable_id') : null,
            'estado' => $validados->filled('estado') ? $validados->string('estado')->toString() : null,
        ];
    }
}

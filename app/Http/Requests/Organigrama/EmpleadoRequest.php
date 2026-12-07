<?php

namespace App\Http\Requests\Organigrama;

use App\Models\Organigrama\Empleado;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Rules\Organigrama\NombrePersonaValido;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

class EmpleadoRequest extends RegistroRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        foreach (['correos', 'telefonos'] as $campo) {
            $items = $this->input($campo);
            if (is_array($items)) {
                $this->merge([$campo => array_filter($items, function ($item) use ($campo): bool {
                    if (! is_array($item)) {
                        return true;
                    }
                    if ($campo === 'correos' && ($item['tipo'] ?? null) === 'personal') {
                        unset($item['tipo']);
                    }

                    return collect($item)->contains(fn ($value) => is_scalar($value) && filled($value));
                })]);
            }
        }

        $contactos = $this->input('contactos_emergencia');
        if (is_array($contactos)) {
            foreach ($contactos as $indice => $contacto) {
                if (! is_array($contacto)) {
                    continue;
                }

                if (is_array($contacto['telefonos'] ?? null)) {
                    $contacto['telefonos'] = array_filter($contacto['telefonos'], fn ($telefono) => ! is_array($telefono)
                        || array_filter($telefono, fn ($valor) => $valor !== null && $valor !== '') !== []);
                }

                if (array_filter($contacto, fn ($valor) => $valor !== null && $valor !== '' && $valor !== []) === []) {
                    unset($contactos[$indice]);
                } else {
                    $contactos[$indice] = $contacto;
                }
            }

            $this->merge(['contactos_emergencia' => $contactos]);
        }
    }

    /** @return array<string, list<string|NombrePersonaValido|Exists|Enum>> */
    public function rules(): array
    {
        $empleado = $this->route('empleado');
        $registrando = $this->isMethod('POST');
        $seleccion = $registrando ? 'required' : 'nullable';
        $lista = $registrando ? 'required' : 'sometimes';

        return [
            'nombres' => ['bail', 'required', 'string', 'min:2', 'max:100', new NombrePersonaValido],
            'apellidos' => ['bail', 'required', 'string', 'min:2', 'max:100', new NombrePersonaValido],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'after_or_equal:0001-01-01', 'before_or_equal:'.Empleado::fechaNacimientoMaxima()],
            'fecha_ingreso' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_nacimiento', 'before_or_equal:today'],
            'departamento_geografico_id' => ['bail', $registrando ? 'required' : 'required_with:municipio_residencia_id', 'nullable', 'integer', 'exists:departamentos_geograficos,id'],
            'municipio_residencia_id' => ['bail', $registrando ? 'required' : 'required_with:departamento_geografico_id', 'nullable', 'integer', 'exists:municipios,id'],
            'sede_id' => ['bail', $seleccion, 'integer', 'exists:sedes,id'],
            'tipo_vinculacion_id' => ['bail', $seleccion, 'integer', 'exists:tipos_vinculacion,id'],

            'proyectos_presentes' => ['sometimes', 'accepted'],
            'proyecto_ids' => ['sometimes', 'array', 'list'],
            'proyecto_ids.*' => ['bail', 'required', 'integer', 'min:1', 'distinct'],

            'correos_presentes' => ['sometimes', 'accepted'],
            'correos' => ['bail', $lista, 'array', 'max:10'],
            'correos.*' => ['array:correo,tipo,es_principal'],
            'correos.*.correo' => ['bail', 'required', 'string', 'email:rfc,spoof', 'max:254'],
            'correos.*.tipo' => ['required', 'in:personal,institucional'],
            'correos.*.es_principal' => ['sometimes', 'boolean'],

            'telefonos_presentes' => ['sometimes', 'accepted'],
            'telefonos' => ['bail', $lista, 'array', 'max:10'],
            'telefonos.*' => ['array:numero,es_principal'],
            'telefonos.*.numero' => ['bail', 'required', 'string', 'max:25', 'regex:/\A\+?[0-9() -]+\z/', 'regex:/[0-9]/'],
            'telefonos.*.es_principal' => ['sometimes', 'boolean'],

            'contactos_presentes' => ['sometimes', 'accepted'],
            'contactos_emergencia' => ['bail', $lista, 'array', 'max:2'],
            'contactos_emergencia.*' => ['array:id,parentesco_id,nombres,apellidos,departamento_geografico_id,municipio_residencia_id,telefonos,observaciones'],
            'contactos_emergencia.*.id' => ['bail', 'sometimes', 'integer', 'distinct', Rule::exists('contactos_emergencia', 'id')
                ->where('empleado_id', $empleado instanceof Empleado ? $empleado->getKey() : null)],
            'contactos_emergencia.*.parentesco_id' => ['required', 'integer', 'exists:parentescos,id'],
            'contactos_emergencia.*.nombres' => ['required', 'string', 'min:2', 'max:100', new NombrePersonaValido],
            'contactos_emergencia.*.apellidos' => ['required', 'string', 'min:2', 'max:100', new NombrePersonaValido],
            'contactos_emergencia.*.departamento_geografico_id' => ['nullable', 'integer', 'exists:departamentos_geograficos,id'],
            'contactos_emergencia.*.municipio_residencia_id' => ['required', 'integer', 'exists:municipios,id'],
            'contactos_emergencia.*.telefonos' => ['sometimes', 'array'],
            'contactos_emergencia.*.telefonos.*' => ['array:numero,es_principal'],
            'contactos_emergencia.*.telefonos.*.numero' => ['bail', 'required', 'string', 'max:25', 'regex:/\A\+?[0-9() -]+\z/', 'regex:/[0-9]/'],
            'contactos_emergencia.*.telefonos.*.es_principal' => ['sometimes', 'boolean'],
            'contactos_emergencia.*.observaciones' => ['nullable', 'string', 'max:10000'],

            'fotografia' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:min_width=1,min_height=1', 'max:2048'],
            'eliminar_fotografia' => ['sometimes', 'boolean'],
            'estado' => $this->reglasEstado(),
            'observaciones' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $this->validarResidencia($validator);
            $this->validarProyectos($validator);

            foreach (['correos', 'telefonos'] as $campo) {
                $principales = collect((array) $this->input($campo, []))
                    ->filter(fn ($dato) => is_array($dato) && filter_var($dato['es_principal'] ?? false, FILTER_VALIDATE_BOOLEAN))
                    ->count();
                if ($principales > 1) {
                    $validator->errors()->add($campo, __('validation.registro_principal', locale: 'es'));
                }
            }

            foreach ((array) $this->input('contactos_emergencia', []) as $indice => $contacto) {
                $this->validarResidencia($validator, "contactos_emergencia.{$indice}.");
                $numeros = [];
                $principales = 0;

                foreach ((array) ($contacto['telefonos'] ?? []) as $fila => $telefono) {
                    $numero = $telefono['numero'] ?? null;
                    $campo = "contactos_emergencia.{$indice}.telefonos.{$fila}";
                    if (is_string($numero) && $numero !== '') {
                        if (in_array($numero, $numeros, true)) {
                            $validator->errors()->add("{$campo}.numero", __('validation.telefono_contacto_duplicado', locale: 'es'));
                        }
                        $numeros[] = $numero;
                    }

                    if (in_array($telefono['es_principal'] ?? null, [true, 1, '1'], true) && ++$principales > 1) {
                        $validator->errors()->add("{$campo}.es_principal", __('validation.telefono_contacto_principal', locale: 'es'));
                    }
                }
            }
        }];
    }

    private function validarProyectos(Validator $validator): void
    {
        $proyectos = $this->input('proyecto_ids', []);

        if (! is_array($proyectos) || $proyectos === [] || $validator->errors()->hasAny(['proyecto_ids', 'proyecto_ids.*'])) {
            return;
        }

        $empleado = $this->route('empleado');
        $asignables = Proyecto::query()->asignablesA($empleado instanceof Empleado ? $empleado : null)
            ->whereKey($proyectos)->count();

        if ($asignables !== count($proyectos)) {
            $validator->errors()->add('proyecto_ids', 'Selecciona proyectos activos o que ya estén vinculados a este empleado.');
        }
    }

    private function validarResidencia(Validator $validator, string $prefijo = ''): void
    {
        $campoMunicipio = $prefijo.'municipio_residencia_id';
        $campoDepartamento = $prefijo.'departamento_geografico_id';
        $departamentoId = $this->input($campoDepartamento);
        $municipioId = $this->input($campoMunicipio);

        if (blank($departamentoId) || blank($municipioId)
            || $validator->errors()->has($campoDepartamento) || $validator->errors()->has($campoMunicipio)) {
            return;
        }

        if (! DB::table('municipios')->where('id', $municipioId)->where('departamento_id', $departamentoId)->exists()) {
            $validator->errors()->add($campoMunicipio, __('validation.municipio_departamento', locale: 'es'));
        }
    }

    public function messages(): array
    {
        return [
            'fecha_nacimiento.before_or_equal' => 'El empleado debe tener al menos '.Empleado::EDAD_MINIMA.' años cumplidos.',
        ];
    }
}

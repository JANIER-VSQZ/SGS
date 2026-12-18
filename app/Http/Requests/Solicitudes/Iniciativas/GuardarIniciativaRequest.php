<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\OrigenIniciativa;
use App\Http\Requests\Solicitudes\Trabajos\ReglasTrabajosIniciativa;
use App\Http\Requests\Solicitudes\Trabajos\ReglasVideoYGraficos;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Services\Solicitudes\Iniciativas\RequisitosAdjuntos;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use JsonException;

class GuardarIniciativaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('datos')) {
            return;
        }

        try {
            $datos = json_decode($this->string('datos')->toString(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $datos = null;
        }

        if (! is_array($datos) || array_is_list($datos)) {
            throw ValidationException::withMessages(['datos' => 'No se pudo leer el formulario. Intenta guardar de nuevo.']);
        }

        array_walk_recursive($datos, static function (mixed &$valor): void {
            if (is_string($valor)) {
                $valor = Str::trim($valor);
                $valor = $valor === '' ? null : $valor;
            }
        });

        $this->replace($datos);
    }

    public function authorize(): bool
    {
        $iniciativa = $this->iniciativa();
        if ($iniciativa !== null) {
            return Gate::allows('update', $iniciativa);
        }

        return Gate::allows('create', IniciativaComunicacional::class)
            && ($this->input('origen') !== OrigenIniciativa::PLANIFICACION->value
                || Gate::allows('planificar', IniciativaComunicacional::class));
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $iniciativa = $this->iniciativa();
        $permiteReemplazos = $this->permiteReemplazos();
        $reglasTrabajos = new ReglasTrabajosIniciativa(new ReglasVideoYGraficos($this));

        return [
            ...$this->reglasGenerales($iniciativa),
            ...$this->reglasPlanificacion($iniciativa),
            'trabajos' => ['required', 'array', 'list', 'min:1', 'max:'.ReglasTrabajosIniciativa::MAX_TRABAJOS],
            ...ReglasAdjuntosIniciativa::para('', $iniciativa === null, $permiteReemplazos),
            ...$reglasTrabajos->para($this->input('trabajos', []), $iniciativa, $permiteReemplazos),
        ];
    }

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->iniciativa() === null) {
                    app(RequisitosAdjuntos::class)->validar($validator, $validator->validated(), null);
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'missing' => 'Este campo no se admite en esta operación.',
            'string' => 'Ingresa un texto válido.',
            'array' => 'La información enviada tiene un formato inválido.',
            'list' => 'Envía los elementos en una lista.',
            'uuid' => 'Vuelve a abrir el formulario para generar un envío válido.',
            'integer' => 'Ingresa un número entero válido.',
            'boolean' => 'Selecciona una opción válida.',
            'enum' => 'Selecciona una opción válida.',
            'numeric' => 'Ingresa un número válido.',
            'decimal' => 'Ingresa una medida con hasta dos decimales.',
            'exists' => 'Selecciona un registro disponible.',
            'distinct' => 'Este registro está repetido.',
            'min' => 'El valor mínimo permitido es :min.',
            'min.array' => 'Agrega al menos :min elemento(s).',
            'max' => 'El valor supera el límite de :max.',
            'max.file' => 'El archivo supera el límite de :max KB.',
            'size.array' => 'La selección tiene una cantidad de elementos inválida.',
            'date_format' => 'Ingresa una fecha y hora válidas.',
            'after_or_equal' => 'La fecha debe ser igual o posterior a la fecha de inicio.',
            'fecha_inicio.after_or_equal' => 'El año de inicio debe estar entre 1000 y 9999.',
            'fecha_finalizacion.after_or_equal' => 'La finalización debe ser igual o posterior al inicio de la iniciativa.',
            'required_with' => 'Indica también la fecha y hora de inicio.',
            'required_if' => 'Completa este campo para el destino seleccionado.',
            'required_without' => 'Selecciona un archivo o ingresa un enlace.',
            'prohibits' => 'Selecciona un archivo o un enlace por adjunto.',
            'prohibited' => 'Este campo no corresponde a la modalidad seleccionada.',
            'prohibited_unless' => 'Selecciona el destino correspondiente para completar este campo.',
            'url' => 'Ingresa un enlace válido que comience con http:// o https://.',
            'file' => 'Selecciona un archivo válido.',
            'uploaded' => 'No se pudo cargar el archivo. Comprueba su tamaño e inténtalo de nuevo.',
            'mimes' => 'El contenido del archivo no corresponde a un formato permitido.',
            'extensions' => 'La extensión del archivo no está permitida.',
            'trabajos.required' => 'Agrega al menos un trabajo comunicacional.',
            'trabajos.*.fecha_inicio_solicitada.after_or_equal' => 'El trabajo debe comenzar en la fecha de inicio de la iniciativa o después.',
            'trabajos.*.fecha_inicio_solicitada.before_or_equal' => 'El trabajo debe comenzar en la fecha de finalización de la iniciativa o antes.',
            'trabajos.*.fecha_entrega_solicitada.after_or_equal' => 'La entrega debe ser igual o posterior al inicio de la iniciativa.',
            'trabajos.*.fecha_entrega_solicitada.before_or_equal' => 'La entrega debe ser igual o anterior a la finalización de la iniciativa.',
            'trabajos.*.graficos.*.dimensiones_id.prohibits' => 'Selecciona dimensiones del catálogo o ingresa medidas personalizadas.',
            'trabajos.*.graficos.*.*.required_with' => 'Completa el ancho, el alto y la unidad de medida.',
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasGenerales(?IniciativaComunicacional $iniciativa): array
    {
        $creando = $iniciativa === null;

        return [
            'origen' => $creando ? ['required', Rule::enum(OrigenIniciativa::class)] : ['missing'],
            'envio' => $creando ? ['required', 'uuid'] : ['missing'],
            'version' => $creando ? ['missing'] : ['required', 'integer', 'min:0'],
            'nombre_actividad' => ['required', 'string', 'max:255'],
            'fecha_inicio' => ['bail', ...ReglasCamposIniciativa::fecha(true), 'after_or_equal:1000-01-01T00:00'],
            'fecha_finalizacion' => ['bail', ...ReglasCamposIniciativa::fecha(true), 'after_or_equal:fecha_inicio'],
            'objetivo_comunicacional' => ['required', 'string', 'max:10000'],
            'proyecto_id' => ['nullable', 'integer', ReglasCamposIniciativa::activo('proyectos', $iniciativa?->proyecto_id)],
            'descripcion' => ReglasCamposIniciativa::texto(),
            'publico_objetivo' => ReglasCamposIniciativa::texto(),
            'mensaje_principal' => ReglasCamposIniciativa::texto(),
            'observaciones' => ReglasCamposIniciativa::texto(),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasPlanificacion(?IniciativaComunicacional $iniciativa): array
    {
        $esPlanificacion = $iniciativa?->esPlanificacion()
            ?? ($this->input('origen') === OrigenIniciativa::PLANIFICACION->value);

        if (! $esPlanificacion) {
            return ['planificacion' => ['missing']];
        }

        return [
            'planificacion' => ['sometimes', 'array:efemerides_id,fecha_ocurrencia'],
            'planificacion.efemerides_id' => ['nullable', 'integer', ReglasCamposIniciativa::activo('efemerides', $iniciativa?->planificacion?->efemerides_id)],
            'planificacion.fecha_ocurrencia' => ReglasCamposIniciativa::fecha(),
        ];
    }

    protected function permiteReemplazos(): bool
    {
        return false;
    }

    private function iniciativa(): ?IniciativaComunicacional
    {
        $iniciativa = $this->route('iniciativa');

        return $iniciativa instanceof IniciativaComunicacional ? $iniciativa : null;
    }
}

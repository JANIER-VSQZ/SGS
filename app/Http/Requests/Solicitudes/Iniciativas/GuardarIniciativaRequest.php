<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Enums\Solicitudes\OrientacionVideo;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Enums\Solicitudes\TipoProduccionVideo;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Services\Solicitudes\Iniciativas\RequisitosAdjuntos;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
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
        if ($this->iniciativa() !== null) {
            return Gate::allows('update', $this->iniciativa());
        }

        return Gate::allows('create', IniciativaComunicacional::class)
            && ($this->input('origen') !== OrigenIniciativa::PLANIFICACION->value
                || Gate::allows('planificar', IniciativaComunicacional::class));
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $iniciativa = $this->iniciativa();
        $creando = $iniciativa === null;
        $planificacion = $creando
            ? $this->input('origen') === OrigenIniciativa::PLANIFICACION->value
            : $iniciativa->esPlanificacion();

        $reglas = [
            'origen' => $creando ? ['required', Rule::enum(OrigenIniciativa::class)] : ['missing'],
            'envio' => $creando ? ['required', 'uuid'] : ['missing'],
            'version' => $creando ? ['missing'] : ['required', 'integer', 'min:0'],
            'nombre_actividad' => ['required', 'string', 'max:255'],
            'objetivo_comunicacional' => ['required', 'string', 'max:10000'],
            'proyecto_id' => ['nullable', 'integer', $this->activo('proyectos', $iniciativa?->proyecto_id)],
            'descripcion' => $this->texto(),
            'publico_objetivo' => $this->texto(),
            'mensaje_principal' => $this->texto(),
            'observaciones' => $this->texto(),
            'planificacion' => $planificacion ? ['sometimes', 'array:efemerides_id,fecha_ocurrencia'] : ['missing'],
            'trabajos' => ['required', 'array', 'list', 'min:1', 'max:20'],
            ...$this->reglasAdjuntos('', $creando),
        ];

        if ($planificacion) {
            $reglas['planificacion.efemerides_id'] = ['nullable', 'integer', $this->activo('efemerides', $iniciativa?->planificacion?->efemerides_id)];
            $reglas['planificacion.fecha_ocurrencia'] = $this->fecha();
        }

        $trabajos = $this->input('trabajos', []);
        if (! is_array($trabajos) || ! array_is_list($trabajos) || count($trabajos) > 20) {
            return $reglas;
        }

        $idsServicios = collect($trabajos)->pluck('tipo_servicio_id')
            ->filter(fn ($id): bool => is_int($id) || (is_string($id) && ctype_digit($id)))->unique();
        $servicios = TipoServicio::query()->whereKey($idsServicios->all())->get()->keyBy('id');
        $existentes = $iniciativa?->loadMissing(['trabajos.detalleCobertura.tiposCobertura', 'trabajos.detallesGraficos'])
            ->trabajos->keyBy('id');

        foreach ($trabajos as $indice => $datos) {
            $campo = "trabajos.$indice";
            $actual = is_array($datos) && is_scalar($datos['id'] ?? null) ? $existentes?->get((int) $datos['id']) : null;
            $reglas += [
                $campo => ['required', 'array:id,tipo_servicio_id,prioridad_id,titulo,fecha_entrega_solicitada,indicaciones_adicionales,cobertura,video,graficos,archivos,archivos_eliminados'],
                "$campo.id" => $creando ? ['missing'] : ['sometimes', 'required', 'integer', 'min:1', 'distinct'],
                "$campo.tipo_servicio_id" => ['required', 'integer', $this->activo('tipos_servicio', $actual?->tipo_servicio_id)],
                "$campo.prioridad_id" => ['required', 'integer', $this->activo('prioridades', $actual?->prioridad_id)],
                "$campo.titulo" => ['required', 'string', 'max:255'],
                "$campo.fecha_entrega_solicitada" => $this->fecha(true),
                "$campo.indicaciones_adicionales" => $this->texto(),
                ...$this->reglasAdjuntos("$campo.", $creando || $actual === null),
            ];
            $idServicio = is_array($datos) && is_scalar($datos['tipo_servicio_id'] ?? null) ? (int) $datos['tipo_servicio_id'] : 0;
            $codigo = $servicios->get($idServicio)?->codigo;
            $reglas += match ($codigo) {
                CodigoTipoServicio::COBERTURA => $this->reglasCobertura(
                    $campo,
                    $actual?->detalleCobertura?->modalidad_id,
                    array_values($actual?->detalleCobertura?->tiposCobertura->map(fn (TipoCobertura $tipo): int => $tipo->id)->all() ?? []),
                    $creando,
                ),
                CodigoTipoServicio::VIDEO => $this->reglasVideo($campo),
                CodigoTipoServicio::PRODUCTO_GRAFICO => $this->reglasGraficos($campo, $datos['graficos'] ?? [], $actual?->detallesGraficos->keyBy('id')->all() ?? [], $creando),
                default => [],
            };
            foreach (['cobertura', 'video', 'graficos'] as $detalle) {
                $reglas["$campo.$detalle"] ??= ['missing'];
            }
        }

        return $reglas;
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
            'exists' => 'Selecciona un registro disponible.',
            'distinct' => 'Este registro está repetido.',
            'min' => 'El valor mínimo permitido es :min.',
            'min.array' => 'Agrega al menos :min elemento(s).',
            'max' => 'El valor supera el límite de :max.',
            'max.file' => 'El archivo supera el límite de :max KB.',
            'size.array' => 'La selección tiene una cantidad de elementos inválida.',
            'date_format' => 'Ingresa una fecha y hora válidas.',
            'after_or_equal' => 'La fecha debe ser igual o posterior a la fecha de inicio.',
            'required_with' => 'Indica también la fecha y hora de inicio.',
            'required_without' => 'Selecciona un archivo o ingresa un enlace.',
            'prohibits' => 'Selecciona un archivo o un enlace por adjunto.',
            'url' => 'Ingresa un enlace válido que comience con http:// o https://.',
            'file' => 'Selecciona un archivo válido.',
            'uploaded' => 'No se pudo cargar el archivo. Comprueba su tamaño e inténtalo de nuevo.',
            'mimes' => 'El contenido del archivo no corresponde a un formato permitido.',
            'extensions' => 'La extensión del archivo no está permitida.',
            'trabajos.required' => 'Agrega al menos un trabajo comunicacional.',
        ];
    }

    private function iniciativa(): ?IniciativaComunicacional
    {
        $iniciativa = $this->route('iniciativa');

        return $iniciativa instanceof IniciativaComunicacional ? $iniciativa : null;
    }

    /** @param int|list<int>|null $actual */
    private function activo(string $tabla, int|array|null $actual = null): Exists
    {
        return Rule::exists($tabla, 'id')->where(
            fn ($query) => $query->where(fn ($catalogo) => $catalogo->where('activo', true)->orWhereIn('id', (array) $actual))
        );
    }

    /** @return list<string> */
    private function texto(int $maximo = 10000): array
    {
        return ['nullable', 'string', "max:$maximo"];
    }

    /** @return list<string> */
    private function fecha(bool $obligatoria = false): array
    {
        return [$obligatoria ? 'required' : 'nullable', 'date_format:Y-m-d\TH:i'];
    }

    /** @return array<string, list<mixed>> */
    private function reglasAdjuntos(string $prefijo, bool $creando): array
    {
        $campo = $prefijo.'archivos';
        $extensiones = implode(',', config('iniciativas.adjuntos.extensiones'));

        return [
            $campo => ['sometimes', 'array', 'list', 'max:'.config('iniciativas.adjuntos.max_archivos')],
            "$campo.*" => ['required', 'array:uso_archivo_id,archivo,url_externa'],
            "$campo.*.uso_archivo_id" => ['required', 'integer', $this->activo('usos_archivos')],
            "$campo.*.archivo" => ['nullable', "required_without:$campo.*.url_externa", "prohibits:$campo.*.url_externa", 'file', "mimes:$extensiones", "extensions:$extensiones", 'max:'.config('iniciativas.adjuntos.max_archivo_kb')],
            "$campo.*.url_externa" => ['nullable', "required_without:$campo.*.archivo", 'string', 'url:http,https', 'max:2048'],
            $prefijo.'archivos_eliminados' => $creando ? ['missing'] : ['sometimes', 'array', 'list'],
            $prefijo.'archivos_eliminados.*' => ['integer', 'min:1'],
        ];
    }

    /** @param list<int> $tiposActuales
     * @return array<string, list<mixed>>
     */
    private function reglasCobertura(string $campo, ?int $modalidad, array $tiposActuales, bool $creando): array
    {
        $c = "$campo.cobertura";
        $momento = "$c.momentos_clave.*";
        $voceria = "$c.vocerias.*";
        $testimonio = "$c.personas_testimonios.*";
        $id = $creando ? ['missing'] : ['sometimes', 'required', 'integer', 'min:1'];

        return [
            $c => ['required', 'array:fecha_inicio_evento,fecha_fin_actividad,municipio_id,modalidad_id,publico_participante,historias_relevantes,fecha_limite_cobertura,requiere_transporte,requiere_hospedaje,requerimientos_especiales,lugar_evento,direccion,enlace_ubicacion,enlace_reunion_virtual,tipos_cobertura,momentos_clave,vocerias,personas_testimonios'],
            "$c.fecha_inicio_evento" => $this->fecha(true),
            "$c.fecha_fin_actividad" => [...$this->fecha(), "after_or_equal:$c.fecha_inicio_evento"],
            "$c.fecha_limite_cobertura" => $this->fecha(),
            "$c.municipio_id" => ['nullable', 'integer', Rule::exists('municipios', 'id')],
            "$c.modalidad_id" => ['required', 'integer', $this->activo('modalidades_cobertura', $modalidad)],
            "$c.publico_participante" => ['required', 'integer', 'min:0', 'max:4294967295'],
            "$c.historias_relevantes" => $this->texto(),
            "$c.requiere_transporte" => ['sometimes', 'boolean'],
            "$c.requiere_hospedaje" => ['sometimes', 'boolean'],
            "$c.requerimientos_especiales" => $this->texto(),
            "$c.lugar_evento" => $this->texto(255),
            "$c.direccion" => $this->texto(),
            "$c.enlace_ubicacion" => ['nullable', 'url:http,https', 'max:2048'],
            "$c.enlace_reunion_virtual" => ['nullable', 'url:http,https', 'max:2048'],
            "$c.tipos_cobertura" => ['sometimes', 'array', 'list', 'max:50'],
            "$c.tipos_cobertura.*" => ['required', 'integer', $this->activo('tipos_cobertura', $tiposActuales)],
            "$c.momentos_clave" => ['sometimes', 'array', 'list', 'max:20'],
            $momento => ['required', 'array:id,nombre,descripcion,fecha_inicio,fecha_fin'],
            "$momento.id" => $id,
            "$momento.nombre" => ['required', 'string', 'max:150'],
            "$momento.descripcion" => $this->texto(),
            "$momento.fecha_inicio" => [...$this->fecha(), "required_with:$momento.fecha_fin"],
            "$momento.fecha_fin" => [...$this->fecha(), "after_or_equal:$momento.fecha_inicio"],
            "$c.vocerias" => ['sometimes', 'array', 'list', 'max:20'],
            $voceria => ['required', 'array:id,nombre,cargo,disponibilidad'],
            "$voceria.id" => $id,
            "$voceria.nombre" => ['required', 'string', 'max:150'],
            "$voceria.cargo" => ['required', 'string', 'max:150'],
            "$voceria.disponibilidad" => ['required', 'string', 'max:150'],
            "$c.personas_testimonios" => ['sometimes', 'array', 'list', 'max:20'],
            $testimonio => ['required', 'array:id,nombre,rol,organizacion,dato_contacto,responsable_enlace'],
            "$testimonio.id" => $id,
            "$testimonio.nombre" => ['required', 'string', 'max:150'],
            "$testimonio.rol" => $this->texto(100),
            "$testimonio.organizacion" => ['required', 'string', 'max:150'],
            "$testimonio.dato_contacto" => $this->texto(255),
            "$testimonio.responsable_enlace" => $this->texto(150),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasVideo(string $campo): array
    {
        $v = "$campo.video";

        return [
            $v => ['required', 'array:tipo_produccion,duracion_estimada_segundos,formato_video,orientacion,requiere_grabacion,requiere_subtitulos,requiere_locucion,resolucion,relacion_aspecto'],
            "$v.tipo_produccion" => ['required', Rule::enum(TipoProduccionVideo::class)],
            "$v.duracion_estimada_segundos" => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            "$v.formato_video" => $this->texto(50),
            "$v.orientacion" => ['nullable', Rule::enum(OrientacionVideo::class)],
            "$v.requiere_grabacion" => ['sometimes', 'boolean'],
            "$v.requiere_subtitulos" => ['sometimes', 'boolean'],
            "$v.requiere_locucion" => ['sometimes', 'boolean'],
            "$v.resolucion" => $this->texto(30),
            "$v.relacion_aspecto" => $this->texto(20),
        ];
    }

    /** @param array<int, DetalleProductoGrafico> $actuales
     * @return array<string, list<mixed>>
     */
    private function reglasGraficos(string $campo, mixed $productos, array $actuales, bool $creando): array
    {
        $g = "$campo.graficos";
        $reglas = [
            $g => ['required', 'array', 'list', 'min:1', 'max:20'],
            "$g.*" => ['required', 'array:id,cantidad_piezas,dimensiones_id,tipo_producto_id,contenido_textual,descripcion,indicaciones_diseno'],
            "$g.*.id" => $creando ? ['missing'] : ['sometimes', 'required', 'integer', 'min:1'],
            "$g.*.cantidad_piezas" => ['required', 'integer', 'min:1', 'max:4294967295'],
            "$g.*.contenido_textual" => $this->texto(),
            "$g.*.descripcion" => $this->texto(),
            "$g.*.indicaciones_diseno" => $this->texto(),
        ];

        if (is_array($productos) && array_is_list($productos) && count($productos) <= 20) {
            foreach ($productos as $indice => $producto) {
                $actual = is_array($producto) && is_scalar($producto['id'] ?? null) ? ($actuales[(int) $producto['id']] ?? null) : null;
                $reglas["$g.$indice.dimensiones_id"] = ['required', 'integer', $this->activo('dimensiones_productos', $actual?->dimensiones_id)];
                $reglas["$g.$indice.tipo_producto_id"] = ['nullable', 'integer', $this->activo('tipos_producto', $actual?->tipo_producto_id)];
            }
        }

        return $reglas;
    }
}

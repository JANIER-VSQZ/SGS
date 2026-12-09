<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Enums\Solicitudes\OrientacionVideo;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Enums\Solicitudes\TipoProduccionVideo;
use App\Enums\Solicitudes\UnidadMedida;
use App\Models\Solicitudes\Catalogos\ModalidadCobertura;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Models\Solicitudes\Trabajos\DetalleVideo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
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
    private const int MAX_TRABAJOS = 20;

    private const int MAX_PRODUCTOS_GRAFICOS = 20;

    private const array CAMPOS_PUBLICACION = [
        'requiere_publicacion', 'plataforma_publicacion_id', 'plataformas_publicacion_ids', 'fecha_publicacion_programada',
    ];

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

        return [
            ...$this->reglasGenerales($iniciativa),
            ...$this->reglasPlanificacion($iniciativa),
            'trabajos' => ['required', 'array', 'list', 'min:1', 'max:'.self::MAX_TRABAJOS],
            ...$this->reglasAdjuntos('', $iniciativa === null),
            ...$this->reglasTrabajos($iniciativa),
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
            'objetivo_comunicacional' => ['required', 'string', 'max:10000'],
            'proyecto_id' => ['nullable', 'integer', $this->activo('proyectos', $iniciativa?->proyecto_id)],
            'descripcion' => $this->texto(),
            'publico_objetivo' => $this->texto(),
            'mensaje_principal' => $this->texto(),
            'observaciones' => $this->texto(),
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
            'planificacion.efemerides_id' => ['nullable', 'integer', $this->activo('efemerides', $iniciativa?->planificacion?->efemerides_id)],
            'planificacion.fecha_ocurrencia' => $this->fecha(),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasTrabajos(?IniciativaComunicacional $iniciativa): array
    {
        $trabajos = $this->input('trabajos', []);
        if (! is_array($trabajos) || ! array_is_list($trabajos) || count($trabajos) > self::MAX_TRABAJOS) {
            return [];
        }

        $servicios = TipoServicio::query()->whereKey($this->identificadoresCatalogo($trabajos, 'tipo_servicio_id'))->get()->keyBy('id');
        $modalidades = ModalidadCobertura::query()->whereKey($this->identificadoresCatalogo($trabajos, 'cobertura.modalidad_id'))->get()->keyBy('id');
        $existentes = $iniciativa?->loadMissing([
            'trabajos.detalleCobertura.tiposCobertura',
            'trabajos.detalleVideo.plataformasPublicacion',
            'trabajos.detallesGraficos.plataformasPublicacion',
        ])
            ->trabajos->keyBy('id');

        $creando = $iniciativa === null;
        $reglas = [];
        foreach ($trabajos as $indice => $fila) {
            $campo = "trabajos.$indice";
            $datos = is_array($fila) ? $fila : [];
            $actual = is_scalar($datos['id'] ?? null) ? $existentes?->get((int) $datos['id']) : null;
            $codigo = is_scalar($datos['tipo_servicio_id'] ?? null) ? $servicios->get((int) $datos['tipo_servicio_id'])?->codigo : null;
            $modalidadId = data_get($datos, 'cobertura.modalidad_id');
            $modalidad = is_scalar($modalidadId) ? $modalidades->get((int) $modalidadId) : null;

            $reglas += $this->reglasTrabajo($campo, $actual, $creando)
                + $this->reglasDetalleTrabajo($campo, $datos['graficos'] ?? [], $actual, $codigo, $modalidad, $creando);
        }

        return $reglas;
    }

    /**
     * @param  list<mixed>  $trabajos
     * @return list<int>
     */
    private function identificadoresCatalogo(array $trabajos, string $campo): array
    {
        return array_values(collect($trabajos)->pluck($campo)
            ->filter(fn ($id): bool => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn ($id): int => (int) $id)->unique()->all());
    }

    /** @return array<string, list<mixed>> */
    private function reglasTrabajo(string $campo, ?TrabajoComunicacional $actual, bool $creando): array
    {
        return [
            $campo => ['required', Rule::array([
                'id', 'tipo_servicio_id', 'prioridad_id', 'titulo', 'fecha_entrega_solicitada',
                'indicaciones_adicionales', 'cobertura', 'video', 'graficos', 'archivos', 'archivos_eliminados',
            ])],
            "$campo.id" => $creando ? ['missing'] : ['sometimes', 'required', 'integer', 'min:1', 'distinct'],
            "$campo.tipo_servicio_id" => ['required', 'integer', $this->activo('tipos_servicio', $actual?->tipo_servicio_id)],
            "$campo.prioridad_id" => ['required', 'integer', $this->activo('prioridades', $actual?->prioridad_id)],
            "$campo.titulo" => ['required', 'string', 'max:255'],
            "$campo.fecha_entrega_solicitada" => $this->fecha(true),
            "$campo.indicaciones_adicionales" => $this->texto(),
            ...$this->reglasAdjuntos("$campo.", $creando || $actual === null),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasDetalleTrabajo(
        string $campo,
        mixed $productos,
        ?TrabajoComunicacional $actual,
        ?CodigoTipoServicio $codigo,
        ?ModalidadCobertura $modalidad,
        bool $creando,
    ): array {
        $reglas = match ($codigo) {
            CodigoTipoServicio::COBERTURA => $this->reglasCobertura("$campo.cobertura", $actual?->detalleCobertura, $modalidad, $creando),
            CodigoTipoServicio::VIDEO => $this->reglasVideo("$campo.video", $actual?->detalleVideo),
            CodigoTipoServicio::PRODUCTO_GRAFICO => $this->reglasGraficos("$campo.graficos", $productos, $actual?->detallesGraficos->keyBy('id')->all() ?? [], $creando),
            default => [],
        };

        return $reglas + [
            "$campo.cobertura" => ['missing'],
            "$campo.video" => ['missing'],
            "$campo.graficos" => ['missing'],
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
            "$campo.*" => ['required', Rule::array([
                'uso_archivo_id', 'archivo', 'url_externa',
                ...($this->permiteReemplazos() && ! $creando ? ['reemplaza_id'] : []),
            ])],
            ...($this->permiteReemplazos() && ! $creando ? ["$campo.*.reemplaza_id" => ['sometimes', 'required', 'integer', 'min:1']] : []),
            "$campo.*.uso_archivo_id" => ['required', 'integer', $this->activo('usos_archivos')],
            "$campo.*.archivo" => [
                'nullable', "required_without:$campo.*.url_externa", "prohibits:$campo.*.url_externa",
                'file', "mimes:$extensiones", "extensions:$extensiones", 'max:'.config('iniciativas.adjuntos.max_archivo_kb'),
            ],
            "$campo.*.url_externa" => ['nullable', "required_without:$campo.*.archivo", 'string', 'url:http,https', 'max:2048'],
            $prefijo.'archivos_eliminados' => $creando ? ['missing'] : ['sometimes', 'array', 'list'],
            $prefijo.'archivos_eliminados.*' => ['integer', 'min:1'],
        ];
    }

    protected function permiteReemplazos(): bool
    {
        return false;
    }

    /** @return array<string, list<mixed>> */
    private function reglasCobertura(string $campo, ?DetalleCobertura $actual, ?ModalidadCobertura $modalidad, bool $creando): array
    {
        $tiposActuales = array_values($actual?->tiposCobertura->map(fn (TipoCobertura $tipo): int => $tipo->id)->all() ?? []);

        return [
            $campo => ['required', Rule::array([
                'fecha_inicio_evento', 'fecha_fin_actividad', 'municipio_id', 'modalidad_id', 'publico_participante',
                'entidades_participantes', 'fecha_limite_cobertura', 'requiere_transporte', 'requiere_hospedaje',
                'requerimientos_especiales', 'lugar_evento', 'direccion', 'enlace_ubicacion', 'enlace_reunion_virtual',
                'tipos_cobertura', 'momentos_clave', 'vocerias', 'personas_testimonios',
            ])],
            "$campo.fecha_inicio_evento" => $this->fecha(true),
            "$campo.fecha_fin_actividad" => [...$this->fecha(), "after_or_equal:$campo.fecha_inicio_evento"],
            "$campo.fecha_limite_cobertura" => $this->fecha(),
            "$campo.modalidad_id" => ['required', 'integer', $this->activo('modalidades_cobertura', $actual?->modalidad_id)],
            "$campo.publico_participante" => ['required', 'integer', 'min:0', 'max:4294967295'],
            "$campo.entidades_participantes" => $this->texto(),
            "$campo.requiere_transporte" => ['sometimes', 'boolean'],
            "$campo.requiere_hospedaje" => ['sometimes', 'boolean'],
            "$campo.requerimientos_especiales" => $this->texto(),
            "$campo.tipos_cobertura" => ['sometimes', 'array', 'list', 'max:50'],
            "$campo.tipos_cobertura.*" => ['required', 'integer', $this->activo('tipos_cobertura', $tiposActuales)],
            ...$this->reglasUbicacionCobertura($campo, $modalidad),
            ...$this->reglasMomentosClave("$campo.momentos_clave", $creando),
            ...$this->reglasVocerias("$campo.vocerias", $creando),
            ...$this->reglasTestimonios("$campo.personas_testimonios", $creando),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasUbicacionCobertura(string $campo, ?ModalidadCobertura $modalidad): array
    {
        $sinSede = Rule::prohibitedIf($modalidad?->permiteSede() === false);
        $sinReunionVirtual = Rule::prohibitedIf($modalidad?->permiteReunionVirtual() === false);

        return [
            "$campo.municipio_id" => [$sinSede, 'nullable', 'integer', Rule::exists('municipios', 'id')],
            "$campo.lugar_evento" => [$sinSede, ...$this->texto(255)],
            "$campo.direccion" => [$sinSede, ...$this->texto()],
            "$campo.enlace_ubicacion" => [$sinSede, 'nullable', 'url:http,https', 'max:2048'],
            "$campo.enlace_reunion_virtual" => [$sinReunionVirtual, 'nullable', 'url:http,https', 'max:2048'],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasMomentosClave(string $campo, bool $creando): array
    {
        $momento = "$campo.*";

        return [
            $campo => ['sometimes', 'array', 'list', 'max:20'],
            $momento => ['required', 'array:id,nombre,descripcion,fecha_inicio,fecha_fin'],
            "$momento.id" => $this->reglasIdDetalle($creando),
            "$momento.nombre" => ['required', 'string', 'max:150'],
            "$momento.descripcion" => $this->texto(),
            "$momento.fecha_inicio" => [...$this->fecha(), "required_with:$momento.fecha_fin"],
            "$momento.fecha_fin" => [...$this->fecha(), "after_or_equal:$momento.fecha_inicio"],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasVocerias(string $campo, bool $creando): array
    {
        $voceria = "$campo.*";

        return [
            $campo => ['sometimes', 'array', 'list', 'max:20'],
            $voceria => ['required', 'array:id,nombre,cargo,disponibilidad'],
            "$voceria.id" => $this->reglasIdDetalle($creando),
            "$voceria.nombre" => ['required', 'string', 'max:150'],
            "$voceria.cargo" => ['required', 'string', 'max:150'],
            "$voceria.disponibilidad" => ['required', 'string', 'max:150'],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasTestimonios(string $campo, bool $creando): array
    {
        $testimonio = "$campo.*";

        return [
            $campo => ['sometimes', 'array', 'list', 'max:20'],
            $testimonio => ['required', 'array:id,nombre,rol,organizacion,dato_contacto,responsable_enlace'],
            "$testimonio.id" => $this->reglasIdDetalle($creando),
            "$testimonio.nombre" => ['required', 'string', 'max:150'],
            "$testimonio.rol" => $this->texto(100),
            "$testimonio.organizacion" => ['required', 'string', 'max:150'],
            "$testimonio.dato_contacto" => $this->texto(255),
            "$testimonio.responsable_enlace" => $this->texto(150),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasVideo(string $campo, ?DetalleVideo $actual): array
    {
        return [
            $campo => ['required', Rule::array([
                'tipo_produccion', 'duracion_estimada_segundos', 'formato_video', 'orientacion',
                'requiere_grabacion', 'requiere_subtitulos', 'requiere_locucion', 'resolucion', 'relacion_aspecto',
                ...self::CAMPOS_PUBLICACION,
            ])],
            "$campo.tipo_produccion" => ['required', Rule::enum(TipoProduccionVideo::class)],
            "$campo.duracion_estimada_segundos" => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            "$campo.formato_video" => $this->texto(50),
            "$campo.orientacion" => ['nullable', Rule::enum(OrientacionVideo::class)],
            "$campo.requiere_grabacion" => ['sometimes', 'boolean'],
            "$campo.requiere_subtitulos" => ['sometimes', 'boolean'],
            "$campo.requiere_locucion" => ['sometimes', 'boolean'],
            "$campo.resolucion" => $this->texto(30),
            "$campo.relacion_aspecto" => $this->texto(20),
            ...$this->reglasPublicacion($campo),
            ...$this->reglasPlataformasPublicacion($campo, $actual),
        ];
    }

    /**
     * @param  array<int, DetalleProductoGrafico>  $actuales
     * @return array<string, list<mixed>>
     */
    private function reglasGraficos(string $campo, mixed $productos, array $actuales, bool $creando): array
    {
        $producto = "$campo.*";

        return [
            $campo => ['required', 'array', 'list', 'min:1', 'max:'.self::MAX_PRODUCTOS_GRAFICOS],
            $producto => ['required', Rule::array([
                'id', 'cantidad_piezas', 'dimensiones_id', 'ancho_personalizado', 'alto_personalizado',
                'unidad_medida_personalizada', 'tipo_producto_id', 'contenido_textual', 'descripcion', 'indicaciones_diseno',
                ...self::CAMPOS_PUBLICACION, 'requiere_impresion', 'cantidad_impresiones_solicitadas',
            ])],
            "$producto.id" => $this->reglasIdDetalle($creando),
            "$producto.cantidad_piezas" => ['required', 'integer', 'min:1', 'max:4294967295'],
            "$producto.contenido_textual" => $this->texto(),
            "$producto.descripcion" => $this->texto(),
            "$producto.indicaciones_diseno" => $this->texto(),
            ...$this->reglasPublicacion($producto),
            "$producto.requiere_impresion" => ['sometimes', 'boolean'],
            "$producto.cantidad_impresiones_solicitadas" => [
                "prohibited_unless:$producto.requiere_impresion,true,1",
                'nullable', 'integer', 'min:1', 'max:4294967295',
            ],
            ...$this->reglasMedidasPersonalizadas($producto),
            ...$this->reglasCatalogosGraficos($campo, $productos, $actuales),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasMedidasPersonalizadas(string $producto): array
    {
        $ancho = "$producto.ancho_personalizado";
        $alto = "$producto.alto_personalizado";
        $unidad = "$producto.unidad_medida_personalizada";
        $medida = ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'];

        return [
            $ancho => ["required_with:$alto,$unidad", ...$medida],
            $alto => ["required_with:$ancho,$unidad", ...$medida],
            $unidad => ["required_with:$ancho,$alto", 'nullable', Rule::enum(UnidadMedida::class)],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasPublicacion(string $campo): array
    {
        return [
            "$campo.requiere_publicacion" => ['sometimes', 'boolean'],
            "$campo.fecha_publicacion_programada" => [
                "required_if:$campo.requiere_publicacion,true,1", "prohibited_unless:$campo.requiere_publicacion,true,1",
                ...$this->fecha(),
            ],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function reglasPlataformasPublicacion(string $campo, DetalleVideo|DetalleProductoGrafico|null $actual): array
    {
        $singular = "$campo.plataforma_publicacion_id";
        $lista = "$campo.plataformas_publicacion_ids";
        $plataformasActuales = array_values($actual?->plataformasPublicacion->modelKeys() ?? []);
        $catalogo = $this->activo('plataformas', array_map('intval', $plataformasActuales));
        $condiciones = [
            'bail', "required_if:$campo.requiere_publicacion,true,1", "prohibited_unless:$campo.requiere_publicacion,true,1", 'nullable',
        ];

        if ($this->has($singular) && ! $this->has($lista)) {
            return [$singular => [...$condiciones, 'integer', $catalogo]];
        }

        return [
            $singular => ['missing'],
            $lista => [...$condiciones, 'array', 'list'],
            "$lista.*" => ['bail', 'required', 'integer', 'distinct', $catalogo],
        ];
    }

    /**
     * @param  array<int, DetalleProductoGrafico>  $actuales
     * @return array<string, list<mixed>>
     */
    private function reglasCatalogosGraficos(string $campo, mixed $productos, array $actuales): array
    {
        if (! is_array($productos) || ! array_is_list($productos) || count($productos) > self::MAX_PRODUCTOS_GRAFICOS) {
            return [];
        }

        $reglas = [];
        foreach ($productos as $indice => $producto) {
            $actual = is_array($producto) && is_scalar($producto['id'] ?? null) ? ($actuales[(int) $producto['id']] ?? null) : null;
            $fila = "$campo.$indice";
            $reglas["$fila.dimensiones_id"] = [
                'nullable', 'integer', $this->activo('dimensiones_productos', $actual?->dimensiones_id),
                "prohibits:$fila.ancho_personalizado,$fila.alto_personalizado,$fila.unidad_medida_personalizada",
            ];
            $reglas["$fila.tipo_producto_id"] = ['nullable', 'integer', $this->activo('tipos_producto', $actual?->tipo_producto_id)];
            $reglas += $this->reglasPlataformasPublicacion($fila, $actual);
        }

        return $reglas;
    }

    /** @return list<string> */
    private function reglasIdDetalle(bool $creando): array
    {
        return $creando ? ['missing'] : ['sometimes', 'required', 'integer', 'min:1'];
    }
}

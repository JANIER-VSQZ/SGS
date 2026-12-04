<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Enums\Solicitudes\OrigenIniciativa;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Services\Solicitudes\HistorialService;
use App\Services\Solicitudes\Iniciativas\AlmacenamientoAdjuntos;
use App\Services\Solicitudes\Iniciativas\RequisitosAdjuntos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class GuardarIniciativa
{
    public function __construct(
        private AlmacenamientoAdjuntos $archivos,
        private RequisitosAdjuntos $requisitos,
        private HistorialService $historial,
        private IniciativaPolicy $policy,
    ) {}

    /** @param array<string, mixed> $datos */
    public function registrar(User $usuario, array $datos): IniciativaComunicacional
    {
        $origen = OrigenIniciativa::from($datos['origen']);
        $codigo = 'INI-'.substr(hash('sha256', $usuario->id.':'.strtolower($datos['envio'])), 0, 40);
        $rutasNuevas = [];

        try {
            return DB::transaction(function () use ($usuario, $datos, $origen, $codigo, &$rutasNuevas): IniciativaComunicacional {
                $usuario = User::query()->lockForUpdate()->findOrFail($usuario->id);
                Gate::forUser($usuario)->authorize($origen === OrigenIniciativa::PLANIFICACION ? 'planificar' : 'create', IniciativaComunicacional::class);

                $existente = IniciativaComunicacional::withTrashed()->where('codigo', $codigo)->first();
                if ($existente !== null) {
                    abort_if($existente->trashed() || $existente->creado_por !== $usuario->id || $existente->origen !== $origen, 409);

                    return $existente;
                }

                $iniciativa = new IniciativaComunicacional($this->camposGenerales($datos));
                $iniciativa->origen = $origen;
                $iniciativa->codigo = $codigo;
                $iniciativa->creador()->associate($usuario);
                $this->guardar($iniciativa);

                if ($iniciativa->esSolicitud()) {
                    $solicitud = $iniciativa->solicitud()->make();
                    $solicitud->solicitante()->associate($usuario);
                    $solicitud->fecha_envio = now();
                    $this->guardar($solicitud);
                } else {
                    $this->guardar($iniciativa->planificacion()->make($datos['planificacion'] ?? []));
                }

                $this->guardarTrabajos($iniciativa, $usuario, $datos['trabajos'], $rutasNuevas);
                $this->archivos->adjuntar($iniciativa, $usuario, $datos['archivos'] ?? [], $rutasNuevas);
                $this->historial->registrarIniciativa($iniciativa, $usuario, 'iniciativa_registrada', 'Se registró la iniciativa.');

                return $iniciativa;
            });
        } catch (Throwable $error) {
            $this->archivos->limpiar($rutasNuevas);

            throw $error;
        }
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(IniciativaComunicacional $iniciativa, User $usuario, array $datos): void
    {
        $rutasNuevas = [];

        try {
            DB::transaction(function () use ($iniciativa, $usuario, $datos, &$rutasNuevas): void {
                $iniciativa = IniciativaComunicacional::query()->lockForUpdate()->findOrFail($iniciativa->id);
                $iniciativa->setRelation('trabajos', $iniciativa->trabajos()->lockForUpdate()->get());
                Gate::authorize('update', $iniciativa);

                if ((int) $iniciativa->historial()->max('id') !== (int) $datos['version']) {
                    throw ValidationException::withMessages(['version' => 'La iniciativa cambió desde que abriste el formulario. Vuelve a abrirla para editar la versión actual.']);
                }

                $validator = Validator::make([], []);
                $this->requisitos->validar($validator, $datos, $iniciativa);
                if ($validator->errors()->isNotEmpty()) {
                    throw new ValidationException($validator);
                }

                $this->guardar($iniciativa->fill($this->camposGenerales($datos)));
                if ($iniciativa->esPlanificacion()) {
                    $this->guardar($iniciativa->planificacion()->firstOrNew()->fill($datos['planificacion'] ?? []));
                }

                $this->guardarTrabajos($iniciativa, $usuario, $datos['trabajos'], $rutasNuevas);
                $this->guardarAdjuntos($iniciativa, $usuario, $datos, '', $rutasNuevas);
                $this->historial->registrarIniciativa($iniciativa, $usuario, 'iniciativa_actualizada', 'Se actualizó la iniciativa.');
            });
        } catch (Throwable $error) {
            $this->archivos->limpiar($rutasNuevas);

            throw $error;
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function camposGenerales(array $datos): array
    {
        return Arr::only($datos, ['proyecto_id', 'nombre_actividad', 'objetivo_comunicacional', 'descripcion', 'publico_objetivo', 'mensaje_principal', 'observaciones']);
    }

    /**
     * @param  list<array<string, mixed>>  $datos
     * @param  list<string>  $rutasNuevas
     */
    private function guardarTrabajos(IniciativaComunicacional $iniciativa, User $usuario, array $datos, array &$rutasNuevas): void
    {
        $existentes = $iniciativa->trabajos->keyBy('id');
        $servicios = TipoServicio::query()->whereKey(array_column($datos, 'tipo_servicio_id'))->get()->keyBy('id');
        $conservados = [];

        foreach ($datos as $indice => $fila) {
            $campo = "trabajos.$indice";
            $id = (int) ($fila['id'] ?? 0);
            $tipo = $servicios->get((int) $fila['tipo_servicio_id'])?->codigo;
            $trabajo = $id === 0 ? $iniciativa->trabajos()->make() : $existentes->get($id);

            if ($trabajo === null || in_array($id, $conservados, true)) {
                throw ValidationException::withMessages(["$campo.id" => 'El trabajo no pertenece a esta iniciativa o está repetido.']);
            }
            if ($id !== 0 && $trabajo->tipo_servicio_id !== (int) $fila['tipo_servicio_id']) {
                throw ValidationException::withMessages(["$campo.tipo_servicio_id" => 'El tipo de servicio de un trabajo existente no se puede cambiar.']);
            }
            if ($tipo === null) {
                throw ValidationException::withMessages(["$campo.tipo_servicio_id" => 'Selecciona un servicio disponible.']);
            }

            $trabajo->fill(Arr::only($fila, ['tipo_servicio_id', 'prioridad_id', 'titulo', 'fecha_entrega_solicitada', 'indicaciones_adicionales']));
            if ($id === 0) {
                $trabajo->codigo = 'TRA-'.Str::uuid();
                $trabajo->estado_aprobacion = $iniciativa->esSolicitud() ? CodigoEstadoAprobacion::PENDIENTE : CodigoEstadoAprobacion::ACEPTADA;
                $trabajo->estado_ejecucion = CodigoEstadoEjecucion::SIN_INICIAR;
            }
            $this->guardar($trabajo);
            $conservados[] = $trabajo->id;

            match ($tipo) {
                CodigoTipoServicio::COBERTURA => $this->guardarCobertura($trabajo, $fila['cobertura'], "$campo.cobertura"),
                CodigoTipoServicio::VIDEO => $this->guardar($trabajo->detalleVideo()->firstOrNew()->fill($fila['video'])),
                CodigoTipoServicio::PRODUCTO_GRAFICO => $this->sincronizar($trabajo->detallesGraficos(), array_values(array_map(
                    fn (array $producto): array => $producto + [
                        'dimensiones_id' => null,
                        'ancho_personalizado' => null,
                        'alto_personalizado' => null,
                        'unidad_medida_personalizada' => null,
                    ],
                    $fila['graficos'],
                )), "$campo.graficos"),
            };

            $this->guardarAdjuntos($trabajo, $usuario, $fila, "$campo.", $rutasNuevas);
        }

        foreach ($existentes->except($conservados) as $retirado) {
            if (! $retirado->delete()) {
                throw new RuntimeException('No se pudo retirar el trabajo de la iniciativa.');
            }
            $this->historial->registrarTrabajo($retirado, $usuario, 'trabajo_retirado_de_registro', 'Se retiró el trabajo al editar la iniciativa.');
        }
    }

    /** @param array<string, mixed> $datos */
    private function guardarCobertura(TrabajoComunicacional $trabajo, array $datos, string $campo): void
    {
        $detalle = $trabajo->detalleCobertura()->firstOrNew();
        $detalle->fill(Arr::except($datos, ['tipos_cobertura', 'momentos_clave', 'vocerias', 'personas_testimonios']));
        $modalidad = $detalle->modalidad()->firstOrFail();
        if (! $modalidad->permiteSede()) {
            $detalle->fill(['municipio_id' => null, 'lugar_evento' => null, 'direccion' => null, 'enlace_ubicacion' => null]);
        }
        if (! $modalidad->permiteReunionVirtual()) {
            $detalle->enlace_reunion_virtual = null;
        }
        $this->guardar($detalle);
        $detalle->tiposCobertura()->sync($datos['tipos_cobertura'] ?? []);
        $this->sincronizar($detalle->momentosClave(), $datos['momentos_clave'] ?? [], "$campo.momentos_clave");
        $this->sincronizar($detalle->vocerias(), $datos['vocerias'] ?? [], "$campo.vocerias");
        $this->sincronizar($detalle->personasTestimonios(), $datos['personas_testimonios'] ?? [], "$campo.personas_testimonios");
    }

    /**
     * @template T of Model
     * @template P of Model
     *
     * @param  HasMany<T, P>  $relacion
     * @param  list<array<string, mixed>>  $filas
     */
    private function sincronizar(HasMany $relacion, array $filas, string $campo): void
    {
        $actuales = $relacion->get()->keyBy(fn (Model $fila): int => (int) $fila->getKey());
        $conservados = [];

        foreach ($filas as $indice => $datos) {
            $id = (int) ($datos['id'] ?? 0);
            $fila = $id === 0 ? $relacion->make() : $actuales->get($id);
            if ($fila === null || in_array($id, $conservados, true)) {
                throw ValidationException::withMessages(["$campo.$indice.id" => 'El detalle no pertenece a este trabajo o está repetido.']);
            }

            $this->guardar($fila->fill(Arr::except($datos, 'id')));
            $conservados[] = $fila->getKey();
        }

        foreach ($actuales->except($conservados) as $fila) {
            if (! $fila->delete()) {
                throw new RuntimeException('No se pudo retirar el detalle del trabajo.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<string>  $rutasNuevas
     */
    private function guardarAdjuntos(IniciativaComunicacional|TrabajoComunicacional $registro, User $usuario, array $datos, string $prefijo, array &$rutasNuevas): void
    {
        foreach (array_unique($datos['archivos_eliminados'] ?? []) as $id) {
            $asociacion = $registro->asociacionesArchivos()->with('archivo')->find((int) $id);
            if ($asociacion === null || ! $this->policy->verAdjunto($usuario, $asociacion)) {
                throw ValidationException::withMessages([$prefijo.'archivos_eliminados' => 'El adjunto seleccionado no está disponible en este registro.']);
            }

            $this->archivos->quitar($asociacion);
        }
        $this->archivos->adjuntar($registro, $usuario, $datos['archivos'] ?? [], $rutasNuevas);
    }

    private function guardar(Model $modelo): void
    {
        if (! $modelo->save()) {
            throw new RuntimeException('No se pudo guardar la información de la iniciativa.');
        }
    }
}

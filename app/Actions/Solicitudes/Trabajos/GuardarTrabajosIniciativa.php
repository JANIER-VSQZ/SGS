<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Trabajos;

use App\Actions\Solicitudes\Iniciativas\GuardarAdjuntosIniciativa;
use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\User;
use App\Services\Solicitudes\HistorialService;
use App\Services\Solicitudes\Iniciativas\RevisionesSolicitud;
use App\Services\Solicitudes\Trabajos\AvisosTrabajo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class GuardarTrabajosIniciativa
{
    public function __construct(
        private readonly GuardarDetallesTrabajo $detalles,
        private readonly GuardarAdjuntosIniciativa $adjuntos,
        private readonly HistorialService $historial,
        private readonly AvisosTrabajo $avisos,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $datos
     * @param  list<string>  $rutasNuevas
     * @return array<string, string>
     */
    public function execute(
        IniciativaComunicacional $iniciativa,
        User $usuario,
        array $datos,
        array &$rutasNuevas,
        bool $reenvio = false,
    ): array {
        $existentes = $iniciativa->trabajos->keyBy('id');
        $servicios = TipoServicio::query()->whereKey(array_column($datos, 'tipo_servicio_id'))->get()->keyBy('id');
        $conservados = [];
        $reemplazos = [];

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
            $esCobertura = $tipo === CodigoTipoServicio::COBERTURA;
            $fechaOperativa = $esCobertura ? $trabajo->fecha_inicio_programada : $trabajo->fecha_entrega_acordada;
            if (! $iniciativa->admiteFechaEnPeriodo($fechaOperativa)) {
                $concepto = $esCobertura ? 'el inicio previsto' : 'la entrega acordada';
                throw ValidationException::withMessages([
                    'fecha_finalizacion' => "El periodo debe incluir {$concepto} del trabajo «{$trabajo->titulo}».",
                ]);
            }

            $fechaAnterior = $id === 0 ? null : $trabajo->fechaLimite()->toDateTimeString();
            $trabajo->fill(Arr::only($fila, ['tipo_servicio_id', ...RevisionesSolicitud::CAMPOS_TRABAJO]));
            if ($id === 0) {
                $trabajo->codigo = 'TRA-'.Str::uuid();
                $trabajo->estado_aprobacion = $iniciativa->esSolicitud() ? CodigoEstadoAprobacion::PENDIENTE : CodigoEstadoAprobacion::ACEPTADA;
                $trabajo->estado_ejecucion = CodigoEstadoEjecucion::SIN_INICIAR;
            }
            if (! $trabajo->save()) {
                throw new RuntimeException('No se pudo guardar la información de la iniciativa.');
            }
            $conservados[] = $trabajo->id;

            $this->detalles->execute($trabajo, $tipo, $fila, $campo);

            $reemplazos += $this->adjuntos->execute($trabajo, $usuario, $fila, "$campo.", $rutasNuevas, $reenvio);

            if ($fechaAnterior !== null) {
                $this->avisos->notificarReprogramacion($trabajo, $iniciativa, $fechaAnterior);
            }
        }

        $retirados = $existentes->except($conservados);
        if ($retirados->isNotEmpty() && $iniciativa->trabajos()->whereKey($retirados->modelKeys())
            ->whereHas('asignaciones', fn (Builder $asignaciones): Builder => $asignaciones->activas())->exists()) {
            throw ValidationException::withMessages([
                'trabajos' => 'No puedes retirar un trabajo con responsables activos.',
            ]);
        }

        foreach ($retirados as $retirado) {
            if ($reenvio) {
                $this->adjuntos->retirarNoInternos($retirado);
            }
            if (! $retirado->delete()) {
                throw new RuntimeException('No se pudo retirar el trabajo de la iniciativa.');
            }
            $this->historial->registrarTrabajo($retirado, $usuario, 'trabajo_retirado_de_registro', 'Se retiró el trabajo al editar la iniciativa.');
        }

        return $reemplazos;
    }
}

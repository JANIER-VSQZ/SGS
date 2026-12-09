<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Trabajos\DetalleProductoGrafico;
use App\Models\Solicitudes\Trabajos\DetalleVideo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class GuardarDetallesTrabajo
{
    /** @param array<string, mixed> $datos */
    public function execute(TrabajoComunicacional $trabajo, CodigoTipoServicio $tipo, array $datos, string $campo): void
    {
        match ($tipo) {
            CodigoTipoServicio::COBERTURA => $this->guardarCobertura($trabajo, $datos['cobertura'], "$campo.cobertura"),
            CodigoTipoServicio::VIDEO => $this->guardarDetalleConDestinos($trabajo->detalleVideo()->firstOrNew(), $datos['video']),
            CodigoTipoServicio::PRODUCTO_GRAFICO => $this->sincronizar($trabajo->detallesGraficos(), array_values(array_map(
                fn (array $producto): array => $producto + [
                    'dimensiones_id' => null,
                    'ancho_personalizado' => null,
                    'alto_personalizado' => null,
                    'unidad_medida_personalizada' => null,
                ],
                $datos['graficos'],
            )), "$campo.graficos", $this->guardarDetalleConDestinos(...)),
        };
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

    /** @param array<string, mixed> $datos */
    private function guardarDetalleConDestinos(DetalleVideo|DetalleProductoGrafico $detalle, array $datos): void
    {
        $plataformas = null;
        if (isset($datos['requiere_publicacion'])) {
            $plataformas = [];
            if ((bool) $datos['requiere_publicacion']) {
                $plataformas = array_map('intval', $datos['plataformas_publicacion_ids'] ?? [$datos['plataforma_publicacion_id']]);
                sort($plataformas);
            } else {
                $datos['fecha_publicacion_programada'] = null;
            }

            $datos['plataforma_publicacion_id'] = $plataformas[0] ?? null;
        }

        if (isset($datos['requiere_impresion'])) {
            $datos['cantidad_impresiones_solicitadas'] = (bool) $datos['requiere_impresion']
                ? ($datos['cantidad_impresiones_solicitadas'] ?? $datos['cantidad_piezas'])
                : null;
        }

        $this->guardar($detalle->fill(Arr::except($datos, 'plataformas_publicacion_ids')));
        if ($plataformas !== null) {
            $detalle->plataformasPublicacion()->sync($plataformas);
        }
    }

    /**
     * @template T of Model
     * @template P of Model
     *
     * @param  HasMany<T, P>  $relacion
     * @param  list<array<string, mixed>>  $filas
     * @param  (Closure(T, array<string, mixed>): void)|null  $guardarDetalle
     */
    private function sincronizar(HasMany $relacion, array $filas, string $campo, ?Closure $guardarDetalle = null): void
    {
        $actuales = $relacion->get()->keyBy(fn (Model $fila): int => (int) $fila->getKey());
        $conservados = [];

        foreach ($filas as $indice => $datos) {
            $id = (int) ($datos['id'] ?? 0);
            $fila = $id === 0 ? $relacion->make() : $actuales->get($id);
            if ($fila === null || in_array($id, $conservados, true)) {
                throw ValidationException::withMessages(["$campo.$indice.id" => 'El detalle no pertenece a este trabajo o está repetido.']);
            }

            $datos = Arr::except($datos, 'id');
            if ($guardarDetalle === null) {
                $this->guardar($fila->fill($datos));
            } else {
                $guardarDetalle($fila, $datos);
            }
            $conservados[] = $fila->getKey();
        }

        foreach ($actuales->except($conservados) as $fila) {
            if (! $fila->delete()) {
                throw new RuntimeException('No se pudo retirar el detalle del trabajo.');
            }
        }
    }

    private function guardar(Model $modelo): void
    {
        if (! $modelo->save()) {
            throw new RuntimeException('No se pudo guardar la información de la iniciativa.');
        }
    }
}

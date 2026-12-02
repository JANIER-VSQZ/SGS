<?php

namespace Database\Factories\Solicitudes\Concerns;

use App\Enums\Solicitudes\AmbitoArchivo;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use RuntimeException;

trait ConsultaCatalogos
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    protected function idCatalogo(Builder $query, string $referencia): int
    {
        $id = $query->where('activo', true)->orderBy('id')->value('id');

        return (int) ($id ?? throw new RuntimeException(
            "Falta {$referencia} en el catálogo activo. Ejecuta SolicitudesSeeder en la base de pruebas o proporciona la relación."
        ));
    }

    protected function usoDeTrabajo(int $trabajoId, AmbitoArchivo $ambito): int
    {
        $trabajo = TrabajoComunicacional::query()->findOrFail($trabajoId);
        $id = TipoServicioUsoArchivo::query()
            ->where('tipo_servicio_id', $trabajo->tipo_servicio_id)
            ->where('ambito', $ambito)
            ->whereHas('usoArchivo', fn (Builder $query) => $query->where('activo', true))
            ->orderBy('id')
            ->value('uso_archivo_id');

        return (int) ($id ?? throw new RuntimeException(
            "Falta un uso de archivo activo para el servicio del trabajo {$trabajoId} y el ámbito {$ambito->value}. Ejecuta SolicitudesSeeder o proporciona el uso."
        ));
    }

    protected function comprobarServicio(int $trabajoId, CodigoTipoServicio $codigo): void
    {
        if (! TrabajoComunicacional::query()->whereKey($trabajoId)->deTipoServicio($codigo)->exists()) {
            throw new InvalidArgumentException("El detalle requiere un trabajo de tipo {$codigo->value}.");
        }
    }
}

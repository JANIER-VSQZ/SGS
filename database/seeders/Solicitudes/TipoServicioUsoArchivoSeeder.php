<?php

namespace Database\Seeders\Solicitudes;

use App\Enums\Solicitudes\AmbitoArchivo;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Enums\Solicitudes\EtapaRequeridaArchivo;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TipoServicioUsoArchivoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $requisitos = [
            [CodigoTipoServicio::COBERTURA, 'agenda', 1, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::TRABAJO, false],
            [CodigoTipoServicio::COBERTURA, 'contexto', 5, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::INICIATIVA, true],
            [CodigoTipoServicio::COBERTURA, 'nota_conceptual', null, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::TRABAJO, false],
            [CodigoTipoServicio::COBERTURA, 'fotografias_editadas', null, EtapaRequeridaArchivo::ENTREGA, AmbitoArchivo::ENTREGABLE, true],
            [CodigoTipoServicio::COBERTURA, 'informe_cobertura', 1, EtapaRequeridaArchivo::ENTREGA, AmbitoArchivo::ENTREGABLE, false],

            [CodigoTipoServicio::VIDEO, 'guion', 1, EtapaRequeridaArchivo::EJECUCION, AmbitoArchivo::TRABAJO, false],
            [CodigoTipoServicio::VIDEO, 'guion', 1, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::TRABAJO, false],
            [CodigoTipoServicio::VIDEO, 'storyboard', 1, EtapaRequeridaArchivo::EJECUCION, AmbitoArchivo::TRABAJO, false],
            [CodigoTipoServicio::VIDEO, 'video_original', null, EtapaRequeridaArchivo::EJECUCION, AmbitoArchivo::TRABAJO, true],
            [CodigoTipoServicio::VIDEO, 'referencia_visual', 10, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::TRABAJO, true],
            [CodigoTipoServicio::VIDEO, 'contexto', 5, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::INICIATIVA, true],
            [CodigoTipoServicio::VIDEO, 'video_final', null, EtapaRequeridaArchivo::ENTREGA, AmbitoArchivo::ENTREGABLE, true],

            [CodigoTipoServicio::PRODUCTO_GRAFICO, 'contenido_textual', 5, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::TRABAJO, false],
            [CodigoTipoServicio::PRODUCTO_GRAFICO, 'referencia_visual', 10, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::TRABAJO, true],
            [CodigoTipoServicio::PRODUCTO_GRAFICO, 'contexto', 5, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::INICIATIVA, true],
            [CodigoTipoServicio::PRODUCTO_GRAFICO, 'logotipo', 10, EtapaRequeridaArchivo::EJECUCION, AmbitoArchivo::TRABAJO, false],
            [CodigoTipoServicio::PRODUCTO_GRAFICO, 'archivo_editable', null, EtapaRequeridaArchivo::ENTREGA, AmbitoArchivo::ENTREGABLE, true],
            [CodigoTipoServicio::PRODUCTO_GRAFICO, 'producto_final', null, EtapaRequeridaArchivo::ENTREGA, AmbitoArchivo::ENTREGABLE, true],
            [CodigoTipoServicio::PRODUCTO_GRAFICO, 'archivo_impresion', null, EtapaRequeridaArchivo::ENTREGA, AmbitoArchivo::ENTREGABLE, true],
        ];

        foreach (CodigoTipoServicio::cases() as $servicio) {
            $requisitos[] = [$servicio, 'linea_grafica', null, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::INICIATIVA, true];
            $requisitos[] = [$servicio, 'logotipo', null, EtapaRequeridaArchivo::ENVIO, AmbitoArchivo::INICIATIVA, true];
        }

        DB::transaction(function () use ($requisitos): void {
            $tiposServicio = TipoServicio::query()
                ->whereIn('codigo', CodigoTipoServicio::cases())
                ->pluck('id', 'codigo');
            $usosArchivo = UsoArchivo::query()
                ->whereIn('codigo', array_column($requisitos, 1))
                ->pluck('id', 'codigo');

            foreach ($requisitos as [$codigoServicio, $codigoUso, $cantidadMaxima, $etapa, $ambito, $permiteEnlaceExterno]) {
                $tipoServicioId = $tiposServicio->get($codigoServicio->value)
                    ?? throw new RuntimeException("Falta el tipo de servicio «{$codigoServicio->value}». Ejecuta TipoServicioSeeder.");
                $usoArchivoId = $usosArchivo->get($codigoUso)
                    ?? throw new RuntimeException("Falta el uso de archivo «{$codigoUso}». Ejecuta UsoArchivoSeeder.");

                TipoServicioUsoArchivo::query()->firstOrCreate(
                    [
                        'tipo_servicio_id' => $tipoServicioId,
                        'uso_archivo_id' => $usoArchivoId,
                        'etapa_requerida' => $etapa,
                        'ambito' => $ambito,
                    ],
                    [
                        'cantidad_minima' => 0,
                        'cantidad_maxima' => $cantidadMaxima,
                        'permite_enlace_externo' => $permiteEnlaceExterno,
                    ],
                );
            }
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\RevisionSolicitud;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\HistorialService;
use Illuminate\Support\Arr;
use RuntimeException;

class CambiosSolicitud
{
    public function __construct(private DatosIniciativa $datos, private HistorialService $historial) {}

    /** @return array<string, mixed> */
    public function capturar(IniciativaComunicacional $iniciativa, User $usuario): array
    {
        $contenido = $this->datos->contenido($iniciativa, $usuario);
        $valores = [];
        foreach (Arr::only($contenido, RevisionesSolicitud::CAMPOS_GENERALES) as $campo => $valor) {
            $valores[$campo] = $valor;
        }

        foreach ($contenido['trabajos'] as $trabajo) {
            $grupo = 'trabajo.'.$trabajo['id'];
            $valores[$grupo] = ['titulo' => $trabajo['titulo'], 'codigo' => $trabajo['codigo'], 'servicio' => $trabajo['servicio']];
            foreach (Arr::only($trabajo, ['titulo', 'prioridad_id', 'fecha_entrega_solicitada', 'indicaciones_adicionales', 'cobertura', 'video', 'graficos']) as $campo => $valor) {
                if ($valor !== null && $valor !== []) {
                    $valores[$grupo.'.'.$campo] = $valor;
                }
            }
            $valores += $this->adjuntos($grupo.'.adjunto.', $trabajo['adjuntos']);
        }

        return $valores + $this->adjuntos('adjunto.', $contenido['adjuntos']);
    }

    /** @param list<array<string, mixed>> $adjuntos
     * @return array<string, mixed>
     */
    private function adjuntos(string $prefijo, array $adjuntos): array
    {
        $valores = [];
        foreach ($adjuntos as $adjunto) {
            if (! $adjunto['es_interno']) {
                $valores[$prefijo.$adjunto['id']] = Arr::only($adjunto, ['nombre', 'uso']);
            }
        }

        return $valores;
    }

    /**
     * @param  array<string, mixed>  $antes
     * @param  array<string, string>  $reemplazos
     */
    public function registrarReenvio(
        IniciativaComunicacional $iniciativa,
        User $usuario,
        RevisionSolicitud $revision,
        int $version,
        array $antes,
        array $reemplazos,
    ): void {
        $iniciativa->trabajos()->where('estado_aprobacion', Aprobacion::REQUIERE_CAMBIOS)->update([
            'estado_aprobacion' => Aprobacion::PENDIENTE,
            'evaluado_por' => null,
            'fecha_evaluacion' => null,
            'motivo_rechazo' => null,
        ]);

        $despues = $this->capturar($iniciativa->refresh(), $usuario);
        foreach ($reemplazos as $original => $nuevo) {
            $despues[$original] = $despues[$nuevo];
            unset($despues[$nuevo]);
        }

        $cambiosAntes = [];
        $cambiosDespues = [];
        foreach (array_keys($antes + $despues) as $campo) {
            if (json_encode($antes[$campo] ?? null) !== json_encode($despues[$campo] ?? null) || isset($reemplazos[$campo])) {
                $cambiosAntes[$campo] = $antes[$campo] ?? null;
                $cambiosDespues[$campo] = $despues[$campo] ?? null;
            }
        }

        $evento = $this->historial->registrarIniciativa(
            $iniciativa,
            $usuario,
            'solicitud_reenviada',
            'El solicitante corrigió y reenvió la solicitud.',
            ['estado_aprobacion' => Aprobacion::REQUIERE_CAMBIOS->value, 'version' => $version, 'cambios' => $cambiosAntes],
            ['estado_aprobacion' => Aprobacion::PENDIENTE->value, 'revision_id' => $revision->id, 'cambios' => $cambiosDespues],
        );

        $revision->reenvio()->associate($evento);
        if (! $revision->save()) {
            throw new RuntimeException('No se pudo registrar el reenvío en la revisión.');
        }
    }

    public function claveAdjunto(IniciativaComunicacional|TrabajoComunicacional $registro, int $id): string
    {
        return $registro instanceof IniciativaComunicacional ? "adjunto.$id" : "trabajo.{$registro->id}.adjunto.$id";
    }
}

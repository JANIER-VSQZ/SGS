<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\TipoAlmacenamiento;
use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Archivos\IniciativaArchivo;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AlmacenamientoAdjuntos
{
    private const string DISCO = 'local';

    /**
     * @param  list<array{
     *      uso_archivo_id: int|string,
     *      archivo?: UploadedFile|null,
     *      url_externa?: string|null,
     *      reemplaza_id?: int|string,
     *      es_interno?: bool|int|string,
     * }>  $adjuntos
     * @param  list<string>  $rutasNuevas
     * @return array<int, int>
     */
    public function adjuntar(
        IniciativaComunicacional|TrabajoComunicacional|EntregableTrabajo $registro,
        User $usuario,
        array $adjuntos,
        array &$rutasNuevas
    ): array {
        $reemplazos = [];
        foreach ($adjuntos as $datos) {
            $archivo = new Archivo;
            $archivo->autorCarga()->associate($usuario);
            $carga = $datos['archivo'] ?? null;

            if ($carga instanceof UploadedFile) {
                $extension = strtolower($carga->getClientOriginalExtension());
                $nombre = Str::uuid().'.'.$extension;
                $ruta = 'iniciativas/'.$nombre;
                $rutasNuevas[] = $ruta;
                if (Storage::disk(self::DISCO)->putFileAs('iniciativas', $carga, $nombre) !== $ruta) {
                    throw new RuntimeException('No se pudo guardar el archivo adjunto.');
                }

                $archivo->forceFill([
                    'nombre_original' => Str::limit($carga->getClientOriginalName(), 255, ''),
                    'ruta_archivo' => $ruta,
                    'disco' => self::DISCO,
                    'extension' => $extension,
                    'mime_type' => $carga->getMimeType(),
                    'tipo_almacenamiento' => TipoAlmacenamiento::ADMINISTRADO,
                    'tamano_bytes' => $carga->getSize(),
                    'hash_sha256' => hash_file('sha256', $carga->getPathname()) ?: throw new RuntimeException('No se pudo verificar el archivo adjunto.'),
                ]);
            } else {
                $url = $datos['url_externa'] ?? throw new RuntimeException('Falta el enlace del adjunto.');
                $archivo->fill([
                    'nombre_original' => parse_url($url, PHP_URL_HOST),
                    'tipo_almacenamiento' => TipoAlmacenamiento::ENLACE_EXTERNO,
                    'url_externa' => $url,
                ]);
            }

            if (! $archivo->save()) {
                throw new RuntimeException('No se pudieron guardar los metadatos del archivo.');
            }

            $asociacion = $registro->asociacionesArchivos()->make();
            $asociacion->archivo()->associate($archivo);
            $asociacion->usoArchivo()->associate((int) $datos['uso_archivo_id']);
            $asociacion->es_interno = $registro instanceof EntregableTrabajo
                ? (bool) ($datos['es_interno'] ?? true)
                : false;
            if (! $asociacion->save()) {
                throw new RuntimeException('No se pudo asociar el archivo.');
            }
            if (isset($datos['reemplaza_id'])) {
                $reemplazos[(int) $datos['reemplaza_id']] = $asociacion->id;
            }
        }

        return $reemplazos;
    }

    public function quitar(IniciativaArchivo|TrabajoArchivo|EntregableArchivo $adjunto): void
    {
        $archivo = $adjunto->archivo()->lockForUpdate()->firstOrFail();
        if (! $adjunto->delete()) {
            throw new RuntimeException('No se pudo retirar el adjunto.');
        }

        if (
            $archivo->asociacionesIniciativas()->sharedLock()->first(['id']) !== null
            || $archivo->asociacionesTrabajos()->sharedLock()->first(['id']) !== null
            || $archivo->asociacionesEntregables()->sharedLock()->first(['id']) !== null
            || $archivo->recursos()->sharedLock()->first(['id']) !== null
        ) {
            return;
        }

        if (! $archivo->delete()) {
            throw new RuntimeException('No se pudo retirar el archivo.');
        }
        if ($archivo->disco === self::DISCO && $archivo->ruta_archivo !== null) {
            $ruta = $archivo->ruta_archivo;
            DB::afterCommit(fn () => $this->limpiar([$ruta]));
        }
    }

    /** @param list<string> $rutas */
    public function limpiar(array $rutas): void
    {
        foreach ($rutas as $ruta) {
            try {
                if (! Storage::disk(self::DISCO)->delete($ruta)) {
                    report(new RuntimeException('No se pudo limpiar un archivo de iniciativas: '.$ruta));
                }
            } catch (Throwable $error) {
                report($error);
            }
        }
    }

    public function descargar(Archivo $archivo): StreamedResponse
    {
        abort_unless($archivo->tipo_almacenamiento === TipoAlmacenamiento::ADMINISTRADO
            && $archivo->disco === self::DISCO
            && is_string($archivo->ruta_archivo)
            && Storage::disk(self::DISCO)->exists($archivo->ruta_archivo), 404);

        return Storage::disk(self::DISCO)->download($archivo->ruta_archivo, $archivo->nombre_original, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param list<array{
     *     uso_archivo_id: int|string,
     *     archivo?: UploadedFile|null,
     *     url_externa?: string|null,
     *     es_interno?: bool|int|string
     * }> $adjuntos
     * @return list<int>
     */
    public function adjuntarAEntregable(
        EntregableTrabajo $entregable,
        User $usuario,
        array $adjuntos,
    ): array {
        if ($adjuntos === []) {
            return [];
        }

        $existentes = $entregable->asociacionesArchivos()->pluck('id')->all();
        $rutasNuevas = [];

        DB::afterRollback(function () use (&$rutasNuevas): void {
            $this->limpiarCargasRevertidas($rutasNuevas);
        });
        $this->adjuntar($entregable, $usuario, $adjuntos, $rutasNuevas);

        return array_values(array_diff(
            $entregable->asociacionesArchivos()->pluck('id')->all(),
            $existentes
        ));
    }

    /** @param list<string> $rutas */
    private function limpiarCargasRevertidas(array $rutas): void
    {
        if ($rutas === []) {
            return;
        }

        try {
            $persistidas = Archivo::query()
                ->useWritePdo()
                ->where('disco', self::DISCO)
                ->whereIn('ruta_archivo', $rutas)
                ->pluck('ruta_archivo')->all();
        } catch (Throwable $error) {
            report($error);

            return;
        }
        $this->limpiar(array_values(array_diff($rutas, $persistidas)));
    }
}

<?php

namespace App\Services\Organigrama;

use App\Support\ArchivoRespaldo;
use App\Support\BaseSqlite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class RespaldoSqliteService
{
    /** @return array{archivo: string, manifiesto: array<string, mixed>} */
    public function crear(?string $destino = null): array
    {
        $origen = $this->baseActual();
        $destino ??= storage_path('app/respaldos');
        if (! is_dir($destino) && ! mkdir($destino, 0700, true) && ! is_dir($destino)) {
            throw new RuntimeException('No se pudo crear la carpeta de respaldos.');
        }
        $carpeta = realpath($destino);
        if ($carpeta === false || ! is_writable($carpeta)) {
            throw new RuntimeException('La carpeta de respaldos no admite escritura.');
        }
        $archivo = $carpeta.DIRECTORY_SEPARATOR.'organigrama-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.zip';
        $temporal = new ArchivoRespaldo;
        $base = $temporal->temporal.DIRECTORY_SEPARATOR.'database.sqlite';
        $manifest = DB::connection()->transaction(function () use ($origen, $base, $temporal) {
            // IMMEDIATE serializes writers while the SQLite snapshot and its
            // referenced photos are copied; no application records are changed.
            BaseSqlite::copiar($origen, $base);
            $datos = BaseSqlite::inspeccionar($base);
            $archivos = ['database.sqlite' => $base];
            $faltantes = [];
            foreach ($datos['fotografias'] as $foto) {
                if (! ArchivoRespaldo::fotografiaValida($foto)) {
                    throw new RuntimeException('Hay una ruta de fotografía inválida en la base de datos.');
                }
                $source = $this->fotografiaLocal($foto);
                if ($source === null) {
                    $faltantes[] = $foto;

                    continue;
                }
                $copia = $temporal->temporal.DIRECTORY_SEPARATOR.'foto-'.count($archivos);
                $this->copiarNuevo($source, $copia);
                $archivos[$foto] = $copia;
            }
            $temporal->archivos = $archivos;

            return ['formato' => 'organigrama-respaldo', 'version' => 1, 'creado_en' => now()->utc()->toIso8601String(),
                'esquema' => $datos['esquema'], 'tablas' => $datos['tablas'], 'fotografias_faltantes' => $faltantes,
                'archivos' => array_map(fn ($path) => ['bytes' => filesize($path), 'sha256' => hash_file('sha256', $path)], $archivos)];
        });
        $zip = new ZipArchive;
        $parcial = $archivo.'.parcial';
        if ($zip->open($parcial, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('No se pudo crear el ZIP de respaldo.');
        }
        try {
            foreach ($temporal->archivos as $nombre => $path) {
                if (! $zip->addFile($path, $nombre)) {
                    throw new RuntimeException('No se pudo incorporar un archivo al respaldo.');
                }
            }
            if (! $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))) {
                throw new RuntimeException('No se pudo escribir el manifiesto del respaldo.');
            }
        } finally {
            if (! $zip->close()) {
                throw new RuntimeException('No se pudo finalizar el ZIP; compruebe el espacio disponible.');
            }
        }
        // Verify the completed archive before publishing it as a backup.
        ArchivoRespaldo::abrir($parcial);
        if (file_exists($archivo) || ! rename($parcial, $archivo)) {
            throw new RuntimeException('No se pudo publicar el respaldo terminado.');
        }

        return ['archivo' => $archivo, 'manifiesto' => $manifest];
    }

    /** @return array<string, mixed> */
    public function verificar(string $archivo): array
    {
        $this->extensiones();

        return ArchivoRespaldo::abrir($archivo)->manifiesto;
    }

    /** @return array{seguridad: string, manifiesto: array<string, mixed>} */
    public function restaurar(string $archivo): array
    {
        if (! app()->isDownForMaintenance()) {
            throw new RuntimeException('Para restaurar, detenga el servidor y ejecute primero php artisan down.');
        }
        $destino = $this->baseActual();
        $respaldo = ArchivoRespaldo::abrir($archivo);
        if ($respaldo->manifiesto['esquema'] !== BaseSqlite::inspeccionar($destino)['esquema']) {
            throw new RuntimeException('El respaldo tiene un esquema diferente. Utilice la misma versión de la aplicación.');
        }
        $pendientes = [];
        foreach ($respaldo->archivos as $nombre => $path) {
            if ($nombre === 'database.sqlite') {
                continue;
            }
            $actual = $this->fotografiaLocal($nombre);
            if ($actual !== null && hash_file('sha256', $actual) !== $respaldo->manifiesto['archivos'][$nombre]['sha256']) {
                throw new RuntimeException('Una fotografía existente tiene contenido diferente: '.$nombre.'. No se ha restaurado la base.');
            }
            if ($actual === null) {
                $pendientes[$nombre] = $path;
            }
        }
        // A full recovery backup is retained before changing photos or SQLite.
        $seguridad = $this->crear();
        foreach ($pendientes as $nombre => $path) {
            $target = Storage::disk('local')->path($nombre);
            if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0700, true) && ! is_dir(dirname($target))) {
                throw new RuntimeException('No se pudo preparar la carpeta de fotografías. Respaldo previo: '.$seguridad['archivo']);
            }
            $this->copiarNuevo($path, $target);
        }
        DB::purge();
        try {
            BaseSqlite::copiar($respaldo->archivos['database.sqlite'], $destino);
        } finally {
            DB::purge();
        }

        return ['seguridad' => $seguridad['archivo'], 'manifiesto' => $respaldo->manifiesto];
    }

    private function baseActual(): string
    {
        $this->extensiones();
        $db = DB::connection();
        if ($db->getDriverName() !== 'sqlite' || $db->getDatabaseName() === ':memory:' || ! is_file($db->getDatabaseName())) {
            throw new RuntimeException('Se requiere una base SQLite existente en un archivo local.');
        }
        if ($db->transactionLevel() !== 0) {
            throw new RuntimeException('No se puede respaldar o restaurar dentro de otra transacción.');
        }

        $ruta = realpath($db->getDatabaseName());
        if ($ruta === false) {
            throw new RuntimeException('No se pudo resolver la ruta de la base SQLite.');
        }

        return $ruta;
    }

    private function extensiones(): void
    {
        if (! class_exists(\SQLite3::class) || ! class_exists(ZipArchive::class)) {
            throw new RuntimeException('El respaldo requiere las extensiones PHP sqlite3 y zip.');
        }
    }

    private function fotografiaLocal(string $ruta): ?string
    {
        $path = Storage::disk('local')->path($ruta);
        $raiz = realpath(Storage::disk('local')->path(''));
        $padre = realpath(dirname($path));
        if (is_link($path) || is_link(dirname($path)) || ($padre !== false && $raiz !== false && ! str_starts_with($padre, $raiz.DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('Una fotografía no pertenece al almacenamiento privado local.');
        }
        if (! file_exists($path)) {
            return null;
        }
        $real = realpath($path);
        if (! is_file($path) || $real === false || $raiz === false || ! str_starts_with($real, $raiz.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Una fotografía no pertenece al almacenamiento privado local.');
        }

        return $real;
    }

    private function copiarNuevo(string $source, string $target): void
    {
        $input = fopen($source, 'rb');
        $output = fopen($target, 'xb');
        if ($input === false || $output === false) {
            throw new RuntimeException('No se pudo preparar una copia sin sobrescribir archivos existentes.');
        }
        try {
            $bytes = stream_copy_to_stream($input, $output);
        } finally {
            fclose($input);
            fclose($output);
        }
        if ($bytes !== filesize($source) || hash_file('sha256', $source) !== hash_file('sha256', $target)) {
            throw new RuntimeException('No se pudo completar la copia de un archivo.');
        }
    }
}

<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/** Owns a private, flat staging directory; archive paths are never extracted. */
final class ArchivoRespaldo
{
    public readonly string $temporal;

    /** @var array<string, mixed> */
    public array $manifiesto = [];

    /** @var array<string, string> */
    public array $archivos = [];

    public function __construct()
    {
        $raiz = storage_path('app/respaldo-temporal');
        if (! is_dir($raiz) && ! mkdir($raiz, 0700, true) && ! is_dir($raiz)) {
            throw new RuntimeException('No se pudo crear la carpeta temporal de respaldo.');
        }
        $directorio = realpath($raiz);
        if ($directorio === false) {
            throw new RuntimeException('No se pudo resolver la carpeta temporal de respaldo.');
        }

        $this->temporal = $directorio.DIRECTORY_SEPARATOR.bin2hex(random_bytes(12));
        if (! mkdir($this->temporal, 0700)) {
            throw new RuntimeException('No se pudo preparar el respaldo temporal.');
        }
    }

    public static function fotografiaValida(mixed $ruta): bool
    {
        return is_string($ruta) && preg_match('/\Aempleados\/[\pL\pN_-][\pL\pN_. -]{0,240}\.(?:jpg|jpeg|png|webp)\z/iuD', $ruta) === 1
            && ! preg_match('/\A(?:CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(?:\.|\z)/i', basename($ruta));
    }

    public static function abrir(string $ruta): self
    {
        if (! is_file($ruta)) {
            throw new RuntimeException('No existe el archivo de respaldo indicado.');
        }
        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('El respaldo no es un ZIP válido o está incompleto.');
        }
        $staging = new self;
        try {
            $stat = $zip->statName('manifest.json');
            if (! $stat || $stat['size'] > 4 * 1024 * 1024) {
                throw new RuntimeException('El manifiesto del respaldo falta o tiene un tamaño inválido.');
            }
            $contenido = $zip->getFromName('manifest.json');
            if ($contenido === false) {
                throw new RuntimeException('No se pudo leer el manifiesto del respaldo.');
            }

            $manifest = json_decode($contenido, true, 64, JSON_THROW_ON_ERROR);
            if (($manifest['formato'] ?? null) !== 'organigrama-respaldo' || ($manifest['version'] ?? null) !== 1
                || ! is_array($manifest['archivos'] ?? null) || ! isset($manifest['archivos']['database.sqlite'])
                || ! is_array($manifest['fotografias_faltantes'] ?? null)) {
                throw new RuntimeException('El manifiesto no corresponde a un respaldo compatible de Organigrama.');
            }
            $nombres = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nombre = $zip->getNameIndex($i);
                if ($nombre === false || isset($nombres[$nombre]) || ($nombre !== 'manifest.json' && ! isset($manifest['archivos'][$nombre]))) {
                    throw new RuntimeException('El ZIP contiene archivos duplicados o ajenos al manifiesto.');
                }
                $nombres[$nombre] = true;
            }
            if ($zip->numFiles !== count($manifest['archivos']) + 1) {
                throw new RuntimeException('El ZIP no contiene todos los archivos del manifiesto.');
            }
            foreach ($manifest['archivos'] as $nombre => $meta) {
                if (($nombre !== 'database.sqlite' && ! self::fotografiaValida($nombre)) || ! is_array($meta)
                    || ! is_int($meta['bytes'] ?? null) || $meta['bytes'] < 0
                    || ! is_string($meta['sha256'] ?? null) || ! preg_match('/\A[a-f0-9]{64}\z/D', $meta['sha256'])) {
                    throw new RuntimeException('El manifiesto contiene una ruta o comprobación de archivo inválida.');
                }
                $stat = $zip->statName($nombre);
                if (! $stat || $stat['size'] !== $meta['bytes']) {
                    throw new RuntimeException('El tamaño de un archivo del respaldo no coincide con su manifiesto.');
                }
                $local = $staging->temporal.DIRECTORY_SEPARATOR.($nombre === 'database.sqlite' ? 'database.sqlite' : 'foto-'.count($staging->archivos));
                $input = $zip->getStream($nombre);
                $output = fopen($local, 'xb');
                if ($input === false || $output === false) {
                    throw new RuntimeException('No se pudo leer un archivo del respaldo.');
                }
                try {
                    $bytes = stream_copy_to_stream($input, $output);
                } finally {
                    fclose($input);
                    fclose($output);
                }
                if ($bytes !== $meta['bytes'] || hash_file('sha256', $local) !== $meta['sha256']) {
                    throw new RuntimeException('La comprobación SHA-256 falló; el respaldo está alterado o incompleto.');
                }
                $staging->archivos[$nombre] = $local;
            }
            $datos = BaseSqlite::inspeccionar($staging->archivos['database.sqlite']);
            if ($datos['tablas'] !== ($manifest['tablas'] ?? null) || $datos['esquema'] !== ($manifest['esquema'] ?? null)) {
                throw new RuntimeException('La base de datos no coincide con el esquema o conteos del manifiesto.');
            }
            $fotos = array_values(array_diff(array_keys($manifest['archivos']), ['database.sqlite']));
            foreach ($manifest['fotografias_faltantes'] as $faltante) {
                if (! self::fotografiaValida($faltante) || in_array($faltante, $fotos, true)) {
                    throw new RuntimeException('La lista de fotografías faltantes no es válida.');
                }
            }
            $referencias = array_merge($fotos, $manifest['fotografias_faltantes']);
            sort($referencias);
            if ($referencias !== $datos['fotografias']) {
                throw new RuntimeException('Las fotografías del ZIP no coinciden con las referencias de empleados.');
            }
            $staging->manifiesto = $manifest;

            return $staging;
        } finally {
            $zip->close();
        }
    }

    public function __destruct()
    {
        if (! is_dir($this->temporal)) {
            return;
        }
        // Only this newly created flat directory is removed, never an archive
        // path, a user-selected folder, or the live database/photo directories.
        foreach (glob($this->temporal.DIRECTORY_SEPARATOR.'*') ?: [] as $archivo) {
            if (is_file($archivo) || is_link($archivo)) {
                unlink($archivo);
            }
        }
        rmdir($this->temporal);
    }
}

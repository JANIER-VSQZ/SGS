<?php

namespace App\Support;

use RuntimeException;
use SQLite3;

final class BaseSqlite
{
    public const TABLAS = ['empleados', 'departamentos', 'cargos', 'puestos', 'asignaciones', 'relaciones_jerarquicas'];

    public static function lectura(string $archivo): SQLite3
    {
        $db = new SQLite3($archivo, SQLITE3_OPEN_READONLY);
        $db->enableExceptions(true);
        $db->busyTimeout(5000);

        return $db;
    }

    public static function inspeccionar(string $archivo): array
    {
        $db = self::lectura($archivo);
        try {
            if ($db->querySingle('PRAGMA quick_check') !== 'ok' || $db->query('PRAGMA foreign_key_check')->fetchArray(SQLITE3_ASSOC) !== false) {
                throw new RuntimeException('La base SQLite tiene errores de integridad o claves foráneas.');
            }
            $tablas = [];
            foreach (self::TABLAS as $tabla) {
                $tablas[$tabla] = $db->querySingle('SELECT COUNT(*) FROM "'.$tabla.'"');
            }
            $esquema = [];
            $resultado = $db->query("SELECT type, name, tbl_name, sql FROM sqlite_master WHERE name NOT LIKE 'sqlite_%' ORDER BY type, name");
            while ($fila = $resultado->fetchArray(SQLITE3_ASSOC)) {
                $esquema[] = $fila;
            }
            $fotos = [];
            $resultado = $db->query("SELECT DISTINCT fotografia FROM empleados WHERE fotografia IS NOT NULL AND fotografia != '' ORDER BY fotografia");
            while ($fila = $resultado->fetchArray(SQLITE3_ASSOC)) {
                $fotos[] = $fila['fotografia'];
            }

            return ['tablas' => $tablas, 'esquema' => hash('sha256', json_encode($esquema, JSON_THROW_ON_ERROR)), 'fotografias' => $fotos];
        } finally {
            $db->close();
        }
    }

    /** SQLite's backup transaction also includes committed pages in WAL. */
    public static function copiar(string $origen, string $destino): void
    {
        $source = self::lectura($origen);
        $target = new SQLite3($destino, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
        $target->enableExceptions(true);
        $target->busyTimeout(5000);
        try {
            if (! $source->backup($target)) {
                throw new RuntimeException('SQLite no pudo completar la copia de la base de datos.');
            }
        } finally {
            $target->close();
            $source->close();
        }
    }
}

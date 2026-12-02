<?php

namespace App\Support;

use RuntimeException;
use SQLite3;
use SQLite3Result;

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

    /** @return array{tablas: array<string, int>, esquema: string, fotografias: list<string>} */
    public static function inspeccionar(string $archivo): array
    {
        $db = self::lectura($archivo);
        try {
            if ($db->querySingle('PRAGMA quick_check') !== 'ok' || self::consultar($db, 'PRAGMA foreign_key_check')->fetchArray(SQLITE3_ASSOC) !== false) {
                throw new RuntimeException('La base SQLite tiene errores de integridad o claves foráneas.');
            }
            $tablas = [];
            foreach (self::TABLAS as $tabla) {
                $tablas[$tabla] = (int) $db->querySingle('SELECT COUNT(*) FROM "'.$tabla.'"');
            }
            $esquema = [];
            $resultado = self::consultar($db, "SELECT type, name, tbl_name, sql FROM sqlite_master WHERE name NOT LIKE 'sqlite_%' ORDER BY type, name");
            while ($fila = $resultado->fetchArray(SQLITE3_ASSOC)) {
                $esquema[] = $fila;
            }
            $fotos = [];
            $resultado = self::consultar($db, "SELECT DISTINCT fotografia FROM empleados WHERE fotografia IS NOT NULL AND fotografia != '' ORDER BY fotografia");
            while ($fila = $resultado->fetchArray(SQLITE3_ASSOC)) {
                $fotos[] = $fila['fotografia'];
            }

            return ['tablas' => $tablas, 'esquema' => hash('sha256', json_encode($esquema, JSON_THROW_ON_ERROR)), 'fotografias' => $fotos];
        } finally {
            $db->close();
        }
    }

    private static function consultar(SQLite3 $db, string $consulta): SQLite3Result
    {
        $resultado = $db->query($consulta);
        if ($resultado === false) {
            throw new RuntimeException('No se pudo consultar la base SQLite del respaldo.');
        }

        return $resultado;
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

<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\Departamento;
use App\Models\Organigrama\Puesto;

class GeneradorCodigoUnico
{
    /** Called inside the registry's IMMEDIATE transaction, immediately before saving. */
    public function generar(Departamento|Puesto $registro): string
    {
        $prefijo = $registro instanceof Departamento ? 'DEP' : 'PTO';
        $conexion = $registro->getConnection();
        $secuencia = match ($conexion->getDriverName()) {
            'sqlite' => $conexion->table('sqlite_sequence')->where('name', $registro->getTable())->value('seq'),
            'mysql' => (int) $conexion->selectOne(
                'SELECT AUTO_INCREMENT AS siguiente FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$registro->getTable()],
            )?->siguiente - 1,
            default => 0,
        };
        $numero = max((int) $secuencia, (int) $registro->newQuery()->max($registro->getKeyName())) + 1;

        do {
            $codigo = $prefijo.'-'.str_pad((string) $numero++, 4, '0', STR_PAD_LEFT);
        } while ($registro->newQuery()->where('codigo', $codigo)->exists());

        return $codigo;
    }
}

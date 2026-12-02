<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaciones_jerarquicas', function (Blueprint $table): void {
            $table->dateTime('cerrada_en')->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            $this->recrearTriggers(conCierreInmediato: true);
        }
    }

    public function down(): void
    {
        if (DB::table('relaciones_jerarquicas')->whereNotNull('cerrada_en')->exists()) {
            throw new RuntimeException('No se puede revertir la migración mientras existan relaciones con cierre inmediato.');
        }

        if (DB::getDriverName() === 'sqlite') {
            $this->recrearTriggers(conCierreInmediato: false);
        }
        Schema::table('relaciones_jerarquicas', function (Blueprint $table): void {
            $table->dropColumn('cerrada_en');
        });
    }

    private function recrearTriggers(bool $conCierreInmediato): void
    {
        $finNuevo = $this->finVigencia('NEW', $conCierreInmediato);
        $finExistente = $this->finVigencia('existente', $conCierreInmediato);
        $coinciden = "existente.fecha_inicio <= {$finNuevo} AND NEW.fecha_inicio <= {$finExistente}";

        if ($conCierreInmediato) {
            // Los tramos abiertos y cerrados el mismo día no bloquean otros períodos.
            $coinciden .= " AND NEW.fecha_inicio <= {$finNuevo} AND existente.fecha_inicio <= {$finExistente}";
        }

        $validarCierre = $conCierreInmediato ? <<<'SQL'
            SELECT RAISE(ABORT, 'El cierre inmediato debe indicar la fecha y hora de finalización.')
            WHERE NEW.cerrada_en IS NOT NULL AND (
                NEW.fecha_fin IS NULL
                OR substr(NEW.cerrada_en, 1, 10) <> NEW.fecha_fin
                OR strftime('%Y-%m-%d %H:%M:%S', NEW.cerrada_en, '+0 seconds') IS NOT NEW.cerrada_en
            );
            SQL : '';

        foreach (['INSERT', 'UPDATE'] as $evento) {
            $nombre = 'relaciones_integridad_'.strtolower($evento);
            DB::unprepared("DROP TRIGGER IF EXISTS {$nombre}");
            DB::unprepared(<<<SQL
                CREATE TRIGGER {$nombre}
                BEFORE {$evento} ON relaciones_jerarquicas
                BEGIN
                    SELECT RAISE(ABORT, 'Las fechas de vigencia deben ser válidas y usar el formato AAAA-MM-DD.')
                    WHERE {$this->fechaInvalida('fecha_inicio')}
                        OR (NEW.fecha_fin IS NOT NULL AND {$this->fechaInvalida('fecha_fin')});

                    SELECT RAISE(ABORT, 'La fecha de finalización no puede ser anterior al inicio.')
                    WHERE NEW.fecha_fin < NEW.fecha_inicio;

                    {$validarCierre}

                    SELECT RAISE(ABORT, 'Un puesto no puede ser superior de sí mismo.')
                    WHERE NEW.puesto_superior_id = NEW.puesto_subordinado_id;

                    SELECT RAISE(ABORT, 'La relación del mismo tipo ya existe en ese período.')
                    WHERE EXISTS (
                        SELECT 1 FROM relaciones_jerarquicas AS existente
                        WHERE existente.id <> COALESCE(NEW.id, -1)
                          AND existente.puesto_superior_id = NEW.puesto_superior_id
                          AND existente.puesto_subordinado_id = NEW.puesto_subordinado_id
                          AND existente.tipo = NEW.tipo
                          AND {$coinciden}
                    );
                END
                SQL);
        }
    }

    /**
     * @param  'NEW'|'existente'  $alias
     * @return literal-string
     */
    private function finVigencia(string $alias, bool $conCierreInmediato): string
    {
        return $conCierreInmediato
            ? "COALESCE(CASE WHEN {$alias}.cerrada_en IS NULL THEN {$alias}.fecha_fin ELSE date({$alias}.fecha_fin, '-1 day') END, '9999-12-31')"
            : "COALESCE({$alias}.fecha_fin, '9999-12-31')";
    }

    /**
     * @param  'fecha_inicio'|'fecha_fin'  $columna
     * @return literal-string
     */
    private function fechaInvalida(string $columna): string
    {
        return "(length(NEW.{$columna}) <> 10
            OR date(NEW.{$columna}, '+0 days') IS NULL
            OR date(NEW.{$columna}, '+0 days') <> NEW.{$columna}
            OR NEW.{$columna} < '0001-01-01')";
    }
};

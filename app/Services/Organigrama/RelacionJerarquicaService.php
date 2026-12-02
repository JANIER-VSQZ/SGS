<?php

namespace App\Services\Organigrama;

use App\Enums\EstadoRegistro;
use App\Enums\TipoRelacion;
use App\Models\Organigrama\Puesto;
use App\Models\Organigrama\RelacionJerarquica;
use App\Support\PeriodoVigencia;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RelacionJerarquicaService
{
    public function __construct(private ValidadorCiclos $ciclos) {}

    /** @param array<string, mixed> $datos */
    public function guardar(RelacionJerarquica $relacion, array $datos): RelacionJerarquica
    {
        // IMMEDIATE SQLite transactions serialize validation and writes, including
        // replacement of a relationship, so competing requests cannot add a cycle.
        return DB::transaction(function () use ($relacion, $datos) {
            if ($relacion->exists) {
                $relacion->refresh();
            }
            $validos = Validator::make($datos, [
                'puesto_superior_id' => ['required', 'integer', 'exists:puestos,id'],
                'puesto_subordinado_id' => ['required', 'integer', 'exists:puestos,id', 'different:puesto_superior_id'],
                'tipo' => ['required', Rule::enum(TipoRelacion::class)],
            ] + PeriodoVigencia::reglas())->validate();
            $periodo = new PeriodoVigencia($validos['fecha_inicio'], $validos['fecha_fin'] ?? null);
            $validos['fecha_fin'] = $periodo->fin;
            $validos['tipo'] = $validos['tipo'] instanceof TipoRelacion ? $validos['tipo']->value : $validos['tipo'];

            if ($relacion->exists && (
                $relacion->puesto_superior_id !== (int) $validos['puesto_superior_id']
                || $relacion->puesto_subordinado_id !== (int) $validos['puesto_subordinado_id']
                || $relacion->tipo->value !== $validos['tipo']
            )) {
                if ($periodo->inicio <= $relacion->fecha_inicio->toDateString()
                    || ($relacion->fecha_fin && $periodo->inicio > $relacion->fecha_fin->toDateString())) {
                    throw ValidationException::withMessages(['fecha_inicio' => 'Al cambiar puestos o tipo, indique una fecha de inicio posterior a la original y dentro del período anterior. Se conservará el tramo previo.']);
                }
                if ($relacion->cerrada_en?->toDateString() !== $periodo->inicio) {
                    $relacion->cerrada_en = null;
                    $relacion->update(['fecha_fin' => CarbonImmutable::parse($periodo->inicio)->subDay()->toDateString()]);
                }
                $relacion = new RelacionJerarquica;
            }

            $cierre = $relacion->fecha_fin?->toDateString() === $periodo->fin ? $relacion->cerrada_en : null;
            $finVigente = $cierre?->subDay()->toDateString() ?? $periodo->fin;

            if ($finVigente === null || $finVigente >= today()->toDateString()) {
                foreach (['puesto_superior_id', 'puesto_subordinado_id'] as $campo) {
                    $puesto = Puesto::with(['cargo', 'departamento'])->findOrFail((int) $validos[$campo]);
                    if ($puesto->estado !== EstadoRegistro::Activo || $puesto->cargo->estado !== EstadoRegistro::Activo || $puesto->departamento->estado !== EstadoRegistro::Activo) {
                        throw ValidationException::withMessages([$campo => 'Las relaciones vigentes o futuras requieren puestos, cargos y departamentos activos.']);
                    }
                }
            }

            if ($finVigente === null || $finVigente >= $periodo->inicio) {
                $otras = RelacionJerarquica::where('id', '<>', $relacion->id ?? 0)->coincidentesCon($periodo->inicio, $finVigente);
                if ((clone $otras)->where('puesto_superior_id', $validos['puesto_superior_id'])
                    ->where('puesto_subordinado_id', $validos['puesto_subordinado_id'])->where('tipo', $validos['tipo'])->exists()) {
                    throw ValidationException::withMessages(['tipo' => 'La misma relación de supervisión ya existe durante parte del período indicado.']);
                }

                $aristas = $otras->get(['puesto_superior_id', 'puesto_subordinado_id', 'fecha_inicio', 'fecha_fin', 'cerrada_en'])
                    ->map(fn (RelacionJerarquica $arista): array => [
                        'puesto_superior_id' => $arista->puesto_superior_id,
                        'puesto_subordinado_id' => $arista->puesto_subordinado_id,
                        'fecha_inicio' => $arista->fecha_inicio->toDateString(),
                        'fecha_fin' => $arista->ultimoDiaVigente()?->toDateString(),
                    ]);
                if ($this->ciclos->creaCiclo((int) $validos['puesto_superior_id'], (int) $validos['puesto_subordinado_id'], $periodo->inicio, $finVigente, $aristas)) {
                    throw ValidationException::withMessages(['puesto_superior_id' => 'La relación generaría una jerarquía circular en al menos una fecha de su período. No se guardaron cambios.']);
                }
            }

            $relacion->cerrada_en = $cierre;
            $relacion->fill($validos)->save();

            return $relacion;
        }, 3);
    }
}

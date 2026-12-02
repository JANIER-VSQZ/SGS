<?php

namespace App\Services\Organigrama;

use App\Enums\TipoRelacion;
use App\Models\Organigrama\Empleado;
use App\Models\Organigrama\Puesto;
use App\Models\Organigrama\RelacionJerarquica;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * @phpstan-type RelacionVisible array{puesto_id: int, codigo: string, cargo: string, departamento: string, tipo: string, empleado: string|null, nivel: int, visible: bool, url?: string, fecha_inicio: string, fecha_fin: string|null}
 * @phpstan-type Nodo array{id: string, puesto_id: int, codigo: string, nivel: int, padre_referencia_id: int|null, cargo: string, departamento: string, departamento_id: int, descripcion: string|null, estado_actual: string, empleado_id: int|null, empleado: string|null, empleado_estado_actual: string|null, url?: string, empleado_url?: string|null, fotografia_url: string|null, vacante: bool, asignacion: array{fecha_inicio: string, fecha_fin: string|null, principal: bool}|null, superiores: list<RelacionVisible>, subordinados: list<RelacionVisible>}
 * @phpstan-type Conexion array{id: string, source: string, target: string, tipo: string, etiqueta: string, fecha_inicio: string, fecha_fin: string|null}
 */
class GeneradorOrganigramaService
{
    public function __construct(private ConsultaEstructuraService $consulta) {}

    /** @return array{fecha: string, nivel: int|null, niveles_disponibles: list<int>, departamento: array{id: int, nombre: string}|null, nodos: list<Nodo>, conexiones: list<Conexion>, resumen: array<string, int>} */
    public function generar(string $fecha, ?int $departamentoId = null, ?int $nivel = null, ?int $puestoEnfocadoId = null, bool $publico = false): array
    {
        $estructura = $this->consulta->consultar($fecha, $departamentoId, $puestoEnfocadoId);
        $puestos = $estructura['puestos'];
        $todos = $estructura['todos'];
        $relaciones = $estructura['relaciones'];
        [$niveles, $padres] = $this->jerarquia($todos, $relaciones);
        $nivelesDisponibles = array_values($puestos->map(fn (Puesto $puesto) => $niveles[$puesto->id])->unique()->sort()->all());
        if ($nivel !== null) {
            $puestos = $puestos->filter(fn (Puesto $puesto) => $niveles[$puesto->id] <= $nivel);
        }
        $internas = $relaciones->filter(fn (RelacionJerarquica $r) => $puestos->has($r->puesto_superior_id) && $puestos->has($r->puesto_subordinado_id));
        $externas = $relaciones->filter(fn (RelacionJerarquica $r) => $puestos->has($r->puesto_superior_id) !== $puestos->has($r->puesto_subordinado_id));
        $porSuperior = $relaciones->groupBy('puesto_superior_id');
        $porSubordinado = $relaciones->groupBy('puesto_subordinado_id');
        $fotos = [];

        $describir = function (RelacionJerarquica $r, string $campo) use ($todos, $puestos, $niveles, $publico): array {
            $otro = $todos[$r->{$campo}];

            return [
                'puesto_id' => $otro->id, 'codigo' => $otro->codigo, 'cargo' => $otro->cargo->nombre,
                'departamento' => $otro->departamento->nombre, 'tipo' => $r->tipo->etiqueta(),
                'empleado' => $otro->asignaciones->first()?->empleado->nombre_completo,
                'nivel' => $niveles[$otro->id],
                'visible' => $puestos->has($otro->id),
                ...($publico ? [] : ['url' => route('organigrama.puestos.show', $otro)]),
                'fecha_inicio' => $r->fecha_inicio->toDateString(), 'fecha_fin' => $r->fecha_fin?->toDateString(),
            ];
        };

        $nodos = array_values($puestos->map(function (Puesto $puesto) use (&$fotos, $porSuperior, $porSubordinado, $describir, $niveles, $padres, $publico): array {
            $asignacion = $puesto->asignaciones->first();
            $empleado = $asignacion?->empleado;
            if ($empleado && ! array_key_exists($empleado->id, $fotos)) {
                $fotos[$empleado->id] = $this->fotografia($empleado, $publico);
            }

            return [
                'id' => 'puesto-'.$puesto->id, 'puesto_id' => $puesto->id, 'codigo' => $puesto->codigo,
                'nivel' => $niveles[$puesto->id], 'padre_referencia_id' => $padres[$puesto->id] ?? null,
                'cargo' => $puesto->cargo->nombre, 'departamento' => $puesto->departamento->nombre,
                'departamento_id' => $puesto->departamento_id, 'descripcion' => $puesto->descripcion,
                'estado_actual' => $puesto->estado->value,
                'empleado_id' => $empleado?->id, 'empleado' => $empleado?->nombre_completo,
                'empleado_estado_actual' => $empleado?->estado->value,
                ...($publico ? [] : [
                    'url' => route('organigrama.puestos.show', $puesto),
                    'empleado_url' => $empleado ? route('organigrama.empleados.show', $empleado) : null,
                ]),
                'fotografia_url' => $empleado ? $fotos[$empleado->id] : null, 'vacante' => $asignacion === null,
                'asignacion' => $asignacion ? [
                    'fecha_inicio' => $asignacion->fecha_inicio->toDateString(),
                    'fecha_fin' => $asignacion->fecha_fin?->toDateString(), 'principal' => $asignacion->es_principal,
                ] : null,
                'superiores' => array_values(($porSubordinado[$puesto->id] ?? collect())->map(fn ($r) => $describir($r, 'puesto_superior_id'))->all()),
                'subordinados' => array_values(($porSuperior[$puesto->id] ?? collect())->map(fn ($r) => $describir($r, 'puesto_subordinado_id'))->all()),
            ];
        })->all());

        $conexiones = array_values($internas->map(fn (RelacionJerarquica $r) => [
            'id' => 'relacion-'.$r->id, 'source' => 'puesto-'.$r->puesto_superior_id,
            'target' => 'puesto-'.$r->puesto_subordinado_id, 'tipo' => $r->tipo->value,
            'etiqueta' => $r->tipo->etiqueta(), 'fecha_inicio' => $r->fecha_inicio->toDateString(),
            'fecha_fin' => $r->fecha_fin?->toDateString(),
        ])->all());

        $ocupados = count(array_filter($nodos, fn (array $nodo) => ! $nodo['vacante']));

        return [
            'fecha' => $fecha,
            'nivel' => $nivel, 'niveles_disponibles' => $nivelesDisponibles,
            'departamento' => $estructura['departamento'] ? ['id' => $estructura['departamento']->id, 'nombre' => $estructura['departamento']->nombre] : null,
            'nodos' => $nodos, 'conexiones' => $conexiones,
            'resumen' => [
                'puestos' => count($nodos), 'ocupados' => $ocupados, 'vacantes' => count($nodos) - $ocupados,
                'relaciones' => count($conexiones), 'conexiones_externas' => $externas->count(),
                'raices_visibles' => $puestos->keys()->diff($internas->pluck('puesto_subordinado_id'))->count(),
            ],
        ];
    }

    /**
     * @param  Collection<int, Puesto>  $puestos
     * @param  Collection<int, RelacionJerarquica>  $relaciones
     * @return array{array<int, int>, array<int, int>}
     */
    private function jerarquia(Collection $puestos, Collection $relaciones): array
    {
        $porSubordinado = $relaciones->groupBy('puesto_subordinado_id');
        $prioridad = [TipoRelacion::Directa->value => 0, TipoRelacion::Funcional->value => 1, TipoRelacion::Proyecto->value => 2];
        $padres = $hijos = $cola = [];
        $niveles = array_fill_keys($puestos->keys()->all(), 1);

        foreach ($puestos as $puesto) {
            $referencia = ($porSubordinado[$puesto->id] ?? collect())->sort(function (RelacionJerarquica $a, RelacionJerarquica $b) use ($puesto, $puestos, $prioridad): int {
                $superiorA = $puestos[$a->puesto_superior_id];
                $superiorB = $puestos[$b->puesto_superior_id];

                return ($prioridad[$a->tipo->value] <=> $prioridad[$b->tipo->value])
                    ?: (($superiorB->departamento_id === $puesto->departamento_id) <=> ($superiorA->departamento_id === $puesto->departamento_id))
                    ?: strnatcasecmp($superiorA->codigo, $superiorB->codigo)
                    ?: ($superiorA->id <=> $superiorB->id);
            })->first();
            if ($referencia === null) {
                $cola[] = $puesto->id;
            } else {
                $padres[$puesto->id] = $referencia->puesto_superior_id;
                $hijos[$referencia->puesto_superior_id][] = $puesto->id;
            }
        }

        // Compute before filtering so levels stay stable across departments and views.
        for ($indice = 0; $indice < count($cola); $indice++) {
            $padre = $cola[$indice];
            foreach ($hijos[$padre] ?? [] as $hijo) {
                $niveles[$hijo] = $niveles[$padre] + 1;
                $cola[] = $hijo;
            }
        }

        return [$niveles, $padres];
    }

    private function fotografia(Empleado $empleado, bool $publico): ?string
    {
        $ruta = $empleado->fotografia;

        if ($publico || ! $ruta || ! str_starts_with($ruta, 'empleados/') || str_contains($ruta, '..') || ! Storage::disk('local')->exists($ruta)) {
            return null;
        }

        return route('organigrama.empleados.fotografia', $empleado);
    }
}

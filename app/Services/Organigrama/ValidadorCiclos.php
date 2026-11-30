<?php

namespace App\Services\Organigrama;

/** Pure graph validation: no database, clock, or Eloquent dependency. */
class ValidadorCiclos
{
    /**
     * Dates must be ISO calendar dates. Every interval includes both endpoints.
     *
     * @param  iterable<array{puesto_superior_id:int, puesto_subordinado_id:int, fecha_inicio:string, fecha_fin:?string}>  $relaciones
     */
    public function creaCiclo(int $superior, int $subordinado, string $inicio, ?string $fin, iterable $relaciones): bool
    {
        if ($superior === $subordinado) {
            return true;
        }

        $adyacencias = [];
        foreach ($relaciones as $relacion) {
            $adyacencias[$relacion['puesto_superior_id']][] = $relacion;
        }

        // A path from the child back to the parent closes the proposed edge.
        // Carry the common interval through every edge, not just pairwise overlap.
        $cola = [[$subordinado, $inicio, $fin ?? '9999-12-31']];
        $visitados = [$subordinado => [[$inicio, $fin ?? '9999-12-31']]];

        for ($indice = 0; $indice < count($cola); $indice++) {
            [$actual, $desde, $hasta] = $cola[$indice];
            foreach ($adyacencias[$actual] ?? [] as $arista) {
                $comienzo = max($desde, $arista['fecha_inicio']);
                $final = min($hasta, $arista['fecha_fin'] ?? '9999-12-31');
                if ($comienzo > $final) {
                    continue;
                }

                $siguiente = $arista['puesto_subordinado_id'];
                if ($siguiente === $superior) {
                    return true;
                }

                // One visit per node would lose disjoint feasible date intervals.
                foreach ($visitados[$siguiente] ?? [] as [$vistoDesde, $vistoHasta]) {
                    if ($vistoDesde <= $comienzo && $vistoHasta >= $final) {
                        continue 2;
                    }
                }
                $visitados[$siguiente] = array_values(array_filter(
                    $visitados[$siguiente] ?? [],
                    fn (array $intervalo) => ! ($comienzo <= $intervalo[0] && $final >= $intervalo[1]),
                ));
                $visitados[$siguiente][] = [$comienzo, $final];
                $cola[] = [$siguiente, $comienzo, $final];
            }
        }

        return false;
    }
}

<?php

namespace Database\Factories\Solicitudes\Trabajos;

use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** @extends Factory<AsignacionTrabajo> */
class AsignacionTrabajoFactory extends Factory
{
    protected $model = AsignacionTrabajo::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trabajo_id' => TrabajoComunicacional::factory(),
            'usuario_id' => User::factory(),
            'asignado_por' => fn (array $atributos): int => (int) TrabajoComunicacional::query()
                ->whereKey($atributos['trabajo_id'])->firstOrFail()->iniciativa()->firstOrFail()->creado_por,
            'fecha_asignacion' => now()->subDay(),
            'fecha_desasignacion' => null,
            'es_responsable_principal' => false,
            'desasignado_por' => fn (array $atributos): ?int => isset($atributos['fecha_desasignacion'])
                ? (int) $atributos['asignado_por']
                : null,
            'motivo_desasignacion' => fn (array $atributos): ?string => isset($atributos['fecha_desasignacion'])
                ? 'Se reorganizó el equipo de cobertura.'
                : null,
        ];
    }

    public function activa(): static
    {
        return $this->state(['fecha_desasignacion' => null]);
    }

    public function principal(): static
    {
        return $this->state(['es_responsable_principal' => true]);
    }

    public function colaborador(): static
    {
        return $this->state(['es_responsable_principal' => false]);
    }

    public function desasignada(): static
    {
        return $this->state([
            'fecha_desasignacion' => fn (array $atributos): CarbonInterface => Date::parse($atributos['fecha_asignacion'])->addHour(),
        ]);
    }

    /**
     * Comprueba las asignaciones activas antes de cada inserción, incluso dentro de count().
     *
     * @param  Collection<int, AsignacionTrabajo>  $results
     */
    protected function store(Collection $results): void
    {
        DB::connection($this->connection)->transaction(function () use ($results): void {
            foreach ($results as $asignacion) {
                if ($asignacion->esAsignacionActiva()) {
                    $this->comprobarAsignacionActiva($asignacion);
                }

                parent::store(new Collection([$asignacion]));
            }
        });
    }

    private function comprobarAsignacionActiva(AsignacionTrabajo $asignacion): void
    {
        TrabajoComunicacional::on($this->connection)->whereKey($asignacion->trabajo_id)->lockForUpdate()->firstOrFail();

        $activas = AsignacionTrabajo::on($this->connection)->activas()->where('trabajo_id', $asignacion->trabajo_id);

        if ((clone $activas)->deUsuario((int) $asignacion->usuario_id)->exists()) {
            throw new InvalidArgumentException('El usuario ya tiene una asignación activa para este trabajo.');
        }

        if ($asignacion->es_responsable_principal && $activas->principales()->exists()) {
            throw new InvalidArgumentException('El trabajo ya tiene un responsable principal activo.');
        }
    }
}

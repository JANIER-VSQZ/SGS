<?php

namespace Database\Factories\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\OrigenIniciativa;
use App\Models\Solicitudes\Catalogos\Proyecto;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<IniciativaComunicacional> */
class IniciativaComunicacionalFactory extends Factory
{
    protected $model = IniciativaComunicacional::class;

    /**
     * La iniciativa base es parcial. Usa conSolicitud() o conPlanificacion() para añadir su origen.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => 'INI-'.Str::uuid(),
            'descripcion' => 'Actividad ficticia de intercambio con organizaciones comunitarias.',
            'creado_por' => User::factory(),
            'origen' => OrigenIniciativa::SOLICITUD,
            'proyecto_id' => Proyecto::factory(),
            'created_at' => now()->subWeeks(2),
            'nombre_actividad' => fake()->randomElement([
                'Taller de seguridad alimentaria', 'Mesa de diálogo sobre derechos humanos',
                'Encuentro de gestión del riesgo', 'Jornada sobre adaptación climática',
            ]),
            'objetivo_comunicacional' => 'Difundir los resultados de la actividad y facilitar la participación comunitaria.',
        ];
    }

    public function deSolicitud(): static
    {
        return $this->state(['origen' => OrigenIniciativa::SOLICITUD]);
    }

    public function dePlanificacion(): static
    {
        return $this->state(['origen' => OrigenIniciativa::PLANIFICACION]);
    }

    public function institucional(): static
    {
        return $this->state(['proyecto_id' => null]);
    }

    public function conSolicitud(?SolicitudFactory $solicitud = null): static
    {
        return $this->deSolicitud()->has($solicitud ?? SolicitudFactory::new(), 'solicitud');
    }

    public function conPlanificacion(?PlanificacionComunicacionalFactory $planificacion = null): static
    {
        return $this->dePlanificacion()->has($planificacion ?? PlanificacionComunicacionalFactory::new(), 'planificacion');
    }
}

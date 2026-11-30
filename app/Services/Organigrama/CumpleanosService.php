<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\Departamento;
use App\Models\Organigrama\Empleado;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class CumpleanosService
{
    public const MESES = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    public function calendario(int $anio, int $mes, string $vista, ?int $departamentoId = null): array
    {
        $hoy = CarbonImmutable::today();
        $personas = $this->personas($departamentoId, $hoy);
        $celebraciones = $personas->flatMap(fn (Empleado $e) => $this->eventos($e, $anio));
        $meses = [];
        foreach ($vista === 'anual' ? range(1, 12) : [$mes] as $numero) {
            $inicio = CarbonImmutable::create($anio, $numero, 1)->startOfDay();
            $eventos = $celebraciones->where('mes', $numero)->sortBy(['dia', 'nombre', 'tipo', 'id'])->values();
            $porDia = $eventos->groupBy('dia');
            $primero = $inicio->startOfWeek();
            $dias = [];
            for ($i = 0; $i < 42; $i++) {
                $dia = $primero->addDays($i);
                $dias[] = ['fecha' => $dia->toDateString(), 'dia' => $dia->day, 'del_mes' => $dia->month === $numero,
                    'hoy' => $dia->isSameDay($hoy), 'eventos' => $dia->month === $numero ? ($porDia[$dia->day] ?? collect())->all() : []];
            }
            $meses[] = ['numero' => $numero, 'nombre' => self::MESES[$numero], 'dias' => $dias, 'eventos' => $eventos->all()];
        }

        $eventosVisibles = collect($meses)->flatMap(fn ($m) => $m['eventos']);

        return ['anio' => $anio, 'mes' => $mes, 'vista' => $vista, 'referencia' => $hoy->toDateString(),
            'departamento' => $departamentoId ? Departamento::findOrFail($departamentoId)->only(['id', 'nombre']) : null,
            'meses' => $meses, 'total' => $eventosVisibles->count(),
            'totales' => ['cumpleanos' => $eventosVisibles->where('tipo', 'cumpleanos')->count(), 'aniversarios' => $eventosVisibles->where('tipo', 'aniversario')->count()],
            'proximos' => $this->proximosDesde($personas, $hoy, true)];
    }

    public function proximos(?int $departamentoId = null): array
    {
        $hoy = CarbonImmutable::today();

        return $this->proximosDesde($this->personas($departamentoId, $hoy), $hoy);
    }

    private function personas(?int $departamentoId, CarbonImmutable $hoy): Collection
    {
        return Empleado::activos()
            ->when($departamentoId, fn (Builder $q) => $q->whereHas('asignaciones', fn (Builder $a) => $a->vigentesEn($hoy)
                ->whereHas('puesto', fn (Builder $p) => $p->where('departamento_id', $departamentoId))))
            ->with(['asignaciones' => fn (HasMany $q) => $q->vigentesEn($hoy)->with('puesto.departamento:id,nombre')])
            ->orderBy('apellidos')->orderBy('nombres')->orderBy('id')->get(['id', 'nombres', 'apellidos', 'fecha_nacimiento', 'fecha_ingreso', 'fotografia']);
    }

    private function eventos(Empleado $empleado, int $anio, bool $incluirAniversarios = true): array
    {
        $eventos = [];
        if ($empleado->fecha_nacimiento !== null) {
            $eventos[] = $this->evento($empleado, $empleado->fecha_nacimiento, $anio, 'cumpleanos');
        }
        if ($incluirAniversarios && $empleado->fecha_ingreso !== null && $anio > $empleado->fecha_ingreso->year) {
            $eventos[] = $this->evento($empleado, $empleado->fecha_ingreso, $anio, 'aniversario');
        }

        return $eventos;
    }

    private function evento(Empleado $empleado, CarbonImmutable $origen, int $anio, string $tipo): array
    {
        $ajustado = $origen->month === 2 && $origen->day === 29 && ! CarbonImmutable::create($anio, 1, 1)->isLeapYear();
        $fecha = CarbonImmutable::create($anio, $origen->month, $ajustado ? 28 : $origen->day)->startOfDay();
        $anios = $tipo === 'aniversario' ? $anio - $origen->year : null;
        $foto = $empleado->fotografia;
        $fotografia = $foto && str_starts_with($foto, 'empleados/') && ! str_contains($foto, '..') && Storage::disk('local')->exists($foto)
            ? route('organigrama.empleados.fotografia', $empleado) : null;

        return ['id' => $empleado->id, 'nombre' => $empleado->nombre_completo, 'fecha' => $fecha->toDateString(),
            'tipo' => $tipo, 'anios' => $anios, 'etiqueta' => $tipo === 'aniversario' ? 'Aniversario laboral · '.$anios.($anios === 1 ? ' año' : ' años') : 'Cumpleaños',
            'mes' => $fecha->month, 'dia' => $fecha->day, 'ajustado' => $ajustado,
            'departamentos' => $empleado->asignaciones->map(fn ($a) => $a->puesto->departamento->nombre)->unique()->sort()->values()->all(),
            'url' => route('organigrama.empleados.show', $empleado), 'fotografia_url' => $fotografia];
    }

    private function proximosDesde(Collection $personas, CarbonImmutable $hoy, bool $incluirAniversarios = false): array
    {
        return $personas->flatMap(fn (Empleado $e) => array_merge(
            $this->eventos($e, $hoy->year, $incluirAniversarios),
            $this->eventos($e, $hoy->year + 1, $incluirAniversarios)
        ))->filter(fn ($evento) => $evento['fecha'] >= $hoy->toDateString())->map(function (array $evento) use ($hoy) {
            $evento['en_dias'] = (int) $hoy->diffInDays(CarbonImmutable::parse($evento['fecha']));

            return $evento;
        })->where('en_dias', '<=', 30)->sortBy(['fecha', 'nombre', 'tipo', 'id'])->values()->all();
    }
}

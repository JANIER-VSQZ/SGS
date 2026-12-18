<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\Departamento;
use App\Models\Organigrama\Empleado;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * @phpstan-type Evento array{id: int, nombre: string, fecha: string, tipo: string, anios: int|null, etiqueta: string, mes: int, dia: int, ajustado: bool, departamentos: list<string>, url: string, fotografia_url: string|null, en_dias?: int}
 * @phpstan-type Dia array{fecha: string, dia: int, del_mes: bool, hoy: bool, eventos: list<Evento>}
 * @phpstan-type Mes array{numero: int, nombre: string, dias: list<Dia>, eventos: list<Evento>}
 */
class CumpleanosService
{
    public const MESES = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    /** @return array{anio: int, mes: int, vista: string, referencia: string, departamento: array<string, mixed>|null, meses: list<Mes>, total: int, totales: array{cumpleanos: int, aniversarios: int}, proximos: list<Evento>} */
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
                    'hoy' => $dia->isSameDay($hoy), 'eventos' => $dia->month === $numero ? array_values(($porDia[$dia->day] ?? null)?->all() ?? []) : []];
            }
            $meses[] = ['numero' => $numero, 'nombre' => self::MESES[$numero], 'dias' => $dias, 'eventos' => array_values($eventos->all())];
        }

        $eventosVisibles = collect($meses)->flatMap(fn ($m) => $m['eventos']);

        return ['anio' => $anio, 'mes' => $mes, 'vista' => $vista, 'referencia' => $hoy->toDateString(),
            'departamento' => $departamentoId ? Departamento::findOrFail($departamentoId)->only(['id', 'nombre']) : null,
            'meses' => $meses, 'total' => $eventosVisibles->count(),
            'totales' => ['cumpleanos' => $eventosVisibles->where('tipo', 'cumpleanos')->count(), 'aniversarios' => $eventosVisibles->where('tipo', 'aniversario')->count()],
            'proximos' => $this->proximosDesde($personas, $hoy, true)];
    }

    /** @return list<Evento> */
    public function proximos(?int $departamentoId = null): array
    {
        $hoy = CarbonImmutable::today();

        return $this->proximosDesde($this->personas($departamentoId, $hoy), $hoy);
    }

    /** @return list<string> */
    public function nombresCumpleanosEn(CarbonImmutable $fecha): array
    {
        return array_values(Empleado::query()->activos()
            ->whereMonth('fecha_nacimiento', $fecha->month)
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get(['id', 'nombres', 'apellidos', 'fecha_nacimiento'])
            ->filter(fn (Empleado $empleado): bool => $this->esCumpleanosEn($empleado, $fecha))
            ->map(fn (Empleado $empleado): string => $empleado->nombre_completo)
            ->all());
    }

    public function esCumpleanosEn(Empleado $empleado, CarbonImmutable $fecha): bool
    {
        $nacimiento = $empleado->fecha_nacimiento;

        return $nacimiento !== null
            && $this->fechaCelebracion($nacimiento, $fecha->year)->isSameDay($fecha);
    }

    private function fechaCelebracion(CarbonImmutable $origen, int $anio): CarbonImmutable
    {
        $primerDia = CarbonImmutable::create($anio, $origen->month, 1)->startOfDay();

        return $primerDia->addDays(min($origen->day, $primerDia->daysInMonth) - 1);
    }

    /** @return Collection<int, Empleado> */
    private function personas(?int $departamentoId, CarbonImmutable $hoy): Collection
    {
        return Empleado::activos()
            ->when($departamentoId, fn (Builder $q) => $q->whereHas('asignaciones', fn (Builder $a) => $a->vigentesEn($hoy)
                ->whereHas('puesto', fn (Builder $p) => $p->where('departamento_id', $departamentoId))))
            ->with(['asignaciones' => fn (HasMany $q) => $q->vigentesEn($hoy)->with('puesto.departamento:id,nombre')])
            ->orderBy('apellidos')->orderBy('nombres')->orderBy('id')->get(['id', 'nombres', 'apellidos', 'fecha_nacimiento', 'fecha_ingreso', 'fotografia']);
    }

    /** @return list<Evento> */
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

    /**
     * @param  'cumpleanos'|'aniversario'  $tipo
     * @return Evento
     */
    private function evento(Empleado $empleado, CarbonImmutable $origen, int $anio, string $tipo): array
    {
        $fecha = $this->fechaCelebracion($origen, $anio);
        $ajustado = $fecha->day !== $origen->day;
        $anios = $tipo === 'aniversario' ? $anio - $origen->year : null;
        $foto = $empleado->fotografia;
        $fotografia = $foto && str_starts_with($foto, 'empleados/') && ! str_contains($foto, '..') && Storage::disk('local')->exists($foto)
            ? route('organigrama.empleados.fotografia', $empleado) : null;

        return ['id' => $empleado->id, 'nombre' => $empleado->nombre_completo, 'fecha' => $fecha->toDateString(),
            'tipo' => $tipo, 'anios' => $anios, 'etiqueta' => $tipo === 'aniversario' ? 'Aniversario laboral · '.$anios.($anios === 1 ? ' año' : ' años') : 'Cumpleaños',
            'mes' => $fecha->month, 'dia' => $fecha->day, 'ajustado' => $ajustado,
            'departamentos' => array_values($empleado->asignaciones->map(fn ($a) => $a->puesto->departamento->nombre)->unique()->sort()->all()),
            'url' => route('organigrama.empleados.show', $empleado), 'fotografia_url' => $fotografia];
    }

    /**
     * @param  Collection<int, Empleado>  $personas
     * @return list<Evento>
     */
    private function proximosDesde(Collection $personas, CarbonImmutable $hoy, bool $incluirAniversarios = false): array
    {
        return array_values($personas->flatMap(fn (Empleado $e) => array_merge(
            $this->eventos($e, $hoy->year, $incluirAniversarios),
            $this->eventos($e, $hoy->year + 1, $incluirAniversarios)
        ))->filter(fn ($evento) => $evento['fecha'] >= $hoy->toDateString())->map(function (array $evento) use ($hoy) {
            $evento['en_dias'] = (int) $hoy->diffInDays(CarbonImmutable::parse($evento['fecha']));

            return $evento;
        })->where('en_dias', '<=', 30)->sortBy(['fecha', 'nombre', 'tipo', 'id'])->all());
    }
}

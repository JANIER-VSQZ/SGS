<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\DepartamentoGeografico;
use App\Models\Organigrama\Empleado;
use App\Models\Organigrama\Municipio;
use App\Models\Organigrama\Parentesco;
use App\Models\Organigrama\Sede;
use App\Models\Organigrama\TipoVinculacion;
use App\Models\Solicitudes\Catalogos\Proyecto;
use Illuminate\Database\Eloquent\Collection;

class OpcionesEmpleado
{
    /** @return array{departamentosGeograficos: Collection<int, DepartamentoGeografico>, municipios: Collection<int, Municipio>, sedes: Collection<int, Sede>, tiposVinculacion: Collection<int, TipoVinculacion>, parentescos: Collection<int, Parentesco>, proyectos: Collection<int, Proyecto>} */
    public function paraFormulario(?Empleado $empleado = null): array
    {
        return [
            'departamentosGeograficos' => DepartamentoGeografico::orderBy('nombre')->get(),
            'municipios' => Municipio::orderBy('nombre')->get(),
            'sedes' => Sede::with('municipio')->orderBy('nombre')->get(),
            'tiposVinculacion' => TipoVinculacion::orderBy('nombre')->get(),
            'parentescos' => Parentesco::orderBy('nombre')->get(),
            'proyectos' => Proyecto::query()->asignablesA($empleado)->orderBy('nombre')->orderBy('id')->get(['id', 'nombre', 'activo']),
        ];
    }
}

@php
    $camposResidencia = ['departamento_geografico_id' => 'Departamento geográfico de residencia', 'municipio_residencia_id' => 'Municipio de residencia'];
    $municipioActual = old($prefijoClave.'municipio_residencia_id', $municipioId);
    $departamentoActual = old($prefijoClave.'departamento_geografico_id',
        is_scalar($municipioActual) ? $municipios->firstWhere('id', $municipioActual)?->departamento_id : null);
    $seleccionResidencia = ['departamento_geografico_id' => $departamentoActual, 'municipio_residencia_id' => $municipioActual];
@endphp

<div class="grid gap-4 sm:col-span-2 sm:grid-cols-2" data-residencia-selects>
    @foreach($camposResidencia as $campo => $etiqueta)
        @php
            $esDepartamento = $campo === 'departamento_geografico_id';
            $claveCampo = $prefijoClave.$campo;
            $idCampo = str_replace('.', '-', $claveCampo);
            $nombreCampo = $prefijoNombre === '' ? $campo : $prefijoNombre.'['.$campo.']';
            $seleccion = $seleccionResidencia[$campo];
        @endphp
        <div>
            <label for="{{ $idCampo }}" class="form-label">{{ $etiqueta }} @if($residenciaObligatoria ?? false)<span class="text-green-ink" aria-hidden="true">*</span>@endif</label>
            <select id="{{ $idCampo }}" name="{{ $nombreCampo }}" class="form-input"
                @if($esDepartamento) data-departamento-select @else data-municipio-select @endif
                @required($residenciaObligatoria ?? false) aria-invalid="{{ $errors->has($claveCampo) ? 'true' : 'false' }}" aria-describedby="{{ $idCampo }}-error">
                <option value="">{{ $esDepartamento ? 'Seleccione un departamento' : 'Seleccione un municipio' }}</option>
                @foreach($esDepartamento ? $departamentosGeograficos : $municipios as $opcion)
                    <option value="{{ $opcion->id }}"
                        @unless($esDepartamento) data-departamento="{{ $opcion->departamento_id }}" @endunless
                        @selected(is_scalar($seleccion) && (string) $seleccion === (string) $opcion->id)>{{ $opcion->nombre }}</option>
                @endforeach
            </select>
            <p id="{{ $idCampo }}-error" class="mt-1 text-xs text-destructive">@error($claveCampo){{ $message }}@enderror</p>
        </div>
    @endforeach
</div>

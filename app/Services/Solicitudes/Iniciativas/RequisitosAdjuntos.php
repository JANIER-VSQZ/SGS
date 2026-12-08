<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\AmbitoArchivo;
use App\Enums\Solicitudes\EtapaRequeridaArchivo;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Archivos\IniciativaArchivo;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Database\Eloquent\Collection as ModelCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator as Validador;
use Illuminate\Validation\Validator;

class RequisitosAdjuntos
{
    /** @param list<int> $servicios
     * @return ModelCollection<int, TipoServicioUsoArchivo>
     */
    public function paraServicios(array $servicios): ModelCollection
    {
        return TipoServicioUsoArchivo::query()
            ->with('usoArchivo')
            ->whereIn('tipo_servicio_id', $servicios)
            ->where('etapa_requerida', EtapaRequeridaArchivo::ENVIO)
            ->whereIn('ambito', [AmbitoArchivo::INICIATIVA, AmbitoArchivo::TRABAJO])
            ->whereRelation('usoArchivo', 'activo', true)
            ->get();
    }

    /** @return ModelCollection<int, TipoServicioUsoArchivo> */
    public function paraEntregable(
        TrabajoComunicacional $trabajo,
        ?EtapaRequeridaArchivo $etapa = null,
    ): ModelCollection {
        $query = TipoServicioUsoArchivo::query()
            ->with('usoArchivo')
            ->where('tipo_servicio_id', $trabajo->tipo_servicio_id)
            ->where('ambito', AmbitoArchivo::ENTREGABLE->value)
            ->whereRelation('usoArchivo', 'activo', true);

        if ($etapa !== null) {
            $query->where('etapa_requerida', $etapa->value);
        }

        return $query->get();
    }

    /** @param array<string, mixed> $datos */
    public function validar(Validator $validator, array $datos, ?IniciativaComunicacional $iniciativa): void
    {
        $tipos = array_map('intval', array_column($datos['trabajos'], 'tipo_servicio_id'));
        $requisitos = $this->paraServicios($tipos);
        $general = $requisitos->where('ambito', AmbitoArchivo::INICIATIVA);
        $iniciativa?->loadMissing(['asociacionesArchivos.archivo', 'trabajos.asociacionesArchivos.archivo']);
        $this->validarGrupo(
            $validator,
            'archivos',
            $datos['archivos'] ?? [],
            $general,
            collect($iniciativa?->asociacionesArchivos->all()),
            $datos['archivos_eliminados'] ?? [],
        );
        $todos = $datos['archivos'] ?? [];
        $trabajos = $iniciativa?->trabajos->keyBy('id');

        foreach ($datos['trabajos'] as $indice => $trabajo) {
            $nuevos = $trabajo['archivos'] ?? [];
            $todos = [...$todos, ...$nuevos];
            $actual = $trabajos?->get($trabajo['id'] ?? 0);
            $this->validarGrupo(
                $validator,
                "trabajos.$indice.archivos",
                $nuevos,
                $requisitos->where('ambito', AmbitoArchivo::TRABAJO)->where('tipo_servicio_id', (int) $trabajo['tipo_servicio_id']),
                collect($actual?->asociacionesArchivos->all()),
                $trabajo['archivos_eliminados'] ?? [],
            );
        }

        $this->validarLimitesCarga($validator, $todos);
    }

    /**
     * @param  list<array{uso_archivo_id: int|string, archivo?: UploadedFile|null, url_externa?: string|null}>  $nuevos
     * @param  Collection<int, TipoServicioUsoArchivo>  $requisitos
     * @param  Collection<int, covariant IniciativaArchivo|TrabajoArchivo|EntregableArchivo>  $existentes
     * @param  list<int|string>  $eliminados
     */
    private function validarGrupo(
        Validator $validator,
        string $campo,
        array $nuevos,
        Collection $requisitos,
        Collection $existentes,
        array $eliminados,
        bool $validarMinimos = true,
    ): void {
        $porUso = $requisitos->groupBy('uso_archivo_id');
        $idsEliminados = array_map('intval', $eliminados);
        $conservados = $existentes->reject(
            fn (IniciativaArchivo|TrabajoArchivo|EntregableArchivo $adjunto): bool => in_array($adjunto->id, $idsEliminados, true),
        );
        $nuevosPorUso = collect($nuevos)->countBy('uso_archivo_id');

        foreach ($nuevos as $indice => $adjunto) {
            $uso = $porUso->get((int) $adjunto['uso_archivo_id']);
            if ($uso === null) {
                $validator->errors()->add("$campo.$indice.uso_archivo_id", 'Selecciona un uso de archivo admitido para estos servicios.');

                continue;
            }

            if (! empty($adjunto['url_externa']) && $uso->contains('permite_enlace_externo', false)) {
                $validator->errors()->add("$campo.$indice.url_externa", 'Este uso requiere un archivo físico.');
            }

            $archivo = $adjunto['archivo'] ?? null;
            if ($archivo instanceof UploadedFile) {
                $this->validarFormato($validator, "$campo.$indice.archivo", $archivo, $uso);
            }
        }

        foreach ($requisitos as $regla) {
            $nuevosDeUso = $nuevosPorUso->get($regla->uso_archivo_id, 0);
            $cantidad = $conservados->where('uso_archivo_id', $regla->uso_archivo_id)->count() + $nuevosDeUso;
            $nombre = $regla->usoArchivo->nombre;
            if ($validarMinimos && $cantidad < $regla->cantidad_minima) {
                $validator->errors()->add($campo, "Agrega al menos {$regla->cantidad_minima} adjunto(s) de tipo «{$nombre}».");
            }
            if ($nuevosDeUso > 0 && $regla->cantidad_maxima !== null && $cantidad > $regla->cantidad_maxima) {
                $validator->errors()->add($campo, "Se permiten hasta {$regla->cantidad_maxima} adjunto(s) de tipo «{$nombre}».");
            }
        }
    }

    /** @param Collection<int, TipoServicioUsoArchivo> $requisitos */
    private function validarFormato(Validator $validator, string $campo, UploadedFile $archivo, Collection $requisitos): void
    {
        $extension = strtolower($archivo->getClientOriginalExtension());
        $mime = $archivo->getMimeType();
        if (Validador::make(['archivo' => $archivo], ['archivo' => "mimes:$extension"])->fails()) {
            $validator->errors()->add($campo, 'La extensión no coincide con el contenido del archivo.');
        }

        foreach ($requisitos as $regla) {
            if ($regla->tamano_maximo_bytes !== null && $archivo->getSize() > $regla->tamano_maximo_bytes) {
                $validator->errors()->add($campo, 'El archivo supera el tamaño permitido para este uso.');
            }
            $formatos = $regla->formatos_permitidos;
            if ($formatos !== null && ! in_array($mime, $formatos, true) && ! in_array($extension, $formatos, true)) {
                $validator->errors()->add($campo, 'El formato no está permitido para este uso.');
            }
        }
    }

    /**
     * @param  list<array{uso_archivo_id: int|string, archivo?: UploadedFile|null, url_externa?: string|null}>  $nuevos
     * @param  list<int|string>  $eliminados
     */
    public function validarEntregable(
        Validator $validator,
        TrabajoComunicacional $trabajo,
        ?EntregableTrabajo $entregable,
        array $nuevos = [],
        array $eliminados = [],
        bool $validarMinimos = false,
    ): void {
        $reglas = $this->paraEntregable(
            $trabajo,
            $validarMinimos ? EtapaRequeridaArchivo::ENTREGA : null,
        );
        if ($validarMinimos) {
            $reglas->where('etapa_requerida', EtapaRequeridaArchivo::ENTREGA->value);
        }

        $existentes = collect($entregable?->asociacionesArchivos()
            ->whereDoesntHave('versionSiguiente')->get()->all() ?? []);
        $idsEliminados = array_values(array_unique(array_map('intval', $eliminados)));

        if (array_diff($idsEliminados, $existentes->pluck('id')->all()) !== []) {
            $validator->errors()->add(
                'archivos_eliminados',
                'Solo puedes retirar adjuntos vigentes de este entregable.',
            );

            return;
        }

        if ($existentes->count() - count($idsEliminados) + count($nuevos) === 0) {
            $validator->errors()->add('archivos', 'Agrega al menos un archivo o enlace.');
        }

        $this->validarGrupo(
            $validator,
            'archivos',
            $nuevos,
            $reglas,
            $existentes,
            $idsEliminados,
            $validarMinimos,
        );

        $this->validarLimitesCarga($validator, $nuevos);
    }

    /** @param list<array{archivo?: UploadedFile|null}> $adjuntos */
    private function validarLimitesCarga(Validator $validator, array $adjuntos): void
    {
        $bytes = array_sum(array_map(
            fn (array $adjunto): int => (int) ($adjunto['archivo'] ?? null)?->getSize(),
            $adjuntos,
        ));

        if ($bytes > config('iniciativas.adjuntos.max_total_kb') * 1024) {
            $validator->errors()->add('archivos', 'Los archivos nuevos superan el límite total de carga.');
        }

        if (count($adjuntos) > config('iniciativas.adjuntos.max_archivos')) {
            $validator->errors()->add('archivos', 'La cantidad total de adjuntos nuevos supera el límite permitido.');
        }
    }
}

<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\Empleado;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class EmpleadoService
{
    public function __construct(private RegistroOrganizacionalService $registros) {}

    /** @param array<string, mixed> $datos */
    public function guardar(Empleado $empleado, array $datos, ?UploadedFile $foto = null, bool $eliminarFoto = false): Empleado
    {
        $correos = $datos['correos'] ?? [];
        $telefonos = $datos['telefonos'] ?? [];
        $contactos = $datos['contactos_emergencia'] ?? [];
        $proyectos = $datos['proyecto_ids'] ?? (array_key_exists('proyectos_presentes', $datos) ? [] : null);
        $sincronizarCorreos = ! $empleado->exists || array_key_exists('correos_presentes', $datos);
        $sincronizarTelefonos = ! $empleado->exists || array_key_exists('telefonos_presentes', $datos);
        $sincronizarContactos = array_key_exists('contactos_presentes', $datos) || array_key_exists('contactos_emergencia', $datos);
        unset($datos['correos'], $datos['telefonos'], $datos['contactos_emergencia'], $datos['departamento_geografico_id'],
            $datos['correos_presentes'], $datos['telefonos_presentes'], $datos['contactos_presentes'], $datos['proyecto_ids'], $datos['proyectos_presentes']);

        $anterior = $empleado->fotografia;
        $nueva = null;
        $disco = Storage::disk('local');

        if ($foto !== null) {
            $nueva = $disco->putFile('empleados', $foto);

            if ($nueva === false) {
                throw ValidationException::withMessages(['fotografia' => 'No fue posible guardar la fotografía. Revise el espacio y los permisos de almacenamiento.']);
            }
        }

        if ($nueva !== null || $eliminarFoto) {
            $datos['fotografia'] = $nueva;
        }

        try {
            $empleado = DB::transaction(function () use ($empleado, $datos, $correos, $telefonos, $contactos, $proyectos, $sincronizarCorreos, $sincronizarTelefonos, $sincronizarContactos): Empleado {
                if (! $empleado->exists) {
                    $empleado = clone $empleado;
                }

                if (($sincronizarContactos || $proyectos !== null) && $empleado->exists) {
                    $empleado->newQuery()->lockForUpdate()->findOrFail($empleado->getKey());
                }

                $this->registros->guardar($empleado, $datos);

                if ($sincronizarCorreos) {
                    $empleado->correos()->delete();
                    foreach ($correos as $correo) {
                        $empleado->correos()->create($correo);
                    }
                }

                if ($sincronizarTelefonos) {
                    $empleado->telefonos()->delete();
                    foreach ($telefonos as $telefono) {
                        $empleado->telefonos()->create($telefono);
                    }
                }

                if ($sincronizarContactos) {
                    $this->guardarContactos($empleado, $contactos);
                }

                if ($proyectos !== null) {
                    $empleado->proyectos()->sync($proyectos);
                }

                return $empleado;
            }, 3);
        } catch (Throwable $exception) {
            if ($nueva !== null) {
                $disco->delete($nueva);
            }

            throw $exception;
        }

        // The previous file is removed only after the database commit succeeds.
        if (($nueva !== null || $eliminarFoto) && $anterior && $anterior !== $empleado->fotografia) {
            if (! $disco->delete($anterior)) {
                Log::warning('No se pudo retirar la fotografía anterior de un empleado.', ['empleado_id' => $empleado->id]);
            }
        }

        return $empleado;
    }

    /** @param array<array-key, array{id?: int|string, telefonos?: array<array-key, array{numero: string, es_principal?: bool|int|string}>, ...}> $contactos */
    private function guardarContactos(Empleado $empleado, array $contactos): void
    {
        $actuales = $empleado->contactosEmergencia()->get()->keyBy('id');
        $enviados = collect($contactos);
        $porEditar = $enviados->filter(fn ($contacto) => isset($contacto['id']))->keyBy('id');

        if ($porEditar->keys()->diff($actuales->keys())->isNotEmpty()) {
            throw ValidationException::withMessages([
                'contactos_emergencia' => 'Uno de los contactos cambió mientras lo editabas. Recarga el formulario e inténtalo de nuevo.',
            ]);
        }

        $empleado->contactosEmergencia()->reorder()->whereNotIn('id', $porEditar->keys())->delete();
        // Compactar las prioridades en orden ascendente evita colisiones con el índice único.
        $ordenados = $actuales->keys()->intersect($porEditar->keys())
            ->map(fn ($id) => $porEditar->get($id))
            ->concat($enviados->reject(fn ($contacto) => isset($contacto['id'])));

        foreach (array_values($ordenados->all()) as $indice => $datos) {
            $contacto = $actuales->get($datos['id'] ?? 0) ?? $empleado->contactosEmergencia()->make();
            $contacto->fill(Arr::except($datos, ['id', 'telefonos', 'departamento_geografico_id']));
            $contacto->prioridad = $indice + 1;
            $contacto->save();

            $telefonos = $datos['telefonos'] ?? [];
            $contacto->telefonos()->reorder()->whereNotIn('numero', array_column($telefonos, 'numero'))->delete();

            foreach ($telefonos as $telefono) {
                $contacto->telefonos()->updateOrCreate(
                    ['numero' => $telefono['numero']],
                    ['es_principal' => (bool) ($telefono['es_principal'] ?? false)],
                );
            }
        }
    }
}

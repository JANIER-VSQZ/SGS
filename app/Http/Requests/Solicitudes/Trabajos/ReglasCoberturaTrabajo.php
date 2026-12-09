<?php

declare(strict_types=1);

namespace App\Http\Requests\Solicitudes\Trabajos;

use App\Http\Requests\Solicitudes\Iniciativas\ReglasCamposIniciativa;
use App\Models\Solicitudes\Catalogos\ModalidadCobertura;
use App\Models\Solicitudes\Catalogos\TipoCobertura;
use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use Illuminate\Validation\Rule;

class ReglasCoberturaTrabajo
{
    /** @return array<string, list<mixed>> */
    public static function para(string $campo, ?DetalleCobertura $actual, ?ModalidadCobertura $modalidad, bool $creando): array
    {
        $tiposActuales = array_values($actual?->tiposCobertura->map(fn (TipoCobertura $tipo): int => $tipo->id)->all() ?? []);

        return [
            $campo => ['required', Rule::array([
                'fecha_inicio_evento', 'fecha_fin_actividad', 'municipio_id', 'modalidad_id', 'publico_participante',
                'entidades_participantes', 'fecha_limite_cobertura', 'requiere_transporte', 'requiere_hospedaje',
                'requerimientos_especiales', 'lugar_evento', 'direccion', 'enlace_ubicacion', 'enlace_reunion_virtual',
                'tipos_cobertura', 'momentos_clave', 'vocerias', 'personas_testimonios',
            ])],
            "$campo.fecha_inicio_evento" => ReglasCamposIniciativa::fecha(true),
            "$campo.fecha_fin_actividad" => [...ReglasCamposIniciativa::fecha(), "after_or_equal:$campo.fecha_inicio_evento"],
            "$campo.fecha_limite_cobertura" => ReglasCamposIniciativa::fecha(),
            "$campo.modalidad_id" => ['required', 'integer', ReglasCamposIniciativa::activo('modalidades_cobertura', $actual?->modalidad_id)],
            "$campo.publico_participante" => ['required', 'integer', 'min:0', 'max:4294967295'],
            "$campo.entidades_participantes" => ReglasCamposIniciativa::texto(),
            "$campo.requiere_transporte" => ['sometimes', 'boolean'],
            "$campo.requiere_hospedaje" => ['sometimes', 'boolean'],
            "$campo.requerimientos_especiales" => ReglasCamposIniciativa::texto(),
            "$campo.tipos_cobertura" => ['sometimes', 'array', 'list', 'max:50'],
            "$campo.tipos_cobertura.*" => ['required', 'integer', ReglasCamposIniciativa::activo('tipos_cobertura', $tiposActuales)],
            ...self::reglasUbicacionCobertura($campo, $modalidad),
            ...self::reglasMomentosClave("$campo.momentos_clave", $creando),
            ...self::reglasVocerias("$campo.vocerias", $creando),
            ...self::reglasTestimonios("$campo.personas_testimonios", $creando),
        ];
    }

    /** @return array<string, list<mixed>> */
    private static function reglasUbicacionCobertura(string $campo, ?ModalidadCobertura $modalidad): array
    {
        $sinSede = Rule::prohibitedIf($modalidad?->permiteSede() === false);
        $sinReunionVirtual = Rule::prohibitedIf($modalidad?->permiteReunionVirtual() === false);

        return [
            "$campo.municipio_id" => [$sinSede, 'nullable', 'integer', Rule::exists('municipios', 'id')],
            "$campo.lugar_evento" => [$sinSede, ...ReglasCamposIniciativa::texto(255)],
            "$campo.direccion" => [$sinSede, ...ReglasCamposIniciativa::texto()],
            "$campo.enlace_ubicacion" => [$sinSede, 'nullable', 'url:http,https', 'max:2048'],
            "$campo.enlace_reunion_virtual" => [$sinReunionVirtual, 'nullable', 'url:http,https', 'max:2048'],
        ];
    }

    /** @return array<string, list<mixed>> */
    private static function reglasMomentosClave(string $campo, bool $creando): array
    {
        $momento = "$campo.*";

        return [
            $campo => ['sometimes', 'array', 'list', 'max:20'],
            $momento => ['required', 'array:id,nombre,descripcion,fecha_inicio,fecha_fin'],
            "$momento.id" => ReglasCamposIniciativa::idDetalle($creando),
            "$momento.nombre" => ['required', 'string', 'max:150'],
            "$momento.descripcion" => ReglasCamposIniciativa::texto(),
            "$momento.fecha_inicio" => [...ReglasCamposIniciativa::fecha(), "required_with:$momento.fecha_fin"],
            "$momento.fecha_fin" => [...ReglasCamposIniciativa::fecha(), "after_or_equal:$momento.fecha_inicio"],
        ];
    }

    /** @return array<string, list<mixed>> */
    private static function reglasVocerias(string $campo, bool $creando): array
    {
        $voceria = "$campo.*";

        return [
            $campo => ['sometimes', 'array', 'list', 'max:20'],
            $voceria => ['required', 'array:id,nombre,cargo,disponibilidad'],
            "$voceria.id" => ReglasCamposIniciativa::idDetalle($creando),
            "$voceria.nombre" => ['required', 'string', 'max:150'],
            "$voceria.cargo" => ['required', 'string', 'max:150'],
            "$voceria.disponibilidad" => ['required', 'string', 'max:150'],
        ];
    }

    /** @return array<string, list<mixed>> */
    private static function reglasTestimonios(string $campo, bool $creando): array
    {
        $testimonio = "$campo.*";

        return [
            $campo => ['sometimes', 'array', 'list', 'max:20'],
            $testimonio => ['required', 'array:id,nombre,rol,organizacion,dato_contacto,responsable_enlace'],
            "$testimonio.id" => ReglasCamposIniciativa::idDetalle($creando),
            "$testimonio.nombre" => ['required', 'string', 'max:150'],
            "$testimonio.rol" => ReglasCamposIniciativa::texto(100),
            "$testimonio.organizacion" => ['required', 'string', 'max:150'],
            "$testimonio.dato_contacto" => ReglasCamposIniciativa::texto(255),
            "$testimonio.responsable_enlace" => ReglasCamposIniciativa::texto(150),
        ];
    }
}

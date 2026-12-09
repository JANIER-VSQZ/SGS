import type { Errores } from '@/types/Solicitudes/campo';
import type {
    Adjuntos,
    Catalogos,
    RequisitoAdjunto,
    TrabajoFormulario,
} from '@/types/Solicitudes/iniciativa';
import { esEnlace } from './campos-iniciativa';

export function requisitosGenerales(
    catalogos: Catalogos,
    trabajos: TrabajoFormulario[],
): RequisitoAdjunto[] {
    return catalogos.requisitos_adjuntos.filter(
        (regla) =>
            regla.ambito === 'iniciativa' &&
            trabajos.some(
                (trabajo) => trabajo.servicio === regla.tipo_servicio_id,
            ),
    );
}

export function requisitosTrabajo(
    catalogos: Catalogos,
    servicio: number,
): RequisitoAdjunto[] {
    return catalogos.requisitos_adjuntos.filter(
        (regla) =>
            regla.ambito === 'trabajo' && regla.tipo_servicio_id === servicio,
    );
}

export function validarAdjuntos(
    adjuntos: Adjuntos,
    reglas: RequisitoAdjunto[],
    catalogos: Catalogos,
    campo: string,
): Errores {
    const errores: Errores = {};
    for (const [indice, adjunto] of adjuntos.nuevos.entries()) {
        const reglasUso = reglas.filter(
            (regla) => regla.id === adjunto.uso_archivo_id,
        );
        const prefijo = campo + '.' + indice;
        if (reglasUso.length === 0) {
            errores[prefijo + '.uso_archivo_id'] =
                'El uso ya no está disponible para los servicios seleccionados.';
        } else if (adjunto.archivo) {
            const extension =
                adjunto.archivo.name.split('.').pop()?.toLowerCase() ?? '';
            const limites = catalogos.limites_adjuntos;
            if (
                !limites.extensiones.includes(extension) ||
                reglasUso.some(
                    (regla) =>
                        regla.formatos_permitidos &&
                        !regla.formatos_permitidos.some((formato) =>
                            [extension, adjunto.archivo?.type].includes(
                                formato,
                            ),
                        ),
                )
            ) {
                errores[prefijo + '.archivo'] = 'El formato no está permitido.';
            } else if (
                adjunto.archivo.size > limites.max_archivo_kb * 1024 ||
                reglasUso.some(
                    (regla) =>
                        regla.tamano_maximo_bytes != null &&
                        (adjunto.archivo?.size ?? 0) >
                            regla.tamano_maximo_bytes,
                )
            ) {
                errores[prefijo + '.archivo'] =
                    'El archivo supera el tamaño permitido.';
            }
        } else if (reglasUso.some((regla) => !regla.permite_enlace_externo)) {
            errores[prefijo + '.url_externa'] =
                'Este uso requiere un archivo físico.';
        } else if (
            !esEnlace(adjunto.url_externa) ||
            adjunto.url_externa.length > 2048
        ) {
            errores[prefijo + '.url_externa'] =
                'Ingresa un enlace válido que comience con http:// o https://.';
        }
    }
    for (const regla of reglas) {
        const nuevos = adjuntos.nuevos.filter(
            (adjunto) => adjunto.uso_archivo_id === regla.id,
        ).length;
        const conservados = adjuntos.existentes.filter(
            (adjunto) =>
                adjunto.uso_archivo_id === regla.id &&
                !adjuntos.eliminados.includes(adjunto.id),
        ).length;
        if (nuevos + conservados < regla.cantidad_minima) {
            errores[campo] = 'Faltan adjuntos del tipo «' + regla.nombre + '».';
        } else if (
            nuevos > 0 &&
            regla.cantidad_maxima !== null &&
            nuevos + conservados > regla.cantidad_maxima
        ) {
            errores[campo] =
                'Se permiten hasta ' +
                regla.cantidad_maxima +
                ' adjuntos del tipo «' +
                regla.nombre +
                '».';
        }
    }
    return errores;
}

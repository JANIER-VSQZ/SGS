import type { Catalogos, ServicioCodigo } from '@/types/Solicitudes/iniciativa';
import type {
    DestinoObservacion,
    Observacion,
} from '@/types/Solicitudes/revision';
import { accionesArchivo } from './AvisoObservaciones';
import {
    camposCobertura,
    camposGenerales,
    camposGraficos,
    camposTrabajo,
    camposVideo,
} from './campos-iniciativa';

export type DestinoRevision = DestinoObservacion & {
    etiqueta: string;
    servicio?: ServicioCodigo;
};

export function opcionesTrabajo(
    catalogos: Catalogos,
    servicio?: ServicioCodigo,
) {
    const detalle = {
        cobertura: [
            ...camposCobertura(catalogos),
            { nombre: 'tipos_cobertura', etiqueta: 'Tipos de cobertura' },
            { nombre: 'momentos_clave', etiqueta: 'Momentos clave' },
            { nombre: 'vocerias', etiqueta: 'Vocerías' },
            {
                nombre: 'personas_testimonios',
                etiqueta: 'Personas para testimonios',
            },
        ],
        video: camposVideo(catalogos),
        graficos: camposGraficos(catalogos),
    };
    const grupo = servicio === 'producto_grafico' ? 'graficos' : servicio;

    return [
        ...camposTrabajo(catalogos),
        ...(grupo
            ? detalle[grupo].map((campo) => ({
                  ...campo,
                  nombre: grupo + '.' + campo.nombre,
              }))
            : []),
    ];
}

export function etiquetaCampo(catalogos: Catalogos, nombre: string) {
    const opciones = [
        ...camposGenerales(catalogos),
        ...opcionesTrabajo(catalogos, 'cobertura'),
        ...opcionesTrabajo(catalogos, 'video'),
        ...opcionesTrabajo(catalogos, 'producto_grafico'),
    ];
    return (
        opciones.find((opcion) => opcion.nombre === nombre)?.etiqueta ??
        nombre.replaceAll('_', ' ')
    );
}

export function etiquetaObservacion(
    catalogos: Catalogos,
    observacion: Observacion,
) {
    const { tipo, campo, referencia, accion_archivo } = observacion;
    const trabajo =
        referencia?.titulo &&
        referencia.titulo +
            (referencia.codigo ? ' · ' + referencia.codigo : '');
    if (tipo === 'archivo' || tipo === 'archivo_faltante') {
        const etiqueta =
            tipo === 'archivo_faltante'
                ? 'Adjunto faltante'
                : accionesArchivo[accion_archivo ?? 'revisar'] +
                  ' · ' +
                  (referencia?.archivo ?? 'Archivo');
        return trabajo ? trabajo + ' · ' + etiqueta : etiqueta;
    }

    return (
        [trabajo, campo && etiquetaCampo(catalogos, campo)]
            .filter(Boolean)
            .join(' · ') || 'Observación general'
    );
}

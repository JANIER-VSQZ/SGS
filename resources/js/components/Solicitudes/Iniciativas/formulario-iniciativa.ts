import type { Valores } from '@/types/Solicitudes/campo';
import type {
    Adjuntos,
    Catalogos,
    Fila,
    Formulario,
    IniciativaDetalle,
    IniciativaEditable,
    Origen,
    TrabajoDetalle,
    TrabajoFormulario,
} from '@/types/Solicitudes/iniciativa';
import {
    camposCobertura,
    camposCoberturaVisibles,
    camposGenerales,
    camposGraficos,
    camposPlanificacion,
    camposTrabajo,
    camposVideo,
    extraerCampos,
} from './campos-iniciativa';
import { camposDestinos, valoresConImpresiones } from './campos-servicios';

const adjuntosVacios = (): Adjuntos => ({
    existentes: [],
    eliminados: [],
    nuevos: [],
});

const filasIniciales = (filas: Valores[] = []): Fila[] =>
    filas.map((valores) => ({
        clave: 'guardado-' + String(valores.id),
        valores,
    }));

export function trabajoFormulario(
    catalogos: Catalogos,
    servicio: number,
    clave: string,
    trabajo?: TrabajoDetalle,
): TrabajoFormulario {
    const codigo = catalogos.servicios.find(
        ({ id }) => id === servicio,
    )?.codigo;
    return {
        clave,
        ...(trabajo ? { id: trabajo.id } : {}),
        servicio,
        valores: extraerCampos(camposTrabajo(catalogos, codigo), trabajo),
        cobertura: {
            valores: {
                ...extraerCampos(
                    camposCobertura(catalogos),
                    trabajo?.cobertura,
                ),
                departamento_id:
                    catalogos.municipios.find(
                        (municipio) =>
                            municipio.id === trabajo?.cobertura?.municipio_id,
                    )?.departamento_id ?? null,
            },
            tipos_cobertura: trabajo?.cobertura?.tipos_cobertura ?? [],
            momentos_clave: filasIniciales(trabajo?.cobertura?.momentos_clave),
            vocerias: filasIniciales(trabajo?.cobertura?.vocerias),
            personas_testimonios: filasIniciales(
                trabajo?.cobertura?.personas_testimonios,
            ),
        },
        video: extraerCampos(
            [...camposVideo(catalogos), ...camposDestinos(catalogos, 'video')],
            trabajo?.video,
        ),
        graficos: filasIniciales(trabajo?.graficos).map((fila) => ({
            ...fila,
            valores: {
                ...fila.valores,
                incluir_dimensiones:
                    fila.valores.dimensiones_id != null ||
                    fila.valores.ancho_personalizado != null,
                medida_personalizada: fila.valores.ancho_personalizado != null,
            },
        })),
        adjuntos: { ...adjuntosVacios(), existentes: trabajo?.adjuntos ?? [] },
    };
}

export function formularioInicial(
    catalogos: Catalogos,
    iniciativa?: IniciativaEditable | IniciativaDetalle,
    origenInicial: Origen = 'solicitud',
): Formulario {
    return {
        origen: iniciativa?.origen ?? origenInicial,
        general: extraerCampos(camposGenerales(catalogos), iniciativa),
        planificacion: extraerCampos(
            camposPlanificacion(catalogos),
            iniciativa?.planificacion,
        ),
        relacionadaConEfemeride:
            iniciativa?.planificacion?.efemerides_id != null,
        trabajos:
            iniciativa?.trabajos.map((trabajo) =>
                trabajoFormulario(
                    catalogos,
                    trabajo.tipo_servicio_id,
                    'guardado-' + trabajo.id,
                    trabajo,
                ),
            ) ?? [],
        adjuntos: {
            ...adjuntosVacios(),
            existentes: iniciativa?.adjuntos ?? [],
        },
    };
}

function metadatos(adjuntos: Adjuntos) {
    return {
        archivos: adjuntos.nuevos.map((adjunto) => ({
            uso_archivo_id: adjunto.uso_archivo_id,
            url_externa: adjunto.archivo ? null : adjunto.url_externa,
            ...(adjunto.reemplaza_id !== undefined
                ? { reemplaza_id: adjunto.reemplaza_id }
                : {}),
        })),
        ...(adjuntos.eliminados.length > 0
            ? { archivos_eliminados: adjuntos.eliminados }
            : {}),
    };
}

function cargas(adjuntos: Adjuntos) {
    return adjuntos.nuevos.map(({ archivo }) => ({ archivo }));
}

export function prepararEnvio(
    formulario: Formulario,
    catalogos: Catalogos,
    envio: string | undefined,
    version: number | undefined,
    respuestas?: import('@/types/Solicitudes/revision').RespuestasRevision,
) {
    const {
        origen,
        general,
        planificacion,
        trabajos,
        adjuntos,
        relacionadaConEfemeride,
    } = formulario;
    const datos = {
        ...general,
        ...(version === undefined ? { origen, envio } : { version }),
        ...(respuestas !== undefined ? { respuestas } : {}),
        ...(origen === 'planificacion'
            ? {
                  planificacion: {
                      ...planificacion,
                      efemerides_id: relacionadaConEfemeride
                          ? planificacion.efemerides_id
                          : null,
                  },
              }
            : {}),
        ...metadatos(adjuntos),
        trabajos: trabajos.map((trabajo) => {
            const codigo = catalogos.servicios.find(
                (servicio) => servicio.id === trabajo.servicio,
            )?.codigo;
            const detalle = {
                cobertura: {
                    ...extraerCampos(
                        camposCoberturaVisibles(
                            catalogos,
                            trabajo.cobertura.valores,
                        ),
                        trabajo.cobertura.valores,
                    ),
                    tipos_cobertura: trabajo.cobertura.tipos_cobertura,
                    momentos_clave: trabajo.cobertura.momentos_clave.map(
                        (fila) => fila.valores,
                    ),
                    vocerias: trabajo.cobertura.vocerias.map(
                        (fila) => fila.valores,
                    ),
                    personas_testimonios:
                        trabajo.cobertura.personas_testimonios.map(
                            (fila) => fila.valores,
                        ),
                },
                video: extraerCampos(
                    [
                        ...camposVideo(catalogos),
                        ...camposDestinos(catalogos, 'video', trabajo.video),
                    ],
                    trabajo.video,
                ),
                producto_grafico: trabajo.graficos.map((fila) => ({
                    ...extraerCampos(camposGraficos(catalogos), fila.valores),
                    ...extraerCampos(
                        camposDestinos(
                            catalogos,
                            'producto_grafico',
                            fila.valores,
                        ),
                        valoresConImpresiones(fila.valores),
                    ),
                    ...(fila.valores.id != null ? { id: fila.valores.id } : {}),
                })),
            };
            return {
                ...(trabajo.id === undefined ? {} : { id: trabajo.id }),
                tipo_servicio_id: trabajo.servicio,
                ...trabajo.valores,
                ...metadatos(trabajo.adjuntos),
                ...(codigo
                    ? {
                          [codigo === 'producto_grafico' ? 'graficos' : codigo]:
                              detalle[codigo],
                      }
                    : {}),
            };
        }),
    };

    return {
        datos: JSON.stringify(datos),
        ...(version !== undefined && respuestas === undefined
            ? { _method: 'PUT' }
            : {}),
        archivos: cargas(adjuntos),
        trabajos: trabajos.map((trabajo) => ({
            archivos: cargas(trabajo.adjuntos),
        })),
    };
}

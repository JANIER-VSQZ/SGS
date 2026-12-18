import type { Errores, Valores } from '@/types/Solicitudes/campo';
import type { Catalogos, Formulario } from '@/types/Solicitudes/iniciativa';
import {
    camposCoberturaVisibles,
    camposGenerales,
    camposMedidas,
    camposMomento,
    camposPlanificacion,
    camposProducto,
    camposTestimonio,
    camposTrabajo,
    camposVideo,
    camposVoceria,
    validarCampos,
    videoPersonalizado,
} from './campos-iniciativa';
import { camposDestinos, valoresConImpresiones } from './campos-servicios';
import {
    requisitosGenerales,
    requisitosTrabajo,
    validarAdjuntos,
} from './requisitos-adjuntos';

function rango(
    errores: Errores,
    campo: string,
    inicio: Valores[string] | undefined,
    fin: Valores[string] | undefined,
) {
    if (
        typeof fin === 'string' &&
        fin &&
        (typeof inicio !== 'string' || !inicio || fin < inicio)
    ) {
        errores[campo] =
            'La fecha de fin debe ser igual o posterior a la de inicio.';
    }
}

export function validarPaso(
    paso: number,
    datos: Formulario,
    catalogos: Catalogos,
): Errores {
    if (paso === 0) {
        const errores = {
            ...validarCampos(camposGenerales(catalogos), datos.general),
            ...(datos.origen === 'planificacion'
                ? validarCampos(
                      camposPlanificacion(catalogos).map((campo) => ({
                          ...campo,
                          requerido:
                              campo.nombre === 'efemerides_id' &&
                              datos.relacionadaConEfemeride,
                      })),
                      datos.planificacion,
                      'planificacion.',
                  )
                : {}),
        };
        rango(
            errores,
            'fecha_finalizacion',
            datos.general.fecha_inicio,
            datos.general.fecha_finalizacion,
        );
        return errores;
    }
    if (paso === 1) {
        if (datos.trabajos.length === 0) {
            return { trabajos: 'Agrega al menos un trabajo comunicacional.' };
        }
        const errores: Errores = {};
        const { fecha_inicio, fecha_finalizacion } = datos.general;
        for (const [indice, trabajo] of datos.trabajos.entries()) {
            const prefijo = 'trabajos.' + indice + '.';
            const codigo = catalogos.servicios.find(
                ({ id }) => id === trabajo.servicio,
            )?.codigo;
            Object.assign(
                errores,
                validarCampos(
                    camposTrabajo(catalogos, codigo),
                    trabajo.valores,
                    prefijo,
                ),
            );
            const esCobertura = codigo === 'cobertura';
            const campo = esCobertura
                ? 'fecha_inicio_solicitada'
                : 'fecha_entrega_solicitada';
            const fecha = trabajo.valores[campo];
            if (
                typeof fecha === 'string' &&
                fecha &&
                ((typeof fecha_inicio === 'string' && fecha < fecha_inicio) ||
                    (typeof fecha_finalizacion === 'string' &&
                        fecha > fecha_finalizacion))
            ) {
                errores[prefijo + campo] = esCobertura
                    ? 'El inicio debe estar dentro del periodo de la iniciativa.'
                    : 'La entrega debe estar dentro del periodo de la iniciativa.';
            }
        }
        return errores;
    }

    const errores = validarAdjuntos(
        datos.adjuntos,
        requisitosGenerales(catalogos, datos.trabajos),
        catalogos,
        'archivos',
    );
    const adjuntos = [
        ...datos.adjuntos.nuevos,
        ...datos.trabajos.flatMap((trabajo) => trabajo.adjuntos.nuevos),
    ];
    if (adjuntos.length > catalogos.limites_adjuntos.max_archivos) {
        errores.archivos =
            'La cantidad total de adjuntos nuevos supera el límite permitido.';
    } else if (
        adjuntos.reduce(
            (total, adjunto) => total + (adjunto.archivo?.size ?? 0),
            0,
        ) >
        catalogos.limites_adjuntos.max_total_kb * 1024
    ) {
        errores.archivos =
            'Los archivos nuevos superan el límite total de carga.';
    }
    for (const [indice, trabajo] of datos.trabajos.entries()) {
        const campo = 'trabajos.' + indice + '.';
        const codigo = catalogos.servicios.find(
            (tipo) => tipo.id === trabajo.servicio,
        )?.codigo;
        Object.assign(
            errores,
            validarAdjuntos(
                trabajo.adjuntos,
                requisitosTrabajo(catalogos, trabajo.servicio),
                catalogos,
                campo + 'archivos',
            ),
        );

        if (codigo === 'cobertura') {
            const cobertura = trabajo.cobertura;
            Object.assign(
                errores,
                validarCampos(
                    camposCoberturaVisibles(catalogos, cobertura.valores),
                    cobertura.valores,
                    campo + 'cobertura.',
                ),
            );
            rango(
                errores,
                campo + 'cobertura.fecha_fin_actividad',
                cobertura.valores.fecha_inicio_evento,
                cobertura.valores.fecha_fin_actividad,
            );
            const grupos = [
                {
                    id: 'momentos_clave',
                    filas: cobertura.momentos_clave,
                    campos: camposMomento,
                },
                {
                    id: 'vocerias',
                    filas: cobertura.vocerias,
                    campos: camposVoceria,
                },
                {
                    id: 'personas_testimonios',
                    filas: cobertura.personas_testimonios,
                    campos: camposTestimonio,
                },
            ];
            for (const grupo of grupos) {
                for (const [posicion, fila] of grupo.filas.entries()) {
                    const prefijo =
                        campo + 'cobertura.' + grupo.id + '.' + posicion + '.';
                    Object.assign(
                        errores,
                        validarCampos(grupo.campos, fila.valores, prefijo),
                    );
                    if (grupo.id === 'momentos_clave') {
                        rango(
                            errores,
                            prefijo + 'fecha_fin',
                            fila.valores.fecha_inicio,
                            fila.valores.fecha_fin,
                        );
                    }
                }
            }
        } else if (codigo === 'video') {
            Object.assign(
                errores,
                validarCampos(
                    [
                        ...camposVideo(catalogos).map((entrada) => ({
                            ...entrada,
                            requerido:
                                entrada.requerido ||
                                videoPersonalizado(entrada, trabajo.video),
                        })),
                        ...camposDestinos(catalogos, 'video', trabajo.video),
                    ],
                    trabajo.video,
                    campo + 'video.',
                ),
            );
        } else if (codigo === 'producto_grafico') {
            if (trabajo.graficos.length === 0) {
                errores[campo + 'graficos'] =
                    'Agrega al menos un producto gráfico.';
            }
            for (const [posicion, fila] of trabajo.graficos.entries()) {
                const prefijo = campo + 'graficos.' + posicion + '.';
                Object.assign(
                    errores,
                    validarCampos(
                        [
                            ...camposProducto(catalogos),
                            ...camposDestinos(
                                catalogos,
                                'producto_grafico',
                                fila.valores,
                            ),
                        ],
                        valoresConImpresiones(fila.valores),
                        prefijo,
                    ),
                );
                if (fila.valores.incluir_dimensiones === true) {
                    if (fila.valores.medida_personalizada === true) {
                        Object.assign(
                            errores,
                            validarCampos(
                                camposMedidas(catalogos),
                                fila.valores,
                                prefijo,
                            ),
                        );
                    } else if (!fila.valores.dimensiones_id) {
                        errores[prefijo + 'dimensiones_id'] =
                            'Selecciona un tamaño o elige Otro.';
                    }
                }
            }
        }
    }

    return errores;
}

export function pasoDeError(campo: string): number {
    if (campo.startsWith('respuestas')) {
        return 3;
    }
    if (
        campo.startsWith('archivos') ||
        /^trabajos\.\d+\.(cobertura|video|graficos|archivos)/.test(campo)
    ) {
        return 2;
    }

    return campo.startsWith('trabajos') ? 1 : 0;
}

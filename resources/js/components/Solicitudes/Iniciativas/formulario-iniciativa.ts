import type {
    Adjuntos,
    Catalogos,
    Errores,
    Fila,
    Formulario,
    IniciativaDetalle,
    IniciativaEditable,
    Origen,
    RequisitoAdjunto,
    TrabajoDetalle,
    TrabajoFormulario,
    Valores,
} from '@/types/Solicitudes/iniciativa';
import {
    camposCobertura,
    camposCoberturaVisibles,
    camposGenerales,
    camposGraficos,
    camposMedidas,
    camposMomento,
    camposPlanificacion,
    camposProducto,
    camposTestimonio,
    camposTrabajo,
    camposVideo,
    camposVoceria,
    esEnlace,
    extraerCampos,
    validarCampos,
    videoPersonalizado,
} from './campos-iniciativa';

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
    return {
        clave,
        ...(trabajo ? { id: trabajo.id } : {}),
        servicio,
        valores: extraerCampos(camposTrabajo(catalogos), trabajo),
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
        video: extraerCampos(camposVideo(catalogos), trabajo?.video),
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

function validarAdjuntos(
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
        return {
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
    }
    if (paso === 1) {
        if (datos.trabajos.length === 0) {
            return { trabajos: 'Agrega al menos un trabajo comunicacional.' };
        }
        return Object.assign(
            {},
            ...datos.trabajos.map((trabajo, indice) =>
                validarCampos(
                    camposTrabajo(catalogos),
                    trabajo.valores,
                    'trabajos.' + indice + '.',
                ),
            ),
        );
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
                    camposVideo(catalogos).map((entrada) => ({
                        ...entrada,
                        requerido:
                            entrada.requerido ||
                            videoPersonalizado(entrada, trabajo.video),
                    })),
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
                        camposProducto(catalogos),
                        fila.valores,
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
                video: extraerCampos(camposVideo(catalogos), trabajo.video),
                producto_grafico: trabajo.graficos.map((fila) => ({
                    ...extraerCampos(camposGraficos(catalogos), fila.valores),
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

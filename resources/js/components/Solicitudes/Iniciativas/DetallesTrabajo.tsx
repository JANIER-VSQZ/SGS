import { ChevronDown, Plus, Trash2 } from 'lucide-react';
import { useId } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import type {
    Catalogos,
    Errores,
    Fila,
    TrabajoFormulario,
    Valor,
    Valores,
} from '@/types/Solicitudes/iniciativa';
import { CampoEditable, Campos, CamposLectura } from './Campos';
import DimensionesProducto from './DimensionesProducto';
import {
    camposCobertura,
    camposCoberturaVisibles,
    campoDepartamento,
    camposGraficos,
    camposMomento,
    camposProducto,
    camposTestimonio,
    camposVideo,
    camposVoceria,
    extraerCampos,
    modalidadCobertura,
    videoPersonalizado,
} from './campos-iniciativa';
import type { Campo } from './campos-iniciativa';

type FilasProps = {
    titulo: string;
    agregar: string;
    campos: Campo[];
    filas: Fila[];
    actualizar: (filas: Fila[]) => void;
    clave: () => string;
    errores: Errores;
    campo: string;
    detalle?: (
        valores: Valores,
        actualizar: (valores: Valores) => void,
        prefijo: string,
    ) => ReactNode;
};

function Filas({
    titulo,
    agregar,
    campos,
    filas,
    actualizar,
    clave,
    errores,
    campo,
    detalle,
}: FilasProps) {
    return (
        <section className="grid gap-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h4 className="font-medium">{titulo}</h4>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={filas.length >= 20}
                    onClick={() =>
                        actualizar([
                            ...filas,
                            {
                                clave: clave(),
                                valores: extraerCampos(campos, null),
                            },
                        ])
                    }
                >
                    <Plus /> {agregar}
                </Button>
            </div>
            <InputError message={errores[campo]} />
            {filas.map((fila, indice) => (
                <fieldset
                    key={fila.clave}
                    className="min-w-0 rounded-lg border p-4"
                >
                    <legend className="px-1 text-sm font-medium">
                        {titulo} · {indice + 1}
                    </legend>
                    <div className="grid gap-3">
                        <Campos
                            campos={campos}
                            valores={fila.valores}
                            errores={errores}
                            prefijo={campo + '.' + indice + '.'}
                            actualizar={(nombre, valor) =>
                                actualizar(
                                    filas.map((otra) =>
                                        otra.clave === fila.clave
                                            ? {
                                                  ...otra,
                                                  valores: {
                                                      ...otra.valores,
                                                      [nombre]: valor,
                                                  },
                                              }
                                            : otra,
                                    ),
                                )
                            }
                        />
                        {detalle?.(
                            fila.valores,
                            (valores) =>
                                actualizar(
                                    filas.map((otra) =>
                                        otra.clave === fila.clave
                                            ? { ...otra, valores }
                                            : otra,
                                    ),
                                ),
                            campo + '.' + indice + '.',
                        )}
                        <InputError
                            message={errores[campo + '.' + indice + '.id']}
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="justify-self-start"
                            onClick={() =>
                                actualizar(
                                    filas.filter(
                                        (otra) => otra.clave !== fila.clave,
                                    ),
                                )
                            }
                        >
                            <Trash2 /> Quitar
                        </Button>
                    </div>
                </fieldset>
            ))}
        </section>
    );
}

type DetalleProps = {
    catalogos: Catalogos;
    errores: Errores;
    campo: string;
};

type CoberturaProps = DetalleProps & {
    cobertura: TrabajoFormulario['cobertura'];
    actualizar: (cobertura: TrabajoFormulario['cobertura']) => void;
    clave: () => string;
};

const gruposCobertura = [
    {
        nombre: 'momentos_clave',
        titulo: 'Momentos clave',
        agregar: 'Agregar momento',
        campos: camposMomento,
    },
    {
        nombre: 'vocerias',
        titulo: 'Vocerías institucionales',
        agregar: 'Agregar vocería',
        campos: camposVoceria,
    },
    {
        nombre: 'personas_testimonios',
        titulo: 'Personas para testimonios',
        agregar: 'Agregar persona',
        campos: camposTestimonio,
    },
] as const;

export function DetalleCobertura({
    catalogos,
    cobertura,
    actualizar,
    clave,
    errores,
    campo,
}: CoberturaProps) {
    const idServicios = useId();
    const { valores, tipos_cobertura } = cobertura;
    const visibles = camposCoberturaVisibles(catalogos, valores);
    const inicioFechas = visibles.findIndex(
        ({ nombre }) => nombre === 'fecha_inicio_evento',
    );
    const disponibles = catalogos.tipos_cobertura.filter(
        (tipo) =>
            tipo.activo !== false || tipos_cobertura.includes(Number(tipo.id)),
    );
    const seleccionados = disponibles.filter((tipo) =>
        tipos_cobertura.includes(Number(tipo.id)),
    );

    function cambiar(nombre: string, valor: Valor) {
        const siguientes = { ...valores, [nombre]: valor };
        if (nombre === 'modalidad_id') {
            const modalidad = modalidadCobertura(catalogos, siguientes);
            actualizar({
                ...cobertura,
                valores: {
                    ...extraerCampos(
                        camposCoberturaVisibles(catalogos, siguientes),
                        siguientes,
                    ),
                    departamento_id: modalidad?.permite_sede
                        ? siguientes.departamento_id
                        : null,
                },
            });
            return;
        }
        if (nombre === 'departamento_id') {
            siguientes.municipio_id = null;
        }
        if (nombre === 'municipio_id' && valor) {
            siguientes.departamento_id =
                catalogos.municipios.find(
                    (municipio) => String(municipio.id) === String(valor),
                )?.departamento_id ?? null;
        }
        actualizar({ ...cobertura, valores: siguientes });
    }

    const camposDespuesDeServicios = visibles
        .slice(inicioFechas)
        .flatMap((campo) =>
            campo.nombre === 'municipio_id'
                ? [
                      campoDepartamento(catalogos),
                      {
                          ...campo,
                          opciones: catalogos.municipios.filter(
                              (municipio) =>
                                  !valores.departamento_id ||
                                  String(municipio.departamento_id) ===
                                      String(valores.departamento_id),
                          ),
                      },
                  ]
                : [campo],
        );

    return (
        <div className="grid gap-5">
            <InputError message={errores[campo]} />
            <Campos
                campos={visibles.slice(0, inicioFechas)}
                valores={valores}
                errores={errores}
                prefijo={campo + '.'}
                actualizar={cambiar}
            />
            <div className="grid gap-2 sm:max-w-sm">
                <Label id={idServicios} htmlFor={idServicios + '-control'}>
                    Servicios de cobertura
                </Label>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            id={idServicios + '-control'}
                            type="button"
                            variant="outline"
                            className="h-auto min-w-0 justify-between whitespace-normal"
                            aria-labelledby={
                                idServicios + ' ' + idServicios + '-seleccion'
                            }
                        >
                            <span
                                id={idServicios + '-seleccion'}
                                className="min-w-0 text-left"
                            >
                                {seleccionados.length === 0
                                    ? 'Selecciona uno o varios servicios'
                                    : seleccionados
                                          .map((tipo) => tipo.nombre)
                                          .join(', ')}
                            </span>
                            <ChevronDown aria-hidden="true" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="start"
                        className="max-h-72 min-w-(--radix-dropdown-menu-trigger-width) overflow-y-auto"
                    >
                        {disponibles.length === 0 && (
                            <p className="px-2 py-1.5 text-sm text-muted-foreground">
                                Sin servicios disponibles
                            </p>
                        )}
                        {disponibles.map((tipo) => {
                            const id = Number(tipo.id);
                            return (
                                <DropdownMenuCheckboxItem
                                    key={id}
                                    checked={tipos_cobertura.includes(id)}
                                    onSelect={(evento) =>
                                        evento.preventDefault()
                                    }
                                    onCheckedChange={(marcado) =>
                                        actualizar({
                                            ...cobertura,
                                            tipos_cobertura: marcado
                                                ? [...tipos_cobertura, id]
                                                : tipos_cobertura.filter(
                                                      (actual) => actual !== id,
                                                  ),
                                        })
                                    }
                                >
                                    {tipo.nombre}
                                </DropdownMenuCheckboxItem>
                            );
                        })}
                    </DropdownMenuContent>
                </DropdownMenu>
                {Object.entries(errores)
                    .filter(([ruta]) =>
                        ruta.startsWith(campo + '.tipos_cobertura'),
                    )
                    .map(([ruta, error]) => (
                        <InputError key={ruta} message={error} />
                    ))}
            </div>
            <Campos
                campos={camposDespuesDeServicios}
                valores={valores}
                errores={errores}
                prefijo={campo + '.'}
                actualizar={cambiar}
            />
            {gruposCobertura.map((grupo) => (
                <Filas
                    key={grupo.nombre}
                    {...grupo}
                    filas={cobertura[grupo.nombre]}
                    actualizar={(filas) =>
                        actualizar({ ...cobertura, [grupo.nombre]: filas })
                    }
                    clave={clave}
                    errores={errores}
                    campo={campo + '.' + grupo.nombre}
                />
            ))}
        </div>
    );
}

export function DetalleVideo({
    catalogos,
    valores,
    actualizar,
    errores,
    campo,
}: DetalleProps & {
    valores: Valores;
    actualizar: (valores: Valores) => void;
}) {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <InputError message={errores[campo]} />
            {camposVideo(catalogos).map((entrada) => {
                const nombre = entrada.nombre;
                const error = errores[campo + '.' + nombre];
                if (!entrada.opciones || entrada.tipo === 'select') {
                    return (
                        <CampoEditable
                            key={nombre}
                            campo={entrada}
                            valor={valores[nombre]}
                            ruta={campo + '.' + nombre}
                            error={error}
                            onChange={(valor) =>
                                actualizar({ ...valores, [nombre]: valor })
                            }
                        />
                    );
                }

                const personalizada = videoPersonalizado(entrada, valores);
                return (
                    <div key={nombre} className="grid content-start gap-2">
                        <CampoEditable
                            campo={{
                                ...entrada,
                                tipo: 'select',
                                placeholder:
                                    'Selecciona ' +
                                    entrada.etiqueta.toLowerCase(),
                                opciones: [
                                    ...entrada.opciones,
                                    {
                                        id: 'otro',
                                        nombre: 'Otro (personalizado)',
                                    },
                                ],
                            }}
                            valor={personalizada ? 'otro' : valores[nombre]}
                            ruta={campo + '.' + nombre}
                            error={personalizada ? undefined : error}
                            onChange={(valor) =>
                                actualizar({
                                    ...valores,
                                    [nombre]: valor === 'otro' ? null : valor,
                                    [nombre + '_otro']: valor === 'otro',
                                })
                            }
                        />
                        {personalizada && (
                            <CampoEditable
                                campo={{
                                    ...entrada,
                                    etiqueta:
                                        'Especifica ' +
                                        entrada.etiqueta.toLowerCase(),
                                    requerido: true,
                                }}
                                valor={valores[nombre]}
                                error={error}
                                onChange={(valor) =>
                                    actualizar({ ...valores, [nombre]: valor })
                                }
                            />
                        )}
                    </div>
                );
            })}
        </div>
    );
}

export function DetalleProductoGrafico({
    catalogos,
    filas,
    actualizar,
    clave,
    errores,
    campo,
}: DetalleProps & {
    filas: Fila[];
    actualizar: (filas: Fila[]) => void;
    clave: () => string;
}) {
    return (
        <Filas
            titulo="Productos gráficos"
            agregar="Agregar producto"
            campos={camposProducto(catalogos)}
            filas={filas}
            actualizar={actualizar}
            clave={clave}
            errores={errores}
            campo={campo}
            detalle={(valores, actualizar, prefijo) => (
                <DimensionesProducto
                    catalogos={catalogos}
                    valores={valores}
                    actualizar={actualizar}
                    errores={errores}
                    prefijo={prefijo}
                />
            )}
        />
    );
}

export function DetalleLectura({
    catalogos,
    codigo,
    trabajo,
}: {
    catalogos: Catalogos;
    codigo?: string;
    trabajo: TrabajoFormulario;
}) {
    if (codigo === 'video') {
        return (
            <CamposLectura
                campos={camposVideo(catalogos)}
                valores={trabajo.video}
            />
        );
    }
    if (codigo === 'producto_grafico') {
        return trabajo.graficos.map((fila, indice) => (
            <div key={fila.clave} className="grid gap-2 rounded-md border p-3">
                <h4 className="text-sm font-medium">
                    Producto gráfico {indice + 1}
                </h4>
                <CamposLectura
                    campos={camposGraficos(catalogos)}
                    valores={fila.valores}
                />
            </div>
        ));
    }
    if (codigo !== 'cobertura') {
        return null;
    }
    const cobertura = trabajo.cobertura;
    const tipos = catalogos.tipos_cobertura.filter((tipo) =>
        cobertura.tipos_cobertura.includes(Number(tipo.id)),
    );

    return (
        <div className="grid gap-4">
            <CamposLectura
                campos={camposCobertura(catalogos)}
                valores={cobertura.valores}
            />
            {tipos.length > 0 && (
                <p className="text-sm">
                    <span className="font-medium">Servicios de cobertura</span>{' '}
                    · {tipos.map((tipo) => tipo.nombre).join(', ')}
                </p>
            )}
            {gruposCobertura.map(
                (grupo) =>
                    cobertura[grupo.nombre].length > 0 && (
                        <div key={grupo.nombre} className="grid gap-2">
                            <h4 className="text-sm font-medium">
                                {grupo.titulo}
                            </h4>
                            {cobertura[grupo.nombre].map((fila) => (
                                <div
                                    key={fila.clave}
                                    className="rounded-md border p-3"
                                >
                                    <CamposLectura
                                        campos={grupo.campos}
                                        valores={fila.valores}
                                    />
                                </div>
                            ))}
                        </div>
                    ),
            )}
        </div>
    );
}

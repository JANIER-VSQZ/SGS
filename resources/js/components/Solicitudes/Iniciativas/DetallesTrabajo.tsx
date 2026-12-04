import { Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import type {
    Catalogos,
    Errores,
    Fila,
    TrabajoFormulario,
    Valores,
} from '@/types/Solicitudes/iniciativa';
import { Campos, CamposLectura } from './Campos';
import {
    camposCobertura,
    camposGraficos,
    camposMomento,
    camposTestimonio,
    camposVideo,
    camposVoceria,
    extraerCampos,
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
    return (
        <div className="grid gap-5">
            <InputError message={errores[campo]} />
            <Campos
                campos={camposCobertura(catalogos)}
                valores={cobertura.valores}
                errores={errores}
                prefijo={campo + '.'}
                actualizar={(nombre, valor) =>
                    actualizar({
                        ...cobertura,
                        valores: { ...cobertura.valores, [nombre]: valor },
                    })
                }
            />
            <fieldset className="grid gap-2">
                <legend className="mb-2 text-sm font-medium">
                    Servicios de cobertura
                </legend>
                <div className="grid gap-2 sm:grid-cols-2">
                    {catalogos.tipos_cobertura
                        .filter(
                            (tipo) =>
                                tipo.activo !== false ||
                                cobertura.tipos_cobertura.includes(
                                    Number(tipo.id),
                                ),
                        )
                        .map((tipo) => {
                            const id = Number(tipo.id);
                            const marcado =
                                cobertura.tipos_cobertura.includes(id);
                            return (
                                <label
                                    key={id}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <Checkbox
                                        checked={marcado}
                                        onCheckedChange={(nuevo) =>
                                            actualizar({
                                                ...cobertura,
                                                tipos_cobertura:
                                                    nuevo === true
                                                        ? [
                                                              ...cobertura.tipos_cobertura,
                                                              id,
                                                          ]
                                                        : cobertura.tipos_cobertura.filter(
                                                              (actual) =>
                                                                  actual !== id,
                                                          ),
                                            })
                                        }
                                    />
                                    <span>{tipo.nombre}</span>
                                </label>
                            );
                        })}
                </div>
                {Object.entries(errores)
                    .filter(([ruta]) =>
                        ruta.startsWith(campo + '.tipos_cobertura'),
                    )
                    .map(([ruta, error]) => (
                        <InputError key={ruta} message={error} />
                    ))}
            </fieldset>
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
        <>
            <InputError message={errores[campo]} />
            <Campos
                campos={camposVideo(catalogos)}
                valores={valores}
                errores={errores}
                prefijo={campo + '.'}
                actualizar={(nombre, valor) =>
                    actualizar({ ...valores, [nombre]: valor })
                }
            />
        </>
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
            campos={camposGraficos(catalogos)}
            filas={filas}
            actualizar={actualizar}
            clave={clave}
            errores={errores}
            campo={campo}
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

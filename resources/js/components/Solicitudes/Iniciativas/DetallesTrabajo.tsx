import InputError from '@/components/input-error';
import type { Campo, Errores, Valores } from '@/types/Solicitudes/campo';
import type { Catalogos, Fila } from '@/types/Solicitudes/iniciativa';
import { CampoEditable, Campos } from './Campos';
import {
    camposProducto,
    camposVideo,
    videoPersonalizado,
} from './campos-iniciativa';
import { camposDestinos, valoresConImpresiones } from './campos-servicios';
import DimensionesProducto from './DimensionesProducto';
import FilasTrabajo from './FilasTrabajo';

export type DetalleProps = {
    catalogos: Catalogos;
    errores: Errores;
    campo: string;
};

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
            <DestinosSolicitados
                campos={camposDestinos(catalogos, 'video', valores)}
                valores={valores}
                actualizar={actualizar}
                errores={errores}
                prefijo={campo + '.'}
            />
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
        <FilasTrabajo
            titulo="Productos gráficos"
            agregar="Agregar producto"
            campos={camposProducto(catalogos)}
            filas={filas}
            actualizar={actualizar}
            clave={clave}
            errores={errores}
            campo={campo}
            detalle={(valores, actualizar, prefijo) => (
                <>
                    <DimensionesProducto
                        catalogos={catalogos}
                        valores={valores}
                        actualizar={actualizar}
                        errores={errores}
                        prefijo={prefijo}
                    />
                    <DestinosSolicitados
                        campos={camposDestinos(
                            catalogos,
                            'producto_grafico',
                            valores,
                        )}
                        valores={valores}
                        actualizar={actualizar}
                        errores={errores}
                        prefijo={prefijo}
                    />
                </>
            )}
        />
    );
}

function DestinosSolicitados({
    campos,
    valores,
    actualizar,
    errores,
    prefijo,
}: {
    campos: Campo[];
    valores: Valores;
    actualizar: (valores: Valores) => void;
    errores: Errores;
    prefijo: string;
}) {
    return (
        <fieldset className="min-w-0 rounded-md border p-3 sm:col-span-2">
            <legend className="px-1 text-sm font-medium">
                Destinos solicitados
            </legend>
            <Campos
                campos={campos}
                valores={
                    valores.requiere_impresion === true
                        ? valoresConImpresiones(valores)
                        : valores
                }
                actualizar={(nombre, valor) =>
                    actualizar({
                        ...valores,
                        [nombre]: valor,
                        ...(nombre === 'requiere_impresion' && valor === false
                            ? { cantidad_impresiones_solicitadas: null }
                            : {}),
                    })
                }
                errores={errores}
                prefijo={prefijo}
            />
        </fieldset>
    );
}

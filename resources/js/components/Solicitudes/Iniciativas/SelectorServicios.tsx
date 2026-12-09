import { Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import type { Errores } from '@/types/Solicitudes/campo';
import type {
    Catalogos,
    TrabajoFormulario,
} from '@/types/Solicitudes/iniciativa';
import AvisoObservaciones from './AvisoObservaciones';
import { Campos } from './Campos';
import { camposTrabajo } from './campos-iniciativa';
import { trabajoFormulario } from './formulario-iniciativa';
import { useObservacionesTrabajo } from './observaciones-contexto';

function AvisoTrabajo({ id }: { id?: number }) {
    const observaciones = useObservacionesTrabajo(id);
    return (
        <AvisoObservaciones
            observaciones={observaciones.filter(({ campo }) => campo === null)}
        />
    );
}

export default function SelectorServicios({
    catalogos,
    trabajos,
    cambiar,
    clave,
    errores,
}: {
    catalogos: Catalogos;
    trabajos: TrabajoFormulario[];
    cambiar: (trabajos: TrabajoFormulario[]) => void;
    clave: () => string;
    errores: Errores;
}) {
    const opciones = catalogos.servicios.filter(
        (servicio) => servicio.activo !== false,
    );
    return (
        <div className="grid gap-5">
            {opciones.length > 0 ? (
                <div className="grid gap-3 md:grid-cols-3">
                    {opciones.map((servicio) => (
                        <div
                            key={servicio.id}
                            className="flex flex-col items-start gap-2 rounded-lg border p-4"
                        >
                            <h3 className="font-medium">{servicio.nombre}</h3>
                            {servicio.descripcion && (
                                <p className="flex-1 text-sm text-muted-foreground">
                                    {servicio.descripcion}
                                </p>
                            )}
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={trabajos.length >= 20}
                                aria-label={'Agregar ' + servicio.nombre}
                                onClick={() =>
                                    cambiar([
                                        ...trabajos,
                                        trabajoFormulario(
                                            catalogos,
                                            servicio.id,
                                            clave(),
                                        ),
                                    ])
                                }
                            >
                                <Plus /> Agregar trabajo
                            </Button>
                        </div>
                    ))}
                </div>
            ) : (
                <p className="text-sm text-muted-foreground">
                    No hay servicios activos disponibles.
                </p>
            )}
            <InputError message={errores.trabajos} />
            {trabajos.map((trabajo, indice) => {
                const prefijo = 'trabajos.' + indice + '.';
                return (
                    <fieldset
                        key={trabajo.clave}
                        className="min-w-0 rounded-lg border p-4"
                    >
                        <legend className="px-1 font-medium">
                            {indice + 1}.{' '}
                            {
                                catalogos.servicios.find(
                                    (servicio) =>
                                        servicio.id === trabajo.servicio,
                                )?.nombre
                            }
                        </legend>
                        <div className="grid gap-3">
                            <AvisoTrabajo id={trabajo.id} />
                            <Campos
                                campos={camposTrabajo(catalogos)}
                                valores={trabajo.valores}
                                prefijo={prefijo}
                                errores={errores}
                                actualizar={(nombre, valor) =>
                                    cambiar(
                                        trabajos.map((fila) =>
                                            fila.clave === trabajo.clave
                                                ? {
                                                      ...fila,
                                                      valores: {
                                                          ...fila.valores,
                                                          [nombre]: valor,
                                                      },
                                                  }
                                                : fila,
                                        ),
                                    )
                                }
                            />
                            <InputError
                                message={
                                    errores[prefijo + 'id'] ??
                                    errores[prefijo + 'tipo_servicio_id']
                                }
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="justify-self-start"
                                onClick={() =>
                                    cambiar(
                                        trabajos.filter(
                                            (fila) =>
                                                fila.clave !== trabajo.clave,
                                        ),
                                    )
                                }
                            >
                                <Trash2 /> Quitar trabajo
                            </Button>
                        </div>
                    </fieldset>
                );
            })}
        </div>
    );
}

import { Plus, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import type { Campo, Errores, Valores } from '@/types/Solicitudes/campo';
import type { Fila } from '@/types/Solicitudes/iniciativa';
import { Campos } from './Campos';
import { extraerCampos } from './campos-iniciativa';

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

export default function FilasTrabajo({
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
    function actualizarFila(
        claveFila: string,
        cambiar: (valores: Valores) => Valores,
    ) {
        actualizar(
            filas.map((fila) =>
                fila.clave === claveFila
                    ? { ...fila, valores: cambiar(fila.valores) }
                    : fila,
            ),
        );
    }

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
                                actualizarFila(fila.clave, (valores) => ({
                                    ...valores,
                                    [nombre]: valor,
                                }))
                            }
                        />
                        {detalle?.(
                            fila.valores,
                            (valores) =>
                                actualizarFila(fila.clave, () => valores),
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

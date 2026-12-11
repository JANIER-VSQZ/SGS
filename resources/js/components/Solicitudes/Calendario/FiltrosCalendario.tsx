import { useState } from 'react';
import type { FormEvent } from 'react';
import CampoEditable from '@/components/Solicitudes/CampoEditable';
import { Button } from '@/components/ui/button';
import type {
    FiltrosCalendario as Filtros,
    RespuestaCalendario,
} from '@/types/Solicitudes/calendario';
import type { Opcion } from '@/types/Solicitudes/campo';
import {
    estadosCalendario,
    opcionesTipoCalendario,
} from './opciones-calendario';

type CampoFiltro = keyof Filtros;

const opcionesEstado = estadosCalendario.map((estado) => ({
    ...estado,
    nombre:
        estado.id === 'cancelado' || estado.id === 'cancelada'
            ? `${estado.nombre} (${estado.id === 'cancelado' ? 'trabajo' : 'publicación'})`
            : estado.nombre,
}));

export default function FiltrosCalendario({
    opciones,
    aplicarFiltros,
}: {
    opciones: RespuestaCalendario['opciones'];
    aplicarFiltros: (filtros: Filtros) => void;
}) {
    const [seleccion, setSeleccion] = useState<
        Partial<Record<CampoFiltro, Opcion>>
    >({});
    const campos: {
        nombre: CampoFiltro;
        etiqueta: string;
        alternativas: Opcion[];
    }[] = [
        {
            nombre: 'proyecto_id',
            etiqueta: 'Proyecto',
            alternativas: opciones.proyectos,
        },
        {
            nombre: 'tipo',
            etiqueta: 'Tipo de evento',
            alternativas: opcionesTipoCalendario,
        },
        {
            nombre: 'responsable_id',
            etiqueta: 'Responsable',
            alternativas: opciones.responsables,
        },
        { nombre: 'estado', etiqueta: 'Estado', alternativas: opcionesEstado },
    ];

    function aplicar(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();

        const filtros: Filtros = {};

        for (const { nombre } of campos) {
            const opcion = seleccion[nombre];

            if (opcion) {
                filtros[nombre] = opcion.id;
            }
        }

        aplicarFiltros(filtros);
    }

    return (
        <form
            aria-label="Filtros del calendario"
            className="grid gap-4 rounded-xl border bg-card p-4"
            onSubmit={aplicar}
        >
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                {campos.map(({ nombre, etiqueta, alternativas }) => {
                    const opcion = seleccion[nombre];
                    const disponibles =
                        opcion &&
                        !alternativas.some(({ id }) => id === opcion.id)
                            ? [...alternativas, opcion]
                            : alternativas;

                    return (
                        <CampoEditable
                            key={nombre}
                            campo={{
                                nombre,
                                etiqueta,
                                opciones: disponibles,
                                tipo: 'select',
                                placeholder: 'Todos',
                            }}
                            valor={opcion?.id}
                            onChange={(valor) =>
                                setSeleccion((actual) => ({
                                    ...actual,
                                    [nombre]: disponibles.find(
                                        ({ id }) => String(id) === valor,
                                    ),
                                }))
                            }
                        />
                    );
                })}
            </div>
            <div className="flex flex-wrap justify-end gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    onClick={() => {
                        setSeleccion({});
                        aplicarFiltros({});
                    }}
                >
                    Limpiar
                </Button>
                <Button type="submit" size="sm">
                    Aplicar filtros
                </Button>
            </div>
        </form>
    );
}

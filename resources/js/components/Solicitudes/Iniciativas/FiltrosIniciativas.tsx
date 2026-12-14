import { router, usePage } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import {
    aprobaciones,
    ejecuciones,
    origenes,
} from '@/components/Solicitudes/opciones-trabajo';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Opcion } from '@/types/Solicitudes/campo';
import type { Filtros, ListadoProps } from '@/types/Solicitudes/iniciativa';
import type { RouteDefinition, RouteQueryOptions } from '@/wayfinder';
import { CampoEditable } from './Campos';

export default function FiltrosIniciativas({
    filtros,
    proyectos,
    servicios,
    solicitantes,
    soloPlanificaciones,
    soloSolicitudes,
    rutaListado,
}: Pick<
    ListadoProps,
    | 'filtros'
    | 'proyectos'
    | 'servicios'
    | 'solicitantes'
    | 'soloPlanificaciones'
> & {
    soloSolicitudes: boolean;
    rutaListado: (options?: RouteQueryOptions) => RouteDefinition<'get'>;
}) {
    const [valores, setValores] = useState<Filtros>(filtros);
    const [procesando, setProcesando] = useState(false);
    const errores = usePage().props.errors;
    const nombre = soloSolicitudes
        ? 'solicitudes'
        : soloPlanificaciones
          ? 'campañas'
          : 'iniciativas';

    const opciones: {
        nombre: keyof Filtros;
        etiqueta: string;
        opciones: Opcion[];
    }[] = [
        { nombre: 'origen', etiqueta: 'Origen', opciones: origenes },
        { nombre: 'proyecto_id', etiqueta: 'Proyecto', opciones: proyectos },
        {
            nombre: 'tipo_servicio_id',
            etiqueta: 'Servicio',
            opciones: servicios,
        },
        {
            nombre: 'estado_aprobacion',
            etiqueta: 'Aprobación',
            opciones: aprobaciones,
        },
        {
            nombre: 'estado_ejecucion',
            etiqueta: 'Ejecución',
            opciones: ejecuciones,
        },
    ];
    if (solicitantes) {
        opciones.push({
            nombre: 'solicitante_id',
            etiqueta: 'Solicitante',
            opciones: solicitantes.map(({ id, name }) => ({
                id,
                nombre: name,
            })),
        });
    }

    function visitar(filtros: Filtros) {
        const query = Object.fromEntries(
            Object.entries(filtros).filter(([, valor]) =>
                Boolean(valor?.trim()),
            ),
        );
        router.visit(rutaListado({ query }), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setProcesando(true),
            onFinish: () => setProcesando(false),
        });
    }

    function enviar(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();
        visitar(valores);
    }

    return (
        <form
            onSubmit={enviar}
            className="grid gap-4 border-b p-4"
            aria-label={`Filtros de ${nombre}`}
        >
            <div className="grid gap-2">
                <Label htmlFor="buscar-iniciativas">Buscar {nombre}</Label>
                <div className="relative">
                    <Search
                        aria-hidden="true"
                        className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                    />
                    <Input
                        id="buscar-iniciativas"
                        type="search"
                        placeholder={
                            soloPlanificaciones
                                ? 'Nombre de la campaña'
                                : 'Nombre de la actividad'
                        }
                        maxLength={255}
                        value={valores.buscar ?? ''}
                        className="pl-9 sm:max-w-md"
                        onChange={(evento) =>
                            setValores({
                                ...valores,
                                buscar: evento.target.value,
                            })
                        }
                        aria-invalid={Boolean(errores.buscar)}
                    />
                </div>
                <InputError message={errores.buscar} />
            </div>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {opciones
                    .filter(({ nombre }) => {
                        if (nombre === 'origen') {
                            return !soloPlanificaciones && !soloSolicitudes;
                        }

                        return (
                            nombre !== 'estado_aprobacion' ||
                            !soloPlanificaciones
                        );
                    })
                    .map(({ nombre, etiqueta, opciones }) => (
                        <CampoEditable
                            key={nombre}
                            campo={{
                                nombre,
                                etiqueta,
                                opciones,
                                tipo: 'select',
                            }}
                            valor={valores[nombre]}
                            error={errores[nombre]}
                            onChange={(valor) =>
                                setValores({
                                    ...valores,
                                    [nombre]: String(valor ?? ''),
                                })
                            }
                        />
                    ))}
                <div className="grid gap-2">
                    <Label htmlFor="fecha-desde">
                        {soloPlanificaciones
                            ? 'Fecha de campaña desde'
                            : 'Registro desde'}
                    </Label>
                    <Input
                        id="fecha-desde"
                        type="date"
                        value={valores.desde ?? ''}
                        onChange={(evento) =>
                            setValores({
                                ...valores,
                                desde: evento.target.value,
                            })
                        }
                        aria-invalid={Boolean(errores.desde)}
                    />
                    <InputError message={errores.desde} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="fecha-hasta">
                        {soloPlanificaciones
                            ? 'Fecha de campaña hasta'
                            : 'Registro hasta'}
                    </Label>
                    <Input
                        id="fecha-hasta"
                        type="date"
                        min={valores.desde ?? undefined}
                        value={valores.hasta ?? ''}
                        onChange={(evento) =>
                            setValores({
                                ...valores,
                                hasta: evento.target.value,
                            })
                        }
                        aria-invalid={Boolean(errores.hasta)}
                    />
                    <InputError message={errores.hasta} />
                </div>
            </div>
            <div className="flex flex-wrap gap-2">
                <Button type="submit" size="sm" disabled={procesando}>
                    Aplicar filtros
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={procesando}
                    onClick={() => {
                        setValores({});
                        visitar({});
                    }}
                >
                    Limpiar
                </Button>
            </div>
        </form>
    );
}

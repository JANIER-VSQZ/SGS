import { router, usePage } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { CampoEditable } from '@/components/Solicitudes/Iniciativas/Campos';
import {
    ejecuciones,
    origenes,
} from '@/components/Solicitudes/Iniciativas/campos-iniciativa';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, mis } from '@/routes/trabajos';
import type { Opcion } from '@/types/Solicitudes/iniciativa';
import type {
    FiltrosTrabajo,
    TrabajosListadoProps,
} from '@/types/Solicitudes/trabajo';

export default function FiltrosTrabajos({
    filtros,
    servicios,
    prioridades,
    responsables,
    misTrabajos,
    puedeVerPlanificaciones,
}: Omit<TrabajosListadoProps, 'trabajos' | 'puedeVerMisTrabajos'>) {
    const [valores, setValores] = useState(filtros);
    const [procesando, setProcesando] = useState(false);
    const errores = usePage().props.errors;
    const opciones: {
        nombre: keyof FiltrosTrabajo;
        etiqueta: string;
        opciones: Opcion[];
    }[] = [
        { nombre: 'origen', etiqueta: 'Origen', opciones: origenes },
        {
            nombre: 'tipo_servicio_id',
            etiqueta: 'Servicio',
            opciones: servicios,
        },
        {
            nombre: 'estado_ejecucion',
            etiqueta: 'Ejecución',
            opciones: ejecuciones,
        },
        {
            nombre: 'prioridad_operativa_id',
            etiqueta: 'Prioridad operativa',
            opciones: prioridades,
        },
        {
            nombre: 'responsable_id',
            etiqueta: 'Responsable',
            opciones: responsables.map(({ id, name }) => ({
                id,
                nombre: name,
            })),
        },
    ];

    function visitar(filtros: FiltrosTrabajo) {
        const query = Object.fromEntries(
            Object.entries(filtros).filter(([campo, valor]) =>
                campo === 'vencidos' || campo === 'sin_asignar'
                    ? valor === '1' || valor === true
                    : String(valor ?? '').trim() !== '',
            ),
        );
        router.visit((misTrabajos ? mis : index)({ query }), {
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
            aria-label="Filtros de trabajos"
        >
            <div className="grid gap-2 sm:max-w-lg">
                <Label htmlFor="buscar-trabajos">Buscar trabajos</Label>
                <div className="relative">
                    <Search
                        aria-hidden="true"
                        className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                    />
                    <Input
                        id="buscar-trabajos"
                        type="search"
                        placeholder="Título del trabajo o nombre de la iniciativa"
                        maxLength={150}
                        className="pl-9"
                        value={valores.buscar ?? ''}
                        aria-invalid={Boolean(errores.buscar)}
                        onChange={(evento) =>
                            setValores({
                                ...valores,
                                buscar: evento.target.value,
                            })
                        }
                    />
                </div>
                <InputError message={errores.buscar} />
            </div>
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                {opciones
                    .filter(
                        ({ nombre }) =>
                            puedeVerPlanificaciones || nombre !== 'origen',
                    )
                    .map(({ nombre, etiqueta, opciones }) => (
                        <CampoEditable
                            key={nombre}
                            campo={{
                                nombre,
                                etiqueta,
                                opciones,
                                tipo: 'select',
                                placeholder: 'Cualquiera',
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
            </div>
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div className="flex flex-wrap gap-4">
                    <Label className="flex min-h-9 items-center gap-2">
                        <Checkbox
                            checked={
                                String(valores.vencidos) === '1' ||
                                valores.vencidos === true
                            }
                            onCheckedChange={(marcado) =>
                                setValores({
                                    ...valores,
                                    vencidos: marcado === true ? '1' : '',
                                })
                            }
                        />
                        Vencidos
                    </Label>
                    {!misTrabajos && (
                        <Label className="flex min-h-9 items-center gap-2">
                            <Checkbox
                                checked={
                                    String(valores.sin_asignar) === '1' ||
                                    valores.sin_asignar === true
                                }
                                onCheckedChange={(marcado) =>
                                    setValores({
                                        ...valores,
                                        sin_asignar:
                                            marcado === true ? '1' : '',
                                    })
                                }
                            />
                            Sin asignar
                        </Label>
                    )}
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        disabled={procesando}
                        onClick={() => {
                            setValores({});
                            visitar({});
                        }}
                    >
                        Limpiar
                    </Button>
                    <Button type="submit" size="sm" disabled={procesando}>
                        Aplicar filtros
                    </Button>
                </div>
            </div>
        </form>
    );
}

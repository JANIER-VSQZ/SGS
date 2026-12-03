import { Form, Head, Link, useForm } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import EfemerideForm from '@/components/Solicitudes/Catalogos/Efemerides/EfemerideForm';
import EfemerideTable from '@/components/Solicitudes/Catalogos/Efemerides/EfemerideTable';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { estado, index } from '@/routes/catalogos/efemerides';
import type {
    Efemeride,
    EfemeridesPaginadas,
    FiltrosEfemeride,
    PermisosEfemeride,
    ProyectoParaEfemeride,
} from '@/types/Solicitudes/Catalogos/efemeride';

interface Props {
    efemerides: EfemeridesPaginadas;
    filtros: FiltrosEfemeride;
    permisos: PermisosEfemeride;
    proyectos: ProyectoParaEfemeride[];
}

type Operacion =
    | { tipo: 'crear' }
    | { tipo: 'editar' | 'estado'; efemeride: Efemeride };

export default function Index({
    efemerides,
    filtros,
    permisos,
    proyectos,
}: Props) {
    const [operacion, setOperacion] = useState<Operacion | null>(null);
    const encabezado = useRef<HTMLHeadingElement>(null);
    const disparador = useRef<HTMLButtonElement>(null);

    function abrirOperacion(siguiente: Operacion, boton: HTMLButtonElement) {
        disparador.current = boton;
        setOperacion(siguiente);
    }

    function restaurarFoco(event: Event) {
        event.preventDefault();
        const destino = disparador.current?.isConnected
            ? disparador.current
            : encabezado.current;
        destino?.focus();
    }

    function cerrarOperacion() {
        setOperacion(null);
    }

    return (
        <div className="flex min-w-0 flex-col gap-6 p-4 sm:p-6">
            <Head title="Efemérides" />
            <header className="flex flex-wrap items-center justify-between gap-3">
                <h1
                    ref={encabezado}
                    tabIndex={-1}
                    className="text-2xl font-semibold tracking-tight"
                >
                    Efemérides
                </h1>
                {permisos.crear && (
                    <Button
                        type="button"
                        onClick={(event) =>
                            abrirOperacion(
                                { tipo: 'crear' },
                                event.currentTarget,
                            )
                        }
                    >
                        <Plus /> Nueva efeméride
                    </Button>
                )}
            </header>

            <section
                aria-label="Catálogo de efemérides"
                className="min-w-0 rounded-xl border bg-card"
            >
                <Form
                    key={`${filtros.buscar ?? ''}-${filtros.estado ?? ''}`}
                    action={index()}
                    options={{ preserveScroll: true, replace: true }}
                    className="flex flex-wrap items-end gap-3 border-b p-4"
                >
                    <div className="grid min-w-0 flex-1 basis-48 gap-2">
                        <Label htmlFor="efemerides-buscar">Buscar</Label>
                        <Input
                            id="efemerides-buscar"
                            name="buscar"
                            type="search"
                            defaultValue={filtros.buscar ?? ''}
                            placeholder="Nombre de la efeméride"
                            maxLength={150}
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="efemerides-estado">Estado</Label>
                        <select
                            id="efemerides-estado"
                            name="estado"
                            defaultValue={filtros.estado ?? ''}
                            className="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option value="">Todas</option>
                            <option value="activo">Activas</option>
                            <option value="inactivo">Inactivas</option>
                        </select>
                    </div>
                    <Button type="submit">
                        <Search /> Buscar
                    </Button>
                    <Button variant="ghost" asChild>
                        <Link href={index()} replace preserveScroll>
                            Limpiar filtros
                        </Link>
                    </Button>
                </Form>
                <EfemerideTable
                    efemerides={efemerides}
                    permisos={permisos}
                    onAccion={(tipo, efemeride, boton) =>
                        abrirOperacion({ tipo, efemeride }, boton)
                    }
                />
            </section>

            {(operacion?.tipo === 'crear' || operacion?.tipo === 'editar') && (
                <EfemerideForm
                    efemeride={
                        operacion.tipo === 'editar' ? operacion.efemeride : null
                    }
                    proyectos={proyectos}
                    onClose={cerrarOperacion}
                    onCloseAutoFocus={restaurarFoco}
                />
            )}
            {operacion?.tipo === 'estado' && (
                <ConfirmarEstado
                    efemeride={operacion.efemeride}
                    onClose={cerrarOperacion}
                    onCloseAutoFocus={restaurarFoco}
                />
            )}
        </div>
    );
}

Index.layout = {
    breadcrumbs: [{ title: 'Efemérides', href: index() }],
};

function ConfirmarEstado({
    efemeride,
    onClose,
    onCloseAutoFocus,
}: {
    efemeride: Efemeride;
    onClose: () => void;
    onCloseAutoFocus: (event: Event) => void;
}) {
    const form = useForm({ activo: !efemeride.activo });
    const titulo = efemeride.activo
        ? 'Desactivar efeméride'
        : 'Activar efeméride';

    return (
        <Dialog
            open
            onOpenChange={(abierto) => {
                if (!abierto && !form.processing) onClose();
            }}
        >
            <DialogContent onCloseAutoFocus={onCloseAutoFocus}>
                <DialogHeader>
                    <DialogTitle>{titulo}</DialogTitle>
                    <DialogDescription>{efemeride.nombre}</DialogDescription>
                </DialogHeader>
                {efemeride.activo && (
                    <p className="text-sm text-muted-foreground">
                        Las planificaciones vinculadas conservarán esta
                        efeméride.
                    </p>
                )}
                <InputError role="alert" message={form.errors.activo} />
                <DialogFooter>
                    <DialogClose asChild>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={form.processing}
                        >
                            Cancelar
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        variant={efemeride.activo ? 'destructive' : 'default'}
                        disabled={form.processing}
                        onClick={() =>
                            form.submit(estado(efemeride.id), {
                                preserveScroll: true,
                                onSuccess: onClose,
                            })
                        }
                    >
                        {form.processing ? 'Guardando…' : titulo}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

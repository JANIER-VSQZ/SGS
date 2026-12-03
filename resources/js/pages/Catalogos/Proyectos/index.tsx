import { Head, useForm } from '@inertiajs/react';
import { Handshake, Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import PatrocinadoresDialog from '@/components/Solicitudes/Catalogos/Proyectos/PatrocinadoresDialog';
import ProyectoFilters from '@/components/Solicitudes/Catalogos/Proyectos/ProyectoFilters';
import ProyectoForm from '@/components/Solicitudes/Catalogos/Proyectos/ProyectoForm';
import ProyectoTable from '@/components/Solicitudes/Catalogos/Proyectos/ProyectoTable';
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
import { estado, index } from '@/routes/catalogos/proyectos';

import type {
    Patrocinador,
    PermisosPatrocinadores,
} from '@/types/Solicitudes/Catalogos/patrocinador';
import type {
    Proyecto,
    ProyectosPaginados,
    FiltrosProyecto,
    PermisosProyecto,
} from '@/types/Solicitudes/Catalogos/proyecto';

interface Props {
    proyectos: ProyectosPaginados;
    filtros: FiltrosProyecto;
    permisos: PermisosProyecto;
    patrocinadores: Patrocinador[];
    permisosPatrocinadores: PermisosPatrocinadores;
}

type Operacion =
    | { tipo: 'crear' }
    | { tipo: 'patrocinadores' }
    | { tipo: 'editar' | 'estado'; proyecto: Proyecto };

export default function Index({
    proyectos,
    filtros,
    permisos,
    patrocinadores,
    permisosPatrocinadores,
}: Props) {
    const [operacion, setOperacion] = useState<Operacion | null>(null);
    const encabezado = useRef<HTMLHeadingElement>(null);
    const disparador = useRef<HTMLButtonElement | null>(null);

    function abrirOperacion(
        siguiente: Operacion,
        boton: HTMLButtonElement | null,
    ) {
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
            <Head title="Catálogo de proyectos" />
            <header className="flex flex-wrap items-center justify-between gap-3">
                <div className="space-y-1">
                    <h1
                        ref={encabezado}
                        tabIndex={-1}
                        className="text-2xl font-semibold tracking-tight"
                    >
                        Catálogo de proyectos
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Consulta y administra los proyectos del SGS.
                    </p>
                </div>
                {(permisosPatrocinadores.ver || permisos.crear) && (
                    <div className="flex flex-wrap items-center gap-2">
                        {permisosPatrocinadores.ver && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={(event) =>
                                    abrirOperacion(
                                        { tipo: 'patrocinadores' },
                                        event.currentTarget,
                                    )
                                }
                            >
                                <Handshake /> Patrocinadores
                            </Button>
                        )}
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
                                <Plus /> Nuevo proyecto
                            </Button>
                        )}
                    </div>
                )}
            </header>
            <section className="min-w-0 rounded-xl border bg-card">
                <ProyectoFilters
                    key={`${filtros.buscar ?? ''}-${filtros.estado ?? ''}`}
                    filtros={filtros}
                />
                <ProyectoTable
                    proyectos={proyectos}
                    permisos={permisos}
                    onAccion={(tipo, proyecto, boton) =>
                        abrirOperacion({ tipo, proyecto }, boton)
                    }
                />
            </section>
            {operacion?.tipo === 'patrocinadores' && (
                <PatrocinadoresDialog
                    patrocinadores={patrocinadores}
                    permisos={permisosPatrocinadores}
                    onClose={cerrarOperacion}
                    onCloseAutoFocus={restaurarFoco}
                />
            )}
            {operacion?.tipo === 'estado' && (
                <ConfirmarEstado
                    proyecto={operacion.proyecto}
                    onClose={cerrarOperacion}
                    onCloseAutoFocus={restaurarFoco}
                />
            )}
            {(operacion?.tipo === 'crear' || operacion?.tipo === 'editar') && (
                <ProyectoForm
                    proyecto={
                        operacion.tipo === 'editar' ? operacion.proyecto : null
                    }
                    patrocinadores={patrocinadores}
                    onClose={cerrarOperacion}
                    onCloseAutoFocus={restaurarFoco}
                />
            )}
        </div>
    );
}

Index.layout = {
    breadcrumbs: [{ title: 'Proyectos', href: index() }],
};

interface ConfirmarEstadoProps {
    proyecto: Proyecto;
    onClose: () => void;
    onCloseAutoFocus: (event: Event) => void;
}

function ConfirmarEstado({
    proyecto,
    onClose,
    onCloseAutoFocus,
}: ConfirmarEstadoProps) {
    const form = useForm({
        activo: !proyecto.activo,
    });
    const titulo = proyecto.activo ? 'Desactivar proyecto' : 'Activar proyecto';

    function confirmarCambio() {
        form.submit(estado(proyecto.id), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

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
                    <DialogDescription>
                        {proyecto.activo
                            ? 'El proyecto dejará de estar disponible para nuevas solicitudes y conservará sus registros históricos.'
                            : 'El proyecto estará disponible nuevamente para nuevas solicitudes.'}
                    </DialogDescription>
                </DialogHeader>
                <p className="rounded-md bg-muted p-3 text-sm font-medium wrap-anywhere">
                    {proyecto.nombre}
                </p>
                <div aria-live="polite">
                    <InputError message={form.errors.activo} />
                </div>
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
                        variant={proyecto.activo ? 'destructive' : 'default'}
                        onClick={confirmarCambio}
                        disabled={form.processing}
                    >
                        {form.processing ? 'Procesando…' : titulo}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

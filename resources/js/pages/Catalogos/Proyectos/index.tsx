import { Head } from '@inertiajs/react';
import { Handshake, Plus } from 'lucide-react';
import ConfirmarCambioEstado from '@/components/Solicitudes/Catalogos/ConfirmarCambioEstado';
import PatrocinadoresDialog from '@/components/Solicitudes/Catalogos/Proyectos/PatrocinadoresDialog';
import ProyectoFilters from '@/components/Solicitudes/Catalogos/Proyectos/ProyectoFilters';
import ProyectoForm from '@/components/Solicitudes/Catalogos/Proyectos/ProyectoForm';
import ProyectoTable from '@/components/Solicitudes/Catalogos/Proyectos/ProyectoTable';
import { Button } from '@/components/ui/button';
import { useDialogoConFoco } from '@/hooks/use-dialogo-con-foco';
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
    const {
        dialogo: operacion,
        encabezado,
        abrir: abrirOperacion,
        cerrar: cerrarOperacion,
        devolverFoco: restaurarFoco,
    } = useDialogoConFoco<Operacion>();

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
                <ConfirmarCambioEstado
                    registro={operacion.proyecto}
                    estado={estado}
                    variante="proyecto"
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

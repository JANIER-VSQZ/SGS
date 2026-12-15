import { Link } from '@inertiajs/react';
import {
    BriefcaseBusiness,
    CalendarDays,
    CalendarPlus,
    ClipboardList,
    FilePlus2,
    ListChecks,
    ShieldCheck,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { index as administrarRoles } from '@/routes/admin/roles';
import { index as administrarUsuarios } from '@/routes/admin/usuarios';
import { index as calendario } from '@/routes/calendario';
import { create as nuevaPlanificacion } from '@/routes/planificaciones';
import {
    create as nuevaSolicitud,
    index as misSolicitudes,
} from '@/routes/solicitudes';
import { index as revisarSolicitudes } from '@/routes/solicitudes/aprobaciones';
import { mis as misTrabajos } from '@/routes/trabajos';
import type { AccesoRapido, DashboardProps } from '@/types/dashboard';
import type { RouteDefinition } from '@/wayfinder';

type OpcionesAcceso = {
    etiqueta: string;
    icono: LucideIcon;
    destino: () => RouteDefinition<'get'>;
};

const opciones: Record<AccesoRapido, OpcionesAcceso> = {
    nueva_solicitud: {
        etiqueta: 'Nueva solicitud',
        icono: FilePlus2,
        destino: nuevaSolicitud,
    },

    nueva_planificacion: {
        etiqueta: 'Nueva planificación',
        icono: CalendarPlus,
        destino: nuevaPlanificacion,
    },

    mis_solicitudes: {
        etiqueta: 'Mis solicitudes',
        icono: ClipboardList,
        destino: misSolicitudes,
    },

    mis_trabajos: {
        etiqueta: 'Mis trabajos',
        icono: BriefcaseBusiness,
        destino: misTrabajos,
    },

    calendario: {
        etiqueta: 'Calendario',
        icono: CalendarDays,
        destino: calendario,
    },

    revisar_solicitudes: {
        etiqueta: 'Revisar sollicitudes',
        icono: ListChecks,
        destino: revisarSolicitudes,
    },

    administrar_usuarios: {
        etiqueta: 'Administrar usuarios',
        icono: Users,
        destino: administrarUsuarios,
    },
    
    administrar_roles: {
        etiqueta: 'Administrar roles',
        icono: ShieldCheck,
        destino: administrarRoles,
    },
};

export default function AccesosRapidos({
    accesosRapidos,
}: Pick<DashboardProps, 'accesosRapidos'>){
    if (accesosRapidos.length === 0) {
        return null;
    }

    return (
        <nav
            aria-labelledby='titulo-accesos-rapidos'
            className='@container grid gap-3' 
        >
            <h2 id = 'titulo-accesos-rapidos' className='text-base font-semibold'>
                Accesos rápidos
            </h2>

            <ul className='grid grid-cols-1 gap-2 @sm:grid-cols-2 @2xl:grid-cols-3 @4xl:grid-cols-4'>
                {accesosRapidos.map((clave)=>{
                    const { etiqueta, icono: Icono, destino} = opciones[clave];

                    return (
                        <li key={clave}>
                            <Button
                                asChild
                                variant={
                                    clave === 'nueva_solicitud'
                                        ? 'default'
                                        : 'outline'   
                                }
                                className='h-full min-h-11 w-full justify-start whitespace-normal text-left shadow-none'
                            >
                                <Link href={destino()}>
                                    <Icono aria-hidden='true'/>
                                    {etiqueta}
                                </Link>

                            </Button>
                        </li>
                    );
                })}

            </ul>

        </nav>
    );
}

import { Head } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ReactNode } from 'react';
import CatalogoFilters from '@/components/Solicitudes/Catalogos/CatalogoFilters';
import CatalogoTable from '@/components/Solicitudes/Catalogos/CatalogoTable';
import ConfirmarCambioEstado from '@/components/Solicitudes/Catalogos/ConfirmarCambioEstado';
import { Button } from '@/components/ui/button';
import type {
    CatalogoProps,
    ColumnaCatalogo,
    PropsDialogoCatalogo,
    RegistroCatalogo,
    RutasCatalogo,
} from '@/types/Solicitudes/Catalogos/catalogo';

interface Props<T> extends CatalogoProps<T> {
    titulo: string;
    descripcion: string;
    crear: string;
    rutas: RutasCatalogo;
    columnas: ColumnaCatalogo<T>[];
    buscar?: string;
    filtrosAdicionales?: (errors: Partial<Record<string, string>>) => ReactNode;
    formulario: (
        props: PropsDialogoCatalogo & { registro: T | null },
    ) => ReactNode;
}

type Operacion<T> =
    | { tipo: 'crear' }
    | { tipo: 'editar' | 'estado'; registro: T };

export default function CatalogoPage<T extends RegistroCatalogo>({
    titulo,
    descripcion,
    crear,
    rutas,
    registros,
    filtros,
    permisos,
    columnas,
    buscar = 'Nombre',
    filtrosAdicionales,
    formulario,
}: Props<T>) {
    const [operacion, setOperacion] = useState<Operacion<T> | null>(null);
    const encabezado = useRef<HTMLHeadingElement>(null);
    const disparador = useRef<HTMLButtonElement>(null);

    function abrirOperacion(siguiente: Operacion<T>, boton: HTMLButtonElement) {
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

    const dialogo = {
        onClose: () => setOperacion(null),
        onCloseAutoFocus: restaurarFoco,
    };

    return (
        <div className="flex min-w-0 flex-col gap-6 p-4 sm:p-6">
            <Head title={titulo} />
            <header className="flex flex-wrap items-center justify-between gap-3">
                <div className="grid gap-1">
                    <h1
                        ref={encabezado}
                        tabIndex={-1}
                        className="text-2xl font-semibold tracking-tight"
                    >
                        {titulo}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {descripcion}
                    </p>
                </div>
                {permisos.crear && (
                    <Button
                        onClick={(event) =>
                            abrirOperacion(
                                { tipo: 'crear' },
                                event.currentTarget,
                            )
                        }
                    >
                        <Plus /> {crear}
                    </Button>
                )}
            </header>
            <section
                aria-label={titulo}
                className="min-w-0 rounded-xl border bg-card"
            >
                <CatalogoFilters
                    filtros={filtros}
                    index={rutas.index}
                    placeholder={buscar}
                    filtrosAdicionales={filtrosAdicionales}
                />
                <CatalogoTable
                    titulo={titulo}
                    registros={registros}
                    columnas={columnas}
                    permisos={permisos}
                    onAccion={(tipo, registro, boton) =>
                        abrirOperacion({ tipo, registro }, boton)
                    }
                />
            </section>
            {operacion?.tipo === 'estado' && (
                <ConfirmarCambioEstado
                    {...dialogo}
                    registro={operacion.registro}
                    estado={rutas.estado}
                />
            )}
            {(operacion?.tipo === 'crear' || operacion?.tipo === 'editar') &&
                formulario({
                    ...dialogo,
                    registro:
                        operacion.tipo === 'editar' ? operacion.registro : null,
                })}
        </div>
    );
}

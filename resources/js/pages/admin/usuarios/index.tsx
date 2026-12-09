import { Form, Head, Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import GestionUsuariosDialog from '@/components/gestion-usuarios-dialog';
import GestionUsuariosTabla from '@/components/gestion-usuarios-tabla';
import { PaginacionRango } from '@/components/paginacion';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { claseSelectorUsuarios, etiquetaRol } from '@/lib/gestion-usuarios';
import { index } from '@/routes/admin/usuarios';
import type { GestionUsuariosProps, Operacion } from '@/types/gestion-usuarios';
import type { Pagina, RangoPagina } from '@/types/paginacion';

function Paginacion({
    datos,
    filtros,
}: {
    datos: Pagina<unknown> & RangoPagina;
    filtros: GestionUsuariosProps['filtros'];
}) {
    const { current_page: pagina, last_page: ultima } = datos;
    const enlace = (destino: number) =>
        index({
            query: { ...filtros, page: destino },
        });

    return (
        <PaginacionRango
            desde={datos.from}
            hasta={datos.to}
            total={datos.total}
            pagina={pagina}
            ultima={ultima}
            anterior={pagina > 1 ? enlace(pagina - 1) : null}
            siguiente={pagina < ultima ? enlace(pagina + 1) : null}
        />
    );
}

export default function UsuariosIndex({
    usuarios,
    empleados,
    roles,
    filtros,
    permisos,
}: GestionUsuariosProps) {
    const [operacion, seleccionar] = useState<Operacion | null>(null);
    const esUsuarios = filtros.tab === 'usuarios';
    const datos = usuarios ?? empleados;
    return (
        <main className="flex min-w-0 flex-col gap-6 p-4 sm:p-6">
            <Head title="Gestión de usuarios" />
            <header className="space-y-1">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Gestión de usuarios
                </h1>
                <p className="text-sm text-muted-foreground">
                    Crea cuentas desde el directorio de empleados y administra
                    el acceso al sistema.
                </p>
            </header>
            <section className="min-w-0 rounded-xl border bg-card">
                <nav
                    aria-label="Listados de cuentas"
                    className="flex flex-wrap gap-2 border-b p-4"
                >
                    <Button
                        asChild
                        variant={esUsuarios ? 'secondary' : 'ghost'}
                    >
                        <Link
                            href={index()}
                            aria-current={esUsuarios ? 'page' : undefined}
                        >
                            Usuarios registrados
                        </Link>
                    </Button>
                    <Button
                        asChild
                        variant={!esUsuarios ? 'secondary' : 'ghost'}
                    >
                        <Link
                            href={index({ query: { tab: 'empleados' } })}
                            aria-current={!esUsuarios ? 'page' : undefined}
                        >
                            Empleados sin cuenta
                        </Link>
                    </Button>
                </nav>
                <Form
                    key={JSON.stringify(filtros)}
                    action={index()}
                    className="flex flex-wrap items-end gap-3 border-b p-4"
                    options={{ preserveScroll: true }}
                >
                    {({ processing }) => (
                        <>
                            <input
                                type="hidden"
                                name="tab"
                                value={filtros.tab}
                            />
                            <div className="grid min-w-0 flex-1 basis-48 gap-2">
                                <Label htmlFor="usuarios-busqueda">
                                    Buscar
                                </Label>
                                <Input
                                    id="usuarios-busqueda"
                                    name="q"
                                    type="search"
                                    placeholder="Nombre o correo"
                                    defaultValue={filtros.q}
                                    maxLength={120}
                                />
                            </div>
                            {esUsuarios && (
                                <div className="grid gap-2">
                                    <Label htmlFor="usuarios-rol">Rol</Label>
                                    <select
                                        id="usuarios-rol"
                                        name="rol"
                                        className={claseSelectorUsuarios}
                                        defaultValue={filtros.rol ?? ''}
                                    >
                                        <option value="">Todos</option>
                                        {roles.map((opcion) => (
                                            <option
                                                key={opcion.id}
                                                value={opcion.id}
                                            >
                                                {etiquetaRol(opcion.nombre)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="usuarios-estado">Estado</Label>
                                <select
                                    id="usuarios-estado"
                                    name="estado"
                                    className={claseSelectorUsuarios}
                                    defaultValue={filtros.estado}
                                >
                                    <option value="">Todos</option>
                                    <option value="activo">Activo</option>
                                    <option value="inactivo">Inactivo</option>
                                </select>
                            </div>
                            <Button disabled={processing}>
                                <Search />
                                {processing ? 'Buscando…' : 'Buscar'}
                            </Button>
                            {(filtros.q || filtros.rol || filtros.estado) && (
                                <Button variant="ghost" asChild>
                                    <Link
                                        href={index({
                                            query: { tab: filtros.tab },
                                        })}
                                    >
                                        Limpiar filtros
                                    </Link>
                                </Button>
                            )}
                        </>
                    )}
                </Form>
                <GestionUsuariosTabla
                    usuarios={usuarios}
                    empleados={empleados}
                    permisos={permisos}
                    esUsuarios={esUsuarios}
                    seleccionar={seleccionar}
                />
                {datos && <Paginacion datos={datos} filtros={filtros} />}
            </section>
            {operacion && (
                <GestionUsuariosDialog
                    operacion={operacion}
                    roles={roles}
                    cerrar={() => seleccionar(null)}
                />
            )}
        </main>
    );
}

UsuariosIndex.layout = {
    breadcrumbs: [{ title: 'Gestión de usuarios', href: index() }],
};

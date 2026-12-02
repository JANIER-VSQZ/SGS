import { Form, Head, Link } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    Ellipsis,
    Search,
    UserPlus,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    index,
    store,
    rol,
    estado,
    restablecer,
} from '@/routes/admin/usuarios';

type Rol = { id: number; nombre: string };
type Persona = { id: number; nombre: string; fotografia: string | null };
type Usuario = Persona & {
    correo: string;
    empleado: string | null;
    roles: Rol[];
    activo: boolean;
    empleado_inactivo: boolean;
    es_propio: boolean;
    creado: string | null;
};
type Empleado = Persona & {
    correo: string | null;
    tipo_correo: string | null;
    correo_principal: boolean;
    puesto: string | null;
    sede: string | null;
    activo: boolean;
    motivo: keyof typeof impedimentos | null;
};
type DatosPaginados<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};
type Filtros = {
    tab: 'usuarios' | 'empleados';
    q: string;
    estado: '' | 'activo' | 'inactivo';
    rol: number | null;
};
type Permisos = {
    crear: boolean;
    cambiar_rol: boolean;
    cambiar_estado: boolean;
    restablecer: boolean;
};
type Props = {
    usuarios: DatosPaginados<Usuario> | null;
    empleados: DatosPaginados<Empleado> | null;
    roles: Rol[];
    permisos: Permisos;
    filtros: Filtros;
    indicadores: {
        registrados: number;
        activos: number;
        inactivos: number;
        empleados_sin_cuenta: number;
    };
};
type Operacion =
    | { tipo: 'crear'; empleado: Empleado }
    | { tipo: 'rol' | 'estado' | 'restablecer'; usuario: Usuario };

const impedimentos = {
    empleado_inactivo: 'Empleado inactivo',
    sin_correo: 'Sin correo elegible',
    correo_invalido: 'Correo inválido',
    correo_duplicado: 'Correo ya registrado',
};

const selector =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-invalid:border-destructive';
const celda = 'px-4 py-3 align-middle';

const fechaHonduras = new Intl.DateTimeFormat('es-HN', {
    dateStyle: 'medium',
    timeZone: 'UTC',
});

function etiquetaRol(nombre: string) {
    const etiqueta = nombre.replaceAll('_', ' ');

    return etiqueta.charAt(0).toLocaleUpperCase('es-HN') + etiqueta.slice(1);
}

function etiquetaCorreo(empleado: Empleado) {
    if (!empleado.tipo_correo) {
        return '—';
    }

    const tipo =
        empleado.tipo_correo === 'institucional' ? 'Institucional' : 'Personal';

    return empleado.correo_principal ? tipo + ' principal' : tipo;
}

function Identidad({ persona }: { persona: Persona }) {
    const iniciales = persona.nombre
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((palabra) => palabra.charAt(0).toLocaleUpperCase('es-HN'))
        .join('');

    return (
        <span className="flex items-center gap-3 font-medium">
            <Avatar className="shrink-0" aria-hidden="true">
                {persona.fotografia && (
                    <AvatarImage src={persona.fotografia} alt="" />
                )}
                <AvatarFallback>{iniciales}</AvatarFallback>
            </Avatar>
            {persona.nombre}
        </span>
    );
}

function Estado({ activo }: { activo: boolean }) {
    return (
        <Badge variant={activo ? 'secondary' : 'outline'}>
            {activo ? 'Activo' : 'Inactivo'}
        </Badge>
    );
}

function Paginacion({
    datos,
    filtros,
}: {
    datos: DatosPaginados<unknown>;
    filtros: Filtros;
}) {
    if (!datos.total) {
        return null;
    }

    const { current_page: pagina, last_page: ultima } = datos;
    const enlace = (destino: number) =>
        index({
            query: { ...filtros, page: destino },
        });

    return (
        <nav
            aria-label="Paginación"
            className="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3"
        >
            <p className="text-sm text-muted-foreground">
                {datos.from}–{datos.to} de {datos.total}
            </p>
            <div className="flex items-center gap-2">
                {pagina > 1 && (
                    <Button variant="outline" size="icon" asChild>
                        <Link
                            href={enlace(pagina - 1)}
                            aria-label="Página anterior"
                            preserveScroll
                        >
                            <ChevronLeft />
                        </Link>
                    </Button>
                )}
                <span className="text-sm" aria-current="page">
                    Página {pagina} de {ultima}
                </span>
                {pagina < ultima && (
                    <Button variant="outline" size="icon" asChild>
                        <Link
                            href={enlace(pagina + 1)}
                            aria-label="Página siguiente"
                            preserveScroll
                        >
                            <ChevronRight />
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}

function AccionesUsuario({
    usuario,
    permisos,
    seleccionar,
}: {
    usuario: Usuario;
    permisos: Permisos;
    seleccionar: (operacion: Operacion) => void;
}) {
    const puedeCambiarRol = permisos.cambiar_rol && !usuario.es_propio;
    const puedeCambiarEstado =
        permisos.cambiar_estado &&
        !usuario.es_propio &&
        (usuario.activo || !usuario.empleado_inactivo);

    if (!puedeCambiarRol && !puedeCambiarEstado && !permisos.restablecer) {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={'Acciones de ' + usuario.nombre}
                >
                    <Ellipsis />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {puedeCambiarRol && (
                    <DropdownMenuItem
                        onSelect={() => seleccionar({ tipo: 'rol', usuario })}
                    >
                        Cambiar rol
                    </DropdownMenuItem>
                )}
                {permisos.cambiar_estado && !usuario.es_propio && (
                    <DropdownMenuItem
                        disabled={!puedeCambiarEstado}
                        onSelect={() =>
                            seleccionar({ tipo: 'estado', usuario })
                        }
                    >
                        {usuario.activo ? 'Desactivar' : 'Activar'}
                        {!puedeCambiarEstado && ' (empleado inactivo)'}
                    </DropdownMenuItem>
                )}
                {permisos.restablecer && (
                    <DropdownMenuItem
                        onSelect={() =>
                            seleccionar({ tipo: 'restablecer', usuario })
                        }
                    >
                        Enviar enlace de contraseña
                    </DropdownMenuItem>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function Confirmacion({
    operacion,
    roles,
    cerrar,
}: {
    operacion: Operacion;
    roles: Rol[];
    cerrar: () => void;
}) {
    const { tipo } = operacion;
    const usuario = tipo === 'crear' ? null : operacion.usuario;
    const empleado = tipo === 'crear' ? operacion.empleado : null;
    const nombre = usuario?.nombre ?? empleado?.nombre;
    const operacionEstado = usuario?.activo
        ? 'Desactivar cuenta'
        : 'Activar cuenta';
    const configuracion = {
        crear: {
            titulo: 'Crear cuenta',
            descripcion:
                'Se enviará un enlace para que el empleado establezca su contraseña.',
            campo: 'empleado_id',
        },
        rol: {
            titulo: 'Cambiar rol',
            descripcion: 'La cuenta tendrá un solo rol después de confirmar.',
            campo: 'role_id',
        },
        estado: {
            titulo: operacionEstado,
            descripcion: usuario?.activo
                ? 'La persona perderá el acceso al sistema. Se conservarán su rol y su historial.'
                : 'La persona recuperará el acceso con el rol que tiene asignado.',
            campo: 'is_active',
        },
        restablecer: {
            titulo: 'Enviar enlace de contraseña',
            descripcion:
                'Se enviará un enlace para establecer o restablecer la contraseña.',
            campo: '',
        },
    }[tipo];
    const destino =
        tipo === 'crear'
            ? store()
            : tipo === 'rol'
              ? rol(operacion.usuario.id)
              : tipo === 'estado'
                ? estado(operacion.usuario.id)
                : restablecer(operacion.usuario.id);

    return (
        <Dialog
            open
            onOpenChange={(abierto) => {
                if (!abierto) cerrar();
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{configuracion.titulo}</DialogTitle>
                    <DialogDescription>
                        {configuracion.descripcion}
                    </DialogDescription>
                </DialogHeader>
                <Form
                    action={destino}
                    onSuccess={cerrar}
                    disableWhileProcessing
                    options={{ preserveScroll: true }}
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="rounded-md bg-muted p-3 text-sm">
                                <p className="font-medium">{nombre}</p>
                                <p className="break-words text-muted-foreground">
                                    {usuario?.correo ?? empleado?.correo}
                                </p>
                                {empleado && (
                                    <p className="mt-2">
                                        {etiquetaCorreo(empleado)} · Solicitante
                                        · Activo
                                    </p>
                                )}
                                {tipo === 'rol' && usuario && (
                                    <p className="mt-2">
                                        Rol actual:{' '}
                                        {usuario.roles
                                            .map((actual) =>
                                                etiquetaRol(actual.nombre),
                                            )
                                            .join(', ') || 'Sin rol'}
                                    </p>
                                )}
                            </div>
                            {empleado && (
                                <input
                                    type="hidden"
                                    name="empleado_id"
                                    value={empleado.id}
                                />
                            )}
                            {tipo === 'estado' && (
                                <input
                                    type="hidden"
                                    name="is_active"
                                    value={usuario?.activo ? '0' : '1'}
                                />
                            )}
                            {tipo === 'rol' && usuario && (
                                <div className="grid gap-2">
                                    <Label htmlFor="nuevo-rol">Nuevo rol</Label>
                                    <select
                                        id="nuevo-rol"
                                        name="role_id"
                                        className={selector}
                                        defaultValue={
                                            usuario.roles.length === 1
                                                ? usuario.roles[0].id
                                                : ''
                                        }
                                        aria-invalid={Boolean(errors.role_id)}
                                        aria-describedby={
                                            errors.role_id
                                                ? 'operacion-error'
                                                : undefined
                                        }
                                        required
                                    >
                                        <option value="" disabled>
                                            Selecciona un rol
                                        </option>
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
                            <div id="operacion-error" aria-live="polite">
                                <InputError
                                    message={errors[configuracion.campo]}
                                />
                            </div>
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button
                                    disabled={processing}
                                    variant={
                                        tipo === 'estado' && usuario?.activo
                                            ? 'destructive'
                                            : 'default'
                                    }
                                >
                                    {processing
                                        ? 'Procesando…'
                                        : configuracion.titulo}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export default function UsuariosIndex({
    usuarios,
    empleados,
    roles,
    filtros,
    permisos,
    indicadores,
}: Props) {
    const [operacion, seleccionar] = useState<Operacion | null>(null);
    const esUsuarios = filtros.tab === 'usuarios';
    const datos = usuarios ?? empleados;
    const columnas = esUsuarios
        ? [
              'Nombre',
              'Correo electrónico',
              'Empleado vinculado',
              'Rol',
              'Estado',
              'Fecha de creación',
              'Acciones',
          ]
        : [
              'Empleado',
              'Correo seleccionado',
              'Tipo de correo',
              'Puesto',
              'Sede',
              'Estado',
              'Disponibilidad',
              'Acción',
          ];

    return (
        <main className="flex min-w-0 flex-col gap-6 p-4 sm:p-6">
            <Head title="Gestión de usuarios" />
            <header className="space-y-1">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Gestión de usuarios
                </h1>
                <p className="text-sm text-muted-foreground">
                    Crea cuentas desde el directorio de empleados y administra
                    el acceso al SGS.
                </p>
            </header>
            <dl className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                {(
                    [
                        ['Usuarios registrados', indicadores.registrados],
                        ['Activos', indicadores.activos],
                        ['Inactivos', indicadores.inactivos],
                        [
                            'Empleados sin cuenta',
                            indicadores.empleados_sin_cuenta,
                        ],
                    ] as const
                ).map(([etiqueta, valor]) => (
                    <Card key={etiqueta} className="py-4">
                        <CardContent className="space-y-1 px-4">
                            <dt className="text-sm text-muted-foreground">
                                {etiqueta}
                            </dt>
                            <dd className="text-2xl font-semibold tabular-nums">
                                {valor}
                            </dd>
                        </CardContent>
                    </Card>
                ))}
            </dl>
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
                                        className={selector}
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
                                    className={selector}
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
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <caption className="sr-only">
                            {esUsuarios
                                ? 'Usuarios registrados'
                                : 'Empleados sin cuenta'}
                        </caption>
                        <thead className="border-b bg-muted/50 text-muted-foreground">
                            <tr>
                                {columnas.map((columna) => (
                                    <th
                                        scope="col"
                                        className="px-4 py-3 font-medium whitespace-nowrap"
                                        key={columna}
                                    >
                                        {columna}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {usuarios?.data.map((usuario) => (
                                <tr key={usuario.id}>
                                    <th scope="row" className={celda}>
                                        <Identidad persona={usuario} />
                                    </th>
                                    <td className={celda}>{usuario.correo}</td>
                                    <td className={celda}>
                                        {usuario.empleado ?? '—'}
                                    </td>
                                    <td className={celda}>
                                        <div className="flex flex-wrap gap-1">
                                            {usuario.roles.length
                                                ? usuario.roles.map(
                                                      (asignado) => (
                                                          <Badge
                                                              key={asignado.id}
                                                              variant="outline"
                                                          >
                                                              {etiquetaRol(
                                                                  asignado.nombre,
                                                              )}
                                                          </Badge>
                                                      ),
                                                  )
                                                : 'Sin rol'}
                                        </div>
                                    </td>
                                    <td className={celda}>
                                        <Estado activo={usuario.activo} />
                                    </td>
                                    <td className={celda}>
                                        {usuario.creado
                                            ? fechaHonduras.format(
                                                  new Date(usuario.creado),
                                              )
                                            : '—'}
                                    </td>
                                    <td className={celda}>
                                        <AccionesUsuario
                                            usuario={usuario}
                                            permisos={permisos}
                                            seleccionar={seleccionar}
                                        />
                                    </td>
                                </tr>
                            ))}
                            {empleados?.data.map((empleado) => (
                                <tr key={empleado.id}>
                                    <th scope="row" className={celda}>
                                        <Identidad persona={empleado} />
                                    </th>
                                    <td className={celda}>
                                        {empleado.correo ?? '—'}
                                    </td>
                                    <td className={celda}>
                                        {etiquetaCorreo(empleado)}
                                    </td>
                                    <td className={celda}>
                                        {empleado.puesto ?? '—'}
                                    </td>
                                    <td className={celda}>
                                        {empleado.sede ?? '—'}
                                    </td>
                                    <td className={celda}>
                                        <Estado activo={empleado.activo} />
                                    </td>
                                    <td className={celda}>
                                        <Badge
                                            variant="outline"
                                            className={
                                                empleado.motivo
                                                    ? 'border-destructive/40 text-destructive dark:text-red-400'
                                                    : ''
                                            }
                                        >
                                            {empleado.motivo
                                                ? impedimentos[empleado.motivo]
                                                : 'Disponible'}
                                        </Badge>
                                    </td>
                                    <td className={celda}>
                                        {permisos.crear && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                disabled={
                                                    empleado.motivo !== null
                                                }
                                                onClick={() =>
                                                    seleccionar({
                                                        tipo: 'crear',
                                                        empleado,
                                                    })
                                                }
                                                aria-label={
                                                    'Crear cuenta para ' +
                                                    empleado.nombre
                                                }
                                            >
                                                <UserPlus /> Crear cuenta
                                            </Button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {!datos?.data.length && (
                                <tr>
                                    <td
                                        colSpan={columnas.length}
                                        className="px-4 py-12 text-center text-muted-foreground"
                                    >
                                        {esUsuarios
                                            ? 'No se encontraron usuarios.'
                                            : 'No se encontraron empleados sin cuenta.'}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                {datos && <Paginacion datos={datos} filtros={filtros} />}
            </section>
            {operacion && (
                <Confirmacion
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

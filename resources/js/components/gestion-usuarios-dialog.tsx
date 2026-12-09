import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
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
import { Label } from '@/components/ui/label';
import {
    claseSelectorUsuarios,
    etiquetaCorreo,
    etiquetaRol,
} from '@/lib/gestion-usuarios';
import { store, rol, estado, restablecer } from '@/routes/admin/usuarios';
import type { Operacion, Rol } from '@/types/gestion-usuarios';

export default function GestionUsuariosDialog({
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
                                        className={claseSelectorUsuarios}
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

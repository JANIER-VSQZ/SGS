import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState, type SubmitEvent } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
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
import { estado, store, update } from '@/routes/catalogos/patrocinadores';
import type {
    Patrocinador,
    PermisosPatrocinadores,
} from '@/types/Solicitudes/Catalogos/patrocinador';

interface Props {
    patrocinadores: Patrocinador[];
    permisos: PermisosPatrocinadores;
    onClose: () => void;
    onCloseAutoFocus: (event: Event) => void;
}

export default function PatrocinadoresDialog({
    patrocinadores,
    permisos,
    onClose,
    onCloseAutoFocus,
}: Props) {
    const [editando, setEditando] = useState<Patrocinador | null>(null);
    const nombreInput = useRef<HTMLInputElement>(null);
    const form = useForm({ nombre: '' });
    const estadoForm = useForm({ activo: true });
    const guardando = form.processing || estadoForm.processing;

    useEffect(() => {
        if (editando) nombreInput.current?.focus();
    }, [editando]);

    function editar(patrocinador: Patrocinador) {
        setEditando(patrocinador);
        form.setData('nombre', patrocinador.nombre);
        form.clearErrors();
    }

    function limpiarFormulario() {
        setEditando(null);
        form.setData('nombre', '');
        form.clearErrors();
    }

    function guardar(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();

        form.submit(editando ? update(editando.id) : store(), {
            preserveScroll: true,
            onSuccess: limpiarFormulario,
        });
    }

    function cambiarEstado(patrocinador: Patrocinador) {
        estadoForm.transform(() => ({ activo: !patrocinador.activo }));
        estadoForm.submit(estado(patrocinador.id), { preserveScroll: true });
    }

    return (
        <Dialog
            open
            onOpenChange={(abierto) => {
                if (!abierto && !guardando) onClose();
            }}
        >
            <DialogContent
                className="max-h-[calc(100dvh-2rem)] overflow-y-auto"
                onCloseAutoFocus={onCloseAutoFocus}
            >
                <DialogHeader>
                    <DialogTitle>Patrocinadores</DialogTitle>
                    <DialogDescription>
                        Catálogo de patrocinadores que se pueden vincular a
                        proyectos.
                    </DialogDescription>
                </DialogHeader>
                {(permisos.crear || editando) && (
                    <form
                        className="grid gap-2 rounded-md border p-3"
                        onSubmit={guardar}
                    >
                        <Label htmlFor="patrocinador-nombre">
                            {editando
                                ? 'Editar nombre del patrocinador'
                                : 'Nombre del nuevo patrocinador'}
                        </Label>
                        <Input
                            ref={nombreInput}
                            id="patrocinador-nombre"
                            name="nombre"
                            value={form.data.nombre}
                            onChange={(event) =>
                                form.setData('nombre', event.target.value)
                            }
                            maxLength={150}
                            required
                            disabled={guardando}
                            aria-invalid={Boolean(form.errors.nombre)}
                            aria-describedby={
                                form.errors.nombre
                                    ? 'patrocinador-nombre-error'
                                    : undefined
                            }
                        />
                        <InputError
                            id="patrocinador-nombre-error"
                            role="alert"
                            message={form.errors.nombre}
                        />
                        <div className="flex flex-wrap justify-end gap-2">
                            {editando && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    disabled={guardando}
                                    onClick={limpiarFormulario}
                                >
                                    Cancelar edición
                                </Button>
                            )}
                            <Button type="submit" disabled={guardando}>
                                {form.processing
                                    ? 'Guardando…'
                                    : editando
                                      ? 'Guardar cambios'
                                      : 'Registrar patrocinador'}
                            </Button>
                        </div>
                    </form>
                )}
                {patrocinadores.length > 0 ? (
                    <ul
                        aria-label="Patrocinadores registrados"
                        className="divide-y rounded-md border"
                    >
                        {patrocinadores.map((patrocinador) => (
                            <li
                                key={patrocinador.id}
                                className="flex flex-wrap items-center gap-2 p-3"
                            >
                                <div className="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                                    <span className="text-sm font-medium wrap-anywhere">
                                        {patrocinador.nombre}
                                    </span>
                                    <Badge
                                        variant={
                                            patrocinador.activo
                                                ? 'secondary'
                                                : 'outline'
                                        }
                                    >
                                        {patrocinador.activo
                                            ? 'Activo'
                                            : 'Inactivo'}
                                    </Badge>
                                </div>
                                {(permisos.editar ||
                                    permisos.cambiarEstado) && (
                                    <div className="flex flex-wrap items-center gap-1">
                                        {permisos.editar && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                aria-label={`Editar ${patrocinador.nombre}`}
                                                disabled={guardando}
                                                onClick={() =>
                                                    editar(patrocinador)
                                                }
                                            >
                                                Editar
                                            </Button>
                                        )}
                                        {permisos.cambiarEstado && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                aria-label={`${patrocinador.activo ? 'Desactivar' : 'Activar'} ${patrocinador.nombre}`}
                                                disabled={guardando}
                                                onClick={() =>
                                                    cambiarEstado(patrocinador)
                                                }
                                            >
                                                {patrocinador.activo
                                                    ? 'Desactivar'
                                                    : 'Activar'}
                                            </Button>
                                        )}
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="rounded-md border p-4 text-center text-sm text-muted-foreground">
                        No hay patrocinadores registrados.
                    </p>
                )}
                <InputError role="alert" message={estadoForm.errors.activo} />
                <DialogFooter>
                    <DialogClose asChild>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={guardando}
                        >
                            Cerrar
                        </Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

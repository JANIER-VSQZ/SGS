import { useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    CampoCatalogo,
    PropsDialogoCatalogo,
    RegistroCatalogo,
    RutasCatalogo,
} from '@/types/Solicitudes/Catalogos/catalogo';

interface Props<T> extends PropsDialogoCatalogo {
    registro: T | null;
    campos: CampoCatalogo<T>[];
    rutas: RutasCatalogo;
    titulo: string;
    ayuda: string;
}

export default function CatalogoForm<T extends RegistroCatalogo>({
    registro,
    campos,
    rutas,
    titulo,
    ayuda,
    onClose,
    onCloseAutoFocus,
}: Props<T>) {
    const form = useForm<Record<string, string>>(
        Object.fromEntries(
            campos.map(({ nombre }) => [
                nombre,
                String(registro?.[nombre] ?? ''),
            ]),
        ),
    );

    function guardar(event: SubmitEvent<HTMLFormElement>) {
        event.preventDefault();
        const destino = registro ? rutas.update(registro.id) : rutas.store();

        if (!form.processing) {
            form.submit(destino, { preserveScroll: true, onSuccess: onClose });
        }
    }

    return (
        <Dialog
            open
            onOpenChange={(abierto) => {
                if (!abierto && !form.processing) onClose();
            }}
        >
            <DialogContent
                className="max-h-[calc(100dvh-2rem)] overflow-y-auto"
                onCloseAutoFocus={onCloseAutoFocus}
            >
                <DialogHeader>
                    <DialogTitle>{titulo}</DialogTitle>
                    <DialogDescription>{ayuda}</DialogDescription>
                </DialogHeader>
                <form className="grid gap-4" onSubmit={guardar}>
                    <fieldset disabled={form.processing} className="grid gap-4">
                        {campos.map((campo) => {
                            const id = `catalogo-campo-${campo.nombre}`;
                            const error = form.errors[campo.nombre];
                            const atributos = {
                                id,
                                name: campo.nombre,
                                value: form.data[campo.nombre],
                                'aria-invalid': Boolean(error),
                                'aria-describedby': error
                                    ? `${id}-error`
                                    : undefined,
                            };
                            const actualizar = (valor: string) =>
                                form.setData((datos) => ({
                                    ...datos,
                                    [campo.nombre]: valor,
                                }));

                            return (
                                <div key={campo.nombre} className="grid gap-2">
                                    <Label htmlFor={id}>{campo.etiqueta}</Label>
                                    {campo.tipo === 'textarea' ? (
                                        <textarea
                                            {...atributos}
                                            rows={3}
                                            maxLength={campo.maxLength}
                                            className="min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-invalid:border-destructive"
                                            onChange={(event) =>
                                                actualizar(event.target.value)
                                            }
                                        />
                                    ) : (
                                        <Input
                                            {...atributos}
                                            maxLength={campo.maxLength}
                                            onChange={(event) =>
                                                actualizar(event.target.value)
                                            }
                                        />
                                    )}
                                    <InputError
                                        id={`${id}-error`}
                                        message={error}
                                        role="alert"
                                    />
                                </div>
                            );
                        })}
                    </fieldset>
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
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Guardando…' : 'Guardar'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

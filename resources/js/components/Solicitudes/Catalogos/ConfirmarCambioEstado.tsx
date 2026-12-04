import { useForm } from '@inertiajs/react';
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
import { etiquetaRegistro } from '@/types/Solicitudes/Catalogos/catalogo';
import type {
    PropsDialogoCatalogo,
    RegistroCatalogo,
    RutasCatalogo,
} from '@/types/Solicitudes/Catalogos/catalogo';

interface Props extends PropsDialogoCatalogo {
    registro: RegistroCatalogo;
    estado: RutasCatalogo['estado'];
}

export default function ConfirmarCambioEstado({
    registro,
    estado,
    onClose,
    onCloseAutoFocus,
}: Props) {
    const form = useForm({ activo: !registro.activo });
    const accion = registro.activo ? 'Desactivar' : 'Activar';

    return (
        <Dialog
            open
            onOpenChange={(abierto) => {
                if (!abierto && !form.processing) onClose();
            }}
        >
            <DialogContent onCloseAutoFocus={onCloseAutoFocus}>
                <DialogHeader>
                    <DialogTitle>
                        {accion} {etiquetaRegistro(registro)}
                    </DialogTitle>
                    <DialogDescription>
                        {registro.activo
                            ? 'El registro dejará de estar disponible para nuevas operaciones. Las relaciones históricas se conservarán.'
                            : 'El registro volverá a estar disponible para nuevas operaciones.'}
                    </DialogDescription>
                </DialogHeader>
                <InputError role="alert" message={form.errors.activo} />
                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="outline" disabled={form.processing}>
                            Cancelar
                        </Button>
                    </DialogClose>
                    <Button
                        variant={registro.activo ? 'destructive' : 'default'}
                        disabled={form.processing}
                        onClick={() =>
                            form.submit(estado(registro.id), {
                                preserveScroll: true,
                                onSuccess: onClose,
                            })
                        }
                    >
                        {form.processing ? 'Guardando…' : accion}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

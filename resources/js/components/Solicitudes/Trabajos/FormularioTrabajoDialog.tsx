import type { FormEvent, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export type CierreDialogoTrabajo = {
    cerrar: () => void;
    devolverFoco: (evento: Event) => void;
};

export default function FormularioTrabajoDialog({
    titulo,
    descripcion,
    accion = 'Guardar',
    destructivo = false,
    procesando,
    deshabilitado = false,
    error,
    recargar,
    children,
    cerrar,
    devolverFoco,
    enviar,
}: CierreDialogoTrabajo & {
    titulo: string;
    descripcion: string;
    accion?: string;
    destructivo?: boolean;
    procesando: boolean;
    deshabilitado?: boolean;
    error?: string;
    recargar?: () => void;
    children?: ReactNode;
    enviar: () => void;
}) {
    function confirmar(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();
        if (!procesando && !deshabilitado) enviar();
    }

    return (
        <Dialog
            open
            onOpenChange={(abierto) => {
                if (!abierto && !procesando) cerrar();
            }}
        >
            <DialogContent
                onCloseAutoFocus={devolverFoco}
                className="max-h-[90dvh] overflow-y-auto sm:max-w-lg"
            >
                <DialogHeader>
                    <DialogTitle>{titulo}</DialogTitle>
                    <DialogDescription>{descripcion}</DialogDescription>
                </DialogHeader>
                <form onSubmit={confirmar} className="grid gap-4">
                    {children && (
                        <fieldset
                            disabled={procesando}
                            className="grid min-w-0 gap-4"
                        >
                            {children}
                        </fieldset>
                    )}
                    <InputError message={error} role="alert" />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={procesando}
                            onClick={cerrar}
                        >
                            Volver
                        </Button>
                        {recargar ? (
                            <Button
                                type="button"
                                disabled={procesando}
                                onClick={recargar}
                            >
                                Cerrar y recargar
                            </Button>
                        ) : (
                            <Button
                                type="submit"
                                variant={
                                    destructivo ? 'destructive' : 'default'
                                }
                                disabled={procesando || deshabilitado}
                            >
                                {procesando ? 'Guardando…' : accion}
                            </Button>
                        )}
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

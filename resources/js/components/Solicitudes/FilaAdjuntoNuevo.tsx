import { FileText, Link2, X } from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { tamanoArchivo } from '@/lib/formato';
import type { AdjuntoNuevo } from '@/types/Solicitudes/adjunto';
import type { Errores } from '@/types/Solicitudes/campo';

function VistaPrevia({ archivo }: { archivo: File }) {
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(archivo.type)) {
        return (
            <FileText
                className="size-5 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
        );
    }

    return (
        <img
            alt=""
            className="size-12 shrink-0 rounded object-cover"
            ref={(elemento) => {
                if (!elemento) {
                    return;
                }
                const url = URL.createObjectURL(archivo);
                elemento.src = url;
                return () => URL.revokeObjectURL(url);
            }}
        />
    );
}

export default function FilaAdjuntoNuevo({
    fila,
    id,
    ubicacion,
    nombreUso,
    errores,
    cambiarEnlace,
    quitar,
    children,
}: {
    fila: AdjuntoNuevo;
    id: string;
    ubicacion: string;
    nombreUso: string;
    errores: Errores;
    cambiarEnlace: (url: string) => void;
    quitar: () => void;
    children?: ReactNode;
}) {
    return (
        <li className="flex flex-wrap items-center gap-3 py-2">
            {fila.archivo ? (
                <VistaPrevia archivo={fila.archivo} />
            ) : (
                <Link2
                    className="size-5 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
            )}
            <div className="grid min-w-40 flex-1 gap-1">
                {fila.archivo ? (
                    <>
                        <p className="text-sm font-medium wrap-break-word">
                            {fila.archivo.name}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {nombreUso} · {tamanoArchivo(fila.archivo.size)} ·{' '}
                            {fila.archivo.type || 'Tipo sin identificar'}
                        </p>
                    </>
                ) : (
                    <>
                        <Label htmlFor={id}>Enlace externo · {nombreUso}</Label>
                        <Input
                            id={id}
                            type="url"
                            value={fila.url_externa}
                            placeholder="Pega el enlace https:// del archivo"
                            aria-invalid={Boolean(
                                errores[ubicacion + '.url_externa'],
                            )}
                            onChange={(evento) =>
                                cambiarEnlace(evento.target.value)
                            }
                        />
                    </>
                )}
                <InputError message={errores[ubicacion + '.uso_archivo_id']} />
                <InputError message={errores[ubicacion + '.archivo']} />
                <InputError message={errores[ubicacion + '.url_externa']} />
                <InputError message={errores[ubicacion + '.reemplaza_id']} />
                {children}
            </div>
            <Button
                type="button"
                size="icon"
                variant="ghost"
                aria-label={'Quitar ' + (fila.archivo?.name ?? 'enlace')}
                onClick={quitar}
            >
                <X />
            </Button>
        </li>
    );
}

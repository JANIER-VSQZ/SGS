import { useId } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { Campo } from './campos-iniciativa';
import { esEnlace, fechaVisible } from './campos-iniciativa';
import type { Errores, Valor, Valores } from '@/types/Solicitudes/iniciativa';

export const claseControl =
    'border-input bg-background focus-visible:border-ring focus-visible:ring-ring/50 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-[3px] focus-visible:outline-none aria-invalid:border-destructive dark:bg-input/30';

type Props = {
    campos: Campo[];
    valores: Valores;
    actualizar: (nombre: string, valor: Valor) => void;
    errores: Errores;
    prefijo?: string;
};

export function Campos({
    campos,
    valores,
    actualizar,
    errores,
    prefijo = '',
}: Props) {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            {campos.map((campo) => (
                <CampoEditable
                    key={campo.nombre}
                    campo={campo}
                    valor={valores[campo.nombre]}
                    onChange={(valor) => actualizar(campo.nombre, valor)}
                    error={errores[prefijo + campo.nombre]}
                />
            ))}
        </div>
    );
}

export function CampoEditable({
    campo,
    valor,
    onChange,
    error,
}: {
    campo: Campo;
    valor: Valor | undefined;
    onChange: (valor: Valor) => void;
    error?: string;
}) {
    const id = useId();
    const accesibilidad = {
        id,
        'aria-invalid': Boolean(error),
        'aria-describedby':
            [
                error && id + '-error',
                campo.tipo === 'datetime-local' &&
                    campo.placeholder &&
                    id + '-ayuda',
            ]
                .filter(Boolean)
                .join(' ') || undefined,
        'aria-required': campo.requerido,
    };
    const texto =
        typeof valor === 'string' || typeof valor === 'number'
            ? String(valor)
            : '';
    let control: ReactNode;
    if (campo.tipo === 'select') {
        control = (
            <select
                {...accesibilidad}
                value={texto}
                className={claseControl}
                onChange={(evento) => onChange(evento.target.value)}
            >
                <option value="">
                    {campo.placeholder ??
                        (campo.requerido ? 'Seleccionar' : 'Sin seleccionar')}
                </option>
                {campo.opciones
                    ?.filter(
                        (opcion) =>
                            opcion.activo !== false ||
                            String(opcion.id) === texto,
                    )
                    .map((opcion) => (
                        <option key={opcion.id} value={opcion.id}>
                            {opcion.nombre}
                            {opcion.activo === false && ' (inactivo)'}
                        </option>
                    ))}
            </select>
        );
    } else if (campo.tipo === 'parrafo') {
        control = (
            <textarea
                {...accesibilidad}
                value={texto}
                placeholder={campo.placeholder}
                maxLength={campo.max}
                rows={3}
                className={claseControl}
                onChange={(evento) => onChange(evento.target.value)}
            />
        );
    } else if (campo.tipo === 'boolean') {
        return (
            <div className="flex items-center gap-2">
                <Checkbox
                    {...accesibilidad}
                    checked={valor === true}
                    onCheckedChange={(marcado) => onChange(marcado === true)}
                />
                <Label htmlFor={id}>{campo.etiqueta}</Label>
                <InputError id={id + '-error'} message={error} />
            </div>
        );
    } else {
        control = (
            <Input
                {...accesibilidad}
                min={campo.min}
                max={campo.limiteNumerico}
                step={campo.paso}
                maxLength={campo.max}
                placeholder={campo.placeholder}
                type={
                    campo.tipo === 'texto' || !campo.tipo ? 'text' : campo.tipo
                }
                value={texto}
                onChange={(evento) => onChange(evento.target.value)}
            />
        );
    }

    return (
        <div className="grid min-w-0 content-start gap-2">
            <Label htmlFor={id}>
                {campo.etiqueta}
                {campo.requerido && <span aria-hidden="true">*</span>}
            </Label>
            {control}
            {campo.tipo === 'datetime-local' && campo.placeholder && (
                <p id={id + '-ayuda'} className="text-xs text-muted-foreground">
                    {campo.placeholder}
                </p>
            )}
            <InputError id={id + '-error'} message={error} />
        </div>
    );
}

export function CamposLectura({
    campos,
    valores,
}: {
    campos: Campo[];
    valores: Valores;
}) {
    return (
        <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2">
            {campos.map((campo) => {
                const valor = valores[campo.nombre];
                if (valor == null || valor === '') {
                    return null;
                }
                let contenido: ReactNode = String(valor);
                if (campo.tipo === 'select') {
                    contenido =
                        campo.opciones?.find(
                            (opcion) => String(opcion.id) === String(valor),
                        )?.nombre ?? '—';
                } else if (campo.tipo === 'datetime-local') {
                    contenido = fechaVisible(valor);
                } else if (campo.tipo === 'boolean') {
                    contenido = valor ? 'Sí' : 'No';
                } else if (campo.tipo === 'url' && esEnlace(valor)) {
                    contenido = (
                        <a
                            className="underline"
                            href={String(valor)}
                            target="_blank"
                            rel="noreferrer"
                        >
                            {valor}
                        </a>
                    );
                }

                return (
                    <div
                        key={campo.nombre}
                        className={cn(
                            'grid content-start gap-0.5',
                            campo.tipo === 'parrafo' && 'sm:col-span-2',
                        )}
                    >
                        <dt className="text-sm text-muted-foreground">
                            {campo.etiqueta}
                        </dt>
                        <dd className="text-sm wrap-break-word whitespace-pre-wrap">
                            {contenido}
                        </dd>
                    </div>
                );
            })}
        </dl>
    );
}

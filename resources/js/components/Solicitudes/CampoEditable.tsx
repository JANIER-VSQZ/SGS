import { useId } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Campo, Valor } from '@/types/Solicitudes/campo';
import ComboboxMultiple from './ComboboxMultiple';

export const claseControl =
    'border-input bg-background focus-visible:border-ring focus-visible:ring-ring/50 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-[3px] focus-visible:outline-none aria-invalid:border-destructive dark:bg-input/30';

export default function CampoEditable({
    campo,
    valor,
    onChange,
    error,
    aviso,
}: {
    campo: Campo;
    valor: Valor | undefined;
    onChange: (valor: Valor) => void;
    error?: string;
    aviso?: ReactNode;
}) {
    const id = useId();
    const avisoCampo = aviso && <div id={id + '-observaciones'}>{aviso}</div>;
    const errorCampo = <InputError id={id + '-error'} message={error} />;
    const accesibilidad = {
        id,
        'aria-invalid': Boolean(error),
        'aria-describedby':
            [
                error && id + '-error',
                aviso && id + '-observaciones',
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
    if (campo.tipo === 'seleccion-multiple') {
        return (
            <div className="grid min-w-0 gap-2 sm:col-span-2">
                <Label id={id + '-etiqueta'} htmlFor={id}>
                    {campo.etiqueta}
                    {campo.requerido && <span aria-hidden="true">*</span>}
                </Label>
                <ComboboxMultiple
                    {...accesibilidad}
                    placeholder={campo.placeholder ?? 'Buscar plataformas…'}
                    opciones={campo.opciones ?? []}
                    seleccion={Array.isArray(valor) ? valor : []}
                    cambiar={onChange}
                />
                {avisoCampo}
                {errorCampo}
            </div>
        );
    } else if (campo.tipo === 'select') {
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
            <div className="grid gap-2">
                <div className="flex items-center gap-2">
                    <Checkbox
                        {...accesibilidad}
                        checked={valor === true}
                        onCheckedChange={(marcado) =>
                            onChange(marcado === true)
                        }
                    />
                    <Label htmlFor={id}>{campo.etiqueta}</Label>
                </div>
                {avisoCampo}
                {errorCampo}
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
            {avisoCampo}
            {control}
            {campo.tipo === 'datetime-local' && campo.placeholder && (
                <p id={id + '-ayuda'} className="text-xs text-muted-foreground">
                    {campo.placeholder}
                </p>
            )}
            {errorCampo}
        </div>
    );
}

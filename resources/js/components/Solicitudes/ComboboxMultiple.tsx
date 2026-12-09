import { Check, ChevronDown, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ComponentProps, KeyboardEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { normalizarBusqueda } from '@/lib/busqueda.js';
import { cn } from '@/lib/utils';
import type { Opcion } from '@/types/Solicitudes/campo';

type Props = Pick<
    ComponentProps<'input'>,
    'placeholder' | 'aria-describedby' | 'aria-invalid' | 'aria-required'
> & {
    id: string;
    opciones: Opcion[];
    seleccion: number[];
    cambiar: (seleccion: number[]) => void;
};

export default function ComboboxMultiple({
    id,
    opciones,
    seleccion,
    cambiar,
    ...entrada
}: Props) {
    const [abierto, setAbierto] = useState(false);
    const [consulta, setConsulta] = useState('');
    const [activa, setActiva] = useState<number>();
    const control = useRef<HTMLInputElement>(null);
    const lista = id + '-opciones';
    const elegidas = opciones.filter(({ id }) =>
        seleccion.includes(Number(id)),
    );
    const palabras = normalizarBusqueda(consulta).split(/\s+/).filter(Boolean);
    const visibles = opciones.filter(({ id, nombre, activo }) => {
        const etiqueta = normalizarBusqueda(nombre);
        return (
            (activo !== false || seleccion.includes(Number(id))) &&
            palabras.every((palabra) => etiqueta.includes(palabra))
        );
    });
    const indiceActivo = visibles.findIndex(({ id }) => Number(id) === activa);
    const idActivo =
        abierto && indiceActivo !== -1 ? lista + '-' + activa : undefined;

    useEffect(() => {
        if (idActivo)
            document
                .getElementById(idActivo)
                ?.scrollIntoView({ block: 'nearest' });
    }, [idActivo]);

    function cerrar() {
        setAbierto(false);
        setConsulta('');
        setActiva(undefined);
    }

    function alternar(clave: number) {
        if (control.current?.matches(':disabled')) return;

        cambiar(
            seleccion.includes(clave)
                ? seleccion.filter((elegida) => elegida !== clave)
                : [...seleccion, clave],
        );
        setConsulta('');
        setActiva(clave);
    }

    function navegar(evento: KeyboardEvent<HTMLInputElement>) {
        if (evento.nativeEvent.isComposing) return;

        if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
            evento.preventDefault();
            setAbierto(true);
            const siguiente =
                evento.key === 'ArrowDown'
                    ? Math.min(indiceActivo + 1, visibles.length - 1)
                    : indiceActivo < 0
                      ? visibles.length - 1
                      : Math.max(0, indiceActivo - 1);
            if (visibles[siguiente]) setActiva(Number(visibles[siguiente].id));
        } else if (evento.key === 'Enter' && abierto) {
            evento.preventDefault();
            const opcion = visibles[Math.max(indiceActivo, 0)];
            if (opcion) alternar(Number(opcion.id));
        } else if (evento.key === 'Escape' && abierto) {
            evento.preventDefault();
            evento.stopPropagation();
            cerrar();
        }
    }

    return (
        <div className="grid min-w-0 gap-2">
            {elegidas.length > 0 && (
                <ul
                    aria-label="Plataformas seleccionadas"
                    className="flex flex-wrap gap-1.5"
                >
                    {elegidas.map(({ id, nombre, activo }) => (
                        <li key={id} className="max-w-full min-w-0">
                            <Badge
                                variant="secondary"
                                className="max-w-full whitespace-normal"
                            >
                                <span className="wrap-anywhere">
                                    {nombre}
                                    {activo === false && ' (inactiva)'}
                                </span>
                                <button
                                    type="button"
                                    aria-label={'Quitar ' + nombre}
                                    className="inline-grid size-5 shrink-0 place-items-center rounded-sm hover:bg-background focus-visible:outline-2 focus-visible:outline-ring"
                                    onClick={() => {
                                        control.current?.focus();
                                        alternar(Number(id));
                                    }}
                                >
                                    <X aria-hidden="true" className="size-3" />
                                </button>
                            </Badge>
                        </li>
                    ))}
                </ul>
            )}
            <div className="relative">
                <Input
                    {...entrada}
                    ref={control}
                    id={id}
                    type="text"
                    role="combobox"
                    autoComplete="off"
                    aria-autocomplete="list"
                    aria-expanded={abierto}
                    aria-controls={abierto ? lista : undefined}
                    aria-activedescendant={idActivo}
                    value={consulta}
                    className="pr-9"
                    onClick={() => setAbierto(true)}
                    onFocus={() => setAbierto(true)}
                    onBlur={cerrar}
                    onChange={(evento) => {
                        setConsulta(evento.target.value);
                        setActiva(undefined);
                        setAbierto(true);
                    }}
                    onKeyDown={navegar}
                />
                <ChevronDown
                    aria-hidden="true"
                    className="pointer-events-none absolute top-2.5 right-3 size-4 text-muted-foreground"
                />
                {abierto && (
                    <div
                        tabIndex={-1}
                        className="absolute inset-x-0 top-full z-20 mt-1 max-h-56 overflow-y-auto rounded-md border bg-popover p-1 text-popover-foreground shadow-md"
                    >
                        <ul
                            id={lista}
                            role="listbox"
                            aria-labelledby={id + '-etiqueta'}
                            aria-multiselectable="true"
                        >
                            {visibles.map(({ id, nombre, activo }) => {
                                const clave = Number(id);
                                const elegida = seleccion.includes(clave);
                                return (
                                    <li
                                        key={id}
                                        id={lista + '-' + id}
                                        role="option"
                                        aria-selected={elegida}
                                        className={cn(
                                            'flex cursor-pointer items-center justify-between gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-accent hover:text-accent-foreground',
                                            activa === clave &&
                                                'bg-accent text-accent-foreground',
                                        )}
                                        onMouseDown={(evento) =>
                                            evento.preventDefault()
                                        }
                                        onClick={() => alternar(clave)}
                                    >
                                        <span className="wrap-anywhere">
                                            {nombre}
                                            {activo === false && ' (inactiva)'}
                                        </span>
                                        {elegida && (
                                            <Check
                                                aria-hidden="true"
                                                className="size-4 shrink-0"
                                            />
                                        )}
                                    </li>
                                );
                            })}
                        </ul>
                        {visibles.length === 0 && (
                            <p
                                role="status"
                                className="px-2 py-1.5 text-sm text-muted-foreground"
                            >
                                {palabras.length > 0
                                    ? 'No hay coincidencias.'
                                    : 'No hay plataformas disponibles.'}
                            </p>
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}

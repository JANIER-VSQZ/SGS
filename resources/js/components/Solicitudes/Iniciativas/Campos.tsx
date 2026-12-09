import type { ComponentProps, ReactNode } from 'react';
import ControlCampoEditable from '@/components/Solicitudes/CampoEditable';
import { fechaVisible } from '@/lib/formato';
import { cn } from '@/lib/utils';
import type { Campo, Errores, Valor, Valores } from '@/types/Solicitudes/campo';
import AvisoObservaciones from './AvisoObservaciones';
import { esEnlace } from './campos-iniciativa';
import { useObservacionesCampo } from './observaciones-contexto';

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
                    error={
                        errores[prefijo + campo.nombre] ??
                        (campo.tipo === 'seleccion-multiple'
                            ? Object.entries(errores).find(([ruta]) =>
                                  ruta.startsWith(prefijo + campo.nombre + '.'),
                              )?.[1]
                            : undefined)
                    }
                    ruta={prefijo + campo.nombre}
                />
            ))}
        </div>
    );
}

export function CampoEditable({
    ruta,
    ...props
}: Omit<ComponentProps<typeof ControlCampoEditable>, 'aviso'> & {
    ruta?: string;
}) {
    const observaciones = useObservacionesCampo(ruta ?? '');

    return (
        <ControlCampoEditable
            {...props}
            aviso={
                observaciones.length > 0 ? (
                    <AvisoObservaciones observaciones={observaciones} />
                ) : undefined
            }
        />
    );
}

export function CamposLectura({
    campos,
    valores,
    accion,
    compacto = false,
}: {
    campos: Campo[];
    valores: Valores;
    accion?: (campo: Campo) => ReactNode;
    compacto?: boolean;
}) {
    return (
        <dl
            className={cn(
                'grid sm:grid-cols-2',
                compacto ? 'gap-x-4 gap-y-2' : 'gap-x-6 gap-y-4',
            )}
        >
            {campos.map((campo) => {
                const valor = valores[campo.nombre];
                const vacio =
                    valor == null ||
                    valor === '' ||
                    (Array.isArray(valor) && valor.length === 0);
                if (vacio && !accion) {
                    return null;
                }
                let contenido: ReactNode =
                    valor == null || valor === ''
                        ? 'Sin indicar'
                        : String(valor);
                if (vacio) {
                    contenido = 'Sin indicar';
                } else if (
                    campo.tipo === 'seleccion-multiple' &&
                    Array.isArray(valor)
                ) {
                    contenido =
                        campo.opciones
                            ?.filter(({ id }) => valor.includes(Number(id)))
                            .map(({ nombre }) => nombre)
                            .join(', ') || '—';
                } else if (campo.tipo === 'select') {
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
                            'grid min-w-0 content-start',
                            !compacto && 'gap-y-0.5',
                            campo.tipo === 'parrafo' && 'sm:col-span-2',
                        )}
                    >
                        <dt
                            className={cn(
                                'text-muted-foreground',
                                compacto ? 'text-xs' : 'text-sm',
                                compacto &&
                                    accion &&
                                    'flex items-center justify-between gap-1',
                            )}
                        >
                            <span className="wrap-anywhere">
                                {campo.etiqueta}
                            </span>
                            {compacto && accion?.(campo)}
                        </dt>
                        <dd className="text-sm wrap-break-word whitespace-pre-wrap">
                            {contenido}
                            {!compacto && accion?.(campo)}
                        </dd>
                    </div>
                );
            })}
        </dl>
    );
}

import { useRef, useState } from 'react';

export function useDialogoConFoco<T>({
    omitirDisparadorDeshabilitado = false,
}: { omitirDisparadorDeshabilitado?: boolean } = {}) {
    const [dialogo, setDialogo] = useState<T | null>(null);
    const encabezado = useRef<HTMLHeadingElement>(null);
    const disparador = useRef<HTMLElement>(null);

    function abrir(siguiente: T, elemento: HTMLElement | null) {
        disparador.current = elemento;
        setDialogo(siguiente);
    }

    function cerrar() {
        setDialogo(null);
    }

    function devolverFoco(evento: Event) {
        evento.preventDefault();
        const elemento = disparador.current;
        const destino =
            elemento?.isConnected &&
            (!omitirDisparadorDeshabilitado || !elemento.matches(':disabled'))
                ? elemento
                : encabezado.current;
        destino?.focus();
    }

    return { dialogo, encabezado, abrir, cerrar, devolverFoco };
}

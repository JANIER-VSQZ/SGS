import { useRef, useState } from 'react';

export function useDialogoConFoco<T>({
    omitirDisparadorDeshabilitado = false,
}: { omitirDisparadorDeshabilitado?: boolean } = {}) {
    const [dialogo, setDialogo] = useState<T | null>(null);
    const encabezado = useRef<HTMLHeadingElement>(null);
    const disparador = useRef<HTMLButtonElement>(null);

    function abrir(siguiente: T, boton: HTMLButtonElement | null) {
        disparador.current = boton;
        setDialogo(siguiente);
    }

    function cerrar() {
        setDialogo(null);
    }

    function devolverFoco(evento: Event) {
        evento.preventDefault();
        const boton = disparador.current;
        const destino =
            boton?.isConnected &&
            (!omitirDisparadorDeshabilitado || !boton.disabled)
                ? boton
                : encabezado.current;
        destino?.focus();
    }

    return { dialogo, encabezado, abrir, cerrar, devolverFoco };
}

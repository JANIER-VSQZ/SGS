const coloresBase = {
    primary: ['--brand-gold', '#efae0d'],
    dark: ['--brand-ink', '#343435'],
    secondary: ['--brand-leaf', '#66a330'],
    greenDark: ['--brand-forest', '#4c8030'],
    greenLight: ['--brand-lime', '#81b631'],
    yellowLight: ['--brand-gold-light', '#fab833'],
    background: ['--brand-background', '#e9e8e5'],
    border: ['--brand-border', '#d9d6d5'],
    white: ['--brand-paper', '#ffffff'],
};

const estilosRaiz = () =>
    typeof document === 'undefined'
        ? null
        : getComputedStyle(document.documentElement);

function leerColor(estilos, variable, valorPorDefecto) {
    return estilos?.getPropertyValue(variable).trim() || valorPorDefecto;
}

const estilos = estilosRaiz();
const paleta = Object.fromEntries(
    Object.entries(coloresBase).map(([nombre, [variable, valor]]) => [
        nombre,
        leerColor(estilos, variable, valor),
    ]),
);

function mezclar(color, fondo, proporcion) {
    const canales = [1, 3, 5].map((indice) =>
        Math.round(
            parseInt(color.slice(indice, indice + 2), 16) * proporcion +
                parseInt(fondo.slice(indice, indice + 2), 16) *
                    (1 - proporcion),
        )
            .toString(16)
            .padStart(2, '0'),
    );
    return '#' + canales.join('');
}

function prepararTema(colores) {
    return {
        ...colores,
        muted: mezclar(colores.dark, colores.white, 0.78),
        greenInk: mezclar(colores.greenDark, colores.dark, 0.7),
        greenSoft: mezclar(colores.secondary, colores.white, 0.12),
        greenSelected: mezclar(colores.secondary, colores.white, 0.24),
        yellowSoft: mezclar(colores.primary, colores.white, 0.14),
    };
}

export const TEMA = Object.freeze(prepararTema(paleta));

export function temaGrafico() {
    const estilos = estilosRaiz();
    const tema = prepararTema({
        ...paleta,
        dark: leerColor(estilos, '--foreground', paleta.dark),
        white: leerColor(estilos, '--card', paleta.white),
        background: leerColor(estilos, '--background', paleta.background),
        border: leerColor(estilos, '--border', paleta.border),
        greenDark: leerColor(estilos, '--green-dark', paleta.greenDark),
    });

    return {
        ...tema,
        muted: leerColor(estilos, '--muted-foreground', tema.muted),
        greenInk: leerColor(estilos, '--green-ink', tema.greenInk),
    };
}

export function coloresRelaciones(tema) {
    return {
        directa: tema.greenDark,
        funcional: tema.primary,
        proyecto: tema.secondary,
    };
}

export const COLORES_RELACIONES = Object.freeze(coloresRelaciones(TEMA));

// Mantener estos valores alineados con los tokens de resources/css/app.css.
export const PALETA = Object.freeze({
    primary: '#EFAE0D',
    dark: '#343435',
    secondary: '#66A330',
    greenDark: '#4C8030',
    greenLight: '#81B631',
    yellowLight: '#FAB833',
    background: '#E9E8E5',
    border: '#D9D6D5',
    white: '#FFFFFF',
});

function mezclar(color, fondo, proporcion) {
    const canales = [1, 3, 5].map(indice => Math.round(
        parseInt(color.slice(indice, indice + 2), 16) * proporcion
        + parseInt(fondo.slice(indice, indice + 2), 16) * (1 - proporcion)
    ).toString(16).padStart(2, '0'));
    return '#' + canales.join('');
}

export const TEMA = Object.freeze({
    ...PALETA,
    muted: mezclar(PALETA.dark, PALETA.white, 0.78),
    greenInk: mezclar(PALETA.greenDark, PALETA.dark, 0.7),
    greenSoft: mezclar(PALETA.secondary, PALETA.white, 0.12),
    greenSelected: mezclar(PALETA.secondary, PALETA.white, 0.24),
    yellowSoft: mezclar(PALETA.primary, PALETA.white, 0.14),
});

export const COLORES_RELACIONES = Object.freeze({
    directa: PALETA.greenDark,
    funcional: PALETA.primary,
    proyecto: PALETA.secondary,
});

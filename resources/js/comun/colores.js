/**
 * Colores de la tienda en el panel, con el mismo criterio que TemaVitrina en
 * el servidor. Solo sirve para avisar mientras se elige: lo que se pinta lo
 * decide siempre el servidor.
 */

export const PATRON_COLOR = /^#[0-9a-f]{6}$/i;

/** Luminancia relativa (WCAG). */
function luminancia(hex) {
    const canales = [1, 3, 5].map((inicio) => {
        const c = Number.parseInt(hex.slice(inicio, inicio + 2), 16) / 255;
        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * canales[0] + 0.7152 * canales[1] + 0.0722 * canales[2];
}

/** Si un color se lee como texto sobre blanco (contraste de 3 o más); si no, los precios van en gris oscuro. */
export function legibleSobreBlanco(hex) {
    const claro = Math.max(luminancia(hex), 1);
    const oscuro = Math.min(luminancia(hex), 1);
    return (claro + 0.05) / (oscuro + 0.05) >= 3;
}

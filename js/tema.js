/* =========================================================
   tema.js — apariencia propia por categoría (fondo, colores y letra),
   configurada en /admin/categorias.php. La usan categoria.html y
   producto.html: el resto del sitio conserva la paleta de marca.

   aplicarTema() pone la clase .tema-categoria en <html> y unas pocas
   variables --tema-*; el CSS que las usa está al final de styles.css.
   Los tonos derivados (hover, fondo suave, texto del botón) se calculan
   aquí en vez de con color-mix() para que funcione en celulares viejos.
   ========================================================= */

/* Misma lista que TEMA_FUENTES en config/tema.php */
const FUENTES = {
  'playfair-cursiva': { familia: '"Playfair Display", Georgia, serif', estilo: 'italic', peso: 600, escala: 1 },
  cormorant: { familia: '"Cormorant Garamond", Georgia, serif', estilo: 'italic', peso: 600, escala: 1.12, google: 'Cormorant+Garamond:ital,wght@1,600' },
  lora: { familia: '"Lora", Georgia, serif', estilo: 'normal', peso: 600, escala: 1, google: 'Lora:wght@600' },
  dancing: { familia: '"Dancing Script", cursive', estilo: 'normal', peso: 700, escala: 1.12, google: 'Dancing+Script:wght@700' },
  'great-vibes': { familia: '"Great Vibes", cursive', estilo: 'normal', peso: 400, escala: 1.25, google: 'Great+Vibes' },
  montserrat: { familia: '"Montserrat", Arial, sans-serif', estilo: 'normal', peso: 600, escala: 0.92, google: 'Montserrat:wght@600' },
};

/* Clave de localStorage: guarda el último tema de ESTA página para que el
   script en línea del <head> lo aplique antes de pintar (sin parpadeo
   blanco → rosado en las visitas siguientes). */
export const TEMA_CACHE_KEY = 'lirios-tema:' + location.pathname + location.search;

function hexARgb(hex) {
  const m = /^#?([0-9a-f]{6})$/i.exec(hex || '');
  if (!m) return null;
  const n = parseInt(m[1], 16);
  return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}

function rgbAHex(rgb) {
  return '#' + rgb.map((v) => Math.round(Math.max(0, Math.min(255, v))).toString(16).padStart(2, '0')).join('');
}

/** Mezcla dos colores: t = 0 devuelve a, t = 1 devuelve b. */
function mezclar(a, b, t) {
  return rgbAHex(a.map((v, i) => v + (b[i] - v) * t));
}

function luminancia(rgb) {
  const [r, g, b] = rgb.map((v) => {
    const c = v / 255;
    return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
  });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

/** Contraste WCAG entre dos colores hex (1 a 21). */
export function contraste(hexA, hexB) {
  const a = hexARgb(hexA);
  const b = hexARgb(hexB);
  if (!a || !b) return 21;
  const la = luminancia(a);
  const lb = luminancia(b);
  return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
}

function cargarFuente(fuente) {
  if (!fuente.google) return null;
  const href = `https://fonts.googleapis.com/css2?family=${fuente.google}&display=swap`;
  if (!document.querySelector(`link[href="${href}"]`)) {
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = href;
    document.head.appendChild(link);
  }
  return href;
}

function limpiarTema() {
  const raiz = document.documentElement;
  raiz.classList.remove('tema-categoria', 'tema-con-fuente');
  [...raiz.style].filter((p) => p.startsWith('--tema-')).forEach((p) => raiz.style.removeProperty(p));
  try {
    localStorage.removeItem(TEMA_CACHE_KEY);
  } catch (e) { /* almacenamiento bloqueado: no pasa nada */ }
}

/**
 * Aplica (o quita, si tema es null) la apariencia de una categoría.
 * Devuelve true si la página quedó con tema propio.
 */
export function aplicarTema(tema) {
  const fondo = hexARgb(tema?.colorFondo);
  const texto = hexARgb(tema?.colorTexto);
  const boton = hexARgb(tema?.colorBoton);
  if (!tema || !fondo || !texto || !boton) {
    limpiarTema();
    return false;
  }

  const blanco = [255, 255, 255];
  const negro = [0, 0, 0];
  const vars = {
    '--tema-fondo': rgbAHex(fondo),
    // Superficies secundarias (franjas, fondo de la foto mientras carga)
    '--tema-fondo-suave': mezclar(fondo, boton, 0.09),
    '--tema-texto': rgbAHex(texto),
    '--tema-boton': rgbAHex(boton),
    '--tema-boton-hover': mezclar(boton, luminancia(boton) > 0.4 ? negro : blanco, 0.16),
    // El texto del botón se elige solo: oscuro sobre botones claros y al revés
    '--tema-boton-texto': contraste(rgbAHex(boton), '#FFFFFF') >= 3.2 ? '#FFFFFF' : '#241F17',
    '--tema-linea': mezclar(fondo, texto, 0.3),
  };
  if (tema.fondoImagen) {
    // Ruta absoluta: dentro de una variable, url() relativa se resolvería
    // contra la hoja de estilos que la usa (css/), no contra la página.
    vars['--tema-fondo-img'] = `url("${new URL(tema.fondoImagen, location.href).href}")`;
  }

  const fuente = FUENTES[tema.fuente] || null;
  let fuenteHref = null;
  if (fuente) {
    fuenteHref = cargarFuente(fuente);
    vars['--tema-fuente'] = fuente.familia;
    vars['--tema-fuente-estilo'] = fuente.estilo;
    vars['--tema-fuente-peso'] = String(fuente.peso);
    vars['--tema-fuente-escala'] = String(fuente.escala);
  }

  const raiz = document.documentElement;
  [...raiz.style].filter((p) => p.startsWith('--tema-')).forEach((p) => raiz.style.removeProperty(p));
  Object.entries(vars).forEach(([k, v]) => raiz.style.setProperty(k, v));
  raiz.classList.add('tema-categoria');
  raiz.classList.toggle('tema-con-fuente', Boolean(fuente));

  try {
    localStorage.setItem(TEMA_CACHE_KEY, JSON.stringify({ vars, fuente: Boolean(fuente), fuenteHref }));
  } catch (e) { /* almacenamiento lleno o bloqueado: solo se pierde el arranque rápido */ }
  return true;
}

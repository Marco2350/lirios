<?php
/**
 * Apariencia propia por categoría (fondo, colores y letra).
 * Lo comparten /api (para entregar el tema al sitio público) y
 * /admin/categorias.php (para validarlo al guardar).
 *
 * Las letras son una lista cerrada: la clave se guarda en
 * categorias.tema_fuente y js/tema.js sabe qué fuente cargar para cada una.
 * Si se agrega una aquí, hay que agregarla también en js/tema.js.
 */

const TEMA_FUENTES = [
    'playfair-cursiva' => ['nombre' => 'Clásica cursiva', 'css' => 'italic 600 1em "Playfair Display", Georgia, serif'],
    'cormorant'        => ['nombre' => 'Elegante fina', 'css' => 'italic 600 1.12em "Cormorant Garamond", Georgia, serif'],
    'lora'             => ['nombre' => 'Serif suave', 'css' => 'normal 600 1em "Lora", Georgia, serif'],
    'dancing'          => ['nombre' => 'Manuscrita', 'css' => 'normal 700 1.12em "Dancing Script", cursive'],
    'great-vibes'      => ['nombre' => 'Caligrafía', 'css' => 'normal 400 1.25em "Great Vibes", cursive'],
    'montserrat'       => ['nombre' => 'Moderna', 'css' => 'normal 600 0.92em "Montserrat", Arial, sans-serif'],
];

/** Hoja de Google Fonts con todas las letras de la lista (vista previa del panel). */
const TEMA_FUENTES_URL = 'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,600&family=Cormorant+Garamond:ital,wght@1,600&family=Lora:wght@600&family=Dancing+Script:wght@700&family=Great+Vibes&family=Montserrat:wght@600&display=swap';

const TEMA_COLOR_FONDO = '#FFFFFF';
const TEMA_COLOR_TEXTO = '#241F17';
const TEMA_COLOR_BOTON = '#D9C08A';

/** Devuelve el color en formato #RRGGBB, o $porDefecto si no es válido. */
function tema_color(?string $valor, string $porDefecto): string
{
    $valor = trim((string) $valor);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $valor) ? strtoupper($valor) : $porDefecto;
}

/**
 * Arma el tema que recibe el sitio público a partir de una fila con las
 * columnas tema_* de categorias. Devuelve null si la categoría no tiene
 * apariencia propia activa.
 */
function tema_desde_fila(array $fila): ?array
{
    if (empty($fila['tema_activo'])) {
        return null;
    }
    $fuente = (string) ($fila['tema_fuente'] ?? '');
    return [
        'fondoImagen' => $fila['tema_fondo_imagen'] ?: null,
        'colorFondo' => tema_color($fila['tema_color_fondo'] ?? null, TEMA_COLOR_FONDO),
        'colorTexto' => tema_color($fila['tema_color_texto'] ?? null, TEMA_COLOR_TEXTO),
        'colorBoton' => tema_color($fila['tema_color_boton'] ?? null, TEMA_COLOR_BOTON),
        'fuente' => isset(TEMA_FUENTES[$fuente]) ? $fuente : null,
        'subtitulo' => ($fila['tema_subtitulo'] ?? '') !== '' ? $fila['tema_subtitulo'] : null,
    ];
}

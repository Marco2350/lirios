# CLAUDE.md — Lirios Floristería (Sitio Web)

Este archivo es la guía de proyecto para Claude Code. Léelo completo antes de generar código. Contiene el contexto del negocio, el stack elegido, la paleta de colores y los requerimientos funcionales del sitio.

---

## 1. Resumen del proyecto

Sitio web para **Lirios Floristería**, negocio ubicado en El Progreso, Yoro, Honduras. El objetivo principal es que el cliente pueda:

1. Ver el catálogo de arreglos/ramos.
2. Agregar productos a un **carrito**.
3. **Compartir el pedido por WhatsApp** con el detalle de productos y el precio total, para cerrar la venta por chat (no hay pasarela de pago en línea — el pago se coordina directamente con la floristería).

> **Nota (2026-08-22):** el sitio tuvo en algún momento un constructor de "ramo personalizado" (`/personalizar.html`, tablas `pers_*`, panel `/admin/personalizacion.php`) — la clienta pidió eliminarlo por completo ("ya no me interesa hacer eso"). Se borraron la página, su JS, el endpoint de API, la pantalla de admin, las tablas `pers_*` (en el schema y en la base remota, con backup previo en `database/backups/`) y todas las referencias de navegación/footer/CTA en el sitio y el panel. El carrito y `pedido_items` conservan el campo `tipo` (`'producto'|'personalizado'`) sin tocar — es solo metadata histórica para pedidos ya recibidos antes de la eliminación, no se usa para nada nuevo.

No se requiere backend de pagos ni checkout tradicional. El "checkout" real es un mensaje de WhatsApp pre-llenado.

---

## 2. Información del negocio

- **Nombre:** Lirios Floristería
- **Ubicación:** Plaza Rosamanda, local 1, carretera RN21, salida hacia Santa Rita, 23201 El Progreso, Yoro, Honduras
- **Teléfono / WhatsApp:** +504 8750-2362 → formato para el link `wa.me`: **`50487502362`** (código de país 504 + número sin espacios ni guiones, sin el símbolo `+`)
- **Horario:**
  | Día | Horario |
  |---|---|
  | Lunes | 8:30 a.m. – 6 p.m. |
  | Martes | 8:30 a.m. – 6 p.m. |
  | Miércoles | 8:30 a.m. – 6 p.m. |
  | Jueves | 8:30 a.m. – 6 p.m. |
  | Viernes | 8:30 a.m. – 6 p.m. |
  | Sábado | 8:30 a.m. – 6 p.m. |
  | Domingo | 10 a.m. – 4 p.m. |
- **Instagram:** https://www.instagram.com/liriosfloristeriahn/?hl=es
- **Facebook:** https://www.facebook.com/p/Lirios-Florister%C3%ADa-61563818806306/
- **Logo:** ver `/assets/logo.png` (fondo blanco, trazo de hoja + tipografía serif)

---

## 3. Paleta de colores

Nombres de variable y valores hex vigentes: ver tabla en `css/CLAUDE.md`. Ese archivo también documenta el historial completo de rediseños (por qué dorado y no verde salvia, el bug de paleta del 2026-08-13, etc.) — se carga solo al trabajar dentro de `css/`, no en cada sesión.

---

## 4. Stack tecnológico elegido

Decisión del cliente: **sin frameworks JS, sin build step, hosting compartido tipo cPanel, y con un panel de administración en PHP para que el catálogo y la taxonomía de categorías se editen sin tocar código.** El sitio debe funcionar subiendo los archivos tal cual por FTP/Administrador de Archivos de cPanel — nada de `npm run build`, nada de Node en el servidor.

> **Actualización de arquitectura (2026-07-25):** el catálogo creció de un puñado de productos a una taxonomía de 12 categorías con ~80 subcategorías, tallas con precio propio (S/M/L/XL) y campos adicionales por producto (descripción corta, "incluye", disponibilidad de entrega/retiro). Con ese volumen y esa normalización, se reemplazó el almacenamiento en archivos JSON por una **base de datos MySQL normalizada**, consultada **en vivo** (sin caché intermedia) tanto desde el sitio público como desde el panel admin — ver detalle abajo. La decisión de "sin frameworks / sin build step" para el front-end se mantiene: HTML + CSS + JS vanilla sin cambios; lo único que cambió es de dónde viene el dato.

**Importante — portabilidad:** al ser HTML/CSS/JS + PHP puro (sin Node, sin frameworks propietarios), el sitio se puede subir a **cualquier hosting compartido que soporte PHP** (que es prácticamente el estándar en proveedores hondureños y genéricos: Hostinger, Namecheap, GoDaddy, cPanel de cualquier proveedor local, etc.), con cualquier dominio (`.com`, `.hn`, `.net`...). No hay dependencia de un proveedor específico como Vercel.

| Capa | Tecnología | Por qué |
|---|---|---|
| Estructura | **HTML5 puro**, un archivo `.html` por página (multi-page, no SPA) | Compatible 100% con hosting compartido, cada página es indexable por Google (mejor SEO que una SPA), no requiere servidor Node |
| Estilos | **CSS puro** con variables CSS (`:root { --mostaza: #C8860B; ... }`) en `styles.css` | Control total, cero dependencias externas, carga rápida, sin build tools |
| Interactividad / carrito | **JavaScript vanilla (ES6+)**, sin frameworks | Cubre carrito y generación del mensaje de WhatsApp sin compilar nada |
| Persistencia del carrito | **`localStorage`** del navegador (JS nativo) | El carrito sobrevive recargas de página sin backend |
| Catálogo y taxonomía de categorías | **Base de datos MySQL normalizada** (`database/schema.sql`), consultada en vivo mediante **PHP 8.2 + PDO** desde `/api/*.php` (sitio público) y directamente desde `/admin` | Con 12 categorías y ~80 subcategorías, un modelo relacional evita duplicación e inconsistencias que un JSON plano ya no podía sostener con orden |
| Panel de administración | **PHP puro** (sin frameworks tipo Laravel), autenticación simple por sesión + contraseña, lee/escribe directamente en MySQL vía PDO (`config/db.php`) | Prácticamente todo hosting compartido con cPanel incluye PHP + MySQL/MariaDB de forma nativa y gratuita; el panel edita catálogo y categorías/subcategorías sin tocar código |
| Imágenes | Carpeta `/images` con archivos ya optimizados (WebP cuando sea posible); subida de imágenes también desde el panel admin | No hay optimización automática al no usar frameworks, deben subirse ya comprimidas |
| Mapa de ubicación | **Google Maps Embed** (iframe, sin API key) | Gratis, funciona en HTML plano |
| Integración WhatsApp | **Deep link `https://wa.me/<numero>?text=<mensaje-codificado>`** generado con JS puro (`encodeURIComponent`) | No requiere API de WhatsApp Business, cero costo |
| Feed de Instagram | Sección "síguenos" con enlace directo a Instagram/Facebook (sin embed dinámico) | Simplicidad, sin dependencias externas que puedan romperse |
| Hosting | **Cualquier hosting compartido con PHP** (cPanel), dominio `.hn`, `.com` o el que elijan | Portabilidad total; el cliente decide después dónde y con qué dominio publicar |
| Formularios (contacto, si aplica) | Envío directo a WhatsApp o `mailto:`, o un pequeño script PHP de envío de correo si se desea más adelante | PHP ya está disponible por el panel admin, así que esto es trivial de agregar |

**Nota:** el front-end del sitio público sigue siendo HTML + CSS + JS vanilla, sin build step. Las páginas de catálogo/producto consultan el dato mediante `fetch()` a pequeños endpoints PHP en `/api/*.php`, que a su vez leen MySQL en cada solicitud (sin caché intermedia) — por eso el catálogo se actualiza al instante apenas se guarda algo en `/admin`. `/admin` usa PHP + PDO directamente contra la misma base de datos.

---

## 6. Funcionalidades clave (detalle)

### 6.1 Catálogo de productos

**Taxonomía (tablas `categorias` / `subcategorias`):** el catálogo se organiza en 12 categorías con sus propias subcategorías (definidas y sembradas en `database/schema.sql`, 100% editables desde `/admin/categorias.php`): Ramos Florales, Arreglos en Base, Regalos y Complementos, Cumpleaños, Amor y Romance, Graduaciones, Condolencias, Bodas y Eventos, Caballero, Globos, Infantil y Peluches. Cada producto pertenece a **una sola subcategoría** (relación 1:N, no etiquetas múltiples).

**Categoría "Arreglos Cumpleaños" eliminada; subcategorías consolidadas en TODAS las categorías EXCEPTO "Ramos Florales" (2026-08-31/09-01):** la clienta pidió quitar la clasificación de subcategoría en varios departamentos. Primer intento (2026-08-31) interpretó mal el alcance y consolidó también "Ramos Florales" — la clienta corrigió por WhatsApp al día siguiente: *"Las sub categoría de ramos está bien. El resto se quita. Y eso de arreglos de cumpleaños, puedes volver a poner las subcategorias de ramos?"*. Estado final:
  - `cumpleanos` (id 4): sin productos cargados, se eliminó por completo (cascada borra sus 6 subcategorías vacías) — se mantiene eliminada, no se restauró.
  - `ramos-florales`: restaurada a sus 8 subcategorías originales (Rosas, Girasoles, Hortensias, Tulipanes, Lirios, Gerberas, Mini Rosas, Mixtos) con los 59 productos de vuelta en su subcategoría original (mapeo exacto tomado del backup del primer intento).
  - Las otras 13 categorías (Arreglos en Base, Caballero, Infantil, Desayuno Sorpresa, Aniversario, Complementos, Graduaciones, Bodas, Fúnebres, Flores Preservadas, Globos, Amor y Romance, Peluches) se consolidaron cada una en una única subcategoría `general` ("General"), reasignando sus productos existentes antes de borrar las subcategorías viejas — ningún producto se eliminó. `flores-amarillas` y `girasoles` ya no tenían subcategorías ni productos, se dejaron igual.
  - Motivo del "General" en vez de dejar `subcategoria_id` vacío: la columna es `NOT NULL` (FK a `subcategorias`), así que todo producto necesita alguna subcategoría — "General" es solo un valor interno para que el panel admin siga permitiendo cargar productos nuevos en esas categorías; no se expone como clasificación real.
  - Backups: primer intento en `database/backups/cumpleanos_y_subcategorias_ramos_florales_20260901_055801.sql`; corrección (consolidación de las 13 categorías + restauración de Ramos Florales) en `database/backups/consolidar_subcategorias_excepto_ramos_20260901_061539.sql`.
  - En el sitio público, `renderChips()` de `js/productos.js` (`categoria.html`) ya no hardcodea slugs de categoría: oculta la fila de chips de subcategoría cuando la categoría tiene 1 o 0 subcategorías (todas menos Ramos Florales), y la muestra normalmente cuando tiene más de una (hoy, solo Ramos Florales).
  - En `/admin/productos.php`, el desplegable "Categoría / Subcategoría" muestra una sola opción "General" para las 13 categorías consolidadas, "Rosas/Girasoles/.../Mixtos" para Ramos Florales como antes, y ya no existe la categoría Cumpleaños en ningún desplegable del panel.

**Nombre público opcional por arreglo (2026-12-06):** la clienta quiere poder ponerle nombre a algunos arreglos, y que el sitio lo muestre solo en los que lo tienen. Nueva columna `productos.nombre_publico` (`VARCHAR(100) NULL`, migración `database/migraciones/2026-12-06-nombre-publico-producto.sql`, ya aplicada en la base remota). `nombre` sigue siendo interno (slug, panel, carrito, mensaje de WhatsApp) y no cambia. Con `nombre_publico` vacío, la tarjeta sigue mostrando solo el precio y la ficha no muestra título (ya no sale "Rosas 28"); con valor, aparece como `.card-name` sobre el precio en `productCardHtml()` y como `<h1>` y `document.title` en la ficha (`js/productos.js`). `api/productos.php` y `api/producto.php` devuelven `nombrePublico` (también en relacionados). El `alt`/`aria-label` de las imágenes sigue usando el nombre interno.

**Ocultar la palabra "General" (2026-09-01):** la subcategoría interna "General" (nota anterior) se filtró a dos lugares visibles que la clienta no quería ("no me gusta que se lea general así"): el `<select>` de categoría/subcategoría de `admin/productos.php` y, más grave, la ficha pública de producto (`producto.html`, `.card-occasion` en `js/productos.js`), que mostraba literalmente "General" bajo el nombre del arreglo para cualquier producto fuera de Ramos Florales. Se corrigió sin tocar la base de datos (la subcategoría "General" sigue existiendo, solo se disimula en la UI):
  - `admin/productos.php`: cuando una categoría tiene una sola subcategoría, el `<select>` la muestra como una opción plana con el **nombre de la categoría** (ej. "Arreglos en Base") en vez de un `<optgroup>` con la opción "General" adentro — se sigue guardando el mismo `subcategoria_id` por debajo. La columna "Subcategoría" de la tabla del catálogo muestra "—" en vez de "General". El `<optgroup>` con subcategorías reales solo se sigue usando para Ramos Florales (la única categoría con más de una subcategoría hoy).
  - `js/productos.js`: `.card-occasion` en la ficha de producto usa el nombre de la categoría como respaldo cuando la subcategoría es "General", en vez de mostrar "General" tal cual.

**Subcategorías de "Arreglos en Base" eliminadas (2026-08-27):** la clienta pidió quitar las 6 subcategorías de bases (Vidrio, Cerámica, Madera, Acrílico, Cartón Premium, Canastas) — tenían 27 productos ya cargados, que se eliminaron junto con ellas (decisión explícita: "Eliminar subcategorías y sus productos", no solo ocultarlos). Backup completo de las 6 subcategorías y los 27 productos en `database/backups/arreglos_en_base_subcategorias_y_productos_20260827_042728.sql` antes del borrado. La categoría padre "Arreglos en Base" quedó sin subcategorías ni productos — se marcó `visible=0` (no se borró) para que no aparezca vacía en el menú/home; sigue en `/admin/categorias.php` por si se reutiliza con subcategorías nuevas más adelante.

**Categoría visible sí/no (columna `categorias.visible`, 2026-08-26):** antes, ocultar una categoría del menú "Catálogo" y de la grilla de categorías del home dependía de un truco frágil (`orden >= 90` = "huérfana") sin ningún control en el panel — así fue como "Flores Amarillas" quedó invisible por accidente al creársele con `orden=92`. Ahora `admin/categorias.php` tiene un checkbox "Visible" por categoría (columna `categorias.visible`, `TINYINT(1)` independiente de `orden`, que sigue siendo solo el orden de aparición): desmarcarlo oculta la categoría del menú del header (`js/main.js`) y de la grilla de categorías del home (`initCategoryGrid()` en `js/productos.js`), sin borrarla ni afectar sus productos — su página (`categoria.html?slug=...`) sigue siendo accesible por enlace directo. La migración inicial marcó `visible=0` exactamente en las categorías que ya estaban ocultas por el truco de `orden` (Amor y Romance, Peluches, Girasoles), preservando el estado visual previo.

**Ocultar = ocultar todo (2026-12-05, reemplaza lo dicho arriba sobre el enlace directo):** una categoría con `visible=0` ya no la ve el cliente en ninguna parte: `api/categorias.php`, `api/productos.php`, `api/producto.php` y `sitemap.php` filtran `visible = 1`, así que sus productos tampoco salen en catálogo, búsqueda, destacados ni enlace directo. `foto.php` y `api/pedidos.php` no se filtran (pedidos y mensajes de WhatsApp ya enviados siguen funcionando). En el panel se edita y se le cargan productos igual.

**Apariencia propia por categoría (2026-12-31):** Aldo pidió poder cambiar el fondo, los colores y la letra de una "carpeta" (categoría) — empezando por la del 14 de Febrero, con una maqueta de referencia (fondo rosado de corazones en acuarela, títulos y botones en vino, título en cursiva) — y poder hacerlo él mismo al crear o editar una categoría.
  - **BD:** columnas `categorias.tema_activo`, `tema_fondo_imagen`, `tema_color_fondo`, `tema_color_texto`, `tema_color_boton`, `tema_fuente`, `tema_subtitulo` (migración `database/migraciones/2026-12-31-tema-por-categoria.sql`, ya aplicada en la base remota; solo `ADD COLUMN`). Con `tema_activo = 0` la categoría se ve como siempre; desactivar no borra lo elegido.
  - **`config/tema.php`:** lista cerrada de letras (`TEMA_FUENTES`, 6 opciones de Google Fonts — no se admite cualquier fuente), validación de colores (`tema_color()`, formato `#RRGGBB`) y `tema_desde_fila()`, que usan `api/categorias.php` (`tema` por categoría) y `api/producto.php` (`producto.categoria.tema`). Si se agrega una letra, hay que agregarla también en `FUENTES` de `js/tema.js`.
  - **Sitio público:** `js/tema.js` (`aplicarTema()`) pone la clase `.tema-categoria` en `<html>` y variables `--tema-*`; el CSS está al final de `styles.css`. Aplica **solo** en `categoria.html` y en la ficha (`producto.html`) de los arreglos de esa categoría; footer, FAB de WhatsApp, carrito y el resto del sitio conservan la paleta de marca. Con tema, la portada de la categoría deja de ser un banner con foto: el título (y la frase `tema_subtitulo`) van sobre el fondo. El color del texto de los botones y los tonos de hover se calculan solos en JS (no con `color-mix()`, por celulares viejos). El último tema de cada página se guarda en `localStorage` (`lirios-tema:<ruta>`) y un script en línea en el `<head>` de esas dos páginas lo aplica antes de pintar, para que no parpadee de blanco a color.
  - **No se cambió** el diseño de la tarjeta (grilla, solo precio + "Agregar"): la maqueta mostraba una tarjeta por fila con botones "Ver detalle"/"Agregar" y sin precio, pero eso contradice lo pedido antes por la clienta; queda pendiente de confirmar con Aldo si lo quiere.
  - **Panel:** sección "Apariencia de la página" en el diálogo de crear/editar categoría — ver `admin/CLAUDE.md`.
  - La categoría `14-de-febrero` (id 29, oculta al momento del cambio) quedó configurada con el fondo `images/categorias/fondos/corazones-acuarela.webp`, fondo `#F8E6E0`, letras y botones `#7A1C2A`, letra "Clásica cursiva" y la frase "Día del Amor y la Amistad".

**Producto (tabla `productos`):** `nombre`, `slug`, `descripcion_corta` (flores principales, se muestra en la tarjeta), `descripcion` (texto largo, ficha de producto), `imagen`, `incluye` (texto libre, ej. "Tarjeta personalizada y empaque premium"), `precio` (único, ver nota abajo), `entrega_disponible` / `retiro_tienda_disponible` (booleanos independientes), `disponible`, `destacado`.

**Chips de categoría en `catalogo.html` (2026-08-13):** el `<select id="filter-categoria">` se reemplazó por una fila de píldoras con scroll horizontal (`.category-chips`/`.category-chip` en `styles.css`, lógica en `initCatalog()` de `js/productos.js`) — un toque para filtrar en vez de abrir un `<select>` nativo, y en móvil se navegan arrastrando. El estado de la categoría activa vive en la variable `categoriaActual` (ya no en `selCategoria.value`, ese elemento no existe más); `poblarSubcategorias()` y `render()` la leen directo. Cada chip usa el emoji de `categorias.icono` si existe (hoy la semilla no tiene íconos cargados, así que los chips se ven solo con texto — probar poniéndole un emoji a una categoría desde `/admin/categorias.php` para ver el ícono en el chip). Búsqueda, subcategoría y orden siguen en `.filter-bar` sin cambios.

**Chips de subcategoría en `categoria.html` (2026-08-26):** la clienta pidió poder filtrar por tipo de flor (Rosas, Lirios, Gerberas...) al entrar a una categoría desde el home (ej. "Ramos Florales"), en vez de que todo saliera mezclado bajo el orden por defecto "Recomendados" — "no tiene sentido que yo esté clasificando a la hora de subir y aquí se mezcló todo". Se agregó una fila de chips (`#subcategory-chips`, mismas clases `.category-chips`/`.category-chip` que ya usaba `catalogo.html`) dentro de `initCategoryPage()` en `js/productos.js`, que filtra vía el parámetro `subcategoria` que `api/productos.php` ya soportaba.

**Precio único por producto (2026-08-26):** el catálogo tuvo hasta 4 variantes de talla (S/M/L/XL) con precio propio por talla (tabla `producto_variantes`). La clienta pidió quitar ese sistema ("quitar segmentos de bases") y dejar un precio único por producto — columna `productos.precio`. Los productos que ya tenían varias tallas se migraron al precio de la talla M (o la talla disponible más cercana a M si no tenía M); backup de los datos previos en `database/backups/producto_variantes_20260826_073258.sql`. `admin/productos.php` ahora pide un solo campo "Precio", y `api/producto.php`/`api/productos.php` devuelven `precio` directo (ya no `variantes`/`precioDesde`).

- Filtro del catálogo por categoría → subcategoría (chips/selects) y orden por precio.
- Botones de la ficha de producto: **"Agregar al carrito"** y **"Comprar ahora"** (agrega el producto y navega directo a `/carrito.html` para revisar y enviar por WhatsApp).

**Tarjeta de producto — solo precio (2026-08-26):** en catálogo/categoría/destacados/relacionados, la tarjeta pública (`productCardHtml()` en `js/productos.js`) muestra únicamente el precio del arreglo, sin nombre ni código de ramo visibles — el mismo día se probó primero con el código de ramo en vez del nombre, pero la clienta pidió después quitarlo también y dejar solo el precio. El nombre real del producto se conserva en el `alt` de la imagen y el `aria-label` del enlace (accesibilidad), y el código de ramo sigue existiendo igual que antes para el carrito, el mensaje de WhatsApp y `/admin/codigos.php` (`codigoRamo()` en `js/cart.js`, ya no exportada al no necesitarla `productos.js`) — el cambio es solo de qué se ve en la tarjeta, no del sistema de códigos. Los chips de talla (`.card-tallas`/`.talla-chip`) se quitaron junto con el sistema de tallas de la nota anterior. Mismo componente reutilizado en destacados del home, catálogo, categoría y relacionados de `producto.html`.

**Alta de productos simplificada a Categoría + Foto + Precio (2026-08-27):** como la tarjeta pública ya no muestra nombre ni descripción (nota anterior), la clienta pidió simplificar también el formulario de "Agregar producto nuevo" del panel a lo esencial. El nombre se sigue generando por dentro (automático, nunca se ve en el sitio) y la carga rápida de 5 productos a la vez quedó deshabilitada — detalle completo en `admin/CLAUDE.md`.

### 6.3 Carrito
- Lista de items con cantidad editable y opción de eliminar.
- Subtotal por item y total general.
- Persistencia en `localStorage` (JS vanilla: `localStorage.setItem/getItem` con JSON) para que no se pierda al recargar.
- Contador de items visible en el header (ícono de carrito).
- **Campos del cliente antes de enviar (2026-08-22):** además de nombre y nota, `/carrito.html` pide teléfono, fecha/hora de entrega, delivery o retiro, dirección, dedicatoria y forma de pago. Los valores se leen en `initCartPage()` de `js/cart.js` y viajan tanto al mensaje de WhatsApp (`buildOrderMessage()` en `js/whatsapp.js`, recibe un objeto `datosCliente` en vez de parámetros sueltos) como al `POST /api/pedidos.php`, que los guarda en columnas nuevas de la tabla `pedidos` (`telefono`, `fecha_entrega`, `hora_entrega`, `tipo_entrega`, `direccion`, `dedicatoria`, `forma_pago`, desde 2026-10-12 un `<select>` Efectivo/Transferencia/Tarjeta) y los muestra en `/admin/pedidos.php`. Los campos que el cliente deja vacíos salen como `__` en el mensaje de WhatsApp y "(sin especificar)" en el correo de notificación.
- **Campos obligatorios marcados con `*` (2026-08-22):** de todos los campos de arriba, solo **Nombre, Teléfono, Fecha de entrega y Delivery o retiro** son obligatorios — Hora, Dirección, Dedicatoria, Forma de pago y Nota quedan opcionales. La etiqueta "(opcional)" se quitó de los campos opcionales (ya es el estado por defecto) y se reemplazó por un `<span class="required-mark">*</span>` solo en los 4 obligatorios, con una leyenda "* Campos obligatorios" arriba del formulario. `validarCamposObligatorios()` en `js/cart.js` corre al hacer clic en "Enviar pedido por WhatsApp": si falta alguno, le pone borde rojo (`.form-field.invalid`, variable `--error-texto`), enfoca el primero vacío y muestra un toast — sin abrir WhatsApp ni registrar el pedido. Esto es una excepción deliberada al principio de "nunca bloquear la venta" de la sección 6.4: ahí se refiere a no bloquear el envío por WhatsApp si falla el registro en la base de datos (problema técnico), no a permitir pedidos sin datos mínimos de contacto/logística (decisión de negocio).
- **Rediseño de `/carrito.html` (2026-08-22):** la clienta pidió mejorar la vista ("no me gusta como se ve"), sin más detalle — se hizo una auditoría UI/UX completa y dos cambios estructurales:
  - **Lista de productos como recibo, no como tarjetas sueltas:** antes cada item era su propia tarjeta blanca con sombra (N cajas apiladas). Ahora `.cart-items` es una sola tarjeta contenedora y cada `.cart-item` es una fila separada por un borde inferior, con hover sutil (fondo `--crema-suave`) — se lee como un recibo/lista de pedido. La imagen pasó de 84×100px a 92×108px con la forma "arco" de marca (`var(--arch)`, ya usada en otras partes del sitio); el código de ramo pasó de texto monospace suelto a una píldora (`.item-code`); el botón "Eliminar" ganó un ícono de basurero. El cambio requirió tocar `renderCartPage()` en `js/cart.js` (la plantilla de cada `.cart-item`), no solo CSS.
  - **Formulario acortado con divulgación progresiva:** el formulario de 9 campos apilados ("muro de inputs") se reorganizó en 3 niveles de prioridad visual: Nombre/Teléfono sueltos arriba, **Entrega** (fecha, hora, delivery-o-retiro, dirección) agrupado dentro de un bloque con fondo `--crema-suave` y esquinas redondeadas (`.form-section`, ya no solo una etiqueta con línea divisoria), y Dedicatoria/Forma de pago/Nota — los 3 campos verdaderamente opcionales — escondidos por defecto detrás de un `<details class="extra-details">` ("Dedicatoria, forma de pago o nota (opcional)", con el mismo chevron rotatorio `.nav-dropdown-caret` que ya usa el submenú de categorías del header). Esto acorta el formulario visible de 9 a 6 campos sin quitar funcionalidad — los campos obligatorios nunca quedan escondidos detrás del `<details>`. Los `id` de todos los inputs no cambiaron, así que `js/cart.js` no necesitó tocarse para la lectura de valores ni la validación (`.closest('.form-field')` sigue encontrando el wrapper correcto sin importar cuántos niveles de `.form-section`/`<details>` haya alrededor).
- **Hora de entrega solo como referencia (2026-09-03):** Aldo reportó por WhatsApp que los clientes agendaban libremente cualquier hora y todos coincidían en la misma franja (ej. 10am), saturando la operación del día. Se decidió (ver pregunta al cliente) no limitar horarios por ahora — el campo Hora sigue siendo texto libre y opcional — y en su lugar se agregó un aviso (`.field-hint` bajo el input) aclarando que la hora es aproximada y se confirma por WhatsApp según disponibilidad. No resuelve el amontonamiento de fondo, solo baja la expectativa del cliente; si el problema persiste, la alternativa evaluada y descartada por ahora fue franjas horarias con cupo limitado por día.
- **Costo de delivery por zona con mapa (2026-09-03, editor por puntos desde 2026-09-04):** Aldo también reportó no tener forma de cobrar el delivery. Se agregó un sistema de zonas de delivery con precio propio, definidas por Claudia como polígonos sobre un mapa de El Progreso (`/admin/zonas-delivery.php`, tabla `zonas_delivery` — ver `admin/CLAUDE.md`). Cada zona se arma agregando sus puntos/vértices uno por uno (tocando el mini-mapa, con la ubicación GPS del celular parado en cada esquina, o escribiendo coordenadas a mano) — la primera versión usaba la herramienta de "dibujar arrastrando" de Leaflet.draw, pero se reemplazó porque a la clienta no le funcionaba bien (ver detalle en `admin/CLAUDE.md`). En `/carrito.html`, al elegir "Delivery a domicilio" aparece un mapa (`#delivery-map-block`, `js/delivery-map.js`, Leaflet + OpenStreetMap vía CDN, sin API key) donde el cliente arrastra un pin hasta su ubicación; el sitio detecta con point-in-polygon en qué zona cae (o ninguna) y suma su precio al total (`renderTotales()` en `js/cart.js`, fila "Delivery (Zona)" en el resumen). Decisiones de negocio confirmadas con el cliente:
  - Si el mapa **no tiene ninguna zona configurada todavía** (aún no se ha dibujado ninguna desde el panel), el mapa ni se muestra — el delivery se coordina como antes, sin costo calculado, para no romper el checkout mientras Claudia configura las zonas.
  - Si el pin cae **fuera de todas las zonas dibujadas**, no se permite continuar: se le pide al cliente escribir directo por WhatsApp para coordinar. `validarCamposObligatorios()` en `js/cart.js` bloquea el envío en ese caso (toast + scroll al mapa), pero solo cuando ya hay al menos una zona configurada (`LiriosDelivery.zonasConfiguradas`).
  - El precio del delivery **nunca se confía en lo que manda el navegador**: el cliente solo envía el id de zona detectado (calculado en `js/delivery-map.js`) más las coordenadas del pin; `api/pedidos.php` vuelve a hacer el point-in-polygon del lado servidor contra el polígono real en la base de datos y toma el precio de ahí (`puntoEnPoligono()`, mismo algoritmo ray-casting reimplementado en PHP).
  - `pedidos` ganó las columnas `zona_delivery_id` (FK a `zonas_delivery`, `ON DELETE SET NULL`), `zona_delivery_nombre` (copia del nombre al momento del pedido, sobrevive si se borra la zona) y `costo_delivery`. El mensaje de WhatsApp (`buildOrderMessage()` en `js/whatsapp.js`) agrega una línea `*Zona de entrega:* ... / *Costo delivery:* ...` solo cuando aplica.
  - Migración aplicada en caliente contra la base remota de producción (no solo en `database/schema.sql`) con backup previo de `pedidos` en `database/backups/pedidos_pre_zonas_delivery_20260904_064223.sql`.
- **Mapa de zonas quitado del carrito por ahora; aviso de costo por SweetAlert (2026-09-04):** el mismo día que se lanzó el punto anterior, el cliente pidió que el comprador **ya no elija su ubicación en un mapa** dentro de `/carrito.html`. Se quitó `#delivery-map-block` de `carrito.html` y su lógica de `js/cart.js` (`deliveryCost()`, la fila "Delivery (Zona)" del resumen, el bloqueo por "fuera de cobertura" en `validarCamposObligatorios()`) y el `<script>`/`<link>` de Leaflet de esa página — **`js/delivery-map.js` no se borró**, solo dejó de importarse desde `cart.js`, por si se retoma más adelante. El delivery vuelve a coordinarse 100% por WhatsApp sin costo calculado en el carrito (como antes del 2026-09-03); `/admin/zonas-delivery.php`, `api/zonas-delivery.php` y las columnas `zona_delivery_*`/`costo_delivery` de `pedidos` no se tocaron (siguen ahí, simplemente no se usan desde el sitio público por el momento). En su lugar, al elegir "Delivery a domicilio" en `#customer-delivery-type` aparece un SweetAlert2 (`Swal.fire(...)` en `initCartPage()` de `js/cart.js`, cargado vía CDN en `carrito.html`) avisando que el costo del envío se coordina y confirma por WhatsApp y que el total podría cambiar — reemplaza el aviso automático de precio por una advertencia explícita, ya que ahora no hay ningún monto de delivery sumado al total mostrado en el carrito.
- **Aviso de costo de delivery pendiente en el mensaje de WhatsApp (2026-09-06):** como ya no se calcula ningún costo de delivery en el carrito (nota anterior), el `*Total:*` del mensaje solo reflejaba el subtotal de productos sin que quedara explícito para quien lo recibe. `buildOrderMessage()` en `js/whatsapp.js` agrega una línea `*Costo de delivery:* Pendiente de confirmar por WhatsApp (no incluido en el total)` justo después de `*Delivery o retiro:*`, solo cuando `tipoEntrega` es "Delivery a domicilio". Se aprovechó para quitar los parámetros `zonaDeliveryNombre`/`costoDelivery` de `datosCliente` (ya no los envía nadie desde que se quitó el mapa).
- **Hora de entrega restringida al horario de la tienda (2026-09-04):** además de lo anterior, el cliente pidió que solo se puedan elegir horas dentro del horario de atención (sección 2: lunes a sábado 8:30 a.m.–6 p.m., domingo 10 a.m.–4 p.m.), en vez del texto libre descrito en la nota "Hora de entrega solo como referencia" de arriba (2026-09-03) — esa nota queda parcialmente obsoleta: el campo sigue opcional y con el mismo `.field-hint` de "hora aproximada, se confirma por WhatsApp", pero ya no es texto libre. `#customer-delivery-time` pasó de `<input type="time">` a `<select>`, poblado por `poblarHorasEntrega()` en `js/cart.js` con franjas de 30 minutos dentro del horario del día elegido en `#customer-delivery-date` (recalculado en cada cambio de fecha, según el día de la semana de esa fecha — domingo usa la franja corta, el resto la franja larga). Si todavía no hay fecha elegida, el select solo muestra "Elige primero la fecha" y queda deshabilitado.

- **Quien paga vs. quien recibe, y aviso de "presiona Enviar" (2026-11-16):** Aldo reportó que algunos clientes registraban el pedido en la web pero nunca lo mandaban por WhatsApp (~4 veces), y que otros ponían en "Nombre/Teléfono" los datos de la persona que *recibe* el arreglo, así que la floristería no tenía cómo contactar a quien paga. Cambios:
  - **Dos bloques en `/carrito.html`:** "Tus datos · quien hace y paga el pedido" (nombre + teléfono, ambos obligatorios, con aviso de que ahí se confirma el pedido) y "Quien recibe el arreglo" (nombre + teléfono, con checkbox "Yo mismo(a) recibo el arreglo" que los oculta). El **nombre de quien recibe es obligatorio solo con delivery**; el **teléfono de quien recibe es opcional** (decisión del cliente) y solo sirve al repartidor.
  - **Teléfono validado** (8 dígitos hondureños, con o sin 504, guiones/espacios permitidos) en el navegador (`telefonoValido()` en `js/cart.js`) y otra vez en el servidor (`telefono_valido()` en `api/pedidos.php`, responde `422` si falta nombre o el teléfono del pagador no sirve — antes todo era opcional del lado servidor). Un teléfono de receptor mal escrito simplemente no se guarda.
  - **Confirmación antes de enviar (SweetAlert):** "Te escribiremos a [nombre / teléfono], ¿son los datos de quien paga?" — si elige "Corregir" no se registra ni se abre WhatsApp. Después de abrir WhatsApp, otro aviso "Presiona *Enviar* dentro de WhatsApp para confirmar tu pedido" con botón "Abrir WhatsApp de nuevo". También se reforzó el texto bajo el botón.
  - **BD:** columnas `pedidos.receptor_nombre` / `receptor_telefono` (`cliente_nombre`/`telefono` siguen siendo quien paga). Migración `database/migraciones/2026-11-16-receptor-del-pedido.sql`, ya aplicada en la base remota (solo `ADD COLUMN`, sin tocar los 427 pedidos existentes; pedidos anteriores quedan con receptor vacío).
  - **Mensaje de WhatsApp y correo a Aldo:** etiquetas `*Cliente (quien paga):*`, `*Teléfono del cliente:*`, `*Recibe:*` y `*Teléfono de quien recibe:*` (o `*Recibe:* El mismo cliente` si marcó "yo recibo").
  - **Panel (`admin/pedidos.php`):** el formulario de agregar/editar tiene los 4 campos (Cliente (quien paga) / Teléfono del cliente / Recibe / Teléfono de quien recibe); la Lista y el detalle de la Agenda muestran quien recibe, y el botón **"Escribir al cliente"** abre `wa.me` al teléfono de quien **paga** con un saludo ya escrito ("Recibimos tu pedido #N por la web, ¿lo confirmamos?") — `wa_cliente_url()`. Así, aunque el cliente nunca haya mandado el WhatsApp, la floristería puede escribirle primero.
  - **No se hizo (queda como idea):** un estado `por confirmar` distinto de `pendiente` para separar los pedidos que nunca llegaron por chat. El pedido sigue registrándose al hacer clic en "Enviar" (antes de que el cliente envíe el mensaje), por el principio de no bloquear la venta de la sección 6.4.
  - **Cache:** `js/cart.js` y `js/whatsapp.js` se importan sin `?v=` (desde `main.js`), así que un navegador con la versión vieja en caché podría tardar en ver el formulario nuevo; el servidor igual exige nombre y teléfono válidos.

### 6.4 Compartir por WhatsApp
- Botón principal en `/carrito`: **"Enviar pedido por WhatsApp"**.
- Al hacer clic, además de abrir WhatsApp, se envía (fire-and-forget, sin bloquear ni esperar respuesta) un `POST` a `/api/pedidos.php` que registra el pedido en las tablas `pedidos`/`pedido_items` — esto es lo que alimenta la reportería de ventas del panel admin (sección 6.6). Si ese registro falla (sin conexión, servidor caído), el pedido por WhatsApp se envía igual: nunca se bloquea la venta por un problema de tracking.
- Genera un mensaje de texto con:
  - Listado de productos (nombre, cantidad, precio unitario, **código de ramo**)
  - Total general
  - Nombre, teléfono, fecha/hora de entrega, delivery o retiro, dirección, dedicatoria, forma de pago y nota — todos los campos que el cliente llenó en `/carrito.html` (sección 6.3); cualquiera que haya dejado vacío sale como `__` en el mensaje
  - Un enlace directo a la foto real del arreglo (o una lista de enlaces, uno por producto, si el carrito tiene más de un item) — ver el punto de "Referencia del arreglo" más abajo
- Abre `https://wa.me/<numero-floristeria>?text=<mensaje-url-encoded>`.
- Ejemplo de mensaje generado (`buildOrderMessage()` en `js/whatsapp.js`, formato pedido por la clienta el 2026-08-22):
  ```
  *PEDIDO WEB - LIRIOS FLORISTERÍA*

  - Ramo de rosas rojas (mediano) - L. 650.00 [Código: RM-4K2P9]
  - 2x Girasoles clásicos - L. 300.00 c/u [Código: RM-9X0A1]
  *Total:* L. 1,250.00

  *Nombre:* Aldo Noe Perez Moreno
  *Teléfono:* 9988-7766
  *Entrega:* 25/08/2026 / *Hora:* 14:30
  *Delivery o retiro:* Delivery a domicilio
  *Dirección:* Barrio El Centro, 2da calle
  *Dedicatoria:* __
  *Pago:* __
  *Nota:* __

  *Referencia del arreglo:*
  https://liriosfloristeria.com/foto.php?p=ramo-rosas-rojas
  ```
- **Sin emoji ni íconos, formato con negritas de WhatsApp (2026-08-22):** la primera versión de este mensaje usaba emoji "modernos" (🌸💐💰👤📱📅🚚📍💌💳📝📸, rango astral U+1F000+, 4 bytes UTF-8) y, tras un reporte de "�" en WhatsApp Web (bug conocido del prellenado con caracteres astrales — se verificó con inspección de bytes que el link `wa.me` que genera el sitio está perfectamente codificado, el problema era de WhatsApp), se cambiaron por símbolos BMP (`❀ • ☎ ✈ ✉ ✎`). La clienta pidió después quitar **todos** los íconos ("no me gusta") y formatear mejor el mensaje. Versión final: cero emoji/símbolos decorativos — las etiquetas de cada campo (`*Nombre:*`, `*Total:*`, etc.) usan el markdown nativo de WhatsApp (asteriscos → negrita) para la jerarquía visual, y cada producto lleva un guion `-` como viñeta. Es texto 100% ASCII salvo los acentos del español, así que no puede volver a pasar el bug de WhatsApp Web con caracteres astrales.
- **Referencia del arreglo = foto real, no placeholder (2026-08-22):** `buildReferenciaLineas()` en `js/whatsapp.js` arma un enlace a la foto real de cada item del carrito (ver nota 2026-09-01 abajo sobre el formato exacto del enlace). Con 1 producto en el carrito sale un solo enlace en "Referencia del arreglo"; con 2+ sale una lista "Referencia de los arreglos:" con un enlace por producto, precedido de su nombre. Si algún item no tiene foto (`imagen` es `null`), simplemente no aparece en la lista; si ningún item del carrito tiene foto, la línea dice "(sin foto disponible)".
- **Enlace corto vía `/foto.php` en vez de la ruta directa a la imagen (2026-09-01):** hasta esta fecha el enlace de "Referencia del arreglo" era la ruta completa a la imagen (ej. `.../images/productos/05786acc-b908-49c3-979e-0ddd1fa723f9.webp`, construida con `new URL(item.imagen, location.href)`). Una clienta (Gabriela, pedido #30) reportó no poder ver la foto: el link le llegó cortado justo antes del `.webp` final — un link largo, con muchos guiones y caracteres hexadecimales parecidos entre sí, terminado en una extensión de archivo que se puede perder al copiar/reenviar el mensaje. Se verificó que no era un bug del sitio (la ruta en la base de datos y el archivo en el servidor estaban correctos, la URL completa cargaba bien), pero el formato del enlace era frágil igual. Se agregó `/foto.php` (raíz del sitio, solo lectura, sin autenticación — mismo criterio que `/api/*.php` de solo lectura): recibe `?p=<slug-del-producto>`, busca `productos.imagen` por `slug` y responde con un redirect 302 a la ruta real; si el slug no existe o el producto no tiene foto, responde 404 en vez de fallar en silencio. `fotoUrl()` en `js/whatsapp.js` (antes `absoluteUrl()`) arma el enlace como `foto.php?p=<slug>` usando `item.id` del carrito (que ya guarda el slug del producto, ver `js/productos.js`) — el enlace final ya no termina en una extensión de archivo que se pueda recortar, y es bastante más corto. Se resuelve igual que antes contra `location.href` (no `location.origin`), así que sigue funcionando igual en la raíz del dominio o en una subcarpeta.
- **Código de ramo por ítem (2026-08-05):** cada item del carrito lleva un código corto (ej. `RM-4K2P9`), calculado en el navegador con un hash determinista de la `key` del item (`codigoRamo()` en `js/cart.js`) — el mismo producto+talla siempre produce el mismo código. Se genera 100% en el cliente (nunca se espera al servidor) para no romper el principio de "el WhatsApp nunca se bloquea por el registro del pedido" de arriba: el código va en el mensaje de WhatsApp y, en paralelo, se manda también a `/api/pedidos.php`, que lo guarda en `pedido_items.codigo` (columna `VARCHAR(20)`, saneada con whitelist `[A-Z0-9-]`). `/admin/codigos.php` es el reporte para buscar un código y ver a qué ramo corresponde, con la lista de pedidos donde apareció — así Claudia puede identificar el ramo exacto a partir de lo que el cliente copió y pegó de WhatsApp.
- **Ya NO se envía imagen-resumen del pedido (2026-08-05):** hasta el 2026-08-02 existía `js/order-image.js`, que dibujaba en `<canvas>` un "ticket" con foto de cada producto y lo compartía junto al texto (o lo descargaba con un modal de respaldo). Se eliminó por pedido de la clienta a favor del código de ramo de arriba, que resuelve el mismo problema (identificar qué pidió el cliente) sin depender de que el cliente adjunte una imagen a mano. El flujo de "Enviar pedido por WhatsApp" ahora es directo: registra el pedido (fire-and-forget) y abre `wa.me` de inmediato, sin pasos intermedios.

### 6.5 Contacto / Ubicación
- Dirección completa, teléfono clickeable (`tel:`), horario en tabla, mapa embebido de Google Maps, íconos con enlace a Instagram y Facebook.

### 6.6bis Mejoras del 2026-07-26

- **`/admin/pedidos.php`:** lista cada pedido individual (fecha, cliente, nota, items, total) con un **estado** editable (`pendiente` / `coordinado` / `entregado`, columna `pedidos.estado`) — complementa a `reportes.php`, que solo agrega totales.
- **Límite de frecuencia en `/api/pedidos.php`:** máximo 5 pedidos por IP cada 10 minutos (columna `pedidos.ip`), responde `429` si se excede — evita que el único endpoint público de escritura se pueda inundar de pedidos falsos.
- **Notificación por correo — eliminada (2026-09-01), reintroducida (2026-09-06):** hasta 2026-09-01, además de WhatsApp, cada pedido nuevo intentaba enviarse por `mail()` a `NOTIFICACION_EMAIL`. La clienta pidió no usar ese canal ("ya no se hará"), así que se quitó por completo: la función `notificar_pedido_por_correo()` y su llamada en `api/pedidos.php`, la constante `NOTIFICACION_EMAIL` en `config/db.php`, y la variable de ejemplo en `.env.example`. El 2026-09-06 se pidió reactivarlo, esta vez para avisar a `Aldonoeperezmoreno2@gmail.com` (correo de Aldo, no de Claudia) cada vez que se registra un pedido. Reimplementado desde cero, no como un revert del código viejo:
  - `mail()` nativo no sirve para autenticar contra una cuenta de Gmail real (Gmail exige SMTP con usuario/contraseña), así que se vendorizó **PHPMailer** sin Composer — solo los 3 archivos fuente (`PHPMailer.php`, `SMTP.php`, `Exception.php`) descargados directo del release `v6.9.1` a `/lib/PHPMailer/`, incluidos con `require_once` (sin `vendor/autoload.php`, consistente con "sin build step" de la sección 4). `/lib` tiene su propio `.htaccess` (`Require all denied`, igual que `/config`) y está bloqueado en `robots.txt`.
  - `config/mailer.php` define `notificar_pedido_por_correo(int $pedidoId, array $pedido)`, llamada desde `api/pedidos.php` justo después del `commit()` de la transacción — nunca antes, para no notificar un pedido que no llegó a guardarse. Igual que el código anterior, es **fire-and-forget y nunca bloquea la venta**: cualquier error de SMTP se atrapa (`catch (Throwable $e)`) y solo se registra con `error_log()`, la respuesta al navegador sigue siendo `201` normalmente.
  - Credenciales nuevas en `.env`/`.env.example`: `SMTP_HOST` (default `smtp.gmail.com`), `SMTP_PORT` (default `587`), `SMTP_USER`, `SMTP_PASS`, `NOTIFICACION_EMAIL`. `SMTP_USER`/`SMTP_PASS` son la cuenta de Gmail remitente y su **contraseña de aplicación** de 16 caracteres (`myaccount.google.com/apppasswords`, requiere verificación en 2 pasos) — nunca la contraseña normal de la cuenta. Si falta cualquiera de las tres (`SMTP_USER`, `SMTP_PASS`, `NOTIFICACION_EMAIL`), la función no hace nada (mismo criterio que el chequeo de `function_exists('imagewebp')` para WebP: si el requisito no está configurado, se omite en silencio en vez de fallar la petición).
  - El cuerpo del correo (`construir_cuerpo_correo_pedido()` en `config/mailer.php`) es texto plano con el mismo contenido que el mensaje de WhatsApp de la sección 6.4 (items con código de ramo, total, datos del cliente, zona de delivery si aplica) más un enlace a `/admin/pedidos.php`; los campos vacíos también salen como `__`, igual que en WhatsApp.
  - El único aviso de pedido nuevo sigue siendo WhatsApp + `/admin/pedidos.php` como canales principales (sección 6.4); el correo es un aviso adicional a Aldo, no reemplaza nada.
- **Buscador de texto en el catálogo:** `/api/productos.php?q=texto` filtra por `nombre`/`descripcion_corta`/`descripcion` (SQL `LIKE`), combinable con los filtros de categoría/subcategoría/orden.
- **Cambiar contraseña del panel:** `/admin/cambiar-password.php` reescribe `ADMIN_PASSWORD_HASH` en `includes/config.php` (pide la contraseña actual, valida mínimo 8 caracteres, cierra la sesión al terminar). Ojo si se toca a mano: usar `preg_replace_callback`, no `preg_replace`, porque el hash bcrypt trae `$` seguidos de dígitos que `preg_replace` interpretaría como referencias de grupo y lo corrompería.
- **SEO:** `sitemap.php` (dinámico: páginas fijas + un `<url>` por producto disponible, URL base autodetectada del request) y `robots.txt` (bloquea `/admin`, `/api`, `/config`, `/database`, `/lib`); JSON-LD `Florist` en `index.html` con dirección/horario/redes. El dominio real ya está en producción (`liriosfloristeria.com`, confirmado 2026-09-01) y ya está puesto tanto en el JSON-LD de `index.html` como en el `Sitemap:` de `robots.txt` — no quedó ningún placeholder pendiente de reemplazar.
- **Fotos a WebP automáticamente:** `/admin/subir-imagen.php` convierte cada foto subida a WebP (calidad 82) usando GD, si el hosting la tiene disponible (`function_exists('imagewebp')`); si no, guarda el archivo tal cual se subió. En este entorno de desarrollo hubo que habilitar la extensión `gd` en `php.ini` (estaba instalada pero desactivada) y reiniciar Apache — revisar lo mismo en el hosting final si esta función no aparece disponible.
- **Accesibilidad:** se corrigieron combinaciones de color que no llegaban al contraste mínimo AA (texto pequeño en mostaza sobre blanco, verde de disponibilidad sobre crema) — nuevas variables `--mostaza-texto` y `--exito-texto` en `styles.css`, pensadas solo para texto chico sobre fondos claros (los botones/bordes/íconos siguen usando los colores de marca originales, ahí el contraste sí era correcto).

### 6.7 Páginas legales y aviso de cookies (2026-08-02)

- **`/politica-privacidad.html` y `/terminos-condiciones.html`:** páginas estáticas con la misma estructura de header/footer que el resto del sitio (sin depender de PHP ni de MySQL). Usan la clase `.legal-content` (nueva en `styles.css`) para la tipografía de texto largo. Contenido redactado a partir de cómo funciona realmente el sitio hoy: sin pasarela de pago, el pedido se confirma por WhatsApp, `POST /api/pedidos.php` guarda nombre/nota/items/IP (esta última solo para el límite de frecuencia de la sección 6.6bis), y el mapa de Google en `contacto.html` como único tercero que puede instalar cookies. **Ojo:** ambos textos son un borrador razonable para un negocio pequeño en Honduras, no asesoría legal — conviene que Claudia los revise (o un abogado) antes de publicar el sitio, sobre todo si el negocio crece o empieza a operar fuera de Honduras.
- **Enlaces en el footer:** las 9 páginas HTML (7 existentes + las 2 nuevas) tienen un `<span class="footer-legal">` en `.footer-bottom-inner` con los dos enlaces. Como el sitio no tiene un include compartido de footer, cualquier cambio futuro al footer hay que replicarlo a mano en las 9 páginas (igual que ya pasaba con el resto del footer).
- **Aviso de cookies:** banner compartido inyectado por `js/main.js` (junto al FAB de WhatsApp), visible en las 9 páginas públicas. Se decidió que **sí aplica** un aviso porque el mapa de Google en `contacto.html` puede instalar sus propias cookies de terceros — pero **no** se implementó un banner de consentimiento bloqueante ni granular (no hace falta para este nivel de uso de cookies ni es el estándar típico para un negocio local hondureño sin tráfico de la UE): es solo una nota informativa con enlace a la Política de Privacidad, que se descarta con un clic y se recuerda en `localStorage` (`lirios-cookie-notice-dismissed`) para no volver a mostrarse. El carrito en sí usa `localStorage`, no cookies, así que no necesita aviso.

### 6.6 Reportería de ventas (`/admin/reportes.php`)

**Qué mide:** cada pedido que un cliente envía por WhatsApp desde `/carrito.html` queda registrado (tablas `pedidos` / `pedido_items`, ver sección 6.4). Como el negocio no cobra en línea, esto es "pedidos solicitados", no "ventas cobradas" — la UI del reporte lo aclara explícitamente para no confundir a Claudia.

- **Tarjetas de resumen:** pedidos e ingresos de hoy, de la semana (lunes a hoy) y del mes, más el ticket promedio histórico.
- **Tres series con gráfico de barras (CSS puro, sin librerías externas):** últimos 14 días, últimas 12 semanas (lunes a domingo) y últimos 12 meses — cada barra proporcional al máximo de su propia serie, con el monto y la cantidad de pedidos a la par.
- **Productos más pedidos:** top 10 por unidades vendidas (histórico), tomado de `pedido_items.nombre` (incluye variantes de talla y ramos personalizados).
- **Estado vacío:** si todavía no hay pedidos, se muestra un mensaje explicando que el reporte se llena solo en cuanto entre el primer pedido — no requiere ninguna acción manual ni carga de datos.
- Todas las series se calculan trayendo los pedidos de los últimos 12 meses en una sola consulta y agrupándolos en PHP (por día/semana/mes), en vez de repetir `GROUP BY` distintos en SQL — más simple de mantener para el volumen de datos de esta floristería.

---

## 7. Estructura de carpetas sugerida

Estructura plana, lista para subir tal cual a cPanel (todo dentro de `public_html/` en el hosting):

```
/index.html               → Home
/catalogo.html            → Grid de productos
/producto.html            → Detalle de producto (recibe ?id= por query string)
/carrito.html             → Vista del carrito
/nosotros.html            → Sobre la floristería
/contacto.html            → Ubicación, horario, redes
/politica-privacidad.html → Política de privacidad (ver sección 6.7)
/terminos-condiciones.html → Términos y condiciones (ver sección 6.7)
/sitemap.php              → Sitemap XML dinámico (páginas fijas + productos desde MySQL)
/foto.php                 → Redirect corto a la foto de un producto (?p=slug), usado en el mensaje de WhatsApp (ver sección 6.4)
/robots.txt               → Bloquea /admin, /api, /config, /database; apunta a /sitemap.php
/css
  styles.css               (variables de color, estilos globales)
  catalogo.css              (estilos específicos si se necesitan, opcional)
  admin.css                  (estilos del panel de administración)
/js
  main.js                   (menú, header, lógica compartida entre páginas)
  cart.js                   (lógica del carrito: agregar, quitar, totales, localStorage)
  whatsapp.js                (arma el mensaje y el link de wa.me)
  productos.js                (consume /api/productos.php y /api/producto.php, renderiza catálogo/detalle)
  admin.js                       (modales, confirmaciones y alertas del panel — ver admin/CLAUDE.md, solo lo carga /admin)
/config
  db.php                    (conexión PDO compartida a MySQL — la usan /api/*.php y /admin)
  mailer.php                 (aviso por correo de "pedido nuevo" vía SMTP de Gmail, ver sección 6.6bis)
/lib
  PHPMailer/                (PHPMailer v6.9.1 vendorizado sin Composer, solo lo incluye config/mailer.php)
/api                        → Endpoints PHP para el sitio público (JSON, MySQL en vivo)
  categorias.php             (árbol categoría > subcategoría — solo lectura)
  productos.php               (listado del catálogo, con filtros ?categoria=&subcategoria=&orden= — solo lectura)
  producto.php                 (detalle de un producto por ?slug=, con relacionados — solo lectura)
  pedidos.php                    (POST — único endpoint de escritura: registra el pedido enviado por WhatsApp)
/database
  schema.sql                (esquema completo + datos semilla: categorías, subcategorías, catálogo y opciones)
/images
  logo.png
  productos/               (fotos del catálogo, subidas desde el panel admin)
/admin                     → Panel de administración (ver 7.1), PROTEGER con contraseña
  index.php                 (login)
  logout.php
  cambiar-password.php       (cambia la contraseña del usuario con sesión, en admin_usuarios)
  dashboard.php                (menú principal del panel)
  pedidos.php                    (agenda visual + lista editable de pedidos, ver admin/CLAUDE.md)
  usuarios.php, roles.php                (usuarios del panel y roles con permisos por módulo, ver admin/CLAUDE.md)
  caja.php, caja-detalle.php, caja-cajas.php, caja-denominaciones.php, caja-reporte.php  (control de caja por sucursal y caja: apertura, movimientos y cierre con arqueo, ver admin/CLAUDE.md)
  codigos.php                      (reporte: código de ramo → a qué ramo corresponde, ver sección 6.4)
  reportes.php                     (ventas diarias/semanales/mensuales, ver sección 6.6)
  productos.php                       (CRUD de productos y su precio)
  categorias.php                         (CRUD de categorías y subcategorías)
  subir-imagen.php                            (subida de fotos, con conversión automática a WebP)
  includes/
    auth.php                    (verifica sesión, protege todas las páginas del panel)
    config.php                   (contraseña admin hasheada; incluye config/db.php)
    functions.php                 (saneamiento de formularios y helpers sobre PDO)
  .htaccess                  (capa extra de protección del directorio)
```

> Nota: `/data/productos.json` y `/data/opciones-personalizacion.json` quedaron obsoletos con el pivote a MySQL (sección 4) y ya no los lee ninguna página; se conservan solo como referencia histórica del catálogo inicial hasta que se confirme que no hace falta volver a ellos.

**Nota sobre `/producto.html?id=`:** al no haber framework con rutas dinámicas, el detalle de producto se resuelve con un solo archivo HTML que lee el `id` (slug) de la URL (`?id=ramo-rosas-rojas`) y llena el contenido con JavaScript, consultando `/api/producto.php?slug=` (MySQL en vivo). Es el equivalente estático a una ruta dinámica.

### 7.1 Panel de administración (`/admin`)

Ver `admin/CLAUDE.md` para el detalle completo (login/sesión, qué escribe cada pantalla, seguridad, por qué MySQL) — se carga solo al trabajar dentro de `/admin`.

---

## 8. Convenciones de código

- HTML semántico (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`), sin librerías externas salvo que sea estrictamente necesario.
- JavaScript vanilla ES6+ (funciones, `fetch`, módulos con `<script type="module">` si conviene separar responsabilidades entre archivos).
- Colores SIEMPRE como variables CSS definidas en `:root` dentro de `styles.css` (ver sección 3 y `css/CLAUDE.md`), nunca hardcodear hex sueltos dentro de otros archivos o inline styles.
- Mobile-first: la mayoría de los clientes probablemente entrarán desde el celular para luego escribir por WhatsApp.
- Nombrar archivos, IDs y clases CSS en inglés o kebab-case neutro (convención de código: `cart.js`, `.product-card`), pero todo el contenido/UI visible en **español** (Honduras).
- Formatear precios en **Lempiras (L.)**, con separador de miles.
- El nombre de la marca se escribe siempre **"LIRIOS"** en mayúscula en todo texto visible del sitio y del panel admin (títulos, encabezados, footer, mensajes de WhatsApp) — ej. "LIRIOS Floristería". Excepción: cuando "Lirios" aparece como nombre de una flor (el lirio) dentro del catálogo, se deja en formato de oración normal, ya que ahí es un sustantivo común y no la marca.
- Evitar dependencia de CDNs externos cuando sea posible (fuentes de Google Fonts está bien, pero frameworks CSS/JS externos no, ya que se pidió "puro").
- Cada página HTML debe incluir metaetiquetas básicas de SEO (`title`, `description`) y Open Graph, ya que es un negocio local que se beneficia de aparecer bien en Google/redes.
- El sitio público (`.html` + `/api/*.php`) y el panel (`/admin/*.php`) se mantienen claramente separados: los endpoints de `/api` son de **solo lectura**, con una única excepción deliberada — `/api/pedidos.php` (POST), que registra el pedido que un cliente anónimo envía por WhatsApp desde `carrito.html` (equivalente a un formulario de contacto: cualquiera puede escribir ahí, pero solo para crear ese tipo de registro, nunca para leer o modificar el catálogo). Toda otra escritura pasa por `/admin` con sesión verificada.
- **Cache-busting manual:** al no haber build step, los `<script src="js/...">` y `<link href="css/...">` propios llevan un query string `?v=N` (ej. `js/productos.js?v=18`). Cada vez que se edite un archivo `.js` o `.css` existente, hay que subir ese número en **todas** las páginas que lo referencian — si no, los navegadores que ya visitaron el sitio pueden seguir sirviendo la versión vieja desde caché y no ver el cambio (nos pasó durante el desarrollo).
- En PHP: acceso a datos siempre vía **PDO con consultas parametrizadas** (`config/db.php`), nunca SQL concatenado con variables de usuario; usar transacciones (`beginTransaction`/`commit`/`rollBack`) cuando una acción escribe en más de una tabla (ej. pedido + sus `pedido_items`); siempre validar/sanitizar entradas de formularios antes de guardarlas.

---

## 9. Pendiente de definir con el cliente (Claudia)

- [x] Número de WhatsApp completo con código de país → **+504 8750-2362** (`50487502362`)
- [x] Dominio y proveedor de hosting → resuelto: el sitio es portable a cualquier hosting con PHP, se decide después sin afectar el desarrollo
- [x] Edición del catálogo sin programador → resuelto: se construye el panel `/admin` en PHP (sección 7.1)
- [x] Taxonomía de categorías del catálogo → resuelto (2026-07-22): la clienta definió 12 categorías con sus subcategorías (sección 6.1), ya sembradas en `database/schema.sql`
- [x] Modelo de datos para precio y campos por producto (nombre, precio, descripción corta, "incluye", disponibilidad) → resuelto (2026-07-25): base de datos MySQL normalizada, ver sección 4 (el sistema de tallas S/M/L/XL que tuvo este modelo se quitó después, ver nota 2026-08-26 en sección 6.1)
- [x] Contraseña definitiva del panel de administración → resuelto (2026-07-26): `RosadoRamo252!`, cambiable desde `/admin/cambiar-password.php` sin tocar código
- [x] Catálogo real de productos → resuelto: 182 productos cargados con foto y precio real (ya no son los 7 de ejemplo/placeholder iniciales)
- [ ] Textos de la sección "Nosotros" (historia de la floristería) y fotos para esa página
- [x] HTTPS/SSL → resuelto: el sitio corre en producción en `https://liriosfloristeria.com` con SSL activo
- [x] Hosting con MySQL/MariaDB → resuelto: el sitio ya opera contra una base de datos MySQL remota real (credenciales en `.env`, fuera del repo)
- [x] Dominio final → resuelto: `liriosfloristeria.com`, ya puesto en el JSON-LD de `index.html` y en el `Sitemap:` de `robots.txt` (ver nota 2026-09-01 en la sección 6.6bis)
- [x] GD de PHP con soporte WebP en el hosting final → resuelto: confirmado funcionando en producción, las fotos subidas desde `/admin` ya se convierten a WebP automáticamente

---

## 10. Roadmap sugerido

1. **Fase 1 (MVP):** estructura de páginas públicas, catálogo servido en vivo desde MySQL vía `/api` (con datos placeholder), carrito, personalizador con opciones precargadas, integración WhatsApp, página de contacto con mapa y redes.
2. **Fase 1.5 (parte del mismo alcance, no opcional):** panel `/admin` en PHP funcional — login, CRUD de productos y de categorías/subcategorías, editor de opciones de personalización, subida de imágenes. Esto reemplaza la edición manual de la base de datos.
3. **Fase 2:** pulir el panel admin si hace falta (ej. pantalla de "cambiar contraseña", reportes simples de qué se agregó al carrito más), y activar HTTPS en el hosting final.
4. **Fase 3:** feed real de Instagram, sistema de reseñas de clientes. (La notificación de pedidos por correo, que estaba planteada aquí, se descartó — ver nota 2026-09-01 en la sección 6.6bis: WhatsApp es el único canal de aviso.)
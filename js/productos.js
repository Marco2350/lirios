/* =========================================================
   productos.js — consulta /api/productos.php y /api/producto.php
   (MySQL en vivo) y renderiza:
   - Destacados en index.html   (#featured-grid)
   - Catálogo con filtros       (#catalog-grid)
   - Detalle de producto        (#product-content, ?id=slug)
   ========================================================= */

import { addToCart, formatPrice, escapeHtml, showToast } from './cart.js';
import { aplicarTema } from './tema.js';

let categoriasCache = null;
let productosCache = null;

async function loadCategorias() {
  if (!categoriasCache) {
    const res = await fetch('api/categorias.php');
    if (!res.ok) throw new Error('No se pudieron cargar las categorías');
    const data = await res.json();
    categoriasCache = data.categorias;
  }
  return categoriasCache;
}

async function loadProductos(params = {}) {
  const qs = new URLSearchParams();
  if (params.categoria) qs.set('categoria', params.categoria);
  if (params.subcategoria) qs.set('subcategoria', params.subcategoria);
  if (params.orden) qs.set('orden', params.orden);
  if (params.q) qs.set('q', params.q);
  if (params.top) qs.set('top', params.top);
  const url = 'api/productos.php' + (qs.toString() ? '?' + qs.toString() : '');
  const res = await fetch(url);
  if (!res.ok) throw new Error('No se pudo cargar el catálogo');
  const data = await res.json();
  return data.productos;
}

async function loadProductoDetalle(slug) {
  const res = await fetch('api/producto.php?slug=' + encodeURIComponent(slug));
  if (!res.ok) return null;
  return res.json();
}

/* ---------- Tarjetas de producto ---------- */

function productCardHtml(producto, indice = 0) {
  const href = `producto.html?id=${encodeURIComponent(producto.slug)}`;
  // --i escalona la entrada de las primeras tarjetas (tope de 7 para que
  // las de más abajo no esperen de más).
  return `
  <article class="product-card reveal" data-slug="${escapeHtml(producto.slug)}" style="--i:${Math.min(Number(indice) || 0, 7)}">
    <a class="card-img" href="${href}" aria-label="Ver ${escapeHtml(producto.nombre)}">
      <img src="${escapeHtml(producto.imagen || 'images/logo.png')}" alt="${escapeHtml(producto.nombre)}" loading="lazy">
      <span class="card-view" aria-hidden="true">Ver detalle</span>
    </a>
    <div class="card-body">
      <div class="card-info">
        ${producto.nombrePublico ? `<h3 class="card-name">${escapeHtml(producto.nombrePublico)}</h3>` : ''}
        <p class="card-price">${formatPrice(producto.precio)}</p>
      </div>
      <button type="button" class="card-add" data-add="${escapeHtml(producto.slug)}" aria-label="Agregar ${escapeHtml(producto.nombre)} al carrito">
        <span class="card-add-icon" aria-hidden="true">
          <svg class="icon-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
          <svg class="icon-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
        </span>
        <span class="card-add-label">Agregar</span>
      </button>
    </div>
  </article>`;
}

function wireAddButtons(contenedor, productos) {
  contenedor.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-add]');
    if (!btn) return;
    const producto = productos.find((p) => p.slug === btn.dataset.add);
    if (!producto) return;

    addToCart({
      key: `p-${producto.slug}`,
      id: producto.slug,
      tipo: 'producto',
      nombre: producto.nombre,
      precio: producto.precio,
      cantidad: 1,
      detalle: null,
      imagen: producto.imagen,
    });

    // Respuesta al toque: el botón pasa a "Agregado" con check y el
    // contador del carrito da un pequeño salto.
    const etiqueta = btn.querySelector('.card-add-label');
    btn.classList.add('is-added');
    btn.disabled = true;
    if (etiqueta) etiqueta.textContent = 'Agregado';
    const contador = document.getElementById('cart-count');
    if (contador) {
      contador.classList.remove('is-bumped');
      void contador.offsetWidth;
      contador.classList.add('is-bumped');
    }

    showToast(`${producto.nombre} agregado al carrito`);

    setTimeout(() => {
      btn.classList.remove('is-added');
      btn.disabled = false;
      if (etiqueta) etiqueta.textContent = 'Agregar';
    }, 1600);
  });
}

/* ---------- Grilla de categorías (index.html) ----------
   Descripciones cortas editoriales — texto propio, no viene de la base
   de datos todavía (las categorías solo tienen nombre/portada en MySQL).
   Si se agrega un campo "descripción" a /admin/categorias.php más
   adelante, este mapa se puede reemplazar por el dato real de la API. */
const CATEGORY_DESCRIPTIONS = {
  'ramos-florales': 'Diseños únicos para cada ocasión especial.',
  'arreglos-en-base': 'Elegancia y frescura en cada composición.',
  'cumpleanos': 'Alegría y color para celebrar en grande.',
  'caballero': 'Detalles con estilo, pensados para él.',
  'infantil': 'Ternura y color para los más pequeños.',
  'desayuno-sorpresa': 'Empieza el día con una sorpresa especial.',
  'aniversario': 'Para celebrar el amor que perdura.',
  'chocolates-perfumes-complementos': 'Chocolates, peluches y detalles que enamoran.',
  'graduaciones': 'Para celebrar cada logro con flores.',
  'bodas': 'Flores que acompañan tu gran día.',
  'funebres': 'Acompañamos con respeto y sensibilidad.',
  'flores-preservadas': 'Belleza floral que dura para siempre.',
  'globos': 'Sorprende con flores y globos personalizados.',
};

async function initCategoryGrid() {
  const grid = document.getElementById('home-category-grid');
  if (!grid) return;
  // Solo categorías marcadas visible=1 desde /admin/categorias.php.
  const categorias = (await loadCategorias()).filter((c) => c.visible);
  grid.innerHTML = categorias
    .map((c) => {
      const bg = c.imagenPortada ? ` style="background-image: url('${c.imagenPortada}')"` : '';
      const href = `categoria.html?slug=${encodeURIComponent(c.slug)}`;
      const descripcion = CATEGORY_DESCRIPTIONS[c.slug] || 'Descubre esta colección.';
      return `<article class="category-card">
        <a class="category-card-img" href="${href}" aria-label="Ver ${escapeHtml(c.nombre)}">
          <span class="category-card-bg"${bg}></span>
        </a>
        <div class="category-card-body">
          <h3><a href="${href}">${escapeHtml(c.nombre)}</a></h3>
          <p>${escapeHtml(descripcion)}</p>
          <a class="btn" href="${href}">Ver más</a>
        </div>
      </article>`;
    })
    .join('');
}

/* ---------- Titular del hero con efecto de escritura (index.html) ---------- */

function initHeroTypewriter() {
  const h1 = document.querySelector('.hero-copy h1');
  if (!h1) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  // El lector de pantalla lee el titular completo, no letra por letra.
  h1.setAttribute('aria-label', h1.textContent.replace(/\s+/g, ' ').trim());

  // Envuelve cada letra en un <span> invisible, conservando <br> y <em>.
  const chars = [];
  const walker = document.createTreeWalker(h1, NodeFilter.SHOW_TEXT);
  const textos = [];
  while (walker.nextNode()) textos.push(walker.currentNode);
  textos.forEach((nodo) => {
    const frag = document.createDocumentFragment();
    for (const letra of nodo.textContent) {
      if (/\s/.test(letra)) {
        frag.appendChild(document.createTextNode(letra));
        continue;
      }
      const span = document.createElement('span');
      span.className = 'tw-char';
      span.setAttribute('aria-hidden', 'true');
      span.textContent = letra;
      frag.appendChild(span);
      chars.push(span);
    }
    nodo.replaceWith(frag);
  });
  if (!chars.length) return;

  let i = 0;
  const escribir = () => {
    if (i > 0) chars[i - 1].classList.remove('tw-caret');
    chars[i].classList.add('on', 'tw-caret');
    i += 1;
    if (i < chars.length) {
      // Pausa un poco más larga después de una coma o punto, como al escribir.
      const pausa = /[.,;:]/.test(chars[i - 1].textContent) ? 260 : 38 + Math.random() * 40;
      setTimeout(escribir, pausa);
    } else {
      h1.classList.add('tw-done');
    }
  };
  setTimeout(escribir, 550);
}

/* ---------- Estado de la tienda: abierto / cerrado (index.html) ---------- */

// Horario de atención en minutos desde medianoche, por día (0 = domingo).
// Si cambia el horario de la tienda, se cambia aquí y en el texto del HTML.
const HORARIO_TIENDA = {
  0: [10 * 60, 16 * 60],
  1: [8 * 60 + 30, 18 * 60],
  2: [8 * 60 + 30, 18 * 60],
  3: [8 * 60 + 30, 18 * 60],
  4: [8 * 60 + 30, 18 * 60],
  5: [8 * 60 + 30, 18 * 60],
  6: [8 * 60 + 30, 18 * 60],
};

function horaLegible(minutos) {
  const h = Math.floor(minutos / 60);
  const m = minutos % 60;
  const h12 = h % 12 === 0 ? 12 : h % 12;
  return `${h12}:${String(m).padStart(2, '0')} ${h < 12 ? 'a.m.' : 'p.m.'}`;
}

function initOpenStatus() {
  const el = document.getElementById('open-status');
  if (!el) return;
  let dia;
  let ahora;
  try {
    // Siempre la hora de Honduras, aunque el visitante esté en otro país.
    const partes = new Intl.DateTimeFormat('en-US', {
      timeZone: 'America/Tegucigalpa',
      weekday: 'short',
      hour: 'numeric',
      minute: 'numeric',
      hourCycle: 'h23',
    }).formatToParts(new Date());
    const valor = (tipo) => partes.find((p) => p.type === tipo)?.value;
    dia = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(valor('weekday'));
    ahora = Number(valor('hour')) * 60 + Number(valor('minute'));
  } catch {
    return;
  }
  if (dia < 0 || Number.isNaN(ahora)) return;

  const [abre, cierra] = HORARIO_TIENDA[dia];
  let abierto = false;
  let estado = 'Cerrado';
  let detalle;
  if (ahora >= abre && ahora < cierra) {
    abierto = true;
    estado = 'Abierto ahora';
    detalle = `cierra a las ${horaLegible(cierra)}`;
  } else if (ahora < abre) {
    detalle = `abre hoy a las ${horaLegible(abre)}`;
  } else {
    detalle = `abre mañana a las ${horaLegible(HORARIO_TIENDA[(dia + 1) % 7][0])}`;
  }

  el.classList.toggle('is-open', abierto);
  el.innerHTML = `<span class="open-status-dot" aria-hidden="true"></span><span>${estado} <span class="open-status-detail">· ${detalle}</span></span>`;
  el.hidden = false;
}

/* ---------- Banda de categorías en movimiento (index.html) ---------- */

async function initCategoryMarquee() {
  const banda = document.getElementById('category-marquee');
  if (!banda) return;
  const categorias = (await loadCategorias()).filter((c) => c.visible);
  if (!categorias.length) return;

  // desde = posición del primer nombre de esta tanda, para alternar el estilo
  // (uno en cursiva, uno en versalitas) sin que se repita al dar la vuelta.
  const itemsHtml = (oculto, desde = 0) =>
    categorias
      .map(
        (c, i) =>
          `<a class="category-marquee-item${(desde + i) % 2 ? ' is-alt' : ''}" href="categoria.html?slug=${encodeURIComponent(
            c.slug
          )}"${oculto ? ' tabindex="-1"' : ''}><span class="category-marquee-label">${escapeHtml(c.nombre)}</span></a>`
      )
      .join('');

  const track = document.createElement('div');
  track.className = 'category-marquee-track';
  const grupo = document.createElement('div');
  grupo.className = 'category-marquee-group';
  grupo.innerHTML = itemsHtml(false);
  track.appendChild(grupo);
  banda.replaceChildren(track);
  banda.hidden = false;

  // Con pocas categorías se repite la lista hasta cubrir el ancho de la
  // pantalla; así la banda nunca muestra un hueco al dar la vuelta.
  const anchoBase = grupo.getBoundingClientRect().width || 1;
  let repeticiones = Math.min(12, Math.max(1, Math.ceil(window.innerWidth / anchoBase)));
  // Total par de nombres: así la alternancia de estilos empalma bien en la vuelta.
  if ((categorias.length * repeticiones) % 2) repeticiones += 1;
  for (let n = 1; n < repeticiones; n += 1) {
    grupo.insertAdjacentHTML('beforeend', itemsHtml(true, n * categorias.length));
  }

  // Segunda copia idéntica: la animación avanza -50% y vuelve a empezar sin corte.
  const copia = grupo.cloneNode(true);
  copia.setAttribute('aria-hidden', 'true');
  copia.querySelectorAll('a').forEach((a) => a.setAttribute('tabindex', '-1'));
  track.appendChild(copia);

  // Velocidad constante (~55 px por segundo) sin importar cuántas categorías haya.
  const segundos = Math.max(18, Math.round(grupo.getBoundingClientRect().width / 55));
  track.style.setProperty('--marquee-duration', `${segundos}s`);
}

/* ---------- Destacados (index.html) ---------- */

async function initFeatured() {
  const grid = document.getElementById('featured-grid');
  if (!grid) return;
  // Top 3 de arreglos más pedidos, calculado por api/productos.php?top=3 a
  // partir de los pedidos registrados (ya no depende de la marca "destacado").
  const productos = await loadProductos({ top: 3 });
  if (!productos.length) {
    // Sin pedidos registrados todavía: se oculta la sección en vez de dejarla vacía.
    grid.closest('section')?.setAttribute('hidden', '');
    return;
  }
  grid.innerHTML = productos.map(productCardHtml).join('');
  wireAddButtons(grid, productos);
  revealNow(grid);
}

/* ---------- Catálogo (catalogo.html) ---------- */

async function initCatalog() {
  const grid = document.getElementById('catalog-grid');
  if (!grid) return;

  const chipsWrap = document.getElementById('category-chips');
  const selOrden = document.getElementById('sort-precio');
  const inputBusqueda = document.getElementById('search-input');
  const countEl = document.getElementById('results-count');

  const categorias = await loadCategorias();
  let categoriaActual = '';

  /* Chips de categoría (reemplazan el <select> de categoría) — se navegan
     con un toque y hacen scroll horizontal solas en móvil, en vez de abrir
     un <select> nativo. Usan el mismo ícono/emoji que ya vive en
     categorias.icono (antes solo se mostraba dentro del <option>). */
  function renderChips() {
    const opciones = [{ slug: '', nombre: 'Todas', icono: null }, ...categorias];
    chipsWrap.innerHTML = opciones
      .map(
        (c) => `
      <button type="button" class="category-chip ${c.slug === categoriaActual ? 'selected' : ''}" data-categoria="${escapeHtml(c.slug)}">
        ${c.icono ? `<span class="chip-icon">${escapeHtml(c.icono)}</span>` : ''}${escapeHtml(c.nombre)}
      </button>`
      )
      .join('');
  }
  renderChips();

  async function render() {
    countEl.textContent = 'Buscando arreglos…';
    const productos = await loadProductos({
      categoria: categoriaActual,
      orden: selOrden.value,
      q: inputBusqueda?.value.trim() || '',
    });
    productosCache = productos;

    countEl.textContent =
      productos.length === 1 ? '1 arreglo encontrado' : `${productos.length} arreglos encontrados`;

    grid.innerHTML =
      productos.length === 0
        ? '<p class="empty-msg">No encontramos arreglos con esos filtros. Prueba con otra combinación.</p>'
        : productos.map(productCardHtml).join('');
    revealNow(grid);
    wireAddButtons(grid, productos);
  }

  chipsWrap.addEventListener('click', (e) => {
    const btn = e.target.closest('.category-chip');
    if (!btn) return;
    categoriaActual = btn.dataset.categoria;
    renderChips();
    render();
  });
  selOrden.addEventListener('change', render);

  let busquedaTimer = null;
  inputBusqueda?.addEventListener('input', () => {
    clearTimeout(busquedaTimer);
    busquedaTimer = setTimeout(render, 300);
  });

  render();
}

/* ---------- Página de categoría (categoria.html?slug=) ---------- */

async function initCategoryPage() {
  const grid = document.getElementById('category-grid');
  if (!grid) return;

  const heroEl = document.getElementById('category-hero');
  const eyebrowEl = document.getElementById('category-eyebrow');
  const titleEl = document.getElementById('category-title');
  const descEl = document.getElementById('category-desc');
  const chipsWrap = document.getElementById('subcategory-chips');
  const selOrden = document.getElementById('sort-precio');
  const inputBusqueda = document.getElementById('search-input');
  const countEl = document.getElementById('results-count');

  const slug = new URLSearchParams(window.location.search).get('slug') || '';
  const categorias = await loadCategorias();
  const categoria = categorias.find((c) => c.slug === slug);

  if (!categoria) {
    aplicarTema(null);
    titleEl.textContent = 'Categoría no encontrada';
    descEl.textContent = '';
    const filterBar = document.querySelector('.filter-bar');
    if (filterBar) filterBar.style.display = 'none';
    if (chipsWrap) chipsWrap.style.display = 'none';
    grid.innerHTML = `
      <p class="empty-msg">Esta categoría ya no existe o el enlace es incorrecto.
        <a href="catalogo.html">Ver el catálogo completo</a>.
      </p>`;
    return;
  }

  document.title = `${categoria.nombre} — LIRIOS Floristería`;
  eyebrowEl.textContent = 'Colección';
  titleEl.textContent = categoria.nombre;
  descEl.textContent = 'Hechos a mano con flores frescas de temporada. Pide por WhatsApp.';

  /* Apariencia propia de la categoría (fondo, colores y letra elegidos en
     /admin/categorias.php). Con tema, la portada deja de ser un banner con
     foto: el título va directo sobre el fondo de la página. */
  if (aplicarTema(categoria.tema)) {
    descEl.textContent = categoria.tema.subtitulo || '';
    descEl.hidden = !categoria.tema.subtitulo;
  } else if (categoria.imagenPortada) {
    heroEl.style.backgroundImage = `url('${categoria.imagenPortada}')`;
  }

  /* Chips de subcategoría (tipo de flor: Rosas, Lirios, Gerberas...) para
     filtrar dentro de esta categoría, en vez de mostrar todo mezclado bajo
     "Recomendados" — mismo patrón que los chips de categoría de catalogo.html. */
  let subcategoriaActual = '';

  function renderChips() {
    if (!chipsWrap) return;
    // Con una sola subcategoría (o ninguna) no hay nada que filtrar — se oculta
    // la fila de chips en vez de mostrar un único botón inútil ("Todas" + 1 más).
    if ((categoria.subcategorias || []).length <= 1) {
      chipsWrap.style.display = 'none';
      return;
    }
    const opciones = [{ slug: '', nombre: 'Todas' }, ...(categoria.subcategorias || [])];
    chipsWrap.innerHTML = opciones
      .map(
        (s) => `
      <button type="button" class="category-chip ${s.slug === subcategoriaActual ? 'selected' : ''}" data-subcategoria="${escapeHtml(s.slug)}">
        ${escapeHtml(s.nombre)}
      </button>`
      )
      .join('');
  }
  renderChips();

  async function render() {
    countEl.textContent = 'Buscando arreglos…';
    const productos = await loadProductos({
      categoria: slug,
      subcategoria: subcategoriaActual,
      orden: selOrden.value,
      q: inputBusqueda?.value.trim() || '',
    });

    countEl.textContent =
      productos.length === 1 ? '1 arreglo encontrado' : `${productos.length} arreglos encontrados`;

    grid.innerHTML =
      productos.length === 0
        ? `<p class="empty-msg">Todavía no hay arreglos publicados en ${escapeHtml(categoria.nombre)}. Prueba con otra categoría.</p>`
        : productos.map(productCardHtml).join('');
    revealNow(grid);
    wireAddButtons(grid, productos);
  }

  chipsWrap?.addEventListener('click', (e) => {
    const btn = e.target.closest('.category-chip');
    if (!btn) return;
    subcategoriaActual = btn.dataset.subcategoria;
    renderChips();
    render();
  });
  selOrden.addEventListener('change', render);

  let busquedaTimer = null;
  inputBusqueda?.addEventListener('input', () => {
    clearTimeout(busquedaTimer);
    busquedaTimer = setTimeout(render, 300);
  });

  render();
}

/* ---------- Detalle (producto.html?id=slug) ---------- */

async function initProductDetail() {
  const cont = document.getElementById('product-content');
  if (!cont) return;

  const id = new URLSearchParams(window.location.search).get('id');
  const data = id ? await loadProductoDetalle(id) : null;
  const producto = data?.producto ?? null;

  // La ficha hereda la apariencia de su categoría, para que no "salte" de
  // un estilo a otro al abrir un arreglo desde una categoría con tema.
  aplicarTema(producto?.categoria?.tema ?? null);

  if (!producto) {
    document.getElementById('related-section')?.setAttribute('hidden', '');
    cont.innerHTML = `
      <div class="empty-msg">
        <h1>Producto no encontrado</h1>
        <p>El arreglo que buscas ya no está disponible o el enlace es incorrecto.</p>
        <a class="btn" href="catalogo.html">Volver al catálogo</a>
      </div>`;
    return;
  }

  document.title = `${producto.nombrePublico || producto.nombre} — LIRIOS Floristería`;

  // "General" es solo un valor interno para categorías sin subclasificación
  // real (ver CLAUDE.md) — nunca debe mostrarse al público, se usa el nombre
  // de la categoría en su lugar.
  const ocasion = producto.subcategoria?.nombre && producto.subcategoria.nombre !== 'General'
    ? producto.subcategoria.nombre
    : producto.categoria?.nombre || '';

  const disponibilidad = producto.disponible
    ? '<span class="availability">✓ Disponible para pedido</span>'
    : '<span class="availability out">Agotado por el momento</span>';

  const entregaBadges = [
    producto.entregaDisponible ? 'Entrega a domicilio' : null,
    producto.retiroDisponible ? 'Retiro en tienda' : null,
  ].filter(Boolean);

  cont.innerHTML = `
    <div class="product-layout">
      <div class="arch-img reveal visible">
        <img src="${escapeHtml(producto.imagen || 'images/logo.png')}" alt="${escapeHtml(producto.nombre)}">
      </div>
      <div class="product-info">
        <p class="card-occasion">${escapeHtml(ocasion)}</p>
        ${producto.nombrePublico ? `<h1>${escapeHtml(producto.nombrePublico)}</h1>` : ''}
        <p class="product-price" id="detail-price">${formatPrice(producto.precio)}</p>
        <p class="desc">${escapeHtml(producto.descripcion || producto.descripcionCorta)}</p>
        ${disponibilidad}
        ${entregaBadges.length ? `<p class="muted" style="font-size:0.88rem">${entregaBadges.map(escapeHtml).join(' · ')}</p>` : ''}
        ${producto.incluye ? `<p class="muted" style="font-size:0.88rem"><strong>Incluye:</strong> ${escapeHtml(producto.incluye)}</p>` : ''}

        <div class="qty-row">
          <div class="qty-stepper" role="group" aria-label="Cantidad">
            <button type="button" id="qty-menos" aria-label="Quitar uno">−</button>
            <span class="qty-value" id="qty-value">1</span>
            <button type="button" id="qty-mas" aria-label="Agregar uno">+</button>
          </div>
          <button type="button" class="btn" id="add-detail" ${producto.disponible ? '' : 'disabled'}>
            Agregar al carrito
          </button>
          <button type="button" class="btn btn-outline" id="buy-now" ${producto.disponible ? '' : 'disabled'}>
            Comprar ahora
          </button>
        </div>
        <p class="muted" style="font-size:0.88rem">
          El pedido se coordina por WhatsApp: agrega al carrito y envíanos tu orden con un clic.
        </p>
      </div>
    </div>`;

  let cantidad = 1;
  const qtyValue = document.getElementById('qty-value');
  document.getElementById('qty-mas').addEventListener('click', () => {
    cantidad = Math.min(99, cantidad + 1);
    qtyValue.textContent = cantidad;
  });
  document.getElementById('qty-menos').addEventListener('click', () => {
    cantidad = Math.max(1, cantidad - 1);
    qtyValue.textContent = cantidad;
  });

  function itemDelCarrito() {
    return {
      key: `p-${producto.slug}`,
      id: producto.slug,
      tipo: 'producto',
      nombre: producto.nombre,
      precio: producto.precio,
      cantidad,
      detalle: null,
      imagen: producto.imagen,
    };
  }

  document.getElementById('add-detail').addEventListener('click', () => {
    addToCart(itemDelCarrito());
    showToast(`${producto.nombre} agregado al carrito`);
  });

  document.getElementById('buy-now').addEventListener('click', () => {
    addToCart(itemDelCarrito());
    window.location.href = 'carrito.html';
  });

  /* Relacionados: misma subcategoría */
  const relGrid = document.getElementById('related-grid');
  const relacionados = data.relacionados || [];
  if (relGrid) {
    if (relacionados.length === 0) {
      document.getElementById('related-section')?.setAttribute('hidden', '');
    } else {
      relGrid.innerHTML = relacionados.map(productCardHtml).join('');
      revealNow(relGrid);
      wireAddButtons(relGrid, relacionados);
    }
  }
}

/* Las tarjetas insertadas por JS ya deben verse (el observer de main.js corre antes) */
function revealNow(contenedor) {
  contenedor.querySelectorAll('.reveal').forEach((el) => el.classList.add('visible'));
}

/* Si la API no responde (servidor caído, MySQL apagado), mostrar el fallo en la página */
function reportarErrorCarga(contenedorId) {
  const el = document.getElementById(contenedorId);
  if (el) {
    el.innerHTML =
      '<p class="empty-msg">No se pudo cargar el catálogo. Recarga la página o inténtalo de nuevo en unos minutos.</p>';
  }
}

initHeroTypewriter();
initOpenStatus();
initCategoryGrid().catch(() => reportarErrorCarga('home-category-grid'));
initCategoryMarquee().catch(() => {});
initFeatured().catch(() => reportarErrorCarga('featured-grid'));
initCatalog().catch(() => reportarErrorCarga('catalog-grid'));
initCategoryPage().catch(() => reportarErrorCarga('category-grid'));
initProductDetail().catch(() => reportarErrorCarga('product-content'));

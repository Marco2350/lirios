<?php
/**
 * CRUD de la taxonomía del catálogo: categorías y subcategorías
 * (tablas categorias / subcategorias en MySQL).
 *
 * La visibilidad se cambia SOLO con el botón Ocultar/Mostrar (acción
 * cambiar_visibilidad): guardar los datos de una categoría nunca la
 * publica ni la oculta, así una categoría oculta se puede editar con calma.
 * Oculta = el cliente no ve la categoría ni sus productos (ver /api).
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/../config/tema.php';

exigir_permiso_pagina('categorias');

verificar_csrf();

/* ---------- Acciones POST ---------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar_categoria') {
        $id = (int) ($_POST['id'] ?? 0);
        $nombre = limpiar_texto($_POST['nombre'] ?? '', 100);
        $icono = limpiar_texto($_POST['icono'] ?? '', 10);
        $orden = (int) ($_POST['orden'] ?? 0);
        $visible = isset($_POST['visible']) ? 1 : 0; // solo al crear
        $portadaSeleccionada = basename(limpiar_texto($_POST['imagen_portada_select'] ?? '', 150));

        $fotosPortadas = is_dir(IMAGENES_CATEGORIAS_DIR)
            ? array_map('basename', glob(IMAGENES_CATEGORIAS_DIR . '/*.{jpg,jpeg,png,webp}', GLOB_BRACE))
            : [];

        if ($nombre === '') {
            flash('error', 'El nombre de la categoría es obligatorio.');
        } elseif ($portadaSeleccionada !== '' && !in_array($portadaSeleccionada, $fotosPortadas, true)) {
            flash('error', 'La portada seleccionada ya no está disponible. Elige otra o sube una nueva.');
        } else {
            /* Resolver la portada: 1) archivo subido ahora mismo, 2) foto ya
               existente elegida en el select, 3) si se edita y no se tocó
               nada, mantener la portada que ya tenía la categoría. */
            $rutaPortada = null;
            $errorImagen = null;

            if (!empty($_FILES['imagen_portada']) && $_FILES['imagen_portada']['error'] !== UPLOAD_ERR_NO_FILE) {
                $resultado = guardar_imagen_subida($_FILES['imagen_portada'], IMAGENES_CATEGORIAS_DIR);
                if ($resultado['ok']) {
                    $rutaPortada = 'images/categorias/' . $resultado['nombre'];
                } else {
                    $errorImagen = $resultado['error'];
                }
            } elseif ($portadaSeleccionada !== '') {
                $rutaPortada = 'images/categorias/' . $portadaSeleccionada;
            } elseif ($id > 0) {
                $actual = db()->prepare('SELECT imagen_portada FROM categorias WHERE id = ?');
                $actual->execute([$id]);
                $rutaPortada = $actual->fetchColumn() ?: null;
            }

            /* Apariencia propia (fondo, colores y letra de la página de la
               categoría). Los colores y la letra se validan contra formato y
               lista cerrada (config/tema.php); desactivarla no borra lo
               elegido, así se puede volver a activar en otra temporada. */
            $fuente = (string) ($_POST['tema_fuente'] ?? '');
            $tema = [
                'tema_activo' => isset($_POST['tema_activo']) ? 1 : 0,
                'tema_color_fondo' => tema_color($_POST['tema_color_fondo'] ?? null, TEMA_COLOR_FONDO),
                'tema_color_texto' => tema_color($_POST['tema_color_texto'] ?? null, TEMA_COLOR_TEXTO),
                'tema_color_boton' => tema_color($_POST['tema_color_boton'] ?? null, TEMA_COLOR_BOTON),
                'tema_fuente' => isset(TEMA_FUENTES[$fuente]) ? $fuente : null,
                'tema_subtitulo' => limpiar_texto($_POST['tema_subtitulo'] ?? '', 150) ?: null,
                'tema_fondo_imagen' => null,
            ];

            if (!$errorImagen && !empty($_FILES['tema_fondo']) && $_FILES['tema_fondo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $resultado = guardar_imagen_subida($_FILES['tema_fondo'], IMAGENES_FONDOS_DIR);
                if ($resultado['ok']) {
                    $tema['tema_fondo_imagen'] = 'images/categorias/fondos/' . $resultado['nombre'];
                } else {
                    $errorImagen = $resultado['error'];
                }
            } elseif ($id > 0 && !isset($_POST['tema_quitar_fondo'])) {
                $actual = db()->prepare('SELECT tema_fondo_imagen FROM categorias WHERE id = ?');
                $actual->execute([$id]);
                $tema['tema_fondo_imagen'] = $actual->fetchColumn() ?: null;
            }

            if ($errorImagen) {
                flash('error', $errorImagen);
            } elseif ($id > 0) {
                db()->prepare(
                    'UPDATE categorias SET nombre=:nombre, icono=:icono, orden=:orden, imagen_portada=:portada,
                            tema_activo=:tema_activo, tema_fondo_imagen=:tema_fondo_imagen,
                            tema_color_fondo=:tema_color_fondo, tema_color_texto=:tema_color_texto,
                            tema_color_boton=:tema_color_boton, tema_fuente=:tema_fuente,
                            tema_subtitulo=:tema_subtitulo
                     WHERE id=:id'
                )->execute(['nombre' => $nombre, 'icono' => $icono, 'orden' => $orden, 'portada' => $rutaPortada, 'id' => $id] + $tema);
                flash('ok', 'Categoría actualizada.');
            } else {
                db()->beginTransaction();
                try {
                    $slug = slug_unico('categorias', slugify($nombre));
                    db()->prepare(
                        'INSERT INTO categorias (slug, nombre, icono, orden, visible, imagen_portada,
                                tema_activo, tema_fondo_imagen, tema_color_fondo, tema_color_texto,
                                tema_color_boton, tema_fuente, tema_subtitulo)
                         VALUES (:slug, :nombre, :icono, :orden, :visible, :portada,
                                :tema_activo, :tema_fondo_imagen, :tema_color_fondo, :tema_color_texto,
                                :tema_color_boton, :tema_fuente, :tema_subtitulo)'
                    )->execute(['slug' => $slug, 'nombre' => $nombre, 'icono' => $icono, 'orden' => $orden, 'visible' => $visible, 'portada' => $rutaPortada] + $tema);
                    $categoriaId = (int) db()->lastInsertId();

                    /* Toda categoría necesita al menos una subcategoría para poder
                       asignarle productos (productos.subcategoria_id es la FK real,
                       no categoria_id) — sin esto, la categoría nueva no aparece en
                       el <select> de "Agregar producto nuevo" de productos.php hasta
                       que alguien cree una subcategoría a mano. Se crea "General"
                       automáticamente, mismo criterio ya usado en el resto del
                       catálogo (ver nota 2026-09-01 en el CLAUDE.md raíz, sección 6.1). */
                    $slugSub = slug_unico('subcategorias', 'general');
                    db()->prepare('INSERT INTO subcategorias (categoria_id, slug, nombre, orden) VALUES (:cat, :slug, :nombre, 0)')
                        ->execute(['cat' => $categoriaId, 'slug' => $slugSub, 'nombre' => 'General']);

                    db()->commit();
                    flash('ok', 'Categoría agregada.');
                } catch (Throwable $e) {
                    db()->rollBack();
                    error_log('[lirios] Error al crear categoría: ' . $e->getMessage());
                    flash('error', 'No se pudo agregar la categoría. Intenta de nuevo; si el problema continúa, contacta a soporte técnico.');
                }
            }
        }
        header('Location: categorias.php' . ($id > 0 ? '#categoria-' . $id : ''));
        exit;
    }

    if ($accion === 'cambiar_visibilidad') {
        $id = (int) ($_POST['id'] ?? 0);
        /* Se envía el estado deseado (no un "invertir"): un doble envío o una
           pestaña vieja no deja la categoría al revés de lo que se pidió. */
        $visible = ($_POST['visible'] ?? '') === '1' ? 1 : 0;
        $stmt = db()->prepare('SELECT nombre FROM categorias WHERE id = ?');
        $stmt->execute([$id]);
        $nombre = $stmt->fetchColumn();
        if ($nombre === false) {
            flash('error', 'Esa categoría ya no existe.');
        } else {
            db()->prepare('UPDATE categorias SET visible = ? WHERE id = ?')->execute([$visible, $id]);
            flash('ok', $visible
                ? "«{$nombre}» ya se muestra en el sitio."
                : "«{$nombre}» quedó oculta. Puedes seguir editándola.");
        }
        header('Location: categorias.php#categoria-' . $id);
        exit;
    }

    if ($accion === 'eliminar_categoria') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            db()->prepare('DELETE FROM categorias WHERE id = ?')->execute([$id]);
            flash('ok', 'Categoría eliminada.');
        } catch (PDOException $e) {
            flash('error', 'No puedes eliminar esta categoría: todavía tiene productos en alguna de sus subcategorías. Muévelos o elimínalos primero.');
        }
        header('Location: categorias.php');
        exit;
    }

    if ($accion === 'guardar_subcategoria') {
        $id = (int) ($_POST['id'] ?? 0);
        $categoriaId = (int) ($_POST['categoria_id'] ?? 0);
        $nombre = limpiar_texto($_POST['nombre'] ?? '', 100);
        $orden = (int) ($_POST['orden'] ?? 0);

        if ($nombre === '' || $categoriaId <= 0) {
            flash('error', 'Elige una categoría y escribe un nombre para la subcategoría.');
        } elseif ($id > 0) {
            db()->prepare('UPDATE subcategorias SET categoria_id=:cat, nombre=:nombre, orden=:orden WHERE id=:id')
                ->execute(['cat' => $categoriaId, 'nombre' => $nombre, 'orden' => $orden, 'id' => $id]);
            flash('ok', 'Subcategoría actualizada.');
        } else {
            $slug = slug_unico('subcategorias', slugify($nombre));
            db()->prepare('INSERT INTO subcategorias (categoria_id, slug, nombre, orden) VALUES (:cat, :slug, :nombre, :orden)')
                ->execute(['cat' => $categoriaId, 'slug' => $slug, 'nombre' => $nombre, 'orden' => $orden]);
            flash('ok', 'Subcategoría agregada.');
        }
        header('Location: categorias.php' . ($categoriaId > 0 ? '?abierta=' . $categoriaId . '#categoria-' . $categoriaId : ''));
        exit;
    }

    if ($accion === 'eliminar_subcategoria') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            db()->prepare('DELETE FROM subcategorias WHERE id = ?')->execute([$id]);
            flash('ok', 'Subcategoría eliminada.');
        } catch (PDOException $e) {
            flash('error', 'No puedes eliminar esta subcategoría: todavía tiene productos asociados. Muévelos o elimínalos primero.');
        }
        header('Location: categorias.php');
        exit;
    }
}

/* ---------- Datos para la página ---------- */

$categorias = db()->query(
    'SELECT c.*, COUNT(p.id) AS total_productos
     FROM categorias c
     LEFT JOIN subcategorias s ON s.categoria_id = c.id
     LEFT JOIN productos p ON p.subcategoria_id = s.id
     GROUP BY c.id
     ORDER BY c.orden, c.nombre'
)->fetchAll();

/* Portadas ya subidas, para elegirlas con miniatura */
$fotosPortadas = is_dir(IMAGENES_CATEGORIAS_DIR)
    ? array_map('basename', glob(IMAGENES_CATEGORIAS_DIR . '/*.{jpg,jpeg,png,webp}', GLOB_BRACE))
    : [];

$subsPorCategoria = [];
foreach (db()->query(
    'SELECT s.*, COUNT(p.id) AS total_productos
     FROM subcategorias s LEFT JOIN productos p ON p.subcategoria_id = s.id
     GROUP BY s.id ORDER BY s.orden, s.nombre'
)->fetchAll() as $s) {
    $subsPorCategoria[$s['categoria_id']][] = $s;
}

$totalVisibles = count(array_filter($categorias, fn($c) => !empty($c['visible'])));
$totalOcultas = count($categorias) - $totalVisibles;
$abierta = (int) ($_GET['abierta'] ?? 0);

$puedeCrear = puede('categorias', 'crear');
$puedeEditar = puede('categorias', 'editar');
$puedeEliminar = puede('categorias', 'eliminar');

/** Campos compartidos por el diálogo de crear y el de editar. */
function campos_categoria(string $pref, ?array $c, array $fotos): void
{
    $portada = basename($c['imagen_portada'] ?? '');
    ?>
    <div class="cat-campos">
      <div>
        <label for="<?= e($pref) ?>-nombre">Nombre</label>
        <input type="text" id="<?= e($pref) ?>-nombre" name="nombre" required maxlength="100" value="<?= e($c['nombre'] ?? '') ?>">
      </div>
      <div>
        <label for="<?= e($pref) ?>-icono">Ícono <small>(emoji)</small></label>
        <input type="text" id="<?= e($pref) ?>-icono" name="icono" maxlength="10" value="<?= e($c['icono'] ?? '') ?>">
      </div>
      <div>
        <label for="<?= e($pref) ?>-orden">Orden</label>
        <input type="number" id="<?= e($pref) ?>-orden" name="orden" value="<?= (int) ($c['orden'] ?? 0) ?>">
      </div>
    </div>

    <label for="<?= e($pref) ?>-archivo">Foto de portada</label>
    <?php if ($portada !== ''): ?>
      <img class="modal-portada-preview" src="../<?= e($c['imagen_portada']) ?>" alt="Portada actual" loading="lazy">
    <?php endif; ?>
    <input type="file" id="<?= e($pref) ?>-archivo" name="imagen_portada" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
    <small>JPG, PNG o WebP · máx. 3 MB</small>

    <?php if ($fotos): ?>
      <details class="cat-galeria">
        <summary>O elegir una ya subida</summary>
        <div class="cat-galeria-grid">
          <label>
            <input type="radio" name="imagen_portada_select" value="" checked>
            <span><?= $c ? 'No cambiar' : 'Sin foto' ?></span>
          </label>
          <?php foreach ($fotos as $i => $f): if ($f === $portada) continue; ?>
            <label>
              <input type="radio" name="imagen_portada_select" value="<?= e($f) ?>" aria-label="Foto <?= $i + 1 ?>">
              <img src="../images/categorias/<?= e($f) ?>" alt="" loading="lazy">
            </label>
          <?php endforeach; ?>
        </div>
      </details>
    <?php endif; ?>

    <?php
    $temaActivo = !empty($c['tema_activo']);
    $temaFondo = $c['tema_fondo_imagen'] ?? '';
    $temaFuente = $c['tema_fuente'] ?? '';
    ?>
    <details class="cat-tema" data-tema <?= $temaActivo ? 'open' : '' ?>>
      <summary>Apariencia de la página <span><?= $temaActivo ? 'Propia' : 'La del sitio' ?></span></summary>

      <label class="check-row">
        <input type="checkbox" name="tema_activo" data-tema-activo <?= $temaActivo ? 'checked' : '' ?>>
        Usar fondo, colores y letra propios en esta categoría
      </label>
      <small>Sin marcar, la categoría se ve como el resto del sitio (lo que elijas aquí se guarda igual, para otra ocasión).</small>

      <div class="cat-tema-campos">
        <div class="cat-tema-colores">
          <div>
            <label for="<?= e($pref) ?>-tema-fondo-color">Color de fondo</label>
            <input type="color" id="<?= e($pref) ?>-tema-fondo-color" name="tema_color_fondo" data-tema-color="fondo" value="<?= e(tema_color($c['tema_color_fondo'] ?? null, TEMA_COLOR_FONDO)) ?>">
          </div>
          <div>
            <label for="<?= e($pref) ?>-tema-texto-color">Color de letras</label>
            <input type="color" id="<?= e($pref) ?>-tema-texto-color" name="tema_color_texto" data-tema-color="texto" value="<?= e(tema_color($c['tema_color_texto'] ?? null, TEMA_COLOR_TEXTO)) ?>">
          </div>
          <div>
            <label for="<?= e($pref) ?>-tema-boton-color">Color de botones</label>
            <input type="color" id="<?= e($pref) ?>-tema-boton-color" name="tema_color_boton" data-tema-color="boton" value="<?= e(tema_color($c['tema_color_boton'] ?? null, TEMA_COLOR_BOTON)) ?>">
          </div>
        </div>

        <label for="<?= e($pref) ?>-tema-fuente">Letra de los títulos</label>
        <select id="<?= e($pref) ?>-tema-fuente" name="tema_fuente" data-tema-fuente>
          <option value="" data-css="normal 700 1em &quot;Playfair Display&quot;, Georgia, serif">La del sitio</option>
          <?php foreach (TEMA_FUENTES as $clave => $f): ?>
            <option value="<?= e($clave) ?>" data-css="<?= e($f['css']) ?>" <?= $clave === $temaFuente ? 'selected' : '' ?>><?= e($f['nombre']) ?></option>
          <?php endforeach; ?>
        </select>

        <label for="<?= e($pref) ?>-tema-subtitulo">Frase bajo el título <small>(opcional)</small></label>
        <input type="text" id="<?= e($pref) ?>-tema-subtitulo" name="tema_subtitulo" maxlength="150" data-tema-subtitulo placeholder="Ej. Día del Amor y la Amistad" value="<?= e($c['tema_subtitulo'] ?? '') ?>">

        <label for="<?= e($pref) ?>-tema-fondo">Imagen de fondo <small>(opcional)</small></label>
        <input type="file" id="<?= e($pref) ?>-tema-fondo" name="tema_fondo" data-tema-archivo accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        <small>JPG, PNG o WebP · máx. 3 MB · mejor una imagen clara y suave, para que las fotos y las letras resalten.</small>
        <?php if ($temaFondo !== ''): ?>
          <label class="check-row">
            <input type="checkbox" name="tema_quitar_fondo" data-tema-quitar> Quitar la imagen de fondo actual
          </label>
        <?php endif; ?>

        <p class="cat-tema-etiqueta">Así se verá</p>
        <div class="cat-tema-vista" data-tema-vista data-fondo="<?= $temaFondo !== '' ? '../' . e($temaFondo) : '' ?>">
          <strong data-tema-titulo><?= e($c['nombre'] ?? 'Nombre de la categoría') ?></strong>
          <em data-tema-frase></em>
          <span data-tema-boton>Agregar</span>
        </div>
        <p class="cat-tema-aviso" data-tema-aviso hidden>Las letras se leen poco sobre ese color de fondo. Prueba con un color de letras más oscuro (o un fondo más claro).</p>
      </div>
    </details>
    <?php
}

admin_header('Categorías', 'categorias.php');
?>
<link rel="stylesheet" href="<?= e(TEMA_FUENTES_URL) ?>">

<p class="intro">Una categoría <strong>oculta</strong> no la ven los clientes (ni ella ni sus productos), pero aquí la puedes seguir editando y cargándole productos hasta que quieras mostrarla.</p>

<div class="ped-toolbar">
  <div class="cat-seg" role="group" aria-label="Filtrar por visibilidad">
    <button type="button" data-filtro="todas" aria-pressed="true">Todas <span><?= count($categorias) ?></span></button>
    <button type="button" data-filtro="visibles" aria-pressed="false">Visibles <span><?= $totalVisibles ?></span></button>
    <button type="button" data-filtro="ocultas" aria-pressed="false">Ocultas <span><?= $totalOcultas ?></span></button>
  </div>
  <div class="ped-buscar">
    <?= admin_icono('buscar') ?>
    <input type="search" id="cat-buscar" placeholder="Buscar categoría…" aria-label="Buscar categoría">
  </div>
  <?php if ($puedeCrear): ?>
    <button type="button" class="btn ped-nuevo" data-abrir-modal="modal-categoria-nueva"><?= admin_icono('mas') ?> Categoría</button>
  <?php endif; ?>
</div>

<ul class="cat-lista">
  <?php foreach ($categorias as $c):
      $id = (int) $c['id'];
      $visible = !empty($c['visible']);
      $subs = $subsPorCategoria[$id] ?? [];
      $prods = (int) $c['total_productos'];
  ?>
  <li class="cat-item <?= $visible ? '' : 'oculta' ?>" id="categoria-<?= $id ?>" data-visible="<?= $visible ? 1 : 0 ?>" data-nombre="<?= e(mb_strtolower($c['nombre'], 'UTF-8')) ?>">
    <div class="cat-fila">
      <?php if (!empty($c['imagen_portada'])): ?>
        <img class="cat-foto" src="../<?= e($c['imagen_portada']) ?>" alt="" loading="lazy">
      <?php else: ?>
        <span class="cat-foto cat-foto-vacia">Sin foto</span>
      <?php endif; ?>

      <div class="cat-info">
        <h2><?= !empty($c['icono']) ? e($c['icono']) . ' ' : '' ?><?= e($c['nombre']) ?></h2>
        <p>
          <span class="ur-estado <?= $visible ? '' : 'off' ?>"><i></i><?= $visible ? 'Visible' : 'Oculta' ?></span>
          <a href="productos.php?f_categoria=<?= $id ?>"><?= $prods ?> <?= $prods === 1 ? 'producto' : 'productos' ?></a>
          <span>Orden <?= (int) $c['orden'] ?></span>
        </p>
      </div>

      <div class="cat-acciones">
        <?php if ($puedeEditar): ?>
          <form method="post" action="categorias.php">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="cambiar_visibilidad">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="visible" value="<?= $visible ? 0 : 1 ?>">
            <button type="submit" class="btn mini cat-toggle <?= $visible ? 'secundario' : '' ?>" aria-label="<?= $visible ? 'Ocultar' : 'Mostrar' ?> la categoría <?= e($c['nombre']) ?>">
              <?= admin_icono($visible ? 'ocultar' : 'ver') ?> <?= $visible ? 'Ocultar' : 'Mostrar' ?>
            </button>
          </form>
        <?php endif; ?>
        <?php if ($puedeEditar || $puedeEliminar): ?>
          <button type="button" class="btn mini secundario" data-abrir-modal="modal-categoria-<?= $id ?>"><?= admin_icono('editar') ?> Editar</button>
        <?php endif; ?>
      </div>
    </div>

    <details class="cat-subs" <?= $abierta === $id ? 'open' : '' ?>>
      <summary><?= admin_icono('chevron') ?> Subcategorías (<?= count($subs) ?>)</summary>
      <div class="cat-subs-cuerpo">
        <?php foreach ($subs as $s): $sid = (int) $s['id']; ?>
          <div class="cat-sub">
            <form method="post" action="categorias.php">
              <?= csrf_field() ?>
              <input type="hidden" name="accion" value="guardar_subcategoria">
              <input type="hidden" name="id" value="<?= $sid ?>">
              <input type="text" name="nombre" required maxlength="100" value="<?= e($s['nombre']) ?>" aria-label="Nombre de la subcategoría">
              <select name="categoria_id" aria-label="Categoría a la que pertenece">
                <?php foreach ($categorias as $op): ?>
                  <option value="<?= (int) $op['id'] ?>" <?= (int) $op['id'] === $id ? 'selected' : '' ?>><?= e($op['nombre']) ?></option>
                <?php endforeach; ?>
              </select>
              <input type="number" name="orden" value="<?= (int) $s['orden'] ?>" aria-label="Orden">
              <span class="cat-sub-total"><?= (int) $s['total_productos'] ?> prod.</span>
              <?php if ($puedeEditar): ?>
                <button type="submit" class="btn mini secundario">Guardar</button>
              <?php endif; ?>
            </form>
            <?php if ($puedeEliminar): ?>
              <form method="post" action="categorias.php" id="del-sub-<?= $sid ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="eliminar_subcategoria">
                <input type="hidden" name="id" value="<?= $sid ?>">
                <button type="button" class="btn mini peligro" aria-label="Eliminar <?= e($s['nombre']) ?>"
                  data-confirmar-eliminar="del-sub-<?= $sid ?>"
                  data-confirmar-mensaje="¿Eliminar la subcategoría «<?= e($s['nombre']) ?>»? Solo se puede si no tiene productos."><?= admin_icono('eliminar') ?></button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

        <?php if ($puedeCrear): ?>
          <form method="post" action="categorias.php" class="cat-sub-nueva">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="guardar_subcategoria">
            <input type="hidden" name="id" value="0">
            <input type="hidden" name="categoria_id" value="<?= $id ?>">
            <input type="hidden" name="orden" value="<?= count($subs) ?>">
            <input type="text" name="nombre" required maxlength="100" placeholder="Nueva subcategoría…" aria-label="Nueva subcategoría">
            <button type="submit" class="btn mini secundario">+ Agregar</button>
          </form>
        <?php endif; ?>
      </div>
    </details>
  </li>
  <?php endforeach; ?>
</ul>
<p class="ur-vacio" id="cat-vacio" hidden>Ninguna categoría coincide.</p>

<?php foreach ($categorias as $c): $id = (int) $c['id']; $prods = (int) $c['total_productos']; ?>
  <?php if (!$puedeEditar && !$puedeEliminar) break; ?>
  <dialog class="modal-portada modal-pedido" id="modal-categoria-<?= $id ?>">
    <h3>Editar «<?= e($c['nombre']) ?>»</h3>
    <?php if (empty($c['visible'])): ?>
      <p class="cat-aviso">Está oculta. Guardar los cambios no la publica.</p>
    <?php endif; ?>
    <form method="post" action="categorias.php" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="guardar_categoria">
      <input type="hidden" name="id" value="<?= $id ?>">
      <?php campos_categoria('cat-' . $id, $c, $fotosPortadas); ?>
      <div class="modal-portada-acciones">
        <?php if ($puedeEliminar && $prods === 0): ?>
          <button type="button" class="btn mini peligro cat-eliminar"
            data-confirmar-eliminar="del-cat-<?= $id ?>"
            data-confirmar-mensaje="¿Eliminar la categoría «<?= e($c['nombre']) ?>»? Esta acción no se puede deshacer.">Eliminar</button>
        <?php elseif ($puedeEliminar): ?>
          <small class="cat-eliminar">Tiene productos: no se puede eliminar, pero sí ocultar.</small>
        <?php endif; ?>
        <button type="button" class="btn mini secundario" data-cerrar-modal>Cancelar</button>
        <?php if ($puedeEditar): ?>
          <button type="submit" class="btn mini">Guardar cambios</button>
        <?php endif; ?>
      </div>
    </form>
    <?php if ($puedeEliminar && $prods === 0): ?>
      <form method="post" action="categorias.php" id="del-cat-<?= $id ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="eliminar_categoria">
        <input type="hidden" name="id" value="<?= $id ?>">
      </form>
    <?php endif; ?>
  </dialog>
<?php endforeach; ?>

<?php if ($puedeCrear): ?>
  <dialog class="modal-portada modal-pedido" id="modal-categoria-nueva">
    <h3>Categoría nueva</h3>
    <form method="post" action="categorias.php" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="guardar_categoria">
      <input type="hidden" name="id" value="0">
      <?php campos_categoria('cat-nueva', null, $fotosPortadas); ?>
      <label class="check-row cat-publicar">
        <input type="checkbox" name="visible"> Mostrarla ya en el sitio
      </label>
      <small>Sin marcar se crea oculta, para cargarle productos primero.</small>
      <div class="modal-portada-acciones">
        <button type="button" class="btn mini secundario" data-cerrar-modal>Cancelar</button>
        <button type="submit" class="btn mini">Crear categoría</button>
      </div>
    </form>
  </dialog>
<?php endif; ?>

<script>
(function () {
  var items = document.querySelectorAll('.cat-item');
  var botones = document.querySelectorAll('[data-filtro]');
  var buscar = document.getElementById('cat-buscar');
  var vacio = document.getElementById('cat-vacio');
  var filtro = sessionStorage.getItem('lirios-cat-filtro') || 'todas';

  function normalizar(t) {
    return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  function aplicar() {
    var q = normalizar(buscar.value.trim());
    var n = 0;
    items.forEach(function (item) {
      var ok = (filtro === 'todas' || (filtro === 'visibles') === (item.dataset.visible === '1'))
        && normalizar(item.dataset.nombre).indexOf(q) !== -1;
      item.hidden = !ok;
      if (ok) n++;
    });
    vacio.hidden = n !== 0;
    botones.forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.filtro === filtro)); });
  }

  botones.forEach(function (b) {
    b.addEventListener('click', function () {
      filtro = b.dataset.filtro;
      sessionStorage.setItem('lirios-cat-filtro', filtro);
      aplicar();
    });
  });
  buscar.addEventListener('input', aplicar);
  aplicar();
})();

/* Apariencia propia: vista previa en vivo y aviso de poco contraste.
   Lo que cuenta es lo que valida y guarda el servidor (config/tema.php). */
(function () {
  function luminancia(hex) {
    var n = parseInt(hex.slice(1), 16);
    var c = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map(function (v) {
      v /= 255;
      return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
  }
  function contraste(a, b) {
    var la = luminancia(a), lb = luminancia(b);
    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
  }

  document.querySelectorAll('[data-tema]').forEach(function (bloque) {
    var form = bloque.closest('form');
    var vista = bloque.querySelector('[data-tema-vista]');
    var titulo = bloque.querySelector('[data-tema-titulo]');
    var frase = bloque.querySelector('[data-tema-frase]');
    var boton = bloque.querySelector('[data-tema-boton]');
    var aviso = bloque.querySelector('[data-tema-aviso]');
    var activo = bloque.querySelector('[data-tema-activo]');
    var fuente = bloque.querySelector('[data-tema-fuente]');
    var subtitulo = bloque.querySelector('[data-tema-subtitulo]');
    var archivo = bloque.querySelector('[data-tema-archivo]');
    var quitar = bloque.querySelector('[data-tema-quitar]');
    var nombre = form.querySelector('input[name="nombre"]');
    var urlArchivo = null;

    function color(cual) {
      return bloque.querySelector('[data-tema-color="' + cual + '"]').value;
    }

    function pintar() {
      var fondo = color('fondo'), texto = color('texto'), btn = color('boton');
      var imagen = urlArchivo || (quitar && quitar.checked ? '' : vista.dataset.fondo);
      var css = fuente.options[fuente.selectedIndex].dataset.css;

      vista.style.backgroundColor = fondo;
      vista.style.backgroundImage = imagen ? 'url("' + imagen + '")' : 'none';
      titulo.textContent = nombre.value.trim() || 'Nombre de la categoría';
      titulo.style.font = css;
      titulo.style.color = texto;
      frase.textContent = subtitulo.value.trim();
      frase.style.font = css;
      frase.style.fontSize = '0.62em';
      frase.style.color = texto;
      boton.style.backgroundColor = btn;
      boton.style.color = contraste(btn, '#ffffff') >= 3.2 ? '#fff' : '#241F17';

      aviso.hidden = contraste(fondo, texto) >= 4.5;
      bloque.classList.toggle('apagado', !activo.checked);
    }

    archivo.addEventListener('change', function () {
      if (urlArchivo) URL.revokeObjectURL(urlArchivo);
      urlArchivo = archivo.files[0] ? URL.createObjectURL(archivo.files[0]) : null;
      pintar();
    });
    bloque.addEventListener('input', pintar);
    bloque.addEventListener('change', pintar);
    nombre.addEventListener('input', pintar);
    pintar();
  });
})();
</script>

<?php admin_footer(); ?>

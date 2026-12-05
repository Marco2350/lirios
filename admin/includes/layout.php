<?php
/**
 * Layout compartido del panel: shell con sidebar fijo a la izquierda
 * (colapsable en móvil vía checkbox, sin JS), mensajes flash y cierre
 * de página. La navegación usa iconos propios en SVG (sin emojis, sin
 * librerías externas — ver admin_icono()).
 */

/** Devuelve el <svg> inline de un ícono del panel (trazo, 24×24, sin relleno). */
function admin_icono(string $nombre): string
{
    $trazos = [
        'inicio' => '<path d="M4 11.5 12 4l8 7.5"/><path d="M6 10v8a1 1 0 0 0 1 1h3v-5h4v5h3a1 1 0 0 0 1-1v-8"/>',
        'pedidos' => '<path d="M6 3h12v17l-2.5-1.5L13 20l-2.5-1.5L8 20l-2-1.5V3Z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
        'codigos' => '<path d="M9 3 7 21M17 3l-2 18M4 8h16M3 16h16"/>',
        'caja' => '<rect x="3" y="6.5" width="18" height="11" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6.5 10v.01M17.5 14v.01"/>',
        'reportes' => '<path d="M3 20h18"/><path d="M5 20V10M12 20V4M19 20v-7"/>',
        'productos' => '<path d="M11 3h6a2 2 0 0 1 2 2v6l-9.5 9.5a1.5 1.5 0 0 1-2 0L3 16a1.5 1.5 0 0 1 0-2Z"/><circle cx="15.5" cy="7.5" r="1.25"/>',
        'categorias' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.3"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.3"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.3"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.3"/>',
        'zonas' => '<path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.3"/>',
        'imagenes' => '<rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="m5 18 5-5 3.5 3.5L18 12l1.7 1.7"/>',
        'usuarios' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6M18 14.4c1.9.8 3 2.6 3 5.6"/>',
        'ver' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'ocultar' => '<path d="M9.9 5.2A9.6 9.6 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3 3.8M6.5 6.6C3.600 8.5 2 12 2 12s3.600 7 10 7a9.700 9.700 0 0 0 4.400-1"/><path d="M9.900 9.900a3 3 0 0 0 4.200 4.200M3 3l18 18"/>',
        'mas' => '<path d="M12 5v14M5 12h14"/>',
        'editar' => '<path d="M4 20h4L19 9a2.1 2.1 0 0 0-3-3L5 17Z"/><path d="m14.5 7.5 3 3"/>',
        'eliminar' => '<path d="M4 7h16M10 11v6M14 11v6"/><path d="M6 7l1 12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-12M9 7V4h6v3"/>',
        'corona' => '<path d="m3 8 4.5 4L12 5l4.5 7L21 8l-2 11H5Z"/>',
        'escudo' => '<path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6Z"/><path d="m9 12 2 2 4-4"/>',
        'candado' => '<rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'contrasena' => '<circle cx="8" cy="15" r="3.3"/><path d="M10.3 12.7 18 5"/><path d="M15 8l2 2"/><path d="M17.3 5.7 19 7.3"/>',
        'salir' => '<path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3"/><path d="M15 16l4-4-4-4"/><path d="M19 12H9"/>',
        'externo' => '<path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M18 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.3 2.3L16 9.8"/>',
        'chevron' => '<path d="m9 6 6 6-6 6"/>',
        'filtro' => '<path d="M4 5h16l-6.2 7.2v5.3l-3.6 1.9v-7.2Z"/>',
        'buscar' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-3.6-3.6"/>',
        'cerrar' => '<path d="M6 6l12 12M18 6 6 18"/>',
    ];
    $d = $trazos[$nombre] ?? '';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function admin_header(string $titulo, string $activo = ''): void
{
    // [ícono, texto, módulo de permisos]; el menú solo muestra lo que el usuario puede ver.
    $todos = [
        'dashboard.php' => ['inicio', 'Inicio', null],
        'pedidos.php' => ['pedidos', 'Pedidos', 'pedidos'],
        'codigos.php' => ['codigos', 'Códigos de ramo', 'codigos'],
        'caja.php' => ['caja', 'Control de caja', 'caja'],
        'reportes.php' => ['reportes', 'Reportes', 'reportes'],
        'productos.php' => ['productos', 'Productos', 'productos'],
        'categorias.php' => ['categorias', 'Categorías', 'categorias'],
        'zonas-delivery.php' => ['zonas', 'Zonas de delivery', 'zonas'],
        'subir-imagen.php' => ['imagenes', 'Imágenes', 'imagenes'],
        'usuarios.php' => ['usuarios', 'Usuarios y roles', 'usuarios'],
    ];
    $items = [];
    foreach ($todos as $url => [$icono, $nombre, $modulo]) {
        if ($modulo === null ? es_dueno() : puede($modulo, 'ver')) {
            $items[$url] = [$icono, $nombre];
        }
    }
    $yo = usuario_actual();
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($titulo) ?> — Panel LIRIOS</title>
  <link rel="icon" type="image/png" href="../images/logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,500;0,700;0,800&family=Arimo:ital,wght@0,400;0,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/admin.css?v=38">
</head>
<body class="admin-shell">

  <input type="checkbox" id="sidebar-toggle" class="sidebar-toggle-input">
  <label for="sidebar-toggle" class="sidebar-toggle-btn" aria-label="Abrir menú">
    <span></span><span></span><span></span>
  </label>
  <label for="sidebar-toggle" class="sidebar-overlay" aria-hidden="true"></label>

  <aside class="admin-sidebar">
    <a class="sidebar-brand" href="dashboard.php">
      <img src="../images/Logo_Negativo.png" alt="LIRIOS Floristería">
    </a>
    <span class="sidebar-eyebrow">Panel de administración</span>

    <nav class="sidebar-nav">
      <?php foreach ($items as $url => [$icono, $nombre]): ?>
        <a href="<?= e($url) ?>" class="<?= $activo === $url ? 'activo' : '' ?>">
          <span class="sidebar-icon"><?= admin_icono($icono) ?></span>
          <?= e($nombre) ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
      <?php if ($yo): ?>
        <span class="sidebar-usuario"><strong><?= e($yo['nombre']) ?></strong><small><?= e($yo['rol_nombre']) ?></small></span>
      <?php endif; ?>
      <a href="../index.html" target="_blank" rel="noopener">
        <span class="sidebar-icon"><?= admin_icono('externo') ?></span> Ver sitio
      </a>
      <a href="cambiar-password.php" class="<?= $activo === 'cambiar-password.php' ? 'activo' : '' ?>">
        <span class="sidebar-icon"><?= admin_icono('contrasena') ?></span> Contraseña
      </a>
      <a href="logout.php" class="salir">
        <span class="sidebar-icon"><?= admin_icono('salir') ?></span> Cerrar sesión
      </a>
    </div>
  </aside>

  <div class="admin-content">
    <span class="eyebrow">Panel LIRIOS</span>
    <h1><?= e($titulo) ?></h1>
<?php
    mostrar_flash();
}

function admin_footer(): void
{
    ?>
  </div>

  <!-- Modal de confirmación compartido (eliminar producto/categoría/subcategoría,
       ver data-confirmar-eliminar en cada tabla y admin.js). Uno solo por página,
       en vez de uno por fila, para no duplicar dialogs en tablas largas. -->
  <dialog class="modal-confirmar" id="modal-confirmar">
    <h3>Confirmar</h3>
    <p data-confirmar-mensaje-texto></p>
    <div class="modal-confirmar-acciones">
      <button type="button" class="btn mini secundario" data-cerrar-modal>Cancelar</button>
      <button type="button" class="btn mini peligro" data-confirmar-boton>Sí, eliminar</button>
    </div>
  </dialog>

  <script src="../js/admin.js?v=2"></script>
</body>
</html>
    <?php
}

/* ---------- Mensajes flash (un solo uso, guardados en sesión) ---------- */

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

/**
 * Muestra el mensaje flash guardado en sesión (si hay). Los errores se
 * muestran en un modal bloqueante (hay que confirmar "Entendido" — no se
 * quiere que un error de guardado pase inadvertido); los mensajes "ok" se
 * muestran en un toast que se cierra solo, para no interrumpir con un
 * clic extra en cada guardado exitoso (son la mayoría de las acciones
 * del panel). Ambos se abren/cierran desde admin.js.
 */
function mostrar_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);

    if ($f['tipo'] === 'error') {
        echo '<dialog class="modal-alerta error" id="alerta-flash">'
            . '<div class="modal-alerta-icono">✕</div>'
            . '<h3>Ocurrió un problema</h3>'
            . '<p>' . e($f['mensaje']) . '</p>'
            . '<div class="modal-alerta-acciones"><button type="button" class="btn mini" data-cerrar-modal>Entendido</button></div>'
            . '</dialog>';
    } else {
        echo '<div class="toast-flash ok" id="toast-flash" role="status">'
            . '<span class="toast-flash-icono">✓</span> ' . e($f['mensaje'])
            . '</div>';
    }
}

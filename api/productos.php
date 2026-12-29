<?php
/**
 * GET /api/productos.php[?categoria=slug&subcategoria=slug&orden=asc|desc&q=texto]
 * Catálogo completo (o filtrado), consultado en vivo desde MySQL.
 *
 * GET /api/productos.php?top=N  (N de 1 a 12)
 * Los N arreglos más pedidos — alimenta "Los más elegidos" del home. Cuenta
 * las unidades registradas en pedido_items: primero las de los últimos 90
 * días y, para desempatar o completar, las de todo el historial. Solo entran
 * productos disponibles de categorías visibles que tengan al menos un pedido.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

try {
    $categoriaSlug = trim((string) ($_GET['categoria'] ?? ''));
    $subcategoriaSlug = trim((string) ($_GET['subcategoria'] ?? ''));
    $orden = $_GET['orden'] ?? '';
    $busqueda = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 80, 'UTF-8'));
    $top = max(0, min(12, (int) ($_GET['top'] ?? 0)));

    $sql = 'SELECT p.id, p.slug, p.nombre, p.nombre_publico, p.descripcion_corta, p.descripcion, p.imagen,
                   p.incluye, p.precio, p.entrega_disponible, p.retiro_tienda_disponible,
                   p.disponible, p.destacado,
                   c.slug AS categoria_slug, c.nombre AS categoria_nombre, c.icono AS categoria_icono,
                   s.slug AS subcategoria_slug, s.nombre AS subcategoria_nombre
            FROM productos p
            JOIN subcategorias s ON s.id = p.subcategoria_id
            JOIN categorias c ON c.id = s.categoria_id';
    if ($top > 0) {
        $sql .= ' JOIN (
                      SELECT pi.producto_id,
                             SUM(CASE WHEN pe.creado_en >= (NOW() - INTERVAL 90 DAY) THEN pi.cantidad ELSE 0 END) AS unidades_recientes,
                             SUM(pi.cantidad) AS unidades_total
                      FROM pedido_items pi
                      JOIN pedidos pe ON pe.id = pi.pedido_id
                      WHERE pi.producto_id IS NOT NULL
                      GROUP BY pi.producto_id
                  ) v ON v.producto_id = p.id';
    }
    $sql .= ' WHERE p.disponible = 1 AND c.visible = 1';
    $params = [];

    if ($categoriaSlug !== '') {
        $sql .= ' AND c.slug = :categoria';
        $params['categoria'] = $categoriaSlug;
    }
    if ($subcategoriaSlug !== '') {
        $sql .= ' AND s.slug = :subcategoria';
        $params['subcategoria'] = $subcategoriaSlug;
    }
    if ($busqueda !== '') {
        $sql .= ' AND (p.nombre LIKE :q1 OR p.descripcion_corta LIKE :q2 OR p.descripcion LIKE :q3)';
        $comodin = '%' . str_replace(['%', '_'], ['\%', '\_'], $busqueda) . '%';
        $params['q1'] = $comodin;
        $params['q2'] = $comodin;
        $params['q3'] = $comodin;
    }

    if ($top > 0) {
        // $top ya es un entero acotado entre 1 y 12, no un valor crudo del usuario.
        $sql .= ' ORDER BY v.unidades_recientes DESC, v.unidades_total DESC, p.nombre LIMIT ' . $top;
    } elseif ($orden === 'asc') {
        $sql .= ' ORDER BY p.precio ASC, p.nombre';
    } elseif ($orden === 'desc') {
        $sql .= ' ORDER BY p.precio DESC, p.nombre';
    } else {
        $sql .= ' ORDER BY p.destacado DESC, p.nombre';
    }

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $filas = $stmt->fetchAll();

    $productos = array_map(function ($p) {
        return [
            'id' => (int) $p['id'],
            'slug' => $p['slug'],
            'nombre' => $p['nombre'],
            'nombrePublico' => $p['nombre_publico'],
            'descripcionCorta' => $p['descripcion_corta'],
            'descripcion' => $p['descripcion'],
            'imagen' => $p['imagen'],
            'incluye' => $p['incluye'],
            'precio' => (float) $p['precio'],
            'entregaDisponible' => (bool) $p['entrega_disponible'],
            'retiroDisponible' => (bool) $p['retiro_tienda_disponible'],
            'disponible' => (bool) $p['disponible'],
            'destacado' => (bool) $p['destacado'],
            'categoria' => [
                'slug' => $p['categoria_slug'],
                'nombre' => $p['categoria_nombre'],
                'icono' => $p['categoria_icono'],
            ],
            'subcategoria' => [
                'slug' => $p['subcategoria_slug'],
                'nombre' => $p['subcategoria_nombre'],
            ],
        ];
    }, $filas);

    echo json_encode(['productos' => $productos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo cargar el catálogo.']);
}

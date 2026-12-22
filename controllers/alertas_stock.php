<?php
// ============================================================================
// CONTROLADOR DE ALERTAS INTELIGENTES DE STOCK BAJO - PERFUMERÍA GARAGON
// Devuelve el resumen y listado de productos/variantes con stock bajo o agotado
// ============================================================================

error_reporting(E_ALL);
@ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$usuarioId = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 0));
if ($usuarioId <= 0) {
    http_response_code(401);
    echo json_encode([
        'estado'  => 'error',
        'mensaje' => 'Sesión no iniciada.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

$qStockBajo = "
    (
        SELECT
            p.id AS item_id,
            p.nombre AS nombre,
            COALESCE(NULLIF(p.sku, ''), 'S/N') AS sku,
            p.stock_actual AS stock_actual,
            GREATEST(COALESCE(p.stock_minimo, 5), 1) AS stock_minimo,
            0 AS es_variante
        FROM productos p
        WHERE p.activo = 1
          AND p.stock_actual <= GREATEST(COALESCE(p.stock_minimo, 5), 1)
    )
    UNION ALL
    (
        SELECT
            vp.id AS item_id,
            CONCAT(p.nombre, ' · ', vp.nombre_variante) AS nombre,
            COALESCE(NULLIF(vp.sku_variante, ''), NULLIF(p.sku, ''), 'S/N') AS sku,
            vp.stock_actual AS stock_actual,
            GREATEST(COALESCE(vp.stock_minimo, 5), 1) AS stock_minimo,
            1 AS es_variante
        FROM variantes_producto vp
        INNER JOIN productos p ON vp.producto_id = p.id
        WHERE vp.activo = 1
          AND p.activo = 1
          AND vp.stock_actual <= GREATEST(COALESCE(vp.stock_minimo, 5), 1)
    )
    ORDER BY stock_actual ASC, nombre ASC
";

$res = $conn->query($qStockBajo);

$items = [];
$claves = [];
$agotados = 0;
$bajos = 0;

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $stockActual = intval($row['stock_actual']);
        $stockMinimo = intval($row['stock_minimo']);
        $esVariante  = intval($row['es_variante']) === 1;
        $itemId      = intval($row['item_id']);

        if ($stockActual <= 0) {
            $agotados++;
        } else {
            $bajos++;
        }

        $clave = ($esVariante ? 'v:' : 'p:') . $itemId;
        $claves[] = $clave;

        if (count($items) < 15) {
            $items[] = [
                'clave'        => $clave,
                'id'           => $itemId,
                'nombre'       => (string) $row['nombre'],
                'sku'          => (string) $row['sku'],
                'stock_actual' => $stockActual,
                'stock_minimo' => $stockMinimo,
                'es_variante'  => $esVariante,
                'agotado'      => ($stockActual <= 0)
            ];
        }
    }
}

$total = count($claves);
$clavesOrdenadas = $claves;
sort($clavesOrdenadas);

$titulo = '';
$mensaje = '';
$primerItem = $items[0] ?? null;

if ($total === 1 && $primerItem !== null) {
    $nombreItem = $primerItem['nombre'];
    $stockItem  = intval($primerItem['stock_actual']);

    if ($stockItem <= 0) {
        $titulo  = $nombreItem . ' está agotado';
        $mensaje = 'Sin existencias (0 uds) · Toca para ver en Inicio';
    } else {
        $unidadTxt = ($stockItem === 1) ? '1 unidad' : ($stockItem . ' unidades');
        $titulo  = $nombreItem . ' con stock bajo';
        $mensaje = 'Quedan ' . $unidadTxt . ' disponibles · Toca para ver en Inicio';
    }
} elseif ($total > 1) {
    $titulo = 'Hay ' . $total . ' productos con stock bajo';
    if ($agotados > 0 && $bajos > 0) {
        $agTxt = ($agotados === 1) ? '1 agotado' : ($agotados . ' agotados');
        $bjTxt = ($bajos === 1) ? '1 bajo' : ($bajos . ' bajos');
        $mensaje = $agTxt . ' y ' . $bjTxt . ' · Toca para ver la tabla';
    } elseif ($agotados > 0) {
        $mensaje = ($agotados === 1 ? '1 producto agotado' : $agotados . ' productos agotados') . ' · Toca para ver la tabla';
    } else {
        $mensaje = 'Revisa los perfumes por agotarse · Toca para ver la tabla';
    }
}

echo json_encode([
    'estado'      => 'ok',
    'total'       => $total,
    'agotados'    => $agotados,
    'bajos'       => $bajos,
    'titulo'      => $titulo,
    'mensaje'     => $mensaje,
    'claves'      => $clavesOrdenadas,
    'primer_item' => $primerItem,
    'items'       => $items
], JSON_UNESCAPED_UNICODE);

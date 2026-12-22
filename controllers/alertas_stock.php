<?php
// ============================================================================
// CONTROLADOR DE ALERTAS INTELIGENTES (STOCK BAJO + PAGOS DE HOY)
// Perfumería Garagon - SIGOP
// ============================================================================

error_reporting(E_ALL);
@ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('America/Managua');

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

$rolId     = intval($_SESSION['rol_id'] ?? 2);
$rolNombre = strtolower(trim((string)($_SESSION['rol_usuario'] ?? '')));
$esAdmin   = ($rolId === 1 || $rolNombre === 'administrador' || $rolNombre === 'admin');

if (!$esAdmin) {
    http_response_code(403);
    echo json_encode([
        'estado'  => 'error',
        'mensaje' => 'Solo disponible para administradores.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

$hoy      = date('Y-m-d');
$diaHoy   = intval(date('j'));
$ultimoDiaMes = intval(date('t'));

// ============================================================================
// 1. PRODUCTOS Y VARIANTES CON STOCK BAJO O AGOTADO
// ============================================================================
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

// ============================================================================
// 2. CLIENTES CON PAGO PROGRAMADO PARA EL DÍA DE HOY
// ============================================================================
// Regla principal: fecha_proximo_pago = HOY.
// Respaldo: si fecha_proximo_pago es NULL y el cliente tiene día fijo que coincide con hoy.
$condDiaFijo = "(v.fecha_proximo_pago IS NULL AND (
    (c.tipo_dia_pago = '15' AND $diaHoy = 15)
    OR (c.tipo_dia_pago = '30' AND ($diaHoy = 30 OR ($ultimoDiaMes < 30 AND $diaHoy = $ultimoDiaMes)))
    OR (c.tipo_dia_pago = 'PERSONALIZADO' AND c.dia_pago IS NOT NULL AND (c.dia_pago = $diaHoy OR (c.dia_pago > $ultimoDiaMes AND $diaHoy = $ultimoDiaMes)))
))";

$qPagosHoy = "
    SELECT
        v.id AS venta_id,
        v.cliente_id,
        v.numero_factura,
        v.saldo_pendiente,
        v.fecha_proximo_pago,
        COALESCE(NULLIF(TRIM(c.nombre), ''), NULLIF(TRIM(v.cliente_nombre), ''), 'Cliente') AS cliente_nombre,
        COALESCE(c.telefono, '') AS cliente_telefono
    FROM ventas v
    LEFT JOIN clientes c ON v.cliente_id = c.id
    WHERE v.tipo_venta = 'CREDITO'
      AND v.status NOT IN ('ANULADO', 'CANCELADO')
      AND v.saldo_pendiente > 0
      AND (v.fecha_proximo_pago = '$hoy' OR $condDiaFijo)
    ORDER BY v.saldo_pendiente DESC, cliente_nombre ASC
";

$resPagos = $conn->query($qPagosHoy);
$clientesMap = [];
$montoTotalPagosHoy = 0.0;

if ($resPagos) {
    while ($p = $resPagos->fetch_assoc()) {
        $cid = intval($p['cliente_id'] ?? 0);
        $nombreCli = trim((string) $p['cliente_nombre']);
        $claveCli = ($cid > 0)
            ? ('c:' . $cid)
            : ('n:' . mb_strtolower($nombreCli, 'UTF-8'));

        $saldo = round(floatval($p['saldo_pendiente']), 2);
        $montoTotalPagosHoy += $saldo;

        if (!isset($clientesMap[$claveCli])) {
            $clientesMap[$claveCli] = [
                'clave'       => $claveCli,
                'cliente_id'  => $cid,
                'nombre'      => $nombreCli,
                'telefono'    => (string) ($p['cliente_telefono'] ?? ''),
                'saldo_total' => $saldo,
                'facturas'    => 1
            ];
        } else {
            $clientesMap[$claveCli]['saldo_total'] = round($clientesMap[$claveCli]['saldo_total'] + $saldo, 2);
            $clientesMap[$claveCli]['facturas']++;
        }
    }
}

$clientesPagosHoy = array_values($clientesMap);
$totalPagosHoy = count($clientesPagosHoy);
$clavesPagosHoy = array_map(function ($c) {
    return $c['clave'];
}, $clientesPagosHoy);
sort($clavesPagosHoy);

$primerClientePago = $clientesPagosHoy[0] ?? null;
$tituloPagosHoy = '';
$mensajePagosHoy = '';

if ($totalPagosHoy === 1 && $primerClientePago !== null) {
    $tituloPagosHoy  = 'A ' . $primerClientePago['nombre'] . ' le toca pago hoy';
    $mensajePagosHoy = 'Saldo pendiente: C$ ' . number_format($primerClientePago['saldo_total'], 2) . ' · Toca para ir a Créditos';
} elseif ($totalPagosHoy > 1) {
    $tituloPagosHoy  = 'Hay ' . $totalPagosHoy . ' clientes con pago el día de hoy';
    $mensajePagosHoy = 'Saldo por cobrar hoy: C$ ' . number_format($montoTotalPagosHoy, 2) . ' · Toca para ir a Créditos';
}

echo json_encode([
    'estado'      => 'ok',
    'fecha_hoy'   => $hoy,
    'total'       => $total,
    'agotados'    => $agotados,
    'bajos'       => $bajos,
    'titulo'      => $titulo,
    'mensaje'     => $mensaje,
    'claves'      => $clavesOrdenadas,
    'primer_item' => $primerItem,
    'items'       => $items,
    'pagos_hoy'   => [
        'total'          => $totalPagosHoy,
        'monto_total'    => round($montoTotalPagosHoy, 2),
        'titulo'         => $tituloPagosHoy,
        'mensaje'        => $mensajePagosHoy,
        'claves'         => $clavesPagosHoy,
        'primer_cliente' => $primerClientePago,
        'clientes'       => array_slice($clientesPagosHoy, 0, 15)
    ]
], JSON_UNESCAPED_UNICODE);

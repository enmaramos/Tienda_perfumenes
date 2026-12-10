<?php
/**
 * Regla de Precios al Por Mayor (Docena) en Punto de Venta:
 * - 3 o más perfumes pagados en el ticket actual (sin contar regalías) activan Precio Por Mayor automáticamente.
 * - Para clientes registrados (cliente_id > 1), los perfumes comprados en cualquier venta calificadora
 *   (>= 3 unidades pagadas) conservan Precio Por Mayor durante 2 meses exactos aunque vuelvan a llevar 1 unidad
 *   de esos mismos perfumes.
 * - Transcurridos 2 meses desde su última compra de 3+ perfumes, vuelve a Precio Unidad hasta comprar 3+ otra vez.
 */

if (!defined('MIN_UNIDADES_MAYORISTA')) {
    define('MIN_UNIDADES_MAYORISTA', 3);
}
if (!defined('MESES_VIGENCIA_MAYORISTA')) {
    define('MESES_VIGENCIA_MAYORISTA', 2);
}

if (!function_exists('obtenerHistorialMayoristaClientesPOS')) {
    function obtenerHistorialMayoristaClientesPOS($conn, $clienteId = null) {
        date_default_timezone_set('America/Managua');
        $minUds      = MIN_UNIDADES_MAYORISTA;
        $mesesVig    = MESES_VIGENCIA_MAYORISTA;
        $limiteFecha = date('Y-m-d H:i:s', strtotime("-{$mesesVig} months"));

        $resultado    = [];
        $filtroCli    = '';
        $clienteIdInt = ($clienteId !== null && intval($clienteId) > 1) ? intval($clienteId) : 0;
        if ($clienteIdInt > 0) {
            $filtroCli = " AND v.cliente_id = {$clienteIdInt} ";
        }

        // 1) Artículos pertenecientes a compras calificadoras (>= 3 uds pagadas) vigentes en los últimos 2 meses
        $sqlVig = "
            SELECT
                v.cliente_id,
                dv.producto_id,
                dv.variante_id,
                p.nombre AS prod_nombre,
                vp.nombre_variante,
                COALESCE(NULLIF(vp.precio_mayorista, 0), NULLIF(p.precio_mayorista, 0), 0) AS precio_mayorista,
                MAX(v.fecha) AS ultima_fecha_compra,
                COUNT(DISTINCT v.id) AS compras_calificadoras
            FROM ventas v
            INNER JOIN (
                SELECT dv_s.venta_id
                FROM detalle_ventas dv_s
                WHERE COALESCE(dv_s.tipo_precio, 'DETALLE') <> 'REGALIA'
                GROUP BY dv_s.venta_id
                HAVING SUM(dv_s.cantidad) >= {$minUds}
            ) vm ON vm.venta_id = v.id
            INNER JOIN detalle_ventas dv
                ON dv.venta_id = v.id
               AND COALESCE(dv.tipo_precio, 'DETALLE') <> 'REGALIA'
            LEFT JOIN productos p ON dv.producto_id = p.id
            LEFT JOIN variantes_producto vp ON dv.variante_id = vp.id
            WHERE v.cliente_id > 1
              AND v.status NOT IN ('ANULADO', 'CANCELADO')
              AND v.fecha >= ?
              {$filtroCli}
            GROUP BY v.cliente_id, dv.producto_id, dv.variante_id, p.nombre, vp.nombre_variante, p.precio_mayorista, vp.precio_mayorista
            ORDER BY ultima_fecha_compra DESC
        ";

        $stVig = @$conn->prepare($sqlVig);
        if ($stVig) {
            $stVig->bind_param("s", $limiteFecha);
            $stVig->execute();
            $resVig = $stVig->get_result();
            while ($row = $resVig->fetch_assoc()) {
                $cid   = intval($row['cliente_id']);
                $pid   = intval($row['producto_id']);
                $vid   = !empty($row['variante_id']) ? intval($row['variante_id']) : 0;
                $clave = ($vid > 0) ? ("var_" . $vid) : ("prod_" . $pid);
                $ultF  = (string)$row['ultima_fecha_compra'];
                $tsUlt = strtotime($ultF);
                $tsVen = strtotime("+{$mesesVig} months", $tsUlt);

                if (!isset($resultado[$cid])) {
                    $resultado[$cid] = [
                        'vigente'            => true,
                        'ultima_compra_fmt'  => date('d/m/Y', $tsUlt),
                        'vence_max_ts'       => $tsVen,
                        'vence_max_fmt'      => date('d/m/Y', $tsVen),
                        'ultima_vencida_fmt' => null,
                        'articulos'          => []
                    ];
                } elseif ($tsVen > $resultado[$cid]['vence_max_ts']) {
                    $resultado[$cid]['vence_max_ts']      = $tsVen;
                    $resultado[$cid]['vence_max_fmt']     = date('d/m/Y', $tsVen);
                    $resultado[$cid]['ultima_compra_fmt'] = date('d/m/Y', $tsUlt);
                }

                $nomMostrar = ($vid > 0 && !empty($row['nombre_variante']))
                    ? (($row['prod_nombre'] ?: 'Perfume') . ' — ' . $row['nombre_variante'])
                    : ($row['prod_nombre'] ?: 'Perfume');

                $resultado[$cid]['articulos'][$clave] = [
                    'clave'             => $clave,
                    'producto_id'       => $pid,
                    'variante_id'       => $vid > 0 ? $vid : null,
                    'nombre'            => $nomMostrar,
                    'precio_mayorista'  => round(floatval($row['precio_mayorista'] ?? 0), 2),
                    'ultima_compra'     => $ultF,
                    'ultima_compra_fmt' => date('d/m/Y', $tsUlt),
                    'vence_fmt'         => date('d/m/Y', $tsVen)
                ];
            }
            $stVig->close();
        }

        // 2) Clientes con compras de 3+ perfumes que ya superaron el rango de 2 meses (vencidas)
        $sqlExp = "
            SELECT v.cliente_id, MAX(v.fecha) AS ultima_fecha_vencida
            FROM ventas v
            INNER JOIN (
                SELECT dv_s.venta_id
                FROM detalle_ventas dv_s
                WHERE COALESCE(dv_s.tipo_precio, 'DETALLE') <> 'REGALIA'
                GROUP BY dv_s.venta_id
                HAVING SUM(dv_s.cantidad) >= {$minUds}
            ) vm ON vm.venta_id = v.id
            WHERE v.cliente_id > 1
              AND v.status NOT IN ('ANULADO', 'CANCELADO')
              AND v.fecha < ?
              {$filtroCli}
            GROUP BY v.cliente_id
        ";
        $stExp = @$conn->prepare($sqlExp);
        if ($stExp) {
            $stExp->bind_param("s", $limiteFecha);
            $stExp->execute();
            $resExp = $stExp->get_result();
            while ($row = $resExp->fetch_assoc()) {
                $cid = intval($row['cliente_id']);
                if (!isset($resultado[$cid])) {
                    $tsVenc = strtotime((string)$row['ultima_fecha_vencida']);
                    $resultado[$cid] = [
                        'vigente'            => false,
                        'ultima_compra_fmt'  => null,
                        'vence_max_ts'       => 0,
                        'vence_max_fmt'      => null,
                        'ultima_vencida_fmt' => $tsVenc ? date('d/m/Y', $tsVenc) : null,
                        'articulos'          => []
                    ];
                }
            }
            $stExp->close();
        }

        return $resultado;
    }
}

<?php
/**
 * Controlador de Ganancias Reales, Regalías y Pérdidas/Mermas (Diario / Mensual / Anual)
 * - Fórmula contable clara:
 *   Ganancia Real Neta = Ventas Facturadas - Costo de lo Vendido - Regalías y Muestras - Mermas y Daños
 * - Soporta consulta JSON (AJAX) y exportación a Excel (CSV UTF-8)
 */

date_default_timezone_set('America/Managua');

if (!function_exists('obtenerExprCostoDetalleVenta')) {
    function obtenerExprCostoDetalleVenta($conn) {
        static $cacheExpr = null;
        if ($cacheExpr !== null) return $cacheExpr;

        $tieneCol = false;
        $chk = @$conn->query("SHOW COLUMNS FROM detalle_ventas LIKE 'costo_unitario'");
        if ($chk && $chk->num_rows > 0) {
            $tieneCol = true;
        }

        $cacheExpr = $tieneCol
            ? "COALESCE(NULLIF(dv.costo_unitario, 0), NULLIF(vp.precio_compra, 0), NULLIF(p.precio_compra, 0), 0)"
            : "COALESCE(NULLIF(vp.precio_compra, 0), NULLIF(p.precio_compra, 0), 0)";

        return $cacheExpr;
    }
}

if (!function_exists('extraerCostoUnitarioNotaMerma')) {
    /**
     * Extrae el costo unitario congelado guardado en notas de movimientos_productos (si existe),
     * o usa el precio_compra actual del producto como respaldo.
     */
    function extraerCostoUnitarioNotaMerma($notas, $precioCompraFallback = 0.0) {
        if (!empty($notas) && preg_match('/Costo\s+unit:\s*C\$\s*([0-9]+(?:\.[0-9]+)?)/i', (string)$notas, $m)) {
            return round(floatval($m[1]), 2);
        }
        return round(floatval($precioCompraFallback), 2);
    }
}

if (!function_exists('obtenerResumenMermasRango')) {
    /**
     * Calcula total de unidades, costo total y desglose por clave de tiempo (día o mes)
     * para mermas (DAÑO, CONSUMO_PROPIO, VENCIMIENTO) en un rango de fechas.
     */
    function obtenerResumenMermasRango($conn, $fechaIni, $fechaFin, $agruparPor = 'none') {
        $totalCosto = 0.0;
        $totalUds   = 0;
        $porGrupo   = [];
        $porTipo    = ['DAÑO' => 0, 'CONSUMO_PROPIO' => 0, 'VENCIMIENTO' => 0];
        $detalle    = [];

        $st = @$conn->prepare("
            SELECT mp.id, mp.tipo_movimiento, ABS(mp.cantidad_cambio) AS uds, mp.notas, mp.fecha,
                   COALESCE(p.nombre, 'Perfume') AS producto_nombre,
                   COALESCE(p.sku, 'S/N') AS producto_sku,
                   COALESCE(NULLIF(p.precio_compra, 0), 0) AS precio_compra_prod,
                   COALESCE(u.nombre, 'Sistema') AS usuario_nombre
            FROM movimientos_productos mp
            LEFT JOIN productos p ON mp.producto_id = p.id
            LEFT JOIN usuarios u ON mp.usuario_id = u.id
            WHERE (mp.tipo_movimiento IN ('DAÑO', 'CONSUMO_PROPIO', 'VENCIMIENTO') OR mp.tipo_movimiento LIKE 'DA%O' OR mp.notas LIKE 'Merma (%')
              AND DATE(mp.fecha) BETWEEN ? AND ?
            ORDER BY mp.fecha DESC, mp.id DESC
        ");
        if (!$st) {
            return ['costo' => 0.0, 'unidades' => 0, 'por_grupo' => [], 'por_tipo' => $porTipo, 'detalle' => []];
        }
        $st->bind_param("ss", $fechaIni, $fechaFin);
        $st->execute();
        $res = $st->get_result();

        while ($row = $res->fetch_assoc()) {
            $uds = intval($row['uds'] ?? 0);
            if ($uds <= 0) continue;
            $notas = (string)($row['notas'] ?? '');
            $cUnit = extraerCostoUnitarioNotaMerma($notas, floatval($row['precio_compra_prod'] ?? 0));
            $cTot  = round($cUnit * $uds, 2);

            $totalUds   += $uds;
            $totalCosto += $cTot;

            $tpRaw = strtoupper(trim((string)($row['tipo_movimiento'] ?? '')));
            if ($tpRaw === 'CONSUMO_PROPIO' || stripos($notas, 'Probador') !== false) {
                $tpClave = 'CONSUMO_PROPIO';
                $tpLabel = 'Probador / Uso';
            } elseif ($tpRaw === 'VENCIMIENTO' || stripos($notas, 'Vencimiento') !== false) {
                $tpClave = 'VENCIMIENTO';
                $tpLabel = 'Vencimiento';
            } else {
                $tpClave = 'DAÑO';
                $tpLabel = 'Daño / Quiebre';
            }
            if (isset($porTipo[$tpClave])) $porTipo[$tpClave] += $uds;

            if ($agruparPor === 'dia') {
                $k = substr((string)$row['fecha'], 0, 10);
                $porGrupo[$k] = round(($porGrupo[$k] ?? 0.0) + $cTot, 2);
            } elseif ($agruparPor === 'mes') {
                $k = intval(date('n', strtotime((string)$row['fecha'])));
                $porGrupo[$k] = round(($porGrupo[$k] ?? 0.0) + $cTot, 2);
            } else {
                $motivoLimpio = $notas;
                if (preg_match('/^Merma\s*\([^)]*\):\s*([^|]+)/u', $notas, $mM)) {
                    $motivoLimpio = trim($mM[1]);
                }
                $nombreItem = $row['producto_nombre'];
                $partesNota = array_map('trim', explode('|', $notas));
                if (count($partesNota) >= 2 && stripos($partesNota[1], 'Costo unit:') === false && stripos($partesNota[1], 'Pérdida:') === false) {
                    $nombreItem = $partesNota[1];
                }
                $detalle[] = [
                    'id'             => intval($row['id']),
                    'nombre'         => $nombreItem,
                    'sku'            => $row['producto_sku'],
                    'tipo_clave'     => $tpClave,
                    'tipo_label'     => $tpLabel,
                    'unidades'       => $uds,
                    'costo_unitario' => $cUnit,
                    'costo_total'    => $cTot,
                    'motivo'         => $motivoLimpio !== '' ? $motivoLimpio : 'Sin detalle',
                    'usuario'        => $row['usuario_nombre'],
                    'fecha'          => !empty($row['fecha']) ? date('d/m/Y h:i A', strtotime($row['fecha'])) : ''
                ];
            }
        }
        $st->close();

        return [
            'costo'     => round($totalCosto, 2),
            'unidades'  => $totalUds,
            'por_grupo' => $porGrupo,
            'por_tipo'  => $porTipo,
            'detalle'   => $detalle
        ];
    }
}

if (!function_exists('calcularReporteGanancias')) {
    function calcularReporteGanancias($conn, $periodo = 'mensual', $fecha = '', $mes = '', $anio = '') {
        $periodo = strtolower(trim($periodo));
        if (!in_array($periodo, ['diario', 'mensual', 'anual'], true)) {
            $periodo = 'mensual';
        }

        $hoy = date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $fecha = $hoy;
        }
        if (!preg_match('/^\d{4}-\d{2}$/', $mes)) {
            $mes = date('Y-m');
        }
        if (!preg_match('/^\d{4}$/', (string)$anio)) {
            $anio = date('Y');
        }
        $anioInt = intval($anio);

        $mesesCortos = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];
        $mesesLargos = [1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'];

        if ($periodo === 'diario') {
            $fechaInicio = $fecha;
            $fechaFin    = $fecha;
            $etiquetaPeriodo = date('d/m/Y', strtotime($fecha));
            $subtituloGrafica = "Últimos 7 días hasta el " . date('d/m/Y', strtotime($fecha));
        } elseif ($periodo === 'mensual') {
            [$yM, $mM] = explode('-', $mes);
            $yM = intval($yM);
            $mM = intval($mM);
            $fechaInicio = sprintf('%04d-%02d-01', $yM, $mM);
            $fechaFin    = date('Y-m-t', strtotime($fechaInicio));
            $etiquetaPeriodo = ($mesesLargos[$mM] ?? $mes) . " $yM";
            $subtituloGrafica = "Evolución mensual de $yM (resaltando " . ($mesesCortos[$mM] ?? '') . ")";
            $anioInt = $yM;
        } else {
            $fechaInicio = sprintf('%04d-01-01', $anioInt);
            $fechaFin    = sprintf('%04d-12-31', $anioInt);
            $etiquetaPeriodo = "Año $anioInt";
            $subtituloGrafica = "Comparativa mes a mes del año $anioInt";
        }

        $exprCosto = obtenerExprCostoDetalleVenta($conn);

        // 1) Ingresos netos y cantidad de tickets del período
        $stmtV = $conn->prepare("
            SELECT COALESCE(SUM(total), 0) AS ingresos,
                   COALESCE(SUM(descuento), 0) AS descuentos,
                   COUNT(id) AS tickets
            FROM ventas
            WHERE status = 'COMPLETADO'
              AND DATE(fecha) BETWEEN ? AND ?
        ");
        $stmtV->bind_param("ss", $fechaInicio, $fechaFin);
        $stmtV->execute();
        $resV = $stmtV->get_result()->fetch_assoc();
        $stmtV->close();

        $ingresos   = round(floatval($resV['ingresos'] ?? 0), 2);
        $descuentos = round(floatval($resV['descuentos'] ?? 0), 2);
        $tickets    = intval($resV['tickets'] ?? 0);

        // 2) Costo real de mercadería VENDIDA (excluye REGALIA porque se mide por separado abajo sin doble conteo)
        $stmtC = $conn->prepare("
            SELECT COALESCE(SUM(dv.cantidad * ($exprCosto)), 0) AS costo_vendido,
                   COALESCE(SUM(dv.cantidad), 0) AS unidades_vendidas,
                   COUNT(DISTINCT CASE WHEN ($exprCosto) <= 0 THEN CONCAT(dv.producto_id, '-', COALESCE(dv.variante_id, 0)) END) AS items_sin_costo
            FROM detalle_ventas dv
            INNER JOIN ventas v ON dv.venta_id = v.id
            INNER JOIN productos p ON dv.producto_id = p.id
            LEFT JOIN variantes_producto vp ON dv.variante_id = vp.id
            WHERE v.status = 'COMPLETADO'
              AND dv.tipo_precio <> 'REGALIA'
              AND DATE(v.fecha) BETWEEN ? AND ?
        ");
        $stmtC->bind_param("ss", $fechaInicio, $fechaFin);
        $stmtC->execute();
        $resC = $stmtC->get_result()->fetch_assoc();
        $stmtC->close();

        $costoVendido    = round(floatval($resC['costo_vendido'] ?? 0), 2);
        $unidadesTotales = intval($resC['unidades_vendidas'] ?? 0);
        $itemsSinCosto   = intval($resC['items_sin_costo'] ?? 0);

        // 3) Regalías y Muestras (PROMOCION + CORTESIA_VENTA + SIN_VENTA) al costo real
        //    Excluye regalías marcadas como Costo Repuesto (costo_repuesto = 1) porque no representan pérdida para la tienda
        $costoRegalias    = 0.0;
        $regaliasUnidades = 0;
        $regaliasEnVenta  = 0;
        $regaliasSinVenta = 0;
        $exprCostoReg = "COALESCE(NULLIF(r.costo_total, 0), r.cantidad * COALESCE(NULLIF(vp.precio_compra, 0), NULLIF(p.precio_compra, 0), 0))";

        $filtroNoRepuestoReg = "";
        $chkColRepGan = @$conn->query("SHOW COLUMNS FROM regalias LIKE 'costo_repuesto'");
        if ($chkColRepGan && $chkColRepGan->num_rows > 0) {
            $filtroNoRepuestoReg = " AND COALESCE(r.costo_repuesto, 0) = 0 ";
        }

        $stmtReg = @$conn->prepare("
            SELECT COALESCE(SUM($exprCostoReg), 0) AS costo_reg,
                   COALESCE(SUM(r.cantidad), 0) AS uds_reg,
                   COALESCE(SUM(CASE WHEN r.origen IN ('PROMOCION', 'CORTESIA_VENTA') THEN r.cantidad ELSE 0 END), 0) AS uds_en_venta,
                   COALESCE(SUM(CASE WHEN r.origen = 'SIN_VENTA' THEN r.cantidad ELSE 0 END), 0) AS uds_sin_venta
            FROM regalias r
            LEFT JOIN productos p ON r.producto_id = p.id
            LEFT JOIN variantes_producto vp ON r.variante_id = vp.id
            WHERE r.status = 'ACTIVO'
              {$filtroNoRepuestoReg}
              AND DATE(r.fecha) BETWEEN ? AND ?
        ");
        if ($stmtReg) {
            $stmtReg->bind_param("ss", $fechaInicio, $fechaFin);
            $stmtReg->execute();
            $resReg = $stmtReg->get_result()->fetch_assoc();
            $stmtReg->close();
            $costoRegalias    = round(floatval($resReg['costo_reg'] ?? 0), 2);
            $regaliasUnidades = intval($resReg['uds_reg'] ?? 0);
            $regaliasEnVenta  = intval($resReg['uds_en_venta'] ?? 0);
            $regaliasSinVenta = intval($resReg['uds_sin_venta'] ?? 0);
        }

        // 4) Mermas y Pérdidas de Inventario (DAÑO, CONSUMO_PROPIO, VENCIMIENTO) al costo real
        $mermasPeriodo  = obtenerResumenMermasRango($conn, $fechaInicio, $fechaFin, 'none');
        $costoMermas    = $mermasPeriodo['costo'];
        $mermasUnidades = $mermasPeriodo['unidades'];
        $mermasPorTipo  = $mermasPeriodo['por_tipo'];
        $detalleMermas  = $mermasPeriodo['detalle'];

        // 5) Compras recibidas en el período (referencia informativa)
        $stmtComp = $conn->prepare("
            SELECT COALESCE(SUM(total), 0) AS total_compras
            FROM compras
            WHERE status = 'RECIBIDO'
              AND DATE(fecha) BETWEEN ? AND ?
        ");
        $stmtComp->bind_param("ss", $fechaInicio, $fechaFin);
        $stmtComp->execute();
        $resComp = $stmtComp->get_result()->fetch_assoc();
        $stmtComp->close();
        $inversionCompras = round(floatval($resComp['total_compras'] ?? 0), 2);

        $totalPerdidasYRegalias = round($costoRegalias + $costoMermas, 2);
        $gananciaNeta = round($ingresos - $costoVendido - $costoRegalias - $costoMermas, 2);
        $margenPct    = ($ingresos > 0) ? round(($gananciaNeta / $ingresos) * 100, 1) : 0.0;

        // 6) Serie para la gráfica comparativa (Ventas vs Ganancia Real Neta)
        $serie = [];
        $maxBarra = 1.0;

        if ($periodo === 'diario') {
            $diasEsp = ['Sun' => 'Dom', 'Mon' => 'Lun', 'Tue' => 'Mar', 'Wed' => 'Mié', 'Thu' => 'Jue', 'Fri' => 'Vie', 'Sat' => 'Sáb'];
            $fIni7 = date('Y-m-d', strtotime($fecha . ' -6 days'));
            $fFin7 = $fecha;

            $mapaIng = [];
            $mapaCos = [];
            $mapaReg = [];

            $st7v = $conn->prepare("SELECT DATE(fecha) AS d, COALESCE(SUM(total), 0) AS ing FROM ventas WHERE status = 'COMPLETADO' AND DATE(fecha) BETWEEN ? AND ? GROUP BY DATE(fecha)");
            $st7v->bind_param("ss", $fIni7, $fFin7);
            $st7v->execute();
            $r7v = $st7v->get_result();
            while ($row = $r7v->fetch_assoc()) $mapaIng[$row['d']] = floatval($row['ing']);
            $st7v->close();

            $st7c = $conn->prepare("
                SELECT DATE(v.fecha) AS d, COALESCE(SUM(dv.cantidad * ($exprCosto)), 0) AS cos
                FROM detalle_ventas dv
                INNER JOIN ventas v ON dv.venta_id = v.id
                INNER JOIN productos p ON dv.producto_id = p.id
                LEFT JOIN variantes_producto vp ON dv.variante_id = vp.id
                WHERE v.status = 'COMPLETADO' AND dv.tipo_precio <> 'REGALIA' AND DATE(v.fecha) BETWEEN ? AND ?
                GROUP BY DATE(v.fecha)
            ");
            $st7c->bind_param("ss", $fIni7, $fFin7);
            $st7c->execute();
            $r7c = $st7c->get_result();
            while ($row = $r7c->fetch_assoc()) $mapaCos[$row['d']] = floatval($row['cos']);
            $st7c->close();

            $st7r = @$conn->prepare("
                SELECT DATE(r.fecha) AS d, COALESCE(SUM($exprCostoReg), 0) AS creg
                FROM regalias r
                LEFT JOIN productos p ON r.producto_id = p.id
                LEFT JOIN variantes_producto vp ON r.variante_id = vp.id
                WHERE r.status = 'ACTIVO' {$filtroNoRepuestoReg} AND DATE(r.fecha) BETWEEN ? AND ?
                GROUP BY DATE(r.fecha)
            ");
            if ($st7r) {
                $st7r->bind_param("ss", $fIni7, $fFin7);
                $st7r->execute();
                $r7r = $st7r->get_result();
                while ($row = $r7r->fetch_assoc()) $mapaReg[$row['d']] = floatval($row['creg']);
                $st7r->close();
            }

            $mer7 = obtenerResumenMermasRango($conn, $fIni7, $fFin7, 'dia')['por_grupo'];

            for ($i = 6; $i >= 0; $i--) {
                $dCur = date('Y-m-d', strtotime($fecha . " -$i days"));
                $ingD = round($mapaIng[$dCur] ?? 0, 2);
                $cosD = round($mapaCos[$dCur] ?? 0, 2);
                $regD = round($mapaReg[$dCur] ?? 0, 2);
                $merD = round($mer7[$dCur] ?? 0, 2);
                $ganD = round($ingD - $cosD - $regD - $merD, 2);
                $lbl  = ($diasEsp[date('D', strtotime($dCur))] ?? '') . ' ' . date('d', strtotime($dCur));
                if ($ingD > $maxBarra) $maxBarra = $ingD;
                if ($ganD > $maxBarra) $maxBarra = $ganD;
                $serie[] = [
                    'etiqueta'   => $lbl,
                    'clave'      => $dCur,
                    'ventas'     => $ingD,
                    'costo'      => $cosD,
                    'perdidas'   => round($regD + $merD, 2),
                    'ganancia'   => $ganD,
                    'destacado'  => ($dCur === $fecha)
                ];
            }
        } else {
            $mesDestacado = ($periodo === 'mensual') ? intval(explode('-', $mes)[1]) : intval(date('n'));
            $fIniY = sprintf('%04d-01-01', $anioInt);
            $fFinY = sprintf('%04d-12-31', $anioInt);

            $mapaIngM = [];
            $mapaCosM = [];
            $mapaRegM = [];

            $stYv = $conn->prepare("SELECT MONTH(fecha) AS m, COALESCE(SUM(total), 0) AS ing FROM ventas WHERE status = 'COMPLETADO' AND DATE(fecha) BETWEEN ? AND ? GROUP BY MONTH(fecha)");
            $stYv->bind_param("ss", $fIniY, $fFinY);
            $stYv->execute();
            $rYv = $stYv->get_result();
            while ($row = $rYv->fetch_assoc()) $mapaIngM[intval($row['m'])] = floatval($row['ing']);
            $stYv->close();

            $stYc = $conn->prepare("
                SELECT MONTH(v.fecha) AS m, COALESCE(SUM(dv.cantidad * ($exprCosto)), 0) AS cos
                FROM detalle_ventas dv
                INNER JOIN ventas v ON dv.venta_id = v.id
                INNER JOIN productos p ON dv.producto_id = p.id
                LEFT JOIN variantes_producto vp ON dv.variante_id = vp.id
                WHERE v.status = 'COMPLETADO' AND dv.tipo_precio <> 'REGALIA' AND DATE(v.fecha) BETWEEN ? AND ?
                GROUP BY MONTH(v.fecha)
            ");
            $stYc->bind_param("ss", $fIniY, $fFinY);
            $stYc->execute();
            $rYc = $stYc->get_result();
            while ($row = $rYc->fetch_assoc()) $mapaCosM[intval($row['m'])] = floatval($row['cos']);
            $stYc->close();

            $stYr = @$conn->prepare("
                SELECT MONTH(r.fecha) AS m, COALESCE(SUM($exprCostoReg), 0) AS creg
                FROM regalias r
                LEFT JOIN productos p ON r.producto_id = p.id
                LEFT JOIN variantes_producto vp ON r.variante_id = vp.id
                WHERE r.status = 'ACTIVO' {$filtroNoRepuestoReg} AND DATE(r.fecha) BETWEEN ? AND ?
                GROUP BY MONTH(r.fecha)
            ");
            if ($stYr) {
                $stYr->bind_param("ss", $fIniY, $fFinY);
                $stYr->execute();
                $rYr = $stYr->get_result();
                while ($row = $rYr->fetch_assoc()) $mapaRegM[intval($row['m'])] = floatval($row['creg']);
                $stYr->close();
            }

            $merY = obtenerResumenMermasRango($conn, $fIniY, $fFinY, 'mes')['por_grupo'];

            for ($m = 1; $m <= 12; $m++) {
                $ingM = round($mapaIngM[$m] ?? 0, 2);
                $cosM = round($mapaCosM[$m] ?? 0, 2);
                $regM = round($mapaRegM[$m] ?? 0, 2);
                $merM = round($merY[$m] ?? 0, 2);
                $ganM = round($ingM - $cosM - $regM - $merM, 2);
                if ($ingM > $maxBarra) $maxBarra = $ingM;
                if ($ganM > $maxBarra) $maxBarra = $ganM;
                $serie[] = [
                    'etiqueta'  => $mesesCortos[$m],
                    'clave'     => sprintf('%04d-%02d', $anioInt, $m),
                    'ventas'    => $ingM,
                    'costo'     => $cosM,
                    'perdidas'  => round($regM + $merM, 2),
                    'ganancia'  => $ganM,
                    'destacado' => ($periodo === 'mensual' ? ($m === $mesDestacado) : ($anioInt === intval(date('Y')) && $m === intval(date('n'))))
                ];
            }
        }

        // 7) Desglose de ganancia por perfume vendido en el período (solo artículos pagados)
        $stmtDet = $conn->prepare("
            SELECT
                CASE
                    WHEN dv.variante_id IS NOT NULL AND vp.id IS NOT NULL THEN CONCAT(p.nombre, ' · ', vp.nombre_variante)
                    ELSE p.nombre
                END AS nombre_item,
                COALESCE(NULLIF(vp.sku_variante, ''), p.sku, 'S/N') AS sku_item,
                SUM(dv.cantidad) AS unidades,
                SUM(dv.precio_venta_final * dv.cantidad) AS ventas_item,
                SUM(dv.cantidad * ($exprCosto)) AS costo_item,
                SUM(CASE WHEN ($exprCosto) <= 0 THEN 1 ELSE 0 END) AS filas_sin_costo
            FROM detalle_ventas dv
            INNER JOIN ventas v ON dv.venta_id = v.id
            INNER JOIN productos p ON dv.producto_id = p.id
            LEFT JOIN variantes_producto vp ON dv.variante_id = vp.id
            WHERE v.status = 'COMPLETADO'
              AND dv.tipo_precio <> 'REGALIA'
              AND DATE(v.fecha) BETWEEN ? AND ?
            GROUP BY dv.producto_id, dv.variante_id
            ORDER BY (SUM(dv.precio_venta_final * dv.cantidad) - SUM(dv.cantidad * ($exprCosto))) DESC, SUM(dv.cantidad) DESC
            LIMIT 12
        ");
        $stmtDet->bind_param("ss", $fechaInicio, $fechaFin);
        $stmtDet->execute();
        $resDet = $stmtDet->get_result();

        $detalleProductos = [];
        while ($r = $resDet->fetch_assoc()) {
            $vIt = round(floatval($r['ventas_item'] ?? 0), 2);
            $cIt = round(floatval($r['costo_item'] ?? 0), 2);
            $gIt = round($vIt - $cIt, 2);
            $mIt = ($vIt > 0) ? round(($gIt / $vIt) * 100, 1) : 0.0;
            $detalleProductos[] = [
                'nombre'    => $r['nombre_item'],
                'sku'       => $r['sku_item'],
                'unidades'  => intval($r['unidades'] ?? 0),
                'ventas'    => $vIt,
                'costo'     => $cIt,
                'ganancia'  => $gIt,
                'margen'    => $mIt,
                'sin_costo' => intval($r['filas_sin_costo'] ?? 0) > 0
            ];
        }
        $stmtDet->close();

        // Años disponibles
        $aniosDisponibles = [intval(date('Y'))];
        $rAnios = @$conn->query("SELECT DISTINCT YEAR(fecha) AS y FROM ventas WHERE status = 'COMPLETADO' ORDER BY y DESC");
        if ($rAnios) {
            while ($ra = $rAnios->fetch_assoc()) {
                $yVal = intval($ra['y']);
                if ($yVal > 2000 && !in_array($yVal, $aniosDisponibles, true)) {
                    $aniosDisponibles[] = $yVal;
                }
            }
        }
        rsort($aniosDisponibles);

        return [
            'periodo'                  => $periodo,
            'etiqueta_periodo'         => $etiquetaPeriodo,
            'subtitulo_grafica'        => $subtituloGrafica,
            'fecha_inicio'             => $fechaInicio,
            'fecha_fin'                => $fechaFin,
            'fecha'                    => $fecha,
            'mes'                      => $mes,
            'anio'                     => $anioInt,
            'ingresos'                 => $ingresos,
            'descuentos'               => $descuentos,
            'costo_mercaderia'         => $costoVendido,
            'costo_regalias'           => $costoRegalias,
            'regalias_unidades'        => $regaliasUnidades,
            'regalias_en_venta'        => $regaliasEnVenta,
            'regalias_sin_venta'       => $regaliasSinVenta,
            'costo_mermas'             => $costoMermas,
            'mermas_unidades'          => $mermasUnidades,
            'mermas_por_tipo'          => $mermasPorTipo,
            'detalle_mermas'           => $detalleMermas,
            'total_perdidas_regalias'  => $totalPerdidasYRegalias,
            'ganancia_neta'            => $gananciaNeta,
            'margen_pct'               => $margenPct,
            'tickets'                  => $tickets,
            'unidades_totales'         => $unidadesTotales,
            'items_sin_costo'          => $itemsSinCosto,
            'inversion_compras'        => $inversionCompras,
            'max_barra'                => $maxBarra,
            'serie'                    => $serie,
            'detalle_productos'        => $detalleProductos,
            'anios_disponibles'        => $aniosDisponibles
        ];
    }
}

// ============================================================================
// ENDPOINT HTTP (AJAX JSON O EXPORTACIÓN EXCEL CSV)
// ============================================================================
if (
    isset($_SERVER['SCRIPT_FILENAME'])
    && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)
) {
    error_reporting(E_ALL);
    @ini_set('display_errors', 0);
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once __DIR__ . '/../config/conexion.php';

    if (empty($_SESSION['id_usuario'])) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['status' => 'error', 'message' => 'Sesión expirada.']);
        exit;
    }

    $rolId  = intval($_SESSION['rol_id'] ?? 0);
    $rolTxt = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
    if ($rolId !== 1 && $rolTxt !== 'administrador') {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['status' => 'error', 'message' => 'Acceso exclusivo para administradores.']);
        exit;
    }

    $accion  = $_GET['accion'] ?? 'resumen';
    $periodo = $_GET['periodo'] ?? 'mensual';
    $fecha   = $_GET['fecha'] ?? date('Y-m-d');
    $mes     = $_GET['mes'] ?? date('Y-m');
    $anio    = $_GET['anio'] ?? date('Y');

    $datos = calcularReporteGanancias($conn, $periodo, $fecha, $mes, $anio);

    if ($accion === 'exportar') {
        if (ob_get_length()) ob_clean();
        $sufijoArchivo = ($datos['periodo'] === 'diario') ? $datos['fecha'] : (($datos['periodo'] === 'mensual') ? $datos['mes'] : $datos['anio']);
        $nombreArchivo = "ganancias_perdidas_{$datos['periodo']}_{$sufijoArchivo}.csv";

        header('Content-Type: text/csv; charset=UTF-8');
        header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        fputcsv($out, ['REPORTE DE GANANCIAS, REGALIAS Y PERDIDAS - PERFUMERIA GARAGON'], ';');
        fputcsv($out, ['Período', $datos['etiqueta_periodo'], 'Rango', $datos['fecha_inicio'] . ' a ' . $datos['fecha_fin']], ';');
        fputcsv($out, [], ';');
        fputcsv($out, ['CONCEPTO', 'MONTO (C$)', 'DETALLE'], ';');
        fputcsv($out, ['(+) Ventas Facturadas', number_format($datos['ingresos'], 2, '.', ''), $datos['tickets'] . ' facturas / ' . $datos['unidades_totales'] . ' uds'], ';');
        fputcsv($out, ['(-) Costo Real de lo Vendido', number_format($datos['costo_mercaderia'], 2, '.', ''), 'Solo productos pagados'], ';');
        fputcsv($out, ['(-) Regalías y Muestras (Costo)', number_format($datos['costo_regalias'], 2, '.', ''), $datos['regalias_unidades'] . ' uds (' . $datos['regalias_en_venta'] . ' en venta / ' . $datos['regalias_sin_venta'] . ' sin venta)'], ';');
        fputcsv($out, ['(-) Mermas y Daños (Costo)', number_format($datos['costo_mermas'], 2, '.', ''), $datos['mermas_unidades'] . ' uds (daños, probadores, vencimientos)'], ';');
        fputcsv($out, ['(=) Ganancia Real Neta', number_format($datos['ganancia_neta'], 2, '.', ''), 'Margen neto: ' . $datos['margen_pct'] . '%'], ';');
        fputcsv($out, ['(Ref) Inversión en Compras Recibidas', number_format($datos['inversion_compras'], 2, '.', ''), 'Compras ingresadas al inventario'], ';');
        fputcsv($out, [], ';');
        fputcsv($out, ['DESGLOSE POR PERFUME VENDIDO'], ';');
        fputcsv($out, ['SKU', 'Perfume / Variante', 'Unidades', 'Ventas (C$)', 'Costo Real (C$)', 'Ganancia (C$)', 'Margen (%)'], ';');

        foreach ($datos['detalle_productos'] as $it) {
            fputcsv($out, [
                $it['sku'],
                $it['nombre'],
                $it['unidades'],
                number_format($it['ventas'], 2, '.', ''),
                number_format($it['costo'], 2, '.', ''),
                number_format($it['ganancia'], 2, '.', ''),
                $it['margen'] . '%'
            ], ';');
        }

        if (!empty($datos['detalle_mermas'])) {
            fputcsv($out, [], ';');
            fputcsv($out, ['DETALLE DE MERMAS, DAÑOS Y PROBADORES'], ';');
            fputcsv($out, ['Fecha', 'SKU', 'Perfume / Variante', 'Tipo', 'Unidades', 'Costo Unit. (C$)', 'Pérdida Total (C$)', 'Motivo', 'Usuario'], ';');
            foreach ($datos['detalle_mermas'] as $m) {
                fputcsv($out, [
                    $m['fecha'],
                    $m['sku'],
                    $m['nombre'],
                    $m['tipo_label'],
                    $m['unidades'],
                    number_format($m['costo_unitario'], 2, '.', ''),
                    number_format($m['costo_total'], 2, '.', ''),
                    $m['motivo'],
                    $m['usuario']
                ], ';');
            }
        }

        fclose($out);
        exit;
    }

    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['status' => 'success', 'data' => $datos]);
    exit;
}

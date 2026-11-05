<?php
include 'includes/auth.php';
include 'includes/head.php';

$pagina_actual = 'dashboard';
include 'includes/menu.php';
include '../../config/conexion.php';

// Configuración de zona horaria y moneda global
date_default_timezone_set('America/Managua');
$moneda = '$';
$tasa_cambio = 36.65;
$hoy = date('Y-m-d');
$ayer = date('Y-m-d', strtotime('-1 day'));

// Helper para resolver URLs de imágenes de productos y variantes
function resolverUrlImagen($url) {
    if (empty($url)) return '';
    if (preg_match('/^https?:\/\//i', $url) || strpos($url, 'data:') === 0) return $url;
    $limpio = preg_replace('/^(\.\.\/)+/', '', trim($url));
    $limpio = ltrim($limpio, '/');
    if (strpos($limpio, 'Tienda_perfumenes/') === 0) {
        $limpio = substr($limpio, strlen('Tienda_perfumenes/'));
    }
    if (strpos($limpio, 'uploads/') !== 0 && strpos($limpio, 'assets/') !== 0) {
        $limpio = 'uploads/productos/' . $limpio;
    }
    $partes = explode('/', $limpio);
    $partesEncoded = array_map('rawurlencode', $partes);
    return '/Tienda_perfumenes/' . implode('/', $partesEncoded);
}

// Identificador del usuario actual
$id_usuario_actual = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));

// ============================================================================
// LÓGICA DE DATOS SEGÚN EL ROL
// ============================================================================

if ($es_admin) {
    // ------------------------------------------------------------------------
    // 1. VENTAS GLOBALES: DÍA, SEMANA Y MES (ADMIN)
    // ------------------------------------------------------------------------
    // A) Día actual vs Ayer
    $q_dia_hoy = "SELECT COALESCE(SUM(total), 0) AS total, COUNT(id) AS tickets FROM ventas WHERE DATE(fecha) = '$hoy' AND status = 'COMPLETADO'";
    $res_dia_hoy = $conn->query($q_dia_hoy);
    $d_dia_hoy = $res_dia_hoy ? $res_dia_hoy->fetch_assoc() : ['total' => 0, 'tickets' => 0];
    $admin_ventas_hoy = floatval($d_dia_hoy['total']);
    $admin_tickets_hoy = intval($d_dia_hoy['tickets']);

    $q_dia_ayer = "SELECT COALESCE(SUM(total), 0) AS total FROM ventas WHERE DATE(fecha) = '$ayer' AND status = 'COMPLETADO'";
    $res_dia_ayer = $conn->query($q_dia_ayer);
    $admin_ventas_ayer = $res_dia_ayer ? floatval($res_dia_ayer->fetch_assoc()['total']) : 0;
    $crecimiento_dia = ($admin_ventas_ayer > 0) ? (($admin_ventas_hoy - $admin_ventas_ayer) / $admin_ventas_ayer) * 100 : ($admin_ventas_hoy > 0 ? 100 : 0);

    // B) Semana actual vs Semana anterior
    $ini_sem_act = date('Y-m-d', strtotime('monday this week'));
    $fin_sem_act = date('Y-m-d', strtotime('sunday this week'));
    $ini_sem_ant = date('Y-m-d', strtotime('monday last week'));
    $fin_sem_ant = date('Y-m-d', strtotime('sunday last week'));

    $q_sem_act = "SELECT COALESCE(SUM(total), 0) AS total, COUNT(id) AS tickets FROM ventas WHERE DATE(fecha) BETWEEN '$ini_sem_act' AND '$fin_sem_act' AND status = 'COMPLETADO'";
    $res_sem_act = $conn->query($q_sem_act);
    $d_sem_act = $res_sem_act ? $res_sem_act->fetch_assoc() : ['total' => 0, 'tickets' => 0];
    $admin_ventas_semana = floatval($d_sem_act['total']);
    $admin_tickets_semana = intval($d_sem_act['tickets']);

    $q_sem_ant = "SELECT COALESCE(SUM(total), 0) AS total FROM ventas WHERE DATE(fecha) BETWEEN '$ini_sem_ant' AND '$fin_sem_ant' AND status = 'COMPLETADO'";
    $res_sem_ant = $conn->query($q_sem_ant);
    $admin_ventas_semana_ant = $res_sem_ant ? floatval($res_sem_ant->fetch_assoc()['total']) : 0;
    $crecimiento_semana = ($admin_ventas_semana_ant > 0) ? (($admin_ventas_semana - $admin_ventas_semana_ant) / $admin_ventas_semana_ant) * 100 : ($admin_ventas_semana > 0 ? 100 : 0);

    // C) Mes actual vs Mes anterior
    $ini_mes_act = date('Y-m-01');
    $fin_mes_act = date('Y-m-t');
    $ini_mes_ant = date('Y-m-01', strtotime('first day of last month'));
    $fin_mes_ant = date('Y-m-t', strtotime('last day of last month'));

    $q_mes_act = "SELECT COALESCE(SUM(total), 0) AS total, COUNT(id) AS tickets FROM ventas WHERE DATE(fecha) BETWEEN '$ini_mes_act' AND '$fin_mes_act' AND status = 'COMPLETADO'";
    $res_mes_act = $conn->query($q_mes_act);
    $d_mes_act = $res_mes_act ? $res_mes_act->fetch_assoc() : ['total' => 0, 'tickets' => 0];
    $admin_ventas_mes = floatval($d_mes_act['total']);
    $admin_tickets_mes = intval($d_mes_act['tickets']);

    $q_mes_ant = "SELECT COALESCE(SUM(total), 0) AS total FROM ventas WHERE DATE(fecha) BETWEEN '$ini_mes_ant' AND '$fin_mes_ant' AND status = 'COMPLETADO'";
    $res_mes_ant = $conn->query($q_mes_ant);
    $admin_ventas_mes_ant = $res_mes_ant ? floatval($res_mes_ant->fetch_assoc()['total']) : 0;
    $crecimiento_mes = ($admin_ventas_mes_ant > 0) ? (($admin_ventas_mes - $admin_ventas_mes_ant) / $admin_ventas_mes_ant) * 100 : ($admin_ventas_mes > 0 ? 100 : 0);

    // ------------------------------------------------------------------------
    // 2. CONTROL GENERAL DE CAJAS (ADMIN)
    // ------------------------------------------------------------------------
    // Cajas abiertas actualmente
    $q_cajas_abiertas = "SELECT c.*, u.nombre AS cajero_nombre, u.email AS cajero_email 
                         FROM cajas c 
                         INNER JOIN usuarios u ON c.usuario_id = u.id 
                         WHERE c.status = 'ABIERTA' 
                         ORDER BY c.id DESC";
    $res_cajas_abiertas = $conn->query($q_cajas_abiertas);
    $lista_cajas_abiertas = [];
    if ($res_cajas_abiertas) {
        while ($r = $res_cajas_abiertas->fetch_assoc()) $lista_cajas_abiertas[] = $r;
    }

    // Últimos cierres con descuadres / diferencias
    $q_cierres_descuadres = "SELECT c.*, u.nombre AS cajero_nombre 
                             FROM cajas c 
                             INNER JOIN usuarios u ON c.usuario_id = u.id 
                             WHERE c.status = 'CERRADA' AND c.diferencia != 0 
                             ORDER BY c.fecha_cierre DESC LIMIT 4";
    $res_cierres_descuadres = $conn->query($q_cierres_descuadres);
    $lista_cierres_descuadres = [];
    if ($res_cierres_descuadres) {
        while ($r = $res_cierres_descuadres->fetch_assoc()) $lista_cierres_descuadres[] = $r;
    }

    // ------------------------------------------------------------------------
    // 3. RENDIMIENTO POR VENDEDOR (MES ACTUAL)
    // ------------------------------------------------------------------------
    $q_rendimiento = "SELECT u.id, u.nombre, u.email, u.rol_id, r.nombre AS rol_nombre,
                             COALESCE(SUM(v.total), 0) AS total_vendido,
                             COUNT(v.id) AS tickets_vendidos,
                             COALESCE(AVG(v.total), 0) AS ticket_promedio
                      FROM usuarios u
                      LEFT JOIN roles r ON u.rol_id = r.id
                      LEFT JOIN ventas v ON u.id = v.usuario_id AND v.status = 'COMPLETADO' AND MONTH(v.fecha) = MONTH('$hoy') AND YEAR(v.fecha) = YEAR('$hoy')
                      WHERE u.activo = 1
                      GROUP BY u.id
                      ORDER BY total_vendido DESC";
    $res_rendimiento = $conn->query($q_rendimiento);
    $ranking_vendedores = [];
    $max_recaudo_vendedor = 1;
    if ($res_rendimiento) {
        while ($r = $res_rendimiento->fetch_assoc()) {
            $ranking_vendedores[] = $r;
            if (floatval($r['total_vendido']) > $max_recaudo_vendedor) {
                $max_recaudo_vendedor = floatval($r['total_vendido']);
            }
        }
    }

    // ------------------------------------------------------------------------
    // 4. TOP PRODUCTOS MÁS VENDIDOS (DEMANDA Y RENTABILIDAD)
    // ------------------------------------------------------------------------
    $q_top_prods = "SELECT p.id, p.nombre, p.sku, p.imagen_url, p.precio_venta, c.nombre AS categoria,
                           SUM(dv.cantidad) AS total_unidades,
                           SUM(dv.precio_venta_final * dv.cantidad) AS total_ingresos
                    FROM detalle_ventas dv
                    INNER JOIN ventas v ON dv.venta_id = v.id
                    INNER JOIN productos p ON dv.producto_id = p.id
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    WHERE v.status = 'COMPLETADO'
                    GROUP BY p.id
                    ORDER BY total_unidades DESC, total_ingresos DESC
                    LIMIT 5";
    $res_top_prods = $conn->query($q_top_prods);
    $top_productos = [];
    if ($res_top_prods) {
        while ($r = $res_top_prods->fetch_assoc()) $top_productos[] = $r;
    }

    // ------------------------------------------------------------------------
    // 5. INVENTARIO Y ALERTAS FINANCIERAS (ADMIN)
    // ------------------------------------------------------------------------
    // Valor total del inventario (productos base + variantes)
    $q_val_prod = "SELECT COALESCE(SUM(stock_actual * precio_venta), 0) AS valor_prods,
                          COUNT(id) AS total_prods,
                          SUM(CASE WHEN stock_actual = 0 THEN 1 ELSE 0 END) AS agotados_prods,
                          SUM(CASE WHEN stock_actual > 0 AND stock_actual <= 5 THEN 1 ELSE 0 END) AS bajos_prods
                   FROM productos WHERE activo = 1";
    $r_val_prod = $conn->query($q_val_prod)->fetch_assoc();

    $q_val_var = "SELECT COALESCE(SUM(stock_actual * precio_venta), 0) AS valor_vars,
                         COUNT(id) AS total_vars,
                         SUM(CASE WHEN stock_actual = 0 THEN 1 ELSE 0 END) AS agotados_vars,
                         SUM(CASE WHEN stock_actual > 0 AND stock_actual <= 5 THEN 1 ELSE 0 END) AS bajos_vars
                  FROM variantes_producto WHERE activo = 1";
    $r_val_var = $conn->query($q_val_var)->fetch_assoc();

    $valor_inventario_total = floatval($r_val_prod['valor_prods']) + floatval($r_val_var['valor_vars']);
    $total_articulos_agotados = intval($r_val_prod['agotados_prods']) + intval($r_val_var['agotados_vars']);
    $total_articulos_bajos = intval($r_val_prod['bajos_prods']) + intval($r_val_var['bajos_vars']);

    // Compras pendientes a proveedores
    $q_compras_pend = "SELECT c.*, p.nombre AS proveedor_nombre, p.telefono AS proveedor_tel 
                       FROM compras c 
                       LEFT JOIN proveedores p ON c.proveedor_id = p.id 
                       WHERE c.status = 'PENDIENTE' 
                       ORDER BY c.fecha DESC LIMIT 4";
    $res_compras_pend = $conn->query($q_compras_pend);
    $compras_pendientes = [];
    if ($res_compras_pend) {
        while ($r = $res_compras_pend->fetch_assoc()) $compras_pendientes[] = $r;
    }

    // ------------------------------------------------------------------------
    // 6. AUDITORÍA Y LOGS DEL SISTEMA (ACCIONES CRÍTICAS)
    // ------------------------------------------------------------------------
    $q_auditoria = "SELECT a.*, u.nombre AS usuario_nombre, u.email AS usuario_email 
                    FROM auditoria_cambios a 
                    LEFT JOIN usuarios u ON a.usuario_id = u.id 
                    ORDER BY a.fecha DESC, a.id DESC LIMIT 6";
    $res_auditoria = $conn->query($q_auditoria);
    $logs_auditoria = [];
    if ($res_auditoria) {
        while ($r = $res_auditoria->fetch_assoc()) $logs_auditoria[] = $r;
    }

    // ------------------------------------------------------------------------
    // 7. MOVIMIENTO SEMANAL DE VENTAS (LUNES A DOMINGO)
    // ------------------------------------------------------------------------
    $dias_semana = [
        'Lun' => date('Y-m-d', strtotime('monday this week')),
        'Mar' => date('Y-m-d', strtotime('tuesday this week')),
        'Mié' => date('Y-m-d', strtotime('wednesday this week')),
        'Jue' => date('Y-m-d', strtotime('thursday this week')),
        'Vie' => date('Y-m-d', strtotime('friday this week')),
        'Sáb' => date('Y-m-d', strtotime('saturday this week')),
        'Dom' => date('Y-m-d', strtotime('sunday this week'))
    ];
    $ventas_semana = [];
    $max_venta_dia = 1;
    foreach ($dias_semana as $label => $fecha_dia) {
        $q_dia = "SELECT COALESCE(SUM(total), 0) AS total_dia FROM ventas WHERE DATE(fecha) = '$fecha_dia' AND status = 'COMPLETADO'";
        $r_dia = $conn->query($q_dia);
        $val = $r_dia ? floatval($r_dia->fetch_assoc()['total_dia']) : 0;
        $ventas_semana[$label] = [
            'monto' => $val,
            'fecha' => $fecha_dia,
            'es_hoy' => ($fecha_dia === $hoy)
        ];
        if ($val > $max_venta_dia) $max_venta_dia = $val;
    }

} else {
    // ========================================================================
    // DATOS EXCLUSIVOS PARA EL VENDEDOR (PANEL PERSONAL)
    // ========================================================================

    // 1. VENTAS PERSONALES DEL DÍA
    $q_v_hoy = "SELECT COALESCE(SUM(total), 0) AS total_hoy, COUNT(id) AS tickets_hoy, COUNT(DISTINCT cliente_id) AS clientes_atendidos 
                FROM ventas 
                WHERE usuario_id = $id_usuario_actual AND DATE(fecha) = '$hoy' AND status = 'COMPLETADO'";
    $res_v_hoy = $conn->query($q_v_hoy);
    $d_v_hoy = $res_v_hoy ? $res_v_hoy->fetch_assoc() : ['total_hoy' => 0, 'tickets_hoy' => 0, 'clientes_atendidos' => 0];

    $vendedor_total_hoy    = floatval($d_v_hoy['total_hoy']);
    $vendedor_tickets_hoy  = intval($d_v_hoy['tickets_hoy']);
    $vendedor_clientes_hoy = intval($d_v_hoy['clientes_atendidos']);
    $vendedor_ticket_prom  = $vendedor_tickets_hoy > 0 ? ($vendedor_total_hoy / $vendedor_tickets_hoy) : 0;

    // Comparativa personal vs ayer
    $q_v_ayer = "SELECT COALESCE(SUM(total), 0) AS total_ayer 
                 FROM ventas 
                 WHERE usuario_id = $id_usuario_actual AND DATE(fecha) = '$ayer' AND status = 'COMPLETADO'";
    $res_v_ayer = $conn->query($q_v_ayer);
    $vendedor_total_ayer = $res_v_ayer ? floatval($res_v_ayer->fetch_assoc()['total_ayer']) : 0;
    $vendedor_crecimiento = ($vendedor_total_ayer > 0) ? (($vendedor_total_hoy - $vendedor_total_ayer) / $vendedor_total_ayer) * 100 : ($vendedor_total_hoy > 0 ? 100 : 0);

    // 2. ESTADO DE SU CAJA ACTIVA
    $q_caja_vendedor = "SELECT * FROM cajas WHERE usuario_id = $id_usuario_actual AND status = 'ABIERTA' ORDER BY id DESC LIMIT 1";
    $res_caja_vendedor = $conn->query($q_caja_vendedor);
    $caja_activa = ($res_caja_vendedor && $res_caja_vendedor->num_rows > 0) ? $res_caja_vendedor->fetch_assoc() : null;

    if ($caja_activa) {
        $caja_monto_inicial = floatval($caja_activa['monto_inicial']);
        $caja_ventas_efectivo = floatval($caja_activa['total_ventas_efectivo']);
        $caja_ventas_otros = floatval($caja_activa['total_ventas_tarjeta']) + floatval($caja_activa['total_ventas_transferencia']);
        $caja_saldo_actual = $caja_monto_inicial + $caja_ventas_efectivo;
    } else {
        $caja_monto_inicial = 0;
        $caja_ventas_efectivo = 0;
        $caja_ventas_otros = 0;
        $caja_saldo_actual = 0;
    }

    // 3. MIS TRANSACCIONES RECIENTES
    $q_mis_ventas = "SELECT v.id, v.numero_factura, v.fecha, v.cliente_nombre, v.metodo_pago, v.total, v.status 
                     FROM ventas v 
                     WHERE v.usuario_id = $id_usuario_actual 
                     ORDER BY v.id DESC LIMIT 6";
    $res_mis_ventas = $conn->query($q_mis_ventas);
    $mis_ventas_recientes = [];
    if ($res_mis_ventas) {
        while ($r = $res_mis_ventas->fetch_assoc()) $mis_ventas_recientes[] = $r;
    }

    // 4. ALERTAS DE STOCK CRÍTICO EN PISO DE VENTA (Productos base y variantes con stock <= 5)
    $q_alertas_prod = "SELECT p.id, p.sku, p.nombre, p.stock_actual, p.stock_minimo, p.precio_venta, p.imagen_url, c.nombre AS categoria_nombre, 'Principal' AS tipo_item 
                       FROM productos p 
                       LEFT JOIN categorias c ON p.categoria_id = c.id 
                       WHERE p.activo = 1 AND p.stock_actual <= 5 
                       ORDER BY p.stock_actual ASC, p.id DESC LIMIT 6";
    $res_alertas_prod = $conn->query($q_alertas_prod);
    $stock_critico_vendedor = [];
    if ($res_alertas_prod) {
        while ($r = $res_alertas_prod->fetch_assoc()) $stock_critico_vendedor[] = $r;
    }
}
?>

<main class="pt-24 pb-32 px-4 sm:px-6 md:px-8 w-full transition-all">

<?php if ($es_admin): ?>
    <!-- ====================================================================== -->
    <!-- VISTA DASHBOARD: ADMINISTRADOR GLOBAL                                  -->
    <!-- ====================================================================== -->
    <div id="vista-admin-dashboard" class="space-y-6">

        <!-- 1. VENTAS GLOBALES: TARJETAS MÉTRICAS (DÍA, SEMANA, MES, INVENTARIO) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            
            <!-- Ventas de Hoy -->
            <div class="frosted-card rounded-2xl p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[11px] uppercase font-bold text-rose-800 tracking-wider">Ventas de Hoy</span>
                        <h3 class="text-2xl font-black text-noir mt-1"><?= $moneda . number_format($admin_ventas_hoy, 2); ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Equiv: C$ <?= number_format($admin_ventas_hoy * $tasa_cambio, 2); ?></p>
                        <div class="flex items-center gap-1.5 mt-2">
                            <span class="text-xs font-bold px-2 py-0.5 rounded-md flex items-center gap-1 <?= $crecimiento_dia >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'; ?>">
                                <i class="ph-bold <?= $crecimiento_dia >= 0 ? 'ph-trend-up' : 'ph-trend-down'; ?>"></i>
                                <?= ($crecimiento_dia >= 0 ? '+' : '') . number_format($crecimiento_dia, 1); ?>%
                            </span>
                            <span class="text-[11px] text-zinc-500"><?= $admin_tickets_hoy; ?> facturas</span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-rose-100/80 border border-rose-200 flex items-center justify-center text-rose-600 text-2xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-currency-dollar-simple"></i>
                    </div>
                </div>
            </div>

            <!-- Ventas de la Semana -->
            <div class="frosted-card rounded-2xl p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[11px] uppercase font-bold text-rose-800 tracking-wider">Ventas de la Semana</span>
                        <h3 class="text-2xl font-black text-noir mt-1"><?= $moneda . number_format($admin_ventas_semana, 2); ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Equiv: C$ <?= number_format($admin_ventas_semana * $tasa_cambio, 2); ?></p>
                        <div class="flex items-center gap-1.5 mt-2">
                            <span class="text-xs font-bold px-2 py-0.5 rounded-md flex items-center gap-1 <?= $crecimiento_semana >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'; ?>">
                                <i class="ph-bold <?= $crecimiento_semana >= 0 ? 'ph-trend-up' : 'ph-trend-down'; ?>"></i>
                                <?= ($crecimiento_semana >= 0 ? '+' : '') . number_format($crecimiento_semana, 1); ?>%
                            </span>
                            <span class="text-[11px] text-zinc-500">vs semana previa</span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-pink-100/80 border border-pink-200 flex items-center justify-center text-pink-600 text-2xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-chart-line-up"></i>
                    </div>
                </div>
            </div>

            <!-- Ventas del Mes -->
            <div class="frosted-card rounded-2xl p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[11px] uppercase font-bold text-rose-800 tracking-wider">Ventas del Mes</span>
                        <h3 class="text-2xl font-black text-rose-700 mt-1"><?= $moneda . number_format($admin_ventas_mes, 2); ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Equiv: C$ <?= number_format($admin_ventas_mes * $tasa_cambio, 2); ?></p>
                        <div class="flex items-center gap-1.5 mt-2">
                            <span class="text-xs font-bold px-2 py-0.5 rounded-md flex items-center gap-1 <?= $crecimiento_mes >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'; ?>">
                                <i class="ph-bold <?= $crecimiento_mes >= 0 ? 'ph-trend-up' : 'ph-trend-down'; ?>"></i>
                                <?= ($crecimiento_mes >= 0 ? '+' : '') . number_format($crecimiento_mes, 1); ?>%
                            </span>
                            <span class="text-[11px] text-zinc-500"><?= $admin_tickets_mes; ?> tickets</span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-amber-100/80 border border-amber-200 flex items-center justify-center text-amber-700 text-2xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-calendar-check"></i>
                    </div>
                </div>
            </div>

            <!-- Valor del Inventario en Dinero -->
            <div class="frosted-card rounded-2xl p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[11px] uppercase font-bold text-rose-800 tracking-wider">Valor en Inventario</span>
                        <h3 class="text-2xl font-black text-noir mt-1"><?= $moneda . number_format($valor_inventario_total, 2); ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Equiv: C$ <?= number_format($valor_inventario_total * $tasa_cambio, 2); ?></p>
                        <div class="flex items-center gap-2 mt-2">
                            <span class="text-xs font-bold text-amber-700 bg-amber-100 px-2 py-0.5 rounded-md">
                                <?= $total_articulos_bajos; ?> bajo umbral
                            </span>
                            <span class="text-xs font-bold text-rose-700 bg-rose-100 px-2 py-0.5 rounded-md">
                                <?= $total_articulos_agotados; ?> agotados
                            </span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-purple-100/80 border border-purple-200 flex items-center justify-center text-purple-700 text-2xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-archive"></i>
                    </div>
                </div>
            </div>

        </div>

        <!-- 2. CONTROL GENERAL DE CAJAS & RENDIMIENTO POR VENDEDOR -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Control General de Cajas (7 cols) -->
            <div class="lg:col-span-7 frosted-card rounded-3xl p-6 shadow-sm border border-rose-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rose-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
                                <i class="ph-duotone ph-cash-register"></i>
                            </div>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-noir">Control General de Cajas</h3>
                                <p class="text-xs text-rose-700 font-medium">Turnos abiertos y diferencias detectadas en cierres</p>
                            </div>
                        </div>
                        <a href="caja_arqueo.php" class="text-xs font-bold text-rose-600 hover:text-rose-700 flex items-center gap-1 hover:underline">
                            Ir a Arqueos <i class="ph-bold ph-arrow-right"></i>
                        </a>
                    </div>

                    <!-- Listado de Cajas Abiertas -->
                    <h4 class="text-xs uppercase font-extrabold text-zinc-500 tracking-wider mb-2.5">Turnos Activos en Tienda</h4>
                    <?php if (!empty($lista_cajas_abiertas)): ?>
                        <div class="space-y-2.5 mb-5">
                            <?php foreach ($lista_cajas_abiertas as $caja): 
                                $saldo_actual_caja = floatval($caja['monto_inicial']) + floatval($caja['total_ventas_efectivo']);
                                $hora_apertura = date('h:i A', strtotime($caja['fecha_apertura']));
                            ?>
                                <div class="p-3.5 rounded-2xl bg-white border border-rose-200/70 shadow-2xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 font-bold text-xs flex items-center justify-center shrink-0">
                                            #<?= $caja['id']; ?>
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <p class="text-xs font-bold text-noir"><?= htmlspecialchars($caja['cajero_nombre']); ?></p>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.2 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Abierta
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-zinc-400 mt-0.5">Apertura: <?= $hora_apertura; ?> · Fondo inicial: <b>$<?= number_format($caja['monto_inicial'], 2); ?></b></p>
                                        </div>
                                    </div>
                                    <div class="text-right sm:text-right w-full sm:w-auto border-t sm:border-t-0 pt-2 sm:pt-0 border-rose-100">
                                        <span class="block text-[10px] uppercase font-bold text-zinc-400">Total en Gaveta</span>
                                        <span class="text-sm font-black text-rose-700">$<?= number_format($saldo_actual_caja, 2); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="p-4 rounded-2xl bg-rose-50/50 border border-rose-100 text-center text-xs text-zinc-500 mb-5">
                            <i class="ph-bold ph-lock-key text-rose-400 text-lg mb-1 block"></i>
                            No hay ninguna caja abierta en este momento en el sistema.
                        </div>
                    <?php endif; ?>

                    <!-- Descuadres o Diferencias en Cierres Recientes -->
                    <h4 class="text-xs uppercase font-extrabold text-zinc-500 tracking-wider mb-2.5">Alertas de Descuadre en Cierres</h4>
                    <?php if (!empty($lista_cierres_descuadres)): ?>
                        <div class="space-y-2">
                            <?php foreach ($lista_cierres_descuadres as $cd): 
                                $dif = floatval($cd['diferencia']);
                                $es_faltante = ($dif < 0);
                            ?>
                                <div class="p-2.5 rounded-xl <?= $es_faltante ? 'bg-red-50/70 border-red-200' : 'bg-emerald-50/70 border-emerald-200'; ?> border flex items-center justify-between text-xs">
                                    <div class="flex items-center gap-2">
                                        <i class="ph-bold <?= $es_faltante ? 'ph-warning text-red-600' : 'ph-plus-circle text-emerald-600'; ?> text-sm"></i>
                                        <div>
                                            <span class="font-bold text-noir">Caja #<?= $cd['id']; ?> (<?= htmlspecialchars($cd['cajero_nombre']); ?>)</span>
                                            <span class="text-[11px] text-zinc-500 block"><?= !empty($cd['fecha_cierre']) ? date('d/m/Y h:i A', strtotime($cd['fecha_cierre'])) : 'Cierre reciente'; ?></span>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="font-black <?= $es_faltante ? 'text-red-700' : 'text-emerald-700'; ?>">
                                            <?= ($dif > 0 ? '+' : '') . '$' . number_format($dif, 2); ?>
                                        </span>
                                        <span class="text-[9px] uppercase font-bold block <?= $es_faltante ? 'text-red-600' : 'text-emerald-600'; ?>">
                                            <?= $es_faltante ? 'Faltante' : 'Sobrante'; ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-100 text-center text-xs text-emerald-700 font-semibold">
                            <i class="ph-bold ph-check-circle mr-1"></i> Sin descuadres registrados en los últimos turnos cerrados.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Rendimiento por Vendedor (5 cols) -->
            <div class="lg:col-span-5 frosted-card rounded-3xl p-6 shadow-sm border border-rose-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rose-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-pink-100 text-pink-600 flex items-center justify-center text-xl">
                                <i class="ph-duotone ph-trophy"></i>
                            </div>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-noir">Rendimiento por Vendedor</h3>
                                <p class="text-xs text-rose-700 font-medium">Facturación y rotación en el mes actual</p>
                            </div>
                        </div>
                        <span class="text-[10px] bg-rose-100 text-rose-800 font-bold px-2 py-0.5 rounded-full">Mes en curso</span>
                    </div>

                    <div class="space-y-3">
                        <?php if (!empty($ranking_vendedores)): ?>
                            <?php foreach ($ranking_vendedores as $idx => $vend): 
                                $porc_vend = $max_recaudo_vendedor > 0 ? round((floatval($vend['total_vendido']) / $max_recaudo_vendedor) * 100) : 0;
                            ?>
                                <div class="p-3 rounded-2xl bg-white border border-rose-200/70 shadow-2xs">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-6 h-6 rounded-full <?= $idx === 0 ? 'bg-amber-400 text-white' : ($idx === 1 ? 'bg-zinc-300 text-zinc-800' : 'bg-rose-100 text-rose-800'); ?> font-black text-xs flex items-center justify-center shadow-xs">
                                                <?= $idx + 1; ?>
                                            </span>
                                            <div>
                                                <h4 class="font-bold text-noir text-xs"><?= htmlspecialchars($vend['nombre']); ?></h4>
                                                <span class="text-[10px] text-zinc-400"><?= $vend['tickets_vendidos']; ?> ventas · Ticket prom: $<?= number_format($vend['ticket_promedio'], 2); ?></span>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <span class="font-black text-rose-700 text-sm">$<?= number_format($vend['total_vendido'], 2); ?></span>
                                        </div>
                                    </div>
                                    <!-- Barra de progreso comparativa -->
                                    <div class="w-full bg-rose-50 h-2 rounded-full overflow-hidden border border-rose-100">
                                        <div class="bg-gradient-to-r from-rose-500 to-pink-500 h-full rounded-full transition-all" style="width: <?= max(5, $porc_vend); ?>%;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-6 text-center text-xs text-zinc-400 bg-white rounded-2xl border border-rose-100">
                                No se encontraron usuarios con ventas registradas este mes.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- 3. MOVIMIENTO SEMANAL DE VENTAS & TOP PRODUCTOS -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Movimiento Semanal (7 cols) -->
            <div class="lg:col-span-7 frosted-card rounded-3xl p-6 shadow-sm border border-rose-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rose-100">
                        <div>
                            <h3 class="font-serif text-lg font-bold text-noir">Movimiento Semanal de Ventas</h3>
                            <p class="text-xs text-rose-700 font-medium">Historial diario consolidado (Lunes a Domingo)</p>
                        </div>
                        <span class="text-xs bg-rose-100 font-bold text-rose-700 px-3 py-1 rounded-full">Semana <?= date('W'); ?></span>
                    </div>

                    <!-- Gráfico de Barras Elegante -->
                    <div class="h-60 sm:h-64 flex items-end justify-between gap-2 sm:gap-4 pt-6 px-2">
                        <?php foreach ($ventas_semana as $dia => $data): 
                            $porcentaje_altura = $max_venta_dia > 0 ? max(10, round(($data['monto'] / $max_venta_dia) * 100)) : 10;
                        ?>
                            <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end">
                                <div class="w-full <?= $data['es_hoy'] ? 'bg-gradient-to-t from-rose-600 via-rose-500 to-pink-500 shadow-md shadow-rose-300' : 'bg-rose-200/70 hover:bg-rose-300' ?> rounded-t-xl transition-all cursor-pointer relative group" 
                                     style="height: <?= $porcentaje_altura; ?>%;">
                                    <span class="absolute -top-7 left-1/2 -translate-x-1/2 bg-noir text-white text-[10px] px-2 py-0.5 rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-10 shadow-md">
                                        <?= $moneda . number_format($data['monto'], 2); ?>
                                    </span>
                                </div>
                                <span class="text-[11px] sm:text-xs <?= $data['es_hoy'] ? 'font-black text-rose-600' : 'font-bold text-noir/70' ?>">
                                    <?= $dia; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Top Fragancias / Productos Más Vendidos (5 cols) -->
            <div class="lg:col-span-5 frosted-card rounded-3xl p-6 shadow-sm border border-rose-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rose-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
                                <i class="ph-duotone ph-sparkle"></i>
                            </div>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-noir">Top Demanda & Rotación</h3>
                                <p class="text-xs text-rose-700 font-medium">Fragancias líderes en volumen y recaudación</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <?php if (!empty($top_productos)): ?>
                            <?php foreach ($top_productos as $idx => $tp): 
                                $img_top = resolverUrlImagen($tp['imagen_url']);
                            ?>
                                <div class="flex items-center justify-between p-3 rounded-2xl bg-white border border-rose-200/70 shadow-2xs hover:border-rose-300 transition-all">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-11 h-11 rounded-xl bg-rose-50 border border-rose-100 overflow-hidden flex items-center justify-center shrink-0">
                                            <?php if ($img_top): ?>
                                                <img src="<?= $img_top; ?>" alt="<?= htmlspecialchars($tp['nombre']); ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <i class="ph-duotone ph-drop text-rose-400 text-lg"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="min-w-0">
                                            <h4 class="font-bold text-noir text-xs truncate" title="<?= htmlspecialchars($tp['nombre']); ?>"><?= htmlspecialchars($tp['nombre']); ?></h4>
                                            <p class="text-[10px] text-zinc-400 flex items-center gap-1.5 mt-0.5">
                                                <span>SKU: <?= htmlspecialchars($tp['sku'] ?: 'S/N'); ?></span>
                                                <span>·</span>
                                                <span class="text-rose-600 font-bold"><?= intval($tp['total_unidades']); ?> uds vendidas</span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0 ml-2">
                                        <span class="text-xs font-black text-rose-700">$<?= number_format($tp['total_ingresos'], 2); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-6 text-center text-xs text-zinc-400 bg-white rounded-2xl border border-rose-100">
                                No hay ventas acumuladas para listar el ranking de productos.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- 4. ALERTAS FINANCIERAS/COMPRAS & AUDITORÍA DE ACCIONES CRÍTICAS -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Compras Pendientes a Proveedores (5 cols) -->
            <div class="lg:col-span-5 frosted-card rounded-3xl p-6 shadow-sm border border-rose-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rose-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl">
                                <i class="ph-duotone ph-truck"></i>
                            </div>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-noir">Compras Pendientes</h3>
                                <p class="text-xs text-rose-700 font-medium">Órdenes a proveedores en curso</p>
                            </div>
                        </div>
                        <a href="compras.php" class="text-xs font-bold text-rose-600 hover:text-rose-700 hover:underline">Ver todas</a>
                    </div>

                    <div class="space-y-2.5">
                        <?php if (!empty($compras_pendientes)): ?>
                            <?php foreach ($compras_pendientes as $cp): ?>
                                <div class="p-3 rounded-2xl bg-white border border-amber-200/70 shadow-2xs flex items-center justify-between">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-xs text-noir"><?= htmlspecialchars($cp['numero_orden']); ?></span>
                                            <span class="text-[9px] uppercase font-bold bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full">Pendiente</span>
                                        </div>
                                        <p class="text-[11px] text-zinc-400 mt-0.5">Prov: <?= htmlspecialchars($cp['proveedor_nombre'] ?: 'Proveedor General'); ?></p>
                                    </div>
                                    <div class="text-right">
                                        <span class="font-black text-xs text-noir">$<?= number_format($cp['total'], 2); ?></span>
                                        <span class="text-[10px] text-zinc-400 block"><?= date('d/m/Y', strtotime($cp['fecha'])); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-5 text-center text-xs text-emerald-700 bg-emerald-50/50 rounded-2xl border border-emerald-100">
                                <i class="ph-bold ph-check-circle mr-1"></i> No hay órdenes de compra pendientes de entrega.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Auditoría y Logs de Acciones Críticas (7 cols) -->
            <div class="lg:col-span-7 frosted-card rounded-3xl p-6 shadow-sm border border-rose-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rose-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
                                <i class="ph-duotone ph-shield-check"></i>
                            </div>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-noir">Auditoría del Sistema</h3>
                                <p class="text-xs text-rose-700 font-medium">Registro de acciones críticas y trazabilidad</p>
                            </div>
                        </div>
                        <a href="auditoria.php" class="text-xs font-bold text-rose-600 hover:text-rose-700 hover:underline">Ver auditoría completa</a>
                    </div>

                    <div class="space-y-2">
                        <?php if (!empty($logs_auditoria)): ?>
                            <?php foreach ($logs_auditoria as $log): 
                                $fecha_log = date('d/m h:i A', strtotime($log['fecha']));
                            ?>
                                <div class="p-2.5 rounded-xl bg-white border border-rose-100 shadow-2xs flex items-center justify-between text-xs">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                                        <div class="min-w-0">
                                            <span class="font-bold text-noir block truncate"><?= htmlspecialchars($log['campo_modificado'] ?: 'Modificación general'); ?></span>
                                            <span class="text-[10px] text-zinc-400 block truncate">
                                                Tabla: <b class="uppercase text-rose-700"><?= htmlspecialchars($log['tabla_afectada']); ?></b> · Por: <b><?= htmlspecialchars($log['usuario_nombre'] ?: 'Sistema'); ?></b>
                                            </span>
                                        </div>
                                    </div>
                                    <span class="text-[10px] text-zinc-400 font-mono shrink-0 ml-2"><?= $fecha_log; ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-5 text-center text-xs text-zinc-400 bg-white rounded-2xl border border-rose-100">
                                Sin registros de auditoría recientes.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

    </div>

<?php else: ?>
    <!-- ====================================================================== -->
    <!-- VISTA DASHBOARD: VENDEDOR (PANEL PERSONAL Y TURNO ACTIVO)              -->
    <!-- ====================================================================== -->
    <div id="vista-vendedor-dashboard" class="space-y-6">

        <!-- Banner de Bienvenida Personal -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-rose-900 via-rose-800 to-pink-900 text-white p-6 sm:p-8 shadow-lg border border-rose-700">
            <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div>
                    <span class="text-[10px] uppercase font-bold tracking-widest bg-white/20 backdrop-blur-md px-3 py-1 rounded-full text-rose-100 inline-block mb-2">
                        Panel de Turno Personal
                    </span>
                    <h2 class="font-serif text-2xl sm:text-3xl font-extrabold tracking-tight">
                        ¡Hola, <?= htmlspecialchars($nombre_usuario); ?>!
                    </h2>
                    <p class="text-xs sm:text-sm text-rose-100/90 font-medium mt-1">
                        Consulta tus ingresos de hoy, el estado de tu gaveta y las alertas del catálogo antes de facturar.
                    </p>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <a href="pos.php" class="px-5 py-3 rounded-2xl bg-white text-rose-800 hover:bg-rose-50 font-bold text-xs sm:text-sm flex items-center gap-2 shadow-md hover:shadow-lg transition-all active:scale-95 cursor-pointer">
                        <i class="ph-bold ph-shopping-cart-simple text-base"></i>
                        <span>Ir al Punto de Venta</span>
                    </a>
                </div>
            </div>
            <!-- Círculo decorativo de fondo -->
            <div class="absolute -right-10 -bottom-10 w-52 h-52 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
        </div>

        <!-- 1. VENTAS PERSONALES & CAJA DEL VENDEDOR: 4 STAT CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            
            <!-- Mis Ventas de Hoy -->
            <div class="frosted-card rounded-2xl p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[11px] uppercase font-bold text-rose-800 tracking-wider">Mis Ventas de Hoy</span>
                        <h3 class="text-2xl font-black text-noir mt-1"><?= $moneda . number_format($vendedor_total_hoy, 2); ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Equiv: C$ <?= number_format($vendedor_total_hoy * $tasa_cambio, 2); ?></p>
                        <div class="flex items-center gap-1.5 mt-2">
                            <span class="text-xs font-bold px-2 py-0.5 rounded-md flex items-center gap-1 <?= $vendedor_crecimiento >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'; ?>">
                                <i class="ph-bold <?= $vendedor_crecimiento >= 0 ? 'ph-trend-up' : 'ph-trend-down'; ?>"></i>
                                <?= ($vendedor_crecimiento >= 0 ? '+' : '') . number_format($vendedor_crecimiento, 1); ?>%
                            </span>
                            <span class="text-[11px] text-zinc-500">vs ayer</span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-rose-100/80 border border-rose-200 flex items-center justify-center text-rose-600 text-2xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-receipt"></i>
                    </div>
                </div>
            </div>

            <!-- Cantidad de Tickets Facturados -->
            <div class="frosted-card rounded-2xl p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[11px] uppercase font-bold text-rose-800 tracking-wider">Tickets Emitidos</span>
                        <h3 class="text-2xl font-black text-rose-700 mt-1"><?= $vendedor_tickets_hoy; ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Promedio: $<?= number_format($vendedor_ticket_prom, 2); ?> / ticket</p>
                        <div class="flex items-center gap-1.5 mt-2">
                            <span class="text-[11px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-md">
                                Facturación activa
                            </span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-pink-100/80 border border-pink-200 flex items-center justify-center text-pink-600 text-2xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-tag"></i>
                    </div>
                </div>
            </div>

            <!-- Saldo en Caja Activa -->
            <div class="frosted-card rounded-2xl p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[11px] uppercase font-bold text-rose-800 tracking-wider">Saldo en Mi Caja</span>
                        <h3 class="text-2xl font-black <?= $caja_activa ? 'text-noir' : 'text-zinc-400'; ?> mt-1">
                            <?= $caja_activa ? ($moneda . number_format($caja_saldo_actual, 2)) : 'Sin Caja'; ?>
                        </h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">
                            <?= $caja_activa ? ('C$ ' . number_format($caja_saldo_actual * $tasa_cambio, 2)) : 'Turno no iniciado'; ?>
                        </p>
                        <div class="flex items-center gap-1.5 mt-2">
                            <?php if ($caja_activa): ?>
                                <span class="text-[11px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-md">
                                    Turno #<?= $caja_activa['id']; ?> Abierto
                                </span>
                            <?php else: ?>
                                <span class="text-[11px] font-bold text-rose-700 bg-rose-100 px-2 py-0.5 rounded-md">
                                    Caja cerrada
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-amber-100/80 border border-amber-200 flex items-center justify-center text-amber-700 text-2xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-wallet"></i>
                    </div>
                </div>
            </div>

            <!-- Clientes Atendidos -->
            <div class="frosted-card rounded-2xl p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[11px] uppercase font-bold text-rose-800 tracking-wider">Clientes Atendidos</span>
                        <h3 class="text-2xl font-black text-noir mt-1"><?= $vendedor_clientes_hoy; ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Clientes en este turno</p>
                        <div class="flex items-center gap-1.5 mt-2">
                            <span class="text-[11px] font-bold text-purple-700 bg-purple-100 px-2 py-0.5 rounded-md">
                                Mostrador y POS
                            </span>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-purple-100/80 border border-purple-200 flex items-center justify-center text-purple-700 text-2xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-users-three"></i>
                    </div>
                </div>
            </div>

        </div>

        <!-- 2. ESTADO DETALLADO DE SU CAJA & ACCESOS RÁPIDOS -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Estado de su Caja Activa (7 cols) -->
            <div class="lg:col-span-7 frosted-card rounded-3xl p-6 shadow-sm border border-rose-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rose-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
                                <i class="ph-duotone ph-cash-register"></i>
                            </div>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-noir">Estado de Mi Caja Activa</h3>
                                <p class="text-xs text-rose-700 font-medium">Control de turno y efectivo en gaveta</p>
                            </div>
                        </div>
                        <a href="caja_arqueo.php" class="text-xs font-bold text-rose-600 hover:text-rose-700 flex items-center gap-1 hover:underline">
                            Ir a Arqueo <i class="ph-bold ph-arrow-right"></i>
                        </a>
                    </div>

                    <?php if ($caja_activa): ?>
                        <div class="p-4 rounded-2xl bg-white border border-rose-200 shadow-2xs space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-rose-100">
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-zinc-400">Turno en curso</span>
                                    <h4 class="font-bold text-noir text-sm">Caja #<?= $caja_activa['id']; ?></h4>
                                    <p class="text-[11px] text-zinc-500">Apertura: <?= date('d/m/Y h:i A', strtotime($caja_activa['fecha_apertura'])); ?></p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Turno Activo
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-center">
                                <div class="p-3 rounded-xl bg-rose-50/50 border border-rose-100">
                                    <span class="block text-[10px] uppercase font-bold text-zinc-400">Monto Inicial</span>
                                    <span class="block text-sm font-black text-noir mt-0.5">$<?= number_format($caja_monto_inicial, 2); ?></span>
                                </div>
                                <div class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-100">
                                    <span class="block text-[10px] uppercase font-bold text-emerald-700">Cobrado en Efectivo</span>
                                    <span class="block text-sm font-black text-emerald-700 mt-0.5">+$<?= number_format($caja_ventas_efectivo, 2); ?></span>
                                </div>
                                <div class="p-3 rounded-xl bg-pink-50/50 border border-pink-100">
                                    <span class="block text-[10px] uppercase font-bold text-pink-700">Tarjetas / Otros</span>
                                    <span class="block text-sm font-black text-pink-700 mt-0.5">+$<?= number_format($caja_ventas_otros, 2); ?></span>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-xl bg-gradient-to-r from-rose-600 to-pink-600 text-white flex items-center justify-between shadow-md shadow-rose-300">
                                <div>
                                    <span class="block text-[10px] uppercase font-bold tracking-wider text-rose-100">Total Efectivo en Gaveta</span>
                                    <span class="text-xl font-black">$<?= number_format($caja_saldo_actual, 2); ?></span>
                                </div>
                                <span class="text-xs font-bold text-rose-100">C$ <?= number_format($caja_saldo_actual * $tasa_cambio, 2); ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="p-6 rounded-2xl bg-rose-50/60 border border-rose-200 text-center space-y-3">
                            <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 mx-auto flex items-center justify-center text-2xl shadow-xs">
                                <i class="ph-duotone ph-lock-key"></i>
                            </div>
                            <h4 class="font-bold text-noir text-sm">No tienes una caja abierta en este turno</h4>
                            <p class="text-xs text-zinc-500 max-w-sm mx-auto">
                                Para poder registrar ventas e imprimir facturas en el Punto de Venta (POS), debes realizar la apertura de turno primero.
                            </p>
                            <a href="caja_arqueo.php" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs shadow-md shadow-rose-400/30 transition-all cursor-pointer">
                                <i class="ph-bold ph-plus"></i> Abrir Mi Turno en Caja
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Accesos Rápidos a Operaciones Frecuentes (5 cols) -->
            <div class="lg:col-span-5 frosted-card rounded-3xl p-6 shadow-sm border border-rose-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rose-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
                                <i class="ph-duotone ph-lightning"></i>
                            </div>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-noir">Operaciones Frecuentes</h3>
                                <p class="text-xs text-rose-700 font-medium">Accesos directos de tu jornada diaria</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Ir al POS -->
                        <a href="pos.php" class="p-4 rounded-2xl bg-gradient-to-br from-rose-500 to-pink-600 text-white shadow-md shadow-rose-300 hover:shadow-lg transition-all active:scale-95 flex flex-col justify-between group">
                            <i class="ph-bold ph-shopping-cart-simple text-2xl mb-2 group-hover:scale-110 transition-transform"></i>
                            <div>
                                <h4 class="font-bold text-sm">Nueva Venta (POS)</h4>
                                <p class="text-[10px] text-rose-100 mt-0.5">Cobro ágil y ticket fiscal</p>
                            </div>
                        </a>

                        <!-- Historial de Facturas -->
                        <a href="historial_fac.php" class="p-4 rounded-2xl bg-white border border-rose-200/80 hover:border-rose-300 hover:bg-rose-50/50 shadow-2xs transition-all active:scale-95 flex flex-col justify-between group">
                            <i class="ph-duotone ph-receipt text-2xl text-rose-600 mb-2 group-hover:scale-110 transition-transform"></i>
                            <div>
                                <h4 class="font-bold text-noir text-sm">Facturas de Ventas</h4>
                                <p class="text-[10px] text-zinc-400 mt-0.5">Reimpresión y comprobantes</p>
                            </div>
                        </a>

                        <!-- Caja & Arqueo -->
                        <a href="caja_arqueo.php" class="p-4 rounded-2xl bg-white border border-rose-200/80 hover:border-rose-300 hover:bg-rose-50/50 shadow-2xs transition-all active:scale-95 flex flex-col justify-between group">
                            <i class="ph-duotone ph-cash-register text-2xl text-rose-600 mb-2 group-hover:scale-110 transition-transform"></i>
                            <div>
                                <h4 class="font-bold text-noir text-sm">Caja & Arqueo</h4>
                                <p class="text-[10px] text-zinc-400 mt-0.5">Movimientos y corte de turno</p>
                            </div>
                        </a>

                        <!-- Promociones & Descuentos -->
                        <a href="descuentos.php" class="p-4 rounded-2xl bg-white border border-rose-200/80 hover:border-rose-300 hover:bg-rose-50/50 shadow-2xs transition-all active:scale-95 flex flex-col justify-between group">
                            <i class="ph-duotone ph-tag-chevron text-2xl text-rose-600 mb-2 group-hover:scale-110 transition-transform"></i>
                            <div>
                                <h4 class="font-bold text-noir text-sm">Promociones Activas</h4>
                                <p class="text-[10px] text-zinc-400 mt-0.5">Consultar ofertas vigentes</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

        </div>

        <!-- 3. ALERTAS DE STOCK CRÍTICO (PISO DE VENTA) & MIS VENTAS RECIENTES -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Alertas de Stock Crítico (5 cols) -->
            <div class="lg:col-span-5 frosted-card rounded-3xl p-6 shadow-sm border border-amber-200/70 bg-gradient-to-b from-white to-amber-50/20 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-amber-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl">
                                <i class="ph-bold ph-warning"></i>
                            </div>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-noir">Stock Crítico</h3>
                                <p class="text-xs text-rose-700 font-medium">Fragancias próximas a agotarse (&le; 5 uds)</p>
                            </div>
                        </div>
                        <span class="text-[10px] bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded-full">Piso de venta</span>
                    </div>

                    <div class="space-y-2.5">
                        <?php if (!empty($stock_critico_vendedor)): ?>
                            <?php foreach ($stock_critico_vendedor as $sc): 
                                $img_sc = resolverUrlImagen($sc['imagen_url']);
                                $es_agotado = ($sc['stock_actual'] <= 0);
                            ?>
                                <div class="flex items-center justify-between p-3 rounded-2xl bg-white border <?= $es_agotado ? 'border-red-200' : 'border-amber-200/70'; ?> shadow-2xs">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-100 overflow-hidden flex items-center justify-center shrink-0">
                                            <?php if ($img_sc): ?>
                                                <img src="<?= $img_sc; ?>" alt="<?= htmlspecialchars($sc['nombre']); ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <i class="ph-duotone ph-drop text-rose-400 text-base"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="min-w-0">
                                            <h4 class="font-bold text-noir text-xs truncate" title="<?= htmlspecialchars($sc['nombre']); ?>"><?= htmlspecialchars($sc['nombre']); ?></h4>
                                            <p class="text-[10px] text-zinc-400 mt-0.5">SKU: <?= htmlspecialchars($sc['sku'] ?: 'S/N'); ?> · $<?= number_format($sc['precio_venta'], 2); ?></p>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0 ml-2">
                                        <span class="px-2 py-0.5 rounded-md font-black text-xs <?= $es_agotado ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'; ?>">
                                            <?= $es_agotado ? 'Agotado' : ($sc['stock_actual'] . ' disp.'); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-5 text-center text-xs text-emerald-700 bg-emerald-50/50 rounded-2xl border border-emerald-100">
                                <i class="ph-bold ph-check-circle mr-1"></i> No hay fragancias en stock crítico en este momento.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Mis Transacciones Recientes (7 cols) -->
            <div class="lg:col-span-7 frosted-card rounded-3xl p-6 shadow-sm border border-rose-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rose-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
                                <i class="ph-duotone ph-clock-counter-clockwise"></i>
                            </div>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-noir">Mis Transacciones Recientes</h3>
                                <p class="text-xs text-rose-700 font-medium">Últimas ventas facturadas por tu usuario</p>
                            </div>
                        </div>
                        <a href="historial_fac.php" class="text-xs font-bold text-rose-600 hover:text-rose-700 hover:underline">Ver todas</a>
                    </div>

                    <div class="space-y-2">
                        <?php if (!empty($mis_ventas_recientes)): ?>
                            <?php foreach ($mis_ventas_recientes as $mv): 
                                $hora_venta = date('h:i A', strtotime($mv['fecha']));
                                $es_anulada = ($mv['status'] === 'ANULADA');
                            ?>
                                <div class="p-3 rounded-2xl bg-white border border-rose-100 shadow-2xs flex items-center justify-between text-xs hover:border-rose-200 transition-all">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0 text-sm font-bold">
                                            <i class="ph-bold ph-receipt"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-noir"><?= htmlspecialchars($mv['numero_factura']); ?></span>
                                                <span class="text-[9px] uppercase font-bold px-2 py-0.2 rounded-full <?= $es_anulada ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-800'; ?>">
                                                    <?= $es_anulada ? 'Anulada' : 'Completada'; ?>
                                                </span>
                                            </div>
                                            <p class="text-[10px] text-zinc-400 mt-0.5">
                                                Cliente: <span class="font-medium text-zinc-600"><?= htmlspecialchars($mv['cliente_nombre'] ?: 'General'); ?></span> · <?= $mv['metodo_pago']; ?> · <?= $hora_venta; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0 ml-2">
                                        <span class="font-black text-sm <?= $es_anulada ? 'text-zinc-400 line-through' : 'text-rose-700'; ?>">
                                            $<?= number_format($mv['total'], 2); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-5 text-center text-xs text-zinc-400 bg-white rounded-2xl border border-rose-100">
                                No has registrado ventas aún durante tu turno.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

    </div>
<?php endif; ?>

</main>

<!-- SweetAlert2 para bienvenida -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const success = document.body.dataset.success;
        if (success) {
            Swal.fire({
                icon: 'success',
                title: '¡Bienvenido!',
                text: success,
                timer: 2500,
                showConfirmButton: false,
                confirmButtonColor: '#e11d48',
                customClass: {
                    popup: 'rounded-3xl border border-rose-200/80 shadow-2xl',
                    title: 'font-serif text-2xl font-bold text-noir'
                }
            });
        }
    });
</script>

<?php include 'includes/footer.php'; ?>

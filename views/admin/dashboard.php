<?php
include 'includes/auth.php';
include 'includes/head.php';

$pagina_actual = 'dashboard';
include 'includes/menu.php';
include '../../config/conexion.php';
require_once '../../controllers/dashboard_ganancias.php';

// Configuración de zona horaria y moneda global (Córdobas como moneda base)
date_default_timezone_set('America/Managua');
$moneda = 'C$ ';
$tasa_cambio = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
$hoy = date('Y-m-d');
$ayer = date('Y-m-d', strtotime('-1 day'));

// Helper para resolver URLs de imágenes de productos y variantes
if (!function_exists('resolverUrlImagen')) {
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
        return BASE_PATH . '/' . implode('/', $partesEncoded);
    }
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
    // 2. INVENTARIO Y ALERTAS FINANCIERAS (ADMIN)
    // ------------------------------------------------------------------------
    // Valor total del inventario a precio de compra / costo real (productos base + variantes)
    $q_val_prod = "SELECT COALESCE(SUM(p.stock_actual * COALESCE(
                              NULLIF(p.precio_compra, 0),
                              (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo)
                               FROM detalle_compras dc
                               INNER JOIN compras c ON dc.compra_id = c.id
                               WHERE dc.producto_id = p.id AND dc.variante_id IS NULL AND c.status = 'RECIBIDO'
                               ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                              0
                          )), 0) AS valor_prods,
                          COUNT(p.id) AS total_prods,
                          SUM(CASE WHEN p.stock_actual = 0 THEN 1 ELSE 0 END) AS agotados_prods,
                          SUM(CASE WHEN p.stock_actual > 0 AND p.stock_actual <= GREATEST(COALESCE(p.stock_minimo, 5), 1) THEN 1 ELSE 0 END) AS bajos_prods
                   FROM productos p WHERE p.activo = 1";
    $r_val_prod = $conn->query($q_val_prod)->fetch_assoc();

    $q_val_var = "SELECT COALESCE(SUM(vp.stock_actual * COALESCE(
                             NULLIF(vp.precio_compra, 0),
                             (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo)
                              FROM detalle_compras dc
                              INNER JOIN compras c ON dc.compra_id = c.id
                              WHERE dc.variante_id = vp.id AND c.status = 'RECIBIDO'
                              ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                             NULLIF(p.precio_compra, 0),
                             0
                         )), 0) AS valor_vars,
                         COUNT(vp.id) AS total_vars,
                         SUM(CASE WHEN vp.stock_actual = 0 THEN 1 ELSE 0 END) AS agotados_vars,
                         SUM(CASE WHEN vp.stock_actual > 0 AND vp.stock_actual <= GREATEST(COALESCE(vp.stock_minimo, 5), 1) THEN 1 ELSE 0 END) AS bajos_vars
                  FROM variantes_producto vp
                  INNER JOIN productos p ON vp.producto_id = p.id
                  WHERE vp.activo = 1 AND p.activo = 1";
    $r_val_var = $conn->query($q_val_var)->fetch_assoc();

    $valor_inventario_total = floatval($r_val_prod['valor_prods']) + floatval($r_val_var['valor_vars']);
    $total_articulos_agotados = intval($r_val_prod['agotados_prods']) + intval($r_val_var['agotados_vars']);
    $total_articulos_bajos = intval($r_val_prod['bajos_prods']) + intval($r_val_var['bajos_vars']);

    // Lista de productos y variantes bajos de stock o agotados (para alerta en Inicio)
    $q_stock_bajo = "
        (
            SELECT
                p.id AS item_id,
                p.nombre AS nombre,
                p.sku AS sku,
                p.stock_actual AS stock_actual,
                GREATEST(COALESCE(p.stock_minimo, 5), 1) AS stock_minimo,
                GREATEST(COALESCE(p.stock_maximo, 20), 1) AS stock_maximo,
                p.imagen_url AS imagen_url,
                COALESCE(c.nombre, 'General') AS categoria_nombre,
                0 AS es_variante
            FROM productos p
            LEFT JOIN categorias c ON p.categoria_id = c.id
            WHERE p.activo = 1
              AND p.stock_actual <= GREATEST(COALESCE(p.stock_minimo, 5), 1)
        )
        UNION ALL
        (
            SELECT
                vp.id AS item_id,
                CONCAT(p.nombre, ' · ', vp.nombre_variante) AS nombre,
                COALESCE(NULLIF(vp.sku_variante, ''), p.sku, 'S/N') AS sku,
                vp.stock_actual AS stock_actual,
                GREATEST(COALESCE(vp.stock_minimo, 5), 1) AS stock_minimo,
                GREATEST(COALESCE(vp.stock_maximo, 20), 1) AS stock_maximo,
                COALESCE(NULLIF(vp.imagen_url, ''), p.imagen_url) AS imagen_url,
                COALESCE(c.nombre, 'Variante') AS categoria_nombre,
                1 AS es_variante
            FROM variantes_producto vp
            INNER JOIN productos p ON vp.producto_id = p.id
            LEFT JOIN categorias c ON p.categoria_id = c.id
            WHERE vp.activo = 1 AND p.activo = 1
              AND vp.stock_actual <= GREATEST(COALESCE(vp.stock_minimo, 5), 1)
        )
        ORDER BY stock_actual ASC, nombre ASC
        LIMIT 15
    ";
    $res_stock_bajo = $conn->query($q_stock_bajo);
    $lista_stock_bajo = [];
    if ($res_stock_bajo) {
        while ($r = $res_stock_bajo->fetch_assoc()) $lista_stock_bajo[] = $r;
    }

    // Ganancias reales iniciales (Mes en curso por defecto; conmutable por AJAX a Diario/Mensual/Anual)
    $ganancias_inicial = calcularReporteGanancias($conn, 'mensual', $hoy, date('Y-m'), date('Y'));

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
    // 5.5. CUENTAS POR COBRAR / CRÉDITOS ACTIVOS Y VENCIDOS (ADMIN)
    // ------------------------------------------------------------------------
    $q_cxc = "
        SELECT
            COALESCE(SUM(CASE WHEN saldo_pendiente > 0 THEN saldo_pendiente ELSE 0 END), 0) AS total_por_cobrar,
            COUNT(CASE WHEN saldo_pendiente > 0 THEN 1 END) AS cant_pendientes,
            COUNT(CASE WHEN saldo_pendiente > 0 AND fecha_proximo_pago IS NOT NULL AND fecha_proximo_pago < '$hoy' THEN 1 END) AS cant_vencidos,
            COALESCE(SUM(CASE WHEN saldo_pendiente > 0 AND fecha_proximo_pago IS NOT NULL AND fecha_proximo_pago < '$hoy' THEN saldo_pendiente ELSE 0 END), 0) AS monto_vencido
        FROM ventas
        WHERE tipo_venta = 'CREDITO' AND status NOT IN ('ANULADO', 'CANCELADO')
    ";
    $r_cxc = $conn->query($q_cxc);
    $d_cxc = $r_cxc ? $r_cxc->fetch_assoc() : ['total_por_cobrar' => 0, 'cant_pendientes' => 0, 'cant_vencidos' => 0, 'monto_vencido' => 0];
    $admin_por_cobrar      = floatval($d_cxc['total_por_cobrar']);
    $admin_cred_pendientes = intval($d_cxc['cant_pendientes']);
    $admin_cred_vencidos   = intval($d_cxc['cant_vencidos']);
    $admin_monto_vencido   = floatval($d_cxc['monto_vencido']);

    $q_lista_cxc = "
        SELECT v.id, v.numero_factura, v.saldo_pendiente, v.fecha_proximo_pago,
               COALESCE(c.nombre, v.cliente_nombre, 'Cliente') AS cliente_nombre,
               COALESCE(c.telefono, '') AS cliente_telefono
        FROM ventas v
        LEFT JOIN clientes c ON v.cliente_id = c.id
        WHERE v.tipo_venta = 'CREDITO' AND v.status NOT IN ('ANULADO', 'CANCELADO') AND v.saldo_pendiente > 0
        ORDER BY (v.fecha_proximo_pago IS NOT NULL AND v.fecha_proximo_pago < '$hoy') DESC,
                 v.fecha_proximo_pago ASC,
                 v.saldo_pendiente DESC
        LIMIT 5
    ";
    $res_lista_cxc = $conn->query($q_lista_cxc);
    $lista_creditos_alerta = [];
    if ($res_lista_cxc) {
        while ($r = $res_lista_cxc->fetch_assoc()) $lista_creditos_alerta[] = $r;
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
        $caja_id_v = intval($caja_activa['id']);
        $caja_monto_inicial = floatval($caja_activa['monto_inicial']);
        $rVef = $conn->query("SELECT COALESCE(SUM(CASE WHEN metodo_pago = 'EFECTIVO' AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS efec, COALESCE(SUM(CASE WHEN metodo_pago IN ('TARJETA','TRANSFERENCIA') AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS otros FROM ventas WHERE caja_id = $caja_id_v AND status = 'COMPLETADO'")->fetch_assoc();
        $rAb  = $conn->query("SELECT COALESCE(SUM(monto), 0) AS abonos FROM abonos_credito WHERE caja_id = $caja_id_v AND status = 'ACTIVO' AND metodo_pago = 'EFECTIVO'")->fetch_assoc();
        $rMov = $conn->query("SELECT COALESCE(SUM(CASE WHEN tipo='INGRESO' THEN monto ELSE 0 END), 0) AS ent, COALESCE(SUM(CASE WHEN tipo='EGRESO' THEN monto ELSE 0 END), 0) AS egr FROM movimientos_caja WHERE caja_id = $caja_id_v")->fetch_assoc();

        $caja_ventas_efectivo = floatval($rVef['efec'] ?? 0) + floatval($rAb['abonos'] ?? 0);
        $caja_ventas_otros = floatval($rVef['otros'] ?? 0);
        $caja_saldo_actual = $caja_monto_inicial + $caja_ventas_efectivo + floatval($rMov['ent'] ?? 0) - floatval($rMov['egr'] ?? 0);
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

        <!-- 1. VENTAS GLOBALES: TARJETAS MÉTRICAS (DÍA, SEMANA, MES, POR COBRAR, INVENTARIO) -->
        <div class="grid grid-cols-2 xl:grid-cols-5 gap-2.5 sm:gap-4">
            
            <!-- Ventas de Hoy -->
            <div class="frosted-card rounded-2xl p-3 sm:p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow min-w-0">
                <div class="sm:flex sm:justify-between sm:items-start sm:gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-1 min-h-[28px] sm:min-h-0 sm:block">
                            <span class="text-[9.5px] min-[390px]:text-[10px] sm:text-[11px] uppercase font-bold text-rose-800 tracking-normal sm:tracking-wider leading-tight">Ventas de Hoy</span>
                            <div class="w-7 h-7 rounded-lg bg-rose-100/80 border border-rose-200 flex sm:hidden items-center justify-center text-rose-600 text-sm shadow-2xs shrink-0">
                                <i class="ph-duotone ph-currency-dollar-simple"></i>
                            </div>
                        </div>
                        <h3 class="text-[clamp(0.84rem,3.9vw,1.1rem)] sm:text-2xl font-black text-noir tracking-tight sm:tracking-normal tabular-nums whitespace-nowrap leading-tight mt-1.5 sm:mt-1"><?= $moneda . number_format($admin_ventas_hoy, 2); ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5 truncate">Equiv: $<?= number_format($admin_ventas_hoy / $tasa_cambio, 2); ?> USD</p>
                        <div class="flex items-center flex-wrap gap-1 sm:gap-1.5 mt-2">
                            <span class="text-[10px] sm:text-xs font-bold px-1.5 sm:px-2 py-0.5 rounded-md flex items-center gap-0.5 sm:gap-1 <?= $crecimiento_dia >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'; ?>">
                                <i class="ph-bold <?= $crecimiento_dia >= 0 ? 'ph-trend-up' : 'ph-trend-down'; ?>"></i>
                                <?= ($crecimiento_dia >= 0 ? '+' : '') . number_format($crecimiento_dia, 1); ?>%
                            </span>
                            <span class="text-[10px] sm:text-[11px] text-zinc-500 whitespace-nowrap"><?= $admin_tickets_hoy; ?> facturas</span>
                        </div>
                    </div>
                    <div class="hidden sm:flex w-11 h-11 rounded-2xl bg-rose-100/80 border border-rose-200 items-center justify-center text-rose-600 text-xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-currency-dollar-simple"></i>
                    </div>
                </div>
            </div>

            <!-- Ventas de la Semana -->
            <div class="frosted-card rounded-2xl p-3 sm:p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow min-w-0">
                <div class="sm:flex sm:justify-between sm:items-start sm:gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-1 min-h-[28px] sm:min-h-0 sm:block">
                            <span class="text-[9.5px] min-[390px]:text-[10px] sm:text-[11px] uppercase font-bold text-rose-800 tracking-normal sm:tracking-wider leading-tight">Ventas Semana</span>
                            <div class="w-7 h-7 rounded-lg bg-pink-100/80 border border-pink-200 flex sm:hidden items-center justify-center text-pink-600 text-sm shadow-2xs shrink-0">
                                <i class="ph-duotone ph-chart-line-up"></i>
                            </div>
                        </div>
                        <h3 class="text-[clamp(0.84rem,3.9vw,1.1rem)] sm:text-2xl font-black text-noir tracking-tight sm:tracking-normal tabular-nums whitespace-nowrap leading-tight mt-1.5 sm:mt-1"><?= $moneda . number_format($admin_ventas_semana, 2); ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5 truncate">Equiv: $<?= number_format($admin_ventas_semana / $tasa_cambio, 2); ?> USD</p>
                        <div class="flex items-center flex-wrap gap-1 sm:gap-1.5 mt-2">
                            <span class="text-[10px] sm:text-xs font-bold px-1.5 sm:px-2 py-0.5 rounded-md flex items-center gap-0.5 sm:gap-1 <?= $crecimiento_semana >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'; ?>">
                                <i class="ph-bold <?= $crecimiento_semana >= 0 ? 'ph-trend-up' : 'ph-trend-down'; ?>"></i>
                                <?= ($crecimiento_semana >= 0 ? '+' : '') . number_format($crecimiento_semana, 1); ?>%
                            </span>
                            <span class="text-[10px] sm:text-[11px] text-zinc-500 whitespace-nowrap">vs previa</span>
                        </div>
                    </div>
                    <div class="hidden sm:flex w-11 h-11 rounded-2xl bg-pink-100/80 border border-pink-200 items-center justify-center text-pink-600 text-xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-chart-line-up"></i>
                    </div>
                </div>
            </div>

            <!-- Ventas del Mes -->
            <div class="frosted-card rounded-2xl p-3 sm:p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow min-w-0">
                <div class="sm:flex sm:justify-between sm:items-start sm:gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-1 min-h-[28px] sm:min-h-0 sm:block">
                            <span class="text-[9.5px] min-[390px]:text-[10px] sm:text-[11px] uppercase font-bold text-rose-800 tracking-normal sm:tracking-wider leading-tight">Ventas del Mes</span>
                            <div class="w-7 h-7 rounded-lg bg-amber-100/80 border border-amber-200 flex sm:hidden items-center justify-center text-amber-700 text-sm shadow-2xs shrink-0">
                                <i class="ph-duotone ph-calendar-check"></i>
                            </div>
                        </div>
                        <h3 class="text-[clamp(0.84rem,3.9vw,1.1rem)] sm:text-2xl font-black text-rose-700 tracking-tight sm:tracking-normal tabular-nums whitespace-nowrap leading-tight mt-1.5 sm:mt-1"><?= $moneda . number_format($admin_ventas_mes, 2); ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5 truncate">Equiv: $<?= number_format($admin_ventas_mes / $tasa_cambio, 2); ?> USD</p>
                        <div class="flex items-center flex-wrap gap-1 sm:gap-1.5 mt-2">
                            <span class="text-[10px] sm:text-xs font-bold px-1.5 sm:px-2 py-0.5 rounded-md flex items-center gap-0.5 sm:gap-1 <?= $crecimiento_mes >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700'; ?>">
                                <i class="ph-bold <?= $crecimiento_mes >= 0 ? 'ph-trend-up' : 'ph-trend-down'; ?>"></i>
                                <?= ($crecimiento_mes >= 0 ? '+' : '') . number_format($crecimiento_mes, 1); ?>%
                            </span>
                            <span class="text-[10px] sm:text-[11px] text-zinc-500 whitespace-nowrap"><?= $admin_tickets_mes; ?> tickets</span>
                        </div>
                    </div>
                    <div class="hidden sm:flex w-11 h-11 rounded-2xl bg-amber-100/80 border border-amber-200 items-center justify-center text-amber-700 text-xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-calendar-check"></i>
                    </div>
                </div>
            </div>

            <!-- Cuentas por Cobrar (Créditos / Fiados) -->
            <a href="creditos.php" class="frosted-card rounded-2xl p-3 sm:p-5 shadow-xs border <?= $admin_cred_vencidos > 0 ? 'border-red-300 bg-red-50/30' : 'border-amber-200/90' ?> hover:shadow-md transition-shadow block min-w-0">
                <div class="sm:flex sm:justify-between sm:items-start sm:gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-1 min-h-[28px] sm:min-h-0 sm:block">
                            <span class="text-[9.5px] min-[390px]:text-[10px] sm:text-[11px] uppercase font-bold text-amber-900 tracking-normal sm:tracking-wider leading-tight">Por Cobrar (Fiado)</span>
                            <div class="w-7 h-7 rounded-lg <?= $admin_cred_vencidos > 0 ? 'bg-red-100 border-red-200 text-red-600' : 'bg-amber-100 border-amber-200 text-amber-700' ?> border flex sm:hidden items-center justify-center text-sm shadow-2xs shrink-0">
                                <i class="ph-duotone ph-hand-coins"></i>
                            </div>
                        </div>
                        <h3 class="text-[clamp(0.84rem,3.9vw,1.1rem)] sm:text-2xl font-black text-amber-800 tracking-tight sm:tracking-normal tabular-nums whitespace-nowrap leading-tight mt-1.5 sm:mt-1"><?= $moneda . number_format($admin_por_cobrar, 2); ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5 truncate">Equiv: $<?= number_format($admin_por_cobrar / $tasa_cambio, 2); ?> USD</p>
                        <div class="flex items-center gap-1 sm:gap-1.5 mt-2 flex-wrap">
                            <span class="text-[10px] sm:text-[11px] font-bold text-amber-800 bg-amber-100 px-1.5 sm:px-2 py-0.5 rounded-md whitespace-nowrap">
                                <?= $admin_cred_pendientes; ?> pend.
                            </span>
                            <?php if ($admin_cred_vencidos > 0): ?>
                                <span class="text-[10px] sm:text-[11px] font-bold text-red-700 bg-red-100 px-1.5 sm:px-2 py-0.5 rounded-md whitespace-nowrap">
                                    <?= $admin_cred_vencidos; ?> atrasado(s)
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="hidden sm:flex w-11 h-11 rounded-2xl <?= $admin_cred_vencidos > 0 ? 'bg-red-100 border-red-200 text-red-600' : 'bg-amber-100 border-amber-200 text-amber-700' ?> border items-center justify-center text-xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-hand-coins"></i>
                    </div>
                </div>
            </a>

            <!-- Valor del Inventario en Dinero -->
            <div class="col-span-2 xl:col-span-1 frosted-card rounded-2xl p-5 shadow-xs border border-rose-200/80 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[11px] uppercase font-bold text-rose-800 tracking-wider">Valor Inventario</span>
                        <h3 class="text-2xl font-black text-noir mt-1"><?= $moneda . number_format($valor_inventario_total, 2); ?></h3>
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Equiv: $<?= number_format($valor_inventario_total / $tasa_cambio, 2); ?> USD</p>
                        <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                            <span class="text-[11px] font-bold text-amber-700 bg-amber-100 px-2 py-0.5 rounded-md">
                                <?= $total_articulos_bajos; ?> bajos
                            </span>
                            <span class="text-[11px] font-bold text-rose-700 bg-rose-100 px-2 py-0.5 rounded-md">
                                <?= $total_articulos_agotados; ?> agotados
                            </span>
                        </div>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-purple-100/80 border border-purple-200 flex items-center justify-center text-purple-700 text-xl shadow-xs flex-shrink-0">
                        <i class="ph-duotone ph-archive"></i>
                    </div>
                </div>
            </div>

        </div>

        <!-- 2. GANANCIAS REALES (DIARIO / MENSUAL / ANUAL) -->
        <section id="panel-ganancias-admin" class="frosted-card rounded-3xl p-5 sm:p-6 shadow-sm border border-rose-200/80 space-y-5">

            <!-- Cabecera + Selector de Período + Exportar -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-rose-100">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-100/90 border border-emerald-200 text-emerald-700 flex items-center justify-center text-2xl shrink-0">
                        <i class="ph-duotone ph-chart-bar"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-serif text-lg sm:text-xl font-bold text-noir">Ganancias Reales</h3>
                            <span id="gan-etiqueta-periodo" class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[11px] font-extrabold">
                                <?= htmlspecialchars($ganancias_inicial['etiqueta_periodo']) ?>
                            </span>
                        </div>
                        <p class="text-xs text-zinc-500 font-medium">Ventas netas menos costo real de mercadería (diario, mensual y anual)</p>
                    </div>
                </div>

                <!-- Controles: Pestañas Diario / Mensual / Anual + Selector + Exportar -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex p-1 rounded-xl bg-rose-50 border border-rose-200/80 text-xs font-bold">
                        <button type="button" data-gan-tab="diario" onclick="cambiarPeriodoGanancias('diario')" class="gan-tab-btn px-3 py-1.5 rounded-lg text-zinc-600 hover:text-rose-700 transition-all cursor-pointer">
                            Diario
                        </button>
                        <button type="button" data-gan-tab="mensual" onclick="cambiarPeriodoGanancias('mensual')" class="gan-tab-btn px-3 py-1.5 rounded-lg bg-rose-600 text-white shadow-xs transition-all cursor-pointer">
                            Mensual
                        </button>
                        <button type="button" data-gan-tab="anual" onclick="cambiarPeriodoGanancias('anual')" class="gan-tab-btn px-3 py-1.5 rounded-lg text-zinc-600 hover:text-rose-700 transition-all cursor-pointer">
                            Anual
                        </button>
                    </div>

                    <!-- Pickers según período -->
                    <input type="date" id="gan-picker-fecha" value="<?= htmlspecialchars($hoy) ?>" onchange="cargarGananciasDashboard()" class="hidden h-9 px-2.5 rounded-xl bg-white border border-rose-200 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">

                    <input type="month" id="gan-picker-mes" value="<?= htmlspecialchars(date('Y-m')) ?>" onchange="cargarGananciasDashboard()" class="h-9 px-2.5 rounded-xl bg-white border border-rose-200 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">

                    <select id="gan-picker-anio" onchange="cargarGananciasDashboard()" class="hidden h-9 px-3 pr-7 rounded-xl bg-white border border-rose-200 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                        <?php foreach ($ganancias_inicial['anios_disponibles'] as $an): ?>
                            <option value="<?= $an ?>" <?= $an == intval(date('Y')) ? 'selected' : '' ?>><?= $an ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button type="button" onclick="exportarGananciasExcel()" class="h-9 px-3 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold text-xs flex items-center gap-1.5 shadow-2xs transition-all cursor-pointer whitespace-nowrap">
                        <i class="ph-bold ph-file-xls text-base text-rose-600"></i>
                        <span>Exportar</span>
                    </button>
                </div>
            </div>

            <!-- 5 KPIs Financieros del Período (Ventas - Costo - Regalías - Mermas = Ganancia Real Neta) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="p-3.5 rounded-2xl bg-white border border-rose-100 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-400 block">Ventas Facturadas</span>
                    <p id="gan-kpi-ingresos" class="text-lg font-black text-noir mt-0.5">C$ <?= number_format($ganancias_inicial['ingresos'], 2) ?></p>
                    <p id="gan-kpi-tickets" class="text-[10px] text-zinc-500 mt-0.5"><?= $ganancias_inicial['tickets'] ?> factura(s) · <?= $ganancias_inicial['unidades_totales'] ?> uds</p>
                </div>

                <div class="p-3.5 rounded-2xl bg-white border border-rose-100 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-400 block">Costo de lo Vendido</span>
                    <p id="gan-kpi-costo" class="text-lg font-black text-zinc-700 mt-0.5">- C$ <?= number_format($ganancias_inicial['costo_mercaderia'], 2) ?></p>
                    <p id="gan-kpi-compras" class="text-[10px] text-zinc-500 mt-0.5">Compras: C$ <?= number_format($ganancias_inicial['inversion_compras'], 2) ?></p>
                </div>

                <a href="regalias.php" class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200/80 hover:border-amber-300 shadow-2xs transition-colors block">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-900">Regalías y Muestras</span>
                        <i class="ph-bold ph-gift text-amber-600 text-xs"></i>
                    </div>
                    <p id="gan-kpi-regalias" class="text-lg font-black text-amber-800 mt-0.5">- C$ <?= number_format($ganancias_inicial['costo_regalias'], 2) ?></p>
                    <p id="gan-kpi-regalias-det" class="text-[10px] text-amber-900/80 mt-0.5 truncate"><?= $ganancias_inicial['regalias_unidades'] ?> uds (<?= $ganancias_inicial['regalias_en_venta'] ?> venta · <?= $ganancias_inicial['regalias_sin_venta'] ?> directo)</p>
                </a>

                <div onclick="cambiarSubtabGanancias('mermas')" title="Clic para ver el detalle de perfumes dañados, probadores o vencidos" class="p-3.5 rounded-2xl bg-red-50/60 border border-red-200/80 hover:border-red-400 shadow-2xs transition-colors block group cursor-pointer">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-red-800">Mermas y Daños</span>
                        <a href="inventario.php?merma=1" onclick="event.stopPropagation()" class="text-[9px] font-extrabold text-red-700 bg-red-100 hover:bg-red-600 hover:text-white px-1.5 py-0.2 rounded transition-colors">+ Registrar</a>
                    </div>
                    <p id="gan-kpi-mermas" class="text-lg font-black text-red-700 mt-0.5">- C$ <?= number_format($ganancias_inicial['costo_mermas'], 2) ?></p>
                    <p id="gan-kpi-mermas-det" class="text-[10px] text-red-800/80 mt-0.5 truncate"><?= $ganancias_inicial['mermas_unidades'] ?> uds (daño / probador)</p>
                </div>

                <div class="p-3.5 rounded-2xl bg-emerald-50/80 border border-emerald-200/90 shadow-2xs">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-900">Ganancia Real Neta</span>
                        <span id="gan-kpi-margen" class="px-1.5 py-0.2 rounded-md bg-emerald-100 text-emerald-800 font-black text-[10px]"><?= number_format($ganancias_inicial['margen_pct'], 1) ?>%</span>
                    </div>
                    <p id="gan-kpi-neta" class="text-lg font-black <?= $ganancias_inicial['ganancia_neta'] >= 0 ? 'text-emerald-700' : 'text-red-600' ?> mt-0.5">C$ <?= number_format($ganancias_inicial['ganancia_neta'], 2) ?></p>
                    <p id="gan-kpi-neta-usd" class="text-[10px] text-emerald-800/85 font-semibold mt-0.5">Equiv: $<?= number_format($ganancias_inicial['ganancia_neta'] / $tasa_cambio, 2) ?> USD</p>
                </div>
            </div>

            <!-- Aviso discreto si existen ventas sin costo registrado -->
            <div id="gan-aviso-sin-costo" class="<?= $ganancias_inicial['items_sin_costo'] > 0 ? '' : 'hidden' ?> px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-900 text-xs flex items-center justify-between gap-2 flex-wrap">
                <span class="flex items-center gap-1.5">
                    <i class="ph-bold ph-info text-amber-600 text-sm shrink-0"></i>
                    <span id="gan-aviso-sin-costo-txt">Hay <strong><?= $ganancias_inicial['items_sin_costo'] ?></strong> producto(s) vendido(s) en este período sin costo de compra registrado; al surtirlos en Compras el margen será 100% exacto.</span>
                </span>
                <a href="compras.php" class="font-bold text-amber-900 underline hover:text-rose-700 whitespace-nowrap">Ir a Compras</a>
            </div>

            <!-- Gráfica Comparativa + Desglose por Perfume -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Gráfica Ventas vs Ganancia (6 cols) -->
                <div class="lg:col-span-6 p-4 rounded-2xl bg-white border border-rose-100 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2 mb-3 flex-wrap">
                        <div>
                            <h4 class="text-xs font-extrabold uppercase tracking-wider text-noir">Ventas vs Ganancia</h4>
                            <p id="gan-subtitulo-grafica" class="text-[11px] text-zinc-500"><?= htmlspecialchars($ganancias_inicial['subtitulo_grafica']) ?></p>
                        </div>
                        <div class="flex items-center gap-3 text-[10px] font-bold">
                            <span class="inline-flex items-center gap-1 text-rose-700"><span class="w-2.5 h-2.5 rounded-xs bg-rose-400"></span> Ventas</span>
                            <span class="inline-flex items-center gap-1 text-emerald-700"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500"></span> Ganancia</span>
                        </div>
                    </div>

                    <div id="gan-grafica-barras" class="h-52 flex items-end justify-between gap-1.5 sm:gap-2 pt-6 px-1">
                        <!-- Renderizado inicial y dinámico por JS -->
                    </div>
                </div>

                <!-- Tabla Detalle: Pestaña Ganancia por Perfume / Mermas y Daños (6 cols) -->
                <div class="lg:col-span-6 rounded-2xl bg-white border border-rose-100 overflow-hidden flex flex-col">
                    <div class="px-3.5 py-2.5 border-b border-rose-100 bg-rose-50/40 flex items-center justify-between gap-2 flex-wrap">
                        <div class="inline-flex p-0.5 rounded-xl bg-white border border-rose-200/80 text-[11px] font-bold">
                            <button type="button" id="gan-subtab-btn-prods" onclick="cambiarSubtabGanancias('prods')" class="px-2.5 py-1 rounded-lg bg-rose-600 text-white shadow-2xs transition-all cursor-pointer">
                                Ganancia por Perfume
                            </button>
                            <button type="button" id="gan-subtab-btn-mermas" onclick="cambiarSubtabGanancias('mermas')" class="px-2.5 py-1 rounded-lg text-zinc-600 hover:text-red-700 transition-all cursor-pointer flex items-center gap-1">
                                <span>Mermas / Daños</span>
                                <span id="gan-badge-count-mermas" class="px-1.5 py-0.2 rounded-full bg-red-100 text-red-700 text-[9px] font-black"><?= count($ganancias_inicial['detalle_mermas'] ?? []) ?></span>
                            </button>
                        </div>
                        <a href="inventario.php?merma=1" class="text-[10px] font-bold text-red-600 hover:text-red-700 hover:underline whitespace-nowrap">+ Registrar merma</a>
                    </div>

                    <!-- Subtabla 1: Ganancia por Perfume -->
                    <div id="gan-panel-subtab-prods" class="overflow-x-auto max-h-60 overflow-y-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="sticky top-0 bg-white border-b border-rose-100 text-[10px] uppercase font-bold text-rose-900">
                                <tr>
                                    <th class="py-2 px-3">Perfume</th>
                                    <th class="py-2 px-2 text-center">Uds.</th>
                                    <th class="py-2 px-2 text-right">Venta</th>
                                    <th class="py-2 px-2 text-right">Costo</th>
                                    <th class="py-2 px-3 text-right">Ganancia</th>
                                </tr>
                            </thead>
                            <tbody id="gan-tbody-productos" class="divide-y divide-rose-100/70">
                                <!-- Renderizado inicial y dinámico por JS -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Subtabla 2: Detalle de Mermas, Daños y Probadores -->
                    <div id="gan-panel-subtab-mermas" class="hidden overflow-x-auto max-h-60 overflow-y-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="sticky top-0 bg-white border-b border-red-100 text-[10px] uppercase font-bold text-red-900">
                                <tr>
                                    <th class="py-2 px-3">Perfume / Motivo</th>
                                    <th class="py-2 px-2 text-center">Tipo</th>
                                    <th class="py-2 px-2 text-center">Uds.</th>
                                    <th class="py-2 px-3 text-right">Pérdida</th>
                                </tr>
                            </thead>
                            <tbody id="gan-tbody-mermas" class="divide-y divide-rose-100/70">
                                <!-- Renderizado inicial y dinámico por JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </section>

        <!-- 3. ALERTAS DE STOCK BAJO / AGOTADO & CUENTAS POR COBRAR -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Productos Bajos de Stock y Agotados (7 cols) -->
            <div id="seccion-stock-bajo" class="lg:col-span-7 frosted-card rounded-3xl p-6 shadow-sm border border-rose-200/80 flex flex-col justify-between scroll-mt-24 transition-all duration-500">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rose-100 gap-2 flex-wrap">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center text-xl shrink-0">
                                <i class="ph-duotone ph-warning-circle"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="font-serif text-lg font-bold text-noir">Productos Bajos de Stock</h3>
                                    <?php if ($total_articulos_agotados > 0): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-extrabold"><?= $total_articulos_agotados ?> agotado(s)</span>
                                    <?php endif; ?>
                                    <?php if ($total_articulos_bajos > 0): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold"><?= $total_articulos_bajos ?> bajo(s)</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-rose-700 font-medium">Perfumes y variantes agotados o por debajo de su mínimo</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 text-xs font-bold">
                            <a href="compras.php" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white shadow-xs transition-all flex items-center gap-1">
                                <i class="ph-bold ph-plus"></i> Surtir
                            </a>
                            <a href="inventario.php" class="text-rose-600 hover:text-rose-700 hover:underline">Inventario</a>
                        </div>
                    </div>

                    <div class="space-y-2.5 max-h-[360px] overflow-y-auto pr-1">
                        <?php if (!empty($lista_stock_bajo)): ?>
                            <?php foreach ($lista_stock_bajo as $sb):
                                $sAct = intval($sb['stock_actual']);
                                $sMin = intval($sb['stock_minimo']);
                                $sMax = max(intval($sb['stock_maximo']), $sMin * 2, 10);
                                $esAgotado = ($sAct <= 0);
                                $pctBarra = $esAgotado ? 0 : min(100, max(6, round(($sAct / $sMax) * 100)));
                                $imgSb = resolverUrlImagen($sb['imagen_url']);
                            ?>
                                <div class="p-3 rounded-2xl bg-white border <?= $esAgotado ? 'border-red-200 bg-red-50/20' : 'border-amber-200/80' ?> shadow-2xs flex items-center justify-between gap-3 hover:border-rose-300 transition-all">
                                    <div class="flex items-center gap-3 min-w-0 flex-1">
                                        <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-100 overflow-hidden flex items-center justify-center shrink-0">
                                            <?php if ($imgSb): ?>
                                                <img src="<?= $imgSb ?>" alt="<?= htmlspecialchars($sb['nombre']) ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <i class="ph-duotone ph-drop text-rose-400 text-lg"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5">
                                                <h4 class="font-bold text-noir text-xs truncate" title="<?= htmlspecialchars($sb['nombre']) ?>"><?= htmlspecialchars($sb['nombre']) ?></h4>
                                                <?php if (!empty($sb['es_variante'])): ?>
                                                    <span class="px-1.5 py-0.2 rounded bg-rose-100 text-rose-700 text-[9px] font-bold uppercase shrink-0">Var.</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex items-center gap-2 mt-1">
                                                <span class="text-[10px] font-mono text-zinc-400 truncate"><?= htmlspecialchars($sb['sku'] ?: 'S/N') ?></span>
                                                <div class="w-20 h-1.5 bg-zinc-100 rounded-full overflow-hidden shrink-0">
                                                    <div class="h-full rounded-full <?= $esAgotado ? 'bg-red-500' : 'bg-amber-500' ?>" style="width: <?= $pctBarra ?>%"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <div class="text-right">
                                            <span class="inline-block px-2 py-0.5 rounded-lg font-black text-[11px] <?= $esAgotado ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' ?>">
                                                <?= $esAgotado ? 'Agotado (0)' : ($sAct . ' uds') ?>
                                            </span>
                                            <span class="block text-[9px] text-zinc-400 mt-0.5">Mín: <?= $sMin ?></span>
                                        </div>
                                        <a href="compras.php" title="Registrar compra para reponer stock" class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 flex items-center justify-center transition-all">
                                            <i class="ph-bold ph-shopping-bag-open text-sm"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-8 text-center text-xs text-emerald-700 bg-emerald-50/50 rounded-2xl border border-emerald-100">
                                <i class="ph-duotone ph-check-circle text-3xl text-emerald-500 block mb-1"></i>
                                <strong>¡Inventario saludable!</strong> Todos tus perfumes y variantes están por encima de su stock mínimo.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Cuentas por Cobrar / Próximos Pagos (5 cols) -->
            <div class="lg:col-span-5 frosted-card rounded-3xl p-6 shadow-sm border border-amber-200/80 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-amber-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl">
                                <i class="ph-duotone ph-hand-coins"></i>
                            </div>
                            <div>
                                <h3 class="font-serif text-lg font-bold text-noir">Cuentas por Cobrar</h3>
                                <p class="text-xs text-rose-700 font-medium">Créditos activos y fechas de pago vencidas</p>
                            </div>
                        </div>
                        <a href="creditos.php" class="text-xs font-bold text-rose-600 hover:text-rose-700 hover:underline">Ver todos</a>
                    </div>

                    <div class="space-y-2.5">
                        <?php if (!empty($lista_creditos_alerta)): ?>
                            <?php foreach ($lista_creditos_alerta as $ca):
                                $esVenc = (!empty($ca['fecha_proximo_pago']) && $ca['fecha_proximo_pago'] < $hoy);
                                $telWa  = preg_replace('/\D+/', '', $ca['cliente_telefono'] ?? '');
                                if (strlen($telWa) === 8) $telWa = '505' . $telWa;
                                $msgWa  = rawurlencode("Hola {$ca['cliente_nombre']}, le saludamos de Perfumería Garagon. Le recordamos su saldo pendiente de C$ " . number_format(floatval($ca['saldo_pendiente']), 2) . " de la factura #{$ca['numero_factura']}. ¡Gracias!");
                            ?>
                                <div class="p-3 rounded-2xl bg-white border <?= $esVenc ? 'border-red-200 bg-red-50/20' : 'border-amber-200/70' ?> shadow-2xs flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-xs text-noir truncate"><?= htmlspecialchars($ca['cliente_nombre']); ?></span>
                                            <?php if ($esVenc): ?>
                                                <span class="text-[9px] uppercase font-bold bg-red-100 text-red-700 px-2 py-0.5 rounded-full">Atrasado</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-[10px] text-zinc-500 mt-0.5">
                                            #<?= htmlspecialchars($ca['numero_factura']); ?> · Pago: <?= !empty($ca['fecha_proximo_pago']) ? date('d/m/Y', strtotime($ca['fecha_proximo_pago'])) : 'Flexible'; ?>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="font-black text-xs text-rose-700">C$ <?= number_format(floatval($ca['saldo_pendiente']), 2); ?></span>
                                        <?php if ($telWa !== ''): ?>
                                            <a href="https://wa.me/<?= $telWa ?>?text=<?= $msgWa ?>" target="_blank" title="Enviar recordatorio por WhatsApp" class="w-7 h-7 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 flex items-center justify-center transition-all">
                                                <i class="ph-bold ph-whatsapp-logo text-xs"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-5 text-center text-xs text-emerald-700 bg-emerald-50/50 rounded-2xl border border-emerald-100">
                                <i class="ph-bold ph-check-circle mr-1"></i> No hay cuentas al crédito pendientes en este momento.
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($compras_pendientes)): ?>
                        <div class="mt-4 pt-3 border-t border-rose-100">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[10px] uppercase font-extrabold text-zinc-500 tracking-wider">Compras Pendientes (<?= count($compras_pendientes) ?>)</span>
                                <a href="compras.php" class="text-[11px] font-bold text-rose-600 hover:underline">Ver compras</a>
                            </div>
                            <div class="space-y-1.5">
                                <?php foreach ($compras_pendientes as $cp): ?>
                                    <div class="p-2 rounded-xl bg-rose-50/40 border border-rose-100 flex items-center justify-between text-[11px]">
                                        <span class="font-bold text-noir"><?= htmlspecialchars($cp['numero_orden']); ?> · <?= htmlspecialchars($cp['proveedor_nombre'] ?: 'Proveedor'); ?></span>
                                        <span class="font-black text-noir">C$ <?= number_format($cp['total'], 2); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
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
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Equiv: $<?= number_format($vendedor_total_hoy / $tasa_cambio, 2); ?> USD</p>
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
                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Promedio: C$ <?= number_format($vendedor_ticket_prom, 2); ?> / ticket</p>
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
                            <?= $caja_activa ? ('≈ $' . number_format($caja_saldo_actual / $tasa_cambio, 2) . ' USD') : 'Turno no iniciado'; ?>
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
                                    <span class="block text-sm font-black text-noir mt-0.5">C$ <?= number_format($caja_monto_inicial, 2); ?></span>
                                </div>
                                <div class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-100">
                                    <span class="block text-[10px] uppercase font-bold text-emerald-700">Cobrado en Efectivo</span>
                                    <span class="block text-sm font-black text-emerald-700 mt-0.5">+C$ <?= number_format($caja_ventas_efectivo, 2); ?></span>
                                </div>
                                <div class="p-3 rounded-xl bg-pink-50/50 border border-pink-100">
                                    <span class="block text-[10px] uppercase font-bold text-pink-700">Tarjetas / Otros</span>
                                    <span class="block text-sm font-black text-pink-700 mt-0.5">+C$ <?= number_format($caja_ventas_otros, 2); ?></span>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-xl bg-gradient-to-r from-rose-600 to-pink-600 text-white flex items-center justify-between shadow-md shadow-rose-300">
                                <div>
                                    <span class="block text-[10px] uppercase font-bold tracking-wider text-rose-100">Total Efectivo en Gaveta</span>
                                    <span class="text-xl font-black">C$ <?= number_format($caja_saldo_actual, 2); ?></span>
                                </div>
                                <span class="text-xs font-bold text-rose-100">≈ $<?= number_format($caja_saldo_actual / $tasa_cambio, 2); ?> USD</span>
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

                        <!-- Créditos y Abonos -->
                        <a href="creditos.php" class="p-4 rounded-2xl bg-white border border-rose-200/80 hover:border-rose-300 hover:bg-rose-50/50 shadow-2xs transition-all active:scale-95 flex flex-col justify-between group">
                            <i class="ph-duotone ph-hand-coins text-2xl text-amber-600 mb-2 group-hover:scale-110 transition-transform"></i>
                            <div>
                                <h4 class="font-bold text-noir text-sm">Créditos y Abonos</h4>
                                <p class="text-[10px] text-zinc-400 mt-0.5">Registrar abonos y saldos</p>
                            </div>
                        </a>

                        <!-- Directorio de Clientes -->
                        <a href="clientes.php" class="p-4 rounded-2xl bg-white border border-rose-200/80 hover:border-rose-300 hover:bg-rose-50/50 shadow-2xs transition-all active:scale-95 flex flex-col justify-between group">
                            <i class="ph-duotone ph-address-book text-2xl text-rose-600 mb-2 group-hover:scale-110 transition-transform"></i>
                            <div>
                                <h4 class="font-bold text-noir text-sm">Clientes</h4>
                                <p class="text-[10px] text-zinc-400 mt-0.5">Directorio y estados de cuenta</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

        </div>

        <!-- 3. ALERTAS DE STOCK CRÍTICO (PISO DE VENTA) & MIS VENTAS RECIENTES -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Alertas de Stock Crítico (5 cols) -->
            <div id="seccion-stock-bajo" class="lg:col-span-5 frosted-card rounded-3xl p-6 shadow-sm border border-amber-200/70 bg-gradient-to-b from-white to-amber-50/20 flex flex-col justify-between scroll-mt-24 transition-all duration-500">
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
                                            <p class="text-[10px] text-zinc-400 mt-0.5">SKU: <?= htmlspecialchars($sc['sku'] ?: 'S/N'); ?> · C$ <?= number_format($sc['precio_venta'], 2); ?></p>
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
                                            C$ <?= number_format($mv['total'], 2); ?>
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

<!-- SweetAlert2 para bienvenida + Panel Interactivo de Ganancias (Admin) -->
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
        <?php if ($es_admin): ?>
        renderizarGananciasDashboard(<?= json_encode($ganancias_inicial, JSON_UNESCAPED_UNICODE) ?>);
        <?php endif; ?>
    });

    <?php if ($es_admin): ?>
    let ganPeriodoActual = 'mensual';
    const GAN_TASA_CAMBIO = <?= json_encode(floatval($tasa_cambio)) ?>;

    function fmtCordobas(n) {
        return 'C$ ' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escaparHtmlGan(str) {
        return String(str || '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }

    function cambiarPeriodoGanancias(periodo) {
        ganPeriodoActual = periodo;
        document.querySelectorAll('.gan-tab-btn').forEach(btn => {
            const activo = btn.dataset.ganTab === periodo;
            btn.className = activo
                ? 'gan-tab-btn px-3 py-1.5 rounded-lg bg-rose-600 text-white shadow-xs transition-all cursor-pointer'
                : 'gan-tab-btn px-3 py-1.5 rounded-lg text-zinc-600 hover:text-rose-700 transition-all cursor-pointer';
        });

        document.getElementById('gan-picker-fecha')?.classList.toggle('hidden', periodo !== 'diario');
        document.getElementById('gan-picker-mes')?.classList.toggle('hidden', periodo !== 'mensual');
        document.getElementById('gan-picker-anio')?.classList.toggle('hidden', periodo !== 'anual');

        cargarGananciasDashboard();
    }

    function construirQueryGanancias(accion = 'resumen') {
        const params = new URLSearchParams({
            accion: accion,
            periodo: ganPeriodoActual,
            fecha: document.getElementById('gan-picker-fecha')?.value || '',
            mes: document.getElementById('gan-picker-mes')?.value || '',
            anio: document.getElementById('gan-picker-anio')?.value || ''
        });
        return `${window.APP_BASE || ''}/controllers/dashboard_ganancias.php?${params.toString()}`;
    }

    async function cargarGananciasDashboard() {
        const panel = document.getElementById('panel-ganancias-admin');
        if (panel) panel.classList.add('opacity-70');
        try {
            const res = await fetch(construirQueryGanancias('resumen'));
            const json = await res.json();
            if (json && json.status === 'success' && json.data) {
                renderizarGananciasDashboard(json.data);
            }
        } catch (err) {
            console.error('Error cargando ganancias:', err);
        } finally {
            if (panel) panel.classList.remove('opacity-70');
        }
    }

    function seleccionarBarraGanancia(clave) {
        if (!clave) return;
        if (ganPeriodoActual === 'diario') {
            const el = document.getElementById('gan-picker-fecha');
            if (el) { el.value = clave; cargarGananciasDashboard(); }
        } else if (ganPeriodoActual === 'mensual') {
            const el = document.getElementById('gan-picker-mes');
            if (el) { el.value = clave; cargarGananciasDashboard(); }
        } else if (ganPeriodoActual === 'anual') {
            const elMes = document.getElementById('gan-picker-mes');
            if (elMes) elMes.value = clave;
            cambiarPeriodoGanancias('mensual');
        }
    }

    function renderizarGananciasDashboard(d) {
        const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

        setTxt('gan-etiqueta-periodo', d.etiqueta_periodo || '');
        setTxt('gan-subtitulo-grafica', d.subtitulo_grafica || '');
        setTxt('gan-kpi-ingresos', fmtCordobas(d.ingresos));
        setTxt('gan-kpi-tickets', `${d.tickets || 0} factura(s) · ${d.unidades_totales || 0} uds`);
        setTxt('gan-kpi-costo', '- ' + fmtCordobas(d.costo_mercaderia));
        setTxt('gan-kpi-compras', `Compras: ${fmtCordobas(d.inversion_compras)}`);

        setTxt('gan-kpi-regalias', '- ' + fmtCordobas(d.costo_regalias || 0));
        setTxt('gan-kpi-regalias-det', `${d.regalias_unidades || 0} uds (${d.regalias_en_venta || 0} venta · ${d.regalias_sin_venta || 0} directo)`);

        setTxt('gan-kpi-mermas', '- ' + fmtCordobas(d.costo_mermas || 0));
        setTxt('gan-kpi-mermas-det', `${d.mermas_unidades || 0} uds (daño / probador)`);

        const elNeta = document.getElementById('gan-kpi-neta');
        if (elNeta) {
            elNeta.textContent = fmtCordobas(d.ganancia_neta);
            elNeta.className = `text-lg font-black mt-0.5 ${(d.ganancia_neta || 0) >= 0 ? 'text-emerald-700' : 'text-red-600'}`;
        }
        const usd = GAN_TASA_CAMBIO > 0 ? ((d.ganancia_neta || 0) / GAN_TASA_CAMBIO) : 0;
        setTxt('gan-kpi-neta-usd', `Equiv: $${usd.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} USD`);
        setTxt('gan-kpi-margen', `${Number(d.margen_pct || 0).toFixed(1)}%`);

        const aviso = document.getElementById('gan-aviso-sin-costo');
        const avisoTxt = document.getElementById('gan-aviso-sin-costo-txt');
        if (aviso && avisoTxt) {
            if ((d.items_sin_costo || 0) > 0) {
                aviso.classList.remove('hidden');
                avisoTxt.innerHTML = `Hay <strong>${d.items_sin_costo}</strong> producto(s) vendido(s) en este período sin costo de compra registrado; al surtirlos en Compras el margen será 100% exacto.`;
            } else {
                aviso.classList.add('hidden');
            }
        }

        // Gráfica de barras dobles (Ventas vs Ganancia)
        const contGraf = document.getElementById('gan-grafica-barras');
        if (contGraf) {
            const maxVal = Math.max(Number(d.max_barra || 1), 1);
            const serie = Array.isArray(d.serie) ? d.serie : [];
            contGraf.innerHTML = serie.map(p => {
                const hV = p.ventas > 0 ? Math.max(8, Math.round((p.ventas / maxVal) * 100)) : 4;
                const hG = p.ganancia > 0 ? Math.max(8, Math.round((p.ganancia / maxVal) * 100)) : 4;
                const clsDest = p.destacado ? 'font-black text-rose-700' : 'font-semibold text-zinc-500';
                return `
                    <div onclick="seleccionarBarraGanancia('${escaparHtmlGan(p.clave)}')" title="Clic para ver ${escaparHtmlGan(p.etiqueta)}"
                         class="flex-1 flex flex-col items-center gap-1.5 h-full justify-end group cursor-pointer relative min-w-0">
                        <div class="w-full flex items-end justify-center gap-0.5 sm:gap-1 h-full">
                            <div class="w-1/2 max-w-[16px] ${p.destacado ? 'bg-rose-500' : 'bg-rose-300/80 group-hover:bg-rose-400'} rounded-t-md transition-all" style="height:${hV}%;"></div>
                            <div class="w-1/2 max-w-[16px] ${p.destacado ? 'bg-emerald-600' : 'bg-emerald-400/85 group-hover:bg-emerald-500'} rounded-t-md transition-all" style="height:${hG}%;"></div>
                        </div>
                        <span class="text-[9px] sm:text-[10px] ${clsDest} truncate w-full text-center">${escaparHtmlGan(p.etiqueta)}</span>
                        <div class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity absolute -top-2 left-1/2 -translate-x-1/2 -translate-y-full z-20 bg-noir text-white rounded-xl px-2.5 py-1.5 text-[10px] whitespace-nowrap shadow-lg">
                            <p class="font-bold text-rose-200">${escaparHtmlGan(p.etiqueta)}</p>
                            <p>Ventas: <b>${fmtCordobas(p.ventas)}</b></p>
                            ${(p.perdidas || 0) > 0 ? `<p>Regalías/Mermas: <b class="text-amber-300">-${fmtCordobas(p.perdidas)}</b></p>` : ''}
                            <p>Ganancia: <b class="text-emerald-300">${fmtCordobas(p.ganancia)}</b></p>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Tabla de detalle por perfume
        const tbody = document.getElementById('gan-tbody-productos');
        if (tbody) {
            const lista = Array.isArray(d.detalle_productos) ? d.detalle_productos : [];
            if (lista.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="py-10 text-center text-zinc-400 text-xs">
                            No hay ventas completadas registradas en este período.
                        </td>
                    </tr>`;
            } else {
                tbody.innerHTML = lista.map(it => `
                    <tr class="hover:bg-rose-50/35 transition-colors">
                        <td class="py-2 px-3">
                            <p class="font-bold text-noir truncate max-w-[175px]" title="${escaparHtmlGan(it.nombre)}">${escaparHtmlGan(it.nombre)}</p>
                            <span class="text-[9px] font-mono text-zinc-400">${escaparHtmlGan(it.sku)}${it.sin_costo ? ' · <span class="text-amber-700 font-sans font-bold">Sin costo</span>' : ''}</span>
                        </td>
                        <td class="py-2 px-2 text-center font-bold text-zinc-700">${it.unidades}</td>
                        <td class="py-2 px-2 text-right font-semibold text-zinc-700 whitespace-nowrap">${fmtCordobas(it.ventas)}</td>
                        <td class="py-2 px-2 text-right text-zinc-500 whitespace-nowrap">${fmtCordobas(it.costo)}</td>
                        <td class="py-2 px-3 text-right whitespace-nowrap">
                            <span class="font-black ${it.ganancia >= 0 ? 'text-emerald-700' : 'text-red-600'}">${fmtCordobas(it.ganancia)}</span>
                            <span class="block text-[9px] font-bold text-zinc-400">${Number(it.margen || 0).toFixed(1)}%</span>
                        </td>
                    </tr>
                `).join('');
            }
        }

        // Subtabla de Mermas, Daños y Probadores
        const listaMermas = Array.isArray(d.detalle_mermas) ? d.detalle_mermas : [];
        const badgeMermas = document.getElementById('gan-badge-count-mermas');
        if (badgeMermas) badgeMermas.textContent = String(listaMermas.length);

        const tbodyMermas = document.getElementById('gan-tbody-mermas');
        if (tbodyMermas) {
            if (listaMermas.length === 0) {
                tbodyMermas.innerHTML = `
                    <tr>
                        <td colspan="4" class="py-10 text-center text-zinc-400 text-xs">
                            Sin productos dañados, probadores ni vencidos en este período.
                        </td>
                    </tr>`;
            } else {
                tbodyMermas.innerHTML = listaMermas.map(m => {
                    const clsBadge = m.tipo_clave === 'CONSUMO_PROPIO'
                        ? 'bg-amber-100 text-amber-900'
                        : (m.tipo_clave === 'VENCIMIENTO' ? 'bg-zinc-200 text-zinc-800' : 'bg-red-100 text-red-700');
                    return `
                        <tr class="hover:bg-red-50/30 transition-colors">
                            <td class="py-2 px-3">
                                <p class="font-bold text-noir truncate max-w-[190px]" title="${escaparHtmlGan(m.nombre)}">${escaparHtmlGan(m.nombre)}</p>
                                <p class="text-[9px] text-zinc-500 truncate max-w-[190px]" title="${escaparHtmlGan(m.motivo)}">${escaparHtmlGan(m.motivo)} · ${escaparHtmlGan(m.fecha)}</p>
                            </td>
                            <td class="py-2 px-2 text-center whitespace-nowrap">
                                <span class="px-1.5 py-0.5 rounded-md text-[9px] font-extrabold uppercase ${clsBadge}">${escaparHtmlGan(m.tipo_label)}</span>
                            </td>
                            <td class="py-2 px-2 text-center font-bold text-zinc-700">${m.unidades}</td>
                            <td class="py-2 px-3 text-right whitespace-nowrap">
                                <span class="font-black text-red-700">- ${fmtCordobas(m.costo_total)}</span>
                                <span class="block text-[9px] text-zinc-400">${escaparHtmlGan(m.usuario)}</span>
                            </td>
                        </tr>
                    `;
                }).join('');
            }
        }
    }

    function cambiarSubtabGanancias(tab) {
        const esMermas = (tab === 'mermas');
        document.getElementById('gan-panel-subtab-prods')?.classList.toggle('hidden', esMermas);
        document.getElementById('gan-panel-subtab-mermas')?.classList.toggle('hidden', !esMermas);

        const btnP = document.getElementById('gan-subtab-btn-prods');
        const btnM = document.getElementById('gan-subtab-btn-mermas');
        if (btnP) {
            btnP.className = !esMermas
                ? 'px-2.5 py-1 rounded-lg bg-rose-600 text-white shadow-2xs transition-all cursor-pointer'
                : 'px-2.5 py-1 rounded-lg text-zinc-600 hover:text-rose-700 transition-all cursor-pointer';
        }
        if (btnM) {
            btnM.className = esMermas
                ? 'px-2.5 py-1 rounded-lg bg-red-600 text-white shadow-2xs transition-all cursor-pointer flex items-center gap-1'
                : 'px-2.5 py-1 rounded-lg text-zinc-600 hover:text-red-700 transition-all cursor-pointer flex items-center gap-1';
        }
    }

    function exportarGananciasExcel() {
        window.location.href = construirQueryGanancias('exportar');
    }
    <?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>

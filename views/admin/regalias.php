<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
require_once __DIR__ . '/../../config/conexion.php';

date_default_timezone_set('America/Managua');
$tasaCambio = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
$hoy        = date('Y-m-d');
$rol_id     = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin   = ($rol_id === 1 || $rol_id === 3 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');

$tabActiva     = isset($_GET['tab']) && $_GET['tab'] === 'promos' ? 'promos' : 'historial';
$filtroOrigen  = isset($_GET['origen']) ? trim($_GET['origen']) : 'todos';

// Auto-migración segura de columnas de reposición / deudor en regalias (local y hosting)
$chkColRep = @$conn->query("SHOW COLUMNS FROM regalias LIKE 'costo_repuesto'");
if ($chkColRep && $chkColRep->num_rows === 0) {
    @$conn->query("
        ALTER TABLE regalias
            ADD COLUMN costo_repuesto TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
            ADD COLUMN deudor_usuario_id INT(11) NULL DEFAULT NULL AFTER costo_repuesto,
            ADD COLUMN fecha_reposicion DATETIME NULL DEFAULT NULL AFTER deudor_usuario_id
    ");
}

// Administradores activos (para asignar deudor)
$adminsDeudores = [];
$resAdmins = @$conn->query("SELECT id, nombre FROM usuarios WHERE rol_id = 1 AND activo = 1 ORDER BY nombre ASC");
if ($resAdmins) {
    while ($adm = $resAdmins->fetch_assoc()) {
        $adminsDeudores[] = ['id' => intval($adm['id']), 'nombre' => $adm['nombre']];
    }
}

// Verificar si existe una caja abierta (para ofrecer ingreso opcional al marcar reposición)
$uidSesion = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 0));
$hayCajaAbiertaAdmin = false;
$resCajaAb = @$conn->query("
    SELECT c.id
    FROM cajas c
    INNER JOIN usuarios u ON c.usuario_id = u.id
    WHERE c.status = 'ABIERTA' AND (c.usuario_id = {$uidSesion} OR u.rol_id = 1)
    LIMIT 1
");
if ($resCajaAb && $resCajaAb->num_rows > 0) {
    $hayCajaAbiertaAdmin = true;
}

// Resumen de administradores con reposición pendiente (Deudores)
$resumenDeudores = [];
$totalDeudaPendiente = 0.0;
$resDeud = @$conn->query("
    SELECT r.deudor_usuario_id AS id,
           COALESCE(u.nombre, 'Administrador') AS nombre,
           COUNT(r.id) AS total_regalias,
           COALESCE(SUM(r.cantidad), 0) AS total_uds,
           COALESCE(SUM(r.costo_total), 0) AS total_deuda
    FROM regalias r
    INNER JOIN usuarios u ON r.deudor_usuario_id = u.id
    WHERE r.status = 'ACTIVO'
      AND r.deudor_usuario_id IS NOT NULL
      AND COALESCE(r.costo_repuesto, 0) = 0
    GROUP BY r.deudor_usuario_id, u.nombre
    ORDER BY total_deuda DESC, u.nombre ASC
");
if ($resDeud) {
    while ($dRow = $resDeud->fetch_assoc()) {
        $dRow['total_deuda'] = round(floatval($dRow['total_deuda']), 2);
        $totalDeudaPendiente += $dRow['total_deuda'];
        $resumenDeudores[] = $dRow;
    }
}

// KPIs del mes actual (Costo en mercadería excluye regalías cuyo costo ya fue repuesto)
$kpiReg = $conn->query("
    SELECT
        COALESCE(SUM(CASE WHEN status = 'ACTIVO' AND MONTH(fecha) = MONTH('$hoy') AND YEAR(fecha) = YEAR('$hoy') THEN cantidad ELSE 0 END), 0) AS uds_mes,
        COALESCE(SUM(CASE WHEN status = 'ACTIVO' AND origen = 'SIN_VENTA' AND MONTH(fecha) = MONTH('$hoy') AND YEAR(fecha) = YEAR('$hoy') THEN cantidad ELSE 0 END), 0) AS uds_sin_venta_mes,
        COALESCE(SUM(CASE WHEN status = 'ACTIVO' AND COALESCE(costo_repuesto, 0) = 0 AND MONTH(fecha) = MONTH('$hoy') AND YEAR(fecha) = YEAR('$hoy') THEN costo_total ELSE 0 END), 0) AS costo_mes
    FROM regalias
")->fetch_assoc() ?: ['uds_mes' => 0, 'uds_sin_venta_mes' => 0, 'costo_mes' => 0];

$promosActivasCount = intval($conn->query("
    SELECT COUNT(*) AS c FROM promociones_regalias
    WHERE activo = 1 AND (fecha_fin IS NULL OR fecha_fin >= '$hoy')
")->fetch_assoc()['c'] ?? 0);

$descuentosActivosBadge = intval($conn->query("
    SELECT COUNT(*) AS c FROM promociones
    WHERE activo = 1 AND (fecha_fin IS NULL OR fecha_fin >= NOW())
")->fetch_assoc()['c'] ?? 0);

// Catálogo de artículos (productos base + variantes) con imagen y stock para selectores de regalía
$articulosRegalia = [];
$resProdAll = $conn->query("
    SELECT p.id, p.nombre, p.sku, p.stock_actual, p.precio_compra, p.precio_venta, p.imagen_url,
           COALESCE(c.nombre, 'General') AS categoria
    FROM productos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    WHERE p.activo = 1
    ORDER BY CASE WHEN LOWER(COALESCE(c.nombre, '')) IN ('regalías','regalias','muestras','muestra') OR p.precio_venta <= 0 THEN 0 ELSE 1 END, p.nombre ASC
");
$articulosCondicion = [];
if ($resProdAll) {
    while ($p = $resProdAll->fetch_assoc()) {
        $catNorm    = mb_strtolower(trim($p['categoria']), 'UTF-8');
        $esCatReg   = in_array($catNorm, ['regalías', 'regalias', 'muestras', 'muestra'], true) || floatval($p['precio_venta']) <= 0;
        $imgBase    = !empty($p['imagen_url']) ? BASE_PATH . '/' . ltrim($p['imagen_url'], '/') : '';
        $stockBase  = intval($p['stock_actual']);
        $costoBase  = round(floatval($p['precio_compra'] ?? 0), 2);

        $articulosRegalia[] = [
            'key'         => 'prod_' . $p['id'],
            'nombre'      => $p['nombre'],
            'sku'         => $p['sku'] ?: 'S/N',
            'categoria'   => $p['categoria'],
            'label'       => ($esCatReg ? '🎁 [Muestra/Regalía] ' : '') . $p['nombre'] . ' (Stock: ' . $stockBase . ')',
            'stock'       => $stockBase,
            'costo'       => $costoBase,
            'es_muestra'  => $esCatReg,
            'es_variante' => false,
            'imagen'      => $imgBase
        ];

        $articulosCondicion[] = [
            'key'         => 'prod_' . $p['id'],
            'nombre'      => $p['nombre'],
            'subtitulo'   => $p['categoria'],
            'sku'         => $p['sku'] ?: 'S/N',
            'precio'      => floatval($p['precio_venta']),
            'stock'       => $stockBase,
            'es_muestra'  => $esCatReg,
            'es_variante' => false,
            'imagen'      => $imgBase
        ];

        $resV = $conn->query("SELECT id, nombre_variante, medida, color, sku_variante, precio_compra, precio_venta, stock_actual, imagen_url FROM variantes_producto WHERE producto_id = " . intval($p['id']) . " AND activo = 1 ORDER BY id ASC");
        if ($resV) {
            while ($v = $resV->fetch_assoc()) {
                $stVar   = intval($v['stock_actual']);
                $costoVar = round(floatval($v['precio_compra'] ?: $costoBase), 2);
                $imgVar  = !empty($v['imagen_url']) ? BASE_PATH . '/' . ltrim($v['imagen_url'], '/') : $imgBase;
                $etqVar  = $v['nombre_variante']
                    . (!empty($v['medida']) ? ' (' . $v['medida'] . ')' : '')
                    . (!empty($v['color']) ? ' - ' . $v['color'] : '');
                $articulosRegalia[] = [
                    'key'         => 'var_' . $v['id'],
                    'nombre'      => $v['nombre_variante'] . ' (' . $p['nombre'] . ')',
                    'sku'         => $v['sku_variante'] ?: ($p['sku'] ?: 'S/N'),
                    'categoria'   => $p['categoria'],
                    'label'       => ($esCatReg ? '🎁 ' : '   ↳ ') . $p['nombre'] . ' — Variante: ' . $v['nombre_variante'] . ' (Stock: ' . $stVar . ')',
                    'stock'       => $stVar,
                    'costo'       => $costoVar,
                    'es_muestra'  => $esCatReg,
                    'es_variante' => true,
                    'imagen'      => $imgVar
                ];
                $articulosCondicion[] = [
                    'key'         => 'var_' . $v['id'],
                    'nombre'      => $v['nombre_variante'],
                    'subtitulo'   => $p['nombre'],
                    'sku'         => $v['sku_variante'] ?: ($p['sku'] ?: 'S/N'),
                    'precio'      => floatval($v['precio_venta'] ?: $p['precio_venta']),
                    'stock'       => $stVar,
                    'es_muestra'  => $esCatReg,
                    'es_variante' => true,
                    'imagen'      => $imgVar
                ];
            }
        }
    }
}

// Clientes activos para selector en regalía sin venta
$clientesLista = [];
$resCli = $conn->query("SELECT id, nombre FROM clientes WHERE activo = 1 AND id > 1 ORDER BY nombre ASC");
if ($resCli) {
    while ($c = $resCli->fetch_assoc()) $clientesLista[] = $c;
}

// 1. Historial de Regalías
$whereHist = ["1=1"];
if (in_array($filtroOrigen, ['PROMOCION', 'CORTESIA_VENTA', 'SIN_VENTA'])) {
    $whereHist[] = "r.origen = '" . $conn->real_escape_string($filtroOrigen) . "'";
} elseif ($filtroOrigen === 'DEUDORES') {
    $whereHist[] = "r.status = 'ACTIVO' AND r.deudor_usuario_id IS NOT NULL AND COALESCE(r.costo_repuesto, 0) = 0";
} elseif ($filtroOrigen === 'REPUESTO') {
    $whereHist[] = "r.status = 'ACTIVO' AND COALESCE(r.costo_repuesto, 0) = 1";
}
$resHistorial = $conn->query("
    SELECT r.*,
           p.nombre AS prod_nombre, p.sku AS prod_sku, p.imagen_url AS prod_img,
           COALESCE(cat.nombre, 'General') AS prod_categoria,
           vp.nombre_variante, vp.sku_variante, vp.imagen_url AS var_img,
           v.numero_factura, v.total AS venta_total, v.metodo_pago AS venta_metodo,
           pr.nombre AS promo_nombre,
           COALESCE(c.nombre, r.destinatario, 'General') AS destinatario_real,
           COALESCE(u.nombre, 'Usuario') AS usuario_nombre,
           ud.nombre AS deudor_nombre,
           (
               SELECT GROUP_CONCAT(
                   CONCAT(dv.cantidad, 'x ', COALESCE(vp_dv.nombre_variante, p_dv.nombre))
                   SEPARATOR ', '
               )
               FROM detalle_ventas dv
               INNER JOIN productos p_dv ON dv.producto_id = p_dv.id
               LEFT JOIN variantes_producto vp_dv ON dv.variante_id = vp_dv.id
               WHERE dv.venta_id = r.venta_id AND dv.tipo_precio <> 'REGALIA'
           ) AS articulos_comprados
    FROM regalias r
    INNER JOIN productos p ON r.producto_id = p.id
    LEFT JOIN categorias cat ON p.categoria_id = cat.id
    LEFT JOIN variantes_producto vp ON r.variante_id = vp.id
    LEFT JOIN ventas v ON r.venta_id = v.id
    LEFT JOIN promociones_regalias pr ON r.promocion_regalia_id = pr.id
    LEFT JOIN clientes c ON r.cliente_id = c.id
    LEFT JOIN usuarios u ON r.usuario_id = u.id
    LEFT JOIN usuarios ud ON r.deudor_usuario_id = ud.id
    WHERE " . implode(" AND ", $whereHist) . "
    ORDER BY r.id DESC
    LIMIT 150
");
$historialRegaliasMap = [];
$promosRegaliasMap = [];

// 2. Promociones de Regalía ("Compra X -> Lleva Y Gratis")
$resPromosReg = $conn->query("
    SELECT pr.*,
           p.nombre AS regalo_prod_nombre, p.stock_actual AS regalo_prod_stock, p.imagen_url AS regalo_prod_img,
           vp.nombre_variante AS regalo_var_nombre, vp.stock_actual AS regalo_var_stock, vp.imagen_url AS regalo_var_img,
           (
               SELECT GROUP_CONCAT(COALESCE(vp2.nombre_variante, p2.nombre) SEPARATOR ' + ')
               FROM promocion_regalia_productos prp
               INNER JOIN productos p2 ON prp.producto_id = p2.id
               LEFT JOIN variantes_producto vp2 ON prp.variante_id = vp2.id
               WHERE prp.promocion_regalia_id = pr.id
           ) AS productos_disparadores
    FROM promociones_regalias pr
    INNER JOIN productos p ON pr.regalo_producto_id = p.id
    LEFT JOIN variantes_producto vp ON pr.regalo_variante_id = vp.id
    ORDER BY pr.activo DESC, pr.id DESC
");
?>

<main class="pt-24 pb-28 px-4 sm:px-6 md:px-8 w-full transition-all">
    <div class="w-full space-y-5">

        <!-- BARRA UNIFICADA DE 3 PESTAÑAS + ACCIONES -->
        <div class="frosted-card p-3 rounded-2xl shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
            <div class="inline-flex flex-wrap p-1 rounded-xl bg-rose-50 border border-rose-200 gap-1">
                <a href="descuentos.php" class="px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-rose-800 hover:bg-white">
                    <i class="ph-bold ph-tag-chevron"></i>
                    <span>Descuentos y Ofertas</span>
                    <?php if ($descuentosActivosBadge > 0): ?>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-rose-200/80 text-rose-900 font-black"><?= $descuentosActivosBadge ?></span>
                    <?php endif; ?>
                </a>
                <button type="button" id="tab-btn-promos" onclick="cambiarTabRegalias('promos')" class="px-4 py-2 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 <?= $tabActiva === 'promos' ? 'bg-rose-600 text-white shadow-xs' : 'text-rose-800 hover:bg-white' ?>">
                    <i class="ph-bold ph-gift"></i>
                    <span>Promos con Regalía</span>
                    <?php if ($promosActivasCount > 0): ?>
                        <span id="badge-promos-regalia" class="px-1.5 py-0.2 rounded-full text-[10px] <?= $tabActiva === 'promos' ? 'bg-white/25 text-white' : 'bg-rose-200/80 text-rose-900' ?> font-black"><?= $promosActivasCount ?></span>
                    <?php endif; ?>
                </button>
                <button type="button" id="tab-btn-historial" onclick="cambiarTabRegalias('historial')" class="px-4 py-2 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 <?= $tabActiva === 'historial' ? 'bg-rose-600 text-white shadow-xs' : 'text-rose-800 hover:bg-white' ?>">
                    <i class="ph-bold ph-clock-counter-clockwise"></i>
                    <span>Historial de Regalías</span>
                </button>
            </div>

            <?php if ($es_admin): ?>
                <div class="flex items-center gap-2 flex-wrap justify-end">
                    <button type="button" onclick="abrirModalRegaliaSuelta()" class="px-4 py-2 rounded-xl bg-noir hover:bg-noir/90 text-white text-xs font-bold flex items-center gap-1.5 cursor-pointer shadow-xs">
                        <i class="ph-bold ph-gift text-amber-300"></i>
                        <span>Regalar Sin Venta</span>
                    </button>
                    <button type="button" onclick="abrirModalPromoRegalia()" class="px-4 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 text-white text-xs font-bold flex items-center gap-1.5 cursor-pointer shadow-md shadow-rose-400/30">
                        <i class="ph-bold ph-plus"></i>
                        <span>Nueva Promo Regalía</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <!-- ======================= KPIs ======================= -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Regalías del Mes</span>
                    <h3 class="text-2xl font-black text-noir mt-0.5"><?= intval($kpiReg['uds_mes']) ?> <span class="text-xs font-bold text-zinc-500">uds</span></h3>
                    <span class="text-[11px] text-zinc-500">En ventas, promos y sueltas</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-gift"></i>
                </div>
            </div>

            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Promos de Regalía Activas</span>
                    <h3 class="text-2xl font-black text-emerald-700 mt-0.5"><?= $promosActivasCount ?></h3>
                    <span class="text-[11px] text-zinc-500">Vigentes en Punto de Venta</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-sparkle"></i>
                </div>
            </div>

            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Entregas Sin Venta (Mes)</span>
                    <h3 class="text-2xl font-black text-amber-700 mt-0.5"><?= intval($kpiReg['uds_sin_venta_mes']) ?> <span class="text-xs font-bold text-zinc-500">uds</span></h3>
                    <span class="text-[11px] text-zinc-500">Muestras, redes y cortesías</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-confetti"></i>
                </div>
            </div>

            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Costo en Mercadería (Mes)</span>
                    <h3 class="text-2xl font-black text-rose-700 mt-0.5">C$ <?= number_format(floatval($kpiReg['costo_mes']), 2) ?></h3>
                    <span class="text-[10px] font-semibold text-zinc-500">≈ $<?= number_format(floatval($kpiReg['costo_mes']) / $tasaCambio, 2) ?> USD</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-pink-100 text-pink-600 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-coins"></i>
                </div>
            </div>
        </div>

        <!-- ======================= TAB 1: HISTORIAL DE REGALÍAS ======================= -->
        <div id="panel-tab-historial" class="<?= $tabActiva === 'historial' ? '' : 'hidden' ?> space-y-4">
            <div class="frosted-card p-4 rounded-2xl shadow-sm flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                    <div class="relative w-full sm:w-72">
                        <input type="text" id="buscador-regalias" oninput="filtrarHistorialRegalias(this.value)" placeholder="Buscar por perfume, cliente, factura o motivo..." class="w-full bg-white border border-rose-200 rounded-xl pl-9 pr-3 py-2 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                        <i class="ph-bold ph-magnifying-glass absolute left-3 top-2.5 text-rose-400 text-sm"></i>
                    </div>
                    <form method="GET" action="regalias.php">
                        <input type="hidden" name="tab" value="historial">
                        <select name="origen" onchange="this.form.submit()" class="w-full sm:w-auto bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs font-semibold text-noir cursor-pointer">
                            <option value="todos" <?= $filtroOrigen === 'todos' ? 'selected' : '' ?>>Origen: Todos</option>
                            <option value="PROMOCION" <?= $filtroOrigen === 'PROMOCION' ? 'selected' : '' ?>>Por Promoción</option>
                            <option value="CORTESIA_VENTA" <?= $filtroOrigen === 'CORTESIA_VENTA' ? 'selected' : '' ?>>Cortesía en Venta</option>
                            <option value="SIN_VENTA" <?= $filtroOrigen === 'SIN_VENTA' ? 'selected' : '' ?>>Regalía Sin Venta</option>
                            <option value="DEUDORES" <?= $filtroOrigen === 'DEUDORES' ? 'selected' : '' ?>>Deudores Pendientes</option>
                            <option value="REPUESTO" <?= $filtroOrigen === 'REPUESTO' ? 'selected' : '' ?>>Costo Repuesto</option>
                        </select>
                    </form>
                </div>
                <button type="button" onclick="exportarRegaliasExcel('<?= htmlspecialchars($filtroOrigen) ?>')" class="px-4 py-2 rounded-xl bg-white border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-50 flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="ph-bold ph-file-xls text-base text-rose-600"></i>
                    <span>Exportar Excel</span>
                </button>
            </div>

            <?php if (!empty($resumenDeudores)): ?>
                <div class="rounded-2xl border border-amber-300/80 bg-gradient-to-r from-amber-50/90 via-rose-50/70 to-amber-50/80 p-4 shadow-xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-800 border border-amber-200 flex items-center justify-center shrink-0">
                                <i class="ph-duotone ph-user-circle-minus text-lg"></i>
                            </span>
                            <div>
                                <h4 class="text-xs font-extrabold text-amber-950 leading-tight">Administradores Deudores (Pendientes de Reponer Costo)</h4>
                                <p class="text-[11px] text-amber-800/90">Total pendiente por recuperar: <strong class="text-rose-700">C$ <?= number_format($totalDeudaPendiente, 2) ?></strong> · Haz clic en un nombre para filtrar sus entregas</p>
                            </div>
                        </div>
                        <a href="regalias.php?tab=historial&origen=DEUDORES" class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-900 hover:text-rose-700 underline underline-offset-2 self-start sm:self-center">
                            Ver solo deudores
                        </a>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($resumenDeudores as $deud): ?>
                            <button type="button" onclick="filtrarPorDeudorRegalia('<?= htmlspecialchars(addslashes($deud['nombre'])) ?>')"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-amber-300 hover:border-rose-400 hover:bg-rose-50/40 text-xs transition-all shadow-2xs cursor-pointer">
                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                <span class="font-bold text-noir"><?= htmlspecialchars($deud['nombre']) ?></span>
                                <span class="px-1.5 py-0.5 rounded-md bg-rose-100 text-rose-800 font-extrabold text-[11px]">C$ <?= number_format($deud['total_deuda'], 2) ?></span>
                                <span class="text-[10px] text-zinc-500 font-semibold">(<?= intval($deud['total_uds']) ?> <?= intval($deud['total_uds']) === 1 ? 'perfume' : 'perfumes' ?>)</span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="frosted-card rounded-2xl overflow-hidden shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-[11px] border-b border-rose-200">
                            <tr>
                                <th class="py-3.5 px-4">Fecha</th>
                                <th class="py-3.5 px-4">Artículo Regalado</th>
                                <th class="py-3.5 px-4">Origen / Referencia</th>
                                <th class="py-3.5 px-4">Destinatario / Motivo</th>
                                <th class="py-3.5 px-4 text-center">Cant.</th>
                                <th class="py-3.5 px-4 text-right">Costo Est.</th>
                                <th class="py-3.5 px-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpo-historial-regalias" class="divide-y divide-rose-100 text-noir">
                            <?php if ($resHistorial && $resHistorial->num_rows > 0): ?>
                                <?php while ($r = $resHistorial->fetch_assoc()):
                                    $rId           = intval($r['id']);
                                    $anulada       = ($r['status'] === 'ANULADO');
                                    $costoRepuesto = intval($r['costo_repuesto'] ?? 0) === 1;
                                    $deudorId      = !empty($r['deudor_usuario_id']) ? intval($r['deudor_usuario_id']) : 0;
                                    $deudorNombre  = trim((string)($r['deudor_nombre'] ?? ''));
                                    $fechaRepFmt   = !empty($r['fecha_reposicion']) ? date('d/m/Y h:i A', strtotime($r['fecha_reposicion'])) : '';
                                    $nomArt  = !empty($r['nombre_variante']) ? ($r['prod_nombre'] . ' (' . $r['nombre_variante'] . ')') : $r['prod_nombre'];
                                    $skuArt  = $r['sku_variante'] ?: ($r['prod_sku'] ?: 'S/N');
                                    $imgArt  = !empty($r['var_img'])
                                        ? BASE_PATH . '/' . ltrim($r['var_img'], '/')
                                        : (!empty($r['prod_img']) ? BASE_PATH . '/' . ltrim($r['prod_img'], '/') : '');

                                    $historialRegaliasMap[$rId] = [
                                        'id'                  => $rId,
                                        'fecha_fmt'           => date('d/m/Y h:i A', strtotime($r['fecha'])),
                                        'origen'              => $r['origen'],
                                        'status'              => $r['status'],
                                        'anulada'             => $anulada,
                                        'costo_repuesto'      => $costoRepuesto,
                                        'deudor_usuario_id'   => $deudorId,
                                        'deudor_nombre'       => $deudorNombre,
                                        'fecha_reposicion'    => $fechaRepFmt,
                                        'prod_nombre'         => $r['prod_nombre'],
                                        'nombre_variante'     => $r['nombre_variante'] ?? '',
                                        'nombre_completo'     => $nomArt,
                                        'categoria'           => $r['prod_categoria'] ?? 'General',
                                        'sku'                 => $skuArt,
                                        'imagen'              => $imgArt,
                                        'cantidad'            => intval($r['cantidad']),
                                        'costo_unitario'      => floatval($r['costo_unitario']),
                                        'costo_total'         => floatval($r['costo_total']),
                                        'destinatario'        => $r['destinatario_real'],
                                        'motivo'              => $r['motivo'] ?? '',
                                        'notas'               => $r['notas'] ?? '',
                                        'usuario_nombre'      => $r['usuario_nombre'],
                                        'numero_factura'      => $r['numero_factura'] ?? '',
                                        'venta_total'         => isset($r['venta_total']) ? floatval($r['venta_total']) : null,
                                        'venta_metodo'        => $r['venta_metodo'] ?? '',
                                        'promo_nombre'        => $r['promo_nombre'] ?? '',
                                        'articulos_comprados' => $r['articulos_comprados'] ?? ''
                                    ];

                                    $badgeOrigen = match ($r['origen']) {
                                        'PROMOCION'      => '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">Promoción</span>',
                                        'CORTESIA_VENTA' => '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">Cortesía en Venta</span>',
                                        default          => '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">Sin Venta</span>'
                                    };
                                ?>
                                    <tr class="hover:bg-white/60 transition-colors <?= $anulada ? 'opacity-55 bg-zinc-50' : '' ?>">
                                        <td class="py-3.5 px-4 whitespace-nowrap text-zinc-600">
                                            <?= date('d/m/Y h:i A', strtotime($r['fecha'])) ?>
                                            <span class="block text-[10px] text-zinc-400">Por: <?= htmlspecialchars($r['usuario_nombre']) ?></span>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="font-bold text-noir <?= $anulada ? 'line-through' : '' ?>"><?= htmlspecialchars($nomArt) ?></span>
                                            <span class="block text-[10px] text-zinc-400">SKU: <?= htmlspecialchars($skuArt) ?></span>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <div class="flex flex-wrap items-center gap-1">
                                                <?= $badgeOrigen ?>
                                                <?php if ($anulada): ?>
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700">Anulada</span>
                                                <?php elseif ($costoRepuesto): ?>
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200" title="<?= $fechaRepFmt ? 'Repuesto el ' . htmlspecialchars($fechaRepFmt) : 'Costo repuesto a la tienda' ?>">
                                                        <i class="ph-bold ph-check-circle"></i> Costo Repuesto
                                                    </span>
                                                <?php elseif ($deudorId > 0): ?>
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200">
                                                        <i class="ph-bold ph-warning-circle"></i> Deudor: <?= htmlspecialchars($deudorNombre ?: 'Admin') ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-[10px] text-zinc-500 mt-1">
                                                <?php if (!empty($r['numero_factura'])): ?>
                                                    Fac: <b class="text-rose-700">#<?= htmlspecialchars($r['numero_factura']) ?></b>
                                                <?php endif; ?>
                                                <?php if (!empty($r['promo_nombre'])): ?>
                                                    · <?= htmlspecialchars($r['promo_nombre']) ?>
                                                <?php endif; ?>
                                                <?php if (!$anulada && $costoRepuesto && $deudorNombre !== ''): ?>
                                                    <span class="text-emerald-700 font-semibold">Repuesto por: <?= htmlspecialchars($deudorNombre) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="font-semibold text-noir block"><?= htmlspecialchars($r['destinatario_real']) ?></span>
                                            <span class="text-[10px] text-zinc-500"><?= htmlspecialchars($r['motivo']) ?><?= !empty($r['notas']) ? ' · ' . htmlspecialchars($r['notas']) : '' ?></span>
                                        </td>
                                        <td class="py-3.5 px-4 text-center font-black text-rose-700">
                                            <?= intval($r['cantidad']) ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-bold whitespace-nowrap">
                                            <?php if (!$anulada && $costoRepuesto): ?>
                                                <span class="text-emerald-700 line-through opacity-75">C$ <?= number_format(floatval($r['costo_total']), 2) ?></span>
                                                <span class="block text-[9px] font-extrabold text-emerald-700 uppercase">No resta ganancia</span>
                                            <?php else: ?>
                                                C$ <?= number_format(floatval($r['costo_total']), 2) ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <button type="button" onclick="verDetalleHistorialRegalia(<?= $rId ?>)"
                                                    class="w-8 h-8 rounded-xl bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                                    title="Ver qué y cómo se regaló">
                                                    <i class="ph-bold ph-eye text-sm"></i>
                                                </button>
                                                <?php if ($es_admin && !$anulada && !$costoRepuesto && ($deudorId > 0 || $r['origen'] === 'SIN_VENTA')): ?>
                                                    <button type="button" onclick="marcarRegaliaRepuesta(<?= $rId ?>)"
                                                        class="w-8 h-8 rounded-xl bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-50 hover:border-emerald-400 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                                        title="<?= $deudorId > 0 ? 'Saldar deuda de ' . htmlspecialchars($deudorNombre) . ' (Marcar Costo Repuesto)' : 'Marcar como Costo Repuesto' ?>">
                                                        <i class="ph-bold ph-hand-coins text-sm"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($es_admin && !$anulada && $r['origen'] === 'SIN_VENTA'): ?>
                                                    <button type="button" onclick="confirmarAnularRegalia(<?= $rId ?>, '<?= htmlspecialchars(addslashes($nomArt)) ?>')"
                                                        class="w-8 h-8 rounded-xl bg-white border border-rose-200 text-red-600 hover:bg-red-50 hover:border-red-300 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                                        title="Anular y devolver al inventario">
                                                        <i class="ph-bold ph-trash text-sm"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-rose-400 italic">
                                        Aún no hay regalías registradas.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ======================= TAB 2: PROMOCIONES DE REGALÍA ======================= -->
        <div id="panel-tab-promos" class="<?= $tabActiva === 'promos' ? '' : 'hidden' ?> space-y-4">
            <div class="frosted-card rounded-2xl overflow-hidden shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-[11px] border-b border-rose-200">
                            <tr>
                                <th class="py-3.5 px-4">Promoción</th>
                                <th class="py-3.5 px-4">Condición para Activarla</th>
                                <th class="py-3.5 px-4">Regalía (Gratis)</th>
                                <th class="py-3.5 px-4">Vigencia</th>
                                <th class="py-3.5 px-4 text-center">Estado</th>
                                <th class="py-3.5 px-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-rose-100 text-noir">
                            <?php if ($resPromosReg && $resPromosReg->num_rows > 0): ?>
                                <?php while ($pr = $resPromosReg->fetch_assoc()):
                                    $prId                  = intval($pr['id']);
                                    $activa                = intval($pr['activo']) === 1;
                                    $expirada              = (!empty($pr['fecha_fin']) && $pr['fecha_fin'] < $hoy);
                                    $esta_realmente_activa = ($activa && !$expirada);
                                    $nomReg   = !empty($pr['regalo_var_nombre'])
                                        ? ($pr['regalo_prod_nombre'] . ' (' . $pr['regalo_var_nombre'] . ')')
                                        : $pr['regalo_prod_nombre'];
                                    $stockReg = !empty($pr['regalo_var_nombre'])
                                        ? intval($pr['regalo_var_stock'])
                                        : intval($pr['regalo_prod_stock']);
                                    $imgRegalo = !empty($pr['regalo_var_img'])
                                        ? BASE_PATH . '/' . ltrim($pr['regalo_var_img'], '/')
                                        : (!empty($pr['regalo_prod_img']) ? BASE_PATH . '/' . ltrim($pr['regalo_prod_img'], '/') : '');
                                    $imgPromoAdmin = !empty($pr['imagen_url'])
                                        ? BASE_PATH . '/' . ltrim($pr['imagen_url'], '/')
                                        : $imgRegalo;

                                    if ($pr['tipo_condicion'] === 'CANTIDAD') {
                                        $modalidadLbl = 'Por cantidad';
                                        if (!empty($pr['productos_disparadores'])) {
                                            $condDesc = 'Por la compra de <b>' . intval($pr['cantidad_minima']) . ' uds</b> de <b>' . htmlspecialchars($pr['productos_disparadores']) . '</b>';
                                            $condTextoPlano = 'Por la compra de ' . intval($pr['cantidad_minima']) . ' unidades de ' . $pr['productos_disparadores'];
                                        } else {
                                            $condDesc = 'Por la compra de <b>' . intval($pr['cantidad_minima']) . ' o más perfumes</b> (cualquiera)';
                                            $condTextoPlano = 'Por la compra de ' . intval($pr['cantidad_minima']) . ' o más perfumes (cualquiera)';
                                        }
                                    } elseif ($pr['tipo_condicion'] === 'MONTO') {
                                        $modalidadLbl = 'Por monto (C$)';
                                        $fg = trim($pr['filtro_genero'] ?? 'TODOS');
                                        $mapaGen = [
                                            'Mujer'  => 'en perfumes de Damas',
                                            'Hombre' => 'en perfumes de Caballeros',
                                            'Niño'   => 'en perfumes de Niños',
                                            'Niña'   => 'en perfumes de Niñas',
                                            'TODOS'  => 'en cualquier perfume'
                                        ];
                                        $txtGen = $mapaGen[$fg] ?? 'en cualquier perfume';
                                        $condDesc = 'En compras desde <b>C$ ' . number_format(floatval($pr['monto_minimo']), 2) . '</b> ' . htmlspecialchars($txtGen);
                                        $condTextoPlano = 'En compras desde C$ ' . number_format(floatval($pr['monto_minimo']), 2) . ' ' . $txtGen;
                                    } else {
                                        $modalidadLbl = ($pr['modo_productos'] === 'CUALQUIERA') ? 'Perfumes específicos (Cualquiera)' : 'Perfumes específicos (Todos)';
                                        $modoLbl = ($pr['modo_productos'] === 'CUALQUIERA') ? 'Al llevar cualquiera de: ' : 'Al comprar: ';
                                        $condDesc = $modoLbl . '<b>' . htmlspecialchars($pr['productos_disparadores'] ?: 'Perfumes elegidos') . '</b>';
                                        $condTextoPlano = $modoLbl . ($pr['productos_disparadores'] ?: 'Perfumes elegidos');
                                    }

                                    $fechaIniFmt = !empty($pr['fecha_inicio']) ? date('d/m/Y', strtotime($pr['fecha_inicio'])) : 'Inmediato';
                                    $fechaFinFmt = !empty($pr['fecha_fin']) ? date('d/m/Y', strtotime($pr['fecha_fin'])) : 'Sin límite';

                                    $promosRegaliasMap[$prId] = [
                                        'id'                    => $prId,
                                        'nombre'                => $pr['nombre'],
                                        'tipo_condicion'        => $pr['tipo_condicion'],
                                        'modalidad_lbl'         => $modalidadLbl,
                                        'condicion_texto'       => $condTextoPlano,
                                        'productos_disparadores'=> $pr['productos_disparadores'] ?? '',
                                        'regalo_nombre'         => $nomReg,
                                        'regalo_cantidad'       => intval($pr['regalo_cantidad']),
                                        'regalo_stock'          => $stockReg,
                                        'imagen_promo'          => $imgPromoAdmin,
                                        'imagen_regalo'         => $imgRegalo,
                                        'tiene_foto_propia'     => !empty($pr['imagen_url']),
                                        'fecha_inicio_fmt'      => $fechaIniFmt,
                                        'fecha_fin_fmt'         => $fechaFinFmt,
                                        'activo'                => $activa,
                                        'expirada'              => $expirada,
                                        'esta_activa'           => $esta_realmente_activa
                                    ];
                                ?>
                                    <tr class="hover:bg-white/60 transition-colors">
                                        <td class="py-3.5 px-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-11 h-11 rounded-xl bg-rose-50 border border-rose-200/70 flex items-center justify-center overflow-hidden shrink-0">
                                                    <?php if ($imgPromoAdmin): ?>
                                                        <img src="<?= htmlspecialchars($imgPromoAdmin) ?>" alt="<?= htmlspecialchars($pr['nombre']) ?>" class="w-full h-full object-cover" onerror="this.style.display='none'">
                                                    <?php else: ?>
                                                        <i class="ph-duotone ph-gift text-rose-400 text-lg"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="font-bold text-noir text-xs sm:text-sm block"><?= htmlspecialchars($pr['nombre']) ?></span>
                                                    <?php if (!empty($pr['imagen_url'])): ?>
                                                        <span class="text-[10px] text-emerald-700 font-semibold">Con foto promocional</span>
                                                    <?php else: ?>
                                                        <span class="text-[10px] text-zinc-400">Usa foto del regalo</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 text-zinc-700"><?= $condDesc ?></td>
                                        <td class="py-3.5 px-4">
                                            <span class="font-bold text-rose-700 block">🎁 <?= intval($pr['regalo_cantidad']) ?>x <?= htmlspecialchars($nomReg) ?></span>
                                            <span class="text-[10px] font-bold <?= $stockReg > 0 ? 'text-emerald-700' : 'text-red-600' ?>">
                                                Stock disponible: <?= $stockReg ?> ud(s)
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap text-zinc-600">
                                            <div class="text-[11px] font-medium text-zinc-600 flex flex-col gap-0.5">
                                                <div class="flex items-center gap-1">
                                                    <i class="ph-bold ph-calendar text-rose-500 text-xs"></i>
                                                    <span><?= $fechaIniFmt ?></span>
                                                </div>
                                                <div class="text-[10px] text-zinc-400">
                                                    Hasta: <?= $fechaFinFmt ?>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- ESTADO + SWITCH (Mismo estilo que Descuentos) -->
                                        <td class="py-3 px-4 text-center whitespace-nowrap">
                                            <div class="inline-flex flex-col items-center gap-1.5">
                                                <?php if ($esta_realmente_activa): ?>
                                                    <span id="badge-estado-pr-<?= $prId ?>" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Activa
                                                    </span>
                                                <?php elseif ($expirada): ?>
                                                    <span id="badge-estado-pr-<?= $prId ?>" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-zinc-100 text-zinc-600 border border-zinc-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-zinc-400"></span> Vencida
                                                    </span>
                                                <?php else: ?>
                                                    <span id="badge-estado-pr-<?= $prId ?>" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pausada
                                                    </span>
                                                <?php endif; ?>

                                                <?php if ($es_admin): ?>
                                                <label class="relative inline-flex items-center cursor-pointer scale-75">
                                                    <input type="checkbox" <?= $esta_realmente_activa ? 'checked' : '' ?>
                                                        id="switch-promo-reg-<?= $prId ?>"
                                                        onchange="gestionarSwitchPromoRegalia(<?= $prId ?>, this)" class="sr-only peer" />
                                                    <div class="w-10 h-5 bg-rose-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-600"></div>
                                                </label>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <!-- ACCIONES (VER, EDITAR — Mismo estilo que Descuentos) -->
                                        <td class="py-3 px-4 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <button type="button" onclick="verDetallePromoRegalia(<?= $prId ?>)"
                                                    class="w-8 h-8 rounded-xl bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                                    title="Ver detalle completo">
                                                    <i class="ph-bold ph-eye text-sm"></i>
                                                </button>

                                                <?php if ($es_admin): ?>
                                                <button type="button" onclick="editarPromoRegalia(<?= $prId ?>)"
                                                    class="w-8 h-8 rounded-xl bg-white border border-rose-200 text-zinc-700 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                                    title="Editar promoción">
                                                    <i class="ph-bold ph-pencil-simple text-sm"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-rose-400 italic">
                                        Aún no hay promociones de regalía creadas. Crea una para sacar perfumes rezagados o premiar compras.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- ======================= MODAL REGISTRAR REGALÍA SIN VENTA ======================= -->
<div id="modal-regalia-suelta" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-3xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-gradient-to-r from-amber-50/80 to-rose-50/70 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-xl shadow-2xs">
                    <i class="ph-duotone ph-gift"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Registrar Regalía / Muestra</h3>
                    <p class="text-[11px] text-rose-700">Entrega fuera de venta · Descuenta stock sin afectar caja</p>
                </div>
            </div>
            <button type="button" onclick="cerrarModalRegaliaSuelta()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <form id="form-regalia-suelta" class="p-6 space-y-4 overflow-y-auto text-xs">
            <input type="hidden" name="item_key" id="reg_item_key" value="">

            <!-- Buscador visual con imágenes (solo artículos con stock > 0) -->
            <div class="p-3.5 rounded-2xl bg-amber-50/50 border border-amber-200/80 space-y-2.5">
                <label class="block font-bold text-rose-900">Buscar perfume, variante o muestra con stock <span class="text-rose-600">*</span></label>
                <div class="relative">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-amber-600 text-sm pointer-events-none"></i>
                    <input
                        type="text"
                        id="reg-suelta-buscar"
                        autocomplete="off"
                        onfocus="abrirListaRegaliaSuelta()"
                        onclick="abrirListaRegaliaSuelta()"
                        oninput="filtrarListaRegaliaSuelta(this.value)"
                        placeholder="Haz clic para ver todos con stock o escribe nombre / SKU..."
                        class="w-full pl-9 pr-8 py-2.5 bg-white border border-amber-300 rounded-xl text-xs font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-amber-400"
                    >
                    <button
                        type="button"
                        id="btn-limpiar-buscar-reg-suelta"
                        onclick="limpiarBusquedaRegaliaSuelta()"
                        class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-amber-100 hover:bg-amber-200 text-amber-800 flex items-center justify-center text-[10px] font-bold cursor-pointer"
                    >✕</button>
                </div>

                <!-- Tarjeta del artículo seleccionado -->
                <div id="reg-suelta-seleccionado" class="hidden p-2.5 rounded-xl bg-white border border-emerald-300 flex items-center justify-between gap-2.5 shadow-2xs"></div>

                <!-- Lista visual ordenada con imágenes -->
                <div id="reg-suelta-lista-visual" class="hidden max-h-56 overflow-y-auto rounded-2xl border border-amber-200 bg-white shadow-inner divide-y divide-rose-100/70"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-rose-900 mb-1">Cantidad <span class="text-rose-600">*</span></label>
                    <input type="number" name="cantidad" id="reg_cantidad" min="1" value="1" required class="w-full px-3 py-2.5 bg-rose-50/40 border border-rose-200 rounded-xl font-extrabold text-center text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-rose-900 mb-1">Motivo de la entrega</label>
                    <select name="motivo" id="reg_motivo" class="w-full px-3 py-2.5 bg-white border border-rose-200 rounded-xl font-semibold text-noir cursor-pointer focus:outline-none focus:ring-2 focus:ring-rose-400">
                        <option value="Cortesía a cliente">Cortesía a cliente</option>
                        <option value="Muestra gratis">Muestra gratis</option>
                        <option value="Promoción redes / Influencer">Promoción redes / Influencer</option>
                        <option value="Regalo del dueño">Regalo del dueño</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-rose-50/40 border border-rose-200/80 space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <label class="font-bold text-rose-900">¿A quién se entrega la regalía? <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                    <div class="inline-flex p-0.5 rounded-xl bg-white border border-rose-200 self-start sm:self-auto">
                        <button type="button" id="btn-dest-externo" onclick="cambiarTipoDestinatarioRegalia('externo')"
                            class="px-3 py-1 rounded-lg text-[11px] font-bold transition-all cursor-pointer bg-rose-600 text-white shadow-2xs">
                            Cualquier persona
                        </button>
                        <button type="button" id="btn-dest-cliente" onclick="cambiarTipoDestinatarioRegalia('cliente')"
                            class="px-3 py-1 rounded-lg text-[11px] font-bold transition-all cursor-pointer text-rose-800 hover:bg-rose-50">
                            Cliente registrado
                        </button>
                    </div>
                </div>

                <!-- Opción 1 (por defecto): Persona externa / no registrada -->
                <div id="wrap-reg-destinatario">
                    <input type="text" name="destinatario" id="reg_destinatario"
                        placeholder="Escribe cualquier nombre (Ej: Familiar, Amigo, Influencer, Juan Pérez...) o déjalo vacío"
                        class="w-full px-3.5 py-2.5 bg-white border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>

                <!-- Opción 2: Cliente registrado en el sistema -->
                <div id="wrap-reg-cliente" class="hidden">
                    <select name="cliente_id" id="reg_cliente_id" class="w-full px-3.5 py-2.5 bg-white border border-rose-200 rounded-xl text-noir cursor-pointer focus:outline-none focus:ring-2 focus:ring-rose-400">
                        <option value="">— Selecciona un cliente del sistema —</option>
                        <?php foreach ($clientesLista as $cl): ?>
                            <option value="<?= $cl['id'] ?>"><?= htmlspecialchars($cl['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- BLOQUE REPOSICIÓN DE COSTO / DEUDOR ADMIN -->
            <div class="p-3.5 rounded-2xl border border-emerald-200/90 bg-emerald-50/40 space-y-3">
                <label class="flex items-start gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" id="reg_tiene_reposicion" name="tiene_reposicion" value="1"
                        onchange="toggleBloqueReposicionRegalia()"
                        class="mt-0.5 w-4 h-4 rounded accent-emerald-600 cursor-pointer shrink-0">
                    <span class="min-w-0">
                        <span class="block font-extrabold text-emerald-950 text-xs leading-snug">
                            El costo de este perfume será / fue repuesto a la tienda (asignar administrador deudor)
                        </span>
                        <span class="block text-[11px] text-zinc-600 mt-0.5">
                            Si no la marcas, la tienda asume el costo y se resta en <b>Inicio → Ganancias Reales</b>.
                        </span>
                    </span>
                </label>

                <div id="bloque-reposicion-regalia" class="hidden pt-2.5 border-t border-emerald-200/80 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white border border-emerald-200 rounded-xl px-3 py-2">
                        <span class="text-[11px] font-bold text-zinc-600">Costo estimado a reponer:</span>
                        <span id="reg-costo-reponer-preview" class="text-xs font-black text-emerald-700">Selecciona un perfume</span>
                    </div>

                    <div>
                        <label for="reg_deudor_usuario_id" class="block font-bold text-rose-900 mb-1">
                            ¿A qué administrador se le cobrará / quién repone el costo? <span class="text-rose-600">*</span>
                        </label>
                        <select name="deudor_usuario_id" id="reg_deudor_usuario_id" class="w-full px-3 py-2.5 bg-white border border-emerald-300 rounded-xl font-semibold text-noir cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <option value="">— Selecciona un administrador —</option>
                            <?php foreach ($adminsDeudores as $adm): ?>
                                <option value="<?= $adm['id'] ?>"><?= htmlspecialchars($adm['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 p-2.5 rounded-xl bg-white border border-amber-300 cursor-pointer has-[:checked]:bg-amber-50 has-[:checked]:ring-2 has-[:checked]:ring-amber-300">
                            <input type="radio" name="estado_reposicion" value="PENDIENTE" checked onchange="toggleCajaReposicionRegalia()" class="accent-amber-600">
                            <div>
                                <span class="block font-bold text-amber-950 text-[11px]">Queda como Deudor</span>
                                <span class="block text-[10px] text-zinc-500">Lo pagará después</span>
                            </div>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 rounded-xl bg-white border border-emerald-300 cursor-pointer has-[:checked]:bg-emerald-50 has-[:checked]:ring-2 has-[:checked]:ring-emerald-300">
                            <input type="radio" name="estado_reposicion" value="REPUESTO" onchange="toggleCajaReposicionRegalia()" class="accent-emerald-600">
                            <div>
                                <span class="block font-bold text-emerald-950 text-[11px]">Ya fue repuesto hoy</span>
                                <span class="block text-[10px] text-zinc-500">No cuenta como pérdida</span>
                            </div>
                        </label>
                    </div>

                    <div id="bloque-caja-reposicion-regalia" class="hidden p-2.5 rounded-xl bg-white border border-emerald-200">
                        <?php if ($hayCajaAbiertaAdmin): ?>
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" id="reg_registrar_en_caja" name="registrar_en_caja" value="1" class="w-4 h-4 rounded accent-emerald-600 cursor-pointer">
                                <span class="text-[11px] font-semibold text-noir">
                                    Registrar este monto como <b class="text-emerald-700">Ingreso en la Caja abierta actual</b>
                                </span>
                            </label>
                        <?php else: ?>
                            <p class="text-[11px] text-zinc-500 flex items-center gap-1.5">
                                <i class="ph-bold ph-info text-amber-600"></i>
                                No hay una caja abierta ahorita (se marcará como Costo Repuesto sin mover caja).
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-bold text-rose-900 mb-1">Notas <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                <textarea name="notas" id="reg_notas" rows="2" placeholder="Detalle adicional..." class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"></textarea>
            </div>

            <div class="pt-2 flex justify-end gap-2 border-t border-rose-100">
                <button type="button" onclick="cerrarModalRegaliaSuelta()" class="px-4 py-2.5 rounded-xl border border-rose-200 bg-white text-rose-800 font-bold cursor-pointer">Cancelar</button>
                <button type="submit" id="btn-submit-regalia-suelta" class="px-5 py-2.5 rounded-xl bg-noir hover:bg-noir/90 text-white font-bold cursor-pointer">Registrar Regalía</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================= MODAL CREAR / EDITAR PROMO DE REGALÍA ======================= -->
<div id="modal-promo-regalia" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-3xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/50 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
                    <i class="ph-duotone ph-sparkle"></i>
                </div>
                <div>
                    <h3 id="titulo-modal-promo-reg" class="font-serif font-bold text-lg text-noir leading-tight">Nueva Promoción de Regalía</h3>
                    <p class="text-[11px] text-rose-700">Define qué compra el cliente y qué se lleva gratis (solo se listan productos con stock disponible)</p>
                </div>
            </div>
            <button type="button" onclick="cerrarModalPromoRegalia()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <form id="form-promo-regalia" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto text-xs">
            <input type="hidden" id="pr_id" name="id" value="0">
            <input type="hidden" id="pr_tipo_condicion" name="tipo_condicion" value="PRODUCTOS">
            <input type="hidden" id="pr_quitar_imagen" name="quitar_imagen" value="0">

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                <div class="sm:col-span-3 flex flex-col items-center">
                    <label class="group cursor-pointer relative block">
                        <input type="file" id="pr_imagen" name="imagen" accept="image/*" onchange="previsualizarImagenPromoReg(this)" class="hidden">
                        <div class="w-24 h-24 rounded-2xl overflow-hidden bg-rose-50 border-2 border-dashed border-rose-300 group-hover:border-rose-500 flex items-center justify-center relative transition-all">
                            <img id="pr_preview_img" src="" alt="Vista previa" class="w-full h-full object-cover hidden">
                            <div id="pr_preview_placeholder" class="text-center p-2 text-rose-500">
                                <i class="ph-duotone ph-image-square text-2xl block mx-auto"></i>
                                <span class="text-[9px] font-bold uppercase tracking-wider block mt-0.5">Subir foto</span>
                            </div>
                        </div>
                    </label>
                    <button type="button" id="btn-quitar-img-promo-reg" onclick="quitarImagenPromoReg()" class="hidden mt-1.5 text-[10px] font-bold text-red-600 hover:underline cursor-pointer">
                        Quitar foto
                    </button>
                </div>
                <div class="sm:col-span-9 space-y-1.5">
                    <label class="block font-bold text-rose-900">Nombre de la Promoción <span class="text-rose-600">*</span></label>
                    <input type="text" id="pr_nombre" name="nombre" required placeholder="Ej: Promoción Navideña" class="w-full px-3.5 py-2.5 bg-rose-50/40 border border-rose-200 rounded-xl font-semibold text-noir">
                    <p class="text-[10px] text-zinc-500 leading-snug">
                        Foto opcional para mostrar en la tienda web. Si la dejas vacía, se mostrará automáticamente la foto del perfume de regalo.
                    </p>
                </div>
            </div>

            <!-- Condición -->
            <div class="p-4 rounded-2xl bg-rose-50/60 border border-rose-200 space-y-3">
                <label class="block font-bold text-rose-900 uppercase text-[10px] tracking-wider">1. Condición para ganar la regalía</label>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" data-cond="PRODUCTOS" onclick="seleccionarCondicionPromoReg('PRODUCTOS')" class="btn-cond-reg py-2 px-2 rounded-xl font-bold text-[11px] border cursor-pointer">Perfume(s) específicos</button>
                    <button type="button" data-cond="CANTIDAD" onclick="seleccionarCondicionPromoReg('CANTIDAD')" class="btn-cond-reg py-2 px-2 rounded-xl font-bold text-[11px] border cursor-pointer">Por cantidad</button>
                    <button type="button" data-cond="MONTO" onclick="seleccionarCondicionPromoReg('MONTO')" class="btn-cond-reg py-2 px-2 rounded-xl font-bold text-[11px] border cursor-pointer">Por monto (C$)</button>
                </div>

                <!-- Subpanel CANTIDAD (va arriba de la lista cuando se elige Por cantidad) -->
                <div id="subpanel-cond-CANTIDAD" class="hidden pt-1">
                    <div class="flex flex-wrap items-center gap-3 p-3 rounded-xl bg-white border border-rose-200">
                        <div>
                            <label class="block font-bold text-noir text-[11px] mb-1">Cantidad mínima a comprar:</label>
                            <input type="number" min="1" id="pr_cantidad_minima" name="cantidad_minima" value="3" class="w-28 px-3 py-2 bg-rose-50/50 border border-rose-200 rounded-xl font-extrabold text-center text-noir">
                        </div>
                        <p class="text-[11px] text-zinc-600 flex-1 min-w-[200px]">
                            Marca abajo el/los perfume(s) que cuentan para esta cantidad (ej: <b>Por la compra de 3 unidades de Yara Moi</b>). Si no marcas ninguno, aplicará a <b>cualquier perfume</b>.
                        </p>
                    </div>
                </div>

                <!-- Subpanel PRODUCTOS (Se muestra para PRODUCTOS y también opcionalmente para CANTIDAD) -->
                <div id="subpanel-cond-PRODUCTOS" class="space-y-2.5 pt-1">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span id="lbl-titulo-prods-cond" class="font-bold text-noir text-[11px]">Marca el/los perfume(s) con stock que activan la promo:</span>
                        <select name="modo_productos" id="pr_modo_productos" class="bg-white border border-rose-200 rounded-lg px-2.5 py-1.5 text-[11px] font-bold text-noir cursor-pointer">
                            <option value="TODOS">Debe llevar TODOS los marcados</option>
                            <option value="CUALQUIERA">Basta llevar CUALQUIERA de ellos</option>
                        </select>
                    </div>
                    <div class="relative">
                        <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-rose-400 text-xs pointer-events-none"></i>
                        <input type="text" id="buscar-prod-cond" oninput="filtrarCheckProductosPromo(this.value)" placeholder="Buscar perfume por nombre o SKU..." class="w-full pl-8 pr-3 py-2 bg-white border border-rose-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-rose-300">
                    </div>
                    <div id="lista-check-prods-promo" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto bg-white border border-rose-200 rounded-2xl p-2.5">
                        <?php foreach ($articulosCondicion as $it):
                            $stItem   = intval($it['stock'] ?? 0);
                            $sinStock = ($stItem <= 0);
                            $imgIt    = $it['imagen'] ?? '';
                            $esVarIt  = !empty($it['es_variante']);
                            $esMuesIt = !empty($it['es_muestra']);
                        ?>
                            <label
                                data-sin-stock="<?= $sinStock ? '1' : '0' ?>"
                                class="item-check-prod <?= $sinStock ? 'hidden' : '' ?> flex items-center gap-2.5 p-2 rounded-xl border <?= $esVarIt ? 'border-purple-100 hover:border-purple-300 hover:bg-purple-50/40' : 'border-rose-100 hover:border-rose-300 hover:bg-rose-50/50' ?> cursor-pointer transition-all"
                            >
                                <input type="checkbox" name="productos_condicion[]" value="<?= htmlspecialchars($it['key']) ?>" class="chk-prod-cond w-4 h-4 rounded text-rose-600 border-rose-300 shrink-0 cursor-pointer">
                                <div class="w-10 h-10 rounded-lg <?= $esVarIt ? 'bg-purple-50 border-purple-100' : 'bg-rose-50 border-rose-100' ?> border flex items-center justify-center overflow-hidden shrink-0">
                                    <?php if ($imgIt): ?>
                                        <img src="<?= htmlspecialchars($imgIt) ?>" alt="<?= htmlspecialchars($it['nombre']) ?>" class="w-full h-full object-cover" onerror="this.style.display='none'">
                                    <?php else: ?>
                                        <i class="ph-duotone ph-spray-bottle <?= $esVarIt ? 'text-purple-400' : 'text-rose-400' ?> text-base"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1">
                                        <span class="font-bold text-noir text-xs truncate" title="<?= htmlspecialchars($it['nombre']) ?>"><?= htmlspecialchars($it['nombre']) ?></span>
                                        <?php if ($esVarIt): ?>
                                            <span class="px-1.5 py-0.2 rounded bg-purple-100 text-purple-800 text-[9px] font-bold uppercase shrink-0">Variante</span>
                                        <?php elseif ($esMuesIt): ?>
                                            <span class="px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 text-[9px] font-bold uppercase shrink-0">Muestra</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-[10px] text-zinc-500 block truncate">
                                        <?= htmlspecialchars($it['subtitulo']) ?> • SKU: <?= htmlspecialchars($it['sku']) ?>
                                    </span>
                                    <div class="flex items-center justify-between gap-1 mt-0.5">
                                        <span class="text-[10px] font-bold <?= $sinStock ? 'text-red-600' : 'text-emerald-700' ?>">
                                            Stock: <?= $stItem ?>
                                        </span>
                                        <span class="text-[10px] font-extrabold <?= $esVarIt ? 'text-purple-700' : 'text-rose-700' ?>">
                                            C$ <?= number_format(floatval($it['precio']), 2) ?>
                                        </span>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Subpanel MONTO (Con selector de público: Todos / Damas / Caballeros / Niños / Niñas) -->
                <div id="subpanel-cond-MONTO" class="hidden pt-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-xl bg-white border border-rose-200">
                        <div>
                            <label class="block font-bold text-noir mb-1">Monto mínimo de compra (C$):</label>
                            <input type="number" step="0.01" min="0" id="pr_monto_minimo" name="monto_minimo" placeholder="Ej: 2000.00" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl font-extrabold text-noir">
                        </div>
                        <div>
                            <label class="block font-bold text-noir mb-1">¿En qué perfumes aplica?</label>
                            <select id="pr_filtro_genero" name="filtro_genero" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl font-bold text-noir cursor-pointer">
                                <option value="TODOS">Cualquier perfume (Todos)</option>
                                <option value="Mujer">Perfumes de Damas</option>
                                <option value="Hombre">Perfumes de Caballeros</option>
                                <option value="Niño">Perfumes de Niños</option>
                                <option value="Niña">Perfumes de Niñas</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Premio / Regalía (Buscador visual con imágenes y solo stock > 0) -->
            <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200 space-y-2.5">
                <label class="block font-bold text-emerald-900 uppercase text-[10px] tracking-wider">2. Producto que se lleva GRATIS <span class="text-rose-600">*</span></label>
                <input type="hidden" id="pr_regalo_key" name="regalo_key" value="">

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-start">
                    <div class="sm:col-span-9 space-y-2">
                        <div class="relative">
                            <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-emerald-600 text-sm pointer-events-none"></i>
                            <input
                                type="text"
                                id="pr-reg-buscar"
                                autocomplete="off"
                                onfocus="abrirListaRegaloAdmin()"
                                onclick="abrirListaRegaloAdmin()"
                                oninput="filtrarListaRegaloAdmin(this.value)"
                                placeholder="Haz clic para ver perfumes/muestras con stock o escribe para buscar..."
                                class="w-full pl-9 pr-8 py-2.5 bg-white border border-emerald-300 rounded-xl text-xs font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-emerald-400"
                            >
                            <button
                                type="button"
                                id="btn-limpiar-buscar-pr-reg"
                                onclick="limpiarBusquedaRegaloAdmin()"
                                class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-emerald-100 hover:bg-emerald-200 text-emerald-800 flex items-center justify-center text-[10px] font-bold cursor-pointer"
                            >✕</button>
                        </div>

                        <!-- Tarjeta del regalo seleccionado -->
                        <div id="pr-reg-seleccionado" class="hidden p-2.5 rounded-xl bg-white border border-emerald-300 flex items-center justify-between gap-2.5 shadow-2xs"></div>

                        <!-- Lista visual con imágenes (solo stock > 0) -->
                        <div id="pr-reg-lista-visual" class="hidden max-h-56 overflow-y-auto rounded-2xl border border-emerald-200 bg-white shadow-inner divide-y divide-rose-100/70"></div>
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-[10px] font-bold text-emerald-900 mb-1">Cantidad gratis</label>
                        <input type="number" min="1" id="pr_regalo_cantidad" name="regalo_cantidad" value="1" title="Cantidad gratis" class="w-full px-3 py-2.5 bg-white border border-emerald-300 rounded-xl font-extrabold text-center text-noir">
                    </div>
                </div>
            </div>

            <!-- Vigencia -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-rose-900 mb-1">Fecha Inicio <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                    <input type="date" id="pr_fecha_inicio" name="fecha_inicio" value="<?= $hoy ?>" class="w-full px-3 py-2 bg-white border border-rose-200 rounded-xl text-noir">
                </div>
                <div>
                    <label class="block font-bold text-rose-900 mb-1">Fecha Fin <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                    <input type="date" id="pr_fecha_fin" name="fecha_fin" class="w-full px-3 py-2 bg-white border border-rose-200 rounded-xl text-noir">
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-2.5 border-t border-rose-100">
                <button type="button" onclick="cerrarModalPromoRegalia()" class="px-4 py-2.5 rounded-xl border border-rose-200 bg-white text-rose-800 font-bold cursor-pointer">Cancelar</button>
                <button type="submit" id="btn-submit-promo-reg" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-pink-600 text-white font-bold shadow-md cursor-pointer">Guardar Promoción</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================= MODAL VER DETALLE: PROMOCIÓN CON REGALÍA ======================= -->
<div id="modal-ver-promo-regalia" onclick="if(event.target === this) cerrarModalVerPromoRegalia()" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/55 backdrop-blur-sm">
    <div class="relative w-full max-w-xl bg-white rounded-3xl shadow-2xl border border-rose-200 z-10 text-left overflow-hidden max-h-[92vh] flex flex-col">
        <!-- Header con Banner Maison Rose -->
        <div class="relative h-24 md:h-28 w-full overflow-hidden bg-rose-900 flex items-end px-6 sm:px-8 pb-3 shrink-0">
            <img src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?q=80&w=1400&auto=format&fit=crop"
                alt="Fondo Perfumería"
                class="absolute inset-0 w-full h-full object-cover object-center opacity-30 select-none pointer-events-none">
            <div class="absolute inset-0 bg-gradient-to-r from-rose-950 via-rose-900/85 to-transparent"></div>

            <button onclick="cerrarModalVerPromoRegalia()" type="button"
                class="absolute top-4 right-4 z-20 w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 backdrop-blur-md flex items-center justify-center text-white transition-all shadow-sm cursor-pointer"
                title="Cerrar ventana">
                <i class="ph-bold ph-x text-base"></i>
            </button>

            <div class="relative z-10 min-w-0 pr-10">
                <div class="flex items-center gap-2 mb-1 flex-wrap">
                    <h3 id="ver-pr-titulo" class="text-lg sm:text-xl font-bold font-serif text-white tracking-tight drop-shadow-sm truncate">Detalle de Promoción</h3>
                    <span id="ver-pr-id-badge" class="bg-white/20 border border-white/30 text-rose-100 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider shrink-0">#REG-000</span>
                </div>
                <p class="text-xs text-rose-100/90 font-medium drop-shadow-sm">
                    Condición de activación, regalía incluida y vigencia.
                </p>
            </div>
        </div>

        <!-- Contenido -->
        <div class="px-6 sm:px-8 py-5 overflow-y-auto flex-1 space-y-4 text-xs">
            <!-- Tarjeta visual de la promo y regalo -->
            <div class="flex items-center gap-3.5 p-3.5 bg-rose-50/50 border border-rose-200/80 rounded-2xl">
                <div id="ver-pr-img-box" class="w-16 h-16 rounded-xl bg-white border border-rose-200 overflow-hidden flex items-center justify-center shrink-0 shadow-sm"></div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap mb-1">
                        <span id="ver-pr-modalidad" class="text-[10px] font-bold text-rose-700 uppercase bg-rose-100 px-2 py-0.5 rounded">Modalidad</span>
                        <span id="ver-pr-foto-badge" class="text-[10px] font-semibold text-zinc-600 bg-white border border-rose-100 px-2 py-0.5 rounded">Foto</span>
                    </div>
                    <h4 id="ver-pr-regalo" class="font-bold text-noir text-sm truncate">🎁 Regalo</h4>
                    <p id="ver-pr-stock" class="text-[11px] font-bold text-emerald-700 mt-0.5">Stock disponible: 0 ud(s)</p>
                </div>
            </div>

            <!-- Condición -->
            <div class="p-3.5 bg-emerald-50/60 border border-emerald-200/80 rounded-2xl">
                <span class="block text-[10px] uppercase font-bold text-emerald-800 tracking-wider mb-1">¿Cómo se activa esta regalía?</span>
                <p id="ver-pr-condicion" class="text-xs font-semibold text-noir leading-relaxed">—</p>
            </div>

            <!-- Fechas y estado -->
            <div class="space-y-2 bg-rose-50/30 p-3.5 border border-rose-100 rounded-2xl">
                <div class="flex justify-between items-center py-1 border-b border-rose-100/70">
                    <span class="text-zinc-500 font-medium">Vigente Desde:</span>
                    <span id="ver-pr-desde" class="font-bold text-noir">—</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-rose-100/70">
                    <span class="text-zinc-500 font-medium">Vigente Hasta:</span>
                    <span id="ver-pr-hasta" class="font-bold text-noir">—</span>
                </div>
                <div class="flex justify-between items-center py-1">
                    <span class="text-zinc-500 font-medium">Estado de la Promoción:</span>
                    <div id="ver-pr-estado-badge"></div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-rose-100 px-6 sm:px-8 py-4 bg-rose-50/30 flex items-center justify-between gap-3 shrink-0">
            <?php if ($es_admin): ?>
            <button id="ver-pr-btn-eliminar" type="button"
                class="px-3.5 py-2 rounded-xl bg-white border border-red-200 text-red-600 hover:bg-red-50 transition-colors font-semibold text-xs flex items-center gap-1.5 cursor-pointer">
                <i class="ph-bold ph-trash text-sm"></i>
                <span>Eliminar</span>
            </button>
            <?php else: ?>
            <div></div>
            <?php endif; ?>

            <div class="flex items-center gap-2.5">
                <button onclick="cerrarModalVerPromoRegalia()" type="button"
                    class="px-5 py-2.5 rounded-xl bg-zinc-100 text-zinc-700 hover:bg-zinc-200 transition-colors font-semibold text-xs cursor-pointer">
                    Cerrar
                </button>
                <?php if ($es_admin): ?>
                <button id="ver-pr-btn-editar" type="button"
                    class="px-5 py-2.5 rounded-xl bg-rose-600 text-white hover:bg-rose-500 transition-colors font-semibold text-xs shadow-md shadow-rose-400/30 flex items-center gap-2 cursor-pointer">
                    <i class="ph-bold ph-pencil-simple text-sm"></i>
                    <span>Editar Promoción</span>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ======================= MODAL VER DETALLE: HISTORIAL DE REGALÍA ======================= -->
<div id="modal-ver-historial-regalia" onclick="if(event.target === this) cerrarModalVerHistorialRegalia()" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/55 backdrop-blur-sm">
    <div class="relative w-full max-w-xl bg-white rounded-3xl shadow-2xl border border-rose-200 z-10 text-left overflow-hidden max-h-[92vh] flex flex-col">
        <!-- Header con Banner Maison Rose -->
        <div class="relative h-24 md:h-28 w-full overflow-hidden bg-rose-900 flex items-end px-6 sm:px-8 pb-3 shrink-0">
            <img src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?q=80&w=1400&auto=format&fit=crop"
                alt="Fondo Perfumería"
                class="absolute inset-0 w-full h-full object-cover object-center opacity-30 select-none pointer-events-none">
            <div class="absolute inset-0 bg-gradient-to-r from-rose-950 via-rose-900/85 to-transparent"></div>

            <button onclick="cerrarModalVerHistorialRegalia()" type="button"
                class="absolute top-4 right-4 z-20 w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 backdrop-blur-md flex items-center justify-center text-white transition-all shadow-sm cursor-pointer"
                title="Cerrar ventana">
                <i class="ph-bold ph-x text-base"></i>
            </button>

            <div class="relative z-10">
                <div class="flex items-center gap-2 mb-1">
                    <h3 class="text-lg sm:text-xl font-bold font-serif text-white tracking-tight drop-shadow-sm">Detalle de Regalía</h3>
                    <span id="ver-hist-id-badge" class="bg-white/20 border border-white/30 text-rose-100 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider">#RG-000</span>
                </div>
                <p class="text-xs text-rose-100/90 font-medium drop-shadow-sm">
                    Qué artículo se regaló y cómo fue entregado.
                </p>
            </div>
        </div>

        <!-- Contenido -->
        <div class="px-6 sm:px-8 py-5 overflow-y-auto flex-1 space-y-4 text-xs">
            <!-- BLOQUE 1: QUÉ SE REGALÓ -->
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-rose-800 mb-1.5">1. Qué se regaló</span>
                <div class="flex items-center gap-3.5 p-3.5 bg-rose-50/50 border border-rose-200/80 rounded-2xl">
                    <div id="ver-hist-img-box" class="w-16 h-16 rounded-xl bg-white border border-rose-200 overflow-hidden flex items-center justify-center shrink-0 shadow-sm"></div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap mb-0.5">
                            <span id="ver-hist-cat" class="text-[10px] font-semibold text-rose-600 uppercase bg-rose-100/70 px-2 py-0.5 rounded">Categoría</span>
                            <span id="ver-hist-var-badge" class="hidden text-[10px] font-bold text-purple-800 bg-purple-100 px-2 py-0.5 rounded">Variante</span>
                        </div>
                        <h4 id="ver-hist-nombre" class="font-bold text-noir text-sm truncate">Artículo</h4>
                        <p class="text-[11px] text-zinc-500 mt-0.5">SKU: <span id="ver-hist-sku" class="font-mono font-semibold text-zinc-700">---</span></p>
                    </div>
                </div>
            </div>

            <!-- Métricas de cantidad y costo -->
            <div class="grid grid-cols-3 gap-2.5 p-3.5 bg-white border border-rose-100 rounded-2xl text-center shadow-2xs">
                <div>
                    <span class="block text-[10px] uppercase font-bold text-zinc-400">Cantidad</span>
                    <span id="ver-hist-cantidad" class="block text-base font-extrabold text-rose-700 mt-0.5">0 ud</span>
                </div>
                <div class="border-x border-rose-100">
                    <span class="block text-[10px] uppercase font-bold text-zinc-400">Costo Unit.</span>
                    <span id="ver-hist-costo-unit" class="block text-sm font-bold text-zinc-700 mt-0.5">C$ 0.00</span>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold text-rose-600">Costo Total</span>
                    <span id="ver-hist-costo-total" class="block text-sm font-extrabold text-noir mt-0.5">C$ 0.00</span>
                    <span id="ver-hist-costo-usd" class="block text-[10px] text-zinc-400">≈ $0.00</span>
                </div>
            </div>

            <!-- BLOQUE 2: CÓMO SE REGALÓ -->
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-rose-800 mb-1.5">2. Cómo se regaló</span>
                <div id="ver-hist-como-box" class="p-3.5 rounded-2xl border space-y-2">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <div id="ver-hist-origen-badge"></div>
                        <div id="ver-hist-status-badge"></div>
                    </div>
                    <p id="ver-hist-como-desc" class="text-xs font-semibold text-noir leading-relaxed"></p>
                    <div id="ver-hist-venta-box" class="hidden pt-2 border-t border-black/10 space-y-1 text-[11px]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-zinc-600">Factura asociada:</span>
                            <span id="ver-hist-factura" class="font-extrabold text-rose-700">#---</span>
                        </div>
                        <div id="ver-hist-comprados-row" class="hidden">
                            <span class="text-zinc-600 block">Perfumes comprados en esa venta:</span>
                            <span id="ver-hist-comprados" class="font-bold text-noir block mt-0.5"></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Datos adicionales -->
            <div class="space-y-2 bg-rose-50/30 p-3.5 border border-rose-100 rounded-2xl">
                <div class="flex justify-between items-center py-1 border-b border-rose-100/70 gap-3">
                    <span class="text-zinc-500 font-medium shrink-0">Destinatario / Cliente:</span>
                    <span id="ver-hist-destinatario" class="font-bold text-noir text-right">—</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-rose-100/70 gap-3">
                    <span class="text-zinc-500 font-medium shrink-0">Motivo:</span>
                    <span id="ver-hist-motivo" class="font-bold text-noir text-right">—</span>
                </div>
                <div id="ver-hist-reposicion-row" class="hidden flex justify-between items-center py-1 border-b border-rose-100/70 gap-3">
                    <span class="text-zinc-500 font-medium shrink-0">Reposición / Deudor:</span>
                    <span id="ver-hist-reposicion" class="font-bold text-right">—</span>
                </div>
                <div id="ver-hist-notas-row" class="hidden flex justify-between items-start py-1 border-b border-rose-100/70 gap-3">
                    <span class="text-zinc-500 font-medium shrink-0">Notas:</span>
                    <span id="ver-hist-notas" class="font-medium text-zinc-700 text-right">—</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-rose-100/70 gap-3">
                    <span class="text-zinc-500 font-medium shrink-0">Entregada por:</span>
                    <span id="ver-hist-usuario" class="font-bold text-noir text-right">—</span>
                </div>
                <div class="flex justify-between items-center py-1 gap-3">
                    <span class="text-zinc-500 font-medium shrink-0">Fecha y Hora:</span>
                    <span id="ver-hist-fecha" class="font-bold text-noir text-right">—</span>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-rose-100 px-6 sm:px-8 py-4 bg-rose-50/30 flex items-center justify-end gap-3 shrink-0">
            <button onclick="cerrarModalVerHistorialRegalia()" type="button"
                class="px-5 py-2.5 rounded-xl bg-rose-600 text-white hover:bg-rose-500 transition-colors font-semibold text-xs shadow-md shadow-rose-400/30 cursor-pointer">
                Cerrar
            </button>
        </div>
    </div>
</div>

<script>
    window.articulosRegaliaAdmin = <?= json_encode($articulosRegalia, JSON_UNESCAPED_UNICODE) ?>;
    window.historialRegaliasMap  = <?= json_encode($historialRegaliasMap, JSON_UNESCAPED_UNICODE) ?>;
    window.promosRegaliasMap     = <?= json_encode($promosRegaliasMap, JSON_UNESCAPED_UNICODE) ?>;
    window.adminsDeudoresReg     = <?= json_encode($adminsDeudores, JSON_UNESCAPED_UNICODE) ?>;
    window.HAY_CAJA_ABIERTA_REG  = <?= $hayCajaAbiertaAdmin ? 'true' : 'false' ?>;
    window.ES_ADMIN_REG          = <?= $es_admin ? 'true' : 'false' ?>;
    window.TASA_CAMBIO_REG       = <?= json_encode($tasaCambio) ?>;
</script>
<?php include 'includes/footer.php'; ?>
<script src="<?= BASE_PATH ?>/assets/js/regalias.js?v=<?= time() ?>"></script>

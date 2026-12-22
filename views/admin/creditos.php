<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
require_once __DIR__ . '/../../config/conexion.php';

date_default_timezone_set('America/Managua');
$tasaCambio = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
$hoy        = date('Y-m-d');
$usuarioId  = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
$rol_id     = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin   = ($rol_id === 1 || $rol_id === 3 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');

$exigirCajaAdmin = obtenerExigirCajaAdmin($conn);

// Verificar caja abierta según rol (Admins solo requieren caja si exigir_caja_admin = 1)
$tieneCajaAbiertaReal = false;
if ($es_admin) {
    $stmtCaja = $conn->prepare("
        SELECT c.id
        FROM cajas c
        INNER JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.status = 'ABIERTA' AND u.rol_id = 1
        ORDER BY CASE WHEN c.usuario_id = ? THEN 0 ELSE 1 END, c.id DESC
        LIMIT 1
    ");
} else {
    $stmtCaja = $conn->prepare("SELECT id FROM cajas WHERE status = 'ABIERTA' AND usuario_id = ? ORDER BY id DESC LIMIT 1");
}
if ($stmtCaja) {
    $stmtCaja->bind_param("i", $usuarioId);
    $stmtCaja->execute();
    if ($stmtCaja->get_result()->fetch_assoc()) {
        $tieneCajaAbiertaReal = true;
    }
    $stmtCaja->close();
}
$hayCajaAbierta = $tieneCajaAbiertaReal || ($es_admin && !$exigirCajaAdmin);

// Filtros
$filtroBuscar  = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$filtroCliente = isset($_GET['cliente_id']) ? intval($_GET['cliente_id']) : 0;
$filtroEstado  = isset($_GET['estado']) ? trim($_GET['estado']) : 'pendientes';

// KPIs de Cartera
$kpiRow = $conn->query("
    SELECT
        COALESCE(SUM(CASE WHEN saldo_pendiente > 0 THEN saldo_pendiente ELSE 0 END), 0) AS total_por_cobrar,
        COUNT(CASE WHEN saldo_pendiente > 0 THEN 1 END) AS cant_pendientes,
        COUNT(CASE WHEN saldo_pendiente > 0 AND fecha_proximo_pago IS NOT NULL AND fecha_proximo_pago < '$hoy' THEN 1 END) AS cant_vencidos,
        COALESCE(SUM(CASE WHEN saldo_pendiente > 0 AND fecha_proximo_pago IS NOT NULL AND fecha_proximo_pago < '$hoy' THEN saldo_pendiente ELSE 0 END), 0) AS monto_vencido
    FROM ventas
    WHERE tipo_venta = 'CREDITO' AND status NOT IN ('ANULADO', 'CANCELADO')
")->fetch_assoc() ?: ['total_por_cobrar' => 0, 'cant_pendientes' => 0, 'cant_vencidos' => 0, 'monto_vencido' => 0];

$cobradoHoyRow = $conn->query("
    SELECT COALESCE(SUM(monto), 0) AS cobrado_hoy, COUNT(*) AS cant_abonos_hoy
    FROM abonos_credito
    WHERE status = 'ACTIVO' AND DATE(fecha) = '$hoy'
")->fetch_assoc() ?: ['cobrado_hoy' => 0, 'cant_abonos_hoy' => 0];

// Consulta principal de créditos
$where = ["v.tipo_venta = 'CREDITO'", "v.status NOT IN ('ANULADO', 'CANCELADO')"];
$params = [];
$types  = "";

if ($filtroCliente > 0) {
    $where[] = "v.cliente_id = ?";
    $params[] = $filtroCliente;
    $types .= "i";
}
if ($filtroBuscar !== '') {
    $where[] = "(v.numero_factura LIKE ? OR c.nombre LIKE ? OR c.telefono LIKE ?)";
    $like = "%{$filtroBuscar}%";
    array_push($params, $like, $like, $like);
    $types .= "sss";
}
if ($filtroEstado === 'pendientes') {
    $where[] = "v.saldo_pendiente > 0";
} elseif ($filtroEstado === 'hoy') {
    $diaHoyFiltro = intval(date('j'));
    $ultDiaFiltro = intval(date('t'));
    $where[] = "v.saldo_pendiente > 0 AND (v.fecha_proximo_pago = '$hoy' OR (v.fecha_proximo_pago IS NULL AND ((c.tipo_dia_pago = '15' AND $diaHoyFiltro = 15) OR (c.tipo_dia_pago = '30' AND ($diaHoyFiltro = 30 OR ($ultDiaFiltro < 30 AND $diaHoyFiltro = $ultDiaFiltro))) OR (c.tipo_dia_pago = 'PERSONALIZADO' AND c.dia_pago IS NOT NULL AND (c.dia_pago = $diaHoyFiltro OR (c.dia_pago > $ultDiaFiltro AND $diaHoyFiltro = $ultDiaFiltro))))))";
} elseif ($filtroEstado === 'vencidos') {
    $where[] = "v.saldo_pendiente > 0 AND v.fecha_proximo_pago IS NOT NULL AND v.fecha_proximo_pago < '$hoy'";
} elseif ($filtroEstado === 'pagados') {
    $where[] = "v.saldo_pendiente <= 0";
}

$sqlCreditos = "
    SELECT v.id, v.numero_factura, v.fecha, v.total, v.monto_pagado, v.saldo_pendiente,
           v.estado_pago, v.fecha_proximo_pago, v.notas, v.cliente_id,
           COALESCE(c.nombre, v.cliente_nombre, 'Cliente') AS cliente_nombre,
           COALESCE(c.telefono, '') AS cliente_telefono,
           COALESCE(c.tipo_dia_pago, 'FLEXIBLE') AS tipo_dia_pago,
           c.dia_pago,
           COALESCE(u.nombre, 'Cajero') AS vendedor_nombre,
           (SELECT COUNT(*) FROM abonos_credito a WHERE a.venta_id = v.id AND a.status = 'ACTIVO') AS cant_abonos
    FROM ventas v
    LEFT JOIN clientes c ON v.cliente_id = c.id
    LEFT JOIN usuarios u ON v.usuario_id = u.id
    WHERE " . implode(" AND ", $where) . "
    ORDER BY (v.saldo_pendiente > 0) DESC,
             (v.fecha_proximo_pago IS NOT NULL AND v.fecha_proximo_pago < '$hoy' AND v.saldo_pendiente > 0) DESC,
             v.fecha_proximo_pago ASC,
             v.id DESC
";

if (!empty($params)) {
    $stmtCred = $conn->prepare($sqlCreditos);
    $stmtCred->bind_param($types, ...$params);
    $stmtCred->execute();
    $resCreditos = $stmtCred->get_result();
} else {
    $resCreditos = $conn->query($sqlCreditos);
}
?>

<main class="pt-24 pb-28 px-4 sm:px-6 md:px-8 w-full transition-all">
    <div class="w-full space-y-5">

        <?php if (!$hayCajaAbierta): ?>
            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-300 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <i class="ph-bold ph-lock-key text-lg"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-xs sm:text-sm text-amber-950">Caja Cerrada — Registro de abonos bloqueado</h4>
                        <p class="text-[11px] text-amber-800">Para recibir abonos y que cuadren en tu arqueo diario, primero abre un turno en Caja y Turnos.</p>
                    </div>
                </div>
                <a href="caja_arqueo.php" class="shrink-0 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5">
                    <i class="ph-bold ph-cash-register text-sm"></i>
                    <span>Abrir Caja</span>
                </a>
            </div>
        <?php endif; ?>

        <!-- ======================= KPIs DE CUENTAS POR COBRAR ======================= -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Total por Cobrar</span>
                    <h3 class="text-2xl font-black text-rose-700 mt-0.5">C$ <?= number_format(floatval($kpiRow['total_por_cobrar']), 2) ?></h3>
                    <span class="text-[10px] font-semibold text-zinc-500">≈ $<?= number_format(floatval($kpiRow['total_por_cobrar']) / $tasaCambio, 2) ?> USD (T.C. <?= number_format($tasaCambio, 2) ?>)</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-hand-coins"></i>
                </div>
            </div>

            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Facturas Pendientes</span>
                    <h3 class="text-2xl font-black text-amber-700 mt-0.5"><?= intval($kpiRow['cant_pendientes']) ?></h3>
                    <span class="text-[11px] text-zinc-500">Créditos activos</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-clock-countdown"></i>
                </div>
            </div>

            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Atrasados en Fecha</span>
                    <h3 class="text-2xl font-black <?= intval($kpiRow['cant_vencidos']) > 0 ? 'text-red-600' : 'text-emerald-700' ?> mt-0.5"><?= intval($kpiRow['cant_vencidos']) ?></h3>
                    <span class="text-[10px] font-semibold text-zinc-500">C$ <?= number_format(floatval($kpiRow['monto_vencido']), 2) ?> vencido</span>
                </div>
                <div class="w-11 h-11 rounded-2xl <?= intval($kpiRow['cant_vencidos']) > 0 ? 'bg-red-100 text-red-600' : 'bg-emerald-100 text-emerald-700' ?> flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-warning-circle"></i>
                </div>
            </div>

            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Abonos Cobrados Hoy</span>
                    <h3 class="text-2xl font-black text-emerald-700 mt-0.5">C$ <?= number_format(floatval($cobradoHoyRow['cobrado_hoy']), 2) ?></h3>
                    <span class="text-[11px] text-zinc-500"><?= intval($cobradoHoyRow['cant_abonos_hoy']) ?> abono(s) hoy</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-money"></i>
                </div>
            </div>
        </div>

        <!-- ======================= BARRA DE FILTROS ======================= -->
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 frosted-card p-4 rounded-2xl shadow-sm">
            <form method="GET" action="creditos.php" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1 flex-wrap">
                <div class="relative w-full sm:w-72">
                    <input type="text" id="buscador-creditos" name="buscar" value="<?= htmlspecialchars($filtroBuscar) ?>" oninput="filtrarTablaCreditos(this.value)" placeholder="Buscar por cliente, teléfono o factura..." class="w-full bg-white border border-rose-200 rounded-xl pl-9 pr-3 py-2 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-2.5 text-rose-400 text-sm"></i>
                </div>

                <select name="estado" onchange="this.form.submit()" class="bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs text-noir font-semibold cursor-pointer">
                    <option value="pendientes" <?= $filtroEstado === 'pendientes' ? 'selected' : '' ?>>Pendientes / Parciales</option>
                    <option value="hoy" <?= $filtroEstado === 'hoy' ? 'selected' : '' ?>>Pagos de hoy</option>
                    <option value="vencidos" <?= $filtroEstado === 'vencidos' ? 'selected' : '' ?>>Fecha de pago pasada</option>
                    <option value="pagados" <?= $filtroEstado === 'pagados' ? 'selected' : '' ?>>Ya Cancelados</option>
                    <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos los créditos</option>
                </select>

                <?php if ($filtroBuscar !== '' || $filtroCliente > 0 || $filtroEstado !== 'pendientes'): ?>
                    <a href="creditos.php" class="px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-100 text-center">Limpiar</a>
                <?php endif; ?>
            </form>

            <div class="flex items-center gap-2 shrink-0">
                <a href="clientes.php" class="px-3.5 py-2.5 rounded-xl bg-white border border-rose-200 text-xs font-bold text-noir hover:bg-rose-50 flex items-center gap-1.5">
                    <i class="ph-bold ph-users-three text-rose-600 text-sm"></i>
                    <span>Clientes</span>
                </a>
                <button type="button" onclick="exportarCreditosExcel('<?= htmlspecialchars($filtroEstado) ?>')" class="px-4 py-2.5 rounded-xl bg-white border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-50 flex items-center gap-1.5 cursor-pointer">
                    <i class="ph-bold ph-file-xls text-base text-rose-600"></i>
                    <span>Exportar Excel</span>
                </button>
            </div>
        </div>

        <!-- ======================= TABLA DE CRÉDITOS / FIADOS ======================= -->
        <div class="frosted-card rounded-2xl overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-[11px] border-b border-rose-200">
                        <tr>
                            <th class="py-3.5 px-4">Factura / Fecha</th>
                            <th class="py-3.5 px-4">Cliente</th>
                            <th class="py-3.5 px-4 text-right">Total</th>
                            <th class="py-3.5 px-4 text-right">Pagado</th>
                            <th class="py-3.5 px-4 text-right">Saldo Pendiente</th>
                            <th class="py-3.5 px-4 text-center">Próximo Pago</th>
                            <th class="py-3.5 px-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpo-creditos" class="divide-y divide-rose-100 text-noir">
                        <?php if ($resCreditos && $resCreditos->num_rows > 0): ?>
                            <?php while ($cr = $resCreditos->fetch_assoc()):
                                $saldo  = round(floatval($cr['saldo_pendiente']), 2);
                                $total  = round(floatval($cr['total']), 2);
                                $pagado = round(floatval($cr['monto_pagado']), 2);
                                $fProx  = $cr['fecha_proximo_pago'];
                                $estaPagado  = ($saldo <= 0.009);
                                $estaVencido = (!$estaPagado && !empty($fProx) && $fProx < $hoy);
                                $esHoyOPronto = (!$estaPagado && !empty($fProx) && $fProx >= $hoy && $fProx <= date('Y-m-d', strtotime('+3 days')));

                                $tipoD = $cr['tipo_dia_pago'] ?? 'FLEXIBLE';
                                $diaTxt = $tipoD === '15' ? 'Día 15 c/mes' : ($tipoD === '30' ? 'Día 30 c/mes' : ($tipoD === 'PERSONALIZADO' && !empty($cr['dia_pago']) ? 'Día ' . intval($cr['dia_pago']) . ' c/mes' : 'Día flexible'));
                            ?>
                                <tr class="hover:bg-white/60 transition-colors <?= $estaVencido ? 'bg-red-50/30' : '' ?>">
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="font-mono font-bold text-rose-700 text-xs sm:text-sm">#<?= htmlspecialchars($cr['numero_factura']) ?></span>
                                        <span class="block text-[10px] text-zinc-500 mt-0.5"><?= date('d/m/Y h:i A', strtotime($cr['fecha'])) ?> · <?= htmlspecialchars($cr['vendedor_nombre']) ?></span>
                                    </td>

                                    <td class="py-3.5 px-4">
                                        <span class="font-bold text-noir text-xs sm:text-sm block"><?= htmlspecialchars($cr['cliente_nombre']) ?></span>
                                        <div class="text-[10px] text-zinc-500 flex items-center gap-2 mt-0.5">
                                            <?php if (!empty($cr['cliente_telefono']) && $cr['cliente_telefono'] !== 'N/A'): ?>
                                                <span><i class="ph-bold ph-phone text-rose-500"></i> <?= htmlspecialchars($cr['cliente_telefono']) ?></span>
                                            <?php endif; ?>
                                            <span class="px-1.5 py-0.2 rounded bg-rose-50 text-rose-700 font-semibold"><?= $diaTxt ?></span>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4 text-right font-bold text-noir whitespace-nowrap">
                                        C$ <?= number_format($total, 2) ?>
                                    </td>

                                    <td class="py-3.5 px-4 text-right font-bold text-emerald-700 whitespace-nowrap">
                                        C$ <?= number_format($pagado, 2) ?>
                                        <span class="block text-[10px] text-zinc-400 font-normal"><?= intval($cr['cant_abonos']) ?> abono(s)</span>
                                    </td>

                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <?php if ($estaPagado): ?>
                                            <span class="font-serif font-black text-base text-emerald-700">C$ 0.00</span>
                                        <?php else: ?>
                                            <span class="font-serif font-black text-lg text-rose-700 block leading-tight">C$ <?= number_format($saldo, 2) ?></span>
                                            <span class="text-[10px] text-zinc-500 font-semibold">≈ $<?= number_format($saldo / $tasaCambio, 2) ?> USD</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <?php if ($estaPagado): ?>
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                Cancelado
                                            </span>
                                        <?php elseif ($estaVencido): ?>
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-red-100 text-red-700 border border-red-200 block">
                                                Vencido · <?= date('d/m/Y', strtotime($fProx)) ?>
                                            </span>
                                        <?php elseif ($esHoyOPronto): ?>
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800 border border-amber-200 block">
                                                Pronto · <?= date('d/m/Y', strtotime($fProx)) ?>
                                            </span>
                                        <?php elseif (!empty($fProx)): ?>
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                                <?= date('d/m/Y', strtotime($fProx)) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-zinc-100 text-zinc-600 border border-zinc-200">
                                                Flexible
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <?php if (!$estaPagado): ?>
                                                <button type="button" onclick="abrirModalAbono(<?= intval($cr['id']) ?>, '<?= htmlspecialchars(addslashes($cr['numero_factura'])) ?>', '<?= htmlspecialchars(addslashes($cr['cliente_nombre'])) ?>', <?= number_format($total, 2, '.', '') ?>, <?= number_format($pagado, 2, '.', '') ?>, <?= number_format($saldo, 2, '.', '') ?>)" class="px-3 py-1.5 rounded-xl bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 text-white font-bold text-[11px] shadow-xs flex items-center gap-1 cursor-pointer">
                                                    <i class="ph-bold ph-plus-circle text-xs"></i>
                                                    <span>Abonar</span>
                                                </button>
                                            <?php endif; ?>

                                            <button type="button" onclick="verHistorialAbonos(<?= intval($cr['id']) ?>)" title="Ver historial de abonos" class="w-8 h-8 rounded-xl bg-white hover:bg-rose-50 text-noir hover:text-rose-700 border border-rose-200 flex items-center justify-center cursor-pointer">
                                                <i class="ph-bold ph-clock-counter-clockwise text-sm"></i>
                                            </button>

                                            <?php if (!$estaPagado && !empty($cr['cliente_telefono']) && $cr['cliente_telefono'] !== 'N/A'): ?>
                                                <button type="button" onclick="recordarCreditoWhatsApp('<?= htmlspecialchars(addslashes($cr['cliente_nombre'])) ?>', '<?= htmlspecialchars(addslashes($cr['cliente_telefono'])) ?>', '<?= htmlspecialchars(addslashes($cr['numero_factura'])) ?>', <?= number_format($saldo, 2, '.', '') ?>)" title="Recordatorio por WhatsApp" class="w-8 h-8 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 flex items-center justify-center cursor-pointer">
                                                    <i class="ph-bold ph-whatsapp-logo text-sm"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="py-12 text-center text-rose-400 italic">
                                    No hay cuentas al crédito que coincidan con el filtro seleccionado.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- ======================= MODAL REGISTRAR ABONO ======================= -->
<div id="modal-registrar-abono" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col">
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/50">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl">
                    <i class="ph-duotone ph-hand-coins"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Registrar Abono</h3>
                    <p id="abono-subtitulo" class="text-[11px] text-rose-700 font-medium">Factura #...</p>
                </div>
            </div>
            <button type="button" onclick="cerrarModalAbono()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <form id="form-registrar-abono" class="p-6 space-y-4 text-xs">
            <input type="hidden" id="abono_venta_id" name="venta_id" value="">

            <div class="p-3.5 rounded-2xl bg-rose-50/70 border border-rose-200 space-y-1">
                <div class="flex justify-between">
                    <span class="text-zinc-600 font-semibold">Cliente:</span>
                    <b id="abono_cliente_lbl" class="text-noir">—</b>
                </div>
                <div class="flex justify-between">
                    <span class="text-zinc-600 font-semibold">Total Factura / Ya Pagado:</span>
                    <span id="abono_total_pagado_lbl" class="font-bold text-noir">C$ 0.00 / C$ 0.00</span>
                </div>
                <div class="flex justify-between items-baseline pt-1.5 border-t border-rose-200">
                    <span class="font-bold text-rose-900">Saldo Pendiente Actual:</span>
                    <span id="abono_saldo_actual_lbl" class="font-serif font-black text-2xl text-rose-600">C$ 0.00</span>
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="font-bold text-noir">Moneda del Abono:</label>
                    <div class="inline-flex rounded-xl bg-rose-50 border border-rose-200 p-0.5 text-[11px] font-bold">
                        <button type="button" id="btn-ab-moneda-nio" onclick="seleccionarMonedaAbono('NIO')" class="px-3 py-1 rounded-lg bg-rose-600 text-white cursor-pointer">Córdobas (C$)</button>
                        <button type="button" id="btn-ab-moneda-usd" onclick="seleccionarMonedaAbono('USD')" class="px-3 py-1 rounded-lg text-rose-800 cursor-pointer">Dólares ($)</button>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input type="number" step="0.01" min="0.01" id="abono_monto_input" name="monto" required oninput="actualizarPreviewAbono()" placeholder="0.00" class="flex-1 bg-white border border-rose-300 rounded-xl px-3.5 py-2.5 font-black text-base text-right text-noir focus:outline-none focus:ring-2 focus:ring-rose-500">
                    <button type="button" onclick="liquidarTodoAbono()" class="shrink-0 px-3 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold text-[11px] cursor-pointer">
                        Liquidar Todo
                    </button>
                </div>
                <p id="abono_equiv_lbl" class="text-[11px] text-zinc-500 font-semibold text-right"></p>
            </div>

            <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 flex items-center justify-between">
                <span class="font-bold text-emerald-900">Nuevo Saldo después del abono:</span>
                <span id="abono_nuevo_saldo_lbl" class="font-serif font-black text-lg text-emerald-700">C$ 0.00</span>
            </div>

            <div>
                <label class="block font-bold text-rose-900 mb-1">Observación <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                <input type="text" id="abono_notas" name="notas" placeholder="Ej: Abono de quincena..." class="w-full px-3.5 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
            </div>

            <div class="pt-2 flex justify-end gap-2.5 border-t border-rose-100">
                <button type="button" onclick="cerrarModalAbono()" class="px-4 py-2.5 rounded-xl border border-rose-200 bg-white text-rose-800 font-bold cursor-pointer">Cancelar</button>
                <button type="submit" id="btn-submit-abono" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 text-white font-bold shadow-md cursor-pointer flex items-center gap-1.5">
                    <i class="ph-bold ph-printer text-sm"></i>
                    <span>Guardar e Imprimir Recibo</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================= MODAL HISTORIAL DE ABONOS ======================= -->
<div id="modal-historial-abonos" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-2xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[88vh]">
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/50 shrink-0">
            <div>
                <h3 id="hist-ab-titulo" class="font-serif font-bold text-lg text-noir">Historial de Abonos</h3>
                <p id="hist-ab-subtitulo" class="text-[11px] text-rose-700 font-medium">—</p>
            </div>
            <button type="button" onclick="cerrarModalHistorialAbonos()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <div id="hist-ab-body" class="p-5 overflow-y-auto flex-1 text-xs space-y-3"></div>

        <div class="border-t border-rose-100 px-6 py-3.5 bg-rose-50/30 flex justify-end shrink-0">
            <button type="button" onclick="cerrarModalHistorialAbonos()" class="px-4 py-2 rounded-xl border border-rose-200 bg-white text-rose-800 font-bold text-xs cursor-pointer">Cerrar</button>
        </div>
    </div>
</div>

<script>
    const TASA_CAMBIO_CREDITOS = <?= json_encode($tasaCambio) ?>;
    const ES_ADMIN_CREDITOS = <?= json_encode($es_admin) ?>;
    const HAY_CAJA_ABIERTA_CREDITOS = <?= json_encode($hayCajaAbierta) ?>;
</script>

<?php include 'includes/footer.php'; ?>
<script src="<?= BASE_PATH ?>/assets/js/creditos.js?v=<?= time() ?>"></script>

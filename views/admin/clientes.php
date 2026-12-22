<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
require_once __DIR__ . '/../../config/conexion.php';

$tasaCambio = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
$rol_id     = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin   = ($rol_id === 1 || $rol_id === 3 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');

// Parámetros de filtro y paginación
$buscar        = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$filtroEstado  = isset($_GET['estado']) ? trim($_GET['estado']) : 'todos';
$filtroCredito = isset($_GET['credito']) ? trim($_GET['credito']) : 'todos';
$porPagina     = isset($_GET['mostrar']) ? $_GET['mostrar'] : 10;
if ($porPagina !== 'todos' && !in_array((int)$porPagina, [5, 10, 50, 100])) {
    $porPagina = 10;
}
$pagina = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;

// KPIs Globales
$kpiSql = "
    SELECT
        COUNT(CASE WHEN c.id > 1 AND c.activo = 1 THEN 1 END) AS total_clientes,
        COUNT(CASE WHEN c.id > 1 AND c.activo = 1 AND c.permite_credito = 1 THEN 1 END) AS con_credito,
        COUNT(CASE WHEN c.id > 1 AND COALESCE(d.deuda, 0) > 0 THEN 1 END) AS con_deuda,
        COALESCE(SUM(CASE WHEN c.id > 1 THEN COALESCE(d.deuda, 0) ELSE 0 END), 0) AS cartera_total
    FROM clientes c
    LEFT JOIN (
        SELECT cliente_id, SUM(saldo_pendiente) AS deuda
        FROM ventas
        WHERE tipo_venta = 'CREDITO' AND status NOT IN ('ANULADO', 'CANCELADO') AND saldo_pendiente > 0
        GROUP BY cliente_id
    ) d ON d.cliente_id = c.id
";
$kpis = $conn->query($kpiSql)->fetch_assoc() ?: ['total_clientes' => 0, 'con_credito' => 0, 'con_deuda' => 0, 'cartera_total' => 0];

// Filtros dinámicos
$whereClauses = ["1=1"];
$params = [];
$types  = "";

if ($buscar !== '') {
    $whereClauses[] = "(c.nombre LIKE ? OR c.telefono LIKE ? OR c.cedula_ruc LIKE ? OR c.email LIKE ?)";
    $like = "%{$buscar}%";
    array_push($params, $like, $like, $like, $like);
    $types .= "ssss";
}

if ($filtroEstado === 'activos') {
    $whereClauses[] = "c.activo = 1";
} elseif ($filtroEstado === 'inactivos') {
    $whereClauses[] = "c.activo = 0";
}

if ($filtroCredito === 'con_credito') {
    $whereClauses[] = "c.permite_credito = 1";
} elseif ($filtroCredito === 'sin_credito') {
    $whereClauses[] = "c.permite_credito = 0";
} elseif ($filtroCredito === 'con_deuda') {
    $whereClauses[] = "COALESCE(d.deuda, 0) > 0";
}

$sqlWhere = " WHERE " . implode(" AND ", $whereClauses);

$joinDeuda = "
    LEFT JOIN (
        SELECT cliente_id,
               SUM(saldo_pendiente) AS deuda,
               COUNT(*) AS cant_pendientes,
               MIN(fecha_proximo_pago) AS proxima_fecha
        FROM ventas
        WHERE tipo_venta = 'CREDITO' AND status NOT IN ('ANULADO', 'CANCELADO') AND saldo_pendiente > 0
        GROUP BY cliente_id
    ) d ON d.cliente_id = c.id
";

// Total de registros
$sqlTotal = "SELECT COUNT(*) AS total FROM clientes c $joinDeuda $sqlWhere";
if (!empty($params)) {
    $stmtT = $conn->prepare($sqlTotal);
    $stmtT->bind_param($types, ...$params);
    $stmtT->execute();
    $totalRegistros = intval($stmtT->get_result()->fetch_assoc()['total'] ?? 0);
    $stmtT->close();
} else {
    $totalRegistros = intval($conn->query($sqlTotal)->fetch_assoc()['total'] ?? 0);
}

$totalPaginas = ($porPagina === 'todos') ? 1 : max(1, (int)ceil($totalRegistros / (int)$porPagina));
if ($pagina > $totalPaginas) $pagina = $totalPaginas;

$limitSQL = "";
if ($porPagina !== 'todos') {
    $inicio = ($pagina - 1) * (int)$porPagina;
    $limitSQL = " LIMIT " . (int)$inicio . ", " . (int)$porPagina;
}

$sqlClientes = "
    SELECT c.*,
           COALESCE(d.deuda, 0) AS deuda_actual,
           COALESCE(d.cant_pendientes, 0) AS facturas_pendientes,
           d.proxima_fecha,
           (SELECT COUNT(*) FROM ventas v WHERE v.cliente_id = c.id AND v.status NOT IN ('ANULADO','CANCELADO')) AS total_compras
    FROM clientes c
    $joinDeuda
    $sqlWhere
    ORDER BY CASE WHEN c.id = 1 THEN 1 ELSE 0 END, COALESCE(d.deuda, 0) DESC, c.id DESC
    $limitSQL
";

if (!empty($params)) {
    $stmtC = $conn->prepare($sqlClientes);
    $stmtC->bind_param($types, ...$params);
    $stmtC->execute();
    $resClientes = $stmtC->get_result();
} else {
    $resClientes = $conn->query($sqlClientes);
}
?>

<main class="pt-24 pb-28 px-4 sm:px-6 md:px-8 w-full transition-all">
    <div class="w-full space-y-5">

        <!-- ======================= TARJETAS RESUMEN (KPIs) ======================= -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Clientes Registrados</span>
                    <h3 class="text-2xl font-black text-noir mt-0.5"><?= intval($kpis['total_clientes']) ?></h3>
                    <span class="text-[11px] text-zinc-500">Activos en directorio</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-users-three"></i>
                </div>
            </div>

            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Con Crédito Habilitado</span>
                    <h3 class="text-2xl font-black text-emerald-700 mt-0.5"><?= intval($kpis['con_credito']) ?></h3>
                    <span class="text-[11px] text-zinc-500">Autorizados para fiado</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-handshake"></i>
                </div>
            </div>

            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Clientes con Saldo</span>
                    <h3 class="text-2xl font-black text-amber-700 mt-0.5"><?= intval($kpis['con_deuda']) ?></h3>
                    <span class="text-[11px] text-zinc-500">Cuentas pendientes</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-clock-countdown"></i>
                </div>
            </div>

            <div class="frosted-card rounded-2xl p-4 shadow-xs border border-rose-200/80 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800">Total por Cobrar</span>
                    <h3 class="text-2xl font-black text-rose-700 mt-0.5">C$ <?= number_format(floatval($kpis['cartera_total']), 2) ?></h3>
                    <span class="text-[10px] font-semibold text-zinc-500">≈ $<?= number_format(floatval($kpis['cartera_total']) / $tasaCambio, 2) ?> USD</span>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-pink-100 text-pink-600 flex items-center justify-center text-2xl">
                    <i class="ph-duotone ph-wallet"></i>
                </div>
            </div>
        </div>

        <!-- ======================= BARRA DE FILTROS Y ACCIONES ======================= -->
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 frosted-card p-4 rounded-2xl shadow-sm">
            <form method="GET" action="clientes.php" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1 flex-wrap">
                <div class="relative w-full sm:w-64">
                    <input type="text" name="buscar" value="<?= htmlspecialchars($buscar) ?>" placeholder="Buscar por nombre, teléfono o cédula..." class="w-full bg-white border border-rose-200 rounded-xl pl-9 pr-3 py-2 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-2.5 text-rose-400 text-sm"></i>
                </div>

                <select name="credito" onchange="this.form.submit()" class="bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs text-noir font-semibold focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                    <option value="todos" <?= $filtroCredito === 'todos' ? 'selected' : '' ?>>Crédito: Todos</option>
                    <option value="con_deuda" <?= $filtroCredito === 'con_deuda' ? 'selected' : '' ?>>Con saldo pendiente</option>
                    <option value="con_credito" <?= $filtroCredito === 'con_credito' ? 'selected' : '' ?>>Crédito habilitado</option>
                    <option value="sin_credito" <?= $filtroCredito === 'sin_credito' ? 'selected' : '' ?>>Solo contado</option>
                </select>

                <select name="estado" onchange="this.form.submit()" class="bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs text-noir font-semibold focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                    <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Estado: Todos</option>
                    <option value="activos" <?= $filtroEstado === 'activos' ? 'selected' : '' ?>>Activos</option>
                    <option value="inactivos" <?= $filtroEstado === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
                </select>

                <div class="flex items-center gap-1.5 bg-white border border-rose-200 px-3 py-1.5 rounded-xl text-xs font-bold text-zinc-700">
                    <span class="text-rose-800">Mostrar:</span>
                    <select name="mostrar" onchange="this.form.submit()" class="bg-rose-50/50 border border-rose-200 rounded-lg px-2 py-0.5 text-xs text-noir font-bold cursor-pointer">
                        <option value="5" <?= (string)$porPagina === '5' ? 'selected' : '' ?>>5</option>
                        <option value="10" <?= (string)$porPagina === '10' ? 'selected' : '' ?>>10</option>
                        <option value="50" <?= (string)$porPagina === '50' ? 'selected' : '' ?>>50</option>
                        <option value="100" <?= (string)$porPagina === '100' ? 'selected' : '' ?>>100</option>
                        <option value="todos" <?= (string)$porPagina === 'todos' ? 'selected' : '' ?>>Todos</option>
                    </select>
                </div>

                <?php if ($buscar !== '' || $filtroEstado !== 'todos' || $filtroCredito !== 'todos'): ?>
                    <a href="clientes.php" class="px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-100 text-center">
                        Limpiar
                    </a>
                <?php endif; ?>
            </form>

            <div class="flex items-center gap-2 shrink-0">
                <a href="creditos.php" class="px-3.5 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-900 text-xs font-bold flex items-center gap-1.5 transition-all">
                    <i class="ph-bold ph-hand-coins text-sm"></i>
                    <span>Ir a Créditos</span>
                </a>
                <button type="button" onclick="exportarClientesExcel()" class="px-3.5 py-2.5 rounded-xl bg-white border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-50 flex items-center gap-1.5 cursor-pointer transition-all">
                    <i class="ph-bold ph-file-xls text-base text-rose-600"></i>
                    <span>Excel</span>
                </button>
                <button type="button" onclick="abrirModalNuevoCliente()" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 text-white font-bold text-xs shadow-md shadow-rose-400/30 flex items-center gap-1.5 cursor-pointer transition-all">
                    <i class="ph-bold ph-user-plus text-sm"></i>
                    <span>Nuevo Cliente</span>
                </button>
            </div>
        </div>

        <!-- ======================= TABLA DE CLIENTES ======================= -->
        <div class="frosted-card rounded-2xl overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-[11px] border-b border-rose-200">
                        <tr>
                            <th class="py-3.5 px-3 text-center w-12">#</th>
                            <th class="py-3.5 px-4">Cliente / Contacto</th>
                            <th class="py-3.5 px-4">Crédito y Tope</th>
                            <th class="py-3.5 px-4">Día de Pago</th>
                            <th class="py-3.5 px-4 text-right">Saldo Pendiente</th>
                            <th class="py-3.5 px-4 text-center">Estado</th>
                            <th class="py-3.5 px-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-100 text-noir">
                        <?php if ($resClientes && $resClientes->num_rows > 0): ?>
                            <?php
                            $idx = 0;
                            while ($cli = $resClientes->fetch_assoc()):
                                $numeroFila = ($porPagina === 'todos') ? ($idx + 1) : (($pagina - 1) * (int)$porPagina) + $idx + 1;
                                $idx++;
                                $esGeneral = (intval($cli['id']) === 1);
                                $activo    = (intval($cli['activo']) === 1);
                                $permCred  = (intval($cli['permite_credito']) === 1 && !$esGeneral);
                                $deuda     = round(floatval($cli['deuda_actual']), 2);
                                $limite    = ($cli['limite_credito'] !== null && $cli['limite_credito'] !== '') ? floatval($cli['limite_credito']) : null;
                                $tipoDia   = $cli['tipo_dia_pago'] ?? 'FLEXIBLE';
                                $diaPago   = $cli['dia_pago'];

                                if ($tipoDia === '15') $txtDia = 'Día 15';
                                elseif ($tipoDia === '30') $txtDia = 'Día 30';
                                elseif ($tipoDia === 'PERSONALIZADO' && !empty($diaPago)) $txtDia = 'Día ' . intval($diaPago) . ' de cada mes';
                                else $txtDia = 'Flexible';
                            ?>
                                <tr class="hover:bg-white/60 transition-colors <?= !$activo ? 'opacity-60 bg-zinc-50/40' : '' ?>">
                                    <td class="py-3.5 px-3 text-center font-bold text-zinc-500"><?= $numeroFila ?></td>

                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-noir text-xs sm:text-sm"><?= htmlspecialchars($cli['nombre']) ?></span>
                                            <?php if ($esGeneral): ?>
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase bg-zinc-100 text-zinc-600 border border-zinc-200">Predeterminado</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-[11px] text-zinc-500 flex items-center gap-2.5 flex-wrap mt-0.5">
                                            <?php if (!empty($cli['telefono']) && $cli['telefono'] !== 'N/A'): ?>
                                                <span><i class="ph-bold ph-phone text-rose-500"></i> <?= htmlspecialchars($cli['telefono']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($cli['cedula_ruc']) && $cli['cedula_ruc'] !== 'N/A'): ?>
                                                <span><i class="ph-bold ph-identification-card text-rose-500"></i> <?= htmlspecialchars($cli['cedula_ruc']) ?></span>
                                            <?php endif; ?>
                                            <span class="text-zinc-400">· <?= intval($cli['total_compras']) ?> compra(s)</span>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-4">
                                        <?php if ($esGeneral): ?>
                                            <span class="text-[11px] text-zinc-400 italic">Solo contado</span>
                                        <?php elseif ($permCred): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                <i class="ph-bold ph-check-circle"></i> Habilitado
                                            </span>
                                            <div class="text-[10px] text-zinc-600 font-semibold mt-1">
                                                Tope: <b class="text-noir"><?= $limite !== null ? ('C$ ' . number_format($limite, 2)) : 'Sin límite' ?></b>
                                            </div>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-zinc-100 text-zinc-600 border border-zinc-200">
                                                Solo contado
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <?php if ($permCred): ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200/80 text-rose-800 text-[11px] font-bold">
                                                <i class="ph-bold ph-calendar-blank"></i> <?= htmlspecialchars($txtDia) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-zinc-400">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <?php if ($deuda > 0): ?>
                                            <span class="font-serif font-black text-base text-rose-700 block leading-tight">C$ <?= number_format($deuda, 2) ?></span>
                                            <span class="text-[10px] font-bold text-amber-700"><?= intval($cli['facturas_pendientes']) ?> factura(s) pend.</span>
                                        <?php else: ?>
                                            <span class="text-xs font-bold text-emerald-700">C$ 0.00</span>
                                            <span class="block text-[10px] text-zinc-400">Solvente</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="py-3.5 px-4 text-center">
                                        <?php if ($activo): ?>
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 border border-emerald-200">Activo</span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-red-100 text-red-700 border border-red-200">Inactivo</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="py-3.5 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <!-- Estado de cuenta / Historial -->
                                            <button type="button" onclick="verEstadoCuentaCliente(<?= intval($cli['id']) ?>)" title="Ver Estado de Cuenta e Historial" class="w-8 h-8 rounded-xl bg-white hover:bg-rose-50 text-noir hover:text-rose-700 border border-rose-200 flex items-center justify-center transition-all cursor-pointer">
                                                <i class="ph-bold ph-eye text-sm"></i>
                                            </button>

                                            <?php if ($deuda > 0): ?>
                                                <!-- Ir a abonar -->
                                                <a href="creditos.php?cliente_id=<?= intval($cli['id']) ?>" title="Ver créditos / Registrar abono" class="w-8 h-8 rounded-xl bg-amber-50 hover:bg-amber-500 text-amber-700 hover:text-white border border-amber-200 flex items-center justify-center transition-all">
                                                    <i class="ph-bold ph-hand-coins text-sm"></i>
                                                </a>

                                                <!-- Recordatorio WhatsApp -->
                                                <?php if (!empty($cli['telefono']) && $cli['telefono'] !== 'N/A'): ?>
                                                    <button type="button" onclick="enviarRecordatorioWhatsApp('<?= htmlspecialchars(addslashes($cli['nombre'])) ?>', '<?= htmlspecialchars(addslashes($cli['telefono'])) ?>', <?= number_format($deuda, 2, '.', '') ?>)" title="Enviar recordatorio de saldo por WhatsApp" class="w-8 h-8 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 flex items-center justify-center transition-all cursor-pointer">
                                                        <i class="ph-bold ph-whatsapp-logo text-sm"></i>
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <?php if (!$esGeneral): ?>
                                                <!-- Editar -->
                                                <button type="button" onclick="abrirModalEditarCliente(<?= intval($cli['id']) ?>)" title="Editar cliente" class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 flex items-center justify-center transition-all cursor-pointer">
                                                    <i class="ph-bold ph-pencil-simple text-sm"></i>
                                                </button>

                                                <?php if ($es_admin): ?>
                                                    <!-- Activar / Inactivar -->
                                                    <button type="button" onclick="cambiarEstadoCliente(<?= intval($cli['id']) ?>, <?= $activo ? 0 : 1 ?>, '<?= htmlspecialchars(addslashes($cli['nombre'])) ?>')" title="<?= $activo ? 'Inactivar cliente' : 'Reactivar cliente' ?>" class="w-8 h-8 rounded-xl <?= $activo ? 'bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border-red-200' : 'bg-emerald-50 hover:bg-emerald-600 text-emerald-600 hover:text-white border-emerald-200' ?> border flex items-center justify-center transition-all cursor-pointer">
                                                        <i class="ph-bold <?= $activo ? 'ph-prohibit' : 'ph-check' ?> text-sm"></i>
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="py-12 text-center text-rose-400 italic">
                                    No se encontraron clientes con los filtros seleccionados.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginación -->
            <div class="px-6 py-4 bg-rose-50/30 border-t border-rose-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                <?php
                $inicioMostrado = ($porPagina === 'todos') ? 1 : (($pagina - 1) * (int)$porPagina) + 1;
                $finMostrado    = ($porPagina === 'todos') ? $totalRegistros : min($pagina * (int)$porPagina, $totalRegistros);
                ?>
                <div class="text-xs font-semibold text-zinc-600">
                    Mostrando <b><?= $totalRegistros > 0 ? $inicioMostrado : 0 ?></b> - <b><?= $finMostrado ?></b> de <b><?= $totalRegistros ?></b> clientes
                </div>

                <?php if ($porPagina !== 'todos' && $totalPaginas > 1): ?>
                    <?php
                    $qParams = "&mostrar=" . urlencode($porPagina)
                        . "&buscar=" . urlencode($buscar)
                        . "&estado=" . urlencode($filtroEstado)
                        . "&credito=" . urlencode($filtroCredito);
                    ?>
                    <div class="flex items-center gap-1.5">
                        <?php if ($pagina > 1): ?>
                            <a href="?pagina=<?= $pagina - 1 ?><?= $qParams ?>" class="px-3 py-1.5 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50">←</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                            <a href="?pagina=<?= $i ?><?= $qParams ?>" class="px-3 py-1.5 rounded-xl text-xs font-bold <?= $i == $pagina ? 'bg-rose-600 text-white' : 'border border-rose-200 bg-white hover:bg-rose-50 text-rose-900' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($pagina < $totalPaginas): ?>
                            <a href="?pagina=<?= $pagina + 1 ?><?= $qParams ?>" class="px-3 py-1.5 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50">→</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- ======================= MODAL CREAR / EDITAR CLIENTE ======================= -->
<div id="modal-cliente" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/50 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
                    <i class="ph-duotone ph-user-circle-plus"></i>
                </div>
                <div>
                    <h3 id="titulo-modal-cliente" class="font-serif font-bold text-lg text-noir leading-tight">Nuevo Cliente</h3>
                    <p class="text-[11px] text-rose-700 font-medium">Datos de contacto y configuración de crédito</p>
                </div>
            </div>
            <button type="button" onclick="cerrarModalCliente()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <form id="form-cliente" class="p-6 space-y-4 overflow-y-auto flex-1 text-xs">
            <input type="hidden" id="cli_id" name="id" value="">
            <input type="hidden" id="cli_accion" name="accion" value="guardar">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-rose-900 mb-1">Nombre Completo <span class="text-rose-600">*</span></label>
                    <input type="text" id="cli_nombre" name="nombre" required placeholder="Ej: María Fernanda López" class="w-full px-3.5 py-2.5 bg-rose-50/40 border border-rose-200 rounded-xl text-noir font-semibold focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>

                <div>
                    <label class="block font-bold text-rose-900 mb-1">Teléfono / WhatsApp</label>
                    <input type="text" id="cli_telefono" name="telefono" placeholder="Ej: 8888-8888" class="w-full px-3.5 py-2.5 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>

                <div>
                    <label class="block font-bold text-rose-900 mb-1">Cédula / RUC <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                    <input type="text" id="cli_cedula" name="cedula_ruc" placeholder="Ej: 001-010190-0001A" class="w-full px-3.5 py-2.5 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>

                <div>
                    <label class="block font-bold text-rose-900 mb-1">Correo <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                    <input type="email" id="cli_email" name="email" placeholder="cliente@correo.com" class="w-full px-3.5 py-2.5 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>

                <div>
                    <label class="block font-bold text-rose-900 mb-1">Dirección <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                    <input type="text" id="cli_direccion" name="direccion" placeholder="Barrio, referencia o lugar de trabajo" class="w-full px-3.5 py-2.5 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
            </div>

            <!-- SECCIÓN DE CRÉDITO / FIADO -->
            <div class="p-4 rounded-2xl bg-rose-50/60 border border-rose-200 space-y-3.5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h4 class="font-bold text-noir text-xs flex items-center gap-1.5">
                            <i class="ph-bold ph-handshake text-rose-600 text-sm"></i>
                            Configuración de Crédito / Fiado
                        </h4>
                        <p class="text-[10px] text-zinc-500">
                            <?= $es_admin ? 'Activa si este cliente puede llevar perfumes al crédito' : 'Solo un administrador puede habilitar crédito o cambiar topes' ?>
                        </p>
                    </div>
                    <?php if ($es_admin): ?>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="cli_permite_credito" name="permite_credito" value="1" onchange="toggleOpcionesCreditoCliente()" class="w-4 h-4 rounded text-rose-600 border-rose-300 focus:ring-rose-500 cursor-pointer">
                            <span class="font-bold text-rose-800 text-xs">Permitir Fiado</span>
                        </label>
                    <?php else: ?>
                        <span class="px-2.5 py-1 rounded-lg bg-zinc-100 text-zinc-500 text-[10px] font-bold">Solo Admin</span>
                    <?php endif; ?>
                </div>

                <?php if ($es_admin): ?>
                    <div id="bloque-opciones-credito" class="hidden space-y-3 pt-3 border-t border-rose-200/80">
                        <div>
                            <label class="block font-bold text-rose-900 mb-1">
                                Tope Máximo de Crédito en C$ <span class="text-emerald-700 font-semibold">(Opcional — vacío = Sin límite)</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 font-bold text-rose-500">C$</span>
                                <input type="number" step="0.01" min="0" id="cli_limite_credito" name="limite_credito" placeholder="Déjalo vacío para sin tope (amigos / confianza)" class="w-full pl-9 pr-3 py-2 bg-white border border-rose-200 rounded-xl font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-rose-900 mb-1.5">Día de Pago Acordado</label>
                            <input type="hidden" id="cli_tipo_dia_pago" name="tipo_dia_pago" value="FLEXIBLE">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <button type="button" data-tipo-dia="FLEXIBLE" onclick="seleccionarTipoDiaPago('FLEXIBLE')" class="btn-tipo-dia py-2 px-2 rounded-xl text-[11px] font-bold border transition-all cursor-pointer">
                                    Flexible
                                </button>
                                <button type="button" data-tipo-dia="15" onclick="seleccionarTipoDiaPago('15')" class="btn-tipo-dia py-2 px-2 rounded-xl text-[11px] font-bold border transition-all cursor-pointer">
                                    Día 15
                                </button>
                                <button type="button" data-tipo-dia="30" onclick="seleccionarTipoDiaPago('30')" class="btn-tipo-dia py-2 px-2 rounded-xl text-[11px] font-bold border transition-all cursor-pointer">
                                    Día 30
                                </button>
                                <button type="button" data-tipo-dia="PERSONALIZADO" onclick="seleccionarTipoDiaPago('PERSONALIZADO')" class="btn-tipo-dia py-2 px-2 rounded-xl text-[11px] font-bold border transition-all cursor-pointer">
                                    Otro día...
                                </button>
                            </div>

                            <div id="wrap-dia-personalizado" class="hidden mt-2.5 flex items-center gap-2.5 bg-white p-2.5 rounded-xl border border-rose-200">
                                <label for="cli_dia_pago" class="font-bold text-noir text-xs whitespace-nowrap">Digitar día del mes (1 - 31):</label>
                                <input type="number" min="1" max="31" id="cli_dia_pago" name="dia_pago" placeholder="Ej: 5, 10, 20..." class="w-24 px-3 py-1.5 bg-rose-50/50 border border-rose-300 rounded-lg font-extrabold text-center text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <label class="block font-bold text-rose-900 mb-1">Notas / Referencia <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                <textarea id="cli_notas" name="notas" rows="2" placeholder="Ej: Amigo de confianza, paga cada quincena, trabaja en..." class="w-full px-3.5 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"></textarea>
            </div>

            <div class="pt-2 flex justify-end gap-2.5 border-t border-rose-100">
                <button type="button" onclick="cerrarModalCliente()" class="px-4 py-2.5 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-800 font-bold text-xs cursor-pointer">
                    Cancelar
                </button>
                <button type="submit" id="btn-guardar-cliente" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 text-white font-bold text-xs shadow-md cursor-pointer">
                    Guardar Cliente
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================= MODAL ESTADO DE CUENTA DEL CLIENTE ======================= -->
<div id="modal-estado-cuenta" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-3xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/50 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
                    <i class="ph-duotone ph-identification-badge"></i>
                </div>
                <div>
                    <h3 id="ec-nombre" class="font-serif font-bold text-lg text-noir leading-tight">Estado de Cuenta</h3>
                    <p id="ec-subtitulo" class="text-[11px] text-rose-700 font-medium">Historial de compras y abonos</p>
                </div>
            </div>
            <button type="button" onclick="cerrarModalEstadoCuenta()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <div id="ec-cargando" class="py-16 text-center text-rose-600 flex items-center justify-center gap-2">
            <i class="ph-bold ph-spinner animate-spin text-xl"></i>
            <span class="text-xs font-semibold">Cargando estado de cuenta...</span>
        </div>

        <div id="ec-contenido" class="p-6 space-y-4 overflow-y-auto hidden text-xs">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="p-3 rounded-2xl bg-rose-50/70 border border-rose-200">
                    <span class="text-[10px] font-bold uppercase text-rose-800 block">Saldo Pendiente</span>
                    <span id="ec-deuda" class="font-serif font-black text-lg text-rose-700">C$ 0.00</span>
                </div>
                <div class="p-3 rounded-2xl bg-emerald-50/70 border border-emerald-200">
                    <span class="text-[10px] font-bold uppercase text-emerald-800 block">Total Comprado</span>
                    <span id="ec-comprado" class="font-serif font-black text-lg text-emerald-700">C$ 0.00</span>
                </div>
                <div class="p-3 rounded-2xl bg-white border border-rose-200">
                    <span class="text-[10px] font-bold uppercase text-zinc-500 block">Tope de Crédito</span>
                    <span id="ec-limite" class="font-bold text-sm text-noir">Sin límite</span>
                </div>
                <div class="p-3 rounded-2xl bg-white border border-rose-200">
                    <span class="text-[10px] font-bold uppercase text-zinc-500 block">Día de Pago</span>
                    <span id="ec-dia-pago" class="font-bold text-sm text-noir">Flexible</span>
                </div>
            </div>

            <div>
                <h4 class="font-bold text-noir text-xs uppercase tracking-wider mb-2">Últimas Compras / Facturas</h4>
                <div class="rounded-2xl border border-rose-200 overflow-hidden">
                    <table class="w-full text-left text-[11px]">
                        <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-[10px]">
                            <tr>
                                <th class="py-2 px-3">Factura</th>
                                <th class="py-2 px-3">Fecha</th>
                                <th class="py-2 px-3">Tipo</th>
                                <th class="py-2 px-3 text-right">Total</th>
                                <th class="py-2 px-3 text-right">Saldo</th>
                                <th class="py-2 px-3 text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody id="ec-tabla-ventas" class="divide-y divide-rose-100"></tbody>
                    </table>
                </div>
            </div>

            <div>
                <h4 class="font-bold text-noir text-xs uppercase tracking-wider mb-2">Últimos Abonos Registrados</h4>
                <div class="rounded-2xl border border-rose-200 overflow-hidden">
                    <table class="w-full text-left text-[11px]">
                        <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-[10px]">
                            <tr>
                                <th class="py-2 px-3">Fecha</th>
                                <th class="py-2 px-3">Factura</th>
                                <th class="py-2 px-3">Tipo</th>
                                <th class="py-2 px-3 text-right">Monto</th>
                                <th class="py-2 px-3 text-right">Saldo Nuevo</th>
                            </tr>
                        </thead>
                        <tbody id="ec-tabla-abonos" class="divide-y divide-rose-100"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="border-t border-rose-100 px-6 py-3.5 bg-rose-50/30 flex justify-between items-center shrink-0">
            <a id="ec-btn-ir-creditos" href="creditos.php" class="hidden px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold items-center gap-1.5">
                <i class="ph-bold ph-hand-coins"></i> Ir a Registrar Abono
            </a>
            <button type="button" onclick="cerrarModalEstadoCuenta()" class="ml-auto px-4 py-2 rounded-xl border border-rose-200 bg-white text-rose-800 text-xs font-bold hover:bg-rose-50 cursor-pointer">
                Cerrar
            </button>
        </div>
    </div>
</div>

<script>
    const ES_ADMIN_CLIENTES = <?= json_encode($es_admin) ?>;
    const TASA_CAMBIO_CLIENTES = <?= json_encode($tasaCambio) ?>;
</script>

<?php include 'includes/footer.php'; ?>
<script src="<?= BASE_PATH ?>/assets/js/clientes.js?v=<?= time() ?>"></script>

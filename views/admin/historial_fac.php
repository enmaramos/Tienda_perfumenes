<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
require_once __DIR__ . '/../../config/conexion.php';

$usuarioId   = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
$nombreUser  = $_SESSION['nombre_usuario'] ?? 'Usuario';
$rol_id      = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre  = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin    = ($rol_id === 1 || $rol_id === 3 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');
$tasaCambio  = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;

// ==========================================
// PARÁMETROS DE FILTRADO Y PAGINACIÓN
// ==========================================
$porPagina    = isset($_GET['mostrar']) ? $_GET['mostrar'] : 10;
$pagina       = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$filtroCaja   = isset($_GET['caja']) ? trim($_GET['caja']) : 'todas';
$filtroFecha  = ($es_admin && isset($_GET['fecha'])) ? trim($_GET['fecha']) : '';
$filtroEstado = isset($_GET['estado']) ? trim($_GET['estado']) : 'todos';
$filtroBuscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// ==========================================
// CONSTRUCCIÓN DE CONDICIONES WHERE
// ==========================================
$whereClauses = [];
$params       = [];
$types        = "";

// Rol: Si NO es admin, solo ve sus propias ventas acumuladas
if (!$es_admin) {
    $whereClauses[] = "v.usuario_id = ?";
    $params[] = $usuarioId;
    $types   .= "i";
}

// Filtro por Caja / Turno (o Ventas Directas sin caja)
if (!empty($filtroCaja) && $filtroCaja !== 'todas') {
    if ($filtroCaja === 'directa') {
        $whereClauses[] = "v.caja_id IS NULL";
    } else {
        $whereClauses[] = "v.caja_id = ?";
        $params[] = intval($filtroCaja);
        $types   .= "i";
    }
}

// Filtro por Fecha (Solo Administrador)
if (!empty($filtroFecha)) {
    $whereClauses[] = "DATE(v.fecha) = ?";
    $params[] = $filtroFecha;
    $types   .= "s";
}

// Filtro por Estado (Completada / Crédito / Anulada)
if (!empty($filtroEstado) && $filtroEstado !== 'todos') {
    if (strtoupper($filtroEstado) === 'ANULADO') {
        $whereClauses[] = "v.status IN ('ANULADO', 'CANCELADO')";
    } elseif (strtoupper($filtroEstado) === 'CREDITO') {
        $whereClauses[] = "v.tipo_venta = 'CREDITO' AND v.status NOT IN ('ANULADO', 'CANCELADO')";
    } else {
        $whereClauses[] = "v.status NOT IN ('ANULADO', 'CANCELADO')";
    }
}

// Filtro Buscar por N° factura o cliente
if (!empty($filtroBuscar)) {
    $whereClauses[] = "(v.numero_factura LIKE ? OR c.nombre LIKE ? OR v.cliente_nombre LIKE ?)";
    $likeBuscar = "%" . $filtroBuscar . "%";
    $params[] = $likeBuscar;
    $params[] = $likeBuscar;
    $params[] = $likeBuscar;
    $types   .= "sss";
}

$sqlWhere = !empty($whereClauses) ? " WHERE " . implode(" AND ", $whereClauses) : "";

// ==========================================
// 1. TOTAL DE REGISTROS (PARA PAGINACIÓN)
// ==========================================
$sqlTotal = "SELECT COUNT(*) AS total FROM ventas v LEFT JOIN clientes c ON v.cliente_id = c.id $sqlWhere";
if (!empty($params)) {
    $stmtT = $conn->prepare($sqlTotal);
    $stmtT->bind_param($types, ...$params);
    $stmtT->execute();
    $totalRegistros = intval($stmtT->get_result()->fetch_assoc()['total'] ?? 0);
    $stmtT->close();
} else {
    $resT = $conn->query($sqlTotal);
    $totalRegistros = intval($resT->fetch_assoc()['total'] ?? 0);
}

$totalPaginas = ($porPagina === "todos") ? 1 : max(1, (int)ceil($totalRegistros / (int)$porPagina));
if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}

// ==========================================
// 2. SUMA TOTAL (EXCLUYENDO ANULADOS / CANCELADOS)
// ==========================================
$sqlSuma = "
    SELECT 
        COALESCE(SUM(CASE WHEN v.status NOT IN ('ANULADO', 'CANCELADO') THEN v.total ELSE 0 END), 0) AS suma_total,
        COALESCE(SUM(CASE WHEN v.status NOT IN ('ANULADO', 'CANCELADO') THEN 1 ELSE 0 END), 0) AS cant_validas,
        COALESCE(SUM(CASE WHEN v.status IN ('ANULADO', 'CANCELADO') THEN 1 ELSE 0 END), 0) AS cant_anuladas
    FROM ventas v
    LEFT JOIN clientes c ON v.cliente_id = c.id
    $sqlWhere
";
if (!empty($params)) {
    $stmtS = $conn->prepare($sqlSuma);
    $stmtS->bind_param($types, ...$params);
    $stmtS->execute();
    $rowSuma = $stmtS->get_result()->fetch_assoc();
    $stmtS->close();
} else {
    $rowSuma = $conn->query($sqlSuma)->fetch_assoc();
}
$sumaTotalValidaUSD = floatval($rowSuma['suma_total'] ?? 0);
$cantValidas        = intval($rowSuma['cant_validas'] ?? 0);
$cantAnuladas       = intval($rowSuma['cant_anuladas'] ?? 0);

// ==========================================
// 3. CONSULTA PAGINADA DE VENTAS
// ==========================================
$limitSQL = "";
if ($porPagina !== "todos") {
    $inicio = ($pagina - 1) * (int)$porPagina;
    $limitSQL = " LIMIT " . (int)$inicio . ", " . (int)$porPagina;
}

$sqlVentas = "
    SELECT v.id, v.numero_factura, v.fecha, v.total, v.subtotal, v.metodo_pago,
           v.tipo_venta, v.estado_pago, v.monto_pagado, v.saldo_pendiente, v.status, v.caja_id, v.usuario_id,
           COALESCE(c.nombre, v.cliente_nombre, 'Cliente General') AS nombre_cliente,
           COALESCE(u.nombre, 'Cajero') AS nombre_cajero
    FROM ventas v
    LEFT JOIN clientes c ON v.cliente_id = c.id
    LEFT JOIN usuarios u ON v.usuario_id = u.id
    $sqlWhere
    ORDER BY v.id DESC
    $limitSQL
";

if (!empty($params)) {
    $stmtV = $conn->prepare($sqlVentas);
    $stmtV->bind_param($types, ...$params);
    $stmtV->execute();
    $resVentas = $stmtV->get_result();
} else {
    $resVentas = $conn->query($sqlVentas);
}

// Consultar turnos de caja para el selector de cuadre y control administrativo
if ($es_admin) {
    $sqlCajas = "SELECT id, fecha_apertura, status, monto_inicial FROM cajas ORDER BY id DESC LIMIT 25";
} else {
    $sqlCajas = "SELECT id, fecha_apertura, status, monto_inicial FROM cajas WHERE usuario_id = $usuarioId ORDER BY id DESC LIMIT 25";
}
$resCajasFiltro = $conn->query($sqlCajas);

// Consultar usuarios para el modal de exportación (solo administradores)
$usuariosParaExportar = [];
if ($es_admin) {
    $sqlUsers = "SELECT id, nombre FROM usuarios ORDER BY nombre ASC";
    $resUsers = $conn->query($sqlUsers);
    if ($resUsers) {
        while ($u = $resUsers->fetch_assoc()) {
            $usuariosParaExportar[] = $u;
        }
    }
}
?>

<main class="pt-24 pb-20 px-4 sm:px-6 md:px-8 w-full transition-all">

      <!-- 4. VISTA: FACTURAS DE VENTAS (POS) -->
      <div id="vista-facturas" class="space-y-4">
        <!-- Barra Superior de Búsqueda, Filtro por Caja, Fecha y Mostrar filas -->
        <form method="GET" action="historial_fac.php" id="form-filtros-facturas" class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 frosted-card p-4 rounded-2xl shadow-sm">
          <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1 min-w-0 flex-wrap">
            <!-- Buscador por texto -->
            <div class="relative w-full sm:w-64 shrink-0">
              <input type="text" name="buscar" id="filtro-facturas" value="<?= htmlspecialchars($filtroBuscar) ?>" placeholder="Buscar por N° factura o cliente..." class="w-full bg-white border border-rose-200 rounded-xl pl-9 pr-3 py-2 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
              <i class="ph-bold ph-magnifying-glass absolute left-3 top-2.5 text-rose-400 text-sm"></i>
            </div>

            <!-- Selector de Caja / Turno para Cuadre Diario -->
            <div class="relative w-full sm:w-56 shrink-0">
              <select name="caja" id="filtro-caja-select" onchange="this.form.submit()" class="w-full bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs text-noir font-semibold focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                <option value="todas">
                  <?= $es_admin ? 'Todas las Cajas / Turnos' : 'Todos mis turnos acumulados' ?>
                </option>
                <?php if ($es_admin): ?>
                  <option value="directa" <?= (string)$filtroCaja === 'directa' ? 'selected' : '' ?>>
                    Ventas Directas (Sin Caja)
                  </option>
                <?php endif; ?>
                <?php if ($resCajasFiltro && $resCajasFiltro->num_rows > 0): ?>
                  <?php while ($cj = $resCajasFiltro->fetch_assoc()): ?>
                    <option value="<?= $cj['id'] ?>" <?= (string)$filtroCaja === (string)$cj['id'] ? 'selected' : '' ?>>
                      Caja #<?= $cj['id'] ?> (<?= strtoupper($cj['status']) ?> - <?= date('d/m/Y', strtotime($cj['fecha_apertura'])) ?>)
                    </option>
                  <?php endwhile; ?>
                <?php endif; ?>
              </select>
            </div>

            <!-- Filtro por Fecha (Solo para Administradores, sin la "x" y con texto claro "Filtrar por fecha:") -->
            <?php if ($es_admin): ?>
              <div class="flex items-center gap-2 bg-white border border-rose-200 px-3 py-1.5 rounded-xl w-full sm:w-auto shrink-0">
                <i class="ph-bold ph-calendar text-rose-500 text-sm"></i>
                <span class="text-xs font-bold text-rose-800 whitespace-nowrap">Filtrar por fecha:</span>
                <input type="date" name="fecha" id="filtro-fecha-admin" value="<?= htmlspecialchars($filtroFecha) ?>" onchange="this.form.submit()" class="bg-transparent text-xs text-noir font-semibold focus:outline-none cursor-pointer">
              </div>
            <?php endif; ?>

            <!-- Filtro por Estado (Completadas / Anuladas / Todos) -->
            <div class="relative w-full sm:w-44 shrink-0">
              <select name="estado" id="filtro-estado-select" onchange="this.form.submit()" class="w-full bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs text-noir font-semibold focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos los estados</option>
                <option value="COMPLETADO" <?= strtoupper($filtroEstado) === 'COMPLETADO' ? 'selected' : '' ?>>Completadas</option>
                <option value="CREDITO" <?= strtoupper($filtroEstado) === 'CREDITO' ? 'selected' : '' ?>>Ventas al Crédito</option>
                <option value="ANULADO" <?= strtoupper($filtroEstado) === 'ANULADO' ? 'selected' : '' ?>>Anuladas</option>
              </select>
            </div>

            <!-- Selector de filas por página (5, 10, 50, 100, todos) -->
            <div class="flex items-center gap-2 bg-white/80 border border-rose-200 px-3 py-1.5 rounded-xl text-xs font-bold text-zinc-700 w-full sm:w-auto shrink-0 justify-between sm:justify-start">
              <span class="text-xs text-rose-800">Mostrar:</span>
              <select name="mostrar" onchange="this.form.submit()" class="bg-rose-50/50 border border-rose-200 rounded-lg px-2 py-1 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer font-bold">
                <option value="5" <?= (string)$porPagina === "5" ? 'selected' : '' ?>>5</option>
                <option value="10" <?= (string)$porPagina === "10" ? 'selected' : '' ?>>10</option>
                <option value="50" <?= (string)$porPagina === "50" ? 'selected' : '' ?>>50</option>
                <option value="100" <?= (string)$porPagina === "100" ? 'selected' : '' ?>>100</option>
                <option value="todos" <?= (string)$porPagina === 'todos' ? 'selected' : '' ?>>Todos</option>
              </select>
              <span class="text-zinc-500 hidden sm:inline text-xs">x pág.</span>
            </div>
          </div>

          <!-- Botón Exportar con ícono ph-file-xls -->
          <button type="button" id="btn-exportar-facturas" onclick="modalExportarFacturas()" class="px-4 py-2 rounded-xl bg-white border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-50 flex items-center justify-center gap-2 cursor-pointer shadow-2xs transition-all shrink-0">
            <i class="ph-bold ph-file-xls text-base text-rose-600"></i>
            <span>Exportar</span>
          </button>
        </form>

        <!-- Tabla de Facturas -->
        <div class="frosted-card rounded-2xl overflow-hidden shadow-sm">
          <div class="overflow-x-auto">
            <table id="tabla-facturas" class="w-full text-left text-xs">
              <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-[11px] border-b border-rose-200">
                <tr>
                  <th class="py-3.5 px-3 text-center w-12 font-bold text-rose-900 text-xs">#</th>
                  <th class="py-3.5 px-4">N.º Factura</th>
                  <th class="py-3.5 px-4">Fecha y Hora</th>
                  <th class="py-3.5 px-4">Cliente</th>
                  <th class="py-3.5 px-4">Método</th>
                  <th class="py-3.5 px-4 text-right">Total</th>
                  <th class="py-3.5 px-4 text-center">Estado</th>
                  <th class="py-3.5 px-4 text-center">Acciones</th>
                </tr>
              </thead>
              <tbody id="cuerpo-facturas" class="divide-y divide-rose-100 text-noir">
                <?php if ($resVentas && $resVentas->num_rows > 0): ?>
                  <?php 
                    $idx = 0;
                    while ($fac = $resVentas->fetch_assoc()): 
                      $numeroFila = ($porPagina === "todos") ? ($idx + 1) : (($pagina - 1) * (int)$porPagina) + $idx + 1;
                      $idx++;
                      $esAnulada = in_array(strtoupper(trim($fac['status'] ?? '')), ['ANULADO', 'CANCELADO']);
                      $esCredito = (strtoupper(trim($fac['tipo_venta'] ?? 'CONTADO')) === 'CREDITO');
                      $saldoFac  = round(floatval($fac['saldo_pendiente'] ?? 0), 2);
                      $metodo    = strtoupper(trim($fac['metodo_pago'] ?? 'EFECTIVO'));
                      $totalNIO  = floatval($fac['total']);
                      $cajaIdRow = !empty($fac['caja_id']) ? $fac['caja_id'] : '';
                  ?>
                    <tr class="hover:bg-white/60 transition-colors fila-factura <?= $esAnulada ? 'opacity-65 bg-rose-50/20' : '' ?>"
                        data-caja="<?= $cajaIdRow ?>"
                        data-cajero="<?= htmlspecialchars($fac['nombre_cajero']) ?>"
                        data-fecha="<?= date('Y-m-d', strtotime($fac['fecha'])) ?>"
                        data-total="<?= number_format($totalNIO, 2, '.', '') ?>"
                        data-anulada="<?= $esAnulada ? '1' : '0' ?>">
                      <!-- Columna # (Numeración) -->
                      <td class="py-3.5 px-3 text-center font-bold text-zinc-500 text-xs whitespace-nowrap">
                        <?= $numeroFila ?>
                      </td>

                      <!-- N.º Factura -->
                      <td class="py-3.5 px-4 whitespace-nowrap col-factura">
                        <span class="font-mono font-bold text-rose-700 text-xs sm:text-sm">
                          #<?= htmlspecialchars($fac['numero_factura']) ?>
                        </span>
                        <div class="flex items-center gap-1.5 mt-0.5">
                          <?php if (!empty($fac['caja_id'])): ?>
                            <span class="text-[10px] font-bold text-zinc-500 bg-zinc-100 px-1.5 py-0.2 rounded">Caja #<?= $fac['caja_id'] ?></span>
                          <?php else: ?>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.2 rounded">Venta Directa</span>
                          <?php endif; ?>
                          <?php if ($es_admin): ?>
                            <span class="text-[10px] font-semibold text-rose-800" title="Vendedor responsable">
                              <i class="ph-bold ph-user text-[9px]"></i> <?= htmlspecialchars($fac['nombre_cajero']) ?>
                            </span>
                          <?php endif; ?>
                        </div>
                      </td>

                      <!-- Fecha y Hora -->
                      <td class="py-3.5 px-4 whitespace-nowrap text-zinc-600 col-fecha">
                        <?= date('d/m/Y h:i A', strtotime($fac['fecha'])) ?>
                      </td>

                      <!-- Cliente -->
                      <td class="py-3.5 px-4 font-semibold text-noir col-cliente">
                        <?= htmlspecialchars($fac['nombre_cliente']) ?>
                      </td>

                      <!-- Método -->
                      <td class="py-3.5 px-4 col-metodo">
                        <?php if ($esCredito): ?>
                          <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-900 border border-amber-200">
                            CRÉDITO / FIADO
                          </span>
                          <?php if (!$esAnulada && $saldoFac > 0): ?>
                            <span class="block text-[10px] font-bold text-rose-700 mt-1">Saldo: C$ <?= number_format($saldoFac, 2) ?></span>
                          <?php endif; ?>
                        <?php else: ?>
                          <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-zinc-100 text-zinc-700 border border-zinc-200/80">
                            <?= htmlspecialchars($metodo) ?>
                          </span>
                        <?php endif; ?>
                      </td>

                      <!-- Total (En Córdobas como moneda base) -->
                      <td class="py-3.5 px-4 text-right whitespace-nowrap col-total">
                        <span class="font-serif font-black text-lg sm:text-xl text-noir block leading-tight">
                          C$ <?= number_format($totalNIO, 2) ?>
                        </span>
                        <span class="text-[10px] text-rose-700 font-bold block mt-0.5">
                          ≈ $<?= number_format($totalNIO / $tasaCambio, 2) ?> USD
                        </span>
                      </td>

                      <!-- Estado -->
                      <td class="py-3.5 px-4 text-center col-estado">
                        <?php if ($esAnulada): ?>
                          <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-red-100 text-red-700 border border-red-200">
                            Anulada
                          </span>
                        <?php elseif ($esCredito && $saldoFac > 0): ?>
                          <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-100 text-amber-900 border border-amber-200">
                            <?= strtoupper($fac['estado_pago'] ?? 'PENDIENTE') ?>
                          </span>
                        <?php else: ?>
                          <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                            <?= $esCredito ? 'Pagado (Créd.)' : 'Completada' ?>
                          </span>
                        <?php endif; ?>
                      </td>

                      <!-- Acciones (3 Botones: Ver Ticket, Ver Detalle, Anular) -->
                      <td class="py-3.5 px-4 text-center">
                        <div class="flex items-center justify-center gap-1.5">
                          <!-- Botón 1: Ver / Imprimir Ticket POS -->
                          <button type="button"
                                  onclick="imprimirTicketVenta(<?= intval($fac['id']) ?>)"
                                  title="Ver / Reimprimir Ticket de Venta"
                                  class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 flex items-center justify-center transition-all cursor-pointer shadow-2xs">
                            <i class="ph-bold ph-printer text-sm"></i>
                          </button>

                          <!-- Botón 2: Ver Detalle de Productos -->
                          <button type="button"
                                  onclick="verDetalleVenta(<?= intval($fac['id']) ?>)"
                                  title="Ver Detalle de Factura"
                                  class="w-8 h-8 rounded-xl bg-white hover:bg-rose-50 text-noir hover:text-rose-700 border border-rose-200 flex items-center justify-center transition-all cursor-pointer shadow-2xs">
                            <i class="ph-bold ph-eye text-sm"></i>
                          </button>

                          <!-- Botón 3: Anular o Eliminar Factura -->
                          <?php if ($esAnulada): ?>
                            <button type="button"
                                    disabled
                                    title="Factura ya anulada"
                                    class="w-8 h-8 rounded-xl bg-zinc-100 text-zinc-300 border border-zinc-200 flex items-center justify-center cursor-not-allowed">
                              <i class="ph-bold ph-trash text-sm"></i>
                            </button>
                          <?php else: ?>
                            <button type="button"
                                    onclick="confirmarAnularFactura(<?= intval($fac['id']) ?>, '<?= htmlspecialchars(addslashes($fac['numero_factura'])) ?>')"
                                    title="Anular Factura y Devolver Stock"
                                    class="w-8 h-8 rounded-xl bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 flex items-center justify-center transition-all cursor-pointer shadow-2xs">
                              <i class="ph-bold ph-trash text-sm"></i>
                            </button>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="8" class="py-12 text-center text-rose-400 italic">
                      No hay facturas de ventas emitidas que coincidan con los filtros.
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>

              <!-- Fila de Suma Total (Excluyendo Facturas Anuladas) -->
              <tfoot class="bg-rose-50/70 border-t-2 border-rose-200 font-bold text-xs text-noir">
                <tr>
                  <td colspan="5" class="py-3.5 px-4 text-right uppercase tracking-wider text-rose-900 font-bold">
                    <div class="flex items-center justify-end gap-2">
                      <i class="ph-bold ph-calculator text-base text-rose-600"></i>
                      <span>Total Ventas Realizadas (Excluye Anuladas):</span>
                    </div>
                  </td>
                  <td class="py-3.5 px-4 text-right whitespace-nowrap col-suma-total">
                    <span class="font-serif font-black text-lg sm:text-xl text-rose-700 block leading-tight">
                      C$ <?= number_format($sumaTotalValidaUSD, 2) ?>
                    </span>
                    <span class="text-[10px] text-zinc-600 font-bold block mt-0.5">
                      ≈ $<?= number_format($sumaTotalValidaUSD / $tasaCambio, 2) ?> USD
                    </span>
                  </td>
                  <td colspan="2" class="py-3.5 px-4 text-center">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                      <i class="ph-bold ph-check-circle"></i>
                      <span><?= $cantValidas ?> válidas</span>
                    </span>
                    <?php if ($cantAnuladas > 0): ?>
                      <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-red-100 text-red-700 text-[10px] font-bold ml-1">
                        <?= $cantAnuladas ?> anulada<?= $cantAnuladas > 1 ? 's' : '' ?>
                      </span>
                    <?php endif; ?>
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>

          <!-- ======================= BARRA DE PAGINACIÓN INFERIOR ======================= -->
          <div class="px-6 py-4 bg-rose-50/30 border-t border-rose-100 flex flex-col sm:flex-row items-center justify-between gap-4">

              <?php
              $inicioMostrado = ($porPagina === "todos") ? 1 : (($pagina - 1) * (int)$porPagina) + 1;
              $finMostrado = ($porPagina === "todos") ? $totalRegistros : min($pagina * (int)$porPagina, $totalRegistros);
              ?>
              <div class="text-xs font-semibold text-zinc-600">
                  Mostrando <span class="font-bold"><?= $totalRegistros > 0 ? $inicioMostrado : 0 ?></span> - <span class="font-bold"><?= $finMostrado ?></span> de <span class="font-bold"><?= $totalRegistros ?></span> registros
              </div>

              <!-- Botones de Paginación -->
              <?php if ($porPagina !== "todos" && $totalPaginas >= 1): ?>
                  <?php
                  $queryParameters = "&mostrar=" . urlencode($porPagina);
                  if (!empty($filtroCaja) && $filtroCaja !== 'todas') $queryParameters .= "&caja=" . urlencode($filtroCaja);
                  if (!empty($filtroFecha)) $queryParameters .= "&fecha=" . urlencode($filtroFecha);
                  if (!empty($filtroEstado) && $filtroEstado !== 'todos') $queryParameters .= "&estado=" . urlencode($filtroEstado);
                  if (!empty($filtroBuscar)) $queryParameters .= "&buscar=" . urlencode($filtroBuscar);
                  ?>
                  <div class="flex items-center gap-1.5">
                      <?php if ($pagina > 1): ?>
                          <a href="?pagina=<?= $pagina - 1 ?><?= $queryParameters ?>" class="px-3.5 py-2 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50 text-noir shadow-xs transition-colors">
                              ←
                          </a>
                      <?php endif; ?>

                      <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                          <a href="?pagina=<?= $i ?><?= $queryParameters ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-xs <?= $i == $pagina ? 'bg-rose-600 text-white shadow-md shadow-rose-600/20' : 'border border-rose-200 bg-white hover:bg-rose-50 text-rose-900' ?>">
                              <?= $i ?>
                          </a>
                      <?php endfor; ?>

                      <?php if ($pagina < $totalPaginas): ?>
                          <a href="?pagina=<?= $pagina + 1 ?><?= $queryParameters ?>" class="px-3.5 py-2 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50 text-noir shadow-xs transition-colors">
                              →
                          </a>
                      <?php endif; ?>
                  </div>
              <?php endif; ?>

          </div>
        </div>
      </div>

</main>

<!-- ======================= MODAL DE DETALLE DE FACTURA ======================= -->
<div id="modalDetalleFactura" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
  <div class="bg-white border border-rose-200 rounded-3xl max-w-2xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[90vh] animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/50">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl shadow-xs">
          <i class="ph-duotone ph-receipt"></i>
        </div>
        <div>
          <h3 class="font-serif font-bold text-lg text-noir leading-tight">
            Factura <span id="modal-fac-numero" class="text-rose-600">#...</span>
          </h3>
          <p class="text-xs text-rose-700">Detalle de la venta realizada en el punto de venta</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalDetalleFactura()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
        <i class="ph-bold ph-x text-base"></i>
      </button>
    </div>

    <!-- Loading -->
    <div id="detalle-factura-cargando" class="py-16 text-center text-rose-600 flex items-center justify-center gap-2">
      <i class="ph-bold ph-spinner animate-spin text-xl"></i>
      <span class="text-xs font-semibold">Cargando detalles de la factura...</span>
    </div>

    <!-- Body -->
    <div id="detalle-factura-contenido" class="p-6 space-y-4 overflow-y-auto hidden">
      <!-- Datos Principales -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-4 rounded-2xl bg-rose-50/60 border border-rose-200 text-xs">
        <div>
          <span class="text-[10px] font-bold text-rose-800 uppercase tracking-wider block">Fecha y Hora:</span>
          <span id="modal-fac-fecha" class="font-semibold text-noir block mt-0.5">—</span>
        </div>
        <div>
          <span class="text-[10px] font-bold text-rose-800 uppercase tracking-wider block">Cajero:</span>
          <span id="modal-fac-cajero" class="font-semibold text-noir block mt-0.5">—</span>
        </div>
        <div>
          <span class="text-[10px] font-bold text-rose-800 uppercase tracking-wider block">Cliente:</span>
          <span id="modal-fac-cliente" class="font-semibold text-noir block mt-0.5">—</span>
        </div>
        <div>
          <span class="text-[10px] font-bold text-rose-800 uppercase tracking-wider block">Método / Estado:</span>
          <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
            <span id="modal-fac-metodo" class="font-bold text-noir uppercase">—</span>
            <span id="modal-fac-estado" class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">OK</span>
          </div>
        </div>
      </div>

      <!-- Tabla de Productos -->
      <div class="rounded-2xl border border-rose-200 overflow-hidden">
        <table class="w-full text-left text-xs">
          <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-[10px] border-b border-rose-200">
            <tr>
              <th class="py-2.5 px-3">Producto / Variante</th>
              <th class="py-2.5 px-3">SKU</th>
              <th class="py-2.5 px-3 text-center">Cant.</th>
              <th class="py-2.5 px-3 text-right">Precio</th>
              <th class="py-2.5 px-3 text-right">Subtotal</th>
            </tr>
          </thead>
          <tbody id="modal-fac-items" class="divide-y divide-rose-100 text-noir">
            <!-- Dinámico -->
          </tbody>
        </table>
      </div>

      <!-- Totales -->
      <div class="p-4 rounded-2xl bg-gradient-to-r from-rose-50 to-pink-50 border border-rose-200 flex justify-between items-center">
        <div>
          <span class="text-[10px] font-bold text-rose-800 uppercase tracking-wider block">Total Facturado</span>
          <span id="modal-fac-total-nio" class="text-xs font-bold text-zinc-600">≈ $0.00 USD</span>
          <span id="modal-fac-credito-resumen" class="hidden text-[11px] font-bold text-amber-800 block mt-1"></span>
        </div>
        <div class="text-right">
          <span id="modal-fac-total-usd" class="font-serif font-black text-2xl text-rose-600">C$ 0.00</span>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="border-t border-rose-100 px-6 py-3.5 bg-rose-50/30 flex justify-between items-center">
      <button type="button" onclick="cerrarModalDetalleFactura()" class="px-4 py-2 rounded-xl border border-rose-200 bg-white text-rose-800 text-xs font-bold hover:bg-rose-50 cursor-pointer">
        Cerrar
      </button>
      <button type="button" id="btn-modal-reimprimir" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
        <i class="ph-bold ph-printer text-sm"></i>
        <span>Imprimir Ticket</span>
      </button>
    </div>
  </div>
</div>

<?php if ($es_admin && !empty($usuariosParaExportar)): ?>
  <!-- Lista auxiliar para alimentar el modal de exportación -->
  <select id="lista-usuarios-exportar" class="hidden">
    <option value="">Todos los vendedores y administradores</option>
    <?php foreach ($usuariosParaExportar as $u): ?>
      <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nombre']) ?></option>
    <?php endforeach; ?>
  </select>
<?php endif; ?>

<script>
  const ES_ADMIN_FACTURAS = <?= json_encode($es_admin) ?>;
</script>

<?php include 'includes/footer.php'; ?>
<script src="<?= BASE_PATH ?>/assets/js/facturas_ventas.js"></script>

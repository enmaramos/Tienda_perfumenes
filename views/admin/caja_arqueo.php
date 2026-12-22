<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';

require_once __DIR__ . '/../../config/conexion.php';

// Asegurar tabla de movimientos manuales de caja
$conn->query("
    CREATE TABLE IF NOT EXISTS movimientos_caja (
        id INT AUTO_INCREMENT PRIMARY KEY,
        caja_id INT NOT NULL,
        usuario_id INT NOT NULL,
        tipo ENUM('INGRESO', 'EGRESO') NOT NULL,
        monto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        concepto VARCHAR(255) NOT NULL,
        fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$usuarioId  = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
$rol_id     = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin   = ($rol_id === 1 || $rol_id === 3 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');
$exigirCajaAdmin = obtenerExigirCajaAdmin($conn);

// 1. Verificar si existe una caja ABIERTA
// - Administrador: ve cualquier turno abierto de la tienda
// - Vendedor: solo ve si tiene su propio turno abierto
if ($es_admin) {
    $queryCaja = "
        SELECT c.id, c.usuario_id, c.monto_inicial, c.desglose_apertura_json, c.fecha_apertura, c.notas_apertura,
               COALESCE(u.nombre, 'Cajero') AS usuario_nombre
        FROM cajas c
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.status = 'ABIERTA'
        ORDER BY c.id DESC
        LIMIT 1
    ";
    $resCaja = $conn->query($queryCaja);
    $cajaAbierta = ($resCaja && $resCaja->num_rows > 0) ? $resCaja->fetch_assoc() : null;
} else {
    $queryCaja = "
        SELECT c.id, c.usuario_id, c.monto_inicial, c.desglose_apertura_json, c.fecha_apertura, c.notas_apertura,
               COALESCE(u.nombre, 'Cajero') AS usuario_nombre
        FROM cajas c
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.status = 'ABIERTA' AND c.usuario_id = ?
        ORDER BY c.id DESC
        LIMIT 1
    ";
    $stmtCaja = $conn->prepare($queryCaja);
    $stmtCaja->bind_param("i", $usuarioId);
    $stmtCaja->execute();
    $cajaAbierta = $stmtCaja->get_result()->fetch_assoc();
    $stmtCaja->close();
}

$hayCajaAbierta = !empty($cajaAbierta);
$cajaIdActual   = $hayCajaAbierta ? intval($cajaAbierta['id']) : 0;

$saldoInicialApertura = $hayCajaAbierta ? floatval($cajaAbierta['monto_inicial']) : 0.00;
$desgloseAperturaArr  = ($hayCajaAbierta && !empty($cajaAbierta['desglose_apertura_json']))
    ? json_decode($cajaAbierta['desglose_apertura_json'], true)
    : [];
$aperturaCordobas     = floatval($desgloseAperturaArr['subtotal_nio'] ?? 0.00);
$aperturaDolares      = floatval($desgloseAperturaArr['subtotal_usd'] ?? 0.00);
$ingresosVentasTurno  = 0.00;
$abonosCreditoTurno   = 0.00;
$entradasExtraTurno   = 0.00;
$salidasGastosTurno   = 0.00;
$movimientosDelDia    = [];

if ($hayCajaAbierta) {
    // A) Movimiento inicial de Apertura
    $movimientosDelDia[] = [
        'fecha_raw'   => $cajaAbierta['fecha_apertura'],
        'hora'        => date('h:i A', strtotime($cajaAbierta['fecha_apertura'])),
        'tipo'        => 'Apertura',
        'badge_class' => 'bg-blue-100 text-blue-800',
        'concepto'    => !empty($cajaAbierta['notas_apertura']) ? $cajaAbierta['notas_apertura'] : 'Fondo fijo asignado para cambio',
        'responsable' => $cajaAbierta['usuario_nombre'],
        'monto_texto' => 'C$ ' . number_format($saldoInicialApertura, 2),
        'monto_class' => 'text-noir'
    ];

    // B) Ventas de CONTADO en efectivo completadas en este turno
    $stmtVentas = $conn->prepare("
        SELECT v.id, v.numero_factura, v.total, v.fecha,
               COALESCE(u.nombre, 'Cajero') AS cajero_nombre,
               (
                   SELECT GROUP_CONCAT(CONCAT(p.nombre, IF(dv.cantidad > 1, CONCAT(' x', dv.cantidad), '')) SEPARATOR ', ')
                   FROM detalle_ventas dv
                   INNER JOIN productos p ON dv.producto_id = p.id
                   WHERE dv.venta_id = v.id
               ) AS detalle_productos
        FROM ventas v
        LEFT JOIN usuarios u ON v.usuario_id = u.id
        WHERE v.caja_id = ? AND v.status = 'COMPLETADO' AND v.tipo_venta = 'CONTADO' AND v.metodo_pago = 'EFECTIVO'
        ORDER BY v.fecha ASC
    ");
    $stmtVentas->bind_param("i", $cajaIdActual);
    $stmtVentas->execute();
    $resVentas = $stmtVentas->get_result();
    while ($vRow = $resVentas->fetch_assoc()) {
        $montoV = floatval($vRow['total']);
        $ingresosVentasTurno += $montoV;
        $detProd = !empty($vRow['detalle_productos']) ? ' (' . $vRow['detalle_productos'] . ')' : '';

        $movimientosDelDia[] = [
            'fecha_raw'   => $vRow['fecha'],
            'hora'        => date('h:i A', strtotime($vRow['fecha'])),
            'tipo'        => 'Venta POS',
            'badge_class' => 'bg-emerald-100 text-emerald-800',
            'concepto'    => 'Factura #' . $vRow['numero_factura'] . $detProd,
            'responsable' => $vRow['cajero_nombre'],
            'monto_texto' => '+C$ ' . number_format($montoV, 2),
            'monto_class' => 'text-emerald-700'
        ];
    }
    $stmtVentas->close();

    // B.2) Primas iniciales y Abonos de Crédito cobrados en efectivo en este turno
    $stmtAbonos = $conn->prepare("
        SELECT a.id, a.monto, a.es_prima, a.fecha, v.numero_factura,
               COALESCE(c.nombre, 'Cliente') AS cliente_nombre,
               COALESCE(u.nombre, 'Cajero') AS cajero_nombre
        FROM abonos_credito a
        INNER JOIN ventas v ON a.venta_id = v.id
        LEFT JOIN clientes c ON a.cliente_id = c.id
        LEFT JOIN usuarios u ON a.usuario_id = u.id
        WHERE a.caja_id = ? AND a.status = 'ACTIVO' AND a.metodo_pago = 'EFECTIVO'
        ORDER BY a.fecha ASC
    ");
    if ($stmtAbonos) {
        $stmtAbonos->bind_param("i", $cajaIdActual);
        $stmtAbonos->execute();
        $resAb = $stmtAbonos->get_result();
        while ($aRow = $resAb->fetch_assoc()) {
            $montoA = floatval($aRow['monto']);
            $abonosCreditoTurno += $montoA;
            $esPrima = intval($aRow['es_prima']) === 1;

            $movimientosDelDia[] = [
                'fecha_raw'   => $aRow['fecha'],
                'hora'        => date('h:i A', strtotime($aRow['fecha'])),
                'tipo'        => $esPrima ? 'Prima Crédito' : 'Abono Crédito',
                'badge_class' => 'bg-amber-100 text-amber-900',
                'concepto'    => ($esPrima ? 'Prima' : 'Abono #' . $aRow['id']) . ' · ' . $aRow['cliente_nombre'] . ' (Fac #' . $aRow['numero_factura'] . ')',
                'responsable' => $aRow['cajero_nombre'],
                'monto_texto' => '+C$ ' . number_format($montoA, 2),
                'monto_class' => 'text-emerald-700'
            ];
        }
        $stmtAbonos->close();
    }

    // C) Entradas y Retiros manuales de caja
    $stmtMovs = $conn->prepare("
        SELECT mc.id, mc.tipo, mc.monto, mc.concepto, mc.fecha,
               COALESCE(u.nombre, 'Cajero') AS usuario_nombre
        FROM movimientos_caja mc
        LEFT JOIN usuarios u ON mc.usuario_id = u.id
        WHERE mc.caja_id = ?
        ORDER BY mc.fecha ASC
    ");
    $stmtMovs->bind_param("i", $cajaIdActual);
    $stmtMovs->execute();
    $resMovs = $stmtMovs->get_result();
    while ($mRow = $resMovs->fetch_assoc()) {
        $montoM = floatval($mRow['monto']);
        $esEgreso = ($mRow['tipo'] === 'EGRESO');
        if ($esEgreso) {
            $salidasGastosTurno += $montoM;
        } else {
            $entradasExtraTurno += $montoM;
        }

        $movimientosDelDia[] = [
            'fecha_raw'   => $mRow['fecha'],
            'hora'        => date('h:i A', strtotime($mRow['fecha'])),
            'tipo'        => $esEgreso ? 'Retiro' : 'Entrada',
            'badge_class' => $esEgreso ? 'bg-rose-100 text-rose-800' : 'bg-teal-100 text-teal-800',
            'concepto'    => $mRow['concepto'],
            'responsable' => $mRow['usuario_nombre'],
            'monto_texto' => ($esEgreso ? '-C$ ' : '+C$ ') . number_format($montoM, 2),
            'monto_class' => $esEgreso ? 'text-rose-700' : 'text-emerald-700'
        ];
    }
    $stmtMovs->close();

    // Ordenar movimientos por fecha/hora ascendente
    usort($movimientosDelDia, function ($a, $b) {
        return strtotime($a['fecha_raw']) <=> strtotime($b['fecha_raw']);
    });
}

$ingresosTotalesTurno   = round($ingresosVentasTurno + $abonosCreditoTurno + $entradasExtraTurno, 2);
$totalEfectivoGavetaNIO = round($saldoInicialApertura + $ingresosTotalesTurno - $salidasGastosTurno, 2);
$tasaCambio             = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
$totalEfectivoGavetaUSD = round($totalEfectivoGavetaNIO / $tasaCambio, 2);
$totalEfectivoGaveta    = $totalEfectivoGavetaUSD;

// 2. Historial de Turnos y Arqueos (Abiertos y Cerrados)
// - Administrador: ve todos los turnos abiertos y cerrados de toda la tienda.
// - Vendedor: solo ve los turnos que él mismo ha abierto y cerrado (c.usuario_id = $usuarioId).
if ($es_admin) {
    $sqlHistorial = "
        SELECT c.*, COALESCE(u.nombre, 'Cajero') AS usuario_nombre
        FROM cajas c
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        ORDER BY c.id DESC
        LIMIT 50
    ";
    $resHistorialCajas = $conn->query($sqlHistorial);
} else {
    $sqlHistorial = "
        SELECT c.*, COALESCE(u.nombre, 'Cajero') AS usuario_nombre
        FROM cajas c
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.usuario_id = ?
        ORDER BY c.id DESC
        LIMIT 50
    ";
    $stmtH = $conn->prepare($sqlHistorial);
    $stmtH->bind_param("i", $usuarioId);
    $stmtH->execute();
    $resHistorialCajas = $stmtH->get_result();
}

$historialCajasArr = [];
if ($resHistorialCajas) {
    while ($hRow = $resHistorialCajas->fetch_assoc()) {
        $historialCajasArr[] = $hRow;
    }
}
?>

<main class="pt-24 pb-24 px-4 sm:px-6 md:px-8 w-full transition-all">

      <?php if ($es_admin): ?>
      <!-- Interruptor compacto de Modo de Caja para Administradores -->
      <div class="mb-5 frosted-card rounded-2xl px-4 py-3 shadow-xs border border-rose-200/80 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl <?= $exigirCajaAdmin ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' ?> flex items-center justify-center shrink-0 text-lg" id="icono-modo-caja-admin">
            <i class="ph-duotone <?= $exigirCajaAdmin ? 'ph-lock-key' : 'ph-lock-key-open' ?>"></i>
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h4 class="font-bold text-xs text-noir">Apertura de Caja para Administradores</h4>
              <span id="badge-modo-caja-admin" class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $exigirCajaAdmin ? 'bg-amber-100 text-amber-900 border border-amber-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' ?>">
                <?= $exigirCajaAdmin ? 'Obligatoria' : 'Opcional (Venta Directa)' ?>
              </span>
            </div>
            <p id="desc-modo-caja-admin" class="text-[11px] text-zinc-600 mt-0.5">
              <?= $exigirCajaAdmin
                ? 'Modo estricto activo: los administradores también deben abrir turno antes de facturar o recibir abonos. Vendedores siempre obligados.'
                : 'Los administradores pueden facturar y recibir abonos directamente sin abrir caja (o abrir turno cuando quieran hacer arqueo). Vendedores siempre obligados.' ?>
            </p>
          </div>
        </div>
        <label class="inline-flex items-center gap-2.5 shrink-0 cursor-pointer bg-white px-3 py-2 rounded-xl border border-rose-200 hover:bg-rose-50/50 transition-all">
          <input type="checkbox" id="toggle-exigir-caja-admin" <?= $exigirCajaAdmin ? 'checked' : '' ?> onchange="cambiarExigirCajaAdmin(this.checked)" class="w-4 h-4 rounded text-rose-600 border-rose-300 focus:ring-rose-500 cursor-pointer">
          <span class="text-xs font-bold text-noir whitespace-nowrap">Exigir caja a Admins</span>
        </label>
      </div>
      <?php endif; ?>

      <?php if ($hayCajaAbierta): ?>
      <!-- ======================= 2. VISTA: CAJA ABIERTA (DISEÑO SOLICITADO) ======================= -->
      <div id="vista-caja" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Control de Turno y Arqueo -->
          <div class="frosted-card rounded-2xl p-6 shadow-sm space-y-5">
            <div class="border-b border-rose-100 pb-3 flex items-center justify-between">
              <div>
                <span class="text-[10px] font-bold text-rose-600 uppercase tracking-widest">Turno en Curso (#<?= $cajaIdActual ?>)</span>
                <h2 class="font-serif text-xl font-bold text-noir mt-0.5">Control de Caja Registradora</h2>
              </div>
              <a href="<?= BASE_PATH ?>/views/admin/pos.php" class="px-3 py-1.5 rounded-xl bg-rose-100 hover:bg-rose-200 text-rose-800 text-xs font-bold transition-colors flex items-center gap-1">
                <i class="ph-bold ph-shopping-bag"></i>
                <span>Ir al POS</span>
              </a>
            </div>

            <div class="space-y-3 text-sm">
              <div class="p-3 rounded-xl bg-white border border-rose-100 flex justify-between items-center">
                <span class="text-xs text-rose-800 font-semibold">Saldo Inicial de Apertura</span>
                <span class="font-bold text-noir" id="caja-saldo-inicial">C$ <?= number_format($saldoInicialApertura, 2) ?></span>
              </div>
              <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100 flex justify-between items-center">
                <span class="text-xs text-emerald-800 font-semibold">Ingresos por Ventas (Contado)</span>
                <span class="font-bold text-emerald-700" id="caja-ingresos">+C$ <?= number_format($ingresosVentasTurno, 2) ?></span>
              </div>
              <div class="p-3 rounded-xl bg-amber-50 border border-amber-200/80 flex justify-between items-center">
                <span class="text-xs text-amber-900 font-semibold">Abonos y Primas de Crédito</span>
                <span class="font-bold text-amber-800" id="caja-abonos-credito">+C$ <?= number_format($abonosCreditoTurno, 2) ?></span>
              </div>
              <div class="p-3 rounded-xl bg-teal-50 border border-teal-100 flex justify-between items-center">
                <span class="text-xs text-teal-800 font-semibold">Entradas / Otros ingresos</span>
                <span class="font-bold text-teal-700" id="caja-entradas">+C$ <?= number_format($entradasExtraTurno, 2) ?></span>
              </div>
              <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 flex justify-between items-center">
                <span class="text-xs text-rose-800 font-semibold">Salidas / Gastos menores</span>
                <span class="font-bold text-rose-700" id="caja-salidas">-C$ <?= number_format($salidasGastosTurno, 2) ?></span>
              </div>
              <div class="p-4 rounded-xl bg-gradient-to-r from-rose-500 to-pink-600 text-white shadow-lg shadow-rose-300 space-y-2">
                <span class="text-[10px] uppercase font-bold tracking-wider opacity-90 block">Total Efectivo en Gaveta</span>
                <div class="flex items-center justify-between gap-2 text-[11px] bg-white/15 backdrop-blur-xs rounded-lg px-2.5 py-1.5 border border-white/20">
                  <span>Apertura C$: <b>C$ <?= number_format($aperturaCordobas, 2) ?></b></span>
                  <span>&bull;</span>
                  <span>Apertura $: <b>$<?= number_format($aperturaDolares, 2) ?></b></span>
                </div>
                <div>
                  <h3 class="text-3xl font-extrabold leading-tight font-mono" id="caja-total-gaveta">C$ <?= number_format($totalEfectivoGavetaNIO, 2) ?></h3>
                  <div class="flex items-center gap-1.5 text-xs text-rose-100 font-semibold mt-1">
                    <span class="opacity-95">≈ $ <?= number_format($totalEfectivoGavetaUSD, 2) ?> USD</span>
                    <span class="text-[10px] opacity-80">(Tasa C$ <?= number_format($tasaCambio, 2) ?>)</span>
                  </div>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2">
              <button type="button" onclick="modalMovimientoCaja('ingreso')" class="w-full py-2.5 rounded-xl border border-rose-300 bg-white hover:bg-rose-50 text-rose-700 text-xs font-bold transition-colors cursor-pointer">
                + Entrada
              </button>
              <button type="button" onclick="modalMovimientoCaja('egreso')" class="w-full py-2.5 rounded-xl border border-rose-300 bg-white hover:bg-rose-50 text-rose-700 text-xs font-bold transition-colors cursor-pointer">
                - Retiro
              </button>
            </div>

            <button type="button" onclick="modalCierreCaja(<?= $cajaIdActual ?>)" class="w-full py-3 rounded-xl bg-noir hover:bg-noir/90 text-white text-xs font-bold tracking-wider uppercase transition-colors shadow-md cursor-pointer">
              Realizar Arqueo y Cierre de Turno
            </button>
          </div>

          <!-- Historial de Movimientos de Caja -->
          <div class="lg:col-span-2 frosted-card rounded-2xl p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-rose-100 pb-4 mb-4">
              <div>
                <h2 class="font-serif text-lg font-bold text-noir">Movimientos del Día</h2>
                <p class="text-xs text-rose-700 font-medium">Entradas, salidas y registro de tickets</p>
              </div>
              <span class="text-xs text-rose-700 font-bold bg-rose-100 px-3 py-1 rounded-full">Fecha: Hoy (<?= date('d/m/Y') ?>)</span>
            </div>

            <div class="overflow-x-auto max-h-[460px] overflow-y-auto">
              <table class="w-full text-left text-xs">
                <thead class="text-[11px] uppercase text-rose-800 border-b border-rose-200 sticky top-0 bg-white/90 backdrop-blur-xs">
                  <tr>
                    <th class="py-2.5 px-3">Hora</th>
                    <th class="py-2.5 px-3">Tipo</th>
                    <th class="py-2.5 px-3">Concepto / Detalle</th>
                    <th class="py-2.5 px-3">Responsable</th>
                    <th class="py-2.5 px-3 text-right">Monto</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-rose-100 text-noir">
                  <?php if (!empty($movimientosDelDia)): ?>
                    <?php foreach ($movimientosDelDia as $mov): ?>
                      <tr class="hover:bg-white/60 transition-colors">
                        <td class="py-3 px-3 font-mono text-rose-900 whitespace-nowrap"><?= htmlspecialchars($mov['hora']) ?></td>
                        <td class="py-3 px-3 whitespace-nowrap">
                          <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $mov['badge_class'] ?>">
                            <?= htmlspecialchars($mov['tipo']) ?>
                          </span>
                        </td>
                        <td class="py-3 px-3"><?= htmlspecialchars($mov['concepto']) ?></td>
                        <td class="py-3 px-3 font-medium whitespace-nowrap"><?= htmlspecialchars($mov['responsable']) ?></td>
                        <td class="py-3 px-3 text-right font-bold whitespace-nowrap <?= $mov['monto_class'] ?>">
                          <?= htmlspecialchars($mov['monto_texto']) ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="5" class="py-10 text-center text-rose-400 italic">No hay movimientos registrados en este turno.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Historial de Turnos y Arqueos (Abiertos y Cerrados) -->
        <div class="frosted-card rounded-2xl p-6 shadow-sm space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-rose-100 pb-4 gap-2">
            <div>
              <h2 class="font-serif text-lg font-bold text-noir">Historial de Turnos y Arqueos</h2>
              <p class="text-xs text-rose-700 font-medium">Registro de aperturas, cierres y cuadres de efectivo</p>
            </div>
            <div class="flex items-center gap-2">
              <?php if ($es_admin): ?>
                <span class="text-xs text-rose-900 font-bold bg-rose-100 border border-rose-200 px-3 py-1 rounded-full flex items-center gap-1.5">
                  <i class="ph-bold ph-shield-check text-rose-600"></i> Todos los turnos (Admin)
                </span>
              <?php else: ?>
                <span class="text-xs text-rose-900 font-bold bg-rose-100 border border-rose-200 px-3 py-1 rounded-full flex items-center gap-1.5">
                  <i class="ph-bold ph-user text-rose-600"></i> Tus turnos registrados
                </span>
              <?php endif; ?>
              <span class="text-xs font-semibold text-zinc-500 bg-white border border-rose-200 px-2.5 py-1 rounded-full hidden sm:inline">
                <?= count($historialCajasArr) ?> turno(s)
              </span>
            </div>
          </div>

          <div class="overflow-x-auto max-h-[460px] overflow-y-auto">
            <table class="w-full text-left text-xs">
              <thead class="text-[11px] uppercase text-rose-800 border-b border-rose-200 sticky top-0 bg-white/95 backdrop-blur-xs">
                <tr>
                  <th class="py-2.5 px-3">Turno</th>
                  <th class="py-2.5 px-3">Estado</th>
                  <th class="py-2.5 px-3">Responsable</th>
                  <th class="py-2.5 px-3">Apertura / Cierre</th>
                  <th class="py-2.5 px-3 text-right">Saldo Inicial (C$)</th>
                  <th class="py-2.5 px-3 text-right">Ventas (C$)</th>
                  <th class="py-2.5 px-3 text-right">Total Contado (C$)</th>
                  <th class="py-2.5 px-3 text-right">Diferencia (C$)</th>
                  <th class="py-2.5 px-3 text-center">Detalle</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-rose-100 text-noir">
                <?php if (!empty($historialCajasArr)): ?>
                  <?php foreach ($historialCajasArr as $hCaja): ?>
                    <?php 
                      $estaAbierta = (strtoupper(trim($hCaja['status'] ?? '')) === 'ABIERTA');
                      $dif = floatval($hCaja['diferencia'] ?? 0); 
                      $desgloseA = !empty($hCaja['desglose_apertura_json']) ? json_decode($hCaja['desglose_apertura_json'], true) : [];
                      $desgloseC = !empty($hCaja['desglose_cierre_json']) ? json_decode($hCaja['desglose_cierre_json'], true) : [];
                      
                      $apertNIO = floatval($desgloseA['subtotal_nio'] ?? $hCaja['monto_inicial']);
                      $apertUSD = floatval($desgloseA['subtotal_usd'] ?? round($apertNIO / $tasaCambio, 2));
                      $cierreNIO = floatval($desgloseC['subtotal_nio'] ?? ($hCaja['monto_final'] ?? 0));
                      $cierreUSD = floatval($desgloseC['subtotal_usd'] ?? round($cierreNIO / $tasaCambio, 2));
                      $difUSD = round(abs($dif) / $tasaCambio, 2);
                    ?>
                    <tr class="hover:bg-white/60 transition-colors <?= $estaAbierta ? 'bg-emerald-50/40 font-medium' : '' ?>">
                      <td class="py-3 px-3 font-bold text-rose-700 whitespace-nowrap">#<?= intval($hCaja['id']) ?></td>
                      <td class="py-3 px-3 whitespace-nowrap">
                        <?php if ($estaAbierta): ?>
                          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 border border-emerald-200 inline-flex items-center gap-1.5 shadow-2xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Abierta (En Curso)</span>
                          </span>
                        <?php else: ?>
                          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-zinc-100 text-zinc-700 border border-zinc-200">
                            Cerrada
                          </span>
                        <?php endif; ?>
                      </td>
                      <td class="py-3 px-3 font-medium whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                          <i class="ph-bold ph-user text-[11px] text-rose-500"></i>
                          <span><?= htmlspecialchars($hCaja['usuario_nombre']) ?></span>
                        </div>
                      </td>
                      <td class="py-3 px-3 text-[11px] text-rose-900 whitespace-nowrap">
                        <div><b>Apertura:</b> <?= !empty($hCaja['fecha_apertura']) ? date('d/m/Y h:i A', strtotime($hCaja['fecha_apertura'])) : '—' ?></div>
                        <div class="text-zinc-500"><b>Cierre:</b> <?= !empty($hCaja['fecha_cierre']) ? date('d/m/Y h:i A', strtotime($hCaja['fecha_cierre'])) : ($estaAbierta ? '<span class="text-emerald-700 font-semibold">En curso</span>' : '—') ?></div>
                      </td>
                      <td class="py-3 px-3 text-right font-semibold whitespace-nowrap">
                        <div class="font-bold text-noir text-xs">C$ <?= number_format($apertNIO, 2) ?></div>
                        <div class="text-[10px] text-zinc-500 font-mono">
                          <span class="text-emerald-700 font-semibold">≈ $<?= number_format($apertUSD, 2) ?> USD</span>
                        </div>
                      </td>
                      <td class="py-3 px-3 text-right font-semibold text-emerald-700 whitespace-nowrap">+C$ <?= number_format((float)($hCaja['total_ventas_efectivo'] ?? 0), 2) ?></td>
                      <td class="py-3 px-3 text-right font-bold whitespace-nowrap">
                        <?php if ($estaAbierta): ?>
                          <span class="text-zinc-400 italic font-normal text-[11px]">En turno</span>
                        <?php else: ?>
                          <div class="font-bold text-noir text-xs">C$ <?= number_format($cierreNIO, 2) ?></div>
                          <div class="text-[10px] text-zinc-500 font-mono">
                            <span class="text-emerald-700 font-semibold">≈ $<?= number_format($cierreUSD, 2) ?> USD</span>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td class="py-3 px-3 text-right font-bold whitespace-nowrap">
                        <?php if ($estaAbierta): ?>
                          <span class="text-zinc-400 italic font-normal text-[10px]">Pendiente de cierre</span>
                        <?php elseif (abs($dif) < 0.01): ?>
                          <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold block">C$ 0.00 (Cuadrada)</span>
                          <span class="text-[9px] text-emerald-600 block">≈ $0.00 USD</span>
                        <?php elseif ($dif > 0): ?>
                          <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-bold block">+C$ <?= number_format($dif, 2) ?> (Sobrante)</span>
                          <span class="text-[9px] text-blue-600 font-semibold block">≈ +$<?= number_format($difUSD, 2) ?> USD</span>
                        <?php else: ?>
                          <span class="px-2 py-0.5 rounded bg-red-100 text-red-700 text-[10px] font-bold block">-C$ <?= number_format(abs($dif), 2) ?> (Faltante)</span>
                          <span class="text-[10px] text-red-600 font-extrabold block">≈ -$<?= number_format($difUSD, 2) ?> USD</span>
                          <?php if (!empty($hCaja['notas_cierre'])): ?>
                            <span class="text-[9px] text-red-800/80 font-normal italic block max-w-[130px] truncate ml-auto" title="<?= htmlspecialchars($hCaja['notas_cierre']) ?>">
                              <?= htmlspecialchars($hCaja['notas_cierre']) ?>
                            </span>
                          <?php endif; ?>
                        <?php endif; ?>
                      </td>
                      <td class="py-3 px-3 text-center whitespace-nowrap">
                        <button type="button" onclick="abrirModalDetalleTurno(<?= intval($hCaja['id']) ?>)" class="p-1.5 px-2.5 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-700 text-[11px] font-bold transition shadow-2xs cursor-pointer flex items-center justify-center gap-1 mx-auto" title="Ver desglose completo de apertura y cierre">
                          <i class="ph-bold ph-receipt text-xs"></i>
                          <span class="hidden md:inline">Detalle</span>
                        </button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="9" class="py-10 text-center text-rose-400 italic">
                      <?= $es_admin ? 'Aún no hay turnos de caja registrados en el sistema.' : 'Aún no has registrado aperturas ni cierres de turno de caja.' ?>
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <?php else: ?>
      <!-- ======================= VISTA: CAJA CERRADA (ESTILO MAISON ROSE) ======================= -->
      <div id="vista-caja-cerrada" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Tarjeta de Apertura de Turno -->
          <div class="frosted-card rounded-2xl p-6 shadow-sm flex flex-col justify-between space-y-6 border-2 border-rose-200">
            <div class="space-y-4">
              <div class="border-b border-rose-100 pb-3 flex items-center justify-between">
                <div>
                  <span class="text-[10px] font-bold text-amber-600 uppercase tracking-widest">Estado: Turno Cerrado</span>
                  <h2 class="font-serif text-xl font-bold text-noir mt-0.5">Control de Caja Registradora</h2>
                </div>
                <span class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
                  <i class="ph-duotone ph-lock-key"></i>
                </span>
              </div>

              <div class="p-5 rounded-2xl bg-rose-50/70 border border-rose-200 text-center space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-white border border-rose-200 text-rose-600 flex items-center justify-center mx-auto text-2xl shadow-2xs">
                  <i class="ph-duotone ph-cash-register"></i>
                </div>
                <h3 class="font-serif font-bold text-base text-noir">Caja Registradora Cerrada</h3>
                <p class="text-xs text-rose-800 leading-relaxed">
                  Realiza el conteo inicial de billetes, monedas y centavos en <b>Córdobas (C$)</b> y <b>Dólares ($)</b> para abrir turno y habilitar las ventas en el POS.
                </p>
              </div>
            </div>

            <button type="button" onclick="abrirModalAperturaCaja()" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-rose-600 via-pink-600 to-rose-600 hover:from-rose-500 hover:to-pink-500 text-white text-xs font-bold tracking-wider uppercase transition-all shadow-lg shadow-rose-400/40 cursor-pointer flex items-center justify-center gap-2">
              <i class="ph-bold ph-key text-base"></i>
              <span>Abrir Turno y Contar Efectivo</span>
            </button>
          </div>

          <!-- Historial de Arqueos y Turnos Anteriores -->
          <div class="lg:col-span-2 frosted-card rounded-2xl p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-rose-100 pb-4 mb-4">
              <div>
                <h2 class="font-serif text-lg font-bold text-noir">Historial de Turnos y Arqueos</h2>
                <p class="text-xs text-rose-700 font-medium">Registro de aperturas, cierres y cuadres de efectivo</p>
              </div>
              <div class="flex items-center gap-2">
                <?php if ($es_admin): ?>
                  <span class="text-xs text-rose-900 font-bold bg-rose-100 border border-rose-200 px-3 py-1 rounded-full flex items-center gap-1.5">
                    <i class="ph-bold ph-shield-check text-rose-600"></i> Todos los turnos (Admin)
                  </span>
                <?php else: ?>
                  <span class="text-xs text-rose-900 font-bold bg-rose-100 border border-rose-200 px-3 py-1 rounded-full flex items-center gap-1.5">
                    <i class="ph-bold ph-user text-rose-600"></i> Tus turnos registrados
                  </span>
                <?php endif; ?>
                <span class="text-xs font-semibold text-zinc-500 bg-white border border-rose-200 px-2.5 py-1 rounded-full hidden sm:inline">
                  <?= count($historialCajasArr) ?> turno(s)
                </span>
              </div>
            </div>

            <div class="overflow-x-auto max-h-[460px] overflow-y-auto">
              <table class="w-full text-left text-xs">
                <thead class="text-[11px] uppercase text-rose-800 border-b border-rose-200 sticky top-0 bg-white/95 backdrop-blur-xs">
                  <tr>
                    <th class="py-2.5 px-3">Turno</th>
                    <th class="py-2.5 px-3">Estado</th>
                    <th class="py-2.5 px-3">Responsable</th>
                    <th class="py-2.5 px-3">Apertura / Cierre</th>
                    <th class="py-2.5 px-3 text-right">Saldo Inicial (C$)</th>
                    <th class="py-2.5 px-3 text-right">Ventas (C$)</th>
                    <th class="py-2.5 px-3 text-right">Total Contado (C$)</th>
                    <th class="py-2.5 px-3 text-right">Diferencia (C$)</th>
                    <th class="py-2.5 px-3 text-center">Detalle</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-rose-100 text-noir">
                  <?php if (!empty($historialCajasArr)): ?>
                    <?php foreach ($historialCajasArr as $hCaja): ?>
                      <?php 
                        $estaAbierta = (strtoupper(trim($hCaja['status'] ?? '')) === 'ABIERTA');
                        $dif = floatval($hCaja['diferencia'] ?? 0); 
                        $desgloseA = !empty($hCaja['desglose_apertura_json']) ? json_decode($hCaja['desglose_apertura_json'], true) : [];
                        $desgloseC = !empty($hCaja['desglose_cierre_json']) ? json_decode($hCaja['desglose_cierre_json'], true) : [];
                        
                        $apertNIO = floatval($desgloseA['subtotal_nio'] ?? $hCaja['monto_inicial']);
                        $apertUSD = floatval($desgloseA['subtotal_usd'] ?? round($apertNIO / $tasaCambio, 2));
                        $cierreNIO = floatval($desgloseC['subtotal_nio'] ?? ($hCaja['monto_final'] ?? 0));
                        $cierreUSD = floatval($desgloseC['subtotal_usd'] ?? round($cierreNIO / $tasaCambio, 2));
                        $difUSD = round(abs($dif) / $tasaCambio, 2);
                      ?>
                      <tr class="hover:bg-white/60 transition-colors <?= $estaAbierta ? 'bg-emerald-50/40 font-medium' : '' ?>">
                        <td class="py-3 px-3 font-bold text-rose-700 whitespace-nowrap">#<?= intval($hCaja['id']) ?></td>
                        <td class="py-3 px-3 whitespace-nowrap">
                          <?php if ($estaAbierta): ?>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 border border-emerald-200 inline-flex items-center gap-1.5 shadow-2xs">
                              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                              <span>Abierta (En Curso)</span>
                            </span>
                          <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-zinc-100 text-zinc-700 border border-zinc-200">
                              Cerrada
                            </span>
                          <?php endif; ?>
                        </td>
                        <td class="py-3 px-3 font-medium whitespace-nowrap">
                          <div class="flex items-center gap-1.5">
                            <i class="ph-bold ph-user text-[11px] text-rose-500"></i>
                            <span><?= htmlspecialchars($hCaja['usuario_nombre']) ?></span>
                          </div>
                        </td>
                        <td class="py-3 px-3 text-[11px] text-rose-900 whitespace-nowrap">
                          <div><b>Apertura:</b> <?= !empty($hCaja['fecha_apertura']) ? date('d/m/Y h:i A', strtotime($hCaja['fecha_apertura'])) : '—' ?></div>
                          <div class="text-zinc-500"><b>Cierre:</b> <?= !empty($hCaja['fecha_cierre']) ? date('d/m/Y h:i A', strtotime($hCaja['fecha_cierre'])) : ($estaAbierta ? '<span class="text-emerald-700 font-semibold">En curso</span>' : '—') ?></div>
                        </td>
                        <td class="py-3 px-3 text-right font-semibold whitespace-nowrap">
                          <div class="font-bold text-noir text-xs">C$ <?= number_format($apertNIO, 2) ?></div>
                          <div class="text-[10px] text-zinc-500 font-mono">
                            <span class="text-emerald-700 font-semibold">≈ $<?= number_format($apertUSD, 2) ?> USD</span>
                          </div>
                        </td>
                        <td class="py-3 px-3 text-right font-semibold text-emerald-700 whitespace-nowrap">+C$ <?= number_format((float)($hCaja['total_ventas_efectivo'] ?? 0), 2) ?></td>
                        <td class="py-3 px-3 text-right font-bold whitespace-nowrap">
                          <?php if ($estaAbierta): ?>
                            <span class="text-zinc-400 italic font-normal text-[11px]">En turno</span>
                          <?php else: ?>
                            <div class="font-bold text-noir text-xs">C$ <?= number_format($cierreNIO, 2) ?></div>
                            <div class="text-[10px] text-zinc-500 font-mono">
                              <span class="text-emerald-700 font-semibold">≈ $<?= number_format($cierreUSD, 2) ?> USD</span>
                            </div>
                          <?php endif; ?>
                        </td>
                        <td class="py-3 px-3 text-right font-bold whitespace-nowrap">
                          <?php if ($estaAbierta): ?>
                            <span class="text-zinc-400 italic font-normal text-[10px]">Pendiente de cierre</span>
                          <?php elseif (abs($dif) < 0.01): ?>
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold block">C$ 0.00 (Cuadrada)</span>
                            <span class="text-[9px] text-emerald-600 block">≈ $0.00 USD</span>
                          <?php elseif ($dif > 0): ?>
                            <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-bold block">+C$ <?= number_format($dif, 2) ?> (Sobrante)</span>
                            <span class="text-[9px] text-blue-600 font-semibold block">≈ +$<?= number_format($difUSD, 2) ?> USD</span>
                          <?php else: ?>
                            <span class="px-2 py-0.5 rounded bg-red-100 text-red-700 text-[10px] font-bold block">-C$ <?= number_format(abs($dif), 2) ?> (Faltante)</span>
                            <span class="text-[10px] text-red-600 font-extrabold block">≈ -$<?= number_format($difUSD, 2) ?> USD</span>
                            <?php if (!empty($hCaja['notas_cierre'])): ?>
                              <span class="text-[9px] text-red-800/80 font-normal italic block max-w-[130px] truncate ml-auto" title="<?= htmlspecialchars($hCaja['notas_cierre']) ?>">
                                <?= htmlspecialchars($hCaja['notas_cierre']) ?>
                              </span>
                            <?php endif; ?>
                          <?php endif; ?>
                        </td>
                        <td class="py-3 px-3 text-center whitespace-nowrap">
                          <button type="button" onclick="abrirModalDetalleTurno(<?= intval($hCaja['id']) ?>)" class="p-1.5 px-2.5 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-700 text-[11px] font-bold transition shadow-2xs cursor-pointer flex items-center justify-center gap-1 mx-auto" title="Ver desglose completo de apertura y cierre">
                            <i class="ph-bold ph-receipt text-xs"></i>
                            <span class="hidden md:inline">Detalle</span>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="9" class="py-10 text-center text-rose-400 italic">
                        <?= $es_admin ? 'Aún no hay turnos de caja registrados en el sistema.' : 'Aún no has registrado aperturas ni cierres de turno de caja.' ?>
                      </td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

</main>

<!-- ========================================================
     MODAL 1: APERTURA DE CAJA (DIRECTO EN C$ Y $)
======================================================== -->
<div id="modal-apertura-caja" class="hidden z-50 fixed inset-0 bg-noir/60 backdrop-blur-sm justify-center items-center p-3 sm:p-4">
  <div class="bg-white border border-rose-200 rounded-3xl p-5 sm:p-6 shadow-2xl w-full max-w-lg max-h-[92vh] overflow-y-auto animate-fade-in">
    <div class="flex justify-between items-center border-b border-rose-100 pb-3 mb-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
          <i class="ph-duotone ph-cash-register"></i>
        </div>
        <div>
          <h3 class="font-serif font-bold text-lg text-noir">Apertura de Caja</h3>
          <p class="text-xs text-rose-700">Ingresa el efectivo inicial disponible en gaveta</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalAperturaCaja()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
        <i class="ph-bold ph-x text-base"></i>
      </button>
    </div>

    <form id="form-abrir-caja" class="space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <!-- Input Córdobas (C$ NIO) -->
        <div class="bg-blue-50/40 p-3.5 rounded-2xl border border-blue-200/80">
          <label class="block text-xs font-extrabold text-blue-900 mb-1.5 flex items-center gap-1.5">
            <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> Efectivo en Córdobas (C$)
          </label>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-blue-600 font-mono">C$</span>
            <input
              type="number"
              step="0.01"
              min="0"
              id="apertura_input_nio"
              oninput="calcularAperturaBilletes()"
              class="w-full pl-9 pr-3 py-2.5 bg-white border border-blue-200 rounded-xl text-base font-black text-noir outline-none focus:ring-2 focus:ring-blue-400 font-mono"
              placeholder="0.00"
            />
          </div>
          <span class="block mt-1 text-[10px] text-blue-700 font-medium">Billetes y monedas en C$</span>
        </div>

        <!-- Input Dólares ($ USD) -->
        <div class="bg-emerald-50/40 p-3.5 rounded-2xl border border-emerald-200/80">
          <label class="block text-xs font-extrabold text-emerald-900 mb-1.5 flex items-center gap-1.5">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Efectivo en Dólares ($)
          </label>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-emerald-600 font-mono">$</span>
            <input
              type="number"
              step="0.01"
              min="0"
              id="apertura_input_usd"
              oninput="calcularAperturaBilletes()"
              class="w-full pl-8 pr-3 py-2.5 bg-white border border-emerald-200 rounded-xl text-base font-black text-noir outline-none focus:ring-2 focus:ring-emerald-400 font-mono"
              placeholder="0.00"
            />
          </div>
          <span class="block mt-1 text-[10px] text-emerald-700 font-medium">Billetes en USD</span>
        </div>
      </div>

      <!-- Resumen Consolidado de Apertura (Arriba de Observación) -->
      <div class="bg-gradient-to-r from-rose-50 via-pink-50 to-rose-50 border border-rose-200 p-4 rounded-2xl flex justify-between items-center shadow-2xs">
        <div>
          <span class="text-[10px] font-bold text-rose-800 uppercase tracking-wider block">Saldo Inicial Consolidado en Gaveta</span>
          <span class="text-xs font-semibold text-rose-700 font-mono" id="apertura_txt_desglose_resumen">C$ 0.00 + $ 0.00 (T.C. <?= number_format($tasaCambio, 2) ?>)</span>
        </div>
        <div class="text-right">
          <span id="apertura_total_general_nio" class="text-2xl font-serif font-black text-rose-600 block">C$ 0.00</span>
          <span id="apertura_total_general_usd" class="text-[11px] font-semibold text-rose-500 font-mono block">≈ $ 0.00 USD</span>
        </div>
      </div>

      <!-- Observaciones / Notas de Apertura -->
      <div>
        <label class="block text-xs font-bold text-rose-900 mb-1">Concepto / Observación <span class="text-rose-400 font-normal">(Opcional)</span></label>
        <input type="text" id="apertura_notas" placeholder="Ej: Fondo inicial para cambio en turno..." class="w-full p-2.5 bg-rose-50/40 border border-rose-200 rounded-xl text-xs text-noir outline-none focus:border-rose-500">
      </div>

      <div class="pt-2 flex justify-end gap-2.5">
        <button type="button" onclick="cerrarModalAperturaCaja()" class="px-5 py-2.5 text-xs bg-white border border-rose-200 rounded-xl font-bold text-rose-800 hover:bg-rose-50 cursor-pointer">Cancelar</button>
        <button type="submit" id="btn-submit-abrir-caja" class="px-6 py-2.5 text-xs bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-md transition cursor-pointer">Confirmar Apertura de Caja</button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================
     MODAL 2: ENTRADA / RETIRO DE EFECTIVO EN CAJA
======================================================== -->
<div id="modal-movimiento-caja" class="hidden z-50 fixed inset-0 bg-noir/60 backdrop-blur-sm justify-center items-center p-4">
  <div class="bg-white border border-rose-200 rounded-3xl p-6 shadow-2xl w-full max-w-md animate-fade-in">
    <div class="flex justify-between items-center border-b border-rose-100 pb-3 mb-4">
      <div class="flex items-center gap-2.5">
        <div id="icono-modal-mov-caja" class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg">
          <i class="ph-bold ph-arrows-left-right"></i>
        </div>
        <div>
          <h3 id="titulo-modal-mov-caja" class="font-serif font-bold text-lg text-noir">Registrar Movimiento</h3>
          <p class="text-[11px] text-rose-700">Afectará el efectivo disponible en gaveta</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalMovimientoCaja()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
        <i class="ph-bold ph-x text-base"></i>
      </button>
    </div>

    <form id="form-movimiento-caja" class="space-y-4">
      <input type="hidden" id="mov_caja_id" value="<?= $cajaIdActual ?>">
      <input type="hidden" id="mov_caja_tipo" value="INGRESO">

      <!-- Selección de Moneda (C$ NIO o $ USD) - CÓRDOBAS POR DEFECTO -->
      <div>
        <label class="block text-[11px] font-bold text-rose-900 uppercase tracking-wider mb-1.5">Moneda del Movimiento:</label>
        <div class="grid grid-cols-2 gap-2">
          <button type="button" id="btn-mov-moneda-nio" onclick="seleccionarMonedaMovimientoCaja('NIO')" class="py-2 px-3 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm transition-all cursor-pointer flex items-center justify-center gap-1.5">
            <span>Córdobas (C$ NIO)</span>
          </button>
          <button type="button" id="btn-mov-moneda-usd" onclick="seleccionarMonedaMovimientoCaja('USD')" class="py-2 px-3 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-800 hover:bg-rose-100 transition-all cursor-pointer flex items-center justify-center gap-1.5">
            <span>Dólares ($ USD)</span>
          </button>
        </div>
      </div>

      <div>
        <label id="lbl-mov-caja-monto" class="block text-xs font-bold text-rose-900 mb-1">Monto en Córdobas (C$ NIO):</label>
        <input type="number" step="0.01" min="0.01" id="mov_caja_monto" oninput="actualizarEquivalenteMovimientoCaja()" required placeholder="0.00" class="w-full p-3 bg-rose-50/50 border border-rose-200 rounded-xl text-base font-extrabold text-noir outline-none focus:ring-2 focus:ring-rose-400">
        <span id="txt-mov-caja-equivalente" class="block mt-1 text-[11px] font-bold text-rose-700 hidden">Equivalente en dólares: $0.00 USD</span>
      </div>

      <div>
        <label class="block text-xs font-bold text-rose-900 mb-1">Concepto / Motivo:</label>
        <input type="text" id="mov_caja_concepto" required placeholder="Ej: Cambio sencillo / Pago de envío..." class="w-full p-3 bg-rose-50/50 border border-rose-200 rounded-xl text-xs font-semibold text-noir outline-none focus:ring-2 focus:ring-rose-400">
      </div>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="cerrarModalMovimientoCaja()" class="px-4 py-2.5 rounded-xl border border-rose-200 bg-white text-rose-800 text-xs font-bold hover:bg-rose-50 cursor-pointer">
          Cancelar
        </button>
        <button type="submit" id="btn-submit-mov-caja" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md transition cursor-pointer">
          Guardar Movimiento
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================
     MODAL 3: CIERRE Y ARQUEO DE CAJA (DIRECTO EN C$ Y $)
======================================================== -->
<div id="modal-cierre-caja" class="hidden z-50 fixed inset-0 bg-noir/60 backdrop-blur-sm justify-center items-center p-3 sm:p-4">
  <div class="bg-white border border-rose-200 rounded-3xl p-5 sm:p-6 shadow-2xl w-full max-w-2xl max-h-[92vh] overflow-y-auto animate-fade-in">
    <div class="flex justify-between items-center border-b border-rose-100 pb-3 mb-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl">
          <i class="ph-duotone ph-calculator"></i>
        </div>
        <div>
          <h3 class="font-serif font-bold text-lg text-noir">Arqueo y Cierre de Turno</h3>
          <p class="text-xs text-rose-700">Ingresa el efectivo contado en gaveta para cuadrar el turno</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalCierreCaja()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
        <i class="ph-bold ph-x text-base"></i>
      </button>
    </div>

    <div id="cierre-cargando" class="py-10 text-center text-xs text-rose-700 font-semibold flex items-center justify-center gap-2">
      <i class="ph-bold ph-spinner animate-spin text-base"></i>
      <span>Calculando arqueo del turno actual...</span>
    </div>

    <form id="form-cerrar-caja" class="hidden space-y-4">
      <input type="hidden" id="cierre_caja_id" value="<?= $cajaIdActual ?>" />

      <!-- Tarjeta Resumen Sistema (Ventas, Entradas, Salidas y Totales) -->
      <div class="bg-rose-50/60 p-4 rounded-2xl border border-rose-200 grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
        <div>
          <span class="text-rose-800 text-[10px] uppercase font-bold block">Saldo Inicial:</span>
          <b id="cierre_txt_base" class="text-noir text-sm font-extrabold font-mono">C$ 0.00</b>
        </div>
        <div>
          <span class="text-emerald-800 text-[10px] uppercase font-bold block">Ventas + Abonos:</span>
          <b id="cierre_txt_efectivo" class="text-emerald-700 text-sm font-extrabold font-mono">+C$ 0.00</b>
        </div>
        <div>
          <span class="text-teal-800 text-[10px] uppercase font-bold block">Entradas Extra:</span>
          <b id="cierre_txt_entradas" class="text-teal-700 text-sm font-extrabold font-mono">+C$ 0.00</b>
        </div>
        <div>
          <span class="text-rose-800 text-[10px] uppercase font-bold block">Salidas / Gastos:</span>
          <b id="cierre_txt_egresos" class="text-rose-700 text-sm font-extrabold font-mono">-C$ 0.00</b>
        </div>
        <div class="col-span-2 sm:col-span-1 bg-white/80 p-2 rounded-xl border border-rose-200">
          <span class="text-rose-600 text-[10px] uppercase font-bold block">Total Esperado:</span>
          <b id="cierre_txt_esperado" class="text-base font-serif font-black text-rose-600 font-mono block">C$ <?= number_format($totalEfectivoGavetaNIO, 2) ?></b>
          <span id="cierre_txt_esperado_usd" class="text-[10px] font-bold text-rose-600/90 font-mono block">≈ $ <?= number_format($totalEfectivoGavetaUSD, 2) ?> USD</span>
        </div>
      </div>

      <!-- Inputs Directos de Conteo en Gaveta (Córdobas y Dólares) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <!-- Córdobas Contados (NIO C$) -->
        <div class="bg-blue-50/40 p-3.5 rounded-2xl border border-blue-200/80">
          <label class="block text-xs font-extrabold text-blue-900 mb-1.5 flex items-center gap-1.5">
            <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> Efectivo en Córdobas (C$) en Gaveta
          </label>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-blue-600 font-mono">C$</span>
            <input
              type="number"
              step="0.01"
              min="0"
              id="cierre_input_nio"
              oninput="calcularCierreBilletes()"
              class="w-full pl-9 pr-3 py-2.5 bg-white border border-blue-200 rounded-xl text-base font-black text-noir outline-none focus:ring-2 focus:ring-blue-400 font-mono"
              placeholder="0.00"
            />
          </div>
          <span class="block mt-1 text-[10px] text-blue-700 font-medium">Total billetes y monedas contados en C$</span>
        </div>

        <!-- Dólares Contados (USD $) -->
        <div class="bg-emerald-50/40 p-3.5 rounded-2xl border border-emerald-200/80">
          <label class="block text-xs font-extrabold text-emerald-900 mb-1.5 flex items-center gap-1.5">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Efectivo en Dólares ($) en Gaveta
          </label>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-emerald-600 font-mono">$</span>
            <input
              type="number"
              step="0.01"
              min="0"
              id="cierre_input_usd"
              oninput="calcularCierreBilletes()"
              class="w-full pl-8 pr-3 py-2.5 bg-white border border-emerald-200 rounded-xl text-base font-black text-noir outline-none focus:ring-2 focus:ring-emerald-400 font-mono"
              placeholder="0.00"
            />
          </div>
          <span class="block mt-1 text-[10px] text-emerald-700 font-medium">Total billetes contados en USD</span>
        </div>
      </div>

      <!-- Cuadre y Diferencia -->
      <div class="flex justify-between items-center p-4 rounded-2xl bg-gradient-to-r from-rose-50 via-pink-50 to-rose-50 border border-rose-200 text-xs shadow-2xs">
        <div>
          <span class="font-bold text-rose-900 uppercase tracking-wider text-[10px] block">Total Físico Contado en Gaveta:</span>
          <b id="cierre_txt_total_real" class="text-xl font-serif font-black text-noir font-mono">C$ 0.00</b>
          <span id="cierre_txt_total_real_usd" class="text-[11px] text-zinc-600 font-bold font-mono block">≈ $ 0.00 USD</span>
        </div>
        <div class="text-right">
          <span class="font-bold text-rose-900 uppercase tracking-wider text-[10px] block">Diferencia de Arqueo:</span>
          <b id="cierre_txt_diferencia" class="text-base font-black text-emerald-700 font-mono">C$ 0.00 (Cuadrada)</b>
          <span id="cierre_txt_diferencia_usd" class="text-[11px] font-bold text-emerald-600 font-mono block">≈ $ 0.00 USD</span>
        </div>
      </div>

      <!-- Observaciones de Cierre -->
      <div>
        <label class="block text-xs font-bold text-rose-900 mb-1">Observaciones / Justificación de Cierre <span class="text-rose-400 font-normal">(Opcional)</span></label>
        <input type="text" id="cierre_notas" placeholder="Observaciones del arqueo o justificación de diferencia..." class="w-full p-2.5 bg-rose-50/40 border border-rose-200 rounded-xl text-xs text-noir outline-none focus:border-rose-500">
      </div>

      <div class="pt-2 flex justify-end gap-2.5">
        <button type="button" onclick="cerrarModalCierreCaja()" class="px-5 py-2.5 text-xs bg-white border border-rose-200 rounded-xl font-bold text-rose-800 hover:bg-rose-50 cursor-pointer">Cancelar</button>
        <button type="submit" id="btn-submit-cerrar-caja" class="px-6 py-2.5 text-xs bg-noir hover:bg-noir/90 text-white rounded-xl font-bold shadow-md transition cursor-pointer">Confirmar Arqueo y Cerrar Turno</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Detalle Completo de Turno / Arqueo -->
<div id="modal-detalle-turno" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-3 sm:p-4 overflow-y-auto">
  <div class="bg-white rounded-3xl w-full max-w-4xl p-5 sm:p-7 shadow-2xl border border-rose-200 text-noir my-auto max-h-[90vh] flex flex-col">
    <!-- Header -->
    <div class="flex justify-between items-start pb-4 border-b border-rose-100 shrink-0">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-rose-100 flex items-center justify-center text-rose-800 shadow-inner">
          <i class="ph-bold ph-receipt text-xl"></i>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h3 class="text-base sm:text-lg font-serif font-black text-rose-950" id="det_titulo">Detalle de Turno</h3>
            <span id="det_status_badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase"></span>
          </div>
          <p class="text-xs text-rose-700/80 mt-0.5" id="det_subtitulo"></p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalDetalleTurno()" class="w-8 h-8 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-700 flex items-center justify-center transition cursor-pointer">
        <i class="ph-bold ph-x text-sm"></i>
      </button>
    </div>

    <!-- Modal Body (Scrollable) -->
    <div class="overflow-y-auto pr-1 py-4 space-y-4" id="det_contenido">
      <!-- Loading state -->
      <div id="det_loading" class="py-12 text-center text-rose-500 flex flex-col items-center justify-center gap-2">
        <div class="w-8 h-8 border-2 border-rose-300 border-t-rose-600 rounded-full animate-spin"></div>
        <span class="text-xs font-semibold">Cargando detalles del turno...</span>
      </div>

      <!-- Loaded content wrapper -->
      <div id="det_cuerpo" class="space-y-4 hidden">
        <!-- Banner de Resultado / Diferencia / Faltante -->
        <div id="det_banner_diferencia" class="p-3.5 rounded-2xl border flex items-center justify-between text-xs">
          <!-- Dinámico -->
        </div>

        <!-- Grid de Apertura vs Cierre -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <!-- Columna 1: Apertura -->
          <div class="bg-rose-50/50 rounded-2xl p-4 border border-rose-200/80 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between pb-2 border-b border-rose-200">
                <span class="font-bold text-xs uppercase tracking-wider text-rose-950 flex items-center gap-1.5">
                  <i class="ph-bold ph-lock-key-open text-rose-600"></i> Fondo de Apertura
                </span>
                <span class="text-[11px] font-mono font-bold text-rose-800" id="det_apertura_fecha"></span>
              </div>

              <!-- Resumen montos apertura -->
              <div class="grid grid-cols-2 gap-2 my-3">
                <div class="bg-white p-2.5 rounded-xl border border-rose-100 text-center">
                  <span class="text-[10px] font-bold text-blue-700 block uppercase">Córdobas (NIO)</span>
                  <span class="text-sm font-bold text-noir font-mono" id="det_apertura_nio">C$ 0.00</span>
                </div>
                <div class="bg-white p-2.5 rounded-xl border border-rose-100 text-center">
                  <span class="text-[10px] font-bold text-emerald-700 block uppercase">Dólares (USD)</span>
                  <span class="text-sm font-bold text-noir font-mono" id="det_apertura_usd">$ 0.00</span>
                </div>
              </div>

              <div class="bg-white/80 p-2.5 rounded-xl border border-rose-200/60 mb-3 flex justify-between items-center text-xs">
                <span class="font-bold text-rose-900">Total Inicial Consolidado:</span>
                <div class="text-right">
                  <b class="text-sm font-black text-rose-950 font-mono" id="det_apertura_total_nio">C$ 0.00</b>
                  <span class="block text-[10px] text-zinc-500 font-semibold font-mono" id="det_apertura_total_usd">≈ $ 0.00 USD</span>
                </div>
              </div>

              <!-- Desglose físico apertura -->
              <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800 block mb-1.5">Conteo Físico en Apertura:</span>
                <div class="bg-white rounded-xl border border-rose-100 p-2.5 max-h-36 overflow-y-auto text-xs" id="det_apertura_desglose_lista">
                  <!-- Se llena con JS -->
                </div>
              </div>
            </div>

            <!-- Notas de apertura -->
            <div id="det_apertura_notas_box" class="mt-3 pt-2 border-t border-rose-200/60 text-[11px] text-rose-800 hidden">
              <b>Nota Apertura:</b> <span id="det_apertura_notas" class="italic"></span>
            </div>
          </div>

          <!-- Columna 2: Cierre y Arqueo -->
          <div class="bg-rose-50/50 rounded-2xl p-4 border border-rose-200/80 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between pb-2 border-b border-rose-200">
                <span class="font-bold text-xs uppercase tracking-wider text-rose-950 flex items-center gap-1.5">
                  <i class="ph-bold ph-lock-key text-rose-600"></i> Arqueo de Cierre
                </span>
                <span class="text-[11px] font-mono font-bold text-rose-800" id="det_cierre_fecha"></span>
              </div>

              <!-- Resumen montos cierre -->
              <div class="grid grid-cols-2 gap-2 my-3">
                <div class="bg-white p-2.5 rounded-xl border border-rose-100 text-center">
                  <span class="text-[10px] font-bold text-blue-700 block uppercase">Córdobas (NIO)</span>
                  <span class="text-sm font-bold text-noir font-mono" id="det_cierre_nio">C$ 0.00</span>
                </div>
                <div class="bg-white p-2.5 rounded-xl border border-rose-100 text-center">
                  <span class="text-[10px] font-bold text-emerald-700 block uppercase">Dólares (USD)</span>
                  <span class="text-sm font-bold text-noir font-mono" id="det_cierre_usd">$ 0.00</span>
                </div>
              </div>

              <div class="bg-white/80 p-2.5 rounded-xl border border-rose-200/60 mb-3 flex justify-between items-center text-xs">
                <span class="font-bold text-rose-900">Total Físico en Gaveta:</span>
                <div class="text-right">
                  <b class="text-sm font-black text-rose-950 font-mono" id="det_cierre_total_nio">C$ 0.00</b>
                  <span class="block text-[10px] text-zinc-500 font-semibold font-mono" id="det_cierre_total_usd">≈ $ 0.00 USD</span>
                </div>
              </div>

              <!-- Desglose físico cierre -->
              <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800 block mb-1.5">Conteo Físico en Cierre:</span>
                <div class="bg-white rounded-xl border border-rose-100 p-2.5 max-h-36 overflow-y-auto text-xs" id="det_cierre_desglose_lista">
                  <!-- Se llena con JS -->
                </div>
              </div>
            </div>

            <!-- Notas de cierre / Justificación faltante -->
            <div id="det_cierre_notas_box" class="mt-3 pt-2 border-t border-rose-200/60 text-[11px] text-rose-800 hidden">
              <b>Justificación / Nota Cierre:</b> <span id="det_cierre_notas" class="italic font-medium"></span>
            </div>
          </div>
        </div>

        <!-- Resumen de Movimientos y Total Esperado -->
        <div class="bg-white rounded-2xl p-4 border border-rose-200 text-xs">
          <h4 class="font-bold text-rose-950 uppercase tracking-wider text-[11px] mb-3 flex items-center gap-1.5">
            <i class="ph-bold ph-chart-line-up text-rose-600"></i> Resumen de Operaciones y Flujo de Caja
          </h4>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-3">
            <div class="p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-100">
              <span class="text-[10px] font-bold text-emerald-800 block uppercase">Ventas Efectivo</span>
              <b class="text-xs text-emerald-900 font-mono" id="det_ventas_efectivo">+C$ 0.00</b>
            </div>
            <div class="p-2.5 rounded-xl bg-blue-50/70 border border-blue-100">
              <span class="text-[10px] font-bold text-blue-800 block uppercase">Ventas Bancarias</span>
              <b class="text-xs text-blue-900 font-mono" id="det_ventas_bancos">C$ 0.00</b>
              <span class="block text-[9px] text-blue-600" id="det_ventas_bancos_desc">Tarjeta / Transf.</span>
            </div>
            <div class="p-2.5 rounded-xl bg-purple-50/70 border border-purple-100">
              <span class="text-[10px] font-bold text-purple-800 block uppercase">Entradas Manuales</span>
              <b class="text-xs text-purple-900 font-mono" id="det_entradas_manuales">+C$ 0.00</b>
            </div>
            <div class="p-2.5 rounded-xl bg-amber-50/70 border border-amber-100">
              <span class="text-[10px] font-bold text-amber-800 block uppercase">Retiros / Gastos</span>
              <b class="text-xs text-amber-900 font-mono" id="det_egresos_manuales">-C$ 0.00</b>
            </div>
          </div>

          <!-- Total Esperado vs Diferencia final -->
          <div class="p-3 rounded-xl bg-rose-50/80 border border-rose-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800 block">Total Esperado en Efectivo:</span>
              <b class="text-base font-black text-rose-950 font-serif font-mono" id="det_esperado_efectivo_nio">C$ 0.00</b>
              <span class="text-xs text-rose-700 font-bold font-mono block" id="det_esperado_efectivo_usd">≈ $ 0.00 USD</span>
            </div>
            <div class="sm:text-right">
              <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800 block">Resultado de Auditoría:</span>
              <b class="text-base font-black font-serif font-mono" id="det_resultado_auditoria">C$ 0.00</b>
              <span class="text-xs font-bold font-mono block" id="det_resultado_auditoria_usd">≈ $ 0.00 USD</span>
            </div>
          </div>

          <!-- Lista de movimientos si los hay -->
          <div id="det_movimientos_wrapper" class="mt-3 pt-3 border-t border-rose-100 hidden">
            <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800 block mb-1.5">Movimientos Manuales Registrados:</span>
            <div class="max-h-28 overflow-y-auto divide-y divide-rose-50" id="det_movimientos_lista"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Footer -->
    <div class="pt-3 border-t border-rose-100 flex justify-end gap-2 shrink-0">
      <button type="button" onclick="cerrarModalDetalleTurno()" class="px-5 py-2 text-xs bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl font-bold text-rose-800 cursor-pointer transition">
        Cerrar
      </button>
    </div>
  </div>
</div>

<script>
    window.cajaIdActiva = <?= json_encode($cajaIdActual) ?>;
</script>
<?php include 'includes/footer.php'; ?>
<script src="<?= BASE_PATH ?>/assets/js/caja_arqueo.js?v=<?= time() ?>"></script>

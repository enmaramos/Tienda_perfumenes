<?php
error_reporting(E_ALL);
@ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');
    echo json_encode(["status" => "error", "message" => "Sesión no válida. Inicia sesión nuevamente."]);
    exit;
}

$tasaCambio = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
$usuario_id = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
$cajeroNom  = $_SESSION['nombre_usuario'] ?? 'Cajero';
$rol_id     = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin   = ($rol_id === 1 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');

$accion = $_REQUEST['accion'] ?? '';

// ============================================================================
// 1. REGISTRAR ABONO A UNA FACTURA AL CRÉDITO (LIBRE, SIN INTERESES NI MORA)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'registrar_abono') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    try {
        $venta_id       = intval($_POST['venta_id'] ?? 0);
        $moneda         = strtoupper(trim($_POST['moneda'] ?? 'NIO'));
        if (!in_array($moneda, ['NIO', 'USD'])) $moneda = 'NIO';

        $metodo_pago    = strtoupper(trim($_POST['metodo_pago'] ?? 'EFECTIVO'));
        if (!in_array($metodo_pago, ['EFECTIVO', 'TRANSFERENCIA', 'TARJETA'])) $metodo_pago = 'EFECTIVO';

        $monto_original = round(floatval($_POST['monto'] ?? 0), 2);
        $notas          = trim($_POST['notas'] ?? '');

        if ($venta_id <= 0) {
            throw new Exception("Factura de crédito inválida.");
        }
        if ($monto_original <= 0) {
            throw new Exception("Ingresa un monto de abono mayor a cero.");
        }

        // Buscar caja abierta según rol (Admins pueden cobrar abono directo con caja_id = NULL si exigir_caja_admin = 0)
        $exigirCajaAdm = obtenerExigirCajaAdmin($conn);
        $caja_id = null;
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
        $stmtCaja->bind_param("i", $usuario_id);
        $stmtCaja->execute();
        $resCaja = $stmtCaja->get_result()->fetch_assoc();
        $stmtCaja->close();
        if ($resCaja) {
            $caja_id = intval($resCaja['id']);
        }
        $requiereCaja = (!$es_admin || $exigirCajaAdm);
        if (!$caja_id && $requiereCaja) {
            throw new Exception("No se puede registrar el abono porque la caja está cerrada. Abre un turno en Caja y Turnos primero.");
        }

        $montoNIO = ($moneda === 'USD') ? round($monto_original * $tasaCambio, 2) : $monto_original;

        $conn->begin_transaction();

        $stmtV = $conn->prepare("
            SELECT v.id, v.numero_factura, v.cliente_id, v.total, v.monto_pagado, v.saldo_pendiente, v.status, v.tipo_venta,
                   COALESCE(c.nombre, v.cliente_nombre, 'Cliente') AS cliente_nombre
            FROM ventas v
            LEFT JOIN clientes c ON v.cliente_id = c.id
            WHERE v.id = ?
            FOR UPDATE
        ");
        $stmtV->bind_param("i", $venta_id);
        $stmtV->execute();
        $venta = $stmtV->get_result()->fetch_assoc();
        $stmtV->close();

        if (!$venta) {
            throw new Exception("La factura indicada no existe.");
        }
        if (in_array(strtoupper($venta['status']), ['ANULADO', 'CANCELADO'])) {
            throw new Exception("No se puede abonar a una factura anulada.");
        }
        if (($venta['tipo_venta'] ?? 'CONTADO') !== 'CREDITO') {
            throw new Exception("Esta factura no corresponde a una venta al crédito.");
        }

        $saldoAnterior = round(floatval($venta['saldo_pendiente']), 2);
        if ($saldoAnterior <= 0.009) {
            throw new Exception("Esta factura ya se encuentra totalmente pagada.");
        }

        // Tolerancia de centavos si el cliente paga exacto en USD
        if ($montoNIO > $saldoAnterior + 0.50) {
            throw new Exception("El abono (C$ " . number_format($montoNIO, 2) . ") supera el saldo pendiente actual (C$ " . number_format($saldoAnterior, 2) . ").");
        }
        if ($montoNIO > $saldoAnterior) {
            $montoNIO = $saldoAnterior;
        }

        $saldoNuevo = round(max(0, $saldoAnterior - $montoNIO), 2);
        if ($saldoNuevo < 0.01) {
            $saldoNuevo = 0.00;
        }
        $nuevoPagado = round(floatval($venta['monto_pagado']) + $montoNIO, 2);
        $nuevoEstadoPago = ($saldoNuevo <= 0.00) ? 'PAGADO' : 'PARCIAL';
        $cliente_id = intval($venta['cliente_id']);

        $stmtAb = $conn->prepare("
            INSERT INTO abonos_credito (
                venta_id, cliente_id, caja_id, usuario_id, monto, metodo_pago,
                moneda, monto_original, es_prima, saldo_anterior, saldo_nuevo, notas, status, fecha
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, 'ACTIVO', NOW())
        ");
        $stmtAb->bind_param(
            "iiiidssddds",
            $venta_id,
            $cliente_id,
            $caja_id,
            $usuario_id,
            $montoNIO,
            $metodo_pago,
            $moneda,
            $monto_original,
            $saldoAnterior,
            $saldoNuevo,
            $notas
        );
        $stmtAb->execute();
        $abono_id = $conn->insert_id;
        $stmtAb->close();

        $stmtUpd = $conn->prepare("UPDATE ventas SET monto_pagado = ?, saldo_pendiente = ?, estado_pago = ? WHERE id = ?");
        $stmtUpd->bind_param("ddsi", $nuevoPagado, $saldoNuevo, $nuevoEstadoPago, $venta_id);
        $stmtUpd->execute();
        $stmtUpd->close();

        // Auditoría
        $descAud = "Abono #$abono_id | Factura: {$venta['numero_factura']} | Cliente: {$venta['cliente_nombre']} | Monto: C$ " . number_format($montoNIO, 2) . " | Saldo restante: C$ " . number_format($saldoNuevo, 2);
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('abonos_credito', ?, 'Registro de abono', ?, ?, ?, NOW())");
        $valAnt = "Saldo: C$ " . number_format($saldoAnterior, 2);
        $stmtAud->bind_param("issi", $abono_id, $valAnt, $descAud, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        $conn->commit();

        echo json_encode([
            "status"  => "success",
            "message" => ($saldoNuevo <= 0) ? "¡Abono registrado! La factura quedó completamente cancelada." : "Abono registrado correctamente.",
            "recibo"  => [
                "abono_id"        => $abono_id,
                "numero_factura"  => $venta['numero_factura'],
                "cliente"         => $venta['cliente_nombre'],
                "cajero"          => $cajeroNom,
                "fecha"           => date('d/m/Y h:i A'),
                "monto_nio"       => $montoNIO,
                "moneda"          => $moneda,
                "monto_original"  => $monto_original,
                "metodo_pago"     => $metodo_pago,
                "total_factura"   => round(floatval($venta['total']), 2),
                "saldo_anterior"  => $saldoAnterior,
                "saldo_nuevo"     => $saldoNuevo,
                "estado_pago"     => $nuevoEstadoPago,
                "notas"           => $notas
            ]
        ]);
        exit;

    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}

// ============================================================================
// 2. OBTENER HISTORIAL DE ABONOS DE UNA FACTURA AL CRÉDITO
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'obtener_abonos_venta') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    $venta_id = intval($_GET['venta_id'] ?? 0);

    $stmtV = $conn->prepare("
        SELECT v.id, v.numero_factura, v.fecha, v.total, v.monto_pagado, v.saldo_pendiente,
               v.estado_pago, v.fecha_proximo_pago, v.notas, v.status,
               COALESCE(c.nombre, v.cliente_nombre, 'Cliente') AS cliente_nombre,
               COALESCE(c.telefono, '') AS cliente_telefono
        FROM ventas v
        LEFT JOIN clientes c ON v.cliente_id = c.id
        WHERE v.id = ?
        LIMIT 1
    ");
    $stmtV->bind_param("i", $venta_id);
    $stmtV->execute();
    $venta = $stmtV->get_result()->fetch_assoc();
    $stmtV->close();

    if (!$venta) {
        echo json_encode(["status" => "error", "message" => "Factura no encontrada."]);
        exit;
    }

    $stmtA = $conn->prepare("
        SELECT a.*, COALESCE(u.nombre, 'Cajero') AS usuario_nombre
        FROM abonos_credito a
        LEFT JOIN usuarios u ON a.usuario_id = u.id
        WHERE a.venta_id = ?
        ORDER BY a.id DESC
    ");
    $stmtA->bind_param("i", $venta_id);
    $stmtA->execute();
    $resA = $stmtA->get_result();

    $abonos = [];
    while ($row = $resA->fetch_assoc()) {
        $abonos[] = [
            'id'             => intval($row['id']),
            'monto'          => round(floatval($row['monto']), 2),
            'moneda'         => $row['moneda'] ?? 'NIO',
            'monto_original' => round(floatval($row['monto_original'] ?? $row['monto']), 2),
            'metodo_pago'    => $row['metodo_pago'] ?? 'EFECTIVO',
            'es_prima'       => intval($row['es_prima']) === 1,
            'saldo_anterior' => round(floatval($row['saldo_anterior']), 2),
            'saldo_nuevo'    => round(floatval($row['saldo_nuevo']), 2),
            'notas'          => $row['notas'] ?? '',
            'status'         => $row['status'],
            'caja_id'        => $row['caja_id'],
            'usuario'        => $row['usuario_nombre'],
            'fecha'          => date('d/m/Y h:i A', strtotime($row['fecha']))
        ];
    }
    $stmtA->close();

    echo json_encode([
        "status" => "success",
        "venta"  => [
            'id'                 => intval($venta['id']),
            'numero_factura'     => $venta['numero_factura'],
            'fecha'              => date('d/m/Y h:i A', strtotime($venta['fecha'])),
            'cliente'            => $venta['cliente_nombre'],
            'telefono'           => $venta['cliente_telefono'],
            'total'              => round(floatval($venta['total']), 2),
            'monto_pagado'       => round(floatval($venta['monto_pagado']), 2),
            'saldo_pendiente'    => round(floatval($venta['saldo_pendiente']), 2),
            'estado_pago'        => $venta['estado_pago'],
            'fecha_proximo_pago' => !empty($venta['fecha_proximo_pago']) ? date('d/m/Y', strtotime($venta['fecha_proximo_pago'])) : 'Flexible',
            'notas'              => $venta['notas'] ?? ''
        ],
        "abonos" => $abonos
    ]);
    exit;
}

// ============================================================================
// 3. ANULAR UN ABONO (SOLO ADMINISTRADOR)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'anular_abono') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    if (!$es_admin) {
        echo json_encode(["status" => "error", "message" => "Solo un administrador puede anular abonos."]);
        exit;
    }

    try {
        $abono_id = intval($_POST['abono_id'] ?? 0);
        if ($abono_id <= 0) throw new Exception("ID de abono inválido.");

        $conn->begin_transaction();

        $stmtA = $conn->prepare("SELECT * FROM abonos_credito WHERE id = ? FOR UPDATE");
        $stmtA->bind_param("i", $abono_id);
        $stmtA->execute();
        $abono = $stmtA->get_result()->fetch_assoc();
        $stmtA->close();

        if (!$abono) throw new Exception("El abono no existe.");
        if ($abono['status'] === 'ANULADO') throw new Exception("Este abono ya fue anulado.");

        $venta_id = intval($abono['venta_id']);
        $stmtV = $conn->prepare("SELECT id, numero_factura, total, status FROM ventas WHERE id = ? FOR UPDATE");
        $stmtV->bind_param("i", $venta_id);
        $stmtV->execute();
        $venta = $stmtV->get_result()->fetch_assoc();
        $stmtV->close();

        if (!$venta || in_array(strtoupper($venta['status']), ['ANULADO', 'CANCELADO'])) {
            throw new Exception("La factura asociada está anulada.");
        }

        // Marcar abono como ANULADO
        $stmtUpdA = $conn->prepare("UPDATE abonos_credito SET status = 'ANULADO' WHERE id = ?");
        $stmtUpdA->bind_param("i", $abono_id);
        $stmtUpdA->execute();
        $stmtUpdA->close();

        // Recalcular total pagado desde abonos activos restantes
        $stmtSum = $conn->prepare("SELECT COALESCE(SUM(monto), 0) AS total_pagado FROM abonos_credito WHERE venta_id = ? AND status = 'ACTIVO'");
        $stmtSum->bind_param("i", $venta_id);
        $stmtSum->execute();
        $totalPagado = round(floatval($stmtSum->get_result()->fetch_assoc()['total_pagado'] ?? 0), 2);
        $stmtSum->close();

        $totalVenta  = round(floatval($venta['total']), 2);
        $saldoNuevo  = round(max(0, $totalVenta - $totalPagado), 2);
        $estadoNuevo = ($saldoNuevo <= 0.009) ? 'PAGADO' : (($totalPagado > 0) ? 'PARCIAL' : 'PENDIENTE');

        $stmtUpdV = $conn->prepare("UPDATE ventas SET monto_pagado = ?, saldo_pendiente = ?, estado_pago = ? WHERE id = ?");
        $stmtUpdV->bind_param("ddsi", $totalPagado, $saldoNuevo, $estadoNuevo, $venta_id);
        $stmtUpdV->execute();
        $stmtUpdV->close();

        // Auditoría
        $descAud = "Abono #$abono_id anulado | Factura: {$venta['numero_factura']} | Monto revertido: C$ " . number_format(floatval($abono['monto']), 2) . " | Nuevo saldo: C$ " . number_format($saldoNuevo, 2);
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('abonos_credito', ?, 'Anulación de abono', 'ACTIVO', ?, ?, NOW())");
        $stmtAud->bind_param("isi", $abono_id, $descAud, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        $conn->commit();

        echo json_encode(["status" => "success", "message" => "Abono anulado correctamente y saldo recalculado."]);
        exit;
    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}

// ============================================================================
// 4. EXPORTAR CUENTAS POR COBRAR / DEUDORES A EXCEL (CSV)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'exportar_creditos') {
    $estado = trim($_GET['estado'] ?? 'pendientes');

    $where = ["v.tipo_venta = 'CREDITO'", "v.status NOT IN ('ANULADO', 'CANCELADO')"];
    if ($estado === 'pendientes') {
        $where[] = "v.saldo_pendiente > 0";
    } elseif ($estado === 'vencidos') {
        $where[] = "v.saldo_pendiente > 0 AND v.fecha_proximo_pago IS NOT NULL AND v.fecha_proximo_pago < CURDATE()";
    } elseif ($estado === 'pagados') {
        $where[] = "v.saldo_pendiente <= 0";
    }

    $sql = "
        SELECT v.numero_factura, v.fecha, v.total, v.monto_pagado, v.saldo_pendiente,
               v.estado_pago, v.fecha_proximo_pago, v.notas,
               COALESCE(c.nombre, v.cliente_nombre, 'Cliente') AS cliente_nombre,
               COALESCE(c.telefono, '') AS cliente_telefono,
               COALESCE(c.tipo_dia_pago, 'FLEXIBLE') AS tipo_dia_pago,
               c.dia_pago,
               COALESCE(u.nombre, 'Cajero') AS vendedor
        FROM ventas v
        LEFT JOIN clientes c ON v.cliente_id = c.id
        LEFT JOIN usuarios u ON v.usuario_id = u.id
        WHERE " . implode(" AND ", $where) . "
        ORDER BY v.saldo_pendiente DESC, v.fecha_proximo_pago ASC, v.id DESC
    ";
    $res = $conn->query($sql);

    $nombreArchivo = "creditos_cuentas_por_cobrar_" . date("Y-m-d_H-i-s") . ".csv";
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");

    echo "\xEF\xBB\xBF";
    $out = fopen("php://output", "w");
    fputcsv($out, [
        "N° Factura",
        "Fecha Venta",
        "Cliente",
        "Teléfono",
        "Día Pago Acordado",
        "Próxima Fecha Pago",
        "Total Factura (C$)",
        "Pagado (C$)",
        "Saldo Pendiente (C$)",
        "Saldo Pendiente ($ USD)",
        "Estado Pago",
        "Vendedor",
        "Notas"
    ], ";");

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $saldo = floatval($row['saldo_pendiente']);
            $tipoD = $row['tipo_dia_pago'];
            $diaTxt = $tipoD === '15' ? 'Día 15' : ($tipoD === '30' ? 'Día 30' : ($tipoD === 'PERSONALIZADO' && !empty($row['dia_pago']) ? 'Día ' . $row['dia_pago'] : 'Flexible'));

            fputcsv($out, [
                $row['numero_factura'],
                date('d/m/Y H:i', strtotime($row['fecha'])),
                $row['cliente_nombre'],
                $row['cliente_telefono'],
                $diaTxt,
                !empty($row['fecha_proximo_pago']) ? date('d/m/Y', strtotime($row['fecha_proximo_pago'])) : 'Sin fecha',
                number_format(floatval($row['total']), 2, '.', ''),
                number_format(floatval($row['monto_pagado']), 2, '.', ''),
                number_format($saldo, 2, '.', ''),
                number_format($saldo / $tasaCambio, 2, '.', ''),
                $row['estado_pago'],
                $row['vendedor'],
                $row['notas'] ?? ''
            ], ";");
        }
    }
    fclose($out);
    exit;
}

if (ob_get_length()) ob_clean();
header('Content-Type: application/json');
echo json_encode(["status" => "error", "message" => "Acción no reconocida."]);
exit;
?>

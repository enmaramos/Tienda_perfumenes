<?php
error_reporting(E_ALL);
@ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/conexion.php';

// Asegurar tabla de movimientos manuales de caja (Entradas y Retiros/Gastos menores)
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

// ============================================================================
// 0. CAMBIAR CONFIGURACIÓN DE CAJA OBLIGATORIA PARA ADMINISTRADORES (SOLO ADMIN)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'cambiar_config_caja_admin') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    $usuario_id = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
    $rol_id     = intval($_SESSION['rol_id'] ?? 2);
    $rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
    $es_admin   = ($rol_id === 1 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');

    if (!$es_admin) {
        echo json_encode(["status" => "error", "message" => "Solo un administrador puede cambiar esta configuración."]);
        exit;
    }

    $exigir = intval($_POST['exigir_caja_admin'] ?? 0) === 1 ? 1 : 0;
    $stmt = $conn->prepare("UPDATE configuracion_web SET exigir_caja_admin = ? WHERE id = 1");
    $stmt->bind_param("i", $exigir);
    if ($stmt->execute()) {
        $stmt->close();

        $valAnt = $exigir === 1 ? 'Opcional para Administradores' : 'Obligatoria para Administradores';
        $valNvo = $exigir === 1 ? 'Obligatoria para Administradores' : 'Opcional para Administradores';
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('cajas', 0, 'CONFIG CAJA ADMIN', ?, ?, ?, NOW())");
        $stmtAud->bind_param("ssi", $valAnt, $valNvo, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        echo json_encode([
            "status"            => "success",
            "exigir_caja_admin" => $exigir === 1,
            "message"           => $exigir === 1
                ? "Ahora se exigirá abrir caja también a los administradores."
                : "Modo libre activado: los administradores pueden vender sin abrir caja (y abrirla opcionalmente cuando deseen hacer arqueo)."
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "No se pudo actualizar la configuración."]);
    }
    exit;
}

// ============================================================================
// 1. APERTURA DE CAJA CON DESGLOSE DE BILLETES, MONEDAS Y CENTAVOS
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'abrir_caja') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    $usuario_id    = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
    $monto_inicial = floatval($_POST['monto_inicial'] ?? 0);
    $desglose_json = $_POST['desglose_json'] ?? null;
    $notas         = trim($_POST['notas'] ?? '');
    if ($notas === '') {
        $notas = 'Fondo fijo asignado para cambio';
    }

    // Validar si ya hay una caja abierta
    $stmtCheck = $conn->prepare("SELECT id FROM cajas WHERE status = 'ABIERTA' LIMIT 1");
    $stmtCheck->execute();
    if ($stmtCheck->get_result()->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "Ya existe un turno de caja abierto actualmente."]);
        exit;
    }
    $stmtCheck->close();

    $stmt = $conn->prepare("INSERT INTO cajas (usuario_id, monto_inicial, desglose_apertura_json, notas_apertura, status, fecha_apertura) VALUES (?, ?, ?, ?, 'ABIERTA', NOW())");
    $stmt->bind_param("idss", $usuario_id, $monto_inicial, $desglose_json, $notas);

    if ($stmt->execute()) {
        $caja_id = $conn->insert_id;

        // Auditoría
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('cajas', ?, 'APERTURA', NULL, ?, ?, NOW())");
        $desc = "Apertura de Turno #$caja_id con Base C$ " . number_format($monto_inicial, 2);
        $stmtAud->bind_param("isi", $caja_id, $desc, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        echo json_encode(["status" => "success", "message" => "Turno de caja abierto correctamente.", "caja_id" => $caja_id]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error al abrir la caja: " . $conn->error]);
    }
    $stmt->close();
    exit;
}

// ============================================================================
// 2. REGISTRAR ENTRADA O RETIRO / GASTO MENOR EN CAJA ABIERTA
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'registrar_movimiento_caja') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    $usuario_id = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
    $caja_id    = intval($_POST['caja_id'] ?? 0);
    $tipoRaw    = strtoupper(trim($_POST['tipo'] ?? 'INGRESO'));
    $tipo       = ($tipoRaw === 'EGRESO' || $tipoRaw === 'RETIRO') ? 'EGRESO' : 'INGRESO';
    $monto      = floatval($_POST['monto'] ?? 0);
    $concepto   = trim($_POST['concepto'] ?? '');

    if ($caja_id <= 0) {
        echo json_encode(["status" => "error", "message" => "No se encontró un turno de caja activo."]);
        exit;
    }
    if ($monto <= 0) {
        echo json_encode(["status" => "error", "message" => "Ingresa un monto mayor a cero."]);
        exit;
    }
    if ($concepto === '') {
        echo json_encode(["status" => "error", "message" => "Ingresa el concepto o motivo del movimiento."]);
        exit;
    }

    // Verificar que la caja esté abierta
    $stmtCaja = $conn->prepare("SELECT id, monto_inicial FROM cajas WHERE id = ? AND status = 'ABIERTA' LIMIT 1");
    $stmtCaja->bind_param("i", $caja_id);
    $stmtCaja->execute();
    $cajaRow = $stmtCaja->get_result()->fetch_assoc();
    $stmtCaja->close();

    if (!$cajaRow) {
        echo json_encode(["status" => "error", "message" => "La caja indicada ya no está abierta."]);
        exit;
    }

    $stmtMov = $conn->prepare("INSERT INTO movimientos_caja (caja_id, usuario_id, tipo, monto, concepto, fecha) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmtMov->bind_param("iisds", $caja_id, $usuario_id, $tipo, $monto, $concepto);

    if ($stmtMov->execute()) {
        $stmtMov->close();

        // Auditoría
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('cajas', ?, ?, NULL, ?, ?, NOW())");
        $campoAud = ($tipo === 'EGRESO') ? 'RETIRO CAJA' : 'ENTRADA CAJA';
        $descAud = "$campoAud (C$ " . number_format($monto, 2) . "): $concepto";
        $stmtAud->bind_param("issi", $caja_id, $campoAud, $descAud, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        echo json_encode([
            "status"  => "success",
            "message" => ($tipo === 'EGRESO') ? "Retiro / gasto registrado correctamente." : "Entrada de efectivo registrada correctamente."
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "No se pudo guardar el movimiento: " . $conn->error]);
    }
    exit;
}

// ============================================================================
// 3. OBTENER RESUMEN PARA CIERRE Y ARQUEO DE CAJA (GET)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['accion']) && $_GET['accion'] === 'obtener_resumen_caja') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    $caja_id = intval($_GET['caja_id'] ?? 0);

    $stmt = $conn->prepare("SELECT id, monto_inicial, status FROM cajas WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $caja_id);
    $stmt->execute();
    $caja = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$caja) {
        echo json_encode(["status" => "error", "message" => "Caja no encontrada."]);
        exit;
    }

    // Totales agrupados de ventas CONTADO completadas en este turno
    $sqlTotales = "
        SELECT 
            COALESCE(SUM(CASE WHEN metodo_pago = 'EFECTIVO' AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS total_efectivo,
            COALESCE(SUM(CASE WHEN metodo_pago = 'TRANSFERENCIA' AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS total_transferencia,
            COALESCE(SUM(CASE WHEN metodo_pago = 'TARJETA' AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS total_tarjeta
        FROM ventas 
        WHERE caja_id = ? AND status = 'COMPLETADO'
    ";
    $stmtTot = $conn->prepare($sqlTotales);
    $stmtTot->bind_param("i", $caja_id);
    $stmtTot->execute();
    $totales = $stmtTot->get_result()->fetch_assoc();
    $stmtTot->close();

    // Abonos y primas de crédito cobrados en efectivo en este turno
    $stmtAbonos = $conn->prepare("
        SELECT COALESCE(SUM(CASE WHEN metodo_pago = 'EFECTIVO' THEN monto ELSE 0 END), 0) AS total_abonos_efectivo
        FROM abonos_credito
        WHERE caja_id = ? AND status = 'ACTIVO'
    ");
    $stmtAbonos->bind_param("i", $caja_id);
    $stmtAbonos->execute();
    $abonosRes = $stmtAbonos->get_result()->fetch_assoc();
    $stmtAbonos->close();

    // Movimientos manuales (Entradas y Retiros)
    $stmtMovs = $conn->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) AS total_entradas,
            COALESCE(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS total_egresos
        FROM movimientos_caja
        WHERE caja_id = ?
    ");
    $stmtMovs->bind_param("i", $caja_id);
    $stmtMovs->execute();
    $movs = $stmtMovs->get_result()->fetch_assoc();
    $stmtMovs->close();

    $montoInicial     = round(floatval($caja['monto_inicial']), 2); // En Córdobas C$
    $ventasEfectivo   = round(floatval($totales['total_efectivo']), 2); // En Córdobas C$
    $abonosCredito    = round(floatval($abonosRes['total_abonos_efectivo'] ?? 0), 2); // En Córdobas C$
    $totalEntradas    = round(floatval($movs['total_entradas'] ?? 0), 2); // En Córdobas C$
    $totalEgresos     = round(floatval($movs['total_egresos'] ?? 0), 2); // En Córdobas C$
    $esperadoEfectivo = round($montoInicial + $ventasEfectivo + $abonosCredito + $totalEntradas - $totalEgresos, 2); // En Córdobas C$
    $tasaCambio       = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
    $esperadoUSD      = round($esperadoEfectivo / $tasaCambio, 2);

    echo json_encode([
        "status"               => "success",
        "caja_id"              => $caja_id,
        "monto_inicial"        => $montoInicial,
        "total_efectivo"       => $ventasEfectivo,
        "total_abonos_credito" => $abonosCredito,
        "total_entradas"       => $totalEntradas,
        "total_egresos"        => $totalEgresos,
        "total_transferencia"  => round(floatval($totales['total_transferencia']), 2),
        "total_tarjeta"        => round(floatval($totales['total_tarjeta']), 2),
        "esperado_efectivo"    => $esperadoEfectivo,
        "esperado_nio"         => $esperadoEfectivo,
        "esperado_usd"         => $esperadoUSD,
        "tasa_cambio"          => $tasaCambio
    ]);
    exit;
}

// ============================================================================
// 3.1. OBTENER DETALLE COMPLETO DE TURNO (APERTURA, CIERRE, DESGLOSES, FALTANTE)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['accion']) && $_GET['accion'] === 'obtener_detalle_caja') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    $caja_id = intval($_GET['caja_id'] ?? 0);

    $stmt = $conn->prepare("
        SELECT c.*, COALESCE(u.nombre, 'Cajero') AS usuario_nombre
        FROM cajas c
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.id = ? LIMIT 1
    ");
    $stmt->bind_param("i", $caja_id);
    $stmt->execute();
    $caja = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$caja) {
        echo json_encode(["status" => "error", "message" => "Turno de caja no encontrado."]);
        exit;
    }

    $tasaCambio = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
    $desgloseApertura = json_decode($caja['desglose_apertura_json'] ?? '', true) ?: [];
    $desgloseCierre   = json_decode($caja['desglose_cierre_json'] ?? '', true) ?: [];

    // Totales agrupados de ventas CONTADO completadas
    $sqlTotales = "
        SELECT 
            COALESCE(SUM(CASE WHEN metodo_pago = 'EFECTIVO' AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS total_efectivo,
            COALESCE(SUM(CASE WHEN metodo_pago = 'TRANSFERENCIA' AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS total_transferencia,
            COALESCE(SUM(CASE WHEN metodo_pago = 'TARJETA' AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS total_tarjeta
        FROM ventas 
        WHERE caja_id = ? AND status = 'COMPLETADO'
    ";
    $stmtTot = $conn->prepare($sqlTotales);
    $stmtTot->bind_param("i", $caja_id);
    $stmtTot->execute();
    $totales = $stmtTot->get_result()->fetch_assoc();
    $stmtTot->close();

    // Abonos y primas de crédito cobrados en efectivo en este turno
    $stmtAbonos = $conn->prepare("
        SELECT COALESCE(SUM(CASE WHEN metodo_pago = 'EFECTIVO' THEN monto ELSE 0 END), 0) AS total_abonos
        FROM abonos_credito
        WHERE caja_id = ? AND status = 'ACTIVO'
    ");
    $stmtAbonos->bind_param("i", $caja_id);
    $stmtAbonos->execute();
    $abonosDet = $stmtAbonos->get_result()->fetch_assoc();
    $stmtAbonos->close();
    $abonosCredito = round(floatval($abonosDet['total_abonos'] ?? 0), 2);

    // Movimientos manuales
    $stmtMovs = $conn->prepare("
        SELECT id, tipo, monto, concepto, fecha
        FROM movimientos_caja
        WHERE caja_id = ?
        ORDER BY fecha ASC
    ");
    $stmtMovs->bind_param("i", $caja_id);
    $stmtMovs->execute();
    $resMovs = $stmtMovs->get_result();
    $movimientos = [];
    $totalEntradas = 0;
    $totalEgresos = 0;
    while ($mRow = $resMovs->fetch_assoc()) {
        $montoM = floatval($mRow['monto']);
        if ($mRow['tipo'] === 'EGRESO') {
            $totalEgresos += $montoM;
        } else {
            $totalEntradas += $montoM;
        }
        $movimientos[] = [
            'id'       => $mRow['id'],
            'tipo'     => $mRow['tipo'],
            'monto'    => $montoM,
            'concepto' => $mRow['concepto'],
            'fecha'    => date('d/m/Y h:i A', strtotime($mRow['fecha']))
        ];
    }
    $stmtMovs->close();

    $montoInicial     = round(floatval($caja['monto_inicial']), 2); // C$
    $ventasEfectivo   = round(floatval($totales['total_efectivo']), 2); // C$
    $esperadoEfectivo = round($montoInicial + $ventasEfectivo + $abonosCredito + $totalEntradas - $totalEgresos, 2); // C$
    $esperadoUSD      = round($esperadoEfectivo / $tasaCambio, 2);

    $montoFinal       = round(floatval($caja['monto_final'] ?? 0), 2); // C$
    $montoFinalUSD    = round($montoFinal / $tasaCambio, 2);
    $diferencia       = round(floatval($caja['diferencia'] ?? 0), 2); // C$
    $diferenciaUSD    = round($diferencia / $tasaCambio, 2);

    $aperturaNIO = floatval($desgloseApertura['subtotal_nio'] ?? $montoInicial);
    $aperturaUSD = floatval($desgloseApertura['subtotal_usd'] ?? round($montoInicial / $tasaCambio, 2));
    $cierreNIO   = floatval($desgloseCierre['subtotal_nio'] ?? $montoFinal);
    $cierreUSD   = floatval($desgloseCierre['subtotal_usd'] ?? $montoFinalUSD);

    echo json_encode([
        "status"              => "success",
        "caja"                => [
            "id"                   => intval($caja['id']),
            "status"               => $caja['status'],
            "usuario_nombre"       => $caja['usuario_nombre'],
            "fecha_apertura"       => !empty($caja['fecha_apertura']) ? date('d/m/Y h:i A', strtotime($caja['fecha_apertura'])) : '—',
            "fecha_cierre"         => !empty($caja['fecha_cierre']) ? date('d/m/Y h:i A', strtotime($caja['fecha_cierre'])) : null,
            "monto_inicial"        => $montoInicial,
            "apertura_nio"         => $aperturaNIO,
            "apertura_usd"         => $aperturaUSD,
            "monto_final"          => $montoFinal,
            "monto_final_usd"      => $montoFinalUSD,
            "cierre_nio"           => $cierreNIO,
            "cierre_usd"           => $cierreUSD,
            "diferencia"           => $diferencia,
            "diferencia_nio"       => $diferencia,
            "diferencia_usd"       => $diferenciaUSD,
            "notas_apertura"       => $caja['notas_apertura'] ?? '',
            "notas_cierre"         => $caja['notas_cierre'] ?? '',
            "ventas_efectivo"      => $ventasEfectivo,
            "abonos_credito"       => $abonosCredito,
            "ventas_transferencia" => round(floatval($totales['total_transferencia']), 2),
            "ventas_tarjeta"       => round(floatval($totales['total_tarjeta']), 2),
            "total_entradas"       => $totalEntradas,
            "total_egresos"        => $totalEgresos,
            "esperado_efectivo"    => $esperadoEfectivo,
            "esperado_nio"         => $esperadoEfectivo,
            "esperado_usd"         => $esperadoUSD,
            "tasa_cambio"          => $tasaCambio,
            "desglose_apertura"    => $desgloseApertura,
            "desglose_cierre"      => $desgloseCierre,
            "movimientos"          => $movimientos
        ]
    ]);
    exit;
}

// ============================================================================
// 4. CIERRE DE CAJA CON DESGLOSE DE BILLETES, MONEDAS Y CENTAVOS
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'cerrar_caja') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    $caja_id       = intval($_POST['caja_id'] ?? 0);
    $monto_real    = floatval($_POST['monto_real'] ?? 0);
    $desglose_json = $_POST['desglose_json'] ?? null;
    $notas         = trim($_POST['notas'] ?? '');
    $usuario_id    = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));

    // Obtener caja abierta
    $stmt = $conn->prepare("SELECT id, monto_inicial FROM cajas WHERE id = ? AND status = 'ABIERTA' LIMIT 1");
    $stmt->bind_param("i", $caja_id);
    $stmt->execute();
    $caja = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$caja) {
        echo json_encode(["status" => "error", "message" => "El turno de caja no está abierto o no existe."]);
        exit;
    }

    $sqlTot = "
        SELECT 
            COALESCE(SUM(CASE WHEN metodo_pago = 'EFECTIVO' AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS total_efectivo,
            COALESCE(SUM(CASE WHEN metodo_pago = 'TRANSFERENCIA' AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS total_transferencia,
            COALESCE(SUM(CASE WHEN metodo_pago = 'TARJETA' AND tipo_venta = 'CONTADO' THEN total ELSE 0 END), 0) AS total_tarjeta
        FROM ventas 
        WHERE caja_id = ? AND status = 'COMPLETADO'
    ";
    $stmtT = $conn->prepare($sqlTot);
    $stmtT->bind_param("i", $caja_id);
    $stmtT->execute();
    $totales = $stmtT->get_result()->fetch_assoc();
    $stmtT->close();

    $stmtAb = $conn->prepare("
        SELECT COALESCE(SUM(CASE WHEN metodo_pago = 'EFECTIVO' THEN monto ELSE 0 END), 0) AS total_abonos
        FROM abonos_credito
        WHERE caja_id = ? AND status = 'ACTIVO'
    ");
    $stmtAb->bind_param("i", $caja_id);
    $stmtAb->execute();
    $abRow = $stmtAb->get_result()->fetch_assoc();
    $stmtAb->close();

    $stmtMovs = $conn->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) AS total_entradas,
            COALESCE(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS total_egresos
        FROM movimientos_caja
        WHERE caja_id = ?
    ");
    $stmtMovs->bind_param("i", $caja_id);
    $stmtMovs->execute();
    $movs = $stmtMovs->get_result()->fetch_assoc();
    $stmtMovs->close();

    $totEfectivo   = round(floatval($totales['total_efectivo']), 2);
    $totTransf     = round(floatval($totales['total_transferencia']), 2);
    $totTarjeta    = round(floatval($totales['total_tarjeta']), 2);
    $totAbonos     = round(floatval($abRow['total_abonos'] ?? 0), 2);
    $totEntradas   = round(floatval($movs['total_entradas'] ?? 0), 2);
    $totEgresos    = round(floatval($movs['total_egresos'] ?? 0), 2);
    $montoInicial  = round(floatval($caja['monto_inicial']), 2);
    $esperado      = round($montoInicial + $totEfectivo + $totAbonos + $totEntradas - $totEgresos, 2);
    $diferencia    = round($monto_real - $esperado, 2);

    // Criterio a favor del negocio (Cero Pérdidas):
    if (abs($diferencia) < 0.01) {
        $diferencia = 0.00;
        $monto_real = $esperado;
    }

    $stmtCierre = $conn->prepare("
        UPDATE cajas 
        SET monto_final = ?, 
            total_ventas_efectivo = ?, 
            total_ventas_transferencia = ?, 
            total_ventas_tarjeta = ?, 
            total_abonos_credito = ?,
            diferencia = ?, 
            desglose_cierre_json = ?, 
            notas_cierre = ?, 
            status = 'CERRADA', 
            fecha_cierre = NOW() 
        WHERE id = ?
    ");
    $stmtCierre->bind_param("ddddddssi", $monto_real, $totEfectivo, $totTransf, $totTarjeta, $totAbonos, $diferencia, $desglose_json, $notas, $caja_id);

    if ($stmtCierre->execute()) {
        // Auditoría
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('cajas', ?, 'CIERRE', NULL, ?, ?, NOW())");
        $desc = "Cierre Turno #$caja_id | Esperado: C$ " . number_format($esperado, 2) . " | Real: C$ " . number_format($monto_real, 2) . " | Dif: C$ " . number_format($diferencia, 2);
        $stmtAud->bind_param("isi", $caja_id, $desc, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        echo json_encode(["status" => "success", "message" => "Turno de caja cerrado con éxito."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error al registrar el cierre de caja."]);
    }
    $stmtCierre->close();
    exit;
}
?>

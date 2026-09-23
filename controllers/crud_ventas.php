<?php
session_start();
require_once __DIR__ . '/../config/conexion.php';

// ============================================================================
// 1. APERTURA DE CAJA CON DESGLOSE DE BILLETES
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'abrir_caja') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    $usuario_id    = intval($_SESSION['usuario_id'] ?? 1);
    $monto_inicial = floatval($_POST['monto_inicial'] ?? 0);
    $desglose_json = $_POST['desglose_json'] ?? null;
    $notas         = trim($_POST['notas'] ?? '');

    // Validar si ya tiene una caja abierta
    $stmtCheck = $conn->prepare("SELECT id FROM cajas WHERE usuario_id = ? AND status = 'ABIERTA' LIMIT 1");
    $stmtCheck->bind_param("i", $usuario_id);
    $stmtCheck->execute();
    if ($stmtCheck->get_result()->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "Ya tienes un turno de caja abierto actualmente."]);
        exit;
    }
    $stmtCheck->close();

    $stmt = $conn->prepare("INSERT INTO cajas (usuario_id, monto_inicial, desglose_apertura_json, notas_apertura, status, fecha_apertura) VALUES (?, ?, ?, ?, 'ABIERTA', NOW())");
    $stmt->bind_param("idss", $usuario_id, $monto_inicial, $desglose_json, $notas);

    if ($stmt->execute()) {
        $caja_id = $conn->insert_id;
        
        // Auditoría
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('cajas', ?, 'APERTURA', NULL, ?, ?, NOW())");
        $desc = "Apertura de Turno #$caja_id con Base $ " . number_format($monto_inicial, 2);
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
// 2. OBTENER RESUMEN PARA CIERRE Y ARQUEO DE CAJA (GET)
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

    // Totales agrupados de ventas completadas en este turno
    $sqlTotales = "
        SELECT 
            COALESCE(SUM(CASE WHEN metodo_pago = 'EFECTIVO' THEN total ELSE 0 END), 0) AS total_efectivo,
            COALESCE(SUM(CASE WHEN metodo_pago = 'TRANSFERENCIA' THEN total ELSE 0 END), 0) AS total_transferencia,
            COALESCE(SUM(CASE WHEN metodo_pago = 'TARJETA' THEN total ELSE 0 END), 0) AS total_tarjeta
        FROM ventas 
        WHERE caja_id = ? AND status = 'COMPLETADO'
    ";
    $stmtTot = $conn->prepare($sqlTotales);
    $stmtTot->bind_param("i", $caja_id);
    $stmtTot->execute();
    $totales = $stmtTot->get_result()->fetch_assoc();
    $stmtTot->close();

    $montoInicial = floatval($caja['monto_inicial']);
    $ventasEfectivo = floatval($totales['total_efectivo']);
    $esperadoEfectivo = $montoInicial + $ventasEfectivo;

    echo json_encode([
        "status" => "success",
        "caja_id" => $caja_id,
        "monto_inicial" => $montoInicial,
        "total_efectivo" => $ventasEfectivo,
        "total_transferencia" => floatval($totales['total_transferencia']),
        "total_tarjeta" => floatval($totales['total_tarjeta']),
        "esperado_efectivo" => $esperadoEfectivo
    ]);
    exit;
}

// ============================================================================
// 3. CIERRE DE CAJA CON DESGLOSE DE BILLETES
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'cerrar_caja') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    $caja_id       = intval($_POST['caja_id'] ?? 0);
    $monto_real    = floatval($_POST['monto_real'] ?? 0);
    $desglose_json = $_POST['desglose_json'] ?? null;
    $notas         = trim($_POST['notas'] ?? '');
    $usuario_id    = intval($_SESSION['usuario_id'] ?? 1);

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
            COALESCE(SUM(CASE WHEN metodo_pago = 'EFECTIVO' THEN total ELSE 0 END), 0) AS total_efectivo,
            COALESCE(SUM(CASE WHEN metodo_pago = 'TRANSFERENCIA' THEN total ELSE 0 END), 0) AS total_transferencia,
            COALESCE(SUM(CASE WHEN metodo_pago = 'TARJETA' THEN total ELSE 0 END), 0) AS total_tarjeta
        FROM ventas 
        WHERE caja_id = ? AND status = 'COMPLETADO'
    ";
    $stmtT = $conn->prepare($sqlTot);
    $stmtT->bind_param("i", $caja_id);
    $stmtT->execute();
    $totales = $stmtT->get_result()->fetch_assoc();
    $stmtT->close();

    $totEfectivo = floatval($totales['total_efectivo']);
    $totTransf   = floatval($totales['total_transferencia']);
    $totTarjeta  = floatval($totales['total_tarjeta']);
    $esperado    = floatval($caja['monto_inicial']) + $totEfectivo;
    $diferencia  = $monto_real - $esperado;

    $stmtCierre = $conn->prepare("
        UPDATE cajas 
        SET monto_final = ?, 
            total_ventas_efectivo = ?, 
            total_ventas_transferencia = ?, 
            total_ventas_tarjeta = ?, 
            diferencia = ?, 
            desglose_cierre_json = ?, 
            notas_cierre = ?, 
            status = 'CERRADA', 
            fecha_cierre = NOW() 
        WHERE id = ?
    ");
    $stmtCierre->bind_param("ddddsssi", $monto_real, $totEfectivo, $totTransf, $totTarjeta, $diferencia, $desglose_json, $notas, $caja_id);

    if ($stmtCierre->execute()) {
        // Auditoría
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('cajas', ?, 'CIERRE', NULL, ?, ?, NOW())");
        $desc = "Cierre Turno #$caja_id | Esperado: $ " . number_format($esperado, 2) . " | Real: $ " . number_format($monto_real, 2) . " | Dif: $ " . number_format($diferencia, 2);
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

// ============================================================================
// 4. REGISTRAR CLIENTE RÁPIDO DESDE EL POS
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'crear_cliente_rapido') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    $nombre   = trim($_POST['nombre'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $cedula   = trim($_POST['cedula_ruc'] ?? '');

    if (empty($nombre)) {
        echo json_encode(["status" => "error", "message" => "El nombre del cliente es obligatorio."]);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO clientes (nombre, telefono, cedula_ruc, activo) VALUES (?, ?, ?, 1)");
    $stmt->bind_param("sss", $nombre, $telefono, $cedula);

    if ($stmt->execute()) {
        $nuevoId = $conn->insert_id;
        echo json_encode([
            "status" => "success", 
            "cliente" => [
                "id" => $nuevoId,
                "nombre" => $nombre,
                "telefono" => $telefono
            ]
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error al guardar el cliente."]);
    }
    $stmt->close();
    exit;
}

// ============================================================================
// 5. PROCESAR VENTA (TRANSACCIÓN COMPLETA + VINCULACIÓN A CAJA_ID + KARDEX)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'procesar_venta') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    try {
        if (!$conn) throw new Exception("Error de conexión a la base de datos.");

        $caja_id        = intval($_POST['caja_id'] ?? 0);
        $cliente_id     = intval($_POST['cliente_id'] ?? 1);
        $usuario_id     = intval($_SESSION['usuario_id'] ?? 1);
        $metodo_pago    = trim($_POST['metodo_pago'] ?? 'EFECTIVO');
        $monto_recibido = floatval($_POST['monto_recibido'] ?? 0);
        $carrito        = json_decode($_POST['carrito'] ?? '[]', true);

        // 1. Validar que la caja esté abierta
        $stmtCajaCheck = $conn->prepare("SELECT id FROM cajas WHERE id = ? AND status = 'ABIERTA' LIMIT 1");
        $stmtCajaCheck->bind_param("i", $caja_id);
        $stmtCajaCheck->execute();
        if ($stmtCajaCheck->get_result()->num_rows === 0) {
            throw new Exception("El turno de caja no es válido o ya fue cerrado.");
        }
        $stmtCajaCheck->close();

        if (empty($carrito) || !is_array($carrito)) {
            throw new Exception("El carrito de compras está vacío.");
        }

        $conn->begin_transaction();

        // 2. Validar stock real y calcular total
        $totalVenta = 0;
        $stmtCheckStock = $conn->prepare("SELECT stock_actual, nombre, precio_venta FROM productos WHERE id = ? AND activo = 1 FOR UPDATE");

        foreach ($carrito as $item) {
            $prod_id  = intval($item['id']);
            $cantidad = intval($item['cantidad']);

            if ($cantidad <= 0) throw new Exception("Cantidad inválida en uno de los productos.");

            $stmtCheckStock->bind_param("i", $prod_id);
            $stmtCheckStock->execute();
            $pData = $stmtCheckStock->get_result()->fetch_assoc();

            if (!$pData) {
                throw new Exception("El perfume seleccionado ya no está disponible.");
            }

            if ($pData['stock_actual'] < $cantidad) {
                throw new Exception("Stock insuficiente para '{$pData['nombre']}'. Disponible: {$pData['stock_actual']} uds.");
            }

            $precioUnitario = floatval($pData['precio_venta']);
            $totalVenta += ($precioUnitario * $cantidad);
        }
        $stmtCheckStock->close();

        // 3. Validar pago
        if ($metodo_pago === 'EFECTIVO' && $monto_recibido < $totalVenta) {
            throw new Exception("El monto recibido es menor al total a pagar.");
        }

        $cambioDevuelto = ($metodo_pago === 'EFECTIVO') ? ($monto_recibido - $totalVenta) : 0.00;
        if ($metodo_pago !== 'EFECTIVO') $monto_recibido = $totalVenta;

        // 4. Generar correlativo de factura
        $correlativo = "FAC-VEN-" . date("Y") . "-" . str_pad($conn->query("SELECT COUNT(*) + 1 AS num FROM ventas")->fetch_assoc()['num'], 4, '0', STR_PAD_LEFT);

        // 5. Insertar Venta con caja_id
        $sqlVenta = "INSERT INTO ventas (numero_factura, usuario_id, caja_id, cliente_id, total, subtotal, metodo_pago, monto_recibido, cambio_devuelto, status, fecha) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'COMPLETADO', NOW())";
        $stmtVenta = $conn->prepare($sqlVenta);
        $stmtVenta->bind_param("siiiddsdd", $correlativo, $usuario_id, $caja_id, $cliente_id, $totalVenta, $totalVenta, $metodo_pago, $monto_recibido, $cambioDevuelto);
        $stmtVenta->execute();
        $venta_id = $conn->insert_id;
        $stmtVenta->close();

        // 6. Detalle, descuento de stock y kardex
        $stmtDetalle = $conn->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_venta_final) VALUES (?, ?, ?, ?)");
        $stmtDescontar = $conn->prepare("UPDATE productos SET stock_actual = stock_actual - ? WHERE id = ?");
        $stmtKardex = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, 'VENTA', ?, ?, NOW())");

        foreach ($carrito as $item) {
            $prod_id  = intval($item['id']);
            $cantidad = intval($item['cantidad']);
            $precio   = floatval($item['precio']);
            $cantNegativa = -$cantidad;
            $notaKardex = "Salida por Venta: $correlativo (Caja #$caja_id)";

            $stmtDetalle->bind_param("iiid", $venta_id, $prod_id, $cantidad, $precio);
            $stmtDetalle->execute();

            $stmtDescontar->bind_param("ii", $cantidad, $prod_id);
            $stmtDescontar->execute();

            $stmtKardex->bind_param("iiis", $prod_id, $usuario_id, $cantNegativa, $notaKardex);
            $stmtKardex->execute();
        }

        $stmtDetalle->close();
        $stmtDescontar->close();
        $stmtKardex->close();

        // 7. Auditoría
        $stmtAuditoria = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('ventas', ?, 'CREACIÓN', NULL, ?, ?, NOW())");
        $descAuditoria = "Venta $correlativo realizada en Caja #$caja_id | Total: $ " . number_format($totalVenta, 2);
        $stmtAuditoria->bind_param("isi", $venta_id, $descAuditoria, $usuario_id);
        $stmtAuditoria->execute();
        $stmtAuditoria->close();

        $conn->commit();

        echo json_encode([
            "status" => "success",
            "message" => "Venta realizada con éxito.",
            "factura" => $correlativo,
            "total" => $totalVenta,
            "recibido" => $monto_recibido,
            "cambio" => $cambioDevuelto,
            "metodo_pago" => $metodo_pago
        ]);
        exit;

    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}
?>